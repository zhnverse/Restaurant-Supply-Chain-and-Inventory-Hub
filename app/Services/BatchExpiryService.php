<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientBatch;
use Illuminate\Database\Eloquent\Builder;

/**
 * F2 — Batch expiry monitoring.
 *
 * One place that decides which batches are expired, critical, in the
 * warning window or fresh, so the list filters and the count cards on
 * the batch page always agree with each other.
 */
class BatchExpiryService
{
    /** Warning windows (in days) a user may choose on the batch page. */
    public const WINDOWS = [3, 7, 14, 30];

    public const DEFAULT_WINDOW = 7;

    /** A batch expiring within this many days is shown as critical. */
    public const CRITICAL_DAYS = 3;

    /** Turn the ?window= value into an allowed window; anything else falls back to the default. */
    public function window(mixed $value): int
    {
        $days = filter_var($value, FILTER_VALIDATE_INT);

        return in_array($days, self::WINDOWS, true) ? $days : self::DEFAULT_WINDOW;
    }

    /**
     * Batches for one filter tab, soonest expiry first, batches without
     * an expiry date last. An unknown or empty status returns every batch.
     */
    public function query(?string $status, int $window): Builder
    {
        $today = now()->toDateString();
        $query = IngredientBatch::with('ingredient');

        match ($status) {
            // Expired = expiry date before today. A batch expiring today is still usable.
            'expired' => $query->whereNotNull('expiry_date')
                ->where('remaining_quantity', '>', 0)
                ->whereDate('expiry_date', '<', $today),

            'critical' => $this->expiringWithin($query, self::CRITICAL_DAYS),

            'warning' => $this->expiringWithin($query, $window),

            'fresh' => $query->where(fn (Builder $q) => $q
                ->whereNull('expiry_date')
                ->orWhereDate('expiry_date', '>', now()->addDays($window)->toDateString())),

            default => null,
        };

        return $query->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC');
    }

    /**
     * Batches expiring from today up to and including the last day of the window.
     * Used-up batches are left out: there is nothing in them left to spoil.
     *
     * whereDate() compares only the date part. Dates are stored as
     * "2026-12-31 00:00:00", so a plain string comparison with "2026-12-31"
     * would leave out batches expiring on the last day of the window.
     */
    private function expiringWithin(Builder $query, int $days): Builder
    {
        return $query->whereNotNull('expiry_date')
            ->where('remaining_quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString());
    }

    /**
     * Numbers for the count cards. Each count uses the same rule as its
     * filter tab, so clicking a card always shows that many batches.
     *
     * @return array{expired: int, critical: int, warning: int}
     */
    public function counts(int $window): array
    {
        return [
            'expired'  => $this->query('expired', $window)->count(),
            'critical' => $this->query('critical', $window)->count(),
            'warning'  => $this->query('warning', $window)->count(),
        ];
    }

    /**
     * Recorded stock, usable stock and the expired quantity between them,
     * summed over all ingredients.
     *
     * @return array{recorded: float, usable: float, expired: float}
     */
    public function stockTotals(): array
    {
        $ingredients = Ingredient::all();
        $recorded = (float) $ingredients->sum('current_stock');
        $usable = (float) $ingredients->sum('usable_stock');

        return [
            'recorded' => $recorded,
            'usable'   => $usable,
            'expired'  => max(0, $recorded - $usable),
        ];
    }
}
