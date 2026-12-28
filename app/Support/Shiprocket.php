<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShiprocketLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends orders to Shiprocket for delivery: create the order, compare couriers and rates,
 * assign a courier (AWB), schedule the pickup, print the label, invoice and manifest,
 * follow the parcel, handle failed deliveries (NDR) and returns. Every call is logged.
 *
 * @see https://apidocs.shiprocket.in/
 */
class Shiprocket
{
    /**
     * Whether Shiprocket is turned on and its API user is set (in the admin panel or .env).
     */
    public static function isConfigured(): bool
    {
        $settings = ShiprocketSettings::all();

        return $settings['enabled'] && filled($settings['email']) && filled($settings['password']);
    }

    /**
     * The package to send for an order: weights added up, the longest length and breadth,
     * and the heights stacked.
     *
     * @return array{weight: float, length: int, breadth: int, height: int}
     */
    public static function packageFor(Order $order): array
    {
        $products = Product::whereIn('slug', array_column($order->items, 'id'))->get()->keyBy('slug');
        $default = config('services.shiprocket.default_package');
        $package = ['weight' => 0.0, 'length' => 0, 'breadth' => 0, 'height' => 0];

        foreach ($order->items as $item) {
            $size = $products->get($item['id'])?->packageSize() ?? $default;
            $quantity = max(1, (int) $item['qty']);

            $package['weight'] += $size['weight'] * $quantity;
            $package['length'] = max($package['length'], $size['length']);
            $package['breadth'] = max($package['breadth'], $size['breadth']);
            $package['height'] += $size['height'] * $quantity;
        }

        $package['weight'] = round($package['weight'], 2);

        return $package;
    }

    /**
     * Whether the order is paid already (Prepaid) or the courier collects the money (COD).
     */
    public static function isPrepaid(Order $order): bool
    {
        return $order->payment_status === PaymentStatus::Paid;
    }

    /**
     * Where the parcel goes: the delivery address saved on the order, else the billing address.
     *
     * @return array{name: string, phone: string, address: string, city: string, state: string, pin: string}
     */
    public static function deliveryAddress(Order $order): array
    {
        $billing = ['name' => $order->name, 'phone' => $order->phone, 'address' => $order->address, 'city' => $order->city, 'state' => $order->state, 'pin' => $order->pin];

        return [...$billing, ...array_filter($order->delivery_address ?? [], 'filled')];
    }

    /**
     * The products as Shiprocket wants them: SKU, HSN code, GST % and each line's share of
     * the coupon discount.
     *
     * @return list<array{name: string, sku: string, units: int, selling_price: int, discount: int, tax: string, hsn: string}>
     */
    public static function orderItems(Order $order): array
    {
        $products = Product::whereIn('slug', array_column($order->items, 'id'))->get()->keyBy('slug');
        $subtotal = max(1, (int) ($order->bill['subtotal'] ?? 0));
        $discount = (int) ($order->bill['discount'] ?? 0);

        return array_map(function (array $item) use ($products, $subtotal, $discount, $order): array {
            $product = $products->get($item['id']);
            $options = filled($item['options'] ?? null) ? (string) $item['options'] : '';
            $amount = (int) ($item['price'] ?? 0) * (int) $item['qty'];

            return [
                'name' => Str::limit($item['name'].($options !== '' ? " ({$options})" : ''), 190, ''),
                'sku' => Str::limit(($product?->sku ?: $item['id']).($options !== '' ? '-'.Str::slug($options) : ''), 50, ''),
                'units' => (int) $item['qty'],
                'selling_price' => (int) ($item['price'] ?? 0),
                'discount' => (int) round($discount * $amount / $subtotal),
                'tax' => (string) ($product?->gst_rate ?? ($order->bill['rate'] ?? '')),
                'hsn' => (string) ($product?->hsn_code ?? ''),
            ];
        }, $order->items);
    }

