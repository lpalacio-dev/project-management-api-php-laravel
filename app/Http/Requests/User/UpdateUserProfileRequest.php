<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para actualizar perfil de usuario
 * Equivalente a UpdateUserProfileDto.cs en .NET
 */
class UpdateUserProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = auth()->id();

        return [
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email,' . $userId,
            ],
            'phone_number' => [
                'nullable',
                'string',
                'max:20',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'El email debe ser válido.',
            'email.unique' => 'El email ya está en uso por otro usuario.',
            'phone_number.max' => 'El número de teléfono no puede exceder 20 caracteres.',
        ];
    }
}