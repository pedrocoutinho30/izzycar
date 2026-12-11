<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SetPasswordMail;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ConvertedProposal;
use App\Models\LeadActivity;
use App\Models\User;
use App\Models\AngariadorContrato;
use App\Services\AngariadorContractService;
use App\Services\AngariadorIdentityDocuments;
use App\Services\AngariadorMetricsService;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Administração de angariadores: listagem+métricas, detalhe (sem
 * impersonation), impersonation reversível e ledger de comissões
 * cross-angariador com alerta de atraso (>48h após entrega sem pagamento).
 */
class AngariadorAdminController extends Controller
{
    public function index(Request $request)
    {
        $service = new AngariadorMetricsService();
        $rows = $service->forAllAngariadores($request->date_from, $request->date_to);
        $totals = $service->totals($rows);

        $pending = User::role('angariador')->where('status', 'pendente')->orderBy('created_at')->get();

        return view('admin.v2.angariadores.index', compact('rows', 'totals', 'pending'));
    }

    /**
     * Aprova uma candidatura de angariador — a conta passa a "aprovado" e só
     * agora é enviado o email de "definir password" (o registo público nunca
     * o envia, para não dar acesso antes de a administração validar o caso).
     * Se ainda não tiver um código de angariador, é gerado automaticamente
     * a partir do nome. Se ainda não tiver comissão definida, assume-se o
     * valor de referência de 100€ — evita comissões silenciosamente a
     * zero para quem entra pela candidatura pública (que não pede este
     * valor) e ninguém reparar que falta configurá-lo.
     */
    public function approve(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $user->update([
            'status' => 'aprovado',
            'referral_code' => $user->referral_code
                ?? User::generateUniqueReferralCode($user->name, $user->last_name),
            'commission_fixed_value' => $user->commission_fixed_value ?? 100,
        ]);

        $token = Password::broker('setup')->createToken($user);
        $url = route('password.setup', ['token' => $token, 'email' => $user->email]);
        Mail::to($user->email)->send(new SetPasswordMail($user, $url));

        return back()->with('success', 'Candidatura aprovada. Foi enviado um email para o angariador definir a password.');
    }

    public function reject(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $user->update(['status' => 'rejeitado']);

        // Candidatura rejeitada: não há razão para guardar o documento de identificação.
        AngariadorIdentityDocuments::apagar($user);

        return back()->with('success', 'Candidatura rejeitada.');
    }

    /**
     * Apaga a conta do angariador. Leads e comissões associadas não são
     * apagadas — ficam apenas sem "dono" (owner_id a NULL), pois é esse o
     * comportamento das foreign keys na base de dados. O aviso com as
     * contagens reais é mostrado no ecrã de listagem antes de confirmar.
     */
    public function destroy(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Não pode apagar a sua própria conta.');
        }

        AngariadorIdentityDocuments::apagar($user);

        $user->delete();

