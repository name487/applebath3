<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ShiprocketLog;
use App\Support\Razorpay;
use App\Support\Shiprocket;
use App\Support\ShiprocketException;
use App\Support\ShiprocketSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The Shipping section of the admin panel: delivery summary, failed deliveries (NDR),
 * Shiprocket settings with pickup addresses, and the log of API calls.
 */
class ShippingController extends Controller
{
    public function __construct(private Shiprocket $shiprocket) {}

    /**
     * Delivered, on the way and returned parcels, shipping charges and cash still to collect.
     */
    public function report(): View
    {
        $shipped = Order::whereNotNull('shiprocket_order_id')->get();
        $rto = fn (Order $order): bool => Str::contains((string) $order->shipping_status, ['RTO', 'Return to origin'], true);
        $delivered = $shipped->filter(fn (Order $order): bool => strcasecmp((string) $order->shipping_status, 'Delivered') === 0 || $order->status === OrderStatus::Delivered && ! $rto($order));
        $cancelled = $shipped->filter(fn (Order $order): bool => Str::contains((string) $order->shipping_status, 'Cancel', true));
        $returned = $shipped->filter($rto);
        $onTheWay = $shipped->diff($delivered)->diff($cancelled)->diff($returned);
        $cod = $shipped->filter(fn (Order $order): bool => $order->payment_method === PaymentMethod::Cod && $order->payment_status !== PaymentStatus::Paid)->diff($cancelled)->diff($returned);

        return view('admin.shipping.report', [
            'counts' => [
                'waiting' => Order::whereNull('shiprocket_order_id')->whereIn('status', [OrderStatus::New, OrderStatus::Quoted, OrderStatus::Confirmed])->count(),
                'onTheWay' => $onTheWay->count(),
                'delivered' => $delivered->count(),
                'rto' => $returned->count(),
                'cancelled' => $cancelled->count(),
            ],
            'charges' => $shipped->sum('shipping_charge'),
            'chargesThisMonth' => $shipped->filter(fn (Order $order): bool => $order->created_at->isCurrentMonth())->sum('shipping_charge'),
            'codToCollect' => $cod->diff($delivered)->sum('total'),
            'codDelivered' => $cod->intersect($delivered)->sum('total'),
            'returnedOrders' => $returned->sortByDesc('updated_at')->take(20),
            'onTheWayOrders' => $onTheWay->sortByDesc('updated_at')->take(20),
            'ready' => Shiprocket::isConfigured(),
        ]);
    }

    /**
     * Parcels the courier could not deliver, from Shiprocket.
     */
    public function failedDeliveries(): View
    {
        $rows = [];
        $error = null;

        if (Shiprocket::isConfigured()) {
            try {
                $rows = $this->shiprocket->failedDeliveries();
            } catch (ShiprocketException $exception) {
                $error = $exception->getMessage();
            }
        }

        $orders = Order::whereIn('awb_code', array_column($rows, 'awb'))->get()->keyBy('awb_code');

        return view('admin.shipping.ndr', ['rows' => $rows, 'orders' => $orders, 'error' => $error, 'ready' => Shiprocket::isConfigured()]);
    }

