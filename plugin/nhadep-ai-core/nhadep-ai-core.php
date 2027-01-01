<?php
/**
 * Plugin Name: NHADATVN.VN Core
 * Description: Quan ly bat dong san, bo loc, tiep nhan khach hang va dang tin cho WordPress.
 * Version: 3.50.0
 * Requires PHP: 7.4
 * Text Domain: nhadep-ai
 */
if (!defined('ABSPATH')) exit;
/** Chỉ nhận URL quay lại thuộc đúng domain website, tránh open redirect. */
function ndvn_safe_return_url($raw){
 if(!is_string($raw)||strlen($raw)>2048)return '';
 $raw=trim($raw);if($raw===''||preg_match('/[\x00-\x1F\x7F]/',$raw))return '';
 if(substr($raw,0,2)==='//')return '';
 if(substr($raw,0,1)==='/')$raw=home_url($raw);
 $parts=wp_parse_url($raw);$home=wp_parse_url(home_url('/'));
 if(!is_array($parts)||!is_array($home)||empty($parts['host'])||empty($home['host']))return '';
 if(strtolower($parts['host'])!==strtolower($home['host']))return '';
 if(!in_array(strtolower($parts['scheme']??''),['http','https'],true))return '';
 $safe=wp_validate_redirect($raw,'');
 return $safe ?: '';
}
function ndvn_account_login_url($target='',$save_id=0){
 $safe=ndvn_safe_return_url($target);$params=[];
 if($safe)$params['nd_return']=rawurlencode($safe);
 if($save_id && get_post_type($save_id)==='nd_property' && get_post_status($save_id)==='publish')$params['nd_save_id']=(int)$save_id;
 return $params?add_query_arg($params,home_url('/dang-nhap/')):home_url('/dang-nhap/');
}


/** Display names for existing pages and custom WordPress menus; no database rewrites. */
function ndvn_clean_public_route_titles(){
 return [
  'nhu-cau-cua-toi'=>'Nhu cầu tìm nhà đất của tôi',
  'khach-dang-tim'=>'Nhu cầu khách đang tìm kiếm',
 ];
}
add_filter('the_title',function($title,$post_id){
 if(is_admin() || !$post_id)return $title;
 $post=get_post($post_id);
 if(!$post || $post->post_type!=='page')return $title;
 $names=ndvn_clean_public_route_titles();
 return $names[$post->post_name]??$title;
},20,2);
add_filter('document_title_parts',function($parts){
 if(!is_page())return $parts;
 $page=get_queried_object();
 if(!$page || empty($page->post_name))return $parts;
 $names=ndvn_clean_public_route_titles();
 if(isset($names[$page->post_name]))$parts['title']=$names[$page->post_name];
 return $parts;
},20);
add_filter('wp_nav_menu_objects',function($items){
 if(!is_array($items))return $items;
 $names=ndvn_clean_public_route_titles();
 $base=trim((string)wp_parse_url(home_url('/'),PHP_URL_PATH),'/');
 foreach($items as $item){
  $url=isset($item->url)?(string)$item->url:'';
  $path=trim((string)wp_parse_url($url,PHP_URL_PATH),'/');
  if($base!=='' && strpos($path,$base.'/')===0)$path=substr($path,strlen($base)+1);
  if(isset($names[$path]))$item->title=$names[$path];
 }
 return $items;
},20);

// Load the compact listing layout after legacy dashboard CSS to prevent style regressions.
add_action('wp_enqueue_scripts',function(){
 if(!is_page(['tin-cua-toi','quan-ly-moi-gioi']))return;
 $file=__DIR__.'/assets/ndvn-listing-v352.css';
 if(is_readable($file))wp_enqueue_style('ndvn-listing-v352',plugins_url('assets/ndvn-listing-v352.css',__FILE__),[],(string)filemtime($file));
},999);

/* Scoped interface consistency; keep PHP business logic and legacy shortcodes unchanged. */
add_action('wp_enqueue_scripts',function(){
 if(!is_page(['dang-tin','sua-tin','tin-cua-toi','quan-ly-moi-gioi','khach-mua-cua-toi','tai-khoan','dieu-hanh','goi-thuong-mai','quyen-loi-cua-toi','goi-moi-gioi-cua-toi','dang-ky-goi-moi-gioi','luot-day-cua-toi','combo-day-tin']))return;
 $file=__DIR__.'/assets/ndvn-ui-unified.css';
 if(is_readable($file))wp_enqueue_style('ndvn-ui-unified',plugins_url('assets/ndvn-ui-unified.css',__FILE__),[],(string)filemtime($file));
},99);

/** Gõ tìm nhanh Tỉnh/Thành phố và Phường/Xã – không đổi ID địa phương. */
add_action('wp_enqueue_scripts',function(){
 // Small enhancement loaded site-wide because location selects also exist in shortcodes.
 $base=__DIR__.'/assets/';
 wp_enqueue_style('ndvn-location-quickpick',plugins_url('assets/location-quickpick.css',__FILE__),[],(string)filemtime($base.'location-quickpick.css'));
 wp_enqueue_script('ndvn-location-quickpick',plugins_url('assets/location-quickpick.js',__FILE__),[],(string)filemtime($base.'location-quickpick.js'),true);
},30);

/** Searchable province selector in Tools -> Nhập phường/xã (WordPress Admin). */
add_action('admin_enqueue_scripts',function($hook){
 if($hook!=='tools_page_nd-ward-import')return;
 $base=__DIR__.'/assets/';
 wp_enqueue_style('ndvn-location-quickpick',plugins_url('assets/location-quickpick.css',__FILE__),[],(string)filemtime($base.'location-quickpick.css'));
 wp_enqueue_script('ndvn-location-quickpick',plugins_url('assets/location-quickpick.js',__FILE__),[],(string)filemtime($base.'location-quickpick.js'),true);
});

