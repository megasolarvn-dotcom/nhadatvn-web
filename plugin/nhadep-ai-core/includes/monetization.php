<?php
/** NHADATVN.VN 0.8: manual broker subscriptions, VIP expiry notices. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Monetization {
 const CPT='nd_membership_order';
 const PLANS=['agent30'=>['label'=>'Môi giới 30 ngày','price'=>299000,'days'=>30], 'agent90'=>['label'=>'Môi giới 90 ngày','price'=>799000,'days'=>90]];
 static function plans(){return class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::plans('agent'):self::PLANS;}
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_shortcode('nd_agent_packages',[__CLASS__,'packages']);
  add_shortcode('nd_agent_membership',[__CLASS__,'account']);
  add_action('admin_post_nd_member_order',[__CLASS__,'create']);
  add_action('admin_post_nd_member_decide',[__CLASS__,'decide']);
  add_action('add_meta_boxes_'.self::CPT,[__CLASS__,'boxes']);
  add_action('nd_daily_monetization',[__CLASS__,'reminders']);
  add_action('init',[__CLASS__,'schedule']);
  add_filter('cron_schedules',[__CLASS__,'cron_schedules']);
 }
 static function register(){register_post_type(self::CPT,['label'=>'Đơn gói môi giới','public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>['title'],'menu_icon'=>'dashicons-businessperson','capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);}
 static function cron_schedules($s){return $s;}
 static function schedule(){if(!wp_next_scheduled('nd_daily_monetization'))wp_schedule_event(time()+HOUR_IN_SECONDS,'daily','nd_daily_monetization');}
 static function active($uid){return (int)get_user_meta($uid,'_nd_agent_expires',true)>time();}
 static function packages(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập để mua gói môi giới.</p>';
  ob_start();echo '<section class="nd-panel"><h2>Gói dành cho môi giới</h2><p>Các gói dưới đây là bản thử nghiệm. Đơn cần được nhân viên đối soát tiền thực nhận trước khi kích hoạt. Quyền lợi đăng tin phụ thuộc từng gói được cấu hình; gói thành viên không tự cấp lượt kết nối khách đang tìm.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_member_order">';
  wp_nonce_field('nd_member_order_'.get_current_user_id(),'nd_member_nonce');
  echo '<label>Chọn gói <select name="nd_plan">';foreach((class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::active('agent'):self::plans()) as $code=>$p)echo '<option value="'.esc_attr($code).'">'.esc_html($p['label'].' – '.number_format_i18n($p['price']).' đ').'</option>';echo '</select></label><button type="submit">Gửi yêu cầu đăng ký</button></form><p><a href="'.esc_url(home_url('/goi-moi-gioi-cua-toi/')).'">Xem trạng thái gói và đơn hàng</a></p></section>';return ob_get_clean();
 }
 static function create(){
  $uid=get_current_user_id();$nonce=isset($_POST['nd_member_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_member_nonce'])):'';
  if(!$uid||!wp_verify_nonce($nonce,'nd_member_order_'.$uid))wp_die('Không hợp lệ.',403);
  $plan=isset($_POST['nd_plan'])?sanitize_key(wp_unslash($_POST['nd_plan'])):'';
  if(!isset(self::plans()[$plan])||empty(self::plans()[$plan]['enabled']))wp_die('Gói không tồn tại.',400);
  /* 3.15: không bán gói thấp hơn gói đang dùng */
  if(class_exists('NDVN_Plan_Status')&&class_exists('NDVN_Broker_Growth')){$np=NDVN_Broker_Growth::plans()[$plan]['tier']??'';$ct=NDVN_Broker_Growth::tier($uid);if($np&&$ct&&NDVN_Plan_Status::rank($np)<NDVN_Plan_Status::rank($ct)){wp_safe_redirect(add_query_arg('nd_membership','lower',home_url('/goi-moi-gioi-cua-toi/')));exit;}}
  /* fix-qa: atomic per-user lock around check-then-insert (one pending broker order per user) */
  $lock='nd_member_order_lock_'.$uid;
  if(!NhaDep_AI_Commerce_Experience::lock($lock)){wp_safe_redirect(add_query_arg('nd_membership','pending',home_url('/goi-moi-gioi-cua-toi/')));exit;}
  $pending=new WP_Query(['post_type'=>self::CPT,'post_status'=>'private','author'=>$uid,'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>true,'cache_results'=>false,'meta_query'=>[['key'=>'_nd_member_status','value'=>'pending']]]);
  if($pending->have_posts()){NhaDep_AI_Commerce_Experience::unlock($lock);wp_safe_redirect(add_query_arg('nd_membership','pending',home_url('/goi-moi-gioi-cua-toi/')));exit;}
  $order=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Gói môi giới – '.current_time('Y-m-d H:i')],true);
  if(is_wp_error($order)){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Không thể tạo đơn, vui lòng thử lại.',500);}
  foreach(['plan'=>$plan,'price'=>(int)apply_filters('ndvn_member_price',self::plans()[$plan]['price'],$plan,$uid),'days'=>self::plans()[$plan]['days'],'limit'=>(int)(self::plans()[$plan]['limit']??0),'listing_days'=>(int)(self::plans()[$plan]['listing_days']??0),'refresh_credits'=>(int)(self::plans()[$plan]['refresh_credits']??0),'status'=>'pending','code'=>'NDAG-'.$order] as $k=>$v)update_post_meta($order,'_nd_member_'.$k,$v);
  NhaDep_AI_Commerce_Experience::unlock($lock); /* fix-qa */
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Yêu cầu gói môi giới','Đơn đang chờ đối soát thanh toán.',home_url('/goi-moi-gioi-cua-toi/'));
  wp_mail(get_option('admin_email'),'Đơn gói môi giới mới','Đơn NDAG-'.$order.' cần đối soát thủ công.');
  wp_safe_redirect(add_query_arg('nd_membership','created',home_url('/goi-moi-gioi-cua-toi/')));exit;
 }
 static function account(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';$uid=get_current_user_id();$expiry=(int)get_user_meta($uid,'_nd_agent_expires',true);
  $q=new WP_Query(['post_type'=>self::CPT,'post_status'=>'private','author'=>$uid,'posts_per_page'=>30,'no_found_rows'=>true]);
  ob_start();echo '<section class="nd-panel"><h2>Thành viên môi giới</h2><p>'.($expiry>time()?'Đang hoạt động đến '.esc_html(wp_date('d/m/Y H:i',$expiry)):'Chưa có gói còn hiệu lực').'</p><p>Mã đơn là nội dung tham chiếu để đối soát, không phải chứng nhận đã thanh toán.</p>';
  if(!$q->have_posts())echo '<p>Chưa có đơn hàng.</p>';
  while($q->have_posts()){$q->the_post();$id=get_the_ID();$status=get_post_meta($id,'_nd_member_status',true);$plan=get_post_meta($id,'_nd_member_plan',true);$price=(int)get_post_meta($id,'_nd_member_price',true);$labels=['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'];echo '<article class="nd-order-item"><strong>'.esc_html(get_post_meta($id,'_nd_member_code',true)).'</strong><p>'.esc_html(self::plans()[$plan]['label']??$plan).' · '.esc_html(number_format_i18n($price)).' đ · '.esc_html($labels[$status]??'Chưa rõ').'</p></article>';}
  wp_reset_postdata();echo '</section>';return ob_get_clean();
 }
 static function boxes(){add_meta_box('nd_member_review','Xác nhận đối soát thủ công',[__CLASS__,'box'],self::CPT,'normal','high');}
 static function box($post){$id=$post->ID;$status=get_post_meta($id,'_nd_member_status',true);$plan=get_post_meta($id,'_nd_member_plan',true);$price=(int)get_post_meta($id,'_nd_member_price',true);echo '<p>Khách hàng: #'.(int)$post->post_author.' · Gói: '.esc_html(self::plans()[$plan]['label']??$plan).' · Giá: '.esc_html(number_format_i18n($price)).' đ</p><p>Mã: '.esc_html(get_post_meta($id,'_nd_member_code',true)).' · Trạng thái: '.esc_html($status).'</p>';
  if($status!=='pending'||!(current_user_can('manage_options') || current_user_can('nd_review_payments')))return;
  echo '<p><strong>Chỉ duyệt sau khi đã kiểm tra tiền thực nhận.</strong></p>';
  foreach(['approve'=>'Đã nhận tiền – Kích hoạt','reject'=>'Từ chối'] as $decision=>$label){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_member_decide"><input type="hidden" name="nd_order" value="'.(int)$id.'"><input type="hidden" name="nd_decision" value="'.esc_attr($decision).'">';wp_nonce_field('nd_member_decide_'.$id,'nd_member_nonce');echo '<button class="button '.($decision==='approve'?'button-primary':'').'">'.esc_html($label).'</button></form>';}
 }
 static function decide(){
  if(!(current_user_can('manage_options') || current_user_can('nd_review_payments')))wp_die('Không đủ quyền.',403);
  $id=isset($_POST['nd_order'])?absint($_POST['nd_order']):0;$nonce=isset($_POST['nd_member_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_member_nonce'])):'';$choice=isset($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';
  if(!$id||get_post_type($id)!==self::CPT||!wp_verify_nonce($nonce,'nd_member_decide_'.$id)||!in_array($choice,['approve','reject'],true))wp_die('Không hợp lệ.',403);
  /* fix-qa (B5): timestamped atomic lock, released on every exit path; status re-read from DB under the lock */
  $lock='nd_member_decision_lock_'.$id;
  if(!NhaDep_AI_Commerce_Experience::lock($lock))wp_die('Đơn đang được xử lý, vui lòng thử lại sau ít phút.',409);
  wp_cache_delete($id,'post_meta');
  if(get_post_meta($id,'_nd_member_status',true)!=='pending'){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Đơn đã xử lý.',409);}
  $plan=get_post_meta($id,'_nd_member_plan',true);$owner=(int)get_post_field('post_author',$id);
  if($choice==='approve'&&(!$owner||!get_userdata($owner)||!isset(self::plans()[$plan]))){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Dữ liệu đơn lỗi. Chưa kích hoạt; có thể từ chối đơn.',400);}
  if($choice==='approve'){$wasActive=(int)get_user_meta($owner,'_nd_agent_expires',true)>time();$oldLimit=(int)get_user_meta($owner,'_nd_agent_limit',true);$oldDays=(int)get_user_meta($owner,'_nd_agent_listing_days',true);$days=(int)get_post_meta($id,'_nd_member_days',true);if($days<1)$days=(int)self::plans()[$plan]['days'];$end=max(time(),(int)get_user_meta($owner,'_nd_agent_expires',true))+$days*DAY_IN_SECONDS;update_user_meta($owner,'_nd_agent_expires',$end);if(metadata_exists('post',$id,'_nd_member_limit')){$nl=(int)get_post_meta($id,'_nd_member_limit',true);update_user_meta($owner,'_nd_agent_limit',($wasActive&&($oldLimit===0&&metadata_exists('user',$owner,'_nd_agent_limit')||$nl===0))?0:($wasActive?max($oldLimit,$nl):$nl));}if(metadata_exists('post',$id,'_nd_member_listing_days'))update_user_meta($owner,'_nd_agent_listing_days',$wasActive?max($oldDays,(int)get_post_meta($id,'_nd_member_listing_days',true)):(int)get_post_meta($id,'_nd_member_listing_days',true));if(metadata_exists('post',$id,'_nd_member_refresh_credits')&&class_exists('NhaDep_AI_Listing_Entitlements'))NhaDep_AI_Listing_Entitlements::grant_refreshes($owner,(int)get_post_meta($id,'_nd_member_refresh_credits',true),$end);update_post_meta($id,'_nd_member_expires',$end);}
  if($choice==='approve')do_action('ndvn_member_approved',$owner,$plan,$id);
  update_post_meta($id,'_nd_member_status',$choice==='approve'?'approved':'rejected');update_post_meta($id,'_nd_member_decided_by',get_current_user_id());update_post_meta($id,'_nd_member_decided_at',current_time('mysql',true));
  NhaDep_AI_Commerce_Experience::unlock($lock);
  if($owner&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($owner,'billing',$choice==='approve'?'Gói môi giới đã kích hoạt':'Đơn môi giới bị từ chối',$choice==='approve'?'Xem thời hạn thành viên của bạn.':'Liên hệ hỗ trợ nếu cần đối soát lại.',home_url('/goi-moi-gioi-cua-toi/'));
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments&nd_result=ag_'.($choice==='approve'?'approved':'rejected').'&nd_code='.rawurlencode((string)get_post_meta($id,'_nd_member_code',true)?:'NDAG-'.$id)));exit; /* fix-qa: specific result message */
 }
 static function reminders(){
  // 72h window, marker per expiration ensures one notification per renewal.
  $now=time();$to=$now+3*DAY_IN_SECONDS;
  $props=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','meta_query'=>[['key'=>'_nd_vip_expires','value'=>[$now,$to],'type'=>'NUMERIC','compare'=>'BETWEEN']]]);
  foreach($props as $id){$exp=(int)get_post_meta($id,'_nd_vip_expires',true);if((int)get_post_meta($id,'_nd_vip_reminded_exp',true)===$exp)continue;$uid=(int)get_post_field('post_author',$id);if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Tin VIP sắp hết hạn','Gói VIP của một tin đăng sẽ hết hạn trong vòng 3 ngày.',home_url('/dang-ky-vip/'));update_post_meta($id,'_nd_vip_reminded_exp',$exp);}
  $users=get_users(['number'=>200,'fields'=>'ID','meta_query'=>[['key'=>'_nd_agent_expires','value'=>[$now,$to],'type'=>'NUMERIC','compare'=>'BETWEEN']]]);
  foreach($users as $uid){$exp=(int)get_user_meta($uid,'_nd_agent_expires',true);if((int)get_user_meta($uid,'_nd_agent_reminded_exp',true)===$exp)continue;if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Gói môi giới sắp hết hạn','Thời hạn thành viên môi giới còn dưới 3 ngày.',home_url('/dang-ky-goi-moi-gioi/'));update_user_meta($uid,'_nd_agent_reminded_exp',$exp);}
 }
}
NhaDep_AI_Monetization::boot();
