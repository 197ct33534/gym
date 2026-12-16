<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CopyMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    public function rules(): array
    {
        return [
            'confirmed' => 'required|accepted', 'user_id' => 'prohibited', 'logged_on' => 'prohibited',
            'day_offset' => 'required|integer|between:0,6', 'slot' => 'required|in:breakfast,lunch,dinner',
            'request_uuid' => 'required|uuid', 'items' => 'required|array|list|min:1|max:30',
            'items.*' => 'array:item_id,amount,unit,skip,version_id',
            'items.*.item_id' => 'required|integer|distinct|min:1',
            'items.*.version_id' => 'sometimes|integer|min:1', 'items.*.skip' => 'sometimes|boolean',
            'items.*.amount' => MealRequest::AMOUNT, 'items.*.unit' => MealRequest::UNIT,
        ];
    }

    public function messages(): array
    {
        return ['confirmed.required' => 'Bạn cần xác nhận đã ăn.', 'confirmed.accepted' => 'Bạn cần xác nhận đã ăn.'];
    }
}
