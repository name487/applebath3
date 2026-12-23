<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to Razorpay's Orders API and checks the signatures Razorpay sends back.
 *
 * @see https://razorpay.com/docs/payments/server-integration/php/
 */
class Razorpay
{
    /**
     * Whether keys are set, so the checkout can offer online payment.
     */
    public static function isConfigured(): bool
    {
        return filled(config('services.razorpay.key')) && filled(config('services.razorpay.secret'));
    }

    /**
     * Create a Razorpay order for an amount in rupees and return its id (order_...).
     *
     * @throws RuntimeException when Razorpay cannot be reached or refuses the order
     */
    public static function createOrder(int $amountInRupees, string $receipt): string
    {
        $response = Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->acceptJson()
            ->timeout(15)
            ->post(config('services.razorpay.base_url').'/orders', [
                'amount' => $amountInRupees * 100,
                'currency' => 'INR',
                'receipt' => $receipt,
                'notes' => ['reference' => $receipt],
            ]);

        if ($response->failed() || ! is_string($response->json('id'))) {
            throw new RuntimeException('Razorpay refused the order: '.($response->json('error.description') ?? $response->status()));
        }

        return $response->json('id');
    }

    /**
     * Refund part or all of a captured payment, in rupees, and return the refund id (rfnd_...).
     * Razorpay sends the money back to the card, UPI or bank the customer paid with.
     *
     * @throws RuntimeException when Razorpay refuses the refund
     */
    public static function refund(string $paymentId, int $amountInRupees, string $reference): string
    {
        $response = Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->acceptJson()
            ->timeout(20)
            ->post(config('services.razorpay.base_url').'/payments/'.rawurlencode($paymentId).'/refund', [
                'amount' => $amountInRupees * 100,
                'notes' => ['reference' => $reference],
            ]);

        if ($response->failed() || ! is_string($response->json('id'))) {
            throw new RuntimeException('Razorpay refused the refund: '.($response->json('error.description') ?? 'error '.$response->status()));
        }

        return $response->json('id');
    }

    /**
     * Check the signature Razorpay Checkout returns after a successful payment.
     */
    public static function paymentSignatureIsValid(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $razorpayOrderId.'|'.$razorpayPaymentId, (string) config('services.razorpay.secret'));

        return hash_equals($expected, $signature);
    }

    /**
     * Check the X-Razorpay-Signature header of a webhook against its raw body.
     */
    public static function webhookSignatureIsValid(string $body, string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /**
     * The settings Razorpay Checkout needs in the browser to take payment for an order.
     *
     * @return array<string, mixed>
     */
    public static function checkoutOptions(Order $order): array
    {
        $site = Catalogue::payload()['site'];

        return [
            'key' => config('services.razorpay.key'),
            'order_id' => $order->razorpay_order_id,
            'amount' => $order->total * 100,
            'currency' => 'INR',
            'name' => $site['brand'] ?? config('app.name'),
            'description' => 'Order '.$order->reference,
            'image' => asset('images/brand/avivo-icon.png'),
            'prefill' => [
                'name' => $order->name,
                'email' => $order->email,
                'contact' => preg_replace('/[^\d+]/', '', $order->phone),
            ],
            'notes' => ['reference' => $order->reference],
            'theme' => ['color' => '#2f3833'],
        ];
    }
}
