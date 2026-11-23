/* Izzycar: artigo de notícias (frontend.news-details). Sem JS a partilha usa links (WhatsApp, Facebook).
   Com JS e contexto seguro aparece o botão "Copiar link", com o resultado anunciado em role=status. */
(function (d, w) {
  'use strict';
  var box = d.querySelector('[data-news-share]');
  if (!box) return;
  var copy = box.querySelector('[data-news-copy]');
  var status = box.querySelector('[data-news-share-status]');
  if (!copy || !status || !w.navigator.clipboard || !w.isSecureContext) return;
  copy.hidden = false;
  copy.addEventListener('click', function () {
    w.navigator.clipboard.writeText(box.dataset.url).then(function () {
      status.textContent = status.dataset.copied;
      w.setTimeout(function () { status.textContent = ''; }, 4000);
    }).catch(function () {});
  });
})(document, window);
