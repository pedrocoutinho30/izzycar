/* Backoffice premium: sombra da topbar ao fazer scroll. Melhoria progressiva; sem JS tudo funciona. */
(function (d, w) {
  'use strict';
  var bar = d.querySelector('.admin-topbar');
  if (!bar) return;
  function on() { bar.classList.toggle('is-scrolled', w.scrollY > 4); }
  on();
  w.addEventListener('scroll', on, { passive: true });
})(document, window);
