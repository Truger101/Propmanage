<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property-read RentalUnit $rentalUnit
 * @property-read Tenant $tenant
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 */
#[Fillable([
    'rental_unit_id',
    'tenant_id',
    'start_date',
    'end_date',
    'monthly_rent',
    'deposit_required',
    'deposit_paid',
    'opening_balance',
    'status',
    'notes',
])]
class Lease extends Model
{
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'monthly_rent' => 'decimal:2',
            'deposit_required' => 'decimal:2',
            'deposit_paid' => 'decimal:2',
            'opening_balance' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Lease $lease) {
            if ($lease->status === 'active') {
                $lease->rentalUnit()->update(['status' => 'occupied']);
            } elseif ($lease->status === 'ended') {
                $lease->rentalUnit()->update(['status' => 'vacant']);
            }
        });
    }

    /**
     * @return BelongsTo<RentalUnit, $this>
     */
    public function rentalUnit(): BelongsTo
    {
        return $this->belongsTo(RentalUnit::class);
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return HasMany<RentPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(RentPayment::class);
    }

    public function getDisplayTitleAttribute(): string
    {
        return "{$this->tenant->full_name} ({$this->rentalUnit->property->name} - {$this->rentalUnit->unit_number})";
    }

    public function paidForPeriod(string $period): float
    {
        return (float) $this->payments()->where('billing_period', $period)->sum('amount_paid');
    }

    public function balanceForPeriod(string $period): float
    {
        return max(0, (float) $this->monthly_rent - $this->paidForPeriod($period));
    }

    public function totalArrearsAsOf(): float
    {
        $arrearsThrough = now();

        if ($this->end_date && $this->end_date->lt($arrearsThrough)) {
            $arrearsThrough = $this->end_date->copy();
        }

        $rentDueDay = (int) ($this->rentalUnit->property->user->rent_due_day ?? 5);
        $rentDueDay = min($rentDueDay, $arrearsThrough->daysInMonth);

        if ($arrearsThrough->day < $rentDueDay) {
            $arrearsThrough = $arrearsThrough->subMonth();
        }

        $firstPeriod = $this->start_date->copy()->startOfMonth();
        $lastPeriod = $arrearsThrough->copy()->startOfMonth();
        $totalArrears = (float) $this->opening_balance;

        if ($firstPeriod->gt($lastPeriod)) {
            return max(0, round($totalArrears, 2));
        }

        $paymentsByPeriod = $this->payments()
            ->whereBetween('billing_period', [
                $firstPeriod->format('Y-m'),
                $lastPeriod->format('Y-m'),
            ])
            ->selectRaw('billing_period, SUM(amount_paid) as total_paid')
            ->groupBy('billing_period')
            ->pluck('total_paid', 'billing_period');

        for ($period = $firstPeriod; $period->lte($lastPeriod); $period = $period->addMonth()) {
            $periodPaid = (float) ($paymentsByPeriod->get($period->format('Y-m')) ?? 0);
            $totalArrears += max(0, (float) $this->monthly_rent - $periodPaid);
        }

        return max(0, round($totalArrears, 2));
    }

    public function periodStatus(string $period): string
    {
        $paid = $this->paidForPeriod($period);

        if ($paid >= (float) $this->monthly_rent) {
            return 'paid';
        }

        return $paid > 0 ? 'partial' : 'unpaid';
    }
}
