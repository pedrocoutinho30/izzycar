<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class ApiClientList extends Command
{
    protected $signature = 'api-clients:list';

    protected $description = 'Lista as chaves da API de parceiros';

    public function handle(): int
    {
        $rows = ApiClient::with('partner')->orderBy('id')->get()->map(fn (ApiClient $c) => [
            $c->id, $c->name, $c->partner?->full_name, $c->key_prefix . '…',
            $c->is_active ? 'ativa' : 'revogada', $c->last_used_at?->format('Y-m-d H:i') ?? '-',
        ]);
        $this->table(['ID', 'Nome', 'Parceiro', 'Prefixo', 'Estado', 'Último uso'], $rows);

        return self::SUCCESS;
    }
}
