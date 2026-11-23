/* Izzycar: formulários públicos em etapas (importação [data-import-form]; avaliação de consignação e
   retomas [data-iz-form]). Melhoria progressiva: sem JS o formulário faz um POST normal, com todos os
   passos e blocos visíveis.
   Com JS: blocos condicionais (data-show-when + data-cond-required), modelos por marca (select com
   optgroups), fotos acumuladas (input[data-photos], ou retoma_photos[] na importação), maiúsculas em
   [data-uppercase] e envio AJAX como nos formulários anteriores (os controllers respondem em JSON).
   Mensagem de sucesso: #id em data-success (por omissão #import-success); alerta: seletor em data-alert
   (por omissão [data-import-alert]); botão de envio: [data-import-submit] ou [data-iz-submit]. */
(function (d, w) {
  'use strict';
  var form = d.querySelector('[data-import-form], [data-iz-form]');
  if (!form) return;
  var T = {};
  try { T = JSON.parse(form.getAttribute('data-i18n') || '{}'); } catch (e) {}
  function all(s, c) { return [].slice.call((c || form).querySelectorAll(s)); }
  function one(s, c) { return (c || form).querySelector(s); }

  // Angariador: código guardado no cookie pelo layout (?angariador=)
  var ref = d.cookie.match('(^|;)\\s*angariador_ref\\s*=\\s*([^;]+)'), ang = form.elements.angariador;
  if (ang && ref) ang.value = decodeURIComponent(ref[2]);

  // Blocos condicionais: só obrigatórios quando visíveis (como antes)
  all('[data-show-when]').forEach(function (box) {
    var p = box.getAttribute('data-show-when').split(':'), ctl = form.elements[p[0]];
    if (!ctl) return;
    function sync() {
      var on = ctl.value === p[1];
      box.hidden = !on;
      all('[data-cond-required]', box).forEach(function (f) { f.required = on; });
    }
    ctl.addEventListener('change', sync);
    sync();
  });

  // Maiúsculas (p. ex. matrícula)
  all('[data-uppercase]').forEach(function (f) {
    f.addEventListener('input', function () { f.value = f.value.toUpperCase(); });
  });

  // Modelos da marca escolhida (sem JS: todos, agrupados por marca). Só com <select> nos dois campos.
  var brand = form.elements.brand, model = form.elements.model;
  if (brand && model && brand.tagName === 'SELECT' && model.tagName === 'SELECT') {
    var groups = {}, blank = model.options[0].cloneNode(true);
    all('optgroup', model).forEach(function (g) { groups[g.label] = [].slice.call(g.children); });
    var fill = function () {
      var keep = model.value, list = groups[brand.value];
      model.textContent = '';
      model.appendChild(blank.cloneNode(true));
      (list || []).forEach(function (o) { model.appendChild(o.cloneNode(true)); });
      model.disabled = !list;
      model.value = keep;
      if (model.value !== keep) model.value = '';
    };
    brand.addEventListener('change', fill);
    fill();
  }

  // Fotos: acumula seleções (máx. 10, 5 MB cada), com miniaturas e remoção
  var photos = one('input[type=file][data-photos]') || one('input[type=file][name="retoma_photos[]"]'), files = [],
      list = one('[data-photo-list]'), count = one('[data-photo-count]'), perr = one('[data-photo-error]');
  function render(msg) {
    all('img', list).forEach(function (i) { URL.revokeObjectURL(i.src); });
    list.textContent = '';
    files.forEach(function (f, i) {
      var li = d.createElement('li'), img = d.createElement('img'), b = d.createElement('button');
      img.src = URL.createObjectURL(f); img.alt = ''; img.width = 72; img.height = 72;
      b.type = 'button'; b.className = 'iz-import-photos__remove'; b.textContent = '×';
      b.setAttribute('aria-label', (T.photos_remove || '').replace(':name', f.name));
      b.addEventListener('click', function () { files.splice(i, 1); render(''); photos.focus(); });
      li.appendChild(img); li.appendChild(b); list.appendChild(li);
    });
    list.hidden = !files.length;
    count.textContent = !files.length ? '' : files.length === 1 ? T.photos_one : (T.photos_many || '').replace(':count', files.length);
    perr.textContent = msg || '';
    perr.hidden = !msg;
  }
  if (photos && list && count && perr) {
    photos.addEventListener('change', function () {
      var msg = '';
      [].forEach.call(photos.files, function (f) {
        if (!/^image\//.test(f.type)) return;
        if (f.size > 5 * 1024 * 1024) { msg = (T.photos_big || '').replace(':name', f.name); return; }
        if (files.length >= 10) { msg = T.photos_max; return; }
        files.push(f);
      });
      photos.value = '';
      render(msg);
    });
  }

  // Erros por campo (mensagens do servidor)
  function unmark(f) {
    f.removeAttribute('aria-invalid');
    var ids = (f.getAttribute('aria-describedby') || '').split(' ').filter(function (id) {
      if (!/-error$/.test(id)) return true;
      var p = d.getElementById(id);
      if (p) p.remove();
      return false;
    }).join(' ');
    ids ? f.setAttribute('aria-describedby', ids) : f.removeAttribute('aria-describedby');
    var wrap = f.closest('.is-invalid');
    if (wrap) wrap.classList.remove('is-invalid');
  }
  function clearErrors() { all('[aria-invalid="true"]').forEach(unmark); }
  function showErrors(errors) {
    clearErrors();
    var first = null;
    Object.keys(errors).forEach(function (key) {
      var name = key.indexOf('.') > 0 ? key.split('.')[0] + '[]' : key,
          fields = all('[name="' + name + '"]');
      if (!fields.length || one('[aria-invalid="true"][name="' + name + '"]')) return;
      var wrap = fields[0].closest('.iz-field, .iz-check-field') || fields[0].parentNode,
          p = d.createElement('p'), id = name.replace(/\W+/g, '') + '-error';
      p.className = 'iz-field__error'; p.id = id; p.textContent = errors[key][0];
      wrap.appendChild(p);
      wrap.classList.add('is-invalid');
      fields.forEach(function (f) {
        f.setAttribute('aria-invalid', 'true');
        f.setAttribute('aria-describedby', ((f.getAttribute('aria-describedby') || '') + ' ' + id).trim());
      });
      if (!first) first = fields[0];
    });
    if (first) openStepOf(first);
  }
  // Abre o passo do campo: recua com o botão Anterior do izzy.js (o envio acontece no último passo)
  function openStepOf(f) {
    var panels = all('[data-step]'), to = panels.indexOf(f.closest('[data-step]')),
        at = panels.findIndex(function (p) { return !p.hidden; }), prev = one('[data-steps-prev]');
    if (prev && one('.iz-steps.is-enhanced')) {
      for (var k = at; k > to && to >= 0; k--) prev.click();
    }
    f.focus();
  }
  // Limpa o erro de um campo assim que é corrigido
  form.addEventListener('input', function (e) { if (e.target.getAttribute('aria-invalid') === 'true') unmark(e.target); });
  form.addEventListener('change', function (e) {
    if (e.target.getAttribute('aria-invalid') !== 'true') return;
    all('[name="' + e.target.name + '"]').forEach(unmark);
  });

  // Envio AJAX (resposta JSON do controller); sem fetch, segue o POST normal
  var btn = one('[data-import-submit], [data-iz-submit]'), label = btn && one('[data-label]', btn),
      alertBox = d.querySelector(form.getAttribute('data-alert') || '[data-import-alert]'),
      ok = d.getElementById(form.getAttribute('data-success') || 'import-success'), idle = label ? label.textContent : '';
  function fail(msg) { alertBox.textContent = msg; alertBox.hidden = false; }
  form.addEventListener('submit', function (e) {
    if (!w.fetch || !w.FormData) return;
    e.preventDefault();
    var fd = new FormData(form);
    if (photos) {
      fd.delete(photos.name);
      files.forEach(function (f) { fd.append(photos.name, f); });
    }
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    if (label) label.textContent = T.sending;
    alertBox.hidden = true;

    fetch(form.action, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'X-CSRF-TOKEN': form.elements._token.value, 'Accept': 'application/json' },
      body: fd
    })
      .then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (data) { return { ok: r.ok, status: r.status, data: data }; });
      })
      .then(function (res) {
        if (res.ok && res.data.status === 'success') {
          clearErrors();
          form.reset();
          files = [];
          form.hidden = true;
          ok.hidden = false;
          ok.focus();
          return;
        }
        if (res.data && res.data.errors) { fail(T.check); showErrors(res.data.errors); return; }
        fail(res.status === 429 ? T.too_many : T.error);
      })
      .catch(function () { fail(T.error); })
      .then(function () {
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        if (label) label.textContent = idle;
      });
  });
})(document, window);
