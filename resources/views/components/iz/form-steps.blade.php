@props(['steps' => [], 'prev' => null, 'next' => null, 'label' => null])
{{-- Assistente por etapas. O slot contém os painéis: <fieldset class="iz-steps__panel" data-step="N">.
     Sem JS todos os painéis ficam visíveis e só o envio aparece; o izzy.js esconde os painéis
     não ativos depois de carregar, mostra Anterior/Continuar e abre o primeiro com data-has-error. --}}
<div {{ $attributes->class('iz-steps') }} data-steps data-status="{{ __('site.form_steps.status') }}">
    @if(count($steps) > 1)
    <ol class="iz-steps__progress" aria-label="{{ $label ?? __('site.form_steps.label') }}">
        @foreach($steps as $title)
        <li class="iz-steps__mark" data-steps-mark><span class="iz-steps__n" aria-hidden="true">{{ $loop->iteration }}</span><span class="iz-steps__t">{{ $title }}</span></li>
        @endforeach
    </ol>
    <p class="iz-visually-hidden" aria-live="polite" data-steps-live></p>
    @endif
    {{ $slot }}
    <div class="iz-steps__nav">
        <button type="button" class="iz-btn iz-btn--ghost" data-steps-prev hidden><x-iz.icon name="arrow-left" size="20" />{{ $prev ?? __('site.form_steps.prev') }}</button>
        <button type="button" class="iz-btn iz-btn--primary" data-steps-next hidden>{{ $next ?? __('site.form_steps.next') }}<x-iz.icon name="arrow-right" size="20" /></button>
        @isset($submit)<div class="iz-steps__submit" data-steps-submit>{{ $submit }}</div>@endisset
    </div>
</div>
