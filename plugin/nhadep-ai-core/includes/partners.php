<?php
/** NHADATVN.VN: managed sponsor placements and service-partner enquiries, no payment automation. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Partners {
 const AD = 'nd_sponsor';
 const INQUIRY = 'nd_partner_request';
 const SLOTS = ['home_top'=>'Trang chủ – trước tin mới', 'home_bottom'=>'Trang chủ – bên dưới tin mới', 'property_detail'=>'Chi tiết bất động sản', 'property_sidebar'=>'Chi tiết bất động sản – cột phải (laptop)', 'service_directory'=>'Danh sách dịch vụ', 'project_archive'=>'Danh sách dự án'];
 const CATEGORIES = ['interior'=>'Nội thất', 'construction'=>'Xây dựng / sửa chữa', 'solar'=>'Điện mặt trời', 'moving'=>'Chuyển nhà', 'finance'=>'Tài chính / ngân hàng', 'other'=>'Dịch vụ khác'];
 static function boot() {
  add_action('init',[__CLASS__,'register']);
  add_action('add_meta_boxes_'.self::AD,[__CLASS__,'meta_boxes']);
  add_action('add_meta_boxes_'.self::INQUIRY,[__CLASS__,'inquiry_boxes']);
  add_action('save_post_'.self::AD,[__CLASS__,'save_ad'],10,2);
  add_shortcode('nd_ad_slot',[__CLASS__,'slot']);
  add_shortcode('nd_partner_services',[__CLASS__,'services']);
  add_shortcode('nd_partner_inquiry',[__CLASS__,'form']);
  add_action('admin_post_nopriv_nd_partner_submit',[__CLASS__,'submit']);
  add_action('admin_post_nd_partner_submit',[__CLASS__,'submit']);
 }
 static function register(){
  register_post_type(self::AD,['labels'=>['name'=>'Vị trí quảng cáo','singular_name'=>'Quảng cáo','add_new_item'=>'Thêm quảng cáo'],'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>['title','thumbnail'],'menu_icon'=>'dashicons-megaphone','capabilities'=>['create_posts'=>'manage_options','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','read_private_posts'=>'manage_options','delete_posts'=>'manage_options','delete_others_posts'=>'manage_options','edit_published_posts'=>'manage_options','delete_published_posts'=>'manage_options'],'map_meta_cap'=>true]);
  register_post_type(self::INQUIRY,['labels'=>['name'=>'Yêu cầu hợp tác','singular_name'=>'Yêu cầu hợp tác'],'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>['title'],'menu_icon'=>'dashicons-groups','capabilities'=>['create_posts'=>'do_not_allow','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','read_private_posts'=>'manage_options','delete_posts'=>'manage_options','delete_others_posts'=>'manage_options','edit_published_posts'=>'manage_options','delete_published_posts'=>'manage_options'],'map_meta_cap'=>true]);
 }
 static function meta_boxes(){add_meta_box('nd_sponsor_config','Cấu hình quảng cáo',[__CLASS__,'box'],self::AD,'normal','high');}
 static function inquiry_boxes(){add_meta_box('nd_partner_details','Thông tin yêu cầu hợp tác',[__CLASS__,'inquiry_box'],self::INQUIRY,'normal','high');}
 static function inquiry_box($post){if(!current_user_can('manage_options'))return;foreach(['company'=>'Doanh nghiệp / liên hệ','email'=>'Email','phone'=>'Điện thoại','category'=>'Nhóm dịch vụ','note'=>'Nội dung','consent_at'=>'Thời điểm đồng ý (UTC)'] as $key=>$label){$value=get_post_meta($post->ID,'_nd_partner_'.$key,true);echo '<p><strong>'.esc_html($label).': </strong>'.nl2br(esc_html((string)$value)).'</p>';}}
 static function box($post){
  wp_nonce_field('nd_sponsor_save_'.$post->ID,'nd_sponsor_nonce');
  $slot=get_post_meta($post->ID,'_nd_ad_slot',true);$url=get_post_meta($post->ID,'_nd_ad_url',true);$start=get_post_meta($post->ID,'_nd_ad_start',true);$end=get_post_meta($post->ID,'_nd_ad_end',true);$img=(int)get_post_meta($post->ID,'_nd_ad_image',true);
  echo '<p><strong>Chỉ quảng cáo Published và còn trong khoảng thời gian được chọn mới xuất hiện.</strong> Không tự kích hoạt bằng đơn hàng.</p><p><label>Vị trí <select name="nd_ad_slot">';foreach(self::SLOTS as $code=>$label)echo '<option value="'.esc_attr($code).'" '.selected($slot,$code,false).'>'.esc_html($label).'</option>';echo '</select></label></p>';
  echo '<p><label>Đường dẫn quảng cáo (https://) <input style="width:100%" type="url" name="nd_ad_url" value="'.esc_attr($url).'" placeholder="https://example.com"></label></p>';
  echo '<p><label>Media ID của ảnh banner (nếu có) <input type="number" min="0" name="nd_ad_image" value="'.esc_attr($img).'"> (trong Thư viện media)</label></p>';
  echo '<p><label>Ngày bắt đầu (tùy chọn) <input type="date" name="nd_ad_start" value="'.esc_attr($start).'"></label> &nbsp; <label>Ngày kết thúc (tùy chọn) <input type="date" name="nd_ad_end" value="'.esc_attr($end).'"></label></p>';
  echo '<p>Nhãn "Quảng cáo" được hiển thị bắt buộc. Chỉ quản trị viên có quyền cấu hình.</p>';
 }
 static function valid_date($v){return is_string($v)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)&&date_create_immutable($v)&&date_create_immutable($v)->format('Y-m-d')===$v;}
 static function save_ad($id,$post){
  if(!current_user_can('manage_options')||!$post||$post->post_type!==self::AD||wp_is_post_revision($id)||defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;
  $nonce=isset($_POST['nd_sponsor_nonce'])&&is_scalar($_POST['nd_sponsor_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_sponsor_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_sponsor_save_'.$id))return;
  $placement=isset($_POST['nd_ad_slot'])&&is_scalar($_POST['nd_ad_slot'])?sanitize_key(wp_unslash($_POST['nd_ad_slot'])):'';
  if(!isset(self::SLOTS[$placement]))$placement='home_bottom';
  update_post_meta($id,'_nd_ad_slot',$placement);
  $url=isset($_POST['nd_ad_url'])&&is_scalar($_POST['nd_ad_url'])?esc_url_raw(wp_unslash($_POST['nd_ad_url'])):'';
  $scheme=$url?strtolower((string)wp_parse_url($url,PHP_URL_SCHEME)):'';
  update_post_meta($id,'_nd_ad_url',in_array($scheme,['https','http'],true)?$url:'');
  $image=isset($_POST['nd_ad_image'])?absint($_POST['nd_ad_image']):0;
  update_post_meta($id,'_nd_ad_image',$image&&wp_attachment_is_image($image)?$image:0);
  foreach(['start','end'] as $k){$raw=isset($_POST['nd_ad_'.$k])&&is_scalar($_POST['nd_ad_'.$k])?sanitize_text_field(wp_unslash($_POST['nd_ad_'.$k])):'';update_post_meta($id,'_nd_ad_'.$k,self::valid_date($raw)?$raw:'');}
 }
 static function active($id,$today=null){
  if(get_post_type($id)!==self::AD||get_post_status($id)!=='publish')return false;
  if($today===null)$today=current_time('Y-m-d');
  $start=get_post_meta($id,'_nd_ad_start',true);$end=get_post_meta($id,'_nd_ad_end',true);
  return (!$start||$start<=$today)&&(!$end||$end>=$today)&&($start===''||$end===''||$start<=$end);
 }
 static function slot($atts){
  $atts=shortcode_atts(['placement'=>'home_bottom'],(array)$atts,'nd_ad_slot');$placement=sanitize_key($atts['placement']);
  if(!isset(self::SLOTS[$placement]))return '';
  $ids=get_posts(['post_type'=>self::AD,'post_status'=>'publish','posts_per_page'=>40,'fields'=>'ids','orderby'=>'date','order'=>'DESC','no_found_rows'=>true,'meta_query'=>[['key'=>'_nd_ad_slot','value'=>$placement]]]);
  foreach($ids as $id){if(!self::active($id))continue;$url=get_post_meta($id,'_nd_ad_url',true);$image=(int)get_post_meta($id,'_nd_ad_image',true);$title=get_the_title($id);
   if(!$url||!wp_http_validate_url($url))continue;
   $img=$image?wp_get_attachment_image($image,'large',false,['loading'=>'lazy','alt'=>$title]):'';
   return '<aside class="nd-sponsor" aria-label="Quảng cáo"><div class="nd-sponsor-label">Quảng cáo</div><a href="'.esc_url($url).'" target="_blank" rel="sponsored nofollow noopener noreferrer">'.$img.'<span>'.esc_html($title).'</span></a></aside>';
  }
  return '';
 }
 static function services(){
  ob_start();echo '<section class="nd-services"><h2>Dịch vụ dành cho nhà đất</h2><p>Nội dung hợp tác do đối tác cung cấp; chưa phải xác nhận chất lượng dịch vụ.</p><div class="nd-service-grid">';
  foreach(self::CATEGORIES as $value=>$label)echo '<div class="nd-service-card"><strong>'.esc_html($label).'</strong><p>Đơn vị cung cấp dịch vụ có thể đăng ký hợp tác giới thiệu.</p></div>';
  echo '</div></section>';return ob_get_clean();
 }
 static function form(){
  $msg=isset($_GET['nd_partner_result'])&&is_scalar($_GET['nd_partner_result'])?sanitize_key(wp_unslash($_GET['nd_partner_result'])):'';
  ob_start();if($msg==='received')echo '<div class="nd-alert">Đã tiếp nhận yêu cầu. Chúng tôi sẽ xem xét và liên hệ nếu phù hợp.</div>';if($msg==='invalid')echo '<p>Thông tin chưa hợp lệ. Vui lòng kiểm tra lại.</p>';
  echo '<form class="nd-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><h2>Đề nghị hợp tác dịch vụ / quảng cáo</h2><p>Biểu mẫu này chỉ gửi yêu cầu. Không tạo đơn thanh toán hay tự đăng quảng cáo.</p><input type="hidden" name="action" value="nd_partner_submit">';
  wp_nonce_field('nd_partner_submit','nd_partner_nonce');
  echo '<label>Tên doanh nghiệp / người liên hệ *<input name="nd_company" required maxlength="120"></label><label>Email liên hệ *<input type="email" name="nd_email" required maxlength="160"></label><label>Điện thoại (tùy chọn)<input name="nd_phone" maxlength="20"></label><label>Loại hợp tác <select name="nd_category"><option value="ad">Quảng cáo banner</option>';
  foreach(self::CATEGORIES as $k=>$label)echo '<option value="'.esc_attr($k).'">'.esc_html($label).'</option>';
  echo '</select></label><label>Ghi chú / nhu cầu *<textarea name="nd_note" rows="4" required maxlength="1500"></textarea></label><label class="nd-consent"><input type="checkbox" name="nd_consent" value="1" required> Tôi đồng ý để website lưu thông tin tôi gửi nhằm liên hệ lại về yêu cầu hợp tác này. Tôi đã đọc chính sách quyền riêng tư.</label><div class="nd-hp" aria-hidden="true"><label>Website<input type="text" name="nd_website" tabindex="-1" autocomplete="off"></label></div><button type="submit">Gửi yêu cầu</button></form>';
  return ob_get_clean();
 }
 static function submit(){
  $nonce=isset($_POST['nd_partner_nonce'])&&is_scalar($_POST['nd_partner_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_partner_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_partner_submit')||empty($_POST['nd_consent'])||!empty($_POST['nd_website']))self::reject();
  $company=isset($_POST['nd_company'])&&is_scalar($_POST['nd_company'])?sanitize_text_field(wp_unslash($_POST['nd_company'])):'';
  $email=isset($_POST['nd_email'])&&is_scalar($_POST['nd_email'])?sanitize_email(wp_unslash($_POST['nd_email'])):'';
  $phone=isset($_POST['nd_phone'])&&is_scalar($_POST['nd_phone'])?sanitize_text_field(wp_unslash($_POST['nd_phone'])):'';
  $note=isset($_POST['nd_note'])&&is_scalar($_POST['nd_note'])?sanitize_textarea_field(wp_unslash($_POST['nd_note'])):'';
  $category=isset($_POST['nd_category'])&&is_scalar($_POST['nd_category'])?sanitize_key(wp_unslash($_POST['nd_category'])):'';
  if(mb_strlen($company)<2||mb_strlen($company)>120||!is_email($email)||strlen($email)>160||strlen($phone)>20||mb_strlen($note)<10||mb_strlen($note)>1500||($category!=='ad'&&!isset(self::CATEGORIES[$category])))self::reject();
  $key='nd_partner_'.hash_hmac('sha256',strtolower($email),wp_salt('nonce'));
  if(get_transient($key))self::reject();
  $id=wp_insert_post(['post_type'=>self::INQUIRY,'post_status'=>'private','post_title'=>'Hợp tác: '.$company.' – '.current_time('Y-m-d H:i')],true);
  if(is_wp_error($id))self::reject();
  foreach(['company'=>$company,'email'=>$email,'phone'=>$phone,'note'=>$note,'category'=>$category,'consent_at'=>current_time('mysql',true)] as $k=>$value)update_post_meta($id,'_nd_partner_'.$k,$value);
  set_transient($key,'1',15*MINUTE_IN_SECONDS);
  wp_mail(get_option('admin_email'),'Có yêu cầu hợp tác mới – NHADATVN.VN','Đăng nhập WordPress để xem yêu cầu hợp tác #'.$id.'. Không phản hồi thư này để gửi dữ liệu cá nhân.');
  wp_safe_redirect(add_query_arg('nd_partner_result','received',home_url('/hop-tac-dich-vu/')));exit;
 }
 static function reject(){wp_safe_redirect(add_query_arg('nd_partner_result','invalid',home_url('/hop-tac-dich-vu/')));exit;}
}
NhaDep_AI_Partners::boot();