        return redirect()->route('admin.v2.angariadores.index')
            ->with('success', 'Angariador apagado com sucesso.');
    }

    public function show(User $user, Request $request)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $metrics = (new AngariadorMetricsService())->forUser($user->id, $request->date_from, $request->date_to);

        $leads = Client::where('owner_id', $user->id)
            ->with(['proposals', 'formProposals'])
            ->latest()
            ->get();

        return view('admin.v2.angariadores.show', array_merge($metrics, [
            'angariador' => $user,
            'contratos' => AngariadorContrato::where('user_id', $user->id)->latest('id')->get(),
            'leads' => $leads,
            'activity' => $this->buildActivityTimeline($user),
        ]));
    }

    /** Abre a frente ou o verso do documento de identificação enviado na candidatura. */
    public function identityDocument(User $user, string $lado)
    {
        abort_unless($user->hasRole('angariador'), 404);

        return AngariadorIdentityDocuments::resposta($user, $lado);
    }

    /**
     * Descarrega o contrato em vigor deste angariador/parceiro. Se as condições ou o
     * template mudaram desde o último PDF, emite uma nova versão e guarda a anterior.
     */
    public function contract(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $contrato = AngariadorContractService::contratoAtual($user, auth()->id());

        return AngariadorContractService::respostaContrato($contrato, 'contrato_angariador_' . Str::slug($user->full_name) . '.pdf');
    }

    /** Descarrega uma versão anterior do contrato, tal como foi emitida. */
    public function contractVersion(User $user, AngariadorContrato $contrato)
    {
        abort_unless($user->hasRole('angariador') && $contrato->user_id === $user->id, 404);

        return AngariadorContractService::respostaContrato(
            $contrato,
            'contrato_angariador_' . Str::slug($user->full_name) . '_v' . $contrato->template_versao . '_' . $contrato->created_at->format('Ymd') . '.pdf'
        );
    }

    /** Modelo de contrato para análise: não está associado a ninguém nem guarda nada. */
    public function contractTemplate()
    {
        return response(AngariadorContractService::generateModelPdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="modelo_contrato_angariacao_parceria_izzycar.pdf"',
        ]);
    }

    /** Abre o contrato assinado carregado para este angariador. */
    public function signedContract(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        return AngariadorContractService::respostaAssinado($user);
    }

    public function uploadSignedContract(Request $request, User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $request->validate([
            'contrato_assinado' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'contrato_assinado.required' => 'Escolha o ficheiro do contrato assinado.',
            'contrato_assinado.mimes' => 'O contrato assinado tem de ser PDF, JPG ou PNG.',
            'contrato_assinado.max' => 'O ficheiro não pode ter mais de 10 MB.',
        ]);

        AngariadorContractService::guardarAssinado($user, $request->file('contrato_assinado'));

        return back()->with('success', 'Contrato assinado carregado. O angariador já o pode ver.');
    }

    public function destroySignedContract(User $user)
    {
        abort_unless($user->hasRole('angariador'), 404);

        AngariadorContractService::removerAssinado($user);

        return back()->with('success', 'Contrato assinado removido.');
    }

    /**
     * Junta num único histórico cronológico tudo o que este angariador fez
     * na plataforma com a própria conta: sessões (audit_logs, via os
     * eventos globais de Login/Logout) e apontamentos manuais que registou
     * em leads (lead_activities). Serve só para o admin perceber se o
     * angariador está a usar a plataforma — não é um mecanismo de controlo.
     */
    private function buildActivityTimeline(User $user, int $limit = 40)
    {
        $sessions = AuditLog::where('user_id', $user->id)
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function ($log) {
                [$icon, $color, $title] = match ($log->action) {
                    'login'   => ['bi-box-arrow-in-right', 'success', 'Iniciou sessão'],
                    'logout'  => ['bi-box-arrow-left', 'secondary', 'Terminou sessão'],
                    'created' => ['bi-plus-circle-fill', 'primary', 'Criou registo'],
                    'updated' => ['bi-pencil-fill', 'info', 'Atualizou registo'],
                    'deleted' => ['bi-trash-fill', 'danger', 'Apagou registo'],
                    default   => ['bi-circle-fill', 'secondary', ucfirst($log->action)],
                };

                return (object) [
                    'icon' => $icon,
                    'color' => $color,
                    'title' => $title,
                    'body' => $log->description,
                    'created_at' => $log->created_at,
                ];
            });

        $notes = LeadActivity::where('user_id', $user->id)
            ->with('client')
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function ($activity) {
                return (object) [
                    'icon' => $activity->icon,
                    'color' => $activity->color,
                    'title' => $activity->title . ($activity->client ? ' — ' . $activity->client->name : ''),
                    'body' => $activity->body,
                    'created_at' => $activity->created_at,
                ];
            });

        return $sessions->merge($notes)->sortByDesc('created_at')->take($limit)->values();
    }

    public function impersonate(User $user, Request $request)
    {
        abort_unless($user->hasRole('angariador'), 404);

        $impersonatorId = Auth::id();
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $impersonatorId);

        return redirect()->route('admin.angariador.dashboard')
            ->with('success', 'Está agora a visualizar a aplicação como ' . $user->name . '.');
    }

    public function stopImpersonating(Request $request)
    {
        $originalId = $request->session()->pull('impersonator_id');

        abort_unless($originalId, 403);

        Auth::loginUsingId($originalId);
        $request->session()->regenerate();

        return redirect()->route('admin.v2.angariadores.index')
            ->with('success', 'Deixou de visualizar como angariador.');
    }

    public function comissoes(Request $request)
    {
        $query = ConvertedProposal::with(['client', 'owner', 'statusHistories'])
            ->whereNotNull('owner_id');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->filled('owner_id')) {
            $query->where('owner_id', $request->owner_id);
        }
        if ($request->filled('status')) {
            $query->where('comissao_paga', $request->status === 'pago');
        }

        $convertedProposals = $query->latest()->get();
        [$recebido, $pendente] = ConvertedProposal::commissionTotals($convertedProposals);
        $angariadores = User::role('angariador')->orderBy('name')->get();

        return view('admin.v2.angariadores.comissoes', [
            'convertedProposals' => $convertedProposals,
            'comissaoRecebida' => $recebido,
            'comissaoPendente' => $pendente,
            'angariadores' => $angariadores,
        ]);
    }

    public function togglePaid(Request $request, ConvertedProposal $proposal)
    {
        if ($proposal->comissao_paga) {
            $proposal->update(['comissao_paga' => false, 'comissao_paga_em' => null]);
            return back()->with('success', 'Comissão marcada como pendente.');
        }

        $proposal->update([
            'comissao_paga' => true,
            'comissao_paga_em' => $request->input('paid_at', now()->toDateString()),
        ]);

        return back()->with('success', 'Comissão marcada como paga.');
    }

    /** Marca várias comissões como pagas de uma vez (as já pagas ficam como estão). */
    public function payMany(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'paid_at' => 'nullable|date',
        ]);

        $paidAt = $data['paid_at'] ?? now()->toDateString();
        $count = 0;

        // Um a um, para disparar os hooks do modelo (movimentos financeiros, datas).
        ConvertedProposal::whereIn('id', $data['ids'])
            ->whereNotNull('owner_id')
            ->where('comissao_paga', false)
            ->get()
            ->each(function (ConvertedProposal $proposal) use ($paidAt, &$count) {
                $proposal->update(['comissao_paga' => true, 'comissao_paga_em' => $paidAt]);
                $count++;
            });

        return back()->with('success', $count === 1 ? '1 comissão marcada como paga.' : "{$count} comissões marcadas como pagas.");
    }

    /**
     * Anexa (ou substitui) o comprovativo de transferência desta comissão —
     * independente do estado pago/pendente, para poder ser carregado em
     * qualquer momento diretamente na linha da comissão.
     */
    public function uploadReceipt(Request $request, ConvertedProposal $proposal)
    {
        $request->validate([
            'comprovativo' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        if ($proposal->comprovativo_pagamento) {
            PrivateFiles::apagar($proposal->comprovativo_pagamento);
        }

        $proposal->update([
            'comprovativo_pagamento' => PrivateFiles::guardar($request->file('comprovativo'), 'comissoes/comprovativos'),
        ]);

        return back()->with('success', 'Comprovativo anexado.');
    }
}