final class NhaDep_AI_Core {
 const CPT='nd_property'; const LEAD='nd_lead';
 static function boot(){add_action('wp_enqueue_scripts',[__CLASS__,'enqueue_map']);add_action('wp_enqueue_scripts',[__CLASS__,'enqueue_wizard']);add_action('init',[__CLASS__,'register']);add_action('add_meta_boxes',[__CLASS__,'boxes']);add_action('save_post_'.self::CPT,[__CLASS__,'save'],10,2);add_shortcode('nd_submit',[__CLASS__,'submit_shortcode']);add_shortcode('nd_my_listings',[__CLASS__,'my_listings']);add_shortcode('nd_lead_form',[__CLASS__,'lead_form']);add_action('admin_post_nd_submit_property',[__CLASS__,'submit_property']);add_action('admin_post_nd_edit_property',[__CLASS__,'edit_property']);add_shortcode('nd_edit_listing',[__CLASS__,'edit_shortcode']);add_action('admin_post_nd_contact',[__CLASS__,'contact']);add_action('admin_post_nopriv_nd_contact',[__CLASS__,'contact']);add_filter('manage_'.self::CPT.'_posts_columns',[__CLASS__,'columns']);add_action('manage_'.self::CPT.'_posts_custom_column',[__CLASS__,'column'],10,2);}
 static function enqueue_wizard(){
  if(!is_page('dang-tin'))return;
  wp_enqueue_style('nd-listing-wizard',plugins_url('assets/listing-wizard.css',__FILE__),[],'3.19.2');/* redesign-dang-tin: cache bump */
  wp_enqueue_script('nd-listing-wizard',plugins_url('assets/listing-wizard.js',__FILE__),[],'3.19.2',true);
 }
 static function enqueue_map(){
  if(!is_page(['dang-tin','sua-tin']) && !is_singular(self::CPT))return;
  wp_enqueue_style('nd-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',[],'1.9.4');
  wp_enqueue_script('nd-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',[],'1.9.4',true);
  $dependencies=['nd-leaflet'];$google=false;
  $key=(string)get_option('ndvn_map_google_key','');
  if(is_page(['dang-tin','sua-tin'])&&get_option('ndvn_map_provider','osm')==='google' && preg_match('/^[A-Za-z0-9_-]{15,160}$/D',$key)){
   $url=add_query_arg(['key'=>$key,'v'=>'weekly'],'https://maps.googleapis.com/maps/api/js');
   wp_enqueue_script('ndvn-google-picker',$url,[],'weekly',true);
   $dependencies[]='ndvn-google-picker';$google=true;
  }
  wp_enqueue_script('nd-map',plugins_url('assets/map-picker.js',__FILE__),$dependencies,(string)filemtime(__DIR__.'/assets/map-picker.js'),true);
  wp_localize_script('nd-map','ndvnGeoPicker',['ajaxUrl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('ndvn_property_geocode'),'googleEnabled'=>$google]);
  wp_enqueue_style('nd-map-picker-mobile',plugins_url('assets/map-picker-mobile.css',__FILE__),[],(string)filemtime(__DIR__.'/assets/map-picker-mobile.css'));
  if(is_page('sua-tin'))wp_enqueue_script('nd-photo-order',plugins_url('assets/photo-order.js',__FILE__),[],'3.5.2',true);
 }
 static function register(){register_post_type(self::CPT,['labels'=>['name'=>'Bất động sản','singular_name'=>'Bất động sản','add_new_item'=>'Thêm nhà đất','edit_item'=>'Sửa nhà đất'],'public'=>true,'has_archive'=>true,'rewrite'=>['slug'=>'nha-dat'],'menu_icon'=>'dashicons-admin-home','show_in_rest'=>true,'supports'=>['title','editor','thumbnail','author','excerpt']]);register_post_type(self::LEAD,['labels'=>['name'=>'Khách quan tâm','singular_name'=>'Khách quan tâm'],'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'menu_icon'=>'dashicons-groups','supports'=>['title']]);foreach(['nd_type'=>'Loại nhà đất','nd_location'=>'Khu vực','nd_transaction'=>'Nhu cầu'] as $slug=>$label)register_taxonomy($slug,self::CPT,['label'=>$label,'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,'rewrite'=>['slug'=>$slug]]);}
 static function fields(){return ['price'=>['Giá (VNĐ)','number'],'area'=>['Diện tích (m²)','number'],'bedrooms'=>['Phòng ngủ','number'],'bathrooms'=>['Phòng tắm','number'],'address'=>['Địa chỉ','text'],'phone'=>['SĐT liên hệ','tel'],'legal'=>['Pháp lý (mô tả)','text'],'frontage'=>['Mặt tiền (m)','number'],'road_width'=>['Đường trước nhà (m)','number'],'width'=>['Chiều ngang (m)','number'],'length'=>['Chiều dài (m)','number'],'ward'=>['Phường / xã','text'],'province'=>['Tỉnh / thành phố','text']];}
 static function frontend_fields(){ $f=self::fields();unset($f['province'],$f['ward'],$f['price']);return $f;}
 static function location_fields($selected_province=0,$selected_ward=0){
  $terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'orderby'=>'name']);if(is_wp_error($terms))$terms=[];
  $html='<div class="nd-address-fields" data-nd-location-form><label>Tỉnh / thành phố *<select required name="nd_location" data-nd-province><option value="">Chọn tỉnh / thành</option>';
  foreach($terms as $t)if(!(int)$t->parent)$html.='<option value="'.esc_attr($t->term_id).'" '.selected($selected_province,$t->term_id,false).'>'.esc_html($t->name).'</option>';
  $html.='</select></label><label>Phường / xã<select name="nd_ward_term" data-nd-ward><option value="">Chọn phường/xã (nếu có dữ liệu)</option>';
  foreach($terms as $t)if((int)$t->parent)$html.='<option data-parent="'.esc_attr($t->parent).'" value="'.esc_attr($t->term_id).'" '.selected($selected_ward,$t->term_id,false).'>'.esc_html($t->name).'</option>';
  return $html.'</select><small>Danh sách phường/xã bổ sung theo nguồn địa giới hành chính được xác minh.</small></label></div>';
 }
 static function save_location($id){
  $province=isset($_POST['nd_location'])?absint($_POST['nd_location']):0;$ward=isset($_POST['nd_ward_term'])?absint($_POST['nd_ward_term']):0;
  if(!$province || !term_exists($province,'nd_location'))return false;
  $p=get_term($province,'nd_location');if(is_wp_error($p)||!$p||(int)$p->parent!==0)return false;
  $ids=[$province];$w=null;
  if($ward){$w=get_term($ward,'nd_location');if(is_wp_error($w)||!$w||(int)$w->parent!==$province)return false;$ids[]=$ward;}
  wp_set_object_terms($id,$ids,'nd_location');update_post_meta($id,'_nd_province',$p->name);
  if($w)update_post_meta($id,'_nd_ward',$w->name);else delete_post_meta($id,'_nd_ward');return true;
 }

