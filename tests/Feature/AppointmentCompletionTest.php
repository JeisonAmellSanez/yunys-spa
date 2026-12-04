<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentCompletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_worker_can_mark_an_started_appointment_as_completed(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($worker, now(config('app.timezone'))->addMinutes(30));

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Marcar realizada');

        $this->actingAs($worker)
            ->post(route('appointments.complete', $appointment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Cita marcada como realizada.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $worker->id,
            'event_type' => 'appointment_completed',
            'entity_type' => 'appointment',
            'entity_id' => $appointment->id,
        ]);

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Realizada')
            ->assertDontSee('Marcar realizada');
    }

    public function test_admin_can_mark_an_ended_appointment_as_completed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($worker);

        $this->actingAs($admin)
            ->post(route('appointments.complete', $appointment))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
    }

    public function test_admin_can_mark_a_started_pending_request_as_completed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($worker, now(config('app.timezone'))->addMinutes(30));
        $appointment->update(['status' => 'pending']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Marcar realizada');

        $this->post(route('appointments.complete', $appointment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Cita marcada como realizada.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $admin->id,
            'event_type' => 'appointment_completed',
            'entity_id' => $appointment->id,
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Realizada')
            ->assertDontSee('Marcar realizada');
    }

    public function test_worker_cannot_mark_a_pending_request_as_completed(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($worker);
        $appointment->update(['status' => 'pending']);

        $this->actingAs($worker)
            ->post(route('appointments.complete', $appointment))
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'pending',
        ]);
    }

    public function test_worker_cannot_complete_another_workers_appointment(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $otherWorker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($otherWorker);

        $this->actingAs($worker)
            ->post(route('appointments.complete', $appointment))
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }

    public function test_future_appointments_cannot_be_marked_as_completed(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createAppointment($worker, now(config('app.timezone'))->addHours(2));

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Marcar realizada');

        $this->actingAs($worker)
            ->from(route('dashboard'))
            ->post(route('appointments.complete', $appointment))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('appointment');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }

    private function createAppointment(User $worker, ?CarbonInterface $endsAt = null): Appointment
    {
        $endsAt ??= now(config('app.timezone'))->subHour();

        return Appointment::query()->create([
            'user_id' => $worker->id,
            'service_id' => null,
            'service_name' => 'Servicio de prueba',
            'client_name' => 'Cliente de prueba',
            'starts_at' => $endsAt->copy()->subHour(),
            'ends_at' => $endsAt,
            'amount' => 70000,
            'extra_charge' => 0,
            'status' => 'scheduled',
        ]);
    }
}
