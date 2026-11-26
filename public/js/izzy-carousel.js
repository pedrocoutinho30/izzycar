/* Izzycar: setas do carrossel (<x-iz.carousel>); sem JS continua a deslizar. */
(function(d,w){'use strict';
var calm=w.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
function A(s){return[].slice.call(d.querySelectorAll(s))}
A('[data-carousel]').forEach(function(c){var t=c.querySelector('[data-carousel-track]'),n=c.querySelector('.iz-carousel__nav'),p=c.querySelector('[data-carousel-prev]'),x=c.querySelector('[data-carousel-next]');if(!t||!n||!p||!x)return;
function up(){var m=t.scrollWidth-t.clientWidth;n.hidden=m<=2}
function go(d){var k=t.firstElementChild,m=t.scrollWidth-t.clientWidth,b=calm?'auto':'smooth';if(!k)return;if(d>0&&t.scrollLeft>=m-2)return t.scrollTo({left:0,behavior:b});if(d<0&&t.scrollLeft<=2)return t.scrollTo({left:m,behavior:b});var g=parseFloat(getComputedStyle(t).columnGap)||0,w=k.getBoundingClientRect().width+g;t.scrollBy({left:d*w*Math.max(1,Math.round(t.clientWidth/w)),behavior:calm?'auto':'smooth'})}
p.addEventListener('click',function(){go(-1)});x.addEventListener('click',function(){go(1)});
t.addEventListener('scroll',up,{passive:true});w.addEventListener('resize',up);up()});
})(document,window);
