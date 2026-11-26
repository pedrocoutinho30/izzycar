<?php

namespace App\Console\Commands;

use App\Support\Sitemap\SitemapBuilder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Valida e aquece a cache do sitemap e grava uma cópia de inspeção em storage/app/sitemap.xml.
 * Nunca escreve na pasta pública: quem serve /sitemap.xml é a rota (SitemapController).
 */
class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Valida e aquece a cache do sitemap e grava uma cópia em storage/app/sitemap.xml';

    public function handle(SitemapBuilder $builder): int
    {
        $xml = $builder->warm();

        if (@simplexml_load_string($xml) === false) {
            $this->error('O sitemap gerado não é XML válido.');

            return self::FAILURE;
        }

        Storage::disk('local')->put('sitemap.xml', $xml);
        $this->info('Sitemap gerado com sucesso!');

        return self::SUCCESS;
    }
}
