{{-- Consentimento e analytics (GA + Hotjar só depois de aceitar). Partilhado por layouts.iz e
     frontend.partials.layout; tem de vir depois do aviso (#cookieModal, #acceptAll, #rejectAll). --}}
<script>
    const cookieModal = document.getElementById("cookieModal");
    const acceptAllBtn = document.getElementById("acceptAll");
    const rejectAllBtn = document.getElementById("rejectAll");
    // Verifica se já aceitou ou rejeitou cookies
    if (localStorage.getItem("cookies_choice")) {
        cookieModal.style.display = "none";

        // Se aceitou, carrega os scripts
        if (localStorage.getItem("cookies_choice") === "all") {
             loadAnalytics();
        }
    }

    // Aceitar todos
    acceptAllBtn.addEventListener("click", () => {
        localStorage.setItem("cookies_choice", "all");
        localStorage.setItem("cookies_analytics", "true");
        localStorage.setItem("cookies_marketing", "true");
        cookieModal.style.display = "none";

        loadAnalytics(); // Carrega GA depois do clique
    });

    // Rejeitar todos
    rejectAllBtn.addEventListener("click", () => {
        localStorage.setItem("cookies_choice", "none");
        localStorage.setItem("cookies_analytics", "false");
        localStorage.setItem("cookies_marketing", "false");
        cookieModal.style.display = "none";
    });

    // Carrega Google Analytics (gtag.js + config) e Hotjar — só é chamada após consentimento
    function loadAnalytics() {
        if (document.getElementById("ga-script")) return; // evita carregar/configurar duas vezes

        const GA_ID = 'G-0NT5HLTZ2J';

        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', GA_ID);

        let gaScript = document.createElement("script");
        gaScript.id = "ga-script";
        gaScript.async = true;
        gaScript.src = "https://www.googletagmanager.com/gtag/js?id=" + GA_ID;
        document.head.appendChild(gaScript);

        let scriptHotjar = document.createElement("script");
        scriptHotjar.innerHTML = `
            (function(h,o,t,j,a,r){
                h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};
                h._hjSettings={hjid:6518381,hjsv:6};
                a=o.getElementsByTagName('head')[0];
                r=o.createElement('script');r.async=1;
                r.src=t+h._hjSettings.hjid+j+h._hjSettings.hjsv;
                a.appendChild(r);
            })(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=');
        `;
        document.head.appendChild(scriptHotjar);
    }
</script>
