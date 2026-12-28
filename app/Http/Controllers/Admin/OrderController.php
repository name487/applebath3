<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Models\ShiprocketLog;
use App\Support\MailAfterResponse;
use App\Support\Shiprocket;
use App\Support\ShiprocketSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    /**
     * List order requests, newest first, with search and a status filter.
     */
    public function index(Request $request): View
    {
        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->latest()->paginate(25)->withQueryString(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    /**
     * Show one order request.
     */
    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => OrderStatus::cases(),
            'package' => Shiprocket::packageFor($order),
            'shiprocketReady' => Shiprocket::isConfigured(),
            'shiprocketOn' => ShiprocketSettings::all()['enabled'],
            'pickupLocation' => ShiprocketSettings::all()['pickup_location'],
            'rates' => session("shiprocket_rates.{$order->id}"),
            'delivery' => Shiprocket::deliveryAddress($order),
            'logCount' => ShiprocketLog::where('order_id', $order->id)->count(),
        ]);
    }

    /**
     * Change the order's status and the team's notes.
     *
     * When the status changes, the customer is emailed unless staff untick "Email the customer".
     * Moving an order back to "New" sends nothing.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $order->fill($request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]));

        if ($order->isDirty('status') && $order->status === OrderStatus::Delivered && ! $order->delivered_at) {
            $order->delivered_at = now();
        }

        $emailCustomer = $order->isDirty('status')
            && $order->status !== OrderStatus::New
            && $request->boolean('notify_customer');

        $order->save();

        if ($emailCustomer) {
            MailAfterResponse::to($order->email, new OrderStatusChanged($order));
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', $emailCustomer ? "Order updated. {$order->email} was emailed about the change." : 'Order updated.');
    }

    /**
     * Record that cash on delivery (or a bank transfer) was received.
     */
    public function markPaid(Order $order): RedirectResponse
    {
        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('admin.orders.show', $order)->with('status', 'This order is already marked as paid.');
        }

        $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now()]);

        return redirect()->route('admin.orders.show', $order)->with('status', 'The order is marked as paid.');
    }

    /**
     * Download the listed orders (same search and filter) as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->latest();

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Status', 'Name', 'Company', 'Phone', 'Email', 'Address', 'City', 'State', 'PIN', 'GSTIN', 'Products', 'Subtotal', 'Discount', 'GST', 'Total', 'Notes']);

            $query->lazy()->each(function (Order $order) use ($out): void {
                fputcsv($out, array_map([self::class, 'csvSafe'], [
                    $order->reference,
                    $order->created_at->timezone(config('shop.timezone'))->format('Y-m-d H:i'),
                    $order->status->label(),
                    $order->name,
                    $order->company,
                    $order->phone,
                    $order->email,
                    $order->address,
                    $order->city,
                    $order->state,
                    $order->pin,
                    $order->gstin,
                    collect($order->items)->map(fn (array $item): string => $item['name'].(filled($item['options'] ?? null) ? " ({$item['options']})" : '')." x {$item['qty']}")->implode('; '),
                    $order->bill['subtotal'] ?? '',
                    $order->bill['discount'] ?? '',
                    $order->bill['gst'] ?? '',
                    $order->total,
                    $order->admin_notes,
                ]));
            });

            fclose($out);
        }, 'orders-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Order>
     */
    private function filtered(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        return Order::query()
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['reference', 'name', 'phone', 'email', 'city', 'company'] as $column) {
                        $query->orWhere($column, 'like', '%'.addcslashes($search, '%_\\').'%');
                    }
                });
            });
    }

    /**
     * Stop spreadsheet programs from running a cell as a formula.
     */
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
