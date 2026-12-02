(function(){
  'use strict';
  const host=document.getElementById('ndvn-property-map');
  const filter=document.getElementById('ndvn-map-filters');
  if(!host||!filter)return;
  const list=document.getElementById('ndvn-map-results');
  const status=document.getElementById('ndvn-map-count');
  const province=filter.querySelector('[data-ndvn-province]');
  const ward=filter.querySelector('[data-ndvn-ward]');
  const tileWarning=document.getElementById('ndvn-map-tile-error');
  const config=window.NDVNMapConfig||{};
  if(typeof window.L==='undefined'){
    status.textContent='Không tải được thư viện bản đồ';
    list.textContent='Vui lòng kiểm tra kết nối hoặc cấu hình bộ nhớ đệm. Không thể tải Leaflet.';
    return;
  }
  const map=L.map(host,{scrollWheelZoom:false}).setView([13.7,108.1],5);
  const tileLayer=L.tileLayer(config.tile||'https://tile.openstreetmap.org/{z}/{x}/{y}.png',{
    maxZoom:19,attribution:config.attribution||'© OpenStreetMap contributors'
  }).addTo(map);
  let tileErrors=0;
  tileLayer.on('tileerror',()=>{
    tileErrors++;
    if(tileErrors>=3&&tileWarning)tileWarning.hidden=false;
  });
  tileLayer.on('tileload',()=>{tileErrors=0;if(tileWarning)tileWarning.hidden=true;});
  const group=L.layerGroup().addTo(map);
  const markers=new Map();
  let pending=null,timer=null,seq=0,initialLoading=false;
  const build=(tag,cls,value)=>{
    const el=document.createElement(tag);
    if(cls)el.className=cls;
    if(value!==undefined&&value!==null)el.textContent=value;
    return el;
  };
  const area=v=>Number(v)>0?`${Number(v).toLocaleString('vi-VN')} m²`:'';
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
  selectWard();
  if(province)province.addEventListener('change',()=>{if(ward)ward.value='0';selectWard();update(true);});
  if(ward)ward.addEventListener('change',()=>update(true));
  function row(item,missing){
    const a=build('a','ndvn-map-result'+(missing?' is-unglocated':''));a.href=item.url;
    let picture;
    if(item.image){picture=document.createElement('img');picture.src=item.image;picture.alt='';picture.loading='lazy';}
    else picture=build('div','ndvn-map-placeholder','⌂');
    const body=build('span','ndvn-map-result-body');
    body.append(build('strong','',item.title||'Bất động sản'),build('span','ndvn-map-result-price',item.price||'Liên hệ'),build('small','',item.location||'Vị trí chưa cập nhật'));
    if(area(item.area))body.append(build('small','',area(item.area)));
    a.append(picture,body);
    if(!missing)a.addEventListener('mouseenter',()=>{const marker=markers.get(Number(item.id));if(marker)marker.openPopup();});
    return a;
  }
  function render(items,unlocated,truncated){
    group.clearLayers();markers.clear();list.replaceChildren();
    status.textContent=`${items.length} tin có ghim trong vùng bản đồ${truncated?' (phóng to để thấy thêm)':''}`;
    for(const item of items){
      const lat=Number(item.lat),lng=Number(item.lng);
      if(!Number.isFinite(lat)||!Number.isFinite(lng))continue;
      const marker=L.marker([lat,lng]).addTo(group);
      const popup=build('div','ndvn-marker-popup');
      popup.append(build('strong','',item.title||''),build('div','',(item.price||'Liên hệ')+' · '+area(item.area)));
      const link=build('a','ndvn-popup-link','Xem tin');link.href=item.url;popup.append(link);
      marker.bindPopup(popup);markers.set(Number(item.id),marker);
      list.append(row(item,false));
    }
    if(unlocated.length){
      list.append(build('div','ndvn-map-unglocated-head',`${unlocated.length} tin công khai chưa có tọa độ (không thể gắn ghim)`));
      for(const item of unlocated)list.append(row(item,true));
    }
    if(!items.length&&!unlocated.length){
      list.append(build('div','ndvn-empty','Chưa tìm thấy tin theo bộ lọc. Hãy thử thay đổi khu vực hoặc khoảng giá.'));
    }else if(!items.length){
      list.prepend(build('div','ndvn-map-empty-guide','Có tin đăng nhưng người đăng chưa xác nhận tọa độ. Các tin này được hiển thị bên dưới, không gắn ghim sai vị trí.'));
    }
  }
  async function update(initial){
    if(timer){clearTimeout(timer);timer=null;}
    const token=++seq;
    if(pending)pending.abort();
    const controller=new AbortController();pending=controller;
    initialLoading=!!initial;
    status.textContent=initial?'Đang tìm vị trí các tin hiện có...':'Đang tìm tin trong vùng bản đồ...';
    const params=new URLSearchParams(new FormData(filter));
    params.set('action','ndvn_map_results');
    if(initial)params.set('initial','1');
    else {
      const bounds=map.getBounds();
      params.set('south',String(bounds.getSouth()));params.set('north',String(bounds.getNorth()));
      params.set('west',String(bounds.getWest()));params.set('east',String(bounds.getEast()));
    }
    try{
      const response=await fetch(config.ajax+'?'+params.toString(),{signal:controller.signal,credentials:'same-origin',headers:{'Accept':'application/json'}});
      if(!response.ok)throw new Error('HTTP '+response.status);
      const data=await response.json();
      if(!data||!data.success||!data.data)throw new Error('Dữ liệu máy chủ không hợp lệ');
      if(token!==seq)return;
      const items=Array.isArray(data.data.items)?data.data.items:[];
      const unlocated=Array.isArray(data.data.unlocated)?data.data.unlocated:[];
      render(items,unlocated,!!data.data.truncated);
      if(initial&&items.length){
        const points=items.map(v=>[Number(v.lat),Number(v.lng)]).filter(p=>p.every(Number.isFinite));
        if(points.length===1)map.setView(points[0],12);
        else if(points.length)map.fitBounds(L.latLngBounds(points),{padding:[35,35],maxZoom:12});
      }
    }catch(err){
      if(err.name==='AbortError')return;
      if(token===seq){
        status.textContent='Không tải được dữ liệu bất động sản';
        list.replaceChildren(build('div','ndvn-alert','Không thể đọc danh sách tin. Vui lòng tải lại trang hoặc kiểm tra chức năng AJAX của WordPress.'));
      }
    }finally{
      if(token===seq){pending=null;initialLoading=false;}
    }
  }
  function schedule(){
    if(initialLoading)return;
    if(timer)clearTimeout(timer);
    timer=setTimeout(()=>update(false),350);
  }
  map.on('moveend',schedule);
  filter.addEventListener('submit',e=>{e.preventDefault();update(true);});
  const locate=document.getElementById('ndvn-map-locate');
  if(locate)locate.addEventListener('click',()=>{
    if(!navigator.geolocation){alert('Thiết bị không hỗ trợ định vị.');return;}
    locate.disabled=true;
    navigator.geolocation.getCurrentPosition(pos=>{locate.disabled=false;map.setView([pos.coords.latitude,pos.coords.longitude],13);},()=>{locate.disabled=false;alert('Không lấy được vị trí. Hãy kiểm tra quyền truy cập vị trí của trình duyệt.');},{enableHighAccuracy:false,timeout:9000});
  });
  window.setTimeout(()=>map.invalidateSize(),250);
  // First zoom to listings with real coordinates, rather than assuming the entire country fits the phone viewport.
  update(true);
})();
