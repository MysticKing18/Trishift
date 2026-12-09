<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount_received' => 'decimal:2', 'received_at' => 'immutable_datetime', 'voided_at' => 'immutable_datetime'];
    }

    public function collection(): BelongsTo { return $this->belongsTo(RentalCollection::class, 'rental_collection_id'); }
    public function segment(): BelongsTo { return $this->belongsTo(AssignmentSegment::class, 'assignment_segment_id'); }
    public function driver(): BelongsTo { return $this->belongsTo(Driver::class); }
    public function unit(): BelongsTo { return $this->belongsTo(Tricycle::class); }
    public function replacementFor(): BelongsTo { return $this->belongsTo(self::class, 'replaces_payment_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
