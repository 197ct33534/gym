<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkoutSetRequest extends FormRequest
{
    public function rules(): array
    {
        $new = $this->isMethod('POST');

        return ['user_id' => 'prohibited', 'exercise_id' => 'prohibited',
            'position' => $new ? 'required|integer|between:1,20' : 'prohibited',
            'set_no' => $new ? 'required|integer|between:1,255' : 'prohibited',
            'reps' => 'required|integer|between:1,9999',
            'load_kg' => 'required|numeric|decimal:0,2|between:0,99999.99',
            'rest_seconds' => 'required|integer|between:0,86400'];
    }

    public function attributes(): array
    {
        return ['reps' => 'số lần', 'load_kg' => 'mức tạ', 'rest_seconds' => 'thời gian nghỉ', 'position' => 'vị trí bài', 'set_no' => 'số thứ tự hiệp'];
    }
}
