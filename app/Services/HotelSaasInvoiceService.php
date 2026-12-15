<?php

namespace App\Services;

use App\Support\TranslatesHotelPmsUi;
use App\Models\Hotel;
use App\Models\HotelSaasInvoice;
use App\Models\Plan;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HotelSaasInvoiceService
{
    use TranslatesHotelPmsUi;

    /** @return array<string, mixed> */
    public function uiConfig(): array
    {
        return $this->translateHotelPmsUi(config('hotel_saas_invoices', []));
    }

    public function ensureForHotel(Hotel $hotel): void
    {
        $hotel->loadMissing('plan');
        $plan = $hotel->plan;

        if (! $plan) {
            return;
        }

        $start = ($hotel->created_at ?? now())->copy()->startOfMonth();
        $cursor = $start->copy();
        $today = now()->startOfDay();
        $created = 0;

        while ($cursor->lte($today) && $created < 36) {
            [$periodStart, $periodEnd] = $this->periodBounds($cursor, $plan);

            if ($periodStart->gt($today)) {
                break;
            }

            $this->firstOrCreatePeriodInvoice($hotel, $plan, $periodStart, $periodEnd);
            $cursor = $periodEnd->copy()->addDay()->startOfDay();
            $created++;
        }

        $this->refreshOpenStatuses($hotel);
    }

    public function paginateForHotel(Hotel $hotel, array $filters = []): LengthAwarePaginator
    {
        $this->ensureForHotel($hotel);

        $perPage = (int) ($filters['per_page'] ?? ($this->uiConfig()['default_per_page'] ?? 20));
        $allowed = $this->uiConfig()['per_page_options'] ?? [10, 20, 50];
        if (! in_array($perPage, $allowed, true)) {
            $perPage = (int) ($this->uiConfig()['default_per_page'] ?? 20);
        }

        $query = HotelSaasInvoice::query()
            ->with('plan')
            ->where('hotel_id', $hotel->id)
            ->orderByDesc('invoice_date')
            ->orderByDesc('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('invoice_date', '>=', $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('invoice_date', '<=', $filters['to_date']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function findForHotel(Hotel $hotel, int|string $invoiceId): HotelSaasInvoice
    {
        return HotelSaasInvoice::query()
            ->with('plan')
            ->where('hotel_id', $hotel->id)
            ->findOrFail($invoiceId);
    }

    /** @return array{paid: float, due: float, overdue: float, count: int} */
    public function summaryForHotel(Hotel $hotel): array
    {
        $this->ensureForHotel($hotel);

        $rows = HotelSaasInvoice::query()
            ->where('hotel_id', $hotel->id)
            ->get(['status', 'total']);

        return [
            'count' => $rows->count(),
            'paid' => (float) $rows->where('status', HotelSaasInvoice::STATUS_PAID)->sum('total'),
            'due' => (float) $rows->where('status', HotelSaasInvoice::STATUS_DUE)->sum('total'),
            'overdue' => (float) $rows->where('status', HotelSaasInvoice::STATUS_OVERDUE)->sum('total'),
            'currency' => strtoupper($hotel->currency ?: 'TZS'),
        ];
    }

    private function firstOrCreatePeriodInvoice(
        Hotel $hotel,
        Plan $plan,
        Carbon $periodStart,
        Carbon $periodEnd,
    ): HotelSaasInvoice {
        $existing = HotelSaasInvoice::query()
            ->where('hotel_id', $hotel->id)
            ->whereDate('period_start', $periodStart->toDateString())
            ->whereDate('period_end', $periodEnd->toDateString())
            ->first();

        if ($existing) {
            return $existing;
        }

        $billing = $this->platformBilling();
        $amount = (float) $plan->price;
        $taxPercent = (float) ($billing['tax_percent'] ?? 0);
        $tax = round($amount * ($taxPercent / 100), 2);
        $total = round($amount + $tax, 2);
        $invoiceDate = $periodStart->copy();
        $currency = strtoupper($hotel->currency ?: ($billing['default_currency'] ?? 'TZS'));
        $cycle = $plan->billing_cycle === 'yearly' ? 'yearly' : 'monthly';
        $status = $this->statusForPeriod($periodEnd, $invoiceDate);
        $taxLabel = (string) ($billing['tax_label'] ?? 'VAT');

        return HotelSaasInvoice::query()->create([
            'hotel_id' => $hotel->id,
            'plan_id' => $plan->id,
            'invoice_number' => $this->nextInvoiceNumber($hotel, $invoiceDate),
            'invoice_date' => $invoiceDate->toDateString(),
            'period_start' => $periodStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'description' => $plan->name.' plan — '.$cycle.' subscription',
            'amount' => $amount,
            'tax' => $tax,
            'total' => $total,
            'currency' => $currency,
            'status' => $status,
            'paid_at' => $status === HotelSaasInvoice::STATUS_PAID ? $invoiceDate->copy()->addDays(2) : null,
            'payment_method' => $status === HotelSaasInvoice::STATUS_PAID ? 'Bank Transfer' : null,
            'line_items' => array_values(array_filter([
                [
                    'label' => $plan->name.' ('.$cycle.')',
                    'qty' => 1,
                    'unit_price' => $amount,
                    'total' => $amount,
                ],
                $tax > 0 ? [
                    'label' => $taxLabel.' ('.$taxPercent.'%)',
                    'qty' => 1,
                    'unit_price' => $tax,
                    'total' => $tax,
                ] : null,
            ])),
        ]);
    }

    /** @return array<string, mixed> */
    private function platformBilling(): array
    {
        try {
            return app(PlatformSettingsService::class)->billing();
        } catch (\Throwable) {
            return [
                'invoice_prefix' => 'SAAS',
                'tax_label' => 'VAT',
                'tax_percent' => 0,
                'default_currency' => 'TZS',
            ];
        }
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function periodBounds(Carbon $anchor, Plan $plan): array
    {
        if ($plan->billing_cycle === 'yearly') {
            $start = $anchor->copy()->startOfYear();
            $end = $start->copy()->endOfYear()->startOfDay();

            return [$start, $end];
        }

        $start = $anchor->copy()->startOfMonth();
        $end = $start->copy()->endOfMonth()->startOfDay();

        return [$start, $end];
    }

    private function statusForPeriod(Carbon $periodEnd, Carbon $invoiceDate): string
    {
        $today = now()->startOfDay();

        if ($periodEnd->lt($today->copy()->startOfMonth())) {
            return HotelSaasInvoice::STATUS_PAID;
        }

        if ($invoiceDate->lt($today->copy()->subDays(14)) && $periodEnd->lt($today)) {
            return HotelSaasInvoice::STATUS_OVERDUE;
        }

        if ($periodEnd->lt($today)) {
            return HotelSaasInvoice::STATUS_DUE;
        }

        return HotelSaasInvoice::STATUS_DUE;
    }

    private function refreshOpenStatuses(Hotel $hotel): void
    {
        $today = now()->startOfDay();

        HotelSaasInvoice::query()
            ->where('hotel_id', $hotel->id)
            ->whereIn('status', [HotelSaasInvoice::STATUS_DUE, HotelSaasInvoice::STATUS_OVERDUE])
            ->get()
            ->each(function (HotelSaasInvoice $invoice) use ($today) {
                $dueCutoff = $invoice->invoice_date?->copy()->addDays(14);
                $next = $dueCutoff && $dueCutoff->lt($today)
                    ? HotelSaasInvoice::STATUS_OVERDUE
                    : HotelSaasInvoice::STATUS_DUE;

                if ($invoice->status !== $next) {
                    $invoice->update(['status' => $next]);
                }
            });
    }

    private function nextInvoiceNumber(Hotel $hotel, Carbon $invoiceDate): string
    {
        $billing = $this->platformBilling();
        $stem = preg_replace('/[^A-Z0-9]/i', '', (string) ($billing['invoice_prefix'] ?? 'SAAS')) ?: 'SAAS';
        $prefix = strtoupper($stem).'-'.$invoiceDate->format('Ym').'-';
        $latest = HotelSaasInvoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $seq = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $m)) {
            $seq = ((int) $m[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
