<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Api\V1\Concerns\IsvRules;
use App\Services\Isv\IsvInput;
use Illuminate\Foundation\Http\FormRequest;

class IsvCalculateRequest extends FormRequest
{
    use IsvRules;

    public function authorize(): bool
    {
        return true; // o acesso é da chave da API (middleware api.client)
    }

    public function rules(): array
    {
        return $this->isvRules();
    }

    public function isvInput(): IsvInput
    {
        return $this->toIsvInput();
    }
}
