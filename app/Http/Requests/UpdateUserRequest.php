<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('id') ?? $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username,' . $id],
            'email' => ['required', 'email', 'unique:users,email,' . $id],
            'hiring_date' => ['nullable', 'date'],
            'dui' => ['nullable', 'string', 'regex:/^\d{8}-\d$/', 'unique:users,dui,' . $id],
            'phone_number' => ['nullable', 'string', 'max:20', 'regex:/^[\d\s\-\+\(\)]+$/'],
            'birth_date' => ['nullable', 'date', 'before:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'dui.regex' => 'El DUI debe tener el formato de El Salvador (8 dígitos, guion y 1 dígito: 00000000-0).',
        ];
    }
}
