<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HabitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    public function rules(): array
    {
        $today = now($this->user()->profile->timezone)->toDateString();
        $date = 'date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today;
        $base = ['user_id' => 'prohibited', 'timezone' => 'prohibited', 'completed' => 'prohibited'];
        if ($this->isMethod('GET')) {
            return $base + ['date' => 'sometimes|'.$date, 'from' => 'sometimes|'.$date, 'to' => 'sometimes|'.$date.($this->has('from') ? '|after_or_equal:from' : '')];
        }
        if ($this->isMethod('DELETE')) {
            return $base;
        }
        $new = $this->isMethod('POST');
        $base['logged_on'] = ($new ? 'required' : 'sometimes|required').'|'.$date;
        if ($this->route('kind') === 'water') {
            return $base + ['volume_ml' => ($new ? 'required' : 'sometimes|required').'|integer|between:1,100000',
                'drank_at' => 'sometimes|required|date_format:H:i', 'request_uuid' => $new ? 'sometimes|uuid' : 'prohibited'];
        }

        return $base + ['sleep_minutes' => 'nullable|integer|between:0,1440', 'active_minutes' => 'nullable|integer|between:0,1440'];
    }

    public function attributes(): array
    {
        return ['volume_ml' => 'lượng nước', 'drank_at' => 'giờ uống', 'logged_on' => 'ngày ghi', 'date' => 'ngày xem', 'from' => 'ngày đầu', 'to' => 'ngày cuối'];
    }
}
