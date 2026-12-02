<?php
/** Commercial project promotion inquiries and admin-only revenue summary.
 * No payments are collected or marked as paid by this module.
 */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Project_Revenue {
 const CPT='nd_promo_inquiry';
 const PLANS=[
  'intro'=>['name'=>'Giới thiệu dự án','price'=>2000000,'days'=>30],
  'featured'=>['name'=>'Dự án nổi bật','price'=>5000000,'days'=>30],
  'campaign'=>['name'=>'Chiến dịch dự án','price'=>10000000,'days'=>30]
 ];
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_shortcode('nd_project_promotion',[__CLASS__,'form']);
  add_action('admin_post_nd_promo_request',[__CLASS__,'submit']);
  add_action('admin_post_nopriv_nd_promo_request',[__CLASS__,'submit']);
  add_action('admin_menu',[__CLASS__,'menu']);
  add_action('add_meta_boxes_'.self::CPT,[__CLASS__,'box_register']);
  add_action('admin_post_nd_promo_review',[__CLASS__,'review']);
 }
 static function register(){register_post_type(self::CPT,[
  'label'=>'Yêu cầu quảng bá dự án','public'=>false,'show_ui'=>true,'show_in_rest'=>false,
  'supports'=>['title'],'menu_icon'=>'dashicons-megaphone',
  'capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true
 ]);}
 static function form(){
  $status=isset($_GET['nd_promo_status'])&&is_scalar($_GET['nd_promo_status'])?sanitize_key(wp_unslash($_GET['nd_promo_status'])):'';
  ob_start();echo '<section class="nd-container nd-section nd-panel"><h2>Đăng ký quảng bá dự án</h2><p>Bảng giá tham khảo, chưa phải cam kết đăng quảng cáo. Nhân viên sẽ xác minh dự án, thỏa thuận quyền lợi và phương thức thanh toán riêng trước khi kích hoạt.</p>';
  if($status==='sent')echo '<p role="status" class="nd-alert">Đã nhận yêu cầu. Chúng tôi sẽ liên hệ để xác nhận thông tin.</p>';
  if($status==='invalid')echo '<p role="alert" class="nd-alert">Dữ liệu không hợp lệ hoặc gửi quá nhanh.</p>';
  echo '<form method="post" class="nd-form" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_promo_request">';wp_nonce_field('nd_promo_request','nd_promo_nonce');
  echo '<label>Gói dự kiến<select required name="nd_promo_plan">';foreach(self::PLANS as $key=>$plan)echo '<option value="'.esc_attr($key).'">'.esc_html($plan['name'].' – '.number_format_i18n($plan['price']).'đ/30 ngày').'</option>';echo '</select></label>';
  echo '<label>Tên đơn vị / người liên hệ<input required maxlength="120" name="nd_promo_company"></label><label>Số điện thoại<input required maxlength="18" pattern="[0-9+(). -]{9,18}" name="nd_promo_phone"></label>';
  echo '<label>Tên dự án dự kiến quảng bá<input required maxlength="160" name="nd_promo_project"></label><label>Nguồn thông tin dự án (URL, nếu có)<input type="url" maxlength="250" name="nd_promo_source"></label>';
  echo '<label class="nd-consent"><input type="checkbox" required name="nd_promo_consent" value="1"> Tôi đồng ý để NHADATVN.VN sử dụng thông tin trên để liên hệ về yêu cầu quảng bá này theo chính sách quyền riêng tư.</label>';
  echo '<p style="display:none"><label>Website<input name="nd_promo_website" tabindex="-1" autocomplete="off"></label></p><button type="submit">Gửi yêu cầu tư vấn</button></form></section>';return ob_get_clean();
 }
 static function redirect($status){wp_safe_redirect(add_query_arg('nd_promo_status',$status,home_url('/quang-ba-du-an/')));exit;}
 static function submit(){
  $nonce=isset($_POST['nd_promo_nonce'])&&is_scalar($_POST['nd_promo_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_promo_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_promo_request')||empty($_POST['nd_promo_consent'])||!empty($_POST['nd_promo_website']))self::redirect('invalid');
  $plan=isset($_POST['nd_promo_plan'])&&is_scalar($_POST['nd_promo_plan'])?sanitize_key(wp_unslash($_POST['nd_promo_plan'])):'';
  $company=isset($_POST['nd_promo_company'])&&is_scalar($_POST['nd_promo_company'])?sanitize_text_field(wp_unslash($_POST['nd_promo_company'])):'';
  $phone=isset($_POST['nd_promo_phone'])&&is_scalar($_POST['nd_promo_phone'])?sanitize_text_field(wp_unslash($_POST['nd_promo_phone'])):'';
  $project=isset($_POST['nd_promo_project'])&&is_scalar($_POST['nd_promo_project'])?sanitize_text_field(wp_unslash($_POST['nd_promo_project'])):'';
  $source=isset($_POST['nd_promo_source'])&&is_scalar($_POST['nd_promo_source'])?esc_url_raw(wp_unslash($_POST['nd_promo_source'])):'';
  if(!isset(self::PLANS[$plan])||mb_strlen($company)<2||mb_strlen($company)>120||mb_strlen($project)<3||mb_strlen($project)>160||!preg_match('/^[0-9+(). \-]{9,18}$/D',$phone))self::redirect('invalid');
  $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';
  $limit='nd_promo_throttle_'.md5($ip.'|'.$phone);
  if(get_transient($limit))self::redirect('invalid');
  $id=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_title'=>'Quảng bá dự án: '.mb_substr($project,0,80)],true);
  if(is_wp_error($id))self::redirect('invalid');
  foreach(['plan'=>$plan,'company'=>$company,'phone'=>$phone,'project'=>$project,'source'=>$source,'status'=>'new','consent_at'=>current_time('mysql',true)] as $key=>$value)update_post_meta($id,'_nd_promo_'.$key,$value);
  set_transient($limit,1,5*MINUTE_IN_SECONDS);
  wp_mail(get_option('admin_email'),'Có yêu cầu quảng bá dự án','Yêu cầu #'.$id.' đang chờ quản trị viên xử lý.');
  self::redirect('sent');
 }
 static function box_register(){add_meta_box('nd_promo_review','Xử lý yêu cầu (không phải thanh toán)',[__CLASS__,'box'],self::CPT,'normal','high');}
 static function box($post){
  foreach(['company'=>'Đơn vị','phone'=>'Điện thoại','project'=>'Dự án','source'=>'Nguồn','plan'=>'Gói','status'=>'Trạng thái','consent_at'=>'Đồng ý lúc'] as $key=>$label){$value=get_post_meta($post->ID,'_nd_promo_'.$key,true);echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($value).'</p>';}
  if(!current_user_can('manage_options'))return;
  echo '<p>Chuyển trạng thái yêu cầu không kích hoạt quảng cáo, không ghi nhận thanh toán.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_promo_review"><input type="hidden" name="nd_inquiry_id" value="'.(int)$post->ID.'">';wp_nonce_field('nd_promo_review_'.$post->ID,'nd_promo_review_nonce');
  echo '<select name="nd_promo_state"><option value="new">Mới</option><option value="contacted">Đã liên hệ</option><option value="closed">Đã xử lý</option></select> <button class="button button-primary">Cập nhật</button></form>';
 }
 static function review(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền',403);
  $id=isset($_POST['nd_inquiry_id'])?absint($_POST['nd_inquiry_id']):0;
  $nonce=isset($_POST['nd_promo_review_nonce'])&&is_scalar($_POST['nd_promo_review_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_promo_review_nonce'])):'';
  $state=isset($_POST['nd_promo_state'])&&is_scalar($_POST['nd_promo_state'])?sanitize_key(wp_unslash($_POST['nd_promo_state'])):'';
  if(get_post_type($id)!==self::CPT||!wp_verify_nonce($nonce,'nd_promo_review_'.$id)||!in_array($state,['new','contacted','closed'],true))wp_die('Không hợp lệ',403);
  update_post_meta($id,'_nd_promo_status',$state);
  update_post_meta($id,'_nd_promo_updated_by',get_current_user_id());
  wp_safe_redirect(get_edit_post_link($id,'')?:admin_url('edit.php?post_type='.self::CPT));exit;
 }
 static function menu(){add_menu_page('Doanh thu NHADATVN.VN','Doanh thu NHADATVN','manage_options','nd_revenue',[__CLASS__,'dashboard'],'dashicons-chart-bar',57);}
 static function dashboard(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền',403);
  $groups=[['title'=>'Tin VIP','type'=>'nd_vip_order','meta'=>'_nd_order_status','price'=>'_nd_order_price'],['title'=>'Thành viên môi giới','type'=>'nd_membership_order','meta'=>'_nd_member_status','price'=>'_nd_member_price']];
  echo '<div class="wrap"><h1>Thống kê đơn đã duyệt</h1><p>Chỉ tổng hợp giá trị đơn đã được admin xác nhận. Đây không phải báo cáo tiền thực nhận, hóa đơn hay doanh thu kế toán. Không bao gồm hoàn tiền hoặc điều chỉnh.</p><table class="widefat striped"><thead><tr><th>Nguồn</th><th>Đơn được duyệt (tối đa 1000 đơn gần nhất)</th><th>Giá trị đơn đã duyệt</th></tr></thead><tbody>';
  $total=0;
  foreach($groups as $g){$ids=get_posts(['post_type'=>$g['type'],'post_status'=>'private','posts_per_page'=>1000,'fields'=>'ids','orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>$g['meta'],'value'=>'approved']]]);$sum=0;foreach($ids as $id)$sum+=max(0,(int)get_post_meta($id,$g['price'],true));$total+=$sum;echo '<tr><td>'.esc_html($g['title']).'</td><td>'.count($ids).'</td><td>'.esc_html(number_format_i18n($sum)).' đ</td></tr>';}
  echo '<tr><th>Tổng giá trị đơn đã duyệt trong phạm vi thống kê</th><th></th><th>'.esc_html(number_format_i18n($total)).' đ</th></tr></tbody></table><p>Yêu cầu quảng bá dự án mới là đầu mối kinh doanh, chưa tính vào doanh thu.</p></div>';
 }
}
NhaDep_AI_Project_Revenue::boot();
