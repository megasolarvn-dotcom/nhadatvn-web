<?php
/**
 * NHADATVN – thu hút môi giới giai đoạn đầu.
 *  - Bảng giá mới: Miễn phí 5 tin · Khởi đầu 49k · Chuyên nghiệp 149k · Văn phòng 399k (trả 3 tháng = giá 2 tháng).
 *  - Thành viên sáng lập: 100 suất, dùng Chuyên nghiệp miễn phí; đủ 10 tin được duyệt trong 30 ngày → giữ đủ 3 tháng + khóa giá trọn đời.
 *  - Giới thiệu: người được mời có 5 tin được duyệt → người mời +30 ngày gói Khởi đầu.
 *  - Điểm chất lượng tin (0–100): tin tốt được ưu tiên hiển thị, có nhãn "Tin chất lượng".
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Broker_Growth{
 const SLOTS=100;const MIGR='ndvn_growth_v1';
 /** Gói mới (gộp vào danh mục gói môi giới hiện có – NhaDep_AI_Legacy_Catalog). */
 static function plans(){return [
  'start30'=>['label'=>'Khởi đầu','price'=>49000,'days'=>30,'limit'=>20,'listing_days'=>60,'refresh_credits'=>5,'boosts'=>0,'tier'=>'start'],
  'pro30'=>['label'=>'Chuyên nghiệp','price'=>149000,'days'=>30,'limit'=>60,'listing_days'=>60,'refresh_credits'=>20,'boosts'=>2,'tier'=>'pro'],
  'office30'=>['label'=>'Văn phòng','price'=>399000,'days'=>30,'limit'=>200,'listing_days'=>90,'refresh_credits'=>50,'boosts'=>10,'tier'=>'office'],
  'start90'=>['label'=>'Khởi đầu 3 tháng','price'=>98000,'days'=>90,'limit'=>20,'listing_days'=>60,'refresh_credits'=>15,'boosts'=>0,'tier'=>'start'],
  'pro90'=>['label'=>'Chuyên nghiệp 3 tháng','price'=>298000,'days'=>90,'limit'=>60,'listing_days'=>60,'refresh_credits'=>60,'boosts'=>6,'tier'=>'pro'],
  'office90'=>['label'=>'Văn phòng 3 tháng','price'=>798000,'days'=>90,'limit'=>200,'listing_days'=>90,'refresh_credits'=>150,'boosts'=>30,'tier'=>'office'],
 ];}
 static function boot(){
  add_action('init',[__CLASS__,'migrate'],20);
  add_action('init',[__CLASS__,'capture_ref'],1);
  add_action('user_register',[__CLASS__,'on_register']);
  add_action('transition_post_status',[__CLASS__,'on_publish'],30,3);
  add_action('ndvn_member_approved',[__CLASS__,'on_member_approved'],10,3);
  add_filter('ndvn_member_price',[__CLASS__,'locked_price'],10,3);
  add_action('admin_post_ndvn_founder_join',[__CLASS__,'founder_join']);
  add_action('ndvn_growth_daily',[__CLASS__,'daily']);
  if(!wp_next_scheduled('ndvn_growth_daily'))wp_schedule_event(time()+600,'daily','ndvn_growth_daily');
  add_action('save_post_nd_property',[__CLASS__,'save_quality'],99);
  add_action('ndvn_growth_quality_backfill',[__CLASS__,'backfill']);
  add_action('ndvn_contact_badge',[__CLASS__,'contact_badge']);
  add_shortcode('ndvn_broker_pricing',[__CLASS__,'pricing']);
  add_shortcode('ndvn_referral',[__CLASS__,'referral_box']);
 }
 /** Một lần: ngừng bán 2 gói cũ (đơn cũ giữ nguyên), nâng tin miễn phí 3 → 5. */
 static function migrate(){
  if(get_option(self::MIGR))return;
  $c=get_option('nd_legacy_catalog_v1',[]);$c=is_array($c)?$c:[];
  foreach(['agent30','agent90'] as $k){$c['agent'][$k]=array_merge((array)($c['agent'][$k]??[]),['enabled'=>0]);}
  update_option('nd_legacy_catalog_v1',$c,false);
  $f=get_option('ndvn_free_listing_limit',null);if($f===null||$f===false||(int)$f<5)update_option('ndvn_free_listing_limit',5,false);
  update_option(self::MIGR,current_time('mysql'),false);
  if(!wp_next_scheduled('ndvn_growth_quality_backfill'))wp_schedule_single_event(time()+60,'ndvn_growth_quality_backfill');
 }
 static function money($v){return number_format((int)$v,0,',','.').'đ';}
 static function published($uid){global $wpdb;return (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='nd_property' AND post_status='publish' AND post_author=%d",$uid));}
 static function notify($uid,$title,$body,$url=''){if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$title,$body,$url?:home_url('/quyen-loi-cua-toi/'));}
 /** Cấp/khối quyền lợi gói môi giới trực tiếp (dùng cho sáng lập & thưởng giới thiệu). */
 static function grant($uid,$days,$limit,$listing_days,$refresh=0,$tier=''){
  $now=time();$old=(int)get_user_meta($uid,'_nd_agent_expires',true);$active=$old>$now;$cur=(int)get_user_meta($uid,'_nd_agent_limit',true);
  $end=max($now,$old)+$days*DAY_IN_SECONDS;update_user_meta($uid,'_nd_agent_expires',$end);
  update_user_meta($uid,'_nd_agent_limit',($active&&$cur===0&&metadata_exists('user',$uid,'_nd_agent_limit'))?0:($active?max($cur,$limit):$limit)); // đang có gói không giới hạn → giữ
  update_user_meta($uid,'_nd_agent_listing_days',$active?max((int)get_user_meta($uid,'_nd_agent_listing_days',true),$listing_days):$listing_days);
  if($refresh&&class_exists('NhaDep_AI_Listing_Entitlements'))NhaDep_AI_Listing_Entitlements::grant_refreshes($uid,$refresh,$end);
  if($tier)self::set_tier($uid,$tier,$end);
  return $end;
 }
 static function set_tier($uid,$tier,$until){$rank=['start'=>1,'pro'=>2,'office'=>3];$cur=get_user_meta($uid,'_ndvn_tier',true);$cu=(int)get_user_meta($uid,'_ndvn_tier_until',true);
  if(!$cur||$cu<time()||($rank[$tier]??0)>=($rank[$cur]??0)){update_user_meta($uid,'_ndvn_tier',$tier);}update_user_meta($uid,'_ndvn_tier_until',max($cu,$until));}
 static function tier($uid){return (int)get_user_meta($uid,'_ndvn_tier_until',true)>time()?(string)get_user_meta($uid,'_ndvn_tier',true):'';}
 static function badge_active($uid){return in_array(self::tier($uid),['pro','office'],true);}
 /** Gọi từ NhaDep_AI_Monetization::decide() khi duyệt đơn gói. */
 static function on_member_approved($uid,$plan,$order){
  $p=self::plans()[$plan]??null;if(!$p)return;
  if(!empty($p['boosts']))update_user_meta($uid,'_nd_bc_credits',max(0,(int)get_user_meta($uid,'_nd_bc_credits',true))+(int)$p['boosts']);
  self::set_tier($uid,$p['tier'],(int)get_user_meta($uid,'_nd_agent_expires',true));
 }

 /* ------------------------------------------------ Thành viên sáng lập ------------------------------------------------ */
 static function founders_used(){global $wpdb;return (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->usermeta} WHERE meta_key='_ndvn_founder' AND meta_value IN ('trial','confirmed')");}
 static function founder($uid){return (string)get_user_meta($uid,'_ndvn_founder',true);}
 static function founder_join(){
  $uid=get_current_user_id();if(!$uid||!check_admin_referer('ndvn_founder','_nf'))wp_die('Không hợp lệ.',403);
  $back=home_url('/goi-thuong-mai/');
  if(self::founder($uid)!==''){wp_safe_redirect(add_query_arg('nd_founder','already',$back));exit;}
  global $wpdb;$lock='ndvn_founder_lock';if(!$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options}(option_name,option_value,autoload) VALUES(%s,%s,'no')",$lock,(string)time()))){$t=(int)get_option($lock);if($t&&$t<time()-120){delete_option($lock);}wp_safe_redirect(add_query_arg('nd_founder','busy',$back));exit;}
  try{
   if(self::founders_used()>=self::SLOTS){wp_safe_redirect(add_query_arg('nd_founder','full',$back));exit;}
   update_user_meta($uid,'_ndvn_founder','trial');update_user_meta($uid,'_ndvn_founder_at',time());update_user_meta($uid,'_ndvn_founder_no',self::founders_used());
   $p=self::plans()['pro30'];$end=self::grant($uid,30,$p['limit'],$p['listing_days'],0,'pro');if(class_exists('NDVN_Plan_Status'))NDVN_Plan_Status::founder_grant($uid,$end,$p);
  }finally{delete_option($lock);}
  self::notify($uid,'Chào mừng thành viên sáng lập!','Bạn đang dùng gói Chuyên nghiệp miễn phí, đã có 2 lượt đẩy tin và 20 lượt làm mới. Đăng đủ 10 tin được duyệt trong 30 ngày để giữ quyền lợi 3 tháng và giá 149.000đ/tháng trọn đời.');
  wp_safe_redirect(add_query_arg('nd_founder','joined',$back));exit;
 }
 static function founder_check($uid){
  if(self::founder($uid)!=='trial')return;$at=(int)get_user_meta($uid,'_ndvn_founder_at',true);
  if(self::published($uid)>=10){update_user_meta($uid,'_ndvn_founder','confirmed');$end=$at+90*DAY_IN_SECONDS;$cur=(int)get_user_meta($uid,'_nd_agent_expires',true);
   if($end>$cur){update_user_meta($uid,'_nd_agent_expires',$end);}self::set_tier($uid,'pro',max($end,$cur));
   self::notify($uid,'Đã xác nhận Thành viên sáng lập','Bạn có 10 tin được duyệt – gói Chuyên nghiệp miễn phí đến '.wp_date('d/m/Y',max($end,$cur)).' và giá 149.000đ/tháng được giữ trọn đời.');}
  elseif($at&&$at<time()-30*DAY_IN_SECONDS){update_user_meta($uid,'_ndvn_founder','lapsed');self::notify($uid,'Hết thời gian dùng thử sáng lập','Chưa đủ 10 tin được duyệt trong 30 ngày nên quyền lợi sáng lập dừng lại. Bạn vẫn có thể đăng ký gói Khởi đầu 49.000đ/tháng.');}
 }
 /** Khóa giá cho thành viên sáng lập đã xác nhận. */
 static function locked_price($price,$plan,$uid){if(self::founder($uid)==='confirmed'){if($plan==='pro30')return min((int)$price,149000);if($plan==='pro90')return min((int)$price,298000);}return $price;}

 /* ------------------------------------------------ Giới thiệu ------------------------------------------------ */
 static function ref_code($uid){return 'U'.base_convert((string)($uid*7+1000),10,36);}
 static function ref_uid($code){if(!preg_match('/^U([0-9a-z]+)$/i',(string)$code,$m))return 0;$n=(int)base_convert(strtolower($m[1]),36,10)-1000;return ($n>0&&$n%7===0&&get_userdata($n/7))?(int)($n/7):0;}
 static function ref_link($uid){return class_exists('NDVN_Invite')?NDVN_Invite::url($uid):add_query_arg('ref',self::ref_code($uid),home_url('/dang-ky/'));}
 static function capture_ref(){if(empty($_GET['ref'])||is_user_logged_in()||headers_sent())return;$u=self::ref_uid(sanitize_text_field(wp_unslash($_GET['ref'])));if($u)setcookie('ndvn_ref',(string)$u,time()+30*DAY_IN_SECONDS,COOKIEPATH?:'/',COOKIE_DOMAIN,is_ssl(),true);}
 static function on_register($uid){$r=isset($_COOKIE['ndvn_ref'])?absint($_COOKIE['ndvn_ref']):0;if($r&&$r!==$uid&&get_userdata($r))update_user_meta($uid,'_ndvn_referred_by',$r);}
 static function on_publish($new,$old,$post){
  if($new!=='publish'||$old==='publish'||$post->post_type!=='nd_property')return;$uid=(int)$post->post_author;
  self::founder_check($uid);
  $r=(int)get_user_meta($uid,'_ndvn_referred_by',true);
  if($r&&!get_user_meta($uid,'_ndvn_ref_rewarded',true)&&self::published($uid)>=5){
   update_user_meta($uid,'_ndvn_ref_rewarded',time());$p=self::plans()['start30'];$end=self::grant($r,30,$p['limit'],$p['listing_days'],5,'start');
   update_user_meta($r,'_ndvn_ref_count',(int)get_user_meta($r,'_ndvn_ref_count',true)+1);
   $u=get_userdata($uid);self::notify($r,'Bạn được tặng 30 ngày gói Khởi đầu','Người bạn giới thiệu ('.($u?$u->display_name:'thành viên mới').') đã có 5 tin được duyệt. Quyền lợi có hiệu lực đến '.wp_date('d/m/Y',$end).'.');
  }
 }
 static function daily(){global $wpdb;foreach($wpdb->get_col("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='_ndvn_founder' AND meta_value='trial' LIMIT 500") as $u)self::founder_check((int)$u);}

 /* ------------------------------------------------ Điểm chất lượng tin ------------------------------------------------ */
 /** @return array{0:int,1:string[]} điểm và gợi ý cải thiện */
 static function quality($id){
  $s=0;$tips=[];
  $imgs=count(array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[]))))));
  if($imgs>=5)$s+=30;elseif($imgs>=3){$s+=20;$tips[]='thêm '.(5-$imgs).' ảnh (đủ 5 ảnh)';}elseif($imgs>=1){$s+=10;$tips[]='thêm ảnh (đủ 5 ảnh)';}else $tips[]='thêm ảnh thực tế';
  $lat=get_post_meta($id,'_nd_lat',true);if($lat!==''&&is_numeric($lat)&&(float)$lat!=0.0)$s+=15;else $tips[]='ghim vị trí trên bản đồ';
  if(trim((string)get_post_meta($id,'_nd_legal',true))!=='')$s+=15;else $tips[]='ghi pháp lý (sổ hồng, sổ đỏ…)';
  $dl=mb_strlen(trim(wp_strip_all_tags((string)get_post_field('post_content',$id))));if($dl>=300)$s+=15;elseif($dl>=150){$s+=10;$tips[]='viết mô tả chi tiết hơn (300 ký tự)';}else $tips[]='viết mô tả chi tiết hơn (300 ký tự)';
  $hasWard=false;foreach((array)get_the_terms($id,'nd_location') as $t)if($t&&!is_wp_error($t)&&$t->parent)$hasWard=true;if($hasWard)$s+=10;else $tips[]='chọn phường/xã';
  if(trim((string)get_post_meta($id,'_nd_address',true))!=='')$s+=5;else $tips[]='nhập địa chỉ/đường';
  $extra=0;foreach(['_nd_width','_nd_length','_nd_frontage','_nd_road_width','_nd_bedrooms','_nd_bathrooms'] as $k)if((float)get_post_meta($id,$k,true)>0)$extra++;
  if($extra>=2)$s+=10;else $tips[]='nhập kích thước, đường trước nhà hoặc số phòng';
  return [min(100,$s),$tips];
 }
 static function save_quality($id){if(wp_is_post_revision($id)||get_post_type($id)!=='nd_property')return;[$q]=self::quality($id);update_post_meta($id,'_nd_quality',$q);}
 static function backfill(){global $wpdb;$ids=$wpdb->get_col("SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_nd_quality' WHERE p.post_type='nd_property' AND p.post_status IN ('publish','pending','draft') AND m.meta_id IS NULL LIMIT 300");
  foreach($ids as $id)self::save_quality((int)$id);if(count($ids)===300)wp_schedule_single_event(time()+120,'ndvn_growth_quality_backfill');}
 static function quality_badge($id){$q=(int)get_post_meta($id,'_nd_quality',true);return ((int)get_post_meta($id,'_nd_paid_boost_until',true)>time()?'<span class="nd-boost-label" title="Tin đang được đẩy">↑ Tin nổi bật</span>':'').($q>=70?'<span class="nd-quality-label" title="Tin đầy đủ ảnh, vị trí, pháp lý">✓ Tin chất lượng</span>':'');}
 /** Dòng điểm chất lượng trên thẻ "Tin của tôi". */
 static function quality_line($id){[$q,$tips]=self::quality($id);$cls=$q>=70?'is-good':($q>=40?'is-mid':'is-low');
  return '<div class="nd-quality-line '.$cls.'"><b>Chất lượng tin '.$q.'/100</b>'.($q>=70?' · được ưu tiên hiển thị':($tips?' · để lên ưu tiên: '.esc_html(implode(', ',array_slice($tips,0,3))):'')).'</div>';}
 static function contact_badge($id){$a=(int)get_post_field('post_author',$id);if(!$a)return;
  if(self::founder($a)==='confirmed')echo '<span class="nd-agent-badge is-founder">★ Thành viên sáng lập</span>';elseif(self::badge_active($a))echo '<span class="nd-agent-badge">✓ Môi giới xác thực</span>';}

 /* ------------------------------------------------ Giao diện ------------------------------------------------ */
 static function referral_box(){
  if(!is_user_logged_in())return '';$uid=get_current_user_id();$link=self::ref_link($uid);$n=(int)get_user_meta($uid,'_ndvn_ref_count',true);
  return '<section class="nd-grow-ref" id="gioi-thieu"><div><h3>Giới thiệu bạn bè – nhận 30 ngày miễn phí</h3><p>Gửi link này cho môi giới khác. Khi họ có <b>5 tin được duyệt</b>, bạn được tặng <b>30 ngày gói Khởi đầu</b> (không giới hạn số lần).'.($n?' Đã nhận thưởng: <b>'.$n.' lần</b>.':'').'</p></div><div class="nd-grow-copy"><input readonly value="'.esc_attr($link).'" aria-label="Link giới thiệu" onclick="this.select()"><button type="button" onclick="var i=this.previousElementSibling;i.select();(navigator.clipboard?navigator.clipboard.writeText(i.value):Promise.reject()).then(()=>{this.textContent=\'Đã chép\'}).catch(()=>{document.execCommand(\'copy\');this.textContent=\'Đã chép\'})">Sao chép</button><button type="button" class="nd-grow-share" data-link="'.esc_attr($link).'" data-msg="'.esc_attr(class_exists('NDVN_Invite')?NDVN_Invite::message($uid):$link).'" onclick="ndvnRefShare(this)">Gửi Zalo</button></div><p class="nd-grow-sharemsg" hidden></p><script>function ndvnRefShare(b){var t=b.dataset.msg||b.dataset.link,m=b.closest(\'.nd-grow-ref\').querySelector(\'.nd-grow-sharemsg\');if(navigator.share){navigator.share({text:t}).catch(function(){});return;}var done=function(){m.hidden=false;m.textContent=\'Đã chép lời mời kèm link. Zalo đang mở – chọn người nhận rồi dán (Ctrl+V) để gửi.\';window.open(\'https://chat.zalo.me/\',\'_blank\',\'noopener\');};(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(done).catch(function(){var i=b.parentNode.querySelector(\'input\');i.value=t;i.select();document.execCommand(\'copy\');i.value=b.dataset.link;done();});}</script></section>';
 }
 static function pricing(){
  $uid=get_current_user_id();$P=self::plans();if(class_exists('NhaDep_AI_Legacy_Catalog')){$L=NhaDep_AI_Legacy_Catalog::plans('agent');foreach($P as $k=>$v)if(isset($L[$k]))$P[$k]=array_merge($v,array_intersect_key($L[$k],array_flip(['price','limit','listing_days','refresh_credits'])));}$free=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::free_limit():5;
  $left=max(0,self::SLOTS-self::founders_used());$fs=$uid?self::founder($uid):'';
  $flash=['joined'=>'Chúc mừng! Bạn đã là thành viên sáng lập – gói Chuyên nghiệp đã được kích hoạt.','already'=>'Bạn đã tham gia chương trình sáng lập.','full'=>'Rất tiếc, 100 suất sáng lập đã hết.','busy'=>'Hệ thống đang xử lý, vui lòng thử lại.'];
  $f=sanitize_key($_GET['nd_founder']??'');
  $h='<section class="nd-grow">'.(isset($flash[$f])?'<p class="nd-alert" role="status">'.esc_html($flash[$f]).'</p>':'');
  if($uid&&class_exists('NDVN_Plan_Status'))$h.=NDVN_Plan_Status::box($uid,'pricing');
  // Banner sáng lập
  $h.='<div class="nd-grow-founder"><div><span class="nd-grow-kicker">Chương trình thành viên sáng lập · còn '.$left.'/'.self::SLOTS.' suất</span><h2>Dùng gói Chuyên nghiệp <u>miễn phí 3 tháng</u>, sau đó giữ giá 149.000đ/tháng trọn đời</h2><p>Đăng ký ngay để dùng thử. Trong 30 ngày có <b>10 tin được duyệt</b> → giữ đủ 3 tháng và khóa giá vĩnh viễn, có nhãn ★ Thành viên sáng lập trên tin.</p></div>';
  if(!$uid)$h.='<a class="nd-grow-cta" href="'.esc_url(home_url('/dang-ky/')).'">Tạo tài khoản & nhận suất</a>';
  elseif($fs==='trial'){$n=self::published($uid);$h.='<div class="nd-grow-prog"><b>Bạn đang dùng thử sáng lập</b><span>'.$n.'/10 tin được duyệt</span><i><em style="width:'.min(100,$n*10).'%"></em></i><a href="'.esc_url(home_url('/dang-tin/')).'">Đăng tin tiếp →</a></div>';}
  elseif($fs==='confirmed')$h.='<div class="nd-grow-prog is-done"><b>★ Bạn là thành viên sáng lập</b><span>Giá Chuyên nghiệp 149.000đ/tháng được khóa trọn đời.</span></div>';
  elseif($fs==='lapsed')$h.='<div class="nd-grow-prog"><b>Suất dùng thử đã kết thúc</b><span>Đăng ký gói Khởi đầu chỉ 49.000đ/tháng.</span></div>';
  elseif($left>0)$h.='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_founder_join">'.wp_nonce_field('ndvn_founder','_nf',true,false).'<button class="nd-grow-cta">Nhận suất sáng lập</button></form>';
  else $h.='<div class="nd-grow-prog"><b>Đã hết suất sáng lập</b></div>';
  $h.='</div>';
  // Bảng giá
  $h.='<div class="nd-grow-head"><h2>Bảng giá đăng tin cho môi giới</h2><div class="nd-grow-toggle" role="tablist"><input type="radio" name="ndgp" id="ndgp1" checked><label for="ndgp1">Theo tháng</label><input type="radio" name="ndgp" id="ndgp3"><label for="ndgp3">3 tháng <em>tặng 1 tháng</em></label></div></div>';
  $cards=[['free',null,null],['start',$P['start30'],$P['start90']],['pro',$P['pro30'],$P['pro90']],['office',$P['office30'],$P['office90']]];
  $feat=['free'=>['Đăng '.$free.' tin cùng lúc','Duyệt tự động trong vài giây','Trang cá nhân môi giới','Quản lý khách quan tâm (CRM)'],
   'start'=>['Đăng <b>20 tin</b> cùng lúc','Tin hiển thị <b>suốt thời gian gói còn hạn</b>','5 lượt làm mới tin / tháng','Mọi tính năng gói Miễn phí'],
   'pro'=>['Đăng <b>60 tin</b> cùng lúc','Tin hiển thị <b>suốt thời gian gói còn hạn</b>','20 lượt làm mới / tháng','<b>2 lượt đẩy tin 48 giờ</b> / tháng','Nhãn <b>✓ Môi giới xác thực</b> trên tin','Mọi tính năng gói Khởi đầu'],
   'office'=>['Đăng <b>200 tin</b> cùng lúc','Tin hiển thị <b>suốt thời gian gói còn hạn</b>','50 lượt làm mới / tháng','<b>10 lượt đẩy tin</b> / tháng','Nhãn ✓ Môi giới xác thực','Đăng hàng loạt từ file Excel']];
  if(class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open())$feat=[
   'free'=>['Đăng tin <b>không giới hạn</b>','Tin <b>không hết hạn</b>','Duyệt tự động trong vài giây','Làm mới miễn phí 7 ngày/lần','Trang cá nhân & quản lý khách (CRM)'],
   'start'=>['<b>Ưu tiên hiển thị</b> trên tin miễn phí','5 lượt làm mới tin / tháng','Mọi quyền lợi gói Miễn phí'],
   'pro'=>['<b>Ưu tiên hiển thị cao hơn</b> trong tìm kiếm','20 lượt làm mới / tháng','<b>2 lượt đẩy tin lên đầu 48 giờ</b> / tháng','Nhãn <b>✓ Môi giới xác thực</b> trên tin','Mọi quyền lợi gói Khởi đầu'],
   'office'=>['<b>Ưu tiên hiển thị cao nhất</b>','50 lượt làm mới / tháng','<b>10 lượt đẩy tin</b> / tháng','Nhãn ✓ Môi giới xác thực','Đăng hàng loạt từ file Excel']];
  $name=['free'=>'Miễn phí','start'=>'Khởi đầu','pro'=>'Chuyên nghiệp','office'=>'Văn phòng'];$sub=['free'=>'Đăng thoải mái','start'=>'Môi giới cá nhân','pro'=>'Đăng tin thường xuyên','office'=>'Văn phòng, sàn nhỏ'];
  $h.='<div class="nd-grow-grid">';
  $cur=($uid&&class_exists('NDVN_Plan_Status'))?NDVN_Plan_Status::current($uid):null;$curTier=$cur['tier']??'';
  foreach($cards as [$k,$m,$q]){$st=$k==='free'?($cur?'lower':''):($curTier?NDVN_Plan_Status::card_state($uid,$k):'');$pop=$k==='pro'&&!$curTier;$h.='<article class="nd-grow-plan'.($pop?' is-pop':'').($st?' is-'.$st:'').'">'.($st==='current'?'<span class="nd-grow-pop is-cur">✓ Gói bạn đang dùng</span>':($pop?'<span class="nd-grow-pop">Phổ biến nhất</span>':'')).'<h3>'.$name[$k].'</h3><small>'.$sub[$k].'</small>';
   if(!$m)$h.='<div class="nd-grow-price"><b>0đ</b><span>mãi mãi</span></div>';
   else{$mp=(int)apply_filters('ndvn_member_price',$m['price'],$k.'30',$uid);$qp=(int)apply_filters('ndvn_member_price',$q['price'],$k.'90',$uid);
    $h.='<div class="nd-grow-price p1"><b>'.self::money($mp).'</b><span>/tháng</span></div><div class="nd-grow-price p3"><b>'.self::money($qp).'</b><span>/3 tháng · ≈'.self::money(round($qp/3,-3)).'/tháng</span></div>';}
   $h.='<ul>';foreach($feat[$k] as $x)$h.='<li>'.$x.'</li>';$h.='</ul>';
   if($st==='current')$h.='<p class="nd-grow-state">Đang dùng đến <b>'.esc_html(wp_date('d/m/Y',$cur['until'])).'</b>. Mua thêm để cộng dồn thời hạn.</p>';
   if($st==='lower'){$h.='<p class="nd-grow-state is-muted">'.($k==='free'?'Đã bao gồm trong gói của bạn.':'Bạn đang dùng gói cao hơn ('.esc_html(NDVN_Plan_Status::NAME[$curTier]??'').').').'</p>';}
   elseif(!$m)$h.=$uid?'<a class="nd-grow-btn is-ghost" href="'.esc_url(home_url('/dang-tin/')).'">Đăng tin ngay</a>':'<a class="nd-grow-btn is-ghost" href="'.esc_url(home_url('/dang-ky/')).'">Tạo tài khoản</a>';
   elseif(class_exists('NhaDep_AI_Commerce_Experience')){$h.='<div class="p1">'.NhaDep_AI_Commerce_Experience::purchase_form($k.'30','legacy',['label'=>'Gói '.$m['label'],'price'=>$mp,'days'=>30,'cta'=>$st==='current'?'Gia hạn gói':($st==='upgrade'?'Nâng cấp gói':'')],$pop||$st==='upgrade').'</div><div class="p3">'.NhaDep_AI_Commerce_Experience::purchase_form($k.'90','legacy',['label'=>'Gói '.$q['label'],'price'=>$qp,'days'=>90,'cta'=>$st==='current'?'Gia hạn gói':($st==='upgrade'?'Nâng cấp gói':'')],$pop||$st==='upgrade').'</div>';}
   $h.='</article>';}
  $h.='</div>';
  $h.='<ul class="nd-grow-promise"><li><b>Tin bị trả về không tính vào hạn mức</b> – chỉ tin đang hiển thị và đang chờ duyệt mới tính.</li><li><b>Tin chất lượng được ưu tiên</b> – tin đủ 5 ảnh, có bản đồ, pháp lý và mô tả rõ được xếp trên, không cần trả thêm tiền.</li><li><b>Không tự gia hạn</b> – hết gói, tin cũ vẫn giữ, chỉ không đăng thêm vượt hạn mức miễn phí.</li></ul>';
  $h.=self::referral_box();
  $h.='<section class="nd-grow-move"><div><h3>Chuyển cả kho tin sang chỉ vài phút</h3><p>Dán một lúc nhiều bài (từ Zalo, Facebook, trang khác) hoặc tải file Excel – hệ thống tự tách từng tin, tự đọc giá, diện tích, khu vực, kiểm tra và duyệt ngay. Tối đa 50 tin mỗi lần.</p></div><div class="nd-grow-movebtn"><a class="nd-grow-btn" href="'.esc_url(home_url('/dang-nhieu-tin/')).'">Đăng nhiều tin một lần</a><a class="nd-grow-btn is-ghost" href="'.esc_url(home_url('/dang-tin/')).'">Đăng nhanh 1 tin</a></div></section>';
  return $h.'</section>';
 }
}
NDVN_Broker_Growth::boot();
