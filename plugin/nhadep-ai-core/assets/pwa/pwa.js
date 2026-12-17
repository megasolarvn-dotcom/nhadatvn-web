/* NHADATVN PWA 3.5.31: đăng ký service worker, gợi ý cài app, bật thông báo đẩy. */
(function(){'use strict';
 var C=window.ndvnPWA;if(!C||!('serviceWorker' in navigator))return;
 var LS={get:function(k){try{return localStorage.getItem(k)}catch(e){return null}},set:function(k,v){try{localStorage.setItem(k,v)}catch(e){}}};
 var standalone=window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 var regP=navigator.serviceWorker.register(C.sw,{scope:C.scope}).catch(function(){return null;});

 function el(html){var d=document.createElement('div');d.innerHTML=html.trim();return d.firstChild;}
 function toast(msg){var t=el('<div class="ndvn-pwa-toast" role="status"></div>');t.textContent=msg;document.body.appendChild(t);setTimeout(function(){t.classList.add('is-in')},10);setTimeout(function(){t.classList.remove('is-in');setTimeout(function(){t.remove()},300)},3800);}
 function key(b64){var p='='.repeat((4-b64.length%4)%4),s=atob((b64+p).replace(/-/g,'+').replace(/_/g,'/')),a=new Uint8Array(s.length);for(var i=0;i<s.length;i++)a[i]=s.charCodeAt(i);return a;}
 function post(action,data){var f=new FormData();f.append('action',action);f.append('nonce',C.nonce);for(var k in data)f.append(k,data[k]);return fetch(C.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()});}

 /* ---------- Thông báo đẩy ---------- */
 var pushOK='PushManager' in window&&'Notification' in window;
 function subscribe(){
  return regP.then(function(reg){if(!reg)throw new Error('sw');return Notification.requestPermission().then(function(p){if(p!=='granted')throw new Error('denied');return reg.pushManager.getSubscription().then(function(s){return s||reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key(C.vapid)});});});})
  .then(function(sub){var t=C.topics||{};return post('ndvn_push_sub',{sub:JSON.stringify(sub),loc:t.loc||'',tx:t.tx||'',type:t.type||'',welcome:1});})
  .then(function(r){if(!r||!r.success)throw new Error('save');LS.set('ndvn_push_on','1');refreshBell();toast(C.staff?'Đã bật thông báo quản lý trên thiết bị này.':'Đã bật thông báo '+((C.topics&&C.topics.label)||'tin mới')+'.');})
  .catch(function(e){if(e&&e.message==='denied')toast('Bạn đã chặn thông báo. Mở cài đặt trình duyệt → Thông báo để cho phép.');else toast('Chưa bật được thông báo, vui lòng thử lại.');});
 }
 function unsubscribe(){return regP.then(function(reg){return reg&&reg.pushManager.getSubscription();}).then(function(s){if(!s)return;var ep=s.endpoint;return s.unsubscribe().then(function(){return post('ndvn_push_unsub',{endpoint:ep});});}).then(function(){LS.set('ndvn_push_on','0');refreshBell();toast('Đã tắt thông báo trên thiết bị này.');});}
 // Tự gắn thiết bị đã bật thông báo vào tài khoản đang đăng nhập (kể cả khi bật lúc chưa đăng nhập).
 function syncSub(){
  if(!pushOK||Notification.permission!=='granted')return;
  regP.then(function(reg){return reg?reg.pushManager.getSubscription():null;}).then(function(s){
   if(!s)return;var mark=String(C.uid||0)+'|'+s.endpoint.slice(-24);if(LS.get('ndvn_push_sync')===mark)return;
   post('ndvn_push_sub',{sub:JSON.stringify(s),sync:1}).then(function(r){if(r&&r.success)LS.set('ndvn_push_sync',mark);});
  }).catch(function(){});
 }
 if(C.user)setTimeout(syncSub,1500);
 var bell=null;
 function refreshBell(){
  if(!bell)return;regP.then(function(reg){return reg?reg.pushManager.getSubscription():null;}).then(function(s){
   var on=!!s&&Notification.permission==='granted';bell.classList.toggle('is-on',on);
   bell.querySelector('span').textContent=on?'Đã bật thông báo':(C.staff?'Bật thông báo quản lý':'Nhận '+((C.topics&&C.topics.label)||'tin mới'));
   bell.setAttribute('aria-pressed',on?'true':'false');
   // Đã bật thì không cần chuông nữa: lúc mở trang thì ẩn luôn, vừa bật xong thì ẩn sau 2,5 giây.
   if(on){var b0=bell;bell=null;setTimeout(function(){b0.classList.remove('is-in');setTimeout(function(){b0.remove();},400);},b0.dataset.fresh?0:2500);}
   else if(bell)delete bell.dataset.fresh;
  });
 }
 function showBell(){
  if(!pushOK||Notification.permission==='denied'||document.querySelector('.ndvn-pwa-bell'))return;
  if(LS.get('ndvn_bell_hide')&&Date.now()-(+LS.get('ndvn_bell_hide'))<7*864e5&&!C.staff)return;
  bell=el('<div class="ndvn-pwa-bell" role="group"><button type="button" class="ndvn-pwa-bell-main" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><span>Nhận tin mới</span></button><button type="button" class="ndvn-pwa-bell-x" aria-label="Ẩn">×</button></div>');
  document.body.appendChild(bell);
  bell.querySelector('.ndvn-pwa-bell-main').addEventListener('click',function(){if(bell.classList.contains('is-on'))unsubscribe();else subscribe();});
  bell.querySelector('.ndvn-pwa-bell-x').addEventListener('click',function(){LS.set('ndvn_bell_hide',String(Date.now()));bell.remove();bell=null;});
  bell.dataset.fresh='1';refreshBell();setTimeout(function(){bell&&bell.classList.add('is-in')},30);
 }
 // Hiện chuông: ngay ở trang điều hành / danh sách / chi tiết tin; trang khác sau khi cuộn.
 var path=location.pathname;
 if(/\/(dieu-hanh|quan-ly-moi-gioi|nha-dat|thong-bao)\//.test(path))setTimeout(showBell,1200);
 else{var once=function(){if(scrollY>500){showBell();removeEventListener('scroll',once);}};addEventListener('scroll',once,{passive:true});}
 document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-ndvn-push-enable]');if(b){e.preventDefault();subscribe();}});

 /* ---------- Gợi ý cài app ---------- */
 if(standalone)return;
 var hidden=LS.get('ndvn_install_hide');if(hidden&&Date.now()-(+hidden)<14*864e5)return;
 var deferred=null;
 function sheet(html,onOk){
  var s=el('<div class="ndvn-pwa-install" role="dialog" aria-label="Cài ứng dụng NHADATVN"><img src="'+C.icon+'" alt="" width="48" height="48"><div class="ndvn-pwa-install-text">'+html+'</div><div class="ndvn-pwa-install-actions"><button type="button" class="ndvn-pwa-later">Để sau</button>'+(onOk?'<button type="button" class="ndvn-pwa-ok">Cài đặt</button>':'')+'</div></div>');
  document.body.appendChild(s);setTimeout(function(){s.classList.add('is-in')},30);
  s.querySelector('.ndvn-pwa-later').addEventListener('click',function(){LS.set('ndvn_install_hide',String(Date.now()));s.remove();});
  if(onOk)s.querySelector('.ndvn-pwa-ok').addEventListener('click',function(){onOk();s.remove();});
 }
 addEventListener('beforeinstallprompt',function(e){e.preventDefault();deferred=e;setTimeout(function(){sheet('<strong>Cài NHADATVN lên điện thoại</strong><small>Mở nhanh như app, nhận thông báo tin mới.</small>',function(){deferred.prompt();deferred.userChoice.then(function(c){if(c.outcome==='accepted')toast('Đã cài NHADATVN. Mở từ màn hình chính nhé!');});});},6000);});
 var ios=/iphone|ipad|ipod/i.test(navigator.userAgent)&&/safari/i.test(navigator.userAgent)&&!/crios|fxios/i.test(navigator.userAgent);
 if(ios)setTimeout(function(){sheet('<strong>Cài NHADATVN lên iPhone</strong><small>Bấm <b>Chia sẻ</b> <svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M12 3v12M8 7l4-4 4 4M5 12v8h14v-8" fill="none" stroke="currentColor" stroke-width="2"/></svg> rồi chọn <b>Thêm vào MH chính</b>. Sau khi cài sẽ bật được thông báo.</small>',null);},8000);
})();
