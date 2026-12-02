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
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
})();
