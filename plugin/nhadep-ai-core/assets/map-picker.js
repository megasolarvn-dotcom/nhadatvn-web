(function(){
 'use strict';
 function boot(){
  document.querySelectorAll('[data-nd-map-picker]').forEach(createPicker);
  document.querySelectorAll('[data-nd-static-map]').forEach(function(canvas){
   if(!window.L)return;
   var lat=Number(canvas.dataset.lat),lng=Number(canvas.dataset.lng);
   if(!Number.isFinite(lat)||!Number.isFinite(lng)||lat===0||lng===0)return;
   var map=window.L.map(canvas,{scrollWheelZoom:false}).setView([lat,lng],15);
   window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);
   window.L.marker([lat,lng]).addTo(map);
  });
 }
 function createPicker(block){
  var canvas=block.querySelector('[data-map-canvas]');
  var lat=block.querySelector('[name="nd_lat"]'),lng=block.querySelector('[name="nd_lng"]');
  var status=block.querySelector('[data-map-status]');
  if(!canvas||!lat||!lng||!status)return;
  var form=block.closest('form');
  var address=form&&form.querySelector('[name="nd_address"]');
  var province=form&&form.querySelector('[name="nd_location"]');
  var ward=form&&form.querySelector('[name="nd_ward_term"]');
  var findAddress=block.querySelector('[data-map-geocode]');
  var findArea=block.querySelector('[data-map-geocode-area]');
  var locate=block.querySelector('[data-map-locate]');
  var external=block.querySelector('[data-map-external]');
  var config=window.ndvnGeoPicker||{};
  var existing=lat.value!==''&&lng.value!==''&&Number.isFinite(Number(lat.value))&&Number.isFinite(Number(lng.value))&&!(Number(lat.value)===0&&Number(lng.value)===0);
  var center=existing?{lat:Number(lat.value),lng:Number(lng.value)}:{lat:10.82,lng:106.63};
  var map=null,pin=null,googleMode=Boolean(config.googleEnabled&&window.google&&google.maps);
  var manualRevision=0,actionToken=0,searching=false,locating=false,activeAbort=null;
  var mapReady=false;
  function notify(message,kind){status.textContent=message;status.dataset.state=kind||'info';}
  function validCoords(a,b){return Number.isFinite(a)&&Number.isFinite(b)&&a>=-90&&a<=90&&b>=-180&&b<=180&&!(a===0&&b===0);}
  function choose(ll,origin){
   if(!validCoords(ll.lat,ll.lng))return;
   lat.value=Number(ll.lat).toFixed(6);lng.value=Number(ll.lng).toFixed(6);
   if(origin==='manual')manualRevision++;
   if(googleMode){
    if(!pin){pin=new google.maps.Marker({map:map,position:ll,draggable:true,title:'Kéo để chỉnh vị trí bất động sản'});
     pin.addListener('dragend',function(e){choose({lat:e.latLng.lat(),lng:e.latLng.lng()},'manual');notify('Đã chỉnh ghim thủ công. Vị trí này sẽ được lưu cùng tin.','success');});
    }else pin.setPosition(ll);
   }else if(map){
    if(!pin){pin=window.L.marker([ll.lat,ll.lng],{draggable:true}).addTo(map);
     pin.on('dragend',function(){var p=pin.getLatLng();choose({lat:p.lat,lng:p.lng},'manual');notify('Đã chỉnh ghim thủ công. Vị trí này sẽ được lưu cùng tin.','success');});
    }else pin.setLatLng([ll.lat,ll.lng]);
   }
  }
  function focus(ll,zoom){
   if(googleMode){map.setCenter(ll);map.setZoom(zoom||16);}
   else if(map){map.setView([ll.lat,ll.lng],zoom||16);}
  }
  function makeMap(){
   if(googleMode){
    map=new google.maps.Map(canvas,{center:center,zoom:existing?16:10,mapTypeControl:true,streetViewControl:false,fullscreenControl:false,gestureHandling:'greedy'});
    map.addListener('click',function(e){if(!e.latLng)return;var p={lat:e.latLng.lat(),lng:e.latLng.lng()};choose(p,'manual');notify('Đã chọn ghim thủ công. Kéo ghim để chỉnh vị trí chính xác.','success');});
   }else if(window.L){
    map=window.L.map(canvas,{scrollWheelZoom:false,tap:false}).setView([center.lat,center.lng],existing?16:10);
    var tiles=window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap contributors'}).addTo(map);
    var failed=0;
    tiles.on('tileerror',function(){failed++;if(failed===3)notify('Nền bản đồ không tải được. Anh/chị vẫn có thể tìm địa chỉ, định vị thiết bị hoặc nhập tọa độ thủ công.','warning');});
    map.on('click',function(e){choose({lat:e.latlng.lat,lng:e.latlng.lng},'manual');notify('Đã chọn ghim thủ công. Kéo ghim nếu cần chính xác hơn.','success');});
   }else{
    notify('Không tải được bản đồ. Anh/chị vẫn có thể nhập vĩ độ, kinh độ thủ công hoặc tiếp tục đăng tin không có ghim.','warning');
    return;
   }
   mapReady=true;
   if(existing)choose(center,'existing');
   resizeMap();
  }
  function resizeMap(){if(!mapReady)return;if(googleMode){if(google.maps.event&&google.maps.event.trigger)google.maps.event.trigger(map,'resize');var p=pin&&pin.getPosition?pin.getPosition():center;map.setCenter(p);}else if(map){map.invalidateSize({pan:false});}}
  function updateGoogleLink(){
   if(!external)return;
   var selected=function(select){return select&&select.selectedIndex>0?select.options[select.selectedIndex].text:'';};
   var q=[address&&address.value.trim(),selected(ward),selected(province),'Việt Nam'].filter(Boolean).join(', ');
   external.href='https://www.google.com/maps/search/?api=1&query='+encodeURIComponent(q||'Việt Nam');
  }
  function invalidatePending(){if(searching){actionToken++;if(activeAbort)activeAbort.abort();buttonsBusy(false);notify('Đã thay đổi địa chỉ hoặc khu vực. Bấm Tìm để cập nhật ghim.','info');}}
  if(address)address.addEventListener('input',function(){updateGoogleLink();invalidatePending();});
  [province,ward].forEach(function(f){if(f)f.addEventListener('change',function(){updateGoogleLink();invalidatePending();});});
  updateGoogleLink();
  [lat,lng].forEach(function(input){input.addEventListener('change',function(){
   var a=Number(lat.value),b=Number(lng.value);
   if(lat.value!==''&&lng.value!==''&&validCoords(a,b)){
    actionToken++;choose({lat:a,lng:b},'manual');focus({lat:a,lng:b},16);notify('Đã đặt vị trí từ tọa độ nhập thủ công.','success');
   }else if(lat.value!==''||lng.value!=='')notify('Tọa độ chưa hợp lệ. Nhập đủ vĩ độ và kinh độ hoặc để trống cả hai ô.','warning');
  });});
  function buttonsBusy(busy){searching=busy;[findAddress,findArea].forEach(function(el){if(el)el.disabled=busy;});}
  function locationName(){return province&&province.value?province.options[province.selectedIndex].text:'';}
  function wardName(){return ward&&ward.value?ward.options[ward.selectedIndex].text:'';}
  function handleResult(point,token,revision,approx){
   if(token!==actionToken||revision!==manualRevision)return;
   var p={lat:Number(point.lat),lng:Number(point.lng)};
   if(!validCoords(p.lat,p.lng)){notify('Vị trí trả về không hợp lệ. Hãy kéo ghim thủ công.','warning');return;}
   choose(p,'geocode');focus(p,approx?14:16);
   notify(approx?'Đã tìm được vị trí gần đúng theo phường/xã. Đây không phải vị trí chính xác của nhà đất; hãy kéo ghim để xác nhận.':'Đã tìm được vị trí tham khảo. Hãy kiểm tra và kéo ghim đến đúng bất động sản trước khi lưu.','success');
  }
  function googleSearch(mode,token,revision){
   var q=mode==='address'?[address&&address.value.trim(),wardName(),locationName(),'Việt Nam']:[wardName(),locationName(),'Việt Nam'];
   var geocoder=new google.maps.Geocoder();
   geocoder.geocode({address:q.filter(Boolean).join(', '),componentRestrictions:{country:'VN'}},function(results,code){
    if(token!==actionToken)return;buttonsBusy(false);
    if(revision!==manualRevision)return;
    if(code!=='OK'||!results||!results.length){notify('Không tìm được vị trí. Hãy tìm theo phường/xã hoặc kéo ghim.','warning');return;}
    var p=results[0].geometry.location;
    handleResult({lat:p.lat(),lng:p.lng()},token,revision,mode==='area');
   });
  }
  function nominatimSearch(mode,token,revision){
   var body=new URLSearchParams({action:'ndvn_property_geocode',nonce:config.nonce||'',province:province.value,ward:ward&&ward.value||'',address:address&&address.value||'',mode:mode});
   var controller=window.AbortController?new AbortController():null;activeAbort=controller;
   var timeout=controller?setTimeout(function(){controller.abort();},15500):null;
   fetch(config.ajaxUrl||'/wp-admin/admin-ajax.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:body.toString(),signal:controller?controller.signal:undefined})
   .then(function(r){return r.json().then(function(data){return {http:r.status,data:data};});})
   .then(function(result){
    if(token!==actionToken||revision!==manualRevision)return;
    if(!result.data||!result.data.success){notify(result.data&&result.data.data&&result.data.data.message||'Chưa tìm được địa chỉ. Vui lòng thử lại sau.', 'warning');return;}
    handleResult(result.data.data,token,revision,mode==='area');
   }).catch(function(error){if(token!==actionToken)return;notify(error.name==='AbortError'?'Tìm địa chỉ quá thời gian. Hãy thử lại hoặc chọn ghim thủ công.':'Không kết nối được dịch vụ tìm địa chỉ. Hãy thử lại hoặc nhập tọa độ thủ công.','warning');})
   .finally(function(){if(timeout)clearTimeout(timeout);if(activeAbort===controller)activeAbort=null;if(token===actionToken)buttonsBusy(false);});
  }
  function search(mode){
   if(searching)return;
   if(!province||!province.value){notify('Vui lòng chọn tỉnh/thành phố trước khi tìm vị trí.','warning');return;}
   if(mode==='address'&&(!address||address.value.trim().length<3)){notify('Nhập tên đường/địa chỉ, hoặc bấm Tìm theo phường/xã.','warning');return;}
   var token=++actionToken,revision=manualRevision;
   buttonsBusy(true);notify(mode==='area'?'Đang tìm khu vực gần đúng…':'Đang tìm địa chỉ…','info');
   if(googleMode)googleSearch(mode,token,revision);else nominatimSearch(mode,token,revision);
  }
  if(findAddress)findAddress.addEventListener('click',function(){search('address');});
  if(findArea)findArea.addEventListener('click',function(){search('area');});
  if(locate)locate.addEventListener('click',function(){
   if(locating)return;
   if(!window.isSecureContext){notify('Định vị chỉ hoạt động trên HTTPS. Hãy mở website qua https://nhadatvn.vn.','warning');return;}
   if(!navigator.geolocation){notify('Trình duyệt không hỗ trợ định vị. Hãy nhập địa chỉ hoặc chọn ghim thủ công.','warning');return;}
   locating=true;locate.disabled=true;var token=++actionToken,revision=manualRevision;
   notify('Đang lấy vị trí điện thoại. Vui lòng cấp quyền vị trí nếu trình duyệt yêu cầu…','info');
   var retried=false;
   function done(){locating=false;locate.disabled=false;}
   function fail(err){
    if(token!==actionToken){done();return;}
    if(err&&err.code===1){done();notify('Quyền vị trí đang bị từ chối. Hãy cho phép Vị trí trong cài đặt website của trình duyệt và bật Vị trí trên điện thoại.','warning');return;}
    if(!retried){retried=true;notify('Đang thử lại bằng GPS chính xác hơn…','info');navigator.geolocation.getCurrentPosition(ok,fail,{enableHighAccuracy:true,maximumAge:0,timeout:22000});return;}
    done();notify(err&&err.code===3?'Định vị quá thời gian. Hãy bật GPS, đứng nơi thoáng và thử lại, hoặc kéo ghim.':'Chưa thể lấy vị trí thiết bị. Anh/chị có thể tìm địa chỉ hoặc đặt ghim thủ công.','warning');
   }
   var coarsePosition=null;
   function applyPosition(pos,isCoarse){
    done();if(token!==actionToken||revision!==manualRevision)return;
    var p={lat:pos.coords.latitude,lng:pos.coords.longitude};
    if(!validCoords(p.lat,p.lng)){notify('Thiết bị trả về tọa độ không hợp lệ.','warning');return;}
    choose(p,'device');focus(p,17);
    var accuracy=Number(pos.coords.accuracy);
    notify('Đã lấy vị trí thiết bị'+(Number.isFinite(accuracy)?' (sai số khoảng '+Math.round(accuracy)+' m)':'')+'. '+(isCoarse?'Vị trí có thể chưa chính xác; hãy kéo ghim để chỉnh.':'Nếu nhà đất không ở đây, hãy kéo ghim đến đúng vị trí.'),isCoarse?'warning':'success');
   }
   function ok(pos){
    if(token!==actionToken||revision!==manualRevision){done();return;}
    var accuracy=Number(pos.coords.accuracy);
    if(!retried&&Number.isFinite(accuracy)&&accuracy>250){
     retried=true;coarsePosition=pos;
     notify('Thiết bị mới xác định vị trí gần đúng (sai số '+Math.round(accuracy)+' m). Đang thử GPS chính xác hơn…','info');
     navigator.geolocation.getCurrentPosition(ok,fail,{enableHighAccuracy:true,maximumAge:0,timeout:22000});
     return;
    }
    applyPosition(pos,Number.isFinite(accuracy)&&accuracy>250);
   }
   var originalFail=fail;
   fail=function(err){
    if(coarsePosition&&retried&&(!err||err.code!==1)){
     applyPosition(coarsePosition,true);
     return;
    }
    originalFail(err);
   };
   navigator.geolocation.getCurrentPosition(ok,fail,{enableHighAccuracy:false,maximumAge:30000,timeout:11000});
  });
  makeMap();
  document.addEventListener('nd:map-visible',function(){setTimeout(resizeMap,60);setTimeout(resizeMap,400);});
  window.addEventListener('resize',function(){setTimeout(resizeMap,100);});
  if(window.ResizeObserver){var observer=new ResizeObserver(function(){resizeMap();});observer.observe(canvas);}
  setTimeout(resizeMap,200);
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',boot);else boot();
})();
