<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Cobertura de traduções do site público (spec do redesign, §8 "Verificação").
 *
 * (a) As views migradas para layouts.iz não têm texto visível em português fora de __()/@lang/trans_choice.
 *     Heurística simples, sobre o código-fonte Blade (não sobre o HTML renderizado):
 *       - retira comentários Blade e HTML, <script>, <style>, blocos @php e a zona jurídica [data-legal-body];
 *       - verifica os nós de texto, os atributos visíveis das tags HTML (alt, title, placeholder, aria-label e o value
 *         de botões submit/button), os atributos estáticos dos componentes <x-…>, as strings literais dentro de
 *         {{ … }}/{!! … !!} e de props ligadas (:prop="…") e o 2.º argumento de @section('…', '…');
 *       - conta como português o texto com letras acentuadas ou com palavras portuguesas comuns (PT_WORDS).
 *     Exceções: ALLOWED_FILES (ficheiros inteiros fora do âmbito) e ALLOWED_TEXT (textos fixos legítimos), cada uma com
 *     o motivo. Conteúdo vindo da BD (CMS, viaturas, notícias) não é detetado porque chega por variáveis.
 * (b) Todas as chaves literais usadas em __()/trans()/trans_choice()/@lang/Lang::get nessas views e no código público
 *     de app/ existem em lang/pt (chaves com variáveis ou concatenação são ignoradas).
 * (c) Só o português está ativo e é o idioma por omissão e de recurso.
 */
class IzTranslationCoverageTest extends TestCase
{
    /**
     * Ficheiros (relativos a resources/views) que não entram na verificação (a), com o motivo.
     * O teste falha se algum deixar de existir, para a lista não acumular entradas mortas.
     */
    private const ALLOWED_FILES = [
        // Ferramenta interna de marketing (/para-redes): página isolada, fora do layout iz, não é conteúdo do site.
        'frontend/social-mockup.blade.php' => 'ferramenta interna, fora do redesign',
        // Usada só por VehiclesController::vehicleStory, cuja rota está comentada (inacessível); fica por não se mexer em controllers.
        'frontend/vehicles-story.blade.php' => 'sem rota ativa; referenciada pelo controller',
        // Rodapé antigo sem uso, mas com uma alteração por commitar de outra pessoa (trabalho dos Movimentos): não se apaga nem se mexe.
        'frontend/partials/frontend-footer-desktop.blade.php' => 'legado com alteração alheia por commitar',
        // Manual do angariador (só com sessão, noindex): documento longo com marcação a meio das frases, como o texto
        // jurídico; mantido palavra por palavra na Task 13. Passá-lo para lang/ é trabalho à parte, se vier a ser traduzido.
        'public/manual-angariador.blade.php' => 'documento longo para angariadores, mantido tal e qual (Task 13)',
        // Proposta pública: migrada para layouts.iz só no invólucro; o texto antigo foi mantido palavra por palavra por decisão (Task 13).
        'proposals/view-proposal.blade.php' => 'texto antigo mantido de propósito (Task 13)',
    ];

    /**
     * Textos fixos legítimos que a heurística apanharia, por ficheiro (relativo a resources/views), com o motivo.
     */
    private const ALLOWED_TEXT = [
    ];

    /** Palavras portuguesas comuns (minúsculas, sem acentos — as acentuadas já são apanhadas pelas letras). */
    private const PT_WORDS = [
        'de', 'da', 'do', 'das', 'dos', 'para', 'com', 'sem', 'que', 'em', 'no', 'na', 'nos', 'nas', 'por', 'pelo', 'pela',
        'mais', 'ou', 'seu', 'sua', 'um', 'uma', 'os', 'as', 'ver', 'todas', 'todos', 'pedir', 'enviar', 'saber',
        'viatura', 'viaturas', 'carro', 'contacto', 'contactos', 'noticias', 'ler', 'voltar', 'nome', 'telefone', 'mensagem',
        'cliente', 'processo', 'pedido', 'pendente', 'ligar', 'frente', 'verso', 'apelido', 'marca', 'modelo', 'ano',
    ];

