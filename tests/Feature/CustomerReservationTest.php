<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Filament\Pelanggan\Resources\Reservations\Pages\CreateReservation;
use App\Filament\Pelanggan\Resources\Reservations\Pages\ListReservations;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\OperatingHourSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00'));
        $this->seed(OperatingHourSeeder::class);

        $this->customer = User::factory()->create();
        $this->actingAs($this->customer);
        Filament::setCurrentPanel(Filament::getPanel('pelanggan'));
    }

    public function test_customer_can_create_a_reservation(): void
    {
        $service = Service::factory()->create();
        $barber = Barber::factory()->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $barber->branch_id,
                'service_ids' => [$service->id],
                'barber_id' => $barber->id,
                'reservation_date' => '2026-11-17',
                'start_time' => '11:00',
                'notes' => 'Model fade',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $this->customer->id,
            'barber_id' => $barber->id,
            'start_time' => '11:00:00',
            'status' => ReservationStatus::Pending->value,
            'down_payment' => 0,
        ]);
    }

    public function test_customer_can_book_several_services_in_one_reservation(): void
    {
        $haircut = Service::factory()->create(['price' => 40000, 'duration_minutes' => 30]);
        $coloring = Service::factory()->create(['price' => 150000, 'duration_minutes' => 90]);
        $barber = Barber::factory()->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $barber->branch_id,
                'service_ids' => [$haircut->id, $coloring->id],
                'barber_id' => $barber->id,
                'reservation_date' => '2026-11-17',
                'start_time' => '11:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $reservation = Reservation::sole();

        $this->assertSame(190000, $reservation->price);
        $this->assertSame('13:00:00', $reservation->end_time);
        $this->assertSame(2, $reservation->items()->count());
    }

    public function test_down_payment_proof_is_required_when_the_branch_asks_for_it(): void
    {
        $service = Service::factory()->create(['price' => 40000]);
        $barber = Barber::factory()->for(Branch::factory()->withDownPayment(20000))->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $barber->branch_id,
                'service_ids' => [$service->id],
                'barber_id' => $barber->id,
                'reservation_date' => '2026-11-17',
                'start_time' => '11:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['payment_proof' => 'required']);

        $this->assertSame(0, Reservation::count());
    }

    public function test_reservation_with_down_payment_proof_stores_the_amount_and_file(): void
    {
        Storage::fake('local');
        $service = Service::factory()->create(['price' => 40000]);
        $barber = Barber::factory()->for(Branch::factory()->withDownPayment(20000))->create();

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $barber->branch_id,
                'service_ids' => [$service->id],
                'barber_id' => $barber->id,
                'reservation_date' => '2026-11-17',
                'start_time' => '11:00',
                'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $reservation = Reservation::sole();

        $this->assertSame(20000, $reservation->down_payment);
        $this->assertSame(20000, $reservation->remaining_payment);
        $this->assertNotNull($reservation->payment_proof);
        Storage::disk('local')->assertExists($reservation->payment_proof);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reservations/'.$reservation->id)
            ->assertOk()
            ->assertSee('Bukti Transfer DP')
            ->assertSee('Sisa Bayar di Tempat');
    }

    public function test_down_payment_never_exceeds_the_total_price(): void
    {
        $branch = Branch::factory()->withDownPayment(50000)->create();

        $this->assertSame(30000, $branch->downPaymentFor(30000));
        $this->assertSame(50000, $branch->downPaymentFor(90000));
    }

    public function test_customer_cannot_book_a_taken_slot(): void
    {
        $service = Service::factory()->create();
        $barber = Barber::factory()->create();
        Reservation::factory()->create([
            'barber_id' => $barber->id,
            'reservation_date' => '2026-11-17',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
        ]);

        Livewire::test(CreateReservation::class)
            ->fillForm([
                'branch_id' => $barber->branch_id,
                'service_ids' => [$service->id],
                'barber_id' => $barber->id,
                'reservation_date' => '2026-11-17',
                'start_time' => '11:00',
            ])
            ->call('create')
            ->assertHasFormErrors(['start_time']);

        $this->assertSame(1, Reservation::count());
    }

    public function test_customer_only_sees_own_reservations(): void
    {
        $own = Reservation::factory()->create(['user_id' => $this->customer->id]);
        $other = Reservation::factory()->create();

        Livewire::test(ListReservations::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$other]);

        $this->get('/pelanggan/reservations/'.$other->id)->assertNotFound();
    }

    public function test_customer_can_cancel_upcoming_reservation(): void
    {
        $reservation = Reservation::factory()->create(['user_id' => $this->customer->id]);

        Livewire::test(ListReservations::class)
            ->callTableAction('cancel', $reservation, ['cancellation_reason' => 'Ada keperluan mendadak'])
            ->assertHasNoTableActionErrors();

        $this->assertSame(ReservationStatus::Cancelled, $reservation->fresh()->status);
    }

    public function test_customer_can_rate_a_completed_reservation_once(): void
    {
        $reservation = Reservation::factory()->status(ReservationStatus::Completed)->create(['user_id' => $this->customer->id]);

        Livewire::test(ListReservations::class)
            ->callTableAction('review', $reservation, ['rating' => 4, 'review' => 'Rapi dan cepat'])
            ->assertHasNoTableActionErrors();

        $reservation->refresh();
        $this->assertSame(4, $reservation->rating);
        $this->assertSame('Rapi dan cepat', $reservation->review);
        $this->assertNotNull($reservation->reviewed_at);

        Livewire::test(ListReservations::class)->assertTableActionHidden('review', $reservation);
    }

    public function test_rating_is_only_offered_for_completed_reservations(): void
    {
        $upcoming = Reservation::factory()->status(ReservationStatus::Confirmed)->create(['user_id' => $this->customer->id]);

        Livewire::test(ListReservations::class)->assertTableActionHidden('review', $upcoming);
    }
}
