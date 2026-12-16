/* Izzycar: simulador de custos. Melhoria progressiva: sem JS o formulário mostra todos os campos e faz um
   POST normal (o servidor valida). Com JS: modelos da marca escolhida (select com optgroups), campos
   conforme o combustível e o tipo de veículo (só obrigatórios quando visíveis), formatação e validação do
   valor do carro (500 a 999 999 €, como no controller) e estado "A calcular…" ao enviar. */
(function (d, w) {
  'use strict';
  var form = d.querySelector('[data-sim-form]');
  if (!form) return;
  var T = {};
  try { T = JSON.parse(form.getAttribute('data-i18n') || '{}'); } catch (e) {}
  function all(s, c) { return [].slice.call((c || form).querySelectorAll(s)); }

  // Modelos da marca escolhida (sem JS: todos, agrupados por marca)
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

  // Campos conforme o combustível e o tipo de veículo (mesma lógica da página anterior)
  var fuel = form.elements.combustivel, kind = form.elements.tipo_veiculo;
  function toggle(name, on) {
    var wrap = form.querySelector('[data-sim-field="' + name + '"]');
    if (!wrap) return;
    wrap.hidden = !on;
    var f = form.elements[name];
    if (f) f.required = on;
  }
  function update() {
    var c = fuel.value, electric = c === 'eletrico';
    toggle('cilindrada', !electric);
    toggle('tipo_medicao', !electric);
    toggle('co2', !electric);
    toggle('emissao_particulas', c === 'diesel');
    toggle('tipo_veiculo', !electric);
    toggle('autonomia', !electric && (kind.value === 'hibrido' || kind.value === 'hibrido_plug_in'));
  }
  if (fuel && kind) {
    fuel.addEventListener('change', update);
    kind.addEventListener('change', update);
    update();
  }

  // Valor do carro: normaliza (30.000 / 30,5 / 30 000), mostra o valor lido e valida o intervalo
  var input = form.elements.valor_carro, live = form.querySelector('[data-sim-live]'), MIN = 500, MAX = 999999;
  function parse(str) {
    str = String(str).trim().replace(/\s/g, '');
    if (str.indexOf('.') > -1 && str.indexOf(',') > -1) {
      str = str.replace(/\./g, '').replace(',', '.');
    } else if (str.indexOf('.') > -1) {
      var p = str.split('.');
      if (p.length > 1 && p[p.length - 1].length === 3) str = str.replace(/\./g, '');
    } else if (str.indexOf(',') > -1) {
      var q = str.split(',');
      str = q.length === 2 && q[1].length === 3 ? str.replace(',', '') : str.replace(',', '.');
    }
    return parseFloat(str);
  }
  function fmt(n) { return n.toLocaleString('pt-PT', { maximumFractionDigits: 0 }); }
  function say(msg, bad) {
    if (!live) return;
    live.textContent = msg;
    live.className = 'iz-sim__live' + (bad ? ' is-error' : '');
  }
  function check(val) {
    if (isNaN(val) || val <= 0) say(T.invalid || '', true);
    else if (val < MIN) say((T.min || '').replace(':value', fmt(MIN)), true);
    else if (val > MAX) say((T.max || '').replace(':value', fmt(MAX)), true);
    else say((T.ok || '').replace(':value', fmt(val)), false);
  }
  if (input) {
    input.addEventListener('input', function () {
      var v = parse(input.value);
      if (!isNaN(v) && v > 0) check(v); else say('', false);
    });
    input.addEventListener('blur', function () {
      var v = parse(input.value);
      if (!isNaN(v) && v > 0) { input.value = fmt(v); check(v); }
    });
    if (input.value) { var v0 = parse(input.value); if (!isNaN(v0) && v0 > 0) check(v0); }
  }

  var btn = form.querySelector('[data-sim-submit]'), label = btn && btn.querySelector('[data-sim-label]'), text = label && label.textContent;
  form.addEventListener('submit', function (e) {
    if (input) {
      var v = parse(input.value);
      if (isNaN(v) || v < MIN || v > MAX) {
        e.preventDefault();
        input.setAttribute('aria-invalid', 'true');
        check(v);
        input.focus();
        return;
      }
      input.value = Math.round(v); // submete sempre um número limpo (ex.: 30000)
    }
    if (btn && label) { btn.disabled = true; label.textContent = T.calculating || label.textContent; }
  });
  // Voltar com o botão do browser (cache de páginas): repõe o botão
  w.addEventListener('pageshow', function (e) {
    if (e.persisted && btn && label) { btn.disabled = false; label.textContent = text; }
  });
})(document, window);
