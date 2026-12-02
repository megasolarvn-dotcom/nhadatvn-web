<?php
/** Private, per-user notification inbox. No lead PII is stored in notifications. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Notifications {
 const META='nd_notifications_v1'; const PREF='nd_notify_email_v1'; const LIMIT=100;
 public static function boot(){
  add_shortcode('nd_notifications',[__CLASS__,'shortcode']);
  add_shortcode('nd_notification_count',[__CLASS__,'count_shortcode']);
  add_action('admin_post_nd_notice_read',[__CLASS__,'mark_read']);
  add_action('admin_post_nd_notice_preferences',[__CLASS__,'save_preferences']);
  add_action('transition_post_status',[__CLASS__,'status_transition'],30,3);
  add_action('nd_property_lead_created',[__CLASS__,'lead_created'],10,2);
  add_action('nd_crm_lead_changed',[__CLASS__,'lead_updated'],10,4);
 }
 public static function items($uid){
  if($uid<1)return [];
  $data=get_user_meta($uid,self::META,true);
  return is_array($data)?array_values(array_filter($data,'is_array')):[];
 }
 public static function unread($uid){$n=0;foreach(self::items($uid) as $item)if(empty($item['read']))$n++;return $n;}
 public static function count_shortcode(){
  if(!is_user_logged_in())return '';
  return '<span class="nd-notice-count" aria-label="Thông báo chưa đọc">'.esc_html((string)self::unread(get_current_user_id())).'</span>';
 }
 public static function add($uid,$type,$title,$body,$url=''){
  $uid=absint($uid);if(!$uid || !get_userdata($uid))return false;
  $types=['lead','listing','appointment','crm','billing'];if(!in_array($type,$types,true))return false;
  // Target URLs must be internal. Prevent arbitrary redirects or links from event data.
  $url=$url?wp_validate_redirect($url,''):'';
  $items=self::items($uid);
  $items[]=['id'=>wp_generate_uuid4(),'type'=>$type,'title'=>sanitize_text_field($title),
   'body'=>sanitize_text_field($body),'url'=>$url,'at'=>current_time('mysql',true),'read'=>0];
  update_user_meta($uid,self::META,array_slice($items,-self::LIMIT));
  do_action('nd_notification_added',$uid,$type,sanitize_text_field($title),sanitize_text_field($body),$url);
  // Only optional email sends: WordPress email may fail, inbox is the reliable record.
  if(get_user_meta($uid,self::PREF,true)==='1'){
   $user=get_userdata($uid);
   if($user && is_email($user->user_email))wp_mail($user->user_email,'[NHADATVN.VN] '.sanitize_text_field($title),sanitize_text_field($body).'\n'.($url?:home_url('/thong-bao/')));
  }
  return true;
 }
 public static function status_transition($new,$old,$post){
  if($post->post_type!=='nd_property'||$new===$old)return;
  // Tin phòng trọ tự ẩn/hiện theo trạng thái phòng: không báo "đưa về bản nháp" gây hiểu lầm.
  if(!empty($GLOBALS['ndvn_rh_syncing'])||!empty($GLOBALS['ndvn_review_notifying']))return;
  // Creating a pending post isn't useful to notify until the editorial decision.
  if(!in_array($old,['pending','publish','draft'],true))return;
  $map=['publish'=>['Tin đăng đã được duyệt','Tin đăng của bạn đã được công khai.'],
    'pending'=>['Tin đăng đang chờ duyệt','Tin đăng của bạn đã chuyển sang trạng thái chờ duyệt.'],
    'draft'=>['Tin đăng đã được đưa về bản nháp','Vui lòng kiểm tra và cập nhật tin đăng.']];
  if(!isset($map[$new]))return;
  self::add((int)$post->post_author,'listing',$map[$new][0],$map[$new][1],$new==='publish'?get_permalink($post):home_url('/tin-cua-toi/'));
 }
 public static function lead_created($lead_id,$property_id){
  if(get_post_type($lead_id)!=='nd_lead'||get_post_meta($lead_id,'_nd_owner_share_consent',true)!=='1')return;
  $owner=(int)get_post_field('post_author',$property_id);
  self::add($owner,'lead','Có khách quan tâm mới','Bạn có yêu cầu tư vấn mới. Đăng nhập bảng môi giới để xem.',home_url('/quan-ly-moi-gioi/'));
 }
 public static function lead_updated($lead_id,$property_id,$status,$appointment){
  if(get_post_type($lead_id)!=='nd_lead')return;
  $owner=(int)get_post_field('post_author',$property_id);
  $kind=$appointment?'appointment':'crm';
  self::add($owner,$kind,$appointment?'Đã cập nhật lịch hẹn':'Đã cập nhật khách hàng','Thông tin chăm sóc khách hàng đã được cập nhật trong bảng quản lý.',home_url('/quan-ly-moi-gioi/'));
 }
 public static function shortcode(){
  if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(ndvn_account_login_url(home_url('/thong-bao/'))).'">đăng nhập</a> để xem thông báo.</p>';
  $uid=get_current_user_id();$items=array_reverse(self::items($uid));$pref=get_user_meta($uid,self::PREF,true)==='1';
  /* redesign-moi-gioi: hàng gọn có chấm chưa đọc; cài đặt email thu gọn. */
  $unread_n=self::unread($uid);
  ob_start();echo '<section class="nd-panel nd-notifications"><div class="nd-panel-head"><h1>Thông báo</h1><span class="nd-notice-total'.($unread_n?' has-unread':'').'">'.esc_html((string)$unread_n).' chưa đọc</span></div>';
  if(isset($_GET['nd_notification']) && sanitize_key(wp_unslash($_GET['nd_notification']))==='saved')echo '<p role="status" class="nd-alert">Đã lưu cài đặt thông báo.</p>';
  echo '<details class="nd-notification-prefs"'.(isset($_GET['nd_notification'])?' open':'').'><summary><span class="dashicons dashicons-email-alt" aria-hidden="true"></span>Nhận thông báo qua email: <b>'.($pref?'Đang bật':'Đang tắt').'</b></summary><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="nd-notification-settings"><input type="hidden" name="action" value="nd_notice_preferences">';wp_nonce_field('nd_notice_preferences_'.$uid,'nd_notice_nonce');
  echo '<label><input type="checkbox" name="nd_email" value="1" '.checked($pref,true,false).'> Nhận email bổ sung khi có thông báo mới</label><button type="submit">Lưu tùy chọn</button></form></details>';
  if(!$items)echo '<p class="nd-notice-empty">Bạn chưa có thông báo nào.</p>';
  echo '<div class="nd-notification-list">';
  foreach($items as $item){
   $id=isset($item['id'])?(string)$item['id']:'';if(!$id)continue;
   $unread=empty($item['read']);
   $title=esc_html($item['title']??'Thông báo');
   echo '<article class="nd-notification-item'.($unread?' is-unread':'').'"><span class="nd-notice-dot" aria-hidden="true"></span><div class="nd-notice-body"><strong>'.(!empty($item['url'])?'<a href="'.esc_url($item['url']).'">'.$title.'</a>':$title).($unread?'<span class="screen-reader-text"> (chưa đọc)</span>':'').'</strong><p>'.esc_html($item['body']??'').'</p><small>'.esc_html(get_date_from_gmt((string)($item['at']??''),'d/m/Y H:i')).'</small></div><div class="nd-notification-actions">';
   if(!empty($item['url']))echo '<a class="nd-notice-open" href="'.esc_url($item['url']).'">Xem</a>';
   if($unread){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_notice_read"><input type="hidden" name="nd_notice_id" value="'.esc_attr($id).'">';wp_nonce_field('nd_notice_read_'.$uid,'nd_notice_nonce');echo '<button type="submit" class="nd-notice-read">Đánh dấu đã đọc</button></form>';}
   echo '</div></article>';
  }
  echo '</div></section>';return ob_get_clean();
 }
 public static function mark_read(){
  if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);
  $uid=get_current_user_id();$nonce=isset($_POST['nd_notice_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_notice_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_notice_read_'.$uid))wp_die('Yêu cầu không hợp lệ.',403);
  $id=isset($_POST['nd_notice_id'])?sanitize_text_field(wp_unslash($_POST['nd_notice_id'])):'';
  if(!preg_match('/^[0-9a-f-]{36}$/i',$id))wp_die('Mã thông báo không hợp lệ.',400);
  $items=self::items($uid);foreach($items as &$item){if(isset($item['id'])&&hash_equals((string)$item['id'],$id))$item['read']=1;}unset($item);
  update_user_meta($uid,self::META,$items);
  wp_safe_redirect(home_url('/thong-bao/'));exit;
 }
 public static function save_preferences(){
  if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);
  $uid=get_current_user_id();$nonce=isset($_POST['nd_notice_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_notice_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_notice_preferences_'.$uid))wp_die('Yêu cầu không hợp lệ.',403);
  update_user_meta($uid,self::PREF,!empty($_POST['nd_email'])?'1':'0');
  wp_safe_redirect(add_query_arg('nd_notification','saved',home_url('/thong-bao/')));exit;
 }
}
NhaDep_AI_Notifications::boot();
