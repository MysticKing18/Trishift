<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['cost' => 'decimal:2', 'service_date' => 'date', 'next_service_date' => 'date'];
    }

    public function unit(): BelongsTo { return $this->belongsTo(Tricycle::class, 'unit_id'); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}
