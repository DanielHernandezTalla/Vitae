<?php

namespace Modules\Finanzas\Http\Requests;

use App\Support\Dinero;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Account;

/** Transferencia entre dos cuentas del usuario; también pagar la tarjeta o abonar al crédito (con intereses). */
class GuardarTransferenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $suyas = Rule::exists('accounts', 'id')->where('user_id', $this->user()->id);

        return [
            'from_account_id' => ['required', 'integer', $suyas],
            'to_account_id' => ['required', 'integer', 'different:from_account_id', $suyas],
            'amount' => ['required', Monto::regla()],
            'interest' => ['nullable', Monto::regla(false)],
            // Pago a un crédito: lo que el banco dice que debes después del pago; de ahí salen capital e intereses
            'debt_after' => ['nullable', Monto::regla(false)],
            'occurred_on' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_account_id.different' => 'Elige dos cuentas distintas.',
            'from_account_id.exists' => 'Elige una de tus cuentas.',
            'to_account_id.exists' => 'Elige una de tus cuentas.',
        ];
    }

    public function attributes(): array
    {
        return ['from_account_id' => 'cuenta de origen', 'to_account_id' => 'cuenta destino', 'amount' => 'monto', 'interest' => 'intereses', 'debt_after' => 'lo que debes ahora', 'occurred_on' => 'fecha'];
    }

    public function de(): Account
    {
        return Account::findOrFail($this->integer('from_account_id'));
    }

    public function a(): Account
    {
        return Account::findOrFail($this->integer('to_account_id'));
    }

    public function centavos(): int
    {
        return Dinero::aCentavos($this->input('amount'));
    }

    public function intereses(): int
    {
        return Dinero::aCentavos($this->input('interest')) ?? 0;
    }

    /** Lo que debes después del pago según el banco (centavos), o null si no se escribió. */
    public function debeDespues(): ?int
    {
        return $this->filled('debt_after') && $this->a()->kind === 'loan' ? Dinero::aCentavos($this->input('debt_after')) : null;
    }

    public function nota(): ?string
    {
        return $this->filled('note') ? trim($this->input('note')) : null;
    }
}
