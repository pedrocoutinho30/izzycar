<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ImportCostSimulator;
use App\Services\Isv\IsvInput;
use App\Support\IsvTableRenderer;
use Carbon\Carbon;
use App\Mail\CostSimulatorResultMail;
use App\Models\Client;
use App\Services\ClientMatcher;
use App\Models\CostSimulator;
use App\Models\LeadActivity;
use App\Models\Setting;
use App\Models\Brand;
use App\Notifications\NewCostSimulatorNotification;
use App\Notifications\NewLeadNotification;
use App\Support\PushNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CostSimulatorController extends Controller
{
    public function index()
    {
        $brands = Brand::with('models')->get();
        return view('frontend.cost-simulator.simulator', compact('brands'));
    }

    public function calculate(Request $request)
    {
        // Validação rigorosa dos dados do cliente
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:255',
            'email' => [
                'required',
                'email:rfc', // Valida formato RFC (removido DNS que pode falhar)
                'max:255',
                function ($attribute, $value, $fail) {
                    // Bloquear emails temporários/descartáveis comuns
                    $blockedDomains = ['tempmail.com', 'guerrillamail.com', 'mailinator.com', '10minutemail.com', 'throwaway.email', 'trashmail.com'];
                    $domain = substr(strrchr($value, "@"), 1);
                    if (in_array(strtolower($domain), $blockedDomains)) {
                        $fail('Por favor, utilize um email válido.');
                    }
                },
            ],
            'phone' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    // Normalizar para validação (remover prefixos e espaços)
                    $phone = preg_replace('/[^0-9]/', '', $value);
                    if (strlen($phone) > 9) {
                        $phone = substr($phone, -9);
                    }

                    // Validar formato português
                    if (!preg_match('/^9[1236][0-9]{7}$/', $phone)) {
                        $fail('Por favor, insira um número de telemóvel português válido.');
                        return;
                    }

                    // Bloquear números com todos os dígitos iguais (911111111, 922222222, etc)
                    if (preg_match('/^(\d)\1{8}$/', $phone)) {
                        $fail('Por favor, insira um número de telemóvel válido (o número inserido não é real).');
                        return;
                    }

                    // Bloquear sequências óbvias (912345678, 987654321)
                    if (in_array($phone, ['911111111', '922222222', '912345678', '987654321', '123456789', '111111111', '222222222', '333333333'])) {
                        $fail('Por favor, insira um número de telemóvel válido.');
                        return;
                    }
                },
            ],
            'data_processing_consent' => ['required', 'accepted'],
        ], [
            'name.required' => 'O nome é obrigatório.',
            'name.min' => 'O nome deve ter pelo menos 3 caracteres.',
            'email.required' => 'O email é obrigatório.',
            'email.email' => 'Por favor, insira um email válido.',
            'phone.required' => 'O telefone é obrigatório.',
            'data_processing_consent.required' => 'É necessário aceitar o tratamento de dados para continuar.',
            'data_processing_consent.accepted' => 'É necessário aceitar o tratamento de dados para continuar.',
        ]);

        // Se a validação falhou, Laravel automaticamente redireciona de volta com os erros e old() input

        // Normalizar telefone (remover espaços e prefixos internacionais)
        $phone = preg_replace('/[^0-9]/', '', $request->input('phone'));
        if (strlen($phone) > 9) {
            $phone = substr($phone, -9); // Pegar apenas os últimos 9 dígitos
        }
        $normalizedPhone = $phone;

        // Regra única de duplicados (email OU telefone) — ver ClientMatcher.
        $matcher = app(ClientMatcher::class);
        $match = $matcher->find($request->input('email'), $normalizedPhone);

        $newsletterConsent      = $request->boolean('newsletter_consent');
        $dataProcessingConsent  = true;

        if ($match) {
            // Antes reescrevia nome, email e telefone de quem já existia (um
            // telefone igual trocava o email de outra pessoa). Agora só preenche
            // o que falta e junta consentimentos.
            $client = $match->client;
            $matcher->complete($client, [
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'phone' => $normalizedPhone,
                'data_processing_consent' => $dataProcessingConsent,
                'newsletter_consent' => $newsletterConsent,
            ]);
            $matcher->logMatch($match, $request->input('name'), 'Simulação de custos');
        } else {
            $client = Client::create([
                'name'                    => $request->input('name'),
                'email'                   => $request->input('email'),
                'phone'                   => $normalizedPhone,
                'origin'                  => 'Simulador de Custos',
                'is_lead'                 => true,
                'lead_source'             => 'simulador',
                'data_processing_consent' => $dataProcessingConsent,
                'newsletter_consent'      => $newsletterConsent,
            ]);
            PushNotifier::notifyStaff(new NewLeadNotification($client));
        }
        // Normalizar e validar valor do carro
        $valorCarroRaw = $request->input('valor_carro', '');
        $valorCarroRaw = trim($valorCarroRaw);
        $valorCarroRaw = preg_replace('/\s/', '', $valorCarroRaw);

        if (str_contains($valorCarroRaw, '.') && str_contains($valorCarroRaw, ',')) {
            // 30.000,50 → decimal=vírgula, milhares=ponto
            $valorCarroRaw = str_replace('.', '', $valorCarroRaw);
            $valorCarroRaw = str_replace(',', '.', $valorCarroRaw);
        } elseif (str_contains($valorCarroRaw, '.') && !str_contains($valorCarroRaw, ',')) {
            $parts = explode('.', $valorCarroRaw);
            if (count($parts) > 1 && strlen(end($parts)) === 3) {
                $valorCarroRaw = str_replace('.', '', $valorCarroRaw); // 30.000 → milhares
            }
        } elseif (str_contains($valorCarroRaw, ',') && !str_contains($valorCarroRaw, '.')) {
            $parts = explode(',', $valorCarroRaw);
            if (count($parts) === 2 && strlen($parts[1]) === 3) {
                $valorCarroRaw = str_replace(',', '', $valorCarroRaw); // 30,000 → milhares EN
            } else {
                $valorCarroRaw = str_replace(',', '.', $valorCarroRaw); // 30,5 → decimal PT
            }
        }

        $valorCarroRaw = preg_replace('/[^\d.]/', '', $valorCarroRaw);
        $valorCarro = (float) $valorCarroRaw;

        if ($valorCarro < 500 || $valorCarro > 999999) {
            return back()->withInput()->withErrors([
                'valor_carro' => 'O valor do carro deve estar entre 500€ e 999.999€.',
            ]);
        }

        $valorCarro = round($valorCarro);
        $request->merge(['valor_carro' => $valorCarro]);

        // Cálculo do ISV e dos custos (services partilhados com a API de parceiros)
        $isvInput = new IsvInput(
            paisMatricula: (string) $request->pais_matricula,
            estadoViatura: (string) $request->estado_viatura,
            dataMatricula: Carbon::parse($request->data_matricula),
            combustivel: (string) $request->combustivel,
            cilindrada: $request->cilindrada,
            co2: $request->co2,
            tipoMedicao: $request->tipo_medicao,
            emissaoParticulas: $request->combustivel === 'diesel' ? $request->emissao_particulas : '0',
            tipoVeiculo: (string) $request->tipo_veiculo,
            autonomia: $request->autonomia,
        );
        $custos = app(ImportCostSimulator::class)->simulate($isvInput, (float) $valorCarro);

        $tableIsv = IsvTableRenderer::render($isvInput, $custos->isv);
        $isv = $custos->isv->isv;
        $commission_cost = $custos->services['commission'];
        $inspection_commission_cost = $custos->services['inspection'];
        $transporte = $custos->services['transport'];
        $custo_imt = $custos->services['imt'];
        $custo_ipo = $custos->services['ipo'];
        $custo_registo = $custos->services['registration'];
        $custo_matriculas = $custos->services['plates'];
        $custoTotal = $custos->totalCost;

        $token = Str::random(48);

        $costSimulator = CostSimulator::create([
            'client_id' => $client->id,
            'brand' => $request->input('brand'),
            'model' => $request->input('model'),
            'car_value' => $valorCarro,
            'commission_cost' => $commission_cost,
            'inspection_commission_cost' => $inspection_commission_cost,
            'transport' => $transporte,
            'ipo_cost' => $custo_ipo,
            'imt_cost' => $custo_imt,
            'registration_cost' => $custo_registo,
            'plates_cost' => $custo_matriculas,
            'total_cost' => $custoTotal,
            'isv_cost' => $isv,
            'isv_table' => $tableIsv,
            'fuel' => $request->input('combustivel'),
            'year' => $request->input('data_matricula'),
            'cc' => $request->input('cilindrada'),
            'co2' => $request->input('co2'),
            'emissao_particulas' => $request->input('emissao_particulas'),
            'tipo_veiculo' => $request->input('tipo_veiculo'),
            'autonomia' => $request->input('autonomia'),
            'pais_matricula' => $request->input('pais_matricula'),
            'token' => $token,
        ]);
        PushNotifier::notifyStaff(new NewCostSimulatorNotification($costSimulator));

        // Notificação interna
        Mail::raw("Novo Simulador de Custos submetido por {$client->name}, Email: {$client->email}, Telefone: {$client->phone}. Valor do Carro: {$valorCarro}€, ISV: {$isv}€, Custo Total: {$custoTotal}€.", function ($message) {
            $message->to('geral@izzycar.pt')
                ->subject('Novo Simulador de Custos');
        });

        // Email ao cliente com link para os resultados
        $resultUrl = route('frontend.cost-simulator.result', $token);
        Mail::to($client->email)->send(new CostSimulatorResultMail($costSimulator, $client->name, $resultUrl));

        // Registar na timeline
        LeadActivity::log(
            $client->id,
            'Simulação de custos submetida',
            ($costSimulator->brand ? "{$costSimulator->brand} {$costSimulator->model} — " : '') . "Total estimado: {$custoTotal}€.",
            'bi-calculator-fill',
            'info'
        );

        return redirect()->route('frontend.cost-simulator')
            ->with('pending_email', $client->email);
    }

    public function result(string $token)
    {
        $costSimulator = CostSimulator::where('token', $token)->firstOrFail();
        $client = $costSimulator->client;

        $servicos = $costSimulator->commission_cost
            + $costSimulator->inspection_commission_cost
            + $costSimulator->transport
            + $costSimulator->ipo_cost
            + $costSimulator->imt_cost
            + $costSimulator->registration_cost
            + $costSimulator->plates_cost
            + ImportCostSimulator::FIXED_SERVICES; // valor fixo para outros serviços (o mesmo do cálculo)

        return view('frontend.cost-simulator.result', [
            'valorCarro' => $costSimulator->car_value,
            'tableIsv'   => $costSimulator->isv_table,
            'isv'        => $costSimulator->isv_cost,
            'servicos'   => $servicos,
            'custoTotal' => $costSimulator->total_cost,
            'name'       => $client->name ?? 'Cliente',
            'email'      => $client->email ?? '',
            'phone'      => $client->phone ?? '',
        ]);
    }
}
