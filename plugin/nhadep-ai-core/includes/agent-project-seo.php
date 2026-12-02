<?php
/** NHADATVN.VN: public broker brands, admin-curated developments, baseline SEO. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Brand_Projects {
 const PROJECT='nd_project';
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_shortcode('nd_agent_profile',[__CLASS__,'profile']);
  add_shortcode('nd_agents_directory',[__CLASS__,'directory']);
  add_shortcode('nd_agent_brand_editor',[__CLASS__,'editor']);
  add_shortcode('nd_project_catalog',[__CLASS__,'catalog']);
  add_action('admin_post_nd_save_agent_brand',[__CLASS__,'save_brand']);
  add_action('admin_post_nd_link_broker_author',[__CLASS__,'link_broker_author']);
  add_action('admin_menu',[__CLASS__,'admin_broker_menu']);
  add_action('add_meta_boxes_'.self::PROJECT,[__CLASS__,'project_box']);
  add_action('save_post_'.self::PROJECT,[__CLASS__,'save_project'],10,2);
  add_filter('query_vars',[__CLASS__,'query_vars']);
  add_action('template_redirect',[__CLASS__,'brand_route']);
  add_action('wp_head',[__CLASS__,'seo'],3);
  add_filter('document_title_parts',[__CLASS__,'profile_title_parts']);
  add_action('wp_enqueue_scripts',[__CLASS__,'profile_assets'],40);
  add_action('save_post_nd_property',function($id,$p){update_user_meta((int)$p->post_author,'_ndbp_bust',time());},10,2);
 }
 static function register(){
  register_post_type(self::PROJECT,['labels'=>['name'=>'Dự án bất động sản','singular_name'=>'Dự án','add_new_item'=>'Thêm dự án','edit_item'=>'Sửa dự án'],'public'=>true,'show_in_rest'=>true,'has_archive'=>true,'rewrite'=>['slug'=>'du-an'],'supports'=>['title','editor','thumbnail','excerpt','author'],'menu_icon'=>'dashicons-building','capabilities'=>['create_posts'=>'edit_others_posts'],'map_meta_cap'=>true]);
  add_rewrite_rule('^moi-gioi/([0-9]+)/?$','index.php?nd_agent_id=$matches[1]','top');
 }
 static function query_vars($vars){$vars[]='nd_agent_id';return $vars;}
 static function safe_public_brand($uid){
  $u=get_userdata($uid);if(!$u)return false;
  if(get_user_meta($uid,'_nd_brand_public',true)!=='1')return false;
  return $u;
 }
 static function property_author($uid){
  // Never infer ownership by name, address, or telephone. Only admin-verified account linking.
  $assigned=absint(get_user_meta($uid,'_nd_brand_listing_author',true));
  return ($assigned && get_userdata($assigned))?$assigned:$uid;
 }
 static function published_count($uid){
  return (int)count_user_posts(self::property_author($uid),'nd_property',true);
 }
 static function public_contact($uid){
  if(get_user_meta($uid,'_nd_brand_contact_public',true)!=='1')return '';
  return (string)get_user_meta($uid,'_nd_brand_phone',true);
 }
 static function contact_actions($uid){
  $phone=self::public_contact($uid);if(!$phone)return '';
  $digits=preg_replace('/[^0-9+]/','',$phone);
  if(!preg_match('/^\+?[0-9]{9,15}$/',$digits))return '';
  $out='<div class="nd-agent-contact"><a class="nd-agent-phone" href="tel:'.esc_attr($digits).'">☎ '.esc_html($phone).'</a>';
  if(get_user_meta($uid,'_nd_brand_zalo_public',true)==='1'){
   $zalo=preg_replace('/[^0-9]/','',$digits);
   if(strpos($zalo,'84')===0)$zalo='0'.substr($zalo,2);
   if(preg_match('/^0[0-9]{9,10}$/',$zalo))$out.='<a class="nd-agent-zalo" href="'.esc_url('https://zalo.me/'.$zalo).'" target="_blank" rel="noopener noreferrer">Nhắn Zalo</a>';
  }
  return $out.'</div>';
 }
 static function filter_term_options($taxonomy,$selected){
  $terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>false,'orderby'=>'name']);
  if(is_wp_error($terms))return '';
  $html='';$names=[];
  foreach($terms as $term)$names[(int)$term->term_id]=$term->name;
  foreach($terms as $term){
   $label=$term->name;
   // Distinguish same-name wards from different provinces in the broker filter.
   if($taxonomy==='nd_location' && (int)$term->parent && isset($names[(int)$term->parent]))$label.=' — '.$names[(int)$term->parent];
   $html.='<option value="'.esc_attr($term->slug).'" '.selected($selected,$term->slug,false).'>'.esc_html($label).'</option>';
  }
  return $html;
 }
 static function admin_author_linker($uid){
  if(!current_user_can('manage_options'))return '';
  $current=self::property_author($uid);$ids=[];
  $posts=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'posts_per_page'=>500,'fields'=>'ids','suppress_filters'=>true]);
  foreach($posts as $id)$ids[(int)get_post_field('post_author',$id)]=true;
  $ids[$uid]=true;
  $users=[];
  foreach(array_keys($ids) as $author){$u=get_userdata($author);if($u)$users[]=$u;}
  usort($users,function($a,$b){return strcasecmp($a->display_name,$b->display_name);});
  $out='<details class="nd-agent-admin-link"><summary>Quản trị viên: liên kết nguồn tin cho hồ sơ</summary><p>Nếu tin đang thuộc tài khoản đăng khác, chọn chính xác tài khoản sở hữu. Chỉ quản trị viên mới có thể liên kết; không tự ghép theo trùng tên.</p>';
  $out.='<form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="nd_link_broker_author"><input type="hidden" name="broker_uid" value="'.(int)$uid.'">'.wp_nonce_field('nd_link_broker_author_'.$uid,'nd_link_nonce',true,false);
  $out.='<label>Tài khoản sở hữu tin<select name="listing_author">';
  foreach($users as $u){$n=(int)count_user_posts($u->ID,'nd_property',true);$out.='<option value="'.(int)$u->ID.'" '.selected($current,$u->ID,false).'>'.esc_html($u->display_name.' ('.$u->user_login.', ID '.$u->ID.', '.$n.' tin công khai)').'</option>';}
  $out.='</select></label><button type="submit">Lưu liên kết</button></form></details>';
  return $out;
 }
 static function admin_broker_menu(){
  add_users_page('Liên kết tin môi giới','Liên kết tin môi giới','manage_options','nd-broker-link',[__CLASS__,'admin_broker_link_page']);
 }
 static function admin_broker_link_page(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);
  $brands=get_users(['meta_key'=>'_nd_brand_public','meta_value'=>'1','number'=>500,'orderby'=>'display_name','order'=>'ASC']);
  $authors=[];
  $raw=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','private'],'posts_per_page'=>-1,'fields'=>'ids','suppress_filters'=>true]);
  foreach($raw as $id){$uid=(int)get_post_field('post_author',$id);if(!$uid)continue;if(!isset($authors[$uid]))$authors[$uid]=['publish'=>0,'other'=>0];$key=get_post_status($id)==='publish'?'publish':'other';$authors[$uid][$key]++;}
  $self='users.php?page=nd-broker-link';
  echo '<div class="wrap"><h1>Liên kết hồ sơ môi giới với nguồn tin</h1>';
  echo '<p>Chỉ liên kết khi đã xác minh nguồn tin thuộc môi giới hoặc có sự cho phép. Không thay đổi tác giả hay chuyển quyền sở hữu của bài đăng.</p>';
  if(isset($_GET['linked']))echo '<div class="notice notice-success"><p>Đã lưu liên kết nguồn tin. Hãy mở hồ sơ môi giới để kiểm tra.</p></div>';
  if(!$brands){echo '<p>Chưa có môi giới bật công khai hồ sơ. Người dùng cần bật công khai tại <a href="'.esc_url(home_url('/ho-so-moi-gioi/')).'">Hồ sơ môi giới</a>.</p></div>';return;}
  foreach($brands as $broker){
   $uid=(int)$broker->ID;$name=(string)(get_user_meta($uid,'_nd_brand_name',true)?:$broker->display_name);
   $current=self::property_author($uid);
   echo '<div style="max-width:900px;background:#fff;border:1px solid #dce5eb;border-radius:12px;padding:18px;margin:15px 0">';
   echo '<h2 style="margin:0 0 8px">'.esc_html($name).' <small>(ID '.(int)$uid.')</small></h2>';
   echo '<p>Đăng nhập hồ sơ: <strong>'.esc_html($broker->user_login).'</strong> · Đang liên kết tài khoản ID <strong>'.(int)$current.'</strong> · <strong>'.(int)self::published_count($uid).'</strong> tin công khai</p>';
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
   echo '<input type="hidden" name="action" value="nd_link_broker_author"><input type="hidden" name="broker_uid" value="'.(int)$uid.'"><input type="hidden" name="nd_link_return" value="admin">'.wp_nonce_field('nd_link_broker_author_'.$uid,'nd_link_nonce',true,false);
   echo '<label><strong>Tài khoản sở hữu tin đăng</strong><br><select name="listing_author" style="min-width:300px;max-width:100%;margin-top:5px">';
   $candidates=$authors;$candidates[$uid]=$candidates[$uid]??['publish'=>0,'other'=>0];$candidates[$current]=$candidates[$current]??['publish'=>0,'other'=>0];
   foreach($candidates as $candidate_id=>$counts){$u=get_userdata($candidate_id);if(!$u)continue;
    $label=$u->user_login.' (ID '.$candidate_id.', '.$counts['publish'].' tin công khai, '.$counts['other'].' tin khác)';
    echo '<option value="'.(int)$candidate_id.'" '.selected($current,$candidate_id,false).'>'.esc_html($label).'</option>';
   }
   echo '</select></label> <button class="button button-primary" type="submit">Lưu liên kết</button></form>';
   echo '<p><a target="_blank" rel="noopener" href="'.esc_url(add_query_arg('agent',$uid,home_url('/moi-gioi/'))).'">Xem hồ sơ công khai</a></p></div>';
  }
  echo '<p><strong>Trường hợp không tìm thấy 5 tin:</strong> Vào Bất động sản → Tất cả bài viết, kiểm tra cột Tác giả và trạng thái Xuất bản của từng tin. Tin nháp, chờ duyệt và thùng rác không hiển thị ngoài hồ sơ.</p></div>';
 }
 static function link_broker_author(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);
  $uid=absint($_POST['broker_uid']??0);$author=absint($_POST['listing_author']??0);
  $nonce=isset($_POST['nd_link_nonce'])&&is_scalar($_POST['nd_link_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_link_nonce'])):'';
  if(!$uid || !wp_verify_nonce($nonce,'nd_link_broker_author_'.$uid)||!get_userdata($author)||!self::safe_public_brand($uid))wp_die('Liên kết không hợp lệ.',403);
  if($uid===$author)delete_user_meta($uid,'_nd_brand_listing_author');
  else update_user_meta($uid,'_nd_brand_listing_author',$author);
  if(isset($_POST['nd_link_return'])&&$_POST['nd_link_return']==='admin'){wp_safe_redirect(admin_url('users.php?page=nd-broker-link&linked=1'));exit;}
  wp_safe_redirect(add_query_arg(['agent'=>$uid,'linked'=>'1'],home_url('/moi-gioi/')));exit;
 }
 /** Số liệu hồ sơ: số tin bán/cho thuê và các phường/xã có tin (đếm theo tin đang đăng). */
 static function profile_stats($author){
  $key='ndbp_stats_'.$author.'_'.(int)get_user_meta($author,'_ndbp_bust',true);$c=get_transient($key);if(is_array($c))return $c;
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>$author,'posts_per_page'=>1000,'fields'=>'ids','no_found_rows'=>true]);
  $out=['sale'=>0,'rent'=>0,'tx'=>[],'areas'=>[]];
  if($ids){
   foreach(wp_get_object_terms($ids,'nd_transaction',['fields'=>'all_with_object_id']) as $t){if(!isset($out['tx'][$t->slug]))$out['tx'][$t->slug]=['name'=>$t->name,'n'=>0];$out['tx'][$t->slug]['n']++;if(in_array($t->slug,['cho-thue','can-thue'],true))$out['rent']++;else $out['sale']++;}
   $ar=[];foreach(wp_get_object_terms($ids,'nd_location',['fields'=>'all_with_object_id']) as $t){if(!$t->parent)continue;if(!isset($ar[$t->slug]))$ar[$t->slug]=['slug'=>$t->slug,'name'=>$t->name,'n'=>0];$ar[$t->slug]['n']++;}
   uasort($ar,function($a,$b){return $b['n']<=>$a['n'];});$out['areas']=array_values($ar);
   uasort($out['tx'],function($a,$b){return $b['n']<=>$a['n'];});
  }
  set_transient($key,$out,HOUR_IN_SECONDS);return $out;
 }
 static function profile_assets(){
  if(!self::requested_broker_id())return;
  $f=dirname(__DIR__).'/assets/redesign-ho-so-moi-gioi.css';
  wp_enqueue_style('ndbp-profile',plugins_url('assets/redesign-ho-so-moi-gioi.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)@filemtime($f));
 }
 static function profile($atts=[]){
  $atts=shortcode_atts(['id'=>0],$atts);
  $uid=absint($atts['id']);if(!$uid&&isset($_GET['agent'])&&is_scalar($_GET['agent']))$uid=absint($_GET['agent']);
  $u=self::safe_public_brand($uid);
  if(!$u)return '<section class="nd-agent-directory"><p>Hồ sơ này không công khai hoặc không tồn tại.</p><a href="'.esc_url(home_url('/moi-gioi/')).'">Xem danh sách môi giới</a></section>';
  $name=(string)(get_user_meta($uid,'_nd_brand_name',true)?:$u->display_name);
  $bio=(string)get_user_meta($uid,'_nd_brand_bio',true);
  $area=(string)get_user_meta($uid,'_nd_brand_area',true);
  $author=self::property_author($uid);
  $count=self::published_count($uid);
  $word=isset($_GET['broker_keyword'])&&is_scalar($_GET['broker_keyword'])?sanitize_text_field(wp_unslash($_GET['broker_keyword'])):'';
  $type=isset($_GET['broker_type'])&&is_scalar($_GET['broker_type'])?sanitize_title(wp_unslash($_GET['broker_type'])):'';
  $transaction=isset($_GET['broker_tx'])&&is_scalar($_GET['broker_tx'])?sanitize_title(wp_unslash($_GET['broker_tx'])):'';
  $region=isset($_GET['broker_region'])&&is_scalar($_GET['broker_region'])?sanitize_title(wp_unslash($_GET['broker_region'])):'';
  $min=isset($_GET['broker_min'])&&is_scalar($_GET['broker_min'])?trim((string)wp_unslash($_GET['broker_min'])):'';
  $max=isset($_GET['broker_max'])&&is_scalar($_GET['broker_max'])?trim((string)wp_unslash($_GET['broker_max'])):'';
  $sort=isset($_GET['broker_sort'])&&in_array($_GET['broker_sort'],['newest','price_low','price_high'],true)?$_GET['broker_sort']:'newest';
  $page=max(1,absint($_GET['broker_page']??1));
  $tax=[];
  foreach(['nd_type'=>$type,'nd_transaction'=>$transaction,'nd_location'=>$region] as $key=>$slug){if($slug && term_exists($slug,$key))$tax[]=['taxonomy'=>$key,'field'=>'slug','terms'=>$slug,'include_children'=>true];}
  $args=['post_type'=>'nd_property','post_status'=>'publish','author'=>$author,'posts_per_page'=>9,'paged'=>$page,'orderby'=>'date','order'=>'DESC'];
  if($word!=='')$args['s']=$word;
  if($tax)$args['tax_query']=$tax;
  $meta=[];
  // Price fields are in billion VND. Do not guess or parse ambiguous strings.
  foreach([[$min,'>='],[$max,'<=']] as $v){if($v[0]!=='' && is_numeric($v[0]) && (float)$v[0]>=0 && (float)$v[0]<=100000)$meta[]=['key'=>'_nd_price','value'=>(float)$v[0]*1000000000,'type'=>'NUMERIC','compare'=>$v[1]];}
  if($meta)$args['meta_query']=$meta;
  if($sort!=='newest'){$args['meta_key']='_nd_price';$args['orderby']='meta_value_num';$args['order']=$sort==='price_low'?'ASC':'DESC';}
  $q=new WP_Query($args);
  $profile_url=add_query_arg('agent',$uid,home_url('/moi-gioi/'));
  $has_filter=($word!==''||$type!==''||$transaction!==''||$region!==''||$min!==''||$max!==''||$sort!=='newest');
  $phone=self::public_contact($uid);
  ob_start();
  /* redesign-ho-so-moi-gioi (3.14): ảnh bìa + ảnh đại diện chữ viết tắt, số liệu, nút liên hệ rõ ràng, khu vực hoạt động, bộ lọc gọn. */
  $stats=self::profile_stats($author);
  $digits=$phone?preg_replace('/[^0-9+]/','',$phone):'';$tel_ok=$digits&&preg_match('/^\+?[0-9]{9,15}$/',$digits);
  $zalo='';if($tel_ok&&get_user_meta($uid,'_nd_brand_zalo_public',true)==='1'){$z=preg_replace('/[^0-9]/','',$digits);if(strpos($z,'84')===0)$z='0'.substr($z,2);if(preg_match('/^0[0-9]{9,10}$/',$z))$zalo=$z;}
  $words=preg_split('/\s+/u',trim($name),-1,PREG_SPLIT_NO_EMPTY);$ini=mb_strtoupper(mb_substr($words[0]??'M',0,1).(count($words)>1?mb_substr(end($words),0,1):''),'UTF-8');
  $av=get_avatar_url($uid,['size'=>192,'default'=>'404']);
  $badge='';if(class_exists('NDVN_Broker_Growth')){if(NDVN_Broker_Growth::founder($author)==='confirmed'||NDVN_Broker_Growth::founder($uid)==='confirmed')$badge='<span class="ndbp-badge is-founder">★ Thành viên sáng lập</span>';elseif(NDVN_Broker_Growth::badge_active($author)||NDVN_Broker_Growth::badge_active($uid))$badge='<span class="ndbp-badge">✓ Môi giới xác thực</span>';}
  $since=($ud=get_userdata($author))?(int)mysql2date('Y',$ud->user_registered):0;
  echo '<section class="nd-agent-directory nd-agent-public-profile ndbp" id="nd-broker-profile">';
  echo '<nav class="ndbp-crumb" aria-label="Đường dẫn"><a href="'.esc_url(home_url('/moi-gioi/')).'">Môi giới</a><span aria-hidden="true">›</span><span>'.esc_html($name).'</span></nav>';
  echo '<header class="ndbp-hero"><div class="ndbp-cover" aria-hidden="true"></div><div class="ndbp-main">';
  echo '<div class="ndbp-avatar" aria-hidden="true"><span>'.esc_html($ini).'</span>'.($av?'<img src="'.esc_url($av).'" alt="" width="96" height="96" onerror="this.remove()">':'').'</div>';
  echo '<div class="ndbp-id"><h1>'.esc_html($name).'</h1>'.$badge.'<p class="ndbp-meta"><span>📍 '.esc_html($area?:'Chưa cập nhật khu vực').'</span>'.($since?'<span>Tham gia '.$since.'</span>':'').'</p></div>';
  echo '<div class="ndbp-actions">';
  if($tel_ok)echo '<a class="ndbp-call" href="tel:'.esc_attr($digits).'"><span aria-hidden="true">📞</span> '.esc_html($phone).'</a>';
  if($zalo)echo '<a class="ndbp-zalo" href="'.esc_url('https://zalo.me/'.$zalo).'" target="_blank" rel="noopener noreferrer">Zalo</a>';
  echo '<button type="button" class="ndbp-share" data-ndbp-share aria-label="Chia sẻ hồ sơ"><span aria-hidden="true">↗</span> Chia sẻ</button>';
  if(get_current_user_id()===$uid)echo '<a class="ndbp-edit" href="'.esc_url(home_url('/ho-so-moi-gioi/')).'">✎ Sửa hồ sơ</a>';
  echo '</div></div>';
  if(!$tel_ok)echo '<p class="ndbp-nocontact">Môi giới chưa công khai số điện thoại – xem các tin bên dưới để liên hệ theo từng tin.</p>';
  echo '<ul class="ndbp-stats"><li><b>'.(int)$count.'</b><span>Tin đăng</span></li><li><b>'.(int)$stats['sale'].'</b><span>Tin bán</span></li><li><b>'.(int)$stats['rent'].'</b><span>Cho thuê</span></li><li><b>'.(int)count($stats['areas']).'</b><span>Khu vực</span></li></ul>';
  echo '</header>';
  if($bio){
   $short=mb_strlen($bio,'UTF-8')>260;
   echo '<section class="ndbp-card ndbp-about"><h2>Giới thiệu</h2><p>'.nl2br(esc_html($short?mb_substr($bio,0,240,'UTF-8').'…':$bio)).'</p>'.($short?'<details><summary>Đọc thêm</summary><p>'.nl2br(esc_html($bio)).'</p></details>':'').'</section>';
  }
  if($stats['areas']){
   echo '<section class="ndbp-card ndbp-areas"><h2>Khu vực hoạt động</h2><div class="ndbp-chips">';
   foreach(array_slice($stats['areas'],0,8) as $a)echo '<a href="'.esc_url(add_query_arg(['agent'=>$uid,'broker_region'=>$a['slug']],home_url('/moi-gioi/'))).'#nd-broker-listings"'.($region===$a['slug']?' class="is-on"':'').'>'.esc_html($a['name']).' <small>'.(int)$a['n'].'</small></a>';
   echo '</div></section>';
  }
  if(isset($_GET['linked'])&&current_user_can('manage_options'))echo '<p class="nd-alert">Đã cập nhật tài khoản nguồn tin cho môi giới.</p>';
  echo self::admin_author_linker($uid);
  echo '<section class="nd-broker-listing-section ndbp-list" id="nd-broker-listings">';
  echo '<div class="ndbp-list-head"><h2>Bất động sản đang giới thiệu</h2><span>'.(int)$q->found_posts.' tin'.($has_filter?' phù hợp':'').'</span></div>';
  $base=['agent'=>$uid];
  echo '<nav class="ndbp-tabs" aria-label="Lọc theo nhu cầu"><a href="'.esc_url(add_query_arg($base,home_url('/moi-gioi/'))).'#nd-broker-listings"'.($transaction===''?' class="is-on"':'').'>Tất cả <small>'.(int)$count.'</small></a>';
  foreach($stats['tx'] as $slug=>$t)echo '<a href="'.esc_url(add_query_arg($base+['broker_tx'=>$slug],home_url('/moi-gioi/'))).'#nd-broker-listings"'.($transaction===$slug?' class="is-on"':'').'>'.esc_html($t['name']).' <small>'.(int)$t['n'].'</small></a>';
  echo '</nav>';
  $adv=($type!==''||$region!==''||$min!==''||$max!=='');
  echo '<form class="ndbp-filter" method="get" action="'.esc_url(home_url('/moi-gioi/')).'" role="search"><input type="hidden" name="agent" value="'.(int)$uid.'">'.($transaction!==''?'<input type="hidden" name="broker_tx" value="'.esc_attr($transaction).'">':'');
  echo '<div class="ndbp-filter-row"><label class="ndbp-q"><span class="screen-reader-text">Tìm trong tin của môi giới</span><input type="search" name="broker_keyword" value="'.esc_attr($word).'" placeholder="Tìm đường, dự án, từ khóa…"></label>';
  echo '<label class="ndbp-sort"><span class="screen-reader-text">Sắp xếp</span><select name="broker_sort" onchange="this.form.submit()"><option value="newest">Mới nhất</option><option value="price_low" '.selected($sort,'price_low',false).'>Giá thấp trước</option><option value="price_high" '.selected($sort,'price_high',false).'>Giá cao trước</option></select></label>';
  echo '<button type="submit">Tìm</button></div>';
  echo '<details class="ndbp-more"'.($adv?' open':'').'><summary>Lọc thêm: loại, khu vực, giá</summary><div class="ndbp-more-grid">';
  echo '<label><span>Loại bất động sản</span><select name="broker_type"><option value="">Tất cả loại</option>'.self::filter_term_options('nd_type',$type).'</select></label>';
  echo '<label><span>Khu vực</span><select name="broker_region"><option value="">Tất cả khu vực</option>'.self::filter_term_options('nd_location',$region).'</select></label>';
  echo '<label><span>Giá từ (tỷ)</span><input type="number" step="0.1" min="0" name="broker_min" value="'.esc_attr($min).'" placeholder="2"></label>';
  echo '<label><span>Giá đến (tỷ)</span><input type="number" step="0.1" min="0" name="broker_max" value="'.esc_attr($max).'" placeholder="5"></label>';
  echo '</div></details>'.($has_filter?'<a class="ndbp-clear" href="'.esc_url($profile_url).'#nd-broker-listings">✕ Xóa bộ lọc</a>':'').'</form>';
  echo '<div class="nd-agent-profile-listings nd-broker-property-list">';
  if(!$q->have_posts()){
   echo '<div class="nd-agent-directory-empty nd-broker-empty"><strong>Chưa có tin phù hợp</strong><p>'.($count===0?'Hiện chưa có bất động sản công khai trong hồ sơ này.':'Hãy thử bỏ một số tiêu chí hoặc xem tất cả tin đăng.').'</p><a href="'.esc_url($profile_url).'">Xem tất cả tin</a></div>';
  }
  while($q->have_posts()){$q->the_post();if(function_exists('nd_card'))nd_card();else echo '<article><h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3></article>';}
  wp_reset_postdata();echo '</div>';
  if($q->max_num_pages>1){echo '<nav class="nd-pagination nd-broker-pagination" aria-label="Phân trang nhà đất">';for($i=1;$i<=min(50,$q->max_num_pages);$i++)echo '<a class="page-numbers'.($i===$page?' current':'').'" href="'.esc_url(add_query_arg('broker_page',$i)).'#nd-broker-listings">'.(int)$i.'</a> ';echo '</nav>';}
  echo '<p class="ndbp-note">NHADATVN.VN không xác nhận tính pháp lý của bất động sản chỉ dựa trên hồ sơ môi giới. Hãy kiểm tra giấy tờ trước khi giao dịch.</p></section></section>';
  echo '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-ndbp-share]");if(!b)return;var u=location.href.split("#")[0];if(navigator.share){navigator.share({title:document.title,url:u}).catch(function(){});}else if(navigator.clipboard){navigator.clipboard.writeText(u).then(function(){b.textContent="✓ Đã chép link";});}});</script>';
  return ob_get_clean();
 }

 static function directory(){
  $agent=isset($_GET['agent'])&&is_scalar($_GET['agent'])?absint($_GET['agent']):0;
  if($agent)return self::profile(['id'=>$agent]);
  $needle=isset($_GET['broker_q'])&&is_scalar($_GET['broker_q'])?sanitize_text_field(wp_unslash($_GET['broker_q'])):'';
  $users=get_users(['meta_key'=>'_nd_brand_public','meta_value'=>'1','number'=>200,'orderby'=>'registered','order'=>'DESC']);
  $cards=[];
  foreach($users as $user){
   $uid=(int)$user->ID;
   if(!self::safe_public_brand($uid))continue;
   $name=(string)(get_user_meta($uid,'_nd_brand_name',true)?:$user->display_name);
   $area=(string)get_user_meta($uid,'_nd_brand_area',true);
   $bio=(string)get_user_meta($uid,'_nd_brand_bio',true);
   if($needle!=='' && stripos(remove_accents($name.' '.$area.' '.$bio),remove_accents($needle))===false)continue;
   $count=self::published_count($uid);
   $cards[]=['uid'=>$uid,'name'=>$name,'area'=>$area,'bio'=>$bio,'count'=>$count];
  }
  ob_start();echo '<section class="nd-agent-directory"><div class="nd-agent-directory-heading"><h1>Danh sách môi giới</h1><p>Khám phá hồ sơ môi giới đã đồng ý công khai trên NHADATVN.VN.</p></div>';
  echo '<form class="nd-agent-directory-search" action="'.esc_url(home_url('/moi-gioi/')).'" method="get"><label for="nd-broker-q">Tìm môi giới theo tên hoặc khu vực</label><div><input id="nd-broker-q" type="search" name="broker_q" value="'.esc_attr($needle).'" placeholder="Tên môi giới, tỉnh thành, khu vực..."><button type="submit">Tìm kiếm</button></div></form>';
  if(!$cards)echo '<div class="nd-agent-directory-empty"><strong>Chưa có môi giới phù hợp.</strong><p>Hồ sơ chỉ hiện khi môi giới bật quyền công khai.</p>'.(is_user_logged_in()?'<a href="'.esc_url(home_url('/ho-so-moi-gioi/')).'">Tạo hồ sơ môi giới của tôi</a>':'').'</div>';
  else{echo '<div class="nd-agent-directory-grid">';foreach($cards as $item){
   echo '<article class="nd-agent-person"><div class="nd-agent-person-top"><span class="nd-agent-avatar">'.esc_html(mb_substr($item['name'],0,1)).'</span><div><h2>'.esc_html($item['name']).'</h2><p>'.esc_html($item['area']?:'Khu vực đang cập nhật').'</p></div></div>';
   if($item['bio'])echo '<p class="nd-agent-person-bio">'.esc_html(wp_trim_words($item['bio'],22)).'</p>';
   echo '<div class="nd-agent-person-bottom"><span>'.(int)$item['count'].' tin công khai</span><a href="'.esc_url(add_query_arg('agent',$item['uid'],home_url('/moi-gioi/'))).'">Xem hồ sơ</a></div></article>';
  }echo '</div>';}
  echo '</section>';return ob_get_clean();
 }
 static function editor(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập để chỉnh sửa hồ sơ.</p>';
  $uid=get_current_user_id();$message=isset($_GET['nd_brand_notice'])&&is_scalar($_GET['nd_brand_notice'])?sanitize_key(wp_unslash($_GET['nd_brand_notice'])):'';
  /* redesign-moi-gioi: bỏ lớp container lồng (đệm đôi), H1 ngắn khớp menu. */
  ob_start();echo '<section class="nd-brand-editor"><h1>Hồ sơ môi giới</h1><p>Hồ sơ chỉ công khai khi bạn chủ động bật. Không nhập thông tin giấy tờ tùy thân hoặc dữ liệu nhạy cảm vào phần giới thiệu công khai.</p>';
  if($message==='saved')echo '<p role="status" class="nd-alert">Đã lưu hồ sơ.</p>';
  echo '<form class="nd-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_save_agent_brand">';
  wp_nonce_field('nd_save_agent_brand_'.$uid,'nd_brand_nonce');
  foreach(['name'=>['Tên thương hiệu','text',90],'area'=>['Khu vực hoạt động','text',120],'bio'=>['Giới thiệu','textarea',1200]] as $k=>$cfg){$v=get_user_meta($uid,'_nd_brand_'.$k,true);echo '<label>'.esc_html($cfg[0]);if($cfg[1]==='textarea')echo '<textarea name="nd_brand_'.esc_attr($k).'" maxlength="'.(int)$cfg[2].'" rows="5">'.esc_textarea($v).'</textarea>';else echo '<input name="nd_brand_'.esc_attr($k).'" maxlength="'.(int)$cfg[2].'" value="'.esc_attr($v).'">';echo '</label>';}
  $saved_phone=(string)get_user_meta($uid,'_nd_brand_phone',true);
  echo '<label>Số điện thoại liên hệ công khai (không phải số chủ nhà)<input name="nd_brand_phone" type="tel" maxlength="16" value="'.esc_attr($saved_phone).'" placeholder="Ví dụ: 09xxxxxxxx"></label>';
  echo '<label class="nd-consent"><input type="checkbox" name="nd_brand_contact_public" value="1" '.checked(get_user_meta($uid,'_nd_brand_contact_public',true),'1',false).'> Tôi đồng ý công khai số điện thoại trên hồ sơ môi giới.</label>';
  echo '<label class="nd-consent"><input type="checkbox" name="nd_brand_zalo_public" value="1" '.checked(get_user_meta($uid,'_nd_brand_zalo_public',true),'1',false).'> Tôi xác nhận số trên có Zalo và đồng ý hiển thị nút nhắn Zalo.</label>';
  echo '<label class="nd-consent"><input type="checkbox" name="nd_brand_public" value="1" '.checked(get_user_meta($uid,'_nd_brand_public',true),'1',false).'> Tôi đồng ý công khai tên thương hiệu, khu vực, giới thiệu và các tin đã duyệt trên trang môi giới.</label><button type="submit">Lưu hồ sơ</button></form>';
  echo '<p class="nd-brand-nav">Đường dẫn công khai: <a href="'.esc_url(add_query_arg('agent',$uid,home_url('/moi-gioi/'))).'">'.esc_html(add_query_arg('agent',$uid,home_url('/moi-gioi/'))).'</a></p></section>';return ob_get_clean();
 }
 static function save_brand(){
  $uid=get_current_user_id();$nonce=isset($_POST['nd_brand_nonce'])&&is_scalar($_POST['nd_brand_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_brand_nonce'])):'';
  if(!$uid||!wp_verify_nonce($nonce,'nd_save_agent_brand_'.$uid))wp_die('Không hợp lệ.',403);
  foreach(['name'=>90,'area'=>120,'bio'=>1200] as $key=>$max){$raw=isset($_POST['nd_brand_'.$key])&&is_scalar($_POST['nd_brand_'.$key])?wp_unslash($_POST['nd_brand_'.$key]):'';$val=$key==='bio'?sanitize_textarea_field($raw):sanitize_text_field($raw);update_user_meta($uid,'_nd_brand_'.$key,mb_substr($val,0,$max));}
  $phone=isset($_POST['nd_brand_phone'])&&is_scalar($_POST['nd_brand_phone'])?sanitize_text_field(wp_unslash($_POST['nd_brand_phone'])):'';
  $phone=preg_replace('/[^0-9+]/','',$phone);
  if($phone!==''&&!preg_match('/^\+?[0-9]{9,15}$/',$phone))wp_die('Số điện thoại phải gồm 9–15 chữ số.',400);
  update_user_meta($uid,'_nd_brand_phone',$phone);
  update_user_meta($uid,'_nd_brand_contact_public',($phone!==''&&!empty($_POST['nd_brand_contact_public']))?'1':'0');
  update_user_meta($uid,'_nd_brand_zalo_public',($phone!==''&&!empty($_POST['nd_brand_zalo_public']))?'1':'0');
  update_user_meta($uid,'_nd_brand_public',!empty($_POST['nd_brand_public'])?'1':'0');
  wp_safe_redirect(add_query_arg('nd_brand_notice','saved',home_url('/ho-so-moi-gioi/')));exit;
 }
 static function brand_route(){
  $id=absint(get_query_var('nd_agent_id'));if(!$id)return;
  if(!self::safe_public_brand($id)){status_header(404);nocache_headers();get_header();echo '<div class="nd-container nd-section"><h1>Không tìm thấy hồ sơ môi giới</h1></div>';get_footer();exit;}
  status_header(200);nocache_headers();get_header();echo '<div class="nd-container nd-section nd-page nd-broker-route">'.self::profile(['id'=>$id]).'</div>';get_footer();exit;
 }
 static function project_box(){add_meta_box('nd_project_details','Thông tin giới thiệu dự án (quản trị viên kiểm duyệt)',[__CLASS__,'project_fields'],self::PROJECT,'normal','high');}
 static function fields(){return ['developer'=>'Chủ đầu tư (tên công bố)','location'=>'Vị trí / khu vực','status'=>'Tiến độ / trạng thái công bố','scale'=>'Quy mô tham khảo','price'=>'Khoảng giá tham khảo','source'=>'Nguồn thông tin dự án (URL)'];}
 static function project_fields($post){wp_nonce_field('nd_project_save_'.$post->ID,'nd_project_nonce');foreach(self::fields() as $k=>$label){$value=get_post_meta($post->ID,'_nd_project_'.$k,true);echo '<p><label>'.esc_html($label).'<br><input style="width:100%;max-width:650px" maxlength="300" name="nd_project_'.esc_attr($k).'" value="'.esc_attr($value).'"></label></p>';}echo '<p><strong>Lưu ý:</strong> không công bố thông tin giá, tiến độ hoặc pháp lý khi chưa có nguồn xác minh và quyền sử dụng dữ liệu.</p>';}
 static function save_project($id,$post){if(!current_user_can('edit_others_posts')||defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE)return;$nonce=isset($_POST['nd_project_nonce'])&&is_scalar($_POST['nd_project_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_project_nonce'])):'';if(!wp_verify_nonce($nonce,'nd_project_save_'.$id))return;
  foreach(self::fields() as $key=>$label){if(!isset($_POST['nd_project_'.$key])||!is_scalar($_POST['nd_project_'.$key]))continue;$value=wp_unslash($_POST['nd_project_'.$key]);$value=$key==='source'?esc_url_raw($value):sanitize_text_field($value);update_post_meta($id,'_nd_project_'.$key,mb_substr($value,0,300));}
 }
 static function catalog($atts=[]){$atts=shortcode_atts(['limit'=>9],$atts);$q=new WP_Query(['post_type'=>self::PROJECT,'post_status'=>'publish','posts_per_page'=>min(30,max(1,absint($atts['limit'])))]);ob_start();echo '<section class="nd-container nd-section"><h2>Dự án bất động sản</h2><p>Thông tin được đăng tải để tham khảo. Vui lòng đối chiếu thông tin công bố chính thức trước khi giao dịch.</p><div class="nd-project-grid">';if(!$q->have_posts())echo '<p>Chưa có dự án được duyệt.</p>';while($q->have_posts()){$q->the_post();$id=get_the_ID();echo '<article class="nd-project-card">';if(has_post_thumbnail())echo '<a href="'.esc_url(get_permalink()).'">'.get_the_post_thumbnail($id,'medium').'</a>';echo '<h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3><p>'.esc_html(get_post_meta($id,'_nd_project_location',true)).'</p><p>'.esc_html(get_post_meta($id,'_nd_project_price',true)).'</p><a href="'.esc_url(get_permalink()).'">Xem dự án →</a></article>';}wp_reset_postdata();echo '</div></section>';return ob_get_clean();}
 static function requested_broker_id(){
  $route=absint(get_query_var('nd_agent_id'));
  if($route)return $route;
  return is_page('moi-gioi') && isset($_GET['agent']) && is_scalar($_GET['agent']) ? absint($_GET['agent']) : 0;
 }
 static function profile_title_parts($parts){
  $uid=self::requested_broker_id();
  if(!$uid)return $parts;
  $u=self::safe_public_brand($uid);if(!$u)return $parts;
  $name=(string)(get_user_meta($uid,'_nd_brand_name',true)?:$u->display_name);
  $parts['title']='Môi giới '. $name;
  return $parts;
 }
 static function seo(){
  $broker_id=self::requested_broker_id();
  if($broker_id){
   $uid=$broker_id;$u=self::safe_public_brand($uid);if(!$u)return;
   $name=get_user_meta($uid,'_nd_brand_name',true)?:$u->display_name;$bio=get_user_meta($uid,'_nd_brand_bio',true);
   echo '<meta name="description" content="'.esc_attr(wp_trim_words($bio?:'Xem các bất động sản đang công khai của '.$name,34,'…')).'">' ."\n";
   echo '<link rel="canonical" href="'.esc_url(add_query_arg('agent',$uid,home_url('/moi-gioi/'))).'">' ."\n";
   self::jsonld(['@context'=>'https://schema.org','@type'=>'RealEstateAgent','name'=>$name,'url'=>add_query_arg('agent',$uid,home_url('/moi-gioi/')),'description'=>$bio]);return;
  }
  if(!is_singular(['nd_property',self::PROJECT]))return;
  $id=get_queried_object_id();if(get_post_status($id)!=='publish')return;
  $title=get_the_title($id);$desc=wp_trim_words(wp_strip_all_tags(get_the_excerpt($id)?:get_post_field('post_content',$id)),32,'…');
  // Avoid competing with dedicated SEO plugins for title/description/canonical.
  if(!defined('WPSEO_VERSION')&&!defined('RANK_MATH_VERSION')&&!defined('AIOSEO_VERSION')){
   echo '<meta name="description" content="'.esc_attr($desc).'">' ."\n";
  }
  $data=['@context'=>'https://schema.org','@type'=>'WebPage','name'=>$title,'url'=>get_permalink($id),'description'=>$desc];
  if(get_post_type($id)==='nd_property'){
   $price=(float)get_post_meta($id,'_nd_price',true);
   if($price>0)$data['mainEntity']=['@type'=>'Offer','price'=>$price,'priceCurrency'=>'VND','url'=>get_permalink($id)];
  }
  self::jsonld($data);
 }
 static function jsonld($data){echo '<script type="application/ld+json">'.wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT).'</script>' ."\n";}
}
NhaDep_AI_Brand_Projects::boot();
