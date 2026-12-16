<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recognition extends Model
{
    public const OPEN = ['pending', 'processing', 'needs_input', 'ready'];

    protected $fillable = ['logged_on', 'timezone', 'slot', 'image_path', 'status', 'expires_at'];

    protected $hidden = ['image_path', 'user_id'];

    protected $casts = ['proposal' => 'array', 'answers' => 'array', 'expires_at' => 'immutable_datetime', 'confirmed_at' => 'immutable_datetime', 'revision' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealLogItem::class);
    }

    public function label(): string
    {
        return match ($this->status) {
            'pending' => 'Đang chờ','processing' => 'Đang phân tích','needs_input' => 'Cần bổ sung khẩu phần','ready' => 'Chờ xác nhận','confirmed' => 'Đã ghi','failed' => 'Phân tích thất bại',default => 'Đã đóng'
        };
    }

    public function expired(): bool
    {
        return $this->expires_at->isPast() && $this->status !== 'confirmed';
    }
}
