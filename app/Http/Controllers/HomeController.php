<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\LoyaltyProgram;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Public landing page. The `?cabang=` query string selects which branch's barbers, hours and location are shown;
     * without it the oldest (main) branch is shown.
     */
    public function __invoke(Request $request): View
    {
        $branches = Branch::query()
            ->active()
            ->withCount(['barbers' => fn ($query) => $query->active()])
            ->orderBy('id')
            ->get();

        $selectedBranch = $branches->firstWhere('slug', $request->query('cabang')) ?? $branches->first();
        $testimonials = Testimonial::query()->published()->latest()->get();

        return view('home', [
            'services' => $selectedBranch
                ? Service::query()->active()->availableAt($selectedBranch->id)->orderBy('branch_price')->get()
                : collect(),
            'branches' => $branches,
            'selectedBranch' => $selectedBranch,
            'barbers' => $selectedBranch
                ? Barber::query()->active()->where('branch_id', $selectedBranch->id)
                    ->withAvg('reservations', 'rating')
                    ->withCount(['reservations as ratings_count' => fn ($query) => $query->whereNotNull('rating')])
                    ->orderBy('name')
                    ->get()
                : collect(),
            'operatingHours' => $selectedBranch
                ? $selectedBranch->operatingHours()->orderByRaw('CASE WHEN day_of_week = 0 THEN 7 ELSE day_of_week END')->get()
                : collect(),
            'rewardService' => Service::loyaltyReward(),
            'pointsPerReward' => LoyaltyProgram::POINTS_PER_REWARD,
            'testimonials' => $testimonials,
            'averageRating' => $testimonials->isNotEmpty() ? round($testimonials->avg('rating'), 1) : null,
            'galleryImages' => collect(glob(public_path('images/gallery/*.jpg')) ?: [])
                ->map(fn (string $path): string => asset('images/gallery/'.basename($path)))
                ->sort()
                ->values(),
            'contact' => [
                'address' => $selectedBranch?->address ?? config('barbershop.address'),
                'maps_query' => $selectedBranch?->maps_search_query ?? config('barbershop.maps_query'),
                'whatsapp' => $selectedBranch?->whatsapp_number ?? config('barbershop.whatsapp'),
                'instagram' => $selectedBranch?->instagram ?: config('barbershop.instagram'),
                'email' => config('barbershop.email'),
            ],
        ]);
    }
}
