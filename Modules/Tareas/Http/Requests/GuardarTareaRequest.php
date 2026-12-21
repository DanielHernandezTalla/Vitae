<?php

namespace Modules\Tareas\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Tareas\Services\Repeticion;

/** Crear o editar una tarea. La fecha es un día local (Y-m-d); prioridad 0 normal, 1 alta. */
class GuardarTareaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parcial = $this->isMethod('put') ? 'sometimes|' : '';

        return [
            'title' => $parcial.'required|string|max:200',
            'notes' => 'nullable|string|max:5000',
            'due_date' => 'nullable|date_format:Y-m-d',
            'priority' => 'nullable|integer|in:0,1',
            'repeat' => 'nullable|in:'.implode(',', array_keys(Repeticion::OPCIONES)),
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'notes' => 'notas',
            'due_date' => 'fecha',
            'priority' => 'prioridad',
            'repeat' => 'repetir',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Escribe qué tienes que hacer.',
            'title.max' => 'El pendiente puede tener hasta 200 letras.',
            'due_date.date_format' => 'La fecha no es válida.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Solo se normaliza lo que viene: una edición parcial (solo la fecha, p. ej.) no debe tocar lo demás
        $datos = [];
        if ($this->has('title')) {
            $datos['title'] = is_string($this->title) ? trim($this->title) : $this->title;
        }
        if ($this->has('due_date')) {
            $datos['due_date'] = $this->due_date ?: null;
        }
        if ($this->has('repeat')) {
            $datos['repeat'] = $this->repeat ?: null;
        }
        if ($this->has('priority') || $this->isMethod('post')) {
            $datos['priority'] = $this->boolean('priority') ? 1 : 0;
        }
        $this->merge($datos);
    }
}
