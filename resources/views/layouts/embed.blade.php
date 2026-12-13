<!doctype html>
{{-- Layout mínimo do formulário incorporado em sites de parceiros (iframe). Sem header, rodapé, cookies nem analytics.
     Recebe $embed (App\Support\EmbedTheme). A cor primária passa a cor dos botões/destaques, a secundária o hover. --}}
@php
    $embed = $embed ?? [];
    $p = $embed['primary'] ?? null;
    $s = $embed['secondary'] ?? null;
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('import.form.title') }}</title>
    <link rel="preload" href="{{ asset('fonts/montserrat/montserrat-latin-700-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/izzy.css') }}?v={{ @filemtime(public_path('css/izzy.css')) }}">
    <style>
        :root {
            @if($p) --iz-accent: {{ $p }}; --iz-dark: {{ $p }}; @endif
            @if($s) --iz-accent-light: {{ $s }}; @endif
        }
        body { background: transparent; }
        /* A margem lateral vem do próprio formulário (--iz-gutter); aqui só um respiro em cima e em baixo. */
        .iz-embed { padding: 12px 0; }
        @if(! empty($embed['auto'])) html, body { overflow: hidden; } @endif
        @media (max-width: 480px) {
            .iz-embed__partnership { margin-bottom: 12px; }
            .iz-embed__logos { gap: 10px; }
            .iz-embed__logos img { max-height: 44px; max-width: 42vw; }
        }
        .iz-embed__partnership { text-align: center; margin-bottom: 20px; }
        .iz-embed__partnership p { margin: 8px 0 0; font-size: var(--iz-fs-sm); color: var(--iz-muted); }
        .iz-embed__logos { display: flex; align-items: center; justify-content: center; gap: 16px; }
        .iz-embed__logos img { max-height: 56px; max-width: 180px; width: auto; height: auto; }
        .iz-embed__logos span { font-size: 1.5rem; color: var(--iz-accent); }
        .iz-embed .iz-section { padding-block: 0; }
        @if($s) .iz-btn--primary:hover { background: {{ $s }}; color: #fff; } @endif
    </style>
    @stack('head')
</head>
<body data-layout="iz" data-chrome="bare" data-embed>
    <main id="conteudo" class="iz-embed" tabindex="-1" data-izzycar-logo="https://izzycar.pt/storage/settings/logo_redondo2.png" data-generic-text="{{ __('embed.partnership_generic') }}">
        {{-- Referência da parceria: só aparece o que o parceiro preencheu (logo e/ou nome). --}}
        @if(! empty($embed['logo']) || ! empty($embed['name']))
        <header class="iz-embed__partnership">
            @if(! empty($embed['logo']))
            <div class="iz-embed__logos">
                <img src="{{ $embed['logo'] }}" alt="{{ $embed['name'] ?? '' }}" referrerpolicy="no-referrer">
                <span aria-hidden="true">×</span>
                <img src="https://izzycar.pt/storage/settings/logo_redondo2.png" alt="Izzycar">
            </div>
            @endif
            <p>{{ ! empty($embed['name']) ? __('embed.partnership', ['partner' => $embed['name']]) : __('embed.partnership_generic') }}</p>
        </header>
        @endif
        @yield('content')
    </main>

    <script src="{{ asset('js/izzy.js') }}?v={{ @filemtime(public_path('js/izzy.js')) }}" defer></script>
    <script src="{{ asset('js/izzy-select.js') }}?v={{ @filemtime(public_path('js/izzy-select.js')) }}" defer></script>
    @stack('scripts')
    {{-- Dentro do iframe, focus() faz scroll da página do parceiro (ex.: ao passar de etapa); mantém o scroll onde está. --}}
    <script>
    (function (w) {
        if (w.parent === w) return;
        var f = HTMLElement.prototype.focus;
        HTMLElement.prototype.focus = function (o) { return f.call(this, Object.assign({ preventScroll: true }, o)); };
        // Ao mudar de etapa, o embed.js traz o topo do formulário de volta à vista.
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('[data-steps-next], [data-steps-prev]')) w.parent.postMessage({ izzycar: 'step' }, '*');
        });
        // Mensagem de sucesso: o formulário encolhe, por isso mostra-a (o visitante podia ficar a olhar para o vazio).
        var ok = document.getElementById('import-success');
        if (ok && w.MutationObserver) new MutationObserver(function () {
            if (!ok.hidden) w.parent.postMessage({ izzycar: 'step' }, '*');
        }).observe(ok, { attributes: true, attributeFilter: ['hidden'] });
    })(window);
    </script>
    {{-- Logo enviado pelo embed.js por postMessage (SVG inline ou imagem embutida, sem endereço público).
         Só aceita data: URIs de imagem (em <img> o SVG não executa scripts) ou https, com limite de tamanho. --}}
    <script>
    (function (w, d) {
        var OK = /^data:image\/(png|jpe?g|webp|gif|svg\+xml);base64,[A-Za-z0-9+\/=]+$/i, MAX = 400000;
        w.addEventListener('message', function (e) {
            var m = e.data;
            if (e.source !== w.parent || !m || m.izzycar !== 'logo' || typeof m.src !== 'string') return;
            if (m.src.length > MAX || !(OK.test(m.src) || /^https:\/\/[^\s"'<>]+$/i.test(m.src))) return;
            var main = d.getElementById('conteudo'), head = main.querySelector('.iz-embed__partnership'), box = main.querySelector('.iz-embed__logos');
            if (!head) {
                head = d.createElement('header'); head.className = 'iz-embed__partnership';
                var p = d.createElement('p'); p.textContent = main.getAttribute('data-generic-text') || ''; head.appendChild(p);
                main.insertBefore(head, main.firstChild);
            }
            if (!box) {
                box = d.createElement('div'); box.className = 'iz-embed__logos';
                box.innerHTML = '<img alt=""><span aria-hidden="true">×</span><img alt="Izzycar">';
                box.lastChild.src = main.getAttribute('data-izzycar-logo');
                head.insertBefore(box, head.firstChild);
            }
            box.firstChild.src = m.src;
        });
    })(window, document);
    </script>
    {{-- Avisa a página do parceiro da altura do conteúdo (embed.js ajusta o iframe). --}}
    <script>
    (function (w, d) {
        if (w.parent === w) return;
        var last = 0;
        function send() {
            var h = Math.ceil(d.documentElement.getBoundingClientRect().height);
            if (h !== last) { last = h; w.parent.postMessage({ izzycar: 'resize', height: h }, '*'); }
        }
        if (w.ResizeObserver) new ResizeObserver(send).observe(d.documentElement);
        w.addEventListener('load', send);
        setInterval(send, 500);
    })(window, document);
    </script>
</body>
</html>
