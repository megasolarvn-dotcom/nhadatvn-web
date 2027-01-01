<?php
/** Idempotent provisioning of front-office pages. Never overwrites existing page content. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Site_Pages {
 const VERSION='3.33.0';
 public static function canonical_account_redirect(){
  if(is_admin() || !is_user_logged_in() || !is_page('tai-khoan') || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST))return;
  $profile=(string)get_user_meta(get_current_user_id(),'nd_profile_type',true);
  if($profile!=='agent' && !current_user_can('manage_options'))return;
  $url=home_url('/quan-ly-moi-gioi/');
  foreach(['nd_welcome','nd_profile_updated'] as $key){
   if(isset($_GET[$key]) && sanitize_text_field(wp_unslash($_GET[$key]))==='1')$url=add_query_arg($key,'1',$url);
  }
  // 3.7.1: chỉ nhảy tới phần cài đặt khi vừa cập nhật hồ sơ; mặc định mở dashboard.
  wp_safe_redirect($url.(isset($_GET['nd_profile_updated'])?'#ndvn-profile-settings':''),302,'NHADATVN.VN');exit;
 }
 public static function definitions(){return [
  'xac-thuc-tin'=>['Kiểm tra và xác thực tin','[nd_verification_admin]'],
  'dang-ky-xac-thuc'=>['Yêu cầu xác thực tin','[nd_verify_request]'],
  'chu-nha-cua-toi'=>['Thông tin chủ nhà của tôi','[nd_owner_contacts]'],
  'dieu-hanh'=>['Điều hành NHADATVN.VN','[nd_operations_dashboard]'],
  'goi-thuong-mai'=>['Gói đăng tin và nổi bật','[nd_commercial_plans]'],
  'quyen-loi-cua-toi'=>['Quyền lợi đăng tin của tôi','[nd_commercial_account]'],
  'goi-dich-vu'=>['Các gói dịch vụ','[nd_service_packages]'],
  'don-dich-vu-cua-toi'=>['Đơn dịch vụ của tôi','[nd_service_orders]'],
  'dang-ky'=>['Đăng ký tài khoản','[nd_register]'],
  'dang-nhap'=>['Đăng nhập','[nd_login]'],
  'tai-khoan'=>['Tài khoản của tôi','[nd_account_access]'],
  'ban-do-nha-dat'=>['Tìm nhà đất trên bản đồ','[ndvn_map_search]'],
  'dang-nhu-cau'=>['Đăng nhu cầu mua hoặc thuê','[ndvn_request_form]'],
  'nhu-cau-cua-toi'=>['Nhu cầu tìm nhà đất của tôi','[ndvn_my_requests]'],
  'khach-dang-tim'=>['Nhu cầu khách đang tìm kiếm','[ndvn_buyer_board]'],
  'dang-tin'=>['Đăng tin nhà đất','[nd_submit]'],
  'tin-cua-toi'=>['Quản lý tin đăng','[nd_my_listings]'],
  'sua-tin'=>['Chỉnh sửa tin đăng','[nd_edit_listing]'],
  'quan-ly-moi-gioi'=>['Tổng quan môi giới','[nd_agent_dashboard]'],
  'khach-mua-cua-toi'=>['Nhu cầu khách mua và thuê','[nd_agent_buyers]'],
  'thong-ke-tin'=>['Thống kê tin đăng','[nd_listing_stats]'],
  'tin-yeu-thich'=>['Tin đã lưu','[nd_favorites]'],
  'huong-dan'=>['Hướng dẫn sử dụng','[ndvn_user_guide]'],
  'thi-truong-bat-dong-san'=>['Giá thị trường & định giá tham khảo','[nd_market_insights]'],
  'bang-gia-dat'=>['Bảng giá đất nhà nước','[nd_land_price]'],
  'thong-bao'=>['Thông báo của tôi','[nd_notifications]'],
  'tin-nhan'=>['Tin nhắn','[ndvn_inbox]'],
  'dang-ho'=>['NHADATVN đăng tin hộ môi giới','[ndvn_post_consent]'],
  'tim-kiem-da-luu'=>['Tìm kiếm đã lưu','[ndvn_saved_searches]'],
  'dang-ky-vip'=>['Đăng ký tin VIP','[nd_vip_packages]'],
  'don-vip-cua-toi'=>['Đơn VIP của tôi','[nd_my_orders]'],
  'dang-ky-goi-moi-gioi'=>['Gói thành viên môi giới','[nd_agent_packages]'],
  'goi-moi-gioi-cua-toi'=>['Thành viên của tôi','[nd_agent_membership]'],
  'moi-gioi'=>['Danh sách môi giới','[nd_agents_directory]'],
  'ho-so-moi-gioi'=>['Hồ sơ thương hiệu môi giới','[nd_agent_brand_editor]'],
  'du-an'=>['Danh sách dự án','[nd_project_catalog]'],
  'dang-du-an'=>['Đăng dự án bất động sản','[nd_project_submit]'],
  'du-an-cua-toi'=>['Quản lý dự án của tôi','[nd_my_projects]'],
  'quang-ba-du-an'=>['Quảng bá dự án','[nd_project_promotion]'],
  'dich-vu-nha-dat'=>['Dịch vụ nhà đất','[nd_partner_services]'],
  'hop-tac-dich-vu'=>['Đăng ký hợp tác','[nd_partner_inquiry]'],
  'doi-tac-dich-vu-cua-toi'=>['Quản lý đối tác dịch vụ','[nd_service_dashboard]'],
  'dang-dich-vu'=>['Đăng dịch vụ','[nd_service_editor]'],
  'quang-cao-doi-tac'=>['Đăng ký quảng cáo đối tác','[nd_service_ad_request]'],
  'combo-day-tin'=>['Combo đẩy tin','[nd_boost_combos]'],
  'luot-day-cua-toi'=>['Lượt đẩy của tôi','[nd_boost_wallet]'],
  'mua-luot-day-tin'=>['Mua lượt đẩy và làm mới tin','[nd_promotion_packages]'],
  'don-quang-ba-cua-toi'=>['Đơn đẩy tin của tôi','[nd_promotion_orders]'],
 ];}
 public static function boot(){add_action('template_redirect',[__CLASS__,'canonical_account_redirect'],2);add_shortcode('nd_account_access',[__CLASS__,'account']);add_action('init',[__CLASS__,'maybe_install'],30);add_action('admin_menu',[__CLASS__,'menu']);add_filter('the_content',[__CLASS__,'empty_commerce_page_fallback'],20);}
 /** Guarantee the main commerce shortcode is visible on the intended public page.
  * WordPress may retain old placeholder content, which previously blocked the fallback.
  * The database is NOT modified; existing authored text is preserved.
  */
 public static function empty_commerce_page_fallback($content){
  if(is_admin() || !is_main_query() || !in_the_loop() || !is_singular('page'))return $content;
  $post=get_post();
  if(!$post || $post->post_type!=='page')return $content;
  $routes=['goi-thuong-mai'=>'nd_commercial_plans','quyen-loi-cua-toi'=>'nd_commercial_account','luot-day-cua-toi'=>'nd_boost_wallet','moi-gioi'=>'nd_agents_directory'];
  if(!isset($routes[$post->post_name]))return $content;
  $shortcode=$routes[$post->post_name];
  // Normal published page: shortcode is already rendered by WordPress.
  if(has_shortcode((string)$post->post_content,$shortcode)){
   if(trim(wp_strip_all_tags((string)$content))!=='')return $content;
   // A shortcode that unexpectedly produced no output must not leave an invisible screen.
  }
  if(!shortcode_exists($shortcode)){
   return $content.'<div class="nd-alert" role="alert">Không thể tải chức năng. Vui lòng báo quản trị viên kiểm tra plugin NHADATVN.VN Core (thiếu shortcode '.esc_html($shortcode).').</div>';
  }
  $rendered=do_shortcode('['.$shortcode.']');
  if(trim((string)$rendered)===''){
   return $content.'<div class="nd-alert" role="alert">Chức năng tạm thời chưa hiển thị. Vui lòng liên hệ quản trị viên để kiểm tra.</div>';
  }
  // Legacy placeholder page: keep intentional editorial content, add the real tool.
  // If text is empty or made only of empty Gutenberg wrappers, return tool alone.
  $has_readable=trim(wp_strip_all_tags((string)$content))!=='';
  return $has_readable?$content."\n".$rendered:$rendered;
 }
 public static function account(){
  if(!is_user_logged_in()){
   return do_shortcode('[nd_login]');
  }
  $user=wp_get_current_user();$uid=get_current_user_id();$profile=get_user_meta($uid,'nd_profile_type',true)?:'buyer';
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','private'],'author'=>$uid,'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
  $total=count($ids);$live=0;$pending=0;$views=0;
  foreach($ids as $id){$st=get_post_status($id);if($st==='publish')$live++;if($st==='pending')$pending++;$views+=max(0,(int)get_post_meta($id,'_nd_views',true));}
  $routes=[
    ['dashicons-admin-home','Tin của tôi','tin-cua-toi','Quản lý, sửa, ẩn và làm mới'],
    ['dashicons-edit','Đăng tin mới','dang-tin','Tạo tin chờ duyệt'],
    ['dashicons-groups','Khách quan tâm','quan-ly-moi-gioi','Lịch hẹn và chăm sóc khách'],
    ['dashicons-search','Nhu cầu khách','khach-mua-cua-toi','Ghép nhu cầu khách với giỏ hàng'],
    ['dashicons-location','Bản đồ tìm nhà','ban-do-nha-dat','Tìm tin có tọa độ trên bản đồ'],
    ['dashicons-search','Nhu cầu khách đang tìm kiếm','khach-dang-tim','Gửi đề xuất cho nhu cầu phù hợp'],
    ['dashicons-heart','Nhu cầu tìm nhà đất của tôi','nhu-cau-cua-toi','Tự động ghép tin theo nhu cầu'],
    ['dashicons-chart-area','Thống kê','thong-ke-tin','Theo dõi hiệu quả tin'],
    ['dashicons-chart-line','Giá thị trường','thi-truong-bat-dong-san','Giá chào tham khảo theo khu vực'],
    ['dashicons-bell','Thông báo','thong-bao','Các cập nhật gần đây'],
    ['dashicons-heart','Tin yêu thích','tin-yeu-thich','Nhà đất đã lưu'],
    ['dashicons-star-filled','Đăng ký VIP','dang-ky-vip','Quảng bá bất động sản'],
    ['dashicons-money-alt','Đơn hàng VIP','don-vip-cua-toi','Theo dõi đối soát'],
    ['dashicons-businessperson','Hồ sơ môi giới','ho-so-moi-gioi','Trang thương hiệu cá nhân'],
    ['dashicons-id','Sổ chủ nhà','chu-nha-cua-toi','Thông tin liên hệ nguồn nhà riêng'],
    ['dashicons-yes-alt','Xác thực tin','dang-ky-xac-thuc','Đề nghị kiểm tra thông tin tin đăng'],
    ['dashicons-admin-users','Gói thành viên','goi-moi-gioi-cua-toi','Quản lý quyền lợi'],
    ['dashicons-tickets-alt','Gói thương mại','goi-thuong-mai','Đăng ký gói theo thời hạn'],
    ['dashicons-yes-alt','Quyền lợi của tôi','quyen-loi-cua-toi','Xem hạn mức và đơn đăng ký'],
    ['dashicons-megaphone','Đẩy tin','mua-luot-day-tin','Mua lượt ưu tiên'],
    ['dashicons-building','Dự án của tôi','du-an-cua-toi','Quản lý dự án đăng giới thiệu'],
    ['dashicons-plus-alt','Đăng dự án','dang-du-an','Gửi dự án chờ kiểm duyệt'],
    ['dashicons-store','Đối tác dịch vụ','doi-tac-dich-vu-cua-toi','Dịch vụ và đơn quảng cáo'],
    ['dashicons-admin-page','Quảng bá dự án','quang-ba-du-an','Gửi yêu cầu quảng bá']
  ];
  if(!ndvn_map_discovery_enabled())$routes=array_values(array_filter($routes,function($r){return $r[2]!=='ban-do-nha-dat';}));
  if($profile==='developer')$routes=array_values(array_filter($routes,function($r){return in_array($r[2],['quang-ba-du-an','du-an-cua-toi','dang-du-an','dang-tin','tin-cua-toi','thong-bao','thong-ke-tin','quan-ly-moi-gioi','dang-ky-vip'],true);}));
  if($profile==='service_partner')$routes=array_values(array_filter($routes,function($r){return in_array($r[2],['doi-tac-dich-vu-cua-toi','tin-yeu-thich','thong-bao','thi-truong-bat-dong-san'],true); }));
  if($profile==='buyer')$routes=array_values(array_filter($routes,function($r){return in_array($r[2],['tin-yeu-thich','thong-bao','dang-tin','tin-cua-toi','thi-truong-bat-dong-san'],true);}));
  if($profile==='owner')$routes=array_values(array_filter($routes,function($r){return !in_array($r[2],['ho-so-moi-gioi','goi-moi-gioi-cua-toi','quang-ba-du-an'],true);}));
  $partner_is_approved=get_user_meta($uid,'_nd_service_partner_status',true)==='approved';
  $partner_route=$partner_is_approved?['dashicons-store','Quản lý đối tác dịch vụ','doi-tac-dich-vu-cua-toi','Dịch vụ và quảng cáo của tôi']:['dashicons-store','Đăng ký hợp tác','hop-tac-dich-vu','Đăng ký làm đối tác dịch vụ'];
  $routes=array_values(array_filter($routes,function($r){return $r[2]!=='doi-tac-dich-vu-cua-toi';}));
  $routes[]=$partner_route;
  ob_start();if(isset($_GET['nd_welcome']) && $_GET['nd_welcome']==='1')echo '<div class="nd-alert" role="status">Tài khoản đã được tạo thành công. Tên đăng nhập: <strong>'.esc_html($user->user_login).'</strong>. Bạn cũng có thể đăng nhập bằng email: <strong>'.esc_html($user->user_email).'</strong>.</div>';echo '<div class="nd-account-dashboard"><div class="nd-account-banner"><div><span class="nd-eyebrow">BẢNG ĐIỀU KHIỂN '.esc_html(['agent'=>'MÔI GIỚI','owner'=>'CHỦ NHÀ','buyer'=>'KHÁCH HÀNG','developer'=>'CHỦ DỰ ÁN','service_partner'=>'ĐỐI TÁC DỊCH VỤ'][$profile]??'CÁ NHÂN').'</span><h2>Xin chào, '.esc_html($user->display_name).'</h2></div><a class="nd-btn" href="'.esc_url(home_url('/dang-tin/')).'">+ Đăng tin mới</a></div>';
  if(class_exists('NhaDep_AI_Operations') && NhaDep_AI_Operations::any())echo '<p><a class="nd-btn" href="'.esc_url(home_url('/dieu-hanh/')).'">Đi tới Dashboard điều hành</a></p>';
  echo '<p class="nd-login-identity">Tên đăng nhập: <strong>'.esc_html($user->user_login).'</strong> · Email: <strong>'.esc_html($user->user_email).'</strong></p>';
  echo '<div class="nd-kpi nd-account-kpi">';foreach([['Tổng tin',$total],['Đang hiển thị',$live],['Chờ duyệt',$pending],['Lượt xem tham khảo',$views]] as $stat){echo '<article><small>'.esc_html($stat[0]).'</small><strong>'.esc_html(number_format_i18n($stat[1])).'</strong></article>';}echo '</div>';
  echo '<div class="nd-account-layout"><nav class="nd-account-sidebar" aria-label="Quản lý tài khoản"><h3>Menu tài khoản</h3>';
  foreach($routes as $route)echo '<a href="'.esc_url(home_url('/'.$route[2].'/')).'">'.esc_html($route[1]).'</a>';
  echo '<a href="'.esc_url(wp_logout_url(home_url('/'))).'">Đăng xuất</a></nav><div class="nd-account-main"><h3>Công cụ quản lý</h3><div class="nd-account-grid">';
  foreach($routes as $route)echo '<a class="nd-account-tile" href="'.esc_url(home_url('/'.$route[2].'/')).'"><strong>'.esc_html($route[1]).'</strong><span>'.esc_html($route[3]).'</span></a>';
  echo '</div><section class="nd-panel"><div class="nd-panel-head"><h3>Tin đăng gần đây</h3><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Xem tất cả</a></div><div class="nd-scroll"><table class="nd-table"><thead><tr><th>Tin đăng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>';
  if(!$ids)echo '<tr><td colspan="3">Chưa có tin đăng. Hãy tạo tin đầu tiên.</td></tr>';
  foreach(array_slice($ids,0,5) as $id){$status=get_post_status($id);$label=['publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','draft'=>'Bản nháp','private'=>'Riêng tư'][$status]??'Khác';echo '<tr><td>'.esc_html(get_the_title($id)).'</td><td>'.esc_html($label).'</td><td><a href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Chỉnh sửa</a></td></tr>';}
  echo '</tbody></table></div></section><section id="ndvn-profile-settings" class="ndvn-profile-section">'.do_shortcode('[nd_profile_settings]').'</section></div></div></div>';
  return ob_get_clean();
 }
 public static function maybe_install(){
  if(!current_user_can('manage_options') || get_option('nd_pages_version')===self::VERSION)return;
  self::install();
 }
 public static function install(){
  if(!current_user_can('manage_options'))return;
  $result=['created'=>[],'existing'=>[],'repaired'=>[],'failed'=>[]];
  foreach(self::definitions() as $slug=>$data){
   $existing=get_page_by_path($slug,OBJECT,'page');
   if($existing){
    // Restore the missing shortcode only on fully blank legacy commerce pages.
    // Never overwrite non-empty content, even if it does not contain our shortcode.
    if(in_array($slug,['goi-thuong-mai','quyen-loi-cua-toi','luot-day-cua-toi'],true) && trim((string)$existing->post_content)===''){
     $updated=wp_update_post(['ID'=>$existing->ID,'post_content'=>$data[1]],true);
     if(is_wp_error($updated)){$result['failed'][]=$slug;continue;}
     $result['repaired'][]=$slug;
    }else $result['existing'][]=$slug;
    continue;
   }
   $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>$data[0],'post_name'=>$slug,'post_content'=>$data[1],'comment_status'=>'closed'],true);
   if(is_wp_error($id) || !$id)$result['failed'][]=$slug;
   else $result['created'][]=$slug;
  }
  update_option('nd_pages_report',$result,false);
  if(!$result['failed'])update_option('nd_pages_version',self::VERSION,false);
 }
 public static function menu(){add_management_page('Trang NHADATVN.VN','Trang NHADATVN.VN','manage_options','nd-site-pages',[__CLASS__,'screen']);}
 public static function screen(){
  if(!current_user_can('manage_options'))return;
  if(isset($_POST['nd_recheck_pages'])){
   check_admin_referer('nd_recheck_pages');self::install();echo '<div class="notice notice-success"><p>Đã kiểm tra lại các trang còn thiếu.</p></div>';
  }
  echo '<div class="wrap"><h1>Trang tự động NHADATVN.VN</h1><p>Chỉ tạo trang còn thiếu. Không xóa, thay đổi nội dung hoặc shortcode của trang hiện có.</p>';
  echo '<form method="post">';wp_nonce_field('nd_recheck_pages');echo '<button class="button button-primary" name="nd_recheck_pages" value="1">Kiểm tra và tạo trang thiếu</button></form>';
  echo '<table class="widefat striped"><thead><tr><th>Trang</th><th>Đường dẫn</th><th>Shortcode chuẩn</th><th>Trạng thái</th></tr></thead><tbody>';
  foreach(self::definitions() as $slug=>$data){
   $page=get_page_by_path($slug,OBJECT,'page');$state=!$page?'Chưa có':(has_shortcode($page->post_content,trim($data[1],'[]'))?'Đã có':'Trang đã có nhưng thiếu shortcode; giữ nguyên nội dung, cần thêm shortcode theo cột bên cạnh');
   echo '<tr><td>'.esc_html($data[0]).'</td><td><code>'.esc_html('/'.$slug.'/').'</code></td><td><code>'.esc_html($data[1]).'</code></td><td>'.esc_html($state).'</td></tr>';
  }
  echo '</tbody></table><p>Trang Dự án sử dụng shortcode; archive của loại nội dung dự án vẫn hoạt động độc lập. Trang hồ sơ /moi-gioi/{ID}/ sử dụng rewrite route, không tạo trang tĩnh theo từng ID.</p></div>';
 }
}
NhaDep_AI_Site_Pages::boot();
