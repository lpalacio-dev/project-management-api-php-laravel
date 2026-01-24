<?php

namespace App\Http\Requests\ProjectMember;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para actualizar el rol de un miembro
 * Equivalente a UpdateProjectMemberRoleDto.cs en .NET
 */
class UpdateProjectMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => [
                'required',
                'string',
                'in:Member,Admin',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required' => 'El rol es requerido.',
            'role.in' => 'El rol debe ser: Member o Admin.',
        ];
    }
}