<?php
/** NHADATVN Lead Commerce – extension to the existing buyer request / property offer system. */
if (!defined('ABSPATH')) exit;
final class NDVN_Lead_Commerce {
 const ORDER='ndvn_lead_order';
 const VERSION='1.2.0';
 public static function plans(){return ['pro'=>['name'=>'Kết nối Pro','price'=>299000,'credits'=>15], 'vip'=>['name'=>'Kết nối VIP','price'=>699000,'credits'=>50], 'extra'=>['name'=>'Thêm 1 lượt kết nối','price'=>30000,'credits'=>1]];}
 public static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('admin_menu',[__CLASS__,'menu']);
  add_action('admin_post_ndvn_lead_order',[__CLASS__,'order']);
  add_action('admin_post_ndvn_lead_decide',[__CLASS__,'decide']);
  add_action('admin_post_ndvn_lead_grant',[__CLASS__,'grant']);
  add_action('admin_post_ndvn_lead_toggle',[__CLASS__,'toggle_agent']);
  add_action('admin_post_ndvn_lead_save_settings',[__CLASS__,'save_settings']);
  add_shortcode('ndvn_lead_wallet',[__CLASS__,'wallet']);
  add_action('ndvn_lead_daily',[__CLASS__,'expire_pending']);
  add_action('init',[__CLASS__,'cron']);
 }
 public static function cron(){if(!wp_next_scheduled('ndvn_lead_daily'))wp_schedule_event(time()+HOUR_IN_SECONDS,'daily','ndvn_lead_daily');}
 public static function register(){register_post_type(self::ORDER,['labels'=>['name'=>'Đơn kết nối môi giới','singular_name'=>'Đơn kết nối'],'public'=>false,'show_ui'=>false,'supports'=>['title','author']]);}
 // Role check uses the target account, not only the current viewer.
 private static function agent($uid){
  if(!$uid || !get_userdata($uid))return false;
  if(user_can($uid,'manage_options'))return true;
  return get_user_meta($uid,'nd_profile_type',true)==='agent' && get_user_meta($uid,'_ndvn_agent_connection_status',true)!=='blocked';
 }
 private static function initialize($uid){
  $uid=absint($uid);if(!$uid)return;
  if(!metadata_exists('user',$uid,'_ndvn_lead_credits')){
   add_user_meta($uid,'_ndvn_lead_credits',0,true);
   update_user_meta($uid,'_ndvn_lead_policy_v2',1);
   return;
  }
  if(get_user_meta($uid,'_ndvn_lead_policy_v2',true))return;
  // One-off migration removes the unused automatic 2 trial credits introduced in v3.5.23.
  // Never decrease the approved purchased or explicitly granted component.
  $lock='ndvn_lead_migrate_'.$uid;
  if(!add_option($lock,(string)time(),'','no')){
   $old=(int)get_option($lock);
   if($old && $old<time()-180){delete_option($lock);}
   if(!add_option($lock,(string)time(),'','no'))return;
  }
  try {
   if(get_user_meta($uid,'_ndvn_lead_policy_v2',true))return;
   $paid=0;
   foreach((array)get_user_meta($uid,'_ndvn_lead_ledger',false) as $raw){
    $entry=json_decode((string)$raw,true);
    if(is_array($entry) && in_array($entry['reason']??'', ['order_approved','admin_grant'],true))$paid+=max(0,(int)($entry['change']??0));
   }
   // Preserve order credits if a legacy ledger entry was missed in earlier versions.
   $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
   $paid_from_orders=0;
   foreach($orders as $order){if(get_post_meta($order,'_ndvn_lead_order_status',true)==='approved')$paid_from_orders+=max(0,(int)get_post_meta($order,'_ndvn_lead_order_credits',true));}
   $paid=max($paid,$paid_from_orders);
   $credits=max(0,(int)get_user_meta($uid,'_ndvn_lead_credits',true));
   // Free-first accounting: up to two unspent introductory credits are removed.
   if($credits>$paid){
    $deduct=min(2,$credits-$paid);
    global $wpdb;
    $key='_ndvn_lead_credits';
    $meta_id=(int)$wpdb->get_var($wpdb->prepare("SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 1",$uid,$key));
    if($meta_id){
     for($attempt=0;$attempt<5;$attempt++){
      $cur=(int)$wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->usermeta} WHERE umeta_id=%d",$meta_id));
      $next=max($paid,$cur-$deduct);
      if($cur<=$paid || $cur===$next)break;
      $result=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->usermeta} SET meta_value=%s WHERE umeta_id=%d AND meta_value=%s",(string)$next,$meta_id,(string)$cur));
      if($result===1){wp_cache_delete($uid,'user_meta');break;}
     }
    }
   }
   // Pending old offers using the old automatic free credits must not recreate them on rejection.
   // For customers who never purchased, mark up to the initial two pending proposals.
   if(!$paid){
    $pending=get_posts(['post_type'=>'ndvn_property_offer','post_status'=>'publish','author'=>$uid,'posts_per_page'=>2,'orderby'=>'date','order'=>'ASC','meta_query'=>[['key'=>'_ndvn_lead_reserved','value'=>'1'],['key'=>'_ndvn_offer_status','value'=>'pending']]]);
    foreach($pending as $offer)update_post_meta($offer->ID,'_ndvn_lead_original_trial','1');
   }
   update_user_meta($uid,'_ndvn_lead_policy_v2',1);
  } finally {delete_option($lock);}
 }
 public static function balance($uid){
  if(!self::agent($uid))return 0;
  self::initialize($uid);
  if(!get_user_meta($uid,'_ndvn_lead_policy_v2',true))return 0; // Fail closed while migration is in progress.
  return max(0,(int)get_user_meta($uid,'_ndvn_lead_credits',true));
 }
 public static function can_send($uid){return self::agent($uid) && self::balance($uid)>0;}
 private static function write($uid,$delta,$reason,$reference){
  $uid=absint($uid);if(!$uid||!$delta)return false;
  global $wpdb;
  $meta_key='_ndvn_lead_credits';self::initialize($uid);
  if(!get_user_meta($uid,'_ndvn_lead_policy_v2',true))return false;
  $meta_id=(int)$wpdb->get_var($wpdb->prepare("SELECT umeta_id FROM {$wpdb->usermeta} WHERE user_id=%d AND meta_key=%s ORDER BY umeta_id LIMIT 1",$uid,$meta_key));
  if(!$meta_id)return false;
  // Guard optimistic update against concurrent connection submissions, without negative balances.
  for($i=0;$i<5;$i++){
   $current=(int)$wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->usermeta} WHERE umeta_id=%d",$meta_id));
   if($current+$delta<0)return false;
   $updated=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->usermeta} SET meta_value=%s WHERE umeta_id=%d AND meta_value=%s",(string)($current+$delta),$meta_id,(string)$current));
   if($updated===1){wp_cache_delete($uid,'user_meta');add_user_meta($uid,'_ndvn_lead_ledger',wp_json_encode(['at'=>current_time('mysql',true),'change'=>$delta,'reason'=>$reason,'ref'=>$reference]),false);return true;}
  }
  return false;
 }
 public static function spend_for_offer($uid){if(!self::can_send($uid))return false;return self::write($uid,-1,'reserve_offer',0);}
 public static function refund_offer($offer,$reason='rejected'){
  $offer=absint($offer);if(!$offer||get_post_type($offer)!=='ndvn_property_offer'||get_post_meta($offer,'_ndvn_lead_reserved',true)!=='1')return false;
  if(get_post_meta($offer,'_ndvn_lead_refunded',true)==='1')return false;
  // add_post_meta(unique) protects against duplicate cron/admin callbacks.
  if(!add_option('ndvn_lead_refund_lock_'.$offer,(string)time(),'','no'))return false;
  $uid=(int)get_post_field('post_author',$offer);
  if(get_post_meta($offer,'_ndvn_lead_original_trial',true)==='1'){
   update_post_meta($offer,'_ndvn_lead_refunded','1');
   update_post_meta($offer,'_ndvn_lead_refund_reason','legacy_trial_canceled');
   return true;
  }
  if(self::write($uid,1,'refund_'.$reason,$offer)){update_post_meta($offer,'_ndvn_lead_refunded','1');return true;}
  delete_option('ndvn_lead_refund_lock_'.$offer);return false;
 }
 public static function reserve_saved_offer($offer,$uid){$r=update_post_meta($offer,'_ndvn_lead_reserved','1');$at=update_post_meta($offer,'_ndvn_lead_reserved_at',time());return $r!==false && $at!==false;}
 public static function rollback_reservation($uid){return self::write($uid,1,'failed_offer',0);}
 public static function claim_offer_decision($offer){
  $key='ndvn_offer_decision_lock_'.absint($offer);
  if(add_option($key,(string)time(),'','no'))return true;
  $last=(int)get_option($key);
  if($last && $last<time()-120){delete_option($key);return add_option($key,(string)time(),'','no');}
  return false;
 }
 public static function release_offer_decision($offer){delete_option('ndvn_offer_decision_lock_'.absint($offer));}
 public static function offer_timed_out($offer){
  return get_post_meta($offer,'_ndvn_offer_status',true)==='pending' && (int)get_post_meta($offer,'_ndvn_lead_reserved_at',true)>0 && (int)get_post_meta($offer,'_ndvn_lead_reserved_at',true)+7*DAY_IN_SECONDS<=time();
 }
 public static function expire_one($offer,$force=false){
  if(!$force && !self::offer_timed_out($offer))return false;
  if(!self::claim_offer_decision($offer))return false;
  try {
   if(get_post_meta($offer,'_ndvn_offer_status',true)!=='pending')return false;
   if(!$force && !self::offer_timed_out($offer))return false;
   if(self::refund_offer($offer,'timeout')){update_post_meta($offer,'_ndvn_offer_status','expired');return true;}
   return false;
  } finally {self::release_offer_decision($offer);}
 }
 public static function expire_pending(){
  $ids=get_posts(['post_type'=>'ndvn_property_offer','post_status'=>'publish','posts_per_page'=>300,'fields'=>'ids','meta_query'=>[['key'=>'_ndvn_offer_status','value'=>'pending'],['key'=>'_ndvn_lead_reserved','value'=>'1'],['key'=>'_ndvn_lead_refunded','compare'=>'NOT EXISTS']]]);
  foreach($ids as $id){$at=(int)get_post_meta($id,'_ndvn_lead_reserved_at',true);$request=(int)get_post_meta($id,'_ndvn_offer_request',true);
   if(!$at)continue;
   if($at+7*DAY_IN_SECONDS>time() && get_post_status($request)==='publish' && get_post_meta($request,'_ndvn_req_status',true)==='active')continue;
   self::expire_one($id,true);
  }
 }
 public static function menu(){add_menu_page('Doanh thu kết nối','Doanh thu kết nối','manage_options','ndvn-lead-revenue',[__CLASS__,'admin'],'dashicons-chart-line',57);}
 public static function wallet(){
  // A legacy page may have an old manual shortcode. Keep the buyer's own requests page uncluttered.
  if(is_page('nhu-cau-cua-toi'))return '';
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập để xem quyền lợi kết nối.</p>';
  $uid=get_current_user_id();
  if(get_user_meta($uid,'_ndvn_agent_connection_status',true)==='blocked' && !current_user_can('manage_options'))return '<div class="ndvn-alert">Quyền kết nối môi giới của tài khoản đang bị Admin tạm khóa. Tin đăng và lịch sử vẫn được giữ nguyên. Vui lòng liên hệ bộ phận quản trị.</div>';
  if(!self::agent($uid))return '<p>Vui lòng chọn mục đích tài khoản là Môi giới để sử dụng dịch vụ kết nối.</p>';
  $plans=self::plans();$balance=self::balance($uid);$orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>15]);
  $bank=(array)get_option('ndvn_lead_bank',[]);
  $status_map=['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'];
  ob_start();
  echo '<section id="ndvn-lead-wallet" class="ndvn-request-card ndvn-lead-wallet">';
  echo '<style>.ndvn-lead-wallet{padding:0!important;overflow:hidden}.ndvn-lead-wallet *{box-sizing:border-box}.ndvn-lead-wallet .ndvn-lw-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;padding:22px 24px;border-bottom:1px solid #e7eff2;background:linear-gradient(180deg,#ffffff 0%,#f7fbfb 100%)}.ndvn-lead-wallet .ndvn-lw-head h2{margin:0 0 6px;font-size:30px;line-height:1.15;color:#10324b}.ndvn-lead-wallet .ndvn-lw-head p{margin:0;color:#5c7483;font-size:14px;max-width:760px}.ndvn-lead-wallet .ndvn-lw-badge{flex:none;min-width:195px;padding:15px 18px;border-radius:18px;background:linear-gradient(135deg,#0a8e84,#0aa193);color:#fff;box-shadow:0 10px 24px rgba(0,143,131,.18)}.ndvn-lead-wallet .ndvn-lw-badge small{display:block;font-size:12px;opacity:.88;margin-bottom:6px}.ndvn-lead-wallet .ndvn-lw-badge strong{display:block;font-size:34px;line-height:1;font-weight:800}.ndvn-lead-wallet .ndvn-lw-badge span{display:block;font-size:13px;opacity:.94;margin-top:4px}.ndvn-lead-wallet .ndvn-lw-body{padding:20px 24px 24px}.ndvn-lead-wallet .ndvn-lw-pills{display:flex;flex-wrap:wrap;gap:9px;margin:0 0 18px}.ndvn-lead-wallet .ndvn-lw-pills span{display:inline-flex;align-items:center;gap:7px;padding:8px 12px;border-radius:999px;background:#eef8f7;border:1px solid #d6ecea;color:#167167;font-size:12px;font-weight:700}.ndvn-lead-wallet .ndvn-lw-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:16px}.ndvn-lead-wallet .ndvn-lw-panel{background:#fff;border:1px solid #e1ecef;border-radius:16px;padding:18px;box-shadow:0 4px 18px rgba(16,43,58,.04)}.ndvn-lead-wallet .ndvn-lw-panel h3{margin:0 0 12px;font-size:16px;color:#173547}.ndvn-lead-wallet .ndvn-lw-note{margin:10px 0 0;font-size:12px;color:#6b7f8d}.ndvn-lead-wallet .ndvn-lw-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:end}.ndvn-lead-wallet .ndvn-lw-form label{display:block;font-size:13px;font-weight:700;color:#34566a}.ndvn-lead-wallet .ndvn-lw-form select{display:block;width:100%;min-height:46px;margin-top:6px;border:1px solid #cfe0e6;border-radius:12px;background:#fff;color:#173547;padding:0 12px;font:inherit}.ndvn-lead-wallet .ndvn-lw-form button{min-height:46px;padding:0 18px;border:0;border-radius:12px;background:#008e83;color:#fff;font-weight:800;cursor:pointer;white-space:nowrap}.ndvn-lead-wallet .ndvn-lw-alert{margin:0 0 14px;padding:12px 14px;border-radius:12px;background:#e9f7f3;color:#0d695f;font-size:13px;font-weight:700}.ndvn-lead-wallet .ndvn-lw-bank{padding:14px;border-radius:14px;background:#f7fbfb;border:1px dashed #cfe3e2}.ndvn-lead-wallet .ndvn-lw-bank p{margin:0 0 8px;color:#42606f;font-size:13px}.ndvn-lead-wallet .ndvn-lw-bank p:last-child{margin-bottom:0}.ndvn-lead-wallet .ndvn-lw-bank strong{color:#15384d}.ndvn-lead-wallet .ndvn-lw-table{width:100%;border-collapse:collapse}.ndvn-lead-wallet .ndvn-lw-table th,.ndvn-lead-wallet .ndvn-lw-table td{padding:11px 10px;border-top:1px solid #e8eff2;text-align:left;font-size:13px;vertical-align:top}.ndvn-lead-wallet .ndvn-lw-table th{padding-top:0;border-top:0;color:#6b8190;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.03em}.ndvn-lead-wallet .ndvn-lw-table td strong{color:#173547}.ndvn-lead-wallet .ndvn-lw-status{display:inline-flex;align-items:center;padding:6px 10px;border-radius:999px;font-size:12px;font-weight:800}.ndvn-lead-wallet .ndvn-lw-status.pending{background:#fff4d8;color:#8a6514}.ndvn-lead-wallet .ndvn-lw-status.approved{background:#e7f7ef;color:#1f7a4f}.ndvn-lead-wallet .ndvn-lw-status.rejected{background:#fdeceb;color:#a64747}.ndvn-lead-wallet .ndvn-lw-empty{padding:14px;border-radius:12px;background:#f7fafb;color:#698090;font-size:13px}.ndvn-lead-wallet .ndvn-lw-help{margin-top:12px;font-size:12px;color:#6d8290}.ndvn-lead-wallet .ndvn-lw-help a{color:#007f75;text-decoration:none;font-weight:700}@media(max-width:860px){.ndvn-lead-wallet .ndvn-lw-head{display:block}.ndvn-lead-wallet .ndvn-lw-badge{margin-top:14px;min-width:0}.ndvn-lead-wallet .ndvn-lw-grid{grid-template-columns:1fr}.ndvn-lead-wallet .ndvn-lw-form{grid-template-columns:1fr}.ndvn-lead-wallet .ndvn-lw-head h2{font-size:24px}}@media(max-width:640px){.ndvn-lead-wallet .ndvn-lw-head,.ndvn-lead-wallet .ndvn-lw-body{padding:16px}.ndvn-lead-wallet .ndvn-lw-panel{padding:14px}.ndvn-lead-wallet .ndvn-lw-table thead{display:none}.ndvn-lead-wallet .ndvn-lw-table,.ndvn-lead-wallet .ndvn-lw-table tbody,.ndvn-lead-wallet .ndvn-lw-table tr,.ndvn-lead-wallet .ndvn-lw-table td{display:block;width:100%}.ndvn-lead-wallet .ndvn-lw-table tr{padding:10px 0;border-top:1px solid #e8eff2}.ndvn-lead-wallet .ndvn-lw-table td{border:0;padding:4px 0}.ndvn-lead-wallet .ndvn-lw-table td:before{content:attr(data-label);display:block;font-size:11px;text-transform:uppercase;letter-spacing:.03em;color:#7c909d;font-weight:800;margin-bottom:2px}}</style>';
  echo '<div class="ndvn-lw-head"><div><h2>Ví kết nối môi giới</h2><p>Quản lý lượt kết nối để gửi đề xuất cho khách đang tìm mua hoặc thuê. Chỉ lượt đã thanh toán hoặc do Admin cấp mới dùng để gửi đề xuất. Mỗi đề xuất giữ 1 lượt; hoàn khi khách từ chối hoặc sau 7 ngày chưa phản hồi.</p></div><div class="ndvn-lw-badge"><small>Số lượt hiện có</small><strong>'.(int)$balance.'</strong><span>lượt khả dụng</span></div></div>';
  echo '<div class="ndvn-lw-body">';
  if($balance<=0)echo '<div class="ndvn-lw-alert">Chưa có lượt kết nối. Anh/chị có thể xem nhu cầu và tin phù hợp, nhưng cần mua lượt hoặc được Admin cấp trước khi gửi đề xuất.</div>';
  echo '<div class="ndvn-lw-pills"><span>Không tự tặng lượt kết nối</span><span>Chỉ mở liên hệ khi khách đồng ý</span><span>Gói mua không thay thế đăng tin / đẩy tin</span></div>';
  $msg=isset($_GET['lead_msg'])?sanitize_key(wp_unslash($_GET['lead_msg'])):'';
  if($msg==='created')echo '<div class="ndvn-lw-alert" role="status">Đã tạo yêu cầu mua gói. Vui lòng chuyển khoản theo hướng dẫn, Admin sẽ đối soát và cộng lượt sau khi xác nhận.</div>';
  echo '<div class="ndvn-lw-grid">';
  echo '<div class="ndvn-lw-panel"><h3>Đăng ký gói kết nối</h3>';
  echo '<form class="ndvn-lw-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_lead_order">'.wp_nonce_field('ndvn_lead_order','ndvn_lead_nonce',true,false).'<label>Chọn gói phù hợp<select name="ndvn_plan">';
  foreach($plans as $key=>$plan)echo '<option value="'.esc_attr($key).'">'.esc_html($plan['name'].' – '.number_format_i18n($plan['price']).'đ – '.$plan['credits'].' lượt').'</option>';
  echo '</select></label><button type="submit">Đăng ký gói</button></form>';
  echo '<p class="ndvn-lw-note">Gợi ý: Pro phù hợp môi giới đang thử nghiệm, VIP phù hợp môi giới cần gửi đề xuất thường xuyên.</p>';
  echo '<div class="ndvn-lw-help">Cần xem nhu cầu của khách? Vào mục <a href="'.esc_url(home_url('/khach-dang-tim/')).'">Nhu cầu khách đang tìm kiếm</a>.</div>';
  echo '</div>';
  echo '<div class="ndvn-lw-panel"><h3>Hướng dẫn thanh toán</h3>';
  if(!empty($bank['bank'])&&!empty($bank['account'])){
   echo '<div class="ndvn-lw-bank"><p><strong>Ngân hàng:</strong> '.esc_html($bank['bank']).'</p><p><strong>Số tài khoản:</strong> '.esc_html($bank['account']).'</p><p><strong>Chủ tài khoản:</strong> '.esc_html($bank['owner']??'').'</p><p><strong>Nội dung chuyển khoản:</strong> NDKETNOI [mã đơn]</p></div>';
  } else {
   echo '<div class="ndvn-lw-empty">Admin chưa cấu hình thông tin ngân hàng. Vui lòng liên hệ quản trị để được hướng dẫn thanh toán.</div>';
  }
  echo '<p class="ndvn-lw-note">Sau khi chuyển khoản, đơn sẽ ở trạng thái chờ đối soát. Khi Admin xác nhận nhận tiền, lượt sẽ được cộng vào ví của anh/chị.</p>';
  echo '</div>';
  echo '</div>';
  echo '<div class="ndvn-lw-panel" style="margin-top:16px"><h3>Yêu cầu thanh toán gần đây</h3>';
  if(!$orders){echo '<div class="ndvn-lw-empty">Chưa có yêu cầu đăng ký gói nào.</div>';}
  else {
   // Compact one-line rows: package · #id · date | amount + status. Older orders folded.
   $row=function($o)use($status_map){$st=(string)get_post_meta($o->ID,'_ndvn_lead_order_status',true);$label=$status_map[$st]??'Không xác định';
    return '<li class="ndvn-lw-o"><span class="ndvn-lw-o-l"><b>'.esc_html(get_post_meta($o->ID,'_ndvn_lead_order_name',true)).'</b><small>#'.(int)$o->ID.' · '.esc_html(get_the_date('d/m/Y',$o)).'</small></span><span class="ndvn-lw-o-r"><b>'.number_format_i18n((int)get_post_meta($o->ID,'_ndvn_lead_order_amount',true)).'đ</b><span class="ndvn-lw-status '.esc_attr($st).'">'.esc_html($label).'</span></span></li>';};
   echo '<ul class="ndvn-lw-orders">';foreach(array_slice($orders,0,3) as $o)echo $row($o);echo '</ul>';
   if(count($orders)>3){echo '<details class="ndvn-lw-more"><summary>Xem thêm '.(count($orders)-3).' đơn cũ hơn</summary><ul class="ndvn-lw-orders">';foreach(array_slice($orders,3) as $o)echo $row($o);echo '</ul></details>';}
   echo '<style>.ndvn-lw-orders{list-style:none;margin:8px 0 0;padding:0}.ndvn-lw-o{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-top:1px solid #e6eeec}.ndvn-lw-o:first-child{border-top:0}.ndvn-lw-o-l,.ndvn-lw-o-r{display:flex;flex-direction:column;gap:3px}.ndvn-lw-o-r{align-items:flex-end;text-align:right}.ndvn-lw-o-l small{color:#6b7778;font-size:12.5px}.ndvn-lw-o b{font-size:15px}.ndvn-lw-o .ndvn-lw-status{font-size:12px;padding:2px 9px}.ndvn-lw-more summary{cursor:pointer;color:#0f766e;font-weight:600;padding:8px 0 2px;font-size:14px}</style>';
  }
  echo '</div>';
  echo '</div>';
  echo '</section>';return ob_get_clean();
 }
 public static function order(){
  if(!is_user_logged_in()||!self::agent(get_current_user_id()))wp_die('Chỉ dành cho môi giới đang hoạt động.',403);
  $nonce=isset($_POST['ndvn_lead_nonce'])?sanitize_text_field(wp_unslash($_POST['ndvn_lead_nonce'])):'';
  if(!wp_verify_nonce($nonce,'ndvn_lead_order'))wp_die('Yêu cầu không hợp lệ.',403);
  $key=isset($_POST['ndvn_plan'])?sanitize_key(wp_unslash($_POST['ndvn_plan'])):'';$plans=self::plans();if(!isset($plans[$key]))wp_die('Gói không hợp lệ.',400);
  if(get_transient('ndvn_lead_order_rate_'.get_current_user_id()))wp_die('Vui lòng thử lại sau 30 giây.',429);
  $p=$plans[$key];$id=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_author'=>get_current_user_id(),'post_title'=>'Đơn kết nối – '.$p['name']],true);
  if(is_wp_error($id))wp_die('Không thể tạo đơn.',500);
  update_post_meta($id,'_ndvn_lead_order_status','pending');update_post_meta($id,'_ndvn_lead_order_plan',$key);update_post_meta($id,'_ndvn_lead_order_name',$p['name']);update_post_meta($id,'_ndvn_lead_order_amount',$p['price']);update_post_meta($id,'_ndvn_lead_order_credits',$p['credits']);
  set_transient('ndvn_lead_order_rate_'.get_current_user_id(),1,30);
  wp_mail(get_option('admin_email'),'Đơn lượt kết nối mới #'.$id,'Đối soát đơn #'.$id.' trong Trung tâm điều hành > Kết nối môi giới.');
  wp_safe_redirect(add_query_arg('lead_msg','created',home_url('/khach-dang-tim/')));exit;
 }
 public static function decide(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $id=isset($_POST['id'])?absint($_POST['id']):0;$choice=isset($_POST['choice'])?sanitize_key(wp_unslash($_POST['choice'])):'';
  $nonce=isset($_POST['_wpnonce'])?sanitize_text_field(wp_unslash($_POST['_wpnonce'])):'';
  if(!wp_verify_nonce($nonce,'ndvn_lead_decide_'.$id)||get_post_type($id)!==self::ORDER||!in_array($choice,['approved','rejected'],true))wp_die('Yêu cầu không hợp lệ.',403);
  if(get_post_meta($id,'_ndvn_lead_order_status',true)!=='pending')wp_die('Đơn đã xử lý, không thể duyệt lại.',409);
  $uid=(int)get_post_field('post_author',$id);$credits=(int)get_post_meta($id,'_ndvn_lead_order_credits',true);$key=get_post_meta($id,'_ndvn_lead_order_plan',true);
  if($choice==='approved' && !isset(self::plans()[$key]))wp_die('Gói không hợp lệ.',400);
  // Option name is unique in MySQL; prevents double approval under parallel requests.
  if(!add_option('ndvn_lead_decision_lock_'.$id,(string)time(),'','no'))wp_die('Đơn đang được xử lý.',409);
  if($choice==='approved' && !self::write($uid,$credits,'order_approved',$id)){delete_option('ndvn_lead_decision_lock_'.$id);wp_die('Không thể cộng lượt.',500);}
  update_post_meta($id,'_ndvn_lead_order_status',$choice);update_post_meta($id,'_ndvn_lead_order_processed_by',get_current_user_id());update_post_meta($id,'_ndvn_lead_order_processed_at',time());
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$choice==='approved'?'Đã cộng lượt kết nối':'Yêu cầu mua lượt không được duyệt',$choice==='approved'?'Đơn của bạn đã được xác nhận.':'Kiểm tra lại thông tin chuyển khoản.',home_url('/khach-dang-tim/'));
  $source=isset($_POST['ndvn_source'])?sanitize_key(wp_unslash($_POST['ndvn_source'])):'';
  if($source==='connections')$target=home_url('/dieu-hanh/?nd_tab=connections');
  elseif($source==='payments')$target=home_url('/dieu-hanh/?nd_tab=payments');
  else $target=admin_url('admin.php?page=ndvn-lead-revenue');
  wp_safe_redirect($target);exit;
 }
 public static function grant(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_lead_grant');
  $uid=isset($_POST['uid'])?absint($_POST['uid']):0;
  $credits=isset($_POST['credits'])?absint($_POST['credits']):0;
  if(!self::agent($uid) || $credits<1 || $credits>50)wp_die('Tài khoản hoặc số lượt không hợp lệ.',400);
  if(!self::write($uid,$credits,'admin_grant',get_current_user_id()))wp_die('Không thể cộng lượt.',500);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Admin cấp lượt kết nối','Bạn được cấp thêm '.$credits.' lượt để gửi đề xuất cho khách có nhu cầu tìm mua/thuê.',home_url('/khach-dang-tim/'));
  wp_safe_redirect(add_query_arg('lead_admin_msg','granted',admin_url('admin.php?page=ndvn-lead-revenue')));exit;
 }
 public static function toggle_agent(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_lead_agent_toggle');
  $uid=isset($_POST['uid'])?absint($_POST['uid']):0;
  $status=isset($_POST['status'])?sanitize_key(wp_unslash($_POST['status'])):'';
  if(!$uid || user_can($uid,'manage_options') || get_user_meta($uid,'nd_profile_type',true)!=='agent' || !in_array($status,['active','blocked'],true))wp_die('Dữ liệu tài khoản không hợp lệ.',400);
  update_user_meta($uid,'_ndvn_agent_connection_status',$status);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'account',$status==='blocked'?'Quyền kết nối bị tạm khóa':'Quyền kết nối đã được mở',$status==='blocked'?'Bạn vẫn quản lý tin và tài khoản bình thường, nhưng tạm thời không thể gửi đề xuất.':'Bạn có thể tiếp tục gửi đề xuất khi có lượt hợp lệ.',home_url('/khach-dang-tim/'));
  add_user_meta($uid,'_ndvn_lead_ledger',wp_json_encode(['at'=>current_time('mysql',true),'change'=>0,'reason'=>'admin_status_'.$status,'ref'=>get_current_user_id()]),false);
  wp_safe_redirect(add_query_arg('lead_admin_msg','status',admin_url('admin.php?page=ndvn-lead-revenue')));exit;
 }
 /** Display the lead orders inside the site's existing operations dashboard. */
 public static function status_count($status='pending'){
  if(!current_user_can('manage_options'))return 0;
  $q=new WP_Query(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false,'meta_query'=>[['key'=>'_ndvn_lead_order_status','value'=>$status]]]);
  return (int)$q->found_posts;
 }
 public static function dashboard_orders($status='pending',$compact=false){
  if(!current_user_can('manage_options'))return;
  if(!in_array($status,['pending','approved','rejected'],true))$status='pending';
  $list=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>50,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>'_ndvn_lead_order_status','value'=>$status]]]);
  echo '<section class="nd-ops-panel ndvn-lead-orders"><div class="ndvn-panel-head"><div><h3>Đơn kết nối môi giới '.($compact?'':'· Đối soát').'</h3><p>Kiểm tra sao kê ngân hàng trước khi xác nhận đã nhận tiền.</p></div>';
  if($compact)echo '<a href="'.esc_url(home_url('/dieu-hanh/?nd_tab=connections')).'">Quản lý chi tiết</a>';
  echo '</div>';
  if(!$compact){
   echo '<div class="nd-ops-filter">';
   foreach(['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'] as $value=>$label)echo '<a '.($value===$status?'aria-current="page"':'').' href="'.esc_url(add_query_arg(['nd_tab'=>'connections','nd_lead_status'=>$value],home_url('/dieu-hanh/'))).'">'.esc_html($label).'</a>';
   echo '</div>';
  }
  if(!$list){echo '<p>Không có đơn kết nối ở trạng thái này.</p></section>';return;}
  echo '<div class="nd-ops-table-wrap"><table class="nd-ops-table"><thead><tr><th>Đơn</th><th>Môi giới</th><th>Gói / Lượt</th><th>Số tiền</th><th>Trạng thái & xử lý</th></tr></thead><tbody>';
  foreach($list as $o){
   $id=(int)$o->ID;$user=get_userdata($o->post_author);
   $label=['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'][$status]??$status;
   echo '<tr><td><strong>#'.$id.'</strong><br><small>'.esc_html(get_the_date('d/m/Y H:i',$id)).'</small></td><td>'.esc_html($user?$user->display_name:'Tài khoản không còn tồn tại').'<br><small>#'.(int)$o->post_author.'</small></td><td>'.esc_html((string)get_post_meta($id,'_ndvn_lead_order_name',true)).'<br><small>'.(int)get_post_meta($id,'_ndvn_lead_order_credits',true).' lượt</small></td><td><strong>'.esc_html(number_format_i18n((int)get_post_meta($id,'_ndvn_lead_order_amount',true))).'đ</strong></td><td>'.esc_html($label);
   if($status==='pending'){
    echo '<div class="nd-ops-actions">';
    foreach(['approved'=>'Đã nhận tiền · Duyệt','rejected'=>'Từ chối'] as $choice=>$button){
     echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_lead_decide"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="choice" value="'.esc_attr($choice).'"><input type="hidden" name="ndvn_source" value="'.($compact?'payments':'connections').'">'.wp_nonce_field('ndvn_lead_decide_'.$id,'_wpnonce',true,false).'<button type="submit">'.esc_html($button).'</button></form>';
    }
    echo '</div>';
   }
   echo '</td></tr>';
  }
  echo '</tbody></table></div><p class="ndvn-footnote">Hiển thị tối đa 50 đơn gần nhất theo trạng thái, không tự ghi nhận tiền. Mỗi đơn chỉ được duyệt một lần.</p></section>';
 }
 public static function save_settings(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_lead_save_settings');
  $raw=isset($_POST['free_limit'])?wp_unslash($_POST['free_limit']):null;
  if(!is_scalar($raw) || !preg_match('/^[0-9]{1,3}$/',(string)$raw))wp_die('Hạn mức phải là số nguyên từ 1 đến 200.',400);
  $limit=(int)$raw;
  if($limit<1 || $limit>200)wp_die('Hạn mức phải từ 1 đến 200 tin.',400);
  update_option('ndvn_free_listing_limit',$limit,false);
  $bank=[];
  foreach(['bank','account','owner'] as $field)$bank[$field]=isset($_POST[$field])&&is_scalar($_POST[$field])?sanitize_text_field(wp_unslash($_POST[$field])):'';
  update_option('ndvn_lead_bank',$bank,false);
  wp_safe_redirect(add_query_arg(['nd_tab'=>'connections','nd_settings'=>'saved'],home_url('/dieu-hanh/')));exit;
 }
 public static function dashboard_admin(){
  if(!current_user_can('manage_options'))return;
  $limit=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::free_limit():3;
  $bank=(array)get_option('ndvn_lead_bank',[]);
  $pending=self::status_count('pending');
  $status=isset($_GET['nd_lead_status'])?sanitize_key(wp_unslash($_GET['nd_lead_status'])):'pending';
  echo '<div class="nd-ops-panel"><h3>Kết nối môi giới · Chính sách & doanh thu</h3><p>Đơn chờ đối soát: <strong>'.(int)$pending.'</strong> · Giới hạn tài khoản miễn phí hiện tại: <strong>'.(int)$limit.' tin</strong>. Gói kết nối là dịch vụ độc lập với gói đăng tin.</p><p>Đơn chỉ được cộng lượt khi Admin xác nhận tiền thực nhận.</p></div>';
  if(isset($_GET['nd_settings']) && sanitize_key(wp_unslash($_GET['nd_settings']))==='saved')echo '<p class="nd-alert" role="status">Đã lưu cấu hình hạn mức miễn phí và tài khoản nhận thanh toán.</p>';
  self::dashboard_orders($status,false);
  echo '<section class="nd-ops-panel"><h3>Cấu hình chính sách & thanh toán</h3><p>Thay đổi hạn mức tin miễn phí sẽ áp dụng cho các tài khoản chưa có gói đăng tin có hiệu lực. Không xóa tin hiện có; tài khoản vượt hạn mức mới không thể đăng thêm cho đến khi giảm tin hoặc nâng gói.</p>';
  echo '<form class="nd-ops-form" action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="ndvn_lead_save_settings">'.wp_nonce_field('ndvn_lead_save_settings','_wpnonce',true,false);
  echo '<label><strong>Hạn mức đăng tin miễn phí (tin đang hiển thị + chờ duyệt)</strong><input type="number" name="free_limit" min="1" max="200" step="1" required value="'.(int)$limit.'"></label>';
  echo '<h4>Ngân hàng nhận tiền kết nối</h4>';
  foreach(['bank'=>'Ngân hàng','account'=>'Số tài khoản','owner'=>'Chủ tài khoản'] as $field=>$label)echo '<label>'.esc_html($label).'<input type="text" name="'.esc_attr($field).'" maxlength="120" value="'.esc_attr((string)($bank[$field]??'')).'"></label>';
  echo '<button type="submit">Lưu cấu hình</button></form>';
  echo '<p class="ndvn-footnote">Để cấp lượt khuyến mại hoặc khóa kết nối của từng môi giới: <a href="'.esc_url(admin_url('admin.php?page=ndvn-lead-revenue')).'">Quản lý môi giới nâng cao</a>.</p></section>';
 }
 public static function admin(){
  if(!current_user_can('manage_options'))return;
  if(isset($_POST['ndvn_save_bank'])){
   check_admin_referer('ndvn_lead_bank');$bank=[];foreach(['bank','account','owner'] as $key)$bank[$key]=isset($_POST[$key])?sanitize_text_field(wp_unslash($_POST[$key])):'';update_option('ndvn_lead_bank',$bank,false);echo '<div class="updated"><p>Đã lưu thông tin ngân hàng.</p></div>';
  }
  $bank=(array)get_option('ndvn_lead_bank',[]);$orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>100,'orderby'=>'date','order'=>'DESC']);$gross=0;$pending=0;$count=0;
  foreach($orders as $o){$s=get_post_meta($o->ID,'_ndvn_lead_order_status',true);if($s==='approved'){$gross+=(int)get_post_meta($o->ID,'_ndvn_lead_order_amount',true);$count++;}if($s==='pending')$pending++;}
  echo '<div class="wrap"><h1>Doanh thu kết nối & quản lý môi giới</h1><p>Chính sách: tài khoản miễn phí tối đa '.(int)NhaDep_AI_Commercial_Plans::free_limit().' tin đang công khai/chờ duyệt; không tự tặng lượt gửi đề xuất. Lượt kết nối chỉ cấp từ đơn đã đối soát hoặc Admin cấp có ghi lịch sử.</p><p>Doanh thu từ các đơn đã duyệt trong 100 đơn gần nhất (không phải doanh thu toàn thời gian): <strong>'.number_format_i18n($gross).'đ</strong>. Đơn đã duyệt: '.(int)$count.'. Đơn đang chờ: '.(int)$pending.'.</p>';
  echo '<h2>Cấu hình chuyển khoản</h2><form method="post">'.wp_nonce_field('ndvn_lead_bank','_wpnonce',true,false).'<input type="hidden" name="ndvn_save_bank" value="1">';foreach(['bank'=>'Ngân hàng','account'=>'Số tài khoản','owner'=>'Chủ tài khoản'] as $key=>$label)echo '<p><label>'.esc_html($label).' <input class="regular-text" name="'.esc_attr($key).'" value="'.esc_attr($bank[$key]??'').'"></label></p>';echo '<button class="button button-primary">Lưu</button></form>';
  echo '<h2>Đối soát đơn gói kết nối</h2><table class="widefat striped"><thead><tr><th>Đơn</th><th>Môi giới</th><th>Gói</th><th>Số tiền</th><th>Trạng thái</th><th>Xử lý</th></tr></thead><tbody>';
  foreach($orders as $o){$s=get_post_meta($o->ID,'_ndvn_lead_order_status',true);$u=get_userdata($o->post_author);echo '<tr><td>#'.(int)$o->ID.'</td><td>'.esc_html($u?$u->display_name:'—').'</td><td>'.esc_html(get_post_meta($o->ID,'_ndvn_lead_order_name',true)).'</td><td>'.number_format_i18n((int)get_post_meta($o->ID,'_ndvn_lead_order_amount',true)).'đ</td><td>'.esc_html(['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'][$s]??'Không xác định').'</td><td>';
   if($s==='pending')foreach(['approved'=>'Duyệt sau khi nhận tiền','rejected'=>'Từ chối'] as $choice=>$label)echo '<form style="display:inline-block;margin:0 8px 6px 0" action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="ndvn_lead_decide"><input type="hidden" name="id" value="'.(int)$o->ID.'"><input type="hidden" name="choice" value="'.esc_attr($choice).'">'.wp_nonce_field('ndvn_lead_decide_'.$o->ID,'_wpnonce',true,false).'<button class="button">'.esc_html($label).'</button></form>';
   echo '</td></tr>';}
  echo '</tbody></table>';
  echo '<h2>Quản lý môi giới & cấp lượt khuyến mại</h2><p>Chỉ Admin mới cấp lượt không thu tiền. Tất cả lần cấp được lưu lịch sử ví. Khóa môi giới sẽ chặn gửi đề xuất và mua lượt, không xóa tin hoặc dữ liệu cũ.</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;padding:14px;background:white;border:1px solid #dcdcde;border-radius:8px">'.wp_nonce_field('ndvn_lead_grant','_wpnonce',true,false).'<input type="hidden" name="action" value="ndvn_lead_grant"><label>ID tài khoản môi giới <input name="uid" type="number" min="1" required></label><label>Số lượt cấp <input name="credits" type="number" min="1" max="50" required></label><button class="button button-primary" type="submit">Cấp lượt & ghi nhật ký</button></form>';
  $agents=get_users(['number'=>100,'orderby'=>'registered','order'=>'DESC','meta_key'=>'nd_profile_type','meta_value'=>'agent']);
  echo '<table class="widefat striped" style="margin-top:14px"><thead><tr><th>Môi giới</th><th>Email</th><th>Trạng thái</th><th>Lượt</th><th>Thao tác</th></tr></thead><tbody>';
  if(!$agents)echo '<tr><td colspan="5">Chưa có tài khoản môi giới.</td></tr>';
  foreach($agents as $u){$uid=(int)$u->ID;self::initialize($uid);$blocked=get_user_meta($uid,'_ndvn_agent_connection_status',true)==='blocked';
   echo '<tr><td>#'.(int)$uid.' · '.esc_html($u->display_name).'</td><td>'.esc_html($u->user_email).'</td><td>'.($blocked?'Đã khóa kết nối':'Đang hoạt động').'</td><td>'.(int)get_user_meta($uid,'_ndvn_lead_credits',true).($blocked?' (đang khóa)':'').'</td><td>';
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('ndvn_lead_agent_toggle','_wpnonce',true,false).'<input type="hidden" name="action" value="ndvn_lead_toggle"><input type="hidden" name="uid" value="'.(int)$uid.'"><input type="hidden" name="status" value="'.($blocked?'active':'blocked').'"><button class="button" type="submit">'.($blocked?'Mở kết nối':'Khóa kết nối').'</button></form>';
   if(!$blocked)echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="margin-top:5px">'.wp_nonce_field('ndvn_lead_grant','_wpnonce',true,false).'<input type="hidden" name="action" value="ndvn_lead_grant"><input type="hidden" name="uid" value="'.(int)$uid.'"><input aria-label="Số lượt cấp" name="credits" type="number" min="1" max="50" value="1" style="width:65px"><button class="button" type="submit">Cấp lượt</button></form>';
   echo '</td></tr>';
  }
  echo '</tbody></table><p><em>Hiển thị 100 môi giới đăng ký gần nhất; các trường hợp khác có thể kiểm tra trong Thành viên WordPress.</em></p></div>';
 }
}
NDVN_Lead_Commerce::boot();
