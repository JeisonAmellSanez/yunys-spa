<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\WorkerSpecialty;

class AppointmentAvailability
{
    public function hasConflict(
        int $workerId,
        int $serviceId,
        string $startsAt,
        string $endsAt,
        ?int $excludeId = null,
    ): bool {
        return Appointment::query()
            ->where('user_id', $workerId)
            ->where('service_id', $serviceId)
            ->whereIn('status', ['pending', 'scheduled'])
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->when($excludeId, fn ($query) => $query->where('id', '<>', $excludeId))
            ->exists();
    }

    public function workerCanPerform(int $workerId, string $category): bool
    {
        return WorkerSpecialty::query()
            ->where('user_id', $workerId)
            ->where('category', $category)
            ->whereHas('user', fn ($query) => $query->where('role', 'worker')->where('active', true))
            ->exists();
    }
}
