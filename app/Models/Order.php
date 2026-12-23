<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'customer_id', 'reference', 'invoice_number', 'invoiced_at', 'name', 'phone', 'email', 'company', 'address', 'city', 'state', 'pin', 'gstin',
    'details', 'items', 'bill', 'total', 'ip_address', 'status', 'admin_notes',
    'payment_method', 'payment_status', 'payment_token', 'razorpay_order_id', 'razorpay_payment_id', 'paid_at',
    'shiprocket_order_id', 'shiprocket_shipment_id', 'awb_code', 'courier_name', 'shipping_status', 'label_url',
    'pickup_scheduled_at',
])]
#[Hidden(['payment_token'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'details' => 'array',
            'items' => 'array',
            'bill' => 'array',
            'total' => 'integer',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'invoice_number' => 'integer',
            'invoiced_at' => 'datetime',
            'shiprocket_order_id' => 'integer',
            'shiprocket_shipment_id' => 'integer',
            'pickup_scheduled_at' => 'datetime',
        ];
    }

    /**
     * Generate an unused order reference such as ABT-20261221-K7Q2.
     */
    public static function newReference(): string
    {
        do {
            $reference = 'ABT-'.now(config('shop.timezone'))->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * Whether the customer still has to pay online for this order.
     */
    public function awaitsOnlinePayment(): bool
    {
        return $this->payment_method === PaymentMethod::Razorpay && $this->payment_status === PaymentStatus::Unpaid;
    }

    /**
     * Whether the order may be paid online: it has a price and is not paid or cancelled.
     */
    public function canBePaidOnline(): bool
    {
        return $this->total > 0
            && $this->payment_status === PaymentStatus::Unpaid
            && $this->status !== OrderStatus::Cancelled;
    }

    /**
     * Record a successful online payment. A new order moves to "Confirmed".
     *
     * Returns false when the order was already paid, so the browser and Razorpay's
     * webhook can both report the same payment without sending emails twice.
     */
    public function markPaid(string $razorpayPaymentId): bool
    {
        $updated = static::whereKey($this->getKey())
            ->where('payment_status', '!=', PaymentStatus::Paid->value)
            ->update([
                'payment_method' => PaymentMethod::Razorpay->value,
                'payment_status' => PaymentStatus::Paid->value,
                'razorpay_payment_id' => $razorpayPaymentId,
                'paid_at' => now(),
                'status' => $this->status === OrderStatus::New ? OrderStatus::Confirmed->value : $this->status->value,
                'updated_at' => now(),
            ]);

        $this->refresh();

        return $updated === 1;
    }

    /**
     * Give the order the next invoice number the first time its invoice is made.
     * Later downloads keep the same number and date, as GST rules require.
     */
    public function issueInvoiceNumber(): void
    {
        if ($this->invoice_number) {
            return;
        }

        DB::transaction(function (): void {
            $next = (int) static::max('invoice_number') + 1;

            static::whereKey($this->getKey())->whereNull('invoice_number')
                ->update(['invoice_number' => $next, 'invoiced_at' => now()]);
        });

        $this->refresh();
    }

    /**
     * The invoice number as printed, such as AV-0007.
     */
    public function invoiceLabel(): ?string
    {
        if (! $this->invoice_number) {
            return null;
        }

        return Setting::group('invoice')['prefix'].str_pad((string) $this->invoice_number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * The page where the customer can follow the parcel, once a courier is assigned.
     */
    public function trackingUrl(): ?string
    {
        return $this->awb_code ? 'https://shiprocket.co/tracking/'.rawurlencode($this->awb_code) : null;
    }

    /**
     * The customer account this was sent from, if any.
     *
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
