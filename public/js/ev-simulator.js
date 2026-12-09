/* Simulador de mobilidade elétrica: formulário por etapas (página do formulário) e atualização dos resultados
   (página de resultados). As fórmulas ficam no servidor: aqui só se mostram os valores devolvidos. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // ------------------------------------------------------------ formulário
  var form = $('[data-ev-form]');
  if (form) {
    var steps = $$('.ev-step', form), cur = 0;
    var i18n = JSON.parse(form.getAttribute('data-i18n') || '{}');
    var prog = $('[data-ev-progress]', form), back = $('[data-ev-back]', form), next = $('[data-ev-next]', form), submit = $('[data-ev-submit]', form);
    form.classList.add('is-js');

    var val = function (name) { var c = form.querySelector('input[name="' + name + '"]:checked'); return c ? c.value : ''; };
    var matches = function (spec) { // "campo:a,b"
      var p = spec.split(':'); return p[1].split(',').indexOf(val(p[0])) !== -1;
    };
    var applies = function (el) {
      var w = el.getAttribute('data-when'), n = el.getAttribute('data-when-not');
      if (w && !matches(w)) return false;
      if (n && n.split(';').some(matches)) return false;
      return true;
    };
    var refresh = function () {
      $$('[data-when],[data-when-not]', form).forEach(function (el) {
        var on = applies(el);
        el.hidden = !on;
        // Dados que deixam de se aplicar são limpos.
        if (!on) {
          $$('input', el).forEach(function (i) { if (i.type === 'radio' || i.type === 'checkbox') i.checked = false; else i.value = ''; });
        }
        $$('input', el).forEach(function (i) { i.disabled = !on; });
      });
    };
    var show = function (n) {
      cur = n;
      steps.forEach(function (s, i) { s.hidden = i !== n; });
      prog.hidden = false;
      prog.style.setProperty('--ev-p', ((n + 1) / steps.length * 100) + '%');
      prog.textContent = (i18n.progress || ':n').replace(':n', n + 1);
      back.hidden = n === 0; next.hidden = n === steps.length - 1; submit.hidden = n !== steps.length - 1;
      var h = $('h2', steps[n]); if (h) { h.setAttribute('tabindex', '-1'); h.focus({ preventScroll: false }); }
    };
    var validStep = function (n) {
      var ok = true;
      $$('.ev-q', steps[n]).forEach(function (q) {
        var err = $('.ev-error[hidden]', q) || $('.ev-error', q);
        if (q.hidden || !applies(q)) return;
        var radios = $$('input[type=radio]', q), filled;
        if (radios.length) filled = radios.some(function (r) { return r.checked; });
        else { var inp = $('input', q); filled = !inp || inp.checkValidity() && inp.value !== ''; }
        var msg = $('.ev-error', q);
        if (msg) msg.hidden = filled;
        if (!filled && ok) { ok = false; (radios[0] || $('input', q)).focus(); }
      });
      return ok;
    };
    form.addEventListener('change', function (e) { if (e.target.type === 'radio') refresh(); });
    next.addEventListener('click', function () { if (validStep(cur)) show(cur + 1); });
    back.addEventListener('click', function () { show(cur - 1); });
    form.addEventListener('submit', function (e) { for (var i = 0; i < steps.length; i++) { if (!validStep(i)) { e.preventDefault(); show(i); return; } } });

    var range = $('[data-budget-range]', form), num = $('[data-budget-input]', form);
    range.addEventListener('input', function () { num.value = range.value; });
    num.addEventListener('input', function () { if (num.value !== '') range.value = Math.min(num.value, range.max); });

    refresh();
    // Depois de um erro do servidor, abre na primeira etapa com erro.
    var firstErr = steps.findIndex(function (s) { return s.querySelector('.ev-error:not([hidden])'); });
    show(firstErr > -1 ? firstErr : 0);
  }

  // ------------------------------------------------------------ resultados
  var res = $('[data-ev-result]');
  if (res) {
    var i18nR = JSON.parse(res.getAttribute('data-i18n') || '{}');
    var token = $('input[name=_token]', res).value;
    var fmt = {
      eur: function (v) { return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR' }).format(v); },
      eur0: function (v) { return new Intl.NumberFormat('pt-PT', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }).format(v); },
      num2: function (v) { return new Intl.NumberFormat('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v); },
      pct: function (v) { return new Intl.NumberFormat('pt-PT', { maximumFractionDigits: 0 }).format(v) + ' %'; },
      text: function (v) { return v; }
    };
    var get = function (o, path) { return path.split('.').reduce(function (a, k) { return a == null ? a : a[k]; }, o); };

    var apply = function (d) {
      $$('[data-bind]').forEach(function (el) {
        var v = get(d, el.getAttribute('data-bind'));
        el.textContent = v == null ? '—' : fmt[el.getAttribute('data-format') || 'text'](v);
      });
      var max = Math.max((d.costs.fuel_annual || 0), (d.costs.ev_annual || 0), 0.01);
      $$('[data-bar]').forEach(function (el) { el.style.width = ((get(d, el.getAttribute('data-bar')) || 0) / max * 100) + '%'; });
      $$('[data-show]').forEach(function (el) {
        var p = el.getAttribute('data-show').split('=');
        el.hidden = String(get(d, p[0]) ? 1 : 0) !== p[1];
      });
    };

    var mixErr = $('[data-mix-error]', res);
    var timer, ctrl;
    var recalc = function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        fetch(res.getAttribute('data-recalc'), { method: 'POST', body: new FormData(res), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: ctrl.signal })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
          .then(function (o) {
            if (o.ok) { mixErr.hidden = true; apply(o.j); return; }
            var e = o.j.errors || {}, m = e.mix_sum || e.mix_home || e.mix_work || e.mix_public;
            if (m) { mixErr.textContent = m[0]; mixErr.hidden = false; }
          }).catch(function () {});
      }, 250);
    };
    res.addEventListener('input', function (e) { if (e.target.matches('input.iz-input')) recalc(); });
    res.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('input')) e.preventDefault(); });

    // Partilha: cria (ou reutiliza) a ligação pública com os valores atuais.
    var status = $('[data-share-status]', res);
    var getLink = function () {
      return fetch(res.getAttribute('data-share'), { method: 'POST', body: new FormData(res), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) throw new Error(); return r.json(); }).then(function (j) { return j.url; });
    };
    var fail = function () { status.textContent = i18nR.error; };
    $('[data-share-copy]', res).addEventListener('click', function () {
      getLink().then(function (url) {
        var done = function () { status.textContent = i18nR.copied; };
        if (navigator.clipboard) navigator.clipboard.writeText(url).then(done, function () { window.prompt('', url); });
        else window.prompt('', url);
      }).catch(fail);
    });
    var nat = $('[data-share-native]', res);
    if (navigator.share) {
      nat.hidden = false;
      nat.addEventListener('click', function () {
        getLink().then(function (url) { return navigator.share({ title: i18nR.title, url: url }); }).catch(function (e) { if (e && e.name !== 'AbortError') fail(); });
      });
    }
  }
})();
