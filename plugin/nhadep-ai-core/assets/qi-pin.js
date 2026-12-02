/* NHADATVN Core 3.5.32 – Ghim vị trí miếng đất ngay trong thẻ kết quả Nhập tin nhanh. */
(function(){'use strict';
 var CFG=window.ndvnQiPin||{};var leafletP=null;
 function loadLeaflet(){
  if(window.L)return Promise.resolve(window.L);if(leafletP)return leafletP;
  leafletP=new Promise(function(ok,fail){
   var css=document.createElement('link');css.rel='stylesheet';css.href='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';document.head.appendChild(css);
   var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';s.onload=function(){ok(window.L)};s.onerror=fail;document.head.appendChild(s);
  });return leafletP;
 }
 function post(data){var f=new FormData();for(var k in data)f.append(k,data[k]);return fetch(CFG.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()});}
 function center(box){
  var lat=parseFloat(box.dataset.lat),lng=parseFloat(box.dataset.lng);
  if(isFinite(lat)&&isFinite(lng))return Promise.resolve({lat:lat,lng:lng,zoom:18,pinned:true});
  var near=box.dataset.nearLat?{lat:parseFloat(box.dataset.nearLat),lng:parseFloat(box.dataset.nearLng),zoom:+box.dataset.nearZoom||15}:null;
  if(+box.dataset.province)return post({action:'ndvn_property_geocode',nonce:box.dataset.gnonce,province:box.dataset.province,ward:box.dataset.ward||0,mode:'area'})
   .then(function(r){return r&&r.success?{lat:r.data.lat,lng:r.data.lng,zoom:box.dataset.ward>0?15:11}:(near||{lat:16.2,lng:106.5,zoom:5});}).catch(function(){return near||{lat:16.2,lng:106.5,zoom:5};});
  return Promise.resolve({lat:16.2,lng:106.5,zoom:5});
 }
 function open(box){
  if(box.querySelector('.ndvn-qi-map'))return;
  var wrap=document.createElement('div');wrap.className='ndvn-qi-mapwrap';
  wrap.innerHTML='<div class="ndvn-qi-maplink"><input type="text" inputmode="url" placeholder="Dán link Google Maps hoặc tọa độ rồi bấm Định vị"><button type="button" class="ndvn-act">Định vị</button></div><div class="ndvn-qi-map" role="application" aria-label="Bản đồ ghim vị trí"></div><p class="ndvn-qi-maphint">Chạm vào đúng miếng đất để đặt ghim (có thể kéo ghim). Cần nhìn ranh đất: bấm “Xem vệ tinh trên Google Maps”, đối chiếu rồi ghim lại tại đây.</p><div class="ndvn-qi-mapbar"><button type="button" class="ndvn-app-primary ndvn-qi-save" disabled>Lưu vị trí</button><a class="ndvn-act ndvn-qi-gmaps" target="_blank" rel="noopener" href="#">Xem vệ tinh trên Google Maps</a><span class="ndvn-qi-mapmsg" aria-live="polite"></span></div>';
  box.appendChild(wrap);
  var msg=wrap.querySelector('.ndvn-qi-mapmsg'),save=wrap.querySelector('.ndvn-qi-save');msg.textContent='Đang tải bản đồ…';
  Promise.all([loadLeaflet(),center(box)]).then(function(res){
   var L=res[0],c=res[1];msg.textContent='';
   var map=L.map(wrap.querySelector('.ndvn-qi-map'),{tap:true}).setView([c.lat,c.lng],c.zoom);
   var street=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
   var gm=wrap.querySelector('.ndvn-qi-gmaps');function syncG(){var p=marker?marker.getLatLng():map.getCenter();gm.href='https://www.google.com/maps/@?api=1&map_action=map&basemap=satellite&zoom=19&center='+p.lat.toFixed(6)+','+p.lng.toFixed(6);}
   map.on('moveend',syncG);
   var marker=null;
   function place(ll){if(marker)marker.setLatLng(ll);else{marker=L.marker(ll,{draggable:true}).addTo(map);marker.on('dragend',function(){save.disabled=false;msg.textContent='';syncG();});}save.disabled=false;msg.textContent='';syncG();}
   if(c.pinned)place([c.lat,c.lng]),save.disabled=true;
   syncG();
   map.on('click',function(e){place(e.latlng);});
   var li=wrap.querySelector('.ndvn-qi-maplink input'),lb=wrap.querySelector('.ndvn-qi-maplink button');
   function locate(){var v=li.value.trim();if(!v)return;lb.disabled=true;msg.textContent='Đang định vị…';
    post({action:'ndvn_resolve_map',nonce:CFG.bq,link:v}).then(function(r){if(r&&r.success){place([r.data.lat,r.data.lng]);map.setView([r.data.lat,r.data.lng],18);msg.textContent='Đã đặt ghim theo link. Bấm Lưu vị trí.';}else msg.textContent=(r&&r.data&&r.data.message)||'Không đọc được link.';}).catch(function(){msg.textContent='Mất kết nối, thử lại.';}).then(function(){lb.disabled=false;});}
   lb.addEventListener('click',locate);li.addEventListener('paste',function(){setTimeout(locate,30);});
   save.addEventListener('click',function(){if(!marker)return;var ll=marker.getLatLng();save.disabled=true;msg.textContent='Đang lưu…';
    post({action:'ndvn_qi_set_coords',id:box.dataset.id,nonce:box.dataset.nonce,lat:ll.lat.toFixed(6),lng:ll.lng.toFixed(6)}).then(function(r){
     if(r&&r.success){msg.textContent='✓ Đã lưu vị trí. Trang tin sẽ hiện đúng ghim này.';box.dataset.lat=r.data.lat;box.dataset.lng=r.data.lng;
      var dd=box.closest('.ndvn-qi-result').querySelectorAll('dl>div');dd.forEach(function(d){if(d.querySelector('dt').textContent==='Vị trí bản đồ'){d.classList.remove('is-missing');d.querySelector('dd').textContent='Ghim thủ công ('+(+r.data.lat).toFixed(5)+', '+(+r.data.lng).toFixed(5)+')';}});}
     else{msg.textContent='Chưa lưu được, thử lại.';save.disabled=false;}
    }).catch(function(){msg.textContent='Mất kết nối, thử lại.';save.disabled=false;});});
   setTimeout(function(){map.invalidateSize();},150);
  }).catch(function(){msg.textContent='Không tải được bản đồ. Kiểm tra mạng rồi thử lại.';});
 }
 /* Tải ảnh lên tin vừa nhập */
 document.addEventListener('change',function(e){var inp=e.target;if(!inp.closest||!inp.closest('.ndvn-qi-upload')||!inp.files.length)return;
  var box=inp.closest('.ndvn-qi-photos'),msg=box.querySelector('.ndvn-qi-photomsg'),thumbs=box.querySelector('.ndvn-qi-thumbs');
  var f=new FormData();f.append('action','ndvn_qi_upload');f.append('id',box.dataset.id);f.append('nonce',box.dataset.nonce);[].forEach.call(inp.files,function(x){f.append('photos[]',x);});
  msg.textContent='Đang tải '+inp.files.length+' ảnh…';
  fetch(CFG.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){
   if(!r||!r.success){msg.textContent=(r&&r.data&&r.data.message)||'Tải ảnh lỗi.';return;}
   r.data.added.forEach(function(a){if(a.thumb){var im=document.createElement('img');im.src=a.thumb;im.width=56;im.height=56;thumbs.appendChild(im);}});
   msg.textContent='✓ '+r.data.total+' ảnh'+(r.data.errors?' · '+r.data.errors+' ảnh bị bỏ qua (sai định dạng hoặc > 10 MB)':'');
  }).catch(function(){msg.textContent='Mất kết nối, thử lại.';}).then(function(){inp.value='';});});
 document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.ndvn-qi-pin-open');if(b){e.preventDefault();open(b.closest('.ndvn-qi-pin'));b.remove();}});
})();
