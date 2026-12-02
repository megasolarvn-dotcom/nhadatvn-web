<?php
/** Imports administrative subdivisions only on explicit administrator request. Source: diachiviet.com CC BY 4.0. */
if(!defined('ABSPATH'))exit;
final class NhaDep_AI_Ward_Import {
 const API='https://diachiviet.com/api/v1/xa/';
 public static function boot(){
  add_action('admin_menu',[__CLASS__,'menu']);
  add_action('wp_ajax_nd_import_wards_v17',[__CLASS__,'import']);
 }
 public static function provinces(){
  if(!class_exists('NhaDep_AI_Location_Seed'))return [];
  $map=[];
  foreach(NhaDep_AI_Location_Seed::dictionary()['nd_location'] as $name){
   $slug=sanitize_title($name);
   // WP can shorten Hồ Chí Minh identically to API; checked against an explicit whitelist.
   $map[$slug]=$name;
  }
  return $map;
 }
 public static function menu(){add_management_page('Nhập phường/xã','Nhập phường/xã','manage_options','nd-ward-import',[__CLASS__,'screen']);}
 public static function screen(){
  if(!current_user_can('manage_options'))return;
  $provinces=self::provinces();
  echo '<div class="wrap"><h1>Nhập phường/xã NHADATVN.VN</h1>';
  echo '<p>Nhập dữ liệu hành chính theo tỉnh vào danh mục <strong>Khu vực</strong> (cấu trúc tỉnh → phường/xã). Không xóa tên hoặc gán lại các tin đăng cũ. Chỉ quản trị viên thực hiện.</p>';
  echo '<p><strong>Nguồn:</strong> <a href="https://diachiviet.com/du-lieu-mo/" target="_blank" rel="noopener noreferrer">Địa Chỉ Việt</a>, dữ liệu mở CC BY 4.0, theo văn bản có hiệu lực đến 20/09/2026. Cần xác minh địa giới khi dùng cho giấy tờ pháp lý.</p>';
  echo '<p><button type="button" class="button button-primary" id="nd-ward-hcm" data-slug="ho-chi-minh">Nạp 168 phường/xã TP.HCM</button> <button type="button" class="button" id="nd-ward-all">Nạp toàn bộ 34 tỉnh/thành</button></p>';
  echo '<p><label>Hoặc chỉ nạp tỉnh/thành: <select id="nd-ward-province">';
  foreach($provinces as $slug=>$name)echo '<option value="'.esc_attr($slug).'">'.esc_html($name).'</option>';
  echo '</select></label> <button type="button" class="button" id="nd-ward-one">Nạp tỉnh đã chọn</button></p>';
  echo '<div id="nd-ward-status" role="status" aria-live="polite" style="padding:14px 0;font-weight:600"></div>';
  echo '<p>Nhập lần đầu cần internet từ máy chủ WordPress. Nếu máy chủ không kết nối tới nguồn dữ liệu, công cụ báo lỗi và giữ nguyên dữ liệu cũ.</p>';
  $nonce=wp_create_nonce('nd_import_wards_v17');$ajax=admin_url('admin-ajax.php');
  echo '<script>window.NDWardsAdmin='.wp_json_encode(['ajax'=>$ajax,'nonce'=>$nonce,'provinces'=>array_keys($provinces)]).';</script>';
  echo '<script src="'.esc_url(plugin_dir_url(__FILE__).'ward-import-admin.js?v=1.7.0').'"></script></div>';
 }
 public static function import(){
  if(!current_user_can('manage_options'))wp_send_json_error(['message'=>'Không có quyền quản trị'],403);
  check_ajax_referer('nd_import_wards_v17','nonce');
  $slug=isset($_POST['slug'])?sanitize_title(wp_unslash($_POST['slug'])):'';
  $allowed=self::provinces();
  if(!isset($allowed[$slug]))wp_send_json_error(['message'=>'Tỉnh/thành không hợp lệ'],400);
  if(!taxonomy_exists('nd_location'))wp_send_json_error(['message'=>'Plugin chưa đăng ký danh mục khu vực'],409);
  $parent=get_term_by('name',$allowed[$slug],'nd_location');
  if(!$parent || is_wp_error($parent) || (int)$parent->parent!==0){
   $created=wp_insert_term($allowed[$slug],'nd_location',['parent'=>0]);
   if(is_wp_error($created))wp_send_json_error(['message'=>'Không tạo được tỉnh/thành: '.$created->get_error_message()],500);
   $parent=get_term((int)$created['term_id'],'nd_location');
  }
  $response=wp_remote_get(self::API.rawurlencode($slug).'.json',['timeout'=>25,'redirection'=>2,'limit_response_size'=>200000,'headers'=>['Accept'=>'application/json']]);
  if(is_wp_error($response))wp_send_json_error(['message'=>'Không kết nối được nguồn dữ liệu: '.$response->get_error_message()],502);
  if(wp_remote_retrieve_response_code($response)!==200)wp_send_json_error(['message'=>'Nguồn dữ liệu trả mã '.wp_remote_retrieve_response_code($response)],502);
  $body=json_decode(wp_remote_retrieve_body($response),true);
  if(!is_array($body)||!isset($body['dong'])||!is_array($body['dong']))wp_send_json_error(['message'=>'Định dạng JSON không hợp lệ'],502);
  if(count($body['dong'])<1 || count($body['dong'])>250)wp_send_json_error(['message'=>'Số lượng đơn vị hành chính bất thường'],502);
  $existing=get_terms(['taxonomy'=>'nd_location','parent'=>(int)$parent->term_id,'hide_empty'=>false,'number'=>0]);
  $names=[];$codes=[];
  if(!is_wp_error($existing))foreach($existing as $term){$names[mb_strtolower($term->name,'UTF-8')]=(int)$term->term_id;$code=get_term_meta($term->term_id,'_nd_admin_code',true);if($code)$codes[(string)$code]=(int)$term->term_id;}
  $added=0;$kept=0;$failed=0;
  foreach($body['dong'] as $r){
   if(!is_array($r))continue;
   $name=isset($r['ten'])?sanitize_text_field($r['ten']):'';
   $code=isset($r['ma_xa'])?(string)$r['ma_xa']:'';
   if(!$name || !preg_match('/^[0-9]{5}$/',$code)){$failed++;continue;}
   $key=mb_strtolower($name,'UTF-8');
   if(isset($codes[$code]) || isset($names[$key])){
    $term_id=$codes[$code]??$names[$key];
    if(!get_term_meta($term_id,'_nd_admin_code',true))update_term_meta($term_id,'_nd_admin_code',$code);
    $kept++;continue;
   }
   $result=wp_insert_term($name,'nd_location',['parent'=>(int)$parent->term_id,'slug'=>sanitize_title($name).'-'.$code]);
   if(is_wp_error($result)){$failed++;continue;}
   $term_id=(int)$result['term_id'];update_term_meta($term_id,'_nd_admin_code',$code);
   $names[$key]=$term_id;$codes[$code]=$term_id;$added++;
  }
  wp_send_json_success(['province'=>$allowed[$slug],'added'=>$added,'existing'=>$kept,'failed'=>$failed]);
 }
}
NhaDep_AI_Ward_Import::boot();
