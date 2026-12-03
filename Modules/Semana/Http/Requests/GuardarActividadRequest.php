<?php

namespace Modules\Semana\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;

/**
 * Una actividad de Mi semana: de la plantilla (day_of_week) o de una semana concreta (date).
 * La fila y la etiqueta tienen que ser del usuario (los modelos ya filtran por usuario).
 * Al editar (PUT/PATCH) cada campo es opcional: solo cambia lo que viene.
 */
class GuardarActividadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $datos = [];
        foreach (['title', 'start_time', 'end_time'] as $campo) {
            if ($this->exists($campo)) {
                $valor = is_string($this->input($campo)) ? trim($this->input($campo)) : $this->input($campo);
                $datos[$campo] = $valor === '' ? null : $valor;
            }
        }
        // "5:20" → "05:20"; los inputs type=time a veces mandan segundos
        foreach (['start_time', 'end_time'] as $campo) {
            if (isset($datos[$campo]) && preg_match('/^(\d{1,2}):(\d{2})/', $datos[$campo], $m)) {
                $datos[$campo] = str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2];
            }
        }
        if ($this->exists('schedule_tag_id') && ($this->input('schedule_tag_id') === '' || $this->input('schedule_tag_id') === 0)) {
            $datos['schedule_tag_id'] = null;
        }
        $this->merge($datos);
    }

    public function rules(): array
    {
        $parcial = $this->isMethod('POST') ? 'required' : 'sometimes';
        $propia = fn (string $modelo) => function (string $atributo, $valor, Closure $falla) use ($modelo) {
            if ($valor !== null && ! $modelo::whereKey($valor)->exists()) {
                $falla('Elige una opción válida.');
            }
        };

        $reglas = [
            'title' => [$parcial, 'string', 'max:100'],
            'start_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'end_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'schedule_row_id' => [$parcial, 'integer', $propia(ScheduleRow::class)],
            'schedule_tag_id' => ['sometimes', 'nullable', 'integer', $propia(ScheduleTag::class)],
            'position' => ['sometimes', 'integer', 'min:0'],
        ];

        if ($this->routeIs('semana.plantilla.*')) {
            $reglas['day_of_week'] = [$parcial, 'integer', 'between:1,7'];
        } else {
            $reglas['date'] = [$parcial, 'date_format:Y-m-d'];
            $reglas['status'] = ['sometimes', Rule::in(array_keys(ScheduleEntry::ESTADOS))];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        return [
            'title' => 'actividad', 'start_time' => 'hora de inicio', 'end_time' => 'hora de fin',
            'schedule_row_id' => 'fila', 'schedule_tag_id' => 'etiqueta', 'day_of_week' => 'día', 'date' => 'día',
        ];
    }
}
