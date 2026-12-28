<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Support\OrderBill;
use App\Support\OrderMail;
use App\Support\Razorpay;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Throwable;

class OrderController extends Controller
{
    /**
     * Save an order from the checkout page.
     *
     * Product names, images and the bill are taken from the catalogue, not the browser.
     * Each unit price was checked against the product's listed prices during validation.
     * An order placed while signed in is saved to the customer's account.
     *
     * Cash on delivery: the order is emailed to the shop and the customer straight away.
     * Online payment: a Razorpay order is created first and the browser gets what it needs
     * to open Razorpay Checkout; the emails go once the payment is confirmed.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $details = $request->validated('details');
        $products = $request->products();
        $paymentMethod = PaymentMethod::tryFrom((string) $request->validated('payment_method')) ?? PaymentMethod::Cod;

        $items = array_map(fn (array $item): array => [
            'id' => $item['id'],
            'name' => $products[$item['id']]->name,
            'options' => $item['options'] ?? '',
            'qty' => (int) $item['qty'],
            'price' => (int) ($item['price'] ?? 0),
            'image' => $products[$item['id']]->pictureFor((string) ($item['options'] ?? '')),
        ], $request->validated('items'));

        $bill = OrderBill::calculate($items, $request->validated('bill.code'));
        $reference = Order::newReference();
        $razorpayOrderId = null;

        if ($paymentMethod === PaymentMethod::Razorpay) {
            if ($bill['total'] <= 0) {
                return $this->refusePayment('Online payment is not available for products priced on request. Choose cash on delivery and our team will confirm the price with you.');
            }

            if (! Razorpay::isConfigured()) {
                return $this->refusePayment('Online payment is not available right now. Please choose cash on delivery.');
            }

            try {
                $razorpayOrderId = Razorpay::createOrder($bill['total'], $reference);
            } catch (Throwable $exception) {
                report($exception);

                return $this->refusePayment('Online payment could not be started. Please try again, or choose cash on delivery.', 503);
            }
        }

        $order = Order::create([
            'customer_id' => $request->user('customer')?->id,
            'reference' => $reference,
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
            'payment_method' => $paymentMethod,
            'payment_token' => Str::random(40),
            'razorpay_order_id' => $razorpayOrderId,
            'ip_address' => $request->ip(),
        ]);

        if ($paymentMethod === PaymentMethod::Cod) {
            OrderMail::placed($order);
        }

        return response()->json([
            'reference' => $order->reference,
            'bill' => $bill,
            'payment_token' => $order->payment_token,
            'payment' => $razorpayOrderId ? Razorpay::checkoutOptions($order) : null,
        ], 201);
    }

    /**
     * Answer like a validation error on the payment choice, so the checkout shows the message.
     */
    private function refusePayment(string $message, int $status = 422): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => ['payment_method' => [$message]]], $status);
    }
}
