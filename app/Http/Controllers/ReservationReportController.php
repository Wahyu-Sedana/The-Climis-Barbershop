<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Models\Branch;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationReportController extends Controller
{
    /**
     * Printable reservation report for admins.
     */
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'string'],
            'branch' => ['nullable', 'integer'],
        ]);

        $from = CarbonImmutable::parse($validated['from'] ?? now()->startOfMonth());
        $until = CarbonImmutable::parse($validated['until'] ?? now()->endOfMonth());
        $status = ReservationStatus::tryFrom((string) ($validated['status'] ?? ''));
        $branch = filled($validated['branch'] ?? null) ? Branch::find($validated['branch']) : null;

        $reservations = Reservation::query()
            ->with(['user', 'branch', 'items.service', 'barber'])
            ->whereBetween('reservation_date', [$from->toDateString(), $until->toDateString()])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($branch, fn ($query) => $query->where('branch_id', $branch->id))
            ->orderBy('reservation_date')
            ->orderBy('start_time')
            ->get();

        $completed = $reservations->where('status', ReservationStatus::Completed);

        return view('reports.reservations', [
            'reservations' => $reservations,
            'from' => $from,
            'until' => $until,
            'status' => $status,
            'branch' => $branch,
            'statusCounts' => collect(ReservationStatus::cases())
                ->mapWithKeys(fn (ReservationStatus $case): array => [$case->getLabel() => $reservations->where('status', $case)->count()]),
            'revenue' => $completed->sum('price'),
            'byBranch' => $completed->groupBy('branch.name')->map(fn ($items): array => ['count' => $items->count(), 'revenue' => $items->sum('price')]),
            'byBarber' => $completed->groupBy('barber.name')->map(fn ($items): array => ['count' => $items->count(), 'revenue' => $items->sum('price')]),
            'byService' => $completed->flatMap->items->groupBy('service.name')->map(fn ($items): array => ['count' => $items->count(), 'revenue' => $items->sum('price')]),
            'averageRating' => $completed->whereNotNull('rating')->avg('rating'),
        ]);
    }
}
