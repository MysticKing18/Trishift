<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSegment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'is_initial' => 'boolean'];
    }

    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Tricycle::class, 'unit_id'); }
    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
    public function collections(): HasMany { return $this->hasMany(RentalCollection::class); }
}
