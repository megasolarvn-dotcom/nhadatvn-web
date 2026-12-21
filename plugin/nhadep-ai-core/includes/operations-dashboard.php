<?php
/** NHADATVN.VN: delegated front-office operations, controlled manual payments. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Operations {
 const VERSION='2.5.0';
 const CAPS=['nd_review_listings'=>'Kiểm duyệt tin','nd_review_payments'=>'Đối soát đơn hàng','nd_manage_packages'=>'Quản lý gói dịch vụ','nd_manage_team'=>'Quản lý nhân sự'];
 const PACK='nd_service_pack'; const ORDER='nd_service_order';
 static function boot(){
  add_action('init',[__CLASS__,'register']);add_action('init',[__CLASS__,'ensure_roles'],20);
  add_shortcode('nd_operations_dashboard',[__CLASS__,'dashboard']);add_shortcode('nd_service_packages',[__CLASS__,'packages']);add_shortcode('nd_service_orders',[__CLASS__,'my_orders']);
  add_action('admin_post_nd_ops_review_listing',[__CLASS__,'review_listing']);
  add_action('admin_post_nd_ops_assign',[__CLASS__,'assign']);
  add_action('admin_post_nd_ops_save_pack',[__CLASS__,'save_pack']);
  add_action('admin_post_nd_ops_service_order',[__CLASS__,'create_order']);
  add_action('admin_post_nd_ops_decide_service',[__CLASS__,'decide_order']);
  add_filter('posts_search',[__CLASS__,'enhanced_search'],20,2);
  add_filter('posts_clauses',[__CLASS__,'relevance_order'],40,2);
  add_action('wp_enqueue_scripts',[__CLASS__,'enqueue_styles'],99);
 }
 static function enqueue_styles(){
  if (!is_page('dieu-hanh')) return;
  $file=plugin_dir_path(dirname(__FILE__)).'assets/operations.css';
  if (file_exists($file)) wp_enqueue_style('nd-operations-ui',plugins_url('assets/operations.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($file));
  wp_enqueue_style('dashicons');
  $app=dirname(__DIR__).'/assets/ndvn-dashboard-app.css';if(is_readable($app))wp_enqueue_style('ndvn-dashboard-app',plugins_url('assets/ndvn-dashboard-app.css',dirname(__DIR__).'/nhadep-ai-core.php'),['nd-operations-ui'],(string)filemtime($app));
  if(isset($_GET['nd_tab']) && sanitize_key(wp_unslash($_GET['nd_tab']))==='commerce'){ $polish=dirname(__DIR__).'/assets/commerce-admin-polish.css'; if(file_exists($polish)) wp_enqueue_style('nd-commerce-admin-polish',plugins_url('assets/commerce-admin-polish.css',dirname(__DIR__).'/nhadep-ai-core.php'),['nd-operations-ui'],(string)filemtime($polish)); }
  $business_css=dirname(__DIR__).'/assets/ndvn-business-operations.css';if(is_readable($business_css))wp_enqueue_style('ndvn-business-operations',plugins_url('assets/ndvn-business-operations.css',dirname(__DIR__).'/nhadep-ai-core.php'),['ndvn-dashboard-app'],(string)filemtime($business_css));
 }
 static function can($cap){return current_user_can('manage_options')||current_user_can($cap);}
 static function any(){foreach(array_keys(self::CAPS) as $cap)if(self::can($cap))return true;return false;}
 static function ensure_roles(){
  $admin=get_role('administrator');if($admin)foreach(array_keys(self::CAPS) as $cap)if(!$admin->has_cap($cap))$admin->add_cap($cap);
  if(!get_role('nd_staff'))add_role('nd_staff','NHADATVN – Nhân viên',['read'=>true]);
 }
 static function register(){
  register_post_type(self::PACK,['label'=>'Gói dịch vụ NHADATVN','public'=>false,'show_ui'=>false,'supports'=>['title']]);
  register_post_type(self::ORDER,['label'=>'Đơn dịch vụ NHADATVN','public'=>false,'show_ui'=>false,'supports'=>['title']]);
 }
 static function page_url($tab='overview',$args=[]){return add_query_arg(array_merge(['nd_tab'=>$tab],$args),home_url('/dieu-hanh/'));}
 static function notice(){if(empty($_GET['nd_result']))return ''; $code=sanitize_key(wp_unslash($_GET['nd_result']));$labels=['approved'=>'Đã duyệt tin.','rejected'=>'Tin đã chuyển về bản nháp để người đăng chỉnh sửa.','saved'=>'Đã lưu thông tin.','requested'=>'Đã tạo đơn dịch vụ chờ liên hệ và đối soát.','decided'=>'Đã cập nhật đơn dịch vụ.','invalid'=>'Thao tác không hợp lệ.'];return isset($labels[$code])?'<p class="nd-alert" role="status">'.esc_html($labels[$code]).'</p>':'';}
 static function go($tab,$result){wp_safe_redirect(self::page_url($tab,['nd_result'=>$result]));exit;}
 static function hidden($action,$nonce){return '<input type="hidden" name="action" value="'.esc_attr($action).'">'.wp_nonce_field($nonce,'nd_ops_nonce',true,false);}
 static function post_ids($type,$status,$max=40){return get_posts(['post_type'=>$type,'post_status'=>$status,'posts_per_page'=>$max,'fields'=>'ids','orderby'=>'date','order'=>'DESC','suppress_filters'=>true]);}
 static function dashboard(){
  if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(home_url('/dang-nhap/')).'">đăng nhập</a>.</p>';
  if(!self::any())return '<p>Tài khoản của bạn chưa được cấp quyền điều hành NHADATVN.VN.</p>';
  $tabs=['overview'=>'Tổng quan điều hành','listings'=>'Duyệt tin','business'=>'Dự án & Đối tác','payments'=>'Duyệt đơn','verification'=>'Xác thực tin','packages'=>'Gói dịch vụ','commerce'=>'Gói đăng tin & VIP','connections'=>'Kết nối môi giới','staff'=>'Nhân sự'];$tabs=apply_filters('ndvn_ops_tabs',$tabs);$tab=isset($_GET['nd_tab'])?sanitize_key(wp_unslash($_GET['nd_tab'])):'overview';if(!isset($tabs[$tab]))$tab='overview';
  $allowed=['overview'=>true,'listings'=>self::can('nd_review_listings'),'business'=>current_user_can('manage_options'),'payments'=>self::can('nd_review_payments'),'verification'=>(class_exists('NhaDep_AI_Verification')&&(NhaDep_AI_Verification::can_review()||NhaDep_AI_Verification::can_pay())),'packages'=>self::can('nd_manage_packages'),'commerce'=>self::can('nd_manage_packages'),'connections'=>current_user_can('manage_options'),'staff'=>self::can('nd_manage_team')];$allowed=apply_filters('ndvn_ops_allowed',$allowed);if(empty($allowed[$tab]))$tab='overview';
  $symbols=['overview'=>'dashboard','listings'=>'admin-post','business'=>'building','payments'=>'cart','verification'=>'shield','packages'=>'screenoptions','commerce'=>'awards','connections'=>'money-alt','staff'=>'groups'];$symbols=apply_filters('ndvn_ops_symbols',$symbols);
  ob_start();echo '<section class="nd-ops" aria-label="Dashboard NHADATVN.VN"><div class="nd-ops-layout"><aside class="nd-ops-sidebar"><div class="nd-ops-sidehead"><span class="nd-ops-sidebrand">NHADATVN.VN</span><small>TRUNG TÂM ĐIỀU HÀNH</small></div><nav class="nd-ops-nav" aria-label="Chức năng điều hành">';
  foreach($tabs as $key=>$title)if(!empty($allowed[$key]))echo '<a '.($tab===$key?'aria-current="page"':'').' href="'.esc_url(self::page_url($key)).'"><span class="nd-ops-navicon" aria-hidden="true">'.'<span class="dashicons dashicons-'.esc_attr($symbols[$key]).'"></span></span><span>'.esc_html($title).'</span></a>';
  echo '</nav>';
  /* redesign-dieu-hanh: on mobile the tab list is a horizontal scroller; bring the active tab into view */
  echo '<script>(function(){var a=document.querySelector(".nd-ops-nav [aria-current]");if(!a)return;var n=a.parentNode;if(n.scrollWidth>n.clientWidth)n.scrollLeft=Math.max(0,a.offsetLeft-n.offsetLeft-12);})();</script>';
  echo '<a class="nd-ops-back" href="'.esc_url(home_url('/quan-ly-moi-gioi/#ndvn-profile-settings')).'">← Không gian cá nhân</a></aside><div class="nd-ops-main"><div class="ndvn-app-topbar"><div class="ndvn-welcome"><strong>Xin chào, '.esc_html(wp_get_current_user()->display_name).'!</strong><small>Quản lý hoạt động NHADATVN.VN</small></div><form class="ndvn-dashboard-search" role="search" method="get" action="'.esc_url(home_url('/')).'"><span class="dashicons dashicons-search"></span><input type="search" name="s" placeholder="Tìm bất động sản..." aria-label="Tìm bất động sản"><input type="hidden" name="post_type" value="nd_property"></form>'./* redesign-dieu-hanh: bell + account removed, the site header already has them */'</div><header class="nd-ops-hero"><div><span>Trung tâm điều hành</span><h1 class="nd-ops-title">'.esc_html($tabs[$tab]).'</h1></div>'./* redesign-dieu-hanh: page H1 */'<a class="ndvn-quick-btn" href="'.esc_url(home_url('/dang-tin/')).'"><span class="dashicons dashicons-plus-alt2"></span> Tạo tin</a></header>'.self::notice();
  switch($tab){case 'listings':self::listings();break;case 'business':if(class_exists('NDVN_Business_Operations'))NDVN_Business_Operations::dashboard();break;case 'payments':self::payments();break;case 'verification':self::verification();break;case 'packages':self::admin_packages();break;case 'connections':if(class_exists('NDVN_Lead_Commerce'))NDVN_Lead_Commerce::dashboard_admin();break;case 'commerce':if(class_exists('NhaDep_AI_Commercial_Plans')){if(current_user_can('manage_options'))echo '<div class="nd-ops-panel"><h3>Quyền lợi tài khoản miễn phí</h3><p>Hạn mức hiện tại: <strong>'.(int)NhaDep_AI_Commercial_Plans::free_limit().' tin</strong> đang công khai/chờ duyệt. <a href="'.esc_url(self::page_url('connections')).'">Thay đổi hạn mức tại Cấu hình kết nối môi giới</a>.</p></div>';echo '<div class="nd-commerce-admin">';NhaDep_AI_Commercial_Plans::admin();if(class_exists('NhaDep_AI_Boost_Combos'))NhaDep_AI_Boost_Combos::admin_config();echo '</div>';}break;case 'staff':self::staff();break;default:if($tab!=='overview'&&has_action('ndvn_ops_tab_'.$tab))do_action('ndvn_ops_tab_'.$tab);else{do_action('ndvn_ops_overview_top');self::overview();}}
  echo '</div></div></section>';return ob_get_clean();
 }
 static function overview(){
  $stats=[];
  if(self::can('nd_review_listings'))$stats[]=['Tin chờ duyệt',self::count_posts('nd_property','pending'),'listings','admin-post'];
  if(self::can('nd_review_payments')){
   $stats[]=['Đơn VIP chờ',self::count_pending('nd_vip_order','_nd_order_status'),'payments','cart'];
   $stats[]=['Gói môi giới chờ',self::count_pending('nd_membership_order','_nd_member_status'),'payments','groups'];
   $stats[]=['Đẩy/làm mới chờ',self::count_pending('nd_promo_order','_nd_promo_status'),'payments','megaphone'];
   $stats[]=['Gói dịch vụ chờ',self::count_pending(self::ORDER,'_nd_service_status'),'payments','screenoptions'];
   if(current_user_can('manage_options') && class_exists('NDVN_Lead_Commerce'))$stats[]=['Kết nối chờ đối soát',NDVN_Lead_Commerce::status_count('pending'),'connections','money-alt'];
  }
  if(class_exists('NhaDep_AI_Verification')&&(NhaDep_AI_Verification::can_review()||NhaDep_AI_Verification::can_pay())){
   $stats[]=['Xác thực chờ thu phí',self::count_pending('nd_verify_request','_nd_verify_status','pending_payment'),'verification','shield'];
   $stats[]=['Xác thực chờ kiểm tra',self::count_pending('nd_verify_request','_nd_verify_status','pending_review'),'verification','yes-alt'];
  }
  if(self::can('nd_manage_packages'))$stats[]=['Gói đang mở',self::count_posts(self::PACK,'publish'),'packages','awards'];
  echo '<div class="ndvn-section-title"><div><h3>Tổng quan hoạt động website</h3><p>Hàng chờ cần xử lý theo quyền được cấp</p></div><span class="ndvn-live-tag"><span></span>Dữ liệu hiện tại</span></div>';
  if(current_user_can('manage_options') && class_exists('NDVN_Business_Operations')){
   $business=NDVN_Business_Operations::summary();
   $business_total=array_sum($business);
   echo '<div class="nd-ops-panel nd-ops-business-alert"><div><h3>Dự án &amp; Đối tác dịch vụ</h3><p>Có <strong>'.(int)$business_total.' hồ sơ</strong> đang chờ xử lý, gồm dự án, đối tác, dịch vụ và quảng cáo.</p></div><a class="ndvn-quick-btn" href="'.esc_url(self::page_url('business')).'">Mở trung tâm kiểm duyệt</a></div>';
  }
  if(!$stats){echo '<section class="ndvn-empty">Chưa có nhóm nghiệp vụ được cấp quyền.</section>';return;}
  echo '<div class="nd-ops-kpis">';$i=0;foreach($stats as $item){$i++;echo '<a class="nd-ops-kpi ndvn-kpi-'.(($i-1)%4+1).'" href="'.esc_url(self::page_url($item[2])).'"><span class="ndvn-kpi-icon dashicons dashicons-'.esc_attr($item[3]).'" aria-hidden="true"></span><small>'.esc_html($item[0]).'</small><strong>'.(int)$item[1].'</strong><span class="ndvn-card-action">Mở xử lý <span aria-hidden="true">→</span></span></a>';}echo '</div>';
  echo '<div class="ndvn-overview-split">';
  if(self::can('nd_review_listings')){
   echo '<section class="nd-ops-panel"><div class="ndvn-panel-head"><h3>Tin đăng chờ duyệt</h3><a href="'.esc_url(self::page_url('listings')).'">Xem tất cả →</a></div>';
   $ids=self::post_ids('nd_property','pending',5);
   if(!$ids)echo '<div class="ndvn-empty"><span class="dashicons dashicons-yes-alt"></span><strong>Không có tin chờ duyệt</strong><small>Hàng chờ đã được xử lý.</small></div>';
   foreach($ids as $id){$p=get_post($id);$u=$p?get_userdata($p->post_author):false;echo '<a class="ndvn-queue-item" href="'.esc_url(self::page_url('listings')).'"><span class="ndvn-queue-icon dashicons dashicons-admin-home"></span><span class="ndvn-queue-main"><strong>'.esc_html(get_the_title($id)).'</strong><small>#'.(int)$id.' · '.esc_html($u?$u->display_name:'Người đăng').' · '.esc_html(get_the_date('d/m H:i',$id)).'</small></span><span aria-hidden="true">›</span></a>';}
   echo '</section>';
  }
  echo '<section class="nd-ops-panel"><div class="ndvn-panel-head"><h3>Thao tác nhanh</h3></div><div class="ndvn-quick-grid">';
  $actions=[];
  if(self::can('nd_review_listings'))$actions[]=['Duyệt tin','listings','admin-post'];
  if(self::can('nd_review_payments'))$actions[]=['Đối soát đơn','payments','cart'];
  if(current_user_can('manage_options') && class_exists('NDVN_Lead_Commerce'))$actions[]=['Kết nối môi giới','connections','money-alt'];
  if(self::can('nd_manage_packages'))$actions[]=['Cấu hình gói','commerce','awards'];
  if(self::can('nd_manage_team'))$actions[]=['Nhân sự','staff','groups'];
  foreach($actions as $a)echo '<a href="'.esc_url(self::page_url($a[1])).'"><span class="dashicons dashicons-'.esc_attr($a[2]).'"></span>'.esc_html($a[0]).'</a>';
  echo '</div><p class="ndvn-footnote">Đơn chỉ được xác nhận sau khi đối soát tiền thực nhận.</p></section></div>';
  if(self::can('nd_review_listings')){
   $daily=[];$max=1;
   for($i=6;$i>=0;$i--){$day=wp_date('Y-m-d',current_time('timestamp')-$i*DAY_IN_SECONDS);$q=new WP_Query(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'date_query'=>[['after'=>$day.' 00:00:00','before'=>$day.' 23:59:59','inclusive'=>true]],'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false]);$n=(int)$q->found_posts;$daily[]=[$day,$n];$max=max($max,$n);}
   echo '<div class="ndvn-insights-grid"><section class="nd-ops-panel ndvn-insight-panel"><div class="ndvn-panel-head"><h3>Hoạt động đăng tin · 7 ngày</h3></div><div class="ndvn-bar-chart" role="img" aria-label="Số tin mới theo từng ngày">';
   foreach($daily as $d){$n=$d[1];$h=max(3,round($n/$max*100));echo '<div class="ndvn-bar-col" title="'.esc_attr(wp_date('d/m',strtotime($d[0])).': '.$n.' tin').'"><strong>'.(int)$n.'</strong><span class="ndvn-bar-track"><span style="height:'.(int)$h.'%"></span></span><small>'.esc_html(wp_date('d/m',strtotime($d[0]))).'</small></div>';}
   echo '</div><p class="ndvn-footnote">Số lượng tin tạo mới mỗi ngày; không phải biểu đồ doanh thu.</p></section>';
   $countpub=self::count_posts('nd_property','publish');$countpen=self::count_posts('nd_property','pending');$countdraft=self::count_posts('nd_property','draft');$all=max(1,$countpub+$countpen+$countdraft);
   echo '<section class="nd-ops-panel ndvn-insight-panel"><div class="ndvn-panel-head"><h3>Tình trạng tin đăng</h3></div><div class="ndvn-progress-stack">';
   foreach([['Đang hiển thị',$countpub,'#0aab88'],['Chờ duyệt',$countpen,'#f59e0b'],['Bản nháp',$countdraft,'#94a3b8']] as $v){echo '<div class="ndvn-progress-row"><span>'.esc_html($v[0]).'</span><b>'.(int)$v[1].'</b><div class="ndvn-progress-track"><span style="width:'.esc_attr(round($v[1]/$all*100,1)).'%;background:'.esc_attr($v[2]).'"></span></div></div>';}
   echo '</div></section></div>';
  }

 }
 static function count_posts($type,$status){$q=new WP_Query(['post_type'=>$type,'post_status'=>$status,'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false]);return (int)$q->found_posts;}
 static function count_pending($type,$key,$value='pending'){$q=new WP_Query(['post_type'=>$type,'post_status'=>'private','posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false,'meta_query'=>[['key'=>$key,'value'=>$value]]]);return (int)$q->found_posts;}
 static function listings(){
  if(!self::can('nd_review_listings'))return;
  echo self::reject_reasons();if(class_exists('NDVN_Auto_Review'))echo NDVN_Auto_Review::settings_form();
  $ids=self::post_ids('nd_property','pending',100);
  /* redesign-dieu-hanh: clear empty state instead of a 4-column table with one grey row */
  $ret=class_exists('NDVN_Auto_Review')&&method_exists('NDVN_Auto_Review','returned_panel')?NDVN_Auto_Review::returned_panel():'';
  if(!$ids){echo '<div class="nd-ops-panel"><h3>Tin mới chờ duyệt</h3><div class="ndvn-empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><strong>Không có tin chờ duyệt</strong><small>Tin mới gửi sẽ hiện ở đây để duyệt.</small></div></div>'.$ret;return;}
  echo '<div class="nd-ops-panel"><h3>Tin mới chờ duyệt <span class="ndvn-count">'.count($ids).'</span></h3><div class="nd-ops-table-wrap"><table class="nd-ops-table"><thead><tr><th>Tin đăng</th><th>Người đăng</th><th>Ngày gửi</th><th>Thao tác</th></tr></thead><tbody>';
  foreach($ids as $id){$p=get_post($id);$author=get_userdata($p->post_author);echo '<tr><td><strong>'.esc_html(get_the_title($id)).'</strong><br><small>Mã tin #'.(int)$id.'</small></td><td>'.esc_html($author?$author->display_name:'Không rõ').'</td><td>'.esc_html(get_the_date('d/m/Y H:i',$id)).'</td><td>'.(class_exists('NDVN_Auto_Review')?NDVN_Auto_Review::admin_flags($id):'').'<details><summary>Xem & xử lý</summary><div class="nd-ops-description">'.esc_html(wp_trim_words(wp_strip_all_tags($p->post_content),75)).'</div><p><strong>Giá:</strong> '.esc_html(number_format((float)get_post_meta($id,'_nd_price',true),0,',','.')).'đ · <strong>Diện tích:</strong> '.esc_html(get_post_meta($id,'_nd_area',true)).' m²</p><p>'.esc_html(get_post_meta($id,'_nd_province',true)).' · '.esc_html(get_post_meta($id,'_nd_ward',true)).'</p>';if(current_user_can('edit_post',$id))echo '<p><a href="'.esc_url(get_preview_post_link($p)).'" target="_blank" rel="noopener">Xem trước tin</a></p>';
   foreach(['approve'=>'Duyệt công khai','reject'=>'Trả về chỉnh sửa'] as $action=>$label){echo '<form class="nd-ops-inline'.($action==='reject'?' nd-ops-reject':'').'" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_review_listing','nd_ops_review_'.$id).'<input type="hidden" name="nd_id" value="'.(int)$id.'"><input type="hidden" name="nd_decision" value="'.esc_attr($action).'">'.($action==='reject'?'<input name="nd_reason" required maxlength="300" list="nd-reject-reasons" placeholder="Lý do (VD: ảnh không thật, sai giá)" aria-label="Lý do trả về">':'').'<button type="submit">'.esc_html($label).'</button></form>';}echo '</details></td></tr>';
  }echo '</tbody></table></div></div>'.$ret;
 }
 static function reject_reasons(){return '<datalist id="nd-reject-reasons"><option value="Ảnh không phải ảnh thực tế của bất động sản"><option value="Giá hoặc diện tích chưa đúng"><option value="Thiếu thông tin pháp lý"><option value="Tin trùng với tin đã đăng"><option value="Ảnh giấy tờ chưa che thông tin cá nhân"><option value="Sai khu vực hoặc loại bất động sản"></datalist>';}
 static function review_listing(){
  if(!self::can('nd_review_listings'))wp_die('Không đủ quyền.',403);$id=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;$decision=isset($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';
  $nonce=isset($_POST['nd_ops_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_ops_nonce'])):'';
  if(!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='pending'||!in_array($decision,['approve','reject'],true)||!wp_verify_nonce($nonce,'nd_ops_review_'.$id))wp_die('Tin đã xử lý hoặc thao tác không hợp lệ.',409);
  $reason=$decision==='reject'?mb_substr(sanitize_text_field(wp_unslash($_POST['nd_reason']??'')),0,300):'';
  if($decision==='reject'&&$reason==='')wp_die('Vui lòng nhập lý do trả về để người đăng biết cần sửa gì.',400);
  // Thông báo riêng (kèm tên tin, lý do) thay cho thông báo chung khi đổi trạng thái → không gửi trùng 2 lần.
  $GLOBALS['ndvn_review_notifying']=true;
  $saved=wp_update_post(['ID'=>$id,'post_status'=>$decision==='approve'?'publish':'draft'],true);
  unset($GLOBALS['ndvn_review_notifying']);if(is_wp_error($saved))wp_die('Không thể cập nhật tin.',500);
  if($reason!==''){update_post_meta($id,'_nd_reject_reason',$reason);update_post_meta($id,'_nd_reject_at',current_time('mysql',true));}else{delete_post_meta($id,'_nd_reject_reason');}
  update_post_meta($id,'_nd_ops_review_by',get_current_user_id());update_post_meta($id,'_nd_ops_review_at',current_time('mysql',true));
  if(class_exists('NhaDep_AI_Listing_Actions'))NhaDep_AI_Listing_Actions::record($id,'review_'.$decision);
  if(class_exists('NhaDep_AI_Notifications')){$t=wp_specialchars_decode(get_the_title($id),ENT_QUOTES);NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'listing',$decision==='approve'?'Tin đã được duyệt':'Tin cần chỉnh sửa',$decision==='approve'?'“'.$t.'” đã được công khai.':'“'.$t.'” cần chỉnh sửa: '.$reason.'. Vui lòng sửa và gửi lại.',$decision==='approve'?get_permalink($id):home_url('/tin-cua-toi/'));}
  self::go('listings',$decision==='approve'?'approved':'rejected');
 }
 /* fix-qa: positional fields kept (label,type,status meta,price meta,action,nonce field,nonce prefix); the named keys describe
    each module's own decide() form (id/decision field names and values), transfer-code meta/prefix and listing meta. */
  static function order_groups(){return apply_filters('ndvn_order_groups',[
  ['Tin VIP','nd_vip_order','_nd_order_status','_nd_order_price','nd_vip_decide','nd_vip_decision_nonce','nd_vip_decide_','id'=>'nd_order','field'=>'nd_decision','values'=>['approve','reject'],'code'=>'_nd_order_code','prefix'=>'NDVIP-','property'=>'_nd_order_property','owner'=>'_nd_order_owner'],
  ['Gói môi giới','nd_membership_order','_nd_member_status','_nd_member_price','nd_member_decide','nd_member_nonce','nd_member_decide_','id'=>'nd_order','field'=>'nd_decision','values'=>['approve','reject'],'code'=>'_nd_member_code','prefix'=>'NDAG-','property'=>'','owner'=>''],
  ['Đẩy/Làm mới','nd_promo_order','_nd_promo_status','_nd_promo_price','nd_decide_promo','nd_promo_decision_nonce','nd_decide_promo_','id'=>'nd_order','field'=>'nd_decision','values'=>['approve','reject'],'code'=>'_nd_promo_code','prefix'=>'NDPROMO-','property'=>'_nd_promo_property','owner'=>'_nd_promo_owner'],
  ['Combo đẩy tin','nd_boost_combo_order','_nd_bc_status','_nd_bc_price','nd_bc_decide','nd_bc_nonce','nd_bc_decide_','id'=>'order_id','field'=>'decision','values'=>['approve','reject'],'code'=>'_nd_bc_code','prefix'=>'NDBC-','property'=>'','owner'=>''],
  ['Gói thương mại','nd_commercial_order','_nd_cp_status','_nd_cp_price','nd_cp_decide','nd_cp_nonce','nd_cp_decide_','id'=>'order_id','field'=>'decision','values'=>['approved','rejected'],'code'=>'_nd_cp_code','prefix'=>'NDCP-','property'=>'_nd_cp_property','owner'=>''],
 ]);}
 /* fix-qa: specific message after a payment decision (codes are not in notice(), so it prints nothing for them) */
 static function payment_notice(){
  if(empty($_GET['nd_result'])||!is_scalar($_GET['nd_result']))return '';$r=sanitize_key(wp_unslash($_GET['nd_result']));
  if(!preg_match('/^(vip|ag|promo|bc|cp)_(approved|rejected)$/',$r,$m))return '';
  $code=isset($_GET['nd_code'])&&is_scalar($_GET['nd_code'])?preg_replace('/[^A-Z0-9-]/','',strtoupper(wp_unslash($_GET['nd_code']))):'';
  $msg=['vip'=>['Đã kích hoạt VIP cho đơn %s.','Đã từ chối đơn VIP %s.'],'ag'=>['Đã kích hoạt gói môi giới cho đơn %s.','Đã từ chối đơn gói môi giới %s.'],'promo'=>['Đã kích hoạt đẩy/làm mới tin cho đơn %s.','Đã từ chối đơn đẩy/làm mới %s.'],'bc'=>['Đã cấp lượt đẩy cho đơn combo %s.','Đã từ chối đơn combo %s.'],'cp'=>['Đã kích hoạt gói thương mại cho đơn %s.','Đã từ chối đơn gói thương mại %s.']][$m[1]][$m[2]==='approved'?0:1];
  return '<p class="nd-alert" role="status">'.esc_html(trim(sprintf($msg,$code))).'</p>';
 }
 static function payments(){
  if(!self::can('nd_review_payments'))return;
  echo self::payment_notice(); /* fix-qa */
  $statuses=['pending'=>'Chờ xử lý','approved'=>'Đã duyệt','rejected'=>'Từ chối'];
  $status=isset($_GET['nd_status'])?sanitize_key(wp_unslash($_GET['nd_status'])):'pending';if(!isset($statuses[$status]))$status='pending';
  echo '<div class="nd-ops-panel"><h3>Đơn hàng · Đối soát tập trung</h3><p><strong>Chỉ xác nhận sau khi kiểm tra tiền thực nhận.</strong> Đối chiếu mã chuyển khoản, số tiền và người đặt với sao kê ngân hàng. Đơn VIP, thành viên, đẩy tin, combo, gói thương mại, dịch vụ và kết nối môi giới đều được theo dõi trong khu điều hành.</p><div class="nd-ops-filter">';
  foreach($statuses as $code=>$label)echo '<a '.($status===$code?'aria-current="page"':'').' href="'.esc_url(self::page_url('payments',['nd_status'=>$code])).'">'.esc_html($label).'</a>';
  echo '</div>';
  foreach(self::order_groups() as $group){list($label,$type,$meta,$price,$action,$nonceField,$noncePrefix)=$group;
   /* fix-qa: CP orders store approved/rejected like the others; combo orders too, so every filter lists every type */
   $ids=get_posts(['post_type'=>$type,'post_status'=>'private','posts_per_page'=>50,'fields'=>'ids','orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>$meta,'value'=>$status]]]);
   /* redesign-dieu-hanh: each order type is a compact group with a count */
   echo '<section class="ndvn-order-group"><h4>'.esc_html($label).' <span class="ndvn-count'.($ids&&$status==='pending'?' is-hot':'').'">'.count($ids).'</span></h4>';
   if(!$ids){echo '<p class="ndvn-order-empty">Không có đơn ở trạng thái này.</p></section>';continue;}
   foreach($ids as $id){$p=get_post($id);
    /* fix-qa: transfer code, vi-VN amount, buyer name + phone, listing, created time (what staff match against the bank statement) */
    $code=(string)get_post_meta($id,$group['code'],true);if($code==='')$code=$group['prefix'].$id;
    $buyer=$group['owner']?(int)get_post_meta($id,$group['owner'],true):0;if(!$buyer)$buyer=(int)$p->post_author;
    $who=class_exists('NhaDep_AI_Commerce_Experience')?NhaDep_AI_Commerce_Experience::buyer($buyer):'#'.$buyer;
    $prop=$group['property']?(int)get_post_meta($id,$group['property'],true):0;
    $what='';
    if($type==='nd_vip_order'&&class_exists('NhaDep_AI_Billing')){$k=(string)get_post_meta($id,'_nd_order_package',true);$what=NhaDep_AI_Billing::plans()[$k]['label']??$k;}
    elseif($type==='nd_membership_order'&&class_exists('NhaDep_AI_Monetization')){$k=(string)get_post_meta($id,'_nd_member_plan',true);$what=NhaDep_AI_Monetization::plans()[$k]['label']??$k;}
    elseif($type==='nd_promo_order'&&class_exists('NhaDep_AI_Promotion_Orders')){$k=(string)get_post_meta($id,'_nd_promo_package',true);$what=NhaDep_AI_Promotion_Orders::plans()[$k]['label']??$k;}
    elseif($type==='nd_boost_combo_order'){$what='Combo '.(int)get_post_meta($id,'_nd_bc_credits',true).' lượt đẩy';}
    elseif($type==='nd_commercial_order'){$snap=get_post_meta($id,'_nd_cp_snapshot',true);$plan=(int)get_post_meta($id,'_nd_cp_plan_id',true);$what=(get_the_title($plan)?:'Gói thương mại').(is_array($snap)&&!empty($snap['days'])?' · '.(int)$snap['days'].' ngày':'');}
    $what=apply_filters('ndvn_order_what',$what,$type,$id);
    echo '<div class="nd-ops-order"><div><strong>'.esc_html($code).'</strong> · <strong>'.esc_html(number_format((int)get_post_meta($id,$price,true),0,',','.')).'đ</strong>'.($what!==''?' · '.esc_html($what):'').'<br><small>Người đặt: '.esc_html($who).'</small>';
    if($prop)echo '<br><small>Tin: '.(get_post($prop)?'<a href="'.esc_url(get_permalink($prop)).'" target="_blank" rel="noopener">'.esc_html(get_the_title($prop)).'</a> (#'.(int)$prop.', '.esc_html(get_post_status($prop)).')':'#'.(int)$prop.' (không còn)').'</small>';
    echo '<br><small>Tạo lúc '.esc_html(get_the_date('d/m/Y H:i',$id)).'</small></div><div class="nd-ops-actions">';
    if($status==='pending')foreach(['approve'=>'Xác nhận đã nhận tiền','reject'=>'Từ chối'] as $choice=>$labelButton){$value=$choice==='approve'?$group['values'][0]:$group['values'][1];echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr($action).'"><input type="hidden" name="'.esc_attr($group['id']).'" value="'.(int)$id.'"><input type="hidden" name="'.esc_attr($group['field']).'" value="'.esc_attr($value).'">'.wp_nonce_field($noncePrefix.$id,$nonceField,true,false).'<button type="submit"'.($choice==='reject'?' onclick="return confirm(\'Từ chối đơn '.esc_js($code).'?\')"':'').'>'.esc_html($labelButton).'</button></form>';}
    echo '</div></div>';
   }
   echo '</section>';
  }
  $ids=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>60,'fields'=>'ids','meta_query'=>[['key'=>'_nd_service_status','value'=>$status]]]);
  echo '<section class="ndvn-order-group"><h4>Đơn gói dịch vụ tùy chỉnh <span class="ndvn-count'.($ids&&$status==='pending'?' is-hot':'').'">'.count($ids).'</span></h4>';if(!$ids)echo '<p class="ndvn-order-empty">Không có đơn ở trạng thái này.</p>';
  foreach($ids as $id){echo '<div class="nd-ops-order"><div><strong>#'.(int)$id.'</strong> · '.esc_html(get_the_title($id)).' · '.esc_html(number_format_i18n((int)get_post_meta($id,'_nd_service_price',true))).'đ <br><small>Người đặt: '.esc_html(class_exists('NhaDep_AI_Commerce_Experience')?NhaDep_AI_Commerce_Experience::buyer((int)get_post_field('post_author',$id)):'#'.(int)get_post_field('post_author',$id)).' · Tạo lúc '.esc_html(get_the_date('d/m/Y H:i',$id)).'</small></div><div class="nd-ops-actions">';if($status==='pending')foreach(['approved'=>'Đã đối soát','rejected'=>'Từ chối'] as $decision=>$label){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_decide_service','nd_ops_service_'.$id).'<input type="hidden" name="nd_id" value="'.(int)$id.'"><input type="hidden" name="nd_decision" value="'.esc_attr($decision).'"><button>'.esc_html($label).'</button></form>';}echo '</div></div>';} /* fix-qa: buyer name + created time */
  echo '</section></div>';
  if(current_user_can('manage_options') && class_exists('NDVN_Lead_Commerce'))NDVN_Lead_Commerce::dashboard_orders($status,true);
 }
 static function verification(){
  if(!class_exists('NhaDep_AI_Verification')||(!NhaDep_AI_Verification::can_review()&&!NhaDep_AI_Verification::can_pay()))return;
  echo '<div class="nd-ops-panel"><p>Cấp nhãn xác thực phải qua hai bước riêng: đối soát phí và kiểm tra chứng cứ. Việc nộp phí không bảo đảm được cấp nhãn.</p>';
  echo NhaDep_AI_Verification::admin_screen();
  echo '</div>';
 }
 static function admin_packages(){
  if(!self::can('nd_manage_packages'))return;
  echo '<div class="nd-ops-panel"><h3>Danh mục các gói đang kinh doanh</h3><p>Quản lý giá, thời hạn, trạng thái bán và hạn mức tại tab Gói đăng tin &amp; VIP. Đơn đã tạo vẫn giữ nguyên thông tin khi đặt hàng.</p><div class="nd-ops-catalog">';
  $builtins=[['Tin VIP', 'NhaDep_AI_Billing','PACKAGES'],['Gói môi giới','NhaDep_AI_Monetization','PLANS'],['Đẩy / làm mới','NhaDep_AI_Promotion_Orders','PACKAGES']];
  foreach($builtins as $group){list($groupname,$cls,$const)=$group;if(!class_exists($cls))continue;
   $ref=new ReflectionClass($cls);if(!$ref->hasConstant($const))continue;$plans=class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::plans($cls==='NhaDep_AI_Billing'?'vip':($cls==='NhaDep_AI_Monetization'?'agent':'promo')):$ref->getConstant($const);
   foreach($plans as $plan){echo '<article class="nd-ops-plan"><strong>'.esc_html($groupname).'</strong><h4>'.esc_html($plan['label']??'Gói dịch vụ').'</h4><strong>'.esc_html(number_format_i18n((int)($plan['price']??0))).' đ</strong></article>';}
  }echo '</div><p>Đăng ký mua: <a href="'.esc_url(home_url('/dang-ky-vip/')).'">Tin VIP</a> · <a href="'.esc_url(home_url('/dang-ky-goi-moi-gioi/')).'">Thành viên môi giới</a> · <a href="'.esc_url(home_url('/mua-luot-day-tin/')).'">Đẩy/làm mới</a>. Đây là các trang dành cho khách mua gói; mọi thao tác duyệt đều nằm trong Dashboard điều hành.</p></div>';
  echo '<div class="nd-ops-panel"><h3>Gói dịch vụ tùy chỉnh</h3><p>Tạo gói giới thiệu dự án, quảng cáo hoặc dịch vụ riêng. Gói tạo ở đây chỉ ghi nhận yêu cầu và đơn thủ công, <strong>không tự kích hoạt VIP, tự cấp quyền hoặc thu tiền.</strong></p>';
  echo '<form class="nd-ops-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_save_pack','nd_ops_save_pack').'<label>Tên gói<input required name="nd_name" maxlength="100" placeholder="Ví dụ: Quảng bá dự án 30 ngày"></label><label>Giá (VNĐ)<input name="nd_price" required type="number" min="0" max="1000000000"></label><label>Mô tả quyền lợi<textarea name="nd_description" maxlength="2000" required></textarea></label><label>Trạng thái<select name="nd_status"><option value="publish">Hiển thị cho khách</option><option value="draft">Tạm ẩn</option></select></label><button type="submit">Lưu gói mới</button></form>';
  echo '<h4>Danh sách gói (có thể chỉnh sửa)</h4>';foreach(self::post_ids(self::PACK,['publish','draft'],100) as $id){$item=get_post($id);echo '<details class="nd-ops-order"><summary><strong>'.esc_html($item->post_title).'</strong> · '.esc_html(number_format_i18n((int)get_post_meta($id,'_nd_service_price',true))).' đ · '.esc_html($item->post_status).'</summary><form class="nd-ops-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_save_pack','nd_ops_save_pack').'<input type="hidden" name="nd_id" value="'.(int)$id.'"><label>Tên gói<input required name="nd_name" value="'.esc_attr($item->post_title).'"></label><label>Giá (VNĐ)<input required type="number" name="nd_price" min="0" max="1000000000" value="'.(int)get_post_meta($id,'_nd_service_price',true).'"></label><label>Quyền lợi<textarea required name="nd_description">'.esc_textarea($item->post_content).'</textarea></label><label>Trạng thái<select name="nd_status"><option value="publish" '.selected($item->post_status,'publish',false).'>Đang bán</option><option value="draft" '.selected($item->post_status,'draft',false).'>Tạm ẩn</option></select></label><button type="submit">Lưu thay đổi</button></form></details>';}echo '</div>';
 }
 static function save_pack(){if(!self::can('nd_manage_packages'))wp_die('Không đủ quyền',403);$nonce=isset($_POST['nd_ops_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_ops_nonce'])):'';if(!wp_verify_nonce($nonce,'nd_ops_save_pack'))wp_die('Phiên gửi hết hạn.',403);
  $name=isset($_POST['nd_name'])?sanitize_text_field(wp_unslash($_POST['nd_name'])):'';$description=isset($_POST['nd_description'])?sanitize_textarea_field(wp_unslash($_POST['nd_description'])):'';$price=isset($_POST['nd_price'])?filter_var(wp_unslash($_POST['nd_price']),FILTER_VALIDATE_INT):false;$status=isset($_POST['nd_status'])&&$_POST['nd_status']==='draft'?'draft':'publish';
  if(mb_strlen($name)<4||mb_strlen($description)<8||$price===false||$price<0||$price>1000000000)wp_die('Dữ liệu gói không hợp lệ.',400);
  $existing=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;if($existing&&get_post_type($existing)!==self::PACK)wp_die('Không đúng loại gói.',403);
  $record=['post_type'=>self::PACK,'post_status'=>$status,'post_title'=>$name,'post_content'=>$description];
  if($existing){$record['ID']=$existing;$id=wp_update_post($record,true);}else{$record['post_author']=get_current_user_id();$id=wp_insert_post($record,true);}
  if(is_wp_error($id)||!$id)wp_die('Không thể lưu gói.',500);update_post_meta($id,'_nd_service_price',$price);self::go('packages','saved');
 }
 static function packages(){
  $ids=self::post_ids(self::PACK,'publish',100);ob_start();echo '<section class="nd-ops-public"><h2>Các gói dịch vụ NHADATVN.VN</h2><p>Lựa chọn gói để gửi yêu cầu, nhân viên sẽ hướng dẫn và đối soát. Chưa tự động kích hoạt dịch vụ.</p><p><a href="'.esc_url(home_url('/dang-ky-vip/')).'">Gói tin VIP</a> · <a href="'.esc_url(home_url('/dang-ky-goi-moi-gioi/')).'">Gói thành viên môi giới</a> · <a href="'.esc_url(home_url('/mua-luot-day-tin/')).'">Mua lượt đẩy tin</a></p><div class="nd-ops-catalog">';
  if(!$ids)echo '<p>Chưa có gói dịch vụ được công bố.</p>';
  foreach($ids as $id){echo '<article class="nd-ops-plan"><h3>'.esc_html(get_the_title($id)).'</h3><strong>'.esc_html(number_format_i18n((int)get_post_meta($id,'_nd_service_price',true))).' đ</strong><p>'.esc_html(get_post_field('post_content',$id)).'</p>';if(is_user_logged_in())echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_service_order','nd_ops_service_order_'.$id).'<input type="hidden" name="nd_id" value="'.(int)$id.'"><button type="submit">Đăng ký gói</button></form>';else echo '<a href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập để đăng ký</a>';echo '</article>';}
  echo '</div><p><a href="'.esc_url(home_url('/don-dich-vu-cua-toi/')).'">Xem đơn của tôi</a></p></section>';return ob_get_clean();
 }
 static function create_order(){if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);$id=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;$nonce=isset($_POST['nd_ops_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_ops_nonce'])):'';if(!$id||get_post_type($id)!==self::PACK||get_post_status($id)!=='publish'||!wp_verify_nonce($nonce,'nd_ops_service_order_'.$id))wp_die('Yêu cầu không hợp lệ.',403);
  $uid=get_current_user_id();$pending=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','fields'=>'ids','posts_per_page'=>1,'author'=>$uid,'meta_query'=>[['key'=>'_nd_service_pack','value'=>$id],['key'=>'_nd_service_status','value'=>'pending']]]);if($pending)wp_die('Bạn đã có yêu cầu chưa xử lý cho gói này.',409);
  $order=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_title'=>'Yêu cầu '.get_the_title($id).' – #'.$uid,'post_author'=>$uid],true);if(is_wp_error($order))wp_die('Không thể tạo yêu cầu.',500);
  update_post_meta($order,'_nd_service_pack',$id);update_post_meta($order,'_nd_service_price',(int)get_post_meta($id,'_nd_service_price',true));update_post_meta($order,'_nd_service_status','pending');update_post_meta($order,'_nd_service_created',current_time('mysql',true));
  wp_mail(get_option('admin_email'),'Có yêu cầu gói dịch vụ NHADATVN.VN','Đơn dịch vụ #'.$order.' đang chờ xử lý.');wp_safe_redirect(add_query_arg('nd_result','requested',home_url('/don-dich-vu-cua-toi/')));exit;
 }
 static function my_orders(){if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';$ids=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>get_current_user_id(),'posts_per_page'=>50,'fields'=>'ids']);$map=['pending'=>'Chờ đối soát','approved'=>'Đã xác nhận thủ công','rejected'=>'Từ chối'];$html='<section class="nd-ops-public"><h2>Đơn dịch vụ của tôi</h2>';if(isset($_GET['nd_result'])&&$_GET['nd_result']==='requested')$html.='<p class="nd-alert">Đã nhận yêu cầu. Chưa ghi nhận thanh toán.</p>';if(!$ids)$html.='<p>Bạn chưa đăng ký gói dịch vụ nào.</p>';foreach($ids as $id){$status=get_post_meta($id,'_nd_service_status',true);$html.='<article class="nd-ops-order"><strong>#'.(int)$id.' · '.esc_html(get_the_title($id)).'</strong><p>'.esc_html($map[$status]??'Chưa rõ').'</p></article>';}return $html.'</section>';}
 static function decide_order(){if(!self::can('nd_review_payments'))wp_die('Không đủ quyền.',403);$id=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;$decision=isset($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';$nonce=isset($_POST['nd_ops_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_ops_nonce'])):'';
  if(!$id||get_post_type($id)!==self::ORDER||!in_array($decision,['approved','rejected'],true)||!wp_verify_nonce($nonce,'nd_ops_service_'.$id))wp_die('Yêu cầu không hợp lệ.',403);
  if(!add_option('nd_service_lock_'.$id,(string)get_current_user_id(),'','no'))wp_die('Đơn đã hoặc đang được xử lý.',409);
  if(get_post_meta($id,'_nd_service_status',true)!=='pending')wp_die('Đơn đã được xử lý.',409);
  update_post_meta($id,'_nd_service_status',$decision);update_post_meta($id,'_nd_service_reviewer',get_current_user_id());update_post_meta($id,'_nd_service_reviewed_at',current_time('mysql',true));
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'billing','Cập nhật đơn dịch vụ',$decision==='approved'?'Đã xác nhận đối soát, nhân viên sẽ liên hệ triển khai.':'Yêu cầu bị từ chối. Vui lòng liên hệ hỗ trợ.',home_url('/don-dich-vu-cua-toi/'));
  self::go('payments','decided');
 }
 static function staff(){if(!self::can('nd_manage_team'))return;echo '<div class="nd-ops-panel"><h3>Cấp quyền nhân sự</h3><p>Chỉ có thể cấp quyền cho tài khoản không phải Administrator. Người quản lý nhân sự không thể tự cấp quyền quản lý nhân sự cho bản thân nếu không phải admin.</p><form class="nd-ops-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::hidden('nd_ops_assign','nd_ops_assign').'<label>Tên đăng nhập hoặc email nhân sự<input required name="nd_username" maxlength="160" autocomplete="off"></label>';
  foreach(self::CAPS as $cap=>$label)if($cap!=='nd_manage_team'||current_user_can('manage_options'))echo '<label class="nd-ops-checkbox"><input type="checkbox" name="nd_caps[]" value="'.esc_attr($cap).'">'.esc_html($label).'</label>';
  echo '<p>Để thu hồi toàn bộ quyền điều hành, bỏ chọn tất cả ô rồi lưu.</p><button type="submit">Cập nhật quyền</button></form><h4>Nhân sự đã cấp quyền</h4><div class="nd-ops-table-wrap"><table class="nd-ops-table"><thead><tr><th>Tài khoản</th><th>Quyền hiện tại</th></tr></thead><tbody>';
  $staff=get_users(['number'=>200,'role__not_in'=>['administrator'],'fields'=>'all']);$found=false;foreach($staff as $person){$caps=[];foreach(self::CAPS as $cap=>$label)if(user_can($person,$cap))$caps[]=$label;if(!$caps)continue;$found=true;echo '<tr><td>'.esc_html($person->user_login).'</td><td>'.esc_html(implode(' · ',$caps)).'</td></tr>';}if(!$found)echo '<tr><td colspan="2">Chưa có nhân sự được phân quyền.</td></tr>';echo '</tbody></table></div></div>';
 }
 static function assign(){if(!self::can('nd_manage_team'))wp_die('Không đủ quyền',403);$nonce=isset($_POST['nd_ops_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_ops_nonce'])):'';if(!wp_verify_nonce($nonce,'nd_ops_assign'))wp_die('Phiên gửi hết hạn',403);
  $login=isset($_POST['nd_username'])?sanitize_text_field(wp_unslash($_POST['nd_username'])):'';$target=is_email($login)?get_user_by('email',$login):get_user_by('login',$login);if(!$target||user_can($target,'manage_options'))wp_die('Không thể chỉnh sửa quyền tài khoản này.',403);
  if(!current_user_can('manage_options')&&((int)$target->ID===get_current_user_id()||user_can($target,'nd_manage_team')))wp_die('Không thể đổi quyền bản thân hoặc người quản lý nhân sự.',403);
  $requested=isset($_POST['nd_caps'])&&is_array($_POST['nd_caps'])?array_map('sanitize_key',wp_unslash($_POST['nd_caps'])):[];
  if(!current_user_can('manage_options'))$requested=array_diff($requested,['nd_manage_team']);
  foreach(array_keys(self::CAPS) as $cap){if($cap==='nd_manage_team'&&!current_user_can('manage_options'))continue;$target->add_cap($cap,in_array($cap,$requested,true));}
  update_user_meta($target->ID,'_nd_ops_assigned_by',get_current_user_id());self::go('staff','saved');
 }
 static function relevance_order($clauses,$query){
  $rel=(string)$query->get('nd_relevance_sql');if($rel===''||is_admin())return $clauses;
  $sort=isset($_GET['nd_order'])&&is_scalar($_GET['nd_order'])?sanitize_key(wp_unslash($_GET['nd_order'])):'newest';
  if($sort!=='newest'&&$sort!=='')return $clauses;
  $clauses['orderby']='('.$rel.') DESC'.($clauses['orderby']?', '.$clauses['orderby']:'');
  return $clauses;
 }
 static function enhanced_search($search,$query){
  if(is_admin()||!($query->is_main_query()||$query->get('nd_smart_search'))||!$query->is_search()||$query->get('post_type')!=='nd_property')return $search;
  $phrase=trim((string)$query->get('s'));if($phrase==='')return $search;
  global $wpdb;
  // Tokenize natural-language keywords. Requiring the entire phrase in a single field
  // misses posts such as "mặt tiền kinh doanh ... Vũng Tàu".
  $low=function_exists('mb_strtolower')?mb_strtolower($phrase,'UTF-8'):strtolower($phrase);
  // "Quoted phrases" (e.g. a place name added by the smart search) are matched as one unit.
  $quoted=[];if(preg_match_all('/["“”]([^"“”]{2,90})["“”]/u',$low,$qm)){foreach($qm[1] as $qq)$quoted[]=trim(preg_replace('/\s+/u',' ',$qq));$low=preg_replace('/["“”][^"“”]{2,90}["“”]/u',' ',$low);}
  $tokens=preg_split('/[\s,;:.!?()\[\]"“”]+/u',$low,-1,PREG_SPLIT_NO_EMPTY);
  if(!is_array($tokens))return $search;
  $tokens=array_merge(array_filter($quoted),$tokens);
  $stop=['tìm','kiếm','cần','muốn','tôi','ở','tại','cho','có','với','và','là','một','những','các','tim','kiem','muon','toi','tai','voi','va','la','mot','nhung','cac'];
  $tokens=array_values(array_unique(array_filter($tokens,static function($v)use($stop){return preg_match('/^.{2,}$/us',$v)===1&&!in_array($v,$stop,true);} )));
  $tokens=array_slice($tokens,0,10);
  if(!$tokens)return $search;
  $keys=['_nd_address','_nd_legal','_nd_province','_nd_ward'];
  $placeholders=implode(',',array_fill(0,count($keys),'%s'));
  $matches=[];
  // Accent-insensitive: 'đ' is folded explicitly (not every collation treats đ=d); other marks are folded by the *_ci collation.
  $fold=static function($sql){return "REPLACE(REPLACE($sql,'đ','d'),'Đ','d')";};
  $titles=[];
  foreach($tokens as $word){
   // A token may hold alternatives: "mat tien|mat pho" matches either.
   $parts=[];$tparts=[];
   foreach(array_filter(array_map('trim',explode('|',str_replace(['đ','Đ'],'d',$word)))) as $alt){
   $like='%'.$wpdb->esc_like($alt).'%';
   foreach(['post_title','post_excerpt','post_content'] as $col)$parts[]=$wpdb->prepare($fold("{$wpdb->posts}.{$col}")." LIKE %s",$like);
   $tparts[]=$wpdb->prepare($fold("{$wpdb->posts}.post_title").' LIKE %s',$like);
   $parts[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->postmeta} ndm WHERE ndm.post_id={$wpdb->posts}.ID AND ndm.meta_key IN ($placeholders) AND ".$fold('ndm.meta_value')." LIKE %s)",array_merge($keys,[$like]));
   $parts[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->term_relationships} ndr JOIN {$wpdb->term_taxonomy} ndtt ON ndtt.term_taxonomy_id=ndr.term_taxonomy_id JOIN {$wpdb->terms} ndt ON ndt.term_id=ndtt.term_id WHERE ndr.object_id={$wpdb->posts}.ID AND ndtt.taxonomy IN ('nd_type','nd_location','nd_transaction') AND ".$fold('ndt.name')." LIKE %s)",$like);
   }
   $titles[]='(CASE WHEN ('.implode(' OR ',$tparts).') THEN 1 ELSE 0 END)';
   $matches[]='(CASE WHEN ('.implode(' OR ',$parts).') THEN 1 ELSE 0 END)';
  }
  // For short searches all useful words must match; longer requests may have
  // incidental or non-indexed words, so tolerate up to 30% unmatched words.
  $needed=count($tokens)<=3?count($tokens):(int)ceil(count($tokens)*0.70);
  // Intent-aware commercial-use match: rented commercial land can satisfy a
  // 'mặt bằng' request even when its taxonomy is 'đất'. Keep this an extra
  // relevance condition, never rely on a literal word 'bằng' in the title.
  $usage_sql='';
  if($query->get('nd_usage')==='commercial'){
   $alts=['kinh doanh','mặt bằng','mặt tiền','thương mại','cửa hàng','văn phòng'];
   $ors=[];
   foreach($alts as $alt){$like='%'.$wpdb->esc_like($alt).'%';
    $ors[]=$wpdb->prepare("({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s)",$like,$like);
    $ors[]=$wpdb->prepare("EXISTS (SELECT 1 FROM {$wpdb->term_relationships} nru JOIN {$wpdb->term_taxonomy} ntu ON ntu.term_taxonomy_id=nru.term_taxonomy_id JOIN {$wpdb->terms} nmu ON nmu.term_id=ntu.term_id WHERE nru.object_id={$wpdb->posts}.ID AND ntu.taxonomy='nd_type' AND nmu.name LIKE %s)",$like);
   }
   $usage_sql=' AND ('.implode(' OR ',$ors).')';
  }
  $extra=!is_user_logged_in()?" AND {$wpdb->posts}.post_password = ''":'';
  // Relevance: whole phrase in title >> words in title >> words anywhere.
  $phrase_f=str_replace(['đ','Đ'],'d',implode(' ',array_map(function($t){return explode('|',$t)[0];},$tokens)));
  $rel=$wpdb->prepare('(CASE WHEN '.$fold("{$wpdb->posts}.post_title").' LIKE %s THEN 100 ELSE 0 END)','%'.$wpdb->esc_like($phrase_f).'%').' + 3*('.implode(' + ',$titles).') + ('.implode(' + ',$matches).')';
  $query->set('nd_relevance_sql',$rel);
  return ' AND ('.implode(' + ',$matches).') >= '.$needed.$usage_sql.$extra;
 }

}
NhaDep_AI_Operations::boot();
