<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validação da secção "Legalizações" das configurações (preços das modalidades). O acesso é do grupo de rotas. */
class LegalizationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Aceita vírgula decimal ("147,60") e espaços, como se escreve em português. */
    protected function prepareForValidation(): void
    {
        $normalizados = [];
        foreach (['standard_price', 'complete_price'] as $campo) {
            if (is_string($this->input($campo))) {
                $normalizados[$campo] = str_replace(',', '.', preg_replace('/\s+/', '', $this->input($campo)));
            }
        }
        $this->merge($normalizados);
    }

    public function rules(): array
    {
        return [
            'prices_visible' => 'nullable|boolean',
            'standard_price' => 'required|numeric|decimal:0,2|min:0|max:99999.99',
            'complete_price' => 'required|numeric|decimal:0,2|min:0|max:99999.99',
        ];
    }

    public function attributes(): array
    {
        return [
            'standard_price' => 'preço da Legalização Standard',
            'complete_price' => 'preço da Legalização Completa',
        ];
    }
}
