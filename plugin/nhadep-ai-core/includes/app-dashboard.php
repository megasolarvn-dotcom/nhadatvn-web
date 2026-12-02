<?php
/**
 * NHADATVN Core 3.5.29 – Trung tâm điều hành dạng app (/dieu-hanh/).
 * - Màn hình chính: lưới biểu tượng mọi chức năng (kể cả các màn hình wp-admin).
 * - Tab mới: Nhập tin nhanh, Nguồn tin, Bản đồ, Tất cả chức năng.
 * - Mobile: thanh tab quản lý cố định ở đáy, ẩn chân trang công khai.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_App_Dashboard {
 static function boot(){
  add_filter('ndvn_ops_tabs',[__CLASS__,'tabs']);
  add_filter('ndvn_ops_allowed',[__CLASS__,'allowed']);
  add_filter('ndvn_ops_symbols',[__CLASS__,'symbols']);
  add_action('ndvn_ops_overview_top',[__CLASS__,'launcher']);
  add_action('ndvn_ops_tab_intake',[__CLASS__,'tab_intake']);
  add_action('ndvn_ops_tab_sources',[__CLASS__,'tab_sources']);
  add_action('ndvn_ops_tab_map',[__CLASS__,'tab_map']);
  add_action('ndvn_ops_tab_tools',[__CLASS__,'tab_tools']);
  add_action('admin_post_ndvn_ops_map_toggle',[__CLASS__,'map_toggle']);
  add_filter('body_class',[__CLASS__,'body_class']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],30);
  add_action('wp_footer',[__CLASS__,'bottom_bar'],5);
 }
 static function is_app_page(){return is_page(['dieu-hanh','quan-ly-moi-gioi'])&&is_user_logged_in();}
 static function is_ops(){return is_page('dieu-hanh')&&class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::any();}
 static function url($tab){return NhaDep_AI_Operations::page_url($tab);}
 static function can_intake(){return class_exists('NhaDep_AI_Quick_Intake')&&NhaDep_AI_Quick_Intake::can_use();}

 static function tabs($t){
  $new=[];foreach($t as $k=>$v){$new[$k]=$v;if($k==='overview'){$new['intake']='Nhập tin nhanh';$new['sources']='Nguồn tin';}}
  $new['map']='Bản đồ';$new['tools']='Tất cả chức năng';return $new;
 }
 static function allowed($a){$a['intake']=self::can_intake();$a['sources']=self::can_intake();$a['map']=current_user_can('manage_options');$a['tools']=true;return $a;}
 static function symbols($s){$s['intake']='clipboard';$s['sources']='phone';$s['map']='location-alt';$s['tools']='screenoptions';return $s;}

 static function body_class($c){if(self::is_app_page())$c[]='ndvn-app-mode';if(self::is_ops())$c[]='ndvn-app-ops';return $c;}
 static function assets(){
  if(!self::is_app_page())return;
  $f=dirname(__DIR__).'/assets/ndvn-app.css';
  if(is_readable($f))wp_enqueue_style('ndvn-app',plugins_url('assets/ndvn-app.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($f));
  wp_enqueue_style('dashicons');
 }

 /** Danh sách ô chức năng. [icon, nhãn, url, nhóm, quyền, mô tả, số đếm?] */
 static function items(){
  $a=function($p){return admin_url($p);};$o=function($t){return NhaDep_AI_Operations::page_url($t);};
  $pending=(int)wp_count_posts('nd_property')->pending;
  $it=[
   ['plus-alt2','Đăng tin',home_url('/dang-tin/'),'Tin đăng','read','Đăng tin mới có ảnh'],
   ['clipboard','Nhập tin nhanh',$o('intake'),'Tin đăng','ndvn_intake','Dán nội dung, tự phân loại',0],
   ['admin-post','Duyệt tin',$o('listings'),'Tin đăng','nd_review_listings','Tin chờ duyệt',$pending],
   ['phone','Nguồn tin',$o('sources'),'Tin đăng','ndvn_intake','Tra cứu người gửi tin'],
   ['admin-home','Tất cả tin',$a('edit.php?post_type=nd_property'),'Tin đăng','edit_others_posts','Sửa, xóa, lọc tin'],
   ['shield','Xác thực tin',$o('verification'),'Tin đăng','nd_review_listings','Kiểm tra tin thật'],
   ['upload','Nhập CSV',$a('edit.php?post_type=nd_property&page=nd-import-csv'),'Tin đăng','manage_options','Nhập nhiều tin'],
   ['building','Quản lý nhà trọ',home_url('/quan-ly-nha-tro/'),'Tin đăng','read','Phòng, khách thuê, hóa đơn'],
   ['groups','Khách quan tâm',$a('edit.php?post_type=nd_lead'),'Khách hàng','edit_others_posts','Khách để lại liên hệ'],
   ['search','Khách đang tìm',home_url('/khach-dang-tim/'),'Khách hàng','read','Nhu cầu mua/thuê'],
   ['money-alt','Kết nối môi giới',$o('connections'),'Khách hàng','manage_options','Đơn chờ, hạn mức'],
   ['id','CRM môi giới',home_url('/quan-ly-moi-gioi/'),'Khách hàng','read','Không gian môi giới'],
   ['cart','Duyệt đơn',$o('payments'),'Doanh thu','nd_review_payments','Đối soát thanh toán'],
   ['awards','Gói & VIP',$o('commerce'),'Doanh thu','nd_manage_packages','Gói đăng tin, VIP'],
   ['screenoptions','Gói dịch vụ',$o('packages'),'Doanh thu','nd_manage_packages','Cấu hình gói'],
   ['star-filled','Đơn VIP',$a('edit.php?post_type=nd_vip_order'),'Doanh thu','manage_options','Đối soát VIP'],
   ['businessperson','Đơn gói môi giới',$a('edit.php?post_type=nd_membership_order'),'Doanh thu','manage_options',''],
   ['update','Đơn đẩy tin',$a('edit.php?post_type=nd_promo_order'),'Doanh thu','manage_options','Đẩy / làm mới tin'],
   ['chart-bar','Doanh thu',$a('admin.php?page=nd_revenue'),'Doanh thu','manage_options','Báo cáo doanh thu'],
   ['chart-line','Doanh thu kết nối',$a('admin.php?page=ndvn-lead-revenue'),'Doanh thu','manage_options',''],
   ['building','Dự án & Đối tác',$o('business'),'Dự án & đối tác','manage_options','Hồ sơ chờ xử lý'],
   ['building','Dự án BĐS',$a('edit.php?post_type=nd_project'),'Dự án & đối tác','manage_options','Thêm, sửa dự án'],
   ['megaphone','Quảng bá dự án',$a('edit.php?post_type=nd_promo_inquiry'),'Dự án & đối tác','manage_options',''],
   ['format-image','Vị trí quảng cáo',$a('edit.php?post_type=nd_sponsor'),'Dự án & đối tác','manage_options','Banner'],
   ['admin-tools','Dịch vụ đối tác',$a('edit.php?post_type=nd_service_offer'),'Dự án & đối tác','manage_options',''],
   ['email-alt','Yêu cầu hợp tác',$a('edit.php?post_type=nd_partner_request'),'Dự án & đối tác','manage_options',''],
   ['location-alt','Bản đồ',$o('map'),'Hệ thống','manage_options','Bật/tắt bản đồ tìm nhà'],
   ['megaphone','Thông báo đẩy',$o('push'),'Hệ thống','manage_options','Gửi thông báo tới điện thoại'],
   ['admin-users','Tài khoản',$a('users.php'),'Hệ thống','list_users','Người dùng, môi giới'],
   ['admin-links','Liên kết môi giới',$a('users.php?page=nd-broker-link'),'Hệ thống','manage_options',''],
   ['groups','Nhân sự',$o('staff'),'Hệ thống','nd_manage_team','Cấp quyền nhân viên'],
   ['category','Loại & khu vực',$a('edit-tags.php?taxonomy=nd_type&post_type=nd_property'),'Hệ thống','manage_options','Danh mục'],
   ['menu','Menu',$a('nav-menus.php'),'Hệ thống','manage_options','Menu đầu trang'],
   ['admin-page','Trang',$a('edit.php?post_type=page'),'Hệ thống','edit_pages','Trang thông tin'],
   ['media-default','Thư viện ảnh',$a('upload.php'),'Hệ thống','upload_files',''],
   ['heart','Tình trạng web',$a('site-health.php'),'Hệ thống','manage_options','Kiểm tra lỗi'],
   ['dashboard','WordPress',$a('index.php'),'Hệ thống','manage_options','Trang quản trị gốc'],
  ];
  return array_values(array_filter($it,function($i){
   if($i[4]==='ndvn_intake')return self::can_intake();
   return in_array($i[4],['nd_review_listings','nd_review_payments','nd_manage_packages','nd_manage_team'],true)?NhaDep_AI_Operations::can($i[4]):current_user_can($i[4]);
  }));
 }
 static function tile($i){
  $badge=isset($i[6])&&$i[6]>0?'<b class="ndvn-tile-badge">'.(int)$i[6].'</b>':'';
  return '<a class="ndvn-tile" href="'.esc_url($i[2]).'"><span class="ndvn-tile-icon dashicons dashicons-'.esc_attr($i[0]).'" aria-hidden="true"></span>'.$badge.'<strong>'.esc_html($i[1]).'</strong>'.($i[5]!==''?'<small>'.esc_html($i[5]).'</small>':'').'</a>';
 }
 /** Màn hình chính: 8 chức năng hay dùng. */
 static function launcher(){
  $all=self::items();$fav=['Nhập tin nhanh','Duyệt tin','Nguồn tin','Đăng tin','Khách quan tâm','Duyệt đơn','Tài khoản','Bản đồ'];
  $pick=array_values(array_filter($all,function($i)use($fav){return in_array($i[1],$fav,true);}));
  usort($pick,function($a,$b)use($fav){return array_search($a[1],$fav)<=>array_search($b[1],$fav);});
  echo '<section class="ndvn-launcher" aria-label="Chức năng hay dùng"><div class="ndvn-launcher-head"><h3>Chức năng hay dùng</h3><a href="'.esc_url(self::url('tools')).'">Tất cả '.count($all).' chức năng →</a></div><div class="ndvn-tiles">';
  foreach($pick as $i)echo self::tile($i);
  echo '</div></section>';
 }
 static function tab_tools(){
  $groups=[];foreach(self::items() as $i)$groups[$i[3]][]=$i;
  echo '<div class="ndvn-tools">';
  foreach($groups as $g=>$items){echo '<section class="ndvn-tool-group"><h3>'.esc_html($g).'</h3><div class="ndvn-tiles">';foreach($items as $i)echo self::tile($i);echo '</div></section>';}
  echo '</div>';
 }
 static function tab_intake(){
  if(!self::can_intake())return;
  echo '<div class="nd-ops-panel ndvn-intake-panel">';NhaDep_AI_Quick_Intake::notices();NhaDep_AI_Quick_Intake::result_cards();
  echo '<p class="ndvn-hint">Chỉ cần dán nội dung bài đăng. Tin hiện SĐT <strong>'.esc_html(NhaDep_AI_Quick_Intake::public_phone()).'</strong>; tên và SĐT người đăng chỉ lưu nội bộ.</p>';
  NhaDep_AI_Quick_Intake::form('app');echo '</div>';
 }
 /** Nguồn tin: tra theo SĐT / tên người gửi / tiêu đề / mã tin. */
 static function tab_sources(){
  if(!self::can_intake())return;
  $q=isset($_GET['q'])&&is_scalar($_GET['q'])?sanitize_text_field(wp_unslash($_GET['q'])):'';
  echo '<div class="nd-ops-panel"><form class="ndvn-source-search" method="get" action="'.esc_url(home_url('/dieu-hanh/')).'"><input type="hidden" name="nd_tab" value="sources"><input type="search" name="q" value="'.esc_attr($q).'" placeholder="SĐT, tên người gửi, tiêu đề hoặc mã tin (#123)" aria-label="Tìm nguồn tin"><button type="submit" class="ndvn-app-primary">Tìm</button></form>';
  $args=['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'posts_per_page'=>40,'orderby'=>'date','order'=>'DESC'];
  $digits=preg_replace('/\D/','',$q);
  if($q!==''){
   if(preg_match('/^#?(\d{1,7})$/',$q,$m)&&get_post_type((int)$m[1])==='nd_property')$args['post__in']=[(int)$m[1]];
   elseif(strlen($digits)>=6)$args['meta_query']=[['key'=>'_nd_private_owner_phone','value'=>$digits,'compare'=>'LIKE']];
   else{$by_name=get_posts(array_merge($args,['fields'=>'ids','meta_query'=>[['key'=>'_nd_private_owner_name','value'=>$q,'compare'=>'LIKE']]]));$by_title=get_posts(array_merge($args,['fields'=>'ids','s'=>$q]));$ids=array_values(array_unique(array_merge($by_name,$by_title)));$args['post__in']=$ids?:[0];}
  }else $args['meta_query']=[['relation'=>'OR',['key'=>'_nd_private_owner_phone','value'=>'','compare'=>'!='],['key'=>'_nd_private_owner_name','value'=>'','compare'=>'!=']]];
  $posts=get_posts($args);
  echo '<p class="ndvn-hint">'.($q!==''?count($posts).' kết quả cho “'.esc_html($q).'”.':'Tin có lưu thông tin người gửi, mới nhất trước.').'</p>';
  if(!$posts){echo '<p class="ndvn-empty">Chưa có tin nào khớp.</p></div>';return;}
  $status=['publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','draft'=>'Nháp'];
  echo '<ul class="ndvn-source-list">';
  foreach($posts as $p){
   $id=$p->ID;$name=(string)get_post_meta($id,'_nd_private_owner_name',true);$ph=(string)get_post_meta($id,'_nd_private_owner_phone',true);$url=(string)get_post_meta($id,'_nd_source_url',true);$note=(string)get_post_meta($id,'_nd_private_owner_note',true);
   $thumb=get_the_post_thumbnail_url($id,'thumbnail');
   echo '<li class="ndvn-source-item"><a class="ndvn-source-thumb" href="'.esc_url(get_permalink($id)).'">'.($thumb?'<img src="'.esc_url($thumb).'" alt="" loading="lazy" width="64" height="64">':'<span class="dashicons dashicons-admin-home"></span>').'</a><div class="ndvn-source-body">';
   echo '<a class="ndvn-source-title" href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a>';
   echo '<div class="ndvn-source-meta"><span class="ndvn-chip ndvn-chip-'.esc_attr($p->post_status).'">'.esc_html($status[$p->post_status]??$p->post_status).'</span><span>#'.(int)$id.'</span>'.(function_exists('nd_price')?'<span>'.esc_html(nd_price($id)).'</span>':'').'</div>';
   echo '<div class="ndvn-source-who"><span class="dashicons dashicons-businessperson"></span> '.esc_html($name?:'Chưa có tên').($ph?' · <strong>'.esc_html($ph).'</strong>':'').'</div>';
   if($note)echo '<div class="ndvn-source-note">'.esc_html(wp_trim_words($note,24,'…')).'</div>';
   echo '<div class="ndvn-source-actions">';
   if($ph)echo '<a class="ndvn-act" href="tel:'.esc_attr($ph).'"><span class="dashicons dashicons-phone"></span>Gọi</a><a class="ndvn-act" target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($ph).'">Zalo</a>';
   if($url)echo '<a class="ndvn-act" target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'"><span class="dashicons dashicons-admin-links"></span>Nguồn</a>';
   if(current_user_can('edit_post',$id))echo '<a class="ndvn-act" href="'.esc_url(get_edit_post_link($id)).'"><span class="dashicons dashicons-edit"></span>Sửa</a>';
   echo '</div></div></li>';
  }
  echo '</ul></div>';
 }
 static function tab_map(){
  if(!current_user_can('manage_options'))return;
  $on=function_exists('ndvn_map_discovery_enabled')&&ndvn_map_discovery_enabled();
  $total=(int)wp_count_posts('nd_property')->publish;
  $with=count(get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_lat','compare'=>'EXISTS'],['key'=>'_nd_lng','compare'=>'EXISTS']]]));
  if(!empty($_GET['nd_map']))echo '<div class="ndvn-flash">Đã '.($on?'bật':'tắt').' trang bản đồ tìm nhà.</div>';
  echo '<div class="nd-ops-panel"><h3>Trang “Tìm nhà trên bản đồ”</h3><p>Trạng thái: <strong class="ndvn-chip '.($on?'ndvn-chip-publish':'ndvn-chip-draft').'">'.($on?'Đang bật':'Đang tắt').'</strong></p>';
  echo '<p class="ndvn-hint">'.(int)$with.'/'.(int)$total.' tin công khai đã có tọa độ (hiện ghim trên bản đồ). Bản đồ ở trang chi tiết tin và bản đồ chọn vị trí khi đăng tin luôn hoạt động, không phụ thuộc nút này.</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_ops_map_toggle">'.wp_nonce_field('ndvn_ops_map_toggle','_wpnonce',true,false).'<input type="hidden" name="on" value="'.($on?'0':'1').'"><button type="submit" class="ndvn-app-primary">'.($on?'Tắt bản đồ tìm nhà':'Bật bản đồ tìm nhà').'</button></form>';
  if($on)echo '<p><a href="'.esc_url(home_url('/ban-do-nha-dat/')).'">Mở trang bản đồ →</a></p>';
  echo '<p><a href="'.esc_url(admin_url('options-general.php?page=ndvn-map-settings')).'">Cài đặt nâng cao: nguồn bản đồ, Google Maps, gắn tọa độ cho tin →</a></p></div>';
 }
 static function map_toggle(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_ops_map_toggle');
  update_option('ndvn_map_discovery_enabled',!empty($_POST['on'])&&$_POST['on']==='1'?'1':'0',false);
  wp_safe_redirect(add_query_arg('nd_map','1',NhaDep_AI_Operations::page_url('map')));exit;
 }
 /** Thanh tab dưới cùng kiểu app (mobile). */
 static function bottom_bar(){
  if(!self::is_ops())return;
  $cur=isset($_GET['nd_tab'])?sanitize_key(wp_unslash($_GET['nd_tab'])):'overview';
  $pending=(int)wp_count_posts('nd_property')->pending;
  $tabs=[['overview','dashboard','Tổng quan',0],['listings','admin-post','Duyệt tin',$pending]];
  if(self::can_intake()){$tabs[]=['intake','plus-alt2','Nhập tin',0];$tabs[]=['sources','phone','Nguồn tin',0];}
  $tabs[]=['tools','screenoptions','Chức năng',0];
  echo '<nav class="ndvn-app-tabbar" aria-label="Điều hướng quản lý">';
  foreach($tabs as $t)echo '<a href="'.esc_url(self::url($t[0])).'"'.($cur===$t[0]?' aria-current="page"':'').($t[0]==='intake'?' class="ndvn-tab-main"':'').'><span class="dashicons dashicons-'.esc_attr($t[1]).'"></span>'.($t[3]>0?'<b>'.(int)$t[3].'</b>':'').'<span>'.esc_html($t[2]).'</span></a>';
  echo '</nav>';
 }
}
NDVN_App_Dashboard::boot();
