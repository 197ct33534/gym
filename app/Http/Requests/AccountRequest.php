<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()->profile;
    }

    public function rules(): array
    {
        return $this->is('profile/password') ? ['current_password' => 'required|current_password:web', 'password' => ['required', 'string', 'confirmed', Password::defaults()]] :
        ['avatar' => 'required|file|max:2048|image|mimetypes:image/jpeg,image/png,image/webp|dimensions:max_width=2048,max_height=2048'];
    }

    public function messages(): array
    {
        return ['avatar.dimensions' => 'Ảnh đại diện tối đa 2048 × 2048 px.', 'current_password.required' => 'Nhập mật khẩu hiện tại.'];
    }
}