    /**
     * Create the order in Shiprocket and save its order and shipment ids.
     *
     * @param  array{weight: float, length: int, breadth: int, height: int}  $package
     */
    public function createOrder(Order $order, array $package): void
    {
        $settings = ShiprocketSettings::all();
        [$firstName, $lastName] = $this->splitName($order->name);
        $delivery = self::deliveryAddress($order);
        $separate = filled($order->delivery_address);
        [$shipFirst, $shipLast] = $this->splitName($delivery['name']);

        $response = $this->send('post', 'orders/create/adhoc', array_filter([
            'order_id' => $order->reference,
            'order_date' => $order->created_at->timezone(config('shop.timezone'))->format('Y-m-d H:i'),
            'pickup_location' => $settings['pickup_location'],
            'channel_id' => $settings['channel_id'] ?: null,
            'comment' => Str::limit((string) ($order->details['notes'] ?? ''), 200, ''),
            'company_name' => $order->company,
            'billing_customer_name' => $firstName,
            'billing_last_name' => $lastName,
            'billing_address' => $order->address,
            'billing_city' => $order->city,
            'billing_pincode' => $this->digits($order->pin),
            'billing_state' => $order->state,
            'billing_country' => 'India',
            'billing_email' => $order->email,
            'billing_phone' => $this->phone($order->phone),
            'shipping_is_billing' => ! $separate,
            ...($separate ? [
                'shipping_customer_name' => $shipFirst,
                'shipping_last_name' => $shipLast,
                'shipping_address' => $delivery['address'],
                'shipping_city' => $delivery['city'],
                'shipping_pincode' => $this->digits($delivery['pin']),
                'shipping_state' => $delivery['state'],
                'shipping_country' => 'India',
                'shipping_email' => $order->email,
                'shipping_phone' => $this->phone($delivery['phone']),
            ] : []),
            'order_items' => self::orderItems($order),
            'payment_method' => self::isPrepaid($order) ? 'Prepaid' : 'COD',
            'shipping_charges' => 0,
            'total_discount' => (int) ($order->bill['discount'] ?? 0),
            'sub_total' => $order->total,
            'length' => $package['length'],
            'breadth' => $package['breadth'],
            'height' => $package['height'],
            'weight' => $package['weight'],
        ], fn ($value): bool => $value !== null), $order);

        if (! $response->json('order_id') || ! $response->json('shipment_id')) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket did not create the order.'));
        }

