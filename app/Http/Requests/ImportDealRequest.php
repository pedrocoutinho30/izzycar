<?php

namespace App\Http\Requests;

use App\Enums\ImportDealStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // o acesso é do grupo de rotas
    }

    /** «Porque selecionámos» e «Incluído» chegam como listas de checkboxes; guardam-se como uma linha por item. */
    protected function prepareForValidation(): void
    {
        foreach (['reasons', 'included'] as $k) {
            if (is_array($this->input($k))) {
                $this->merge([$k => implode("\n", array_filter(array_map('trim', array_map('strval', $this->input($k)))))]);
            }
        }
    }

    public function rules(): array
    {
        $money = 'nullable|numeric|min:0|max:9999999';
        $id = $this->route('import_deal')?->id;

        return [
            'brand' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'version' => 'nullable|string|max:255',
            'year' => 'nullable|integer|min:1980|max:' . (date('Y') + 1),
            'first_registration' => 'nullable|date',
            'mileage' => 'nullable|integer|min:0|max:3000000',
            'fuel' => 'nullable|string|max:50',
            'power' => 'nullable|integer|min:0|max:3000',
            'transmission' => 'nullable|string|max:50',
            'origin_country' => 'nullable|string|max:80',
            'color' => 'nullable|string|max:80',
            'equipment' => 'nullable|string|max:3000',

            'source_url' => 'nullable|url|max:1000',
            'source_platform' => 'nullable|string|max:100',
            'seller_name' => 'nullable|string|max:255',
            'listing_ref' => 'nullable|string|max:100',
            'analysed_at' => 'nullable|date',
            'internal_notes' => 'nullable|string|max:5000',

            'pricing_mode' => ['required', Rule::in(['detailed', 'manual'])],
            'purchase_price' => $money, 'transport_cost' => $money, 'isv_cost' => $money, 'inspection_cost' => $money,
            'legalization_cost' => $money, 'registration_cost' => $money, 'fees_cost' => $money, 'other_costs' => $money,
            'turnkey_manual' => $money,
            'reference_price' => $money,
            'reference_date' => 'nullable|date',
            'reference_links' => 'nullable|string|max:3000',
            'reference_count' => 'nullable|integer|min:0|max:1000',
            'reference_notes' => 'nullable|string|max:3000',

            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'reasons' => 'nullable|string|max:3000',
            'highlights' => 'nullable|string|max:2000',
            'included' => 'nullable|string|max:2000',
            'public_notes' => 'nullable|string|max:2000',

            'status' => ['required', Rule::in([ImportDealStatus::Rascunho->value, ImportDealStatus::Agendada->value, ImportDealStatus::Publicada->value, ImportDealStatus::Indisponivel->value, ImportDealStatus::Arquivada->value])],
            'published_at' => 'nullable|date|required_if:status,agendada',
            'expires_at' => 'nullable|date|after:published_at',
            'featured' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0|max:9999',

            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('import_deals', 'slug')->ignore($id)],
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:320',
            'focus_keyword' => 'nullable|string|max:255',
            'og_image_file' => 'nullable|image|max:8192',

            'photos' => 'nullable|array|max:20',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            'photo_rights_confirmed' => 'nullable|boolean',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            // Direitos sobre as fotografias: obrigatório confirmar ao carregar novas fotos ou ao publicar com fotos.
            if ($this->hasFile('photos') && ! $this->boolean('photo_rights_confirmed')) {
                $v->errors()->add('photo_rights_confirmed', 'Confirma que tens autorização para usar as fotografias no site e nos materiais promocionais.');
            }
            if ($this->input('pricing_mode') === 'manual' && $this->input('status') === 'publicada' && ! (float) $this->input('turnkey_manual')) {
                $v->errors()->add('turnkey_manual', 'Indica o preço estimado chave na mão para publicar.');
            }
        });
    }
}
