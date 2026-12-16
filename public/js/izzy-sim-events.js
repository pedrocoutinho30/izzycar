/* Izzycar: eventos GA4 do simulador de custos. Só dispara se o visitante aceitou analytics (window.gtag existe)
   e nunca envia dados pessoais: apenas combustível e faixa de valor da viatura.
   - Formulário: simulation_started (1.ª interação de cada visita à página).
   - Resultado: simulation_completed / simulation_email_requested / simulation_lead_created vêm de eventos
     reais do servidor (data-sim-events, um aviso de uso único na sessão); simulation_pdf_download e
     simulation_contact_clicked vêm de cliques. Cada evento dispara uma vez por simulação e por visita. */
(function (d, w) {
  'use strict';
  var fired = {};

  function send(name, params, key) {
    key = name + ':' + (key || '');
    if (fired[key]) return;
    fired[key] = true;
    try {
      if (w.sessionStorage) {
        if (w.sessionStorage.getItem('izsim:' + key)) return;
        w.sessionStorage.setItem('izsim:' + key, '1');
      }
    } catch (e) {}
    if (typeof w.gtag === 'function') w.gtag('event', name, params || {});
  }

  // Formulário
  var form = d.querySelector('[data-sim-start]');
  if (form) {
    var started = false;
    var start = function () {
      if (started) return;
      started = true;
      // Cada visita à página conta uma vez (sem guardar em sessionStorage: dá para simular mais do que uma vez).
      if (typeof w.gtag === 'function') w.gtag('event', 'simulation_started', {});
    };
    form.addEventListener('input', start);
    form.addEventListener('change', start);
  }

  // Resultado
  var root = d.querySelector('[data-sim-result]');
  if (!root) return;
  var ref = root.getAttribute('data-sim-ref') || '';
  var params = {};
  try { params = JSON.parse(root.getAttribute('data-sim-params') || '{}'); } catch (e) {}
  var events = [];
  try { events = JSON.parse(root.getAttribute('data-sim-events') || '[]'); } catch (e) {}
  events.forEach(function (name) { send(name, params, ref); });

  d.addEventListener('click', function (ev) {
    var a = ev.target.closest && ev.target.closest('[data-sim-track]');
    if (!a) return;
    // Cada descarga é uma ação real, mas o duplo clique no mesmo segundo conta uma só vez.
    var name = a.getAttribute('data-sim-track'), now = Date.now();
    if (a._last && now - a._last < 2000) return;
    a._last = now;
    if (typeof w.gtag === 'function') w.gtag('event', name, params);
  });

  var details = d.getElementById('pedido-contacto');
  if (details) {
    var opened = false;
    var onOpen = function () {
      if (opened || !details.open) return;
      opened = true;
      send('simulation_contact_clicked', params, ref);
      var url = details.getAttribute('data-click-url'), token = details.getAttribute('data-csrf');
      if (url && w.fetch) {
        w.fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).catch(function () {});
      }
    };
    details.addEventListener('toggle', onOpen);
    onOpen();
  }
})(document, window);
