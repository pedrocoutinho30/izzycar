<?php

namespace App\Console\Commands;

use App\Support\Sitemap\SitemapBuilder;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Throwable;

/**
 * Auditoria SEO on-page (só leitura) das páginas públicas.
 *
 * Uso:
 *   php artisan seo:audit                    percorre todos os URLs do SitemapBuilder (fonte única)
 *   php artisan seo:audit --json             saída legível por máquina (só JSON no stdout)
 *   php artisan seo:audit --url=/importacao --url=/noticias   audita apenas estes caminhos (repetível)
 *
 * Cada URL é pedido em processo (Http Kernel, GET interno, sem rede). Para não deixar rasto:
 * o driver de sessão é forçado a "array" (nada é gravado em BD/ficheiros), o pedido original é
 * reposto no fim e o comando nunca corre migrations nem escreve na BD. Não segue redirecionamentos.
 *
 * Gravidade (o código de saída é 1 se existir pelo menos uma flag GRAVE):
 *   GRAVE: ESTADO (≠ 200 ou exceção), TITULO_AUSENTE, DESCRICAO_AUSENTE, H1 (≠ 1),
 *          JSONLD_INVALIDO, CANONICAL_AUSENTE (só em páginas indexáveis, isto é, sem noindex).
 *   AVISO: TITULO_TAMANHO (< 20 ou > 60), DESCRICAO_TAMANHO (< 70 ou > 160), TITULO_DUPLICADO,
 *          DESCRICAO_DUPLICADA (duplicados são aviso, não bloqueiam), IMG_SEM_ALT, CANONICAL_NAO_HTTPS,
 *          CANONICAL_DIFERENTE (não se aplica a URLs com parâmetros cujo canonical é o mesmo caminho sem parâmetros), OG_IMAGE_AUSENTE.
 * Cuidados:
 *   - Com `maintenance_mode` ativo e APP_ENV=production, o BlockInProduction devolve a mesma página
 *     coming-soon (200) em todos os URLs, pelo que a auditoria seria enganadora: correr em local/staging
 *     ou com a manutenção desligada.
 *   - Os GET auditados não escrevem na BD (só entradas de cache), como verificado em revisão.
 *
 *   INFO (sem flag): noindex, hreflang, imagens com alt="" (decorativas), tipos de JSON-LD.
 */
class SeoAudit extends Command
{
    protected $signature = 'seo:audit {--json : Imprime o resultado em JSON} {--url=* : Caminho a auditar (ex.: /importacao); repetível}';
    protected $description = 'Auditoria SEO on-page só de leitura das páginas do sitemap (título, description, canonical, h1, alt, JSON-LD)';

    private const SEVERE = ['ESTADO', 'TITULO_AUSENTE', 'DESCRICAO_AUSENTE', 'H1', 'JSONLD_INVALIDO', 'CANONICAL_AUSENTE'];

