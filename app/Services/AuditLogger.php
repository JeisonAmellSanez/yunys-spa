<?php

namespace App\Services;

use App\Models\AuditEvent;

class AuditLogger
{
    public function record(
        ?int $actorId,
        string $event,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = [],
    ): void {
        AuditEvent::create([
            'actor_id' => $actorId,
            'event_type' => $event,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => $details ?: null,
        ]);
    }
}
