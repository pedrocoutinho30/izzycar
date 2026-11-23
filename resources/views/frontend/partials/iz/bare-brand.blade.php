{{-- Logótipo com ligação ao site, para as páginas com @section('chrome', 'bare') (sem header). --}}
<a class="iz-page-bare__brand" href="{{ url('/') }}" aria-label="{{ __('nav.home') }}">@include('frontend.partials.iz.logo', ['loading' => 'eager'])</a>
