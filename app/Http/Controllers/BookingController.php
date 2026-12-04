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

class BookingController extends Controller
{
    public function store(
        Request $request,
        BookingAvailability $bookingAvailability,
        AppointmentAvailability $appointmentAvailability,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'service_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
            'client_name' => ['required', 'string', 'max:120'],
            'client_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+().\s\p{Z}‐‑‒–—-]+$/u'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'special_hours' => ['nullable', 'boolean'],
            'extra_charge' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ], [
            'client_phone.regex' => 'El teléfono solo puede incluir números, espacios, +, guiones, paréntesis o puntos.',
        ]);

        $phoneDigits = preg_replace('/[^0-9]/', '', $data['client_phone']);
        if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
            return back()->withErrors([
                'client_phone' => 'Ingresa un teléfono válido con entre 7 y 15 dígitos.',
            ])->withInput();
        }

        $specialHours = $request->boolean('special_hours');
        $extraCharge = $specialHours ? (float) ($data['extra_charge'] ?? 0) : 0.0;
        $startTimes = $bookingAvailability->startTimes($specialHours);
        $endTimes = $bookingAvailability->endTimes($specialHours);
        if (! in_array($data['start_time'], $startTimes, true) ||
            ! in_array($data['end_time'], $endTimes, true) ||
            $data['end_time'] <= $data['start_time']) {
            return back()->withErrors([
                'start_time' => $specialHours
                    ? 'Selecciona un horario especial en bloques de 30 minutos dentro del mismo día.'
                    : 'Selecciona un horario entre 9:00 a. m. y 5:00 p. m. en bloques de 30 minutos.',
            ])->withInput();
        }

        $outsideRegularHours = $bookingAvailability->isOutsideRegularHours($data['start_time'], $data['end_time']);
        if (($specialHours && ! $outsideRegularHours) || (! $specialHours && $outsideRegularHours)) {
            return back()->withErrors([
                'special_hours' => $specialHours
                    ? 'Para solicitar horario especial, el inicio debe ser antes de 9:00 a. m. o el fin después de 5:00 p. m.'
                    : 'Los horarios antes de 9:00 a. m. o después de 5:00 p. m. requieren marcar horario especial.',
            ])->withInput();
        }

        $startsAt = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $data['appointment_date'].' '.$data['start_time'],
            config('app.timezone')
        );
        $endsAt = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $data['appointment_date'].' '.$data['end_time'],
            config('app.timezone')
        );
        if (! $startsAt || ! $endsAt || $startsAt->lessThanOrEqualTo(now())) {
            return back()->withErrors([
                'start_time' => 'La fecha y hora de inicio debe estar en el futuro.',
            ])->withInput();
        }

        $service = Service::query()->where('active', true)->find($data['service_id']);
        $worker = User::query()
            ->where('role', 'worker')
            ->where('active', true)
            ->find($data['user_id']);
        if (! $service || ! $worker ||
            ! $appointmentAvailability->workerCanPerform($worker->id, $service->category)) {
            return back()->withErrors([
                'user_id' => 'El servicio o el profesional seleccionado ya no está disponible.',
            ])->withInput();
        }
        if ((float) $service->price + $extraCharge > 9999999999.99) {
            return back()->withErrors([
                'extra_charge' => 'El total de la cita supera el monto permitido.',
            ])->withInput();
        }

        $appointment = DB::transaction(function () use (
            $worker,
            $service,
            $data,
            $startsAt,
            $endsAt,
            $extraCharge,
            $specialHours,
            $appointmentAvailability,
            $auditLogger,
        ): Appointment {
            $lockedWorker = User::query()
                ->whereKey($worker->id)
                ->where('role', 'worker')
                ->where('active', true)
                ->lockForUpdate()
                ->first();
            if (! $lockedWorker ||
                ! $appointmentAvailability->workerCanPerform($lockedWorker->id, $service->category)) {
                throw ValidationException::withMessages([
                    'user_id' => 'El profesional seleccionado ya no está disponible para este servicio.',
                ]);
            }

            if ($appointmentAvailability->hasConflict(
                $lockedWorker->id,
                $startsAt->format('Y-m-d H:i:s'),
                $endsAt->format('Y-m-d H:i:s')
            )) {
                throw ValidationException::withMessages([
                    'start_time' => 'Ese profesional ya tiene una solicitud o cita en ese horario.',
                ]);
            }

            $appointment = Appointment::query()->create([
                'user_id' => $lockedWorker->id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'client_name' => $data['client_name'],
                'client_phone' => $data['client_phone'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'amount' => number_format((float) $service->price + $extraCharge, 2, '.', ''),
                'extra_charge' => number_format($extraCharge, 2, '.', ''),
                'status' => 'pending',
            ]);

            $auditLogger->record(null, 'public_appointment_requested', 'appointment', $appointment->id, [
                'worker_id' => $lockedWorker->id,
                'service_id' => $service->id,
                'special_hours' => $specialHours,
                'extra_charge' => $extraCharge,
            ]);

            return $appointment;
        });

        return redirect()->route('home')->withFragment('reservar')->with('booking_confirmation', [
            'service_name' => $service->name,
            'worker_name' => $worker->name,
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'special_hours' => $specialHours,
            'base_price' => (float) $service->price,
            'extra_charge' => $extraCharge,
            'total_amount' => (float) $service->price + $extraCharge,
        ]);
    }
}
