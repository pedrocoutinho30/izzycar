/* Izzycar: select personalizado. Substitui visualmente os <select class="iz-select"> (sem multiple) por um
   botão + lista com o desenho do site. O <select> nativo continua a ser a fonte de verdade (valor, validação,
   submissão, eventos change); sem JS fica o select normal. Opções, estado disabled e .value alterados por
   outros scripts são acompanhados. */
(function (d, w) {
  'use strict';
  var uid = 0, openBox = null;

  function el(tag, cls, txt) {
    var e = d.createElement(tag);
    if (cls) e.className = cls;
    if (txt != null) e.textContent = txt;
    return e;
  }

  function enhance(sel) {
    if (sel.multiple || sel.dataset.izSelect || sel.size > 1) return;
    sel.dataset.izSelect = '1';
    var n = ++uid, box = el('div', 'iz-cselect'), btn = el('button', 'iz-input iz-select iz-cselect__btn'),
        val = el('span', 'iz-cselect__val'), list = null, items = [], cur = -1, typed = '', typedT = 0;
    btn.type = 'button';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    btn.appendChild(val);
    sel.parentNode.insertBefore(box, sel);
    box.appendChild(btn);
    box.appendChild(sel);
    sel.tabIndex = -1;
    sel.setAttribute('aria-hidden', 'true');
    sel.classList.add('iz-cselect__native');

    var lab = sel.id && d.querySelector('label[for="' + sel.id + '"]');
    if (lab) {
      if (!lab.id) lab.id = 'iz-cs-l' + n;
      btn.setAttribute('aria-labelledby', lab.id + ' iz-cs-v' + n);
      val.id = 'iz-cs-v' + n;
      lab.addEventListener('click', function (e) { e.preventDefault(); btn.focus(); });
    }

    // Reflete o estado do <select> no botão
    function sync() {
      var o = sel.options[sel.selectedIndex];
      val.textContent = o ? o.textContent : '';
      box.classList.toggle('is-placeholder', !o || o.value === '');
      btn.disabled = sel.disabled;
      var inv = sel.getAttribute('aria-invalid');
      if (inv) btn.setAttribute('aria-invalid', inv); else btn.removeAttribute('aria-invalid');
      var desc = sel.getAttribute('aria-describedby');
      if (desc) btn.setAttribute('aria-describedby', desc); else btn.removeAttribute('aria-describedby');
    }

    // .value definido por outros scripts (sem evento) também atualiza o botão
    var desc = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
    Object.defineProperty(sel, 'value', {
      configurable: true,
      get: function () { return desc.get.call(sel); },
      set: function (v) { desc.set.call(sel, v); sync(); }
    });
    new MutationObserver(function () { sync(); if (list) { close(); } })
      .observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'aria-invalid', 'aria-describedby'] });
    sel.addEventListener('change', sync);
    if (sel.form) sel.form.addEventListener('reset', function () { setTimeout(sync, 0); });
    sel.addEventListener('invalid', function () { box.classList.add('is-invalid'); });

    function build() {
      list = el('ul', 'iz-cselect__list');
      list.id = 'iz-cs-list' + n;
      list.setAttribute('role', 'listbox');
      list.tabIndex = -1;
      if (lab) list.setAttribute('aria-labelledby', lab.id);
      items = [];
      function add(o, parent) {
        var li = el('li', 'iz-cselect__opt', o.textContent);
        li.setAttribute('role', 'option');
        li.id = 'iz-cs-o' + n + '-' + items.length;
        if (o.value === '') li.classList.add('is-empty');
        if (o.disabled) li.setAttribute('aria-disabled', 'true');
        if (o.selected) li.setAttribute('aria-selected', 'true');
        li._o = o;
        items.push(li);
        parent.appendChild(li);
      }
      [].forEach.call(sel.children, function (c) {
        if (c.tagName === 'OPTGROUP') {
          var g = el('li', 'iz-cselect__group'), ul = el('ul'), h = el('span', 'iz-cselect__grouplabel', c.label);
          g.setAttribute('role', 'group');
          h.id = 'iz-cs-g' + n + '-' + items.length;
          g.setAttribute('aria-labelledby', h.id);
          ul.setAttribute('role', 'presentation');
          g.appendChild(h);
          g.appendChild(ul);
          [].forEach.call(c.children, function (o) { add(o, ul); });
          list.appendChild(g);
        } else add(c, list);
      });
      list.addEventListener('mousedown', function (e) { e.preventDefault(); }); // não tira o foco do botão
      list.addEventListener('click', function (e) {
        var li = e.target.closest('.iz-cselect__opt');
        if (li && !li.hasAttribute('aria-disabled')) choose(li);
      });
      list.addEventListener('mousemove', function (e) {
        var li = e.target.closest('.iz-cselect__opt');
        if (li && !li.hasAttribute('aria-disabled')) mark(items.indexOf(li), false);
      });
      box.appendChild(list);
    }

    function mark(i, scroll) {
      if (cur > -1 && items[cur]) items[cur].classList.remove('is-active');
      cur = i;
      if (i < 0 || !items[i]) { btn.removeAttribute('aria-activedescendant'); return; }
      items[i].classList.add('is-active');
      btn.setAttribute('aria-activedescendant', items[i].id);
      if (scroll) {
        var t = items[i].offsetTop, b = t + items[i].offsetHeight, g = items[i].parentNode.closest('.iz-cselect__group');
        if (g) { t += g.offsetTop; b += g.offsetTop; }
        if (t < list.scrollTop) list.scrollTop = t; else if (b > list.scrollTop + list.clientHeight) list.scrollTop = b - list.clientHeight;
      }
    }

    function step(dir, from) {
      var i = from;
      do { i += dir; } while (items[i] && items[i].hasAttribute('aria-disabled'));
      return items[i] ? i : from;
    }

    function open() {
      if (sel.disabled || list) return;
      if (openBox && openBox !== box) openBox.querySelector('.iz-cselect__btn').dispatchEvent(new CustomEvent('iz-close'));
      build();
      openBox = box;
      box.classList.add('is-open');
      btn.setAttribute('aria-expanded', 'true');
      btn.setAttribute('aria-controls', list.id);
      // Abre para cima se não houver espaço por baixo
      var r = btn.getBoundingClientRect(), room = w.innerHeight - r.bottom;
      box.classList.toggle('is-up', room < 260 && r.top > room);
      var s = items.findIndex(function (li) { return li._o.selected; });
      mark(s > -1 ? s : step(1, -1), true);
    }

    function close() {
      if (!list) return;
      list.remove();
      list = null;
      items = [];
      cur = -1;
      box.classList.remove('is-open', 'is-up');
      btn.setAttribute('aria-expanded', 'false');
      btn.removeAttribute('aria-activedescendant');
      btn.removeAttribute('aria-controls');
      if (openBox === box) openBox = null;
    }

    function choose(li) {
      var changed = sel.selectedIndex !== li._o.index;
      sel.selectedIndex = li._o.index;
      box.classList.remove('is-invalid');
      sync();
      close();
      btn.focus();
      if (changed) {
        sel.dispatchEvent(new Event('input', { bubbles: true }));
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      }
    }

    btn.addEventListener('iz-close', close);
    btn.addEventListener('click', function () { list ? close() : open(); });
    btn.addEventListener('blur', close);
    btn.addEventListener('keydown', function (e) {
      var k = e.key;
      if (!list) {
        if (k === 'ArrowDown' || k === 'ArrowUp' || k === 'Enter' || k === ' ') { e.preventDefault(); open(); return; }
      } else if (k === 'ArrowDown') { e.preventDefault(); mark(step(1, cur), true); return; }
      else if (k === 'ArrowUp') { e.preventDefault(); mark(step(-1, cur), true); return; }
      else if (k === 'Home') { e.preventDefault(); mark(step(1, -1), true); return; }
      else if (k === 'End') { e.preventDefault(); mark(step(-1, items.length), true); return; }
      else if (k === 'Enter' || k === ' ') { e.preventDefault(); if (items[cur]) choose(items[cur]); return; }
      else if (k === 'Escape') { e.preventDefault(); close(); return; }
      else if (k === 'Tab') { close(); return; }
      // Escrita rápida: salta para a opção que começa pelas letras escritas
      if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey && k !== ' ') {
        if (!list) open();
        clearTimeout(typedT);
        typed += k.toLowerCase();
        typedT = setTimeout(function () { typed = ''; }, 700);
        var hit = items.findIndex(function (li) { return !li.hasAttribute('aria-disabled') && li.textContent.trim().toLowerCase().indexOf(typed) === 0; });
        if (hit > -1) mark(hit, true);
      }
    });

    sync();
  }

  function init() { [].forEach.call(d.querySelectorAll('select.iz-select'), enhance); }

  d.addEventListener('mousedown', function (e) {
    if (openBox && !openBox.contains(e.target)) openBox.querySelector('.iz-cselect__btn').dispatchEvent(new CustomEvent('iz-close'));
  });
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', init); else init();
})(document, window);
