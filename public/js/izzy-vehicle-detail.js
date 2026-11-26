/* Izzycar: detalhe de viatura (frontend.vehicles-detail). Melhoria progressiva: sem JS a galeria desliza,
   cada fotografia abre como ficheiro, a partilha usa links e o contacto é um POST normal.
   Com JS: setas, contador e miniaturas na galeria; ampliação num <dialog>; partilha nativa ou copiar link;
   botão de envio desativado durante o envio. */
(function (d, w) {
  'use strict';
  var root = d.querySelector('[data-vd]');
  if (!root) return;
  var calm = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function $(s, c) { return (c || d).querySelector(s); }
  function $$(s, c) { return [].slice.call((c || d).querySelectorAll(s)); }
  function fmt(tpl, a, b) { return (tpl || ':current / :total').replace(':current', a).replace(':total', b); }

  // ── Galeria ──────────────────────────────────────────────────────────
  var g = $('[data-vd-gallery]', root), track = g && $('[data-vd-track]', g);
  var slides = track ? $$('.iz-vd-gallery__slide', track) : [], n = slides.length, cur = 0;
  var prev = g && $('[data-vd-prev]', g), next = g && $('[data-vd-next]', g), count = g && $('[data-vd-count]', g);
  var thumbs = g ? $$('[data-vd-thumb]', g) : [];

  function update(i) {
    cur = i;
    if (prev) prev.disabled = i === 0;
    if (next) next.disabled = i === n - 1;
    if (count) count.textContent = fmt(count.dataset.tpl, i + 1, n);
    thumbs.forEach(function (t, j) { j === i ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current'); });
  }
  function go(i) {
    i = Math.max(0, Math.min(n - 1, i));
    track.scrollTo({ left: slides[i].offsetLeft, behavior: calm ? 'auto' : 'smooth' });
    update(i);
  }

  if (n > 1) {
    g.classList.add('is-enhanced');
    [prev, next, count].forEach(function (e) { if (e) e.hidden = false; });
    prev.addEventListener('click', function () { go(cur - 1); });
    next.addEventListener('click', function () { go(cur + 1); });
    thumbs.forEach(function (t) {
      t.addEventListener('click', function (e) { e.preventDefault(); go(+t.dataset.vdThumb); });
    });
    var raf = 0;
    track.addEventListener('scroll', function () {
      if (raf) return;
      raf = w.requestAnimationFrame(function () {
        raf = 0;
        var i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
        if (i !== cur && i >= 0 && i < n) update(i);
      });
    }, { passive: true });
    update(0);
  }

  // ── Ampliação ────────────────────────────────────────────────────────
  var lb = $('[data-vd-lightbox]');
  if (lb && typeof lb.showModal === 'function' && n) {
    var img = $('[data-vd-lb-img]', lb), lbPrev = $('[data-vd-lb-prev]', lb), lbNext = $('[data-vd-lb-next]', lb),
        lbCount = $('[data-vd-lb-count]', lb), links = $$('[data-vd-open]', track), at = 0, tpl = count ? count.dataset.tpl : '';
    var show = function (i) {
      at = Math.max(0, Math.min(n - 1, i));
      var a = links[at], pic = $('img', a);
      img.src = a.href;
      img.alt = pic ? pic.alt : '';
      if (lbPrev) lbPrev.disabled = at === 0;
      if (lbNext) lbNext.disabled = at === n - 1;
      if (lbCount) lbCount.textContent = fmt(tpl, at + 1, n);
    };
    links.forEach(function (a, i) {
      a.addEventListener('click', function (e) { e.preventDefault(); show(i); lb.showModal(); });
    });
    $('[data-vd-lb-close]', lb).addEventListener('click', function () { lb.close(); });
    if (lbPrev) lbPrev.addEventListener('click', function () { show(at - 1); });
    if (lbNext) lbNext.addEventListener('click', function () { show(at + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb) lb.close(); });
    lb.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') show(at - 1);
      if (e.key === 'ArrowRight') show(at + 1);
    });
    var tx = null;
    lb.addEventListener('touchstart', function (e) { tx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (tx === null) return;
      var dx = tx - e.changedTouches[0].clientX;
      if (Math.abs(dx) > 40) show(at + (dx > 0 ? 1 : -1));
      tx = null;
    });
    // Ao fechar, a galeria fica na fotografia vista por último.
    lb.addEventListener('close', function () { if (n > 1 && at !== cur) go(at); img.removeAttribute('src'); });
  }

  // ── Partilha ─────────────────────────────────────────────────────────
  var share = $('[data-vd-share]', root);
  if (share) {
    var url = share.dataset.url, status = $('[data-vd-share-status]', share), copy = $('[data-vd-copy]', share);
    var native = $('[data-vd-native]', share);
    if (native && navigator.share) {
      native.hidden = false;
      native.addEventListener('click', function () {
        navigator.share({ title: share.dataset.title, url: url }).catch(function () {});
      });
    }
    if (copy && navigator.clipboard && w.isSecureContext) {
      copy.hidden = false;
      copy.addEventListener('click', function () {
        navigator.clipboard.writeText(url).then(function () {
          status.textContent = status.dataset.copied;
          w.setTimeout(function () { status.textContent = ''; }, 4000);
        }).catch(function () {});
      });
    }
  }

  // ── Contacto: um só envio de cada vez ────────────────────────────────
  var form = $('[data-vd-contact]');
  if (form) {
    var btn = $('[data-vd-submit]', form), label = btn.textContent;
    form.addEventListener('submit', function () {
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.textContent = btn.dataset.sending;
    });
    // Voltar atrás (bfcache) repõe o botão.
    w.addEventListener('pageshow', function () { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.textContent = label; });
  }
})(document, window);
