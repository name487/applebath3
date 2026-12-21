<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Mail\OrderReceived;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderController extends Controller
{
    /**
     * Save an order request from the checkout page and email it to the shop.
     *
     * Prices come from the visitor's browser, so they are recorded as quoted on the
     * website; the team confirms the final price in its written quotation.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $details = $request->validated('details');

        $order = Order::create([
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
            'items' => $request->validated('items'),
            'bill' => $request->validated('bill'),
            'total' => (int) $request->validated('bill.total', 0),
            'ip_address' => $request->ip(),
        ]);

        try {
            Mail::to(config('shop.notify_email'))->send(new OrderReceived($order));
        } catch (Throwable $exception) {
            report($exception);
        }

        return response()->json(['reference' => $order->reference], 201);
    }
}
