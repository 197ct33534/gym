<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->route('food') || $this->user()->can('update', $this->route('food'));
    }

    public function attributes(): array
    {
        return ['name' => 'tên món', 'source' => 'nguồn', 'serving_label' => 'tên khẩu phần', 'serving_size' => 'lượng mỗi suất', 'basis_qty' => 'lượng tham chiếu', 'preparation' => 'cách chế biến', 'density_g_ml' => 'mật độ', 'kcal' => 'năng lượng', 'protein_g' => 'protein', 'carbs_g' => 'carb', 'fat_g' => 'chất béo'];
    }

    public function rules(): array
    {
        $quantity = 'numeric|decimal:0,6|between:0.000001,99999999';
        $nutrition = 'required|numeric|decimal:0,3|between:0,999999999';

        return [
            'user_id' => 'prohibited', 'fdc_id' => 'prohibited',
            'name' => 'required|string|max:120', 'preparation' => 'required|string|max:120',
            'base_unit' => 'required|in:g,ml', 'serving_size' => 'required|'.$quantity,
            'serving_label' => 'required|string|max:80', 'density_g_ml' => 'nullable|'.$quantity,
            'source' => 'required|string|max:255', 'basis_qty' => 'required|'.$quantity,
            'kcal' => $nutrition, 'protein_g' => $nutrition, 'carbs_g' => $nutrition, 'fat_g' => $nutrition,
        ];
    }
}
