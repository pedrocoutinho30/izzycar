<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CostSimulator;
use App\Models\LeadActivity;
use App\Notifications\NewCostSimulatorNotification;
use App\Notifications\NewLeadNotification;
use App\Services\Isv\IsvInput;
use App\Support\IsvTableRenderer;
use App\Support\PushNotifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Simulador de custos de importação, fluxo sem identificação obrigatória.
 * O cálculo continua a ser do ImportCostSimulator (partilhado com a API de parceiros);
 * aqui só se grava o resultado, se apresenta e se trata do pedido de acompanhamento.
 */
class CostSimulationService
{
    public const SITUACOES = ['encontrei', 'a_procura', 'a_avaliar'];
    public const PRAZOS = ['imediato', '1_mes', '3_meses', '6_meses', 'sem_prazo'];

    public function __construct(private ImportCostSimulator $simulator, private ClientMatcher $matcher)
    {
    }

    /** Normaliza o valor escrito pelo visitante (30.000 / 30,5 / 30 000 / 30,000). */
    public static function parseCarValue(string $raw): float
    {
        $raw = preg_replace('/\s/', '', trim($raw));

        if (str_contains($raw, '.') && str_contains($raw, ',')) {
            // 30.000,50 → decimal=vírgula, milhares=ponto
            $raw = str_replace('.', '', $raw);
            $raw = str_replace(',', '.', $raw);
        } elseif (str_contains($raw, '.') && ! str_contains($raw, ',')) {
            $parts = explode('.', $raw);
            if (count($parts) > 1 && strlen(end($parts)) === 3) {
                $raw = str_replace('.', '', $raw); // 30.000 → milhares
            }
        } elseif (str_contains($raw, ',') && ! str_contains($raw, '.')) {
            $parts = explode(',', $raw);
            if (count($parts) === 2 && strlen($parts[1]) === 3) {
                $raw = str_replace(',', '', $raw); // 30,000 → milhares EN
            } else {
                $raw = str_replace(',', '.', $raw); // 30,5 → decimal PT
            }
        }

        return (float) preg_replace('/[^\d.]/', '', $raw);
    }

    /**
     * Calcula e grava a simulação, sem cliente. $attribution vem de AttributionData::fromRequest.
     *
     * @param  array<string, mixed>  $data  dados validados (CostSimulationRequest)
     */
    public function create(array $data, array $attribution = []): CostSimulator
    {
        $valorCarro = round(self::parseCarValue((string) $data['valor_carro']));
        $g = fn (string $k) => $data[$k] ?? null;

        $isvInput = new IsvInput(
            paisMatricula: (string) $g('pais_matricula'),
            estadoViatura: (string) $g('estado_viatura'),
            dataMatricula: Carbon::parse($g('data_matricula')),
            combustivel: (string) $g('combustivel'),
            cilindrada: $g('cilindrada'),
            co2: $g('co2'),
            tipoMedicao: $g('tipo_medicao'),
            emissaoParticulas: $g('combustivel') === 'diesel' ? $g('emissao_particulas') : '0',
            tipoVeiculo: (string) $g('tipo_veiculo'),
            autonomia: $g('autonomia'),
        );
        $custos = $this->simulator->simulate($isvInput, (float) $valorCarro);

        return CostSimulator::create($attribution + [
            'client_id' => null,
            'flow_version' => CostSimulator::FLOW_ANONYMOUS,
            'brand' => $g('brand'),
            'model' => $g('model'),
            'car_value' => $valorCarro,
            'commission_cost' => $custos->services['commission'],
            'inspection_commission_cost' => $custos->services['inspection'],
            'transport' => $custos->services['transport'],
            'ipo_cost' => $custos->services['ipo'],
            'imt_cost' => $custos->services['imt'],
            'registration_cost' => $custos->services['registration'],
            'plates_cost' => $custos->services['plates'],
            'total_cost' => $custos->totalCost,
            'isv_cost' => $custos->isv->isv,
            'isv_table' => IsvTableRenderer::render($isvInput, $custos->isv),
            'fuel' => $g('combustivel'),
            'year' => $g('data_matricula'),
            'cc' => $g('cilindrada'),
            'co2' => $g('co2'),
            'emissao_particulas' => $g('emissao_particulas'),
            'tipo_veiculo' => $g('tipo_veiculo'),
            'autonomia' => $g('autonomia'),
            'pais_matricula' => $g('pais_matricula'),
            'estado_viatura' => $g('estado_viatura'),
            'tipo_medicao' => $g('tipo_medicao'),
            'token' => Str::random(48),
        ]);
    }

    /**
     * Valores para a página, o PDF e o email: carro, ISV, serviços e total. Não há detalhe dos serviços
     * (decisão de negócio). Só usa o que ficou gravado, por isso serve também as simulações antigas.
     *
     * @return array{car: float, isv: float, services: float, total: float}
     */
    public function breakdown(CostSimulator $s): array
    {
        return [
            'car' => (float) $s->car_value,
            'isv' => (float) $s->isv_cost,
            'services' => $s->servicesTotal(),
            'total' => (float) $s->total_cost,
        ];
    }

