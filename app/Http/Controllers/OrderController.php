<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Mail\OrderConfirmation;
use App\Mail\OrderReceived;
use App\Models\Order;
use App\Support\MailAfterResponse;
use App\Support\OrderBill;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    /**
     * Save an order request from the checkout page, email it to the shop and send the customer a confirmation.
     *
     * Product names, images and the bill are taken from the catalogue, not the browser.
     * Each unit price was checked against the product's listed prices during validation.
     * An order placed while signed in is saved to the customer's account.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $details = $request->validated('details');
        $products = $request->products();

        $items = array_map(fn (array $item): array => [
            'id' => $item['id'],
            'name' => $products[$item['id']]->name,
            'options' => $item['options'] ?? '',
            'qty' => (int) $item['qty'],
            'price' => (int) ($item['price'] ?? 0),
            'image' => $products[$item['id']]->images[0] ?? null,
        ], $request->validated('items'));

        $bill = OrderBill::calculate($items, $request->validated('bill.code'));

        $order = Order::create([
            'customer_id' => $request->user('customer')?->id,
            'reference' => Order::newReference(),
            'name' => $details['name'],
            'phone' => $details['phone'],
            'email' => $details['email'],
            'company' => $details['company'] ?? null,
            'address' => $details['address'],
            'city' => $details['city'],
            'state' => $details['state'],
            'pin' => $details['pin'],
            'gstin' => $details['gstin'] ?? null,
            'details' => $details,
            'items' => $items,
            'bill' => $bill,
            'total' => $bill['total'],
            'ip_address' => $request->ip(),
        ]);

        MailAfterResponse::to(config('shop.notify_email'), new OrderReceived($order));
        MailAfterResponse::to($order->email, new OrderConfirmation($order));

        return response()->json(['reference' => $order->reference, 'bill' => $bill], 201);
    }
}
