<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\User;
use App\Models\WorkLog;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkLogController extends Controller
{
    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'happened_date' => ['required', 'date_format:Y-m-d'],
            'happened_time' => ['required', 'date_format:H:i'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
            'user_id' => [$request->user()->isAdmin() ? 'required' : 'sometimes', 'integer', 'exists:users,id'],
        ]);
        $actor = $request->user();
        $workerId = $actor->isAdmin() ? (int) $data['user_id'] : $actor->id;
        $worker = $actor->isAdmin() && $workerId === $actor->id
            ? $actor
            : User::query()
                ->where('role', 'worker')
                ->where('active', true)
                ->findOrFail($workerId);
        $service = Service::query()->where('active', true)->findOrFail($data['service_id']);
        $happenedAt = $this->happenedAt($data);

        $workLog = DB::transaction(function () use ($data, $worker, $service, $actor, $auditLogger, $happenedAt): WorkLog {
            $log = WorkLog::query()->create([
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'happened_at' => $happenedAt,
                'amount' => $data['amount'],
                'notes' => $data['notes'] ?? null,
            ]);
            $auditLogger->record($actor->id, 'work_created', 'work_log', $log->id, [
                'worker_id' => $worker->id,
            ]);

            return $log;
        });

        return redirect()->route('dashboard')->with('status', 'Actividad registrada.');
    }

    public function update(
        Request $request,
        WorkLog $workLog,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'happened_date' => ['required', 'date_format:Y-m-d'],
            'happened_time' => ['required', 'date_format:H:i'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $worker = User::query()->whereIn('role', ['admin', 'worker'])->findOrFail($data['user_id']);
        $service = Service::query()->findOrFail($data['service_id']);
        $happenedAt = $this->happenedAt($data);

        DB::transaction(function () use ($data, $worker, $service, $workLog, $request, $auditLogger, $happenedAt): void {
            $workLog->update([
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'happened_at' => $happenedAt,
                'amount' => $data['amount'],
                'notes' => $data['notes'] ?? null,
            ]);
            $auditLogger->record($request->user()->id, 'work_updated', 'work_log', $workLog->id, [
                'worker_id' => $worker->id,
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Actividad actualizada.');
    }

    public function destroy(WorkLog $workLog, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($workLog, $auditLogger): void {
            $workLog->delete();
            $auditLogger->record(auth()->id(), 'work_deleted', 'work_log', $workLog->id);
        });

        return redirect()->route('dashboard')->with('status', 'Actividad archivada; su registro de auditoría se conservó.');
    }

    /**
     * @param  array{happened_date: string, happened_time: string}  $data
     */
    private function happenedAt(array $data): CarbonImmutable
    {
        return CarbonImmutable::parse(
            $data['happened_date'].' '.$data['happened_time'],
            config('app.timezone')
        );
    }
}
