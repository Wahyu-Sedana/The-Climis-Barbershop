<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Filament\Pelanggan\Resources\Reservations\Pages\CreateReservation;
use App\Filament\Pelanggan\Widgets\UpcomingReservation;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Services\LoyaltyProgram;
use App\Services\ReservationScheduler;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class LoyaltyProgramTest extends TestCase
{
    use RefreshDatabase;

    private LoyaltyProgram $loyalty;

    private User $customer;

    private Service $rewardService;

    private Barber $barber;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00'));

        $this->loyalty = app(LoyaltyProgram::class);
        $this->customer = User::factory()->create();
        $this->barber = Barber::factory()->create();
        $this->rewardService = Service::factory()->loyaltyReward()->create(['price' => 40000]);
    }

    public function test_every_completed_paid_reservation_earns_one_point_whatever_the_services(): void
    {
        $this->completedVisits(2);
        Reservation::factory()->status(ReservationStatus::Completed)
            ->withServices($this->rewardService, Service::factory()->create())
            ->create(['user_id' => $this->customer->id, 'barber_id' => $this->barber->id, 'reservation_date' => '2026-11-01']);
        $this->visit(ReservationStatus::Pending);
        $this->visit(ReservationStatus::Confirmed);
        $this->visit(ReservationStatus::Cancelled);

        $this->assertSame(3, $this->loyalty->balance($this->customer));
        $this->assertSame(2, $this->loyalty->missingPoints($this->customer));
    }

    public function test_only_one_service_can_be_the_reward(): void
    {
        $newReward = Service::factory()->loyaltyReward()->create();

        $this->assertFalse($this->rewardService->fresh()->is_loyalty_reward);
        $this->assertTrue(Service::loyaltyReward()->is($newReward));
    }

    public function test_redeeming_makes_the_reward_service_free_and_spends_five_points(): void
    {
        $this->completedVisits(6);
        $shaving = Service::factory()->create(['price' => 30000]);

        $reservation = $this->bookTomorrow([
            'service_ids' => [$this->rewardService->id, $shaving->id],
            'use_loyalty_reward' => true,
        ]);

        $this->assertSame(30000, $reservation->price);
        $this->assertSame(5, $reservation->points_used);
        $this->assertTrue($reservation->items()->where('service_id', $this->rewardService->id)->value('is_loyalty_reward'));
        $this->assertSame(0, $reservation->items()->where('service_id', $this->rewardService->id)->value('price'));
        $this->assertSame(1, $this->loyalty->balance($this->customer));
    }

    public function test_completing_a_free_reservation_does_not_earn_a_point(): void
    {
        $this->completedVisits(5);
        $reservation = $this->bookTomorrow(['use_loyalty_reward' => true]);

        $reservation->update(['status' => ReservationStatus::Completed]);

        $this->assertSame(0, $this->loyalty->balance($this->customer->fresh()));
    }

    public function test_cancelling_a_free_reservation_refunds_the_points(): void
    {
        $this->completedVisits(5);
        $reservation = $this->bookTomorrow(['use_loyalty_reward' => true]);
        $this->assertSame(0, $this->loyalty->balance($this->customer));

        $reservation->update(['status' => ReservationStatus::Cancelled]);

        $this->assertSame(5, $this->loyalty->balance($this->customer));
    }

    public function test_redeeming_with_fewer_than_five_points_is_rejected(): void
    {
        $this->completedVisits(4);

        $this->expectException(ValidationException::class);

        $this->bookTomorrow(['use_loyalty_reward' => true]);
    }

    public function test_redeeming_requires_the_reward_service_in_the_order(): void
    {
        $this->completedVisits(5);

        $this->expectException(ValidationException::class);

        $this->bookTomorrow(['service_ids' => [Service::factory()->create()->id], 'use_loyalty_reward' => true]);
    }

    public function test_customer_can_redeem_points_from_the_booking_form(): void
    {
        $this->completedVisits(5);
        $this->actingAs($this->customer);
        Filament::setCurrentPanel(Filament::getPanel('pelanggan'));

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $this->barber->branch_id,
                'barber_id' => $this->barber->id,
                'reservation_date' => '2026-11-17',
            ])
            ->fillForm(['use_loyalty_reward' => true])
            ->assertSchemaStateSet(['service_ids' => [$this->rewardService->id]])
            ->fillForm(['start_time' => '11:00'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $this->customer->id,
            'start_time' => '11:00:00',
            'price' => 0,
            'points_used' => 5,
        ]);
    }

    public function test_returning_customer_dashboard_shows_the_reward_is_ready(): void
    {
        $this->completedVisits(5);

        $this->actingAs($this->customer);

        Livewire::test(UpcomingReservation::class)
            ->assertSee('5 / 5 poin')
            ->assertSee('Bisa ditukar: '.$this->rewardService->name.' gratis');
    }

    public function test_reward_service_cannot_be_removed_from_a_free_reservation(): void
    {
        $this->completedVisits(5);
        $reservation = $this->bookTomorrow(['use_loyalty_reward' => true]);

        $this->expectException(ValidationException::class);

        app(ReservationScheduler::class)->reschedule($reservation, [
            'service_ids' => [Service::factory()->create()->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '10:00',
        ]);
    }

    public function test_landing_page_explains_the_five_point_reward(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kumpulkan '.LoyaltyProgram::POINTS_PER_REWARD.' poin')
            ->assertSee($this->rewardService->name);
    }

    private function completedVisits(int $count): void
    {
        for ($visit = 0; $visit < $count; $visit++) {
            $this->visit(ReservationStatus::Completed);
        }
    }

    private function visit(ReservationStatus $status): Reservation
    {
        return Reservation::factory()->status($status)->withServices($this->rewardService)->create([
            'user_id' => $this->customer->id,
            'barber_id' => $this->barber->id,
            'reservation_date' => '2026-11-01',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function bookTomorrow(array $overrides = []): Reservation
    {
        return app(ReservationScheduler::class)->book($this->customer, [
            'service_ids' => [$this->rewardService->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '10:00',
            ...$overrides,
        ]);
    }
}
