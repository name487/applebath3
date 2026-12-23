<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * List customer accounts, newest first, with a search box.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->withCount(['orders', 'enquiries'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('city', 'like', $like)
                    ->orWhere('company', 'like', $like));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers.index', ['customers' => $customers]);
    }

    /**
     * Show a customer's details with their orders, enquiries and wishlist.
     */
    public function show(Customer $customer): View
    {
        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->latest()->get(),
            'enquiries' => $customer->enquiries()->latest()->get(),
            'wishlist' => Product::whereIn('slug', $customer->wishlistIds())->pluck('name'),
        ]);
    }
}
