<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Support\OrderMail;
use App\Support\Razorpay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

class PaymentController extends Controller
{
    /**
     * The Razorpay Checkout settings to pay (or try paying again) for an unpaid order.
     *
     * A Razorpay order is made the first time an order placed for cash on delivery is paid online.
     */
    public function start(Request $request, string $reference): JsonResponse
    {
        $order = $this->orderFor($request, $reference);

        if (! $order->canBePaidOnline() || ! Razorpay::isConfigured()) {
            return response()->json(['message' => 'This order cannot be paid online. Please contact us.'], 422);
        }

        if (! $order->razorpay_order_id) {
            try {
                $order->update(['razorpay_order_id' => Razorpay::createOrder($order->total, $order->reference)]);
            } catch (Throwable $exception) {
                report($exception);

                return response()->json(['message' => 'Online payment could not be started. Please try again later.'], 503);
            }
        }

        return response()->json(['payment' => Razorpay::checkoutOptions($order)]);
    }

    /**
     * Confirm a payment reported by Razorpay Checkout in the browser.
     *
     * The signature proves Razorpay took this payment for this order's Razorpay order,
     * so a made-up payment id cannot mark an order as paid.
     */
    public function verify(Request $request, string $reference): JsonResponse
    {
        $order = $this->orderFor($request, $reference);

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:40'],
            'razorpay_payment_id' => ['required', 'string', 'max:40'],
            'razorpay_signature' => ['required', 'string', 'max:128'],
        ]);

        if ($data['razorpay_order_id'] !== $order->razorpay_order_id
            || ! Razorpay::paymentSignatureIsValid($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return response()->json(['message' => 'We could not confirm this payment. If money was taken, contact us with your order reference.'], 422);
        }

        $this->recordPayment($order, $data['razorpay_payment_id']);

        return response()->json(['reference' => $order->reference, 'paid' => true]);
    }

    /**
     * Keep an order whose online payment was not completed, as cash on delivery instead.
     */
    public function cashOnDelivery(Request $request, string $reference): JsonResponse
    {
        $order = $this->orderFor($request, $reference);

        if (! $order->awaitsOnlinePayment()) {
            return response()->json(['message' => 'This order is already paid or set to cash on delivery.'], 422);
        }

        $order->update(['payment_method' => PaymentMethod::Cod]);
        OrderMail::placed($order);

        return response()->json(['reference' => $order->reference, 'paid' => false]);
    }

    /**
     * Razorpay's webhook: records payments the browser could not report, for example
     * when the customer closed the page right after paying.
     *
     * Add https://your-site/razorpay/webhook in Razorpay (Settings > Webhooks) for the
     * payment.captured and order.paid events, with the secret in RAZORPAY_WEBHOOK_SECRET.
     */
    public function webhook(Request $request): Response
    {
        if (! Razorpay::webhookSignatureIsValid($request->getContent(), (string) $request->header('X-Razorpay-Signature'))) {
            return response('Invalid signature', 400);
        }

        $payment = $request->input('payload.payment.entity');

        if (in_array($request->input('event'), ['payment.captured', 'order.paid'], true)
            && is_array($payment) && is_string($payment['order_id'] ?? null) && is_string($payment['id'] ?? null)) {
            $order = Order::where('razorpay_order_id', $payment['order_id'])->first();

            if ($order && (int) ($payment['amount'] ?? 0) === $order->total * 100) {
                $this->recordPayment($order, $payment['id']);
            }
        }

        return response('OK');
    }

    /**
     * Mark the order paid. An order placed for online payment is emailed now; one that was
     * already emailed as cash on delivery and then paid online is not emailed again.
     */
    private function recordPayment(Order $order, string $razorpayPaymentId): void
    {
        $emailsPending = $order->awaitsOnlinePayment();

        if ($order->markPaid($razorpayPaymentId) && $emailsPending) {
            OrderMail::placed($order);
        }
    }

    /**
     * Find the order the browser is asking about. It must send the order's payment token
     * (given when the order was placed), or be signed in as the customer who placed it.
     */
    private function orderFor(Request $request, string $reference): Order
    {
        $order = Order::where('reference', $reference)->firstOrFail();
        $customer = $request->user('customer');
        $token = (string) $request->input('payment_token');

        $allowed = ($order->payment_token && $token !== '' && hash_equals($order->payment_token, $token))
            || ($customer && $order->customer_id === $customer->id);

        abort_unless($allowed, 404);

        return $order;
    }
}
