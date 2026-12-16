<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WorkoutPlanRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'user_id' => 'prohibited', 'title' => 'required|string|max:100', 'weekday' => 'required|integer|between:1,7',
            'lines' => 'required|array|list|min:1|max:20',
            'lines.*' => 'array:exercise_id,sets,reps,load_kg,rest_seconds',
            'lines.*.exercise_id' => 'required|integer|min:1',
            'lines.*.sets' => 'required|integer|between:1,99',
            'lines.*.reps' => 'required|integer|between:1,255',
            'lines.*.load_kg' => 'nullable|numeric|decimal:0,2|between:0,99999.99',
            'lines.*.rest_seconds' => 'required|integer|between:0,86400',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'tên buổi', 'weekday' => 'thứ', 'lines' => 'danh sách bài', 'lines.*.exercise_id' => 'bài tập', 'lines.*.sets' => 'số hiệp', 'lines.*.reps' => 'số lần', 'lines.*.load_kg' => 'mức tạ', 'lines.*.rest_seconds' => 'thời gian nghỉ'];
    }
}
