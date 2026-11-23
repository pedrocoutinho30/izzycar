<!-- Aviso de Cookies (discreto — barra fina no rodapé, não bloqueia a navegação) -->
<div id="cookieModal" class="cookie-banner">
    <div class="cookie-content shadow-lg">
        <p class="text-dark">
            Este site usa cookies para melhorar a sua experiência e analisar o tráfego.
            Ao continuar a navegar, ou ao clicar em "Aceitar", concorda com a sua utilização.
        </p>

        <div class="cookie-buttons">
            <button id="rejectAll">Rejeitar</button>
            <button id="acceptAll">Aceitar</button>
        </div>
    </div>
</div>

<style>
    /* Barra fina, fixa no rodapé — não cobre a página nem impede o scroll/cliques no resto do site */
    .cookie-banner {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 9999;
        pointer-events: none;
    }

    /* Sobe acima da barra de navegação fixa do mobile/tablet — e de qualquer
       CTA fixo extra que a própria página declare via --page-bottom-extra
       (ex.: o CTA fixo da página de detalhe da viatura). */
    @media (max-width: 991.98px) {
        .cookie-banner { bottom: calc(64px + env(safe-area-inset-bottom) + var(--page-bottom-extra, 0px)); }
    }

    .cookie-content {
        pointer-events: auto;
        background: #fff;
        padding: 12px 24px;
        box-shadow: 0 -2px 14px rgba(0, 0, 0, 0.15);
        border-top: 1px solid rgba(0, 0, 0, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 24px;
        flex-wrap: wrap;
        max-width: 1100px;
        margin: 0 auto;
    }

    .cookie-content p {
        margin: 0;
        font-size: 13px;
        line-height: 1.5;
        flex: 1 1 420px;
    }

    .cookie-buttons {
        display: flex;
        gap: 8px;
        flex-shrink: 0;
    }

    .cookie-buttons button {
        padding: 6px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        font-size: 13px;
        white-space: nowrap;
    }

    #acceptAll {
        background: #92642D;
        color: white;
    }

    #rejectAll {
        background: transparent;
        color: #555;
        border: 1px solid #ccc !important;
    }

    @media (max-width: 576px) {
        .cookie-content {
            justify-content: flex-start;
            padding: 12px 16px;
        }
    }
</style>

{{-- O script do consentimento está em frontend.partials.iz.analytics (incluído a seguir pelo layout). --}}
