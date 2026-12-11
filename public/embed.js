/* Izzycar: incorpora o formulário de importação no site de um parceiro.
 *
 *   <div data-izzycar-form data-partner="CODIGO" data-color="#0a5" data-color2="#fa0" data-logo="https://…/logo.png" data-name="Nome do Parceiro"></div>
 *   <script src="https://izzycar.pt/embed.js" async></script>
 */
(function (w, d) {
  var base = (function () {
    var s = d.currentScript;
    if (s && s.src) { var a = d.createElement('a'); a.href = s.src; return a.protocol + '//' + a.host; }
    return 'https://izzycar.pt';
  })();

  function build(el) {
    if (el.getAttribute('data-izzycar-ready')) return;
    el.setAttribute('data-izzycar-ready', '1');
    var q = [], map = { partner: 'angariador', color: 'cor', color2: 'cor2', logo: 'logo', name: 'nome' };
    Object.keys(map).forEach(function (k) {
      var v = el.getAttribute('data-' + k);
      if (v) q.push(map[k] + '=' + encodeURIComponent(k.indexOf('color') === 0 ? v.replace(/^#/, '') : v));
    });
    var f = d.createElement('iframe');
    f.src = base + '/embed/formulario-importacao' + (q.length ? '?' + q.join('&') : '');
    f.title = 'Pedido de cotação de importação';
    f.loading = 'lazy';
    f.style.cssText = 'width:100%;border:0;display:block;min-height:480px;';
    el.appendChild(f);
    w.addEventListener('message', function (e) {
      if (e.source !== f.contentWindow || !e.data || e.data.izzycar !== 'resize') return;
      f.style.height = (parseInt(e.data.height, 10) || 480) + 'px';
    });
  }

  function init() { [].forEach.call(d.querySelectorAll('[data-izzycar-form]'), build); }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
})(window, document);
