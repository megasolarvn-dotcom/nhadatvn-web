<?php
/**
 * 3.32 Tổng hợp NHU CẦU KHÁCH (ẩn danh, chỉ đếm): yêu cầu "Cần mua/thuê" đang bật + tìm kiếm đã lưu.
 * Dùng cho Biên tập viên tin tức (GET /ndvn-agent/v1/seo → demand) để viết bài đúng khu vực/khoảng giá khách đang tìm.
 * Không trả tên, SĐT, email, ghi chú hay ID khách.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Demand {
 const TTL=3*HOUR_IN_SECONDS;
 static function bucket($min,$max,$purpose){
  $v=(float)($max?:$min);if($v<=0)return '';
  if($purpose==='rent'){foreach([3e6=>'dưới 3 triệu/tháng',7e6=>'3–7 triệu/tháng',15e6=>'7–15 triệu/tháng'] as $lim=>$l)if($v<=$lim)return $l;return 'trên 15 triệu/tháng';}
  foreach([1e9=>'dưới 1 tỷ',2e9=>'1–2 tỷ',3e9=>'2–3 tỷ',5e9=>'3–5 tỷ',1e10=>'5–10 tỷ'] as $lim=>$l)if($v<=$lim)return $l;return 'trên 10 tỷ';
 }
 private static function tname($id,$tax){if(!$id)return '';$t=is_numeric($id)?get_term((int)$id,$tax):get_term_by('slug',(string)$id,$tax);return ($t&&!is_wp_error($t))?$t->name:'';}
 private static function tslug($id,$tax){if(!$id)return '';$t=is_numeric($id)?get_term((int)$id,$tax):get_term_by('slug',(string)$id,$tax);return ($t&&!is_wp_error($t))?$t->slug:'';}
 /** @return array{requests:int,saved_searches:int,top:array,areas:array,types:array,prices:array} */
 static function summary($days=90){
  $k='ndvn_demand_'.$days;$c=get_transient($k);if(is_array($c))return $c;
  $rows=[];$nreq=0;$nss=0;
  if(post_type_exists('ndvn_buyer_request')){
   $ids=get_posts(['post_type'=>'ndvn_buyer_request','post_status'=>'publish','posts_per_page'=>2000,'fields'=>'ids','date_query'=>[['after'=>$days.' days ago']],'meta_query'=>[['key'=>'_ndvn_req_status','value'=>'active']]]);
   foreach($ids as $id){$nreq++;$m=function($f)use($id){return get_post_meta($id,'_ndvn_req_'.$f,true);};
    $p=$m('purpose')==='rent'?'rent':'sale';$w=$m('ward');$pr=$m('province');
    $rows[]=['src'=>'req','purpose'=>$p,'area'=>self::tname($w?:$pr,'nd_location'),'area_slug'=>self::tslug($w?:$pr,'nd_location'),'ward'=>(bool)$w,'type'=>self::tname($m('type'),'nd_type'),'type_slug'=>self::tslug($m('type'),'nd_type'),'price'=>self::bucket($m('min'),$m('max'),$p)];}
  }
  {
   global $wpdb;$metas=$wpdb->get_col($wpdb->prepare("SELECT meta_value FROM {$wpdb->usermeta} WHERE meta_key=%s LIMIT 2000",'_ndvn_saved_searches'));
   $since=time()-$days*DAY_IN_SECONDS;
   foreach($metas as $raw){$list=maybe_unserialize($raw);if(!is_array($list))continue;foreach($list as $s){if(!is_array($s)||(int)($s['at']??0)<$since)continue;$q=(array)($s['p']??[]);$nss++;
    $tx=(string)($q['nd_transaction']??'');$p=in_array($tx,['cho-thue','can-thue'],true)?'rent':'sale';$loc=(string)($q['nd_ward']??($q['nd_location']??''));
    $parse=function($v){return class_exists('NDVN_Project_Plus')&&method_exists('NDVN_Project_Plus','parse_money')?(float)NDVN_Project_Plus::parse_money($v):(class_exists('NhaDep_AI_Core')?(float)NhaDep_AI_Core::parse_price((string)$v):0);};
    $rows[]=['src'=>'ss','purpose'=>$p,'area'=>self::tname($loc,'nd_location'),'area_slug'=>sanitize_title($loc),'ward'=>!empty($q['nd_ward']),'type'=>self::tname((string)($q['nd_type']??''),'nd_type'),'type_slug'=>sanitize_title((string)($q['nd_type']??'')),'price'=>self::bucket($parse($q['nd_price_min']??0),$parse($q['nd_price_max']??0),$p),'kw'=>mb_substr(trim(preg_replace('/\S*@\S*|\+?\d[\d .]{6,}\d/u','',sanitize_text_field((string)($q['s']??'')))),0,60)];}}
  }
  $cnt=function($key)use($rows){$o=[];foreach($rows as $r){$v=$r[$key]??'';if($v==='')continue;$o[$v]=($o[$v]??0)+1;}arsort($o);return array_slice($o,0,15,true);};
  // nhóm kết hợp: mục đích + loại + khu vực + khoảng giá
  $combo=[];foreach($rows as $r){$label=trim(($r['purpose']==='rent'?'Thuê':'Mua').' '.($r['type']?:'nhà đất').($r['area']?' · '.$r['area']:'').($r['price']?' · '.$r['price']:''));
   $key=md5($label);if(!isset($combo[$key]))$combo[$key]=['label'=>$label,'purpose'=>$r['purpose'],'type'=>$r['type'],'area'=>$r['area'],'price'=>$r['price'],'count'=>0,
    'listings_url'=>add_query_arg(array_filter(['nd_transaction'=>$r['purpose']==='rent'?'cho-thue':'ban','nd_type'=>$r['type_slug']??'',$r['ward']?'nd_ward':'nd_location'=>$r['area_slug']??'']),home_url('/nha-dat/'))];
   $combo[$key]['count']++;}
  usort($combo,function($a,$b){return $b['count']<=>$a['count'];});
  // số tin đang có cho từng khu vực được tìm → "cầu > cung"
  $areas=$cnt('area');$gap=[];foreach($areas as $name=>$n){$t=get_term_by('name',$name,'nd_location');$have=$t&&!is_wp_error($t)?(int)$t->count:0;$gap[]=['area'=>$name,'searches'=>$n,'listings'=>$have];}
  $kw=$cnt('kw');
  $c=['days'=>$days,'requests'=>$nreq,'saved_searches'=>$nss,'top'=>array_slice($combo,0,12),'areas'=>$gap,'types'=>$cnt('type'),'prices'=>$cnt('price'),'purposes'=>$cnt('purpose'),'keywords'=>$kw,
   'note'=>'Số liệu ẩn danh: chỉ đếm nhu cầu đang bật và tìm kiếm đã lưu trong '.$days.' ngày. Không có thông tin cá nhân.'];
  set_transient($k,$c,self::TTL);return $c;
 }
}
