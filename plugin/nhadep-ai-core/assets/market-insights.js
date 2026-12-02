(function(){
  'use strict';
  var form=document.querySelector('[data-nd-market-form]');if(!form)return;
  var p=form.querySelector('[data-nd-market-province]');
  var w=form.querySelector('[data-nd-market-ward]');
  if(!p||!w)return;
  function sync(){
    var province=p.value;
    Array.prototype.forEach.call(w.options,function(o){
      if(!o.value)return;
      var ok=!!province&&o.getAttribute('data-parent')===province;
      o.hidden=!ok;o.disabled=!ok;
      if(!ok&&o.selected)w.value='';
    });
    w.disabled=!province;
  }
  p.addEventListener('change',sync);sync();
})();
