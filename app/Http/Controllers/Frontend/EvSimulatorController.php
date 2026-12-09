<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\EvOverridesRequest;
use App\Http\Requests\EvSimulationRequest;
use App\Models\EvSimulation;
use App\Services\EvSimulatorService;
use Barryvdh\DomPDF\Facade\Pdf;

class EvSimulatorController extends Controller
{
    public function __construct(private EvSimulatorService $service) {}

    public function index()
    {
        return view('frontend.ev-simulator.form', ['budget' => $this->service->settings()['budget']]);
    }

    public function store(EvSimulationRequest $request)
    {
        $sim = $this->service->create($request->validated());

        return redirect()->route('frontend.ev-simulator.show', $sim);
    }

    public function show(EvSimulation $simulation)
    {
        return view('frontend.ev-simulator.result', $this->viewData($simulation, $simulation->results, $simulation->overrides ?? []));
    }

    /** Recálculo imediato (sem gravar): as fórmulas ficam só no serviço. */
    public function recalculate(EvOverridesRequest $request, EvSimulation $simulation)
    {
        return response()->json($this->service->decorate($this->service->resultsFor($simulation, $request->overrides())));
    }

    /** Link público. Com alterações novas cria outra simulação, sem tocar na original. */
    public function share(EvOverridesRequest $request, EvSimulation $simulation)
    {
        $overrides = $request->overrides();
        $target = $overrides == ($simulation->overrides ?? [])
            ? $simulation
            : $this->service->create($simulation->answers, $overrides, $simulation->assumptions, $simulation->results['compat']);
        $target->increment('shares');

        return response()->json(['url' => route('frontend.ev-simulator.show', $target)]);
    }

    public function pdf(EvOverridesRequest $request, EvSimulation $simulation)
    {
        $overrides = $request->hasAny(EvSimulatorService::OVERRIDE_KEYS) ? $request->overrides() : ($simulation->overrides ?? []);
        $results = $this->service->resultsFor($simulation, $overrides);
        $simulation->increment('pdf_downloads');

        $pdf = Pdf::loadView('pdf.ev-simulator', $this->viewData($simulation, $results, $overrides) + [
            'logo' => $this->logo(),
        ]);

        return $pdf->download('simulacao-mobilidade-eletrica-'.$simulation->created_at->format('Ymd').'.pdf');
    }

    /** Conta o clique e segue para o pedido de importação existente (não é um pedido submetido). */
    public function cta(EvSimulation $simulation)
    {
        $simulation->increment('cta_clicks');

        return redirect()->route('frontend.form-import', ['source' => 'simulador-mobilidade-eletrica']);
    }

    private function viewData(EvSimulation $sim, array $results, array $overrides): array
    {
        $a = $sim->assumptions;
        foreach (['annual_km', 'fuel_consumption', 'fuel_price', 'ev_consumption', 'maintenance_saving', 'charger_cost'] as $k) {
            if (isset($overrides[$k])) {
                $a[$k] = $overrides[$k];
            }
        }
        foreach (['home', 'work', 'public'] as $p) {
            if (isset($overrides['price_'.$p])) {
                $a['prices'][$p] = $overrides['price_'.$p];
            }
        }
        if (isset($overrides['mix_home'])) {
            $a['mix'] = ['home' => $overrides['mix_home'], 'work' => $overrides['mix_work'], 'public' => $overrides['mix_public']];
        }

        return [
            'sim' => $sim, 'answers' => $sim->answers, 'results' => $this->service->decorate($results), 'effective' => $a, 'overrides' => $overrides,
            'compat' => $results['compat'], 'first' => $sim->isFirstCar(),
            'availability' => $this->service->availability($sim->answers),
            'pricesDate' => $sim->created_at,
        ];
    }

    private function logo(): ?string
    {
        $path = public_path('img/logo-contrato.png');

        return file_exists($path) ? 'data:image/png;base64,'.base64_encode(file_get_contents($path)) : null;
    }
}