    private const ACCENTED = '/[áàâãéêíóôõúüçÁÀÂÃÉÊÍÓÔÕÚÜÇ]/u';

    public function test_migrated_views_have_no_visible_portuguese_outside_translations(): void
    {
        $findings = [];

        foreach ($this->scannedViews() as $relative => $path) {
            foreach ($this->visibleTexts(file_get_contents($path)) as $text) {
                if ($this->looksPortuguese($text) && ! $this->isAllowedText($relative, $text)) {
                    $findings[] = $relative.': '.Str::limit($text, 120);
                }
            }
        }

        $this->assertSame([], $findings, "Texto visível em português fora de __() (mover para lang/pt):\n".implode("\n", $findings));
    }

    public function test_allow_lists_only_name_existing_files(): void
    {
        foreach (array_merge(array_keys(self::ALLOWED_FILES), array_keys(self::ALLOWED_TEXT)) as $relative) {
            $this->assertFileExists(resource_path('views/'.$relative), 'Entrada morta na lista de exceções: '.$relative);
        }
    }

    public function test_every_translation_key_used_by_the_public_site_exists_in_lang_pt(): void
    {
        $files = array_values($this->scannedViews(withAllowedFiles: true));
        foreach ($this->publicAppFiles() as $path) {
            $files[] = $path;
        }

        $missing = [];
        foreach ($files as $path) {
            foreach ($this->translationKeys(file_get_contents($path)) as $key) {
                if (! Lang::has($key, 'pt', false)) {
                    $missing[] = str_replace(base_path().'/', '', $path).': '.$key;
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), "Chaves sem tradução em lang/pt:\n".implode("\n", $missing));
    }

    public function test_key_extraction_ignores_dynamic_keys(): void
    {
        $keys = $this->translationKeys(<<<'BLADE'
            {{ __('home.hero.title') }} @lang('nav.home') {{ trans_choice('news.read_time', 3) }}
            {{ __('legalization.passos.' . $n) }} {{ __("vehicles.{$k}") }} {{ trans('footer.service_links') }}
            {{ $x->__('nao.e.chave') }}
            BLADE);

        $this->assertSame(['home.hero.title', 'nav.home', 'news.read_time', 'footer.service_links'], $keys);
    }

    public function test_heuristic_flags_hardcoded_text_and_ignores_translated_markup(): void
    {
        $texts = $this->visibleTexts(<<<'BLADE'
            {{-- Comentário com acentuação --}}
            <!-- comentário HTML de teste -->
            <script>const t = 'Olá';</script>
            <style>.a::after { content: 'Página'; }</style>
            @php $x = 'Não visível'; @endphp
            <h2>{{ __('home.hero.title') }}</h2>
            <p class="iz-lead">Texto fixo da página</p>
            <img src="a.webp" alt="Fotografia da viatura">
            <x-iz.button variant="primary" label="Pedir proposta" :items="[['label' => 'Início', 'url' => '/']]" />
            @section('title', 'Título fixo')
            {{ $valor ?? 'Sem informação' }}
            <div data-legal-body><p>Cláusula jurídica</p><div><p>Mais texto jurídico</p></div></div>
            <p>Depois da zona jurídica</p>
            BLADE);
        $flagged = array_values(array_filter($texts, fn ($t) => $this->looksPortuguese($t)));

        $this->assertSame([
            'Título fixo', 'Sem informação', 'Fotografia da viatura', 'Pedir proposta', 'Início', 'Texto fixo da página', 'Depois da zona jurídica',
        ], $flagged);
    }

    public function test_only_portuguese_is_enabled_and_it_is_the_default_and_fallback(): void
    {
        $this->assertSame(['pt'], config('locales.enabled'));
        $this->assertSame('pt', config('app.locale'));
        $this->assertSame('pt', config('app.fallback_locale'));
    }

    /** @return array<string, string> caminho relativo a resources/views => caminho absoluto */
    private function scannedViews(bool $withAllowedFiles = false): array
    {
        $views = resource_path('views');
        $files = [];

        foreach (['frontend', 'components/iz'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views.'/'.$dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (str_ends_with($file->getFilename(), '.blade.php')) {
                    $files[] = $file->getPathname();
                }
            }
        }
        $files[] = $views.'/layouts/iz.blade.php';

        // Restantes views públicas migradas: todas as que estendem layouts.iz (public/, proposals/, converted_proposals/, newsletter/).
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')
                && preg_match("/@extends\(\s*['\"]layouts\.iz['\"]/", file_get_contents($file->getPathname()))) {
                $files[] = $file->getPathname();
            }
        }

