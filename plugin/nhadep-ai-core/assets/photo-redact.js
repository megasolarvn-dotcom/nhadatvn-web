/* NHADATVN – che thông tin cá nhân trên ảnh (sổ đỏ, CCCD…) ngay trong trình duyệt, trước khi tải lên.
 * Ảnh gốc chưa che không bao giờ được gửi lên máy chủ: file trong ô chọn ảnh được thay bằng bản đã làm mờ. */
(function(){
 'use strict';
 var SEL='input[type=file][name="nd_images[]"],input[type=file][name="photos[]"]';
 var DOC=/(^|[-_ ])(so[-_ ]?(do|hong)|cccd|cmnd|can[-_ ]?cuoc|giay[-_ ]?to|giayto|gcn|qsdd)([-_ .]|$)/i;

 /* ---------- Trình chỉnh sửa (dùng chung cho ảnh mới & ảnh đã đăng) ---------- */
 function editor(src,done,init,opt){opt=opt||{};
  var img=new Image();img.crossOrigin='anonymous';
  img.onload=function(){
   var max=2400,s=Math.min(1,max/Math.max(img.naturalWidth,img.naturalHeight));
   var W=Math.round(img.naturalWidth*s),H=Math.round(img.naturalHeight*s);
   var orig=document.createElement('canvas');orig.width=W;orig.height=H;orig.getContext('2d').drawImage(img,0,0,W,H);
   var ov=document.createElement('div');ov.className='ndr-modal';ov.setAttribute('role','dialog');ov.setAttribute('aria-modal','true');ov.setAttribute('aria-label','Che thông tin cá nhân trên ảnh');
   ov.innerHTML='<div class="ndr-bar"><div><b>Che thông tin cá nhân</b><small>'+(init&&init.length?'Hệ thống đã tự che '+init.length+' vùng (số điện thoại, logo/website khác). Kéo thêm khung nếu còn sót. ':'')+'Kéo khung lên họ tên, số CCCD, ngày sinh, địa chỉ, mã QR… Vùng trong khung sẽ bị làm mờ vĩnh viễn.</small></div>'
    +'<div class="ndr-btns"><button type="button" data-a="undo">↶ Bỏ khung cuối</button><button type="button" data-a="cancel">Hủy</button><button type="button" class="ndr-ok" data-a="ok">✓ Xong</button></div></div>'
    +'<label class="ndr-doc"><input type="checkbox"'+(opt.doc===false?'':' checked')+'> Đây là ảnh giấy tờ (sổ, CCCD, hợp đồng) – không dùng làm ảnh bìa</label>'
    +'<div class="ndr-stage"><canvas></canvas></div><p class="ndr-count" aria-live="polite">Chưa có vùng nào được che.</p>';
   document.body.appendChild(ov);document.documentElement.classList.add('ndr-open');
   var cv=ov.querySelector('canvas'),ctx=cv.getContext('2d');cv.width=W;cv.height=H;
   var rects=(init||[]).map(function(r){return {x:r.x*W,y:r.y*H,w:r.w*W,h:r.h*H};}),drag=null,bs=Math.max(14,Math.round(Math.max(W,H)/70));
   function pix(r){
    var w=Math.max(1,Math.ceil(r.w/bs)),h=Math.max(1,Math.ceil(r.h/bs)),t=document.createElement('canvas');t.width=w;t.height=h;
    var tc=t.getContext('2d');tc.drawImage(orig,r.x,r.y,r.w,r.h,0,0,w,h);
    ctx.save();ctx.imageSmoothingEnabled=false;ctx.drawImage(t,0,0,w,h,r.x,r.y,r.w,r.h);ctx.restore();
   }
   function norm(a){var x=Math.max(0,Math.min(a.x0,a.x1)),y=Math.max(0,Math.min(a.y0,a.y1));return {x:x,y:y,w:Math.min(W,Math.max(a.x0,a.x1))-x,h:Math.min(H,Math.max(a.y0,a.y1))-y};}
   function draw(final){
    ctx.drawImage(orig,0,0);rects.forEach(pix);
    if(!final){ctx.save();ctx.lineWidth=Math.max(2,W/400);ctx.strokeStyle='#e11d48';rects.forEach(function(r){ctx.strokeRect(r.x,r.y,r.w,r.h);});
     if(drag){var d=norm(drag);ctx.setLineDash([8,6]);ctx.strokeStyle='#0ea5e9';ctx.strokeRect(d.x,d.y,d.w,d.h);}ctx.restore();}
    ov.querySelector('.ndr-count').textContent=rects.length?('Đã che '+rects.length+' vùng.'):'Chưa có vùng nào được che.';
   }
   function pt(e){var b=cv.getBoundingClientRect();return {x:(e.clientX-b.left)*W/b.width,y:(e.clientY-b.top)*H/b.height};}
   cv.addEventListener('pointerdown',function(e){e.preventDefault();cv.setPointerCapture(e.pointerId);var p=pt(e);drag={x0:p.x,y0:p.y,x1:p.x,y1:p.y};});
   cv.addEventListener('pointermove',function(e){if(!drag)return;var p=pt(e);drag.x1=p.x;drag.y1=p.y;draw();});
   cv.addEventListener('pointerup',function(){if(!drag)return;var r=norm(drag);drag=null;if(r.w>W/100&&r.h>H/200)rects.push(r);draw();});
   function close(){ov.remove();document.documentElement.classList.remove('ndr-open');document.removeEventListener('keydown',key);}
   function key(e){if(e.key==='Escape')close();}
   document.addEventListener('keydown',key);
   ov.addEventListener('click',function(e){var a=e.target.closest('[data-a]');if(!a)return;a=a.dataset.a;
    if(a==='undo'){rects.pop();draw();}
    else if(a==='cancel')close();
    else if(a==='ok'){if(!rects.length){alert('Hãy kéo ít nhất một khung lên phần thông tin cần che.');return;}
     draw(true);var isDoc=ov.querySelector('.ndr-doc input').checked;
     cv.toBlob(function(b){close();done(b,isDoc);},'image/jpeg',0.88);}
   });
   draw();
  };
  img.onerror=function(){alert('Không mở được ảnh này. Hãy thử ảnh JPG/PNG khác.');};
  img.src=src;
 }
 /* ---------- Tự phát hiện số điện thoại & logo/website khác (OCR chạy ngay trên máy người dùng) ---------- */
 var OCR=window.NDVN_OCR||{},wk=null;
 var BRANDS=['batdongsan','chotot','nhatot','alonhadat','muaban','homedy','mogi','guland','onehousing','nhadat24h','dothi','rongbay','meeyland','cafeland','propzy','rever','bds123','nhadatviet','tinbatdongsan','sosanhnha','phongtro123','dithuenha','nhatro','facebook','tiktok','youtube','zalo','hotline'];
 function tess(){
  if(!OCR.base)return Promise.reject(new Error('no-ocr'));
  if(!wk)wk=new Promise(function(res,rej){if(window.Tesseract)return res();var s=document.createElement('script');s.src=OCR.base+'tesseract.min.js';s.onload=res;s.onerror=rej;document.head.appendChild(s);})
   .then(function(){return Tesseract.createWorker('eng',1,{workerPath:OCR.base+'worker.min.js',corePath:OCR.base,langPath:OCR.base,gzip:true,cacheMethod:'write'});})
   .catch(function(e){wk=null;throw e;});
  return wk;
 }
 function plain(t){return String(t||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/đ/g,'d');}
 function hits(data,W,H){
  var out=[];
  (data.lines||[]).forEach(function(line){
   var ws=(line.words||[]).filter(function(w){return w.text&&w.bbox;});if(!ws.length)return;
   var txt='',map=[],hit={};
   ws.forEach(function(w,i){if(txt)txt+=' ';var st=txt.length;txt+=w.text;map.push([st,txt.length,i]);});
   var re=/(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){7,10}/g,m;
   while((m=re.exec(txt))){var s0=m.index,e0=s0+m[0].length;map.forEach(function(x){if(x[1]>s0&&x[0]<e0)hit[x[2]]=1;});}
   ws.forEach(function(w,i){var n=plain(w.text).replace(/[^a-z0-9.\/]/g,'');if(n.length<4||/nhadatvn/.test(n))return;
    if((/(\.com|\.vn|\.net|\.org|www\.|https?:)/.test(n)||BRANDS.some(function(b){return n.indexOf(b)>=0;}))&&w.confidence>=40)hit[i]=1;});
   var ks=Object.keys(hit).map(Number).sort(function(a,b){return a-b;});if(!ks.length)return;
   // hàng có SĐT/website: che luôn chữ “LH, Zalo, Hotline…” đứng cạnh
   var groups=[[ks[0]]];for(var k=1;k<ks.length;k++){if(ks[k]-ks[k-1]<=2)groups[groups.length-1].push(ks[k]);else groups.push([ks[k]]);}
   groups.forEach(function(g){var x0=1e9,y0=1e9,x1=0,y1=0;for(var i=g[0];i<=g[g.length-1];i++){var b=ws[i].bbox;x0=Math.min(x0,b.x0);y0=Math.min(y0,b.y0);x1=Math.max(x1,b.x1);y1=Math.max(y1,b.y1);}
    var h=y1-y0,p=h*0.35;x0=Math.max(0,x0-p);y0=Math.max(0,y0-p);x1=Math.min(W,x1+p);y1=Math.min(H,y1+p);
    out.push({x:x0/W,y:y0/H,w:(x1-x0)/W,h:(y1-y0)/H});});
  });
  return out;
 }
 /** Quét 1 ảnh (File/Blob/URL) → các vùng cần che (tỉ lệ 0..1). Quét 2 lượt: ảnh thường và ảnh tăng tương phản để bắt chữ mờ (watermark). */
 function autoScan(src){
  return new Promise(function(res,rej){var img=new Image();img.crossOrigin='anonymous';img.onload=function(){res(img);};img.onerror=rej;img.src=typeof src==='string'?src:URL.createObjectURL(src);})
  .then(function(img){
   var s=Math.min(1,1400/Math.max(img.naturalWidth,img.naturalHeight)),W=Math.round(img.naturalWidth*s),H=Math.round(img.naturalHeight*s);
   var c=document.createElement('canvas');c.width=W;c.height=H;var x=c.getContext('2d');x.drawImage(img,0,0,W,H);
   function mask(fn){var m=document.createElement('canvas');m.width=W;m.height=H;var mx=m.getContext('2d');mx.drawImage(c,0,0);var d=mx.getImageData(0,0,W,H),a=d.data;
    for(var i=0;i<a.length;i+=4){var r=a[i],g=a[i+1],b=a[i+2],mxv=Math.max(r,g,b),mnv=Math.min(r,g,b),v=fn(r,g,b,mxv,mnv)?0:255;a[i]=a[i+1]=a[i+2]=v;}mx.putImageData(d,0,0);return m;}
   // lượt 1: ảnh gốc; lượt 2: chỉ giữ chữ trắng/sáng (chữ chèn lên ảnh); lượt 3: chỉ giữ chữ màu đậm/đỏ trên nền sáng
   // lượt 4: chữ mờ (watermark) – điểm sáng hơn hẳn vùng xung quanh
   function hp(){var k=8,sw=Math.max(1,Math.round(W/k)),sh=Math.max(1,Math.round(H/k)),sm=document.createElement('canvas');sm.width=sw;sm.height=sh;var sx=sm.getContext('2d');sx.drawImage(c,0,0,sw,sh);
    var bl=document.createElement('canvas');bl.width=W;bl.height=H;var bx=bl.getContext('2d');bx.drawImage(sm,0,0,W,H);var B=bx.getImageData(0,0,W,H).data;
    var m=document.createElement('canvas');m.width=W;m.height=H;var mx=m.getContext('2d');mx.drawImage(c,0,0);var d=mx.getImageData(0,0,W,H),a=d.data;
    var t=new Uint8Array(W*H),u=new Uint8Array(W*H);
    for(var i=0,j=0;i<a.length;i+=4,j++){var l=0.3*a[i]+0.59*a[i+1]+0.11*a[i+2],lb=0.3*B[i]+0.59*B[i+1]+0.11*B[i+2];t[j]=(l-lb>18&&Math.max(a[i],a[i+1],a[i+2])-Math.min(a[i],a[i+1],a[i+2])<70)?1:0;}
    for(var y=1;y<H-1;y++)for(var x=1;x<W-1;x++){var q=y*W+x;u[q]=t[q]|t[q-1]|t[q+1]|t[q-W]|t[q+W];} // nối nét chữ bị rỗng
    for(var i=0,j=0;i<a.length;i+=4,j++){var v=u[j]?0:255;a[i]=a[i+1]=a[i+2]=v;}mx.putImageData(d,0,0);return m;}
   var passes=[c,hp(),mask(function(r,g,b,M,m){return m>205&&M-m<40;}),mask(function(r,g,b,M,m){return M<70||(r>150&&g<90&&b<90);})];
   return tess().then(function(w){var all=[];return passes.reduce(function(p,cv){return p.then(function(){return w.recognize(cv).then(function(r){all=all.concat(hits(r.data,W,H));});});},Promise.resolve()).then(function(){return all;});});
  }).then(merge);
 }
 function merge(rs){var out=[];rs.forEach(function(r){for(var i=0;i<out.length;i++){var o=out[i];if(r.x<o.x+o.w&&r.x+r.w>o.x&&r.y<o.y+o.h&&r.y+r.h>o.y){var x0=Math.min(o.x,r.x),y0=Math.min(o.y,r.y);o.w=Math.max(o.x+o.w,r.x+r.w)-x0;o.h=Math.max(o.y+o.h,r.y+r.h)-y0;o.x=x0;o.y=y0;return;}}out.push({x:r.x,y:r.y,w:r.w,h:r.h});});return out;}
 /** Làm mờ các vùng (tỉ lệ) trên ảnh, trả về Blob JPEG. */
 function applyRects(file,rects){
  return new Promise(function(res,rej){var u=URL.createObjectURL(file),img=new Image();img.onload=function(){
   var s=Math.min(1,2400/Math.max(img.naturalWidth,img.naturalHeight)),W=Math.round(img.naturalWidth*s),H=Math.round(img.naturalHeight*s);
   var c=document.createElement('canvas');c.width=W;c.height=H;var x=c.getContext('2d');x.drawImage(img,0,0,W,H);URL.revokeObjectURL(u);
   var bs=Math.max(14,Math.round(Math.max(W,H)/70));
   rects.forEach(function(r){var rx=r.x*W,ry=r.y*H,rw=r.w*W,rh=r.h*H,w=Math.max(1,Math.ceil(rw/bs)),h=Math.max(1,Math.ceil(rh/bs)),t=document.createElement('canvas');t.width=w;t.height=h;t.getContext('2d').drawImage(c,rx,ry,rw,rh,0,0,w,h);x.save();x.imageSmoothingEnabled=false;x.drawImage(t,0,0,w,h,rx,ry,rw,rh);x.restore();});
   c.toBlob(res,'image/jpeg',0.88);};img.onerror=rej;img.src=u;});
 }
 window.NDVNRedact={open:editor,scan:autoScan,apply:applyRects};

 /* ---------- Ảnh mới chọn trong ô tải ảnh ---------- */
 var SEEN=new WeakSet(),BUSY=new Set(),AUTO=new WeakMap();
 function slug(n){return String(n||'anh').replace(/\.[^.]+$/,'').normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/đ/gi,'d').replace(/[^a-z0-9]+/gi,'-').replace(/^-|-$/g,'').slice(0,40)||'anh';}
 function enhance(inp){
  if(inp.dataset.ndr)return;inp.dataset.ndr='1';
  var box=document.createElement('div');box.className='ndr-files';box.innerHTML='<p class="ndr-hint">🛡 Hệ thống <b>tự che số điện thoại, tên website khác</b> in trên ảnh. Ảnh <b>sổ đỏ, CCCD</b>: bấm <b>Che thông tin</b> để làm mờ họ tên, số giấy tờ.</p><div class="ndr-list"></div>';
  var host=inp.closest('label')||inp;host.insertAdjacentElement('afterend',box);
  var list=box.querySelector('.ndr-list');
  function setFile(oldF,nf){var fs=[].slice.call(inp.files||[]),k=fs.indexOf(oldF);if(k<0)return false;var dt=new DataTransfer();fs.forEach(function(x,j){dt.items.add(j===k?nf:x);});inp.files=dt.files;return true;}
  function autoProcess(){
   if(!OCR.base||typeof DataTransfer==='undefined')return;
   var todo=[].slice.call(inp.files||[]).filter(function(f){return !SEEN.has(f)&&/^image\//.test(f.type);});if(!todo.length)return;
   todo.forEach(function(f){SEEN.add(f);BUSY.add(f);});inp.dataset.ndrBusy='1';inp._ndrAbort=false;
   var prog=inp._ndrProg=inp._ndrProg&&inp._ndrProg.left?inp._ndrProg:{total:0,left:0};prog.total+=todo.length;prog.left+=todo.length;render();
   /* 3.34.1: mỗi ảnh tối đa ~20 giây (ảnh đầu 35 giây vì phải tải bộ đọc chữ); quá giờ thì bỏ qua, không chặn đăng tin. */
   var first=!wk;
   todo.reduce(function(p,f,ix){return p.then(function(){if(inp._ndrAbort){BUSY.delete(f);prog.left--;return;}
    return limit(autoScan(f),first&&ix===0?35000:20000).then(function(rs){if(!rs.length||inp._ndrAbort)return;return applyRects(f,rs).then(function(blob){
     var nf=new File([blob],slug(f.name).replace(/-tuche$/,'')+'-tuche.jpg',{type:'image/jpeg'});SEEN.add(nf);AUTO.set(nf,{orig:f,rects:rs});setFile(f,nf);});}).catch(function(){}).then(function(){BUSY.delete(f);prog.left--;tick(inp.form);});});},Promise.resolve())
   .then(function(){delete inp.dataset.ndrBusy;prog.total=0;prog.left=0;inp.dispatchEvent(new Event('change',{bubbles:true}));tick(inp.form);});
  }
  function render(){
   list.replaceChildren();var fs=inp.files?[].slice.call(inp.files):[];
   fs.forEach(function(f,i){
    var done=/-che\.jpg$/i.test(f.name),doc=/^giayto-/i.test(f.name),risk=!done&&DOC.test(slug(f.name)),au=AUTO.get(f),busy=BUSY.has(f);
    var el=document.createElement('div');el.className='ndr-item'+(done?' is-done':'')+(risk?' is-risk':'')+(au?' is-auto':'')+(busy?' is-busy':'');
    var im=document.createElement('img');var u=URL.createObjectURL(f);im.src=u;im.onload=function(){URL.revokeObjectURL(u);};im.alt='';
    var b=document.createElement('button');b.type='button';b.textContent=busy?'⏳ Đang quét…':done?'✓ Đã che'+(doc?' · giấy tờ':''):au?'✓ Đã tự che '+au.rects.length+' vùng':'🛡 Che thông tin';b.disabled=busy;
    b.addEventListener('click',function(){var srcF=au?au.orig:f,url=URL.createObjectURL(srcF);editor(url,function(blob,isDoc){URL.revokeObjectURL(url);
     var name=(isDoc?'giayto-':'')+slug(f.name).replace(/^giayto-/,'').replace(/-che$/,'')+'-che.jpg';
     var nf=new File([blob],name,{type:'image/jpeg'});SEEN.add(nf);
     try{if(!setFile(f,nf))return;}
     catch(err){alert('Trình duyệt này chưa hỗ trợ che ảnh. Hãy dùng Chrome hoặc Safari bản mới.');return;}
     inp.dispatchEvent(new Event('change',{bubbles:true}));},au?au.rects:null,au?{doc:false}:null);});
    el.append(im,b);if(risk){var w=document.createElement('small');w.textContent='Có vẻ là ảnh giấy tờ';el.append(w);}
    if(au){var w2=document.createElement('small');w2.className='ndr-auto';w2.textContent='SĐT/logo web khác – bấm để xem lại';el.append(w2);}
    list.append(el);
   });
  }
  inp.addEventListener('change',function(){render();autoProcess();});render();autoProcess();
  var form=inp.form;
  if(form&&!form.dataset.ndrGuard){form.dataset.ndrGuard='1';
   form.addEventListener('submit',function(e){
    if(form.querySelector('[data-ndr-busy]')){e.preventDefault();e.stopImmediatePropagation();wait(form,e.submitter||null);return;}
    var bad=[].slice.call(form.querySelectorAll(SEL)).some(function(x){return x.files&&[].slice.call(x.files).some(function(f){return !/-che\.jpg$/i.test(f.name)&&DOC.test(slug(f.name));});});
    if(bad&&!confirm('Có ảnh tên giống ảnh giấy tờ (sổ, CCCD) chưa được che thông tin.\n\nBấm "Hủy" để quay lại che, hoặc "OK" nếu chắc chắn ảnh không chứa thông tin cá nhân.')){e.preventDefault();e.stopImmediatePropagation();}
   },true);
  }
 }
 function limit(p,ms){return Promise.race([p,new Promise(function(_,rej){setTimeout(function(){rej(new Error('timeout'));},ms);})]);}
 /* 3.34.1: bấm Đăng khi đang quét ảnh → hiện tiến độ, quét xong tự đăng (tối đa ~30 giây, quá thì đăng luôn). */
 function busyInputs(form){return [].slice.call(form.querySelectorAll('[data-ndr-busy]'));}
 function tick(form){
  if(!form||!form._ndrWait)return;var w=form._ndrWait,ins=busyInputs(form),t=0,l=0;
  [].slice.call(form.querySelectorAll(SEL)).forEach(function(x){if(x._ndrProg){t+=x._ndrProg.total;l+=x._ndrProg.left;}});
  if(!ins.length){finish(form);return;}
  w.el.querySelector('.ndr-wait-n').textContent=t?('Ảnh '+Math.min(t,t-l+1)+'/'+t):'';
 }
 function finish(form,force){
  var w=form._ndrWait;if(!w)return;form._ndrWait=null;clearTimeout(w.timer);w.el.remove();
  if(force)busyInputs(form).forEach(function(x){x._ndrAbort=true;delete x.dataset.ndrBusy;});
  var sb=w.submitter;setTimeout(function(){if(form.requestSubmit){try{sb?form.requestSubmit(sb):form.requestSubmit();return;}catch(err){}}if(sb)sb.click();else form.submit();},50);
 }
 function wait(form,submitter){
  if(form._ndrWait){form._ndrWait.submitter=submitter||form._ndrWait.submitter;return;}
  var el=document.createElement('div');el.className='ndr-wait';el.setAttribute('role','status');
  el.innerHTML='<div class="ndr-wait-box"><div class="ndr-spin" aria-hidden="true"></div><b>Đang kiểm tra ảnh…</b><span class="ndr-wait-n"></span><small>Hệ thống đang tự che số điện thoại, logo web khác trên ảnh. Tin sẽ <b>tự đăng</b> ngay khi xong, bạn không cần bấm lại.</small><button type="button">Đăng luôn, không chờ</button></div>';
  document.body.appendChild(el);
  form._ndrWait={el:el,submitter:submitter,timer:setTimeout(function(){finish(form,true);},30000)};
  el.querySelector('button').addEventListener('click',function(){finish(form,true);});
  tick(form);
 }
 function scan(root){[].slice.call((root||document).querySelectorAll(SEL)).forEach(enhance);}
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){scan();});else scan();

 /* ---------- Ảnh đã đăng: trang “Che thông tin ảnh” ---------- */
 document.addEventListener('click',function(e){
  var b=e.target.closest('[data-ndr-att]');if(!b)return;e.preventDefault();
  var card=b.closest('.ndr-att'),cfg=window.NDVN_REDACT||{};
  var go=function(init){editor(b.dataset.src,function(blob,isDoc){
   var fd=new FormData();fd.append('action','ndvn_redact_save');fd.append('id',cfg.id);fd.append('att',b.dataset.ndrAtt);fd.append('doc',isDoc?'1':'0');fd.append('_np',cfg.nonce);fd.append('file',blob,'anh-che.jpg');
   card.classList.add('is-busy');
   fetch(cfg.ajax,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
    card.classList.remove('is-busy');
    if(!j||!j.success){alert((j&&j.data)||'Lưu không thành công, vui lòng thử lại.');return;}
    card.querySelector('img').src=j.data.thumb;b.dataset.src=j.data.full;b.dataset.ndrAtt=j.data.att;card.classList.add('is-done');card.classList.remove('is-risk');
    var s=card.querySelector('.ndr-state');if(s)s.textContent='✓ Đã che'+(isDoc?' · ảnh giấy tờ':'');
   }).catch(function(){card.classList.remove('is-busy');alert('Mất kết nối, vui lòng thử lại.');});
  },init,init&&init.length?{doc:false}:null);};
  if(!OCR.base){go(null);return;}
  var lbl=b.textContent;b.textContent='⏳ Đang quét SĐT/logo…';b.disabled=true;
  autoScan(b.dataset.src).then(function(r){go(r);},function(){go(null);}).then(function(){b.textContent=lbl;b.disabled=false;});
 });
})();
