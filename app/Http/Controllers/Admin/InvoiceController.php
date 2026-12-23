<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    /**
     * Download the order's tax invoice as a PDF, giving it an invoice number the first time.
     */
    public function show(Order $order): Response|RedirectResponse
    {
        if (! $order->invoice_number) {
            if ($order->total <= 0) {
                return redirect()->route('admin.orders.show', $order)
                    ->withErrors(['invoice' => 'This order has products priced on request, so there is no total to invoice yet.']);
            }

            if ($order->status === OrderStatus::Cancelled) {
                return redirect()->route('admin.orders.show', $order)
                    ->withErrors(['invoice' => 'A cancelled order cannot be invoiced.']);
            }

            $order->issueInvoiceNumber();
        }

        $invoice = Invoice::for($order);

        return Pdf::loadView('admin.orders.invoice', ['order' => $order, 'invoice' => $invoice])
            ->setPaper('a4')
            ->download('invoice-'.$invoice['number'].'.pdf');
    }
}
