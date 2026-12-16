<?php

namespace App\Http\Requests;

use App\Models\MealLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlanItemRequest extends FormRequest
{
    public function rules(): array
    {
        $create = $this->isMethod('POST');
        $mode = $create ? 'required' : 'sometimes|required';

        return [
            'user_id' => 'prohibited', 'food_nutrition_id' => 'prohibited',
            'day_offset' => $mode.'|integer|between:0,6',
            'slot' => [...explode('|', $mode), Rule::in(array_keys(MealLog::SLOTS))],
            'recipe' => $mode.'|string|max:120',
            'food_id' => $mode.'|integer|min:1',
            'amount' => $create ? MealRequest::AMOUNT : 'sometimes|'.MealRequest::AMOUNT,
            'unit' => $create ? MealRequest::UNIT : 'sometimes|'.MealRequest::UNIT,
        ];
    }

    public function attributes(): array
    {
        return ['recipe' => 'tên món', 'food_id' => 'nguyên liệu', 'amount' => 'lượng', 'unit' => 'đơn vị', 'slot' => 'bữa ăn', 'day_offset' => 'ngày trong tuần'];
    }
}
