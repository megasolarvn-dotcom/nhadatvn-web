(function(){'use strict';
 const cfg=window.NDWardsAdmin;if(!cfg)return;
 const status=document.getElementById('nd-ward-status');let busy=false;
 async function doOne(slug){
  const data=new URLSearchParams({action:'nd_import_wards_v17',slug:slug,nonce:cfg.nonce});
  const res=await fetch(cfg.ajax,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:data.toString()});
  const json=await res.json();if(!res.ok||!json.success)throw new Error(json.data&&json.data.message||'Không thể nhập dữ liệu');return json.data;
 }
 async function run(slugs){if(busy)return;busy=true;let pass=0,fail=0,added=0;for(let i=0;i<slugs.length;i++){
  status.textContent=`Đang nhập ${i+1}/${slugs.length}: ${slugs[i]}…`;
  try {let r=await doOne(slugs[i]);pass++;added+=r.added;status.textContent=`${r.province}: thêm ${r.added}, đã có ${r.existing}, lỗi ${r.failed}. Tiến độ ${i+1}/${slugs.length}.`;}
  catch(e){fail++;status.textContent+=` Lỗi ${slugs[i]}: ${e.message}.`;if(slugs.length===1)break;}
 }
 status.textContent+=` Hoàn thành: ${pass} tỉnh thành công, ${fail} tỉnh lỗi, ${added} mục mới. Tải lại trang chủ để xem dữ liệu.`;busy=false;
 }
 document.getElementById('nd-ward-hcm')?.addEventListener('click',()=>run(['ho-chi-minh']));
 document.getElementById('nd-ward-one')?.addEventListener('click',()=>run([document.getElementById('nd-ward-province').value]));
 document.getElementById('nd-ward-all')?.addEventListener('click',()=>run(cfg.provinces));
})();