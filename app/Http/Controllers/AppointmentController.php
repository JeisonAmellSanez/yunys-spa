<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function store(
        Request $request,
        AppointmentAvailability $availability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:starts_at'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);
        $actor = $request->user();
        $workerId = $actor->isAdmin() ? (int) $data['user_id'] : $actor->id;
        $worker = User::query()->where('role', 'worker')->where('active', true)->findOrFail($workerId);
        $service = Service::query()->where('active', true)->findOrFail($data['service_id']);
        if (! $availability->workerCanPerform($worker->id, $service->category)) {
            throw ValidationException::withMessages([
                'service_id' => 'El trabajador no está habilitado para este servicio.',
            ]);
        }

        $startsAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['starts_at'], config('app.timezone'));
        $endsAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['ends_at'], config('app.timezone'));
        DB::transaction(function () use (
            $worker,
            $service,
            $data,
            $startsAt,
            $endsAt,
            $actor,
            $availability,
            $auditLogger,
        ): void {
            User::query()->whereKey($worker->id)->lockForUpdate()->firstOrFail();
            if ($availability->hasConflict(
                $worker->id,
                $service->id,
                $startsAt->format('Y-m-d H:i:s'),
                $endsAt->format('Y-m-d H:i:s')
            )) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Ese trabajador ya tiene este servicio en el horario seleccionado.',
                ]);
            }

            $appointment = Appointment::query()->create([
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'client_name' => $data['client_name'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'amount' => $data['amount'] ?? 0,
                'extra_charge' => 0,
                'status' => 'scheduled',
            ]);
            $auditLogger->record($actor->id, 'appointment_created', 'appointment', $appointment->id, [
                'worker_id' => $worker->id,
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Cita guardada.');
    }

    public function update(
        Request $request,
        Appointment $appointment,
        AppointmentAvailability $availability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($appointment->status === 'scheduled', 404);
        $actor = $request->user();
        abort_unless($actor->isAdmin() || $appointment->user_id === $actor->id, 403);

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after:starts_at'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'user_id' => ['sometimes', 'required', 'integer', 'exists:users,id'],
        ]);
        $workerId = $actor->isAdmin() ? (int) $data['user_id'] : $actor->id;
        $worker = User::query()->where('role', 'worker')->where('active', true)->findOrFail($workerId);
        $service = Service::query()
            ->where(function ($query) use ($appointment): void {
                $query->where('active', true)->orWhereKey($appointment->service_id);
            })
            ->findOrFail($data['service_id']);
        if (! $availability->workerCanPerform($worker->id, $service->category)) {
            throw ValidationException::withMessages([
                'service_id' => 'El trabajador no está habilitado para este servicio.',
            ]);
        }

        $startsAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['starts_at'], config('app.timezone'));
        $endsAt = CarbonImmutable::createFromFormat('Y-m-d\\TH:i', $data['ends_at'], config('app.timezone'));
        DB::transaction(function () use (
            $appointment,
            $worker,
            $service,
            $data,
            $startsAt,
            $endsAt,
            $actor,
            $availability,
            $auditLogger,
        ): void {
            User::query()->whereKey($worker->id)->lockForUpdate()->firstOrFail();
            if ($availability->hasConflict(
                $worker->id,
                $service->id,
                $startsAt->format('Y-m-d H:i:s'),
                $endsAt->format('Y-m-d H:i:s'),
                $appointment->id
            )) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Ese trabajador ya tiene este servicio en el horario seleccionado.',
                ]);
            }

            $appointment->update([
                'user_id' => $worker->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'client_name' => $data['client_name'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'amount' => $data['amount'],
            ]);
            $auditLogger->record($actor->id, 'appointment_updated', 'appointment', $appointment->id);
        });

        return redirect()->route('dashboard')->with('status', 'Cita actualizada.');
    }

    public function review(
        Request $request,
        Appointment $appointment,
        AppointmentAvailability $availability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);
        abort_unless($appointment->status === 'pending', 404);

        if ($data['decision'] === 'reject') {
            DB::transaction(function () use ($appointment, $request, $auditLogger): void {
                $appointment->update(['status' => 'rejected']);
                $auditLogger->record($request->user()->id, 'appointment_rejected', 'appointment', $appointment->id);
            });

            return redirect()->route('dashboard')->with('status', 'Solicitud rechazada; el registro se conservó.');
        }

        DB::transaction(function () use ($appointment, $request, $availability, $auditLogger): void {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $worker = User::query()->whereKey($appointment->user_id)->lockForUpdate()->first();
            $service = $appointment->service;
            if (! $worker || ! $worker->active || ! $service ||
                ! $availability->workerCanPerform($worker->id, $service->category)) {
                throw ValidationException::withMessages([
                    'appointment' => 'El profesional ya no está habilitado para el servicio solicitado.',
                ]);
            }
            if ($availability->hasConflict(
                $worker->id,
                $appointment->service_id,
                $appointment->starts_at->format('Y-m-d H:i:s'),
                $appointment->ends_at->format('Y-m-d H:i:s'),
                $appointment->id
            )) {
                throw ValidationException::withMessages([
                    'appointment' => 'No se puede aprobar: ya existe una cita cruzada para el mismo trabajador y servicio.',
                ]);
            }

            $appointment->update(['status' => 'scheduled']);
            $auditLogger->record($request->user()->id, 'appointment_approved', 'appointment', $appointment->id);
        });

        return redirect()->route('dashboard')->with('status', 'Solicitud aprobada y agregada a la agenda.');
    }

    public function cancel(
        Request $request,
        Appointment $appointment,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($appointment->status === 'scheduled', 404);
        abort_unless($actor->isAdmin() || $appointment->user_id === $actor->id, 403);

        DB::transaction(function () use ($appointment, $actor, $auditLogger): void {
            $appointment->update(['status' => 'cancelled']);
            $auditLogger->record($actor->id, 'appointment_cancelled', 'appointment', $appointment->id);
        });

        return redirect()->route('dashboard')->with('status', 'Cita cancelada; su registro se conservó.');
    }
}
