<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LegalizationRequest;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Backoffice: pedidos do formulário público de legalização (/formulario-legalizacao). */
class LegalizationRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = LegalizationRequest::orderByDesc('created_at');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('brand', 'like', "%{$s}%")
                    ->orWhere('model', 'like', "%{$s}%")
                    ->orWhere('reference', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->paginate(15)->withQueryString();

        $stats = [
            ['title' => 'Total', 'value' => LegalizationRequest::count(), 'icon' => 'bi-inbox', 'color' => 'primary'],
            ['title' => 'Novos', 'value' => LegalizationRequest::where('status', 'novo')->count(), 'icon' => 'bi-envelope', 'color' => 'warning'],
            ['title' => 'Propostas enviadas', 'value' => LegalizationRequest::where('status', 'proposta_enviada')->count(), 'icon' => 'bi-send', 'color' => 'info'],
            ['title' => 'Este mês', 'value' => LegalizationRequest::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(), 'icon' => 'bi-calendar3', 'color' => 'success'],
        ];

        return view('admin.v2.legalization-requests.index', compact('requests', 'stats'));
    }

    public function show(LegalizationRequest $legalizationRequest)
    {
        $legalizationRequest->load('client');

        // Anexos: nome, ligação (rota autenticada) e se é imagem
        $documents = collect($legalizationRequest->documents ?? [])->map(fn ($path) => [
            'name' => basename($path),
            'url' => PrivateFiles::url($path),
            'image' => in_array(PrivateFiles::extensao($path), ['jpg', 'jpeg', 'png', 'webp'], true),
        ])->filter(fn ($d) => $d['url'])->values();

        return view('admin.v2.legalization-requests.show', ['pedido' => $legalizationRequest, 'documents' => $documents]);
    }

    public function updateStatus(Request $request, LegalizationRequest $legalizationRequest)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(LegalizationRequest::STATUS))]]);
        $legalizationRequest->update($data);

        return back()->with('success', 'Estado atualizado.');
    }

    public function updateNotes(Request $request, LegalizationRequest $legalizationRequest)
    {
        $data = $request->validate(['notes' => 'nullable|string|max:5000']);
        $legalizationRequest->update($data);

        return back()->with('success', 'Notas guardadas.');
    }

    public function destroy(LegalizationRequest $legalizationRequest)
    {
        foreach ($legalizationRequest->documents ?? [] as $path) {
            PrivateFiles::apagar($path);
        }
        $legalizationRequest->delete();

        return redirect()->route('admin.v2.legalization-requests.index')->with('success', 'Pedido eliminado.');
    }
}
