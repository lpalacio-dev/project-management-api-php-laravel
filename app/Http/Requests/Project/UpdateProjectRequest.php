<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para actualizar un proyecto
 * Equivalente a UpdateProjectDto.cs en .NET
 */
class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'status' => [
                'sometimes',
                'required',
                'string',
                'in:InProgress,Completed,OnHold,Archived',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del proyecto es requerido.',
            'name.max' => 'El nombre no puede exceder 255 caracteres.',
            'description.max' => 'La descripción no puede exceder 2000 caracteres.',
            'status.in' => 'El estado debe ser uno de: InProgress, Completed, OnHold, Archived.',
        ];
    }
}