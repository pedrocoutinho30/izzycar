/* Oportunidades de Importação: conta partilhas iniciadas (clique nos botões, não partilha concluída). */
(function () {
  var box = document.querySelector('[data-deal-share]');
  if (!box) return;
  var sent = false;
  box.addEventListener('click', function (e) {
    if (sent || !e.target.closest('a, button')) return;
    sent = true;
    var body = new FormData();
    body.append('_token', box.getAttribute('data-token') || '');
    body.append('canal', box.getAttribute('data-channel') || 'direto');
    try { fetch(box.getAttribute('data-deal-url'), { method: 'POST', body: body, credentials: 'same-origin', keepalive: true }); } catch (err) {}
  });
  document.body.classList.add('iz-has-deal-sticky');
})();
