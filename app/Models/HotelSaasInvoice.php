<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotelSaasInvoice extends Model
{
    public const STATUS_PAID = 'paid';

    public const STATUS_DUE = 'due';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'hotel_id',
        'plan_id',
        'invoice_number',
        'invoice_date',
        'period_start',
        'period_end',
        'description',
        'amount',
        'tax',
        'total',
        'currency',
        'status',
        'paid_at',
        'payment_method',
        'notes',
        'line_items',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'line_items' => 'array',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function statusLabel(): string
    {
        return (string) (config('hotel_saas_invoices.statuses.'.$this->status.'.label') ?? ucfirst($this->status));
    }

    public function statusBadgeClass(): string
    {
        return (string) (config('hotel_saas_invoices.statuses.'.$this->status.'.badge') ?? 'badge-secondary');
    }

    public function periodLabel(): string
    {
        return $this->period_start?->format('d M Y').' → '.$this->period_end?->format('d M Y');
    }

    public function amountLabel(): string
    {
        return number_format((float) $this->total, 2).' '.strtoupper($this->currency ?: 'TZS');
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_DUE, self::STATUS_OVERDUE], true);
    }
}
