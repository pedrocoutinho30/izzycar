<?php

namespace App\Services;

use App\Mail\FinancingDocumentsMail;
use App\Mail\ImportFormConfirmationMail;
use App\Mail\PartnerAttributionConflictMail;
use App\Models\Client;
use App\Models\FormProposal;
use App\Models\LeadActivity;
use App\Notifications\NewFormProposalNotification;
use App\Notifications\NewLeadNotification;
use App\Notifications\PartnerAttributionConflictNotification;
use App\Services\Quote\ImportQuoteContext;
use App\Services\Quote\ImportQuoteResult;
use App\Support\PushNotifier;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Submissão de um pedido de importação (cotação): cliente, FormProposal, timeline,
 * notificações e emails. Usado pelo formulário do site e pela API de parceiros.
 */
class ImportQuoteSubmission
{
    /**
     * @param array $data campos validados do pedido + data_processing_consent / newsletter_consent (bool)
     */
    public function submit(array $data, ImportQuoteContext $ctx): ImportQuoteResult
    {
        $formPropposalData = $data;
        unset($formPropposalData['data_processing_consent'], $formPropposalData['newsletter_consent']);
        $formPropposalData['retoma_photos'] = $ctx->retomaPhotoPaths;
        if ($ctx->originLabel !== null) {
            $formPropposalData['source'] = $ctx->originLabel;
        }

        // Normaliza o telemóvel (remove espaços/traços/prefixo internacional)
        // para manter o formato consistente na BD e na procura de duplicados.
        $phoneDigits = preg_replace('/[^0-9]/', '', $formPropposalData['phone']);
        if (strlen($phoneDigits) > 9) {
            $phoneDigits = substr($phoneDigits, -9);
        }
        $formPropposalData['phone'] = $phoneDigits;

        $dataProcessingConsent = (bool) ($data['data_processing_consent'] ?? false);
        $newsletterConsent = (bool) ($data['newsletter_consent'] ?? false);
        // O código de angariador (?angariador=) é validado contra users.referral_code:
        // um código que não existe é ignorado (não fica gravado nem atribui dono).
        $angariadorOwner = $ctx->partner;
        $angariadorCode = $angariadorOwner?->referral_code;

        // Regra única de duplicados (email OU telefone) — ver ClientMatcher.
        $matcher = app(ClientMatcher::class);
        $clientMatch = $matcher->find($formPropposalData['email'], $formPropposalData['phone']);
        $clientExist = $clientMatch?->client;
        $isDuplicateClient = (bool) $clientExist;
        $conflitoCom = null;

        if (!$clientExist) {

            $clientExist = Client::create([
                'name' => $formPropposalData['name'],
                'phone' => $formPropposalData['phone'],
                'email' => $formPropposalData['email'],
                'origin' => $ctx->originLabel ?? ($formPropposalData['source'] ?? null),
                'data_processing_consent' => $dataProcessingConsent,
                'newsletter_consent' => $newsletterConsent,
                'client_type' => $formPropposalData['buyer_type'],
                'is_lead' => true,
                'lead_source' => 'importacao',
                'angariador_code' => $angariadorCode,
                'owner_id' => $angariadorOwner?->id,
            ]);
            PushNotifier::notifyStaff(new NewLeadNotification($clientExist));
        } else {
            // Só preenche o que falta e junta consentimentos (quem já aceitou
            // a newsletter não a perde por não marcar a caixa outra vez).
            $matcher->complete($clientExist, [
                'name' => $formPropposalData['name'],
                'email' => $formPropposalData['email'],
                'phone' => $formPropposalData['phone'],
                'data_processing_consent' => $dataProcessingConsent,
                'newsletter_consent' => $newsletterConsent,
            ]);
            $matcher->logMatch($clientMatch, $formPropposalData['name'], 'Pedido de importação');
            $updateData = [];

            // O tipo de cliente só se preenche se ainda não estiver definido.
            if (blank($clientExist->client_type)) {
                $updateData['client_type'] = $formPropposalData['buyer_type'];
            }

            // O cliente fica atribuído ao parceiro durante 12 meses (Client::atribuicaoAtiva).
            // Dentro desse prazo o primeiro parceiro mantém-no; sem parceiro, com a
            // atribuição expirada ou numa nova referência do mesmo parceiro, esta
            // referência passa a valer (e reinicia a contagem).
            $anteriorId = $clientExist->owner_id;
            $anteriorAtivo = $clientExist->atribuicaoAtiva();
            // Outro parceiro referenciou um cliente que ainda é de um parceiro (dentro dos 12 meses): fica com o primeiro e a administração é avisada.
            $conflitoCom = ($angariadorOwner && $anteriorAtivo && (int) $anteriorId !== $angariadorOwner->id) ? $clientExist->owner : null;
            if ($angariadorOwner && (!$anteriorAtivo || (int) $anteriorId === $angariadorOwner->id)) {
                $updateData['owner_id'] = $angariadorOwner->id;
                $updateData['angariador_code'] = $angariadorCode;
                $updateData['owner_atribuido_em'] = now();
            }

            if ($updateData) {
                $clientExist->update($updateData);
            }
            if ($angariadorOwner && $anteriorId && (int) $anteriorId !== $angariadorOwner->id && isset($updateData['owner_id'])) {
                LeadActivity::log(
                    $clientExist->id,
                    'Cliente atribuído a novo parceiro',
                    "A atribuição anterior ({$anteriorId}) tinha expirado ao fim de " . config('angariadores.atribuicao_meses', 12) . " meses; este pedido atribuiu o cliente a {$angariadorOwner->full_name}.",
                    'bi-person-badge',
                    'info'
                );
            }
        }
        $formPropposalData['client_id'] = $clientExist->id;
        $formPropposalData['angariador_code'] = $angariadorCode;
        // Oportunidade de Importação que originou o pedido (slug validado; um slug inexistente é ignorado).
        $deal = $ctx->deal;
        $formPropposalData['import_deal_id'] = $deal?->id;
        $formPropposalData['origin_channel'] = $deal ? ($angariadorCode ? 'angariador' : ($ctx->originChannel ?? 'direto')) : null;
        $formPropposalData['status'] = 'novo';
        $formPropposalData['version'] = $formPropposalData['submodel'] ?? null;
        unset($formPropposalData['submodel']);
        //Guardar o formulário de proposta
        $proposal = FormProposal::create($formPropposalData);
        PushNotifier::notifyStaff(new NewFormProposalNotification($proposal));

        // Depois de gravar, uma falha de email (SMTP) não pode devolver erro ao
        // visitante: o pedido já existe e voltar a submeter duplicaria a lead.
        $enviar = function (callable $envio, string $descricao) use ($proposal) {
            try {
                $envio();
            } catch (\Throwable $e) {
                report($e);
                Log::warning("Pedido de importação #{$proposal->id}: falhou o envio de {$descricao}.");
            }
        };

        // Enviar email de confirmação ao cliente
        if ($clientExist->email) {
            $enviar(fn () => Mail::to($clientExist->email)->send(new ImportFormConfirmationMail($proposal, $clientExist)), 'confirmação ao cliente');

            // Se optou por financiamento, envia também a documentação necessária
            // para o processo de crédito pessoal.
            if ($proposal->payment_type === 'financiamento') {
                $enviar(fn () => Mail::to($clientExist->email)->send(new FinancingDocumentsMail($proposal, $clientExist)), 'documentação de financiamento');
            }
        }

        // Registar na timeline
        LeadActivity::log(
            $clientExist->id,
            'Pedido de importação submetido',
            $ctx->timelineChannel . ($deal ? " Oportunidade de importação: {$deal->displayTitle()}." : '') . ($proposal->brand ? " Veículo: {$proposal->brand} {$proposal->model}." : '') . ($proposal->budget ? " Orçamento: {$proposal->budget}€." : ''),
            'bi-envelope-fill',
            'primary'
        );

        if ($conflitoCom) {
            $expiraEm = $clientExist->atribuicaoExpiraEm();
            LeadActivity::log(
                $clientExist->id,
                'Pedido de parceiro — cliente já atribuído a outro parceiro',
                "{$angariadorOwner->full_name} referenciou este cliente, mas continua atribuído a {$conflitoCom->full_name}"
                    . ($expiraEm ? ' até ' . $expiraEm->format('d/m/Y') : '') . '.',
                'bi-people-fill',
                'warning'
            );
            PushNotifier::notifyStaff(new PartnerAttributionConflictNotification($clientExist, $angariadorOwner, $conflitoCom));
            $adminEmail = config('mail.admin_address', env('MAIL_FROM_ADDRESS', 'geral@izzycar.pt'));
            $enviar(fn () => Mail::to($adminEmail)->send(new PartnerAttributionConflictMail($clientExist, $angariadorOwner, $conflitoCom, $expiraEm)), 'aviso de conflito de atribuição');
        }

        // Se o email+telefone já correspondiam a um cliente existente, avisar a
        // administração para gerir manualmente este caso (pode já ter uma lead/
        // processo em curso, um angariador diferente, etc.).
        if ($isDuplicateClient) {
            LeadActivity::log(
                $clientExist->id,
                'Novo pedido de importação — cliente já existente',
                "Este formulário foi associado a este registo pelo {$clientMatch->byLabel()}. O pedido ficou na ficha do " . ($clientExist->is_lead ? 'lead' : 'cliente') . '.',
                'bi-exclamation-triangle-fill',
                'warning'
            );

            $adminEmail = config('mail.admin_address', env('MAIL_FROM_ADDRESS', 'geral@izzycar.pt'));

            $enviar(fn () => Mail::raw(
                "Foi submetido um novo pedido de importação através do formulário por alguém que já existe nos registos (associado pelo {$clientMatch->byLabel()}).\n\n"
                    . "Cliente: {$clientExist->name} (#{$clientExist->id})\n"
                    . "Email: {$clientExist->email}\n"
                    . "Telefone: {$clientExist->phone}\n\n"
                    . "Abrir a ficha: " . route($clientExist->is_lead ? 'admin.v2.leads.show' : 'admin.v2.clients.show', $clientExist->id),
                function ($message) use ($adminEmail) {
                    $message->to($adminEmail)
                        ->subject('Novo Pedido de Importação — Cliente Já Existente');
                }
            ), 'aviso de cliente existente');
        }

        // Montar corpo do email em texto
        $body = "
        Novo Pedido de Importação \n
        Nome: {$proposal->name} \n
        Telemóvel: {$proposal->phone} \n
        Email: {$proposal->email} \n
        Como conheceu: {$proposal->source} \n
        Mensagem: {$proposal->message} \n

        Particular ou Empresa: {$proposal->buyer_type} \n
        Tipo de Pagamento: {$proposal->payment_type} \n
        Data Estimada da Compra: {$proposal->estimated_purchase_date} \n
        ";

        $body .= "Consentimento Tratamento de Dados: " . ($dataProcessingConsent ? 'Sim' : 'Não') . " \n";
        $body .= "Consentimento Newsletter: " . ($newsletterConsent ? 'Sim' : 'Não') . " \n";
        $body .= "Opção Anúncio: {$proposal->ad_option} \n";
        $body .= "Links: {$proposal->ad_links} \n";

        // Se for 'nao_sei' adiciona as preferências
        if ($proposal->ad_option === 'nao_sei') {
            $body .= "
            --- Preferências --- \n
            Marca: {$proposal->brand} \n
            Modelo: {$proposal->model} \n
            Sub-modelo: {$proposal->version} \n
            Combustível: {$proposal->fuel} \n
            Ano mínimo: {$proposal->year_min} \n
            KM máximo: {$proposal->km_max} \n
            Cor: {$proposal->color} \n
            Budget: {$proposal->budget} \n
            Caixa: {$proposal->gearbox} \n
            Extras: {$proposal->extras} \n
            ";
        }

        // Se tem retoma, adiciona os dados da viatura atual
        if ($proposal->retoma_option === 'sim') {
            $numFotos = count($proposal->retoma_photos ?? []);
            $body .= "
            --- Retoma ---\n
            Marca: {$proposal->retoma_brand} \n
            Modelo: {$proposal->retoma_model} \n
            Ano: {$proposal->retoma_year} \n
            KM: {$proposal->retoma_km} \n
            Combustível: {$proposal->retoma_fuel} \n
            Mais informações: {$proposal->retoma_info} \n
            Fotos: {$numFotos} \n
            ";
        }



        // Enviar email
        $enviar(fn () => Mail::raw($body, function ($message) {
            $message->to('geral@izzycar.pt')
                ->subject('Novo Pedido de Importação');
        }), 'aviso à administração');
        return new ImportQuoteResult($proposal, $clientExist, ! $isDuplicateClient);
    }
}
