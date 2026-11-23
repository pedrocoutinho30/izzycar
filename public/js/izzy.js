/* Izzycar: melhorias progressivas; sem JS tudo funciona. */
(function(d,w){'use strict';
var R=d.documentElement,calm=w.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
R.classList.add('iz-js');
function A(s,c){return[].slice.call((c||d).querySelectorAll(s))}
// Reveal (uma vez)
var rv=A('.iz-reveal'),io;
if(calm||!w.IntersectionObserver)rv.forEach(function(e){e.classList.add('is-visible')});
else{io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-visible');io.unobserve(e.target)}})},{rootMargin:'0px 0px -8% 0px'});rv.forEach(function(e){io.observe(e)})}
// Header sólido ao scroll
var h=d.querySelector('[data-header]');
if(h){var sc=function(){h.classList.toggle('is-solid',w.scrollY>8)};sc();w.addEventListener('scroll',sc,{passive:true})}
// Menu: sem JS, :target; com JS, resto inert, Esc fecha, #id na URL abre
var op;
function menu(m,o){m.classList.toggle('is-open',o);R.classList.toggle('iz-lock',o);
A('body>*').forEach(function(e){e.contains(m)||(e.inert=o)});
A('[aria-controls="'+m.id+'"]').forEach(function(b){b.setAttribute('aria-expanded',o)});
if(o){var f=m.querySelector('a,button');f&&f.focus()}else{op&&op.focus();if(location.hash=='#'+m.id)history.replaceState(null,'',location.pathname+location.search)}}
A('[data-menu-toggle]').forEach(function(b){var m=d.getElementById(b.getAttribute('aria-controls'));if(!m)return;
b.addEventListener('click',function(e){e.preventDefault();var o=!m.classList.contains('is-open');if(o)op=b;menu(m,o)});
m.addEventListener('click',function(e){var a=e.target.closest('a,[data-menu-close]');if(a&&!a.hasAttribute('data-menu-toggle')){if(a.hasAttribute('data-menu-close'))e.preventDefault();menu(m,false)}});
d.addEventListener('keydown',function(e){if(e.key=='Escape'&&m.classList.contains('is-open'))menu(m,false)});
if(location.hash=='#'+m.id){op=b;menu(m,true)}});
// Cookies: reabre o aviso
A('[data-cookie-prefs]').forEach(function(a){a.addEventListener('click',function(e){var c=d.getElementById('cookieModal');if(c){e.preventDefault();c.style.display='';c.querySelector('button').focus()}})});
// Etapas: esconde só após carregar; abre a 1.ª com erro (data-has-error ou aria-invalid)
A('[data-steps]').forEach(function(s){var P=A('[data-step]',s),n=P.length;if(n<2)return;
var q=function(a){return s.querySelector('[data-steps-'+a+']')},pv=q('prev'),nx=q('next'),sb=q('submit'),lv=q('live'),M=A('[data-steps-mark]',s),
i=Math.max(0,P.findIndex(function(p){return p.matches('[data-has-error]')||p.querySelector('[aria-invalid="true"]')}));
function go(k,f){i=k;P.forEach(function(p,j){p.hidden=j!=i});
M.forEach(function(m,j){m.classList.toggle('is-done',j<i);j==i?m.setAttribute('aria-current','step'):m.removeAttribute('aria-current')});
pv.hidden=!i;nx.hidden=i==n-1;if(sb)sb.hidden=i!=n-1;
if(lv)lv.textContent=(s.dataset.status||'').replace(':current',i+1).replace(':total',n);
if(f){var t=P[i].querySelector('[aria-invalid="true"],input:not([type=hidden]),select,textarea');t&&t.focus()}}
function ok(){var x=A('input,select,textarea',P[i]).filter(function(e){return!e.checkValidity()})[0];x&&x.reportValidity();return!x}
nx.addEventListener('click',function(){ok()&&go(i+1,1)});
pv.addEventListener('click',function(){go(i-1,1)});
// Enter avança em vez de enviar
s.addEventListener('keydown',function(e){if(e.key=='Enter'&&i<n-1&&e.target.tagName=='INPUT'){e.preventDefault();ok()&&go(i+1,1)}});
s.classList.add('is-enhanced');go(i,0)})
})(document,window);
