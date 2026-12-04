<?php
/**
 * 3.33 Trang "Hướng dẫn sử dụng" (/huong-dan/): cầm tay chỉ việc theo vai trò, có ảnh chụp màn hình khoanh chỗ cần bấm.
 * Nội dung ở includes/user-guide-content.php, ảnh ở assets/guide/*.jpg. Shortcode [ndvn_user_guide].
 */
if (!defined('ABSPATH')) exit;
final class NDVN_User_Guide {
 static function boot(){
  add_shortcode('ndvn_user_guide',[__CLASS__,'render']);
 }
 static function url($anchor=''){return home_url('/huong-dan/'.($anchor?'#'.$anchor:''));}
 static function img($f){$f=preg_replace('/\.jpg$/','.webp',$f);$p=dirname(__DIR__).'/assets/guide/'.$f;return is_readable($p)?plugins_url('assets/guide/'.$f,dirname(__DIR__).'/nhadep-ai-core.php').'?v='.filemtime($p):'';}
 /** Chữ trong nội dung: cho phép <b>, <i>, <a>, <br>, <span class="ndg-btn"> (mô phỏng nút). */
 static function k($s){return wp_kses((string)$s,['b'=>[],'strong'=>[],'i'=>[],'em'=>[],'br'=>[],'a'=>['href'=>[]],'span'=>['class'=>[]],'code'=>[]]);}
 static function render(){
  $g=require __DIR__.'/user-guide-content.php';
  ob_start();
  echo '<div class="ndg" id="ndg-top">';
  echo '<header class="ndg-hero"><h1>📘 Hướng dẫn sử dụng NHADATVN.VN</h1><p>Cầm tay chỉ việc từng bước, có hình minh họa. <b>Ô tròn đỏ có số</b> trên hình là chỗ bạn cần bấm, theo đúng thứ tự.</p></header>';
  // Mục lục theo vai trò
  echo '<nav class="ndg-toc" aria-label="Mục lục">';
  foreach($g as $role){
   echo '<details class="ndg-toc-role" '.(!empty($role['open'])?'open':'').'><summary><span class="ndg-ico">'.$role['icon'].'</span>'.esc_html($role['title']).'<small>'.esc_html($role['who']).'</small></summary><ol>';
   foreach($role['sections'] as $s)echo '<li><a href="#'.esc_attr($s['id']).'">'.esc_html($s['title']).'</a></li>';
   echo '</ol></details>';
  }
  echo '</nav>';
  foreach($g as $role){
   echo '<section class="ndg-role" id="'.esc_attr($role['id']).'"><h2 class="ndg-role-h"><span class="ndg-ico">'.$role['icon'].'</span>'.esc_html($role['title']).'</h2>';
   if(!empty($role['intro']))echo '<p class="ndg-intro">'.self::k($role['intro']).'</p>';
   foreach($role['sections'] as $s){
    echo '<article class="ndg-sec" id="'.esc_attr($s['id']).'"><h3>'.esc_html($s['title']).'</h3>';
    if(!empty($s['intro']))echo '<p class="ndg-intro">'.self::k($s['intro']).'</p>';
    echo '<ol class="ndg-steps">';
    foreach($s['steps'] as $st){
     echo '<li class="ndg-step"><div class="ndg-txt"><b class="ndg-st">'.self::k($st['t']).'</b>';
     if(!empty($st['d']))echo '<p>'.self::k($st['d']).'</p>';
     if(!empty($st['list'])){echo '<ul>';foreach($st['list'] as $x)echo '<li>'.self::k($x).'</li>';echo '</ul>';}
     echo '</div>';
     if(!empty($st['img'])&&($u=self::img($st['img'])))echo '<figure class="ndg-fig"><a href="'.esc_url($u).'" class="ndg-zoom" aria-label="Phóng to hình"><img src="'.esc_url($u).'" alt="'.esc_attr(wp_strip_all_tags($st['t'])).'" loading="lazy" decoding="async"></a>'.(!empty($st['cap'])?'<figcaption>'.self::k($st['cap']).'</figcaption>':'').'</figure>';
     echo '</li>';
    }
    echo '</ol>';
    if(!empty($s['tips'])){echo '<div class="ndg-tip"><b>💡 Mẹo &amp; lưu ý</b><ul>';foreach($s['tips'] as $x)echo '<li>'.self::k($x).'</li>';echo '</ul></div>';}
    echo '<p class="ndg-up"><a href="#ndg-top">↑ Về mục lục</a></p></article>';
   }
   echo '</section>';
  }
  echo '<section class="ndg-help"><h2>Cần hỗ trợ thêm?</h2><p>Nếu làm theo hướng dẫn mà vẫn chưa được, hãy chụp màn hình và nhắn cho NHADATVN.VN qua Zalo/Fanpage, chúng tôi sẽ hướng dẫn trực tiếp.</p></section>';
  echo '</div><button type="button" class="ndg-totop" aria-label="Về đầu trang" hidden>↑<span>Đầu trang</span></button>';
  echo '<div class="ndg-lb" hidden><img alt=""><button type="button" aria-label="Đóng">✕</button></div>';
  echo '<style>'.self::css().'</style><script>'.self::js().'</script>';
  return ob_get_clean();
 }
 static function css(){return <<<CSS
.ndg{max-width:860px;margin:0 auto;padding:0 0 40px;color:#183146;font-size:16px;line-height:1.65}
.ndg-hero{background:linear-gradient(135deg,#0c2945,#0f6f6a);color:#fff;border-radius:22px;padding:26px 22px;margin:8px 0 18px}
.ndg-hero h1{color:#fff;font-size:26px;line-height:1.25;margin:0 0 8px}.ndg-hero p{margin:0;color:#d9f1ee}
.ndg-toc{display:grid;gap:10px;margin:0 0 26px}
.ndg-toc-role{background:#fff;border:1px solid #dfe9ee;border-radius:16px;padding:0;box-shadow:0 6px 18px #0b27330d}
.ndg-toc-role summary{cursor:pointer;list-style:none;display:flex;align-items:center;gap:10px;padding:14px 16px;font-weight:800;font-size:17px}
.ndg-toc-role summary::-webkit-details-marker{display:none}.ndg-toc-role summary::after{content:"▾";margin-left:auto;color:#5d7282}.ndg-toc-role[open] summary::after{content:"▴"}
.ndg-toc-role summary small{display:block;font-weight:500;font-size:13px;color:#5d7282;margin-left:4px}
.ndg-toc-role ol{margin:0;padding:0 16px 14px 40px;columns:2 260px;column-gap:24px}.ndg-toc-role li{margin:3px 0;break-inside:avoid}
.ndg-toc-role a,.ndg a{color:#007d74;font-weight:600}
.ndg-ico{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border-radius:12px;background:#e7f6f4;font-size:20px;flex:0 0 38px}
.ndg-role{margin:34px 0 0;scroll-margin-top:80px}
.ndg-role-h{display:flex;align-items:center;gap:10px;font-size:23px;margin:0 0 10px;padding:12px 14px;background:#f1f7f9;border-radius:16px}
.ndg-sec{background:#fff;border:1px solid #e0e9ef;border-radius:18px;padding:18px 16px 10px;margin:16px 0;scroll-margin-top:80px}
.ndg-sec h3{font-size:20px;margin:0 0 8px;color:#102b42}
.ndg-intro{color:#4f6676;margin:0 0 10px}
.ndg-steps{list-style:none;counter-reset:ndg;margin:0;padding:0}
.ndg-step{counter-increment:ndg;position:relative;padding:0 0 18px 44px;margin:0}
.ndg-step::before{content:counter(ndg);position:absolute;left:0;top:0;width:30px;height:30px;border-radius:50%;background:#008e83;color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;font-size:15px}
.ndg-step:not(:last-child)::after{content:"";position:absolute;left:14px;top:34px;bottom:4px;width:2px;background:#d6e8e5}
.ndg-st{display:block;font-size:16.5px;margin:2px 0 4px}
.ndg-txt p{margin:0 0 6px}.ndg-txt ul{margin:4px 0 8px;padding-left:20px}
.ndg-btn{display:inline-block;background:#fff3ee;border:1px solid #f7c6b3;color:#c2410c;border-radius:8px;padding:0 7px;font-weight:700;font-size:.93em;white-space:nowrap}
.ndg-fig{margin:8px 0 4px;max-width:330px}
.ndg-fig img{width:100%;height:auto;border-radius:16px;border:1px solid #d5e2e8;box-shadow:0 8px 22px #0b273318;display:block;background:#f4f8fa}
.ndg-fig figcaption{font-size:13px;color:#667b89;margin-top:5px}
.ndg-tip{background:#fff8e8;border:1px solid #f4dba6;border-radius:14px;padding:10px 14px;margin:4px 0 12px;font-size:15px}.ndg-tip ul{margin:4px 0 0;padding-left:20px}
.ndg-up{text-align:right;margin:0;font-size:14px}
.ndg-help{background:#eef8f7;border-radius:18px;padding:16px 18px;margin-top:26px}.ndg-help h2{font-size:20px;margin:0 0 6px}
.ndg-totop{position:fixed;right:14px;bottom:calc(86px + env(safe-area-inset-bottom));z-index:999;display:flex;flex-direction:column;align-items:center;justify-content:center;width:56px;height:56px;border-radius:50%;border:0;background:#0c2945;color:#fff;font-size:22px;font-weight:800;line-height:1;box-shadow:0 8px 22px #0b273355;cursor:pointer}
.ndg-totop[hidden]{display:none}
.ndg-totop span{font-size:9.5px;font-weight:700;margin-top:2px}
.ndg-lb{position:fixed;inset:0;background:#06121bdd;z-index:100000;display:flex;align-items:center;justify-content:center;padding:14px}
.ndg-lb[hidden]{display:none}.ndg-lb img{max-width:100%;max-height:100%;border-radius:12px}
.ndg-lb button{position:absolute;top:12px;right:12px;width:44px;height:44px;border-radius:50%;border:0;background:#fff;font-size:20px;cursor:pointer}
@media (min-width:760px){.ndg-step{display:grid;grid-template-columns:1fr 300px;gap:18px;align-items:start}.ndg-fig{margin:0}.ndg-totop{bottom:28px}}
@media (max-width:480px){.ndg-hero h1{font-size:22px}.ndg-sec{padding:16px 12px 8px}.ndg-step{padding-left:40px}.ndg-fig{max-width:100%}}
CSS;}
 static function js(){return <<<JS
(function(){var b=document.querySelector('.ndg-totop');if(b){var f=function(){b.hidden=window.scrollY<600;};addEventListener('scroll',f,{passive:true});f();b.addEventListener('click',function(){var t=document.getElementById('ndg-top');try{(t||document.body).scrollIntoView({behavior:'smooth',block:'start'});}catch(e){}scrollTo({top:0,behavior:'smooth'});});}
var lb=document.querySelector('.ndg-lb');if(lb){var im=lb.querySelector('img');document.querySelectorAll('.ndg-zoom').forEach(function(a){a.addEventListener('click',function(e){e.preventDefault();im.src=a.href;lb.hidden=false;});});lb.addEventListener('click',function(){lb.hidden=true;im.src='';});}})();
JS;}
}
NDVN_User_Guide::boot();
