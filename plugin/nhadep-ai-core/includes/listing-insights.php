<?php
/** v1.3: completed listings, lightweight view metrics, and scheduled listing reminders. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Listing_Insights {
 const DAYS=90;
 public static function boot(){
  add_action('admin_post_nd_listing_complete',[__CLASS__,'complete']);
  add_action('admin_post_nd_listing_reopen',[__CLASS__,'reopen']);
  add_action('template_redirect',[__CLASS__,'count_view']);
  add_action('nd_property_lead_created',[__CLASS__,'count_lead'],20,2);
  add_shortcode('nd_listing_stats',[__CLASS__,'stats']);
  add_action('nd_listing_daily_check',[__CLASS__,'daily_check']);
  add_action('init',[__CLASS__,'schedule']);
  add_action('transition_post_status',[__CLASS__,'on_transition'],40,3);
 }
 public static function schedule(){if(!wp_next_scheduled('nd_listing_daily_check'))wp_schedule_event(time()+HOUR_IN_SECONDS,'daily','nd_listing_daily_check');}
 public static function on_transition($new,$old,$post){
  if($post->post_type!=='nd_property'||$new===$old)return;
  if($new==='publish' && $old!=='publish' && get_post_meta($post->ID,'_nd_closed',true)===''){
   update_post_meta($post->ID,'_nd_listing_expires',time()+self::DAYS*DAY_IN_SECONDS);
   delete_post_meta($post->ID,'_nd_listing_remind');
  }
 }
 public static function completed($id){return in_array(get_post_meta($id,'_nd_closed',true),['sold','rented'],true);}
 public static function complete_form($id){
  if(!NhaDep_AI_Listing_Actions::owned($id)||self::completed($id)||!in_array(get_post_status($id),['publish','pending','draft'],true))return '';
  $out='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" onsubmit="return confirm(\'Đánh dấu đã giao dịch và ẩn tin?\')"><input type="hidden" name="action" value="nd_listing_complete"><input type="hidden" name="nd_id" value="'.(int)$id.'">';
  $out.=wp_nonce_field('nd_listing_complete_'.$id,'nd_nonce',true,false);
  return $out.'<select name="nd_outcome" aria-label="Kết quả giao dịch"><option value="sold">Đã bán</option><option value="rented">Đã cho thuê</option></select><button type="submit">Đã giao dịch</button></form>';
 }
 public static function reopen_form($id){
  if(!NhaDep_AI_Listing_Actions::owned($id)||!self::completed($id))return '';
  return '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_listing_reopen"><input type="hidden" name="nd_id" value="'.(int)$id.'">'.wp_nonce_field('nd_listing_reopen_'.$id,'nd_nonce',true,false).'<button type="submit">Mở lại / gửi duyệt</button></form>';
 }
 private static function authorize($kind){
  $id=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;
  $nonce=isset($_POST['nd_nonce'])&&is_string($_POST['nd_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_nonce'])):'';
  if(!$id||!class_exists('NhaDep_AI_Listing_Actions')||!NhaDep_AI_Listing_Actions::owned($id)||!wp_verify_nonce($nonce,'nd_listing_'.$kind.'_'.$id))wp_die('Bạn không có quyền thực hiện.',403);
  return $id;
 }
 private static function redirect($message){wp_safe_redirect(add_query_arg('nd_listing_result',$message,home_url('/tin-cua-toi/')));exit;}
 public static function complete(){
  $id=self::authorize('complete');$choice=isset($_POST['nd_outcome'])&&is_string($_POST['nd_outcome'])?sanitize_key(wp_unslash($_POST['nd_outcome'])):'';
  if(!in_array($choice,['sold','rented'],true)||self::completed($id)||!in_array(get_post_status($id),['publish','pending','draft'],true))self::redirect('invalid');
  $done=wp_update_post(['ID'=>$id,'post_status'=>'draft'],true);if(is_wp_error($done))self::redirect('invalid');
  update_post_meta($id,'_nd_closed',$choice);update_post_meta($id,'_nd_closed_at',time());
  delete_post_meta($id,'_nd_boost_until');delete_post_meta($id,'_nd_paid_boost_until');delete_post_meta($id,'_nd_paused');
  NhaDep_AI_Listing_Actions::record($id,$choice);
  self::redirect('completed');
 }
 public static function reopen(){
  $id=self::authorize('reopen');if(!self::completed($id)||get_post_status($id)!=='draft')self::redirect('invalid');
  if(class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::allows_new_listing(get_current_user_id()))self::redirect('quota'); /* fix-qa: same quota gate as resume/restore */
  $done=wp_update_post(['ID'=>$id,'post_status'=>'pending'],true);if(is_wp_error($done))self::redirect('invalid');
  delete_post_meta($id,'_nd_closed');delete_post_meta($id,'_nd_closed_at');delete_post_meta($id,'_nd_listing_expires');
  NhaDep_AI_Listing_Actions::record($id,'reopen');self::redirect('reopened');
 }
 public static function count_view(){
  if(!is_singular('nd_property')||is_preview()||is_user_logged_in()&&current_user_can('edit_others_posts'))return;
  $id=get_queried_object_id();if(!$id||get_post_status($id)!=='publish'||self::completed($id))return;
  if(is_user_logged_in()&&(int)get_post_field('post_author',$id)===get_current_user_id())return; /* fix-qa: the author's own views are not counted */
  // A first-party per-listing cookie suppresses repeated refreshes for 24h. Not unique persons, not security-grade analytics.
  $cookie='nd_seen_'.$id;
  if(isset($_COOKIE[$cookie]))return;
  $views=(int)get_post_meta($id,'_nd_views',true);
  update_post_meta($id,'_nd_views',min(2147483647,$views+1));
  if(!headers_sent())setcookie($cookie,'1',['expires'=>time()+DAY_IN_SECONDS,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
 }
 public static function count_lead($lead,$id){
  if(get_post_type($id)!=='nd_property')return;
  $n=(int)get_post_meta($id,'_nd_lead_count',true);
  update_post_meta($id,'_nd_lead_count',min(2147483647,$n+1));
 }
 public static function figures($id){return ['views'=>(int)get_post_meta($id,'_nd_views',true),'leads'=>(int)get_post_meta($id,'_nd_lead_count',true)];}
 public static function stats(){
  if(!is_user_logged_in())return class_exists('NhaDep_AI_Listing_Actions')?NhaDep_AI_Listing_Actions::login_card(home_url('/thong-ke-tin/'),'Đăng nhập để xem thống kê','Theo dõi lượt xem và khách liên hệ của từng tin đăng.'):'<p>Đăng nhập để xem thống kê.</p>'; /* fix-qa */
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>50,'orderby'=>'date','order'=>'DESC']);
  /* redesign-quan-ly-tin: compact header, KPI tiles and a status chip per row; same query and figures. */
  $rows=[];$tot=['views'=>0,'leads'=>0,'live'=>0];
  while($q->have_posts()){$q->the_post();$id=get_the_ID();$f=self::figures($id);$k=class_exists('NhaDep_AI_Listing_Actions')?NhaDep_AI_Listing_Actions::status_key($id):get_post_status($id);$rows[]=[$id,$f,$k];$tot['views']+=$f['views'];$tot['leads']+=$f['leads'];if($k==='publish')$tot['live']++;}
  wp_reset_postdata();
  ob_start();echo '<section class="nd-panel nd-listing-stats"><div class="nd-listing-head"><h2>Thống kê tin đăng</h2><a class="nd-stats-back" href="'.esc_url(home_url('/tin-cua-toi/')).'">Tin của tôi</a></div>';
  echo '<div class="nd-stats-kpis"><div><b>'.number_format_i18n(count($rows)).'</b><span>Tin đăng</span></div><div><b>'.number_format_i18n($tot['live']).'</b><span>Đang hiển thị</span></div><div><b>'.number_format_i18n($tot['views']).'</b><span>Lượt xem</span></div><div><b>'.number_format_i18n($tot['leads']).'</b><span>Liên hệ</span></div></div>';
  echo '<p class="nd-stats-note">Lượt xem ước tính theo cookie trình duyệt; liên hệ được đếm khi gửi biểu mẫu thành công. Số liệu chỉ để tham khảo.</p>';
  echo '<div class="nd-manager-overflow"><table class="nd-manager-table"><thead><tr><th>Tin đăng</th><th>Trạng thái</th><th>Lượt xem tham khảo</th><th>Liên hệ</th></tr></thead><tbody>';
  if(!$rows)echo '<tr><td colspan="4">Chưa có tin đăng.</td></tr>';
  foreach($rows as $r){list($id,$f,$k)=$r;echo '<tr><td><a href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a></td><td><span class="nd-status nd-status-'.esc_attr($k).'">'.esc_html(NhaDep_AI_Listing_Actions::status($id)).'</span></td><td>'.(int)$f['views'].'</td><td>'.(int)$f['leads'].'</td></tr>';}
  echo '</tbody></table></div></section>';return ob_get_clean();
 }
 public static function daily_check(){
  // Bounded batches to avoid full-table scans on large installations; WP-Cron requires traffic or real cron.
  $page=max(1,(int)get_option('nd_insights_scan_page',1));
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>100,'paged'=>$page,'fields'=>'ids','orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'_nd_listing_expires','compare'=>'EXISTS']]]);
  update_option('nd_insights_scan_page',$page >= (int)$q->max_num_pages ? 1 : $page+1,false);
  foreach($q->posts as $id){
   $deadline=(int)get_post_meta($id,'_nd_listing_expires',true);if(!$deadline)continue;
   $days=$deadline-time();$marker=$days<=0?'expired':($days<=7*DAY_IN_SECONDS?'7days':'');
   if(!$marker||get_post_meta($id,'_nd_listing_remind',true)===$marker)continue;
   update_post_meta($id,'_nd_listing_remind',$marker);
   $uid=(int)get_post_field('post_author',$id);if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'listing',$marker==='expired'?'Tin đã đến hạn rà soát':'Tin sắp đến hạn rà soát',$marker==='expired'?'Tin đăng đã đạt mốc 90 ngày. Hãy kiểm tra và cập nhật tình trạng giao dịch.':'Tin đăng sắp đến mốc 90 ngày. Hãy kiểm tra giá và tình trạng còn bán/cho thuê.',home_url('/tin-cua-toi/'));
  }
 }
}
NhaDep_AI_Listing_Insights::boot();
