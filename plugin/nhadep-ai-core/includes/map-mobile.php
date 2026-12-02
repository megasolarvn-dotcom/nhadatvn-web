<?php
/** NHADATVN Core 3.5.29: trang Bản đồ trên mobile – thu gọn bộ lọc để bản đồ hiện ngay màn hình đầu. */
if(!defined('ABSPATH'))exit;
add_action('wp_footer',function(){
 if(!is_page('ban-do-nha-dat'))return; ?>
<style id="ndvn-map-mobile">
@media (max-width:700px){
 .ndvn-map-page .ndvn-discovery-hero{padding:14px 16px!important;margin-bottom:10px!important}
 .ndvn-map-page .ndvn-discovery-hero h1,.ndvn-map-page .ndvn-discovery-hero h2{font-size:22px!important;margin:0 0 8px!important}
 .ndvn-map-filter-toggle{display:flex;align-items:center;justify-content:space-between;width:100%;margin:0 0 10px;padding:12px 16px;border:1px solid #cfe3e1;border-radius:12px;background:#fff;color:#123a4b;font-weight:750;font-size:15px}
 .ndvn-map-filter-toggle b{margin-left:6px;min-width:22px;height:22px;padding:0 7px;border-radius:11px;background:#008e83;color:#fff;font-size:12px;line-height:22px}
 .ndvn-map-filter-toggle::after{content:"⌄";font-size:18px;transition:transform .2s}
 .ndvn-map-filter-toggle[aria-expanded=true]::after{transform:rotate(180deg)}
 .ndvn-map-page form.ndvn-map-filters:not(.is-open){display:none!important}
 .ndvn-map-page .ndvn-property-map,.ndvn-map-page .ndvn-map-canvas{min-height:60vh}
}
@media (min-width:701px){.ndvn-map-filter-toggle{display:none}}
</style>
<script>(function(){var f=document.querySelector('.ndvn-map-page form.ndvn-map-filters');if(!f)return;
var n=0;[].forEach.call(f.elements,function(e){if(!e.name||e.type==='hidden'||e.type==='submit')return;if(e.tagName==='SELECT'){if(e.selectedIndex>0)n++;}else if(e.value.trim()!=='')n++;});
var b=document.createElement('button');b.type='button';b.className='ndvn-map-filter-toggle';b.setAttribute('aria-expanded','false');b.innerHTML='<span>Bộ lọc'+(n?'<b>'+n+'</b>':'')+'</span>';
f.parentNode.insertBefore(b,f);b.addEventListener('click',function(){var o=f.classList.toggle('is-open');b.setAttribute('aria-expanded',o?'true':'false');if(o&&window.dispatchEvent)window.dispatchEvent(new Event('resize'));});
})();</script>
<?php },50);
