<?php
/** NHADATVN – Địa điểm nổi bật gần bất động sản (UBND, trường học, bệnh viện, chợ, ngân hàng…).
 * Dữ liệu © OpenStreetMap contributors (ODbL) lấy qua Overpass API, lưu đệm theo từng tin 60 ngày.
 * Chỉ dùng cho tin đã có tọa độ; không tự suy đoán vị trí.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Nearby{
 const META='_ndvn_nearby';
 const RADIUS=2000;
 const TTL=60*DAY_IN_SECONDS;
 const ENDPOINTS=['https://overpass.osm.jp/api/interpreter','https://maps.mail.ru/osm/tools/overpass/api/interpreter','https://overpass-api.de/api/interpreter','https://overpass.kumi.systems/api/interpreter','https://overpass.private.coffee/api/interpreter'];
 static function cats(){return [
  'admin'=>['Cơ quan hành chính','🏛️'],
  'school'=>['Trường học','🎓'],
  'health'=>['Bệnh viện & y tế','🏥'],
  'market'=>['Chợ & siêu thị','🛒'],
  'bank'=>['Ngân hàng','🏦'],
  'park'=>['Công viên & thể thao','🌳'],
  'transport'=>['Giao thông','🚌'],
 ];}
 static function boot(){
  add_action('ndvn_property_after_map',[__CLASS__,'render'],10,1);
  add_action('wp_ajax_ndvn_nearby',[__CLASS__,'ajax']);add_action('wp_ajax_nopriv_ndvn_nearby',[__CLASS__,'ajax']);
  add_action('ndvn_nearby_fetch',[__CLASS__,'fetch_for']);
  add_action('updated_post_meta',[__CLASS__,'on_meta'],10,4);add_action('added_post_meta',[__CLASS__,'on_meta'],10,4);
  add_action('admin_post_ndvn_nearby_refresh',[__CLASS__,'refresh']);
  add_action('ndvn_nearby_backfill',[__CLASS__,'backfill']);
  add_action('init',function(){if(!wp_next_scheduled('ndvn_nearby_backfill'))wp_schedule_event(time()+300,'hourly','ndvn_nearby_backfill');});
  add_action('wp_enqueue_scripts',function(){if(is_singular('nd_property')){$f=dirname(__DIR__).'/assets/nearby.css';if(is_readable($f))wp_enqueue_style('ndvn-nearby',plugins_url('../assets/nearby.css',__FILE__),[],(string)filemtime($f));}});
 }
 static function on_meta($mid,$pid,$key,$val){
  if(($key==='_nd_lat'||$key==='_nd_lng')&&get_post_type($pid)==='nd_property'&&!wp_next_scheduled('ndvn_nearby_fetch',[(int)$pid]))wp_schedule_single_event(time()+30,'ndvn_nearby_fetch',[(int)$pid]);
 }
 static function coords($id){$a=get_post_meta($id,'_nd_lat',true);$b=get_post_meta($id,'_nd_lng',true);if(!is_numeric($a)||!is_numeric($b)||((float)$a==0&&(float)$b==0))return null;return [(float)$a,(float)$b];}
 static function cached($id){
  $c=self::coords($id);if(!$c)return null;$d=get_post_meta($id,self::META,true);
  if(!is_array($d)||empty($d['at']))return null;
  if(abs(($d['lat']??0)-$c[0])>0.0005||abs(($d['lng']??0)-$c[1])>0.0005)return null; // đã đổi vị trí
  if($d['at']<time()-self::TTL||($d['v']??1)<6)return null;
  return $d;
 }
 private static function dist($a,$b,$c,$d){$r=6371000;$p=M_PI/180;$x=sin(($c-$a)*$p/2)**2+cos($a*$p)*cos($c*$p)*sin(($d-$b)*$p/2)**2;return 2*$r*asin(min(1,sqrt($x)));}
 static function query($lat,$lng){
  $a='(around:'.self::RADIUS.','.$lat.','.$lng.')';
  return '[out:json][timeout:25];('
   .'nwr'.$a.'["amenity"~"^(townhall|police|courthouse|post_office|school|kindergarten|college|university|hospital|clinic|marketplace|bank|bus_station)$"];'
   .'nwr'.$a.'["office"="government"];'
   .'nwr'.$a.'["shop"~"^(supermarket|mall|department_store)$"];'
   .'nwr'.$a.'["leisure"~"^(park|sports_centre|stadium)$"];'
   .'nwr'.$a.'["railway"="station"];'
   .');out center tags 400;';
 }
 static function classify($t){
  $am=$t['amenity']??'';
  if(in_array($am,['townhall','police','courthouse','post_office'],true)||($t['office']??'')==='government')return 'admin';
  if(in_array($am,['school','kindergarten','college','university'],true))return 'school';
  if(in_array($am,['hospital','clinic'],true))return 'health';
  if($am==='marketplace'||in_array($t['shop']??'',['supermarket','mall','department_store'],true))return 'market';
  if($am==='bank')return 'bank';
  if(in_array($t['leisure']??'',['park','sports_centre','stadium'],true))return 'park';
  if($am==='bus_station'||($t['railway']??'')==='station')return 'transport';
  return '';
 }
 /** Chuyển kết quả Overpass thành danh sách gọn theo nhóm (tối đa 4 địa điểm gần nhất mỗi nhóm). */
 static function parse($json,$lat,$lng){
  $els=is_array($json)&&isset($json['elements'])?$json['elements']:[];$by=[];$seen=[];
  foreach($els as $e){
   $t=$e['tags']??[];$name=trim((string)($t['name:vi']??$t['name']??''));if($name==='')continue;
   $la=$e['lat']??($e['center']['lat']??null);$lo=$e['lon']??($e['center']['lon']??null);if($la===null||$lo===null)continue;
   $cat=self::classify($t);if(!$cat)continue;
   // Lọc dữ liệu kém: tên viết thường/quá ngắn (thường là tiệm nhỏ gắn nhầm thẻ), bưu cục tư nhân.
   if(mb_strlen($name)<4||mb_strtolower(mb_substr($name,0,1))===mb_substr($name,0,1)&&!preg_match('/^\d/u',$name))continue;
   if(($t['amenity']??'')==='post_office'&&!preg_match('/bưu\s*(điện|cục)|vnpost/iu',$name))continue;
   if(($t['amenity']??'')==='marketplace'&&!preg_match('/chợ|market/iu',$name))continue;
   if(in_array($t['shop']??'',['mall','department_store'],true)&&!preg_match('/vincom|aeon|lotte|tttm|trung\s*tâm\s*thương\s*mại|plaza|mall|center|centre|parkson|takashimaya|crescent|co\.?op|go!|big\s*c|siêu\s*thị|mart/iu',$name))continue;
   if(($t['shop']??'')==='supermarket'&&!preg_match('/mart|co\.?op|bách\s*hóa|siêu\s*thị|lotte|aeon|big\s*c|go!|emart|mega|kingfood|satra|vinmart|winmart|mm\s|bhx|tops|familymart|ministop|circle/iu',$name))continue;
   $k=$cat.'|'.mb_strtolower($name);if(isset($seen[$k]))continue;$seen[$k]=1;
   $tg='';foreach(['amenity','shop','office','leisure','railway'] as $kk)if(!empty($t[$kk])){$tg=$kk.'='.$t[$kk];break;}
   $by[$cat][]=['k'=>$tg,'n'=>mb_substr($name,0,90),'lat'=>round((float)$la,6),'lng'=>round((float)$lo,6),'d'=>(int)round(self::dist($lat,$lng,(float)$la,(float)$lo))];
  }
  $out=[];foreach(array_keys(self::cats()) as $c){if(empty($by[$c]))continue;usort($by[$c],function($x,$y){return $x['d']<=>$y['d'];});$out[$c]=array_slice($by[$c],0,4);}
  return $out;
 }
 static function fetch_for($id){
  $id=(int)$id;$c=self::coords($id);if(!$c)return null;
  if(get_transient('ndvn_nb_lock_'.$id))return null;set_transient('ndvn_nb_lock_'.$id,1,60);
  $q=self::query($c[0],$c[1]);$json=null;$errs=[];@set_time_limit(120);
  $eps=self::ENDPOINTS;$best=get_option('ndvn_nearby_ep');if($best&&in_array($best,$eps,true))$eps=array_values(array_unique(array_merge([$best],$eps)));$start=time();
  foreach($eps as $ep){if(time()-$start>70)break;
   $r=wp_remote_post($ep,['timeout'=>20,'user-agent'=>'NHADATVN.VN nearby-places/1.0 (+'.home_url('/').')','headers'=>['Accept'=>'application/json'],'body'=>['data'=>$q]]);
   $code=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
   if($code===200){$j=json_decode((string)wp_remote_retrieve_body($r),true);if(is_array($j)&&isset($j['elements'])){$json=$j;update_option('ndvn_nearby_ep',$ep,false);break;}$errs[]=wp_parse_url($ep,PHP_URL_HOST).': dữ liệu không hợp lệ';}
   else $errs[]=wp_parse_url($ep,PHP_URL_HOST).': '.(is_wp_error($r)?$r->get_error_message():'HTTP '.$code.' '.mb_substr(trim(wp_strip_all_tags((string)wp_remote_retrieve_body($r))),0,80));
  }
  update_option('ndvn_nearby_last',['t'=>time(),'id'=>$id,'ok'=>(bool)$json,'errs'=>$errs],false);
  delete_transient('ndvn_nb_lock_'.$id);
  if(!$json){update_post_meta($id,'_ndvn_nearby_fail',time());return null;}
  $d=['v'=>6,'at'=>time(),'lat'=>$c[0],'lng'=>$c[1],'items'=>self::parse($json,$c[0],$c[1])];
  update_post_meta($id,self::META,$d);delete_post_meta($id,'_ndvn_nearby_fail');
  return $d;
 }
 static function time_label($m){
  if($m<=1000)return max(1,(int)round($m/75)).' phút đi bộ';
  return max(2,(int)round($m/400)).' phút xe máy'; // ~24 km/h trong đô thị
 }
 static function short_time($m){return $m<=1000?max(1,(int)round($m/75)).'′ đi bộ':max(2,(int)round($m/400)).'′ xe máy';}
 static function dist_label($m){return $m<1000?(round($m/10)*10).' m':str_replace('.',',',(string)round($m/1000,1)).' km';}
 static function html($id,$d){
  $items=$d['items']??[];
  if(!$items)return '<p class="ndnb-empty">Chưa có dữ liệu địa điểm công cộng trong bán kính 2 km quanh vị trí này.</p>';
  $cats=self::cats();
  // Hàng tóm tắt: địa điểm gần nhất của mỗi nhóm.
  $h='<ul class="ndnb-sum">';foreach($items as $c=>$list){if(!isset($cats[$c])||!$list)continue;$x=$list[0];
   $h.='<li><span aria-hidden="true">'.$cats[$c][1].'</span><span><small>'.esc_html($cats[$c][0]).'</small><b>'.esc_html(self::dist_label($x['d'])).'</b></span></li>';}
  $h.='</ul><div class="ndnb-grid">';
  $row=function($x){$u='https://www.google.com/maps/search/?api=1&query='.rawurlencode($x['lat'].','.$x['lng']);
   return '<li><a href="'.esc_url($u).'" target="_blank" rel="noopener nofollow"><span class="ndnb-name" data-k="'.esc_attr($x['k']??'').'">'.esc_html($x['n']).'</span><span class="ndnb-d"><b>'.esc_html(self::dist_label($x['d'])).'</b><small title="'.esc_attr(self::time_label($x['d'])).'">'.esc_html(self::short_time($x['d'])).'</small></span></a></li>';};
  foreach($items as $c=>$list){if(!isset($cats[$c]))continue;
   $h.='<div class="ndnb-cat"><h3><span aria-hidden="true">'.$cats[$c][1].'</span>'.esc_html($cats[$c][0]).'</h3><ul>';
   foreach(array_slice($list,0,2) as $x)$h.=$row($x);$h.='</ul>';
   $more=array_slice($list,2);if($more){$h.='<details><summary>+ '.count($more).' địa điểm khác</summary><ul>';foreach($more as $x)$h.=$row($x);$h.='</ul></details>';}
   $h.='</div>';}
  return $h.'</div>';
 }
 static function render($id=0){
  $id=$id?:get_the_ID();if(!self::coords($id))return;$d=self::cached($id);
  echo '<section class="ndnb" aria-labelledby="ndnb-title"><div class="ndnb-head"><h2 id="ndnb-title">Địa điểm nổi bật xung quanh</h2><span>Bán kính 2 km · khoảng cách đường chim bay</span></div>';
  if($d)echo self::html($id,$d);
  else{
   $fail=(int)get_post_meta($id,'_ndvn_nearby_fail',true);
   if($fail&&$fail>time()-30*MINUTE_IN_SECONDS)echo '<p class="ndnb-empty">Đang cập nhật danh sách địa điểm xung quanh, vui lòng quay lại sau.</p>';
   else{echo '<div class="ndnb-load" data-ndnb="'.(int)$id.'"><span class="ndnb-spin"></span> Đang tìm UBND, trường học, bệnh viện, chợ… gần đây</div>';
    echo '<script>(function(){var b=document.querySelector("[data-ndnb]");if(!b)return;var n=0,go=function(){fetch('.wp_json_encode(admin_url('admin-ajax.php')).'+"?action=ndvn_nearby&id="+b.dataset.ndnb).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data.pending&&++n<12){setTimeout(go,8000);return;}b.outerHTML=(j&&j.success&&j.data.html)?j.data.html:"<p class=\"ndnb-empty\">Chưa tải được địa điểm xung quanh, vui lòng quay lại sau.</p>";}).catch(function(){b.outerHTML="<p class=\"ndnb-empty\">Chưa tải được địa điểm xung quanh.</p>";});};if("IntersectionObserver" in window){var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){o.disconnect();go();}},{rootMargin:"400px"});o.observe(b);}else go();})();</script>';}
  }
  echo '<p class="ndnb-src">Dữ liệu địa điểm © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener nofollow">OpenStreetMap</a>. Thông tin tham khảo, có thể chưa đầy đủ.';
  // Admins only, and only on the listing whose last fetch failed; technical details folded.
  if(current_user_can('manage_options')){$l=get_option('ndvn_nearby_last');if(is_array($l)&&empty($l['ok'])&&!empty($l['errs'])&&(int)($l['id']??0)===(int)$id&&$l['t']>time()-DAY_IN_SECONDS)
   echo '</p><details class="ndnb-err"><summary>⚠️ Máy chủ bản đồ đang bận, chưa cập nhật được địa điểm'.($d?' (đang hiện dữ liệu cũ)':'').' – hệ thống sẽ tự thử lại</summary><small>'.esc_html(implode(' | ',$l['errs'])).'</small></details><p class="ndnb-src">';}
  if(current_user_can('edit_post',$id))echo ' · <a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=ndvn_nearby_refresh&id='.$id),'ndvn_nb_'.$id)).'">Làm mới</a>';
  echo '</p></section>';
 }
 static function ajax(){
  $id=absint($_GET['id']??0);if(!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')wp_send_json_error([],404);
  $d=self::cached($id);
  if(!$d){$fail=(int)get_post_meta($id,'_ndvn_nearby_fail',true);
   if($fail&&$fail>time()-30*MINUTE_IN_SECONDS)wp_send_json_error(['html'=>'']);
   if(!get_transient('ndvn_nb_lock_'.$id)&&!wp_next_scheduled('ndvn_nearby_fetch',[$id])){wp_schedule_single_event(time(),'ndvn_nearby_fetch',[$id]);if(function_exists('spawn_cron'))spawn_cron();}
   wp_send_json_success(['pending'=>1]);}
  wp_send_json_success(['html'=>self::html($id,$d)]);
 }
 /** Mỗi giờ lấy sẵn dữ liệu cho tối đa 6 tin công khai chưa có (mới nhất trước). */
 static function backfill(){
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>60,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'date','order'=>'DESC','meta_query'=>[['key'=>'_nd_lat','compare'=>'EXISTS']]]);
  $n=0;foreach($ids as $id){if($n>=6)break;if(self::cached($id))continue;$f=(int)get_post_meta($id,'_ndvn_nearby_fail',true);if($f&&$f>time()-6*HOUR_IN_SECONDS)continue;$n++;if(!self::fetch_for($id))break;sleep(2);}
 }
 static function refresh(){
  $id=absint($_GET['id']??0);if(!$id||!current_user_can('edit_post',$id))wp_die('Không có quyền.',403);check_admin_referer('ndvn_nb_'.$id);
  delete_post_meta($id,self::META);delete_post_meta($id,'_ndvn_nearby_fail');self::fetch_for($id);
  wp_safe_redirect(get_permalink($id).'#ndnb-title');exit;
 }
}
NDVN_Nearby::boot();
