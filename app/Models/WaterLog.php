<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WaterLog extends Model
{
    use SoftDeletes;

    protected $fillable = ['logged_on', 'timezone', 'drank_at', 'volume_ml'];

    protected $casts = ['drank_at' => 'immutable_datetime', 'volume_ml' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
