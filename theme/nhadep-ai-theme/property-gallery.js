(function(){'use strict';
function init(viewer){
 var dataNode=viewer.querySelector('.nd-photo-data'),photos=[];
 try{photos=JSON.parse(dataNode.textContent)||[];}catch(e){return;}
 if(!photos.length)return;
 var index=0,main=viewer.querySelector('[data-nd-main-photo]'),counter=viewer.querySelector('[data-nd-photo-counter]'),thumbs=[].slice.call(viewer.querySelectorAll('[data-nd-photo-index]'));
 function show(i){index=(i+photos.length)%photos.length;main.src=photos[index].large;main.alt=photos[index].alt||'';if(counter)counter.textContent=(index+1)+' / '+photos.length;thumbs.forEach(function(b,n){b.classList.toggle('is-active',n===index);b.setAttribute('aria-pressed',n===index?'true':'false');});if(dialog&&!dialog.hidden){big.src=photos[index].full;big.alt=photos[index].alt||'';count.textContent=(index+1)+' / '+photos.length;}}
 thumbs.forEach(function(b){b.addEventListener('click',function(){show(Number(b.dataset.ndPhotoIndex));});});
 viewer.querySelectorAll('[data-nd-prev]').forEach(function(b){b.addEventListener('click',function(){show(index-1);});});
 viewer.querySelectorAll('[data-nd-next]').forEach(function(b){b.addEventListener('click',function(){show(index+1);});});
 var dialog=document.createElement('div');dialog.className='nd-photo-dialog';dialog.hidden=true;dialog.setAttribute('role','dialog');dialog.setAttribute('aria-modal','true');dialog.setAttribute('aria-label','Ảnh bất động sản');
 dialog.innerHTML='<button type="button" class="nd-lightbox-close" aria-label="Đóng">×</button><button type="button" class="nd-lightbox-prev" aria-label="Ảnh trước">‹</button><img alt=""><button type="button" class="nd-lightbox-next" aria-label="Ảnh tiếp theo">›</button><span class="nd-lightbox-count"></span>';
 document.body.appendChild(dialog);
 var big=dialog.querySelector('img'),count=dialog.querySelector('.nd-lightbox-count'),oldFocus=null;
 function close(){if(dialog.hidden)return;dialog.hidden=true;document.body.style.overflow='';if(oldFocus)oldFocus.focus();}
 function open(){oldFocus=document.activeElement;dialog.hidden=false;document.body.style.overflow='hidden';show(index);dialog.querySelector('.nd-lightbox-close').focus();}
 viewer.querySelectorAll('[data-nd-open-photo]').forEach(function(b){b.addEventListener('click',open);});
 dialog.querySelector('.nd-lightbox-close').addEventListener('click',close);
 dialog.querySelector('.nd-lightbox-prev').addEventListener('click',function(){show(index-1);});
 dialog.querySelector('.nd-lightbox-next').addEventListener('click',function(){show(index+1);});
 dialog.addEventListener('click',function(e){if(e.target===dialog)close();});
 document.addEventListener('keydown',function(e){if(dialog.hidden)return;if(e.key==='Escape')close();else if(e.key==='ArrowLeft')show(index-1);else if(e.key==='ArrowRight')show(index+1);else if(e.key==='Tab'){var focusables=[].slice.call(dialog.querySelectorAll('button'));var first=focusables[0],last=focusables[focusables.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}});
 var start=null;
 function touchStart(e){if(e.changedTouches.length)start={x:e.changedTouches[0].clientX,y:e.changedTouches[0].clientY};}
 function touchEnd(e){if(!start||!e.changedTouches.length)return;var dx=e.changedTouches[0].clientX-start.x,dy=e.changedTouches[0].clientY-start.y;if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.3)show(index+(dx<0?1:-1));start=null;}
 [viewer.querySelector('.nd-photo-stage'),dialog].forEach(function(el){el.addEventListener('touchstart',touchStart,{passive:true});el.addEventListener('touchend',touchEnd,{passive:true});});
}
document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('[data-nd-photo-viewer]').forEach(init);});
})();
