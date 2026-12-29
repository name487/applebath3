<?php

namespace App\Providers;

use App\Enums\EnquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PostType;
use App\Enums\ServiceRequestStatus;
use App\Http\Middleware\GuardForms;
use App\Models\Banner;
use App\Models\Certificate;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Post;
use App\Models\ServiceRequest;
use App\Models\SuspiciousIp;
use App\Support\Catalogue;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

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
        $this->rateLimits();
        Blade::directive('formguard', fn (): string => '<?php echo \\App\\Http\\Middleware\\GuardForms::fields(); ?>');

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
                'blockedIps' => SuspiciousIp::where(fn ($query) => $query->where('blocked_forever', true)->orWhere('blocked_until', '>', now()))->count(),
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

    /**
     * How many forms one address may send. A visitor who goes over is saved under
     * Security in the admin panel, and blocked after a few times.
     */
    private function rateLimits(): void
    {
        $refuse = fn (Request $request, array $headers): Response => tap(
            GuardForms::refuse($request, 429, 'Too many attempts. Please wait a minute and try again.'),
            function (Response $response) use ($request, $headers): void {
                SuspiciousIp::record($request, 'rate_limit');
                $response->headers->add($headers);
            },
        );
        $ip = fn (Request $request): string => (string) $request->ip();
        $emailAndIp = fn (Request $request): string => Str::lower((string) $request->input('email')).'|'.$request->ip();

        RateLimiter::for('enquiries', fn (Request $request): array => [
            Limit::perMinute(5)->by('enquiries:'.$ip($request))->response($refuse),
            Limit::perDay(40)->by('enquiries-day:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('orders', fn (Request $request): array => [
            Limit::perMinute(10)->by('orders:'.$ip($request))->response($refuse),
            Limit::perDay(60)->by('orders-day:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('payments', fn (Request $request): Limit => Limit::perMinute(20)->by('payments:'.$ip($request))->response($refuse));
        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login:'.$emailAndIp($request))->response($refuse),
            Limit::perMinute(20)->by('login-ip:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('register', fn (Request $request): array => [
            Limit::perMinute(5)->by('register:'.$ip($request))->response($refuse),
            Limit::perHour(20)->by('register-hour:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('password-reset', fn (Request $request): array => [
            Limit::perMinute(5)->by('reset:'.$emailAndIp($request))->response($refuse),
            Limit::perHour(20)->by('reset-hour:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('admin-login', fn (Request $request): array => [
            Limit::perMinute(5)->by('admin-login:'.$emailAndIp($request))->response($refuse),
            Limit::perMinute(15)->by('admin-login-ip:'.$ip($request))->response($refuse),
        ]);
        RateLimiter::for('service-requests', fn (Request $request): Limit => Limit::perMinute(10)->by('requests:'.$ip($request))->response($refuse));
        RateLimiter::for('account', fn (Request $request): Limit => Limit::perMinute(60)->by('account:'.($request->user('customer')?->id ?? $ip($request)))->response($refuse));
    }
}
