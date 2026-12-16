<?php

namespace App\Actions;

use App\Models\HabitLog;
use App\Models\User;
use App\Models\WaterLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordHabits
{
    public function water(User $user, array $input, ?int $id): WaterLog
    {
        return DB::transaction(function () use ($user, $input, $id) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            if (isset($input['request_uuid'])) {
                $key = ['user_id' => $user->id, 'request_uuid' => $input['request_uuid']];
                $hash = hash('sha256', json_encode($input, JSON_THROW_ON_ERROR));
                $prior = DB::table('write_requests')->where($key)->first();
                if ($prior) {
                    abort_unless($prior->resource_type === 'water' && $prior->payload_hash === $hash, 409);

                    return $user->water()->findOrFail($prior->resource_id);
                }
            }
            $row = $id !== null ? $user->water()->lockForUpdate()->findOrFail($id) : $user->water()->make();
            $zone = $row->timezone ?? $profile->timezone;
            $date = $input['logged_on'] ?? $row->logged_on;
            $time = $input['drank_at'] ?? $row->drank_at?->timezone($zone)->format('H:i') ?? now($zone)->format('H:i');
            $stamp = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$time, $zone);
            if ($stamp->format('Y-m-d H:i') !== $date.' '.$time || $stamp->isFuture()) {
                throw ValidationException::withMessages(['drank_at' => 'Chọn giờ uống hợp lệ, không muộn hơn hiện tại.']);
            }
            $row->fill(['timezone' => $zone, 'logged_on' => $date, 'drank_at' => $stamp->utc(), 'volume_ml' => $input['volume_ml'] ?? $row->volume_ml])->save();
            if (isset($key)) {
                DB::table('write_requests')->insert($key + ['resource_type' => 'water', 'resource_id' => $row->id, 'payload_hash' => $hash, 'created_at' => now(), 'updated_at' => now()]);
            }

            return $row;
        });
    }

    public function habits(User $user, array $input, ?int $id): HabitLog
    {
        return DB::transaction(function () use ($user, $input, $id) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $old = $id !== null ? $user->habits()->lockForUpdate()->findOrFail($id) : null;
            $date = $input['logged_on'] ?? $old->logged_on;
            $values = $input + ['sleep_minutes' => $old?->sleep_minutes, 'active_minutes' => $old?->active_minutes];
            if ($values['sleep_minutes'] === null && $values['active_minutes'] === null) {
                throw ValidationException::withMessages(['sleep_minutes' => 'Nhập số phút ngủ hoặc vận động. Dùng 0 nếu đã ghi nhận không có hoạt động.']);
            }
            $row = $user->habits()->withTrashed()->firstOrNew(['logged_on' => $date]);
            if ($row->exists && ! $row->trashed() && $row->id !== $old?->id) {
                throw ValidationException::withMessages(['logged_on' => 'Ngày này đã có số liệu. Hãy sửa bản ghi hiện có.']);
            }
            if ($old && $old->logged_on !== $date) {
                $old->delete();
            }
            $row->fill($values + ['timezone' => $old?->timezone ?? $profile->timezone]);
            if ($row->trashed()) {
                $row->restore();
            } else {
                $row->save();
            }

            return $row;
        });
    }
}
