<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HabitLog extends Model
{
    use SoftDeletes;

    protected $fillable = ['logged_on', 'timezone', 'sleep_minutes', 'active_minutes'];

    protected $casts = ['sleep_minutes' => 'integer', 'active_minutes' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
