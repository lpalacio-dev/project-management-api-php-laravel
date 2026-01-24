<?php

namespace App\Http\Requests\Project;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para crear un proyecto
 * Equivalente a CreateProjectDto.cs en .NET
 */
class CreateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Autorización manejada por middleware
    }

    public function rules(): array
    {
        return [
            'name' => [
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
                'nullable',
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