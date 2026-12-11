<?php

namespace App\Services;

use App\Models\ConvertedProposal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Comissões de angariadores/parceiros a pagar no mês: as dos processos concluídos
 * (entregues) no mês anterior, mais as de meses anteriores que continuam por pagar.
 */
class MonthlyCommissionReport
{
    /**
     * @param  Carbon  $mesDosProcessos  qualquer dia do mês em que os processos foram concluídos
     * @return Collection<int, array{parceiro: \App\Models\User, do_mes: Collection, em_atraso: Collection, total: float}>
     */
    public function grupos(Carbon $mesDosProcessos): Collection
    {
        $inicio = $mesDosProcessos->copy()->startOfMonth();
        $fim = $mesDosProcessos->copy()->endOfMonth();

        $itens = ConvertedProposal::with(['client', 'owner', 'statusHistories'])
            ->whereNotNull('owner_id')
            ->where('comissao_paga', false)
            ->get()
            ->reject(fn (ConvertedProposal $c) => $c->isCancelled() || $c->angariadorCommissionAmount() === null)
            ->map(fn (ConvertedProposal $c) => [$c, self::concluidoEm($c)])
            ->filter(fn (array $par) => $par[1] !== null && $par[1]->lte($fim));

        return $itens->groupBy(fn (array $par) => $par[0]->owner_id)->map(function (Collection $pares) use ($inicio) {
            $doMes = $pares->filter(fn ($p) => $p[1]->gte($inicio))->map(fn ($p) => $p[0])->values();
            $emAtraso = $pares->filter(fn ($p) => $p[1]->lt($inicio))->map(fn ($p) => $p[0])->values();

            return [
                'parceiro' => $pares->first()[0]->owner,
                'do_mes' => $doMes,
                'em_atraso' => $emAtraso,
                'total' => round($doMes->merge($emAtraso)->sum(fn (ConvertedProposal $c) => $c->angariadorCommissionAmount()), 2),
            ];
        })->sortBy(fn (array $g) => $g['parceiro']?->name)->values();
    }

    /** Data da entrega (estado "Entrega"; sem ela, a do estado "Concluido"). */
    public static function concluidoEm(ConvertedProposal $c): ?Carbon
    {
        foreach (['Entrega', 'Concluido'] as $estado) {
            $data = $c->statusHistories->where('new_status', $estado)->max('created_at');
            if ($data) {
                return Carbon::parse($data);
            }
        }

        return null;
    }
}
