<?php
/** NHADATVN – "Nhà đất gần tôi" + giá thị trường tham khảo quanh vị trí người dùng.
 * Vị trí chỉ dùng để tính toán trong yêu cầu, KHÔNG lưu lại. Giá tham khảo chỉ tính từ giá chào của tin
 * đang công khai trên website (không phải giá giao dịch thực tế).
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Near_Me{
 const SLUG='gan-toi';
 const RADII=[1,2,5,10,20,50];
 static function boot(){
  add_shortcode('ndvn_near_me',[__CLASS__,'page']);
  add_action('wp_ajax_ndvn_near',[__CLASS__,'ajax']);add_action('wp_ajax_nopriv_ndvn_near',[__CLASS__,'ajax']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets']);
  add_action('init',[__CLASS__,'ensure_page'],30);
  // fix-qa: phiên bản dữ liệu tin – đổi khi tin đổi trạng thái/vị trí/giá → bộ nhớ đệm "Gần tôi" & "Giá thị trường" tự làm mới.
  add_action('transition_post_status',function($n,$o,$p){if($p&&$p->post_type==='nd_property'&&$n!==$o)self::bump();},10,3);
  foreach(['updated_post_meta','added_post_meta','deleted_post_meta'] as $h)add_action($h,function($mid,$pid,$key){if(in_array($key,['_nd_lat','_nd_lng','_nd_price','_nd_area','_nd_paused','_nd_closed','_nd_price_display'],true)&&get_post_type($pid)==='nd_property')self::bump();},10,3);
 }
 static function ver(){return (string)get_option('ndvn_listing_ver','1');}
 static function bump(){update_option('ndvn_listing_ver',(string)microtime(true),false);}
 static function url(){return home_url('/'.self::SLUG.'/');}
 static function ensure_page(){
  if(get_option('ndvn_near_page')==='1')return;
  if(!get_page_by_path(self::SLUG)){
   wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>self::SLUG,'post_title'=>'Nhà đất gần tôi & giá khu vực','post_content'=>'[ndvn_near_me]','comment_status'=>'closed']);
  }
  update_option('ndvn_near_page','1',false);
 }
 static function is_page(){global $post;return is_page(self::SLUG)||(is_singular()&&$post&&has_shortcode((string)$post->post_content,'ndvn_near_me'));}
 static function assets(){
  if(!self::is_page())return;$b=dirname(__DIR__).'/assets/';
  wp_enqueue_style('ndvn-map-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',[],'1.9.4');
  wp_enqueue_script('ndvn-map-leaflet','https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',[],'1.9.4',true);
  wp_enqueue_style('ndvn-near',plugins_url('../assets/near-me.css',__FILE__),[],(string)filemtime($b.'near-me.css'));
  wp_enqueue_script('ndvn-near',plugins_url('../assets/near-me.js',__FILE__),['ndvn-map-leaflet'],(string)filemtime($b.'near-me.js'),true);
  wp_localize_script('ndvn-near','ndvnNear',['ajax'=>admin_url('admin-ajax.php'),'list'=>get_post_type_archive_link('nd_property'),'market'=>home_url('/thi-truong-bat-dong-san/')]);
 }
 static function page(){
  $types=get_terms(['taxonomy'=>'nd_type','hide_empty'=>false]);
  $opt='<option value="">Tất cả loại nhà đất</option>';
  if(!is_wp_error($types))foreach($types as $t)$opt.='<option value="'.esc_attr($t->slug).'">'.esc_html($t->name).'</option>';
  $r='';foreach(self::RADII as $k)$r.='<button type="button" data-r="'.$k.'"'.($k===5?' class="is-on"':'').'>'.$k.' km</button>';
  ob_start(); ?>
<section class="ndnm" data-ndnm>
 <div class="ndnm-hero">
  <div><h1>Nhà đất gần tôi</h1><p>Tin đăng quanh vị trí của bạn, sắp xếp theo khoảng cách, kèm <b>giá thị trường tham khảo</b> trong khu vực.</p></div>
  <button type="button" class="ndnm-locate" data-locate><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7.5"/></svg><span>Dùng vị trí hiện tại</span></button>
  <small class="ndnm-privacy">Vị trí chỉ dùng để tìm kiếm, không được lưu lại. Bạn cũng có thể chạm vào bản đồ để chọn vị trí khác.</small>
 </div>
 <div class="ndnm-filters">
  <div class="ndnm-seg" data-tx role="group" aria-label="Nhu cầu"><button type="button" data-v="sale" class="is-on">Mua bán</button><button type="button" data-v="rent">Cho thuê</button><button type="button" data-v="">Tất cả</button></div>
  <label class="ndnm-type"><span class="screen-reader-text">Loại nhà đất</span><select data-type><?php echo $opt; ?></select></label>
  <div class="ndnm-radius" data-radius role="group" aria-label="Bán kính"><?php echo $r; ?></div>
 </div>
 <div class="ndnm-map" data-map aria-label="Bản đồ vị trí"></div>
 <div class="ndnm-status" role="status" data-status>Bấm <b>“Dùng vị trí hiện tại”</b> hoặc chạm vào bản đồ để bắt đầu.</div>
 <div class="ndnm-market" data-market hidden></div>
 <div class="ndnm-head" data-head hidden></div>
 <div class="ndnm-list" data-list></div>
</section>
<?php return ob_get_clean();
 }
 private static function dist($a,$b,$c,$d){$r=6371.0;$p=M_PI/180;$x=sin(($c-$a)*$p/2)**2+cos($a*$p)*cos($c*$p)*sin(($d-$b)*$p/2)**2;return 2*$r*asin(min(1,sqrt($x)));}
 private static function tx($id){
  $t=get_the_terms($id,'nd_transaction');if(!$t||is_wp_error($t))return '';
  foreach($t as $x){if(in_array($x->slug,['cho-thue'],true)||mb_stripos($x->name,'cho thuê')!==false)return 'rent';if($x->slug==='ban'||mb_stripos($x->name,'bán')===0)return 'sale';}
  return '';
 }
 private static function median($v){sort($v,SORT_NUMERIC);$n=count($v);if(!$n)return 0;$h=intdiv($n,2);return $n%2?$v[$h]:($v[$h-1]+$v[$h])/2;}
 private static function q($v,$q){sort($v,SORT_NUMERIC);$n=count($v);if(!$n)return 0;$p=($n-1)*$q;$lo=(int)floor($p);$hi=(int)ceil($p);return $v[$lo]+($v[$hi]-$v[$lo])*($p-$lo);}
 static function money($v){
  if($v>=1e9)return rtrim(rtrim(number_format($v/1e9,2,',',''),'0'),',').' tỷ';
  if($v>=1e6)return rtrim(rtrim(number_format($v/1e6,1,',',''),'0'),',').' triệu';
  if($v>=1e3)return number_format($v/1e3,0,',','.').' nghìn';
  return number_format($v,0,',','.').' đ';
 }
 /** Tất cả tin công khai có tọa độ trong bán kính $km. */
 static function around($lat,$lng,$km){
  $key='ndnm_'.md5(self::ver().'|'.round($lat,3).'|'.round($lng,3).'|'.$km);$c=get_transient($key);if(is_array($c))return $c;
  $dlat=$km/111.0;$dlng=$km/(111.0*max(0.2,cos(deg2rad($lat))));
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>800,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'date','order'=>'DESC',
   'meta_query'=>['relation'=>'AND',['key'=>'_nd_lat','value'=>[$lat-$dlat,$lat+$dlat],'type'=>'DECIMAL(10,6)','compare'=>'BETWEEN'],['key'=>'_nd_lng','value'=>[$lng-$dlng,$lng+$dlng],'type'=>'DECIMAL(10,6)','compare'=>'BETWEEN']]]);
  $out=[];
  foreach($ids as $id){
   if(get_post_meta($id,'_nd_paused',true)==='1')continue;
   $a=(float)get_post_meta($id,'_nd_lat',true);$b=(float)get_post_meta($id,'_nd_lng',true);if(!$a&&!$b)continue;
   $d=self::dist($lat,$lng,$a,$b);if($d>$km)continue;
   $ty=get_the_terms($id,'nd_type');$ty=($ty&&!is_wp_error($ty))?$ty[0]:null;
   $out[]=['id'=>(int)$id,'d'=>round($d,2),'lat'=>$a,'lng'=>$b,'tx'=>self::tx($id),'type'=>$ty?$ty->slug:'','type_name'=>$ty?$ty->name:'Khác',
    'price'=>(float)get_post_meta($id,'_nd_price',true),'area'=>(float)get_post_meta($id,'_nd_area',true),'mode'=>(string)get_post_meta($id,'_nd_price_display',true),
    'date'=>strtotime((string)get_post_field('post_date_gmt',$id).' UTC')];
  }
  usort($out,function($x,$y){return $x['d']<=>$y['d'];});
  set_transient($key,$out,15*MINUTE_IN_SECONDS);return $out;
 }
 /** Giá tham khảo theo loại nhà đất: trung vị, khoảng phổ biến (25%–75%), loại bỏ số liệu nhập sai. */
 static function market($rows,$tx){
  $groups=[];$cut=time()-540*DAY_IN_SECONDS;
  foreach($rows as $r){
   if($r['tx']!==$tx||$r['mode']==='negotiable'||$r['price']<=0||$r['date']<$cut)continue;
   if($r['area']<10||$r['area']>50000)continue;$u=$r['price']/$r['area'];
   if($tx==='sale'&&($u<100000||$u>5e9))continue;if($tx==='rent'&&($u<1000||$u>5e7))continue;
   $groups[$r['type']?:'khac']['name']=$r['type_name'];$groups[$r['type']?:'khac']['rows'][]=['u'=>$u,'t'=>$r['price'],'a'=>$r['area']];
  }
  $res=[];
  foreach($groups as $slug=>$g){
   $us=array_column($g['rows'],'u');
   if(count($us)>=4){$q1=self::q($us,.25);$q3=self::q($us,.75);$iqr=$q3-$q1;$g['rows']=array_values(array_filter($g['rows'],function($x)use($q1,$q3,$iqr){return $x['u']>=$q1-1.5*$iqr&&$x['u']<=$q3+1.5*$iqr;}));$us=array_column($g['rows'],'u');}
   $n=count($us);if(!$n)continue;$ts=array_column($g['rows'],'t');$as=array_column($g['rows'],'a');
   $res[]=['type'=>$slug,'name'=>$g['name'],'n'=>$n,'unit'=>self::median($us),'lo'=>self::q($us,.25),'hi'=>self::q($us,.75),'total'=>self::median($ts),'area'=>self::median($as),
    'level'=>$n>=8?'Đáng tin cậy':($n>=4?'Tham khảo':'Ít dữ liệu')];
  }
  usort($res,function($a,$b){return $b['n']<=>$a['n'];});
  return $res;
 }
 static function ajax(){
  $lat=(float)($_REQUEST['lat']??0);$lng=(float)($_REQUEST['lng']??0);
  if(!$lat||!$lng||$lat<5||$lat>25||$lng<100||$lng>112)wp_send_json_error(['message'=>'Vị trí ngoài Việt Nam hoặc không hợp lệ. Hãy chạm vào bản đồ để chọn vị trí.'],400);
  $r=(int)($_REQUEST['r']??5);if(!in_array($r,self::RADII,true))$r=5;
  $tx=in_array($_REQUEST['tx']??'',['sale','rent'],true)?$_REQUEST['tx']:'';
  $type=sanitize_title((string)($_REQUEST['type']??''));
  // Tự mở rộng bán kính nếu quá ít tin (chỉ khi người dùng chưa tự chọn).
  $auto=!empty($_REQUEST['auto']);$used=$r;
  $match=function($rows)use($tx,$type){return array_values(array_filter($rows,function($x)use($tx,$type){return (!$tx||$x['tx']===$tx)&&(!$type||$x['type']===$type);}));};
  $rows=self::around($lat,$lng,$used);$list=$match($rows);
  if($auto)foreach(self::RADII as $k){if($k<=$used)continue;if(count($list)>=6)break;$used=$k;$rows=self::around($lat,$lng,$used);$list=$match($rows);}
  $items=[];
  foreach(array_slice($list,0,60) as $x){$id=$x['id'];
   $img=get_the_post_thumbnail_url($id,'medium');
   $items[]=['id'=>$id,'t'=>html_entity_decode(get_the_title($id),ENT_QUOTES,'UTF-8'),'u'=>get_permalink($id),'img'=>$img?:'','d'=>$x['d'],'lat'=>$x['lat'],'lng'=>$x['lng'],
    'p'=>function_exists('nd_price')?wp_strip_all_tags(nd_price($id)):($x['price']?self::money($x['price']):'Thỏa thuận'),'a'=>$x['area']?rtrim(rtrim(number_format($x['area'],1,',','.'),'0'),',').' m²':'',
    'ty'=>$x['type_name'],'tx'=>$x['tx']];
  }
  $fmt=function($m,$tx){return array_map(function($g)use($tx){return $g+['unit_t'=>self::money($g['unit']).($tx==='rent'?'/m²/tháng':'/m²'),'range_t'=>self::money($g['lo']).' – '.self::money($g['hi']),'total_t'=>self::money($g['total']).($tx==='rent'?'/tháng':''),'area_t'=>round($g['area']).' m²'];},$m);};
  $base=$type?array_filter($rows,function($x)use($type){return $x['type']===$type;}):$rows;
  $sale=($tx===''||$tx==='sale')?$fmt(self::market($base,'sale'),'sale'):[];
  $rent=($tx===''||$tx==='rent')?$fmt(self::market($base,'rent'),'rent'):[];
  wp_send_json_success(['r'=>$used,'total'=>count($list),'items'=>$items,'sale'=>array_slice($sale,0,8),'rent'=>array_slice($rent,0,8)]);
 }
}
NDVN_Near_Me::boot();
