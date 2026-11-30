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

        $stats = ['total' => $modelClass::count()];
        foreach (['live', 'scheduled', 'ended'] as $key) {
            $stats[$key] = $applyStatus($modelClass::query(), $key)->count();
        }

        return compact('advertisements', 'stats', 'search', 'status');
    }
}
