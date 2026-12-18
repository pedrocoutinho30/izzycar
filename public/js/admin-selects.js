/* Backoffice: todos os <select> passam a ter o mesmo desenho (Tom Select, como o select de Marca das viaturas).
   Melhoria progressiva: sem JS ou sem a biblioteca ficam os selects normais.
   Carregado no <head> ANTES do Tom Select, para poder embrulhar window.TomSelect: páginas que criam o seu próprio
   Tom Select num <select> que já foi melhorado aqui substituem o nosso em vez de rebentar ("already initialized").
   Excluir um select: data-native, ou dentro de .no-ts / [data-no-ts].
   Programático (innerHTML/options, disabled, .value, reset) é acompanhado; ver sync() abaixo. */
(function (d, w) {
  'use strict';

  var real;
  function wrap(V) {
    if (!V || V.__izWrapped) return V;
    var W = class extends V {
      constructor(el, settings) {
        var n = typeof el === 'string' ? d.querySelector(el) : el;
        if (n && n.tomselect) n.tomselect.destroy();
        // Selects criados por outras páginas (ex.: marca/modelo) dentro de modais, tabelas com scroll ou offcanvas:
        // o dropdown vai para o body, senão fica cortado/atrás do modal.
        if (n && n.closest && n.closest('.modal, .table-responsive, .overflow-auto, .offcanvas') && !(settings && settings.dropdownParent)) {
          settings = Object.assign({}, settings, { dropdownParent: 'body' });
        }
        super(el, settings);
        // z-index acima do modal do Bootstrap (1055): regras do tema (.ts-dropdown.form-select) podem baixá-lo para 1000
        if (settings && settings.dropdownParent === 'body' && this.dropdown) this.dropdown.style.setProperty('z-index', '2100', 'important');
      }
    };
    W.__izWrapped = true;
    return W;
  }
  Object.defineProperty(w, 'TomSelect', {
    configurable: true,
    get: function () { return real; },
    set: function (V) { real = wrap(V); }
  });

  var SEARCH_FROM = 8; // a partir de quantas opções aparece a pesquisa

  function eligible(s) {
    if (s.tagName !== 'SELECT' || s.multiple || s.size > 1) return false;
    if (s.tomselect || s.classList.contains('tomselected') || s.closest('.ts-wrapper')) return false;
    if (s.dataset.native !== undefined || s.closest('.no-ts, [data-no-ts], template')) return false;
    if (s.style.display === 'none' || s.hidden || s.classList.contains('d-none')) return false;
    return true;
  }

  function sig(s) {
    var o = [].map.call(s.options, function (x) { return x.value + '\u0001' + x.text; }).join('\u0002');
    return o + '|' + (s.disabled ? 1 : 0);
  }

  function enhance(s) {
    if (!w.TomSelect || !eligible(s)) return;
    var many = s.options.length >= SEARCH_FROM;
    var floating = !!s.closest('.modal, .table-responsive, .overflow-auto, .offcanvas');
    var ts;
    try {
      ts = new w.TomSelect(s, {
        allowEmptyOption: true,
        create: false,
        maxOptions: null,
        controlInput: many ? undefined : null,
        placeholder: s.getAttribute('placeholder') || s.dataset.placeholder || '',
        dropdownParent: floating ? 'body' : null,
        render: { no_results: function () { return '<div class="no-results">Sem resultados</div>'; } }
      });
    } catch (e) { return; }

    var current = sig(s), busy = false;
    function paint() { ts.wrapper.classList.toggle('iz-ts-empty', !ts.getValue()); }
    paint();
    ts.on('change', paint);

    var desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');

    // Opções reconstruídas (innerHTML, appendChild) ou disabled alterado por outros scripts.
    // Corre já quando alguém lê/define .value (os MutationObserver são assíncronos) e depois no observer.
    function resync() {
      var now = sig(s);
      if (now === current || busy) return false;
      busy = true;
      try {
        var keep = desc.get.call(s);
        ts.sync();
        if (keep && ts.options[keep] !== undefined) ts.setValue(keep, true);
        s.disabled ? ts.disable() : ts.enable();
        paint();
      } finally { busy = false; }
      current = sig(s);
      return true;
    }

    // .value definido por outros scripts (sem eventos) atualiza o Tom Select
    Object.defineProperty(s, 'value', {
      configurable: true,
      get: function () { return desc.get.call(s); },
      set: function (v) {
        desc.set.call(s, v);
        if (busy) return;
        if (resync()) return;
        busy = true;
        try { ts.setValue(desc.get.call(s), true); paint(); } finally { busy = false; }
      }
    });
    new MutationObserver(resync).observe(s, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

    if (s.form) s.form.addEventListener('reset', function () { setTimeout(function () { ts.sync(); paint(); current = sig(s); }, 0); });
  }

  function run(root) {
    [].forEach.call((root || d).querySelectorAll('select'), enhance);
  }

  function start() {
    // setTimeout: corre depois dos DOMContentLoaded das páginas (que podem criar os seus Tom Select)
    setTimeout(function () {
      run();
      // selects acrescentados mais tarde (linhas clonadas, modais carregados por JS)
      new MutationObserver(function (muts) {
        muts.forEach(function (m) {
          [].forEach.call(m.addedNodes, function (n) {
            if (n.nodeType !== 1) return;
            if (n.tagName === 'SELECT') enhance(n); else if (n.querySelector) run(n);
          });
        });
      }).observe(d.body, { childList: true, subtree: true });
    }, 0);
  }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', start); else start();
})(document, window);
