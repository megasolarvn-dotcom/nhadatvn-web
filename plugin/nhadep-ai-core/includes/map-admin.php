<?php
/** NHADATVN map diagnostics and map tile provider settings. Admin only. */
if(!defined('ABSPATH'))exit;
final class NDVN_Map_Admin {
 public static function boot(){
  add_action('admin_menu',[__CLASS__,'menu']);
  add_action('admin_post_ndvn_map_settings',[__CLASS__,'save_settings']);
  add_action('admin_post_ndvn_map_coordinates',[__CLASS__,'save_point']);
 }
 public static function menu(){
  add_options_page('Bản đồ NHADATVN','Bản đồ NHADATVN','manage_options','ndvn-map-settings',[__CLASS__,'page']);
 }
 private static function redirect($result){
  wp_safe_redirect(add_query_arg('ndvn_map_result',$result,admin_url('options-general.php?page=ndvn-map-settings')));exit;
 }
 public static function save_settings(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_map_settings');
  $provider=isset($_POST['provider'])?sanitize_key(wp_unslash($_POST['provider'])):'osm';
  if(!in_array($provider,['osm','carto','google'],true))$provider='osm';
  $key=isset($_POST['carto_key'])?sanitize_text_field(wp_unslash($_POST['carto_key'])):'';
  if(strlen($key)>256||preg_match('/[^A-Za-z0-9_.-]/',$key))self::redirect('badkey');
  if($provider==='carto' && $key==='')self::redirect('needkey');
  // Never erase the existing Google key when the field is left blank.
  $google_key=isset($_POST['google_key'])?trim((string)wp_unslash($_POST['google_key'])):'';
  if($google_key!==''&&!preg_match('/^[A-Za-z0-9_-]{15,160}$/D',$google_key))self::redirect('badgoogle');
  $existing=(string)get_option('ndvn_map_google_key','');
  $final_google_key=$google_key!==''?$google_key:$existing;
  if($provider==='google' && !preg_match('/^[A-Za-z0-9_-]{15,160}$/D',$final_google_key))self::redirect('needgoogle');
  $google_map_id=isset($_POST['google_map_id'])?trim((string)wp_unslash($_POST['google_map_id'])):'';
  if($google_map_id!==''&&!preg_match('/^[A-Za-z0-9_-]{4,100}$/D',$google_map_id))self::redirect('badmapid');
  update_option('ndvn_map_discovery_enabled',!empty($_POST['map_discovery_enabled'])?'1':'0',false);
  update_option('ndvn_map_provider',$provider,false);
  update_option('ndvn_map_carto_key',$key,false);
  if($google_key!=='')update_option('ndvn_map_google_key',$google_key,false);
  update_option('ndvn_map_google_map_id',$google_map_id,false);
  self::redirect('saved');
 }
 public static function save_point(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_map_coordinates');
  $id=isset($_POST['property_id'])?absint($_POST['property_id']):0;
  if(!$id||get_post_type($id)!=='nd_property'||!current_user_can('edit_post',$id))wp_die('Không có quyền sửa tin này.',403);
  $lat=isset($_POST['lat'])?trim((string)wp_unslash($_POST['lat'])):'';
  $lng=isset($_POST['lng'])?trim((string)wp_unslash($_POST['lng'])):'';
  if(!is_numeric($lat)||!is_numeric($lng))self::redirect('invalid');
  $lat=(float)$lat;$lng=(float)$lng;
  if(!is_finite($lat)||!is_finite($lng)||$lat < -90||$lat>90||$lng < -180||$lng>180||($lat==0&&$lng==0))self::redirect('invalid');
  update_post_meta($id,'_nd_lat',round($lat,6));update_post_meta($id,'_nd_lng',round($lng,6));
  self::redirect('point');
 }
 public static function page(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $map_discovery_enabled=get_option('ndvn_map_discovery_enabled','0')==='1';
  $provider=get_option('ndvn_map_provider','osm');
  $key=(string)get_option('ndvn_map_carto_key','');
  $google_configured=(string)get_option('ndvn_map_google_key','')!=='';
  $google_map_id=(string)get_option('ndvn_map_google_map_id','');
  $msg=isset($_GET['ndvn_map_result'])?sanitize_key(wp_unslash($_GET['ndvn_map_result'])):'';
  $messages=['saved'=>'Đã lưu cấu hình nền bản đồ.','point'=>'Đã lưu tọa độ bất động sản.','badkey'=>'API key CARTO chứa ký tự không hợp lệ.','needkey'=>'Nhập API key CARTO trước khi chọn CARTO.','badgoogle'=>'Google Maps API key chứa ký tự không hợp lệ.','needgoogle'=>'Nhập Google Maps API key trước khi chọn Google Maps.','badmapid'=>'Google Maps Map ID không hợp lệ.','invalid'=>'Tọa độ không hợp lệ.'];
  $all=wp_count_posts('nd_property');$published=isset($all->publish)?(int)$all->publish:0;
  $query=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>50,'fields'=>'ids','orderby'=>'date','order'=>'DESC','meta_query'=>['relation'=>'OR',
   ['key'=>'_nd_lat','compare'=>'NOT EXISTS'],['key'=>'_nd_lng','compare'=>'NOT EXISTS'],
   ['key'=>'_nd_lat','value'=>'','compare'=>'='],['key'=>'_nd_lng','value'=>'','compare'=>'='],
   ['key'=>'_nd_lat','value'=>0,'type'=>'NUMERIC','compare'=>'='],['key'=>'_nd_lng','value'=>0,'type'=>'NUMERIC','compare'=>'=']]];
  $missing=get_posts($query);
  echo '<div class="wrap" style="max-width:1080px"><h1>Bản đồ nhà đất – NHADATVN.VN</h1>';
  if(isset($messages[$msg]))echo '<div class="notice notice-info"><p>'.esc_html($messages[$msg]).'</p></div>';
  echo '<p>Tin đang công khai: <strong>'.(int)$published.'</strong>. Danh sách dưới đây là các tin chưa gắn đủ tọa độ (tối đa 50 tin gần nhất). Tin có tọa độ sẽ được hiển thị thành ghim; tin chưa có vẫn hiện trong danh sách nhưng không có ghim.</p>';
  echo '<h2>Nhà cung cấp nền bản đồ</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
  echo '<input type="hidden" name="action" value="ndvn_map_settings">';wp_nonce_field('ndvn_map_settings');
  echo '<table class="form-table"><tr><th>Khám phá nhà đất trên bản đồ</th><td><label><input type="checkbox" name="map_discovery_enabled" value="1" '.checked($map_discovery_enabled,true,false).'> Bật trang tìm nhà trên bản đồ</label><p class="description">Đang tạm tắt theo yêu cầu. Khi tắt, lối vào bản đồ tìm nhà bị ẩn và URL cũ dẫn về danh sách nhà đất. Bản đồ định vị khi đăng/sửa tin và bản đồ ở chi tiết BĐS không bị ảnh hưởng.</p></td></tr><tr><th>Nguồn bản đồ</th><td><select name="provider"><option value="osm" '.selected($provider,'osm',false).'>OpenStreetMap Standard</option><option value="carto" '.selected($provider,'carto',false).'>CARTO Voyager (cần API key)</option><option value="google" '.selected($provider,'google',false).'>Google Maps (Maps JavaScript API)</option></select><p class="description">Google Maps hoạt động qua API chính thức, không dùng Google tiles trong Leaflet. Các ghim BĐS hiện có và bộ lọc tìm kiếm được giữ nguyên.</p></td></tr>';
  echo '<tr><th>Google Maps API key</th><td><input class="regular-text" type="password" name="google_key" value="" autocomplete="new-password" placeholder="'.($google_configured?'Đã có khóa - để trống nếu không đổi':'Dán API key từ Google Cloud').'"> <p class="description">'.($google_configured?'Đã cấu hình khóa Google Maps.':'Chưa cấu hình khóa Google Maps.').' Nhập API key của chính tài khoản Google Cloud, bật Maps JavaScript API và Billing. Giới hạn khóa theo HTTP referrers: https://nhadatvn.vn/* và https://www.nhadatvn.vn/*, đồng thời giới hạn API là Maps JavaScript API. Khóa này bắt buộc xuất hiện ở trình duyệt nên cần giới hạn referrer và ngân sách Google Cloud.</p></td></tr>';
  echo '<tr><th>Google Map ID (tùy chọn)</th><td><input class="regular-text" type="text" name="google_map_id" value="'.esc_attr($google_map_id).'" autocomplete="off" placeholder="Map ID cho Advanced Markers"><p class="description">Nếu có Map ID từ Google Cloud, hệ thống dùng Advanced Markers. Nếu để trống vẫn hiển thị ghim bằng marker tiêu chuẩn. Thiết lập tại <a href="https://console.cloud.google.com/google/maps-apis/credentials" target="_blank" rel="noopener noreferrer">Google Cloud Console</a>.</p></td></tr>';
  echo '<tr><th>CARTO API key</th><td><input class="regular-text" type="text" name="carto_key" value="'.esc_attr($key).'" autocomplete="off" placeholder="Khóa API CARTO của website"><p class="description">Chỉ cần khi chọn CARTO. Lấy khóa tại <a href="https://carto.com/basemaps/apikey/" target="_blank" rel="noopener noreferrer">CARTO Basemaps</a>.</p></td></tr></table>';
  submit_button('Lưu cấu hình bản đồ');echo '</form>';
  echo '<hr><h2>Tin công khai chưa có tọa độ</h2><p>Tọa độ không được suy đoán từ tên phường hoặc tỉnh. Người đăng nên mở trang Sửa tin, tìm địa chỉ trên bản đồ rồi kéo ghim để xác nhận. Admin cũng có thể nhập tọa độ đã được kiểm tra vào bảng dưới đây.</p>';
  if(!$missing){echo '<p>Không tìm thấy tin thiếu tọa độ trong truy vấn. Nếu vẫn không thấy ghim, hãy kiểm tra nguồn bản đồ và lọc khu vực.</p></div>';return;}
  echo '<table class="widefat striped"><thead><tr><th>Tin đăng</th><th>Vị trí khai báo</th><th>Tọa độ xác minh</th></tr></thead><tbody>';
  foreach($missing as $id){
   $title=get_the_title($id);$loc=wp_get_post_terms($id,'nd_location',['fields'=>'names']);$label=!is_wp_error($loc)?implode(', ',$loc):'Chưa có khu vực';
   $lat=get_post_meta($id,'_nd_lat',true);$lng=get_post_meta($id,'_nd_lng',true);
   echo '<tr><td><a href="'.esc_url(get_permalink($id)).'" target="_blank" rel="noopener noreferrer">'.esc_html($title).'</a><br><small>#'.(int)$id.'</small></td><td>'.esc_html($label).'</td><td><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">';
   echo '<input type="hidden" name="action" value="ndvn_map_coordinates"><input type="hidden" name="property_id" value="'.(int)$id.'">';wp_nonce_field('ndvn_map_coordinates');
   echo '<label>Vĩ độ <input type="number" required step="0.000001" name="lat" style="width:125px" value="'.esc_attr($lat).'"></label> ';
   echo '<label>Kinh độ <input type="number" required step="0.000001" name="lng" style="width:125px" value="'.esc_attr($lng).'"></label> ';
   echo '<button class="button button-primary" type="submit">Lưu tọa độ</button></form></td></tr>';
  }
  echo '</tbody></table></div>';
 }
}
NDVN_Map_Admin::boot();
