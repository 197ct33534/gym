<?php

namespace App\Http\Requests;

use App\Models\MealLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecognitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()->profile;
    }

    public function rules(): array
    {
        if (! $this->route('id')) {
            return [
                'logged_on' => 'required|date_format:Y-m-d|before_or_equal:'.now($this->user()->profile->timezone)->toDateString(),
                'slot' => ['required', Rule::in(array_keys(MealLog::SLOTS))],
                'consent' => 'required|accepted', 'photo' => 'required|file|max:5120|image|mimetypes:image/jpeg,image/png,image/webp|dimensions:max_width=4096,max_height=4096'];
        }
        $base = ['revision' => 'required|integer|min:0'];
        if ($this->isMethod('post')) {
            return $base + ['confirmed' => 'required|accepted'];
        }

        return $base + ['detail' => 'required|string|max:500', 'items' => 'required|array|list|min:1|max:12',
            'items.*' => 'array:food_id,min,amount,max,unit', 'items.*.food_id' => 'required|integer|min:1',
            'items.*.unit' => MealRequest::UNIT, 'items.*.min' => MealRequest::AMOUNT, 'items.*.amount' => MealRequest::AMOUNT.'|gte:items.*.min|lte:items.*.max', 'items.*.max' => MealRequest::AMOUNT];
    }
}
