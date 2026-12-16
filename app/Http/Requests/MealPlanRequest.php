<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class MealPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    public function rules(): array
    {
        return ['user_id' => 'prohibited', 'title' => 'required|string|max:100',
            'week_start' => $this->isMethod('POST') ? ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-25',
                function ($attribute, $value, $fail) {
                    if (! CarbonImmutable::parse($value)->isMonday()) {
                        $fail('Ngày đầu tuần phải là thứ hai.');
                    }
                },
            ] : 'prohibited'];
    }

    public function attributes(): array
    {
        return ['title' => 'tên thực đơn', 'week_start' => 'ngày đầu tuần'];
    }
}
