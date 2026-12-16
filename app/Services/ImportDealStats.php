<?php

namespace App\Services;

use App\Enums\ImportDealStatus;
use App\Models\ConvertedProposal;
use App\Models\FormProposal;
use App\Models\ImportDeal;
use App\Models\ImportDealEvent;

/** Estatísticas das Oportunidades: contadores anónimos (sem cookies) e pedidos de cotação associados. */
class ImportDealStats
{
    public function forDeal(ImportDeal $d): array
    {
        $requests = $d->formProposals()->count();

        return [
            'views' => (int) $d->views_count,
            'cta' => (int) $d->cta_clicks,
            'shares' => (int) $d->share_clicks, // cliques nos botões de partilha, não partilhas concluídas
            'requests' => $requests,
            'imports' => $this->concluded($d->formProposals()->pluck('proposal_id')->filter()->all()),
            'conversion' => $d->views_count > 0 ? round($requests / $d->views_count * 100, 1) : null,
            'by_channel' => ImportDealEvent::where('import_deal_id', $d->id)->where('type', 'view')->selectRaw('channel, count(*) as total')->groupBy('channel')->pluck('total', 'channel')->all(),
        ];
    }

    public function summary(): array
    {
        $all = ImportDeal::all();
        $requests = FormProposal::whereNotNull('import_deal_id')->count();
        $views = (int) $all->sum('views_count');

        return [
            'published' => $all->filter(fn ($d) => $d->published_at !== null && $d->status !== ImportDealStatus::Rascunho)->count(),
            'active' => $all->filter(fn (ImportDeal $d) => $d->isLive())->count(),
            'views' => $views,
            'requests' => $requests,
            'imports' => $this->concluded(FormProposal::whereNotNull('import_deal_id')->pluck('proposal_id')->filter()->all()),
            'best' => $all->map(fn (ImportDeal $d) => ['deal' => $d, 'requests' => FormProposal::where('import_deal_id', $d->id)->count()])
                ->sortByDesc(fn ($r) => [$r['requests'], $r['deal']->views_count])->take(3)->values(),
        ];
    }

    /** Importações concretizadas: propostas ligadas ao pedido que foram convertidas (e não canceladas). */
    private function concluded(array $proposalIds): int
    {
        return $proposalIds ? ConvertedProposal::whereIn('proposal_id', $proposalIds)->notCancelled()->count() : 0;
    }
}
