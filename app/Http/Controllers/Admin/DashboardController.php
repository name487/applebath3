<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show new work and the latest orders and enquiries.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'newOrders' => Order::where('status', OrderStatus::New)->count(),
            'newEnquiries' => Enquiry::where('status', EnquiryStatus::New)->count(),
            'ordersThisMonth' => Order::where('created_at', '>=', now()->startOfMonth())->count(),
            'activeProducts' => Product::active()->count(),
            'latestOrders' => Order::latest()->limit(8)->get(),
            'latestEnquiries' => Enquiry::latest()->limit(8)->get(),
        ]);
    }
}
