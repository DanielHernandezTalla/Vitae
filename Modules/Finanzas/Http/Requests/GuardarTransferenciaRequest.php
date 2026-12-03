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
        return ['from_account_id' => 'cuenta de origen', 'to_account_id' => 'cuenta destino', 'amount' => 'monto', 'interest' => 'intereses', 'occurred_on' => 'fecha'];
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

    public function nota(): ?string
    {
        return $this->filled('note') ? trim($this->input('note')) : null;
    }
}
