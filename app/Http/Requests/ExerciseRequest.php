<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExerciseRequest extends FormRequest
{
    public function rules(): array
    {
        return ['user_id' => 'prohibited', 'code' => 'prohibited', 'name' => 'required|string|max:100', 'muscle_group' => 'required|string|max:80', 'instructions' => 'nullable|string|max:2000'];
    }
}
