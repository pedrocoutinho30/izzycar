<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validação da secção "Honorários" das configurações. O acesso é do grupo de rotas. */
class FeeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Aceita vírgula decimal ("2,75") e espaços. */
    protected function prepareForValidation(): void
    {
        $normalizados = [];
        foreach (['minimum_fee', 'fee_percentage', 'vat_rate'] as $campo) {
            if (is_string($this->input($campo))) {
                $normalizados[$campo] = str_replace(',', '.', preg_replace('/\s+/', '', $this->input($campo)));
            }
        }
        $this->merge($normalizados);
    }

    public function rules(): array
    {
        return [
            'minimum_fee' => 'required|numeric|decimal:0,2|min:0|max:99999.99',
            'fee_percentage' => 'required|numeric|decimal:0,4|min:0|max:100',
            'vat_rate' => 'required|numeric|decimal:0,2|min:0|max:100',
        ];
    }

    public function attributes(): array
    {
        return ['minimum_fee' => 'honorário mínimo', 'fee_percentage' => 'percentagem', 'vat_rate' => 'taxa de IVA'];
    }
}
