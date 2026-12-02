<?php
/** NHADATVN.VN – public map finder, private buyer requests and consent-based matching. */
if (!defined('ABSPATH')) exit;
final class NDVN_Discovery_Matching {
 const REQUEST='ndvn_buyer_request';
 const OFFER='ndvn_property_offer';
 const LIMIT=100;
 public static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets']);
  add_action('template_redirect',[__CLASS__,'map_referrer_policy'],0);
  foreach(['ndvn_map_search'=> 'map_page','ndvn_request_form'=>'request_form','ndvn_my_requests'=>'my_requests','ndvn_buyer_board'=>'board'] as $short=>$method)add_shortcode($short,[__CLASS__,$method]);
  add_action('wp_ajax_ndvn_map_results',[__CLASS__,'map_results']);
  add_action('wp_ajax_nopriv_ndvn_map_results',[__CLASS__,'map_results']);
  add_action('admin_post_ndvn_request_save',[__CLASS__,'save_request']);
  add_action('admin_post_ndvn_request_pause',[__CLASS__,'pause_request']);
  add_action('admin_post_ndvn_request_delete',[__CLASS__,'delete_request']);
  add_action('admin_post_ndvn_send_offer',[__CLASS__,'send_offer']);
  add_action('admin_post_ndvn_offer_reply',[__CLASS__,'reply_offer']);
  add_action('transition_post_status',[__CLASS__,'on_property_publish'],60,3);
  add_action('ndvn_notify_matching_property',[__CLASS__,'notify_new_property'],10,2);
  add_action('ndvn_notify_matching_request',[__CLASS__,'notify_new_request']);
  add_action('init',[__CLASS__,'schedule_matching_reconcile'],30);
  add_action('ndvn_matching_reconcile',[__CLASS__,'reconcile_matching'],10,1);
 }
 public static function map_referrer_policy(){
  // OSM tile CDN requires a Referer. Only alter this public map page.
  if(is_page('ban-do-nha-dat') && get_option('ndvn_map_provider','osm')==='osm' && !headers_sent())header('Referrer-Policy: strict-origin-when-cross-origin',true);
 }
 public static function register(){
  register_post_type(self::REQUEST,['label'=>'Nhu cầu mua/thuê của khách','public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>false,'show_in_rest'=>false,'supports'=>['title','author']]);
  register_post_type(self::OFFER,['label'=>'Đề xuất BĐS cho khách','public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>false,'show_in_rest'=>false,'supports'=>['title','author']]);
 }
 public static function assets(){
  if(!is_page(['ban-do-nha-dat','dang-nhu-cau','nhu-cau-cua-toi','khach-dang-tim']))return;
  $base=plugin_dir_path(__FILE__).'../assets/';
  wp_enqueue_style('ndvn-discovery',plugins_url('../assets/discovery-matching.css',__FILE__),[],(string)filemtime($base.'discovery-matching.css'));
  if(is_page('dang-nhu-cau'))wp_enqueue_script('ndvn-need-form',plugins_url('../assets/discovery-form.js',__FILE__),[],(string)filemtime($base.'discovery-form.js'),true);
  if(is_page('ban-do-nha-dat')){
   $provider=get_option('ndvn_map_provider','osm');
   $google_key=(string)get_option('ndvn_map_google_key','');
   $google_map_id=(string)get_option('ndvn_map_google_map_id','');
   $google=($provider==='google' && preg_match('/^[A-Za-z0-9_-]{15,160}$/D',$google_key));
   $carto_key=(string)get_option('ndvn_map_carto_key','');
   $use_carto=($provider==='carto' && $carto_key!=='');
   if($google){
    // Official Google Maps JavaScript API. Never use Google's map tiles as Leaflet basemaps.
    wp_enqueue_script('ndvn-map-google-api','https://maps.googleapis.com/maps/api/js?key='.rawurlencode($google_key).'&v=weekly&libraries=marker',[],null,true);
    wp_enqueue_script('ndvn-map-finder',plugins_url('../assets/discovery-google-map.js',__FILE__),['ndvn-map-google-api'],(string)filemtime($base.'discovery-google-map.js'),true);
   }else{
    wp_enqueue_style('ndvn-map-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',[],'1.9.4');
    wp_enqueue_script('ndvn-map-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',[],'1.9.4',true);
    wp_enqueue_script('ndvn-map-finder',plugins_url('../assets/discovery-map.js',__FILE__),['ndvn-map-leaflet'],(string)filemtime($base.'discovery-map.js'),true);
   }
   $tile=$use_carto?'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png?key='.rawurlencode($carto_key):'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
   wp_localize_script('ndvn-map-finder','NDVNMapConfig',[
    'ajax'=>admin_url('admin-ajax.php'), 'site'=>home_url('/'),
    'provider'=>$google?'google':($use_carto?'carto':'osm'),
    'mapId'=>($google&&$google_map_id!==''?$google_map_id:''),
    'tile'=>apply_filters('ndvn_map_tiles_url',$tile),
    'attribution'=>$use_carto?'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors · © <a href="https://carto.com/attribution/">CARTO</a>':'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    'adminSettings'=>current_user_can('manage_options')?admin_url('options-general.php?page=ndvn-map-settings'):'',
   ]);
  }
 }
 private static function val($key,$default=''){
  return isset($_POST[$key])&&is_scalar($_POST[$key])?sanitize_text_field(wp_unslash($_POST[$key])):$default;
 }
 private static function param($key,$default=''){
  return isset($_GET[$key])&&is_scalar($_GET[$key])?sanitize_text_field(wp_unslash($_GET[$key])):$default;
 }
 private static function term($id,$tax){
  $id=absint($id);if(!$id)return 0;
  $t=get_term($id,$tax);return ($t&&!is_wp_error($t))?$id:0;
 }
 private static function province_for($location){
  $t=$location?get_term($location,'nd_location'):false;
  if(!$t||is_wp_error($t))return 0;
  $seen=0;while((int)$t->parent && $seen++<8){$p=get_term((int)$t->parent,'nd_location');if(!$p||is_wp_error($p))break;$t=$p;}
  return (int)$t->term_id;
 }
 private static function format_money($price){
  $price=(float)$price;
  if(function_exists('nd_money_format'))return nd_money_format($price);
  if($price<=0)return 'Liên hệ';
  if($price>=1000000000)return rtrim(rtrim(number_format($price/1000000000,2,'.',''),'0'),'.').' tỷ';
  if($price>=1000000)return rtrim(rtrim(number_format($price/1000000,1,'.',''),'0'),'.').' triệu';
  return number_format_i18n($price).' đ';
 }
 public static function parse_price($raw){
  $s=trim(str_replace(["\xc2\xa0",'₫','đồng'],'',(string)$raw));
  if($s==='')return 0;
  $s=function_exists('mb_strtolower')?mb_strtolower($s,'UTF-8'):strtolower($s);
  $s=preg_replace('/\s+/u',' ',trim($s));
  if(preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*(tỷ|tỉ|ty|triệu|tr|trieu)(?:\s*\/\s*tháng)?$/u',$s,$m))return (int)round((float)str_replace(',','.',$m[1])*(in_array($m[2],['tỷ','tỉ','ty'],true)?1e9:1e6));
  if(preg_match('/^[0-9]{1,3}(?:[.,][0-9]{3})+$/',$s))return (int)str_replace([',','.'],'',$s);
  if(preg_match('/^[0-9]+$/',$s))return (float)$s;
  return -1;
 }
 private static function options($taxonomy,$selected=0,$parents_only=false,$placeholder='Tất cả'){
  $html='<option value="0">'.esc_html($placeholder).'</option>';
  $terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>false,'number'=>6000,'orderby'=>'name']);
  if(is_wp_error($terms))return $html;
  foreach($terms as $term){if($parents_only&&(int)$term->parent)continue;
   $parent=($taxonomy==='nd_location'&&$term->parent)?' data-parent="'.(int)self::province_for($term->term_id).'"':'';
   $html.='<option value="'.(int)$term->term_id.'"'.$parent.' '.selected((int)$selected,(int)$term->term_id,false).'>'.esc_html($term->name).'</option>';
  }
  return $html;
 }
 private static function transaction_kind($id){
  $terms=wp_get_post_terms($id,'nd_transaction');
  if(is_wp_error($terms)||!$terms)return '';
  foreach($terms as $t){$s=strtolower(remove_accents($t->slug.' '.$t->name));
   if(preg_match('/cho.?thue|can.?thue|thue/u',$s))return 'rent';
   if(preg_match('/ban|mua/u',$s))return 'sale';
  }
  return '';
 }
 private static function price_of($id){return (float)get_post_meta($id,'_nd_price',true);}
 private static function area_of($id){return (float)get_post_meta($id,'_nd_area',true);}
 private static function labels($id){
  $terms=wp_get_post_terms($id,'nd_location');if(is_wp_error($terms)||!$terms)return 'Vị trí chưa cập nhật';
  foreach($terms as $t)if($t->parent){$parent=get_term(self::province_for($t->term_id),'nd_location');return $t->name.($parent&&!is_wp_error($parent)?' · '.$parent->name:'');}
  return $terms[0]->name;
 }
 private static function request_data($id){
  $fields=['purpose','type','province','ward','min','max','area_min','area_max','phone','note','allow_offers','status'];$out=[];
  foreach($fields as $field)$out[$field]=get_post_meta($id,'_ndvn_req_'.$field,true);
  $areas=get_post_meta($id,'_ndvn_req_areas',true);
  $out['areas']=is_array($areas)?array_values(array_unique(array_filter(array_map('absint',$areas)))):[];
  return $out;
 }
 private static function scope_terms($need){
  $primary=(int)(!empty($need['ward'])?$need['ward']:($need['province']??0));
  $terms=$primary?[$primary]:[];
  foreach((array)($need['areas']??[]) as $id){
   $id=absint($id);$term=$id?get_term($id,'nd_location'):false;
   if($term&&!is_wp_error($term))$terms[]=$id;
  }
  return array_values(array_unique($terms));
 }
 private static function scope_provinces($need){
  $out=[];foreach(self::scope_terms($need) as $term){$province=self::province_for($term);if($province)$out[$province]=$province;}
  return array_values($out);
 }
 private static function property_in_scope($id,$need){
  $zones=self::scope_terms($need);
  if(!$zones)return true;
  $terms=wp_get_post_terms($id,'nd_location',['fields'=>'ids']);
  if(is_wp_error($terms)||!$terms)return false;
  foreach($zones as $zone){
   $t=get_term($zone,'nd_location');if(!$t||is_wp_error($t))continue;
   foreach($terms as $term){
    if((int)$term===$zone)return true;
    if((int)$t->parent===0&&self::province_for((int)$term)===$zone)return true;
   }
  }
  return false;
 }
 public static function match_one($id,$need){
  if(get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')return false;
  if(get_post_meta($id,'_nd_paused',true)==='1'||get_post_meta($id,'_nd_plan_listing_expired',true)==='1')return false;
  $expiry=(int)get_post_meta($id,'_nd_plan_listing_expires',true);if($expiry>0&&$expiry<time())return false;
  if(self::transaction_kind($id)!==($need['purpose']??''))return false;
  $type=(int)($need['type']??0);if($type&&!has_term($type,'nd_type',$id))return false;
  if(!self::property_in_scope($id,$need))return false;
  $price=self::price_of($id);$min=(float)($need['min']??0);$max=(float)($need['max']??0);
  if(($min>0||$max>0)&&$price<=0)return false;
  if($min>0&&$price<$min)return false;
  if($max>0&&$price>$max)return false;
  $area=self::area_of($id);$lo=(float)($need['area_min']??0);$hi=(float)($need['area_max']??0);
  if(($lo>0||$hi>0)&&$area<=0)return false;
  if($lo>0&&$area<$lo)return false;
  if($hi>0&&$area>$hi)return false;
  return true;
 }
 public static function matching_properties($need,$limit=8,$author=0){
  $tax=[];
  if(!empty($need['type']))$tax[]=['taxonomy'=>'nd_type','field'=>'term_id','terms'=>(int)$need['type']];
  $zones=self::scope_terms($need);
  if($zones)$tax[]=['taxonomy'=>'nd_location','field'=>'term_id','terms'=>$zones,'include_children'=>true];
  $meta=[];
  if(!empty($need['min']))$meta[]=['key'=>'_nd_price','value'=>(float)$need['min'],'type'=>'NUMERIC','compare'=>'>='];
  if(!empty($need['max']))$meta[]=['key'=>'_nd_price','value'=>(float)$need['max'],'type'=>'NUMERIC','compare'=>'<='];
  if(!empty($need['area_min']))$meta[]=['key'=>'_nd_area','value'=>(float)$need['area_min'],'type'=>'NUMERIC','compare'=>'>='];
  if(!empty($need['area_max']))$meta[]=['key'=>'_nd_area','value'=>(float)$need['area_max'],'type'=>'NUMERIC','compare'=>'<='];
  $args=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>min(250,max(50,$limit*12)),'fields'=>'ids','orderby'=>'date','order'=>'DESC','no_found_rows'=>true];
  if($tax)$args['tax_query']=$tax;if($meta)$args['meta_query']=$meta;if($author)$args['author']=(int)$author;
  $ids=get_posts($args);$out=[];
  foreach($ids as $id){if(!self::match_one($id,$need))continue;$out[]=$id;if(count($out)>=$limit)break;}
  return $out;
 }
 private static function login($to){return function_exists('ndvn_account_login_url')?ndvn_account_login_url($to):add_query_arg('redirect_to',rawurlencode($to),home_url('/dang-nhap/'));}
 public static function map_page(){
  $type=(int)self::param('type');$transaction=(int)self::param('transaction');$province=(int)self::param('province');$ward=(int)self::param('ward');
  ob_start();?>
  <section class="ndvn-discovery ndvn-map-page"><div class="ndvn-discovery-hero"><div><h1>Bản đồ nhà đất</h1></div><a class="ndvn-secondary-link" href="<?php echo esc_url(home_url('/dang-nhu-cau/')); ?>">Đăng nhu cầu tìm nhà</a></div>
  <form class="ndvn-map-filters" id="ndvn-map-filters" role="search">
   <label>Loại nhà đất<select name="type"><?php echo self::options('nd_type',$type,false,'Tất cả'); ?></select></label>
   <label>Nhu cầu<select name="transaction"><?php echo self::options('nd_transaction',$transaction,false,'Bán và cho thuê'); ?></select></label>
   <label>Tỉnh / Thành<select name="province" data-ndvn-province><?php echo self::options('nd_location',$province,true,'Toàn quốc'); ?></select></label>
   <label>Phường / Xã<select name="ward" data-ndvn-ward><?php echo self::options('nd_location',$ward,false,'Toàn bộ phường/xã'); ?></select></label>
   <label>Giá từ<select name="min"><option value="0">Không giới hạn</option><?php foreach([5000000,10000000,15000000,20000000,30000000,50000000,100000000,500000000,1000000000,2000000000,3000000000,5000000000,10000000000] as $n)echo '<option value="'.$n.'">'.esc_html(self::format_money($n)).'</option>'; ?></select></label>
   <label>Giá đến<select name="max"><option value="0">Không giới hạn</option><?php foreach([5000000,10000000,15000000,20000000,30000000,50000000,100000000,500000000,1000000000,2000000000,3000000000,5000000000,10000000000,20000000000] as $n)echo '<option value="'.$n.'">'.esc_html(self::format_money($n)).'</option>'; ?></select></label>
   <label>Diện tích từ (m²)<input type="number" name="area" min="0" max="1000000" step="1" placeholder="VD: 80"></label><button type="submit">Áp dụng bộ lọc</button>
  </form>
  <div class="ndvn-map-layout"><div class="ndvn-map-results-panel"><div class="ndvn-results-head"><strong id="ndvn-map-count" role="status">Đang tìm tin...</strong><span>Tối đa 100 ghim mỗi vùng xem</span></div><div id="ndvn-map-results" class="ndvn-map-list" aria-live="polite"></div></div><div class="ndvn-map-canvas"><div id="ndvn-property-map" aria-label="Bản đồ các bất động sản công khai" role="application"></div><button type="button" id="ndvn-map-locate" class="ndvn-locate">◎ Vị trí của tôi</button><div id="ndvn-map-tile-error" class="ndvn-tile-error" role="alert" hidden>Nền bản đồ không tải được. Danh sách nhà đất bên dưới vẫn sử dụng được. Admin có thể đổi nhà cung cấp bản đồ trong Cài đặt WordPress.</div><p class="ndvn-map-hint">Kéo/thu phóng bản đồ để cập nhật kết quả. Vị trí do người đăng cung cấp, cần kiểm chứng thực tế.</p></div></div>
  </section><?php return ob_get_clean();
 }
 public static function map_results(){
  // Initial request: select the latest geocoded listings across Vietnam, then the browser fits their bounds.
  // Ordinary map movement: select markers strictly inside the visible viewport.
  $initial=self::param('initial')==='1';
  $lat1=isset($_GET['south'])?(float)$_GET['south']:-90;$lat2=isset($_GET['north'])?(float)$_GET['north']:90;
  $lng1=isset($_GET['west'])?(float)$_GET['west']:-180;$lng2=isset($_GET['east'])?(float)$_GET['east']:180;
  if(!$initial && (!is_finite($lat1)||!is_finite($lat2)||!is_finite($lng1)||!is_finite($lng2)||$lat1 < -90||$lat2>90||$lat1>=$lat2||$lng1 < -180||$lng2>180||$lng1>=$lng2))wp_send_json_error(['message'=>'Vùng bản đồ không hợp lệ.'],400);
  $type=self::term(self::param('type'),'nd_type');$trans=self::term(self::param('transaction'),'nd_transaction');$province=self::term(self::param('province'),'nd_location');$ward=self::term(self::param('ward'),'nd_location');
  if($ward&&$province&&self::province_for($ward)!==$province)$ward=0;
  $min=max(0,min(1e15,(float)self::param('min')));$max=max(0,min(1e15,(float)self::param('max')));$area=max(0,min(1000000,(float)self::param('area')));
  $general_meta=['relation'=>'AND'];
  if($min)$general_meta[]=['key'=>'_nd_price','value'=>$min,'type'=>'NUMERIC','compare'=>'>='];
  if($max)$general_meta[]=['key'=>'_nd_price','value'=>$max,'type'=>'NUMERIC','compare'=>'<='];
  if($area)$general_meta[]=['key'=>'_nd_area','value'=>$area,'type'=>'NUMERIC','compare'=>'>='];
  $geo_meta=$general_meta;
  if($initial){
   $geo_meta[]=['key'=>'_nd_lat','compare'=>'EXISTS'];
   $geo_meta[]=['key'=>'_nd_lng','compare'=>'EXISTS'];
  } else {
   $geo_meta[]=['key'=>'_nd_lat','value'=>[$lat1,$lat2],'type'=>'DECIMAL(10,6)','compare'=>'BETWEEN'];
   $geo_meta[]=['key'=>'_nd_lng','value'=>[$lng1,$lng2],'type'=>'DECIMAL(10,6)','compare'=>'BETWEEN'];
  }
  $tax=[];
  if($type)$tax[]=['taxonomy'=>'nd_type','field'=>'term_id','terms'=>$type];
  if($trans)$tax[]=['taxonomy'=>'nd_transaction','field'=>'term_id','terms'=>$trans];
  if($ward||$province)$tax[]=['taxonomy'=>'nd_location','field'=>'term_id','terms'=>$ward?:$province,'include_children'=>true];
  $base=['post_type'=>'nd_property','post_status'=>'publish','orderby'=>'date','order'=>'DESC','no_found_rows'=>true,'fields'=>'ids','suppress_filters'=>false];
  if($tax)$base['tax_query']=$tax;
  $args=$base;$args['posts_per_page']=101;$args['meta_query']=$geo_meta;
  // CRITICAL FIX: fields=ids above. Previous implementation supplied WP_Post objects to get_post_meta(),
  // which returned missing coordinates and silently discarded every existing pin.
  $ids=get_posts($args);$items=[];$truncated=count($ids)>100;
  foreach(array_slice($ids,0,100) as $id){
   $lat=get_post_meta($id,'_nd_lat',true);$lng=get_post_meta($id,'_nd_lng',true);
   if(!is_numeric($lat)||!is_numeric($lng))continue;
   $lat=(float)$lat;$lng=(float)$lng;
   if($lat < -90||$lat>90||$lng < -180||$lng>180||($lat==0&&$lng==0))continue;
   if(get_post_meta($id,'_nd_paused',true)==='1')continue;
   $items[]=['id'=>(int)$id,'title'=>wp_strip_all_tags(get_the_title($id)),'url'=>get_permalink($id),'lat'=>$lat,'lng'=>$lng,'price'=>function_exists('nd_price')?nd_price($id):self::format_money(self::price_of($id)),'area'=>self::area_of($id),'location'=>self::labels($id),'image'=>get_the_post_thumbnail_url($id,'thumbnail')?:''];
  }
  // Show listings without coordinates as a separate list. Never invent map pins from a street or ward name.
  $missing_args=$base;$missing_args['posts_per_page']=80;
  if(count($general_meta)>1)$missing_args['meta_query']=$general_meta;
  $candidates=get_posts($missing_args);$unlocated=[];
  foreach($candidates as $id){
   if(get_post_meta($id,'_nd_paused',true)==='1')continue;
   $lat=get_post_meta($id,'_nd_lat',true);$lng=get_post_meta($id,'_nd_lng',true);
   $has_point=is_numeric($lat)&&is_numeric($lng)&&(float)$lat>=-90&&(float)$lat<=90&&(float)$lng>=-180&&(float)$lng<=180&&((float)$lat!=0||(float)$lng!=0);
   if($has_point)continue;
   $unlocated[]=['id'=>(int)$id,'title'=>wp_strip_all_tags(get_the_title($id)),'url'=>get_permalink($id),'price'=>function_exists('nd_price')?nd_price($id):self::format_money(self::price_of($id)),'area'=>self::area_of($id),'location'=>self::labels($id),'image'=>get_the_post_thumbnail_url($id,'thumbnail')?:''];
   if(count($unlocated)>=12)break;
  }
  wp_send_json_success(['items'=>$items,'truncated'=>$truncated,'unlocated'=>$unlocated,'initial'=>$initial]);
 }
 public static function request_form(){
  if(!is_user_logged_in())return '<div class="ndvn-login-needed"><h2>Đăng nhu cầu mua / thuê</h2><p>Đăng nhập để lưu tiêu chí, nhận gợi ý BĐS phù hợp và trao đổi với môi giới mà không công khai số điện thoại.</p><a class="ndvn-button" href="'.esc_url(self::login(home_url('/dang-nhu-cau/'))).'">Đăng nhập NHADATVN.VN</a></div>';
  $id=absint(self::param('edit'));$owner=$id&&self::owned_request($id);
  if($id&&!$owner)return '<p class="nd-alert">Bạn không có quyền sửa nhu cầu này.</p>';
  $d=$owner?self::request_data($id):[];$get=function($k,$fallback='')use($d){return isset($d[$k])?$d[$k]:$fallback;};
  $msg=self::param('nd_need_msg');ob_start();?>
  <section class="ndvn-discovery ndvn-need-page"><div class="ndvn-discovery-hero"><div><h1><?php echo $owner?'Chỉnh sửa nhu cầu':'Đăng nhu cầu mua / tìm thuê'; ?></h1><p>Chúng tôi sẽ ghép các tin công khai phù hợp với tiêu chí bạn đặt ra. Bạn quyết định có chia sẻ số điện thoại với môi giới hay không.</p></div><a class="ndvn-secondary-link" href="<?php echo esc_url(home_url('/nhu-cau-cua-toi/')); ?>">Nhu cầu tìm nhà đất của tôi</a></div>
  <?php if($msg==='invalid')echo '<div role="alert" class="ndvn-alert">Vui lòng kiểm tra thông tin, đặc biệt ngân sách, vị trí và diện tích.</div>';if($msg==='limit')echo '<div class="ndvn-alert">Đã đạt giới hạn 15 nhu cầu. Hãy tạm dừng nhu cầu cũ.</div>'; ?>
  <form class="ndvn-need-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="ndvn_request_save"><input type="hidden" name="id" value="<?php echo $id; ?>"><?php wp_nonce_field('ndvn_request_save_'.$id,'ndvn_nonce'); ?>
  <div class="ndvn-form-grid"><label>Đang tìm gì? *<select name="purpose" required><option value="sale" <?php selected($get('purpose','sale'),'sale'); ?>>Mua bất động sản</option><option value="rent" <?php selected($get('purpose'),'rent'); ?>>Thuê bất động sản</option></select></label><label>Loại bất động sản<select name="type"><?php echo self::options('nd_type',(int)$get('type'),false,'Tất cả loại'); ?></select></label>
  <label>Tỉnh / Thành phố *<select name="province" data-ndvn-province required><?php echo self::options('nd_location',(int)$get('province'),true,'Chọn tỉnh/thành'); ?></select></label><label>Phường / Xã<select name="ward" data-ndvn-ward><?php echo self::options('nd_location',(int)$get('ward'),false,'Toàn bộ phường/xã'); ?></select></label>
  <div class="ndvn-extra-area-panel" data-ndvn-multi-areas>
   <div class="ndvn-extra-area-head"><strong>Mở rộng khu vực cần tìm</strong><small>Có thể chọn thêm tối đa 12 phường/xã hoặc tỉnh/thành. Khu vực đã chọn được ghép theo điều kiện HOẶC.</small></div>
   <div class="ndvn-extra-area-fields"><label>Tỉnh/thành bổ sung<select data-ndvn-extra-province><?php echo self::options('nd_location',0,true,'Chọn tỉnh/thành'); ?></select></label>
   <label>Phường/xã bổ sung (không bắt buộc)<select data-ndvn-extra-ward><?php echo self::options('nd_location',0,false,'Toàn tỉnh/thành đã chọn'); ?></select></label>
   <button type="button" class="ndvn-extra-add">+ Thêm khu vực</button></div>
   <div class="ndvn-extra-chips" aria-live="polite"><?php foreach((array)$get('areas',[]) as $area){$t=get_term((int)$area,'nd_location');if(!$t||is_wp_error($t))continue;echo '<span class="ndvn-extra-chip" data-area="'.(int)$t->term_id.'"><input type="hidden" name="extra_areas[]" value="'.(int)$t->term_id.'"><span>'.esc_html($t->name).'</span><button type="button" aria-label="Bỏ khu vực '.esc_attr($t->name).'">×</button></span>';} ?></div>
  </div>
  <label>Ngân sách từ<input name="min" placeholder="VD: 2 tỷ hoặc 500 triệu" value="<?php echo esc_attr($get('min')); ?>"></label><label>Ngân sách đến<input name="max" placeholder="VD: 5 tỷ hoặc 15 triệu" value="<?php echo esc_attr($get('max')); ?>"></label>
  <label>Diện tích từ (m²)<input type="number" min="0" step="0.1" name="area_min" value="<?php echo esc_attr($get('area_min')); ?>"></label><label>Diện tích đến (m²)<input type="number" min="0" step="0.1" name="area_max" value="<?php echo esc_attr($get('area_max')); ?>"></label>
  <label>Số điện thoại liên hệ *<input type="tel" name="phone" required maxlength="20" placeholder="09xxxxxxxx" value="<?php echo esc_attr($get('phone')); ?>"></label><label>Ghi chú yêu cầu (tùy chọn)<input name="note" maxlength="240" placeholder="VD: nhà 2 phòng ngủ, đường ô tô" value="<?php echo esc_attr($get('note')); ?>"></label></div>
  <label class="ndvn-check"><input type="checkbox" name="allow_offers" value="1" <?php checked($get('allow_offers','1'),'1'); ?>> Cho phép môi giới đang có tin phù hợp gửi đề xuất qua website (họ chưa được xem số điện thoại của tôi).</label>
  <label class="ndvn-check"><input type="checkbox" name="consent" value="1" required> Tôi đồng ý lưu và xử lý thông tin để ghép với tin BĐS phù hợp; chỉ chia sẻ SĐT với môi giới khi tôi chấp nhận đề xuất.</label>
  <button type="submit" class="ndvn-button"><?php echo $owner?'Lưu chỉnh sửa':'Đăng nhu cầu và tìm nhà'; ?></button></form></section><?php return ob_get_clean();
 }
 private static function owned_request($id){return is_user_logged_in()&&get_post_type($id)===self::REQUEST && (int)get_post_field('post_author',$id)===get_current_user_id()&&get_post_status($id)==='publish';}
 private static function request_url($status){wp_safe_redirect(add_query_arg('nd_need_msg',$status,home_url('/nhu-cau-cua-toi/')));exit;}
 public static function save_request(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);
  $id=absint(self::val('id'));$nonce=self::val('ndvn_nonce');
  if(!wp_verify_nonce($nonce,'ndvn_request_save_'.$id)||($id&&!self::owned_request($id)))wp_die('Không có quyền hoặc phiên gửi đã hết hạn.',403);
  $purpose=self::val('purpose');$type=self::term(self::val('type'),'nd_type');$province=self::term(self::val('province'),'nd_location');$ward=self::term(self::val('ward'),'nd_location');
  $min=self::parse_price(self::val('min'));$max=self::parse_price(self::val('max'));
  $lo=(float)self::val('area_min');$hi=(float)self::val('area_max');
  $phone=preg_replace('/[^0-9+]/','',self::val('phone'));$note=self::val('note');
  $ward_term=$ward?get_term($ward,'nd_location'):null;
  $extra_areas=[];
  if(isset($_POST['extra_areas'])&&is_array($_POST['extra_areas'])){
   foreach(array_slice($_POST['extra_areas'],0,40) as $val){
    if(!is_scalar($val))continue;
    $area=self::term(absint($val),'nd_location');
    if($area&&$area!==$province&&$area!==$ward)$extra_areas[$area]=$area;
    if(count($extra_areas)>=12)break;
   }
  }
  $extra_areas=array_values($extra_areas);
  if(!in_array($purpose,['sale','rent'],true)||!$province||self::province_for($province)!==$province||($ward&&(!$ward_term||is_wp_error($ward_term)||(int)$ward_term->parent===0||self::province_for($ward)!==$province))||$min<0||$max<0||($min&&$max&&$min>$max)||$min>1e15||$max>1e15||$lo<0||$hi<0||$lo>1000000||$hi>1000000||($lo&&$hi&&$lo>$hi)||!preg_match('/^\+?[0-9]{9,15}$/',$phone)||(function_exists('mb_strlen')?mb_strlen($note,'UTF-8'):strlen($note))>240||!self::val('consent')){
   wp_safe_redirect(add_query_arg(['nd_need_msg'=>'invalid','edit'=>$id],home_url('/dang-nhu-cau/')));exit;
  }
  $previous=$id?self::request_data($id):[];
  if(!$id){
   if(get_transient('ndvn_req_rate_'.get_current_user_id()))self::request_url('slow');
   $count=count(get_posts(['post_type'=>self::REQUEST,'post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>16,'fields'=>'ids']));
   if($count>=15)self::request_url('limit');
   $id=wp_insert_post(['post_type'=>self::REQUEST,'post_status'=>'publish','post_author'=>get_current_user_id(),'post_title'=>'Nhu cầu '.($purpose==='rent'?'thuê':'mua').' – '.current_time('d/m/Y H:i')],true);
   if(is_wp_error($id)||!$id)self::request_url('invalid');
   update_post_meta($id,'_ndvn_req_consent_at',current_time('mysql',true));set_transient('ndvn_req_rate_'.get_current_user_id(),1,15);
  }
  $allow=self::val('allow_offers')==='1'?'1':'0';
  // Editing a paused need must not silently resume it. The separate toggle remains authoritative.
  $state=($previous && ($previous['status']??'')==='paused')?'paused':'active';
  foreach(['purpose'=>$purpose,'type'=>$type,'province'=>$province,'ward'=>$ward,'min'=>$min,'max'=>$max,'area_min'=>$lo,'area_max'=>$hi,'phone'=>$phone,'note'=>$note,'allow_offers'=>$allow,'status'=>$state] as $key=>$value)update_post_meta($id,'_ndvn_req_'.$key,$value);
  update_post_meta($id,'_ndvn_req_areas',$extra_areas);
  $scope_provinces=self::scope_provinces(['province'=>$province,'ward'=>$ward,'areas'=>$extra_areas]);
  update_post_meta($id,'_ndvn_req_province_index','|'.implode('|',$scope_provinces).'|');
  self::notify_buyer_existing_matches($id);
  if($allow==='1'&&$state==='active')self::queue_broker_matches($id);
  self::request_url('saved');
 }
 public static function pause_request(){
  $id=absint(self::val('id'));if(!self::owned_request($id)||!wp_verify_nonce(self::val('ndvn_nonce'),'ndvn_toggle_request_'.$id))wp_die('Không có quyền.',403);
  $state=get_post_meta($id,'_ndvn_req_status',true)==='paused'?'active':'paused';update_post_meta($id,'_ndvn_req_status',$state);
  if($state==='active'){self::notify_buyer_existing_matches($id);if(get_post_meta($id,'_ndvn_req_allow_offers',true)==='1')self::queue_broker_matches($id);}
  self::request_url('updated');
 }
 public static function delete_request(){
  $id=absint(self::val('id'));if(!self::owned_request($id)||!wp_verify_nonce(self::val('ndvn_nonce'),'ndvn_delete_request_'.$id))wp_die('Không có quyền.',403);
  wp_trash_post($id);self::request_url('updated');
 }
 private static function summary($need){
  $p=get_term((int)$need['province'],'nd_location');$w=!empty($need['ward'])?get_term((int)$need['ward'],'nd_location'):null;$t=!empty($need['type'])?get_term((int)$need['type'],'nd_type'):null;
  $parts=[$need['purpose']==='rent'?'Cần thuê':'Cần mua'];
  if($t&&!is_wp_error($t))$parts[]=$t->name;
  if($w&&!is_wp_error($w))$parts[]=$w->name;
  if($p&&!is_wp_error($p))$parts[]=$p->name;
  if(!empty($need['areas']))$parts[]='+ '.count((array)$need['areas']).' khu vực mở rộng';
  return implode(' · ',$parts);
 }
 private static function offers_for($id){return get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','posts_per_page'=>50,'orderby'=>'date','order'=>'DESC','meta_key'=>'_ndvn_offer_request','meta_value'=>$id]);}
 public static function my_requests(){
  if(!is_user_logged_in())return '<div class="ndvn-login-needed"><h2>Nhu cầu tìm nhà đất của tôi</h2><a class="ndvn-button" href="'.esc_url(self::login(home_url('/nhu-cau-cua-toi/'))).'">Đăng nhập</a></div>';
  $ids=get_posts(['post_type'=>self::REQUEST,'post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>30,'orderby'=>'date','order'=>'DESC','fields'=>'ids']);
  ob_start();if(class_exists('NDVN_Lead_Commerce'))echo NDVN_Lead_Commerce::wallet();echo '<div class="ndvn-discovery"><div class="ndvn-discovery-hero"><div><span class="ndvn-eyebrow">KHÔNG CÔNG KHAI THÔNG TIN LIÊN HỆ</span><h1>Nhu cầu tìm nhà đất của tôi</h1></div><a class="ndvn-button" href="'.esc_url(home_url('/dang-nhu-cau/')).'">+ Đăng nhu cầu</a></div>';
  $msg=self::param('nd_need_msg');if(in_array($msg,['saved','updated','offered','replied'],true))echo '<p role="status" class="ndvn-success">Đã cập nhật thành công.</p>';if($msg==='slow')echo '<p class="ndvn-alert">Vui lòng thử lại sau ít giây.</p>';if($msg==='unavailable')echo '<p class="ndvn-alert">Đề xuất không còn phù hợp hoặc nhu cầu đang tạm dừng. Vui lòng kiểm tra lại trước khi đồng ý.</p>';
  if(!$ids)echo '<div class="ndvn-empty">Bạn chưa đăng nhu cầu nào. Hãy nhập khu vực, ngân sách và loại BĐS đang tìm.</div>';
  foreach($ids as $id){$d=self::request_data($id);$active=$d['status']!=='paused';if($active)self::notify_buyer_existing_matches($id);
   echo '<section class="ndvn-request-card"><div class="ndvn-request-top"><div><span class="ndvn-pill">'.($active?'Đang tìm':'Đã tạm dừng').'</span><h2>'.esc_html(self::summary($d)).'</h2><p>Ngân sách: '.esc_html(($d['min']?self::format_money($d['min']):'Không giới hạn').' – '.($d['max']?self::format_money($d['max']):'Không giới hạn')).' · Diện tích từ '.esc_html($d['area_min']?:'0').' m²</p></div><div class="ndvn-request-actions"><a href="'.esc_url(add_query_arg('edit',$id,home_url('/dang-nhu-cau/'))).'">Sửa</a><form action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="ndvn_request_pause"><input type="hidden" name="id" value="'.$id.'">'.wp_nonce_field('ndvn_toggle_request_'.$id,'ndvn_nonce',true,false).'<button type="submit">'.($active?'Tạm dừng':'Bật lại').'</button></form><form action="'.esc_url(admin_url('admin-post.php')).'" method="post" onsubmit="return confirm(&quot;Xóa nhu cầu này? Những đề xuất cũ sẽ không còn chia sẻ liên hệ.&quot;)"><input type="hidden" name="action" value="ndvn_request_delete"><input type="hidden" name="id" value="'.$id.'">'.wp_nonce_field('ndvn_delete_request_'.$id,'ndvn_nonce',true,false).'<button type="submit">Xóa nhu cầu</button></form></div></div>';
   if($active){$matched=self::matching_properties($d,8);echo '<h3>Nhà đất phù hợp <span>('.count($matched).' gợi ý gần nhất)</span></h3><div class="ndvn-match-grid">';
    if(!$matched){
     echo '<p>Chưa có tin khớp <strong>toàn bộ</strong> tiêu chí. Hãy kiểm tra loại BĐS, ngân sách và diện tích, hoặc chọn thêm khu vực.</p>';
     $near=self::near_matches($d,4);
     if($near){echo '<div class="ndvn-near-match"><strong>Tin gần phù hợp (chưa phải khớp chính xác)</strong>';
      foreach($near as $item)echo '<div class="ndvn-near-item">'.self::mini_listing($item['id']).'<small>Lý do chưa khớp: '.esc_html($item['reason']).'</small></div>';
      echo '</div>';
     }
    }
    foreach($matched as $pid)echo self::mini_listing($pid);
    echo '</div>';
   }
   $offers=self::offers_for($id);echo '<h3>Đề xuất từ môi giới <span>('.count($offers).')</span></h3>';
   if(!$offers)echo '<p>Chưa có môi giới gửi đề xuất.</p>';
   foreach($offers as $offer){$property=(int)get_post_meta($offer->ID,'_ndvn_offer_property',true);$state=get_post_meta($offer->ID,'_ndvn_offer_status',true);$agent=get_userdata((int)$offer->post_author);
    echo '<div class="ndvn-offer"><div><b>'.esc_html($agent?$agent->display_name:'Môi giới').'</b> đề xuất <a href="'.esc_url(get_permalink($property)).'">'.esc_html(get_the_title($property)).'</a><small>'.esc_html(['pending'=>'Chờ trả lời','accepted'=>'Đã đồng ý chia sẻ liên hệ','rejected'=>'Đã từ chối'][$state]??'Chưa xác định').'</small></div>';
    $still_match=$active && self::match_one($property,$d) && (int)get_post_field('post_author',$property)===(int)$offer->post_author;
    if($state==='pending' && $active){if(!$still_match)echo '<small class="ndvn-muted">Tin này không còn khớp tiêu chí hoặc đã ngừng giao dịch; không thể đồng ý liên hệ.</small>';echo '<div class="ndvn-offer-actions">';foreach(($still_match?['accepted'=>'Đồng ý liên hệ','rejected'=>'Từ chối']:['rejected'=>'Từ chối']) as $value=>$label){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_offer_reply"><input type="hidden" name="id" value="'.(int)$offer->ID.'"><input type="hidden" name="decision" value="'.esc_attr($value).'">'.wp_nonce_field('ndvn_offer_reply_'.$offer->ID,'ndvn_nonce',true,false).'<button type="submit">'.esc_html($label).'</button></form>';}echo '</div>';}
    echo '</div>';
   }
   echo '</section>';
  }
  echo '</div>';return ob_get_clean();
 }
 private static function near_matches($need,$limit=4,$author=0){
  $args=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>150,'fields'=>'ids','orderby'=>'date','order'=>'DESC'];
  if($author)$args['author']=(int)$author;
  $out=[];
  foreach(get_posts($args) as $id){
   if(get_post_meta($id,'_nd_paused',true)==='1'||get_post_meta($id,'_nd_plan_listing_expired',true)==='1')continue;
   $expiry=(int)get_post_meta($id,'_nd_plan_listing_expires',true);if($expiry>0&&$expiry<time())continue;
   // Only suggest same kind of transaction; never confuse sale and rent.
   if(self::transaction_kind($id)!==($need['purpose']??''))continue;
   $reasons=[];
   if(!self::property_in_scope($id,$need))$reasons[]='khác khu vực';
   $type=(int)($need['type']??0);if($type&&!has_term($type,'nd_type',$id))$reasons[]='khác loại BĐS';
   $price=self::price_of($id);$min=(float)($need['min']??0);$max=(float)($need['max']??0);
   if(($min>0||$max>0)&&$price<=0)$reasons[]='thiếu giá';
   elseif(($min&&$price<$min)||($max&&$price>$max))$reasons[]='ngoài ngân sách';
   $area=self::area_of($id);$lo=(float)($need['area_min']??0);$hi=(float)($need['area_max']??0);
   if(($lo||$hi)&&$area<=0)$reasons[]='thiếu diện tích';
   elseif(($lo&&$area<$lo)||($hi&&$area>$hi))$reasons[]='khác diện tích';
   if(count($reasons)!==1)continue;
   $out[]=['id'=>$id,'reason'=>$reasons[0]];
   if(count($out)>=$limit)break;
  }
  return $out;
 }
 private static function mini_listing($id){
  $image=get_the_post_thumbnail_url($id,'thumbnail');
  return '<a class="ndvn-match-item" href="'.esc_url(get_permalink($id)).'">'.($image?'<img src="'.esc_url($image).'" alt="" loading="lazy">':'<span class="ndvn-match-placeholder">⌂</span>').'<span><b>'.esc_html(get_the_title($id)).'</b><small>'.esc_html(self::format_money(self::price_of($id))).' · '.esc_html(self::labels($id)).'</small></span></a>';
 }
 public static function board(){
  if(!is_user_logged_in())return '<div class="ndvn-login-needed"><h2>Nhu cầu khách đang tìm kiếm</h2><p>Đăng nhập để xem các nhu cầu cho phép môi giới gửi đề xuất.</p><a class="ndvn-button" href="'.esc_url(self::login(home_url('/khach-dang-tim/'))).'">Đăng nhập</a></div>';
  if(!current_user_can('manage_options') && get_user_meta(get_current_user_id(),'nd_profile_type',true)!=='agent')return '<div class="ndvn-login-needed"><h2>Dành cho tài khoản môi giới</h2><p>Để xem và gửi đề xuất cho nhu cầu khách đang tìm, vui lòng chuyển loại tài khoản sang Môi giới trong phần Hồ sơ & cài đặt. Gửi đề xuất cần lượt kết nối đã thanh toán hoặc do Admin cấp.</p><a class="ndvn-button" href="'.esc_url(home_url('/quan-ly-moi-gioi/#ndvn-profile-settings')).'">Cài đặt tài khoản</a></div>';
  $owned=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>150,'fields'=>'ids']);
  $page=max(1,(int)self::param('page_no','1'));
  $selected_province=self::term(self::param('province'),'nd_location');if($selected_province&&self::province_for($selected_province)!==$selected_province)$selected_province=0;
  $selected_ward=self::term(self::param('ward'),'nd_location');
  if($selected_ward&&(!$selected_province||self::province_for($selected_ward)!==$selected_province))$selected_ward=0;
  $selected_type=self::term(self::param('type'),'nd_type');$selected_purpose=self::param('purpose');
  if(!in_array($selected_purpose,['sale','rent'],true))$selected_purpose='';
  $meta=[['key'=>'_ndvn_req_allow_offers','value'=>'1'],['key'=>'_ndvn_req_status','value'=>'active']];
  if($selected_province)$meta[]=['key'=>'_ndvn_req_province','value'=>$selected_province];
  if($selected_ward)$meta[]=['key'=>'_ndvn_req_ward','value'=>$selected_ward];
  if($selected_type)$meta[]=['key'=>'_ndvn_req_type','value'=>$selected_type];
  if($selected_purpose)$meta[]=['key'=>'_ndvn_req_purpose','value'=>$selected_purpose];
  $board_args=['post_type'=>self::REQUEST,'post_status'=>'publish','posts_per_page'=>10,'paged'=>$page,'orderby'=>'date','order'=>'DESC','meta_query'=>$meta];
  $focused=absint(self::param('ndvn_need'));if($focused){$board_args['post__in']=[$focused];$board_args['paged']=1;}
  $query=new WP_Query($board_args);
  ob_start();echo '<div class="ndvn-discovery"><div class="ndvn-discovery-hero"><div><span class="ndvn-eyebrow">CHỈ HIỂN THỊ NHU CẦU ĐỒNG Ý NHẬN ĐỀ XUẤT</span><h1>Nhu cầu khách đang tìm kiếm</h1><p>Số điện thoại khách chỉ hiển thị sau khi khách đồng ý kết nối.</p></div><a class="ndvn-secondary-link" href="'.esc_url(home_url('/khach-mua-cua-toi/')).'">CRM khách hàng của tôi</a></div>';
  $may_connect=class_exists('NDVN_Lead_Commerce') && NDVN_Lead_Commerce::can_send(get_current_user_id());
  if(class_exists('NDVN_Lead_Commerce'))echo do_shortcode('[ndvn_lead_wallet]');
  if(!$may_connect)echo '<div class="ndvn-alert">Tài khoản chưa có lượt kết nối hợp lệ. Anh/chị vẫn được xem nhu cầu công khai nhưng cần mua gói hoặc được Admin cấp lượt trước khi gửi đề xuất.</div>';
  echo '<form class="ndvn-board-filter" method="get" action="'.esc_url(home_url('/khach-dang-tim/')).'"><label>Tỉnh / Thành phố<select name="province" data-ndvn-province>'.self::options('nd_location',$selected_province,true,'Tất cả khu vực').'</select></label><label>Phường / Xã<select name="ward" data-ndvn-ward>'.self::options('nd_location',$selected_ward,false,'Tất cả phường/xã').'</select></label><label>Loại nhà đất<select name="type">'.self::options('nd_type',$selected_type).'</select></label><label>Nhu cầu<select name="purpose"><option value="">Mua và thuê</option><option value="sale" '.selected($selected_purpose,'sale',false).'>Cần mua</option><option value="rent" '.selected($selected_purpose,'rent',false).'>Cần thuê</option></select></label><button type="submit">Lọc nhu cầu</button></form>';
  if(!$owned)echo '<div class="ndvn-alert">Bạn chưa có tin công khai do tài khoản này đứng tên. Đăng tin và chờ duyệt để gửi đề xuất.</div>';
  if(!$query->have_posts())echo '<div class="ndvn-empty">Chưa có nhu cầu công khai tiêu chí nào để môi giới gửi đề xuất.</div>';
  foreach($query->posts as $request){$id=$request->ID;if((int)$request->post_author===get_current_user_id())continue;$d=self::request_data($id);
   $matched=[];foreach($owned as $pid){if(self::match_one($pid,$d))$matched[]=$pid;if(count($matched)>=20)break;}
   echo '<section class="ndvn-request-card"><div class="ndvn-request-top"><div><span class="ndvn-pill">Đang tìm</span><h2>'.esc_html(self::summary($d)).'</h2><p>Ngân sách: '.esc_html(($d['min']?self::format_money($d['min']):'Không giới hạn').' – '.($d['max']?self::format_money($d['max']):'Không giới hạn')).' · Tối thiểu '.esc_html($d['area_min']?:'0').' m²</p></div></div>';
   if($matched && !$may_connect)echo '<p class="ndvn-muted">Có '.(int)count($matched).' BĐS phù hợp trong tin của bạn. Cần có lượt kết nối mới được gửi đề xuất.</p>';
   if($matched && $may_connect){echo '<form class="ndvn-offer-form" action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="ndvn_send_offer"><input type="hidden" name="request_id" value="'.$id.'">'.wp_nonce_field('ndvn_send_offer_'.$id,'ndvn_nonce',true,false).'<label>Chọn tin phù hợp từ giỏ hàng của bạn<select name="property_id">';foreach($matched as $pid)echo '<option value="'.$pid.'">'.esc_html(get_the_title($pid)).'</option>';echo '</select></label><button type="submit">Gửi đề xuất</button></form>';}
   elseif(!$matched) {echo '<p class="ndvn-muted">Chưa có tin của bạn khớp đầy đủ tiêu chí. Không thể gửi đề xuất tự động khi còn điều kiện sai.</p>';
    $near=self::near_matches($d,3,get_current_user_id());if($near){echo '<p class="ndvn-muted">Tin gần phù hợp:</p>';foreach($near as $item)echo '<p class="ndvn-muted">#'.(int)$item['id'].' · '.esc_html(get_the_title($item['id'])).' — '.esc_html($item['reason']).'</p>';}
   }
   echo '</section>';
  }
  if($query->max_num_pages>1){echo '<nav class="ndvn-pages" aria-label="Trang nhu cầu">';for($i=1;$i<=min(30,(int)$query->max_num_pages);$i++)echo '<a href="'.esc_url(add_query_arg(['page_no'=>$i,'province'=>$selected_province,'ward'=>$selected_ward,'type'=>$selected_type,'purpose'=>$selected_purpose],home_url('/khach-dang-tim/'))).'"'.($i===$page?' aria-current="page"':'').'>'.$i.'</a>';echo '</nav>';}
  // Accepted proposals remain visible here even when the buyer has paused the need.
  $sent=get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>40]);
  echo '<section class="ndvn-request-card"><h2>Đề xuất của tôi</h2>';
  if(!$sent)echo '<p>Chưa gửi đề xuất nào.</p>';
  foreach($sent as $offer){$request=(int)get_post_meta($offer->ID,'_ndvn_offer_request',true);$pid=(int)get_post_meta($offer->ID,'_ndvn_offer_property',true);$status=get_post_meta($offer->ID,'_ndvn_offer_status',true);
   if(get_post_type($request)!==self::REQUEST)continue;
   $label=['pending'=>'Chờ khách trả lời','accepted'=>'Khách đã đồng ý','rejected'=>'Khách từ chối'][$status]??'Đã lưu';
   echo '<p><strong>'.esc_html($label).'</strong> · '.esc_html(get_the_title($pid));
   if($status==='accepted' && get_post_status($request)==='publish'){$phone=get_post_meta($request,'_ndvn_req_phone',true);echo ' · <a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',$phone)).'">Liên hệ khách: '.esc_html($phone).'</a>';}
   echo '</p>';
  }
  echo '</section></div>';wp_reset_postdata();return ob_get_clean();
 }
 public static function send_offer(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);
  $request=absint(self::val('request_id'));$pid=absint(self::val('property_id'));
  if(!$request||get_post_type($request)!==self::REQUEST||get_post_status($request)!=='publish'||(int)get_post_field('post_author',$request)===get_current_user_id()||!wp_verify_nonce(self::val('ndvn_nonce'),'ndvn_send_offer_'.$request))wp_die('Đề xuất không hợp lệ.',403);
  $d=self::request_data($request);
  if($d['status']!=='active'||$d['allow_offers']!=='1'||(int)get_post_field('post_author',$pid)!==get_current_user_id()||!self::match_one($pid,$d))wp_die('BĐS chưa phù hợp hoặc nhu cầu đã tạm dừng.',403);
  $exists=get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','author'=>get_current_user_id(),'fields'=>'ids','posts_per_page'=>1,'meta_query'=>[['key'=>'_ndvn_offer_request','value'=>$request],['key'=>'_ndvn_offer_property','value'=>$pid]]]);
  if($exists){wp_safe_redirect(home_url('/khach-dang-tim/'));exit;}
  $total_offers=get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','author'=>get_current_user_id(),'fields'=>'ids','posts_per_page'=>4,'meta_key'=>'_ndvn_offer_request','meta_value'=>$request]);
  if(count($total_offers)>=3)wp_die('Mỗi môi giới tối đa 3 đề xuất cho một nhu cầu.',429);
  if(get_transient('ndvn_offer_rate_'.get_current_user_id()))wp_die('Bạn gửi quá nhanh. Vui lòng thử sau.',429);
  if(!class_exists('NDVN_Lead_Commerce') || !NDVN_Lead_Commerce::can_send(get_current_user_id()))wp_die('Bạn chưa có lượt kết nối hợp lệ. Vui lòng đăng ký gói hoặc liên hệ Admin.',403);
  // One submission per agent/request at a time, including concurrent browser tabs.
  $lock='ndvn_offer_submit_lock_'.get_current_user_id().'_'.$request;
  if(!add_option($lock,(string)time(),'','no')){
   $locked_at=(int)get_option($lock);
   if($locked_at>0 && $locked_at<time()-120){delete_option($lock);}
   if(!add_option($lock,(string)time(),'','no'))wp_die('Đề xuất đang được xử lý. Vui lòng thử lại.',429);
  }
  $failure=null;
  try {
   // Repeat checks after the lock; a parallel browser request might have just created an offer.
   $duplicate=get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','author'=>get_current_user_id(),'fields'=>'ids','posts_per_page'=>1,'meta_query'=>[['key'=>'_ndvn_offer_request','value'=>$request],['key'=>'_ndvn_offer_property','value'=>$pid]]]);
   if($duplicate)throw new RuntimeException('Đề xuất này đã được gửi.',409);
   $prior=get_posts(['post_type'=>self::OFFER,'post_status'=>'publish','author'=>get_current_user_id(),'fields'=>'ids','posts_per_page'=>4,'meta_key'=>'_ndvn_offer_request','meta_value'=>$request]);
   if(count($prior)>=3)throw new RuntimeException('Mỗi môi giới tối đa 3 đề xuất cho một nhu cầu.',429);
   if(!NDVN_Lead_Commerce::spend_for_offer(get_current_user_id()))throw new RuntimeException('Không đủ lượt kết nối. Vui lòng đăng ký gói.',403);
   $offer=wp_insert_post(['post_type'=>self::OFFER,'post_status'=>'publish','post_author'=>get_current_user_id(),'post_title'=>'Đề xuất cho nhu cầu #'.$request],true);
   if(is_wp_error($offer)||!$offer){
    if(!NDVN_Lead_Commerce::rollback_reservation(get_current_user_id()))wp_mail(get_option('admin_email'),'Cần đối soát ví kết nối','Không thể hoàn lượt sau khi tạo đề xuất lỗi cho môi giới #'.get_current_user_id());
    throw new RuntimeException('Không thể lưu đề xuất.',500);
   }
   $saved=NDVN_Lead_Commerce::reserve_saved_offer($offer,get_current_user_id());
   $saved=update_post_meta($offer,'_ndvn_offer_request',$request)!==false && $saved;
   $saved=update_post_meta($offer,'_ndvn_offer_property',$pid)!==false && $saved;
   $saved=update_post_meta($offer,'_ndvn_offer_status','pending')!==false && $saved;
   if(!$saved){
    wp_delete_post($offer,true);
    if(!NDVN_Lead_Commerce::rollback_reservation(get_current_user_id()))wp_mail(get_option('admin_email'),'Cần đối soát ví kết nối','Không thể hoàn lượt sau khi lưu đề xuất lỗi cho môi giới #'.get_current_user_id());
    throw new RuntimeException('Không thể lưu đầy đủ đề xuất. Vui lòng thử lại.',500);
   }
   set_transient('ndvn_offer_rate_'.get_current_user_id(),1,30);
  } catch (RuntimeException $error) {$failure=$error;}
  finally {delete_option($lock);}
  if($failure)wp_die(esc_html($failure->getMessage()),'', ['response'=>$failure->getCode()?:403]);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$request),'crm','Môi giới gửi BĐS phù hợp','Có một đề xuất mới. Xem để quyết định có chia sẻ liên hệ hay không.',home_url('/nhu-cau-cua-toi/'));
  wp_safe_redirect(add_query_arg('nd_offer','sent',home_url('/khach-dang-tim/')));exit;
 }
 public static function reply_offer(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);
  $id=absint(self::val('id'));$decision=self::val('decision');
  if(get_post_type($id)!==self::OFFER||!in_array($decision,['accepted','rejected'],true)||!wp_verify_nonce(self::val('ndvn_nonce'),'ndvn_offer_reply_'.$id))wp_die('Không hợp lệ.',403);
  $request=(int)get_post_meta($id,'_ndvn_offer_request',true);
  if((int)get_post_field('post_author',$request)!==get_current_user_id()||get_post_status($request)!=='publish'||get_post_meta($id,'_ndvn_offer_status',true)!=='pending')wp_die('Bạn không có quyền hoặc đề xuất đã được xử lý.',403);
  $locked=false;
  if(class_exists('NDVN_Lead_Commerce')){
   $locked=NDVN_Lead_Commerce::claim_offer_decision($id);
   if(!$locked)wp_die('Đề xuất đang được xử lý. Vui lòng thử lại.',409);
  }
  $error=null;$expired=false;
  try {
   // Recheck under the offer-level lock, shared with the 7-day expiry process.
   if(get_post_meta($id,'_ndvn_offer_status',true)!=='pending')throw new RuntimeException('Đề xuất đã được xử lý.',409);
   if(class_exists('NDVN_Lead_Commerce') && NDVN_Lead_Commerce::offer_timed_out($id)){
    $expired=true;
   } elseif($decision==='accepted'){
    $need=self::request_data($request);$property=(int)get_post_meta($id,'_ndvn_offer_property',true);
    if(($need['status']??'')!=='active'||!self::match_one($property,$need)||(int)get_post_field('post_author',$property)!==(int)get_post_field('post_author',$id))throw new RuntimeException('Nhu cầu hoặc tin đề xuất không còn phù hợp.',409);
   }
   if(!$expired){
    if($decision==='rejected' && class_exists('NDVN_Lead_Commerce') && get_post_meta($id,'_ndvn_lead_reserved',true)==='1' && get_post_meta($id,'_ndvn_lead_refunded',true)!=='1' && !NDVN_Lead_Commerce::refund_offer($id,'rejected'))throw new RuntimeException('Chưa hoàn được lượt kết nối. Vui lòng thử lại.',503);
    update_post_meta($id,'_ndvn_offer_status',$decision);
   }
  } catch (RuntimeException $ex) {$error=$ex;}
  finally {if($locked)NDVN_Lead_Commerce::release_offer_decision($id);}
  if($error)wp_die(esc_html($error->getMessage()),'', ['response'=>$error->getCode()?:403]);
  if($expired){
   if(class_exists('NDVN_Lead_Commerce'))NDVN_Lead_Commerce::expire_one($id);
   wp_die('Đề xuất đã hết hạn 7 ngày và không thể chấp thuận hoặc từ chối nữa. Hệ thống sẽ xử lý hoàn lượt nếu có.',409);
  }
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'crm',$decision==='accepted'?'Khách đồng ý nhận tư vấn':'Khách đã từ chối đề xuất',$decision==='accepted'?'Bạn có thể xem số liên hệ trong mục Khách đang tìm.':'Khách đã từ chối đề xuất cho tin của bạn.',home_url('/khach-dang-tim/'));
  self::request_url('replied');
 }
 private static function notify_buyer_existing_matches($request){
  $need=self::request_data($request);
  if(($need['status']??'')!=='active')return;
  $ids=self::matching_properties($need,8);
  if(!$ids)return;
  $fingerprint=md5(implode(',',$ids));
  if(get_post_meta($request,'_ndvn_req_last_match_digest',true)===$fingerprint)return;
  update_post_meta($request,'_ndvn_req_last_match_digest',$fingerprint);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$request),'listing','Đã tìm thấy BĐS phù hợp',count($ids).' tin đang công khai phù hợp với nhu cầu vừa đăng hoặc chỉnh sửa. Xem thông tin và liên hệ người đăng nếu muốn.',home_url('/nhu-cau-cua-toi/'));
 }
 public static function schedule_matching_reconcile(){
  if(get_option('ndvn_matching_reconciled_version')==='3.5.18'||get_option('ndvn_matching_reconcile_started')==='3.5.18')return;
  if(wp_schedule_single_event(time()+60,'ndvn_matching_reconcile',[1]))update_option('ndvn_matching_reconcile_started','3.5.18',false);
 }
 public static function reconcile_matching($page=1){
  $page=max(1,min(500,(int)$page));$batch=12;
  $ids=get_posts(['post_type'=>self::REQUEST,'post_status'=>'publish','posts_per_page'=>$batch,'paged'=>$page,'fields'=>'ids','orderby'=>'ID','order'=>'ASC','meta_query'=>[['key'=>'_ndvn_req_status','value'=>'active']]]);
  foreach($ids as $id){
   self::notify_buyer_existing_matches($id);
   if(get_post_meta($id,'_ndvn_req_allow_offers',true)==='1')self::queue_broker_matches($id);
  }
  if(count($ids)===$batch&&$page<500)wp_schedule_single_event(time()+45,'ndvn_matching_reconcile',[$page+1]);
  else update_option('ndvn_matching_reconciled_version','3.5.18',false);
 }
 private static function queue_broker_matches($request){
  $args=[(int)$request];
  if(!wp_next_scheduled('ndvn_notify_matching_request',$args))wp_schedule_single_event(time()+45,'ndvn_notify_matching_request',$args);
 }
 public static function notify_new_request($request){
  $request=absint($request);
  if(get_post_type($request)!==self::REQUEST||get_post_status($request)!=='publish')return;
  $need=self::request_data($request);
  if(($need['status']??'')!=='active'||($need['allow_offers']??'')!=='1')return;
  // Only users with a CURRENT public listing matching the need are notified.
  // Limit fan-out and never include name, private phone or free-text notes.
  $candidates=self::matching_properties($need,80);
  if(!$candidates)return;
  $buyers=(int)get_post_field('post_author',$request);$users=[];
  foreach($candidates as $pid){
   $uid=(int)get_post_field('post_author',$pid);
   if($uid<1||$uid===$buyers||isset($users[$uid]))continue;
   $users[$uid]=$uid;
   if(count($users)>=25)break;
  }
  foreach($users as $uid){
   $key='_ndvn_req_alerted_broker_'.$uid;
   $fingerprint=md5(implode('|',[$need['purpose']??'', $need['type']??'',implode(',',self::scope_terms($need)),$need['min']??'', $need['max']??'', $need['area_min']??'', $need['area_max']??'']));
   if(get_post_meta($request,$key,true)===$fingerprint)continue;
   if(class_exists('NhaDep_AI_Notifications')){
    $url=add_query_arg('ndvn_need',(int)$request,home_url('/khach-dang-tim/'));
    if(NhaDep_AI_Notifications::add($uid,'crm','Có khách đang tìm BĐS phù hợp','Có nhu cầu mua/thuê phù hợp với tin công khai của bạn. Xem tiêu chí và gửi đề xuất qua website.',$url))update_post_meta($request,$key,$fingerprint);
   }
  }
 }
 public static function on_property_publish($new,$old,$post){
  if($post->post_type!=='nd_property'||$new!=='publish'||$old==='publish')return;
  $args=[(int)$post->ID];if(!wp_next_scheduled('ndvn_notify_matching_property',$args))wp_schedule_single_event(time()+45,'ndvn_notify_matching_property',$args);
 }
 public static function notify_new_property($pid,$page=1){
  if(get_post_type($pid)!=='nd_property'||get_post_status($pid)!=='publish')return;
  $loc=wp_get_post_terms($pid,'nd_location',['fields'=>'ids']);if(is_wp_error($loc)||!$loc)return;
  $provinces=[];foreach($loc as $t){$p=self::province_for((int)$t);if($p)$provinces[$p]=$p;}
  if(!$provinces)return;
  $page=max(1,min(500,(int)$page));$batch=120;
  $geo_query=['relation'=>'OR',['key'=>'_ndvn_req_province','value'=>array_values($provinces),'compare'=>'IN']];
  foreach(array_values($provinces) as $province)$geo_query[]=['key'=>'_ndvn_req_province_index','value'=>'|'.$province.'|','compare'=>'LIKE'];
  $ids=get_posts(['post_type'=>self::REQUEST,'post_status'=>'publish','posts_per_page'=>$batch,'paged'=>$page,'orderby'=>'ID','order'=>'ASC','fields'=>'ids','meta_query'=>['relation'=>'AND',['key'=>'_ndvn_req_status','value'=>'active'],$geo_query]]);
  foreach($ids as $id){$uid=(int)get_post_field('post_author',$id);if($uid===(int)get_post_field('post_author',$pid))continue;
   if(!self::match_one($pid,self::request_data($id)))continue;
   $key='_ndvn_notified_listing_'.$pid;
   if(get_post_meta($id,$key,true))continue;
   update_post_meta($id,$key,'1');
   if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'listing','Có BĐS mới phù hợp nhu cầu','Có một tin vừa được duyệt, phù hợp với khu vực và ngân sách bạn đã lưu.',home_url('/nhu-cau-cua-toi/'));
  }
  if(count($ids)===$batch && $page<500){$args=[(int)$pid,$page+1];if(!wp_next_scheduled('ndvn_notify_matching_property',$args))wp_schedule_single_event(time()+30,'ndvn_notify_matching_property',$args);}
 }
}
NDVN_Discovery_Matching::boot();
