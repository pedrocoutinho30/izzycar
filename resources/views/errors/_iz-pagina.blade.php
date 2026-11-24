{{-- Corpo comum das páginas de erro públicas (404, 429), dentro de layouts.iz com chrome "bare".
     Parâmetros: $code, $title, $text, $links (bool: mostra "Ver viaturas" / "Pedir proposta").
     Seguro sem sessão, sem CSRF e sem definições na BD: só usa url()/route() e Setting::cached() com try/catch
     (um 404 de rota inexistente corre sem o grupo `web`). Não usa $errors, old() nem @csrf. --}}
@php
    $erEmail = 'geral@izzycar.pt';
    $erPhone = '';
    try {
        $erS = App\Models\Setting::cached();
        $erEmail = trim((string) ($erS->where('label', 'email')->first()?->value ?? '')) ?: $erEmail;
        $erPhone = trim((string) ($erS->where('label', 'phone')->first()?->value ?? ''));
    } catch (Throwable $e) {
        // BD indisponível: ficam o email por omissão e nenhum telefone.
    }
    $erTel = preg_replace('/[^\d+]/', '', $erPhone);
@endphp
<div class="iz-page-bare iz-page-error">
    @include('frontend.partials.iz.bare-brand')
    <div class="iz-page-bare__card">
        <p class="iz-h1 iz-muted" aria-hidden="true">{{ $code }}</p>
        <h1 class="iz-h2">{{ $title }}</h1>
        <p class="iz-page-bare__text">{{ $text }}</p>

        <ul class="iz-page-soon__list iz-page-soon__title">
            <li><x-iz.button :href="url('/')">{{ __('errors.home') }}</x-iz.button></li>
            @if($links)
            <li><a href="{{ route('vehicles.list') }}">{{ __('errors.vehicles') }}</a></li>
            <li><a href="{{ route('frontend.form-import') }}">{{ __('errors.proposal') }}</a></li>
            @endif
        </ul>

        <p class="iz-page-bare__note">
            {{ __('errors.help') }}
            <a href="mailto:{{ $erEmail }}">{{ $erEmail }}</a>@if($erTel) · <a href="tel:{{ $erTel }}">{{ $erPhone }}</a>@endif
        </p>
    </div>
</div>