        $order->update([
            'shiprocket_order_id' => $response->json('order_id'),
            'shiprocket_shipment_id' => $response->json('shipment_id'),
            'shipping_status' => $response->json('status') ?: 'New',
        ]);
    }

    /**
     * Couriers that deliver to the order's PIN code, cheapest first, with Shiprocket's pick.
     *
     * @param  array{weight: float, length: int, breadth: int, height: int}  $package
     * @return array{couriers: list<array{id: int, name: string, rate: float, days: string, etd: string, cod: bool, rating: float|null}>, recommended: int|null}
     */
    public function serviceability(Order $order, array $package): array
    {
        $pickupPin = $this->pickupPincode($order);
        $deliveryPin = $this->digits(self::deliveryAddress($order)['pin']);

        $response = $this->send('get', 'courier/serviceability/', [
            'pickup_postcode' => $pickupPin,
            'delivery_postcode' => $deliveryPin,
            'cod' => self::isPrepaid($order) ? 0 : 1,
            'weight' => $package['weight'],
            'length' => $package['length'],
            'breadth' => $package['breadth'],
            'height' => $package['height'],
            'declared_value' => $order->total,
        ], $order);

        $couriers = collect($response->json('data.available_courier_companies') ?? [])
            ->map(fn (array $courier): array => [
                'id' => (int) ($courier['courier_company_id'] ?? 0),
                'name' => (string) ($courier['courier_name'] ?? ''),
                'rate' => (float) ($courier['rate'] ?? $courier['freight_charge'] ?? 0),
                'days' => (string) ($courier['estimated_delivery_days'] ?? ''),
                'etd' => (string) ($courier['etd'] ?? ''),
                'cod' => (bool) ($courier['cod'] ?? false),
                'rating' => isset($courier['rating']) ? (float) $courier['rating'] : null,
            ])
            ->filter(fn (array $courier): bool => $courier['id'] > 0)
            ->sortBy('rate')
            ->values()
            ->all();

        if ($couriers === []) {
            throw new ShiprocketException($this->messageFrom($response, "No courier delivers from PIN {$pickupPin} to {$deliveryPin} for this parcel."));
        }

        return ['couriers' => $couriers, 'recommended' => $response->json('data.recommended_courier_company_id') ? (int) $response->json('data.recommended_courier_company_id') : null];
    }

    /**
     * Give the parcel a courier and tracking number (AWB): the courier staff chose, or
     * Shiprocket's own choice.
     */
    public function assignCourier(Order $order, ?int $courierId = null, ?float $rate = null): void
    {
        $response = $this->send('post', 'courier/assign/awb', array_filter([
            'shipment_id' => $order->shiprocket_shipment_id,
            'courier_id' => $courierId,
        ]), $order);
        $awb = $response->json('response.data.awb_code');

        if ((int) $response->json('awb_assign_status') !== 1 || blank($awb)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not assign a courier.', 'response.data.awb_assign_error'));
        }

        $order->update([
            'awb_code' => $awb,
            'courier_name' => $response->json('response.data.courier_name'),
            'courier_id' => $response->json('response.data.courier_company_id') ?: $courierId,
            'shipping_charge' => $rate ?? $response->json('response.data.freight_charges'),
            'shipping_status' => 'Courier assigned',
        ]);
    }

    /**
     * Book the courier's pickup from the warehouse, and save the date the courier will come.
     */
    public function schedulePickup(Order $order): void
    {
        $response = $this->send('post', 'courier/generate/pickup', ['shipment_id' => [$order->shiprocket_shipment_id]], $order);

        if ((int) $response->json('pickup_status') !== 1) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not schedule the pickup.'));
        }

        $order->update([
            'pickup_scheduled_at' => $this->date($response->json('response.pickup_scheduled_date')) ?? now(),
            'shipping_status' => 'Pickup scheduled',
        ]);
    }

    /**
     * Generate the shipping label and return its PDF address.
     */
    public function label(Order $order): string
    {
        $response = $this->send('post', 'courier/generate/label', ['shipment_id' => [$order->shiprocket_shipment_id]], $order);
        $url = $response->json('label_url');

        if ((int) $response->json('label_created') !== 1 || blank($url)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not create the label.'));
        }

        $order->update(['label_url' => $url]);

        return $url;
    }

    /**
     * Shiprocket's invoice for the parcel (the one the courier carries) as a PDF address.
     */
    public function invoice(Order $order): string
    {
        $response = $this->send('post', 'orders/print/invoice', ['ids' => [$order->shiprocket_order_id]], $order);
        $url = $response->json('invoice_url');

        if (blank($url)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not create the invoice.'));
        }

        $order->update(['invoice_url' => $url]);

        return $url;
    }

    /**
     * The manifest the courier signs at pickup, as a PDF address. Shiprocket makes it once;
     * after that it is printed again.
     */
    public function manifest(Order $order): string
    {
        try {
            $url = $this->send('post', 'manifests/generate', ['shipment_id' => [$order->shiprocket_shipment_id]], $order)->json('manifest_url');
        } catch (ShiprocketException) {
            $url = null;
        }

        $url = $url ?: $this->send('post', 'manifests/print', ['order_ids' => [$order->shiprocket_order_id]], $order)->json('manifest_url');

        if (blank($url)) {
            throw new ShiprocketException('Shiprocket could not create the manifest. Schedule the pickup first.');
        }

        $order->update(['manifest_url' => $url]);

        return $url;
    }

    /**
     * Fetch the parcel's latest status and its tracking history from the courier.
     */
    public function refreshTracking(Order $order, bool $return = false): void
    {
        $awb = $return ? $order->return_awb_code : $order->awb_code;
        $response = $this->send('get', 'courier/track/awb/'.rawurlencode((string) $awb), [], $order);
        $status = $response->json('tracking_data.shipment_track.0.current_status')
            ?? $response->json('tracking_data.shipment_track_activities.0.activity');

        if (blank($status)) {
            throw new ShiprocketException($this->messageFrom($response, 'There is no tracking update yet.', 'tracking_data.error'));
        }

        self::applyTracking(
            $order,
            (string) $status,
            $response->json('tracking_data.etd') ?? $response->json('tracking_data.shipment_track.0.edd'),
            $response->json('tracking_data.shipment_track_activities') ?? [],
            $return,
        );
    }

    /**
     * Save a tracking update (from a refresh or the webhook): status, expected delivery
     * date and history. A delivered parcel marks the order delivered.
     *
     * @param  list<array<string, mixed>>  $activities  Newest first, as Shiprocket sends them.
     */
    public static function applyTracking(Order $order, string $status, ?string $etd, array $activities, bool $return = false): void
    {
        $status = Str::limit(trim($status), 60, '');

        if ($return) {
            $order->update(['return_status' => $status]);

            return;
        }

        $history = collect($activities)
            ->map(fn ($scan): array => [
                'date' => (string) ($scan['date'] ?? ''),
                'activity' => Str::limit((string) ($scan['activity'] ?? $scan['status'] ?? $scan['sr-status-label'] ?? ''), 200, ''),
                'location' => Str::limit((string) ($scan['location'] ?? ''), 100, ''),
            ])
            ->filter(fn (array $scan): bool => $scan['activity'] !== '')
            ->values()
            ->all();

        $order->fill([
            'shipping_status' => $status,
            'estimated_delivery' => filled($etd) ? Str::limit((string) $etd, 40, '') : $order->estimated_delivery,
            'tracking_history' => $history ?: $order->tracking_history,
        ]);

        if (strcasecmp($status, 'Delivered') === 0 && ! in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
            $order->status = OrderStatus::Delivered;
            $order->delivered_at ??= now();
        }

        $order->save();
    }

    /**
     * Cancel the whole order in Shiprocket.
     */
    public function cancel(Order $order): void
    {
        $this->send('post', 'orders/cancel', ['ids' => [$order->shiprocket_order_id]], $order);

        $order->update(['shipping_status' => 'Cancelled in Shiprocket']);
    }

    /**
     * Cancel only the shipment (its AWB): the order stays in Shiprocket and can get
     * another courier.
     */
    public function cancelShipment(Order $order): void
    {
        $this->send('post', 'orders/cancel/shipment/awbs', ['awbs' => [$order->awb_code]], $order);

        $order->update([
            'awb_code' => null, 'courier_name' => null, 'courier_id' => null, 'shipping_charge' => null,
            'pickup_scheduled_at' => null, 'label_url' => null, 'manifest_url' => null,
            'shipping_status' => 'Shipment cancelled',
        ]);
    }

    /**
     * Change where the parcel goes, here and (before a courier is assigned) in Shiprocket.
     *
     * @param  array{name: string, phone: string, address: string, city: string, state: string, pin: string}  $address
     */
    public function updateAddress(Order $order, array $address): void
    {
        if ($order->shiprocket_order_id) {
            if ($order->awb_code) {
                throw new ShiprocketException('A courier is assigned already. Cancel the shipment first, then change the address.');
            }

            $this->send('post', 'orders/address/update', [
                'order_id' => $order->shiprocket_order_id,
                'shipping_customer_name' => $address['name'],
                'shipping_phone' => $this->phone($address['phone']),
                'shipping_address' => $address['address'],
                'shipping_address_2' => '',
                'shipping_city' => $address['city'],
                'shipping_state' => $address['state'],
                'shipping_country' => 'India',
                'shipping_pincode' => $this->digits($address['pin']),
            ], $order);
        }

        $order->update(['delivery_address' => $address]);
    }

    /**
     * Create a return: the courier collects the product from the customer and brings it
     * to the pickup address.
     *
     * @param  array{weight: float, length: int, breadth: int, height: int}  $package
     */
    public function createReturn(Order $order, array $package, string $reason = ''): void
    {
        $settings = ShiprocketSettings::all();
        $warehouse = collect($this->pickupLocations())->firstWhere('pickup_location', $settings['pickup_location']);

        if (! $warehouse) {
            throw new ShiprocketException("The pickup address \"{$settings['pickup_location']}\" was not found in Shiprocket. Check it under Shipping, Settings.");
        }

        $customer = self::deliveryAddress($order);
        [$firstName, $lastName] = $this->splitName($customer['name']);
        $items = self::orderItems($order);

        $response = $this->send('post', 'orders/create/return', array_filter([
            'order_id' => $order->reference.'-R'.(1 + (int) str_contains((string) $order->return_status, 'Cancelled')),
            'order_date' => now()->timezone(config('shop.timezone'))->format('Y-m-d'),
            'channel_id' => $settings['channel_id'] ?: null,
            'pickup_customer_name' => $firstName,
            'pickup_last_name' => $lastName,
            'pickup_address' => $customer['address'],
            'pickup_city' => $customer['city'],
            'pickup_state' => $customer['state'],
            'pickup_country' => 'India',
            'pickup_pincode' => $this->digits($customer['pin']),
            'pickup_email' => $order->email,
            'pickup_phone' => $this->phone($customer['phone']),
            'shipping_customer_name' => (string) ($warehouse['name'] ?? Catalogue::payload()['site']['company']),
            'shipping_address' => (string) ($warehouse['address'] ?? ''),
            'shipping_city' => (string) ($warehouse['city'] ?? ''),
            'shipping_state' => (string) ($warehouse['state'] ?? ''),
            'shipping_country' => 'India',
            'shipping_pincode' => $this->digits((string) ($warehouse['pin_code'] ?? '')),
            'shipping_email' => (string) ($warehouse['email'] ?? $settings['email']),
            'shipping_phone' => $this->phone((string) ($warehouse['phone'] ?? '')),
            'order_items' => array_map(fn (array $item): array => [...$item, 'qc_enable' => false], $items),
            'payment_method' => 'PREPAID',
            'total_discount' => (int) ($order->bill['discount'] ?? 0),
            'sub_total' => $order->total,
            'comment' => Str::limit($reason, 200, ''),
            'length' => $package['length'],
            'breadth' => $package['breadth'],
            'height' => $package['height'],
            'weight' => $package['weight'],
        ], fn ($value): bool => $value !== null), $order);

        if (! $response->json('order_id')) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket did not create the return.'));
        }

        $order->update([
            'return_shiprocket_order_id' => $response->json('order_id'),
            'return_shipment_id' => $response->json('shipment_id'),
            'return_awb_code' => null,
            'return_status' => $response->json('status') ?: 'Return created',
        ]);
    }

    /**
     * Give the return a courier and tracking number.
     */
    public function assignReturnCourier(Order $order): void
    {
        $response = $this->send('post', 'courier/assign/awb', ['shipment_id' => $order->return_shipment_id, 'is_return' => 1], $order);
        $awb = $response->json('response.data.awb_code');

        if ((int) $response->json('awb_assign_status') !== 1 || blank($awb)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not assign a courier for the return.', 'response.data.awb_assign_error'));
        }

        $order->update(['return_awb_code' => $awb, 'return_status' => 'Return pickup booked']);
    }

    /**
     * Parcels the courier could not deliver (NDR), waiting for a decision.
     *
     * @return list<array{awb: string, reference: string, customer: string, phone: string, reason: string, attempts: int, date: string, status: string}>
     */
    public function failedDeliveries(): array
    {
        $rows = $this->send('get', 'ndr/all')->json('data') ?? [];

        return collect(is_array($rows) ? $rows : [])
            ->filter(fn ($row): bool => is_array($row))
            ->map(fn (array $row): array => [
                'awb' => (string) ($row['awb_code'] ?? $row['awb'] ?? ''),
                'reference' => (string) ($row['channel_order_id'] ?? $row['order_id'] ?? ''),
                'customer' => (string) ($row['customer_name'] ?? ''),
                'phone' => (string) ($row['customer_phone'] ?? ''),
                'reason' => (string) ($row['reason'] ?? $row['ndr_reason'] ?? $row['latest_ndr_reason'] ?? ''),
                'attempts' => (int) ($row['attempts'] ?? $row['attempt_count'] ?? 0),
                'date' => (string) ($row['ndr_raised_at'] ?? $row['created_at'] ?? ''),
                'status' => (string) ($row['status'] ?? $row['shipment_status'] ?? ''),
            ])
            ->filter(fn (array $row): bool => $row['awb'] !== '')
            ->values()
            ->all();
    }

    /**
     * Answer a failed delivery: try again, or send the parcel back to us (RTO).
     */
    public function answerFailedDelivery(string $awb, string $action, string $comments, ?Order $order = null): void
    {
        $this->send('post', 'ndr/'.rawurlencode($awb).'/action', [
            'action' => $action === 'return' ? 'return' : 're-attempt',
            'comments' => Str::limit($comments, 250, '') ?: ($action === 'return' ? 'Return to origin' : 'Please deliver again'),
        ], $order);

        $order?->update(['shipping_status' => $action === 'return' ? 'RTO requested' : 'Re-attempt requested']);
    }

    /**
     * The pickup addresses saved in Shiprocket.
     *
     * @return list<array<string, mixed>>
     */
    public function pickupLocations(): array
    {
        return $this->send('get', 'settings/company/pickup')->json('data.shipping_address') ?? [];
    }

    /**
     * Save a pickup address in Shiprocket. Without one, the warehouse from .env is saved
     * under the pickup nickname.
     *
     * @param  array{nickname: string, name: string, email: string, phone: string, address: string, city: string, state: string, pincode: string}|null  $location
     */
    public function addPickupLocation(?array $location = null): void
    {
        $warehouse = config('services.shiprocket.warehouse');
        $location ??= [
            'nickname' => ShiprocketSettings::all()['pickup_location'],
            'name' => config('services.shiprocket.company_name') ?: Catalogue::payload()['site']['company'],
            'email' => ShiprocketSettings::all()['email'],
            'phone' => (string) $warehouse['phone'],
            'address' => (string) $warehouse['address'],
            'city' => (string) $warehouse['city'],
            'state' => (string) $warehouse['state'],
            'pincode' => (string) $warehouse['pincode'],
        ];

        $this->send('post', 'settings/company/addpickup', [
            'pickup_location' => $location['nickname'],
            'name' => $location['name'],
            'email' => $location['email'],
            'phone' => $location['phone'],
            'address' => $location['address'],
            'city' => $location['city'],
            'state' => $location['state'],
            'country' => 'India',
            'pin_code' => $location['pincode'],
        ]);
    }

    /**
     * Sign in again now, to check the email and password. Returns when the token expires.
     */
    public function testConnection(): Carbon
    {
        Cache::forget($this->tokenKey());
        $this->token();

        return $this->tokenExpiresAt() ?? now()->addDays(9);
    }

    /**
     * When the saved sign-in token is renewed, or null when there is none yet.
     */
    public function tokenExpiresAt(): ?Carbon
    {
        $issued = Cache::get($this->tokenKey().'.at');

        return $issued && Cache::has($this->tokenKey()) ? Carbon::parse($issued)->addDays(9) : null;
    }

    /**
     * Call the API with the saved sign-in token, signing in again once if it has expired.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ShiprocketException
     */
    private function send(string $method, string $path, array $data = [], ?Order $order = null): Response
    {
        if (! static::isConfigured()) {
            throw new ShiprocketException(ShiprocketSettings::all()['enabled']
                ? 'Shiprocket is not set up. Add the API email and password under Shipping, Settings.'
                : 'Shiprocket is turned off under Shipping, Settings.');
        }

        $response = $this->request($method, $path, $data, $this->token(), $order);

        if ($response->status() === 401) {
            Cache::forget($this->tokenKey());
            $response = $this->request($method, $path, $data, $this->token(), $order);
        }

        if ($response->failed()) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket answered with error '.$response->status().'.'));
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function request(string $method, string $path, array $data, string $token, ?Order $order): Response
    {
        $started = microtime(true);

        try {
            $response = Http::withToken($token)->acceptJson()->timeout(20)
                ->{$method}(config('services.shiprocket.base_url').'/'.$path, $data);
        } catch (ConnectionException $exception) {
            $this->log($order, $method, $path, $data, null, $exception->getMessage(), $started);

            throw new ShiprocketException('Shiprocket could not be reached. Please try again in a minute.');
        }

        $this->log($order, $method, $path, $data, $response->status(), $response->body(), $started);

        return $response;
    }

    /**
     * Keep a record of a call. The password never goes in the log.
     *
     * @param  array<string, mixed>  $data
     */
    private function log(?Order $order, string $method, string $path, array $data, ?int $status, string $body, float $started): void
    {
        try {
            ShiprocketLog::create([
                'order_id' => $order?->id,
                'method' => strtoupper($method),
                'endpoint' => Str::limit($path, 200, ''),
                'request' => $path === 'auth/login' ? ['email' => $data['email'] ?? ''] : $data,
                'status' => $status,
                'response' => Str::limit($body, 20000),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Sign in as the API user. Shiprocket tokens last 10 days; this keeps one for 9 and
     * then signs in again by itself.
     */
    private function token(): string
    {
        return Cache::remember($this->tokenKey(), now()->addDays(9), function (): string {
            $settings = ShiprocketSettings::all();
            $started = microtime(true);

            try {
                $response = Http::acceptJson()->timeout(20)->post(config('services.shiprocket.base_url').'/auth/login', [
                    'email' => $settings['email'],
                    'password' => $settings['password'],
                ]);
            } catch (ConnectionException) {
                throw new ShiprocketException('Shiprocket could not be reached. Please try again in a minute.');
            }

            $this->log(null, 'post', 'auth/login', ['email' => $settings['email']], $response->status(), is_string($response->json('token')) ? '{"token":"(hidden)"}' : $response->body(), $started);

            if (! is_string($response->json('token'))) {
                throw new ShiprocketException('Shiprocket sign-in failed: '.($response->json('message') ?? 'check the API email and password').'.');
            }

            Cache::put($this->tokenKey().'.at', now()->toIso8601String(), now()->addDays(9));

            return $response->json('token');
        });
    }

    /**
     * A token per API user, so a new email or password signs in afresh.
     */
    private function tokenKey(): string
    {
        $settings = ShiprocketSettings::all();

        return 'shiprocket.token.'.md5($settings['email'].'|'.$settings['password']);
    }

    /**
     * The pickup address's PIN code: from Shipping, Settings, or looked up in Shiprocket.
     */
    private function pickupPincode(?Order $order = null): string
    {
        $settings = ShiprocketSettings::all();

        if (filled($settings['pickup_pincode'])) {
            return $this->digits($settings['pickup_pincode']);
        }

        $pin = $this->digits((string) (collect($this->pickupLocations())->firstWhere('pickup_location', $settings['pickup_location'])['pin_code'] ?? ''));

        if ($pin === '') {
            throw new ShiprocketException("The PIN code of the pickup address \"{$settings['pickup_location']}\" is not known. Add it under Shipping, Settings.");
        }

        ShiprocketSettings::save(['pickup_pincode' => $pin]);

        return $pin;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitName(string $name): array
    {
        return array_pad(explode(' ', trim($name), 2), 2, '');
    }

    private function digits(?string $value): string
    {
        return (string) preg_replace('/\D/', '', (string) $value);
    }

    private function phone(?string $value): string
    {
        return substr($this->digits($value), -10);
    }

    private function date(mixed $value): ?Carbon
    {
        try {
            return filled($value) && is_string($value) ? Carbon::parse($value, config('shop.timezone')) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The most useful error text in a Shiprocket answer.
     */
    private function messageFrom(Response $response, string $fallback, string $key = 'message'): string
    {
        $message = $response->json($key) ?? $response->json('message');
        $errors = $response->json('errors');

        if (is_array($errors) && $errors !== []) {
            $message = collect($errors)->flatten()->filter(fn ($value): bool => is_string($value))->join(' ') ?: $message;
        }

        return is_string($message) && $message !== '' ? 'Shiprocket: '.$message : $fallback;
    }
}
