<?php

namespace App\Http\Requests;

use App\Models\DailyGoal;
use Illuminate\Foundation\Http\FormRequest;

class GoalRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['kcal_min', 'kcal_target', 'kcal_max', 'protein_min', 'protein_target', 'protein_max'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => str_replace(',', '.', $this->input($field))]);
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', DailyGoal::class);
    }

    public function rules(): array
    {
        $today = now($this->user()->profile->timezone)->toDateString();
        $positive = 'numeric|decimal:0,3|between:0.001,999999999.999';
        $rules = [
            'user_id' => 'prohibited', 'revision' => 'prohibited', 'timezone' => 'prohibited',
            'effective_on' => 'required|date_format:Y-m-d|after_or_equal:'.$today,
            'carbs_target' => 'nullable|'.$positive, 'fat_target' => 'nullable|'.$positive,
            'water_ml' => 'nullable|integer|between:1,100000',
            'sleep_minutes' => 'nullable|integer|between:1,1440',
            'active_minutes' => 'nullable|integer|between:1,1440',
        ];
        foreach (['kcal', 'protein'] as $metric) {
            $rules[$metric.'_min'] = 'required|'.$positive;
            $rules[$metric.'_target'] = 'required|'.$positive.'|gte:'.$metric.'_min';
            $rules[$metric.'_max'] = 'required|'.$positive.'|gte:'.$metric.'_target';
        }

        return $rules;
    }
}
