<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_activities_and_pending_appointments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['name' => 'Trabajadora de prueba']);
        $service = Service::query()->create([
            'category' => 'Uñas',
            'name' => 'Servicio de prueba',
            'price' => 70000,
            'active' => true,
        ]);
        WorkLog::query()->create([
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'happened_at' => now(config('app.timezone')),
            'amount' => 70000,
            'notes' => 'Actividad de prueba',
        ]);
        Appointment::query()->create([
            'user_id' => $worker->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'client_name' => 'Cliente de prueba',
            'client_phone' => '3001234567',
            'starts_at' => now(config('app.timezone'))->addDay(),
            'ends_at' => now(config('app.timezone'))->addDay()->addHour(),
            'amount' => 70000,
            'extra_charge' => 0,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Administración')
            ->assertSee('Actividad de prueba')
            ->assertSee('Cliente de prueba');
    }

    public function test_workers_only_see_their_own_activity(): void
    {
        $worker = User::factory()->create();
        $otherWorker = User::factory()->create();
        foreach ([$worker, $otherWorker] as $account) {
            WorkLog::query()->create([
                'user_id' => $account->id,
                'service_id' => null,
                'service_name' => 'Servicio de prueba',
                'happened_at' => now(config('app.timezone')),
                'amount' => 10000,
                'notes' => $account->id === $worker->id ? 'Actividad propia' : 'Actividad privada de otra persona',
            ]);
        }

        $this->actingAs($worker)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Actividad propia')
            ->assertDontSee('Actividad privada de otra persona');
    }
}
