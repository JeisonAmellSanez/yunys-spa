<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkerSpecialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_public_booking_returns_a_confirmation_and_calculates_the_optional_surcharge(): void
    {
        [$worker, $service] = $this->createWorkerAndService();

        $this->post(route('bookings.store'), $this->bookingData($worker, $service, [
            'special_hours' => '1',
            'start_time' => '08:00',
            'end_time' => '09:00',
            'extra_charge' => '10000',
        ]))
            ->assertRedirect(route('home'))
            ->assertSessionHas('booking_confirmation.total_amount', 80000.0)
            ->assertSessionHas('booking_confirmation.extra_charge', 10000.0);

        $this->assertDatabaseHas('appointments', [
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'amount' => 80000,
            'extra_charge' => 10000,
            'status' => 'pending',
        ]);
    }

    public function test_the_same_worker_cannot_receive_overlapping_bookings_for_the_same_service(): void
    {
        [$worker, $service] = $this->createWorkerAndService();
        $booking = $this->bookingData($worker, $service);

        $this->post(route('bookings.store'), $booking)->assertRedirect(route('home'));
        $this->post(route('bookings.store'), $booking)->assertSessionHasErrors('start_time');

        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_the_same_worker_can_receive_overlapping_bookings_for_different_services(): void
    {
        [$worker, $service] = $this->createWorkerAndService();
        $otherService = Service::query()->create([
            'category' => $service->category,
            'name' => 'Servicio diferente',
            'price' => 40000,
            'active' => true,
        ]);

        $this->post(route('bookings.store'), $this->bookingData($worker, $service))
            ->assertRedirect(route('home'));
        $this->post(route('bookings.store'), $this->bookingData($worker, $otherService))
            ->assertRedirect(route('home'));

        $this->assertSame(2, Appointment::query()->count());
    }

    public function test_public_booking_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post(route('bookings.store'), [])->assertStatus(302);
        }

        $this->post(route('bookings.store'), [])->assertTooManyRequests();
    }

    private function createWorkerAndService(): array
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $service = Service::query()->create([
            'category' => 'Uñas',
            'name' => 'Poli gel barrido',
            'price' => 70000,
            'active' => true,
        ]);
        WorkerSpecialty::query()->create([
            'user_id' => $worker->id,
            'category' => $service->category,
            'is_primary' => true,
        ]);

        return [$worker, $service];
    }

    private function bookingData(User $worker, Service $service, array $overrides = []): array
    {
        return array_merge([
            'service_id' => $service->id,
            'user_id' => $worker->id,
            'client_name' => 'Cliente de prueba',
            'client_phone' => '+57 300 123 4567',
            'appointment_date' => now(config('app.timezone'))->addDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
        ], $overrides);
    }
}
