<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkerSpecialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_assigned_worker_can_confirm_their_pending_appointment(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createPendingAppointment($worker);

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Confirmar cita');

        $this->post(route('appointments.review', $appointment), ['decision' => 'approve'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Solicitud aprobada y agregada a la agenda.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $worker->id,
            'event_type' => 'appointment_approved',
            'entity_id' => $appointment->id,
        ]);
    }

    public function test_worker_cannot_confirm_another_workers_appointment_or_reject_their_own(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $otherWorker = User::factory()->create(['role' => 'worker']);
        $ownAppointment = $this->createPendingAppointment($worker);
        $otherAppointment = $this->createPendingAppointment($otherWorker);

        $this->actingAs($worker)
            ->post(route('appointments.review', $ownAppointment), ['decision' => 'reject'])
            ->assertForbidden();

        $this->post(route('appointments.review', $otherAppointment), ['decision' => 'approve'])
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $ownAppointment->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('appointments', [
            'id' => $otherAppointment->id,
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_still_reject_a_pending_appointment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['role' => 'worker']);
        $appointment = $this->createPendingAppointment($worker);

        $this->actingAs($admin)
            ->post(route('admin.appointments.review', $appointment), ['decision' => 'reject'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Solicitud rechazada; el registro se conservó.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'rejected',
        ]);
    }

    private function createPendingAppointment(User $worker): Appointment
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
        $startsAt = now(config('app.timezone'))->addDay();

        return Appointment::query()->create([
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'client_name' => 'Cliente de prueba',
            'client_phone' => '+573001234567',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'amount' => 70000,
            'extra_charge' => 0,
            'status' => 'pending',
        ]);
    }
}
