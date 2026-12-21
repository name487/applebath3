<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The customer's account overview: their details and latest orders and enquiries.
     */
    public function __invoke(Request $request): View
    {
        $customer = $request->user('customer');

        return view('account.dashboard', [
            'customer' => $customer,
            'orderCount' => $customer->orders()->count(),
            'enquiryCount' => $customer->enquiries()->count(),
            'latestOrders' => $customer->orders()->latest()->limit(5)->get(),
        ]);
    }
}
