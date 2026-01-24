<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para actualizar una tarea
 * Equivalente a UpdateTaskDto.cs en .NET
 */
class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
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
                'in:Pending,InProgress,Completed',
            ],
            'priority' => [
                'nullable',
                'string',
                'in:Low,Medium,High',
            ],
            'due_date' => [
                'nullable',
                'date',
            ],
            'assigned_to_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título de la tarea es requerido.',
            'title.max' => 'El título no puede exceder 255 caracteres.',
            'description.max' => 'La descripción no puede exceder 2000 caracteres.',
            'status.in' => 'El estado debe ser: Pending, InProgress o Completed.',
            'priority.in' => 'La prioridad debe ser: Low, Medium o High.',
            'due_date.date' => 'La fecha de vencimiento debe ser una fecha válida.',
            'assigned_to_id.exists' => 'El usuario asignado no existe.',
        ];
    }
}