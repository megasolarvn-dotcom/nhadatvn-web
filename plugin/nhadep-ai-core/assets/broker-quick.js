/* NHADATVN Core 3.5.33 – Tạo tin nhanh cho môi giới + định vị bằng link Google Maps. */
(function(){'use strict';
 var C=window.ndvnBQ||{};
 function post(data){var f=new FormData();f.append('nonce',C.nonce);for(var k in data)f.append(k,data[k]);return fetch(C.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json().catch(function(){return {success:false};});});}
 function inVN(a,b){return a>=7.5&&a<=23.5&&b>=102&&b<=117.5;}
 function parseCoords(s){
  s=decodeURIComponent(String(s||''));
  var res=[/!3d(-?\d{1,2}\.\d{3,})!4d(-?\d{1,3}\.\d{3,})/,/@(-?\d{1,2}\.\d{3,}),\s*(-?\d{1,3}\.\d{3,})/,/[?&](?:q|query|ll|center|destination|daddr)=(-?\d{1,2}\.\d{3,}),\s*(-?\d{1,3}\.\d{3,})/i,/(?:^|[^\d.])(-?\d{1,2}\.\d{4,})\s*[,;]\s*(-?\d{1,3}\.\d{4,})(?![\d.])/];
  for(var i=0;i<res.length;i++){var m=s.match(res[i]);if(m){var a=parseFloat(m[1]),b=parseFloat(m[2]);if(inVN(a,b))return {lat:a,lng:b};}}
  return null;
 }
 function resolve(link){var c=parseCoords(link);if(c)return Promise.resolve(c);if(!/https?:\/\//.test(link))return Promise.reject(new Error('Không nhận ra tọa độ. Dán link Google Maps hoặc dạng 10.4876, 107.2125.'));
  return post({action:'ndvn_resolve_map',link:link}).then(function(r){if(r&&r.success)return r.data;throw new Error(r&&r.data&&r.data.message||'Không đọc được vị trí từ link.');});}
 function setField(form,name,value){
  var el=form.querySelector('[name="'+name+'"]');if(!el||value===undefined||value===null||value==='')return false;
  if(el.tagName==='SELECT'){if(![].some.call(el.options,function(o){return o.value===String(value);}))return false;}
  el.value=String(value);el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));return true;
 }
 function setCoords(scope,c){var la=scope.querySelector('[name="nd_lat"]'),ln=scope.querySelector('[name="nd_lng"]');if(!la||!ln)return false;
  la.value=(+c.lat).toFixed(6);ln.value=(+c.lng).toFixed(6);la.dispatchEvent(new Event('change',{bubbles:true}));ln.dispatchEvent(new Event('change',{bubbles:true}));return true;}

 /* ---------- Ô "Dán link Google Maps" trong khung chọn vị trí ---------- */
 document.querySelectorAll('[data-map-link-box]').forEach(function(box){
  var input=box.querySelector('[data-map-link]'),btn=box.querySelector('[data-map-link-apply]'),msg=box.querySelector('[data-map-link-msg]'),picker=box.closest('[data-nd-map-picker]')||document;
  function go(){var v=input.value.trim();if(!v)return;btn.disabled=true;msg.dataset.state='';msg.textContent='Đang định vị…';
   resolve(v).then(function(c){setCoords(picker,c);msg.dataset.state='ok';msg.textContent='✓ Đã đặt ghim tại '+(+c.lat).toFixed(5)+', '+(+c.lng).toFixed(5)+'. Có thể kéo ghim để chỉnh.';})
   .catch(function(e){msg.dataset.state='error';msg.textContent=e.message;}).then(function(){btn.disabled=false;});}
  btn.addEventListener('click',go);input.addEventListener('paste',function(){setTimeout(go,30);});
  input.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();go();}});
 });

 /* ---------- Khung Tạo tin nhanh ---------- */
 var panel=document.querySelector('.ndvn-bq');if(!panel)return;
 var form=document.querySelector('form[data-nd-wizard]');if(!form){panel.hidden=true;return;}
 var text=panel.querySelector('[data-bq-text]'),map=panel.querySelector('[data-bq-map]'),go=panel.querySelector('[data-bq-go]'),out=panel.querySelector('[data-bq-result]');
 // Ảnh: ô chọn riêng của khung, chuyển sang ô ảnh của bước 4 (Safari không cho bấm ô ẩn).
 var wizardFiles=form.querySelector('input[type=file][name="nd_images[]"]'),photoBtn=panel.querySelector('[data-bq-photo]'),count=panel.querySelector('[data-bq-photo-count]');
 // iPhone: the picker must be opened by tapping a real <label>-wrapped input with "multiple" (a JS .click() on a hidden input often allows only 1 photo).
 var own=panel.querySelector('[data-bq-own]');if(!own){own=document.createElement('input');own.type='file';own.accept='image/*';own.multiple=true;own.className='ndvn-bq-file';panel.appendChild(own);photoBtn.addEventListener('click',function(){own.click();});}
 own.addEventListener('change',function(){if(!own.files.length||own.disabled)return;
  if(wizardFiles&&window.DataTransfer){var max=parseInt(wizardFiles.getAttribute('data-max')||'15',10),seen={},list=[];
   [].slice.call(wizardFiles.files||[]).concat([].slice.call(own.files)).forEach(function(f){var k=(f.__ndOrig||f.name)+'|'+(f.__ndOrigSize||f.size);if(!seen[k]&&list.length<max){seen[k]=1;list.push(f);}});
   if(window.ndvnSetPhotos)window.ndvnSetPhotos(wizardFiles,list);else{var dt=new DataTransfer();list.forEach(function(f){dt.items.add(f);});wizardFiles.files=dt.files;wizardFiles.dispatchEvent(new Event('change',{bubbles:true}));}
   count.textContent=wizardFiles.files.length+' ảnh';}
  else count.textContent='Chọn ảnh ở bước 4';own.value='';});
 function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
 go.addEventListener('click',function(){
  var t=text.value.trim();if(/^https?:\/\/\S*(facebook\.com|fb\.com|fb\.watch)\S*$/i.test(t)){out.hidden=false;out.innerHTML='<p class="is-error">Facebook không cho đọc bài tự động từ link. Mở bài trên Facebook → bấm <b>…</b> → <b>Sao chép văn bản</b> (hoặc giữ ngón tay chọn hết nội dung → Sao chép), rồi dán vào đây. Ảnh: lưu ảnh về máy rồi bấm 📷.</p>';return;}if(t.length<15){out.hidden=false;out.innerHTML='<p class="is-error">Hãy dán nguyên văn nội dung tin (ít nhất 15 ký tự).</p>';return;}
  go.disabled=true;go.textContent='Đang phân tích…';
  post({action:'ndvn_qi_analyze',text:t,map:map.value.trim()}).then(function(r){
   if(!r||!r.success)throw new Error(r&&r.data&&r.data.message||'Chưa phân tích được, thử lại.');
   var f=r.data.fields,order=['nd_title','nd_description','nd_transaction','nd_type','nd_price_text','nd_area','nd_width','nd_length','nd_frontage','nd_road_width','nd_bedrooms','nd_bathrooms','nd_legal','nd_address','nd_residential_area','nd_floors','nd_house_state','nd_private_owner_name','nd_private_owner_phone','nd_private_owner_note'];
   order.forEach(function(k){setField(form,k,f[k]);});
   var ag=form.querySelector('[name="nd_agri_land"]');if(ag){ag.checked=f.nd_agri_land==='1';ag.dispatchEvent(new Event('change',{bubbles:true}));}
   var old=form.querySelector('[name="nd_address_old"]');if(!old){old=document.createElement('input');old.type='hidden';old.name='nd_address_old';form.appendChild(old);}old.value=f.nd_address_old||'';
   // Tỉnh trước, phường sau khi danh sách phường được lọc lại.
   if(setField(form,'nd_location',f.nd_location)&&f.nd_ward_term)setTimeout(function(){setField(form,'nd_ward_term',f.nd_ward_term);},120);
   if(f.nd_lat!==''&&f.nd_lng!=='')setCoords(form,{lat:f.nd_lat,lng:f.nd_lng});
   var rows='';Object.keys(r.data.summary).forEach(function(k){var v=r.data.summary[k];rows+='<div class="'+(v?'':'is-missing')+'"><dt>'+esc(k)+'</dt><dd>'+(v?esc(String(v)):'⚠ Chưa nhận ra – điền ở bước tương ứng')+'</dd></div>';});
   var ds=r.data.doubts||[],dh='';
   if(ds.length){dh='<div class="ndvn-bq-doubts"><b>⚠ Cần bạn kiểm tra lại ('+ds.length+')</b><ul>';ds.forEach(function(d,i){dh+='<li><span class="ndvn-bq-dfield">'+esc(d.field)+'</span> '+esc(d.msg);
     if(d.options&&d.options.length){dh+='<div class="ndvn-bq-dopts">';d.options.forEach(function(o){dh+='<button type="button" class="ndvn-bq-dopt'+(o.chosen?' is-on':'')+'" data-p="'+o.province+'" data-w="'+o.ward+'">'+(o.chosen?'✓ ':'')+esc(o.label)+'</button>';});dh+='</div>';}
     dh+='</li>';});dh+='</ul></div>';}
   out.hidden=false;out.innerHTML='<p class="is-ok">✓ Đã điền sẵn form bên dưới. Kiểm tra từng bước, thêm ảnh rồi bấm Gửi tin.</p>'+dh+'<dl>'+rows+'</dl>';
   out.querySelectorAll('.ndvn-bq-dopt').forEach(function(b){b.addEventListener('click',function(){
    var box=b.parentNode;box.querySelectorAll('.ndvn-bq-dopt').forEach(function(x){x.classList.remove('is-on');x.textContent=x.textContent.replace(/^✓ /,'');});
    b.classList.add('is-on');b.textContent='✓ '+b.textContent;
    if(setField(form,'nd_location',b.getAttribute('data-p')))setTimeout(function(){setField(form,'nd_ward_term',b.getAttribute('data-w'));},150);
    out.querySelectorAll('dl>div').forEach(function(d){if(d.querySelector('dt').textContent==='Khu vực')d.querySelector('dd').textContent=b.textContent.replace(/^✓ /,'').replace(/ – trước là.*$/,'')+' (bạn đã chọn)';});
   });});
   if(!ds.length)form.scrollIntoView({behavior:'smooth',block:'start'});
  }).catch(function(e){out.hidden=false;out.innerHTML='<p class="is-error">'+esc(e.message)+'</p>';})
  .then(function(){go.disabled=false;go.textContent='Phân tích & điền form';});
 });
})();
