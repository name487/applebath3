<?php

namespace App\Providers;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\ServiceRequestStatus;
use App\Models\Certificate;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Support\Catalogue;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['partials.header', 'partials.footer', 'account.*'], function ($view): void {
            $catalogue = Catalogue::payload();

            $view->with([
                'site' => $catalogue['site'],
                'catalogueCategories' => $catalogue['categories'],
            ]);
        });

        View::composer('pages.home', function ($view): void {
            $view->with('certificates', Certificate::shown()->where('show_on_home', true)->limit(4)->get());
        });

        View::composer('pages.certificates', function ($view): void {
            $view->with('certificates', Certificate::shown()->get());
        });

        View::composer('admin.layout', function ($view): void {
            $view->with([
                'newOrders' => Order::where('status', OrderStatus::New)->count(),
                'newEnquiries' => Enquiry::where('status', EnquiryStatus::New)->count(),
                'openRequests' => ServiceRequest::where('status', ServiceRequestStatus::Pending)->count(),
            ]);
        });

        Paginator::defaultView('admin.partials.pagination');
    }
}
