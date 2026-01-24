<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Request para crear una tarea
 * Equivalente a CreateTaskDto.cs en .NET
 */
class CreateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'required',
                'string',
                'max:255',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'priority' => [
                'nullable',
                'string',
                'in:Low,Medium,High',
            ],
            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'assigned_to_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'status' => [
                'nullable',
                'string',
                'in:Pending,InProgress,Completed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'El título de la tarea es requerido.',
            'title.max' => 'El título no puede exceder 255 caracteres.',
            'description.max' => 'La descripción no puede exceder 2000 caracteres.',
            'priority.in' => 'La prioridad debe ser: Low, Medium o High.',
            'due_date.date' => 'La fecha de vencimiento debe ser una fecha válida.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede ser en el pasado.',
            'assigned_to_id.exists' => 'El usuario asignado no existe.',
            'status.in' => 'El estado debe ser: Pending, InProgress o Completed.',
        ];
    }
}