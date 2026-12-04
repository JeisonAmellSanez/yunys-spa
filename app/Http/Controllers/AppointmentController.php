<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\AuditLogger;
use App\Services\BookingAvailability;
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
        BookingAvailability $bookingAvailability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);
        $actor = $request->user();
        $worker = User::query()->where('role', 'worker')->where('active', true)->findOrFail($data['user_id']);
        $service = Service::query()->where('active', true)->findOrFail($data['service_id']);
        if (! $availability->workerCanPerform($worker->id, $service->category)) {
            throw ValidationException::withMessages([
                'service_id' => 'El trabajador no está habilitado para este servicio.',
            ]);
        }

        [$startsAt, $endsAt] = $this->appointmentTimes($data, $bookingAvailability, true);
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
                $startsAt->format('Y-m-d H:i:s'),
                $endsAt->format('Y-m-d H:i:s')
            )) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Ese trabajador ya tiene una cita en el horario seleccionado.',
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
        BookingAvailability $bookingAvailability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless($appointment->status === 'scheduled', 404);
        $actor = $request->user();
        abort_unless($actor->isAdmin() || $appointment->user_id === $actor->id, 403);

        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'client_name' => ['required', 'string', 'max:120'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'user_id' => [$request->user()->isAdmin() ? 'required' : 'sometimes', 'integer', 'exists:users,id'],
        ]);
        $workerId = $actor->isAdmin() ? (int) $data['user_id'] : $actor->id;
        $worker = User::query()->where('role', 'worker')->where('active', true)->findOrFail($workerId);
        $service = Service::query()
            ->where(function ($query) use ($appointment): void {
                $query->where('active', true)->orWhere('id', $appointment->service_id);
            })
            ->findOrFail($data['service_id']);
        if (! $availability->workerCanPerform($worker->id, $service->category)) {
            throw ValidationException::withMessages([
                'service_id' => 'El trabajador no está habilitado para este servicio.',
            ]);
        }

        [$startsAt, $endsAt] = $this->appointmentTimes($data, $bookingAvailability, false, $appointment);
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
                $startsAt->format('Y-m-d H:i:s'),
                $endsAt->format('Y-m-d H:i:s'),
                $appointment->id
            )) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Ese trabajador ya tiene una cita en el horario seleccionado.',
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
        $actor = $request->user();
        abort_unless(
            $actor->isAdmin() ||
            ($actor->role === 'worker' && $data['decision'] === 'approve' && $appointment->user_id === $actor->id),
            403
        );
        abort_unless($appointment->status === 'pending', 404);

        if ($data['decision'] === 'reject') {
            DB::transaction(function () use ($appointment, $actor, $auditLogger): void {
                $appointment->update(['status' => 'rejected']);
                $auditLogger->record($actor->id, 'appointment_rejected', 'appointment', $appointment->id);
            });

            return redirect()->route('dashboard')->with('status', 'Solicitud rechazada; el registro se conservó.');
        }

        DB::transaction(function () use ($appointment, $actor, $availability, $auditLogger): void {
            $appointment = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            abort_unless($appointment->status === 'pending', 404);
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
                $appointment->starts_at->format('Y-m-d H:i:s'),
                $appointment->ends_at->format('Y-m-d H:i:s'),
                $appointment->id
            )) {
                throw ValidationException::withMessages([
                    'appointment' => 'No se puede aprobar: el trabajador ya tiene otra cita en ese horario.',
                ]);
            }

            $appointment->update(['status' => 'scheduled']);
            $auditLogger->record($actor->id, 'appointment_approved', 'appointment', $appointment->id);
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

    public function complete(
        Request $request,
        Appointment $appointment,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor->isAdmin() || $appointment->user_id === $actor->id, 403);
        if ($appointment->status === 'pending') {
            abort_unless($actor->isAdmin(), 403);
        }

        DB::transaction(function () use ($appointment, $actor, $auditLogger): void {
            $appointment = Appointment::query()
                ->whereKey($appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $appointment->status === 'scheduled' ||
                ($actor->isAdmin() && $appointment->status === 'pending'),
                404
            );
            if ($appointment->starts_at->isFuture()) {
                throw ValidationException::withMessages([
                    'appointment' => 'La cita solo se puede marcar como realizada después de su hora de inicio.',
                ]);
            }

            $previousStatus = $appointment->status;
            $appointment->update(['status' => 'completed']);
            $auditLogger->record($actor->id, 'appointment_completed', 'appointment', $appointment->id, [
                'previous_status' => $previousStatus,
            ]);
        });

        return redirect()->route('dashboard')->with('status', 'Cita marcada como realizada.');
    }

    /**
     * @param  array{appointment_date: string, start_time: string, end_time: string}  $data
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function appointmentTimes(
        array $data,
        BookingAvailability $bookingAvailability,
        bool $mustStartInFuture,
        ?Appointment $existingAppointment = null,
    ): array {
        $keepExistingTimes = $existingAppointment &&
            $data['start_time'] === $existingAppointment->starts_at->format('H:i') &&
            $data['end_time'] === $existingAppointment->ends_at->format('H:i');
        if ((! in_array($data['start_time'], $bookingAvailability->startTimes(true), true) && ! $keepExistingTimes) ||
            (! in_array($data['end_time'], $bookingAvailability->endTimes(true), true) && ! $keepExistingTimes) ||
            $data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages([
                'start_time' => 'Selecciona horas válidas en intervalos de 30 minutos y con el fin posterior al inicio.',
            ]);
        }

        $startsAt = CarbonImmutable::parse(
            $data['appointment_date'].' '.$data['start_time'],
            config('app.timezone')
        );
        $endsAt = CarbonImmutable::parse(
            $data['appointment_date'].' '.$data['end_time'],
            config('app.timezone')
        );
        if ($mustStartInFuture && $startsAt->lessThanOrEqualTo(now(config('app.timezone')))) {
            throw ValidationException::withMessages([
                'start_time' => 'La fecha y hora de inicio debe estar en el futuro.',
            ]);
        }

        return [$startsAt, $endsAt];
    }
}
