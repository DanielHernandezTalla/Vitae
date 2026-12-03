<?php

namespace Modules\Rutina\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Rutina\Entities\Habit;

/** Crear o editar un paso de la rutina. days_of_week vacío o con los 7 días = todos los días (null). */
class GuardarPasoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $datos = [];
        foreach (['name', 'note'] as $campo) {
            if ($this->has($campo)) {
                $datos[$campo] = is_string($this->input($campo)) ? trim($this->input($campo)) : $this->input($campo);
            }
        }
        if ($this->exists('days_of_week')) {
            $dias = collect((array) $this->input('days_of_week'))->filter(fn ($d) => $d !== null && $d !== '')
                ->map(fn ($d) => (int) $d)->unique()->sort()->values()->all();
            $datos['days_of_week'] = $dias;
        }
        $this->merge($datos);
    }

    public function rules(): array
    {
        $parcial = $this->isMethod('PUT') ? 'sometimes' : 'required';

        return [
            'name' => [$parcial, 'string', 'max:100'],
            'block' => [$parcial, Rule::in(array_keys(Habit::BLOQUES))],
            'days_of_week' => ['sometimes', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'block' => 'bloque', 'days_of_week' => 'días', 'note' => 'nota'];
    }

    /** Datos listos para el modelo. */
    public function datos(): array
    {
        $datos = $this->validated();
        if (array_key_exists('days_of_week', $datos)) {
            $dias = $datos['days_of_week'];
            $datos['days_of_week'] = (! $dias || count($dias) === 7) ? null : $dias;
        }
        if (($datos['block'] ?? null) === 'weekly') {
            $datos['days_of_week'] = null;
        }
        if (array_key_exists('note', $datos) && $datos['note'] === '') {
            $datos['note'] = null;
        }

        return $datos;
    }
}
