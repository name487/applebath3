<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Product;
use App\Support\Razorpay;
use App\Support\ShiprocketSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    /**
     * Order requests are placed by guests, so anyone may submit one.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The field names match the checkout form in resources/views/pages/checkout.blade.php.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'details' => ['required', 'array'],
            'details.name' => ['required', 'string', 'max:80'],
            'details.company' => ['nullable', 'string', 'max:100'],
            'details.phone' => ['required', 'string', 'regex:/^\+?[0-9 \-]{10,16}$/'],
            'details.email' => ['required', 'email', 'max:100'],
            'details.address' => ['required', 'string', 'max:200'],
            'details.city' => ['required', 'string', 'max:60'],
            'details.state' => ['required', 'string', 'max:60'],
            'details.pin' => ['required', 'string', 'regex:/^[A-Za-z0-9 \-]{4,10}$/'],
            'details.gstin' => ['nullable', 'string', 'regex:/^[0-9A-Za-z]{15}$/'],
            'details.floor' => ['nullable', 'string', 'max:30'],
            'details.lift' => ['nullable', 'string', 'max:60'],
            'details.install' => ['nullable', 'in:Yes'],
            'details.notes' => ['nullable', 'string', 'max:600'],
            'details.ready_water' => ['nullable', 'in:Yes'],
            'details.ready_floor' => ['nullable', 'in:Yes'],
            'details.ready_power' => ['nullable', 'in:Yes'],
            'details.ready_geyser' => ['nullable', 'in:Yes'],
            'details.day' => ['nullable', 'string', 'max:40'],
            'details.slot' => ['nullable', 'string', 'max:40'],
            'details.photos' => ['nullable', 'string', 'max:40'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'string', 'max:60'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.options' => ['nullable', 'string', 'max:300'],
            'items.*.qty' => ['required', 'integer', 'between:1,999'],
            'items.*.price' => ['nullable', 'integer', 'min:0'],
            'items.*.image' => ['nullable', 'string', 'max:255'],

            'bill' => ['nullable', 'array'],
            'bill.subtotal' => ['nullable', 'integer', 'min:0'],
            'bill.code' => ['nullable', 'string', 'max:30'],
            'bill.discount' => ['nullable', 'integer', 'min:0'],
            'bill.rate' => ['nullable', 'numeric', 'between:0,100'],
            'bill.included' => ['nullable', 'boolean'],
            'bill.gst' => ['nullable', 'integer', 'min:0'],
            'bill.total' => ['nullable', 'integer', 'min:0'],

            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ];
    }

    /**
     * The ordered products, keyed by slug, once validation has looked them up.
     *
     * @var Collection<string, Product>|null
     */
    private ?Collection $products = null;

    /**
     * Check every line against the catalogue: the product must still be on sale and the
     * price must be one the website shows for it.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['items', 'items.*'])) {
                    return;
                }

                $products = $this->products();

                /* With cash on delivery turned off, priced carts are paid online. Carts with a
                   "Price on Request" product still come in as order requests. */
                $priced = collect($this->input('items'))->every(fn ($item): bool => (int) ($item['price'] ?? 0) > 0);
                if ($priced && ! ShiprocketSettings::codEnabled() && Razorpay::isConfigured()
                    && PaymentMethod::tryFrom((string) $this->input('payment_method')) !== PaymentMethod::Razorpay) {
                    $validator->errors()->add('payment_method', 'Cash on delivery is not available at the moment. Please pay online.');
                }

                foreach ($this->input('items') as $index => $item) {
                    $product = $products->get($item['id']);

                    if (! $product) {
                        $validator->errors()->add("items.{$index}.id", "{$item['name']} is no longer available. Please remove it from your cart.");
                    } elseif (! $product->offersPrice((int) ($item['price'] ?? 0))) {
                        $validator->errors()->add("items.{$index}.price", "The price of {$product->name} has changed. Please review your cart.");
                    }
                }
            },
        ];
    }

    /**
     * Active products named in the order, keyed by slug.
     *
     * @return Collection<string, Product>
     */
    public function products(): Collection
    {
        return $this->products ??= Product::active()
            ->whereIn('slug', collect($this->input('items'))->pluck('id')->filter()->all())
            ->get()
            ->keyBy('slug');
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'details.name' => 'full name',
            'details.phone' => 'phone',
            'details.email' => 'email address',
            'details.address' => 'street address',
            'details.city' => 'town / city',
            'details.state' => 'state',
            'details.pin' => 'PIN / postal code',
            'details.gstin' => 'GSTIN',
            'items' => 'cart',
        ];
    }
}