 static function parse_price($input){
  $input=trim((string)$input);
  $input=function_exists('mb_strtolower')?mb_strtolower($input,'UTF-8'):strtolower($input);
  $input=preg_replace('/\s+/u',' ',$input);
  if($input===''||strlen($input)>190)return 0;
  // "3 tỷ 2" = 3,2 tỷ; "1 tỷ 290" = 1,29 tỷ (số lẻ sau 'tỷ' không kèm đơn vị).
  $input=preg_replace_callback('/^(\d+)\s*(tỷ|tỉ|ty|ti)\s*(\d{1,3})$/u',function($m){return $m[1].','.$m[3].' tỷ';},$input);
  // Đơn vị tiền tệ viết ở cuối, ví dụ: 1 tỷ 290 triệu đồng.
  $input=trim(preg_replace('/\s*(?:vnđ|vnd|đồng|₫|đ)\s*$/ui','',$input));
  // Cho phép ghi giá thuê kèm /tháng hoặc /năm mà không đổi cách lưu giá.
  $input=trim(preg_replace('~\s*/\s*(?:tháng|thang|năm|nam)\s*$~ui','',$input));
  if($input==='')return 0;
  $max=100000000000000;
  $units=['tỷ'=>[1000000000,3],'tỉ'=>[1000000000,3],'ty'=>[1000000000,3],'ti'=>[1000000000,3],
   'triệu'=>[1000000,2],'trieu'=>[1000000,2],'tr'=>[1000000,2],
   'nghìn'=>[1000,1],'ngàn'=>[1000,1],'nghin'=>[1000,1],'ngan'=>[1000,1],'k'=>[1000,1]];
  // Ví dụ: "1 tỷ 290 triệu", "1ty290tr", "1,29 tỷ" hoặc "104 triệu".
  $pattern='~([0-9]+(?:[.,][0-9]+)?)\s*(tỷ|tỉ|ty|ti|triệu|trieu|tr|nghìn|ngàn|nghin|ngan|k)(?=$|\s|[0-9])~ui';
  $total=0.0;$last_rank=4;$parts=0;$valid=true;
  $remaining=preg_replace_callback($pattern,function($m)use(&$total,&$last_rank,&$parts,&$valid,$units,$max){
   $unit=function_exists('mb_strtolower')?mb_strtolower($m[2],'UTF-8'):strtolower($m[2]);
   if(!isset($units[$unit])){$valid=false;return '';}
   [$multiplier,$rank]=$units[$unit];
   // Các đơn vị phải theo thứ tự: tỷ -> triệu -> nghìn, không được lặp.
   if($rank >= $last_rank){$valid=false;return '';}
   $last_rank=$rank;$parts++;
   $value=(float)str_replace(',','.',$m[1]);
   if(!is_finite($value)||$value<0){$valid=false;return '';}
   $total+=$value*$multiplier;
   if(!is_finite($total)||$total>$max)$valid=false;
   return '';
  },$input);
  if($remaining===null||!$valid)return 0;
  if($parts>0){
   if(trim($remaining)!==''||$total<=0)return 0;
   return (int)round($total);
  }
  // Nhập số VNĐ thuần: 1290000000 / 1.290.000.000 / 1,290,000,000 / 1 290 000 000.
  if(preg_match('/^[0-9]+$/D',$input))$total=(float)$input;
  elseif(preg_match('/^[0-9]{1,3}([., ])[0-9]{3}(?:\\1[0-9]{3})*$/D',$input))$total=(float)str_replace([',','.',' '],'',$input);
  else return 0;
  return is_finite($total)&&$total>0&&$total<=$max?(int)round($total):0;
 }
 static function entered_price($raw,$area){
  $raw=trim((string)$raw);
  $per_m2=(bool)preg_match('~(?:/|\btrên\s+|\bmỗi\s+|\bper\s*)\s*(?:1\s*)?(?:m²|m2|m\s*\^\s*2|mét\s*vuông)~ui',$raw);
  if(!$per_m2 && preg_match('~(?:triệu|trieu|tỷ|tỉ)\s*(?:m²|m2)~ui',$raw))$per_m2=true;
  $clean=$per_m2?preg_replace('~(?:/|\btrên\s+|\bmỗi\s+|\bper\s*)\s*(?:1\s*)?(?:m²|m2|m\s*\^\s*2|mét\s*vuông)~ui','',$raw):$raw;
  $amount=self::parse_price($clean);
  if($amount<=0)return ['valid'=>false,'total'=>0,'unit'=>0,'per_m2'=>$per_m2];
  if($per_m2){
   if(!is_numeric($area)||(float)$area<=0)return ['valid'=>false,'total'=>0,'unit'=>0,'per_m2'=>true];
   $total=$amount*(float)$area;
   if(!is_finite($total)||$total>100000000000000)return ['valid'=>false,'total'=>0,'unit'=>0,'per_m2'=>true];
   return ['valid'=>true,'total'=>(int)round($total),'unit'=>$amount,'per_m2'=>true];
  }
  return ['valid'=>true,'total'=>$amount,'unit'=>0,'per_m2'=>false];
 }
 static function price_ui($id=0){ /* redesign-dang-tin: shorter label + help */
  $mode=$id?get_post_meta($id,'_nd_price_display',true):'auto';
  if(!in_array($mode,['auto','total','per_m2','negotiable'],true))$mode='auto';
  $amount=$id?(float)get_post_meta($id,'_nd_price',true):0;
  if($id && get_post_meta($id,'_nd_price_input_unit',true)==='per_m2')$amount=(float)get_post_meta($id,'_nd_price_unit_amount',true);
  return '<div class="nd-price-ui"><label>Giá *<input name="nd_price_text" type="text" required inputmode="text" autocomplete="off" maxlength="90" value="'.esc_attr($id && $amount?((string)(int)$amount.(get_post_meta($id,'_nd_price_input_unit',true)==='per_m2'?'/m²':'')):'').'" placeholder="VD: 3 tỷ 200 triệu, 950 triệu"></label><label>Cách hiển thị giá<select name="nd_price_display">'.self::price_options($mode).'</select></label><p class="nd-field-help">Nhập 1,29 tỷ, 1.290.000.000 hoặc 104 triệu/m² (tự nhân diện tích). Tin cho thuê hiển thị /tháng.</p></div>';
 }
 static function price_options($selected){$html='';foreach(['auto'=>'Tự động theo nhu cầu','total'=>'Tổng giá','per_m2'=>'Giá trên m²','negotiable'=>'Giá thỏa thuận (không công khai số tiền)'] as $key=>$label)$html.='<option value="'.esc_attr($key).'" '.selected($key,$selected,false).'>'.esc_html($label).'</option>';return $html;}
 static function map_inputs($id=0){
  $lat=$id?get_post_meta($id,'_nd_lat',true):'';$lng=$id?get_post_meta($id,'_nd_lng',true):'';
  return apply_filters('ndvn_map_inputs_html','<section class="nd-map-picker" data-nd-map-picker><h3>Chọn vị trí bất động sản</h3><p class="nd-map-intro">Nhập địa chỉ và bấm <strong>Tìm theo địa chỉ</strong>, hoặc định vị điện thoại. Nếu vị trí gần đúng chưa chính xác, chạm bản đồ hoặc kéo ghim để chỉnh.</p><div class="nd-map-actions"><button type="button" data-map-geocode>Tìm theo địa chỉ</button><button type="button" data-map-geocode-area>Tìm theo phường/xã</button><button type="button" class="nd-map-locate" data-map-locate>Vị trí điện thoại</button></div><p class="nd-map-privacy">Tìm địa chỉ sẽ gửi nội dung địa chỉ đến nhà cung cấp bản đồ; chỉ bấm tìm nếu đồng ý. Vị trí điện thoại không nhất thiết là vị trí BĐS.</p><div class="nd-map-canvas" data-map-canvas role="application" aria-label="Chọn ghim vị trí nhà đất"></div><p class="nd-map-note" data-map-status role="status" aria-live="polite">Bấm nút tìm hoặc chạm bản đồ để đặt ghim. Không bắt buộc chọn ghim để đăng tin.</p><details class="nd-map-coordinate-details"><summary>Nhập tọa độ thủ công / khi bản đồ không tải</summary><div class="nd-map-fields"><label>Vĩ độ<input name="nd_lat" type="number" step="any" min="-90" max="90" value="'.esc_attr($lat).'" placeholder="10.345..."></label><label>Kinh độ<input name="nd_lng" type="number" step="any" min="-180" max="180" value="'.esc_attr($lng).'" placeholder="107.08..."></label></div></details><a data-map-external href="https://www.google.com/maps/" target="_blank" rel="noopener noreferrer">Mở tìm địa chỉ trên Google Maps ↗</a></section>');
 }
 static function save_extras($id){
  $raw=isset($_POST['nd_price_text'])?sanitize_text_field(wp_unslash($_POST['nd_price_text'])):'';
  $area=isset($_POST['nd_area'])?(float)wp_unslash($_POST['nd_area']):(float)get_post_meta($id,'_nd_area',true);
  $parsed=self::entered_price($raw,$area);if(!$parsed['valid'])return false;
  update_post_meta($id,'_nd_price',$parsed['total']);
  update_post_meta($id,'_nd_price_input_unit',$parsed['per_m2']?'per_m2':'total');
  if($parsed['per_m2'])update_post_meta($id,'_nd_price_unit_amount',$parsed['unit']);else delete_post_meta($id,'_nd_price_unit_amount');
  $mode=isset($_POST['nd_price_display'])?sanitize_key(wp_unslash($_POST['nd_price_display'])):'auto';
  if($mode==='auto' && $parsed['per_m2'])$mode='per_m2';
  update_post_meta($id,'_nd_price_display',in_array($mode,['auto','total','per_m2','negotiable'],true)?$mode:'auto');
  $lat=isset($_POST['nd_lat'])?trim((string)wp_unslash($_POST['nd_lat'])):'';
  $lng=isset($_POST['nd_lng'])?trim((string)wp_unslash($_POST['nd_lng'])):'';
  if($lat===''&&$lng===''){delete_post_meta($id,'_nd_lat');delete_post_meta($id,'_nd_lng');}
  elseif(is_numeric($lat)&&is_numeric($lng)&&(float)$lat>=-90&&(float)$lat<=90&&(float)$lng>=-180&&(float)$lng<=180){update_post_meta($id,'_nd_lat',round((float)$lat,6));update_post_meta($id,'_nd_lng',round((float)$lng,6));}
  else return false;
  return true;
 }
 static function boxes(){add_meta_box('nd_details','Thông tin bất động sản',[__CLASS__,'box'],self::CPT,'normal','high');add_meta_box('nd_lead_info','Thông tin khách liên hệ',[__CLASS__,'lead_box'],self::LEAD);}
 static function box($post){wp_nonce_field('nd_save','nd_save_nonce');foreach(self::fields() as $key=>$opts){$value=get_post_meta($post->ID,'_nd_'.$key,true);echo '<p><label for="nd_'.esc_attr($key).'">'.esc_html($opts[0]).'</label><br><input style="width:100%;max-width:480px" type="'.esc_attr($opts[1]).'" step="any" id="nd_'.esc_attr($key).'" name="nd_'.esc_attr($key).'" value="'.esc_attr($value).'" /></p>';}}
 static function lead_box($post){foreach(['property'=>'Tin','name'=>'Tên','phone'=>'SĐT','message'=>'Nội dung','consent'=>'Đồng ý liên hệ'] as $key=>$label){$v=get_post_meta($post->ID,'_nd_'.$key,true);if($key==='property' && $v)$v=get_the_title((int)$v).' (#'.(int)$v.')';echo '<p><strong>'.esc_html($label).':</strong> '.esc_html($v).'</p>';}}
 static function clean($key,$value){if(in_array($key,['price','area','bedrooms','bathrooms','frontage','road_width','width','length'],true))return max(0,(float)$value);return sanitize_text_field((string)$value);}
 static function save($id,$post){if(!isset($_POST['nd_save_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_save_nonce'])),'nd_save') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post',$id))return;foreach(self::fields() as $key=>$v)if(isset($_POST['nd_'.$key]))update_post_meta($id,'_nd_'.$key,self::clean($key,wp_unslash($_POST['nd_'.$key])));}
 static function message($kind){if(!empty($_GET['nd_auto'])&&class_exists('NDVN_Auto_Review')){$h=NDVN_Auto_Review::notice();if($h!=='')return $h;}if(!empty($_GET['nd_notice'])){ $key=sanitize_key(wp_unslash($_GET['nd_notice']));$messages=['sent'=>'Đã tiếp nhận yêu cầu. Chúng tôi sẽ liên hệ khi có thể.','submitted'=>'Tin đã được lưu thành công và đang chờ duyệt.','published'=>'Tin đã được lưu và công khai thành công.','invalid'=>'Thông tin không hợp lệ. Vui lòng thử lại.','slow'=>'Bạn gửi yêu cầu quá nhanh. Vui lòng thử sau.','quota'=>(class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::quota_text():'Bạn đã đạt giới hạn số tin.'),'updated'=>'Đã lưu tin. Tin công khai được chuyển chờ duyệt lại; tin tạm ẩn vẫn được giữ ẩn.'];if(isset($messages[$key]))return '<div class="nd-alert" role="status">'.esc_html($messages[$key]).'</div>';}return '';}
 static function submit_shortcode(){
  /* redesign-dang-tin: richer logged-out gate, same links */
  if(!is_user_logged_in())return '<div class="nd-panel nd-submit-gate"><span class="nd-submit-gate-icon" aria-hidden="true">+</span><h2>Đăng nhập để đăng tin</h2><p>Đăng tin bán hoặc cho thuê nhà đất miễn phí, quản lý tin và nhận liên hệ của khách ngay trên điện thoại.</p><ul class="nd-submit-gate-list"><li>Đăng tin trong 5 bước ngắn</li><li>Dán nội dung từ Zalo, hệ thống tự điền</li><li>Theo dõi lượt xem và khách liên hệ</li></ul><p class="nd-submit-gate-actions"><a class="nd-btn" href="'.esc_url(add_query_arg('redirect_to',rawurlencode(home_url('/dang-tin/')),ndvn_account_login_url(home_url('/dang-tin/')))).'">Đăng nhập</a> <a class="nd-btn nd-btn-ghost" href="'.esc_url(add_query_arg('nd_return',rawurlencode(home_url('/dang-tin/')),home_url('/dang-ky/'))).'">Tạo tài khoản miễn phí</a></p></div>'; /* fix-qa: login/register return to /dang-tin/ */
  $uid=get_current_user_id();
  if(class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::allows_new_listing($uid)){
   return self::message('property').'<div class="nd-panel"><h3>Đã sử dụng hết hạn mức đăng tin</h3><p>Tài khoản của bạn đã đạt hạn mức '.(int)NhaDep_AI_Commercial_Plans::listing_limit($uid).' tin đang hiển thị hoặc chờ duyệt. Các tin đã đăng không bị xóa; để đăng thêm, hãy quản lý tin hiện có hoặc đăng ký gói phù hợp.</p><p><a class="nd-btn" href="'.esc_url(home_url('/tin-cua-toi/')).'">Quản lý tin</a> <a class="nd-btn" href="'.esc_url(home_url('/goi-thuong-mai/')).'">Xem gói đăng tin</a></p></div>';
  }
  /* fix-qa: one-time form token per render (stored per user, consumed on successful submit) to reject replays. */
  $nd_tokens=get_user_meta($uid,'_nd_submit_tokens',true);if(!is_array($nd_tokens))$nd_tokens=[];
  $nd_tokens=array_filter($nd_tokens,function($t){return (int)$t>time()-DAY_IN_SECONDS;});
  $nd_form_token=wp_generate_password(24,false,false);$nd_tokens[$nd_form_token]=time();
  if(count($nd_tokens)>10)$nd_tokens=array_slice($nd_tokens,-10,null,true);
  update_user_meta($uid,'_nd_submit_tokens',$nd_tokens);
  ob_start();echo self::message('property');
  if(class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::open() && !NhaDep_AI_Commercial_Plans::active_membership($uid) && NhaDep_AI_Commercial_Plans::listing_limit($uid)===NhaDep_AI_Commercial_Plans::free_limit())echo '<p class="nd-alert">Quyền lợi miễn phí: tối đa '.(int)NhaDep_AI_Commercial_Plans::free_limit().' tin đang hiển thị hoặc chờ duyệt, không bao gồm đẩy tin, VIP và lượt kết nối môi giới.</p>'; ?>
  <?php /* redesign-dang-tin: 2-column shell (form + tips/preview aside) */ ?><div class="nd-submit-shell"><div class="nd-submit-main">
  <?php do_action('ndvn_listing_wizard_before'); ?>
  <form class="nd-form nd-property-form nd-wizard" data-nd-wizard method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
   <input type="hidden" name="action" value="nd_submit_property"><?php wp_nonce_field('nd_submit_property','nd_nonce'); ?><input type="hidden" name="nd_form_token" value="<?php echo esc_attr($nd_form_token); /* fix-qa */ ?>">
   <header class="nd-wizard-header"><h2>Đăng tin bất động sản</h2>
   <nav class="nd-wizard-progress" aria-label="Tiến trình đăng tin">
   <?php foreach(['Cơ bản','Giá','Vị trí','Hình ảnh','Xem lại'] as $i=>$label)/* redesign-dang-tin: short labels */echo '<button type="button" class="nd-wizard-progress-item" data-step-jump="'.(int)$i.'" aria-current="'.($i===0?'step':'false').'"><span>'.($i+1).'</span><small>'.esc_html($label).'</small></button>'; ?>
   </nav></header>
   <section class="nd-wizard-step" data-step="0" aria-labelledby="nd-step-title-0"><h3 id="nd-step-title-0">1. Thông tin bất động sản</h3><p class="nd-step-hint">Chọn nhu cầu, loại nhà đất và mô tả ngắn gọn.</p>
    <div class="nd-wizard-grid"><label class="nd-wizard-wide">Tiêu đề *<input required minlength="8" maxlength="180" name="nd_title" placeholder="Ví dụ: Nhà phố 2 tầng, hẻm ô tô, phường Bà Rịa"></label>
    <label>Loại bất động sản *<select required name="nd_type"><option value="">Chọn loại nhà đất</option><?php $terms=get_terms(['taxonomy'=>'nd_type','hide_empty'=>false]);if(!is_wp_error($terms))foreach($terms as $t)echo '<option value="'.(int)$t->term_id.'">'.esc_html($t->name).'</option>'; ?></select></label>
    <label>Nhu cầu *<select required name="nd_transaction"><option value="">Chọn nhu cầu</option><?php $terms=get_terms(['taxonomy'=>'nd_transaction','hide_empty'=>false]);if(!is_wp_error($terms))foreach($terms as $t)echo '<option value="'.(int)$t->term_id.'">'.esc_html($t->name).'</option>'; ?></select></label>
    <label class="nd-wizard-wide">Mô tả *<textarea required minlength="15" name="nd_description" rows="5" maxlength="10000" placeholder="Ưu điểm vị trí, hiện trạng, tiện ích xung quanh..."></textarea></label></div>
   </section>
   <section class="nd-wizard-step" data-step="1" hidden aria-labelledby="nd-step-title-1"><h3 id="nd-step-title-1">2. Giá và diện tích</h3><p class="nd-step-hint">Chỉ giá và diện tích là bắt buộc.</p>
    <div class="nd-wizard-grid"><?php echo self::price_ui(); ?>
    <label>Diện tích (m²) *<input type="number" required min="0.01" max="100000000" step="any" name="nd_area" placeholder="Ví dụ: 120"></label>
    <?php foreach(['width','length','frontage','road_width','bedrooms','bathrooms'] as $key){$field=self::fields()[$key];echo '<label>'.esc_html($field[0]).'<input type="number" min="0" step="any" name="nd_'.esc_attr($key).'" placeholder="Không bắt buộc"></label>';} if(class_exists('NDVN_Valuation'))echo NDVN_Valuation::field_html(0,'nd_'); ?></div>
   </section>
   <section class="nd-wizard-step" data-step="2" hidden aria-labelledby="nd-step-title-2"><h3 id="nd-step-title-2">3. Địa chỉ và vị trí trên bản đồ</h3><p class="nd-step-hint">Chọn tỉnh/thành, phường/xã. Ghim bản đồ không bắt buộc.</p>
    <?php echo self::location_fields(); ?><div class="nd-wizard-grid">
    <?php foreach(['address','legal','phone'] as $key){$field=self::fields()[$key];echo '<label>'.esc_html($field[0]).'<input type="'.esc_attr($field[1]).'" name="nd_'.esc_attr($key).'" placeholder="'.($key==='address'?'Số nhà, tên đường...':'Không bắt buộc').'"></label>';} ?></div>
    <?php echo self::map_inputs(); ?>
    <?php echo NhaDep_AI_Verification::owner_fields(); ?>
   </section>
   <section class="nd-wizard-step" data-step="3" hidden aria-labelledby="nd-step-title-3"><h3 id="nd-step-title-3">4. Hình ảnh nhà đất</h3><p class="nd-step-hint">Ảnh rõ nét giúp tin được quan tâm hơn.</p>
    <?php /* redesign-dang-tin: styled dropzone, native input stays (transparent, covers the zone) */ ?><label class="nd-wizard-upload"><span class="nd-upload-icon" aria-hidden="true">📷</span><span class="nd-upload-title">Chọn ảnh từ thiết bị</span><span class="nd-upload-sub">Chọn nhiều ảnh một lúc, bấm lại để thêm · tối đa 15 ảnh, tự nén ảnh điện thoại</span><input type="file" name="nd_images[]" accept="image/*" multiple data-accumulate data-max="15"></label>
    <p class="nd-step-hint nd-photo-order-hint">Dùng nút ← → dưới ảnh để đổi thứ tự. Ảnh số 1 là ảnh đại diện.</p><input type="hidden" name="nd_photo_order" value="" data-photo-order><div class="nd-wizard-photos" data-photo-preview aria-live="polite"></div>
   </section>
   <section class="nd-wizard-step" data-step="4" hidden aria-labelledby="nd-step-title-4"><h3 id="nd-step-title-4">5. Xem lại và đăng tin</h3><p class="nd-step-hint">Kiểm tra lại, có thể quay về bước trước để sửa.</p>
    <div class="nd-wizard-review" data-nd-review aria-live="polite"></div>
    <p class="nd-wizard-policy">Sau khi gửi, tin được chuyển đến Dashboard quản lý. Tài khoản được Admin cấp quyền tự duyệt sẽ được đăng tự động.</p>
   </section>
   <div class="nd-wizard-error" role="alert" hidden data-wizard-error></div>
   <footer class="nd-wizard-actions"><button type="button" class="nd-wizard-back" data-wizard-prev hidden aria-label="Quay lại bước trước">← <span>Quay lại</span></button><span data-step-count>Bước 1/5</span><button type="button" class="nd-wizard-next" data-wizard-next>Tiếp tục →</button><?php /* redesign-dang-tin: submit lives in the sticky bar, shown on step 5 by listing-wizard.js */ ?><button type="submit" class="nd-wizard-submit" data-nd-submit hidden>Đăng tin <span aria-hidden="true">→</span></button></footer>
  </form></div>
  <aside class="nd-submit-aside" aria-label="Xem trước và mẹo đăng tin">
   <div class="nd-live-card" data-nd-live-preview><div class="nd-live-thumb" data-live-thumb><span>Ảnh đại diện</span></div><div class="nd-live-body"><small>Xem trước tin</small><strong data-live="nd_title">Tiêu đề tin của bạn</strong><b data-live="nd_price_text">Giá</b><span data-live="meta">Diện tích · Khu vực</span></div></div>
   <div class="nd-tips"><h3>Mẹo để tin được quan tâm</h3><ul><li>Tiêu đề nêu loại nhà, điểm nổi bật và khu vực.</li><li>Giá rõ ràng, ví dụ “3,2 tỷ” hoặc “12 triệu/tháng”.</li><li>Ảnh ngang, đủ sáng; ảnh đầu tiên là ảnh đại diện.</li><li>Đặt ghim bản đồ giúp khách tìm “gần tôi”.</li></ul></div>
  </aside></div>
  <?php return ob_get_clean();
 }
 static function submit_property(){
  if(!is_user_logged_in() || empty($_POST['nd_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_nonce'])),'nd_submit_property'))wp_die('Không nhận được dữ liệu gửi tin hợp lệ. Có thể phiên đăng nhập đã hết hạn hoặc tổng dung lượng ảnh vượt giới hạn máy chủ. Vui lòng quay lại, giảm dung lượng ảnh và thử lại.',403);
  /* fix-qa: atomic per-user submit lock (INSERT IGNORE on wp_options, stale after 2 min), released on every exit path via shutdown. */
  global $wpdb;$nd_uid=get_current_user_id();$nd_lock='nd_submit_lock_'.$nd_uid;$nd_now=time();$nd_mine=$nd_now.'|'.wp_generate_password(12,false,false);
  $nd_got=(int)$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$nd_lock,$nd_mine))===1;
  if(!$nd_got){
   $nd_old=(string)$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$nd_lock));
   if($nd_old!==''&&(int)$nd_old<$nd_now-120)$nd_got=(int)$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",$nd_mine,$nd_lock,$nd_old))===1;
   elseif($nd_old==='')$nd_got=(int)$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$nd_lock,$nd_mine))===1;
  }
  if(!$nd_got)self::redirect('slow');
  $nd_release=function()use($wpdb,$nd_lock,$nd_mine){$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$nd_lock,$nd_mine));wp_cache_delete($nd_lock,'options');};
  register_shutdown_function($nd_release);
  /* fix-qa: one-time form token; a replay of an already-submitted form is rejected. */
  $nd_token=isset($_POST['nd_form_token'])&&is_string($_POST['nd_form_token'])?preg_replace('/[^A-Za-z0-9]/','',(string)wp_unslash($_POST['nd_form_token'])):'';
  $nd_tokens=get_user_meta($nd_uid,'_nd_submit_tokens',true);if(!is_array($nd_tokens))$nd_tokens=[];
  $nd_used=get_user_meta($nd_uid,'_nd_submit_tokens_used',true);if(!is_array($nd_used))$nd_used=[];
  if($nd_token!==''&&isset($nd_used[$nd_token])){wp_safe_redirect(add_query_arg('nd_listing_result','duplicate',home_url('/tin-cua-toi/')));exit;}
  if($nd_token===''||!isset($nd_tokens[$nd_token]))self::redirect('invalid');
  $title=isset($_POST['nd_title'])?sanitize_text_field(wp_unslash($_POST['nd_title'])):'';
  $desc=isset($_POST['nd_description'])?wp_kses_post(wp_unslash($_POST['nd_description'])):'';
  $province=isset($_POST['nd_location'])?absint($_POST['nd_location']):0;
  $type=isset($_POST['nd_type'])?absint($_POST['nd_type']):0;
  $transaction=isset($_POST['nd_transaction'])?absint($_POST['nd_transaction']):0;
  $area=isset($_POST['nd_area'])?(float)wp_unslash($_POST['nd_area']):0;
  $price_data=self::entered_price(isset($_POST['nd_price_text'])?sanitize_text_field(wp_unslash($_POST['nd_price_text'])):'',$area);$price=$price_data['total'];
  if(mb_strlen($title)<8 || mb_strlen(wp_strip_all_tags($desc))<15 || !$province || !$type || !$transaction || $price<=0 || $area<=0)self::redirect('invalid');
  $p=get_term($province,'nd_location');$t=get_term($type,'nd_type');$tx=get_term($transaction,'nd_transaction');
  if(!$p||is_wp_error($p)||(int)$p->parent!==0||!$t||is_wp_error($t)||!$tx||is_wp_error($tx))self::redirect('invalid');
  $ward=isset($_POST['nd_ward_term'])?absint($_POST['nd_ward_term']):0;
  if($ward){$w=get_term($ward,'nd_location');if(!$w||is_wp_error($w)||(int)$w->parent!==$province)self::redirect('invalid');}
  $uid=get_current_user_id();if(class_exists('NhaDep_AI_Commercial_Plans')&&!NhaDep_AI_Commercial_Plans::allows_new_listing($uid))self::redirect('quota');if(get_transient('nd_submit_'.$uid))self::redirect('slow');
  $auto=get_user_meta($uid,'nd_auto_approve',true)==='1';
  $id=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'pending','post_title'=>mb_substr($title,0,180),'post_content'=>$desc,'post_author'=>$uid],true);
  if(is_wp_error($id)||!$id)self::redirect('invalid');
  /* fix-qa: consume the form token right after the insert succeeds. */
  unset($nd_tokens[$nd_token]);update_user_meta($uid,'_nd_submit_tokens',$nd_tokens);
  $nd_used[$nd_token]=(int)$id;if(count($nd_used)>20)$nd_used=array_slice($nd_used,-20,null,true);update_user_meta($uid,'_nd_submit_tokens_used',$nd_used);
  set_transient('nd_submit_'.$uid,1,30);
  foreach(self::frontend_fields() as $key=>$field)if(isset($_POST['nd_'.$key]))update_post_meta($id,'_nd_'.$key,self::clean($key,wp_unslash($_POST['nd_'.$key])));
  self::save_extras($id);self::save_location($id);NhaDep_AI_Verification::save_owner($id);wp_set_object_terms($id,[$type],'nd_type');wp_set_object_terms($id,[$transaction],'nd_transaction');
  self::receive_images($id);
  if($auto)wp_update_post(['ID'=>$id,'post_status'=>'publish']);
  $nd_release(); /* fix-qa */
  if(!$auto)wp_mail(get_option('admin_email'),'Tin bất động sản đang chờ duyệt','Tin mới #'.$id.' cần duyệt.');
  wp_safe_redirect(add_query_arg(['nd_notice'=>$auto?'published':'submitted','nd_id'=>$id],home_url('/tin-cua-toi/')));exit;
 }
 static function redirect($message){$url=wp_get_referer()?:home_url('/');$url=preg_replace('/#.*$/','',$url);$anchor=!empty($_POST['nd_property_id'])?'#nd-contact-property':'';wp_safe_redirect(add_query_arg('nd_notice',$message,$url).$anchor);exit;} /* fix-qa: quay lại đúng khung liên hệ để khách thấy thông báo */
 static function lead_form($atts){$atts=shortcode_atts(['id'=>get_the_ID()],$atts);$id=absint($atts['id']);if(get_post_type($id)!==self::CPT||get_post_status($id)!=='publish')return '';ob_start();echo self::message('contact');?><form class="nd-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post"><h3>Nhận tư vấn bất động sản</h3><input type="hidden" name="action" value="nd_contact"><input type="hidden" name="nd_property_id" value="<?php echo esc_attr($id); ?>"><?php wp_nonce_field('nd_contact_'.$id,'nd_nonce');?><label>Họ tên *<input name="nd_name" required maxlength="100"></label><label>Điện thoại *<input name="nd_phone" required type="tel" pattern="[0-9+(). -]{9,18}" maxlength="18"></label><label>Yêu cầu<textarea name="nd_message" maxlength="1000" rows="3"></textarea></label><label class="nd-consent"><input required type="checkbox" name="nd_consent" value="1"> Tôi đồng ý để nền tảng chuyển tên, số điện thoại và nội dung yêu cầu cho người đăng tin nhằm liên hệ tư vấn về bất động sản này. Vui lòng đọc chính sách quyền riêng tư của website.</label><div class="nd-hp" aria-hidden="true"><label>Website<input name="nd_website" tabindex="-1" autocomplete="off"></label></div><button type="submit">Gửi yêu cầu tư vấn</button></form><?php return ob_get_clean();}
 static function contact(){ $id=isset($_POST['nd_property_id'])?absint($_POST['nd_property_id']):0;if(!$id||get_post_type($id)!==self::CPT||get_post_status($id)!=='publish'||empty($_POST['nd_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_nonce'])),'nd_contact_'.$id)||empty($_POST['nd_consent'])||!empty($_POST['nd_website']))self::redirect('invalid');$name=isset($_POST['nd_name'])?sanitize_text_field(wp_unslash($_POST['nd_name'])):'';$phone=isset($_POST['nd_phone'])?sanitize_text_field(wp_unslash($_POST['nd_phone'])):'';$message=isset($_POST['nd_message'])?sanitize_textarea_field(wp_unslash($_POST['nd_message'])):'';if(strlen($name)<2||!preg_match('/^[0-9+(). \-]{9,18}$/',$phone))self::redirect('invalid');$key='nd_contact_'.md5($id.'|'.$phone);if(get_transient($key))self::redirect('slow');$lead=wp_insert_post(['post_type'=>self::LEAD,'post_status'=>'private','post_title'=>'Yêu cầu: '.$name.' — '.current_time('Y-m-d H:i')],true);if(is_wp_error($lead))self::redirect('invalid');foreach(['property'=>$id,'name'=>$name,'phone'=>$phone,'message'=>$message,'consent'=>'Có','owner_share_consent'=>'1'] as $k=>$v)update_post_meta($lead,'_nd_'.$k,$v);set_transient($key,1,300);do_action('nd_property_lead_created',$lead,$id);$agent=get_userdata((int)get_post_field('post_author',$id));if($agent && is_email($agent->user_email))wp_mail($agent->user_email,'Có khách quan tâm tin nhà đất #'.$id,'Có yêu cầu mới cho tin #'.$id.'. Đăng nhập vào bảng quản lý môi giới để xem thông tin và xử lý.');wp_mail(get_option('admin_email'),'Khách quan tâm nhà đất #'.$id,'Khách mới: '.$name.' — '.$phone.' — Tin #'.$id.'; Xem trong quản trị WordPress.');self::redirect('sent');}
 static function receive_images($post_id,$existing=[]){
  if(empty($_FILES['nd_images']) || !is_array($_FILES['nd_images']['name'])){if($existing){set_post_thumbnail($post_id,$existing[0]);update_post_meta($post_id,'_nd_gallery',$existing);}else{delete_post_thumbnail($post_id);delete_post_meta($post_id,'_nd_gallery');}return $existing;}
  if(!function_exists('media_handle_sideload')){require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';}
  $files=$_FILES['nd_images'];$image_ids=array_values(array_map('absint',$existing));$count=min(max(0,15-count($image_ids)),count($files['name']));
  for($i=0;$i<$count;$i++){
   $error=(int)($files['error'][$i]??UPLOAD_ERR_NO_FILE);if($error!==UPLOAD_ERR_OK)continue;
   $size=(int)($files['size'][$i]??0);if($size<1||$size>15*1024*1024)continue;
   $name=sanitize_file_name((string)$files['name'][$i]);$tmp=$files['tmp_name'][$i];
   if(!is_uploaded_file($tmp))continue;
   $check=wp_check_filetype_and_ext($tmp,$name,['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp']);
   if(empty($check['type']) || !in_array($check['type'],['image/jpeg','image/png','image/webp'],true))continue;
   $file=['name'=>$name,'type'=>$check['type'],'tmp_name'=>$tmp,'error'=>0,'size'=>$size];
   $att=media_handle_sideload($file,$post_id);if(!is_wp_error($att))$image_ids[]=(int)$att;
  }
  // Order uploaded images from the wizard, using only valid indices. Existing IDs remain authoritative.
  if(isset($_POST['nd_photo_order']) && is_scalar($_POST['nd_photo_order'])){
   $raw=sanitize_text_field(wp_unslash($_POST['nd_photo_order']));
   $indices=array_filter(explode(',',$raw),function($v){return preg_match('/^\d+$/',$v);});
   $start=count($existing);$added=array_slice($image_ids,$start);$sorted=[];
   foreach($indices as $index){$n=(int)$index;if(isset($added[$n])&&!in_array($added[$n],$sorted,true))$sorted[]=$added[$n];}
   foreach($added as $aid)if(!in_array($aid,$sorted,true))$sorted[]=$aid;
   $image_ids=array_merge(array_slice($image_ids,0,$start),$sorted);
  }
  if($image_ids){set_post_thumbnail($post_id,$image_ids[0]);update_post_meta($post_id,'_nd_gallery',$image_ids);}else{delete_post_thumbnail($post_id);delete_post_meta($post_id,'_nd_gallery');}
  return $image_ids;
 }
 static function edit_shortcode(){
  $id=isset($_GET['nd_edit'])?absint($_GET['nd_edit']):0;
  if(!is_user_logged_in()){$back=$id?add_query_arg('nd_edit',$id,home_url('/sua-tin/')):home_url('/sua-tin/');return class_exists('NhaDep_AI_Listing_Actions')?NhaDep_AI_Listing_Actions::login_card($back,'Đăng nhập để sửa tin','Bạn cần đăng nhập bằng tài khoản đã đăng tin để chỉnh sửa.'):'<p>Vui lòng <a href="'.esc_url(ndvn_account_login_url($back)).'">đăng nhập</a> để chỉnh sửa.</p>';} /* fix-qa: login card with return link */
  $post=get_post($id);
  if(!$post || $post->post_type!==self::CPT || (int)$post->post_author!==get_current_user_id())return '<p>Không tìm thấy tin thuộc tài khoản của bạn.</p>';
  if(in_array(get_post_meta($id,'_nd_closed',true),['sold','rented'],true))return '<div class="nd-panel nd-alert" role="status"><strong>Tin đã đánh dấu '.(get_post_meta($id,'_nd_closed',true)==='sold'?'đã bán':'đã cho thuê').', không thể sửa.</strong><p>Muốn đăng lại, hãy vào <a href="'.esc_url(add_query_arg(['nd_status'=>'closed'],home_url('/tin-cua-toi/'))).'">Tin của tôi</a>, bấm ⋯ rồi chọn <b>Mở lại / gửi duyệt</b>.</p></div>'; /* fix-qa: closed listings are read-only */
  if(!in_array($post->post_status,['publish','pending','draft'],true))return '<p>Tin không thể sửa ở trạng thái này.</p>';
  ob_start();echo self::message('edit');
  echo '<form class="nd-form" method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'">';
  echo '<input type="hidden" name="action" value="nd_edit_property"><input type="hidden" name="nd_id" value="'.esc_attr($id).'">';wp_nonce_field('nd_edit_property_'.$id,'nd_nonce');
  echo '<label>Tiêu đề *<input required minlength="8" maxlength="180" name="nd_title" value="'.esc_attr($post->post_title).'"></label>';
  echo '<label>Mô tả *<textarea required minlength="15" maxlength="10000" name="nd_description" rows="7">'.esc_textarea($post->post_content).'</textarea></label>';
  echo self::price_ui($id);
  foreach(self::frontend_fields() as $key=>$field)echo '<label>'.esc_html($field[0]).'<input name="nd_'.esc_attr($key).'" type="'.esc_attr($field[1]).'" step="any" value="'.esc_attr(get_post_meta($id,'_nd_'.$key,true)).'"></label>';if(class_exists('NDVN_Valuation'))echo NDVN_Valuation::field_html($id,'nd_');
  foreach(['nd_type'=>'Loại bất động sản','nd_transaction'=>'Nhu cầu'] as $tax=>$label){
   $current=wp_get_object_terms($id,$tax,['fields'=>'ids']);$selected=(!is_wp_error($current)&&$current)?(int)$current[0]:0;
   $terms=get_terms(['taxonomy'=>$tax,'hide_empty'=>false]);echo '<label>'.esc_html($label).'<select required name="'.esc_attr($tax).'"><option value="">Chọn mục</option>';
   if(!is_wp_error($terms))foreach($terms as $term)echo '<option value="'.(int)$term->term_id.'" '.selected($selected,$term->term_id,false).'>'.esc_html($term->name).'</option>';echo '</select></label>';
  }
  $current=wp_get_object_terms($id,'nd_location',['fields'=>'all']);$province=0;$ward=0;
  if(!is_wp_error($current))foreach($current as $term){if((int)$term->parent)$ward=(int)$term->term_id;else $province=(int)$term->term_id;}
  echo self::location_fields($province,$ward);echo self::map_inputs($id);echo NhaDep_AI_Verification::owner_fields($id);
  $photos=(array)get_post_meta($id,'_nd_gallery',true);$photos=array_filter(array_map('absint',$photos));
  if($photos){echo '<fieldset class="nd-photo-editor"><legend>Sắp xếp ảnh hiện tại – ảnh đầu tiên là ảnh đại diện</legend><input type="hidden" name="nd_gallery_order" data-gallery-order value="'.esc_attr(implode(',',$photos)).'"><div class="nd-photo-list" data-gallery-sort>';foreach($photos as $photo){if(get_post_type($photo)!=='attachment')continue;echo '<div class="nd-photo-item" data-photo-id="'.(int)$photo.'">'.wp_get_attachment_image($photo,'thumbnail').'<div class="nd-photo-order-buttons"><button type="button" data-move-photo="up" aria-label="Đưa ảnh lên trước">←</button><button type="button" data-move-photo="down" aria-label="Đưa ảnh xuống sau">→</button></div><label><input type="checkbox" name="nd_remove_images[]" value="'.(int)$photo.'"> Gỡ ảnh</label></div>';}echo '</div></fieldset>';}
  if($photos&&class_exists('NDVN_Photo_Redact'))echo NDVN_Photo_Redact::link($id);
  echo '<label>Thêm ảnh mới (tối đa 15 ảnh tổng cộng · ảnh điện thoại được tự nén)<input name="nd_images[]" type="file" accept="image/*" multiple data-accumulate data-max="15"></label>';
  echo '<p>Thay đổi tin công khai sẽ được gửi duyệt lại. Tin đang tạm ẩn sẽ tiếp tục ẩn cho đến khi bạn chọn Đăng lại.</p><button type="submit">Lưu thay đổi</button></form>';
  return ob_get_clean();
 }
 static function edit_property(){
  $id=isset($_POST['nd_id'])?absint($_POST['nd_id']):0;
  if(!is_user_logged_in()||!$id||get_post_type($id)!==self::CPT||(int)get_post_field('post_author',$id)!==get_current_user_id()||!in_array(get_post_status($id),['publish','pending','draft'],true)||empty($_POST['nd_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_nonce'])),'nd_edit_property_'.$id))wp_die('Yêu cầu không hợp lệ',403);
  if(in_array(get_post_meta($id,'_nd_closed',true),['sold','rented'],true))wp_die('Tin đã giao dịch nên không thể sửa. Hãy bấm “Mở lại / gửi duyệt” trong <a href="'.esc_url(home_url('/tin-cua-toi/?nd_status=closed')).'">Tin của tôi</a> trước khi sửa.','Không thể sửa tin',['response'=>409]); /* fix-qa */
  $title=isset($_POST['nd_title'])?sanitize_text_field(wp_unslash($_POST['nd_title'])):'';
  $desc=isset($_POST['nd_description'])?wp_kses_post(wp_unslash($_POST['nd_description'])):'';
  if(mb_strlen($title)<8||mb_strlen(wp_strip_all_tags($desc))<15)self::redirect('invalid');
  if(get_transient('nd_edit_'.$id))self::redirect('slow');
  $province=isset($_POST['nd_location'])?absint($_POST['nd_location']):0;$p=get_term($province,'nd_location');if(!$p||is_wp_error($p)||(int)$p->parent!==0)self::redirect('invalid');
  $ward=isset($_POST['nd_ward_term'])?absint($_POST['nd_ward_term']):0;if($ward){$w=get_term($ward,'nd_location');if(!$w||is_wp_error($w)||(int)$w->parent!==$province)self::redirect('invalid');}
  if(!isset($_POST['nd_price_text'])||!self::entered_price(sanitize_text_field(wp_unslash($_POST['nd_price_text'])),isset($_POST['nd_area'])?(float)wp_unslash($_POST['nd_area']):0)['valid'])self::redirect('invalid');
  $paused=get_post_meta($id,'_nd_paused',true)==='1';
  if(get_post_status($id)==='draft' && !$paused && class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::allows_new_listing(get_current_user_id()))self::redirect('quota');
  $saved=wp_update_post(['ID'=>$id,'post_title'=>$title,'post_content'=>$desc,'post_status'=>$paused?'draft':'pending'],true);
  if(is_wp_error($saved))self::redirect('invalid');
  NhaDep_AI_Verification::invalidate($id);
  delete_post_meta($id,'_nd_boost_until');delete_post_meta($id,'_nd_paid_boost_until');
  foreach(self::fields() as $key=>$field)if(isset($_POST['nd_'.$key]))update_post_meta($id,'_nd_'.$key,self::clean($key,wp_unslash($_POST['nd_'.$key])));
  foreach(['nd_type','nd_transaction'] as $tax)if(!empty($_POST[$tax])){$term=absint($_POST[$tax]);if(term_exists($term,$tax))wp_set_object_terms($id,[$term],$tax);}
  self::save_extras($id);self::save_location($id);NhaDep_AI_Verification::save_owner($id);
  $photos=(array)get_post_meta($id,'_nd_gallery',true);$photos=array_filter(array_map('absint',$photos));$removed=isset($_POST['nd_remove_images']) && is_array($_POST['nd_remove_images'])?array_map('absint',wp_unslash($_POST['nd_remove_images'])):[];
  $photos=array_values(array_diff($photos,$removed));
  if(isset($_POST['nd_gallery_order'])&&is_scalar($_POST['nd_gallery_order'])){
   $requested=array_map('absint',explode(',',sanitize_text_field(wp_unslash($_POST['nd_gallery_order']))));$sorted=[];
   foreach($requested as $aid)if(in_array($aid,$photos,true)&&!in_array($aid,$sorted,true))$sorted[]=$aid;
   foreach($photos as $aid)if(!in_array($aid,$sorted,true))$sorted[]=$aid;
   $photos=$sorted;
  }
  self::receive_images($id,array_slice($photos,0,6));
  if(class_exists('NhaDep_AI_Listing_Actions'))NhaDep_AI_Listing_Actions::record($id,'edited');
  set_transient('nd_edit_'.$id,1,30);wp_mail(get_option('admin_email'),'Tin nhà đất cần duyệt lại','Tin #'.$id.' đã được chỉnh sửa và chờ duyệt.');self::redirect('updated');
 }
 static function my_listings(){if(class_exists('NhaDep_AI_Listing_Actions'))return NhaDep_AI_Listing_Actions::listings();if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';$q=new WP_Query(['post_type'=>self::CPT,'post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>30]);ob_start();echo '<div class="nd-my-listings"><h3>Tin của tôi</h3>';if(!$q->have_posts())echo '<p>Chưa có tin đăng.</p>';while($q->have_posts()){$q->the_post();echo '<p><strong>'.esc_html(get_the_title()).'</strong> — '.esc_html(get_post_status()).' · <a href="'.esc_url(add_query_arg('nd_edit',get_the_ID(),home_url('/sua-tin/'))).'">Chỉnh sửa tin</a></p>';}wp_reset_postdata();echo '</div>';return ob_get_clean();}
 static function columns($cols){$cols['nd_price']='Giá';return $cols;}static function column($col,$id){if($col==='nd_price')echo esc_html(number_format_i18n((float)get_post_meta($id,'_nd_price',true))).' đ';}
 static function activate(){self::register();flush_rewrite_rules();}static function deactivate(){flush_rewrite_rules();}
}
NhaDep_AI_Core::boot();register_activation_hook(__FILE__,['NhaDep_AI_Core','activate']);register_deactivation_hook(__FILE__,['NhaDep_AI_Core','deactivate']);

