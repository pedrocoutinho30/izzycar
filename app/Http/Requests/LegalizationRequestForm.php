<?php

namespace App\Http\Requests;

use App\Models\LegalizationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validação do formulário público de pedido de legalização. */
class LegalizationRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email:rfc|max:255',
            'phone' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                $digits = preg_replace('/\D+/', '', (string) $value);
                if (strlen($digits) < 9 || strlen($digits) > 15) {
                    $fail(__('legalization_form.errors.phone'));
                }
            }],
            'brand' => 'required|string|max:100',
            'model' => 'required|string|max:100',
            'first_registration_date' => 'required|date|after_or_equal:1900-01-01|before_or_equal:today',
            'origin_country' => 'required|string|max:100',
            'fuel' => ['required', Rule::in(array_keys(__('forms.fuel')))],
            'in_portugal' => 'required|in:sim,nao',
            'entry_date' => 'nullable|required_if:in_portugal,sim|date|after_or_equal:1900-01-01|before_or_equal:today',
            'has_coc' => 'required|in:sim,nao,nao_sei',
            'inspection_done' => 'required|in:sim,nao',
            'isv_regime' => ['required', Rule::in(array_keys(LegalizationRequest::REGIMES))],
            'service_plan' => ['nullable', Rule::in(array_keys(LegalizationRequest::SERVICE_PLANS))],
            'documents' => 'nullable|array|max:10',
            'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,webp|max:8192',
            'message' => 'nullable|string|max:2000',
            'data_processing_consent' => 'accepted',
        ];
    }

    public function messages(): array
    {
        return [
            'documents.max' => __('legalization_form.errors.documents_max'),
            'documents.*.mimes' => __('legalization_form.errors.documents_type'),
            'documents.*.max' => __('legalization_form.errors.documents_size'),
            'documents.*.uploaded' => __('legalization_form.errors.documents_size'),
        ];
    }
}
