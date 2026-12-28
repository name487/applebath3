<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Mail\OrderShipped;
use App\Models\Order;
use App\Support\MailAfterResponse;
use App\Support\Shiprocket;
use App\Support\ShiprocketException;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The Shiprocket buttons on an order: compare couriers and rates, send it, assign a
 * courier, book the pickup, print the label, invoice and manifest, follow the parcel,
 * change the delivery address, cancel, and handle returns.
 */
class ShipmentController extends Controller
{
    public function __construct(private Shiprocket $shiprocket) {}

    /**
     * Create the order in Shiprocket with the package size staff confirmed.
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        if ($order->shiprocket_order_id) {
            return $this->refuse($order, 'This order is already in Shiprocket.');
        }

        if ($order->status === OrderStatus::Cancelled) {
            return $this->refuse($order, 'A cancelled order cannot be shipped.');
        }

        if ($order->awaitsOnlinePayment()) {
            return $this->refuse($order, 'The customer has not paid online yet. Wait for the payment, or set the order to cash on delivery first.');
        }

        $package = $this->package($request);

        return $this->attempt($order, fn () => $this->shiprocket->createOrder($order, $package), 'The order was created in Shiprocket.');
    }

    /**
     * Couriers that deliver to the customer's PIN code, with their rates, shown on the order.
     */
    public function rates(Request $request, Order $order): RedirectResponse
    {
        $package = $request->filled('weight') ? $this->package($request) : Shiprocket::packageFor($order);

        try {
            $rates = $this->shiprocket->serviceability($order, $package);
        } catch (ShiprocketException $exception) {
            return $this->refuse($order, $exception->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->withInput($request->only(['weight', 'length', 'breadth', 'height']))
            ->with("shiprocket_rates.{$order->id}", $rates)
            ->with('status', count($rates['couriers']).' couriers deliver to PIN '.Shiprocket::deliveryAddress($order)['pin'].'.');
    }

    /**
     * Assign a courier and tracking number, and tell the customer unless staff untick it.
     */
    public function assignCourier(Request $request, Order $order): RedirectResponse
    {
        if (! $order->shiprocket_shipment_id) {
            return $this->refuse($order, 'Send the order to Shiprocket first.');
        }

        $choice = $request->validate([
            'courier_id' => ['nullable', 'integer', 'min:1'],
            'rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        $response = $this->attempt($order, fn () => $this->shiprocket->assignCourier(
            $order,
            isset($choice['courier_id']) ? (int) $choice['courier_id'] : null,
            isset($choice['rate']) ? (float) $choice['rate'] : null,
        ), 'A courier was assigned.');

        if ($order->awb_code && $request->boolean('notify_customer')) {
            MailAfterResponse::to($order->email, new OrderShipped($order));
            session()->flash('status', "A courier was assigned and {$order->email} was emailed the tracking number.");
        }

        return $response;
    }

    /**
     * Book the courier's pickup from the warehouse.
     */
    public function schedulePickup(Order $order): RedirectResponse
    {
        if (! $order->awb_code) {
            return $this->refuse($order, 'Assign a courier first.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->schedulePickup($order), 'The pickup was scheduled.');
    }

    /**
     * Open the shipping label PDF.
     */
    public function label(Order $order): RedirectResponse
    {
        if (! $order->awb_code) {
            return $this->refuse($order, 'Assign a courier first.');
        }

        try {
            return redirect()->away($this->shiprocket->label($order));
        } catch (ShiprocketException $exception) {
            return $this->refuse($order, $exception->getMessage());
        }
    }

    /**
     * Open Shiprocket's invoice for the parcel.
     */
    public function invoice(Order $order): RedirectResponse
    {
        if (! $order->shiprocket_order_id) {
            return $this->refuse($order, 'Send the order to Shiprocket first.');
        }

        return $this->open($order, fn (): string => $this->shiprocket->invoice($order));
    }

    /**
     * Open the manifest the courier signs at pickup.
     */
    public function manifest(Order $order): RedirectResponse
    {
        if (! $order->awb_code) {
            return $this->refuse($order, 'Assign a courier first.');
        }

        return $this->open($order, fn (): string => $this->shiprocket->manifest($order));
    }

    /**
     * Fetch the latest tracking status and history (of the return, when asked).
     */
    public function track(Request $request, Order $order): RedirectResponse
    {
        $return = $request->boolean('return');

        if (! ($return ? $order->return_awb_code : $order->awb_code)) {
            return $this->refuse($order, 'There is no tracking number yet.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->refreshTracking($order, $return), $return ? 'Return tracking was updated.' : 'Tracking was updated.');
    }

    /**
     * Cancel only the shipment, so the order can get another courier.
     */
    public function cancelShipment(Order $order): RedirectResponse
    {
        if (! $order->awb_code) {
            return $this->refuse($order, 'There is no shipment to cancel.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->cancelShipment($order), 'The shipment was cancelled. You can assign a courier again.');
    }

    /**
     * Change where the parcel is delivered.
     */
    public function updateAddress(Request $request, Order $order): RedirectResponse
    {
        $request->merge([
            'phone' => substr((string) preg_replace('/\D/', '', (string) $request->input('phone')), -10),
            'pin' => preg_replace('/\D/', '', (string) $request->input('pin')),
        ]);

        $address = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'digits:10'],
            'address' => ['required', 'string', 'min:5', 'max:250'],
            'city' => ['required', 'string', 'max:60'],
            'state' => ['required', 'string', 'max:60'],
            'pin' => ['required', 'digits:6'],
        ]);

        if (! $order->shiprocket_order_id) {
            $order->update(['delivery_address' => $address]);

            return redirect()->route('admin.orders.show', $order)->with('status', 'The delivery address was changed.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->updateAddress($order, $address), 'The delivery address was changed here and in Shiprocket.');
    }

    /**
     * Book a return: the courier collects the product from the customer.
     */
    public function createReturn(Request $request, Order $order): RedirectResponse
    {
        if (! $order->shiprocket_order_id) {
            return $this->refuse($order, 'Only orders sent with Shiprocket can be returned through it.');
        }

        if ($order->return_shiprocket_order_id && ! str_contains((string) $order->return_status, 'Cancel')) {
            return $this->refuse($order, 'A return is booked already.');
        }

        $reason = (string) $request->validate(['reason' => ['nullable', 'string', 'max:200']])['reason'];

        return $this->attempt($order, fn () => $this->shiprocket->createReturn($order, Shiprocket::packageFor($order), $reason), 'The return was created in Shiprocket. Assign a courier to book the pickup from the customer.');
    }

    /**
     * Give the return a courier, which books the pickup from the customer.
     */
    public function returnCourier(Order $order): RedirectResponse
    {
        if (! $order->return_shipment_id) {
            return $this->refuse($order, 'Create the return first.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->assignReturnCourier($order), 'A courier will collect the return from the customer.');
    }

    /**
     * Cancel the shipment in Shiprocket.
     */
    public function destroy(Order $order): RedirectResponse
    {
        if (! $order->shiprocket_order_id) {
            return $this->refuse($order, 'This order is not in Shiprocket.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->cancel($order), 'The order was cancelled in Shiprocket.');
    }

    /**
     * @return array{weight: float, length: int, breadth: int, height: int}
     */
    private function package(Request $request): array
    {
        $package = $request->validate([
            'weight' => ['required', 'numeric', 'min:0.1', 'max:2000'],
            'length' => ['required', 'integer', 'min:1', 'max:1000'],
            'breadth' => ['required', 'integer', 'min:1', 'max:1000'],
            'height' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        return [
            'weight' => (float) $package['weight'],
            'length' => (int) $package['length'],
            'breadth' => (int) $package['breadth'],
            'height' => (int) $package['height'],
        ];
    }

    /**
     * Open a PDF from Shiprocket in the browser.
     *
     * @param  Closure(): string  $url
     */
    private function open(Order $order, Closure $url): RedirectResponse
    {
        try {
            return redirect()->away($url());
        } catch (ShiprocketException $exception) {
            return $this->refuse($order, $exception->getMessage());
        }
    }

    private function attempt(Order $order, Closure $action, string $done): RedirectResponse
    {
        try {
            $action();
        } catch (ShiprocketException $exception) {
            return $this->refuse($order, $exception->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('status', $done);
    }

    private function refuse(Order $order, string $message): RedirectResponse
    {
        return redirect()->route('admin.orders.show', $order)->withErrors(['shiprocket' => $message], 'shiprocket');
    }
}
