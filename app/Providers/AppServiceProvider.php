<?php

namespace App\Providers;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PostType;
use App\Enums\ServiceRequestStatus;
use App\Models\Banner;
use App\Models\Certificate;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\ServiceRequest;
use App\Support\Catalogue;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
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
            $view->with([
                'banners' => Banner::shown()->get(),
                'certificates' => Certificate::shown()->where('show_on_home', true)->limit(4)->get(),
                'projects' => Post::shown(PostType::Project)->where('show_on_home', true)->limit(3)->get(),
                'news' => Post::shown(PostType::News)->where('show_on_home', true)->limit(3)->get(),
            ]);
        });

        View::composer('pages.projects', function ($view): void {
            $view->with('projects', Post::shown(PostType::Project)->get());
        });

        View::composer('pages.news', function ($view): void {
            $view->with('news', Post::shown(PostType::News)->get());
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

        $this->brandAccountEmails();
    }

    /**
     * Send the customer's confirm-email and reset-password emails in the AVIVO email design.
     */
    private function brandAccountEmails(): void
    {
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Confirm your email address')
            ->action('Confirm my email', $url)
            ->view('mail.account.action', [
                'heading' => 'Confirm your email address',
                'intro' => 'Hello '.$notifiable->name.', please confirm this email address for your AVIVO account. Orders you placed before signing up then appear in your account.',
                'actionText' => 'Confirm my email',
                'actionUrl' => $url,
                'note' => 'The link works for 60 minutes. If you did not create an account, you can ignore this email.',
            ]));

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]);

            return (new MailMessage)
                ->subject('Choose a new password')
                ->action('Choose a new password', $url)
                ->view('mail.account.action', [
                    'heading' => 'Choose a new password',
                    'intro' => 'Hello '.$notifiable->name.', we received a request to reset the password of your AVIVO account.',
                    'actionText' => 'Choose a new password',
                    'actionUrl' => $url,
                    'note' => 'The link works for '.config('auth.passwords.customers.expire').' minutes. If you did not ask for this, you can ignore this email: your password stays the same.',
                ]);
        });
    }
}
