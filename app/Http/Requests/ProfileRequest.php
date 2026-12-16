<?php

namespace App\Http\Requests;

use App\Models\UserProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()->profile;

        return $profile ? $this->user()->can('update', $profile) : $this->user()->can('create', UserProfile::class);
    }

    protected function prepareForValidation(): void
    {
        foreach ($this->only('height_cm', 'initial_kg', 'target_kg', 'budget') as $field => $value) {
            if (is_string($value)) {
                $this->merge([$field => str_replace(',', '.', $value)]);
            }
        }
    }

    public function rules(): array
    {
        $required = $this->user()->profile ? 'sometimes|required' : 'required';

        return [
            'user_id' => 'prohibited', 'body_units' => 'sometimes|required|in:metric,imperial',
            'age' => $required.'|integer|between:1,120',
            'sex' => [...explode('|', $required), Rule::in(array_keys(config('onboarding.sex')))],
            'height_cm' => $required.'|numeric|decimal:0,2|between:1,300',
            'initial_kg' => $required.'|numeric|decimal:0,2|between:0.01,999',
            'target_kg' => $required.'|numeric|decimal:0,2|between:0.01,999',
            'activity_level' => [...explode('|', $required), Rule::in(array_keys(config('onboarding.activity_level')))],
            'occupation' => $required.'|string|max:100',
            'sessions_per_week' => $required.'|integer|between:0,7',
            'meals_per_day' => $required.'|integer|between:1,12',
            'budget' => 'nullable|numeric|decimal:0,2|between:0,999999999999',
            'timezone' => $required.'|timezone',
        ];
    }
}
