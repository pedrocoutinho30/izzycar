<?php

namespace App\Console\Commands;

use App\Support\Sitemap\SitemapBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Constrói o sitemap (sem cache), valida-o e grava uma cópia de inspeção em storage/app/sitemap.xml.
 * Nunca escreve na pasta pública nem na cache servida por /sitemap.xml: na CLI o url() usa APP_URL
 * (que pode estar errado), por isso a cache é esquecida e o próximo pedido HTTP reconstrói com o anfitrião real.
 */
class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Valida o sitemap e grava uma cópia em storage/app/sitemap.xml (não toca em public/ nem na cache servida)';

    public function handle(SitemapBuilder $builder): int
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl === '' || str_contains($appUrl, 'localhost') || ! str_starts_with($appUrl, 'https://')) {
            $this->warn("ATENÇÃO: APP_URL é '{$appUrl}' (localhost ou sem https). Em produção tem de ser https://izzycar.pt; a cópia gerada terá URLs errados.");
        }

        $xml = $builder->xml();
        $doc = @simplexml_load_string($xml);
        if ($doc === false) {
            $this->error('O sitemap gerado não é XML válido.');

            return self::FAILURE;
        }

        // Compara o anfitrião (o esquema pode ser forçado a https pela app, mesmo com APP_URL em http).
        $host = parse_url($appUrl, PHP_URL_HOST);
        foreach ($doc->url as $url) {
            if (parse_url((string) $url->loc, PHP_URL_HOST) !== $host) {
                $this->error('URL fora de APP_URL: '.$url->loc);

                return self::FAILURE;
            }
        }

        Storage::disk('local')->put('sitemap.xml', $xml);
        $builder->forget();
        $this->info('Sitemap gerado com sucesso!');

        return self::SUCCESS;
    }
}
