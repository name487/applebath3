<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;

/**
 * The figures and parties printed on an order's tax invoice.
 *
 * GST is split into CGST and SGST when the buyer is in the seller's state,
 * and charged as IGST otherwise.
 */
class Invoice
{
    /**
     * @return array{
     *     number: string, date: string, seller: array<string, string>, buyer: array<string, string|null>,
     *     lines: list<array{name: string, hsn: string, image: string|null, options: string, qty: int, price: int, amount: int}>,
     *     subtotal: int, discount: int, code: string, taxable: int, rate: float|int, included: bool,
     *     taxes: list<array{label: string, amount: int}>, gst: int, total: int, words: string, footer: string,
     *     logo: string|null
     * }
     */
    public static function for(Order $order): array
    {
        $settings = Setting::group('invoice');
        $site = Setting::group('site');
        $bill = $order->bill ?? [];

        $seller = [
            'name' => $settings['seller_name'] ?: $site['company'],
            'address' => $settings['seller_address'] ?: ($site['regdOffice'] ?: $site['salesOffice']),
            'gstin' => strtoupper((string) $settings['seller_gstin']),
            'state' => (string) $settings['seller_state'],
            'phone' => $settings['seller_phone'] ?: $site['phone'],
            'email' => $settings['seller_email'] ?: $site['email'],
        ];

        $subtotal = (int) ($bill['subtotal'] ?? $order->total);
        $discount = (int) ($bill['discount'] ?? 0);
        $rate = $bill['rate'] ?? 0;
        $included = (bool) ($bill['included'] ?? false);
        $gst = (int) ($bill['gst'] ?? 0);
        $taxable = $subtotal - $discount - ($included ? $gst : 0);

        $taxes = self::taxes($order);

        $logo = public_path('images/brand/avivo-logo.png');

        $hsn = Product::whereIn('slug', array_column($order->items, 'id'))->pluck('hsn_code', 'slug')->filter()->all();

        return [
            'number' => (string) $order->invoiceLabel(),
            'date' => ($order->invoiced_at ?? now())->timezone(config('shop.timezone'))->format('j M Y'),
            'seller' => $seller,
            'buyer' => [
                'name' => $order->name,
                'company' => $order->company,
                'address' => $order->address,
                'city' => $order->city,
                'state' => $order->state,
                'pin' => $order->pin,
                'phone' => $order->phone,
                'email' => $order->email,
                'gstin' => $order->gstin ? strtoupper($order->gstin) : null,
            ],
            'lines' => array_map(fn (array $item, ?string $picture): array => [
                'name' => $item['name'],
                'hsn' => (string) ($hsn[$item['id'] ?? ''] ?? ''),
                'image' => MailImage::dataUri($picture, 120),
                'options' => (string) ($item['options'] ?? ''),
                'qty' => (int) $item['qty'],
                'price' => (int) ($item['price'] ?? 0),
                'amount' => (int) ($item['price'] ?? 0) * (int) $item['qty'],
            ], $order->items, $order->itemPictures()),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'code' => (string) ($bill['code'] ?? ''),
            'taxable' => $taxable,
            'rate' => $rate,
            'included' => $included,
            'taxes' => $taxes,
            'gst' => $gst,
            'total' => $order->total,
            'words' => self::words($order->total),
            'footer' => (string) $settings['footer'],
            'logo' => is_file($logo) ? $logo : null,
        ];
    }

    /**
     * The order's GST as it is charged: CGST and SGST (half the rate each) when the buyer is
     * in the seller's state (Settings > Invoice), IGST at the full rate otherwise.
     *
     * @return list<array{label: string, amount: int}>
     */
    public static function taxes(Order $order): array
    {
        $bill = $order->bill ?? [];
        $rate = $bill['rate'] ?? 0;
        $gst = (int) ($bill['gst'] ?? 0);
        $sellerState = trim((string) Setting::group('invoice')['seller_state']);

        if ($sellerState !== '' && strcasecmp($sellerState, trim((string) $order->state)) === 0) {
            return [
                ['label' => 'CGST ('.self::percent($rate / 2).'%)', 'amount' => (int) round($gst / 2)],
                ['label' => 'SGST ('.self::percent($rate / 2).'%)', 'amount' => $gst - (int) round($gst / 2)],
            ];
        }

        return [['label' => 'IGST ('.self::percent($rate).'%)', 'amount' => $gst]];
    }

    /**
     * Rupees in words, in the Indian system: 276120 becomes
     * "Rupees Two Lakh Seventy-Six Thousand One Hundred Twenty Only".
     */
    public static function words(int $rupees): string
    {
        if ($rupees <= 0) {
            return 'Rupees Zero Only';
        }

        $parts = [];

        foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($rupees >= $size) {
                $parts[] = self::belowHundred(intdiv($rupees, $size), $size === 10000000).' '.$name;
                $rupees %= $size;
            }
        }

        if ($rupees > 0) {
            $parts[] = self::belowHundred($rupees);
        }

        return 'Rupees '.implode(' ', $parts).' Only';
    }

    /**
     * Words for 1 to 99. Crores can run past 99, so they are spelled out in full.
     */
    private static function belowHundred(int $number, bool $crores = false): string
    {
        if ($crores && $number > 99) {
            return trim(substr(self::words($number), 7, -5));
        }

        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
            'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($number < 20) {
            return $ones[$number];
        }

        return $tens[intdiv($number, 10)].($number % 10 ? '-'.$ones[$number % 10] : '');
    }

    /**
     * A rate such as 9 or 2.5, without trailing zeros.
     */
    private static function percent(float|int $rate): string
    {
        return rtrim(rtrim(number_format((float) $rate, 2, '.', ''), '0'), '.');
    }
}
