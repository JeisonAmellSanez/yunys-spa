<?php

namespace App\Http\Controllers;

use App\Models\PayrollPayment;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayrollController extends Controller
{
    private const COMMISSION_RATE = 50.00;

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'half' => ['nullable', 'in:1,2'],
        ]);
        $monthValue = $validated['month'] ?? now(config('app.timezone'))->format('Y-m');
        $half = $validated['half'] ?? (now(config('app.timezone'))->day <= 15 ? '1' : '2');
        [$periodStart, $periodEnd, $periodEndExclusive] = $this->period($monthValue, $half);

        $workTotals = WorkLog::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'worker'))
            ->where('happened_at', '>=', $periodStart)
            ->where('happened_at', '<', $periodEndExclusive)
            ->select('user_id')
            ->selectRaw('SUM(amount) as service_total')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $payments = PayrollPayment::query()
            ->whereDate('period_start', $periodStart->toDateString())
            ->whereDate('period_end', $periodEnd->toDateString())
            ->get()
            ->keyBy('user_id');

        $workerIds = $workTotals->keys()->merge($payments->keys())->unique();
        $workers = User::query()
            ->where('role', 'worker')
            ->where(function ($query) use ($workerIds): void {
                $query->where('active', true);
                if ($workerIds->isNotEmpty()) {
                    $query->orWhereIn('id', $workerIds);
                }
            })
            ->orderBy('name')
            ->paginate(10, ['*'], 'payments_page')
            ->withQueryString()
            ->fragment('payments');

        $rows = $workers->getCollection()->map(function (User $worker) use ($workTotals, $payments): array {
            $totalRecord = $workTotals->get($worker->id);
            $serviceTotal = $totalRecord ? (float) $totalRecord->service_total : 0.0;

            return [
                'worker' => $worker,
                'service_total' => $serviceTotal,
                'commission_due' => round($serviceTotal * self::COMMISSION_RATE / 100, 2),
                'payment' => $payments->get($worker->id),
            ];
        });
        $workers->setCollection($rows);
        $totalServices = (float) $workTotals->sum('service_total');
        $totalPayable = (float) $payments->sum('amount')
            + (float) $workTotals
                ->reject(fn ($total, $userId): bool => $payments->has($userId))
                ->sum('service_total') * self::COMMISSION_RATE / 100;

        return view('dashboard.payroll', [
            'monthValue' => $monthValue,
            'half' => $half,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'periodClosed' => $periodEnd->lessThanOrEqualTo(CarbonImmutable::today(config('app.timezone'))),
            'rows' => $workers,
            'totalServices' => $totalServices,
            'totalPayable' => $totalPayable,
        ]);
    }

    public function pay(Request $request, User $worker, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'half' => ['required', 'in:1,2'],
        ]);
        [$periodStart, $periodEnd, $periodEndExclusive] = $this->period($validated['month'], $validated['half']);

        if ($periodEnd->greaterThan(CarbonImmutable::today(config('app.timezone')))) {
            throw ValidationException::withMessages([
                'period' => 'Solo puedes liquidar una quincena que ya terminó.',
            ]);
        }

        DB::transaction(function () use (
            $request,
            $worker,
            $periodStart,
            $periodEnd,
            $periodEndExclusive,
            $auditLogger
        ): void {
            $worker = User::query()->whereKey($worker->id)->lockForUpdate()->firstOrFail();
            if ($worker->role !== 'worker') {
                abort(404);
            }

            $existingPayment = PayrollPayment::query()
                ->where('user_id', $worker->id)
                ->whereDate('period_start', $periodStart->toDateString())
                ->whereDate('period_end', $periodEnd->toDateString())
                ->exists();
            if ($existingPayment) {
                throw ValidationException::withMessages([
                    'payment' => 'Esta quincena ya fue pagada para este trabajador.',
                ]);
            }

            $serviceTotal = (float) WorkLog::query()
                ->where('user_id', $worker->id)
                ->where('happened_at', '>=', $periodStart)
                ->where('happened_at', '<', $periodEndExclusive)
                ->sum('amount');
            if ($serviceTotal <= 0) {
                throw ValidationException::withMessages([
                    'payment' => 'No hay servicios registrados para liquidar en esta quincena.',
                ]);
            }

            $amount = round($serviceTotal * self::COMMISSION_RATE / 100, 2);
            $payment = PayrollPayment::query()->create([
                'user_id' => $worker->id,
                'paid_by' => $request->user()->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'service_total' => number_format($serviceTotal, 2, '.', ''),
                'commission_rate' => self::COMMISSION_RATE,
                'amount' => number_format($amount, 2, '.', ''),
                'paid_at' => now(),
            ]);

            $auditLogger->record($request->user()->id, 'payroll_paid', 'payroll_payment', $payment->id, [
                'worker_id' => $worker->id,
                'period_start' => $periodStart->toDateString(),
                'period_end' => $periodEnd->toDateString(),
                'service_total' => number_format($serviceTotal, 2, '.', ''),
                'commission_rate' => self::COMMISSION_RATE,
                'amount' => number_format($amount, 2, '.', ''),
            ]);
        });

        return redirect()
            ->route('admin.payroll.index', ['month' => $validated['month'], 'half' => $validated['half']])
            ->with('status', 'Pago quincenal registrado.');
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable, CarbonImmutable}
     */
    private function period(string $month, string $half): array
    {
        $monthStart = CarbonImmutable::parse($month.'-01', config('app.timezone'))->startOfDay();
        $periodStart = $half === '1' ? $monthStart : $monthStart->addDays(15);
        $periodEnd = $half === '1' ? $monthStart->addDays(14) : $monthStart->endOfMonth();

        return [$periodStart, $periodEnd, $periodEnd->addDay()->startOfDay()];
    }
}
