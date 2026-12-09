<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tricycle extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['daily_rate' => 'decimal:2', 'archived_at' => 'datetime'];
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function assignments(): HasMany { return $this->hasMany(Assignment::class, 'unit_id'); }
    public function segments(): HasMany { return $this->hasMany(AssignmentSegment::class, 'unit_id'); }
    public function maintenanceRecords(): HasMany { return $this->hasMany(MaintenanceRecord::class, 'unit_id'); }
}
