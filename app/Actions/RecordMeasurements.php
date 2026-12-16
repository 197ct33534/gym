<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordMeasurements
{
    private const FIELDS = ['weights' => 'kg', 'measurements' => 'waist_cm'];

    public function create(User $user, array $input): array
    {
        return DB::transaction(function () use ($user, $input) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $saved = [];
            foreach (self::FIELDS as $metric => $field) {
                if (isset($input[$field])) {
                    $saved[$metric] = $this->saveDay($user, $metric, $input['logged_on'], $input[$field], $profile->timezone);
                }
            }

            return $saved;
        });
    }

    public function update(User $user, string $metric, int $id, array $input): Model
    {
        return DB::transaction(function () use ($user, $metric, $id, $input) {
            $profile = $user->profile()->lockForUpdate()->firstOrFail();
            $row = $user->$metric()->lockForUpdate()->findOrFail($id);
            $field = self::FIELDS[$metric];
            $value = $input[$field] ?? $row->$field;
            $date = $input['logged_on'] ?? $row->logged_on;
            if ($date !== $row->logged_on) {
                $existing = $user->$metric()->withTrashed()->where('logged_on', $date)->first();
                if ($existing) {
                    $replacement = $this->saveDay($user, $metric, $date, $value, $profile->timezone);
                    $row->delete();

                    return $replacement;
                }
                $row->logged_on = $date;
                $row->timezone = $profile->timezone;
            }
            $row->$field = $value;
            $row->save();

            return $row;
        });
    }

    private function saveDay(User $user, string $metric, string $date, string $value, string $timezone): Model
    {
        $row = $user->$metric()->withTrashed()->firstOrNew(['logged_on' => $date]);
        $field = self::FIELDS[$metric];
        if ($row->exists && ! $row->trashed()) {
            $label = $field === 'kg' ? 'cân nặng' : 'vòng bụng';
            throw ValidationException::withMessages([$field => "Ngày $date đã có $label. Hãy sửa trong lịch sử."]);
        }
        $row->$field = $value;
        $row->timezone = $timezone;
        if ($row->trashed()) {
            $row->restore();
        } else {
            $row->save();
        }

        return $row;
    }
}
