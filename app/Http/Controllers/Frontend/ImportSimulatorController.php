<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\IsvCalculator;
use App\Services\Isv\IsvInput;
use App\Support\IsvTableRenderer;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ImportSimulatorController extends Controller
{
    public function index()
    {
        return view('isv.simulator');
    }

    public function calcular(Request $request)
    {
        // O cálculo vive em App\Services\IsvCalculator (partilhado com a API de parceiros).
        $input = new IsvInput(
            paisMatricula: (string) $request->pais_matricula, // uniao-europeia ou outro
            estadoViatura: (string) $request->estado_viatura, // 'novo' ou 'usado'
            dataMatricula: Carbon::parse($request->data_matricula),
            combustivel: (string) $request->combustivel,
            cilindrada: $request->cilindrada,
            co2: $request->co2,
            tipoMedicao: $request->tipo_medicao,
            emissaoParticulas: $request->combustivel === 'diesel' ? $request->emissao_particulas : '0', // '+0.0001' ou '0'
            tipoVeiculo: (string) $request->tipo_veiculo, // 'passageiros', 'hibrido', 'hibrido_plug_in'
            autonomia: $request->autonomia,
        );

        $result = app(IsvCalculator::class)->calculate($input);

        return response()->json([
            'html' => IsvTableRenderer::render($input, $result),
            'isv' => $result->isv,
        ]);
    }
}
