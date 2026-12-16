<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BodyMeasurement extends Model
{
    use SoftDeletes;

    protected $fillable = ['logged_on', 'timezone', 'waist_cm'];

    protected $casts = ['waist_cm' => 'decimal:2'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
