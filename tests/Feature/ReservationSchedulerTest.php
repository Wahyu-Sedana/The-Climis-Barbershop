<?php

namespace Tests\Feature;

use App\Enums\ReservationStatus;
use App\Models\Barber;
use App\Models\OperatingHour;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\User;
use App\Services\ReservationScheduler;
use Database\Seeders\OperatingHourSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReservationSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private ReservationScheduler $scheduler;

    private Barber $barber;

    private Service $service;

    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-16 08:00:00'));

        $this->seed(OperatingHourSeeder::class);
        $this->scheduler = app(ReservationScheduler::class);
        $this->barber = Barber::factory()->create();
        $this->service = Service::factory()->create(['duration_minutes' => 60]);
        $this->tomorrow = '2026-11-17';
    }

    public function test_slots_follow_operating_hours_and_service_duration(): void
    {
        $slots = $this->scheduler->availableSlots($this->barber, $this->service->duration_minutes, $this->tomorrow);

        $this->assertSame('10:00 - 11:00', $slots['10:00']);
        $this->assertArrayHasKey('20:00', $slots);
        $this->assertArrayNotHasKey('20:30', $slots);
    }

    public function test_booked_slots_are_excluded_but_cancelled_ones_are_not(): void
    {
        Reservation::factory()->create([
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '13:00:00',
            'end_time' => '14:00:00',
        ]);
        Reservation::factory()->status(ReservationStatus::Cancelled)->create([
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '16:00:00',
            'end_time' => '17:00:00',
        ]);

        $slots = $this->scheduler->availableSlots($this->barber, $this->service->duration_minutes, $this->tomorrow);

        $this->assertArrayNotHasKey('12:30', $slots);
        $this->assertArrayNotHasKey('13:00', $slots);
        $this->assertArrayNotHasKey('13:30', $slots);
        $this->assertArrayHasKey('12:00', $slots);
        $this->assertArrayHasKey('14:00', $slots);
        $this->assertArrayHasKey('16:00', $slots);
    }

    public function test_no_slots_on_closed_day_or_past_date(): void
    {
        OperatingHour::query()->where('day_of_week', Carbon::parse($this->tomorrow)->dayOfWeek)->update(['is_open' => false]);

        $this->assertSame([], $this->scheduler->availableSlots($this->barber, $this->service->duration_minutes, $this->tomorrow));
        $this->assertSame([], $this->scheduler->availableSlots($this->barber, $this->service->duration_minutes, '2026-11-10'));
    }

    public function test_past_times_today_are_excluded(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 14:10:00'));

        $slots = $this->scheduler->availableSlots($this->barber, $this->service->duration_minutes, '2026-11-16');

        $this->assertArrayNotHasKey('14:00', $slots);
        $this->assertArrayHasKey('14:30', $slots);
    }

    public function test_book_creates_pending_reservation_with_code_price_and_end_time(): void
    {
        $customer = User::factory()->create();

        $reservation = $this->scheduler->book($customer, [
            'service_ids' => [$this->service->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:30',
        ]);

        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame('11:30:00', $reservation->end_time);
        $this->assertSame($this->service->price, $reservation->price);
        $this->assertStringStartsWith('CLM-', $reservation->code);
    }

    public function test_booking_several_services_adds_up_duration_and_price(): void
    {
        $coloring = Service::factory()->create(['duration_minutes' => 90, 'price' => 150000]);

        $reservation = $this->scheduler->book(User::factory()->create(), [
            'service_ids' => [$this->service->id, $coloring->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
        ]);

        $this->assertSame('12:30:00', $reservation->end_time);
        $this->assertSame($this->service->price + 150000, $reservation->price);
        $this->assertSame([$this->service->id, $coloring->id], $reservation->items()->orderBy('id')->pluck('service_id')->all());
        $this->assertSame($this->service->name.' + '.$coloring->name, $reservation->service_names);
    }

    public function test_combined_duration_must_fit_before_closing_time(): void
    {
        $coloring = Service::factory()->create(['duration_minutes' => 90]);

        $this->expectException(ValidationException::class);

        $this->scheduler->book(User::factory()->create(), [
            'service_ids' => [$this->service->id, $coloring->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '19:00',
        ]);
    }

    public function test_reschedule_replaces_services_and_recalculates_price_and_end_time(): void
    {
        $shaving = Service::factory()->create(['duration_minutes' => 30, 'price' => 30000]);
        $reservation = $this->scheduler->book(User::factory()->create(), [
            'service_ids' => [$this->service->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
        ]);

        $this->scheduler->reschedule($reservation, [
            'service_ids' => [$this->service->id, $shaving->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
        ]);

        $reservation->refresh();
        $this->assertSame('11:30:00', $reservation->end_time);
        $this->assertSame($this->service->price + 30000, $reservation->price);
        $this->assertSame(2, $reservation->items()->count());
    }

    public function test_book_rejects_double_booking(): void
    {
        $data = [
            'service_ids' => [$this->service->id],
            'barber_id' => $this->barber->id,
            'reservation_date' => $this->tomorrow,
            'start_time' => '10:00',
        ];

        $this->scheduler->book(User::factory()->create(), $data);

        $this->expectException(ValidationException::class);

        $this->scheduler->book(User::factory()->create(), [...$data, 'start_time' => '10:30']);
    }
}
