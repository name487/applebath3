<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends orders to Shiprocket for delivery: create the order, assign a courier (AWB),
 * schedule the pickup, print the label and follow the parcel.
 *
 * @see https://apidocs.shiprocket.in/
 */
class Shiprocket
{
    private const TOKEN_CACHE_KEY = 'shiprocket.token';

    /**
     * Whether the Shiprocket API user is set in .env.
     */
    public static function isConfigured(): bool
    {
        return filled(config('services.shiprocket.email')) && filled(config('services.shiprocket.password'));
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
     * Create the order in Shiprocket and save its order and shipment ids.
     *
     * @param  array{weight: float, length: int, breadth: int, height: int}  $package
     */
    public function createOrder(Order $order, array $package): void
    {
        [$firstName, $lastName] = array_pad(explode(' ', trim($order->name), 2), 2, '');
        $prepaid = $order->payment_status === PaymentStatus::Paid && $order->payment_method === PaymentMethod::Razorpay;

        $response = $this->send('post', 'orders/create/adhoc', [
            'order_id' => $order->reference,
            'order_date' => $order->created_at->timezone(config('shop.timezone'))->format('Y-m-d H:i'),
            'pickup_location' => config('services.shiprocket.pickup_location'),
            'comment' => Str::limit((string) ($order->details['notes'] ?? ''), 200, ''),
            'company_name' => $order->company,
            'billing_customer_name' => $firstName,
            'billing_last_name' => $lastName,
            'billing_address' => $order->address,
            'billing_city' => $order->city,
            'billing_pincode' => preg_replace('/\D/', '', $order->pin),
            'billing_state' => $order->state,
            'billing_country' => 'India',
            'billing_email' => $order->email,
            'billing_phone' => substr(preg_replace('/\D/', '', $order->phone), -10),
            'shipping_is_billing' => true,
            'order_items' => array_map(fn (array $item): array => [
                'name' => Str::limit($item['name'].(filled($item['options'] ?? null) ? ' ('.$item['options'].')' : ''), 190, ''),
                'sku' => Str::limit($item['id'].(filled($item['options'] ?? null) ? '-'.Str::slug($item['options']) : ''), 50, ''),
                'units' => (int) $item['qty'],
                'selling_price' => (int) ($item['price'] ?? 0),
                'tax' => (string) ($order->bill['rate'] ?? ''),
            ], $order->items),
            'payment_method' => $prepaid ? 'Prepaid' : 'COD',
            'sub_total' => $order->total,
            'length' => $package['length'],
            'breadth' => $package['breadth'],
            'height' => $package['height'],
            'weight' => $package['weight'],
        ]);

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
     * Ask Shiprocket to pick a courier and give the parcel its tracking number (AWB).
     */
    public function assignCourier(Order $order): void
    {
        $response = $this->send('post', 'courier/assign/awb', ['shipment_id' => $order->shiprocket_shipment_id]);
        $awb = $response->json('response.data.awb_code');

        if ((int) $response->json('awb_assign_status') !== 1 || blank($awb)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not assign a courier.'));
        }

        $order->update([
            'awb_code' => $awb,
            'courier_name' => $response->json('response.data.courier_name'),
            'shipping_status' => 'Courier assigned',
        ]);
    }

    /**
     * Book the courier's pickup from the warehouse.
     */
    public function schedulePickup(Order $order): void
    {
        $response = $this->send('post', 'courier/generate/pickup', ['shipment_id' => [$order->shiprocket_shipment_id]]);

        if ((int) $response->json('pickup_status') !== 1) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not schedule the pickup.'));
        }

        $order->update(['pickup_scheduled_at' => now(), 'shipping_status' => 'Pickup scheduled']);
    }

    /**
     * Generate the shipping label and return its PDF address.
     */
    public function label(Order $order): string
    {
        $response = $this->send('post', 'courier/generate/label', ['shipment_id' => [$order->shiprocket_shipment_id]]);
        $url = $response->json('label_url');

        if ((int) $response->json('label_created') !== 1 || blank($url)) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket could not create the label.'));
        }

        $order->update(['label_url' => $url]);

        return $url;
    }

