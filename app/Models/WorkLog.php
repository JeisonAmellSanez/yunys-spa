<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkLog extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'service_id',
        'service_name',
        'happened_at',
        'amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'happened_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
