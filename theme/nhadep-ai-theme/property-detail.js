(function(){'use strict';
function init(){
 var section=document.querySelector('.nd-description-section'),description=document.getElementById('nd-property-description');
 if(section&&description){var toggle=section.querySelector('.nd-description-toggle');
  if(toggle&&description.textContent.trim().length>350){section.classList.add('nd-description-collapsible');toggle.hidden=false;toggle.setAttribute('aria-expanded','false');
   toggle.addEventListener('click',function(){var expanded=description.classList.toggle('nd-description-expanded');toggle.setAttribute('aria-expanded',expanded?'true':'false');toggle.innerHTML=expanded?'Thu gọn <span aria-hidden="true">⌃</span>':'Xem thêm <span aria-hidden="true">⌄</span>';});
  }
 }
 document.querySelectorAll('[data-nd-schedule]').forEach(function(link){link.addEventListener('click',function(event){
  var target=document.getElementById('nd-contact-property');if(!target)return;event.preventDefault();
  var det=document.getElementById('nd-lead-details');if(det)det.open=true;
  var message=target.querySelector('textarea[name="nd_message"]');if(message&&!message.value.trim())message.value='Tôi muốn đặt lịch xem bất động sản này. Vui lòng liên hệ để thống nhất ngày giờ phù hợp.';
  target.scrollIntoView({behavior:'smooth',block:'start'});
  var focus=target.querySelector('input[name="nd_name"]');if(focus)window.setTimeout(function(){focus.focus({preventScroll:true});},450);
 });});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
