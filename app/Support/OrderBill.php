<?php

namespace App\Support;

use App\Models\Coupon;
use App\Models\Setting;

/**
 * Works out an order's bill on the server, the same way the checkout page does (public/js/shop.js).
 */
class OrderBill
{
    /**
     * @param  list<array{price: int, qty: int}>  $items
     * @return array{subtotal: int, code: string, discount: int, rate: int|float, included: bool, gst: int, total: int}
     */
    public static function calculate(array $items, ?string $couponCode): array
    {
        $subtotal = 0;

        foreach ($items as $item) {
            if ($item['price'] <= 0) {
                $subtotal = 0;

                break;
            }

            $subtotal += $item['price'] * $item['qty'];
        }

        $coupon = self::usableCoupon($couponCode, $subtotal);
        $discount = $coupon?->discountOn($subtotal) ?? 0;
        $net = $subtotal - $discount;

        $shop = Setting::group('shop');
        $rate = (float) $shop['gst_rate'];
        $included = (bool) $shop['gst_included'];
        $gst = (int) round($included ? $net * $rate / (100 + $rate) : $net * $rate / 100);

        return [
            'subtotal' => $subtotal,
            'code' => $coupon ? $coupon->code : '',
            'discount' => $discount,
            'rate' => floor($rate) === $rate ? (int) $rate : $rate,
            'included' => $included,
            'gst' => $gst,
            'total' => $included ? $net : $net + $gst,
        ];
    }

    /**
     * The coupon, if the code exists, is active and applies to this subtotal.
     */
    private static function usableCoupon(?string $code, int $subtotal): ?Coupon
    {
        if (blank($code) || $subtotal <= 0) {
            return null;
        }

        $coupon = Coupon::active()->where('code', $code)->first();

        return $coupon && $subtotal >= $coupon->min_subtotal ? $coupon : null;
    }
}
