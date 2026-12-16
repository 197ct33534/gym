<?php

namespace App\Http\Requests;

use App\Models\MealLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MealRequest extends FormRequest
{
    public const AMOUNT = 'required|numeric|decimal:0,6|between:0.000001,99999999';

    public const UNIT = 'required|in:g,ml,serving';

    public function authorize(): bool
    {
        $meal = $this->route('meal');

        return $this->user()->profile && (! $meal || $this->user()->can('update', $meal));
    }

    protected function prepareForValidation(): void
    {
        if ($meal = $this->route('meal')) {
            $this->merge(['logged_on' => $meal->logged_on, 'slot' => $meal->slot]);
        }
    }

    public function rules(): array
    {
        return [
            'user_id' => 'prohibited', 'request_uuid' => 'required|uuid',
            'logged_on' => 'required|date_format:Y-m-d',
            'slot' => ['required', Rule::in(array_keys(MealLog::SLOTS))],
            'items' => 'required|array|list|min:1|max:30',
            'items.*' => 'array:food_id,amount,unit',
            'items.*.food_id' => 'required|integer|min:1',
            'items.*.amount' => self::AMOUNT, 'items.*.unit' => self::UNIT,
            'photo' => 'nullable|file|max:5120|image|mimetypes:image/jpeg,image/png,image/webp|dimensions:max_width=4096,max_height=4096',
        ];
    }
}
