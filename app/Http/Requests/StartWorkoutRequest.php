<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartWorkoutRequest extends FormRequest
{
    public function rules(): array
    {
        return ['user_id' => 'prohibited', 'workout_plan_id' => 'required|integer|min:1'];
    }
}
