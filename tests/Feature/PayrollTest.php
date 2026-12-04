<?php

namespace Tests\Feature;

use App\Models\PayrollPayment;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_calculates_only_worker_manual_logs_in_the_selected_half_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['name' => 'Trabajadora de nómina']);
        $period = $this->previousFirstHalf();

        $includedLog = $this->createWorkLog($worker, $period['start']->addDays(2), 10000);
        $this->createWorkLog($worker, $period['end']->setTime(23, 59), 20000);
        $this->createWorkLog($worker, $period['end']->addDay(), 90000);
        $deletedLog = $this->createWorkLog($worker, $period['start']->addDay(), 70000);
        $deletedLog->delete();
        $this->createWorkLog($admin, $period['start']->addDay(), 500000);

        $this->actingAs($admin)
            ->get(route('admin.payroll.index', ['month' => $period['start']->format('Y-m'), 'half' => '1']))
            ->assertOk()
            ->assertSee('$30.000')
            ->assertSee('$15.000')
            ->assertDontSee('$500.000')
            ->assertSee('Registrar pago');

        $this->assertDatabaseHas('work_logs', ['id' => $includedLog->id]);
    }

    public function test_payroll_paginates_workers_ten_per_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        for ($index = 1; $index <= 11; $index++) {
            User::factory()->create([
                'role' => 'worker',
                'name' => 'Trabajador '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.payroll.index'))
            ->assertOk()
            ->assertSee('Trabajador 01')
            ->assertDontSee('Trabajador 11')
            ->assertSee('payments_page=2', false);

        $this->get(route('admin.payroll.index', ['payments_page' => 2]))
            ->assertOk()
            ->assertSee('Trabajador 11')
            ->assertDontSee('Trabajador 01');
    }

    public function test_admin_can_record_a_quincenal_payment_once_and_preserve_its_snapshot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['name' => 'Trabajadora de nómina']);
        $period = $this->previousFirstHalf();
        $this->createWorkLog($worker, $period['start']->addDays(4), 100001);
        $payload = ['month' => $period['start']->format('Y-m'), 'half' => '1'];

        $this->actingAs($admin)
            ->post(route('admin.payroll.pay', $worker), $payload)
            ->assertRedirect(route('admin.payroll.index', $payload))
            ->assertSessionHas('status', 'Pago quincenal registrado.');

        $payment = PayrollPayment::query()->sole();
        $this->assertSame('100001.00', $payment->service_total);
        $this->assertSame('50000.50', $payment->amount);
        $this->assertSame('50.00', $payment->commission_rate);
        $this->assertSame($admin->id, $payment->paid_by);
        $this->assertSame(1, PayrollPayment::query()
            ->where('user_id', $worker->id)
            ->whereDate('period_start', $period['start']->toDateString())
            ->whereDate('period_end', $period['end']->toDateString())
            ->count());
        $this->assertDatabaseHas('audit_events', [
            'actor_id' => $admin->id,
            'event_type' => 'payroll_paid',
            'entity_id' => $payment->id,
        ]);

        $this->createWorkLog($worker, $period['start']->addDays(5), 50000);
        $this->get(route('admin.payroll.index', $payload))
            ->assertOk()
            ->assertSee('$150.001')
            ->assertSee('$50.000,50')
            ->assertSee('Pagada')
            ->assertDontSee('Registrar pago');

        WorkLog::query()->where('user_id', $worker->id)->get()->each->delete();
        $worker->update(['active' => false]);
        $this->get(route('admin.payroll.index', $payload))
            ->assertOk()
            ->assertSee('Trabajadora de nómina')
            ->assertSee('$50.000,50')
            ->assertSee('Pagada');

        $this->from(route('admin.payroll.index', $payload))
            ->post(route('admin.payroll.pay', $worker), $payload)
            ->assertRedirect(route('admin.payroll.index', $payload))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payroll_payments', 1);
    }

    public function test_workers_cannot_view_or_change_payroll(): void
    {
        $worker = User::factory()->create();
        $otherWorker = User::factory()->create();
        $payload = ['month' => now()->subMonth()->format('Y-m'), 'half' => '1'];

        $this->actingAs($worker)
            ->get(route('admin.payroll.index'))
            ->assertForbidden();

        $this->post(route('admin.payroll.pay', $otherWorker), $payload)
            ->assertForbidden();
    }

    public function test_admin_cannot_pay_a_quincena_before_it_ends(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create();
        $payload = ['month' => now(config('app.timezone'))->format('Y-m'), 'half' => '2'];

        $this->actingAs($admin)
            ->from(route('admin.payroll.index'))
            ->post(route('admin.payroll.pay', $worker), $payload)
            ->assertRedirect(route('admin.payroll.index'))
            ->assertSessionHasErrors('period');

        $this->assertDatabaseCount('payroll_payments', 0);
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    private function previousFirstHalf(): array
    {
        $monthStart = CarbonImmutable::now(config('app.timezone'))->subMonth()->startOfMonth();

        return [
            'start' => $monthStart,
            'end' => $monthStart->addDays(14),
        ];
    }

    private function createWorkLog(User $user, CarbonImmutable $happenedAt, int $amount): WorkLog
    {
        return WorkLog::query()->create([
            'user_id' => $user->id,
            'service_id' => null,
            'service_name' => 'Servicio de prueba',
            'happened_at' => $happenedAt,
            'amount' => $amount,
        ]);
    }
}
