<?php

/**
 * ==================================================================
 * CLIENTS CONTROLLER V2
 * ==================================================================
 * 
 * Controller moderno para gestão de clientes
 * 
 * @author Izzycar Team
 * @version 2.0
 * ==================================================================
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CostSimulator;
use Illuminate\Http\Request;

class CostSimulatorController extends Controller
{
    /**
     * INDEX - Listagem de simulações
     */
    public function index(Request $request)
    {
        // Marcar todas as simulações não lidas como lidas
        CostSimulator::where('read', 0)->update(['read' => 1]);

        $query = CostSimulator::orderBy('created_at', 'desc');

        // Filtros. As simulações anónimas não têm cliente: a pesquisa vê também a viatura e o email
        // indicado para o envio. (Antes procurava colunas que não existem nesta tabela.)
        if ($request->filled('search')) {
            $search = (string) $request->search;
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like, $search) {
                $q->where('token', 'like', addcslashes(ltrim(trim($search), '#'), '%_\\').'%')
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('model', 'like', $like)
                    ->orWhere('shared_email', 'like', $like)
                    ->orWhereHas('client', function ($c) use ($like) {
                        $c->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('phone', 'like', $like)
                            ->orWhere('vat_number', 'like', $like);
                    });
            });
        }

        // Estado de identificação (ver CostSimulator::identificationState).
        $estado = $request->query('estado');
        if (is_string($estado) && isset(CostSimulator::estadoLabels()[$estado])) {
            match ($estado) {
                CostSimulator::ESTADO_LEAD => $query->whereNotNull('lead_requested_at'),
                CostSimulator::ESTADO_LEGADO => $query->whereNull('flow_version')->whereNull('lead_requested_at'),
                CostSimulator::ESTADO_EMAIL => $query->whereNotNull('flow_version')->whereNull('lead_requested_at')->whereNotNull('shared_email'),
                CostSimulator::ESTADO_ANONIMA => $query->whereNotNull('flow_version')->whereNull('lead_requested_at')->whereNull('shared_email'),
            };
        }

        // Origem do contacto (utm_source). «sem-origem» = visita direta / sem campanha identificada.
        $origem = $request->query('origem');
        if (is_string($origem) && $origem !== '') {
            $origem === 'sem-origem' ? $query->whereNull('utm_source') : $query->where('utm_source', $origem);
        }
        $origens = CostSimulator::whereNotNull('utm_source')->distinct()->orderBy('utm_source')->pluck('utm_source')
            ->mapWithKeys(fn ($o) => [$o => $o])->prepend('Sem origem identificada', 'sem-origem')->all();

        $costSimulators = $query->with('client')->paginate(10)->withQueryString();

        // Stats
        $stats = [
            ['title' => 'Total Simulações', 'value' => CostSimulator::count(), 'icon' => 'people', 'color' => 'primary'],
            ['title' => 'Novos Este Mês', 'value' => CostSimulator::whereMonth('created_at', now()->month)->count(), 'icon' => 'person-plus', 'color' => 'success'],
            ['title' => 'Não Lidos', 'value' => CostSimulator::where('read', 0)->count(), 'icon' => 'envelope', 'color' => 'warning'],
            ['title' => 'Anónimas', 'value' => CostSimulator::whereNotNull('flow_version')->whereNull('lead_requested_at')->whereNull('shared_email')->count(), 'icon' => 'person-dash', 'color' => 'secondary'],
            ['title' => 'Com lead', 'value' => CostSimulator::whereNotNull('lead_requested_at')->count(), 'icon' => 'person-check', 'color' => 'info'],
        ];
        $estados = ['' => 'Todos'] + CostSimulator::estadoLabels();

        return view('admin.v2.cost-simulators.index', compact('costSimulators', 'stats', 'origens', 'estados'));
    }

    /**
     * SHOW - Exibir detalhes da simulação
     */
    public function show($id)
    {
        $costSimulator = CostSimulator::with('client')->findOrFail($id);
        
        return view('admin.v2.cost-simulators.show', compact('costSimulator'));
    }

    
    /**
     * DESTROY - Eliminar cliente
     */
    public function destroy($id)
    {
        $costSimulator = CostSimulator::findOrFail($id);
        $costSimulator->delete();

        return redirect()->route('admin.v2.cost-simulators.index')
            ->with('success', 'Simulação eliminada com sucesso!');
    }
}
