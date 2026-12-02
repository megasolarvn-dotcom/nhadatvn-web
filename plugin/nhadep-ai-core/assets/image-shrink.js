/* NHADATVN 3.18: shrink phone photos in the browser before upload.
 * Any <input type=file> for images: big / HEIC / oversized photos are re-encoded to JPEG
 * (max 2048 px, quality 0.85, EXIF orientation applied) and put back into the input,
 * then the original "change" event is replayed for the page's own scripts. */
(function(){
 if(typeof DataTransfer==='undefined'||!window.HTMLCanvasElement)return;
 var MAX=2048,Q=0.85,KEEP=1.2*1024*1024,DONE=typeof WeakSet!=='undefined'?new WeakSet():null;
 function isImgInput(t){return t&&t.tagName==='INPUT'&&t.type==='file'&&(/image/.test(t.accept||'')||/image/.test(t.name||''))&&!t.hasAttribute('data-no-shrink');}
 function note(inp,msg){var n=inp.__ndShrinkNote;if(!n){n=document.createElement('small');n.className='nd-shrink-note';n.style.cssText='display:block;margin-top:6px;font-size:13px;color:#0f766e';(inp.closest('label')||inp).insertAdjacentElement('afterend',n);inp.__ndShrinkNote=n;}n.textContent=msg;n.hidden=!msg;}
 function decode(file){
  if(window.createImageBitmap)return createImageBitmap(file,{imageOrientation:'from-image'}).catch(function(){return viaImg(file);});
  return viaImg(file);
 }
 function viaImg(file){return new Promise(function(ok,no){var u=URL.createObjectURL(file),i=new Image();i.onload=function(){ok(i);setTimeout(function(){URL.revokeObjectURL(u)},1000);};i.onerror=function(){URL.revokeObjectURL(u);no(new Error('decode'));};i.src=u;});}
 function needs(f){var t=(f.type||'').toLowerCase(),n=(f.name||'').toLowerCase();
  if(t==='image/gif')return false;
  if(!/^image\/(jpeg|png|webp)$/.test(t)||/\.(heic|heif)$/.test(n))return true; // HEIC & unknown → convert
  return f.size>KEEP;}
 function shrink(f){
  if(DONE&&DONE.has(f)||!needs(f))return Promise.resolve(f);
  return decode(f).then(function(img){
   var w=img.width||img.naturalWidth,h=img.height||img.naturalHeight,s=Math.min(1,MAX/Math.max(w,h));
   var c=document.createElement('canvas');c.width=Math.round(w*s);c.height=Math.round(h*s);var x=c.getContext('2d');
   x.fillStyle='#fff';x.fillRect(0,0,c.width,c.height);x.drawImage(img,0,0,c.width,c.height);if(img.close)img.close();
   return new Promise(function(ok){c.toBlob(function(b){
    if(!b||(b.size>=f.size&&/^image\/(jpeg|png|webp)$/.test(f.type))){ok(f);return;}
    var nf=new File([b],(f.name||'anh').replace(/\.[^.]+$/,'')+'.jpg',{type:'image/jpeg',lastModified:Date.now()});if(DONE)DONE.add(nf);ok(nf);},'image/jpeg',Q);});
  }).catch(function(){return null;}); // undecodable (e.g. HEIC on some Android browsers)
 }
 function key(f){return (f.__ndOrig||f.name)+'|'+(f.__ndOrigSize||f.size);}
 function setFiles(inp,list){var dt=new DataTransfer();list.forEach(function(f){dt.items.add(f);});inp.files=dt.files;}
 /* Inputs with data-accumulate keep earlier picks: choosing again ADDS photos (phones replace them by default). */
 window.ndvnSetPhotos=function(inp,list){inp.__ndKeep=list.slice();setFiles(inp,list);var mx=parseInt(inp.getAttribute('data-max')||'15',10);note(inp,list.length?'✓ Đã chọn '+list.length+'/'+mx+' ảnh'+(list.length<mx?' – bấm chọn tiếp để thêm ảnh.':'.'):'');inp.__ndShrinkReplay=true;try{inp.dispatchEvent(new Event('change',{bubbles:true}));}finally{inp.__ndShrinkReplay=false;}};
 document.addEventListener('change',function(e){
  var inp=e.target;if(!isImgInput(inp)||inp.__ndShrinkReplay||!inp.files)return;
  var acc=inp.hasAttribute('data-accumulate'),max=parseInt(inp.getAttribute('data-max')||'15',10),keep=acc?(inp.__ndKeep||[]):[];
  var picked=[].slice.call(inp.files),seen={};keep.forEach(function(f){seen[key(f)]=1;});
  var files=picked.filter(function(f){var k=key(f);if(seen[k])return false;seen[k]=1;return true;});
  if(acc&&!picked.length&&keep.length){e.stopImmediatePropagation();e.stopPropagation();window.ndvnSetPhotos(inp,keep);return;} // "Cancel" on the picker must not wipe the list
  var room=acc?Math.max(0,max-keep.length):files.length,over=files.length-room;if(over>0)files=files.slice(0,room);
  var mustShrink=files.some(function(f){return !(DONE&&DONE.has(f))&&needs(f);});
  if(!mustShrink&&!keep.length&&over<=0){if(acc)inp.__ndKeep=files.slice();return;}
  e.stopImmediatePropagation();e.stopPropagation();
  var out=[],bad=[],i=0;inp.disabled=true;
  (function next(){
   if(i>=files.length){
    var all=keep.concat(out);inp.__ndKeep=all.slice();setFiles(inp,all);inp.disabled=false;
    note(inp,(bad.length?('⚠️ '+bad.length+' ảnh không đọc được ('+bad.slice(0,2).join(', ')+') – hãy chọn ảnh JPG hoặc chụp lại. '):'')+(over>0?'⚠️ Tối đa '+max+' ảnh, đã bỏ bớt '+over+' ảnh. ':'')+'✓ Đã chọn '+all.length+'/'+max+' ảnh'+(acc&&all.length<max?' – bấm chọn tiếp để thêm ảnh.':'.'));
    inp.__ndShrinkReplay=true;try{inp.dispatchEvent(new Event('change',{bubbles:true}));}finally{inp.__ndShrinkReplay=false;}
    return;}
   note(inp,'Đang tối ưu ảnh '+(i+1)+'/'+files.length+'…');
   var f=files[i++];shrink(f).then(function(r){if(r){if(r!==f){r.__ndOrig=f.name;r.__ndOrigSize=f.size;}out.push(r);}else bad.push(f.name||'ảnh');next();});
  })();
 },true);
})();
