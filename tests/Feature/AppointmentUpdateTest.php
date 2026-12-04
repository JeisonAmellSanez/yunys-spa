<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkerSpecialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_can_update_an_appointment_for_its_inactive_service(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $service = Service::query()->create([
            'category' => 'Uñas',
            'name' => 'Servicio inactivo',
            'price' => 70000,
            'active' => false,
        ]);
        WorkerSpecialty::query()->create([
            'user_id' => $worker->id,
            'category' => $service->category,
            'is_primary' => true,
        ]);
        $startsAt = now(config('app.timezone'))->addDay()->setTime(10, 0);
        $endsAt = $startsAt->copy()->addHour();
        $appointment = Appointment::query()->create([
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'client_name' => 'Cliente original',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'amount' => 70000,
            'extra_charge' => 0,
            'status' => 'scheduled',
        ]);

        $this->actingAs($worker)
            ->put(route('appointments.update', $appointment), [
                'service_id' => $service->id,
                'client_name' => 'Cliente actualizado',
                'appointment_date' => $startsAt->format('Y-m-d'),
                'start_time' => $startsAt->format('H:i'),
                'end_time' => $endsAt->format('H:i'),
                'amount' => 70000,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Cita actualizada.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'client_name' => 'Cliente actualizado',
            'service_id' => $service->id,
        ]);
    }
}
