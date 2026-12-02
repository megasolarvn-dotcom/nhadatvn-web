(function(){'use strict';
function init(form){
 var steps=[].slice.call(form.querySelectorAll('[data-step]')),dots=[].slice.call(form.querySelectorAll('[data-step-jump]'));
 var prev=form.querySelector('[data-wizard-prev]'),next=form.querySelector('[data-wizard-next]'),count=form.querySelector('[data-step-count]'),err=form.querySelector('[data-wizard-error]');
 var index=0,highest=0,submitting=false,watchdog=null;
 // Wizard validates all steps itself, including controls in hidden steps.
 form.noValidate=true;
 function error(msg,field){err.textContent=msg;err.hidden=false;if(field){field.focus();}err.scrollIntoView({behavior:'smooth',block:'nearest'});}
 function clear(){err.textContent='';err.hidden=true;}
 function stepFields(n){return [].slice.call(steps[n].querySelectorAll('input,select,textarea'));}
 function parsedPrice(raw,area){
  var v=String(raw||'').trim().toLocaleLowerCase('vi-VN').replace(/\s+/g,' ');
  if(!v||v.length>90)return null;
  v=v.replace(/^(\d+)\s*(tỷ|tỉ|ty|ti)\s*(\d{1,3})$/u,'$1,$3 tỷ'); // "3 tỷ 2" = 3,2 tỷ
  var perM2=/(?:\/|\btrên\s+|\bmỗi\s+|\bper\s*)\s*(?:1\s*)?(?:m²|m2|m\s*\^\s*2|mét\s*vuông)/iu.test(v);
  if(!perM2&&/(?:triệu|trieu|tỷ|tỉ)\s*(?:m²|m2)/iu.test(v))perM2=true;
  if(perM2)v=v.replace(/(?:\/|\btrên\s+|\bmỗi\s+|\bper\s*)\s*(?:1\s*)?(?:m²|m2|m\s*\^\s*2|mét\s*vuông)/giu,'');
  v=v.replace(/\s*(?:vnđ|vnd|đồng|₫|đ)\s*$/iu,'').replace(/\s*\/\s*(?:tháng|thang|năm|nam)\s*$/iu,'').trim();
  if(!v)return null;
  var factors={'tỷ':[1e9,3],'tỉ':[1e9,3],ty:[1e9,3],ti:[1e9,3],'triệu':[1e6,2],trieu:[1e6,2],tr:[1e6,2],'nghìn':[1e3,1],'ngàn':[1e3,1],nghin:[1e3,1],ngan:[1e3,1],k:[1e3,1]};
  var unitRe=/([0-9]+(?:[.,][0-9]+)?)\s*(tỷ|tỉ|ty|ti|triệu|trieu|tr|nghìn|ngàn|nghin|ngan|k)(?=$|\s|[0-9])/giu;
  var parts=0,lastRank=4,total=0,invalid=false;
  var leftover=v.replace(unitRe,function(_,number,unit){
   var spec=factors[unit.toLocaleLowerCase('vi-VN')];
   if(!spec||spec[1]>=lastRank)invalid=true;
   else {lastRank=spec[1];total+=Number(number.replace(',','.'))*spec[0];parts++;}
   return '';
  });
  if(invalid)return null;
  if(parts){if(leftover.trim())return null;}
  else if(/^\d+$/.test(v))total=Number(v);
  else if(/^\d{1,3}([., ])\d{3}(?:\1\d{3})*$/.test(v))total=Number(v.replace(/[., ]/g,''));
  else return null;
  if(!Number.isFinite(total)||total<=0||total>1e14)return null;
  if(perM2){var a=Number(area);if(!Number.isFinite(a)||a<=0||total*a>1e14)return null;total*=a;}
  return Math.round(total);
 }
 function validate(n){clear();var fields=stepFields(n);for(var i=0;i<fields.length;i++){
  var f=fields[i];if(f.disabled||f.type==='file'||f.type==='hidden')continue;
  if(!f.checkValidity()){error(f.validationMessage||'Vui lòng kiểm tra trường bắt buộc.',f);return false;}
 }
 if(n===1){var price=form.querySelector('[name="nd_price_text"]'),areaField=form.querySelector('[name="nd_area"]');if(!price||parsedPrice(price.value,areaField?areaField.value:0)===null){error('Giá không hợp lệ. Thử: 1 tỷ 290 triệu, 1,29 tỷ, 950 triệu, 104 triệu/m² hoặc 1.290.000.000.',price);return false;}}
 if(n===2){var province=form.querySelector('[name="nd_location"]');if(!province||!province.value){error('Vui lòng chọn tỉnh hoặc thành phố.',province);return false;}}
 if(n===3){var files=form.querySelector('[name="nd_images[]"]');if(files&&files.disabled){error('Đang tối ưu ảnh, vui lòng chờ vài giây…',files);return false;}if(files&&files.files.length>15){error('Chỉ được chọn tối đa 15 ảnh.',files);return false;}if(files)for(var j=0;j<files.files.length;j++){var file=files.files[j];if(file.size>15*1024*1024||!['image/jpeg','image/png','image/webp'].includes(file.type)){error('Ảnh “'+file.name+'” chưa đọc được hoặc quá lớn. Hãy chọn ảnh JPG/PNG hoặc chụp lại.',files);return false;}}}
 return true;}
 function text(field){var f=form.querySelector('[name="'+field+'"]');if(!f)return '';if(f.tagName==='SELECT'){return f.selectedIndex>=0?f.options[f.selectedIndex].text:'';}return f.value.trim();}
 function review(){var wrap=form.querySelector('[data-nd-review]');wrap.replaceChildren();var items=[['Tiêu đề',text('nd_title')],['Nhu cầu',text('nd_transaction')],['Loại nhà đất',text('nd_type')],['Giá',text('nd_price_text')],['Hiển thị giá',text('nd_price_display')],['Diện tích',text('nd_area')?text('nd_area')+' m²':''],['Tỉnh/thành',text('nd_location')],['Phường/xã',text('nd_ward_term')],['Địa chỉ',text('nd_address')],['Mô tả',text('nd_description')],['Hình ảnh',(form.querySelector('[name="nd_images[]"]').files.length||0)+' ảnh']];
 items.forEach(function(pair){if(!pair[1]||/^Chọn (phường|tỉnh)/.test(pair[1]))return;var row=document.createElement('div'),label=document.createElement('strong'),val=document.createElement('span');label.textContent=pair[0];val.textContent=pair[1];row.append(label,val);wrap.append(row);});}
 function show(n){index=n;steps.forEach(function(s,i){s.hidden=i!==n;});dots.forEach(function(dot,i){dot.classList.toggle('is-current',i===n);dot.classList.toggle('is-complete',i<n);dot.setAttribute('aria-current',i===n?'step':'false');dot.disabled=i>highest;});prev.hidden=n===0;next.hidden=n===4;var sb=form.querySelector('[data-nd-submit]');if(sb)sb.hidden=n!==4;/* redesign-dang-tin: submit in sticky bar */next.textContent=n===3?'Xem lại →':'Tiếp tục →';form.style.setProperty('--nd-step',String(n));count.textContent='Bước '+(n+1)+'/5';clear();if(n===4)review();if(n===2)document.dispatchEvent(new Event('nd:map-visible'));}
 function toTop(){/* redesign-dang-tin: bring the new step header into view */var r=form.getBoundingClientRect();if(r.top<0)form.scrollIntoView({behavior:'smooth',block:'start'});}
 next.addEventListener('click',function(){if(!validate(index))return;highest=Math.max(highest,index+1);show(Math.min(index+1,4));toTop();});
 prev.addEventListener('click',function(){show(Math.max(index-1,0));toTop();});
 dots.forEach(function(dot,i){dot.addEventListener('click',function(){if(i<=highest){if(i>index&&!validate(index))return;show(i);}});});
 var priceField=form.querySelector('[name="nd_price_text"]'),areaField=form.querySelector('[name="nd_area"]');
 if(priceField){
  var priceNote=document.createElement('small');priceNote.className='nd-price-live-preview';
  priceNote.style.cssText='display:block;margin:6px 0 0;color:#08796e;font-weight:700;';
  priceNote.setAttribute('aria-live','polite');
  priceField.insertAdjacentElement('afterend',priceNote);
  function updatePriceNote(){var raw=priceField.value.trim();var total=parsedPrice(raw,areaField?areaField.value:0);priceNote.textContent=raw&&total!==null?'Giá đã nhận: '+new Intl.NumberFormat('vi-VN').format(total)+' đ':'';}
  priceField.addEventListener('input',updatePriceNote);
  if(areaField)areaField.addEventListener('input',updatePriceNote);
  updatePriceNote();
 }
 var photos=form.querySelector('[data-photo-preview]'),picker=form.querySelector('[name="nd_images[]"]');
 var photoOrder=form.querySelector('[data-photo-order]');
 function syncPhotoOrder(){if(photoOrder)photoOrder.value=[].slice.call(photos.querySelectorAll('[data-file-index]')).map(function(el){return el.dataset.fileIndex;}).join(',');}
 if(picker)picker.addEventListener('change',function(){photos.replaceChildren();[].slice.call(picker.files).forEach(function(file,i){var el=document.createElement('div');el.className='nd-wizard-photo';el.dataset.fileIndex=String(i);var img=document.createElement('img');img.alt=file.name;var url=URL.createObjectURL(file);img.src=url;img.onload=function(){URL.revokeObjectURL(url);};var name=document.createElement('small');name.textContent=file.name;var buttons=document.createElement('div');buttons.className='nd-photo-order-buttons';var rm=document.createElement('button');rm.type='button';rm.className='nd-photo-remove';rm.dataset.removePhoto=String(i);rm.textContent='×';rm.setAttribute('aria-label','Bỏ ảnh này');el.append(rm);['up','down'].forEach(function(dir){var b=document.createElement('button');b.type='button';b.dataset.movePhoto=dir;b.textContent=dir==='up'?'←':'→';b.setAttribute('aria-label',dir==='up'?'Đưa ảnh lên trước':'Đưa ảnh xuống sau');buttons.append(b);});el.append(img,name,buttons);photos.append(el);});syncPhotoOrder();});
 if(photos)photos.addEventListener('click',function(e){var rmb=e.target.closest('[data-remove-photo]');if(rmb&&picker){var keepOrder=[].slice.call(photos.querySelectorAll('[data-file-index]')).map(function(el){return +el.dataset.fileIndex;}).filter(function(n){return n!==+rmb.dataset.removePhoto;});var all=[].slice.call(picker.files);var list=keepOrder.map(function(n){return all[n];}).filter(Boolean);if(window.ndvnSetPhotos)window.ndvnSetPhotos(picker,list);else{var dt=new DataTransfer();list.forEach(function(f){dt.items.add(f);});picker.files=dt.files;picker.dispatchEvent(new Event('change'));}return;}var btn=e.target.closest('[data-move-photo]');if(!btn)return;var el=btn.closest('[data-file-index]');if(!el)return;if(btn.dataset.movePhoto==='up'&&el.previousElementSibling)photos.insertBefore(el,el.previousElementSibling);else if(btn.dataset.movePhoto==='down'&&el.nextElementSibling)photos.insertBefore(el.nextElementSibling,el);syncPhotoOrder();});
 form.addEventListener('submit',function(ev){
  ev.preventDefault();
  if(submitting)return;
  for(var i=0;i<4;i++){if(!validate(i)){show(i);validate(i);return;}}
  if(index!==4){show(4);return;}
  var btn=form.querySelector('[data-nd-submit]');
  var imageField=form.querySelector('[name="nd_images[]"]');
  if(imageField && imageField.files){
   var total=0;for(var j=0;j<imageField.files.length;j++)total+=imageField.files[j].size;
   if(total>60*1024*1024){show(3);error('Tổng ảnh vượt 60 MB. Vui lòng bớt ảnh.',imageField);return;}
  }
  submitting=true;btn.disabled=true;btn.textContent='Đang lưu tin và tải ảnh…';
  clear();err.hidden=false;err.classList.add('nd-wizard-progress-note');
  err.textContent='Đang gửi dữ liệu. Vui lòng không đóng trang hoặc bấm gửi nhiều lần.';
  // If a browser extension or upload/network problem prevents navigation, unlock the form.
  watchdog=window.setTimeout(function(){
   if(!submitting)return;
   submitting=false;btn.disabled=false;btn.textContent='Thử gửi lại';
   err.classList.remove('nd-wizard-progress-note');
   err.textContent='Chưa nhận được phản hồi từ máy chủ. Hãy mở “Tin của tôi” ở tab mới để kiểm tra tin đã lưu trước khi thử gửi lại. Nếu chưa có tin, thử giảm số ảnh rồi gửi lại.';
   err.hidden=false;
  },25000);
  // Native form submission skips browser validation of hidden wizard steps and avoids duplicate submit handlers.
  HTMLFormElement.prototype.submit.call(form);
 });
 window.addEventListener('pageshow',function(){if(watchdog)window.clearTimeout(watchdog);submitting=false;var b=form.querySelector('[data-nd-submit]');if(b){b.disabled=false;b.textContent='Đăng tin →';}});
 /* redesign-dang-tin: live preview card in the desktop aside (display only, no network) */
 var live=document.querySelector('[data-nd-live-preview]');
 if(live){
  var lt=live.querySelector('[data-live="nd_title"]'),lp=live.querySelector('[data-live="nd_price_text"]'),lm=live.querySelector('[data-live="meta"]'),thumb=live.querySelector('[data-live-thumb]');
  var paint=function(){var t=text('nd_title'),pr=text('nd_price_text'),a=text('nd_area'),loc=text('nd_location'),w=text('nd_ward_term');
   if(/^Chọn/.test(loc))loc='';if(/^Chọn/.test(w))w='';
   lt.textContent=t||'Tiêu đề tin của bạn';lp.textContent=pr||'Giá';
   lm.textContent=[a?a+' m²':'',[w,loc].filter(Boolean).join(', ')].filter(Boolean).join(' · ')||'Diện tích · Khu vực';
   live.classList.toggle('is-filled',!!(t||pr));};
  form.addEventListener('input',paint);form.addEventListener('change',paint);
  if(picker)picker.addEventListener('change',function(){var f=picker.files&&picker.files[0];thumb.replaceChildren();if(!f){var sp=document.createElement('span');sp.textContent='Ảnh đại diện';thumb.append(sp);return;}var im=document.createElement('img');im.alt='';var u=URL.createObjectURL(f);im.src=u;im.onload=function(){URL.revokeObjectURL(u);};thumb.append(im);});
  paint();
 }
 show(0);
}
function ready(){document.querySelectorAll('[data-nd-wizard]').forEach(init);}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',ready);else ready();
})();