        $out = [];
        foreach (array_unique($files) as $path) {
            $relative = Str::after($path, $views.'/');
            if ($withAllowedFiles || ! array_key_exists($relative, self::ALLOWED_FILES)) {
                $out[$relative] = $path;
            }
        }
        ksort($out);

        return $out;
    }

    /** Código de app/ dos fluxos públicos (o backoffice fica de fora). */
    private function publicAppFiles(): array
    {
        $files = [app_path('helpers_i18n.php'), app_path('Models/Legalization.php'), app_path('Mail/LegalizationTrackingMail.php')];
        foreach (glob(app_path('Http/Controllers/Frontend/*.php')) as $path) {
            $files[] = $path;
        }

        return array_values(array_filter($files, 'is_file'));
    }

    /** @return list<string> chaves literais, pela ordem em que aparecem */
    private function translationKeys(string $code): array
    {
        preg_match_all(
            '/(?<![\w$>])(?:__|trans|trans_choice|@lang|Lang::get|Lang::choice)\(\s*([\'"])([^\'"$]+)\1\s*[,)]/',
            $code,
            $m
        );

        return array_values(array_unique($m[2]));
    }

    /** @return list<string> textos candidatos a visíveis, já sem espaços a mais */
    private function visibleTexts(string $code): array
    {
        $texts = [];

        $code = preg_replace('/\{\{--.*?--\}\}/s', ' ', $code);
        $code = preg_replace('/<!--.*?-->/s', ' ', $code);
        $code = preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', $code);
        $code = preg_replace('/@php\b(?!\s*\().*?@endphp/s', ' ', $code);
        $code = $this->removeLegalBody($code);

        // @section('nome', 'texto')
        preg_match_all('/@section\(\s*([\'"])[^\'"]+\1\s*,\s*([\'"])(.*?)\2\s*\)/s', $code, $m);
        array_push($texts, ...$m[3]);

        // Literais dentro de {{ }} e {!! !!}
        $code = preg_replace_callback('/\{\{(.*?)\}\}|\{!!(.*?)!!\}/s', function ($m) use (&$texts) {
            array_push($texts, ...$this->phpLiterals($m[1] !== '' ? $m[1] : ($m[2] ?? '')));

            return ' ';
        }, $code);

        // Diretivas Blade com argumentos (@if(...), @include(...), @php(...)...) e sem argumentos.
        $code = $this->removeDirectives($code);

        // Tags e atributos (os valores entre aspas podem conter ">", p. ex. "=>").
        $tag = '/<\/?([a-zA-Z][\w.:-]*)((?:\s+[^\s=>"\'\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>"\']+))?)*)\s*\/?>/';
        $code = preg_replace_callback($tag, function ($m) use (&$texts) {
            $name = strtolower($m[1]);
            preg_match_all('/([^\s=>"\'\/]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+)))?/', $m[2] ?? '', $attrs, PREG_SET_ORDER);
            $type = '';
            foreach ($attrs as $a) {
                if (strtolower($a[1]) === 'type') {
                    $type = strtolower(($a[2] ?? '').($a[3] ?? '').($a[4] ?? ''));
                }
            }
            foreach ($attrs as $a) {
                $attr = strtolower($a[1]);
                $value = ($a[2] ?? '').($a[3] ?? '').($a[4] ?? '');
                if (str_starts_with($attr, ':')) {
                    array_push($texts, ...$this->phpLiterals($value));
                } elseif (str_starts_with($name, 'x-')
                    || in_array($attr, ['alt', 'title', 'placeholder', 'aria-label'], true)
                    || ($attr === 'value' && in_array($type, ['submit', 'button'], true))) {
                    $texts[] = $value;
                }
            }

            return "\n";
        }, $code);

        foreach (preg_split('/\n\s*\n|\r?\n/', $code) as $line) {
            $texts[] = $line;
        }

        $texts = array_map(fn ($t) => trim(preg_replace('/\s+/u', ' ', html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8'))), $texts);

        return array_values(array_filter($texts, fn ($t) => $t !== ''));
    }

    /** Strings literais de um excerto de PHP, depois de retirar as chaves passadas a __()/trans(). */
    private function phpLiterals(string $php): array
    {
        $php = preg_replace('/(?<![\w$>])(?:__|trans|trans_choice|Lang::get|Lang::choice)\(\s*([\'"])[^\'"]*\1/', ' ', $php);
        preg_match_all('/\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)"/s', $php, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => ($x[1] ?? '').($x[2] ?? ''), $m);
    }

    private function removeDirectives(string $code): string
    {
        $out = '';
        $len = strlen($code);
        for ($i = 0; $i < $len; $i++) {
            if ($code[$i] === '@' && preg_match('/\G@([a-zA-Z]+)/', $code, $m, 0, $i)) {
                $j = $i + strlen($m[0]);
                $k = $j;
                while ($k < $len && ($code[$k] === ' ' || $code[$k] === "\t")) {
                    $k++;
                }
                if ($k < $len && $code[$k] === '(') {
                    $j = $this->matchParen($code, $k) + 1;
                }
                $out .= ' ';
                $i = $j - 1;

                continue;
            }
            $out .= $code[$i];
        }

        return $out;
    }

    /** Índice do ")" que fecha o "(" em $open, ignorando parênteses dentro de strings. */
    private function matchParen(string $code, int $open): int
    {
        $depth = 0;
        $quote = null;
        for ($i = $open, $len = strlen($code); $i < $len; $i++) {
            $c = $code[$i];
            if ($quote !== null) {
                if ($c === '\\') {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = null;
                }
            } elseif ($c === '\'' || $c === '"') {
                $quote = $c;
            } elseif ($c === '(') {
                $depth++;
            } elseif ($c === ')' && --$depth === 0) {
                return $i;
            }
        }

        return $len - 1;
    }

    /** Retira o elemento <div … data-legal-body> inteiro (texto jurídico, mantido palavra por palavra). */
    private function removeLegalBody(string $code): string
    {
        while (($at = strpos($code, 'data-legal-body')) !== false) {
            $start = strrpos(substr($code, 0, $at), '<div');
            if ($start === false) {
                break;
            }
            preg_match_all('/<div\b|<\/div>/', $code, $m, PREG_OFFSET_CAPTURE, $start);
            $depth = 0;
            $end = strlen($code);
            foreach ($m[0] as [$token, $offset]) {
                $depth += $token === '</div>' ? -1 : 1;
                if ($depth === 0) {
                    $end = $offset + strlen('</div>');
                    break;
                }
            }
            $code = substr($code, 0, $start).' '.substr($code, $end);
        }

        return $code;
    }

    private function looksPortuguese(string $text): bool
    {
        // Identificadores (ids, âncoras, nomes de campos, caminhos): "para-quem", "#contacto", "valor_carro", "img/x.png".
        if (preg_match('/^[#a-z0-9_.\/-]+$/', $text)) {
            return false;
        }
        if (preg_match(self::ACCENTED, $text)) {
            return true;
        }
        $words = preg_split('/[^a-z]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        return array_intersect($words, self::PT_WORDS) !== [];
    }

    private function isAllowedText(string $relative, string $text): bool
    {
        foreach (self::ALLOWED_TEXT[$relative] ?? [] as $allowed) {
            if ($text === $allowed) {
                return true;
            }
        }

        return false;
    }
}
