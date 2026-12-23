<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ServiceRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\ServiceRequest;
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
            'salesThisMonth' => (int) Order::where('payment_status', PaymentStatus::Paid)
                ->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
            'openRequests' => ServiceRequest::where('status', ServiceRequestStatus::Pending)->count(),
            'customers' => Customer::count(),
            'latestOrders' => Order::latest()->limit(8)->get(),
            'latestEnquiries' => Enquiry::latest()->limit(8)->get(),
        ]);
    }
}
