<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\LegalizationRequestForm;
use App\Mail\LegalizationRequestMail;
use App\Models\Client;
use App\Models\LeadActivity;
use App\Models\LegalizationRequest;
use App\Notifications\NewLeadNotification;
use App\Services\ClientMatcher;
use App\Services\PrivateFiles;
use App\Support\PushNotifier;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Formulário público de pedido de legalização (/formulario-legalizacao). */
class LegalizationRequestController extends Controller
{
    /** Email da administração que recebe o aviso (o mesmo da consignação). */
    private const ADMIN_EMAIL = 'geral@izzycar.pt';

    public function create()
    {
        // ?plano=standard|completa (CTAs dos cartões de preços) pré-seleciona a modalidade; valor desconhecido é ignorado.
        $plano = request()->query('plano');

        return view('frontend.legalization-form', [
            'sentRef' => session('legalization_request_ref'),
            'selectedPlan' => array_key_exists((string) $plano, LegalizationRequest::SERVICE_PLANS) ? $plano : null,
        ]);
    }

    public function store(LegalizationRequestForm $request)
    {
        $data = $request->validated();
        $ref = 'LEG-'.strtoupper(substr(md5(uniqid('', true)), 0, 6));

        // Anexos: disco privado (só o backoffice autenticado os vê). Um anexo que falhe não perde o pedido.
        $paths = [];
        foreach ((array) $request->file('documents', []) as $file) {
            try {
                if ($file && $file->isValid()) {
                    // Mantém o nome original (limpo) para o backoffice o mostrar; o prefixo evita colisões.
                    $nome = Str::random(8).'-'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), '_').'.'.$file->guessExtension();
                    $paths[] = $file->storeAs('legalization-requests/'.$ref, $nome, PrivateFiles::DISCO_PRIVADO);
                }
            } catch (\Throwable $e) {
                \Log::warning('LegalizationRequest anexo: '.get_class($e), ['reference' => $ref]);
            }
        }

        $phone = preg_replace('/[^\d+]/', '', (string) $data['phone']);

        $legalizationRequest = LegalizationRequest::create([
            'reference' => $ref,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $phone,
            'brand' => $data['brand'],
            'model' => $data['model'],
            'first_registration_date' => $data['first_registration_date'],
            'origin_country' => $data['origin_country'],
            'fuel' => $data['fuel'],
            'in_portugal' => $data['in_portugal'] === 'sim',
            'entry_date' => $data['in_portugal'] === 'sim' ? $data['entry_date'] : null,
            'has_coc' => $data['has_coc'],
            'inspection_done' => $data['inspection_done'],
            'isv_regime' => $data['isv_regime'],
            'service_plan' => $data['service_plan'] ?? null,
            'documents' => $paths,
            'message' => $data['message'] ?? null,
            'data_processing_consent' => true,
            'status' => 'novo',
        ]);

        // Lead: reaproveita o cliente por email/telefone ou cria uma nova. Uma falha aqui não perde o pedido.
        try {
            $client = $this->registarLead($legalizationRequest);
            $legalizationRequest->update(['client_id' => $client->id]);
        } catch (\Throwable $e) {
            \Log::error('LegalizationRequest lead: '.get_class($e), ['reference' => $ref]);
        }

        // O email é um aviso: o pedido já está guardado, por isso uma falha de envio só fica no log.
        try {
            Mail::to(self::ADMIN_EMAIL)->send(new LegalizationRequestMail($legalizationRequest));
        } catch (\Throwable $e) {
            \Log::error('LegalizationRequest email: '.get_class($e), ['reference' => $ref]);
        }

        return redirect()->route('frontend.legalization-form')->with('legalization_request_ref', $ref);
    }

    private function registarLead(LegalizationRequest $pedido): Client
    {
        $matcher = app(ClientMatcher::class);
        $match = $matcher->find($pedido->email, $pedido->phone);

        if ($match) {
            $client = $match->client;
            $matcher->complete($client, [
                'name' => $pedido->name,
                'email' => $pedido->email,
                'phone' => $pedido->phone,
                'data_processing_consent' => true,
            ]);
            $matcher->logMatch($match, $pedido->name, 'Pedido de legalização');
        } else {
            $client = Client::create([
                'name' => $pedido->name,
                'phone' => $pedido->phone,
                'email' => $pedido->email,
                'origin' => 'Legalização',
                'is_lead' => true,
                'lead_source' => 'legalizacao',
                'data_processing_consent' => true,
            ]);
            PushNotifier::notifyStaff(new NewLeadNotification($client));
        }

        LeadActivity::log(
            $client->id,
            'Pedido de legalização submetido',
            "{$pedido->brand} {$pedido->model} ({$pedido->origin_country}), referência {$pedido->reference}."
                .($pedido->servicePlanLabel() ? " Modalidade: {$pedido->servicePlanLabel()}." : ''),
            'bi-file-earmark-check',
            'primary'
        );

        return $client;
    }
}
