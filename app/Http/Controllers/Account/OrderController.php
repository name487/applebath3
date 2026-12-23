<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Razorpay;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * List the customer's orders, newest first.
     */
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user('customer')->orders()->latest()->paginate(10),
        ]);
    }

    /**
     * Show one of the customer's own orders.
     */
    public function show(Request $request, string $reference): View
    {
        /** @var Order $order */
        $order = $request->user('customer')->orders()->where('reference', $reference)->firstOrFail();

        return view('account.orders.show', ['order' => $order, 'onlinePayment' => Razorpay::isConfigured()]);
    }
}
