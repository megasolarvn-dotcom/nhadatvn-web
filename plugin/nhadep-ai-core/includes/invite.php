<?php
/** NHADATVN – trang mời đăng ký /moi/{MÃ}/ : link ngắn, ảnh xem trước đẹp khi gửi qua Zalo/Facebook, ghi nhận người giới thiệu. */
if(!defined('ABSPATH'))exit;
final class NDVN_Invite{
 const RW='ndvn_invite_rw_1';
 static function boot(){
  add_action('init',[__CLASS__,'rewrite'],5);
  add_filter('query_vars',function($v){$v[]='ndvn_invite';return $v;});
  add_action('template_redirect',[__CLASS__,'render'],0);
 }
 static function rewrite(){
  add_rewrite_rule('^moi/([A-Za-z0-9]{2,12})/?$','index.php?ndvn_invite=$matches[1]','top');
  if(get_option(self::RW)!=='1'){flush_rewrite_rules(false);update_option(self::RW,'1',false);}
 }
 static function url($uid){return home_url('/moi/'.(class_exists('NDVN_Broker_Growth')?NDVN_Broker_Growth::ref_code($uid):'').'/');}
 static function name($uid){$n=trim((string)get_user_meta($uid,'_nd_brand_name',true));if($n==='')$n=trim((string)get_userdata($uid)->display_name);return $n;}
 /** Nội dung tin nhắn mời (dùng cho nút Gửi Zalo / chia sẻ). */
 static function message($uid){
  return "🏡 Mời anh/chị đăng tin nhà đất MIỄN PHÍ trên NHADATVN.VN\n"
   .(class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open()?"✅ Đăng tin không giới hạn, tin không hết hạn – duyệt tự động trong vài giây\n":"✅ 5 tin miễn phí – duyệt tự động trong vài giây\n")
   ."✅ Dán tin từ Zalo, Facebook – hệ thống tự điền giá, diện tích, vị trí\n"
   ."✅ Trang môi giới riêng, quản lý khách, gói chỉ từ 49.000đ/tháng\n"
   ."👉 Đăng ký tại: ".self::url($uid);
 }
 static function render(){
  $code=(string)get_query_var('ndvn_invite');if($code===''||!class_exists('NDVN_Broker_Growth'))return;
  $uid=NDVN_Broker_Growth::ref_uid($code);
  if(!$uid){wp_safe_redirect(home_url('/dang-ky/'),302);exit;}
  if(!is_user_logged_in()&&!headers_sent())setcookie('ndvn_ref',(string)$uid,time()+30*DAY_IN_SECONDS,COOKIEPATH?:'/',COOKIE_DOMAIN,is_ssl(),true);
  $name=self::name($uid);$reg=add_query_arg('ref',NDVN_Broker_Growth::ref_code($uid),home_url('/dang-ky/'));
  $title=($name?$name.' mời bạn ':'Mời bạn ').'đăng tin nhà đất MIỄN PHÍ trên NHADATVN.VN';
  $desc=(class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open()?'Đăng tin miễn phí không giới hạn':'5 tin miễn phí').', duyệt tự động trong vài giây. Dán tin từ Zalo/Facebook là hệ thống tự điền giá, diện tích, vị trí. Gói môi giới chỉ từ 49.000đ/tháng.';
  $img=plugins_url('assets/og-moi-dang-tin.jpg',dirname(__DIR__).'/nhadep-ai-core.php');$logo=get_template_directory_uri().'/nhadatvn-logo.png';$self=self::url($uid);
  $free=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::free_limit():5;
  $count=(int)wp_count_posts('nd_property')->publish;
  status_header(200);nocache_headers();header('Content-Type: text/html; charset=utf-8');
  ?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,follow">
<title><?php echo esc_html($title); ?></title><meta name="description" content="<?php echo esc_attr($desc); ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="NHADATVN.VN"><meta property="og:locale" content="vi_VN">
<meta property="og:title" content="<?php echo esc_attr($title); ?>"><meta property="og:description" content="<?php echo esc_attr($desc); ?>"><meta property="og:url" content="<?php echo esc_url($self); ?>">
<meta property="og:image" content="<?php echo esc_url($img); ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="Đăng tin nhà đất miễn phí trên NHADATVN.VN"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?php echo esc_url(get_site_icon_url(64)?:$logo); ?>">
<style>
:root{--t:#008e83;--n:#0c243d;--c:#ff6b4a;--y:#ffc23d}*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f4f9fa;color:var(--n)}
.w{max-width:560px;margin:0 auto;padding:16px}.top{display:flex;justify-content:center;padding:6px 0 14px}.top img{height:44px;width:auto}
.hero{background:linear-gradient(135deg,#008e83,#0c3c5a);color:#fff;border-radius:22px;padding:26px 22px;position:relative;overflow:hidden}
.hero:after{content:"";position:absolute;right:-60px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.08)}
.who{display:inline-block;background:rgba(255,255,255,.15);border-radius:999px;padding:6px 14px;font-size:.9rem;margin-bottom:12px}
h1{margin:0;font-size:1.9rem;line-height:1.2}h1 b{display:block;color:var(--y);font-size:2.3rem}
.hero p{margin:12px 0 0;opacity:.92;line-height:1.5}
.cta{display:block;text-align:center;background:var(--c);color:#fff;text-decoration:none;font-weight:800;font-size:1.1rem;padding:16px;border-radius:14px;margin:18px 0 0;box-shadow:0 8px 20px rgba(255,107,74,.35)}
.list{list-style:none;margin:16px 0 0;padding:0;display:grid;gap:10px}
.list li{background:#fff;border:1px solid #e4ebef;border-radius:14px;padding:14px 14px 14px 56px;position:relative;line-height:1.45}
.list li:before{content:attr(data-i);position:absolute;left:14px;top:13px;width:30px;height:30px;border-radius:9px;background:#e6f8f4;display:grid;place-items:center;font-size:1.05rem}
.list b{display:block}.list span{color:#657687;font-size:.92rem}
.stat{display:flex;gap:10px;margin-top:14px}.stat div{flex:1;background:#fff;border:1px solid #e4ebef;border-radius:14px;padding:12px;text-align:center}.stat b{display:block;font-size:1.3rem;color:var(--t)}.stat span{font-size:.8rem;color:#657687}
.sec{display:block;text-align:center;margin:14px 0 0;color:var(--t);font-weight:700;text-decoration:none}
.note{text-align:center;color:#657687;font-size:.8rem;margin:18px 0 6px}
</style></head><body><main class="w">
<div class="top"><a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url($logo); ?>" alt="NHADATVN.VN" width="158" height="44"></a></div>
<section class="hero"><?php if($name)echo '<span class="who">👋 '.esc_html($name).' mời bạn</span>'; ?>
<h1>Đăng tin nhà đất <b>MIỄN PHÍ</b></h1><p>Kênh mua bán, cho thuê nhà đất – đăng nhanh, duyệt tự động, khách tìm theo phường/xã mới 2025.</p>
<a class="cta" href="<?php echo esc_url($reg); ?>">Đăng ký miễn phí ngay →</a></section>
<ul class="list">
<li data-i="🎁"><b><?php echo (int)$free; ?> tin miễn phí, không cần thẻ</b><span>Tin đạt quy chế được duyệt tự động trong vài giây.</span></li>
<li data-i="⚡"><b>Dán tin là xong</b><span>Dán bài từ Zalo, Facebook hoặc tải file Excel – hệ thống tự điền giá, diện tích, vị trí. Đăng tới 50 tin một lần.</span></li>
<li data-i="👤"><b>Trang môi giới riêng</b><span>Gom toàn bộ tin của bạn vào một trang đẹp để gửi khách, có nút gọi và Zalo.</span></li>
<li data-i="💰"><b>Gói môi giới chỉ từ 49.000đ/tháng</b><span>Thêm tin, làm mới tin, tin nổi bật – rẻ, không tự gia hạn.</span></li>
</ul>
<?php if($count>20)echo '<div class="stat"><div><b>'.number_format($count,0,',','.').'</b><span>tin đang đăng</span></div><div><b>34</b><span>tỉnh, thành</span></div><div><b>0đ</b><span>để bắt đầu</span></div></div>'; ?>
<a class="cta" href="<?php echo esc_url($reg); ?>">Tạo tài khoản miễn phí</a>
<a class="sec" href="<?php echo esc_url(home_url('/')); ?>">Xem nhà đất đang đăng →</a>
<p class="note">© NHADATVN.VN – Công ty TNHH Quảng Cáo Trực Tuyến SEO</p>
</main></body></html><?php
  exit;
 }
}
NDVN_Invite::boot();
