<?php

namespace App\Services;

use App\Enums\TratamentoIvaComissao;
use App\Models\AngariadorContrato;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse as Response;

/**
 * Contrato de Angariação e Parceria Comercial em PDF, com o mesmo layout do
 * contrato de cotação (ContractService).
 *
 * Cada PDF emitido fica guardado (AngariadorContrato) com a versão do template e as
 * condições comerciais do momento, para que alterações posteriores ao perfil ou ao
 * texto nunca alterem retroativamente um contrato já emitido.
 */
class AngariadorContractService
{
    /** Disco privado onde ficam os PDFs gerados. */
    private const DISCO_GERADOS = 'local';

    public static function versaoTemplate(): string
    {
        return (string) config('angariadores.contrato_versao');
    }

    /**
     * Dados do perfil que o contrato precisa e que podem faltar; o PDF deixa
     * linhas em branco para preencher à mão e a ficha avisa o admin.
     *
     * @return array<string, string> campo => etiqueta
     */
    public static function camposEmFalta(User $angariador): array
    {
        $coletiva = $angariador->entity_type === 'coletiva';

        $campos = $coletiva
            ? ['legal_name' => 'designação social', 'nif' => 'NIPC', 'location' => 'sede social', 'legal_representative' => 'representante legal']
            : ['nif' => 'NIF', 'location' => 'morada'];

        $campos += [
            'iban' => 'IBAN',
            'commission_fixed_value' => 'comissão',
            'commission_vat_treatment' => 'tratamento do IVA da comissão',
        ];

        return array_filter($campos, fn (string $etiqueta, string $campo) => blank($angariador->{$campo}), ARRAY_FILTER_USE_BOTH);
    }

    /** Disco privado onde ficam os contratos assinados. */
    private const DISCO_ASSINADO = 'local';

    public static function guardarAssinado(User $angariador, UploadedFile $ficheiro): void
    {
        self::removerAssinado($angariador);

        $angariador->update([
            'contrato_assinado_path' => $ficheiro->store("angariadores/contratos/{$angariador->id}", self::DISCO_ASSINADO),
            'contrato_assinado_em' => now(),
        ]);

        // Só o carregamento do contrato assinado o marca como assinado (gerar não basta).
        AngariadorContrato::where('user_id', $angariador->id)->latest('id')->first()?->update(['assinado_em' => now()]);
    }

    public static function removerAssinado(User $angariador): void
    {
        if ($angariador->contrato_assinado_path) {
            Storage::disk(self::DISCO_ASSINADO)->delete($angariador->contrato_assinado_path);
        }

        $angariador->update(['contrato_assinado_path' => null, 'contrato_assinado_em' => null]);
        AngariadorContrato::where('user_id', $angariador->id)->whereNotNull('assinado_em')->update(['assinado_em' => null]);
    }

    /** Abre o contrato assinado no browser; 404 se não houver ficheiro. */
    public static function respostaAssinado(User $angariador): Response
    {
        $path = $angariador->contrato_assinado_path;
        abort_unless($path && Storage::disk(self::DISCO_ASSINADO)->exists($path), 404);

        $nome = 'contrato_angariador_assinado_' . Str::slug($angariador->full_name) . '.' . pathinfo($path, PATHINFO_EXTENSION);

        return Storage::disk(self::DISCO_ASSINADO)->response($path, $nome);
    }

    /** Condições e dados da parte, congelados no contrato. */
    public static function condicoes(User $angariador): array
    {
        $coletiva = $angariador->entity_type === 'coletiva';

        return [
            'tipo_entidade' => $coletiva ? 'coletiva' : 'singular',
            'tipo_colaboracao' => $angariador->collaboration_type === 'parceiro' ? 'parceiro' : 'angariador',
            'parte' => [
                'nome' => $coletiva ? ($angariador->legal_name ?: null) : $angariador->full_name,
                'nome_comercial' => $coletiva ? $angariador->trade_name : null,
                'nif' => $angariador->nif,
                'morada' => $angariador->location,
                'representante' => $coletiva ? $angariador->legal_representative : null,
                'telefone' => $angariador->phone,
                'email' => $angariador->email,
                'website' => $coletiva ? $angariador->website : null,
                'iban' => $angariador->iban,
            ],
            'comissao' => $angariador->commission_fixed_value !== null ? (float) $angariador->commission_fixed_value : null,
            'iva' => $angariador->commission_vat_treatment,
            'prazo_pagamento_horas' => (int) ($angariador->commission_payment_hours ?: config('angariadores.prazo_pagamento_horas')),
            'pre_aviso_dias' => (int) config('angariadores.pre_aviso_dias'),
        ];
    }

    /** Condições do modelo de contrato: padrão do programa e identificação em branco. */
    public static function condicoesModelo(): array
    {
        return [
            'tipo_entidade' => null,
            'tipo_colaboracao' => null,
            'parte' => array_fill_keys(['nome', 'nome_comercial', 'nif', 'morada', 'representante', 'telefone', 'email', 'website', 'iban'], null),
            'comissao' => (float) config('angariadores.comissao_padrao'),
            'iva' => null,
            'prazo_pagamento_horas' => (int) config('angariadores.prazo_pagamento_horas'),
            'pre_aviso_dias' => (int) config('angariadores.pre_aviso_dias'),
        ];
    }

