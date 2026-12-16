<?php
/**
 * NHADATVN Core 3.5.33 – Tạo tin nhanh cho môi giới (trang Đăng tin) + định vị bằng link Google Maps.
 * - Môi giới dán nội dung → hệ thống phân tích → điền sẵn toàn bộ form 5 bước (vẫn qua hạn mức, chờ duyệt như cũ).
 * - SĐT công khai giữ của chính môi giới; tên/SĐT chủ nhà trong bài → "Liên hệ chủ BĐS – chỉ người đăng xem".
 * - Ô "Dán link Google Maps / tọa độ" ở bước Vị trí (đăng và sửa tin) và trong thẻ Nhập tin nhanh của admin.
 * - Admin: tải ảnh trực tiếp lên tin vừa nhập nhanh.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Broker_Quick {
 static function boot(){
  add_action('ndvn_listing_wizard_before',[__CLASS__,'panel']);
  add_filter('ndvn_map_inputs_html',[__CLASS__,'map_link_field']);
  add_action('wp_ajax_ndvn_qi_analyze',[__CLASS__,'ajax_analyze']);
  add_action('wp_ajax_ndvn_resolve_map',[__CLASS__,'ajax_resolve_map']);
  add_action('wp_ajax_ndvn_qi_upload',[__CLASS__,'ajax_upload']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],40);
 }
 static function asset($f){return plugins_url('assets/'.$f,dirname(__DIR__).'/nhadep-ai-core.php');}
 static function ver($f){$p=dirname(__DIR__).'/assets/'.$f;return is_readable($p)?(string)filemtime($p):'1';}
 static function assets(){
  if(!is_user_logged_in()||!is_page(['dang-tin','sua-tin']))return;
  wp_enqueue_script('ndvn-broker-quick',self::asset('broker-quick.js'),[],self::ver('broker-quick.js'),true);
  wp_localize_script('ndvn-broker-quick','ndvnBQ',['ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('ndvn_broker_quick')]);
  wp_enqueue_style('ndvn-broker-quick',self::asset('broker-quick.css'),[],self::ver('broker-quick.css'));
 }
 static function panel(){
  if(!is_user_logged_in())return;
  echo '<section class="ndvn-bq" aria-labelledby="ndvn-bq-title"><div class="ndvn-bq-head"><span class="ndvn-bq-bolt" aria-hidden="true">⚡</span><div><h2 id="ndvn-bq-title">Tạo tin nhanh</h2><p>Dán tin từ Zalo, Facebook, hệ thống tự điền form bên dưới.</p></div></div>';/* redesign-dang-tin: shorter intro */
  echo '<textarea data-bq-text rows="3" aria-label="Nội dung tin cần phân tích" placeholder="Dán nội dung từ Zalo, Facebook, tin nhắn…&#10;VD: Bán nhà 1 trệt 1 lầu hẻm ô tô P. Tam Long, Vũng Tàu. DT 5x20m, 3PN 2WC, sổ hồng riêng. Giá 3 tỷ 2. Chủ nhà: anh Minh 0903 123 456"></textarea>';
  echo '<div class="ndvn-bq-row"><label class="ndvn-bq-map"><span>📍 Link Google Maps / tọa độ <em>(không bắt buộc)</em></span><input type="text" data-bq-map inputmode="url" placeholder="https://maps.app.goo.gl/… hoặc 10.4876, 107.2125"></label></div>';
  echo '<div class="ndvn-bq-actions"><button type="button" class="ndvn-bq-go" data-bq-go>Phân tích &amp; điền form</button><label class="ndvn-bq-photo" data-bq-photo>📷 <span>Thêm ảnh</span> <b data-bq-photo-count></b><input type="file" class="ndvn-bq-file" accept="image/*" multiple data-bq-own aria-label="Chọn nhiều ảnh"></label></div>';
  echo '<div class="ndvn-bq-result" data-bq-result hidden></div></section>';
 }
 /** Thêm ô dán link Google Maps vào khung chọn vị trí (đăng & sửa tin). */
 static function map_link_field($html){
  $field='<div class="nd-map-link" data-map-link-box><label>Dán link Google Maps hoặc tọa độ<input type="text" data-map-link inputmode="url" placeholder="https://maps.app.goo.gl/… hoặc 10.4876, 107.2125"></label><button type="button" data-map-link-apply>Định vị</button><small data-map-link-msg aria-live="polite"></small></div>';
  return preg_replace('/(<div class="nd-map-actions">)/',$field.'$1',$html,1);
 }
 static function guard(){
  if(!is_user_logged_in()||!check_ajax_referer('ndvn_broker_quick','nonce',false))wp_send_json_error(['message'=>'Phiên đăng nhập đã hết hạn, hãy tải lại trang.'],403);
  $uid=get_current_user_id();$k='ndvn_bq_rate_'.$uid;$n=(int)get_transient($k);
  if($n>=60&&!current_user_can('manage_options'))wp_send_json_error(['message'=>'Bạn thao tác quá nhanh, vui lòng thử lại sau ít phút.'],429);
  set_transient($k,$n+1,10*MINUTE_IN_SECONDS);
 }
 /** Toạ độ từ chuỗi: tọa độ trực tiếp, link dài, hoặc link rút gọn (server mở link). */
 static function coords_from($s){
  $s=trim((string)$s);if($s==='')return null;
  $c=NDVN_Intake_Analyzer::coords(rawurldecode($s));if($c)return $c;
  if(preg_match('~https?://\S+~',$s,$m))return NDVN_Intake_Analyzer::resolve_map_link($m[0]);
  return null;
 }
 static function ajax_resolve_map(){
  self::guard();$c=self::coords_from(wp_unslash($_POST['link']??''));
  if(!$c)wp_send_json_error(['message'=>'Không đọc được vị trí từ link này. Trên Google Maps: chạm giữ vào miếng đất → Chia sẻ → Sao chép đường liên kết, rồi dán lại.'],422);
  wp_send_json_success(['lat'=>round($c[0],6),'lng'=>round($c[1],6)]);
 }
 static function ajax_analyze(){
  self::guard();
  $raw=sanitize_textarea_field(wp_unslash($_POST['text']??''));
  if(mb_strlen(trim($raw))<15)wp_send_json_error(['message'=>'Nội dung quá ngắn. Hãy dán nguyên văn bài đăng.'],422);
  wp_send_json_success(self::extract($raw,trim((string)wp_unslash($_POST['map']??''))));
 }
 /** Tách 1 bài đăng thành các ô của form đăng tin (dùng cho Đăng nhanh và Đăng nhiều tin). */
 static function extract($raw,$map=''){
  $a=NDVN_Intake_Analyzer::analyze($raw);
  if($map!==''){$c=self::coords_from($map);if($c){$a['lat']=$c[0];$a['lng']=$c[1];$a['geo_source']='Link bản đồ';}}
  // Tin của môi giới: bỏ hẳn SĐT trong mô tả (khách liên hệ qua nút Gọi/Zalo của tin).
  $desc=trim(preg_replace(['/\s*\[liên hệ [^\]]*\]/u','/[ \t]{2,}/u'],['',' '],$a['seo_desc']??''))?:trim(preg_replace(['/\s*\[liên hệ [^\]]*\]/u','/[ \t]{2,}/u'],['',' '],$a['public'])); // 3.38.9 mô tả chuẩn SEO
  $note=trim(($a['so_to']!==''||$a['so_thua']!==''?'Tờ '.($a['so_to']?:'?').' · Thửa '.($a['so_thua']?:'?'):'').($a['src_url']?"\nNguồn: ".$a['src_url']:'').(count($a['phones'])>1?"\nSĐT khác: ".implode(', ',array_slice($a['phones'],1)):''));
  $price=$a['price_text']!==''?NhaDep_AI_Quick_Intake::normalize_price($a['price_text']):'';
  $names=function($id,$tax){$t=$id?get_term((int)$id,$tax):null;return ($t&&!is_wp_error($t))?$t->name:'';};
  $doubts=array_values((array)($a['doubts']??[]));$loc_doubt=(bool)array_filter($doubts,function($d){return $d['field']==='Khu vực'&&!empty($d['options']);});
  return [
   'doubts'=>$doubts,
   'fields'=>['nd_title'=>$a['title'],'nd_description'=>$desc,'nd_transaction'=>(string)($a['transaction']?:''),'nd_type'=>(string)($a['type']?:''),'nd_location'=>(string)($a['province']?:''),'nd_ward_term'=>(string)($a['ward']?:''),
    'nd_price_text'=>$price,'nd_area'=>$a['area']?:'','nd_width'=>$a['width']??'','nd_length'=>$a['length']??'','nd_frontage'=>$a['frontage']??'','nd_road_width'=>$a['road_width']??'','nd_bedrooms'=>$a['bedrooms']?:'','nd_bathrooms'=>$a['bathrooms']?:'','nd_legal'=>$a['legal']??'','nd_address'=>$a['address']??'','nd_address_old'=>$a['address_old']??'','nd_residential_area'=>$a['residential_area']?:'','nd_agri_land'=>$a['agri_land']?'1':'','nd_floors'=>$a['floors']?:'','nd_house_state'=>$a['house_state']??'',
    'nd_private_owner_name'=>$a['src_name'],'nd_private_owner_phone'=>$a['src_phone'],'nd_private_owner_note'=>$note,'nd_lat'=>$a['lat']!==null?round($a['lat'],6):'','nd_lng'=>$a['lng']!==null?round($a['lng'],6):''],
   'summary'=>array_filter(['Nhu cầu'=>$names($a['transaction'],'nd_transaction'),'Loại'=>$names($a['type'],'nd_type'),'Khu vực'=>trim($names($a['ward'],'nd_location').($a['ward']&&$a['province']?', ':'').$names($a['province'],'nd_location')).(!$a['ward']&&!empty($a['address_old'])?' – ⚠ chọn phường/xã MỚI (tin ghi địa chỉ cũ)':'').(!empty($a['ward_learned'])?' (đổi từ địa chỉ cũ)':'').($loc_doubt?' – ⚠ cần xác nhận':''),'Giá'=>$price,'Diện tích'=>$a['area']?$a['area'].' m²':'','Phòng'=>trim(($a['bedrooms']?$a['bedrooms'].' PN ':'').($a['bathrooms']?$a['bathrooms'].' WC':'')),'Địa chỉ'=>$a['address']??'','Địa chỉ cũ'=>$a['address_old']??'','Thổ cư'=>$a['land_note']??'','Nhà trên đất'=>trim(($a['floors']?$a['floors'].' tầng':'').(class_exists('NDVN_Valuation')&&!empty($a['house_state'])?' · '.(NDVN_Valuation::STATES[$a['house_state']]??''):''),' ·'),'Pháp lý'=>$a['legal']??'','Chủ nhà (riêng tư)'=>trim($a['src_name'].' '.$a['src_phone']),'Vị trí bản đồ'=>$a['lat']!==null?($a['geo_source']?:'Đã định vị'):''],function($v,$k){return !in_array($k,['Phòng','Địa chỉ','Địa chỉ cũ','Nhà trên đất'],true)||$v!=='';},ARRAY_FILTER_USE_BOTH),
  ];
 }
 /** Admin: tải ảnh lên tin vừa nhập nhanh (thêm vào bộ ảnh, ảnh đầu làm ảnh đại diện). */
 static function ajax_upload(){
  $id=absint($_POST['id']??0);
  if(!$id||get_post_type($id)!=='nd_property'||!class_exists('NhaDep_AI_Quick_Intake')||!NhaDep_AI_Quick_Intake::can_use()||!check_ajax_referer('ndvn_qi_pin_'.$id,'nonce',false))wp_send_json_error(['message'=>'Không có quyền.'],403);
  if(empty($_FILES['photos'])||!is_array($_FILES['photos']['name']))wp_send_json_error(['message'=>'Chưa chọn ảnh.'],422);
  require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';
  $gallery=array_values(array_filter(array_map('absint',(array)get_post_meta($id,'_nd_gallery',true))));
  $files=$_FILES['photos'];$added=[];$errors=0;
  for($i=0;$i<count($files['name'])&&count($gallery)<20;$i++){
   if($files['error'][$i]!==UPLOAD_ERR_OK||$files['size'][$i]>10*MB_IN_BYTES){$errors++;continue;}
   $type=wp_check_filetype_and_ext($files['tmp_name'][$i],$files['name'][$i]);
   if(!in_array($type['type'],['image/jpeg','image/png','image/webp'],true)){$errors++;continue;}
   $_FILES['ndvn_one']=['name'=>$files['name'][$i],'type'=>$type['type'],'tmp_name'=>$files['tmp_name'][$i],'error'=>0,'size'=>$files['size'][$i]];
   $att=media_handle_upload('ndvn_one',$id,[],['test_form'=>false]);
   if(is_wp_error($att)){$errors++;continue;}
   $gallery[]=(int)$att;$added[]=['id'=>(int)$att,'thumb'=>wp_get_attachment_image_url($att,'thumbnail')];
  }
  if($gallery){update_post_meta($id,'_nd_gallery',$gallery);if(!has_post_thumbnail($id))set_post_thumbnail($id,$gallery[0]);}
  wp_send_json_success(['added'=>$added,'total'=>count($gallery),'errors'=>$errors]);
 }
}
NDVN_Broker_Quick::boot();
