(function () {
  'use strict';
  // v3.1.13: phường/xã được tải theo tỉnh khi cần (trước đây in sẵn toàn bộ 3.300+ phường).
  var cache = {};
  document.querySelectorAll('[data-nd-location-search]').forEach(function (form) {
    var province = form.querySelector('[data-nd-province]');
    var ward = form.querySelector('[data-nd-ward]');
    if (!province || !ward) return;
    var src = ward.dataset.ndWardSrc || '';
    Array.prototype.forEach.call(ward.options, function (o) {
      if (o.dataset && o.dataset.parent) { (cache[o.dataset.parent] = cache[o.dataset.parent] || []).push([o.value, o.textContent]); }
    });
    function fill(list, wanted) {
      ward.textContent = '';
      ward.add(new Option('Tất cả phường/xã', ''));
      (list || []).forEach(function (w) { var o = new Option(w[1], w[0]); o.dataset.parent = province.value; ward.add(o); });
      ward.value = Array.prototype.some.call(ward.options, function (o) { return o.value === wanted; }) ? wanted : '';
      ward.disabled = !province.value || ward.options.length === 1;
    }
    function sync(wanted) {
      var p = province.value;
      if (!p) { fill([], ''); return; }
      if (cache[p] || !src) { fill(cache[p], wanted); return; }
      ward.disabled = true;
      fetch(src + '&province=' + encodeURIComponent(p), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) { cache[p] = (j && j.success && j.data) || []; if (province.value === p) fill(cache[p], wanted); })
        .catch(function () { cache[p] = null; fill([], ''); });
    }
    province.addEventListener('change', function () { ward.dataset.selected = ''; sync(''); });
    var initial = ward.dataset.selected || ward.value; ward.dataset.selected = '';
    sync(initial);
  });
})();

(function(){
 document.querySelectorAll('[data-nd-location-form]').forEach(function(form){var province=form.querySelector('[data-nd-province]'),ward=form.querySelector('[data-nd-ward]');if(!province||!ward)return;var all=Array.from(ward.options).filter(o=>o.dataset.parent).map(o=>({parent:o.dataset.parent,id:o.value,text:o.textContent}));var initially=ward.value;function sync(){var selection=ward.value||initially;ward.replaceChildren(new Option('Chọn phường/xã (nếu có dữ liệu)',''));all.filter(x=>x.parent===province.value).forEach(x=>ward.add(new Option(x.text,x.id)));if(Array.from(ward.options).some(x=>x.value===selection))ward.value=selection;initially='';ward.disabled=!province.value||ward.options.length===1;}province.addEventListener('change',function(){initially='';ward.value='';sync();});sync();});
 document.querySelectorAll('.nd-filter-toggle').forEach(function(toggle){var form=document.getElementById(toggle.getAttribute('aria-controls'));if(!form)return;toggle.addEventListener('click',function(){var open=form.classList.toggle('nd-search-open');toggle.setAttribute('aria-expanded',open?'true':'false');});});
})();

/* Conditional room filters for residential property types only. */
(function(){'use strict';
  var residential=['nha-rieng','nha-mat-pho','can-ho-chung-cu','biet-thu','nha-pho','can-ho'];
  document.querySelectorAll('form.nd-search').forEach(function(form){
    var select=form.querySelector('select[name="nd_type"]'); if(!select)return;
    var items=Array.from(form.querySelectorAll('[data-nd-room-filter]'));
    function update(){var active=residential.indexOf(select.value)!==-1;
      items.forEach(function(el){var inp=el.querySelector('input');el.hidden=!active;if(inp)inp.disabled=!active;});
    }select.addEventListener('change',update);update();
  });
})();
