<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryStatus;
use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    /**
     * List enquiries, newest first, with search and filters.
     */
    public function index(Request $request): View
    {
        return view('admin.enquiries.index', [
            'enquiries' => $this->filtered($request)->latest()->paginate(25)->withQueryString(),
            'statuses' => EnquiryStatus::cases(),
            'subjects' => Enquiry::query()->distinct()->orderBy('subject')->pluck('subject'),
        ]);
    }

    /**
     * Show one enquiry.
     */
    public function show(Enquiry $enquiry): View
    {
        return view('admin.enquiries.show', [
            'enquiry' => $enquiry,
            'statuses' => EnquiryStatus::cases(),
        ]);
    }

    /**
     * Change the enquiry's status and the team's notes.
     */
    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $enquiry->update($request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ]));

        return redirect()->route('admin.enquiries.show', $enquiry)->with('status', 'Enquiry updated.');
    }

    /**
     * Download the listed enquiries (same search and filters) as a CSV file.
     */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->latest();

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Status', 'Form', 'Name', 'Phone', 'Email', 'City', 'Details', 'Page', 'Notes']);

            $query->lazy()->each(function (Enquiry $enquiry) use ($out): void {
                fputcsv($out, array_map([OrderController::class, 'csvSafe'], [
                    $enquiry->created_at->timezone(config('shop.timezone'))->format('Y-m-d H:i'),
                    $enquiry->status->label(),
                    $enquiry->subject,
                    $enquiry->name,
                    $enquiry->phone,
                    $enquiry->email,
                    $enquiry->city,
                    collect($enquiry->fields)->except(['Name', 'Phone', 'Mobile', 'Email', 'City'])->map(fn (string $value, string $label): string => "{$label}: {$value}")->implode('; '),
                    $enquiry->page,
                    $enquiry->admin_notes,
                ]));
            });

            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return Builder<Enquiry>
     */
    private function filtered(Request $request): Builder
    {
        $search = trim((string) $request->query('q'));
        $status = EnquiryStatus::tryFrom((string) $request->query('status'));
        $subject = (string) $request->query('subject');

        return Enquiry::query()
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($subject !== '', fn (Builder $query) => $query->where('subject', $subject))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['name', 'phone', 'email', 'city', 'subject'] as $column) {
                        $query->orWhere($column, 'like', '%'.addcslashes($search, '%_\\').'%');
                    }
                });
            });
    }
}
