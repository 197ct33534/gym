<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MealLog extends Model
{
    use SoftDeletes;

    public const SLOTS = ['breakfast' => 'Bữa sáng', 'lunch' => 'Bữa trưa', 'dinner' => 'Bữa tối'];

    protected $fillable = ['logged_on', 'timezone', 'slot'];

    protected $hidden = ['photo_path'];

    protected $appends = ['photo_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealLogItem::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? '/api/v1/meals/'.$this->id.'/photo' : null;
    }
}
