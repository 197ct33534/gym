<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CoachRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()->profile;
    }

    public function rules(): array
    {
        return ['question' => 'required|string|max:1200', 'request_uuid' => 'required|uuid', 'consent' => 'required|accepted'];
    }
}
