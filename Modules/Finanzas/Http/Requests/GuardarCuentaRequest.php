<?php

namespace Modules\Finanzas\Http\Requests;

use App\Support\Dinero;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;

/**
 * Crear o editar una cuenta. En tarjetas y créditos el saldo inicial se escribe como "lo que debes" (positivo) y se
 * guarda en negativo. El tipo solo se elige al crear.
 */
class GuardarCuentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $creando = $this->route('account') === null;

        return [
            'name' => ['required', 'string', 'max:60'],
            'institution' => ['nullable', 'string', 'max:60'],
            'kind' => [$creando ? 'required' : 'prohibited', Rule::in(array_keys(Account::TIPOS))],
            'opening_balance' => ['nullable', Monto::regla(false, true)],
            'opened_on' => ['required', 'date_format:Y-m-d'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'credit_limit' => ['nullable', Monto::regla(false)],
            'statement_day' => ['nullable', 'integer', 'between:1,31'],
            'due_day' => ['nullable', 'integer', 'between:1,31'],
            'loan_original' => ['nullable', Monto::regla(false)],
            'loan_monthly_payment' => ['nullable', Monto::regla(false)],
            'loan_ends_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'institution' => 'institución', 'kind' => 'tipo', 'opening_balance' => 'saldo inicial',
            'opened_on' => 'fecha de apertura', 'credit_limit' => 'límite', 'statement_day' => 'día de corte',
            'due_day' => 'día de pago', 'loan_original' => 'monto original', 'loan_monthly_payment' => 'pago mensual',
            'loan_ends_on' => 'fecha de término',
        ];
    }

    /** Los campos para el modelo, en centavos y con el signo correcto. */
    public function datos(?Account $cuenta = null): array
    {
        $kind = $cuenta?->kind ?? $this->input('kind');
        $esDeuda = in_array($kind, ['credit_card', 'loan'], true);
        $inicial = Dinero::aCentavos($this->input('opening_balance')) ?? 0;

        $datos = [
            'name' => trim($this->input('name')),
            'institution' => $this->filled('institution') ? trim($this->input('institution')) : null,
            'opening_balance_cents' => $esDeuda ? -abs($inicial) : $inicial,
            'opened_on' => $this->input('opened_on'),
            'color' => $this->input('color') ?: null,
            'credit_limit_cents' => $kind === 'credit_card' ? Dinero::aCentavos($this->input('credit_limit')) : null,
            'statement_day' => $kind === 'credit_card' ? $this->integer('statement_day') ?: null : null,
            'due_day' => $kind === 'credit_card' ? $this->integer('due_day') ?: null : null,
            'loan_original_cents' => $kind === 'loan' ? Dinero::aCentavos($this->input('loan_original')) : null,
            'loan_monthly_payment_cents' => $kind === 'loan' ? Dinero::aCentavos($this->input('loan_monthly_payment')) : null,
            'loan_ends_on' => $kind === 'loan' ? ($this->input('loan_ends_on') ?: null) : null,
        ];
        if (! $cuenta) {
            $datos['kind'] = $kind;
        }

        return $datos;
    }
}