    /**
     * Fetch the parcel's latest status from the courier.
     */
    public function refreshTracking(Order $order): void
    {
        $response = $this->send('get', 'courier/track/awb/'.rawurlencode($order->awb_code));
        $status = $response->json('tracking_data.shipment_track.0.current_status')
            ?? $response->json('tracking_data.shipment_track_activities.0.activity');

        if (blank($status)) {
            throw new ShiprocketException($this->messageFrom($response, 'There is no tracking update yet.', 'tracking_data.error'));
        }

        $order->update(['shipping_status' => Str::limit((string) $status, 60, '')]);
    }

    /**
     * Cancel the order in Shiprocket.
     */
    public function cancel(Order $order): void
    {
        $this->send('post', 'orders/cancel', ['ids' => [$order->shiprocket_order_id]]);

        $order->update(['shipping_status' => 'Cancelled in Shiprocket']);
    }

    /**
     * The pickup addresses saved in Shiprocket, as returned by the API.
     *
     * @return list<array<string, mixed>>
     */
    public function pickupLocations(): array
    {
        return $this->send('get', 'settings/company/pickup')->json('data.shipping_address') ?? [];
    }

    /**
     * Save the warehouse from .env as a pickup address, named after SHIPROCKET_PICKUP_LOCATION.
     */
    public function addPickupLocation(): void
    {
        $warehouse = config('services.shiprocket.warehouse');

        $this->send('post', 'settings/company/addpickup', [
            'pickup_location' => config('services.shiprocket.pickup_location'),
            'name' => config('services.shiprocket.company_name') ?: Catalogue::payload()['site']['company'],
            'email' => config('services.shiprocket.email'),
            'phone' => $warehouse['phone'],
            'address' => $warehouse['address'],
            'city' => $warehouse['city'],
            'state' => $warehouse['state'],
            'country' => 'India',
            'pin_code' => $warehouse['pincode'],
        ]);
    }

    /**
     * Call the API with a cached login token, signing in again once if the token has expired.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ShiprocketException
     */
    private function send(string $method, string $path, array $data = []): Response
    {
        if (! static::isConfigured()) {
            throw new ShiprocketException('Shiprocket is not set up. Add SHIPROCKET_EMAIL and SHIPROCKET_PASSWORD to .env.');
        }

        $response = $this->request($method, $path, $data, $this->token());

        if ($response->status() === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
            $response = $this->request($method, $path, $data, $this->token());
        }

        if ($response->failed()) {
            throw new ShiprocketException($this->messageFrom($response, 'Shiprocket answered with error '.$response->status().'.'));
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function request(string $method, string $path, array $data, string $token): Response
    {
        try {
            return Http::withToken($token)->acceptJson()->timeout(20)
                ->{$method}(config('services.shiprocket.base_url').'/'.$path, $data);
        } catch (ConnectionException) {
            throw new ShiprocketException('Shiprocket could not be reached. Please try again in a minute.');
        }
    }

    /**
     * Sign in as the API user. Shiprocket tokens last 10 days; this keeps one for 9.
     */
    private function token(): string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, now()->addDays(9), function (): string {
            try {
                $response = Http::acceptJson()->timeout(20)->post(config('services.shiprocket.base_url').'/auth/login', [
                    'email' => config('services.shiprocket.email'),
                    'password' => config('services.shiprocket.password'),
                ]);
            } catch (ConnectionException) {
                throw new ShiprocketException('Shiprocket could not be reached. Please try again in a minute.');
            }

            if (! is_string($response->json('token'))) {
                throw new ShiprocketException('Shiprocket sign-in failed: '.($response->json('message') ?? 'check SHIPROCKET_EMAIL and SHIPROCKET_PASSWORD').'.');
            }

            return $response->json('token');
        });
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
