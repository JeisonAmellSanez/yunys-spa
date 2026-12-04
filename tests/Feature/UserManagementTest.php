<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_deactivate_and_reactivate_a_user_without_deleting_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create();
        $workLog = WorkLog::query()->create([
            'user_id' => $worker->id,
            'service_id' => null,
            'service_name' => 'Servicio histórico',
            'happened_at' => now(config('app.timezone')),
            'amount' => 50000,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $worker))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Usuario desactivado; su historial se conservó.');

        $this->assertDatabaseHas('users', ['id' => $worker->id, 'active' => false]);
        $this->assertDatabaseHas('work_logs', ['id' => $workLog->id, 'user_id' => $worker->id]);
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $admin->id,
            'event_type' => 'user_deactivated',
            'entity_id' => $worker->id,
        ]);

        $this->patch(route('admin.users.toggle', $worker))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Usuario activado.');

        $this->assertDatabaseHas('users', ['id' => $worker->id, 'active' => true]);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->patch(route('admin.users.toggle', $admin))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'active' => true]);
    }

    public function test_admin_can_register_a_service_as_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $service = Service::query()->create([
            'category' => 'Facial',
            'name' => 'Servicio administrativo',
            'price' => 80000,
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('work-logs.store'), [
                'user_id' => $admin->id,
                'service_id' => $service->id,
                'happened_date' => now(config('app.timezone'))->toDateString(),
                'happened_time' => '10:30',
                'amount' => 80000,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('work_logs', [
            'user_id' => $admin->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'happened_at' => now(config('app.timezone'))->toDateString().' 10:30:00',
        ]);
    }

    public function test_worker_can_register_a_service_with_separate_date_and_time_fields(): void
    {
        $worker = User::factory()->create(['role' => 'worker']);
        $service = Service::query()->create([
            'category' => 'Facial',
            'name' => 'Servicio del equipo',
            'price' => 80000,
            'active' => true,
        ]);
        $date = now(config('app.timezone'))->subDay()->toDateString();

        $this->actingAs($worker)
            ->post(route('work-logs.store'), [
                'service_id' => $service->id,
                'happened_date' => $date,
                'happened_time' => '10:30',
                'amount' => 80000,
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('work_logs', [
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'happened_at' => $date.' 10:30:00',
        ]);
    }
}
