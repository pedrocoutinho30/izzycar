<?php

namespace App\Http\Requests\Api\V1\Concerns;

use App\Services\Isv\IsvInput;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

/** Regras e conversão partilhadas pelos pedidos que precisam do cálculo do ISV. */
trait IsvRules
{
    /**
     * Só `combustivel` é sempre obrigatório. Num elétrico o ISV é 0, por isso os restantes
     * campos nem são exigidos nem validados (exclude_if). Nos híbridos a autonomia é obrigatória.
     */
    protected function isvRules(): array
    {
        $naoEletrico = fn (array $regras) => array_merge(['exclude_if:combustivel,eletrico', 'required_unless:combustivel,eletrico'], $regras);

        return [
            'combustivel' => ['required', Rule::in(['gasolina', 'diesel', 'eletrico'])],
            'pais_matricula' => $naoEletrico([Rule::in(['uniao-europeia', 'outro'])]),
            'estado_viatura' => $naoEletrico([Rule::in(['usado', 'novo'])]),
            'data_matricula' => $naoEletrico(['date_format:Y-m-d', 'before_or_equal:today']),
            'tipo_veiculo' => $naoEletrico([Rule::in(['passageiros', 'hibrido', 'hibrido_plug_in'])]),
            'cilindrada' => $naoEletrico(['integer', 'between:1,10000']),
            'co2' => $naoEletrico(['integer', 'between:0,600']),
            'tipo_medicao' => $naoEletrico([Rule::in(['WLTP', 'NEDC'])]),
            'emissao_particulas' => ['exclude_if:combustivel,eletrico', 'required_if:combustivel,diesel', 'nullable', Rule::in(['+0.0001', '-0.0001'])],
            'autonomia' => ['exclude_if:combustivel,eletrico', 'required_if:tipo_veiculo,hibrido,hibrido_plug_in', 'nullable', Rule::in(['igual_superior', 'inferior'])],
        ];
    }

    protected function toIsvInput(): IsvInput
    {
        // Elétrico: ISV 0, os restantes dados não contam (o calculador sai logo).
        if ($this->input('combustivel') === 'eletrico') {
            return new IsvInput('', '', Carbon::today(), 'eletrico', null, null, null, null, '', null);
        }

        return new IsvInput(
            paisMatricula: $this->input('pais_matricula'),
            estadoViatura: $this->input('estado_viatura'),
            dataMatricula: Carbon::parse($this->input('data_matricula')),
            combustivel: $this->input('combustivel'),
            cilindrada: $this->input('cilindrada'),
            co2: $this->input('co2'),
            tipoMedicao: $this->input('tipo_medicao'),
            emissaoParticulas: $this->input('combustivel') === 'diesel' ? $this->input('emissao_particulas') : '0',
            tipoVeiculo: $this->input('tipo_veiculo'),
            autonomia: $this->input('autonomia'),
        );
    }
}
