(function(){'use strict';
function init(){
 document.querySelectorAll('[data-gallery-sort]').forEach(function(list){
  var hidden=list.closest('fieldset').querySelector('[data-gallery-order]');
  function sync(){if(hidden)hidden.value=[].slice.call(list.querySelectorAll('[data-photo-id]')).map(function(el){return el.dataset.photoId;}).join(',');}
  list.addEventListener('click',function(ev){
   var btn=ev.target.closest('[data-move-photo]');if(!btn)return;
   ev.preventDefault();var item=btn.closest('[data-photo-id]');if(!item)return;
   if(btn.dataset.movePhoto==='up'&&item.previousElementSibling)list.insertBefore(item,item.previousElementSibling);
   if(btn.dataset.movePhoto==='down'&&item.nextElementSibling)list.insertBefore(item.nextElementSibling,item);
   sync();
  });sync();
 });
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
