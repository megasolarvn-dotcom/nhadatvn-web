/**
 * NHADATVN.VN – Unified location picker (Core 3.5.16).
 * Visual enhancement only. Original <select> remains the single source of truth.
 * Works with taxonomy term IDs, slugs, and administrator province slug lists.
 */
(function () {
  'use strict';
  var idCounter = 0;
  var instances = [];

  function normalize(value) {
    return String(value || '').normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd')
      .toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  }

  function kindLabel(kind) {
    if (kind === 'province') return 'Tỉnh / thành phố';
    if (kind === 'ward') return 'Phường / xã';
    return 'Khu vực';
  }
  function isEmpty(value) { return value === '' || value === '0'; }

  function createPicker(select, kind) {
    if (!select || select.dataset.ndQuickpickReady === '1') return null;
    var label = kindLabel(kind);
    var uid = 'nd-location-picker-' + (++idCounter);
    var originalOptions = Array.from(select.options);
    var placeholderOption = originalOptions.find(function(o) {return isEmpty(o.value);});
    var placeholder = placeholderOption ? placeholderOption.textContent.trim() : 'Chọn ' + label.toLowerCase();
    var host = document.createElement('div');
    host.className = 'nd-qpick';
    host.dataset.ndQpickKind = kind;

    var trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'nd-qpick-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', uid + '-list');
    trigger.setAttribute('aria-label', 'Chọn ' + label.toLowerCase() + ', có thể gõ để tìm');
    var display = document.createElement('span');
    display.className = 'nd-qpick-value';
    var chevron = document.createElement('span');
    chevron.className = 'nd-qpick-chevron';
    chevron.textContent = '⌄';
    chevron.setAttribute('aria-hidden', 'true');
    trigger.append(display, chevron);

    var backdrop = document.createElement('div');
    backdrop.className = 'nd-qpick-backdrop';
    backdrop.setAttribute('aria-hidden', 'true');
    backdrop.hidden = true;
    var panel = document.createElement('div');
    panel.className = 'nd-qpick-panel';
    panel.hidden = true;
    var head = document.createElement('div');
    head.className = 'nd-qpick-heading';
    var title = document.createElement('strong');
    title.textContent = 'Chọn ' + label;
    var closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'nd-qpick-close';
    closeButton.setAttribute('aria-label', 'Đóng danh sách');
    closeButton.textContent = '×';
    head.append(title, closeButton);
    var search = document.createElement('input');
    search.type = 'search';
    search.className = 'nd-qpick-search';
    search.setAttribute('autocomplete', 'off');
    search.setAttribute('autocapitalize', 'off');
    search.setAttribute('spellcheck', 'false');
    search.setAttribute('aria-label', 'Tìm nhanh ' + label.toLowerCase());
    search.placeholder = 'Gõ tên ' + label.toLowerCase() + ' (có hoặc không dấu)...';
    var results = document.createElement('div');
    results.id = uid + '-list';
    results.className = 'nd-qpick-results';
    results.setAttribute('role', 'listbox');
    results.setAttribute('aria-label', 'Danh sách ' + label.toLowerCase());
    var footer = document.createElement('p');
    footer.className = 'nd-qpick-hint';
    footer.setAttribute('aria-live', 'polite');
    panel.append(head, search, results, footer);
    host.append(trigger, backdrop, panel);
    select.insertAdjacentElement('afterend', host);
    select.dataset.ndQuickpickReady = '1';
    select.classList.add('nd-qpick-native');
    // The native select is retained in the form for validation and event listeners.
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    var opened = false;
    var shown = [];
    var focused = 0;

    function options() {
      return Array.from(select.options).filter(function(option) {
        if (option.hidden || option.disabled) return false;
        // Allow clearing an OPTIONAL filter back to the original "All" option.
        // For required forms, placeholder isn't a valid submission.
        return !select.required || !isEmpty(option.value);
      });
    }
    function sync() {
      var item = select.options[select.selectedIndex];
      display.textContent = item && !isEmpty(item.value) ? item.textContent.trim() : placeholder;
      host.classList.toggle('nd-qpick-empty', !item || isEmpty(item.value));
      var usable = options().some(function(o) { return !isEmpty(o.value); });
      var disabled = !!select.disabled || !usable;
      trigger.disabled = disabled;
      trigger.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      if (disabled && opened) close(false);
      if (opened) render();
    }
    function markActive() {
      Array.from(results.querySelectorAll('.nd-qpick-option')).forEach(function(button,index) {
        button.classList.toggle('is-active', index === focused);
        button.setAttribute('aria-selected', button.dataset.value === select.value ? 'true' : 'false');
        if (index === focused && opened && document.activeElement === search && button.scrollIntoView)
          button.scrollIntoView({block: 'nearest'});
      });
    }
    function choose(value) {
      if (!options().some(function(o){return o.value === value;})) return;
      select.value = value;
      // Existing province->ward scripts, AJAX filters, and form bindings stay active.
      select.dispatchEvent(new Event('input', {bubbles: true}));
      select.dispatchEvent(new Event('change', {bubbles: true}));
      close(false);
      sync();
      trigger.focus();
      // Defer a second sync until dependent ward options have been rebuilt.
      window.setTimeout(sync, 0);
    }
    function render() {
      var q = normalize(search.value);
      var all = options();
      // Search text can match either display text or option's search aliases.
      var found = all.filter(function(o){return normalize(o.textContent + ' ' + (o.dataset.search || '')).includes(q);});
      shown = found.slice(0, 120);
      focused = 0;
      results.replaceChildren();
      if (!found.length) {
        var empty = document.createElement('p');
        empty.className = 'nd-qpick-no-results';
        empty.textContent = kind === 'ward' && !all.some(function(o){return !isEmpty(o.value);}) ? 'Hãy chọn tỉnh/thành phố trước.' : 'Không tìm thấy địa phương phù hợp.';
        results.appendChild(empty);
        footer.textContent = '0 kết quả';
        return;
      }
      var fragment = document.createDocumentFragment();
      shown.forEach(function(option,index) {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'nd-qpick-option';
        button.dataset.value = option.value;
        button.setAttribute('role','option');
        button.setAttribute('aria-selected', option.value === select.value ? 'true' : 'false');
        button.textContent = option.textContent.trim();
        if (index === focused) button.classList.add('is-active');
        button.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();choose(option.value);});
        fragment.appendChild(button);
      });
      results.appendChild(fragment);
      footer.textContent = found.length > shown.length ? 'Hiển thị 120/' + found.length + ' kết quả; gõ thêm để thu hẹp.' : found.length + ' kết quả · Enter để chọn';
      markActive();
    }
    function open(initial) {
      if (trigger.disabled) return;
      instances.forEach(function(instance){if (instance.host !== host) instance.close(false);});
      opened = true;
      host.classList.add('is-open');
      backdrop.hidden = false;
      panel.hidden = false;
      trigger.setAttribute('aria-expanded','true');
      search.value = initial || '';
      render();
      search.focus();
    }
    function close(restoreFocus) {
      if (!opened) return;
      opened = false;
      host.classList.remove('is-open');
      backdrop.hidden = true;
      panel.hidden = true;
      trigger.setAttribute('aria-expanded','false');
      if (restoreFocus) trigger.focus();
    }
    trigger.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();if(opened)close(true);else open('');});
    trigger.addEventListener('keydown',function(e){
      if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {e.preventDefault();open('');}
      else if (e.key && e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {e.preventDefault();open(e.key);}
    });
    search.addEventListener('input',render);
    search.addEventListener('keydown',function(e){
      if (e.key === 'ArrowDown' && shown.length) {e.preventDefault();focused=(focused+1)%shown.length;markActive();}
      else if (e.key === 'ArrowUp' && shown.length) {e.preventDefault();focused=(focused+shown.length-1)%shown.length;markActive();}
      else if (e.key === 'Enter') {e.preventDefault();if(shown.length)choose(shown[focused].value);}
      else if (e.key === 'Escape') {e.preventDefault();close(true);}
      else if (e.key === 'Tab') close(false);
    });
    closeButton.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();close(true);});
    backdrop.addEventListener('click',function(e){e.preventDefault();e.stopPropagation();close(false);});
    document.addEventListener('pointerdown',function(e){if(opened && !host.contains(e.target))close(false);});
    select.addEventListener('change',function(){window.setTimeout(sync,0);});
    select.addEventListener('input',function(){window.setTimeout(sync,0);});
    select.addEventListener('focus',function(){if(!opened)open('');});
    select.addEventListener('invalid',function(e){e.preventDefault();open('');});
    // Existing scripts may rebuild the dependent options or toggle hidden/disabled.
    if (kind === 'ward') {
      var observer = new MutationObserver(function(){window.setTimeout(sync,0);});
      observer.observe(select,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','disabled']});
    }
    var instance = {host:host,select:select,close:close,sync:sync};
    instances.push(instance);
    sync();
    return instance;
  }

  function init() {
    // Broker buyer-board now includes a ward filter. Its other scripts do not manage
    // this pair, so keep available wards strictly within the selected province.
    document.querySelectorAll('.ndvn-board-filter').forEach(function(form) {
      var province = form.querySelector('select[data-ndvn-province]');
      var ward = form.querySelector('select[data-ndvn-ward]');
      if (!province || !ward) return;
      function refresh() {
        Array.from(ward.options).forEach(function(option) {
          if (isEmpty(option.value)) return;
          var enabled = !isEmpty(province.value) && option.dataset.parent === province.value;
          option.hidden = !enabled;
          option.disabled = !enabled;
          if (!enabled && option.selected) ward.value = '0';
        });
        ward.disabled = isEmpty(province.value);
      }
      province.addEventListener('change',function(){ward.value='0';refresh();});
      refresh();
    });
    // Explicit existing selectors: same option value is submitted, including numeric term IDs and slugs.
    var provinceSelectors = 'select[data-nd-province], select[data-ndvn-province], select[data-nd-market-province], .ndvn-board-filter select[name="province"], select#nd-ward-province';
    var wardSelectors = 'select[data-nd-ward], select[data-ndvn-ward], select[data-nd-market-ward]';
    document.querySelectorAll(provinceSelectors).forEach(function(select){createPicker(select,'province');});
    document.querySelectorAll(wardSelectors).forEach(function(select){createPicker(select,'ward');});
    document.querySelectorAll('select[name="buyer_location"], select[name="broker_region"]').forEach(function(select){createPicker(select,'region');});
    document.querySelectorAll('form').forEach(function(form){
      form.addEventListener('reset',function(){window.setTimeout(function(){instances.forEach(function(item){if(form.contains(item.select))item.sync();});},0);});
    });
    window.addEventListener('pageshow',function(){instances.forEach(function(item){item.sync();});});
  }
  if(document.readyState === 'loading')document.addEventListener('DOMContentLoaded',init);
  else init();
})();
