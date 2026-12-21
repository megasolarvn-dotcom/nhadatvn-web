<?php
/**
 * NHADATVN Core 3.7.1 – Không gian tài khoản gọn gàng kiểu app.
 * - /tai-khoan/ (chủ nhà, khách, chủ dự án, đối tác): thay giao diện cũ (danh sách ~25 mục lặp 2 lần) bằng
 *   đầu trang gọn + 4 ô số liệu bấm được + lưới biểu tượng chia nhóm + tin gần đây + hồ sơ thu gọn.
 * - /quan-ly-moi-gioi/ (môi giới, admin): thay dải nút tắt cũ bằng cùng lưới biểu tượng chia nhóm.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Workspace {
 static function boot(){
  add_action('init',function(){remove_shortcode('nd_account_access');add_shortcode('nd_account_access',[__CLASS__,'account']);},30);
  add_filter('do_shortcode_tag',[__CLASS__,'agent_dashboard'],10,2);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],45);
  add_filter('body_class',function($c){if(is_user_logged_in()&&is_page(self::pages())){$c[]='ndvn-ws-page';if(!is_page(['tai-khoan','quan-ly-moi-gioi']))$c[]='ndvn-ws-sub';}return $c;});/* redesign-moi-gioi */
  /* redesign-moi-gioi: các trang con dùng chung khung (menu trái trên laptop, dải tab trên điện thoại). */
  add_filter('do_shortcode_tag',[__CLASS__,'shell_wrap'],20,2);
  /* redesign-moi-gioi: tiêu đề trang không gọi admin/chủ nhà là "môi giới". */
  add_filter('document_title_parts',function($t){if(is_user_logged_in()&&is_page('quan-ly-moi-gioi')&&self::profile()!=='agent')$t['title']=self::page_title(self::profile());return $t;},100);
 }
 /* redesign-moi-gioi */
 const SUB=['tin-cua-toi'=>'nd_my_listings','thong-ke-tin'=>'nd_listing_stats','khach-mua-cua-toi'=>'nd_agent_buyers','thong-bao'=>'nd_notifications','ho-so-moi-gioi'=>'nd_agent_brand_editor','nhu-cau-cua-toi'=>'ndvn_my_requests','khach-dang-tim'=>'ndvn_buyer_board','nhom-moi-gioi'=>'nd_team'];
 static function pages(){return array_merge(['tai-khoan','quan-ly-moi-gioi'],array_keys(self::SUB));}
 static function page_title($p){return ['agent'=>'Tổng quan môi giới','admin'=>'Tổng quan tài khoản','developer'=>'Tổng quan chủ dự án'][$p]??'Tổng quan tài khoản';}
 static function home(){return home_url(in_array(self::profile(),['agent','admin'],true)?'/quan-ly-moi-gioi/':'/tai-khoan/');}
 /** redesign-moi-gioi: ảnh đại diện có chữ viết tắt làm nền; ảnh Gravatar lỗi/không có sẽ tự gỡ để lộ chữ. */
 static function avatar($user,$size=52){
  $n=trim((string)$user->display_name)?:(string)$user->user_login;$w=preg_split('/\s+/u',$n,-1,PREG_SPLIT_NO_EMPTY);
  $i=mb_strtoupper(mb_substr($w[0]??'U',0,1).(count($w)>1?mb_substr(end($w),0,1):mb_substr($w[0]??'',1,1)),'UTF-8');
  $url=get_avatar_url($user->ID,['size'=>$size*2,'default'=>'404']);
  return '<span class="ws-avatar" aria-hidden="true"><span class="ws-initials">'.esc_html($i).'</span>'.($url?'<img src="'.esc_url($url).'" alt="" width="'.(int)$size.'" height="'.(int)$size.'" loading="lazy" onerror="this.remove()">':'').'</span>';
 }
 /** redesign-moi-gioi: một danh sách điều hướng dùng cho menu trái và dải tab. */
 static function nav_items(){
  $home=self::home();$out=[['dashboard','Tổng quan',$home,'__home']];
  $want=['tin-cua-toi','khach-mua-cua-toi','quan-ly-moi-gioi#ndvn-crm','quan-ly-moi-gioi','nhom-moi-gioi','khach-dang-tim','nhu-cau-cua-toi','tin-yeu-thich','thong-bao','ho-so-moi-gioi','quyen-loi-cua-toi'];
  $by=[];foreach(self::routes() as $x)$by[$x[2]]=$x;
  foreach($want as $slug){if(!isset($by[$slug]))continue;$x=$by[$slug];$out[]=[$x[0],$x[1],$x['url'],strtok($slug,'#')];}
  $out[]=['admin-generic','Cài đặt',$home.'#ndvn-profile-settings','__settings'];
  return $out;
 }
 static function current_slug(){$o=get_queried_object();return ($o instanceof WP_Post)?$o->post_name:'';}
 static function side($user,$p){
  $cur=self::current_slug();$hub=in_array($cur,['tai-khoan','quan-ly-moi-gioi'],true);
  $unread=class_exists('NhaDep_AI_Notifications')?NhaDep_AI_Notifications::unread($user->ID):0;
  $h='<aside class="ndvn-agent-side ws-side"><div class="ws-side-id">'.self::avatar($user,40).'<div><b>'.esc_html($user->display_name).'</b><small>'.esc_html(self::role_label($p)).'</small></div></div><nav aria-label="Không gian tài khoản">';
  foreach(self::nav_items() as $x){$on=($x[3]==='__home'&&$hub)||($x[3]===$cur&&!$hub);
   $h.='<a href="'.esc_url($x[2]).'"'.($on?' aria-current="page"':'').'><span class="dashicons dashicons-'.esc_attr($x[0]).'" aria-hidden="true"></span>'.esc_html($x[1]).($x[3]==='thong-bao'&&$unread?'<em class="ws-badge">'.(int)$unread.'</em>':'').'</a>';}
  return $h.'</nav></aside>';
 }
 static function tabs(){
  $cur=self::current_slug();$h='<nav class="ws-tabs" aria-label="Chuyển trang">';
  foreach(self::nav_items() as $x){if($x[3]==='__settings')continue;$h.='<a href="'.esc_url($x[2]).'"'.($x[3]===$cur?' aria-current="page"':'').'><span class="dashicons dashicons-'.esc_attr($x[0]).'" aria-hidden="true"></span>'.esc_html($x[1]).'</a>';}
  return $h.'</nav><script>(function(){var n=document.currentScript.previousElementSibling,a=n&&n.querySelector("[aria-current]");if(a)n.scrollLeft=a.offsetLeft-16;})();</script>';
 }
 /** redesign-moi-gioi: bọc các trang con trong cùng khung với /quan-ly-moi-gioi/. */
 static function shell_wrap($out,$tag){
  static $done=false;
  if($done||!is_user_logged_in()||!in_array($tag,self::SUB,true))return $out;
  $slug=array_search($tag,self::SUB,true);if(!is_page($slug))return $out;
  $done=true;$user=wp_get_current_user();
  return self::critical_css().'<div class="ws-shell">'.self::side($user,self::profile()).'<div class="ws-main">'.self::tabs().$out.'</div></div>';
 }
 /** redesign-moi-gioi: ẩn sớm phần đầu trang cũ để không nháy/lệch bố cục khi CSS tải chậm. */
 static function critical_css(){return '<style id="ws-critical">.ndvn-agent-app .ndvn-app-topbar,.ndvn-agent-app .nd-dashboard-heading,.ndvn-agent-app .ndvn-agent-shortcuts{display:none!important}@media(max-width:900px){.ndvn-agent-app .ndvn-agent-side,.ws-shell>.ws-side{display:none!important}}@media(min-width:901px){.ws-tabs{display:none!important}}</style>';}
 static function assets(){
  if(!is_user_logged_in()||!is_page(self::pages()))return;/* redesign-moi-gioi */
  $f=dirname(__DIR__).'/assets/workspace.css';wp_enqueue_style('ndvn-workspace',plugins_url('assets/workspace.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],is_readable($f)?(string)filemtime($f):'1');
  wp_enqueue_style('dashicons');
 }
 static function profile(){$p=(string)get_user_meta(get_current_user_id(),'nd_profile_type',true);if(current_user_can('manage_options'))return 'admin';return $p?:'buyer';}
 static function role_label($p){return ['agent'=>'Môi giới','owner'=>'Chủ nhà','buyer'=>'Khách tìm nhà','developer'=>'Chủ dự án','service_partner'=>'Đối tác dịch vụ','admin'=>'Quản trị viên'][$p]??'Thành viên';}
 /** [icon, nhãn ngắn, slug|url, nhóm, các vai trò được thấy ('*' = tất cả)] */
 static function routes(){
  $all='*';$sell=['agent','owner','developer','admin','buyer'];
  $r=[
   ['plus-alt2','Đăng tin','dang-tin','Tin đăng',$sell],
   ['admin-home','Tin của tôi','tin-cua-toi','Tin đăng',$sell],
   ['chart-area','Thống kê tin','thong-ke-tin','Tin đăng',['agent','owner','developer','admin']],
   ['yes-alt','Xác thực tin','dang-ky-xac-thuc','Tin đăng',['agent','owner','admin']],
   ['id','Sổ chủ nhà','chu-nha-cua-toi','Tin đăng',['agent','admin']],
   ['building','Nhà trọ','quan-ly-nha-tro','Tin đăng',['agent','owner','buyer','admin']],
   ['groups','Khách liên hệ','quan-ly-moi-gioi','Khách hàng',['owner','developer']],
   ['groups','Khách liên hệ','quan-ly-moi-gioi#ndvn-crm','Khách hàng',['agent','admin']],
   ['groups','Nhóm môi giới','nhom-moi-gioi','Khách hàng',['agent','admin']],
   ['clipboard','Sổ khách mua/thuê','khach-mua-cua-toi','Khách hàng',['agent','admin']],
   ['search','Chợ nhu cầu','khach-dang-tim','Khách hàng',['agent','owner','admin']],
   ['heart','Tin đã lưu','tin-yeu-thich','Khách hàng',['buyer','service_partner','owner','agent','admin']],
   ['star-empty','Nhu cầu của tôi','nhu-cau-cua-toi','Khách hàng',['buyer']],
   ['portfolio','Dự án của tôi','du-an-cua-toi','Dự án',['developer','agent','admin']],
   ['plus','Đăng dự án','dang-du-an','Dự án',['developer','agent','admin']],
   ['megaphone','Quảng bá dự án','quang-ba-du-an','Dự án',['developer','agent','admin']],
   ['awards','Quyền lợi','quyen-loi-cua-toi','Gói & quảng bá',['agent','owner','developer','admin']],
   ['tickets-alt','Gói đăng tin','goi-thuong-mai','Gói & quảng bá',['agent','owner','developer','admin']],
   ['star-filled','Đăng ký VIP','dang-ky-vip','Gói & quảng bá',['agent','owner','developer','admin']],
   ['update','Đẩy tin','mua-luot-day-tin','Gói & quảng bá',['agent','owner','admin']],
   ['cart','Đơn của tôi','don-vip-cua-toi','Gói & quảng bá',['agent','owner','developer','admin']],
   ['businessperson','Gói môi giới','goi-moi-gioi-cua-toi','Gói & quảng bá',['agent','admin']],
   ['book','Hướng dẫn','huong-dan','Tiện ích',$all],
   ['chart-line','Giá thị trường','thi-truong-bat-dong-san','Tiện ích',$all],
   ['location-alt','Bản đồ','ban-do-nha-dat','Tiện ích',$all],
   ['bell','Thông báo','thong-bao','Tiện ích',$all],
   ['id-alt','Hồ sơ môi giới','ho-so-moi-gioi','Tiện ích',['agent','admin']],
   ['store','Đối tác dịch vụ','__partner','Tiện ích',['service_partner','agent','owner','developer','admin']],
   ['admin-generic','Cài đặt','#ndvn-profile-settings','Tiện ích',$all],
   ['dashboard','Điều hành','dieu-hanh','Tiện ích',['__ops']],
  ];
  $p=self::profile();$ops=class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::any();$map=!function_exists('ndvn_map_discovery_enabled')||ndvn_map_discovery_enabled();
  $partner=get_user_meta(get_current_user_id(),'_nd_service_partner_status',true)==='approved';
  $out=[];
  foreach($r as $x){
   $who=$x[4];
   if($who==='*'){}elseif(in_array('__ops',(array)$who,true)){if(!$ops)continue;}elseif(!in_array($p,(array)$who,true)&&!($x[2]==='nhom-moi-gioi'&&get_user_meta(get_current_user_id(),'nd_team_id',true)))continue;
   if($x[2]==='ban-do-nha-dat'&&!$map)continue;
   if($x[2]==='__partner'){$x[2]=$partner?'doi-tac-dich-vu-cua-toi':'hop-tac-dich-vu';$x[1]=$partner?'Đối tác dịch vụ':'Hợp tác dịch vụ';}
   $x['url']=$x[2][0]==='#'?$x[2]:home_url('/'.$x[2].(strpos($x[2],'#')===false?'/':''));
   if(strpos($x[2],'#')>0){[$slug,$hash]=explode('#',$x[2]);$x['url']=home_url('/'.$slug.'/').'#'.$hash;}
   $out[]=$x;
  }
  return $out;
 }
 static function launcher(){
  $groups=[];foreach(self::routes() as $x)$groups[$x[3]][]=$x;
  $h='<div class="ws-launcher">';
  foreach($groups as $g=>$items){
   $h.='<section class="ws-group" data-group="'.esc_attr(sanitize_title($g)).'"><h3>'.esc_html($g).'</h3><div class="ws-icons">';
   foreach($items as $x)$h.='<a class="ws-icon" href="'.esc_url($x['url']).'"><span class="dashicons dashicons-'.esc_attr($x[0]).'" aria-hidden="true"></span><b>'.esc_html($x[1]).'</b></a>';
   $h.='</div></section>';
  }
  return $h.'</div>';
 }
 static function header($user,$p,$cta=true){
  /* redesign-moi-gioi: H1 là tên trang (không phải username), avatar có chữ viết tắt, email một dòng riêng. */
  $h='<header class="ws-head"><div class="ws-id">'.self::avatar($user,48).'<div class="ws-who"><h1>'.esc_html(self::page_title($p)).'</h1><p class="ws-name"><b>'.esc_html($user->display_name).'</b><small class="ws-role">'.esc_html(self::role_label($p)).'</small></p><span class="ws-login">'.esc_html($user->user_email).'</span></div></div>';
  if($cta)$h.='<a class="ws-cta" href="'.esc_url(home_url($p==='developer'?'/dang-du-an/':'/dang-tin/')).'"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span>'.($p==='developer'?'Đăng dự án':'Đăng tin').'</span></a>';
  return $h.'</header>';
 }
 /** Trang /tai-khoan/. */
 static function account(){
  if(!is_user_logged_in())return do_shortcode('[nd_login]');
  $user=wp_get_current_user();$uid=$user->ID;$p=self::profile();
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','private'],'author'=>$uid,'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
  $live=0;$pending=0;$views=0;foreach($ids as $id){$st=get_post_status($id);if($st==='publish')$live++;if($st==='pending')$pending++;$views+=max(0,(int)get_post_meta($id,'_nd_views',true));}
  ob_start();
  if(isset($_GET['nd_welcome'])&&$_GET['nd_welcome']==='1')echo '<div class="ws-flash">Tài khoản đã được tạo. Tên đăng nhập: <b>'.esc_html($user->user_login).'</b> – có thể đăng nhập bằng email.</div>';
  echo self::critical_css().'<div class="ws-shell">'.self::side($user,$p).'<div class="ws-main"><div class="ws">'.self::header($user,$p);/* redesign-moi-gioi */
  $tin=home_url('/tin-cua-toi/');
  echo '<div class="ws-stats"><a href="'.esc_url($tin).'"><b>'.number_format_i18n(count($ids)).'</b><span>Tổng tin</span></a><a class="is-green" href="'.esc_url($tin).'"><b>'.number_format_i18n($live).'</b><span>Đang hiển thị</span></a><a class="is-amber" href="'.esc_url($tin).'"><b>'.number_format_i18n($pending).'</b><span>Chờ duyệt</span></a><a class="is-blue" href="'.esc_url(home_url('/thong-ke-tin/')).'"><b>'.number_format_i18n($views).'</b><span>Lượt xem</span></a></div>';
  if(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::any())echo '<a class="ws-ops" href="'.esc_url(home_url('/dieu-hanh/')).'"><span class="dashicons dashicons-dashboard"></span> Trung tâm điều hành →</a>';
  echo self::launcher();
  echo '<section class="ws-card"><div class="ws-card-head"><h3>Tin đăng gần đây</h3><a href="'.esc_url($tin).'">Tất cả →</a></div>';
  if(!$ids)echo '<div class="ws-empty"><p>Bạn chưa có tin đăng nào.</p><a class="ws-cta" href="'.esc_url(home_url('/dang-tin/')).'">Đăng tin đầu tiên</a></div>';
  else{echo '<ul class="ws-listings">';$labels=['publish'=>['Đang hiển thị','ok'],'pending'=>['Chờ duyệt','wait'],'draft'=>['Tạm ẩn / nháp','off'],'private'=>['Riêng tư','off']];
   foreach(array_slice($ids,0,5) as $id){$st=get_post_status($id);$l=$labels[$st]??['Khác','off'];$th=get_the_post_thumbnail_url($id,'thumbnail');
    echo '<li><a class="ws-thumb" href="'.esc_url(get_permalink($id)).'">'.($th?'<img src="'.esc_url($th).'" alt="" loading="lazy" width="56" height="56">':'<span class="dashicons dashicons-admin-home"></span>').'</a><div><a class="ws-title" href="'.esc_url(get_permalink($id)).'">'.esc_html(get_the_title($id)).'</a><span class="ws-chip ws-'.$l[1].'">'.esc_html($l[0]).'</span>'.(function_exists('nd_price')?'<span class="ws-price">'.esc_html(nd_price($id)).'</span>':'').'</div><a class="ws-edit" href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'" aria-label="Sửa tin"><span class="dashicons dashicons-edit"></span></a></li>';}
   echo '</ul>';}
  echo '</section>';
  $open=isset($_GET['nd_profile_updated'])||(isset($_SERVER['REQUEST_URI'])&&strpos((string)$_SERVER['REQUEST_URI'],'profile')!==false);
  echo '<details id="ndvn-profile-settings" class="ws-card ws-settings"'.($open?' open':'').'><summary><span class="dashicons dashicons-admin-generic"></span> Hồ sơ & cài đặt tài khoản</summary>'.do_shortcode('[nd_profile_settings]').'</details>';
  echo '<p class="ws-logout"><a href="'.esc_url(wp_logout_url(home_url('/'))).'">Đăng xuất</a></p></div></div></div>';/* redesign-moi-gioi */
  echo "<script>(function(){function o(){if(location.hash==='#ndvn-profile-settings'){var d=document.getElementById('ndvn-profile-settings');if(d){d.open=true;d.scrollIntoView({behavior:'smooth'});}}}o();addEventListener('hashchange',o);})();</script>";
  return ob_get_clean();
 }
 /** /quan-ly-moi-gioi/: thay dải nút tắt cũ bằng lưới chia nhóm; đầu trang và hồ sơ gọn hơn. */
 static function agent_dashboard($out,$tag){
  if($tag!=='nd_agent_dashboard'||!is_user_logged_in())return $out;
  $user=wp_get_current_user();$p=self::profile();
  $launcher='<section class="ws ws-in-agent">'.self::launcher().'</section>';
  // 1) Bỏ dải nút tắt cũ.
  $out=preg_replace('~<div class="ndvn-agent-shortcuts">.*?</div>(?=\s*<div class="nd-kpi)~s','',$out,1);
  // 2) Lưới chức năng đặt ngay sau 4 ô số liệu.
  $out=preg_replace('~(<div class="nd-kpi">.*?</div>)~s','$1'.str_replace('$','\$',$launcher),$out,1,$n);
  if(!$n)$out=$launcher.$out;
  // 3) Đầu trang mới (ẩn thanh chào & tiêu đề cũ bằng CSS).
  $out=preg_replace('~(<div class="ndvn-agent-main">)~','$1'.str_replace('$','\$','<div class="ws ws-in-agent">'.self::header($user,$p).'</div>'),$out,1);
  // redesign-moi-gioi: menu trái dùng chung với các trang con + CSS chống nháy.
  $out=preg_replace('~<aside class="ndvn-agent-side">.*?</aside>~s',str_replace('$','\$',self::side($user,$p)),$out,1);
  $out=self::critical_css().$out;
  // Tên menu trái thống nhất với lưới chức năng.
  $out=str_replace(['>Nhu cầu khách đang tìm kiếm<','>Khách mua / thuê<'],['>Chợ nhu cầu<','>Sổ khách mua/thuê<'],$out);
  // 4) Hồ sơ & cài đặt thu gọn (mở khi có #ndvn-profile-settings hoặc vừa cập nhật).
  $out.="<script>(function(){var s=document.getElementById('ndvn-profile-settings');if(!s||s.dataset.ws)return;s.dataset.ws=1;var h=s.querySelector('.nd-panel-head');if(!h)return;s.classList.add('ws-collapsible');var open=location.hash==='#ndvn-profile-settings'||/nd_profile_updated/.test(location.search);if(!open)s.classList.add('is-closed');h.setAttribute('role','button');h.tabIndex=0;h.addEventListener('click',function(){s.classList.toggle('is-closed');});h.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();s.classList.toggle('is-closed');}});addEventListener('hashchange',function(){if(location.hash==='#ndvn-profile-settings'){s.classList.remove('is-closed');s.scrollIntoView({behavior:'smooth'});}});})();</script>";
  return $out;
 }
}
NDVN_Workspace::boot();
