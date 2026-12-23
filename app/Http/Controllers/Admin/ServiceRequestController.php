<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\ServiceRequestType;
use App\Http\Controllers\Controller;
use App\Mail\ServiceRequestUpdated;
use App\Models\ServiceRequest;
use App\Support\MailAfterResponse;
use App\Support\Razorpay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ServiceRequestController extends Controller
{
    /**
     * Cancel, return and replacement requests, open ones first.
     */
    public function index(Request $request): View
    {
        $status = ServiceRequestStatus::tryFrom((string) $request->query('status'));

        return view('admin.requests.index', [
            'requests' => ServiceRequest::with('order')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderByRaw("case when status in ('pending', 'approved') then 0 else 1 end")
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'statuses' => ServiceRequestStatus::cases(),
        ]);
    }

    /**
     * Answer a request. Approving a cancellation cancels the order. A refund can be sent
     * through Razorpay for orders paid online, or recorded after paying it another way.
     */
    public function update(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $order = $serviceRequest->order;

        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'completed', 'pending'])],
            'reply' => ['nullable', 'string', 'max:2000'],
            'refund_amount' => ['nullable', 'integer', 'min:1', 'max:'.max(1, $order->total)],
        ], [
            'refund_amount.max' => 'The refund cannot be more than the order total.',
        ]);

        $status = ServiceRequestStatus::from($data['status']);
        $refund = (int) ($data['refund_amount'] ?? 0);
        $throughRazorpay = $request->boolean('refund_via_razorpay');

        if ($refund > 0 && $serviceRequest->refund_amount) {
            return back()->withErrors(['refund_amount' => 'A refund was already recorded for this request.']);
        }

        if ($refund > 0 && $throughRazorpay) {
            if ($order->payment_method !== PaymentMethod::Razorpay || $order->payment_status !== PaymentStatus::Paid || ! $order->razorpay_payment_id) {
                return back()->withErrors(['refund_amount' => 'Only orders paid online can be refunded through Razorpay. Pay this refund another way and record it without the Razorpay box.']);
            }

            try {
                $serviceRequest->razorpay_refund_id = Razorpay::refund($order->razorpay_payment_id, $refund, $order->reference);
            } catch (Throwable $exception) {
                report($exception);

                return back()->withErrors(['refund_amount' => $exception->getMessage()]);
            }
        }

        $serviceRequest->fill([
            'status' => $status,
            'reply' => $data['reply'] ?? $serviceRequest->reply,
            'resolved_at' => $status->isOpen() ? null : now(),
        ]);

        if ($refund > 0) {
            $serviceRequest->refund_amount = $refund;
        }

        $changed = $serviceRequest->isDirty(['status', 'reply', 'refund_amount']);
        $serviceRequest->save();

        if ($status === ServiceRequestStatus::Approved && $serviceRequest->type === ServiceRequestType::Cancel) {
            $order->update(['status' => OrderStatus::Cancelled]);
        }

        if ($refund > 0 && $refund >= $order->total && $order->payment_status === PaymentStatus::Paid) {
            $order->update(['payment_status' => PaymentStatus::Refunded]);
        }

        if ($changed && $status !== ServiceRequestStatus::Pending && $request->boolean('notify_customer')) {
            MailAfterResponse::to($order->email, new ServiceRequestUpdated($serviceRequest));
        }

        return redirect()->route('admin.orders.show', $order)->with('status', match (true) {
            $serviceRequest->razorpay_refund_id !== null && $refund > 0 => 'Request updated and the refund was sent through Razorpay.',
            $status === ServiceRequestStatus::Approved && $serviceRequest->type === ServiceRequestType::Cancel => 'Cancellation approved. The order is now cancelled. Cancel it in Shiprocket too if it was sent there.',
            default => 'Request updated.',
        });
    }

    /**
     * Show a photo the customer added. Photos are private, so they are served only to staff.
     */
    public function photo(ServiceRequest $serviceRequest, int $index): StreamedResponse
    {
        $path = $serviceRequest->photoPaths()[$index] ?? null;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
