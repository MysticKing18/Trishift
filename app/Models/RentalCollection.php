<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RentalCollection extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'expected_amount' => 'decimal:2'];
    }

    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
    public function payments(): HasMany { return $this->hasMany(RentalPayment::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
