(function(){'use strict';
 const section=document.querySelector('[data-ndvn-recent-section]');
 const list=document.querySelector('[data-ndvn-recent-list]');
 if(!section||!list||typeof ndvnRecent==='undefined')return;
 const storageKey='ndvn_recent_public_listings_v1';
 let ids=[];
 try{const loaded=JSON.parse(localStorage.getItem(storageKey)||'[]');if(Array.isArray(loaded))ids=loaded.map(Number).filter(Number.isInteger).filter(n=>n>0).slice(0,15);}catch(e){}
 const current=Number(ndvnRecent.id);
 const previous=ids.filter(id=>id!==current).slice(0,4);
 try{localStorage.setItem(storageKey,JSON.stringify([current,...ids.filter(id=>id!==current)].slice(0,16)));}catch(e){}
 if(!previous.length)return;
 const form=new FormData();form.append('action','ndvn_recent_listings');previous.forEach(id=>form.append('ids[]',String(id)));
 fetch(ndvnRecent.ajax,{method:'POST',body:form,credentials:'same-origin'})
 .then(response=>response.ok?response.json():null)
 .then(response=>{
  if(!response||!response.success||!Array.isArray(response.data)||!response.data.length)return;
  response.data.forEach(item=>{
   const card=document.createElement('article');card.className='nd-recent-card';
   const a=document.createElement('a');a.href=item.url;
   if(item.thumb){const img=document.createElement('img');img.src=item.thumb;img.loading='lazy';img.alt='';a.appendChild(img);}
   const title=document.createElement('strong');title.textContent=item.title;a.appendChild(title);
   const meta=document.createElement('small');meta.textContent=[item.price,item.location].filter(Boolean).join(' · ');a.appendChild(meta);
   card.appendChild(a);list.appendChild(card);
  });
  section.hidden=false;
 }).catch(()=>{});
})();
