<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Shared listing logic for advert models that have title, startDate and endDate columns.
 */
trait ListsScheduledAdverts
{
    protected function scheduledAdvertListing(string $modelClass, Request $request): array
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $today  = now()->toDateString();

        $applyStatus = function ($query, $status) use ($today) {
            switch ($status) {
                case 'live':
                    return $query->whereDate('startDate', '<=', $today)->whereDate('endDate', '>=', $today);
                case 'scheduled':
                    return $query->whereDate('startDate', '>', $today);
                case 'ended':
                    return $query->whereDate('endDate', '<', $today);
            }
            return $query;
        };

        $advertisements = $modelClass::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'LIKE', "%{$search}%"))
            ->when(in_array($status, ['live', 'scheduled', 'ended'], true), fn ($q) => $applyStatus($q, $status))
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        // One round trip for all four counts.
        $agg = $modelClass::query()->selectRaw(
            'COUNT(*) AS total,
             SUM(DATE(startDate) <= ? AND DATE(endDate) >= ?) AS live,
             SUM(DATE(startDate) > ?) AS scheduled,
             SUM(DATE(endDate) < ?) AS ended',
            [$today, $today, $today, $today]
        )->toBase()->first();
        $stats = [
            'total'     => (int) $agg->total,
            'live'      => (int) $agg->live,
            'scheduled' => (int) $agg->scheduled,
            'ended'     => (int) $agg->ended,
        ];

        return compact('advertisements', 'stats', 'search', 'status');
    }
}
