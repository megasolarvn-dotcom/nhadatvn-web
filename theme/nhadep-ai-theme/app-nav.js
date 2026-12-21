(function(){
 'use strict';
 function ready(){
  const menu=document.querySelector('[data-nd-account-menu]');
  const trigger=document.querySelector('[data-nd-account-toggle]');
  const panel=document.getElementById('nd-account-panel');
  const nav=document.getElementById('nd-primary-nav');
  const navTrigger=document.querySelector('[data-nd-nav-toggle]');
  function closeAccount(){if(!panel||!trigger)return;panel.hidden=true;trigger.setAttribute('aria-expanded','false');}
  function closeNav(){if(!nav||!navTrigger)return;nav.classList.remove('nd-nav-open');navTrigger.setAttribute('aria-expanded','false');}
  if(menu&&trigger&&panel){
   trigger.addEventListener('click',function(){const opening=panel.hidden;closeNav();panel.hidden=!opening;trigger.setAttribute('aria-expanded',String(opening));});
   document.addEventListener('click',function(event){if(!menu.contains(event.target))closeAccount();});
  }
  if(nav&&navTrigger){
   navTrigger.addEventListener('click',function(){const opening=!nav.classList.contains('nd-nav-open');closeAccount();nav.classList.toggle('nd-nav-open',opening);navTrigger.setAttribute('aria-expanded',String(opening));});
   nav.addEventListener('click',function(event){if(event.target.closest('a'))closeNav();});
  }
  document.addEventListener('keydown',function(event){if(event.key==='Escape'){closeAccount();closeNav();}});
  document.addEventListener('click',function(event){if(nav&&navTrigger&&!nav.contains(event.target)&&!navTrigger.contains(event.target))closeNav();});
 }
 // Menu laptop: mục nào không đủ chỗ thì gom vào nút "Thêm ▾", để không đè nút Đăng tin / chuông / tài khoản.
 function fitNav(){
  const nav=document.getElementById('nd-primary-nav');if(!nav)return;
  let more=nav.querySelector('.nd-nav-more'),drop;
  if(!more){more=document.createElement('div');more.className='nd-nav-more';more.hidden=true;
   more.innerHTML='<button type="button" class="nd-nav-more-btn" aria-expanded="false" aria-haspopup="true">Thêm <span aria-hidden="true">▾</span></button><div class="nd-nav-more-drop" hidden></div>';
   nav.appendChild(more);const btn=more.firstChild;drop=more.lastChild;
   btn.addEventListener('click',function(e){e.stopPropagation();const o=drop.hidden;drop.hidden=!o;btn.setAttribute('aria-expanded',String(o));});
   document.addEventListener('click',function(e){if(!more.contains(e.target)){drop.hidden=true;btn.setAttribute('aria-expanded','false');}});
   document.addEventListener('keydown',function(e){if(e.key==='Escape'){drop.hidden=true;btn.setAttribute('aria-expanded','false');}});}
  drop=more.querySelector('.nd-nav-more-drop');
  [].slice.call(drop.children).forEach(function(a){nav.insertBefore(a,more);});
  more.hidden=true;drop.hidden=true;
  if(window.innerWidth<=900||getComputedStyle(nav).display==='none')return;
  const links=function(){return [].slice.call(nav.children).filter(function(x){return x.tagName==='A'&&x.offsetParent!==null;});};
  const over=function(){const r=nav.getBoundingClientRect().right;const v=links();const l=v[v.length-1];const m=more.hidden?null:more.getBoundingClientRect();return (l&&l.getBoundingClientRect().right>r+1)||(m&&m.right>r+1);};
  let guard=20;
  while(over()&&guard--){const v=links();if(v.length<=2)break;more.hidden=false;drop.insertBefore(v[v.length-1],drop.firstChild);}
 }
 let fitT;function fitSoon(){clearTimeout(fitT);fitT=setTimeout(fitNav,80);}
 window.addEventListener('resize',fitSoon);window.addEventListener('load',fitNav);
 if(document.fonts&&document.fonts.ready)document.fonts.ready.then(fitNav);
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else {ready();}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',fitNav);else fitNav();
})();
