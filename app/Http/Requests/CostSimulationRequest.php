<?php

namespace App\Http\Requests;

use App\Services\CostSimulationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simulador de custos: só os dados da viatura. Nome, email e telefone deixaram de ser pedidos. */
class CostSimulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pais_matricula' => ['required', Rule::in(['uniao-europeia', 'outro'])],
            'estado_viatura' => ['required', Rule::in(['usado', 'novo'])],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'data_matricula' => ['required', 'date'],
            'combustivel' => ['required', Rule::in(['gasolina', 'diesel', 'eletrico'])],
            'cilindrada' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'tipo_medicao' => ['nullable', Rule::in(['WLTP', 'NEDC'])],
            'co2' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'emissao_particulas' => ['nullable', Rule::in(['+0.0001', '-0.0001'])],
            'tipo_veiculo' => ['nullable', Rule::in(['passageiros', 'hibrido', 'hibrido_plug_in'])],
            'autonomia' => ['nullable', Rule::in(['igual_superior', 'inferior'])],
            'valor_carro' => [
                'required', 'string', 'max:30',
                function ($attribute, $value, $fail) {
                    $valor = CostSimulationService::parseCarValue((string) $value);
                    if ($valor < 500 || $valor > 999999) {
                        $fail('O valor do carro deve estar entre 500€ e 999.999€.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'valor_carro.required' => 'Indique o valor do carro.',
        ];
    }
}
