<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('item')->meal);
    }

    public function rules(): array
    {
        return ['amount' => MealRequest::AMOUNT, 'unit' => MealRequest::UNIT, 'food_id' => 'sometimes|integer|min:1'];
    }
}
