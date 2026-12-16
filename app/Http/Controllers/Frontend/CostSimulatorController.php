<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\CostSimulationRequest;
use App\Mail\CostSimulatorShareMail;
use App\Models\Brand;
use App\Models\CostSimulator;
use App\Services\CostSimulationService;
use App\Support\AttributionData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/**
 * Simulador de custos: o visitante simula e vê o resultado sem se identificar. O email (PDF) e o
 * pedido de acompanhamento são opcionais, na página de resultado. Só o pedido de acompanhamento cria lead.
 * O acesso ao resultado e ao PDF é pelo token (48 caracteres aleatórios), nunca pelo id.
 */
class CostSimulatorController extends Controller
{
    /** Máximos de envios por email: por simulação e, por destinatário, à hora. */
    private const MAX_EMAILS_POR_SIMULACAO = 5;
    private const MAX_EMAILS_POR_DESTINATARIO = 3;

    public function __construct(private CostSimulationService $service)
    {
    }

    public function index()
    {
        $brands = Brand::with('models')->get();

        return view('frontend.cost-simulator.simulator', compact('brands'));
    }

    public function calculate(CostSimulationRequest $request)
    {
        // Duplo clique / reenvio do mesmo formulário: reaproveita a simulação em vez de criar outra.
        $impressao = sha1(json_encode($request->validated()));
        $ultima = $request->session()->get('cost_simulator_last');
        if (is_array($ultima) && ($ultima['hash'] ?? null) === $impressao && now()->timestamp - ($ultima['at'] ?? 0) < 60
            && CostSimulator::where('token', $ultima['token'])->exists()) {
            return redirect()->route('frontend.cost-simulator.result', $ultima['token']);
        }

        $simulation = $this->service->create($request->validated(), AttributionData::fromRequest($request));
        $request->session()->put('cost_simulator_last', ['hash' => $impressao, 'token' => $simulation->token, 'at' => now()->timestamp]);

        return redirect()->route('frontend.cost-simulator.result', $simulation->token)->with('sim_completed', true);
    }

    public function result(string $token)
    {
        $simulation = $this->find($token);
        $client = $simulation->isLegacy() ? $simulation->client : null;

        return view('frontend.cost-simulator.result', [
            'simulation' => $simulation,
            'breakdown' => $this->service->breakdown($simulation),
            'vehicleRows' => $this->service->vehicleRows($simulation),
            'vehicle' => $simulation->vehicleLabel(),
            'tableIsv' => $simulation->isv_table,
            'isv' => $simulation->isv_cost,
            'name' => $client?->name,
            'leadRequested' => $simulation->lead_requested_at !== null,
            'situacoes' => (array) __('simulator.contact.situacoes'),
            'prazos' => (array) __('simulator.contact.prazos'),
        ]);
    }

    public function pdf(string $token)
    {
        $simulation = $this->find($token);
        $simulation->increment('pdf_downloads');

        return $this->renderPdf($simulation)->download($this->pdfName($simulation));
    }

    /** Conta o clique no pedido de acompanhamento (a abertura do formulário). Não cria nada além do contador. */
    public function contactClick(string $token)
    {
        $this->find($token)->increment('contact_clicks');

        return response()->noContent();
    }

    public function sendEmail(Request $request, string $token)
    {
        $simulation = $this->find($token);
        $data = $request->validate([
            'share_email' => ['required', 'email:rfc', 'max:255'],
        ], [
            'share_email.required' => 'Indique o email para onde quer receber a simulação.',
            'share_email.email' => 'Por favor, insira um email válido.',
        ]);
        $destino = mb_strtolower(trim($data['share_email']));

        // Evita usar o site para encher a caixa de alguém: limite por simulação e por destinatário (hash, o email não fica na cache).
        $chave = 'cost-sim-email:'.sha1($destino);
        if ($simulation->email_requests >= self::MAX_EMAILS_POR_SIMULACAO || RateLimiter::tooManyAttempts($chave, self::MAX_EMAILS_POR_DESTINATARIO)) {
            return $this->backToResult($token)->withErrors(['share_email' => 'Já enviámos esta simulação várias vezes. Aguarde um pouco ou descarregue o PDF.']);
        }
        RateLimiter::hit($chave, 3600);

        try {
            Mail::to($destino)->send(new CostSimulatorShareMail(
                $simulation,
                $this->service->breakdown($simulation),
                route('frontend.cost-simulator.result', $simulation->token),
                $this->renderPdf($simulation)->output(),
                $simulation->vehicleLabel(),
            ));
        } catch (\Throwable $e) {
            Log::error('Falha ao enviar a simulação de custos por email', ['simulation' => $simulation->id, 'error' => $e->getMessage()]);

            return $this->backToResult($token)->withErrors(['share_email' => 'Não foi possível enviar o email agora. Pode descarregar o PDF ou tentar mais tarde.']);
        }

        // Guarda só o email indicado: não cria cliente nem lead (enviar não é pedir contacto).
        $simulation->forceFill(['shared_email' => $destino, 'email_sent_at' => now()])->save();
        $simulation->increment('email_requests');

        return $this->backToResult($token)->with('sim_email_sent', $destino)->with('sim_email_requested', true);
    }