    /**
     * Dados da viatura para mostrar (só os que existem), com os rótulos do formulário.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    public function vehicleRows(CostSimulator $s): array
    {
        $o = (array) __('simulator.form.options');
        $f = (array) __('simulator.form.fields');
        $opt = fn (string $group, ?string $v) => $v === null || $v === '' ? null : ($o[$group][$v] ?? $v);

        $year = null;
        if (filled($s->year)) {
            try {
                $year = Carbon::parse($s->year)->format('d/m/Y');
            } catch (\Throwable) {
                $year = (string) $s->year;
            }
        }

        // Campos de motor só fazem sentido conforme o tipo de propulsão:
        // elétricos não têm método de homologação/partículas; autonomia só em híbridos.
        $electric = $s->fuel === 'eletrico';
        $hybrid = in_array($s->tipo_veiculo, ['hibrido', 'hibrido_plug_in'], true);

        $rows = [
            [$f['pais_matricula'] ?? 'País da matrícula', $opt('pais_matricula', $s->pais_matricula)],
            [$f['estado_viatura'] ?? 'Estado da viatura', $opt('estado_viatura', $s->estado_viatura)],
            [$f['data_matricula'] ?? 'Data da matrícula', $year],
            [$f['combustivel'] ?? 'Combustível', $opt('combustivel', $s->fuel)],
            [$f['cilindrada'] ?? 'Cilindrada (cc)', filled($s->cc) ? (string) $s->cc : null],
            [$f['co2'] ?? 'CO₂ (g/km)', filled($s->co2) ? (string) $s->co2 : null],
            [$f['tipo_medicao'] ?? 'Método de homolog. CO₂', $electric ? null : $opt('tipo_medicao', $s->tipo_medicao)],
            [$f['emissao_particulas'] ?? 'Emissão de partículas', $electric ? null : $opt('emissao_particulas', $s->emissao_particulas)],
            [$f['tipo_veiculo'] ?? 'Tipo de veículo', $opt('tipo_veiculo', $s->tipo_veiculo)],
            [$f['autonomia'] ?? 'Autonomia da bateria', $hybrid && ! $electric ? $opt('autonomia', $s->autonomia) : null],
        ];

        return array_values(array_filter($rows, fn ($r) => filled($r[1])));
    }

    /**
     * Pedido de acompanhamento comercial: cria (ou reaproveita) a lead e liga-a à simulação.
     * Idempotente por simulação: um segundo pedido não cria nada de novo.
     *
     * @param  array<string, mixed>  $data  name, email, phone, situacao, prazo, observacoes, newsletter_consent
     * @return array{client: Client, created: bool, already: bool}
     */
    public function requestFollowUp(CostSimulator $s, array $data): array
    {
        return DB::transaction(function () use ($s, $data) {
            // Bloqueia a linha: dois cliques seguidos não criam duas leads.
            $s = CostSimulator::whereKey($s->id)->lockForUpdate()->firstOrFail();

            if ($s->lead_requested_at !== null && $s->client_id) {
                return ['client' => Client::findOrFail($s->client_id), 'created' => false, 'already' => true];
            }

            $phone = $this->normalizePhone((string) $data['phone']);
            $match = $this->matcher->find($data['email'], $phone);
            $newsletter = (bool) ($data['newsletter_consent'] ?? false);
            $created = false;

            if ($match) {
                $client = $match->client;
                $this->matcher->complete($client, [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $phone,
                    'data_processing_consent' => true,
                    'newsletter_consent' => $newsletter,
                ]);
                $this->matcher->logMatch($match, $data['name'], 'Simulação de custos');
            } else {
                $client = Client::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $phone,
                    'origin' => 'Simulador de Custos',
                    'is_lead' => true,
                    'lead_source' => 'simulador',
                    'data_processing_consent' => true,
                    'newsletter_consent' => $newsletter,
                ]);
                $created = true;
            }

            $s->forceFill([
                'client_id' => $client->id,
                'lead_requested_at' => now(),
                'lead_situacao' => $data['situacao'],
                'lead_prazo' => $data['prazo'],
                'lead_observacoes' => filled($data['observacoes'] ?? null) ? $data['observacoes'] : null,
                'read' => false,
            ])->save();

            $labels = (array) __('simulator.contact');
            $detalhe = ($s->vehicleLabel() !== '' ? $s->vehicleLabel().' — ' : '')
                .'Total estimado: '.number_format((float) $s->total_cost, 2, ',', '.').' €. '
                .'Situação: '.($labels['situacoes'][$data['situacao']] ?? $data['situacao']).'. '
                .'Prazo: '.($labels['prazos'][$data['prazo']] ?? $data['prazo']).'.'
                .(filled($data['observacoes'] ?? null) ? ' Observações: '.$data['observacoes'] : '');

            LeadActivity::log($client->id, 'Pediu acompanhamento após simulação de custos', $detalhe, 'bi-calculator-fill', 'success');

            if ($created) {
                PushNotifier::notifyStaff(new NewLeadNotification($client));
            }

            return ['client' => $client, 'created' => $created, 'already' => false];
        });
    }

    /** Aviso interno: só quando há pedido de acompanhamento (as simulações anónimas não notificam ninguém). */
    public function notifyTeam(CostSimulator $s, Client $client): void
    {
        PushNotifier::notifyStaff(new NewCostSimulatorNotification($s));

        try {
            Mail::raw("Pedido de acompanhamento após Simulador de Custos: {$client->name}, Email: {$client->email}, Telefone: {$client->phone}. "
                .($s->vehicleLabel() !== '' ? $s->vehicleLabel().'. ' : '')
                .'Valor do carro: '.number_format((float) $s->car_value, 2, ',', '.').' €, Custo total: '.number_format((float) $s->total_cost, 2, ',', '.').' €. '
                .'Situação: '.$s->lead_situacao.', prazo: '.$s->lead_prazo.'.', function ($message) {
                $message->to('geral@izzycar.pt')->subject('Novo pedido de acompanhamento (Simulador de Custos)');
            });
        } catch (\Throwable $e) {
            // O pedido já está gravado e visível na gestão: o aviso por email é só um extra.
            Log::warning('Falha no aviso interno do simulador de custos', ['simulation' => $s->id, 'error' => $e->getMessage()]);
        }
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        return strlen($digits) > 9 ? substr($digits, -9) : $digits;
    }
}
