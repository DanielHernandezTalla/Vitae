<?php

namespace Modules\Finanzas\Http\Requests;

use App\Support\Dinero;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;
use Modules\Finanzas\Entities\Category;
use Modules\Finanzas\Entities\IncomeSource;

/** Gasto o ingreso (y, al editar, también un rendimiento o ajuste). Cuenta y categoría deben ser del usuario. */
class GuardarMovimientoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $movimiento = $this->route('transaction');
        $tipo = $movimiento?->type ?? $this->input('type');
        $usuario = $this->user()->id;

        return [
            'type' => [$movimiento ? 'prohibited' : 'required', Rule::in(['expense', 'income'])],
            'account_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $usuario)],
            'amount' => ['required', Monto::regla()],
            'category_id' => [
                in_array($tipo, ['expense', 'income'], true) ? 'required' : 'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $usuario)->where('type', $tipo ?? ''),
            ],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
            // Ingreso de una de tus fuentes: se propone su reparto (Services\Reparto)
            'income_source_id' => [$movimiento || $tipo !== 'income' ? 'prohibited' : 'nullable', 'integer', Rule::exists('income_sources', 'id')->where('user_id', $usuario)],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Elige una categoría.',
            'category_id.exists' => 'Elige una categoría de este tipo.',
            'account_id.exists' => 'Elige una de tus cuentas.',
        ];
    }

    public function attributes(): array
    {
        return ['account_id' => 'cuenta', 'amount' => 'monto', 'category_id' => 'categoría', 'occurred_on' => 'fecha', 'note' => 'nota'];
    }

    public function cuenta(): Account
    {
        return Account::findOrFail($this->integer('account_id'));
    }

    public function categoria(): ?Category
    {
        return $this->filled('category_id') ? Category::findOrFail($this->integer('category_id')) : null;
    }

    public function fuente(): ?IncomeSource
    {
        return $this->filled('income_source_id') ? IncomeSource::findOrFail($this->integer('income_source_id')) : null;
    }

    public function centavos(): int
    {
        return Dinero::aCentavos($this->input('amount'));
    }

    public function nota(): ?string
    {
        return $this->filled('note') ? trim($this->input('note')) : null;
    }
}
