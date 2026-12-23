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
 * The Shiprocket buttons on an order: send it, assign a courier, book the pickup,
 * print the label, refresh tracking and cancel.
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

        $package = $request->validate([
            'weight' => ['required', 'numeric', 'min:0.1', 'max:2000'],
            'length' => ['required', 'integer', 'min:1', 'max:1000'],
            'breadth' => ['required', 'integer', 'min:1', 'max:1000'],
            'height' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);

        return $this->attempt($order, fn () => $this->shiprocket->createOrder($order, [
            'weight' => (float) $package['weight'],
            'length' => (int) $package['length'],
            'breadth' => (int) $package['breadth'],
            'height' => (int) $package['height'],
        ]), 'The order was created in Shiprocket.');
    }

    /**
     * Assign a courier and tracking number, and tell the customer unless staff untick it.
     */
    public function assignCourier(Request $request, Order $order): RedirectResponse
    {
        if (! $order->shiprocket_shipment_id) {
            return $this->refuse($order, 'Send the order to Shiprocket first.');
        }

        $response = $this->attempt($order, fn () => $this->shiprocket->assignCourier($order), 'A courier was assigned.');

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
     * Fetch the latest tracking status.
     */
    public function track(Order $order): RedirectResponse
    {
        if (! $order->awb_code) {
            return $this->refuse($order, 'There is no tracking number yet.');
        }

        return $this->attempt($order, fn () => $this->shiprocket->refreshTracking($order), 'Tracking was updated.');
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