require_once plugin_dir_path(__FILE__).'includes/crm.php';
require_once plugin_dir_path(__FILE__).'includes/importer.php';

require_once plugin_dir_path(__FILE__).'includes/favorites.php';
require_once plugin_dir_path(__FILE__).'includes/review.php';

require_once plugin_dir_path(__FILE__).'includes/notifications.php';

require_once plugin_dir_path(__FILE__).'includes/billing.php';
require_once plugin_dir_path(__FILE__).'includes/monetization.php';

require_once plugin_dir_path(__FILE__).'includes/partners.php';

require_once plugin_dir_path(__FILE__).'includes/agent-project-seo.php';

require_once plugin_dir_path(__FILE__).'includes/project-revenue.php';

require_once plugin_dir_path(__FILE__).'includes/listing-actions.php';

require_once plugin_dir_path(__FILE__).'includes/listing-insights.php';
require_once plugin_dir_path(__FILE__).'includes/site-pages.php';
require_once plugin_dir_path(__FILE__).'includes/promotion-orders.php';

require_once __DIR__.'/includes/location-seed.php';
require_once __DIR__.'/includes/accounts-v16.php';

require_once __DIR__.'/includes/ward-import.php';

require_once __DIR__.'/includes/operations-dashboard.php';

require_once __DIR__.'/includes/verification.php';

