<?php
/** NHADATVN – cột phải trang chi tiết tin (laptop): tìm nhanh quanh tin đang xem, tin nổi bật cùng khu vực, banner doanh nghiệp. */
if(!defined('ABSPATH'))exit;
final class NDVN_Property_Sidebar{
 static function boot(){add_action('ndvn_property_sidebar',[__CLASS__,'render'],10,2);}
 private static function terms($id,$tax){$t=get_the_terms($id,$tax);return ($t&&!is_wp_error($t))?$t:[];}
 private static function ver(){return class_exists('NDVN_Near_Me')&&method_exists('NDVN_Near_Me','ver')?NDVN_Near_Me::ver():'1';}
 static function loc($id){$ward=null;$prov=null;foreach(self::terms($id,'nd_location') as $t){if($t->parent)$ward=$t;else $prov=$t;}if($ward&&!$prov){$p=get_term($ward->parent,'nd_location');if($p&&!is_wp_error($p))$prov=$p;}return [$ward,$prov];}
 static function fmt($v){$v=(float)$v;if($v>=1e9)return rtrim(rtrim(number_format($v/1e9,2,',','.'),'0'),',').' tỷ';/* làm tròn 2 số lẻ */if($v>=1e6)return rtrim(rtrim(number_format($v/1e6,1,',','.'),'0'),',').' triệu';return number_format($v,0,',','.').'đ';}
 /** Tin nổi bật cùng khu vực: VIP/đẩy tin trước, rồi tin mới; ưu tiên cùng phường, thiếu thì lấy cả tỉnh. */
 static function hot($id,$ward,$prov,$tx,$n=5){
  $key='ndvn_side_'.md5($id.'|'.self::ver().'|'.current_time('Y-m-d-H'));$c=get_transient($key);if(is_array($c))return $c;
  $now=time();$out=[];
  foreach(array_filter([$ward,$prov]) as $scope){
   if(count($out)>=$n)break;
   $tq=[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>$scope->term_id,'include_children'=>true]];
   if($tx)$tq[]=['taxonomy'=>'nd_transaction','field'=>'term_id','terms'=>$tx->term_id];
   $base=['post_type'=>'nd_property','post_status'=>'publish','no_found_rows'=>true,'fields'=>'ids','post__not_in'=>array_merge([$id],$out),'tax_query'=>$tq,'meta_query'=>[['relation'=>'OR',['key'=>'_nd_paused','compare'=>'NOT EXISTS'],['key'=>'_nd_paused','value'=>'1','compare'=>'!=']]]];
   $vip=get_posts($base+['posts_per_page'=>$n,'orderby'=>'rand','meta_query'=>['relation'=>'AND',$base['meta_query'][0],['relation'=>'OR',['key'=>'_nd_vip_expires','value'=>$now,'compare'=>'>','type'=>'NUMERIC'],['key'=>'_nd_paid_boost_until','value'=>$now,'compare'=>'>','type'=>'NUMERIC'],['key'=>'_nd_boost_until','value'=>$now,'compare'=>'>','type'=>'NUMERIC']]]]);
   $out=array_values(array_unique(array_merge($out,$vip)));
   if(count($out)<$n){$base['post__not_in']=array_merge([$id],$out);$out=array_merge($out,get_posts($base+['posts_per_page'=>$n-count($out),'orderby'=>'date','order'=>'DESC']));}
  }
  $out=array_slice($out,0,$n);set_transient($key,$out,HOUR_IN_SECONDS);return $out;
 }
 static function render($id,$contact=[]){
  [$ward,$prov]=self::loc($id);$type=self::terms($id,'nd_type')[0]??null;$tx=self::terms($id,'nd_transaction')[0]??null;
  $price=(float)get_post_meta($id,'_nd_price',true);$arch=get_post_type_archive_link('nd_property')?:home_url('/nha-dat/');
  $place=$ward?:$prov;$q=function($a)use($arch){return add_query_arg(array_filter($a),$arch);};
  $loc=['nd_location'=>$prov?$prov->slug:'','nd_ward'=>$ward?$ward->slug:'','nd_transaction'=>$tx?$tx->slug:''];
  $chips=[];
  if($type&&$place)$chips[]=[$type->name.' tại '.$place->name,$q($loc+['nd_type'=>$type->slug])];
  if($price>0&&$place){$lo=$price*0.7;$hi=$price*1.3;$chips[]=['Giá '.self::fmt($lo).' – '.self::fmt($hi),$q($loc+['nd_type'=>$type?$type->slug:'','nd_price_min'=>self::fmt($lo),'nd_price_max'=>self::fmt($hi)])];}
  if($place)$chips[]=['Tất cả tin tại '.$place->name,$q($loc)];
  if($ward&&$prov)$chips[]=['Toàn '.$prov->name,$q(['nd_location'=>$prov->slug,'nd_transaction'=>$tx?$tx->slug:'','nd_type'=>$type?$type->slug:''])];
  $rent=$tx&&in_array($tx->slug,['cho-thue','can-thue'],true);
  $tools=[];
  if($prov)$tools[]=['📊','Giá thị trường khu vực',add_query_arg(array_filter(['nd_m_province'=>$prov->term_id,'nd_m_ward'=>$ward?$ward->term_id:0,'nd_m_type'=>$type?$type->term_id:0,'nd_m_tx'=>$rent?'rent':'sale']),home_url('/thi-truong-bat-dong-san/'))];
  if(get_page_by_path('gan-toi'))$tools[]=['📍','Nhà đất gần tôi',home_url('/gan-toi/')];
  $tools[]=['📝','Đăng nhu cầu '.($rent?'thuê':'mua'),home_url('/dang-nhu-cau/')];
  echo '<div class="nd-side-extra">';
  if($chips){echo '<section class="nd-side-box"><h3>Tìm nhanh quanh đây</h3><div class="nd-side-chips">';foreach($chips as $c)echo '<a href="'.esc_url($c[1]).'">'.esc_html($c[0]).'</a>';echo '</div><div class="nd-side-tools">';foreach($tools as $t)echo '<a href="'.esc_url($t[2]).'"><span aria-hidden="true">'.$t[0].'</span>'.esc_html($t[1]).'</a>';echo '</div></section>';}
  $hot=self::hot($id,$ward,$prov,$tx);
  if($hot){echo '<section class="nd-side-box"><h3>Tin nổi bật '.($place?'tại '.esc_html($place->name):'cùng khu vực').'</h3><ul class="nd-side-list">';
   foreach($hot as $h){$img=get_the_post_thumbnail_url($h,'thumbnail');$a=(float)get_post_meta($h,'_nd_area',true);$vip=class_exists('NhaDep_AI_Billing')&&method_exists('NhaDep_AI_Billing','is_vip')?NhaDep_AI_Billing::is_vip($h):((int)get_post_meta($h,'_nd_vip_expires',true)>time());
    echo '<li><a href="'.esc_url(get_permalink($h)).'">'.($img?'<img src="'.esc_url($img).'" alt="" loading="lazy" width="64" height="64">':'<span class="nd-side-noimg" aria-hidden="true">🏠</span>').'<span><b>'.esc_html(wp_trim_words(get_the_title($h),12,'…')).'</b><em>'.esc_html(function_exists('nd_price')?nd_price($h):'').'</em>'.($a>0?'<small>'.esc_html(rtrim(rtrim(number_format($a,1,',','.'),'0'),',')).' m²</small>':'').($vip?'<i>VIP</i>':'').'</span></a></li>';}
   echo '</ul>'.($place?'<a class="nd-side-more" href="'.esc_url($q($loc)).'">Xem thêm tin tại '.esc_html($place->name).' →</a>':'').'</section>';}
  $ad=shortcode_exists('nd_ad_slot')?do_shortcode('[nd_ad_slot placement="property_sidebar"]'):'';
  $act='';if(!empty($contact['tel']))$act='<div class="nd-side-act"><span>Liên hệ người đăng</span><a class="nd-side-call" href="'.esc_url('tel:'.$contact['tel']).'">Gọi</a>'.(!empty($contact['zalo'])?'<a class="nd-side-zalo" target="_blank" rel="noopener noreferrer" href="'.esc_url('https://zalo.me/'.$contact['zalo']).'">Zalo</a>':'').'<a class="nd-side-form" href="#nd-contact-property">Nhắn</a></div>';
  echo '<div class="nd-side-sticky">'.$act.($ad?:'<a class="nd-side-adcta" href="'.esc_url(home_url('/hop-tac-dich-vu/')).'"><small>Quảng cáo</small><b>Đặt banner doanh nghiệp tại đây</b><span>Tiếp cận khách đang tìm nhà đất'.($place?' tại '.esc_html($place->name):'').' →</span></a>').'</div>';
  echo '</div>';
 }
}
NDVN_Property_Sidebar::boot();
