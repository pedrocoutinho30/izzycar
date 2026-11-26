/* Izzycar: filtros da listagem de viaturas (/viaturas). Melhoria progressiva: sem JS o formulário é GET.
   Com JS: painel recolhível em mobile e grelha atualizada sem recarregar a partir de /viaturas-filtradas
   (mesmos parâmetros e mesmo JSON de antes). O cartão gerado aqui segue frontend/partials/iz/vehicle-card. */
(function (d, w) {
  'use strict';
  var root = d.querySelector('[data-veh]');
  if (!root || !w.fetch || !w.URLSearchParams) return;
  var form = root.querySelector('[data-veh-form]');
  var grid = root.querySelector('[data-veh-grid]');
  if (!form || !grid) return;

  var t = {};
  try { t = JSON.parse(root.getAttribute('data-i18n') || '{}'); } catch (e) {}
  var loc = t.locale || 'pt-PT';
  var num = new Intl.NumberFormat(loc, { maximumFractionDigits: 0 });
  var money = new Intl.NumberFormat(loc, { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 0 });
  var endpoint = '/viaturas-filtradas'; // relativo, como antes (evita CORS se APP_URL diferir do host)
  var names = ['brand', 'model', 'year', 'fuel'];
  var sel = {};
  names.forEach(function (n) { sel[n] = form.elements[n]; });
  var countEl = root.querySelector('[data-veh-count]');
  var activeEl = root.querySelector('[data-veh-active]');
  var empty = root.querySelector('[data-veh-empty]');
  var emptyText = root.querySelector('[data-veh-empty-text]');
  var clears = [].slice.call(root.querySelectorAll('[data-veh-clear]'));
  var toggle = root.querySelector('[data-veh-toggle]');
  var tpl = root.querySelector('[data-veh-placeholder]');
  var seq = 0;

  function plural(forms, n) {
    forms = forms || [];
    var s = n === 0 ? forms[0] : n === 1 ? forms[1] : forms[2];
    return (s || '').replace(':count', num.format(n));
  }
  function el(tag, cls, text) {
    var e = d.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function active() { return names.filter(function (n) { return sel[n] && sel[n].value; }).length; }

  // Mesmo markup do partial vehicle-card (textContent: nada do JSON entra como HTML)
  function card(v) {
    var status = v.status === 'reservado' || v.status === 'vendido' ? v.status : null;
    var title = [v.brand, v.model, v.sub_model, v.version].filter(function (p) { return p != null && String(p).trim() !== ''; }).join(' ');
    var art = el('article', 'iz-veh-card');
    var a = el('a', 'iz-veh-card__link');
    a.href = v.url || '#';
    var media = el('div', 'iz-veh-card__media');
    if (v.cover_url) {
      var img = el('img');
      img.src = v.cover_url;
      img.alt = [v.brand, v.model].filter(Boolean).join(' ');
      img.width = 640; img.height = 480;
      img.loading = 'lazy'; img.decoding = 'async';
      img.style.objectPosition = (parseInt(v.cover_focal_x, 10) || 50) + '% ' + (parseInt(v.cover_focal_y, 10) || 50) + '%';
      media.appendChild(img);
    } else if (tpl && tpl.content) {
      media.appendChild(tpl.content.cloneNode(true));
    }
    if (status) media.appendChild(el('span', 'iz-veh-card__status iz-veh-card__status--' + status, (t.status || {})[status] || status));
    a.appendChild(media);
    a.appendChild(el('h3', 'iz-veh-card__title iz-clamp-2', title));
    var specs = [v.year || null, v.kilometers ? (t.km || ':km km').replace(':km', num.format(v.kilometers)) : null, v.fuel || null].filter(Boolean);
    if (specs.length) a.appendChild(el('p', 'iz-veh-card__specs', specs.join(' · ')));
    if (!status && v.asking_price && Number(v.asking_price)) {
      var fmt = function (n) { return money.format(Math.round(Number(n))); };
      if (v.discount_price && Number(v.discount_price)) {
        var pr = el('p', 'iz-veh-card__price iz-veh-card__price--discount'), was = el('span', 'iz-veh-card__was');
        pr.appendChild(el('span', 'iz-veh-card__now', fmt(v.discount_price)));
        pr.appendChild(document.createTextNode(' '));
        was.appendChild(el('span', 'iz-visually-hidden', (t.priceWas || '') + ': '));
        was.appendChild(el('del', null, fmt(v.asking_price)));
        pr.appendChild(was);
        a.appendChild(pr);
      } else a.appendChild(el('p', 'iz-veh-card__price', fmt(v.asking_price)));
    }
    art.appendChild(a);
    return art;
  }

  function params() {
    var p = new URLSearchParams();
    names.forEach(function (n) { if (sel[n] && !sel[n].disabled && sel[n].value) p.set(n, sel[n].value); });
    return p;
  }

  function syncUi() {
    var n = active();
    clears.forEach(function (c) { c.hidden = !n; });
    if (activeEl) activeEl.textContent = plural(t.active, n);
  }

  function update() {
    var p = params(), my = ++seq, qs = p.toString();
    grid.setAttribute('aria-busy', 'true');
    if (countEl) countEl.textContent = t.loading || '';
    if (w.history && history.replaceState) history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
    return fetch(endpoint + '?' + qs, { headers: { Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (list) {
        if (my !== seq) return;
        list = Array.isArray(list) ? list : [];
        var frag = d.createDocumentFragment();
        list.forEach(function (v) { frag.appendChild(card(v)); });
        grid.textContent = '';
        grid.appendChild(frag);
        if (countEl) countEl.textContent = plural(t.count, list.length);
        if (empty) empty.hidden = list.length > 0;
        if (emptyText) emptyText.textContent = active() ? t.emptyFiltered : t.emptyNone;
        syncUi();
      })
      .catch(function () {
        // Sem JSON: o servidor trata dos mesmos filtros (formulário GET)
        if (my === seq) form.submit();
      })
      .then(function () { if (my === seq) grid.setAttribute('aria-busy', 'false'); });
  }

  function fill(select, values, allLabel, keep) {
    if (!select) return;
    select.textContent = '';
    select.appendChild(el('option', null, allLabel || ''));
    select.firstChild.value = '';
    (values || []).forEach(function (v) {
      if (v == null || v === '') return;
      var o = el('option', null, String(v));
      o.value = String(v);
      select.appendChild(o);
    });
    select.value = keep && [].some.call(select.options, function (o) { return o.value === keep; }) ? keep : '';
  }
  function getJson(url) {
    return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });
  }
  // Cascata como antes: marca → modelos → anos → combustíveis (mesmos endpoints)
  function models() {
    var b = sel.brand.value;
    if (!b) { fill(sel.model, [], t.allModels); sel.model.disabled = true; return Promise.resolve(); }
    return getJson('/modelos-por-marca?brand=' + encodeURIComponent(b)).then(function (list) {
      if (list) fill(sel.model, list, t.allModels, sel.model.value);
      sel.model.disabled = false;
    });
  }
  function years() {
    var q = new URLSearchParams({ brand: sel.brand.value, model: sel.model.disabled ? '' : sel.model.value });
    return getJson('/anos-por-marca-modelo?' + q).then(function (list) { if (list) fill(sel.year, list, t.allYears, sel.year.value); });
  }
  function fuels() {
    var q = new URLSearchParams({ brand: sel.brand.value, model: sel.model.disabled ? '' : sel.model.value, year: sel.year.value });
    return getJson('/combustiveis-por-marca-modelo-ano?' + q).then(function (list) { if (list) fill(sel.fuel, list, t.allFuels, sel.fuel.value); });
  }

  // Página aberta já filtrada: as opções do servidor são só as do filtro. Voltar a "todos" (ou limpar)
  // recarrega a página para o servidor devolver as listas completas; sem filtros iniciais, tudo no lugar.
  var initial = form.hasAttribute('data-initial-filtered');
  function reload() {
    var p = params();
    if (!sel.brand || !sel.brand.value) p.delete('model');
    var qs = p.toString();
    location.assign(location.pathname + (qs ? '?' + qs : '')); // mesmo host (o action usa APP_URL)
  }
  function onChange(select, fn) {
    if (select) select.addEventListener('change', function () { if (initial && !select.value) reload(); else fn(); });
  }
  onChange(sel.brand, function () { models().then(years).then(fuels).then(update); });
  onChange(sel.model, function () { years().then(fuels).then(update); });
  onChange(sel.year, function () { fuels().then(update); });
  onChange(sel.fuel, update);
  form.addEventListener('submit', function (e) { e.preventDefault(); update(); });
  clears.forEach(function (c) {
    c.addEventListener('click', function (e) {
      if (initial) return; // segue o link: lista completa vinda do servidor
      e.preventDefault();
      names.forEach(function (n) { if (sel[n]) sel[n].value = ''; });
      models().then(years).then(fuels).then(update);
      if (sel.brand) sel.brand.focus();
    });
  });

  // Sem marca escolhida, o modelo fica à espera da marca (como antes); com modelo vindo do URL, mantém-se.
  // Com marca no URL, as opções do servidor já são só dessa marca.
  if (sel.brand && sel.model && !sel.brand.value && !sel.model.value) { fill(sel.model, [], t.allModels); sel.model.disabled = true; }

  // Painel recolhível (o CSS só o recolhe em ecrãs estreitos)
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      form.classList.toggle('is-open', open);
    });
  }
  root.classList.add('is-enhanced');
  syncUi();
})(document, window);
