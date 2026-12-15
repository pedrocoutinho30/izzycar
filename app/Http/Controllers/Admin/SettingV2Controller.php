<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LegalizationSettingsRequest;
use App\Http\Requests\FeeSettingsRequest;
use App\Models\Setting;
use App\Services\ImportFeeCalculator;
use App\Services\ThumbnailService;
use App\Support\LegalizationPricing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingV2Controller extends Controller
{
    public function index(Request $request)
    {
        $query = Setting::query();

        // Filtro de pesquisa
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('label', 'like', '%' . $request->search . '%');
            });
        }

        // Filtro por tipo
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $settings = $query->orderBy('title')->paginate(15)->withQueryString();

        // Estatísticas
        $stats = [
            [
                'title' => 'Total de Configurações',
                'value' => Setting::count(),
                'color' => 'primary',
                'icon' => 'bi-gear'
            ],
            [
                'title' => 'Tipo Texto',
                'value' => Setting::where('type', 'text')->count(),
                'color' => 'info',
                'icon' => 'bi-input-cursor-text'
            ],
            [
                'title' => 'Tipo Imagem',
                'value' => Setting::where('type', 'image')->count(),
                'color' => 'success',
                'icon' => 'bi-image'
            ],
            [
                'title' => 'Tipo Boolean',
                'value' => Setting::where('type', 'boolean')->count(),
                'color' => 'warning',
                'icon' => 'bi-toggle-on'
            ]
        ];

        return view('admin.v2.settings.index', compact('settings', 'stats'));
    }

    /** Secção "Legalizações": preços das modalidades da página pública (Standard e Completa). */
    public function legalizations()
    {
        return view('admin.v2.settings.legalizations', [
            'visible' => LegalizationPricing::visible(),
            'standard' => LegalizationPricing::standard(),
            'complete' => LegalizationPricing::complete(),
        ]);
    }

    public function updateLegalizations(LegalizationSettingsRequest $request)
    {
        $v = $request->validated();

        // Cada escrita via modelo invalida a cache das definições (Setting::booted), por isso o site vê já os novos valores.
        $linhas = [
            LegalizationPricing::KEY_VISIBLE => ['boolean', $request->boolean('prices_visible') ? '1' : '0'],
            LegalizationPricing::KEY_STANDARD => ['number', $v['standard_price']],
            LegalizationPricing::KEY_COMPLETE => ['number', $v['complete_price']],
        ];
        foreach ($linhas as $label => [$type, $value]) {
            Setting::updateOrCreate(
                ['label' => $label],
                ['title' => LegalizationPricing::TITLES[$label], 'type' => $type, 'value' => (string) $value]
            );
        }

        return redirect()->route('admin.v2.settings.legalizations')
            ->with('success', 'Preços de legalização atualizados.');
    }

    /** Secção "Honorários": mínimo, percentagem e IVA usados pelo simulador e pelas cotações novas. */
    public function fees(ImportFeeCalculator $fees)
    {
        return view('admin.v2.settings.fees', ['params' => $fees->params()]);
    }

    public function updateFees(FeeSettingsRequest $request)
    {
        $v = $request->validated();

        // Escrever via modelo invalida a cache das definições; simulações e cotações já guardadas não mudam.
        $linhas = ['fee_minimum' => $v['minimum_fee'], 'fee_percentage' => $v['fee_percentage'], 'fee_vat_rate' => $v['vat_rate']];
        foreach ($linhas as $label => $value) {
            Setting::updateOrCreate(
                ['label' => $label],
                ['title' => ImportFeeCalculator::TITLES[$label], 'type' => 'number', 'value' => (string) $value]
            );
        }

        return redirect()->route('admin.v2.settings.fees')->with('success', 'Honorários atualizados.');
    }

    public function create()
    {
        return view('admin.v2.settings.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'label' => 'required|string|max:255|unique:settings,label',
            'tipo' => 'required|string|in:text,number,boolean,image',
            'valor' => $request->input('tipo') === 'image' && $request->hasFile('valor')
                ? ['file', 'mimes:jpg,jpeg,png,webp,gif,ico', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/x-icon,image/vnd.microsoft.icon', 'max:5120']
                : ['nullable', 'string', 'max:65535'],
        ]);

        $data = [
            'title' => $validated['titulo'],
            'label' => $validated['label'],
            'type' => $validated['tipo'],
            'value' => $request->valor
        ];

        // Upload de imagem se for o caso
        if ($request->tipo === 'image' && $request->hasFile('valor')) {
            $file = $request->file('valor');
            // Nome gerado (nunca o do cliente) e extensão decidida pelo servidor.
            $path = $file->store('settings', 'public');
            $data['value'] = $path;

            if ($request->label === 'logo') {
                app(ThumbnailService::class)->generateForLogo($path);
            }
        }

        Setting::create($data);

        return redirect()->route('admin.v2.settings.index')
            ->with('success', 'Configuração criada com sucesso!');
    }

    public function edit($id)
    {
        $setting = Setting::findOrFail($id);
        return view('admin.v2.settings.form', compact('setting'));
    }

    public function update(Request $request, $id)
    {
        $setting = Setting::findOrFail($id);

        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'label' => 'required|string|max:255|unique:settings,label,' . $setting->id,
            'tipo' => 'required|string|in:text,number,boolean,image',
            'valor' => $request->input('tipo') === 'image' && $request->hasFile('valor')
                ? ['file', 'mimes:jpg,jpeg,png,webp,gif,ico', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,image/x-icon,image/vnd.microsoft.icon', 'max:5120']
                : ['nullable', 'string', 'max:65535'],
        ]);

        $data = [
            'title' => $validated['titulo'],
            'label' => $validated['label'],
            'type' => $validated['tipo'],
            'value' => $request->valor
        ];

        // Upload de nova imagem
        if ($request->tipo === 'image' && $request->hasFile('valor')) {
            // Apagar imagem antiga
            if ($setting->value && str_starts_with($setting->value, 'settings/') && !str_contains($setting->value, '..') && Storage::disk('public')->exists($setting->value)) {
                Storage::disk('public')->delete($setting->value);
            }

            $file = $request->file('valor');
            $path = $file->store('settings', 'public');
            $data['value'] = $path;

            if ($setting->label === 'logo') {
                app(ThumbnailService::class)->generateForLogo($path);
            }
        }

        $setting->update($data);

        return redirect()->route('admin.v2.settings.index')
            ->with('success', 'Configuração atualizada com sucesso!');
    }

    public function destroy($id)
    {
        $setting = Setting::findOrFail($id);

        // Eliminar imagem se existir
        if ($setting->type === 'image' && $setting->value) {
            if (Storage::disk('public')->exists($setting->value)) {
                Storage::disk('public')->delete($setting->value);
            }
        }

        $setting->delete();

        return redirect()->route('admin.v2.settings.index')
            ->with('success', 'Configuração eliminada com sucesso!');
    }
}
