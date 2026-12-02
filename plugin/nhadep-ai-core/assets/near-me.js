(function(){
 var root=document.querySelector('[data-ndnm]');if(!root||!window.L||!window.ndvnNear)return;var C=window.ndvnNear;
 var $=function(s){return root.querySelector(s);},st=$('[data-status]'),list=$('[data-list]'),mk=$('[data-market]'),head=$('[data-head]');
 var S={lat:0,lng:0,r:5,tx:'sale',type:'',auto:true,acc:0};
 var map=L.map($('[data-map]'),{zoomControl:true,attributionControl:true}).setView([16.2,106.3],5);
 L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
 var me=null,circle=null,pins=L.layerGroup().addTo(map),req=0,lastItems=[];
 map.on('zoomend',function(){var dots=lastItems.length>10&&map.getZoom()<15;pins.eachLayer(function(m){var it=m._ndIt;if(!it)return;m.setIcon(dots?L.divIcon({className:'ndnm-dot',iconSize:[14,14]}):L.divIcon({className:'ndnm-pin',html:'<span>'+esc(it.p)+'</span>',iconSize:null}));});});
 function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
 function km(d){return d<1?Math.round(d*1000)+' m':(Math.round(d*10)/10).toString().replace('.',',')+' km';}
 function setOn(group,btn){[].forEach.call(group.querySelectorAll('button'),function(b){b.classList.toggle('is-on',b===btn);});}
 function setRadius(r){S.r=r;[].forEach.call($('[data-radius]').querySelectorAll('button'),function(b){b.classList.toggle('is-on',+b.dataset.r===r);});}
 function place(lat,lng,label){
  S.lat=lat;S.lng=lng;
  if(!me){me=L.circleMarker([lat,lng],{radius:9,color:'#fff',weight:3,fillColor:'#1a73e8',fillOpacity:1}).addTo(map);}else me.setLatLng([lat,lng]);
  me.bindTooltip(label||'Vị trí đã chọn');
  try{sessionStorage.setItem('ndnm_pos',JSON.stringify([lat,lng]));}catch(e){}
  load();
 }
 function load(){
  if(!S.lat)return;var id=++req;st.innerHTML='<span class="ndnm-spin"></span> Đang tìm nhà đất quanh bạn…';
  var q='action=ndvn_near&lat='+S.lat+'&lng='+S.lng+'&r='+S.r+'&tx='+S.tx+'&type='+encodeURIComponent(S.type)+(S.auto?'&auto=1':'');
  fetch(C.ajax+'?'+q,{credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
   if(id!==req)return;if(!j||!j.success){st.textContent=(j&&j.data&&j.data.message)||'Không tải được dữ liệu.';return;}render(j.data);
  }).catch(function(){if(id===req)st.textContent='Mất kết nối, vui lòng thử lại.';});
 }
 function render(d){
  if(d.r!==S.r){setRadius(d.r);}
  if(circle)map.removeLayer(circle);circle=L.circle([S.lat,S.lng],{radius:d.r*1000,color:'#0ea5c6',weight:1.5,fillColor:'#0ea5c6',fillOpacity:.07}).addTo(map);
  map.fitBounds(circle.getBounds(),{padding:[10,10]});
  pins.clearLayers();
  var dots=d.items.length>10&&map.getZoom()<15;lastItems=d.items;
  d.items.forEach(function(it){L.marker([it.lat,it.lng],{icon:dots?L.divIcon({className:'ndnm-dot',iconSize:[14,14]}):L.divIcon({className:'ndnm-pin',html:'<span>'+esc(it.p)+'</span>',iconSize:null})}).bindPopup('<a href="'+esc(it.u)+'"><b>'+esc(it.t)+'</b></a><br>'+esc(it.p)+(it.a?' · '+esc(it.a):'')+' · cách '+km(it.d)).addTo(pins)._ndIt=it;});
  st.innerHTML=d.total?('Tìm thấy <b>'+d.total+'</b> tin trong bán kính <b>'+d.r+' km</b>'+(S.auto&&d.r>5?' (đã tự mở rộng vì quanh bạn còn ít tin)':'')+'.'):('Chưa có tin nào có vị trí trong bán kính '+d.r+' km. Hãy chọn bán kính lớn hơn hoặc <a href="'+esc(C.list)+'">xem tất cả tin</a>.');
  // Giá thị trường
  var h='';
  function table(rows,title,rent){if(!rows.length)return '';var s='<div class="ndnm-mk-block"><h3>'+title+'</h3><div class="ndnm-mk-rows">';
   rows.forEach(function(g){s+='<div class="ndnm-mk-row"><div class="ndnm-mk-name"><b>'+esc(g.name)+'</b><small>'+g.n+' tin · <i class="lv-'+(g.n>=8?'hi':g.n>=4?'md':'lo')+'">'+esc(g.level)+'</i></small></div><div class="ndnm-mk-val"><strong>'+esc(g.unit_t)+'</strong><small>Phổ biến: '+esc(g.range_t)+'</small><small>'+(rent?'Giá thuê':'Giá')+' trung vị '+esc(g.total_t)+' · DT '+esc(g.area_t)+'</small></div></div>';});
   return s+'</div></div>';}
  h+=table(d.sale,'Giá bán tham khảo / m²',false)+table(d.rent,'Giá thuê tham khảo',true);
  if(h){mk.innerHTML='<div class="ndnm-mk-head"><h2>Giá thị trường quanh bạn <span>bán kính '+d.r+' km</span></h2></div>'+h+'<p class="ndnm-note">Tính từ giá chào của các tin đang đăng trên NHADATVN.VN trong 18 tháng gần nhất (giá trung vị, đã loại số liệu bất thường). Đây là giá tham khảo, không phải giá giao dịch thực tế. <a href="'+esc(C.market)+'">Tra cứu giá theo tỉnh/phường →</a></p>';mk.hidden=false;}
  else{mk.innerHTML='<p class="ndnm-note">Chưa đủ tin có giá và diện tích trong bán kính '+d.r+' km để tính giá tham khảo. Thử bán kính lớn hơn.</p>';mk.hidden=false;}
  // Danh sách
  head.hidden=!d.items.length;head.innerHTML='<h2>Gần bạn nhất</h2><span>'+(d.total>d.items.length?'60 tin gần nhất':'')+'</span>';
  list.innerHTML=d.items.map(function(it){var dir='https://www.google.com/maps/dir/?api=1&destination='+it.lat+','+it.lng;
   return '<article class="ndnm-card"><a class="ndnm-thumb" href="'+esc(it.u)+'">'+(it.img?'<img loading="lazy" src="'+esc(it.img)+'" alt="">':'<span>⌂</span>')+'<em>'+km(it.d)+'</em></a><div class="ndnm-body"><a href="'+esc(it.u)+'" class="ndnm-title">'+esc(it.t)+'</a><div class="ndnm-meta"><b>'+esc(it.p)+'</b>'+(it.a?'<span>'+esc(it.a)+'</span>':'')+'<span>'+esc(it.ty)+'</span></div><a class="ndnm-dir" href="'+dir+'" target="_blank" rel="noopener">Chỉ đường</a></div></article>';}).join('');
 }
 function locate(){
  if(!navigator.geolocation){st.textContent='Thiết bị không hỗ trợ định vị. Hãy chạm vào bản đồ để chọn vị trí.';return;}
  var b=$('[data-locate]');b.disabled=true;st.innerHTML='<span class="ndnm-spin"></span> Đang lấy vị trí của bạn…';
  navigator.geolocation.getCurrentPosition(function(p){b.disabled=false;S.auto=true;place(p.coords.latitude,p.coords.longitude,'Bạn đang ở đây');},function(e){b.disabled=false;
   st.innerHTML=e&&e.code===1?'Bạn chưa cho phép truy cập vị trí. Mở cài đặt trình duyệt → Vị trí → Cho phép, hoặc <b>chạm vào bản đồ</b> để chọn vị trí.':'Không lấy được vị trí (tín hiệu yếu). Hãy thử lại hoặc chạm vào bản đồ để chọn vị trí.';},{enableHighAccuracy:true,timeout:12000,maximumAge:60000});
 }
 $('[data-locate]').addEventListener('click',locate);
 map.on('click',function(e){S.auto=true;place(e.latlng.lat,e.latlng.lng,'Vị trí đã chọn');});
 $('[data-tx]').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;setOn(this,b);S.tx=b.dataset.v;S.auto=true;load();});
 $('[data-radius]').addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;setRadius(+b.dataset.r);S.auto=false;load();});
 $('[data-type]').addEventListener('change',function(){S.type=this.value;S.auto=true;load();});
 // Mở lại trang: dùng vị trí lần trước trong phiên; hoặc tự định vị nếu đã từng cho phép.
 var saved=null;try{saved=JSON.parse(sessionStorage.getItem('ndnm_pos')||'null');}catch(e){}
 if(saved&&saved.length===2)place(saved[0],saved[1],'Vị trí đã chọn');
 else if(navigator.permissions&&navigator.permissions.query){navigator.permissions.query({name:'geolocation'}).then(function(p){if(p.state==='granted')locate();}).catch(function(){});}
 if(/[?&]locate=1/.test(location.search)&&!saved)locate();
})();
