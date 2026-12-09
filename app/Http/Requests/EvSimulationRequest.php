<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Formulário público de três etapas do simulador de mobilidade elétrica. */
class EvSimulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $b = app(\App\Services\EvSimulatorService::class)->settings()['budget'];
        $ownsCar = fn () => $this->input('reason') !== 'first';
        $homeOk = fn () => in_array($this->input('home'), ['yes', 'install'], true);
        $workOk = fn () => $this->input('work') === 'yes';
        $time = ['up_2h', '2_5h', 'overnight', 'unknown'];

        return [
            'reason' => ['required', Rule::in(['need', 'considering', 'first'])],
            'fuel' => [Rule::requiredIf($ownsCar), 'nullable', Rule::in(['diesel', 'petrol', 'hybrid'])],
            'consumption' => [Rule::requiredIf($ownsCar), 'nullable', 'numeric', 'min:0.5', 'max:30'],
            'km_band' => [Rule::requiredIf($ownsCar), 'nullable', Rule::in(['lt10', '10_20', '20_30', 'gt30'])],
            'home' => ['required', Rule::in(['yes', 'install', 'no', 'unknown'])],
            'work' => ['required', Rule::in(['yes', 'no', 'unknown'])],
            'home_time' => [Rule::requiredIf($homeOk), 'nullable', Rule::in($time)],
            'work_time' => [Rule::requiredIf($workOk), 'nullable', Rule::in($time)],
            'public' => [Rule::requiredIf(fn () => ! $homeOk() && ! $workOk()), 'nullable', Rule::in(['yes', 'no', 'unknown'])],
            'daily_km' => ['required', Rule::in(['up_30', '30_70', '70_150', 'gt150', 'unknown'])],
            'long_trips' => ['required', Rule::in(['rarely', 'few_year', 'monthly', 'weekly', 'unknown'])],
            'segment' => ['required', Rule::in(['citadino', 'compacto', 'familiar', 'suv', 'unknown'])],
            'budget' => ['required', 'numeric', 'min:'.$b['min'], 'max:1000000'],
        ];
    }

    public function attributes(): array
    {
        return __('ev_simulator.attributes');
    }
}
