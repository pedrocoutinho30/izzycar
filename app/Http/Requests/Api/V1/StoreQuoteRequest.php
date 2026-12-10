<?php

namespace App\Http\Requests\Api\V1;

use App\Rules\Api\PortugueseMobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', new PortugueseMobileNumber()],
            'email' => ['required', 'email:rfc', 'max:255'],
            'partner_code' => ['required', 'string', 'max:100'],
            'buyer_type' => ['required', Rule::in(['particular', 'empresa'])],
            'payment_type' => ['required', Rule::in(['pronto_pagamento', 'financiamento'])],
            'estimated_purchase_date' => ['required', Rule::in(['imediato', '1_3_meses', '3_6_meses', 'pesquisar'])],
            'data_processing_consent' => ['required', 'accepted'],
            'newsletter_consent' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:2000'],
            'ad_option' => ['nullable', Rule::in(['sim', 'nao_sei', 'nao_nao'])],
            'ad_links' => ['nullable', 'required_if:ad_option,sim', 'string', 'max:5000'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'version' => ['nullable', 'string', 'max:100'],
            'fuel' => ['nullable', 'string', 'max:50'],
            'year_min' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 1)],
            'km_max' => ['nullable', 'regex:/^\+?[0-9]{1,7}$/'],
            'color' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'string', 'max:50'],
            'gearbox' => ['nullable', Rule::in(['indiferente', 'automatica', 'manual'])],
            'extras' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
