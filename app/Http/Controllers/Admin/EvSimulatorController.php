<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EvSimulation;
use App\Services\EvSimulatorService;
use Illuminate\Http\Request;

class EvSimulatorController extends Controller
{
    public function __construct(private EvSimulatorService $service) {}

    /** Estatísticas das simulações concluídas. */
    public function index(Request $request)
    {
        $f = $request->validate([
            'from' => 'nullable|date', 'to' => 'nullable|date', 'reason' => 'nullable|in:need,considering,first',
            'segment' => 'nullable|in:citadino,compacto,familiar,suv,unknown',
            'rating' => 'nullable|in:very_favorable,favorable,conditional,unfavorable',
        ]);
        $base = fn () => EvSimulation::query()
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($f['reason'] ?? null, fn ($q, $v) => $q->where('reason', $v))
            ->when($f['segment'] ?? null, fn ($q, $v) => $q->where('segment', $v))
            ->when($f['rating'] ?? null, fn ($q, $v) => $q->where('rating', $v));

        $totals = $base()->selectRaw('count(*) as total, avg(budget) as avg_budget, avg(annual_saving) as avg_saving,
            sum(cta_clicks) as cta, sum(pdf_downloads) as pdf, sum(shares) as shares')->first();

        $dist = fn (string $col) => $base()->whereNotNull($col)->selectRaw("$col as k, count(*) as n")->groupBy($col)->orderByDesc('n')->pluck('n', 'k')->all();
        $budgetCase = "case when budget < 10000 then 'lt10' when budget < 20000 then '10_20' when budget < 30000 then '20_30' when budget < 50000 then '30_50' else 'gt50' end";

        return view('admin.v2.ev-simulator.index', [
            'filters' => $f,
            'stats' => [
                ['title' => 'Simulações concluídas', 'value' => (int) $totals->total, 'icon' => 'lightning-charge', 'color' => 'primary'],
                ['title' => 'Últimos 7 dias', 'value' => $base()->where('created_at', '>=', now()->subDays(7))->count(), 'icon' => 'calendar-week', 'color' => 'info'],
                ['title' => 'Últimos 30 dias', 'value' => $base()->where('created_at', '>=', now()->subDays(30))->count(), 'icon' => 'calendar-month', 'color' => 'info'],
                ['title' => 'Orçamento médio', 'value' => $totals->avg_budget ? number_format($totals->avg_budget, 0, ',', '.').' €' : '—', 'icon' => 'cash', 'color' => 'success'],
                ['title' => 'Poupança anual média', 'value' => $totals->avg_saving !== null ? number_format($totals->avg_saving, 0, ',', '.').' €' : '—', 'icon' => 'piggy-bank', 'color' => 'success'],
                ['title' => 'Cliques no CTA (não são pedidos)', 'value' => (int) $totals->cta, 'icon' => 'cursor', 'color' => 'warning'],
                ['title' => 'Exportações PDF', 'value' => (int) $totals->pdf, 'icon' => 'file-earmark-pdf', 'color' => 'secondary'],
                ['title' => 'Utilizações da partilha', 'value' => (int) $totals->shares, 'icon' => 'share', 'color' => 'secondary'],
            ],
            'distributions' => [
                'Motivo de aquisição' => $this->label($dist('reason'), 'reason'),
                'Combustível atual' => $this->label($dist('fuel'), 'fuel'),
                'Quilómetros anuais' => $this->label($dist('km_band'), 'km_band'),
                'Carregamento em casa' => $this->label($dist('home'), 'home'),
                'Carregamento no trabalho' => $this->label($dist('work'), 'work'),
                'Segmento pretendido' => $this->label($dist('segment'), 'segment'),
                'Orçamento' => $this->budget($base()->selectRaw("$budgetCase as k, count(*) as n")->groupBy('k')->pluck('n', 'k')->all()),
                'Compatibilidade' => $this->label($dist('rating'), 'rating', 'ev_simulator.result.ratings'),
            ],
        ]);
    }

    private function label(array $rows, string $group, ?string $path = null): array
    {
        $labels = __($path ?? 'ev_simulator.opts.'.$group);
        $out = [];
        foreach ($rows as $k => $n) {
            $out[$labels[$k] ?? $k] = $n;
        }

        return $out;
    }

    private function budget(array $rows): array
    {
        $names = ['lt10' => 'Menos de 10.000 €', '10_20' => '10.000 – 20.000 €', '20_30' => '20.000 – 30.000 €', '30_50' => '30.000 – 50.000 €', 'gt50' => 'Mais de 50.000 €'];
        $out = [];
        foreach ($names as $k => $name) {
            if (! empty($rows[$k])) {
                $out[$name] = $rows[$k];
            }
        }

        return $out;
    }

    public function editSettings()
    {
        return view('admin.v2.ev-simulator.settings', ['s' => $this->service->settings(), 'updatedAt' => $this->service->settingsUpdatedAt()]);
    }

    public function updateSettings(Request $request)
    {
        $n = 'required|numeric|min:0';
        $v = $request->validate([
            'fuel_prices.diesel' => $n, 'fuel_prices.petrol' => $n,
            'electricity.home' => $n, 'electricity.work' => $n, 'electricity.public' => $n,
            'consumption.citadino' => $n, 'consumption.compacto' => $n, 'consumption.familiar' => $n, 'consumption.suv' => $n, 'consumption.unknown' => $n,
            'maintenance_saving' => $n, 'charger_cost' => $n,
            'power.home' => 'required|numeric|min:0.5', 'power.work' => 'required|numeric|min:0.5',
            'annual_km.*' => 'required|numeric|min:1', 'daily_km.*' => 'required|numeric|min:1', 'hours.*' => 'required|numeric|min:0.1',
            'mix.*.*' => 'required|numeric|min:0|max:100',
            'budget.min' => 'required|integer|min:0', 'budget.max' => 'required|integer|gt:budget.min',
            'budget.step' => 'required|integer|min:1', 'budget.default' => 'required|integer|min:0',
        ]);
        foreach ($v['mix'] as $profile => $m) {
            if (abs(array_sum($m) - 100) > 0.01) {
                return back()->withInput()->withErrors(['mix' => 'Cada perfil de carregamento tem de somar 100%.']);
            }
        }
        $this->service->saveSettings($v);

        return redirect()->route('admin.v2.ev-simulator.settings.edit')->with('success', 'Valores do simulador guardados.');
    }
}
