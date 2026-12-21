<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    /**
     * List coupon codes.
     */
    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => Coupon::orderBy('code')->get()]);
    }

    /**
     * Show the form for a new coupon.
     */
    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon(['type' => CouponType::Percent, 'min_subtotal' => 0, 'is_active' => true]),
            'types' => CouponType::cases(),
        ]);
    }

    /**
     * Save a new coupon.
     */
    public function store(Request $request): RedirectResponse
    {
        $coupon = Coupon::create($this->validated($request, new Coupon));

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} was added.");
    }

    /**
     * Show the form for editing a coupon.
     */
    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'types' => CouponType::cases()]);
    }

    /**
     * Save changes to a coupon.
     */
    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} was saved.");
    }

    /**
     * Delete a coupon.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('status', "Coupon {$coupon->code} was deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Coupon $coupon): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'is_active' => $request->boolean('is_active'),
        ]);

        return $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'amount' => ['required', 'integer', 'min:1', Rule::when($request->input('type') === CouponType::Percent->value, ['max:100'], ['max:10000000'])],
            'min_subtotal' => ['required', 'integer', 'min:0', 'max:100000000'],
            'is_active' => ['boolean'],
        ], ['code.regex' => 'Use only capital letters, numbers, hyphens and underscores.']);
    }
}
