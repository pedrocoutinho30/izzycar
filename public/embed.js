/* Izzycar: incorpora o formulário de importação no site de um parceiro.
 *
 *   <div data-izzycar-form data-partner="CODIGO" data-name="Parceiro" data-color="#0a5" data-color2="#fa0"
 *        data-logo="https://…/logo.png"></div>
 *   <script src="https://izzycar.pt/embed.js" async></script>
 *
 * Logo (opcional), de uma destas formas:
 *   - data-logo="https://…" ou um caminho do seu site (/img/logo.png);
 *   - data-logo="data:image/svg+xml;base64,…" (ou png/jpeg/webp/gif em base64), sem ficheiro público;
 *   - um <svg> ou <img data-izzycar-logo> dentro do <div>, que fica escondido e é usado como logo.
 */
(function (w, d) {
  var base = (function () {
    var s = d.currentScript;
    if (s && s.src) { var a = d.createElement('a'); a.href = s.src; return a.protocol + '//' + a.host; }
    return 'https://izzycar.pt';
  })();

  function svgToDataUri(svg) {
    var c = svg.cloneNode(true);
    if (!c.getAttribute('xmlns')) c.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
    var xml = new XMLSerializer().serializeToString(c);
    return 'data:image/svg+xml;base64,' + w.btoa(unescape(encodeURIComponent(xml)));
  }

  // Devolve { url } (vai na query string) ou { inline } (vai por postMessage: sem limite de tamanho do endereço).
  function logoOf(el) {
    var v = (el.getAttribute('data-logo') || '').trim(), child = el.querySelector('svg, img[data-izzycar-logo]');
    if (!v && child) {
      v = child.tagName.toLowerCase() === 'svg' ? svgToDataUri(child) : child.currentSrc || child.src || '';
      child.style.display = 'none';
    }
    if (!v) return {};
    if (/^data:/i.test(v)) return { inline: v };
    try { v = new URL(v, w.location.href).href; } catch (e) { return {}; }
    return /^https:/i.test(v) ? { url: v } : {};
  }

  function build(el) {
    if (el.getAttribute('data-izzycar-ready')) return;
    el.setAttribute('data-izzycar-ready', '1');
    var q = ['auto=1'], map = { partner: 'angariador', color: 'cor', color2: 'cor2', name: 'nome' };
    Object.keys(map).forEach(function (k) {
      var v = el.getAttribute('data-' + k);
      if (v) q.push(map[k] + '=' + encodeURIComponent(k.indexOf('color') === 0 ? v.replace(/^#/, '') : v));
    });
    var logo = logoOf(el);
    if (logo.url) q.push('logo=' + encodeURIComponent(logo.url));

    var f = d.createElement('iframe');
    f.src = base + '/embed/formulario-importacao' + (q.length ? '?' + q.join('&') : '');
    f.title = 'Pedido de cotação de importação';
    f.loading = 'lazy';
    f.style.cssText = 'width:100%;border:0;display:block;min-height:480px;';
    if (logo.inline) f.addEventListener('load', function () {
      f.contentWindow.postMessage({ izzycar: 'logo', src: logo.inline }, base);
    });
    el.appendChild(f);
    // Traz o topo do formulário à vista se já foi deixado para cima (útil em telemóvel, onde o formulário é comprido).
    function toTop() {
      if (f.getBoundingClientRect().top < 0) f.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    w.addEventListener('message', function (e) {
      if (e.source !== f.contentWindow || !e.data) return;
      if (e.data.izzycar === 'step') { setTimeout(toTop, 60); return; }
      if (e.data.izzycar !== 'resize') return;
      f.style.height = (parseInt(e.data.height, 10) || 480) + 'px';
    });
  }

  function init() { [].forEach.call(d.querySelectorAll('[data-izzycar-form]'), build); }
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
})(window, document);
