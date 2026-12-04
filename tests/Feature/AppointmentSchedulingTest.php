<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Models\WorkerSpecialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentSchedulingTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_sees_the_manual_appointment_form(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Registrar cita manual')
            ->assertSee('name="appointment_date"', false)
            ->assertSee('name="start_time"', false)
            ->assertSee('name="end_time"', false);

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Registrar cita manual')
            ->assertDontSee('name="appointment_date"', false)
            ->assertDontSee('name="start_time"', false)
            ->assertDontSee('name="end_time"', false);
    }

    public function test_admin_can_schedule_manually_and_workers_cannot_create_manual_appointments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $service = $this->createServiceFor($worker);
        $date = now(config('app.timezone'))->addDay()->toDateString();

        $this->actingAs($admin)
            ->post(route('appointments.store'), [
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'client_name' => 'Cita por teléfono',
                'appointment_date' => $date,
                'start_time' => '10:30',
                'end_time' => '11:30',
                'amount' => 70000,
            ])
            ->assertRedirect(route('dashboard'));

        $this->actingAs($worker)
            ->post(route('appointments.store'), [
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'client_name' => 'Cita no autorizada',
                'appointment_date' => $date,
                'start_time' => '12:00',
                'end_time' => '13:00',
                'amount' => 70000,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'user_id' => $worker->id,
            'client_name' => 'Cita por teléfono',
            'starts_at' => $date.' 10:30:00',
            'ends_at' => $date.' 11:30:00',
        ]);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_admin_manual_appointments_reject_times_outside_the_half_hour_grid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $service = $this->createServiceFor($worker);

        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('appointments.store'), [
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'client_name' => 'Cliente de prueba',
                'appointment_date' => now(config('app.timezone'))->addDay()->toDateString(),
                'start_time' => '10:15',
                'end_time' => '11:00',
                'amount' => 70000,
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_worker_cannot_be_scheduled_for_overlapping_different_services(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $service = $this->createServiceFor($worker);
        $otherService = Service::query()->create([
            'category' => $service->category,
            'name' => 'Otro servicio',
            'price' => 40000,
            'active' => true,
        ]);
        $date = now(config('app.timezone'))->addDay()->toDateString();
        $this->actingAs($admin)
            ->post(route('appointments.store'), [
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'client_name' => 'Primera cita',
                'appointment_date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'amount' => 70000,
            ])
            ->assertRedirect(route('dashboard'));

        $this->from(route('dashboard'))
            ->post(route('appointments.store'), [
                'user_id' => $worker->id,
                'service_id' => $otherService->id,
                'client_name' => 'Cita cruzada',
                'appointment_date' => $date,
                'start_time' => '09:30',
                'end_time' => '10:30',
                'amount' => 40000,
            ])
            ->assertSessionHasErrors('starts_at');

        $this->post(route('appointments.store'), [
            'user_id' => $worker->id,
            'service_id' => $otherService->id,
            'client_name' => 'Cita consecutiva',
            'appointment_date' => $date,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'amount' => 40000,
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('appointments', 2);
    }

    private function createServiceFor(User $worker): Service
    {
        $service = Service::query()->create([
            'category' => 'Uñas',
            'name' => 'Servicio de prueba',
            'price' => 70000,
            'active' => true,
        ]);
        WorkerSpecialty::query()->create([
            'user_id' => $worker->id,
            'category' => $service->category,
            'is_primary' => true,
        ]);

        return $service;
    }
}
