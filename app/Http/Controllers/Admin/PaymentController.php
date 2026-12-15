<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Services\PlatformActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(private PlatformActivityLogger $activity) {}

    public function index(Request $request): View
    {
        $saas = app(\App\Services\HotelSaasInvoiceService::class);
        if ($request->filled('hotel_id')) {
            $hotel = Hotel::query()->with('plan')->find((int) $request->input('hotel_id'));
            if ($hotel) {
                $saas->ensureForHotel($hotel);
            }
        } else {
            Hotel::query()->with('plan')->orderByDesc('id')->limit(50)->get()->each(
                fn (Hotel $hotel) => $saas->ensureForHotel($hotel)
            );
        }

        $query = HotelSaasInvoice::query()
            ->with(['hotel', 'plan'])
            ->latest('invoice_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', (int) $request->input('hotel_id'));
        }

        $invoices = $query->paginate(25)->withQueryString();
        $hotels = Hotel::query()->orderBy('name')->get(['id', 'name']);
        $summary = [
            'paid' => (float) HotelSaasInvoice::query()->where('status', 'paid')->sum('total'),
            'due' => (float) HotelSaasInvoice::query()->where('status', 'due')->sum('total'),
            'overdue' => (float) HotelSaasInvoice::query()->where('status', 'overdue')->sum('total'),
        ];

        return view('admin.payments.index', compact('invoices', 'hotels', 'summary'));
    }

    public function update(Request $request, HotelSaasInvoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['paid', 'due', 'overdue', 'cancelled'])],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $invoice->status = $validated['status'];
        $invoice->payment_method = $validated['payment_method'] ?? $invoice->payment_method;
        $invoice->notes = $validated['notes'] ?? $invoice->notes;
        $invoice->paid_at = $validated['status'] === 'paid'
            ? ($validated['paid_at'] ?? now())
            : null;
        $invoice->save();

        $this->activity->log(
            'saas_invoice.updated',
            'Updated SaaS invoice '.$invoice->invoice_number.' to '.$invoice->status,
            $invoice->hotel,
            $invoice,
            ['status' => $invoice->status]
        );

        return back()->with('success', __('Payment / invoice updated.'));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = HotelSaasInvoice::query()
            ->with(['hotel', 'plan'])
            ->latest('invoice_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('hotel_id')) {
            $query->where('hotel_id', (int) $request->input('hotel_id'));
        }

        $rows = $query->limit(5000)->get();
        $filename = 'saas-payments-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Invoice',
                'Hotel',
                'Plan',
                'Period start',
                'Period end',
                'Total',
                'Currency',
                'Status',
                'Payment method',
                'Paid at',
                'Notes',
            ]);

            foreach ($rows as $invoice) {
                fputcsv($handle, [
                    $invoice->invoice_number,
                    $invoice->hotel?->name ?? '',
                    $invoice->plan?->name ?? '',
                    optional($invoice->period_start)->format('Y-m-d') ?? '',
                    optional($invoice->period_end)->format('Y-m-d') ?? '',
                    number_format((float) $invoice->total, 2, '.', ''),
                    $invoice->currency ?? '',
                    $invoice->status,
                    $invoice->payment_method ?? '',
                    optional($invoice->paid_at)->format('Y-m-d H:i') ?? '',
                    $invoice->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
