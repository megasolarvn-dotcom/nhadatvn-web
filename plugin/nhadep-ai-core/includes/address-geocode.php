<?php
/** Explicit, rate-limited address lookup for property submission/editing.
 * Nominatim public endpoint is a fallback only; do not implement autocomplete.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Address_Geocode {
 public static function boot(){add_action('wp_ajax_ndvn_property_geocode',[__CLASS__,'lookup']);}
 private static function error($code,$msg,$status=400){wp_send_json_error(['code'=>$code,'message'=>$msg],$status);}
 private static function term_name($term_id,$parent=0){
  $term=get_term($term_id,'nd_location');
  if(!$term||is_wp_error($term)||((int)$term->parent)!==$parent)return '';
  return $term->name;
 }
 public static function lookup(){
  if(!is_user_logged_in())self::error('login','Vui lòng đăng nhập lại để tìm địa chỉ.',401);
  if(!check_ajax_referer('ndvn_property_geocode','nonce',false))self::error('session','Phiên đăng nhập đã hết hạn. Hãy tải lại trang.',403);
  $province=isset($_POST['province'])?absint($_POST['province']):0;
  $ward=isset($_POST['ward'])?absint($_POST['ward']):0;
  $mode=isset($_POST['mode'])&&is_scalar($_POST['mode'])?sanitize_key(wp_unslash($_POST['mode'])):'address';
  if(!in_array($mode,['address','area'],true))self::error('mode','Chế độ tìm không hợp lệ.');
  $province_name=self::term_name($province,0);
  if($province_name==='')self::error('province','Hãy chọn Tỉnh/Thành phố trước khi tìm.');
  $ward_name='';
  if($ward){$ward_name=self::term_name($ward,$province);if($ward_name==='')self::error('ward','Phường/Xã không thuộc tỉnh/thành đã chọn.');}
  $address=isset($_POST['address'])&&is_scalar($_POST['address'])?sanitize_text_field(wp_unslash($_POST['address'])):'';
  $address=trim(preg_replace('/\s+/u',' ',$address));
  if(strlen($address)>400 || (function_exists('mb_strlen') && mb_strlen($address,'UTF-8')>170))self::error('length','Địa chỉ quá dài.');
  if($mode==='address' && strlen($address)<3)self::error('address','Hãy nhập số nhà hoặc tên đường, hoặc chọn Tìm theo phường/xã.');
  // Explicit lookup only. Geographic labels are controlled WordPress taxonomy terms.
  $query=$mode==='address'?implode(', ',array_filter([$address,$ward_name,$province_name,'Việt Nam'])):implode(', ',array_filter([$ward_name,$province_name,'Việt Nam']));
  $key='ndvn_addr_'.md5(function_exists('mb_strtolower')?mb_strtolower($query,'UTF-8'):strtolower($query));
  $cached=get_transient($key);
  if(is_array($cached)){
   if(empty($cached['found']))self::error('notfound','Không tìm thấy địa chỉ này. Hãy thử tìm theo phường/xã hoặc đặt ghim thủ công.',404);
   wp_send_json_success($cached);
  }
  // Throttle public Nominatim requests across the entire WordPress installation.
  $lock='ndvn_geocode_active_lock';$now=microtime(true);
  $last=(float)get_option('ndvn_geocode_last_request',0);
  if($now-$last<1.3)self::error('rate','Đang có lượt tìm khác. Vui lòng thử lại sau ít giây.',429);
  $acquired=add_option($lock,(string)$now,'','no');
  if(!$acquired){
   $started=(float)get_option($lock,0);
   if($started>0 && ($now-$started)>20){delete_option($lock);$acquired=add_option($lock,(string)$now,'','no');}
  }
  if(!$acquired)self::error('busy','Dịch vụ tìm địa chỉ đang bận, vui lòng thử lại sau.',429);
  // Set timestamp before issuing the public API request.
  update_option('ndvn_geocode_last_request',(string)$now,false);
  try {
   $url=add_query_arg(['format'=>'jsonv2','limit'=>1,'countrycodes'=>'vn','addressdetails'=>1,'accept-language'=>'vi','q'=>$query],'https://nominatim.openstreetmap.org/search');
   $reply=wp_remote_get($url,[
    'timeout'=>11,'redirection'=>1,
    'headers'=>['Accept'=>'application/json','User-Agent'=>'NHADATVN-Property-Location/3.5.22 (https://nhadatvn.vn; nhadatvn@gmail.com)','Referer'=>home_url('/')],
   ]);
  }finally{delete_option($lock);}
  if(is_wp_error($reply))self::error('network','Dịch vụ tìm địa chỉ đang chậm hoặc mất kết nối. Anh/chị có thể chọn vị trí thủ công.',503);
  $http=(int)wp_remote_retrieve_response_code($reply);
  if($http!==200)self::error('upstream','Dịch vụ tìm địa chỉ chưa sẵn sàng. Hãy thử lại sau hoặc kéo ghim.',503);
  $json=json_decode(wp_remote_retrieve_body($reply),true);
  if(!is_array($json))self::error('response','Không đọc được kết quả tìm địa chỉ.',502);
  if(empty($json[0])||!is_array($json[0])){
   set_transient($key,['found'=>false],10*MINUTE_IN_SECONDS);
   self::error('notfound','Không tìm được vị trí. Hãy thử nút Tìm theo phường/xã, hoặc chọn ghim thủ công.',404);
  }
  $item=$json[0];$lat=(float)($item['lat']??0);$lng=(float)($item['lon']??0);
  if(!is_finite($lat)||!is_finite($lng)||$lat<8||$lat>24||$lng<102||$lng>110)self::error('bounds','Kết quả nằm ngoài khu vực Việt Nam. Hãy chọn ghim thủ công.',502);
  $result=['found'=>true,'lat'=>round($lat,6),'lng'=>round($lng,6),'label'=>sanitize_text_field($item['display_name']??$query),'precision'=>$mode==='area'?'area':'approx','provider'=>'nominatim'];
  set_transient($key,$result,DAY_IN_SECONDS);
  wp_send_json_success($result);
 }
}
NDVN_Address_Geocode::boot();
