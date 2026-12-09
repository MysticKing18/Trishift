<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function user(): HasMany { return $this->hasMany(User::class); }
    public function originalAssignments(): HasMany { return $this->hasMany(Assignment::class, 'original_driver_id'); }
    public function segments(): HasMany { return $this->hasMany(AssignmentSegment::class); }
}
