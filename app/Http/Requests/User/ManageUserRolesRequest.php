<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para gestionar roles de usuario
 * Equivalente a ManageUserRolesDto.cs en .NET
 */
class ManageUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'roles' => [
                'required',
                'array',
                'min:1',
            ],
            'roles.*' => [
                'required',
                'string',
                'in:Admin,User',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'roles.required' => 'Los roles son requeridos.',
            'roles.array' => 'Los roles deben ser un array.',
            'roles.min' => 'Debe especificar al menos un rol.',
            'roles.*.in' => 'Los roles válidos son: Admin, User.',
        ];
    }
}