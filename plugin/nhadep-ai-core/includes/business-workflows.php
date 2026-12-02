<?php
/** NHADATVN 3.5.7: moderated project submissions and account-based service partnerships.
 * No automatic payment confirmation, no automatic claim of legal verification.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Business_Workflows {
 const SERVICE='nd_service_offer';
 const ORDER='nd_service_ad_order';
 const PROJECT='nd_project';
 const REQUEST='nd_partner_request';
 const PROJECT_FIELDS=[
  'developer'=>'Chủ đầu tư / đơn vị phát triển', 'location'=>'Địa chỉ đầy đủ',
  'province'=>'Tỉnh / thành phố', 'ward'=>'Phường / xã',
  'project_type'=>'Loại dự án', 'status'=>'Giai đoạn triển khai',
  'scale'=>'Quy mô / số block', 'land_area'=>'Tổng diện tích đất (m²)',
  'units'=>'Số sản phẩm / căn', 'price'=>'Giá công bố tham khảo',
  'delivery'=>'Dự kiến bàn giao', 'ownership'=>'Hình thức sở hữu / thời hạn',
  'amenities'=>'Tiện ích chính', 'legal'=>'Thông tin pháp lý được công bố',
  'legal_source'=>'Nguồn công bố pháp lý (URL)',
  'source'=>'Nguồn thông tin / trang chính thức (URL)',
  'phone'=>'Điện thoại tư vấn được phép công khai',
 ];
 static function boot(){
  add_action('init',[__CLASS__,'register'],20);
  add_action('init',[__CLASS__,'maybe_flush_rewrite'],30);
  add_shortcode('nd_project_submit',[__CLASS__,'project_editor']);
  add_shortcode('nd_my_projects',[__CLASS__,'my_projects']);
  add_shortcode('nd_service_partner_apply',[__CLASS__,'partner_form']);
  add_shortcode('nd_partner_inquiry',[__CLASS__,'partner_form']);
  add_shortcode('nd_service_dashboard',[__CLASS__,'partner_dashboard']);
  add_shortcode('nd_service_editor',[__CLASS__,'service_editor']);
  add_shortcode('nd_partner_services',[__CLASS__,'service_catalog']);
  add_shortcode('nd_service_ad_request',[__CLASS__,'ad_form']);
  add_shortcode('nd_project_catalog',[__CLASS__,'project_catalog']);
  add_action('admin_post_ndvn_save_project',[__CLASS__,'save_project']);
  add_action('admin_post_ndvn_apply_partner',[__CLASS__,'apply_partner']);
  add_action('admin_post_ndvn_save_service',[__CLASS__,'save_service']);
  add_action('admin_post_ndvn_request_ad',[__CLASS__,'request_ad']);
  add_action('admin_post_ndvn_report_ad_transfer',[__CLASS__,'report_ad_transfer']);
  add_action('admin_post_ndvn_business_review',[__CLASS__,'admin_review']);
  add_action('admin_menu',[__CLASS__,'admin_menu']);
 }
 static function register(){
  if(taxonomy_exists('nd_location'))register_taxonomy_for_object_type('nd_location',self::PROJECT);
  register_post_type(self::SERVICE,[
   'labels'=>['name'=>'Dịch vụ đối tác','singular_name'=>'Dịch vụ','edit_item'=>'Duyệt / sửa dịch vụ'],
   'public'=>true,'show_ui'=>true,'show_in_rest'=>false,'has_archive'=>false,
   'rewrite'=>['slug'=>'dich-vu'], 'supports'=>['title','editor','thumbnail','excerpt','author'],
   'menu_icon'=>'dashicons-hammer',
   'capabilities'=>['create_posts'=>'manage_options','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','read_private_posts'=>'manage_options','delete_posts'=>'manage_options','delete_others_posts'=>'manage_options','edit_published_posts'=>'manage_options','delete_published_posts'=>'manage_options'],
   'map_meta_cap'=>true
  ]);
  register_post_type(self::ORDER,[
   'labels'=>['name'=>'Đơn quảng cáo đối tác','singular_name'=>'Đơn quảng cáo'],
   'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>['title'],
   'menu_icon'=>'dashicons-megaphone',
   'capabilities'=>['create_posts'=>'do_not_allow','edit_posts'=>'manage_options','edit_others_posts'=>'manage_options','publish_posts'=>'manage_options','read_private_posts'=>'manage_options','delete_posts'=>'manage_options','delete_others_posts'=>'manage_options','edit_published_posts'=>'manage_options','delete_published_posts'=>'manage_options'],
   'map_meta_cap'=>true
  ]);
 }
 static function maybe_flush_rewrite(){
  if(!is_admin()||!current_user_can('manage_options')||get_option('ndvn_business_rewrite_version')==='3.5.7')return;
  flush_rewrite_rules(false);update_option('ndvn_business_rewrite_version','3.5.7',false);
 }
 static function url($slug){return home_url('/'.trim($slug,'/').'/');}
 static function login_link($return){return add_query_arg('nd_return',$return,self::url('dang-nhap'));}
 static function auth_message($slug){return '<div class="nd-business-empty"><h3>Cần đăng nhập tài khoản</h3><p>Để quản lý hồ sơ, dự án, dịch vụ và đơn quảng cáo, anh/chị cần dùng tài khoản NHADATVN.VN.</p><a class="nd-btn" href="'.esc_url(self::login_link(self::url($slug))).'">Đăng nhập</a> <a href="'.esc_url(add_query_arg('nd_return',self::url($slug),self::url('dang-ky'))).'">Đăng ký tài khoản</a></div>';}
 static function notice(){
  $v=isset($_GET['ndb_result']) && is_scalar($_GET['ndb_result'])?sanitize_key(wp_unslash($_GET['ndb_result'])):'';
  $map=['sent'=>'Đã ghi nhận hồ sơ. Đang chờ quản trị viên duyệt.','saved'=>'Đã lưu và gửi kiểm duyệt.','ad'=>'Yêu cầu quảng cáo đã ghi nhận. Chưa kích hoạt và chưa ghi nhận thanh toán.','invalid'=>'Thông tin chưa hợp lệ hoặc đã gửi quá nhanh.','denied'=>'Chưa đủ quyền thực hiện.'];
  return isset($map[$v])?'<div class="nd-alert" role="status">'.esc_html($map[$v]).'</div>':'';
 }
 static function redirect($slug,$message){wp_safe_redirect(add_query_arg('ndb_result',$message,self::url($slug)));exit;}
 static function raw($key,$max=300){return isset($_POST[$key])&&is_scalar($_POST[$key])?mb_substr(sanitize_text_field(wp_unslash($_POST[$key])),0,$max):'';}
 static function url_field($key){$url=isset($_POST[$key])&&is_scalar($_POST[$key])?esc_url_raw(wp_unslash($_POST[$key])):'';return $url && in_array(strtolower((string)wp_parse_url($url,PHP_URL_SCHEME)),['http','https'],true)?$url:'';}
 static function verified_nonce($action){return isset($_POST['_ndb_nonce'])&&is_scalar($_POST['_ndb_nonce'])&&wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_ndb_nonce'])),$action);}
 static function user_can_project(){if(!is_user_logged_in())return false;$p=(string)get_user_meta(get_current_user_id(),'nd_profile_type',true);return in_array($p,['agent','developer'],true)||current_user_can('manage_options');}
 static function approved_partner(){return is_user_logged_in()&&get_user_meta(get_current_user_id(),'_nd_service_partner_status',true)==='approved';}
 static function img_upload($field,$post_id){
  if(empty($_FILES[$field]['name']))return 0;
  $file=$_FILES[$field];if(!is_array($file)||!isset($file['error'])||(int)$file['error']!==UPLOAD_ERR_OK||!isset($file['size'])||(int)$file['size']>5*1024*1024)return 0;
  $allowed=['image/jpeg','image/png','image/webp'];
  $test=wp_check_filetype_and_ext($file['tmp_name'],$file['name']);
  if(!in_array($test['type']??'',$allowed,true))return 0;
  require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';require_once ABSPATH.'wp-admin/includes/image.php';
  $attachment=media_handle_upload($field,$post_id,[],['test_form'=>false]);
  return is_wp_error($attachment)?0:absint($attachment);
 }
 static function project_editor(){
  if(!is_user_logged_in())return self::auth_message('dang-du-an');
  if(!self::user_can_project())return '<div class="nd-business-empty">Để đăng dự án, hãy chọn mục đích tài khoản “Môi giới” hoặc “Đại diện dự án” trong phần Cài đặt tài khoản. Tất cả dự án đều chờ duyệt.</div>';
  $id=isset($_GET['ndp_edit'])?absint($_GET['ndp_edit']):0;$p=$id?get_post($id):null;
  if($id&&(!$p||$p->post_type!==self::PROJECT||((int)$p->post_author!==get_current_user_id()&&!current_user_can('manage_options'))))return '<div class="nd-alert">Không có quyền sửa dự án này.</div>';
  ob_start(); ?>
  <section class="nd-business-workspace"><div class="nd-business-heading"><div><h1><?php echo $id?'Chỉnh sửa dự án':'Đăng dự án bất động sản'; ?></h1><p>Cung cấp thông tin có nguồn kiểm chứng. Dự án chỉ được công khai sau khi Admin duyệt.</p></div><a class="nd-btn nd-btn-outline" href="<?php echo esc_url(self::url('du-an-cua-toi')); ?>">Dự án của tôi</a></div><?php echo self::notice(); ?>
  <form class="nd-business-form" enctype="multipart/form-data" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
   <input type="hidden" name="action" value="ndvn_save_project"><input type="hidden" name="ndp_id" value="<?php echo (int)$id; ?>"><?php wp_nonce_field('ndvn_save_project_'.$id,'_ndb_nonce'); ?>
   <fieldset><legend>01 · Tổng quan dự án</legend><div class="nd-business-form-grid">
   <label class="nd-wide">Tên dự án *<input required minlength="6" maxlength="180" name="ndp_title" value="<?php echo esc_attr($p?$p->post_title:''); ?>"></label>
   <label>Vai trò giới thiệu *<select name="ndp_role" required><option value="broker" <?php selected(get_post_meta($id,'_nd_project_role',true),'broker'); ?>>Môi giới / đơn vị phân phối</option><option value="developer" <?php selected(get_post_meta($id,'_nd_project_role',true),'developer'); ?>>Chủ đầu tư / đại diện được ủy quyền</option></select></label>
   <label>Loại dự án *<select required name="ndp_project_type"><option value="">Chọn loại</option><?php foreach(['Căn hộ / chung cư','Khu đô thị','Nhà phố / biệt thự','Đất nền','Bất động sản thương mại','Khu công nghiệp','Dự án khác'] as $type)echo '<option value="'.esc_attr($type).'" '.selected(get_post_meta($id,'_nd_project_project_type',true),$type,false).'>'.esc_html($type).'</option>'; ?></select></label>
   <label class="nd-wide">Giới thiệu dự án *<textarea name="ndp_description" required minlength="60" maxlength="15000" rows="7"><?php echo esc_textarea($p?$p->post_content:''); ?></textarea></label>
   </div></fieldset>
   <fieldset><legend>02 · Vị trí, quy mô và tiến độ</legend><div class="nd-business-form-grid">
   <?php foreach(['developer','location','status','scale','land_area','units','price','delivery','ownership','amenities'] as $key){$val=get_post_meta($id,'_nd_project_'.$key,true);echo '<label>'.esc_html(self::PROJECT_FIELDS[$key]).(($key==='developer'||$key==='location'||$key==='province')?' *':'').'<input '.(($key==='developer'||$key==='location'||$key==='province')?'required ':'').'maxlength="250" name="ndp_'.esc_attr($key).'" value="'.esc_attr($val).'"></label>';} ?>
   <?php $terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false]);$parents=[];$children=[];
   if(!is_wp_error($terms))foreach($terms as $term){if((int)$term->parent===0)$parents[]=$term;else $children[]=$term;}
   if($parents){
     $saved_province=(int)get_post_meta($id,'_nd_project_province_term',true);$saved_ward=(int)get_post_meta($id,'_nd_project_ward_term',true);
     echo '<div class="nd-wide nd-business-form-grid" data-nd-location-form><label>Tỉnh / thành phố *<select required name="ndp_province_term" data-nd-province><option value="">Chọn tỉnh / thành phố</option>';
     foreach($parents as $term)echo '<option value="'.(int)$term->term_id.'" '.selected($saved_province,$term->term_id,false).'>'.esc_html($term->name).'</option>';
     echo '</select></label><label>Phường / xã<select name="ndp_ward_term" data-nd-ward><option value="">Chọn phường/xã</option>';
     foreach($children as $term)echo '<option data-parent="'.(int)$term->parent.'" value="'.(int)$term->term_id.'" '.selected($saved_ward,$term->term_id,false).'>'.esc_html($term->name).'</option>';
     echo '</select></label></div>';
   }else{
     foreach(['province','ward'] as $key)echo '<label>'.esc_html(self::PROJECT_FIELDS[$key]).($key==='province'?' *':'').'<input '.($key==='province'?'required ':'').'name="ndp_'.$key.'" value="'.esc_attr(get_post_meta($id,'_nd_project_'.$key,true)).'"></label>';
   } ?>
   </div></fieldset>
   <?php do_action('ndvn_project_form_extra',$id); ?>
   <fieldset><legend>08 · Pháp lý, nguồn thông tin và cam kết</legend><div class="nd-business-form-grid">
   <?php foreach(['legal','legal_source','source','phone'] as $key){$val=get_post_meta($id,'_nd_project_'.$key,true);$input_type=in_array($key,['source','legal_source'],true)?'url':'text';echo '<label class="'.($key==='legal'?'nd-wide':'').'">'.esc_html(self::PROJECT_FIELDS[$key]).'<input type="'.$input_type.'" maxlength="500" name="ndp_'.esc_attr($key).'" value="'.esc_attr($val).'"></label>';} ?>
   <p class="nd-wide nd-business-disclaimer">Cần ít nhất một đường dẫn nguồn công bố dự án hoặc pháp lý có thể kiểm tra được. Không nhập số tài khoản, CCCD hay hồ sơ cá nhân vào phần công khai.</p>
   <label class="nd-wide">Ảnh đại diện dự án (JPEG/PNG/WebP, tối đa 5 MB) <input type="file" name="ndp_image" accept="image/jpeg,image/png,image/webp"></label>
   <label class="nd-wide">Thư viện ảnh dự án (tối đa 6 ảnh, 5 MB/ảnh)<input type="file" name="ndp_gallery[]" multiple accept="image/jpeg,image/png,image/webp"></label>
   <?php if($id&&has_post_thumbnail($id))echo '<div class="nd-wide">'.get_the_post_thumbnail($id,'medium').'</div>'; ?>
   <?php $gallery=$id?(array)get_post_meta($id,'_nd_project_gallery',true):[];if($gallery){echo '<div class="nd-wide nd-business-thumbrow">';foreach($gallery as $pic)echo wp_get_attachment_image(absint($pic),'thumbnail');echo '</div>';} ?>
   </div><label class="nd-business-check"><input type="checkbox" name="ndp_rights" value="1" required> Tôi có quyền sử dụng hình ảnh và nguồn thông tin, không tự khẳng định đủ điều kiện mở bán nếu chưa có tài liệu hợp lệ; đồng ý để Admin kiểm duyệt trước khi công khai.</label></fieldset>
   <button class="nd-btn" type="submit">Gửi dự án chờ duyệt</button>
  </form></section>
  <?php return ob_get_clean();
 }
 static function save_project(){
  $id=isset($_POST['ndp_id'])?absint($_POST['ndp_id']):0;$current=$id?get_post($id):null;
  if(!self::user_can_project()||!self::verified_nonce('ndvn_save_project_'.$id)||empty($_POST['ndp_rights']))self::redirect('dang-du-an','denied');
  if($id&&(!$current||$current->post_type!==self::PROJECT||((int)$current->post_author!==get_current_user_id()&&!current_user_can('manage_options'))))self::redirect('dang-du-an','denied');
  $title=self::raw('ndp_title',180);$description=isset($_POST['ndp_description'])?wp_kses_post(wp_unslash($_POST['ndp_description'])):'';
  if(mb_strlen($title)<6||mb_strlen(wp_strip_all_tags($description))<60||!in_array(self::raw('ndp_role'),['broker','developer'],true)||!self::raw('ndp_project_type')||!self::raw('ndp_developer')||!self::raw('ndp_location')||(!absint($_POST['ndp_province_term']??0)&&!self::raw('ndp_province'))||(!self::url_field('ndp_source')&&!self::url_field('ndp_legal_source')))self::redirect('dang-du-an','invalid');
  // Validate taxonomy before inserting or modifying the project.
  $posted_province=isset($_POST['ndp_province_term'])?absint($_POST['ndp_province_term']):0;
  if($posted_province){
   $tp=get_term($posted_province,'nd_location');
   if(!$tp||is_wp_error($tp)||(int)$tp->parent!==0)self::redirect('dang-du-an','invalid');
   $posted_ward=isset($_POST['ndp_ward_term'])?absint($_POST['ndp_ward_term']):0;
   if($posted_ward){$tw=get_term($posted_ward,'nd_location');if(!$tw||is_wp_error($tw)||(int)$tw->parent!==$posted_province)self::redirect('dang-du-an','invalid');}
  }
  if(get_transient('ndvn_project_submit_'.get_current_user_id()))self::redirect('du-an-cua-toi','invalid');
  $params=['post_type'=>self::PROJECT,'post_status'=>'pending','post_title'=>$title,'post_content'=>$description,'post_author'=>$current?(int)$current->post_author:get_current_user_id()];if($id)$params['ID']=$id;
  $saved=wp_insert_post($params,true);if(is_wp_error($saved))self::redirect('dang-du-an','invalid');
  foreach(self::PROJECT_FIELDS as $key=>$label){$field='ndp_'.$key;$value=in_array($key,['legal_source','source'],true)?self::url_field($field):self::raw($field,500);update_post_meta($saved,'_nd_project_'.$key,$value);}
  // When official location taxonomy exists, prefer a validated province/ward hierarchy over free text.
  $province_id=isset($_POST['ndp_province_term'])?absint($_POST['ndp_province_term']):0;
  if($province_id){
   $province=get_term($province_id,'nd_location');
   if(!$province||is_wp_error($province)||(int)$province->parent!==0)self::redirect('dang-du-an','invalid');
   $ward_id=isset($_POST['ndp_ward_term'])?absint($_POST['ndp_ward_term']):0;
   if($ward_id){$ward=get_term($ward_id,'nd_location');if(!$ward||is_wp_error($ward)||(int)$ward->parent!==$province_id)self::redirect('dang-du-an','invalid');}
   update_post_meta($saved,'_nd_project_province',$province->name);update_post_meta($saved,'_nd_project_province_term',$province_id);
   update_post_meta($saved,'_nd_project_ward',$ward_id?$ward->name:'');update_post_meta($saved,'_nd_project_ward_term',$ward_id);
   if(taxonomy_exists('nd_location'))wp_set_object_terms($saved,$ward_id?[$ward_id]:[$province_id],'nd_location');
  }
  update_post_meta($saved,'_nd_project_role',self::raw('ndp_role',30));update_post_meta($saved,'_nd_project_checked','0');update_post_meta($saved,'_nd_project_dev_verified','0');
  update_post_meta($saved,'_nd_project_review_note','');update_post_meta($saved,'_nd_project_submitted_at',current_time('mysql',true));
  $aid=self::img_upload('ndp_image',$saved);if($aid)set_post_thumbnail($saved,$aid);
  if(isset($_FILES['ndp_gallery'])&&is_array($_FILES['ndp_gallery']['name']??null)){
   $gallery=(array)get_post_meta($saved,'_nd_project_gallery',true);$gallery=array_values(array_filter(array_map('absint',$gallery)));
   $files=$_FILES['ndp_gallery'];$count=min(6-count($gallery),count($files['name']));
   for($i=0;$i<$count;$i++){
    if(empty($files['name'][$i]))continue;
    $_FILES['ndvn_project_gallery_one']=['name'=>$files['name'][$i],'type'=>$files['type'][$i],'tmp_name'=>$files['tmp_name'][$i],'error'=>$files['error'][$i],'size'=>$files['size'][$i]];
    $new=self::img_upload('ndvn_project_gallery_one',$saved);if($new)$gallery[]=$new;
   }
   unset($_FILES['ndvn_project_gallery_one']);
   update_post_meta($saved,'_nd_project_gallery',$gallery);
   if(!has_post_thumbnail($saved)&&$gallery)set_post_thumbnail($saved,$gallery[0]);
  }
  do_action('ndvn_project_saved',$saved);
  set_transient('ndvn_project_submit_'.get_current_user_id(),1,4);
  wp_mail(get_option('admin_email'),'Có dự án cần duyệt','Dự án #'.$saved.' đang chờ xét duyệt trên NHADATVN.VN.');
  self::redirect('du-an-cua-toi','saved');
 }
 static function my_projects(){
  if(!is_user_logged_in())return self::auth_message('du-an-cua-toi');
  $ids=get_posts(['post_type'=>self::PROJECT,'post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>100,'fields'=>'ids','orderby'=>'date','order'=>'DESC']);
  $out='<section class="nd-business-workspace"><div class="nd-business-heading"><div><h1>Dự án của tôi</h1></div><a class="nd-btn" href="'.esc_url(self::url('dang-du-an')).'">+ Đăng dự án</a></div>'.self::notice().'<div class="nd-business-list">';
  foreach($ids as $id){$s=get_post_status($id);$note=get_post_meta($id,'_nd_project_review_note',true);$out.='<article><div><h3>'.esc_html(get_the_title($id)).'</h3><p>'.esc_html(['publish'=>'Đã duyệt','pending'=>'Chờ duyệt','draft'=>'Cần bổ sung / bản nháp'][$s]??$s).'</p>'.($note?'<small>Lý do: '.esc_html($note).'</small>':'').'</div><div><a href="'.esc_url(add_query_arg('ndp_edit',$id,self::url('dang-du-an'))).'">Sửa nội dung</a> '.($s==='publish'?'<a href="'.esc_url(get_permalink($id)).'">Xem công khai</a>':'').'</div></article>';}
  if(!$ids)$out.='<div class="nd-business-empty">Chưa có dự án nào được gửi.</div>';
  return $out.'</div></section>';
 }
 static function partner_form(){
  if(!is_user_logged_in())return '<section class="nd-business-workspace"><h1>Trở thành đối tác dịch vụ NHADATVN.VN</h1><p>Đăng ký một tài khoản để chủ động quản lý doanh nghiệp, dịch vụ và các yêu cầu quảng cáo. Mọi nội dung mới được kiểm duyệt trước khi công khai.</p>'.self::auth_message('hop-tac-dich-vu').'</section>';
  $uid=get_current_user_id();$status=(string)get_user_meta($uid,'_nd_service_partner_status',true);
  if($status==='approved')return '<section class="nd-business-workspace"><h1>Hồ sơ đã được duyệt</h1><p>Đối tác có thể tạo dịch vụ và theo dõi các yêu cầu quảng cáo từ bảng điều khiển.</p><a class="nd-btn" href="'.esc_url(self::url('doi-tac-dich-vu-cua-toi')).'">Vào quản lý đối tác</a></section>';
  if($status==='pending')return '<section class="nd-business-workspace"><h1>Hồ sơ đang được xét duyệt</h1><p>Admin sẽ kiểm tra thông tin, tính phù hợp dịch vụ và liên hệ khi cần bổ sung. Chưa được đăng dịch vụ hoặc quảng cáo.</p></section>';
  ob_start(); ?>
  <section class="nd-business-workspace"><div class="nd-business-heading"><div><h1>Đăng ký đối tác dịch vụ</h1><p>Sau khi duyệt hồ sơ, bạn có thể đăng các dịch vụ về nhà đất và yêu cầu mua banner quảng bá.</p></div></div><?php echo self::notice(); ?>
  <form class="nd-business-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="ndvn_apply_partner"><?php wp_nonce_field('ndvn_apply_partner','_ndb_nonce'); ?>
  <fieldset><legend>Thông tin đơn vị cung cấp dịch vụ</legend><div class="nd-business-form-grid">
  <label>Tên doanh nghiệp / thương hiệu *<input required maxlength="140" name="ndb_company"></label>
  <label>Người đại diện / liên hệ *<input required maxlength="100" name="ndb_representative"></label>
  <label>Số điện thoại *<input type="tel" maxlength="20" required name="ndb_phone"></label>
  <label>Mã số thuế (nếu có)<input maxlength="30" name="ndb_tax"></label>
  <label>Ngành dịch vụ chính *<select required name="ndb_category"><option value="">Chọn ngành</option><?php foreach(NhaDep_AI_Partners::CATEGORIES as $k=>$label)echo '<option value="'.esc_attr($k).'">'.esc_html($label).'</option>'; ?></select></label>
  <label>Khu vực phục vụ *<input maxlength="170" required name="ndb_area" placeholder="Ví dụ: TP.HCM và các tỉnh lân cận"></label>
  <label>Website công ty (nếu có)<input type="url" maxlength="250" name="ndb_website"></label>
  <label>Địa chỉ kinh doanh / liên hệ<input maxlength="250" name="ndb_address"></label>
  <label class="nd-wide">Giới thiệu và năng lực dịch vụ *<textarea maxlength="2000" minlength="20" required rows="5" name="ndb_description"></textarea></label>
  </div><label class="nd-business-check"><input required type="checkbox" name="ndb_consent" value="1"> Tôi xác nhận thông tin đúng sự thật, có quyền cung cấp dịch vụ và đồng ý để NHADATVN.VN liên hệ thẩm định hồ sơ theo chính sách bảo mật. Chưa có quyền đăng quảng cáo trước khi được duyệt.</label></fieldset>
  <button class="nd-btn" type="submit">Gửi hồ sơ hợp tác</button></form></section>
  <?php return ob_get_clean();
 }
 static function apply_partner(){
  if(!is_user_logged_in()||!self::verified_nonce('ndvn_apply_partner')||empty($_POST['ndb_consent']))self::redirect('hop-tac-dich-vu','denied');
  $uid=get_current_user_id();$st=get_user_meta($uid,'_nd_service_partner_status',true);
  if(in_array($st,['pending','approved'],true))self::redirect('hop-tac-dich-vu','denied');
  $company=self::raw('ndb_company',140);$rep=self::raw('ndb_representative',100);$phone=self::raw('ndb_phone',20);
  $category=self::raw('ndb_category',30);$area=self::raw('ndb_area',170);$description=self::raw('ndb_description',2000);
  if(mb_strlen($company)<2||mb_strlen($rep)<2||!preg_match('/^\+?[0-9(). \-]{9,20}$/D',$phone)||!isset(NhaDep_AI_Partners::CATEGORIES[$category])||mb_strlen($area)<2||mb_strlen($description)<20)self::redirect('hop-tac-dich-vu','invalid');
  $request=wp_insert_post(['post_type'=>self::REQUEST,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Đối tác: '.$company],true);
  if(is_wp_error($request))self::redirect('hop-tac-dich-vu','invalid');
  $payload=['company'=>$company,'representative'=>$rep,'phone'=>$phone,'category'=>$category,'area'=>$area,'tax'=>self::raw('ndb_tax',30),'address'=>self::raw('ndb_address',250),'website'=>self::url_field('ndb_website'),'note'=>$description,'email'=>wp_get_current_user()->user_email,'consent_at'=>current_time('mysql',true),'status'=>'pending'];
  foreach($payload as $k=>$v)update_post_meta($request,'_nd_partner_'.$k,$v);
  update_user_meta($uid,'_nd_service_partner_status','pending');update_user_meta($uid,'_nd_service_partner_request',$request);
  wp_mail(get_option('admin_email'),'Đối tác dịch vụ mới chờ duyệt','Hồ sơ #'.$request.' từ '.$company.' đang chờ xử lý.');
  self::redirect('hop-tac-dich-vu','sent');
 }
 static function partner_dashboard(){
  if(!is_user_logged_in())return self::auth_message('doi-tac-dich-vu-cua-toi');
  if(!self::approved_partner())return '<section class="nd-business-workspace"><h1>Quản lý đối tác dịch vụ</h1><p>Tài khoản chưa được duyệt hợp tác.</p><a class="nd-btn" href="'.esc_url(self::url('hop-tac-dich-vu')).'">Đăng ký / xem trạng thái</a></section>';
  $uid=get_current_user_id();$ids=get_posts(['post_type'=>self::SERVICE,'post_status'=>['publish','pending','draft'],'author'=>$uid,'posts_per_page'=>100,'fields'=>'ids']);
  $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>50,'fields'=>'ids']);
  $out='<section class="nd-business-workspace"><div class="nd-business-heading"><div><h1>Bảng quản lý dịch vụ</h1></div><a class="nd-btn" href="'.esc_url(self::url('dang-dich-vu')).'">+ Thêm dịch vụ</a></div>'.self::notice().'<div class="nd-business-stat-row"><span><strong>'.count($ids).'</strong> dịch vụ</span><span><strong>'.count($orders).'</strong> yêu cầu quảng cáo</span><span><strong>Đã duyệt</strong> hồ sơ đối tác</span></div><div class="nd-business-actions"><a href="'.esc_url(self::url('quang-cao-doi-tac')).'">Đăng ký banner quảng cáo</a><a href="'.esc_url(self::url('dich-vu-nha-dat')).'">Xem danh sách dịch vụ công khai</a></div><h2>Dịch vụ của tôi</h2><div class="nd-business-list">';
  foreach($ids as $id){$s=get_post_status($id);$out.='<article><div><h3>'.esc_html(get_the_title($id)).'</h3><p>'.esc_html(['publish'=>'Đã công khai','pending'=>'Chờ duyệt','draft'=>'Cần bổ sung / bản nháp'][$s]??$s).'</p>'.(get_post_meta($id,'_nd_service_review_note',true)?'<small>'.esc_html(get_post_meta($id,'_nd_service_review_note',true)).'</small>':'').'</div><div><a href="'.esc_url(add_query_arg('service_edit',$id,self::url('dang-dich-vu'))).'">Sửa</a>'.($s==='publish'?' <a href="'.esc_url(get_permalink($id)).'">Xem</a>':'').'</div></article>';}
  if(!$ids)$out.='<div class="nd-business-empty">Chưa có dịch vụ. Hãy thêm dịch vụ đầu tiên.</div>';
  $out.='</div><h2>Đơn quảng bá / banner</h2><div class="nd-business-list">';
  foreach($orders as $id){
   $status=get_post_meta($id,'_ndb_ad_status',true);$sponsor=absint(get_post_meta($id,'_ndb_ad_sponsor',true));$price=(int)get_post_meta($id,'_ndb_ad_quoted_price',true);
   $out.='<article><div><h3>'.esc_html(get_the_title($id)).'</h3><p>'.esc_html(['pending'=>'Chờ báo giá','quoted'=>'Đã báo giá – chờ thanh toán','awaiting_verification'=>'Đã báo chuyển khoản – chờ đối soát','active'=>'Đã kích hoạt','rejected'=>'Cần bổ sung / từ chối'][$status]??$status).'</p>'.($price?'<small>Báo giá: '.esc_html(number_format_i18n($price)).' đ</small>':'').($sponsor?'<small> · Hiển thị đến '.esc_html(get_post_meta($id,'_ndb_ad_end',true)).'</small>':'').'</div>';
   if($status==='quoted'){$out.='<form class="nd-business-transfer" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_report_ad_transfer"><input type="hidden" name="ndb_id" value="'.(int)$id.'">'.wp_nonce_field('ndvn_report_ad_transfer_'.$id,'_ndb_nonce',true,false).'<label>Mã giao dịch / nội dung chuyển khoản <input required maxlength="120" name="ndb_reference"></label><button type="submit">Đã chuyển khoản – gửi đối soát</button></form>';}
   $out.='</article>';
  }
  if(!$orders)$out.='<div class="nd-business-empty">Chưa có đơn quảng bá.</div>';
  return $out.'</div></section>';
 }
 static function service_editor(){
  if(!self::approved_partner())return is_user_logged_in()?'<div class="nd-business-empty">Cần được duyệt hồ sơ đối tác trước khi đăng dịch vụ. <a href="'.esc_url(self::url('hop-tac-dich-vu')).'">Kiểm tra hồ sơ</a></div>':self::auth_message('dang-dich-vu');
  $id=isset($_GET['service_edit'])?absint($_GET['service_edit']):0;$post=$id?get_post($id):null;
  if($id&&(!$post||$post->post_type!==self::SERVICE||(int)$post->post_author!==get_current_user_id()))return '<div class="nd-alert">Không thể sửa dịch vụ này.</div>';
  $fields=['category'=>'Ngành dịch vụ','area'=>'Khu vực phục vụ','price'=>'Giá dịch vụ từ / báo giá','phone'=>'Số điện thoại công khai','website'=>'Website liên hệ','address'=>'Địa chỉ kinh doanh','warranty'=>'Cam kết / bảo hành'];
  ob_start(); ?>
  <section class="nd-business-workspace"><div class="nd-business-heading"><div><h1><?php echo $id?'Chỉnh sửa dịch vụ':'Đăng dịch vụ mới'; ?></h1><p>Giới thiệu rõ nội dung cung cấp, phạm vi làm việc, giá tham khảo và phương thức liên hệ.</p></div><a href="<?php echo esc_url(self::url('doi-tac-dich-vu-cua-toi')); ?>">Quản lý của tôi</a></div><?php echo self::notice(); ?>
   <form class="nd-business-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="ndvn_save_service"><input type="hidden" name="service_id" value="<?php echo (int)$id; ?>"><?php wp_nonce_field('ndvn_save_service_'.$id,'_ndb_nonce'); ?>
   <fieldset><legend>Thông tin dịch vụ</legend><div class="nd-business-form-grid"><label class="nd-wide">Tên dịch vụ *<input required minlength="6" maxlength="160" name="service_title" value="<?php echo esc_attr($post?$post->post_title:''); ?>"></label>
   <label>Ngành dịch vụ *<select required name="service_category"><option value="">Chọn ngành</option><?php foreach(NhaDep_AI_Partners::CATEGORIES as $k=>$name)echo '<option value="'.esc_attr($k).'" '.selected(get_post_meta($id,'_nd_service_category',true),$k,false).'>'.esc_html($name).'</option>'; ?></select></label>
   <?php foreach(['area','price','phone','website','address','warranty'] as $key){$v=get_post_meta($id,'_nd_service_'.$key,true);echo '<label>'.esc_html($fields[$key]).($key==='phone'||$key==='area'?' *':'').'<input '.(($key==='phone'||$key==='area')?'required ':'').'type="'.($key==='website'?'url':'text').'" maxlength="250" name="service_'.esc_attr($key).'" value="'.esc_attr($v).'"></label>';} ?>
   <label class="nd-wide">Chi tiết dịch vụ *<textarea required minlength="40" rows="6" maxlength="8000" name="service_description"><?php echo esc_textarea($post?$post->post_content:''); ?></textarea></label>
   <label class="nd-wide">Ảnh đại diện dịch vụ (tối đa 5MB)<input type="file" name="service_image" accept="image/jpeg,image/png,image/webp"></label>
   <?php if($id&&has_post_thumbnail($id))echo '<div class="nd-wide">'.get_the_post_thumbnail($id,'medium').'</div>'; ?>
   </div><label class="nd-business-check"><input type="checkbox" required name="service_consent" value="1"> Tôi có quyền đăng hình ảnh, nội dung và đồng ý công khai số điện thoại liên hệ của đơn vị. Mọi thay đổi sẽ chuyển về chờ duyệt.</label></fieldset>
   <button class="nd-btn" type="submit">Gửi dịch vụ chờ duyệt</button></form></section>
  <?php return ob_get_clean();
 }
 static function save_service(){
  $id=isset($_POST['service_id'])?absint($_POST['service_id']):0;$post=$id?get_post($id):null;
  if(!self::approved_partner()||!self::verified_nonce('ndvn_save_service_'.$id)||empty($_POST['service_consent']))self::redirect('dang-dich-vu','denied');
  if($id&&(!$post||$post->post_type!==self::SERVICE||(int)$post->post_author!==get_current_user_id()))self::redirect('dang-dich-vu','denied');
  $title=self::raw('service_title',160);$description=isset($_POST['service_description'])?wp_kses_post(wp_unslash($_POST['service_description'])):'';$cat=self::raw('service_category',40);$phone=self::raw('service_phone',25);$area=self::raw('service_area',250);
  if(mb_strlen($title)<6||mb_strlen(wp_strip_all_tags($description))<40||!isset(NhaDep_AI_Partners::CATEGORIES[$cat])||!preg_match('/^\+?[0-9(). \-]{9,20}$/D',$phone)||mb_strlen($area)<2)self::redirect('dang-dich-vu','invalid');
  if(get_transient('ndvn_service_submit_'.get_current_user_id()))self::redirect('doi-tac-dich-vu-cua-toi','invalid');
  $params=['post_type'=>self::SERVICE,'post_status'=>'pending','post_title'=>$title,'post_content'=>$description,'post_author'=>get_current_user_id()];if($id)$params['ID']=$id;
  $saved=wp_insert_post($params,true);if(is_wp_error($saved))self::redirect('dang-dich-vu','invalid');
  foreach(['category','area','price','phone','website','address','warranty'] as $key){$value=$key==='website'?self::url_field('service_website'):self::raw('service_'.$key,250);update_post_meta($saved,'_nd_service_'.$key,$value);}
  update_post_meta($saved,'_nd_service_review_note','');$aid=self::img_upload('service_image',$saved);if($aid)set_post_thumbnail($saved,$aid);
  set_transient('ndvn_service_submit_'.get_current_user_id(),1,4);
  wp_mail(get_option('admin_email'),'Có dịch vụ mới chờ duyệt','Dịch vụ #'.$saved.' cần kiểm tra.');
  self::redirect('doi-tac-dich-vu-cua-toi','saved');
 }
 static function ad_form(){
  if(!self::approved_partner())return is_user_logged_in()?'<div class="nd-business-empty">Chỉ đối tác đã được duyệt mới được yêu cầu quảng bá. <a href="'.esc_url(self::url('hop-tac-dich-vu')).'">Kiểm tra hồ sơ hợp tác</a></div>':self::auth_message('quang-cao-doi-tac');
  $services=get_posts(['post_type'=>self::SERVICE,'post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>100,'fields'=>'ids']);
  ob_start(); ?>
  <section class="nd-business-workspace"><div class="nd-business-heading"><div><span class="nd-eyebrow">QUẢNG BÁ ĐỐI TÁC</span><h1>Đăng ký banner / ưu tiên dịch vụ</h1><p>Chọn dịch vụ đã duyệt, vị trí quảng cáo và thời gian dự kiến. Admin báo giá, đối soát và kích hoạt thủ công. Nếu muốn đẩy tin nhà đất, dùng <a href="<?php echo esc_url(self::url('mua-luot-day-tin')); ?>">gói quảng bá tin đăng</a> đang có.</p></div><a href="<?php echo esc_url(self::url('doi-tac-dich-vu-cua-toi')); ?>">Quản lý đơn hàng</a></div><?php echo self::notice(); ?>
  <?php if(!$services): ?><div class="nd-business-empty">Cần có ít nhất 1 dịch vụ đã được duyệt công khai để đăng ký quảng bá. <a href="<?php echo esc_url(self::url('dang-dich-vu')); ?>">Đăng dịch vụ</a></div><?php else: ?>
  <form class="nd-business-form" enctype="multipart/form-data" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="ndvn_request_ad"><?php wp_nonce_field('ndvn_request_ad','_ndb_nonce'); ?>
  <fieldset><legend>Đề xuất chiến dịch</legend><div class="nd-business-form-grid">
  <label>Dịch vụ cần quảng bá *<select required name="ndb_service_id"><option value="">Chọn dịch vụ đã duyệt</option><?php foreach($services as $id)echo '<option value="'.(int)$id.'">'.esc_html(get_the_title($id)).'</option>'; ?></select></label>
  <label>Vị trí hiển thị *<select required name="ndb_ad_slot"><option value="home_top">Banner đầu trang chủ</option><option value="home_bottom">Banner dưới tin mới</option><option value="property_detail">Banner chi tiết nhà đất</option><option value="service_directory">Banner trang dịch vụ</option><option value="project_archive">Banner danh sách dự án</option></select></label>
  <label>Thời hạn đề nghị *<select name="ndb_ad_days"><option value="7">7 ngày</option><option value="30">30 ngày</option><option value="90">90 ngày</option></select></label>
  <label>Ngày muốn bắt đầu<input type="date" name="ndb_ad_start" min="<?php echo esc_attr(current_time('Y-m-d')); ?>"></label>
  <label class="nd-wide">Banner riêng (nếu muốn; ảnh JPEG/PNG/WebP tối đa 5MB)<input name="ndb_ad_image" type="file" accept="image/jpeg,image/png,image/webp"></label>
  <label class="nd-wide">Ghi chú mục tiêu chiến dịch / ngân sách<input maxlength="600" name="ndb_ad_note" placeholder="Ví dụ: Ưu tiên khách mua nhà, khu vực TP.HCM"></label>
  </div><p class="nd-business-disclaimer">Giá sẽ do Admin báo riêng. Đơn không đồng nghĩa đã thanh toán. Banner chạy sau khi đối chiếu thanh toán, xác minh đơn vị và duyệt ảnh/đích đến. Quảng cáo luôn có nhãn nhận diện.</p>
  <label class="nd-business-check"><input required type="checkbox" name="ndb_ad_consent" value="1"> Tôi đồng ý với việc kiểm duyệt quảng cáo và không cung cấp nội dung sai sự thật hoặc vi phạm pháp luật.</label></fieldset>
  <button class="nd-btn" type="submit">Gửi yêu cầu quảng bá</button></form><?php endif; ?>
  </section>
  <?php return ob_get_clean();
 }
 static function request_ad(){
  if(!self::approved_partner()||!self::verified_nonce('ndvn_request_ad')||empty($_POST['ndb_ad_consent']))self::redirect('quang-cao-doi-tac','denied');
  $service=isset($_POST['ndb_service_id'])?absint($_POST['ndb_service_id']):0;
  $days=isset($_POST['ndb_ad_days'])?absint($_POST['ndb_ad_days']):0;$slot=self::raw('ndb_ad_slot',30);
  if(!$service||get_post_type($service)!==self::SERVICE||get_post_status($service)!=='publish'||(int)get_post_field('post_author',$service)!==get_current_user_id()||!in_array($days,[7,30,90],true)||!in_array($slot,['home_top','home_bottom','property_detail','service_directory','project_archive'],true))self::redirect('quang-cao-doi-tac','invalid');
  if(get_transient('ndvn_ad_submit_'.get_current_user_id()))self::redirect('quang-cao-doi-tac','invalid');
  $start=self::raw('ndb_ad_start',20);if($start!==''&&(!NhaDep_AI_Partners::valid_date($start)||$start<current_time('Y-m-d')))self::redirect('quang-cao-doi-tac','invalid');
  $id=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_author'=>get_current_user_id(),'post_title'=>'Quảng bá: '.get_the_title($service)],true);
  if(is_wp_error($id))self::redirect('quang-cao-doi-tac','invalid');
  foreach(['service'=>$service,'slot'=>$slot,'days'=>$days,'start'=>$start,'note'=>self::raw('ndb_ad_note',600),'status'=>'pending','submitted_at'=>current_time('mysql',true),'quoted_price'=>0,'sponsor'=>0] as $k=>$v)update_post_meta($id,'_ndb_ad_'.$k,$v);
  $img=self::img_upload('ndb_ad_image',$id);if($img)update_post_meta($id,'_ndb_ad_image',$img);
  set_transient('ndvn_ad_submit_'.get_current_user_id(),1,5);
  wp_mail(get_option('admin_email'),'Đơn quảng cáo đối tác mới','Đơn quảng cáo #'.$id.' đang chờ báo giá và duyệt.');
  self::redirect('doi-tac-dich-vu-cua-toi','ad');
 }
 static function report_ad_transfer(){
  $id=isset($_POST['ndb_id'])?absint($_POST['ndb_id']):0;
  if(!is_user_logged_in()||get_post_type($id)!==self::ORDER||(int)get_post_field('post_author',$id)!==get_current_user_id()||!self::verified_nonce('ndvn_report_ad_transfer_'.$id)||get_post_meta($id,'_ndb_ad_status',true)!=='quoted')self::redirect('doi-tac-dich-vu-cua-toi','denied');
  $reference=self::raw('ndb_reference',120);if(mb_strlen($reference)<4)self::redirect('doi-tac-dich-vu-cua-toi','invalid');
  update_post_meta($id,'_ndb_ad_payment_reference',$reference);update_post_meta($id,'_ndb_ad_status','awaiting_verification');
  update_post_meta($id,'_ndb_ad_transfer_reported_at',current_time('mysql',true));
  wp_mail(get_option('admin_email'),'Đối tác báo đã chuyển khoản','Đơn quảng cáo #'.$id.' có mã giao dịch cần đối soát. Tuyệt đối không kích hoạt trước khi kiểm tra thực nhận.');
  self::redirect('doi-tac-dich-vu-cua-toi','ad');
 }
 static function service_catalog(){
  $cat=isset($_GET['svc_cat'])&&is_scalar($_GET['svc_cat'])?sanitize_key(wp_unslash($_GET['svc_cat'])):'';
  $query=isset($_GET['svc_q'])&&is_scalar($_GET['svc_q'])?sanitize_text_field(wp_unslash($_GET['svc_q'])):'';
  $region=isset($_GET['svc_region'])&&is_scalar($_GET['svc_region'])?sanitize_text_field(wp_unslash($_GET['svc_region'])):'';
  $is_home=is_front_page();$args=['post_type'=>self::SERVICE,'post_status'=>'publish','posts_per_page'=>$is_home?6:12,'orderby'=>'date','order'=>'DESC'];
  if(!$is_home){$args['paged']=max(1,isset($_GET['svc_page'])?absint($_GET['svc_page']):1);if($query)$args['s']=$query;
   $meta=[];if($cat&&isset(NhaDep_AI_Partners::CATEGORIES[$cat]))$meta[]=['key'=>'_nd_service_category','value'=>$cat];
   if($region)$meta[]=['key'=>'_nd_service_area','value'=>$region,'compare'=>'LIKE'];if($meta)$args['meta_query']=$meta;
  }
  $q=new WP_Query($args);
  ob_start(); ?>
  <section class="nd-services nd-business-workspace"><div class="nd-business-heading"><div><span class="nd-eyebrow">DỊCH VỤ DÀNH CHO NHÀ ĐẤT</span><h2>Đối tác và dịch vụ chuyên ngành</h2><p>Nội thất, xây dựng, điện mặt trời, chuyển nhà, tài chính và các tiện ích phục vụ bất động sản.</p></div></div>
  <?php if(!$is_home): ?><form class="nd-business-filter" action="<?php echo esc_url(self::url('dich-vu-nha-dat')); ?>" method="get"><label>Từ khóa<input type="search" name="svc_q" value="<?php echo esc_attr($query); ?>" placeholder="Tên dịch vụ, sản phẩm..."></label><label>Danh mục<select name="svc_cat"><option value="">Tất cả</option><?php foreach(NhaDep_AI_Partners::CATEGORIES as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($cat,$k,false).'>'.esc_html($v).'</option>'; ?></select></label><label>Khu vực<input name="svc_region" value="<?php echo esc_attr($region); ?>" placeholder="TP.HCM..."></label><button type="submit">Tìm dịch vụ</button></form><?php endif; ?>
  <?php if(!$is_home&&shortcode_exists('nd_ad_slot'))echo do_shortcode('[nd_ad_slot placement="service_directory"]'); ?>
  <nav class="nd-business-category-links" aria-label="Chọn ngành dịch vụ, vuốt ngang để xem thêm" tabindex="0"><a href="<?php echo esc_url(self::url('dich-vu-nha-dat')); ?>" <?php echo !$cat?'aria-current="page"':''; ?>>Tất cả</a><?php foreach(NhaDep_AI_Partners::CATEGORIES as $code=>$label)echo '<a href="'.esc_url(add_query_arg('svc_cat',$code,self::url('dich-vu-nha-dat'))).'"'.($cat===$code?' aria-current="page"':'').'>'.esc_html($label).'</a>'; ?></nav>
  <div class="nd-business-cards"><?php if(!$q->have_posts()): ?><div class="nd-business-empty">Chưa có dịch vụ được duyệt phù hợp bộ lọc.</div><?php endif; ?>
  <?php while($q->have_posts()):$q->the_post();$id=get_the_ID();$cat_key=get_post_meta($id,'_nd_service_category',true); ?><article class="nd-business-card"><a class="nd-business-card-photo" href="<?php the_permalink(); ?>"><?php if(has_post_thumbnail())the_post_thumbnail('medium',['loading'=>'lazy']);else echo '<span>🏠</span>'; ?></a><div class="nd-business-card-body"><small><?php echo esc_html(NhaDep_AI_Partners::CATEGORIES[$cat_key]??'Dịch vụ nhà đất'); ?></small><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(get_post_meta($id,'_nd_service_area',true)); ?></p><strong><?php echo esc_html(get_post_meta($id,'_nd_service_price',true)?:'Liên hệ báo giá'); ?></strong><a class="nd-business-text-link" href="<?php the_permalink(); ?>">Xem chi tiết</a></div></article><?php endwhile;wp_reset_postdata(); ?></div>
  <?php if(!$is_home&&$q->max_num_pages>1){echo '<nav class="nd-pagination">';for($i=1;$i<=min(40,(int)$q->max_num_pages);$i++)echo '<a class="page-numbers" href="'.esc_url(add_query_arg('svc_page',$i)).'">'.(int)$i.'</a>';echo '</nav>'; } ?>
  <?php if($is_home): ?><p class="nd-business-see-all"><a href="<?php echo esc_url(self::url('dich-vu-nha-dat')); ?>">Xem tất cả dịch vụ →</a></p><?php endif; ?></section>
  <?php return ob_get_clean();
 }
 static function project_catalog($atts=[]){
  $atts=shortcode_atts(['limit'=>9],(array)$atts,'nd_project_catalog');$limit=max(1,min(30,absint($atts['limit'])));$home=is_front_page();
  $query=isset($_GET['proj_q'])&&is_scalar($_GET['proj_q'])?sanitize_text_field(wp_unslash($_GET['proj_q'])):'';
  $region=isset($_GET['proj_region'])&&is_scalar($_GET['proj_region'])?sanitize_text_field(wp_unslash($_GET['proj_region'])):'';
  $type=isset($_GET['proj_type'])&&is_scalar($_GET['proj_type'])?sanitize_text_field(wp_unslash($_GET['proj_type'])):'';
  $args=['post_type'=>self::PROJECT,'post_status'=>'publish','posts_per_page'=>$home?$limit:12,'orderby'=>'date','order'=>'DESC'];
  if(!$home){if($query)$args['s']=$query;$meta=[];
   if($type)$meta[]=['key'=>'_nd_project_project_type','value'=>$type];
   if($region)$meta[]=['key'=>'_nd_project_province','value'=>$region,'compare'=>'LIKE'];
   if($meta)$args['meta_query']=$meta;$args['paged']=max(1,isset($_GET['proj_page'])?absint($_GET['proj_page']):1);
  }
  $q=new WP_Query($args);ob_start(); ?>
  <section class="nd-business-workspace nd-project-section"><div class="nd-business-heading"><div><span class="nd-eyebrow">THỊ TRƯỜNG DỰ ÁN</span><h2>Dự án bất động sản</h2><p>Thông tin dự án được kiểm duyệt nội dung; không đồng nghĩa xác nhận đủ điều kiện mở bán.</p></div><a class="nd-btn nd-btn-outline" href="<?php echo esc_url(self::url('dang-du-an')); ?>">+ Đăng dự án</a></div>
  <?php if(!$home): ?><form class="nd-business-filter" method="get" action="<?php echo esc_url(self::url('du-an')); ?>"><label>Tên dự án<input name="proj_q" value="<?php echo esc_attr($query); ?>" placeholder="Tìm dự án..."></label><label>Loại dự án<select name="proj_type"><option value="">Tất cả</option><?php foreach(['Căn hộ / chung cư','Khu đô thị','Nhà phố / biệt thự','Đất nền','Bất động sản thương mại','Khu công nghiệp','Dự án khác'] as $kind)echo '<option '.selected($type,$kind,false).' value="'.esc_attr($kind).'">'.esc_html($kind).'</option>'; ?></select></label><label>Tỉnh/thành<input name="proj_region" value="<?php echo esc_attr($region); ?>" placeholder="Ví dụ: TP.HCM"></label><button type="submit">Tìm dự án</button></form><?php endif; ?>
  <?php if(!$home&&shortcode_exists('nd_ad_slot'))echo do_shortcode('[nd_ad_slot placement="project_archive"]'); ?>
  <div class="nd-business-cards"><?php if(!$q->have_posts())echo '<div class="nd-business-empty">Chưa có dự án phù hợp. Hãy thử bộ lọc khác.</div>';while($q->have_posts()):$q->the_post();$id=get_the_ID();$role=get_post_meta($id,'_nd_project_role',true); ?><article class="nd-business-card"><a class="nd-business-card-photo" href="<?php the_permalink(); ?>"><?php if(has_post_thumbnail())the_post_thumbnail('medium',['loading'=>'lazy']);else echo '<span>🏢</span>'; ?></a><div class="nd-business-card-body"><small><?php echo $role==='developer'&&get_post_meta($id,'_nd_project_dev_verified',true)==='1'?'Đại diện đã xác minh':'Thông tin dự án tham khảo'; ?></small><h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3><p><?php echo esc_html(get_post_meta($id,'_nd_project_location',true)); ?></p><strong><?php echo esc_html(get_post_meta($id,'_nd_project_price',true)?:'Giá liên hệ'); ?></strong><a class="nd-business-text-link" href="<?php the_permalink(); ?>">Xem dự án</a></div></article><?php endwhile;wp_reset_postdata(); ?></div>
  <?php if(!$home&&$q->max_num_pages>1){echo '<nav class="nd-pagination">';for($i=1;$i<=min(40,(int)$q->max_num_pages);$i++)echo '<a class="page-numbers" href="'.esc_url(add_query_arg('proj_page',$i)).'">'.(int)$i.'</a>';echo '</nav>';} ?>
  <?php if($home): ?><p class="nd-business-see-all"><a href="<?php echo esc_url(self::url('du-an')); ?>">Xem tất cả dự án →</a></p><?php endif; ?></section>
  <?php return ob_get_clean();
 }
 static function admin_menu(){
  add_menu_page('Dự án & Đối tác','Dự án & Đối tác','manage_options','ndvn-business',[__CLASS__,'admin_screen'],'dashicons-building',58);
 }
 static function admin_screen(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $tab=isset($_GET['ndb_tab'])&&is_scalar($_GET['ndb_tab'])?sanitize_key(wp_unslash($_GET['ndb_tab'])):'projects';
  $types=['projects'=>[self::PROJECT,'Dự án chờ duyệt'],'partners'=>[self::REQUEST,'Hồ sơ hợp tác'],'services'=>[self::SERVICE,'Dịch vụ chờ duyệt'],'ads'=>[self::ORDER,'Yêu cầu quảng cáo']];
  if(!isset($types[$tab]))$tab='projects';
  echo '<div class="wrap"><h1>NHADATVN.VN · Dự án và đối tác</h1><p>Chỉ người có quyền Administrator được duyệt nội dung, xác nhận tiền thực nhận hoặc kích hoạt banner. Không tự động thu tiền.</p><nav class="nav-tab-wrapper">';
  foreach($types as $k=>$info)echo '<a class="nav-tab'.($k===$tab?' nav-tab-active':'').'" href="'.esc_url(add_query_arg(['page'=>'ndvn-business','ndb_tab'=>$k],admin_url('admin.php'))).'">'.esc_html($info[1]).'</a>';
  echo '</nav>';
  if(isset($_GET['ndb_admin_result']))echo '<div class="notice notice-info"><p>Đã xử lý yêu cầu. Hãy kiểm tra trạng thái mới trong danh sách.</p></div>';
  if($tab==='projects')$this_ids=get_posts(['post_type'=>self::PROJECT,'post_status'=>['pending','publish','draft'],'posts_per_page'=>100,'orderby'=>'date','order'=>'DESC']);
  elseif($tab==='services')$this_ids=get_posts(['post_type'=>self::SERVICE,'post_status'=>['pending','publish','draft'],'posts_per_page'=>100,'orderby'=>'date','order'=>'DESC']);
  elseif($tab==='partners')$this_ids=get_posts(['post_type'=>self::REQUEST,'post_status'=>'private','posts_per_page'=>100,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>'_nd_partner_status','compare'=>'EXISTS']]]);
  else $this_ids=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>100,'orderby'=>'date','order'=>'DESC']);
  if(!$this_ids)echo '<p>Hiện chưa có hồ sơ cho nhóm này.</p>';
  foreach($this_ids as $post){
   $id=$post->ID;$type=$tab;$uid=(int)$post->post_author;$u=get_userdata($uid);
   $state=($tab==='projects'||$tab==='services')?$post->post_status:get_post_meta($id,$tab==='partners'?'_nd_partner_status':'_ndb_ad_status',true);
   echo '<div class="postbox" style="margin:18px 0;padding:15px"><h2>'.esc_html($post->post_title).' <small>#'.(int)$id.' · '.esc_html($state).'</small></h2><p>Người gửi: <strong>'.esc_html($u?$u->display_name:'Không rõ').'</strong> · '.esc_html($u?$u->user_email:'').'</p>';
   if($tab==='projects'){
    foreach(['developer'=>'Chủ đầu tư','location'=>'Địa chỉ','status'=>'Giai đoạn','price'=>'Giá','source'=>'Nguồn công khai','legal'=>'Mô tả pháp lý','legal_source'=>'Nguồn pháp lý'] as $key=>$label){$v=get_post_meta($id,'_nd_project_'.$key,true);if($v)echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($v).'</p>';}
    echo '<p>Vai trò: '.esc_html(get_post_meta($id,'_nd_project_role',true)).' · <a href="'.esc_url(get_preview_post_link($post)).'" target="_blank" rel="noopener">Xem trước</a></p>';
   }elseif($tab==='partners'){
    foreach(['company'=>'Doanh nghiệp','representative'=>'Đại diện','email'=>'Email','phone'=>'Điện thoại','tax'=>'MST','category'=>'Ngành','area'=>'Khu vực','note'=>'Năng lực'] as $key=>$label){$v=get_post_meta($id,'_nd_partner_'.$key,true);if($v)echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($v).'</p>';}
   }elseif($tab==='services'){
    foreach(['category'=>'Ngành','area'=>'Khu vực','phone'=>'SĐT công khai','price'=>'Giá','website'=>'Website'] as $key=>$label){$v=get_post_meta($id,'_nd_service_'.$key,true);if($v)echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($v).'</p>';}
    echo '<p>'.esc_html(wp_trim_words(wp_strip_all_tags($post->post_content),50)).'</p>';
   }else{
    $svc=absint(get_post_meta($id,'_ndb_ad_service',true));$image=absint(get_post_meta($id,'_ndb_ad_image',true));
    foreach(['slot'=>'Vị trí','days'=>'Số ngày','start'=>'Ngày dự kiến','note'=>'Ghi chú'] as $key=>$label){$v=get_post_meta($id,'_ndb_ad_'.$key,true);if($v)echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($v).'</p>';}
    echo '<p>Dịch vụ: '.esc_html(get_the_title($svc)).' ('.(int)$svc.')'.($image?' · '.wp_get_attachment_image($image,'thumbnail'):'').'</p>';
    if(get_post_meta($id,'_ndb_ad_quoted_price',true))echo '<p><strong>Giá đã báo:</strong> '.esc_html(number_format_i18n((int)get_post_meta($id,'_ndb_ad_quoted_price',true))).' đ</p>';
    if(get_post_meta($id,'_ndb_ad_payment_reference',true))echo '<p><strong>Người gửi báo mã chuyển khoản (chưa xác thực):</strong> '.esc_html(get_post_meta($id,'_ndb_ad_payment_reference',true)).'</p>';
    if($state==='active')echo '<p>Banner #'.(int)get_post_meta($id,'_ndb_ad_sponsor',true).' • Đến '.esc_html(get_post_meta($id,'_ndb_ad_end',true)).'</p>';
   }
   if($tab==='partners'&&$state==='approved'){
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_business_review"><input type="hidden" name="ndb_type" value="partners"><input type="hidden" name="ndb_id" value="'.(int)$id.'">';
    wp_nonce_field('ndvn_business_review_partners_'.$id,'_ndb_nonce');
    echo '<p><label>Lý do tạm khóa <input style="width:65%" maxlength="400" name="ndb_note" required></label></p><button class="button" type="submit" name="ndb_decision" value="suspend" onclick="return confirm(&quot;Tạm khóa đối tác và ẩn dịch vụ/banner đang công khai?&quot;)">Tạm khóa đối tác</button><p>Tạm khóa sẽ đưa dịch vụ và banner về bản nháp. Các đơn quảng cáo đã thanh toán cần được Admin xử lý đối soát/hoàn hoặc bù thời gian riêng.</p></form></div>';continue;
   }
   if(in_array($state,['active'],true)){echo '<p>Đã kích hoạt; chỉnh sửa hoặc tạm ẩn banner tại mục Vị trí quảng cáo.</p></div>';continue;}
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_business_review"><input type="hidden" name="ndb_type" value="'.esc_attr($type).'"><input type="hidden" name="ndb_id" value="'.(int)$id.'">';
   wp_nonce_field('ndvn_business_review_'.$type.'_'.$id,'_ndb_nonce');
   if($tab==='projects')echo '<label><input type="checkbox" name="ndb_verified" value="1"> Tôi đã rà soát nguồn công khai và nội dung quảng bá; không xem đây là chứng nhận pháp lý của dự án.</label><br><label><input type="checkbox" name="ndb_dev_verified" value="1"> Đã xác minh tài liệu ủy quyền đại diện chủ đầu tư (nếu có).</label><br>'; 
   if($tab==='ads')echo '<p><label>Giá báo / giá trị xác nhận (VNĐ) <input type="number" name="ndb_ad_price" min="1" value="'.esc_attr((int)get_post_meta($id,'_ndb_ad_quoted_price',true)).'" required></label> <label>Ngày bắt đầu thực tế <input type="date" name="ndb_ad_go_live" min="'.esc_attr(current_time('Y-m-d')).'" value="'.esc_attr(current_time('Y-m-d')).'" required></label></p><label><input type="checkbox" name="ndb_paid" value="1"> Đã đối soát tiền thực nhận và duyệt banner/đích liên kết.</label><br>';
   echo '<p><label>Ghi chú nội bộ / lý do từ chối <input style="width:70%;max-width:680px" maxlength="400" type="text" name="ndb_note"></label></p>';
   echo '<button class="button button-primary" type="submit" name="ndb_decision" value="approve">'.($tab==='ads'?'Xác nhận tiền & kích hoạt':'Duyệt hồ sơ / nội dung').'</button> ';
   if($tab==='ads')echo '<button class="button" type="submit" name="ndb_decision" value="quote">Gửi báo giá trước</button> ';
   echo '<button class="button" type="submit" name="ndb_decision" value="reject">Từ chối / yêu cầu bổ sung</button></form></div>';
  }
  echo '<p><a href="'.esc_url(admin_url('edit.php?post_type=nd_sponsor')).'">Danh sách banner đang quản lý</a> · <a href="'.esc_url(admin_url('edit.php?post_type=nd_project')).'">Danh sách dự án</a> · <a href="'.esc_url(admin_url('edit.php?post_type=nd_service_offer')).'">Danh sách dịch vụ</a></p></div>';
 }
 static function admin_review(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);
  $tab=self::raw('ndb_type',20);$id=isset($_POST['ndb_id'])?absint($_POST['ndb_id']):0;$decision=self::raw('ndb_decision',10);
  $types=['projects'=>self::PROJECT,'partners'=>self::REQUEST,'services'=>self::SERVICE,'ads'=>self::ORDER];
  if(!isset($types[$tab])||!$id||get_post_type($id)!==$types[$tab]||!self::verified_nonce('ndvn_business_review_'.$tab.'_'.$id)||!in_array($decision,['approve','reject','quote','suspend'],true)||($decision==='quote'&&$tab!=='ads')||($decision==='suspend'&&$tab!=='partners'))wp_die('Yêu cầu không hợp lệ',403);
  $post=get_post($id);$uid=(int)$post->post_author;$note=self::raw('ndb_note',400);
  if($tab==='projects'){
   if($decision==='approve'&&empty($_POST['ndb_verified']))wp_die('Cần xác nhận đã kiểm tra nguồn.',400);
   if($decision==='approve'){update_post_meta($id,'_nd_project_checked','1');update_post_meta($id,'_nd_project_dev_verified',!empty($_POST['ndb_dev_verified'])?'1':'0');}
   update_post_meta($id,'_nd_project_review_note',$note);
   wp_update_post(['ID'=>$id,'post_status'=>$decision==='approve'?'publish':'draft']);
  }elseif($tab==='services'){
   if($decision==='approve'&&get_user_meta($uid,'_nd_service_partner_status',true)!=='approved')wp_die('Đối tác chưa được duyệt.',400);
   update_post_meta($id,'_nd_service_review_note',$note);
   wp_update_post(['ID'=>$id,'post_status'=>$decision==='approve'?'publish':'draft']);
  }elseif($tab==='partners'){
   // Prevent authorless legacy leads from becoming approved accounts.
   if(!$uid||!get_userdata($uid)||absint(get_user_meta($uid,'_nd_service_partner_request',true))!==$id)wp_die('Không tìm thấy tài khoản nguồn hợp lệ.',400);
   $result=$decision==='approve'?'approved':($decision==='suspend'?'suspended':'rejected');
   if($decision==='suspend'&&!$note)wp_die('Cần nêu lý do tạm khóa.',400);
   update_post_meta($id,'_nd_partner_status',$result);update_post_meta($id,'_nd_partner_review_note',$note);
   update_user_meta($uid,'_nd_service_partner_status',$result);
   if($decision==='suspend'){
    $services=get_posts(['post_type'=>self::SERVICE,'post_status'=>['publish','pending'],'author'=>$uid,'posts_per_page'=>1000,'fields'=>'ids']);
    foreach($services as $sid)wp_update_post(['ID'=>$sid,'post_status'=>'draft']);
    $sponsors=get_posts(['post_type'=>NhaDep_AI_Partners::AD,'post_status'=>'publish','posts_per_page'=>1000,'fields'=>'ids','meta_query'=>[['key'=>'_nd_ad_partner_user','value'=>$uid]]]);
    foreach($sponsors as $sid)wp_update_post(['ID'=>$sid,'post_status'=>'draft']);
    $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>1000,'fields'=>'ids','meta_query'=>[['key'=>'_ndb_ad_status','value'=>'active']]]);
    foreach($orders as $oid)update_post_meta($oid,'_ndb_ad_status','suspended');
   }
  }else{
   $status=get_post_meta($id,'_ndb_ad_status',true);
   if(!in_array($status,['pending','quoted','awaiting_verification'],true)&&$decision==='approve')wp_die('Đơn không ở trạng thái chờ.',400);
   if($decision==='quote'){
    $quote=isset($_POST['ndb_ad_price'])?absint($_POST['ndb_ad_price']):0;
    if(!$quote||!in_array($status,['pending','quoted'],true))wp_die('Báo giá không hợp lệ.',400);
    update_post_meta($id,'_ndb_ad_quoted_price',$quote);update_post_meta($id,'_ndb_ad_status','quoted');
   }
   if($decision==='approve'){
    if(empty($_POST['ndb_paid']))wp_die('Phải xác nhận tiền thực nhận trước khi kích hoạt.',400);
    $price=isset($_POST['ndb_ad_price'])?absint($_POST['ndb_ad_price']):0;
    $date=self::raw('ndb_ad_go_live',20);
    $days=(int)get_post_meta($id,'_ndb_ad_days',true);
    $slot=(string)get_post_meta($id,'_ndb_ad_slot',true);
    $svc=absint(get_post_meta($id,'_ndb_ad_service',true));
    if(!$price||!in_array($days,[7,30,90],true)||!NhaDep_AI_Partners::valid_date($date)||$date<current_time('Y-m-d')||get_post_status($svc)!=='publish'||(int)get_post_field('post_author',$svc)!==$uid||!in_array($slot,['home_top','home_bottom','property_detail','service_directory','project_archive'],true))wp_die('Thông tin quảng cáo không hợp lệ.',400);
    $banner=wp_insert_post(['post_type'=>NhaDep_AI_Partners::AD,'post_status'=>'draft','post_title'=>'Quảng cáo: '.get_the_title($svc)],true);
    if(is_wp_error($banner))wp_die('Không tạo được banner.',500);
    $img=absint(get_post_meta($id,'_ndb_ad_image',true));if(!$img)$img=get_post_thumbnail_id($svc);
    $end=wp_date('Y-m-d',strtotime($date.' +'.($days-1).' days'));
    foreach(['slot'=>$slot,'url'=>get_permalink($svc),'image'=>$img,'start'=>$date,'end'=>$end] as $key=>$v)update_post_meta($banner,'_nd_ad_'.$key,$v);
    update_post_meta($banner,'_nd_ad_order',$id);update_post_meta($banner,'_nd_ad_partner_user',$uid);
    $published=wp_update_post(['ID'=>$banner,'post_status'=>'publish'],true);
    if(is_wp_error($published))wp_die('Banner chưa kích hoạt; cần kiểm tra lại.',500);
    update_post_meta($id,'_ndb_ad_status','active');update_post_meta($id,'_ndb_ad_sponsor',$banner);update_post_meta($id,'_ndb_ad_end',$end);
    update_post_meta($id,'_ndb_ad_start',$date);update_post_meta($id,'_ndb_ad_quoted_price',$price);update_post_meta($id,'_ndb_ad_payment_confirmed_at',current_time('mysql',true));
   }elseif($decision==='reject')update_post_meta($id,'_ndb_ad_status','rejected');
   update_post_meta($id,'_ndb_ad_review_note',$note);
  }
  update_post_meta($id,'_ndb_review_by',get_current_user_id());update_post_meta($id,'_ndb_review_at',current_time('mysql',true));
  $u=get_userdata($uid);
  if($u&&is_email($u->user_email))wp_mail($u->user_email,'Cập nhật hồ sơ NHADATVN.VN','Yêu cầu #'.$id.' đã được '.($decision==='approve'?'chấp nhận':($decision==='quote'?'báo giá để đối chiếu':($decision==='suspend'?'tạm khóa do cần rà soát':'trả về cần bổ sung'))).'. Đăng nhập vào hệ thống để xem trạng thái.');
  $origin=isset($_POST['ndb_origin'])&&is_scalar($_POST['ndb_origin'])?sanitize_key(wp_unslash($_POST['ndb_origin'])):'';
  if($origin==='dashboard')wp_safe_redirect(add_query_arg(['nd_tab'=>'business','ndb_tab'=>$tab,'ndb_status'=>'queue','ndb_admin_result'=>'1'],home_url('/dieu-hanh/')));
  else wp_safe_redirect(add_query_arg(['page'=>'ndvn-business','ndb_tab'=>$tab,'ndb_admin_result'=>'1'],admin_url('admin.php')));
  exit;
 }
}
NDVN_Business_Workflows::boot();
