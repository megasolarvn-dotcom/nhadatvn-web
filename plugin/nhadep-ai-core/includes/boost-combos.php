<?php
/** Paid boost credits: admin-reviewed orders; user-scheduled boost execution. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Boost_Combos {
 const ORDER='nd_boost_combo_order';
 const SCHEDULE='nd_boost_schedule';
 const DEFAULTS=['combo3'=>['name'=>'Combo 3 lượt đẩy','price'=>99000,'credits'=>3], 'combo6'=>['name'=>'Combo 6 lượt đẩy','price'=>179000,'credits'=>6]];
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets']);
  add_shortcode('nd_boost_combos',[__CLASS__,'catalog']);
  add_shortcode('nd_boost_wallet',[__CLASS__,'wallet']);
  add_action('admin_post_nd_bc_order',[__CLASS__,'order']);
  add_action('admin_post_nd_bc_decide',[__CLASS__,'decide']);
  add_action('admin_post_nd_bc_schedule',[__CLASS__,'schedule']);
  add_action('nd_bc_run',[__CLASS__,'execute'],10,1);
  add_action('admin_post_nd_bc_prices',[__CLASS__,'save_prices']);
  add_action('admin_post_nd_bc_requeue',[__CLASS__,'requeue']);
 }
 static function assets(){if(is_page(['combo-day-tin','luot-day-cua-toi','dieu-hanh'])){ $path=dirname(__DIR__).'/assets/boost-combos.css';wp_enqueue_style('nd-boost-combos',plugins_url('assets/boost-combos.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($path));}}
 static function register(){
  register_post_type(self::ORDER,['label'=>'Đơn combo đẩy tin','public'=>false,'show_ui'=>false,'supports'=>['title']]);
  register_post_type(self::SCHEDULE,['label'=>'Lịch đẩy tin','public'=>false,'show_ui'=>false,'supports'=>['title']]);
 }
 static function can_manage(){return current_user_can('manage_options')||current_user_can('nd_manage_packages');}
 static function can_pay(){return current_user_can('manage_options')||current_user_can('nd_review_payments');}
 static function packages(){
  $configured=get_option('nd_bc_catalog_v1',[]);$plans=[];
  foreach(self::DEFAULTS as $key=>$default){$plans[$key]=$default;$value=isset($configured[$key])?(int)$configured[$key]:$default['price'];$plans[$key]['price']=max(0,min(100000000,$value));}
  return $plans;
 }
 static function redirect($path,$message){wp_safe_redirect(add_query_arg('nd_bc',sanitize_key($message),home_url($path)));exit;}
 static function own($property,$uid){return $property>0&&get_post_type($property)==='nd_property'&&get_post_status($property)==='publish'&&(int)get_post_field('post_author',$property)===$uid;}
 static function balance($uid){return max(0,(int)get_user_meta($uid,'_nd_bc_credits',true));}
 // Both credit grants and reservations use the same per-user lock. Never mutate wallet without it.
 /* fix-qa: same option name, now via the shared atomic lock (stale >2 min can be taken over; released at shutdown too) */
 static function wallet_lock($uid){return $uid>0 && NhaDep_AI_Commerce_Experience::lock('nd_bc_wallet_lock_'.$uid);}
 static function wallet_unlock($uid){NhaDep_AI_Commerce_Experience::unlock('nd_bc_wallet_lock_'.$uid);}

 static function nonce($action){return wp_nonce_field($action,'nd_bc_nonce',true,false);}
 static function catalog(){
  /* redesign-goi-day-tin: pricing-card markup (same form, fields and nonce); the larger combo is marked "Phổ biến" */
  $plans=self::packages();$keys=array_keys($plans);$popular=count($keys)>=2?end($keys):'';
  $out='<section class="nd-bc nd-bc-catalog"><header class="nd-bc-head"><div><h2>Combo đẩy tin</h2><p>Mua lượt đẩy để sử dụng theo nhu cầu. Lượt chỉ được cấp sau khi nhân viên đối soát tiền và xác nhận đơn.</p></div></header><div class="nd-bc-grid nd-bc-count-'.count($plans).'">';
  foreach($plans as $key=>$p){$pop=($key===$popular);$credits=max(1,(int)$p['credits']);$out.='<article class="nd-bc-card'.($pop?' is-popular':'').'"><div class="nd-bc-card-top"><strong>'.esc_html($p['name']).'</strong>'.($pop?'<span class="nd-bc-badge">Phổ biến</span>':'').'</div><h3>'.number_format_i18n($p['price']).'đ</h3><p class="nd-bc-unit">≈ '.number_format_i18n((int)round($p['price']/$credits)).'đ / lượt</p><ul class="nd-bc-checks"><li>'.(int)$p['credits'].' lượt đẩy tin</li><li>Mỗi lượt ưu tiên tin 48 giờ</li><li>Tự chọn tin và thời điểm đẩy</li></ul>';
   if(is_user_logged_in()){$out.='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_bc_order_'.get_current_user_id()).'<input type="hidden" name="action" value="nd_bc_order"><input type="hidden" name="package" value="'.esc_attr($key).'"><button type="submit"'.($pop?' class="nd-bc-cta"':'').'>Đăng ký combo</button></form>';}
   else $out.='<a class="nd-bc-login'.($pop?' nd-bc-cta':'').'" href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập để mua</a>';
   $out.='</article>';
  }
  return $out.'</div><p class="nd-bc-note">Đơn chờ đối soát không được xem là đã thanh toán. <a href="'.esc_url(home_url('/luot-day-cua-toi/')).'">Xem lượt đẩy của tôi</a></p></section>';
 }
 static function order(){
  $uid=get_current_user_id();if(!$uid)wp_die('Cần đăng nhập.',403);
  check_admin_referer('nd_bc_order_'.$uid,'nd_bc_nonce');$key=isset($_POST['package'])?sanitize_key(wp_unslash($_POST['package'])):'';
  $plans=self::packages();if(!isset($plans[$key]))wp_die('Gói không hợp lệ.',400);
  /* fix-qa (B4): duplicate guard (one pending order per user+package) under an atomic lock; redirect() exits, the shutdown hook releases the lock */
  $lock='nd_bc_order_lock_'.$uid.'_'.$key;if(!NhaDep_AI_Commerce_Experience::lock($lock))self::redirect('/luot-day-cua-toi/','duplicate');
  $dup=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>1,'fields'=>'ids','cache_results'=>false,'meta_query'=>[['key'=>'_nd_bc_package','value'=>$key],['key'=>'_nd_bc_status','value'=>'pending']]]);
  if($dup){NhaDep_AI_Commerce_Experience::unlock($lock);self::redirect('/luot-day-cua-toi/','duplicate');}
  $id=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_author'=>$uid,'post_title'=>$plans[$key]['name'].' · '.current_time('Y-m-d H:i')],true);
  if(is_wp_error($id)||!$id){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Không thể tạo đơn.',500);}
  foreach(['code'=>'NDBC-'.$id,'package'=>$key,'price'=>$plans[$key]['price'],'credits'=>$plans[$key]['credits'],'status'=>'pending'] as $k=>$v)update_post_meta($id,'_nd_bc_'.$k,$v);
  NhaDep_AI_Commerce_Experience::unlock($lock);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Đã tạo đơn combo đẩy tin','Đơn NDBC-'.$id.' đang chờ đối soát. Xem mã đơn và hướng dẫn chuyển khoản.',home_url('/luot-day-cua-toi/')); /* fix-qa (B4) */
  wp_mail(get_option('admin_email'),'NHADATVN.VN: đơn combo đẩy tin mới','Đơn NDBC-'.$id.' chờ đối soát trong Dashboard điều hành.');
  self::redirect('/luot-day-cua-toi/','ordered');
 }
 static function wallet(){
  if(!is_user_logged_in())return '<section class="nd-bc"><h2>Lượt đẩy và quảng bá</h2><p>Đăng nhập để xem quyền lợi, lịch đẩy và các đơn hàng của bạn.</p><a class="nd-bc-link" href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập</a></section>';
  $uid=get_current_user_id();$now=time();
  $credits=self::balance($uid);
  $refreshes=class_exists('NhaDep_AI_Listing_Entitlements')?NhaDep_AI_Listing_Entitlements::remaining_refreshes($uid):0;
  $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>30]);
  $single_orders=get_posts(['post_type'=>'nd_promo_order','post_status'=>'private','author'=>$uid,'posts_per_page'=>30]);
  $schedules=get_posts(['post_type'=>self::SCHEDULE,'post_status'=>'private','author'=>$uid,'posts_per_page'=>30]);
  $props=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>$uid,'posts_per_page'=>100]);
  $active=0;
  foreach($props as $property){if(max((int)get_post_meta($property->ID,'_nd_paid_boost_until',true),(int)get_post_meta($property->ID,'_nd_boost_until',true))>$now)$active++;}
  $pending=0;
  foreach($orders as $o)if(get_post_meta($o->ID,'_nd_bc_status',true)==='pending')$pending++;
  foreach($single_orders as $o)if(get_post_meta($o->ID,'_nd_promo_status',true)==='pending')$pending++;
  $out='<section class="nd-bc nd-bc-dashboard"><header class="nd-bc-head"><div><h2>Lượt đẩy và quảng bá</h2><p>Theo dõi quyền lợi và lịch quảng bá của bạn.</p></div></header>'; /* redesign-goi-day-tin: buy link moved into the wallet card */
  if(isset($_GET['nd_bc'])&&is_scalar($_GET['nd_bc'])){ $labels=['ordered'=>'Đã tạo đơn. Vui lòng chuyển khoản theo hướng dẫn bên dưới; lượt đẩy được cấp sau khi đối soát.','duplicate'=>'Bạn đang có đơn combo này chờ đối soát. Vui lòng thanh toán đơn đó.',/* fix-qa */'scheduled'=>'Đã đặt lịch đẩy tin.','failed'=>'Không thể đặt lịch. Kiểm tra số lượt, thời gian và trạng thái tin.','cronfailed'=>'Không thể tạo lịch tự động; lượt đặt đã được trả lại. Vui lòng liên hệ hỗ trợ nếu lỗi lặp lại.'];$key=sanitize_key(wp_unslash($_GET['nd_bc']));if(isset($labels[$key]))$out.='<p role="status" class="nd-alert">'.esc_html($labels[$key]).'</p>';}
  $stats=[['Lượt combo còn lại',$credits,'Lượt dùng để đặt lịch đẩy'],['Lượt làm mới còn lại',$refreshes,'Từ gói thành viên, nếu có'],['Tin đang ưu tiên',$active,'Tin công khai đang được đẩy'],['Đơn chờ duyệt',$pending,'Chưa được tính là đã thanh toán']];
  /* redesign-goi-day-tin: wallet card with a big remaining-count stat, then three compact stats */
  $main=array_shift($stats);
  $out.='<div class="nd-bc-wallet"><article class="nd-bc-balance-card"><span>'.esc_html($main[0]).'</span><strong>'.number_format_i18n($main[1]).'</strong><small>'.esc_html($main[2]).'</small><a class="nd-bc-link nd-bc-cta" href="'.esc_url(home_url('/combo-day-tin/')).'">Mua combo đẩy tin</a></article>';
  $out.='<div class="nd-bc-stats">';foreach($stats as $stat)$out.='<article class="nd-bc-stat"><div><span>'.esc_html($stat[0]).'</span><small>'.esc_html($stat[2]).'</small></div><strong>'.number_format_i18n($stat[1]).'</strong></article>'; $out.='</div></div>';
  $out.='<nav class="nd-bc-actions" aria-label="Thao tác quảng bá"><a href="'.esc_url(home_url('/combo-day-tin/')).'">Mua combo 3/6 lượt</a><a href="'.esc_url(home_url('/mua-luot-day-tin/')).'">Đẩy riêng / Làm mới</a><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Quản lý tin</a><a href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'">Quyền lợi của tôi</a></nav>';
  $out.='<section class="nd-bc-section"><h3>Đặt lịch đẩy tin</h3>';
  if($credits>0 && $props){
   $out.='<p>Chọn tin công khai để sử dụng một lượt combo. Lịch chạy theo giờ của website.</p><form class="nd-bc-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_bc_schedule_'.$uid).'<input type="hidden" name="action" value="nd_bc_schedule"><label>Chọn tin<select name="property" required>';
   foreach($props as $property)$out.='<option value="'.(int)$property->ID.'">'.esc_html($property->post_title).'</option>';
   $out.='</select></label><label>Thời gian đẩy<input type="datetime-local" name="when" required></label><small>Chọn thời điểm trong vòng 30 ngày tới. Lượt bị trừ khi đặt lịch và được hoàn nếu lịch không thể chạy vì tin không còn đủ điều kiện.</small><button type="submit">Đặt lịch bằng 1 lượt</button></form>';
  }elseif($credits>0){$out.='<p class="nd-bc-empty">Bạn đang có lượt nhưng chưa có tin công khai để đẩy. <a href="'.esc_url(home_url('/tin-cua-toi/')).'">Xem tin của tôi</a></p>';}
  else{$out.='<div class="nd-bc-empty"><strong>Chưa có lượt combo khả dụng</strong><p>Bạn có thể mua combo hoặc xem đơn đang chờ xác nhận thanh toán. Lượt làm mới từ gói môi giới được quản lý riêng với lượt combo.</p></div>';}
  $out.='</section><section class="nd-bc-section"><h3>Đơn hàng quảng bá</h3>';
  if(!$orders && !$single_orders)$out.='<p class="nd-bc-empty">Chưa có đơn quảng bá. <a href="'.esc_url(home_url('/combo-day-tin/')).'">Xem các combo</a></p>';
  foreach($orders as $order){$id=$order->ID;$status=(string)get_post_meta($id,'_nd_bc_status',true);$label=['pending'=>'Chờ đối soát','approved'=>'Đã kích hoạt','rejected'=>'Đã từ chối'][$status]??'Đang xử lý';$out.='<article class="nd-bc-item"><div><strong>'.esc_html(get_post_meta($id,'_nd_bc_code',true)).'</strong><span>Combo '.(int)get_post_meta($id,'_nd_bc_credits',true).' lượt · '.number_format((int)get_post_meta($id,'_nd_bc_price',true),0,',','.')./* fix-qa: vi-VN */'đ · '.esc_html(get_the_date('d/m/Y',$id)).'</span></div><em class="nd-bc-chip is-'.esc_attr($status?:'unknown').'">'.esc_html($label).'</em></article>';
   if($status==='pending'&&class_exists('NhaDep_AI_Commerce_Experience'))$out.=NhaDep_AI_Commerce_Experience::payment_box((string)get_post_meta($id,'_nd_bc_code',true)?:'NDBC-'.$id,(int)get_post_meta($id,'_nd_bc_price',true)); /* fix-qa (B3) */
  } /* redesign-goi-day-tin */
  foreach($single_orders as $order){$id=$order->ID;$status=(string)get_post_meta($id,'_nd_promo_status',true);$label=['pending'=>'Chờ đối soát','approved'=>'Đã xử lý','rejected'=>'Đã từ chối'][$status]??'Đang xử lý';$code=(string)get_post_meta($id,'_nd_promo_package',true);$plans=class_exists('NhaDep_AI_Promotion_Orders')?NhaDep_AI_Promotion_Orders::plans():[];$name=$plans[$code]['label']??$code;$out.='<article class="nd-bc-item"><div><strong>'.esc_html(get_post_meta($id,'_nd_promo_code',true)).'</strong><span>'.esc_html($name).' · '.number_format((int)get_post_meta($id,'_nd_promo_price',true),0,',','.')./* fix-qa: vi-VN */'đ · '.esc_html(get_the_date('d/m/Y',$id)).'</span></div><em class="nd-bc-chip is-'.esc_attr($status?:'unknown').'">'.esc_html($label).'</em></article>';
   if($status==='pending'&&class_exists('NhaDep_AI_Commerce_Experience'))$out.=NhaDep_AI_Commerce_Experience::payment_box((string)get_post_meta($id,'_nd_promo_code',true)?:'NDPROMO-'.$id,(int)get_post_meta($id,'_nd_promo_price',true)); /* fix-qa (B3) */
  } /* redesign-goi-day-tin */
  $out.='</section><section class="nd-bc-section"><h3>Lịch đẩy đã đặt</h3>';
  if(!$schedules)$out.='<p class="nd-bc-empty">Chưa có lịch đẩy.</p>';
  foreach($schedules as $scheduled){$status=(string)get_post_meta($scheduled->ID,'_nd_bc_status',true);$when=(int)get_post_meta($scheduled->ID,'_nd_bc_when',true);$out.='<article class="nd-bc-item"><div><strong>'.esc_html(get_the_title((int)get_post_meta($scheduled->ID,'_nd_bc_property',true))).'</strong><span>'.($when?esc_html(wp_date('d/m/Y H:i',$when)):'Chưa có giờ').'</span></div><em class="nd-bc-chip is-'.esc_attr($status?:'unknown').'">'.esc_html(['scheduled'=>'Đã đặt lịch','completed'=>'Đã đẩy','failed'=>'Cần kiểm tra'][$status]??'Đang xử lý').'</em></article>';} /* redesign-goi-day-tin */
  return $out.'</section></section>';
 }
 static function admin_orders(){
  if(!self::can_pay())return;
  $ids=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>60,'meta_query'=>[['key'=>'_nd_bc_status','value'=>'pending']]]);
  echo '<section class="nd-ops-panel"><h3>Đơn combo đẩy tin chờ đối soát</h3>';
  if(!$ids)echo '<p>Không có đơn combo đang chờ.</p>';
  foreach($ids as $p){$id=$p->ID;echo '<div class="nd-ops-order"><div><strong>'.esc_html(get_post_meta($id,'_nd_bc_code',true)).'</strong><p>Người đặt #'.(int)$p->post_author.' · '.(int)get_post_meta($id,'_nd_bc_credits',true).' lượt · '.number_format_i18n((int)get_post_meta($id,'_nd_bc_price',true)).' đ</p></div><div class="nd-ops-actions">';
   foreach(['approve'=>'Đã đối soát – cấp lượt','reject'=>'Từ chối'] as $decision=>$label)echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_bc_decide_'.$id).'<input type="hidden" name="action" value="nd_bc_decide"><input type="hidden" name="order_id" value="'.(int)$id.'"><input type="hidden" name="decision" value="'.esc_attr($decision).'"><button type="submit">'.esc_html($label).'</button></form>';
   echo '</div></div>';
  }echo '</section>';
 }
 static function decide(){
  if(!self::can_pay())wp_die('Không đủ quyền.',403);
  $id=absint($_POST['order_id']??0);check_admin_referer('nd_bc_decide_'.$id,'nd_bc_nonce');$choice=isset($_POST['decision'])?sanitize_key(wp_unslash($_POST['decision'])):'';
  if(get_post_type($id)!==self::ORDER||!in_array($choice,['approve','reject'],true))wp_die('Đơn không hợp lệ.',400);
  if(get_post_meta($id,'_nd_bc_status',true)!=='pending')wp_die('Đơn đã xử lý.',409);
  $uid=(int)get_post_field('post_author',$id);$credits=(int)get_post_meta($id,'_nd_bc_credits',true);
  if($choice==='approve'&&(!$uid||!get_userdata($uid)||!in_array($credits,[3,6],true)))wp_die('Đơn thiếu dữ liệu; chưa cấp lượt.',400);
  /* fix-qa (B5): wp_die() exits and skips `finally`, which left the wallet lock behind. Both locks are now timestamped
     shared locks that are released explicitly on every path and by the shutdown hook; the order status (re-read from
     the DB under the locks) is what prevents a second credit grant. */
  $order_lock='nd_bc_lock_order_'.$id;$wallet='nd_bc_wallet_lock_'.$uid;
  if(!NhaDep_AI_Commerce_Experience::lock($order_lock))wp_die('Đơn đang được xử lý, vui lòng thử lại sau ít phút.',409);
  if($uid&&!NhaDep_AI_Commerce_Experience::lock($wallet)){NhaDep_AI_Commerce_Experience::unlock($order_lock);wp_die('Ví lượt đang được xử lý; vui lòng thử lại sau.',409);}
  $release=function()use($order_lock,$wallet){NhaDep_AI_Commerce_Experience::unlock($wallet);NhaDep_AI_Commerce_Experience::unlock($order_lock);};
  wp_cache_delete($id,'post_meta');if($uid)wp_cache_delete($uid,'user_meta');
  if(get_post_meta($id,'_nd_bc_status',true)!=='pending'){$release();wp_die('Đơn đã xử lý.',409);}
  update_post_meta($id,'_nd_bc_status','processing');
  if($choice==='approve')update_user_meta($uid,'_nd_bc_credits',self::balance($uid)+$credits);
  update_post_meta($id,'_nd_bc_status',$choice==='approve'?'approved':'rejected');
  update_post_meta($id,'_nd_bc_decided_by',get_current_user_id());
  update_post_meta($id,'_nd_bc_decided_at',current_time('mysql',true));
  $release();
  if($uid&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$choice==='approve'?'Đã cấp lượt đẩy tin':'Đơn combo bị từ chối',$choice==='approve'?'Bạn đã nhận được '.$credits.' lượt đẩy.':'Liên hệ hỗ trợ để biết thêm chi tiết.',home_url('/luot-day-cua-toi/'));
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments&nd_result=bc_'.($choice==='approve'?'approved':'rejected').'&nd_code='.rawurlencode((string)get_post_meta($id,'_nd_bc_code',true)?:'NDBC-'.$id)));exit; /* fix-qa: specific result message */
 }
 static function schedule(){
  $uid=get_current_user_id();if(!$uid)wp_die('Bạn cần đăng nhập.',403);
  check_admin_referer('nd_bc_schedule_'.$uid,'nd_bc_nonce');$property=absint($_POST['property']??0);$input=isset($_POST['when'])?sanitize_text_field(wp_unslash($_POST['when'])):'';
  $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$input,wp_timezone());
  if(!$date||$date->format('Y-m-d\TH:i')!==$input||!self::own($property,$uid))self::redirect('/luot-day-cua-toi/','failed');
  $when=$date->getTimestamp();$now=time();if($when<$now-60||$when>$now+30*DAY_IN_SECONDS)self::redirect('/luot-day-cua-toi/','failed');
  if(!self::wallet_lock($uid))wp_die('Ví lượt đang được xử lý; vui lòng thử lại sau.',409);
  $result='failed';
  try {
   $balance=self::balance($uid);
   if($balance>=1){
    $id=wp_insert_post(['post_type'=>self::SCHEDULE,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Đẩy tin #'.$property.' · '.wp_date('d/m/Y H:i',$when)],true);
    if(!is_wp_error($id)&&$id){
     update_post_meta($id,'_nd_bc_property',$property);update_post_meta($id,'_nd_bc_when',$when);update_post_meta($id,'_nd_bc_status','scheduled');
     update_user_meta($uid,'_nd_bc_credits',$balance-1);
     // WP 5.7+ returns a WP_Error on failures when the final flag is true.
     $event=wp_schedule_single_event(max(time()+5,$when),'nd_bc_run',[$id],true);
     if($event===true){$result='scheduled';}
     else {
      // Scheduling failed: restore the reserved credit under the same wallet lock.
      update_user_meta($uid,'_nd_bc_credits',$balance);
      update_post_meta($id,'_nd_bc_status','failed');
      update_post_meta($id,'_nd_bc_failure','cron_schedule_failed');
      $result='cronfailed';
     }
    }
   }
  } finally {self::wallet_unlock($uid);}
  self::redirect('/luot-day-cua-toi/',$result);
 }
 static function execute($id){
  $id=absint($id);if(!$id||get_post_type($id)!==self::SCHEDULE)return;
  if(!add_option('nd_bc_execute_lock_'.$id,'1','','no'))return;
  if(get_post_meta($id,'_nd_bc_status',true)!=='scheduled')return;
  $uid=(int)get_post_field('post_author',$id);$property=(int)get_post_meta($id,'_nd_bc_property',true);
  if(!self::own($property,$uid)){
   if(!self::wallet_lock($uid)){
    // Do not drop an unpaid refund when a parallel credit operation is in progress.
    delete_option('nd_bc_execute_lock_'.$id);
    wp_schedule_single_event(time()+60,'nd_bc_run',[$id]);return;
   }
   try {
    if(add_option('nd_bc_refund_'.$id,'1','','no'))update_user_meta($uid,'_nd_bc_credits',self::balance($uid)+1);
    update_post_meta($id,'_nd_bc_status','failed');
    update_post_meta($id,'_nd_bc_failure','listing_ineligible');
   } finally {self::wallet_unlock($uid);}
   if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'listing','Lịch đẩy chưa thực hiện','Tin đã ẩn hoặc không còn thuộc tài khoản. Một lượt đã được hoàn lại ví.',home_url('/luot-day-cua-toi/'));
   return;
  }
  $now=time();$end=max($now,(int)get_post_meta($property,'_nd_paid_boost_until',true))+48*HOUR_IN_SECONDS;
  update_post_meta($property,'_nd_paid_boost_until',$end);update_post_meta($id,'_nd_bc_status','completed');update_post_meta($id,'_nd_bc_executed_at',$now);
  if(class_exists('NhaDep_AI_Listing_Actions'))NhaDep_AI_Listing_Actions::record($property,'combo_boost');
 }
 static function cron_health(){
  if(!self::can_manage())return;
  $jobs=get_posts(['post_type'=>self::SCHEDULE,'post_status'=>'private','posts_per_page'=>100,'meta_query'=>[['key'=>'_nd_bc_status','value'=>'scheduled']]]);
  $missing=[];
  foreach($jobs as $job){if(!wp_next_scheduled('nd_bc_run',[$job->ID]))$missing[]=$job;}
  $pending=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>100,'meta_query'=>[['key'=>'_nd_bc_status','value'=>'processing']]]);
  echo '<section class="nd-ops-panel"><h3>Kiểm tra lịch đẩy & đối soát lượt</h3>';
  echo '<p>Lịch đang đặt: <strong>'.count($jobs).'</strong> · Lịch thiếu tác vụ: <strong>'.count($missing).'</strong> · Đơn cần rà soát: <strong>'.count($pending).'</strong></p>';
  foreach($missing as $job){$id=$job->ID;$when=(int)get_post_meta($id,'_nd_bc_when',true);echo '<div class="nd-ops-order"><div>Lịch #'.(int)$id.' · '.esc_html(wp_date('d/m/Y H:i',$when)).' · Chưa có tác vụ cron</div><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_bc_requeue_'.$id).'<input type="hidden" name="action" value="nd_bc_requeue"><input type="hidden" name="schedule_id" value="'.(int)$id.'"><button type="submit">Đặt lại tác vụ (không trừ lượt)</button></form></div>';}
  if($pending)echo '<p role="alert">Có đơn ở trạng thái đang xử lý. Cần đối chiếu số dư, đơn và nhật ký trước khi can thiệp. Không tự cấp lại lượt.</p>';
  echo '</section>';
 }
 static function requeue(){
  if(!self::can_manage())wp_die('Không đủ quyền.',403);
  $id=absint($_POST['schedule_id']??0);check_admin_referer('nd_bc_requeue_'.$id,'nd_bc_nonce');
  if(get_post_type($id)!==self::SCHEDULE||get_post_meta($id,'_nd_bc_status',true)!=='scheduled')wp_die('Lịch không hợp lệ.',400);
  if(!wp_next_scheduled('nd_bc_run',[$id])){
   $when=max(time()+10,(int)get_post_meta($id,'_nd_bc_when',true));
   $ok=wp_schedule_single_event($when,'nd_bc_run',[$id],true);
   if($ok!==true)wp_die('Không thể đăng ký tác vụ. Cần kiểm tra WP-Cron.',500);
  }
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=commerce&nd_result=requeued'));exit;
 }
 static function admin_config(){
  if(!self::can_manage())return;$plans=self::packages();echo '<section class="nd-ops-panel"><h3>Combo đẩy tin theo lượt</h3><p>Giá áp dụng cho đơn mới; mỗi đơn chụp lại mức giá lúc đặt. Lượt được cấp sau khi đối soát.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_bc_prices').'<input type="hidden" name="action" value="nd_bc_prices"><div class="nd-bc-grid">';
  foreach($plans as $key=>$p)echo '<label class="nd-bc-card"><strong>'.esc_html($p['name']).'</strong><span>Giá (VNĐ)</span><input type="number" min="0" max="100000000" step="1000" name="prices['.esc_attr($key).']" value="'.(int)$p['price'].'"></label>';
  echo '</div><button type="submit">Lưu giá combo</button></form></section>';self::cron_health();
 }
 static function save_prices(){
  if(!self::can_manage())wp_die('Không đủ quyền.',403);check_admin_referer('nd_bc_prices','nd_bc_nonce');$raw=isset($_POST['prices'])&&is_array($_POST['prices'])?wp_unslash($_POST['prices']):[];$next=[];
  foreach(self::DEFAULTS as $key=>$p){$v=filter_var($raw[$key]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100000000]]);if($v===false)wp_die('Giá không hợp lệ.',400);$next[$key]=$v;}
  update_option('nd_bc_catalog_v1',$next,false);wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=commerce&nd_result=saved'));exit;
 }
}
NhaDep_AI_Boost_Combos::boot();