    public function handle(SitemapBuilder $builder, HttpKernel $kernel): int
    {
        $targets = $this->targets($builder);
        $pages = [];

        $originalRequest = app('request');
        $originalDriver = config('session.driver');
        config(['session.driver' => 'array']);
        if (method_exists($sm = app('session'), 'forgetDrivers')) {
            $sm->forgetDrivers();
        }

        try {
            foreach ($targets as $target) {
                $pages[] = $this->auditPage($kernel, $target);
            }
        } finally {
            config(['session.driver' => $originalDriver]);
            if (method_exists($sm, 'forgetDrivers')) {
                $sm->forgetDrivers();
            }
            app()->instance('request', $originalRequest);
        }

        $this->markDuplicates($pages);
        foreach ($pages as &$p) {
            $p['severe'] = array_values(array_intersect($p['flags'], self::SEVERE));
        }
        unset($p);

        $summary = $this->summary($pages);
        $failed = $summary['severe_pages'] > 0;

        if ($this->option('json')) {
            $this->line(json_encode(['pages' => $pages, 'summary' => $summary], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
        } else {
            $this->render($pages, $summary);
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return array<int, string> URLs absolutos a pedir. */
    private function targets(SitemapBuilder $builder): array
    {
        $only = array_filter((array) $this->option('url'), fn ($u) => is_string($u) && $u !== '');
        if ($only) {
            $base = rtrim((string) config('app.url'), '/');

            return array_values(array_map(fn ($u) => preg_match('#^https?://#', $u) ? $u : $base.'/'.ltrim($u, '/'), $only));
        }

        return array_map(fn ($e) => $e['loc'], $builder->urls());
    }

    private function auditPage(HttpKernel $kernel, string $url): array
    {
        $page = [
            'url' => $url, 'status' => null, 'title' => null, 'title_length' => 0,
            'description' => null, 'description_length' => 0, 'canonical' => null, 'canonical_self' => null,
            'noindex' => false, 'h1_count' => 0, 'images_without_alt' => 0, 'images_empty_alt' => 0,
            'jsonld' => [], 'og_image' => false, 'hreflang' => false, 'error' => null, 'redirect_to' => null, 'flags' => [],
        ];

        try {
            $request = Request::create($url, 'GET');
            $response = $kernel->handle($request);
            $page['status'] = $response->getStatusCode();
            $html = (string) $response->getContent();
            $kernel->terminate($request, $response);
            if ($page['status'] >= 300 && $page['status'] < 400) {
                $page['redirect_to'] = $response->headers->get('Location');
            }
            if (isset($response->exception) && $response->exception instanceof Throwable) {
                $page['error'] = $this->shortReason($response->exception);
            }
        } catch (Throwable $e) {
            $page['error'] = $this->shortReason($e);
            $page['flags'][] = 'ESTADO';

            return $page;
        }

        if ($page['status'] !== 200) {
            $page['flags'][] = 'ESTADO';

            return $page;
        }

        $this->inspect($page, $html, $request);

        return $page;
    }

    private function shortReason(Throwable $e): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', $e->getMessage())) ?: class_basename($e), 0, 160);
    }

    private function norm(string $v): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $v)));
    }

    private function inspect(array &$page, string $html, Request $request): void
    {
        $previous = libxml_use_internal_errors(true);
        $doc = new DOMDocument;
        $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xp = new DOMXPath($doc);
        $flags = &$page['flags'];

        $title = $xp->query('//head/title')->item(0);
        $page['title'] = $title ? trim(preg_replace('/\s+/u', ' ', $title->textContent)) : null;
        if ($page['title'] === null || $page['title'] === '') {
            $flags[] = 'TITULO_AUSENTE';
        } else {
            $page['title_length'] = mb_strlen($page['title']);
            if ($page['title_length'] < 20 || $page['title_length'] > 60) {
                $flags[] = 'TITULO_TAMANHO';
            }
        }

        $desc = $xp->query('//meta[@name="description"]/@content')->item(0);
        $page['description'] = $desc ? trim(preg_replace('/\s+/u', ' ', $desc->nodeValue)) : null;
        if ($page['description'] === null || $page['description'] === '') {
            $flags[] = 'DESCRICAO_AUSENTE';
        } else {
            $page['description_length'] = mb_strlen($page['description']);
            if ($page['description_length'] < 70 || $page['description_length'] > 160) {
                $flags[] = 'DESCRICAO_TAMANHO';
            }
        }

        $robots = $xp->query('//meta[@name="robots"]/@content')->item(0);
        $page['noindex'] = $robots !== null && stripos($robots->nodeValue, 'noindex') !== false;

        $canon = $xp->query('//link[@rel="canonical"]/@href')->item(0);
        $page['canonical'] = $canon ? trim($canon->nodeValue) : null;
        if ($page['canonical'] === null || $page['canonical'] === '') {
            $page['canonical'] = null;
            if (! $page['noindex']) {
                $flags[] = 'CANONICAL_AUSENTE';
            }
        } else {
            if (! str_starts_with($page['canonical'], 'https://')) {
                $flags[] = 'CANONICAL_NAO_HTTPS';
            }
            $page['canonical_self'] = $this->pathQuery($page['canonical']) === $this->pathQuery($request->getRequestUri());
            // Um URL com filtros (?brand=…) que declara a página sem parâmetros como canonical é o desejado, não um aviso.
            $strippedQuery = $request->getQueryString() !== null && $request->getQueryString() !== ''
                && $this->pathQuery($page['canonical']) === $this->pathQuery($request->getPathInfo());
            if (! $page['canonical_self'] && ! $strippedQuery) {
                $flags[] = 'CANONICAL_DIFERENTE';
            }
        }

        $page['h1_count'] = $xp->query('//h1')->length;
        if ($page['h1_count'] !== 1) {
            $flags[] = 'H1';
        }

        foreach ($xp->query('//img[not(ancestor::noscript)]') as $img) {
            if (! $img->hasAttribute('alt')) {
                $page['images_without_alt']++;
            } elseif (trim($img->getAttribute('alt')) === '') {
                $page['images_empty_alt']++;
            }
        }
        if ($page['images_without_alt'] > 0) {
            $flags[] = 'IMG_SEM_ALT';
        }

        foreach ($xp->query('//script[@type="application/ld+json"]') as $node) {
            $data = json_decode($node->textContent, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
                $page['jsonld'][] = ['valid' => false, 'types' => []];
                if (! in_array('JSONLD_INVALIDO', $flags, true)) {
                    $flags[] = 'JSONLD_INVALIDO';
                }

                continue;
            }
            $page['jsonld'][] = ['valid' => true, 'types' => $this->types($data)];
        }

        $page['og_image'] = $xp->query('//meta[@property="og:image"]/@content')->length > 0;
        if (! $page['og_image']) {
            $flags[] = 'OG_IMAGE_AUSENTE';
        }
        $page['hreflang'] = $xp->query('//link[@rel="alternate"][@hreflang]')->length > 0;
    }

    /** Tipos @type de um bloco JSON-LD (inclui @graph e listas). */
    private function types(array $data): array
    {
        $types = [];
        $items = array_is_list($data) ? $data : [$data];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            foreach ((array) ($item['@type'] ?? []) as $t) {
                if (is_string($t)) {
                    $types[] = $t;
                }
            }
            if (isset($item['@graph']) && is_array($item['@graph'])) {
                $types = array_merge($types, $this->types($item['@graph']));
            }
        }

        return array_values(array_unique($types));
    }

    private function pathQuery(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return rtrim($path, '/') === '' ? '/'.($query ? "?$query" : '') : rtrim($path, '/').($query ? "?$query" : '');
    }

    private function markDuplicates(array &$pages): void
    {
        foreach (['title' => 'TITULO_DUPLICADO', 'description' => 'DESCRICAO_DUPLICADA'] as $field => $flag) {
            $counts = [];
            foreach ($pages as $p) {
                if (! empty($p[$field])) {
                    $k = $this->norm($p[$field]);
                    $counts[$k] = ($counts[$k] ?? 0) + 1;
                }
            }
            foreach ($pages as &$p) {
                if (! empty($p[$field]) && $counts[$this->norm($p[$field])] > 1) {
                    $p['flags'][] = $flag;
                }
            }
            unset($p);
        }
    }

    private function summary(array $pages): array
    {
        $flags = [];
        foreach ($pages as $p) {
            foreach ($p['flags'] as $f) {
                $flags[$f] = ($flags[$f] ?? 0) + 1;
            }
        }
        ksort($flags);

        return [
            'pages' => count($pages),
            'severe_pages' => count(array_filter($pages, fn ($p) => $p['severe'] !== [])),
            'flags' => $flags,
        ];
    }

    private function render(array $pages, array $summary): void
    {
        $rows = array_map(fn ($p) => [
            $this->shortUrl($p['url']), $p['status'] ?? 'ERRO', $p['title_length'], $p['description_length'],
            $p['canonical'] === null ? '-' : ($p['canonical_self'] ? 'própria' : 'outra'),
            $p['noindex'] ? 'noindex' : 'index', $p['h1_count'], $p['images_without_alt'].'/'.$p['images_empty_alt'],
            implode(',', array_unique(array_merge(...array_map(fn ($j) => $j['types'], $p['jsonld']) ?: [[]]))) ?: '-',
            $p['hreflang'] ? 'sim' : 'não', $p['og_image'] ? 'sim' : 'não',
            implode(' ', array_map(fn ($f) => in_array($f, self::SEVERE, true) ? "$f!" : $f, $p['flags'])) ?: 'OK',
        ], $pages);

        $this->table(['URL', 'HTTP', 'Título', 'Desc.', 'Canonical', 'Robots', 'H1', 'Alt (sem/vazio)', 'JSON-LD', 'hreflang', 'og:image', 'Flags'], $rows);
        foreach ($pages as $p) {
            if ($p['error']) {
                $this->error($this->shortUrl($p['url']).': '.$p['error']);
            }
            if ($p['redirect_to']) {
                $this->line($this->shortUrl($p['url']).' redireciona para '.$p['redirect_to']);
            }
        }

        $this->newLine();
        $this->line("Páginas auditadas: {$summary['pages']}; com erros graves: {$summary['severe_pages']}");
        foreach ($summary['flags'] as $f => $n) {
            $this->line(sprintf('  %-22s %s %d', $f, in_array($f, self::SEVERE, true) ? 'GRAVE' : 'aviso', $n));
        }
        $summary['severe_pages'] > 0 ? $this->error('Auditoria falhou: existem erros graves.') : $this->info('Auditoria concluída sem erros graves.');
    }

    private function shortUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $q = parse_url($url, PHP_URL_QUERY);

        return $path.($q ? "?$q" : '');
    }
}
