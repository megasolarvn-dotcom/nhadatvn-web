/* NHADATVN property discovery on the official Google Maps JavaScript API.
 * All property data comes from the existing read-only WordPress AJAX endpoint.
 */
(function(){
 'use strict';
 const host=document.getElementById('ndvn-property-map');
 const form=document.getElementById('ndvn-map-filters');
 if(!host||!form)return;
 const list=document.getElementById('ndvn-map-results');
 const status=document.getElementById('ndvn-map-count');
 const warning=document.getElementById('ndvn-map-tile-error');
 const province=form.querySelector('[data-ndvn-province]');
 const ward=form.querySelector('[data-ndvn-ward]');
 const config=window.NDVNMapConfig||{};
 const markers=new Map();
 let map=null,info=null,timer=null,pending=null,seq=0,initialLoading=false;
 const build=(tag,cls,value)=>{const el=document.createElement(tag);if(cls)el.className=cls;if(value!==undefined&&value!==null)el.textContent=value;return el;};
 const area=value=>Number(value)>0?Number(value).toLocaleString('vi-VN')+' m²':'';
 const showWarning=(message)=>{if(!warning)return;warning.textContent=message;warning.hidden=false;};
 const hideWarning=()=>{if(warning)warning.hidden=true;};
 function selectWard(){
   if(!province||!ward)return;
   const current=province.value;
   for(const option of ward.options){
    if(!option.value||option.value==='0'){option.hidden=false;option.disabled=false;continue;}
    const hidden=!current||option.dataset.parent!==current;
    option.hidden=hidden;option.disabled=hidden;
    if(hidden&&option.selected)ward.value='0';
   }
 }
 function makeRow(item,missing){
  const a=build('a','ndvn-map-result'+(missing?' is-unglocated':''));
  a.href=item.url;
  const pic=item.image?document.createElement('img'):build('div','ndvn-map-placeholder','⌂');
  if(item.image){pic.src=item.image;pic.alt='';pic.loading='lazy';}
  const body=build('span','ndvn-map-result-body');
  body.append(build('strong','',item.title||'Bất động sản'),build('span','ndvn-map-result-price',item.price||'Liên hệ'),build('small','',item.location||'Vị trí chưa cập nhật'));
  if(area(item.area))body.append(build('small','',area(item.area)));
  a.append(pic,body);
  if(!missing){
   a.addEventListener('mouseenter',()=>{const mark=markers.get(Number(item.id));if(mark&&map&&info){info.setContent(makePopup(item));info.open({map,anchor:mark});}});
  }
  return a;
 }
 function makePopup(item){
  const wrap=build('div','ndvn-marker-popup');
  wrap.append(build('strong','',item.title||'Bất động sản'));
  wrap.append(build('div','',(item.price||'Liên hệ')+(area(item.area)?' · '+area(item.area):'')));
  const link=build('a','ndvn-popup-link','Xem tin');link.href=item.url;wrap.append(link);
  return wrap; // Use DOM nodes rather than injecting unsanitized strings as HTML.
 }
 function clearMarkers(){for(const marker of markers.values()){if(typeof marker.setMap==='function')marker.setMap(null);else marker.map=null;}markers.clear();if(info)info.close();}
 function render(items,unlocated,truncated){
  clearMarkers();list.replaceChildren();
  status.textContent=items.length+' tin có ghim trong vùng bản đồ'+(truncated?' (phóng to để thấy thêm)':'');
  for(const item of items){
   const lat=Number(item.lat),lng=Number(item.lng);
   if(!Number.isFinite(lat)||!Number.isFinite(lng))continue;
   if(map){
    // Standard marker remains supported without a paid map ID; if a map ID is configured use AdvancedMarkerElement.
    let marker;
    if(config.mapId&&google.maps.marker&&google.maps.marker.AdvancedMarkerElement){
      marker=new google.maps.marker.AdvancedMarkerElement({map,position:{lat,lng},title:item.title||'Bất động sản'});
      marker.addListener('gmp-click',()=>{info.setContent(makePopup(item));info.open({map,anchor:marker});});
      marker.addListener('click',()=>{info.setContent(makePopup(item));info.open({map,anchor:marker});});
    }else{
      marker=new google.maps.Marker({map,position:{lat,lng},title:item.title||'Bất động sản'});
      marker.addListener('click',()=>{info.setContent(makePopup(item));info.open({map,anchor:marker});});
    }
    markers.set(Number(item.id),marker);
   }
   list.append(makeRow(item,false));
  }
  if(unlocated.length){
   list.append(build('div','ndvn-map-unglocated-head',unlocated.length+' tin công khai chưa có tọa độ (không thể gắn ghim)'));
   for(const item of unlocated)list.append(makeRow(item,true));
  }
  if(!items.length&&!unlocated.length)list.append(build('div','ndvn-empty','Chưa tìm thấy tin theo bộ lọc. Hãy thử thay đổi khu vực hoặc khoảng giá.'));
  else if(!items.length)list.prepend(build('div','ndvn-map-empty-guide','Có tin đăng nhưng người đăng chưa xác nhận tọa độ. Các tin này được hiển thị bên dưới.'));
 }
 async function update(initial){
  if(timer){clearTimeout(timer);timer=null;}
  const token=++seq;
  if(pending)pending.abort();
  const controller=new AbortController();pending=controller;
  initialLoading=!!initial;
  status.textContent=initial?'Đang tìm vị trí các tin hiện có...':'Đang tìm tin trong vùng bản đồ...';
  const params=new URLSearchParams(new FormData(form));
  params.set('action','ndvn_map_results');
  if(initial||!map)params.set('initial','1');
  else {
   const bounds=map.getBounds();
   if(!bounds){params.set('initial','1');}
   else{
    const sw=bounds.getSouthWest(),ne=bounds.getNorthEast();
    params.set('south',String(Math.max(-90,sw.lat())));
    params.set('north',String(Math.min(90,ne.lat())));
    params.set('west',String(Math.max(-180,sw.lng())));
    params.set('east',String(Math.min(180,ne.lng())));
   }
  }
  try{
   const res=await fetch(config.ajax+'?'+params.toString(),{credentials:'same-origin',signal:controller.signal,headers:{Accept:'application/json'}});
   if(!res.ok)throw new Error('HTTP '+res.status);
   const payload=await res.json();
   if(!payload||!payload.success||!payload.data)throw new Error('Invalid response');
   if(token!==seq)return;
   const items=Array.isArray(payload.data.items)?payload.data.items:[];
   const unlocated=Array.isArray(payload.data.unlocated)?payload.data.unlocated:[];
   render(items,unlocated,!!payload.data.truncated);
   if(initial&&map&&items.length){
    const points=items.map(item=>({lat:Number(item.lat),lng:Number(item.lng)})).filter(p=>Number.isFinite(p.lat)&&Number.isFinite(p.lng));
    if(points.length===1){map.setCenter(points[0]);map.setZoom(13);}
    else if(points.length){const bounds=new google.maps.LatLngBounds();points.forEach(p=>bounds.extend(p));map.fitBounds(bounds,45);}
   }
  }catch(err){
   if(err.name==='AbortError')return;
   if(token===seq){status.textContent='Không tải được dữ liệu bất động sản';list.replaceChildren(build('div','ndvn-alert','Không đọc được danh sách tin. Kiểm tra kết nối hoặc AJAX WordPress.'));}
  }finally{if(token===seq){pending=null;initialLoading=false;}}
 }
 function schedule(){if(initialLoading)return;if(timer)clearTimeout(timer);timer=setTimeout(()=>update(false),400);}
 selectWard();
 if(province)province.addEventListener('change',()=>{if(ward)ward.value='0';selectWard();update(true);});
 if(ward)ward.addEventListener('change',()=>update(true));
 form.addEventListener('submit',e=>{e.preventDefault();update(true);});
 const locate=document.getElementById('ndvn-map-locate');
 if(locate)locate.addEventListener('click',()=>{
  if(!navigator.geolocation){alert('Thiết bị không hỗ trợ định vị.');return;}
  locate.disabled=true;
  navigator.geolocation.getCurrentPosition(pos=>{locate.disabled=false;if(map){map.setCenter({lat:pos.coords.latitude,lng:pos.coords.longitude});map.setZoom(13);}else alert('Bản đồ chưa tải được.');},()=>{locate.disabled=false;alert('Không lấy được vị trí. Hãy kiểm tra quyền truy cập vị trí của trình duyệt.');},{enableHighAccuracy:false,timeout:9000});
 });
 window.gm_authFailure=()=>{showWarning('Google Maps chưa xác thực được API key hoặc tài khoản thanh toán. Kiểm tra Cài đặt → Bản đồ NHADATVN và Google Cloud Console. Danh sách nhà đất bên dưới vẫn dùng được.');};
 try{
  if(!window.google||!google.maps||!google.maps.Map)throw new Error('Google Maps API chưa tải');
  const options={center:{lat:13.7,lng:108.1},zoom:5,scrollwheel:false,gestureHandling:'cooperative',mapTypeControl:true,streetViewControl:false,fullscreenControl:true};
  if(config.mapId)options.mapId=config.mapId;
  map=new google.maps.Map(host,options);
  info=new google.maps.InfoWindow();
  google.maps.event.addListener(map,'idle',schedule);
  hideWarning();
 }catch(e){showWarning('Không tải được nền Google Maps. Vui lòng kiểm tra API key, Billing và giới hạn tên miền. Danh sách nhà đất bên dưới vẫn sử dụng được.');}
 update(true);
})();
