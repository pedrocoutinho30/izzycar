<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use App\Models\User;
use Illuminate\Console\Command;

class ApiClientCreate extends Command
{
    protected $signature = 'api-clients:create {name : Nome do site/integração} {partner : referral_code do parceiro}';

    protected $description = 'Cria uma chave da API de parceiros (a chave só é mostrada uma vez)';

    public function handle(): int
    {
        $partner = User::where('referral_code', $this->argument('partner'))->first();
        if (! $partner) {
            $this->error('Parceiro não encontrado para esse código.');

            return self::FAILURE;
        }

        [$client, $key] = ApiClient::issue($this->argument('name'), $partner);

        $this->info("Integração #{$client->id} criada para {$partner->full_name}.");
        $this->line("Chave: {$key}");
        $this->warn('Guarde-a agora: não volta a ser mostrada.');

        return self::SUCCESS;
    }
}
