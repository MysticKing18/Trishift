<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function unit(): BelongsTo { return $this->belongsTo(Tricycle::class, 'unit_id'); }
    public function originalDriver(): BelongsTo { return $this->belongsTo(Driver::class, 'original_driver_id'); }
    public function segments(): HasMany { return $this->hasMany(AssignmentSegment::class)->orderBy('starts_at'); }
    public function collections(): HasMany { return $this->hasMany(RentalCollection::class); }
}
