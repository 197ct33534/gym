<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Food extends Model
{
    use SoftDeletes;

    protected $table = 'foods';

    protected $fillable = ['name', 'preparation', 'base_unit', 'serving_size', 'serving_label', 'density_g_ml', 'source'];

    protected $hidden = ['search_name'];

    protected static function booted(): void
    {
        static::saving(function (self $food) {
            $food->search_name = self::normalize($food->name);
        });
    }

    public static function normalize(string $text): string
    {
        return strtolower(Str::ascii($text, 'vi'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(FoodNutrition::class);
    }

    public function nutrition(): HasOne
    {
        return $this->hasOne(FoodNutrition::class)->ofMany('version', 'max');
    }

    public function scopeVisible(Builder $query, User $user): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('foods.user_id')->orWhere('foods.user_id', $user->id));
    }

    public static function search(User $user, string $query, bool $favorites): Builder
    {
        return self::visible($user)->with('nutrition')
            ->where('search_name', 'like', '%'.self::normalize($query).'%')
            ->when($favorites, fn ($q) => $q->whereIn('foods.id', $user->favorites()->select('foods.id')->toBase()))
            ->orderBy('name')->orderBy('id');
    }
}
