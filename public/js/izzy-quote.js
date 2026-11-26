/* Izzycar: cotação pública (proposals.view-proposal). Melhorias progressivas; sem JS o formulário de aceitação
   aparece no fim da página e "Pedir cotação" não faz nada (o anúncio original continua acessível). */
(function (d, w) {
  'use strict';
  var R = d.documentElement;
  R.classList.add('iz-quote-js');

  function all(s, c) { return [].slice.call((c || d).querySelectorAll(s)); }

  /* ── Aceitação: <dialog> modal (Esc, foco preso e devolvido pelo navegador) ── */
  var dlg = d.getElementById('acceptModal');
  if (dlg) {
    if (typeof dlg.showModal !== 'function') {
      dlg.setAttribute('data-static', '');
    } else {
      var open = function () {
        if (dlg.open) return;
        dlg.showModal();
        R.classList.add('iz-lock');
      };
      dlg.addEventListener('close', function () { R.classList.remove('iz-lock'); });
      // Clique fora do cartão (no fundo): o <dialog> não tem padding, por isso o alvo é o próprio elemento.
      dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
      all('[data-quote-close]', dlg).forEach(function (b) { b.addEventListener('click', function () { dlg.close(); }); });
      all('[data-quote-open]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); open(); });
      });
      // Erros de validação do servidor (ou link direto #acceptModal): volta a abrir o formulário.
      if (dlg.getAttribute('data-open-on-load') === '1' || w.location.hash === '#acceptModal') open();
    }

    // Evita duplo envio; repõe o botão se a página voltar do histórico (bfcache).
    var form = d.getElementById('acceptForm');
    var btn = d.getElementById('modalSubmit');
    if (form && btn) {
      var original = btn.innerHTML;
      form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.textContent = 'A enviar…';
      });
      w.addEventListener('pageshow', function (e) {
        if (e.persisted) { btn.disabled = false; btn.innerHTML = original; }
      });
    }
  }

  /* ── Outras opções: pedir cotação (email automático à equipa; o cliente só clica) ── */
  var feedback = d.querySelector('[data-alt-feedback]');
  function say(message, isError) {
    if (!feedback) return;
    feedback.classList.toggle('iz-page-alert--error', isError);
    feedback.classList.toggle('iz-page-alert--ok', !isError);
    feedback.textContent = message;
    feedback.hidden = false;
  }
  all('[data-alt-quote]').forEach(function (button) {
    button.addEventListener('click', function () {
      button.disabled = true;
      button.textContent = 'A enviar…';
      fetch(button.dataset.url, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': button.dataset.token }
      }).then(function (response) {
        return response.json().catch(function () { return {}; }).then(function (data) {
          if (!response.ok || !data.success) throw new Error(data.message || 'Não foi possível enviar o pedido. Tente novamente.');
          var done = d.createElement('span');
          done.className = 'iz-status__badge';
          done.textContent = '✓ Cotação pedida';
          button.replaceWith(done);
          say('Recebemos o seu pedido — vamos preparar a cotação e entramos em contacto consigo.', false);
        });
      }).catch(function (error) {
        button.disabled = false;
        button.textContent = 'Pedir cotação';
        say(error.message, true);
      });
    });
  });

  /* ── Barra fixa: aparece quando o cabeçalho da cotação sai do ecrã ── */
  var bar = d.querySelector('[data-quote-bar]');
  var hero = d.querySelector('[data-quote-hero]');
  if (bar && hero && 'IntersectionObserver' in w) {
    new IntersectionObserver(function (entries) {
      var e = entries[entries.length - 1];
      var past = !e.isIntersecting && e.boundingClientRect.bottom < 0;
      bar.classList.toggle('is-visible', past);
      d.body.classList.toggle('iz-quote-bar-on', past);
    }).observe(hero);
  }
})(document, window);
