<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->profile !== null;
    }

    public function rules(): array
    {
        $today = now($this->user()->profile->timezone)->toDateString();
        $metric = $this->route('metric');
        $number = 'numeric|decimal:0,2|between:0.01,999.99';
        $date = 'date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today;
        $rules = ['user_id' => 'prohibited', 'timezone' => 'prohibited', 'days' => 'sometimes|integer|in:7,30,90'];
        if ($this->isMethod('GET')) {
            $rules['from'] = 'sometimes|'.$date;
            $rules['to'] = 'sometimes|'.$date.($this->has('from') ? '|after_or_equal:from' : '');
        } elseif (! $this->isMethod('DELETE')) {
            $editing = $this->isMethod('PATCH');
            $rules['logged_on'] = ($editing ? 'sometimes|required' : 'required').'|'.$date;
            foreach (['weights' => 'kg', 'measurements' => 'waist_cm'] as $name => $key) {
                if ($metric && $metric !== $name) {
                    $rules[$key] = 'prohibited';

                    continue;
                }
                $required = $editing ? 'sometimes|required' : 'required';
                if (! $metric) {
                    $required = 'nullable|required_without:'.($key === 'kg' ? 'waist_cm' : 'kg');
                }
                $rules[$key] = $required.'|'.$number;
            }
            if ($editing && ! $this->has('logged_on')) {
                $rules['logged_on'] = 'required_without:'.($metric === 'weights' ? 'kg' : 'waist_cm').'|'.$date;
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ['kg' => 'cân nặng', 'waist_cm' => 'vòng bụng', 'logged_on' => 'ngày đo', 'from' => 'ngày bắt đầu', 'to' => 'ngày kết thúc'];
    }
}