    /**
     * Ask the courier to deliver again, or to bring the parcel back (RTO).
     */
    public function answerFailedDelivery(Request $request, string $awb): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:re-attempt,return'],
            'comments' => ['nullable', 'string', 'max:250'],
        ]);

        try {
            $this->shiprocket->answerFailedDelivery($awb, $data['action'], (string) ($data['comments'] ?? ''), Order::where('awb_code', $awb)->first());
        } catch (ShiprocketException $exception) {
            return back()->withErrors(['shiprocket' => $exception->getMessage()]);
        }

        return back()->with('status', $data['action'] === 'return'
            ? "AWB {$awb} will be returned to the pickup address (RTO)."
            : "The courier will try to deliver AWB {$awb} again.");
    }

    /**
     * Shiprocket settings, the sign-in status, the webhook and the pickup addresses.
     */
    public function settings(): View
    {
        $locations = [];
        $error = null;

        if (Shiprocket::isConfigured()) {
            try {
                $locations = $this->shiprocket->pickupLocations();
            } catch (ShiprocketException $exception) {
                $error = $exception->getMessage();
            }
        }

        return view('admin.shipping.settings', [
            'settings' => ShiprocketSettings::all(),
            'ready' => Shiprocket::isConfigured(),
            'tokenExpiresAt' => Shiprocket::isConfigured() ? $this->shiprocket->tokenExpiresAt() : null,
            'webhookUrl' => route('shipping.webhook'),
            'webhookToken' => ShiprocketSettings::webhookToken(),
            'locations' => $locations,
            'locationsError' => $error,
            'onlinePayment' => Razorpay::isConfigured(),
        ]);
    }

    /**
     * Save the Shiprocket settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $request->merge([
            'enabled' => $request->boolean('enabled'),
            'cod_enabled' => $request->boolean('cod_enabled'),
            'pickup_pincode' => preg_replace('/\D/', '', (string) $request->input('pickup_pincode')),
            'channel_id' => preg_replace('/\D/', '', (string) $request->input('channel_id')),
        ]);

        $data = $request->validate([
            'enabled' => ['boolean'],
            'email' => ['nullable', 'email', 'max:150'],
            'password' => ['nullable', 'string', 'max:150'],
            'pickup_location' => ['required', 'string', 'max:36'],
            'pickup_pincode' => ['nullable', 'digits:6'],
            'channel_id' => ['nullable', 'string', 'max:20'],
            'cod_enabled' => ['boolean'],
        ], [], ['pickup_location' => 'pickup address nickname', 'pickup_pincode' => 'pickup PIN code']);

        if (! $data['cod_enabled'] && ! Razorpay::isConfigured()) {
            return back()->withInput()->withErrors(['cod_enabled' => 'Online payment (Razorpay) is not set up, so cash on delivery must stay on: customers would have no way to pay.']);
        }

        $before = ShiprocketSettings::all();
        ShiprocketSettings::save($data);
        $after = ShiprocketSettings::all();

        if ($after['pickup_location'] !== $before['pickup_location'] && blank($data['pickup_pincode'])) {
            ShiprocketSettings::save(['pickup_pincode' => '']);
        }

        return back()->with('status', 'The Shiprocket settings were saved.');
    }

    /**
     * Sign in to Shiprocket again now, to check the API user.
     */
    public function testConnection(): RedirectResponse
    {
        try {
            $renews = $this->shiprocket->testConnection();
        } catch (ShiprocketException $exception) {
            return back()->withErrors(['shiprocket' => $exception->getMessage()]);
        }

        return back()->with('status', 'Signed in to Shiprocket. The token renews by itself on '.$renews->timezone(config('shop.timezone'))->format('j M Y').'.');
    }

    /**
     * A new webhook security token. The old one stops working.
     */
    public function newWebhookToken(): RedirectResponse
    {
        ShiprocketSettings::save(['webhook_token' => Str::random(40)]);

        return back()->with('status', 'A new webhook token was made. Copy it into Shiprocket, Settings, API, Webhooks.');
    }

    /**
     * Save a new pickup address in Shiprocket.
     */
    public function addPickupLocation(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => substr((string) preg_replace('/\D/', '', (string) $request->input('phone')), -10),
            'pincode' => preg_replace('/\D/', '', (string) $request->input('pincode')),
        ]);

        $location = $request->validate([
            'nickname' => ['required', 'string', 'max:36', 'regex:/^[A-Za-z0-9 _-]+$/'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'digits:10'],
            'address' => ['required', 'string', 'min:10', 'max:200'],
            'city' => ['required', 'string', 'max:60'],
            'state' => ['required', 'string', 'max:60'],
            'pincode' => ['required', 'digits:6'],
            'make_default' => ['nullable', 'boolean'],
        ], [
            'address.min' => 'Shiprocket needs at least 10 characters in the address, with a house or shop number.',
            'nickname.regex' => 'Use letters, numbers, spaces, - and _ in the nickname.',
        ], ['name' => 'contact person']);

        try {
            $this->shiprocket->addPickupLocation($location);
        } catch (ShiprocketException $exception) {
            return back()->withInput()->withErrors(['pickup' => $exception->getMessage()]);
        }

        if ($request->boolean('make_default')) {
            ShiprocketSettings::save(['pickup_location' => $location['nickname'], 'pickup_pincode' => $location['pincode']]);
        }

        return back()->with('status', "The pickup address \"{$location['nickname']}\" was added. Shiprocket may ask you to verify its phone number before it can be used.");
    }

    /**
     * Use a pickup address from Shiprocket for new orders.
     */
    public function useLocation(Request $request): RedirectResponse
    {
        $data = $request->validate(['nickname' => ['required', 'string', 'max:36'], 'pincode' => ['nullable', 'string', 'max:10']]);
        ShiprocketSettings::save(['pickup_location' => $data['nickname'], 'pickup_pincode' => preg_replace('/\D/', '', (string) ($data['pincode'] ?? ''))]);

        return back()->with('status', "New orders will be picked up from \"{$data['nickname']}\".");
    }

    /**
     * Every call to Shiprocket and every webhook from it, newest first.
     */
    public function logs(Request $request): View
    {
        $order = filled($request->query('order')) ? Order::where('reference', $request->query('order'))->first() : null;

        $logs = ShiprocketLog::with('order')
            ->when($order, fn ($query) => $query->where('order_id', $order->id))
            ->when($request->query('errors'), fn ($query) => $query->where(fn ($inner) => $inner->whereNull('status')->orWhere('status', '>=', 400)))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.shipping.logs', ['logs' => $logs, 'order' => $order]);
    }
}
