<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Services\ReservationScheduler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00'));
    }

    public function test_new_branch_gets_a_week_of_default_operating_hours_and_a_slug(): void
    {
        $branch = Branch::factory()->create(['name' => 'The Climis Dago', 'slug' => null]);

        $this->assertSame('the-climis-dago', $branch->slug);
        $this->assertSame(7, $branch->operatingHours()->count());
    }

    public function test_slots_use_the_operating_hours_of_the_barbers_branch(): void
    {
        $service = Service::factory()->create(['duration_minutes' => 60]);
        $openBarber = Barber::factory()->create();
        $closedBarber = Barber::factory()->create();
        $tuesday = Carbon::parse('2026-11-17');

        OperatingHour::query()
            ->where('branch_id', $closedBarber->branch_id)
            ->where('day_of_week', $tuesday->dayOfWeek)
            ->update(['is_open' => false]);

        $scheduler = app(ReservationScheduler::class);

        $this->assertNotSame([], $scheduler->availableSlots($openBarber, $service->duration_minutes, $tuesday->toDateString()));
        $this->assertSame([], $scheduler->availableSlots($closedBarber, $service->duration_minutes, $tuesday->toDateString()));
    }

    public function test_reservation_is_stored_with_the_barbers_branch(): void
    {
        $barber = Barber::factory()->create();

        $reservation = app(ReservationScheduler::class)->book(User::factory()->create(), [
            'service_ids' => [Service::factory()->create()->id],
            'barber_id' => $barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '10:00',
        ]);

        $this->assertSame($barber->branch_id, $reservation->branch_id);
        $this->assertSame($barber->branch_id, Reservation::factory()->create(['barber_id' => $barber->id])->branch_id);
    }

    public function test_new_branch_offers_every_active_service(): void
    {
        $active = Service::factory()->create();
        $inactive = Service::factory()->inactive()->create();

        $branch = Branch::factory()->create();

        $this->assertTrue($branch->services->contains($active));
        $this->assertFalse($branch->services->contains($inactive));
    }

    public function test_services_use_the_branch_price_when_set(): void
    {
        $service = Service::factory()->create(['price' => 40000]);
        $barber = Barber::factory()->create();
        $service->branches()->updateExistingPivot($barber->branch_id, ['price' => 45000]);

        $reservation = app(ReservationScheduler::class)->book(User::factory()->create(), [
            'service_ids' => [$service->id],
            'barber_id' => $barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '10:00',
        ]);

        $this->assertSame(45000, $reservation->price);
        $this->assertSame(45000, $reservation->items->first()->price);
    }

    public function test_service_not_offered_at_the_branch_cannot_be_booked(): void
    {
        $barber = Barber::factory()->create();
        $service = Service::factory()->create();
        $service->branches()->detach($barber->branch_id);

        $this->expectException(ValidationException::class);

        app(ReservationScheduler::class)->book(User::factory()->create(), [
            'service_ids' => [$service->id],
            'barber_id' => $barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '10:00',
        ]);
    }

    public function test_landing_page_shows_the_selected_branch_services_and_prices(): void
    {
        $merdeka = Branch::factory()->create(['slug' => 'merdeka']);
        $dago = Branch::factory()->create(['slug' => 'dago']);
        $coloring = Service::factory()->create(['name' => 'Hair Coloring Spesial', 'price' => 150000]);
        $haircut = Service::factory()->create(['name' => 'Haircut Spesial', 'price' => 40000]);
        $coloring->branches()->detach($dago->id);
        $haircut->branches()->updateExistingPivot($dago->id, ['price' => 47000]);

        $this->get('/?cabang=dago')
            ->assertOk()
            ->assertSee('Haircut Spesial')
            ->assertSee('Rp 47.000')
            ->assertDontSee('Hair Coloring Spesial');

        $this->get('/?cabang=merdeka')
            ->assertOk()
            ->assertSee('Hair Coloring Spesial')
            ->assertSee('Rp 40.000');
    }

    public function test_landing_page_shows_the_selected_branch_barbers(): void
    {
        $merdeka = Branch::factory()->create(['name' => 'The Climis Merdeka', 'slug' => 'merdeka']);
        $dago = Branch::factory()->create(['name' => 'The Climis Dago', 'slug' => 'dago']);
        Barber::factory()->create(['branch_id' => $merdeka->id, 'name' => 'Kapster Merdeka']);
        Barber::factory()->create(['branch_id' => $dago->id, 'name' => 'Kapster Dago']);

        $this->get('/?cabang=dago')
            ->assertOk()
            ->assertSee('Cabang Kami')
            ->assertSee('Kapster Dago')
            ->assertDontSee('Kapster Merdeka')
            ->assertSee($dago->address);

        $this->get('/?cabang=merdeka')
            ->assertOk()
            ->assertSee('Kapster Merdeka')
            ->assertDontSee('Kapster Dago');
    }

    public function test_inactive_branches_are_hidden_from_the_landing_page(): void
    {
        Branch::factory()->create(['name' => 'The Climis Aktif']);
        Branch::factory()->inactive()->create(['name' => 'The Climis Tutup']);

        $this->get('/')
            ->assertOk()
            ->assertSee('The Climis Aktif')
            ->assertDontSee('The Climis Tutup');
    }

    public function test_admin_can_open_branch_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $branch = Branch::factory()->create();

        $this->actingAs($admin)->get('/admin/branches')->assertOk()->assertSee($branch->name);
        $this->actingAs($admin)->get('/admin/branches/create')->assertOk();
        $this->actingAs($admin)->get('/admin/branches/'.$branch->id.'/edit')->assertOk();
    }
}
