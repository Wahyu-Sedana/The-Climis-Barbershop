<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_shows_services_and_barbers(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Haircut Reguler')
            ->assertSee('Rizky')
            ->assertSee('Kata Pelanggan')
            ->assertSee('Dimas Pratama')
            ->assertSee(config('barbershop.address'));
    }

    public function test_landing_page_hides_unpublished_testimonials(): void
    {
        $hidden = Testimonial::factory()->unpublished()->create(['name' => 'Testimoni Tersembunyi']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee($hidden->name);
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['/admin', '/admin/reservations', '/admin/reservations/create', '/admin/services', '/admin/services/create', '/admin/services/'.Service::first()->id.'/edit', '/admin/barbers', '/admin/operating-hours', '/admin/users', '/admin/testimonials', '/admin/testimonials/create', '/admin/report'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $reservation = Reservation::factory()->withServices(Service::first())->create(['barber_id' => Barber::first()->id]);
        $this->actingAs($admin)->get('/admin/reservations/'.$reservation->id)->assertOk()->assertSee($reservation->code);
        $this->actingAs($admin)->get('/admin/reservations/'.$reservation->id.'/edit')->assertOk();

        $this->actingAs($admin)->get(route('reports.reservations.print'))->assertOk()->assertSee('THE CLIMIS BARBERSHOP');
    }

    public function test_customer_cannot_open_admin_panel_or_report(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/admin')->assertForbidden();
        $this->actingAs($customer)->get(route('reports.reservations.print'))->assertForbidden();
    }

    public function test_customer_can_open_customer_pages(): void
    {
        $customer = User::factory()->create();

        foreach (['/pelanggan', '/pelanggan/reservations', '/pelanggan/reservations/create', '/pelanggan/profile'] as $url) {
            $this->actingAs($customer)->get($url)->assertOk();
        }
    }

    public function test_guest_can_open_customer_registration(): void
    {
        $this->get('/pelanggan/register')->assertOk();
    }
}
