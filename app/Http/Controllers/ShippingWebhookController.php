<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ShiprocketLog;
use App\Support\Shiprocket;
use App\Support\ShiprocketSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tracking updates Shiprocket sends for each scan of a parcel. Shiprocket must send the
 * security token from Shipping, Settings in the x-api-key header. The address avoids the
 * words Shiprocket does not allow in webhook URLs.
 */
class ShippingWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = ShiprocketSettings::all()['webhook_token'];

        if ($token === '' || ! hash_equals($token, (string) $request->header('x-api-key'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $awb = (string) $request->input('awb');
        $order = $awb !== ''
            ? Order::where('awb_code', $awb)->orWhere('return_awb_code', $awb)->first()
            : null;
        $order ??= filled($request->input('order_id')) ? Order::where('reference', (string) $request->input('order_id'))->first() : null;

        ShiprocketLog::create([
            'order_id' => $order?->id,
            'direction' => 'in',
            'method' => 'POST',
            'endpoint' => 'webhook',
            'request' => $request->except([]),
            'status' => 200,
            'response' => $order ? 'Order '.$order->reference : 'No matching order',
        ]);

        if ($order && filled($status = $request->input('current_status') ?? $request->input('shipment_status'))) {
            $isReturn = $awb !== '' && $awb === $order->return_awb_code;
            Shiprocket::applyTracking($order, (string) $status, $request->input('etd'), (array) ($request->input('scans') ?? []), $isReturn);
        }

        /* Shiprocket wants a 200 answer even when the parcel is not ours. */
        return response()->json(['message' => $order ? 'Updated' : 'Ignored', 'reference' => $order?->reference]);
    }
}
