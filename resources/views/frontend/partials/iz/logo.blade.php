{{-- Logótipo da Izzycar (definição `logo`, via view composer: $logotipo/$logotipo_small), como no header antigo.
     Sem a definição usa o ficheiro local img/logo-transparente.png. Dourado sobre fundo transparente: legível
     no branco do header, no hero escuro e no rodapé escuro; nunca recolorir nem aplicar filtros.
     Parâmetros: $loading (eager|lazy), $priority (bool), $class. --}}
@php
    $logoPath = isset($logotipo) && trim((string) $logotipo) !== '' && rtrim((string) $logotipo, '/') !== 'storage' ? $logotipo : null;
    $logoPriority = $priority ?? false;
@endphp
<picture class="{{ $class ?? 'iz-logo' }}">
    @if($logoPath)
    @if(!empty($logotipo_small))
    <source srcset="{{ asset($logotipo_small) }} 240w, {{ asset(preg_replace('/\.(png|jpe?g)$/i', '.webp', $logoPath)) }} 400w" sizes="121px" type="image/webp">
    @else
    <source srcset="{{ asset(preg_replace('/\.(png|jpe?g)$/i', '.webp', $logoPath)) }}" type="image/webp">
    @endif
    @endif
    <img src="{{ asset($logoPath ?? 'img/logo-transparente.png') }}" alt="{{ __('site.logo_alt') }}" width="121" height="80" loading="{{ $loading ?? 'lazy' }}" decoding="async"@if($logoPriority) fetchpriority="high"@endif>
</picture>
