<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class ApiClientRevoke extends Command
{
    protected $signature = 'api-clients:revoke {id}';

    protected $description = 'Revoga uma chave da API de parceiros';

    public function handle(): int
    {
        $client = ApiClient::find($this->argument('id'));
        if (! $client) {
            $this->error('Integração não encontrada.');

            return self::FAILURE;
        }
        $client->revoke();
        $this->info("Integração #{$client->id} ({$client->name}) revogada.");

        return self::SUCCESS;
    }
}
