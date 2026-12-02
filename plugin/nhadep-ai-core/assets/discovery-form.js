(function(){
  'use strict';
  document.querySelectorAll('.ndvn-need-form').forEach(form=>{
    const province=form.querySelector('[data-ndvn-province]');
    const ward=form.querySelector('[data-ndvn-ward]');
    if(!province||!ward)return;
    const refresh=()=>{
      for(const option of ward.options){
        if(!option.value || option.value==='0'){option.hidden=false;option.disabled=false;continue;}
        const visible=Boolean(province.value) && option.dataset.parent===province.value;
        option.hidden=!visible;option.disabled=!visible;
        if(!visible&&option.selected)ward.value='0';
      }
    };
    province.addEventListener('change',()=>{ward.value='0';refresh();});
    refresh();
  });
})();


/* v3.5.18: choose several independent search areas (province or ward), retaining native term IDs. */
(function(){
 'use strict';
 document.querySelectorAll('[data-ndvn-multi-areas]').forEach(panel=>{
  const province=panel.querySelector('[data-ndvn-extra-province]');
  const ward=panel.querySelector('[data-ndvn-extra-ward]');
  const chips=panel.querySelector('.ndvn-extra-chips');
  const add=panel.querySelector('.ndvn-extra-add');
  if(!province||!ward||!chips||!add)return;
  const sync=()=>{
   [...ward.options].forEach(o=>{
    if(!o.value||o.value==='0'){o.hidden=false;o.disabled=false;return;}
    const ok=province.value!=='0'&&o.dataset.parent===province.value;
    o.hidden=!ok;o.disabled=!ok;
    if(!ok&&o.selected)ward.value='0';
   });
   ward.disabled=!province.value||province.value==='0';
  };
  province.addEventListener('change',()=>{ward.value='0';sync();});sync();
  function itemId(){return (ward.value&&ward.value!=='0')?ward.value:province.value;}
  add.addEventListener('click',()=>{
   const id=itemId();if(!id||id==='0')return;
   if(chips.querySelector(`[data-area="${id}"]`))return;
   if(chips.querySelectorAll('.ndvn-extra-chip').length>=12){window.alert('Tối đa 12 khu vực bổ sung.');return;}
   const source=[...ward.options,...province.options].find(o=>o.value===id&&!o.disabled);
   if(!source)return;
   const chip=document.createElement('span');chip.className='ndvn-extra-chip';chip.dataset.area=id;
   const hidden=document.createElement('input');hidden.type='hidden';hidden.name='extra_areas[]';hidden.value=id;
   const caption=document.createElement('span');caption.textContent=source.textContent.trim();
   const remove=document.createElement('button');remove.type='button';remove.textContent='×';remove.setAttribute('aria-label','Bỏ khu vực '+caption.textContent);
   remove.addEventListener('click',()=>chip.remove());
   chip.append(hidden,caption,remove);chips.append(chip);
  });
  chips.querySelectorAll('.ndvn-extra-chip').forEach(chip=>{
   const remove=chip.querySelector('button');if(remove)remove.addEventListener('click',()=>chip.remove());
  });
 });
})();