    public static function hashCondicoes(array $condicoes): string
    {
        return sha1(self::versaoTemplate() . json_encode($condicoes));
    }

    /** PDF novo, sem guardar nada (usado pelo modelo e por quem só precisa dos bytes). */
    public static function generatePdf(User $angariador): string
    {
        return Pdf::loadView('pdf.contract_angariador', self::viewData($angariador))->output();
    }

    /** Modelo de contrato para análise: dados reais da Izzycar, parte em branco, nada é guardado. */
    public static function generateModelPdf(): string
    {
        return Pdf::loadView('pdf.contract_angariador', self::viewData(null))->output();
    }

    /**
     * Contrato em vigor do utilizador: reutiliza o último PDF emitido se as condições
     * e a versão do template não mudaram; caso contrário emite uma nova versão e
     * mantém as anteriores no histórico.
     */
    public static function contratoAtual(User $angariador, ?int $geradoPor = null): AngariadorContrato
    {
        $condicoes = self::condicoes($angariador);
        $hash = self::hashCondicoes($condicoes);

        $ultimo = AngariadorContrato::where('user_id', $angariador->id)->latest('id')->first();
        if ($ultimo && $ultimo->condicoes_hash === $hash && Storage::disk(self::DISCO_GERADOS)->exists($ultimo->pdf_path)) {
            return $ultimo;
        }

        $pdf = Pdf::loadView('pdf.contract_angariador', self::dadosVista($condicoes, false, now()))->output();
        $path = "angariadores/contratos/{$angariador->id}/gerados/contrato_v" . self::versaoTemplate() . '_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.pdf';
        Storage::disk(self::DISCO_GERADOS)->put($path, $pdf);

        return AngariadorContrato::create([
            'user_id' => $angariador->id,
            'template_versao' => self::versaoTemplate(),
            'condicoes' => $condicoes,
            'condicoes_hash' => $hash,
            'pdf_path' => $path,
            'gerado_por' => $geradoPor,
        ]);
    }

    /** Resposta de descarga de um PDF já emitido. */
    public static function respostaContrato(AngariadorContrato $contrato, string $nome): HttpResponse
    {
        abort_unless(Storage::disk(self::DISCO_GERADOS)->exists($contrato->pdf_path), 404);

        return response(Storage::disk(self::DISCO_GERADOS)->get($contrato->pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nome . '"',
        ]);
    }

    /** Dados da vista do contrato (separados para se poderem testar sem gerar o PDF). Sem utilizador = modelo. */
    public static function viewData(?User $angariador = null): array
    {
        return $angariador
            ? self::dadosVista(self::condicoes($angariador), false, now())
            : self::dadosVista(self::condicoesModelo(), true, now());
    }

    public static function dadosVista(array $condicoes, bool $modelo, Carbon $emitidoEm): array
    {
        $settings = Setting::all()->pluck('value', 'label')->toArray();
        $setting = fn (string $chave) => filled($settings[$chave] ?? null) && $settings[$chave] !== '0' ? $settings[$chave] : null;

        // Assinatura digital do prestador (Definições → assinatura_prestador, disco "public").
        // O modelo para análise não leva a assinatura da Izzycar.
        $signatureFile = $settings['assinatura_prestador'] ?? null;
        $src = null;
        if (! $modelo && ! empty($signatureFile) && Storage::disk('public')->exists($signatureFile)) {
            $path = Storage::disk('public')->path($signatureFile);
            $mime = mime_content_type($path) ?: 'image/png';
            $src = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        }

        $logoPath = public_path('img/logo-contrato.png');
        $logo = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $comissao = $condicoes['comissao'];
        $iva = filled($condicoes['iva'] ?? null) ? TratamentoIvaComissao::tryFrom($condicoes['iva']) : null;

        return [
            'modelo' => $modelo,
            'tipoEntidade' => $condicoes['tipo_entidade'],
            'tipoColaboracao' => $condicoes['tipo_colaboracao'],
            'parte' => $condicoes['parte'],
            'prestador' => [
                'nome' => $setting('name') ?? 'Izzycar',
                'nif' => $setting('vat_number') ?? '',
                'morada' => $setting('address'),
                'telefone' => $setting('phone'),
                'email' => $setting('email'),
            ],
            'comissao' => $comissao !== null ? number_format((float) $comissao, 2, ',', '.') . ' €' : null,
            'ivaClausula' => $iva?->clausula(),
            'prazoPagamentoHoras' => $condicoes['prazo_pagamento_horas'],
            'preAvisoDias' => $condicoes['pre_aviso_dias'],
            'versao' => self::versaoTemplate(),
            'logo' => $logo,
            'dataEmissao' => $emitidoEm->format('d/m/Y'),
            'signaturePath' => $src,
        ];
    }
}
