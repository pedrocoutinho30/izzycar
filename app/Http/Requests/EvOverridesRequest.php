<?php

namespace App\Http\Requests;

use App\Services\EvSimulatorService;
use Illuminate\Foundation\Http\FormRequest;

/** Alterações opcionais da pessoa na página de resultados (recálculo, partilha, PDF). */
class EvOverridesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [];
        foreach (EvSimulatorService::OVERRIDE_KEYS as $k) {
            $max = match (true) {
                str_starts_with($k, 'mix_') => 100,
                str_starts_with($k, 'price_'), $k === 'fuel_price' => 10,
                in_array($k, ['fuel_consumption', 'ev_consumption'], true) => 100,
                $k === 'annual_km' => 200000,
                default => 1000000,
            };
            $rules[$k] = ['nullable', 'numeric', 'min:0', 'max:'.$max];
        }

        return $rules;
    }

    /** Alterações já limpas e com as percentagens verificadas. */
    public function overrides(): array
    {
        $sim = $this->route('simulation');

        return app(EvSimulatorService::class)->sanitizeOverrides($this->validated(), $sim->answers, $sim->assumptions);
    }
}