require_once __DIR__.'/includes/agent-suite.php';

require_once __DIR__.'/includes/commercial-plans.php';
require_once __DIR__.'/includes/legacy-catalog.php';

require_once __DIR__.'/includes/commerce-experience.php';
require_once __DIR__.'/includes/listing-entitlements.php';

require_once __DIR__.'/includes/boost-combos.php';

// NHADATVN market-price explorer: public asking price only, not transaction data.
require_once __DIR__.'/includes/market-insights.php';

// Moderated project and partner business workflows.
require_once __DIR__.'/includes/business-workflows.php';

// Native project/service/advertising moderation in the central /dieu-hanh/ workspace.
require_once __DIR__.'/includes/business-operations.php';

// Map search, user-submitted buyer/tenant requests, and consent-based auto-matching.
require_once __DIR__.'/includes/discovery-matching.php';

// Base map provider and missing-coordinate administration.
require_once __DIR__.'/includes/map-admin.php';

// Address lookup with rate limiting and explicit user consent.
require_once __DIR__.'/includes/address-geocode.php';

// Temporarily suspend public map discovery without affecting property location pickers.
require_once __DIR__.'/includes/feature-visibility.php';

// Lead monetization attaches to native buyer requests and offers.
require_once __DIR__.'/includes/lead-commerce.php';
require_once __DIR__.'/includes/intake-analyzer.php';
require_once __DIR__.'/includes/quick-intake.php';
require_once __DIR__.'/includes/media-optimize.php';
require_once __DIR__.'/includes/app-dashboard.php';
require_once __DIR__.'/includes/map-mobile.php';
require_once __DIR__.'/includes/pwa-push.php';
require_once __DIR__.'/includes/broker-quick.php';
require_once __DIR__.'/includes/rental-manager.php';
require_once __DIR__.'/includes/rental-docs.php';
require_once __DIR__.'/includes/property-sidebar.php';
require_once __DIR__.'/includes/auto-review.php';
require_once __DIR__.'/includes/broker-growth.php';
require_once __DIR__.'/includes/bulk-post.php';
require_once __DIR__.'/includes/photo-redact.php';
require_once __DIR__.'/includes/invite.php';
require_once __DIR__.'/includes/analytics.php';
require_once __DIR__.'/includes/teams.php';
require_once __DIR__.'/includes/teams-billing.php';
require_once __DIR__.'/includes/ai-assistants.php';
require_once __DIR__.'/includes/search-console.php';
require_once __DIR__.'/includes/land-price.php';
require_once __DIR__.'/includes/plan-status.php';
require_once __DIR__.'/includes/buyer-tools.php';
require_once __DIR__.'/includes/valuation.php';
require_once __DIR__.'/includes/broker-assist.php';
require_once __DIR__.'/includes/consignment.php';
require_once __DIR__.'/includes/daily-ops.php';
require_once __DIR__.'/includes/agent-api.php';
require_once __DIR__.'/includes/news.php';
require_once __DIR__.'/includes/security-guard.php';
require_once __DIR__.'/includes/login-screen.php';
require_once __DIR__.'/includes/mail-smtp.php';
require_once __DIR__.'/includes/demand-insights.php';
require_once __DIR__.'/includes/facebook-page.php';
require_once __DIR__.'/includes/youtube.php';
require_once __DIR__.'/includes/social-login.php';
require_once __DIR__.'/includes/messenger-notify.php';
require_once __DIR__.'/includes/retidy.php';
/* 3.18: phone photos are shrunk in the browser before every image upload. */
add_action('wp_enqueue_scripts',function(){if(is_user_logged_in()||is_page(['dang-tin','dang-nhu-cau']))wp_enqueue_script('ndvn-image-shrink',plugins_url('assets/image-shrink.js',__FILE__),[],(string)filemtime(__DIR__.'/assets/image-shrink.js'),false);},1);
require_once __DIR__.'/includes/project-plus.php';
require_once __DIR__.'/includes/workspace.php';
require_once __DIR__.'/includes/app-editor.php';
require_once __DIR__.'/includes/near-me.php';
require_once __DIR__.'/includes/map-tiles.php';
require_once __DIR__.'/includes/nearby-places.php';
require_once __DIR__.'/includes/legal-pages.php';
require_once __DIR__.'/includes/user-guide.php';
require_once __DIR__.'/includes/redesign-loader.php';