    public function requestContact(Request $request, string $token)
    {
        $simulation = $this->find($token);

        $data = $request->validate([
            'contact_name' => ['required', 'string', 'min:3', 'max:255'],
            'contact_email' => ['required', 'email:rfc', 'max:255'],
            'contact_phone' => ['required', 'string', function ($attribute, $value, $fail) {
                $phone = preg_replace('/[^0-9]/', '', $value);
                if (strlen($phone) > 9) {
                    $phone = substr($phone, -9);
                }
                if (! preg_match('/^9[1236][0-9]{7}$/', $phone) || preg_match('/^(\d)\1{8}$/', $phone)
                    || in_array($phone, ['912345678', '987654321'], true)) {
                    $fail('Por favor, insira um número de telemóvel português válido.');
                }
            }],
            'situacao' => ['required', Rule::in(CostSimulationService::SITUACOES)],
            'prazo' => ['required', Rule::in(CostSimulationService::PRAZOS)],
            'observacoes' => ['nullable', 'string', 'max:2000'],
            'contact_consent' => ['accepted'],
            'newsletter_consent' => ['nullable', 'boolean'],
        ], [
            'contact_name.required' => 'O nome é obrigatório.',
            'contact_name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'contact_email.required' => 'O email é obrigatório.',
            'contact_email.email' => 'Por favor, insira um email válido.',
            'contact_phone.required' => 'O telefone é obrigatório.',
            'situacao.required' => 'Indique a sua situação atual.',
            'prazo.required' => 'Indique o prazo previsto.',
            'contact_consent.accepted' => 'É necessário autorizar o contacto para podermos responder ao seu pedido.',
        ]);

        $result = $this->service->requestFollowUp($simulation, [
            'name' => $data['contact_name'],
            'email' => $data['contact_email'],
            'phone' => $data['contact_phone'],
            'situacao' => $data['situacao'],
            'prazo' => $data['prazo'],
            'observacoes' => $data['observacoes'] ?? null,
            'newsletter_consent' => $request->boolean('newsletter_consent'),
        ]);

        if (! $result['already']) {
            $this->service->notifyTeam($simulation->refresh(), $result['client']);
        }

        // Só uma lead nova (ou o primeiro pedido desta simulação) conta como "lead criada" no analytics.
        return $this->backToResult($token)->with('sim_contact_sent', true)->with('sim_lead_created', ! $result['already']);
    }

    private function find(string $token): CostSimulator
    {
        // Tokens têm 48 caracteres; qualquer outra coisa é 404 sem ir à BD.
        abort_unless(preg_match('/^[A-Za-z0-9_-]{20,128}$/', $token) === 1, 404);

        return CostSimulator::where('token', $token)->firstOrFail();
    }

    private function backToResult(string $token)
    {
        return redirect()->route('frontend.cost-simulator.result', $token);
    }

    private function renderPdf(CostSimulator $simulation)
    {
        $logoPath = public_path('img/logo-contrato.png');

        return Pdf::loadView('pdf.cost-simulator', [
            'simulation' => $simulation,
            'breakdown' => $this->service->breakdown($simulation),
            'vehicleRows' => $this->service->vehicleRows($simulation),
            'vehicle' => $simulation->vehicleLabel(),
            'isvTable' => (float) $simulation->isv_cost > 0 ? $simulation->isv_table : null,
            'logo' => file_exists($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null,
        ]);
    }

    private function pdfName(CostSimulator $simulation): string
    {
        return 'simulacao-custos-importacao-'.$simulation->created_at->format('Ymd').'.pdf';
    }
}
