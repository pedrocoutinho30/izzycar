<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Api\V1\Concerns\IsvRules;
use App\Services\Isv\IsvInput;
use Illuminate\Foundation\Http\FormRequest;

class ImportCostSimulateRequest extends FormRequest
{
    use IsvRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->isvRules() + ['car_value' => ['required', 'numeric', 'between:500,999999']];
    }

    public function isvInput(): IsvInput
    {
        return $this->toIsvInput();
    }
}
