/* Izzycar: testemunhos da home. "Ver mais" abre o comentário completo num <dialog> modal
   (Esc, foco preso e devolvido pelo navegador). Sem JS, ou sem suporte a <dialog>, o botão fica escondido
   e o texto continua encurtado. */
(function (d) {
  'use strict';
  var R = d.documentElement, dlg = null;
  if (typeof HTMLDialogElement === 'undefined') return;

  function build(closeLabel) {
    var el = d.createElement('dialog');
    el.className = 'iz-quote-dialog iz-review-dialog';
    el.setAttribute('aria-labelledby', 'iz-review-name');
    el.innerHTML =
      '<div class="iz-quote-dialog__head"><div><strong id="iz-review-name"></strong>' +
      '<div class="iz-review-dialog__rating" data-rating hidden></div>' +
      '<p class="iz-quote-dialog__sub" data-meta></p></div>' +
      '<button type="button" class="iz-quote-dialog__close" aria-label="' + closeLabel.replace(/"/g, '&quot;') + '">&times;</button></div>' +
      '<div class="iz-quote-dialog__body"><p class="iz-review-dialog__text"></p></div>';
    d.body.appendChild(el);
    el.addEventListener('close', function () { R.classList.remove('iz-lock'); });
    // Clique no fundo (o <dialog> não tem padding, por isso o alvo é o próprio elemento).
    el.addEventListener('click', function (e) { if (e.target === el) el.close(); });
    el.querySelector('.iz-quote-dialog__close').addEventListener('click', function () { el.close(); });
    return el;
  }

  d.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('[data-review-more]') : null;
    if (!btn) return;
    var card = btn.closest('.iz-quote');
    var full = card && card.querySelector('[data-review-full]');
    if (!full) return;
    dlg = dlg || build(btn.getAttribute('data-close-label') || 'Fechar');
    var name = card.querySelector('.iz-quote__name'), meta = card.querySelector('.iz-quote__meta');
    dlg.querySelector('#iz-review-name').textContent = name ? name.textContent.trim() : '';
    dlg.querySelector('[data-meta]').textContent = meta ? meta.textContent.replace(/\s+/g, ' ').trim() : '';
    // Avaliação: copia as estrelas e a nota do cartão (sem nota, fica escondida).
    var rating = card.querySelector('[data-review-rating]'), slot = dlg.querySelector('[data-rating]');
    slot.innerHTML = rating ? rating.innerHTML : '';
    slot.hidden = !rating;
    dlg.querySelector('.iz-review-dialog__text').textContent = full.textContent.trim();
    dlg.showModal();
    R.classList.add('iz-lock');
  });
})(document);
