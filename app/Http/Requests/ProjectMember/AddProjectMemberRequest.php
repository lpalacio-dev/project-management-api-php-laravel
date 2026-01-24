<?php

namespace App\Http\Requests\ProjectMember;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para agregar un miembro al proyecto
 * Equivalente a AddProjectMemberDto.cs en .NET
 */
class AddProjectMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_identifier' => [
                'required',
                'string',
            ],
            'role' => [
                'nullable',
                'string',
                'in:Member,Admin',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_identifier.required' => 'El usuario es requerido.',
            'role.in' => 'El rol debe ser: Member o Admin.',
        ];
    }

    /**
     * Preparar datos para validación
     */
    protected function prepareForValidation(): void
    {
        // Establecer rol por defecto si no se proporciona
        if (!$this->has('role')) {
            $this->merge([
                'role' => 'Member',
            ]);
        }
    }
}