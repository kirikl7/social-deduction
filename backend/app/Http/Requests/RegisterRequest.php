<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower((string) $this->input('email'))]);
    }
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()]];
    }
    public function messages(): array
    {
        return ['required' => 'Заполните поле.', 'unique' => 'Этот адрес уже зарегистрирован.', 'confirmed' => 'Пароли не совпадают.', 'email' => 'Введите корректный email.', 'min' => 'Минимум 12 символов.'];
    }
}
