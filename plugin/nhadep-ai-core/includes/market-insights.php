<?php
/** NHADATVN – pricing intelligence calculated ONLY from our own public asking-price listings.
 * No external scraping, transaction claims, or synthetic prices.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Market_Insights {
 const MIN_ESTIMATE = 5;
 const MIN_TREND = 8;
 const MAX_SCAN = 500;
 public static function boot(){
  add_shortcode('nd_market_insights',[__CLASS__,'page']);
  add_shortcode('nd_market_property',[__CLASS__,'property_shortcode']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets']);
 }
 public static function assets(){
  if(!is_page('thi-truong-bat-dong-san') && !is_singular('nd_property'))return;
  $path=dirname(__DIR__).'/assets/market-insights.css';
  if(is_readable($path))wp_enqueue_style('nd-market-insights',plugins_url('../assets/market-insights.css',__FILE__),[],(string)filemtime($path));
  if(is_page('thi-truong-bat-dong-san')){
   $script=dirname(__DIR__).'/assets/market-insights.js';
   if(is_readable($script))wp_enqueue_script('nd-market-insights',plugins_url('../assets/market-insights.js',__FILE__),[],(string)filemtime($script),true);
  }
 }
 private static function num($v){return number_format_i18n($v,0);}
 private static function unit($v){
  $f=function($x,$d){return rtrim(rtrim(number_format($x,$d,',','.'),'0'),',');};
  if($v>=1000000000)return $f($v/1000000000,2).' tỷ';
  if($v>=1000000)return $f($v/1000000,2).' triệu';
  if($v>=1000)return $f($v/1000,1).' nghìn';
  return self::num($v).' đ';
 }
 private static function median($values){sort($values,SORT_NUMERIC);$n=count($values);if(!$n)return 0.0;$half=(int)floor($n/2);return $n%2?$values[$half]:($values[$half-1]+$values[$half])/2;}
 private static function quantile($values,$q){sort($values,SORT_NUMERIC);$n=count($values);if(!$n)return 0.0;$p=($n-1)*$q;$lo=(int)floor($p);$hi=(int)ceil($p);return $values[$lo]+($values[$hi]-$values[$lo])*($p-$lo);}
 private static function valid_term($raw,$taxonomy){
  $id=absint($raw);if(!$id)return 0;
  $term=get_term($id,$taxonomy);return ($term && !is_wp_error($term))?$id:0;
 }
 private static function tx($id){
  $terms=get_the_terms($id,'nd_transaction');if(!$terms||is_wp_error($terms))return '';
  foreach($terms as $term){
   $txt=remove_accents(mb_strtolower($term->name.' '.$term->slug,'UTF-8'));
   if(strpos($txt,'cho thue')!==false||strpos($txt,'cho-thue')!==false||strpos($txt,'for rent')!==false)return 'rent';
   if(strpos($txt,'ban')!==false||strpos($txt,'for sale')!==false)return 'sale';
  }
  return '';
 }
 private static function has_type($id,$type){
  if(!$type)return true;
  return has_term($type,'nd_type',$id);
 }
 private static function has_region($id,$region){
  if(!$region)return true;
  return has_term($region,'nd_location',$id);
 }
 private static function select_region($raw_province,$raw_ward){
  $province=self::valid_term($raw_province,'nd_location');
  $ward=self::valid_term($raw_ward,'nd_location');
  if(!$province)return [0,0];
  $p=get_term($province,'nd_location');if((int)$p->parent!==0)return [0,0];
  if($ward){$w=get_term($ward,'nd_location');if((int)$w->parent!==$province)$ward=0;}
  return [$province,$ward];
 }
 public static function select_for_property($id){
  $terms=get_the_terms($id,'nd_location');$province=0;$ward=0;
  if($terms&&!is_wp_error($terms))foreach($terms as $t){if((int)$t->parent===0)$province=(int)$t->term_id;else $ward=(int)$t->term_id;}
  $type_terms=get_the_terms($id,'nd_type');$type=($type_terms&&!is_wp_error($type_terms))?(int)$type_terms[0]->term_id:0;
  return [$province,$ward,$type,self::tx($id)];
 }
 private static function rows($region,$type,$transaction,$land=''){
  if(!$region||!in_array($transaction,['sale','rent'],true))return [];
  $cache_key='nd_market_'.md5(implode('|',['v3',$region,$type,$transaction,$land,class_exists('NDVN_Near_Me')?NDVN_Near_Me::ver():'']));
  $cached=get_transient($cache_key);if(is_array($cached))return $cached;
  $tax=[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>[$region],'include_children'=>true]];
  if($type)$tax[]=['taxonomy'=>'nd_type','field'=>'term_id','terms'=>[$type]];
  $args=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>self::MAX_SCAN,
   'orderby'=>'date','order'=>'DESC','fields'=>'ids','tax_query'=>$tax,
   'date_query'=>[['after'=>gmdate('Y-m-d',time()-540*DAY_IN_SECONDS),'inclusive'=>true]]];
  $ids=get_posts($args);$rows=[];
  foreach($ids as $id){
   if(self::tx($id)!==$transaction||!self::has_type($id,$type))continue;
   $mode=(string)get_post_meta($id,'_nd_price_display',true);
   if($mode==='negotiable')continue;
   $price=(float)get_post_meta($id,'_nd_price',true);
   $area=(float)get_post_meta($id,'_nd_area',true);
   if(!is_finite($price)||!is_finite($area)||$area<12||$area>50000||$price<=0)continue;
   $unit=$price/$area;$group='';
   // 3.17.4: sale = land price per m² after removing the estimated building value (same as the listing page).
   if($transaction==='sale'&&class_exists('NDVN_Valuation')){$vp=NDVN_Valuation::profile($id);if($vp['build']!=='can_ho'&&$vp['land_ppm']>0)$unit=$vp['land_ppm'];$group=$vp['build']==='can_ho'?'can_ho':NDVN_Valuation::land_group($vp['land']);}
   if($land!==''&&$group!==$land)continue;
   // Catch input errors and impossible unit prices, not a market-price claim.
   $min=$transaction==='rent'?100:100000;
   $max=$transaction==='rent'?100000000:5000000000;
   if($unit<$min||$unit>$max)continue;
   $date=strtotime((string)get_post_field('post_date_gmt',$id).' UTC');
   if(!$date||$date>time()+DAY_IN_SECONDS)continue;
   $rows[]=['group'=>$group,'id'=>(int)$id,'unit'=>$unit,'total'=>$price,'area'=>$area,'date'=>$date,'author'=>(int)get_post_field('post_author',$id)];
  }
  set_transient($cache_key,$rows,30*MINUTE_IN_SECONDS);
  return $rows;
 }
 private static function clean($rows){
  if(count($rows)<3)return $rows;
  $raw_median=self::median(array_column($rows,'unit'));
  // Exclude only extreme apparent input errors, report the number excluded.
  return array_values(array_filter($rows,function($r)use($raw_median){return $r['unit']>=$raw_median/4 && $r['unit']<=$raw_median*4;}));
 }
 private static function unique_authors($rows){return count(array_unique(array_column($rows,'author')));}
 private static function stats($rows,$target_area=0){
  $rows=self::clean($rows);$n=count($rows);$authors=self::unique_authors($rows);
  $ok=$n>=self::MIN_ESTIMATE&&$authors>=2;
  $units=array_column($rows,'unit');
  return ['ok'=>$ok,'count'=>$n,'authors'=>$authors,'median'=>$ok?self::median($units):0,
   'q1'=>$ok?self::quantile($units,.25):0,'q3'=>$ok?self::quantile($units,.75):0,'rows'=>$rows];
 }
 private static function trend($rows){
  // Cohorts by initial date of publication. NOT repeat-sale price appreciation.
  $now=time();$recent=[];$previous=[];
  foreach($rows as $r){
   if($r['date']>=$now-90*DAY_IN_SECONDS)$recent[]=$r;
   elseif($r['date']>=$now-180*DAY_IN_SECONDS)$previous[]=$r;
  }
  if(count($recent)<self::MIN_TREND||count($previous)<self::MIN_TREND||self::unique_authors($recent)<3||self::unique_authors($previous)<3)return ['ok'=>false,'n_recent'=>count($recent),'n_previous'=>count($previous)];
  $current=self::median(array_column($recent,'unit'));
  $prior=self::median(array_column($previous,'unit'));
  if($prior<=0)return ['ok'=>false];
  return ['ok'=>true,'recent'=>$current,'previous'=>$prior,'percent'=>($current/$prior-1)*100,
    'n_recent'=>count($recent),'n_previous'=>count($previous)];
 }
 private static function info($region,$type,$tx,$area,$land=''){
  $rows=self::rows($region,$type,$tx,$land);
  $stats=self::stats($rows,$area);
  $trend=self::trend($stats['rows']);
  return [$stats,$trend,count($rows)];
 }
 private static function select_opts($taxonomy,$chosen,$root_only=false){
  $terms=get_terms(['taxonomy'=>$taxonomy,'hide_empty'=>false,'orderby'=>'name']);
  if(is_wp_error($terms))return '';
  $out='';foreach($terms as $term){if($root_only && $term->parent)continue;
   $out.='<option value="'.(int)$term->term_id.'"'.selected((int)$chosen,(int)$term->term_id,false).'>'.esc_html($term->name).'</option>';
  }return $out;
 }
 private static function render_stats($stats,$trend,$area,$tx){
  $suffix=$tx==='rent'?'/m²/tháng':'/m²';
  if(!$stats['ok'])return '<div class="nd-market-empty"><strong>Chưa đủ dữ liệu để ước tính.</strong><p>Đang có '.(int)$stats['count'].' tin chào giá hợp lệ từ '.(int)$stats['authors'].' tài khoản đăng tin trong nhóm này. Cần ít nhất '.self::MIN_ESTIMATE.' tin và 2 nguồn đăng khác nhau. Hãy mở rộng khu vực hoặc chọn phân khúc khác.</p></div>';
  $out='<div class="nd-market-kpis"><div><small>Giá chào trung vị</small><strong>'.esc_html(self::unit($stats['median']).$suffix).'</strong></div><div><small>Khoảng giá chào giữa 50% mẫu</small><strong>'.esc_html(self::unit($stats['q1']).' – '.self::unit($stats['q3'])).$suffix.'</strong></div><div><small>Số tin hợp lệ</small><strong>'.(int)$stats['count'].'</strong><small>'.(int)$stats['authors'].' nguồn đăng</small></div></div>';
  if($area>0 && $area<=50000){
   $out.='<div class="nd-market-estimate"><small>Giá chào tham khảo cho '.esc_html(number_format_i18n($area,1)).' m²</small><strong>'.esc_html(self::unit($stats['median']*$area)).($tx==='rent'?'/tháng':'').'</strong><p>Khoảng giữa 50% mẫu: '.esc_html(self::unit($stats['q1']*$area).' – '.self::unit($stats['q3']*$area)).($tx==='rent'?'/tháng':'').'. Chỉ là phép nhân diện tích với giá chào tham khảo, không phải định giá tài sản cụ thể.</p></div>';
  }
  if(!empty($trend['ok'])){
   $direction=$trend['percent']>0?'Tăng':($trend['percent']<0?'Giảm':'Không đổi');
   $out.='<div class="nd-market-trend"><strong>'.esc_html($direction.' '.number_format_i18n(abs($trend['percent']),1).'%').'</strong><span>Biến động trung vị giá chào của các tin đăng trong 90 ngày gần đây so với 90 ngày trước đó ('.(int)$trend['n_recent'].' và '.(int)$trend['n_previous'].' tin). Không phải mức tăng giá giao dịch thực tế hay biến động giá của cùng một tài sản.</span></div>';
  }else{
   $out.='<p class="nd-market-trend-unavailable">Chưa đủ mẫu ở cả hai giai đoạn 90 ngày để hiển thị tăng/giảm đáng tin cậy. Cần ít nhất '.self::MIN_TREND.' tin và 3 nguồn đăng trong mỗi giai đoạn.</p>';
  }
  return $out;
 }
 /** Default to TP.HCM only on initial page load; explicit URL choices always win. */
 private static function default_province(){
  $terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>0,'orderby'=>'name']);
  if(is_wp_error($terms)||!is_array($terms))return 0;
  foreach($terms as $term){
   if((int)$term->parent!==0)continue;
   $slug=sanitize_title((string)$term->slug);
   $name=strtolower(remove_accents((string)$term->name));
   $normalized=preg_replace('/[^a-z0-9]+/','-',trim($name));
   $normalized=trim($normalized,'-');
   if(in_array($slug,['ho-chi-minh','thanh-pho-ho-chi-minh','tp-ho-chi-minh','tphcm','tp-hcm'],true)
     || in_array($normalized,['ho-chi-minh','thanh-pho-ho-chi-minh','tp-ho-chi-minh','tp-hcm','tphcm'],true))return (int)$term->term_id;
  }
  return 0;
 }
 /** Nhóm giá trung vị theo một khóa (loại BĐS hoặc phường). */
 private static function groups($rows,$by,$province=0){
  if(!$rows)return [];$ids=array_column($rows,'id');update_object_term_cache($ids,'nd_property');$g=[];
  foreach($rows as $r){
   $terms=get_the_terms($r['id'],$by==='type'?'nd_type':'nd_location');if(!$terms||is_wp_error($terms))continue;
   foreach($terms as $t){if($by==='ward'&&(int)$t->parent!==(int)$province)continue;$g[$t->term_id]['name']=$t->name;$g[$t->term_id]['u'][]=$r['unit'];$g[$t->term_id]['a'][]=$r['author'];break;}
  }
  $out=[];foreach($g as $id=>$x){$n=count($x['u']);if($n<3)continue;$out[]=['id'=>(int)$id,'name'=>$x['name'],'n'=>$n,'authors'=>count(array_unique($x['a'])),'median'=>self::median($x['u'])];}
  return $out;
 }
 private static function bars($items,$suffix,$link){
  if(count($items)<2)return '';$max=max(array_column($items,'median'))?:1;$h='<ul class="ndmk-bars">';
  foreach($items as $x){$w=max(4,round($x['median']/$max*100));
   $h.='<li><a href="'.esc_url($link($x)).'" title="'.esc_attr($x['name'].': '.self::unit($x['median']).$suffix.' · '.$x['n'].' tin').'"><span class="ndmk-bar-name">'.esc_html($x['name']).'<small>'.(int)$x['n'].' tin</small></span><span class="ndmk-bar-track"><i style="width:'.$w.'%"></i></span><b>'.esc_html(self::unit($x['median'])).'</b></a></li>';}
  return $h.'</ul>';
 }
 private static function level($stats){$n=$stats['count'];return $n>=15&&$stats['authors']>=3?['hi','Độ tin cậy cao']:($n>=8?['md','Độ tin cậy khá']:['lo','Tham khảo – ít mẫu']);}
 public static function page(){
  $explicit_province=array_key_exists('nd_m_province',$_GET);
  $province=self::valid_term(isset($_GET['nd_m_province'])&&is_scalar($_GET['nd_m_province'])?$_GET['nd_m_province']:0,'nd_location');
  if(!$explicit_province)$province=self::default_province();
  $ward=self::valid_term(isset($_GET['nd_m_ward'])&&is_scalar($_GET['nd_m_ward'])?$_GET['nd_m_ward']:0,'nd_location');
  list($province,$ward)=self::select_region($province,$ward);
  $type=self::valid_term(isset($_GET['nd_m_type'])&&is_scalar($_GET['nd_m_type'])?$_GET['nd_m_type']:0,'nd_type');
  $tx=isset($_GET['nd_m_tx'])&&is_scalar($_GET['nd_m_tx'])?sanitize_key(wp_unslash($_GET['nd_m_tx'])):'sale';
  if(!in_array($tx,['sale','rent'],true))$tx='sale';
  $area=isset($_GET['nd_m_area'])&&is_scalar($_GET['nd_m_area'])?(float)wp_unslash($_GET['nd_m_area']):0;
  $lands=['tho_cu'=>'Đất thổ cư','mot_phan'=>'Có một phần thổ cư','nong_nghiep'=>'Nông nghiệp / vườn'];
  $land=isset($_GET['nd_m_land'])&&is_scalar($_GET['nd_m_land'])?sanitize_key(wp_unslash($_GET['nd_m_land'])):'';if(!isset($lands[$land])||$tx!=='sale')$land='';
  if(!is_finite($area)||$area<0||$area>50000)$area=0;
  $base=home_url('/thi-truong-bat-dong-san/');$suffix=$tx==='rent'?'/m²/tháng':'/m²';
  $q=function($over=[])use($province,$ward,$type,$tx,$area,$base,$land){return add_query_arg(array_filter(array_merge(['nd_m_province'=>$province,'nd_m_ward'=>$ward,'nd_m_type'=>$type,'nd_m_tx'=>$tx,'nd_m_area'=>$area?:'','nd_m_land'=>$land],$over),function($v){return $v!==''&&$v!==0&&$v!==null;}),$base);};
  $regions=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false]);if(is_wp_error($regions))$regions=[];
  // ---- Đầu trang ----
  $o='<section class="nd-market-page ndmk"><header class="ndmk-hero"><div><small>NHADATVN.VN · DỮ LIỆU THỊ TRƯỜNG</small><h1>Giá thị trường nhà đất</h1><p>Giá chào bán, giá thuê tham khảo theo khu vực và loại bất động sản, tính từ tin đăng công khai.</p></div>'
   .'<a class="ndmk-near" href="'.esc_url(home_url('/gan-toi/?locate=1')).'"><span aria-hidden="true">📍</span><span><b>Giá quanh vị trí tôi</b><small>Theo bán kính 1–50 km</small></span></a></header>';
  // ---- Bộ lọc (luôn hiển thị) ----
  $f='<form class="ndmk-filter nd-market-form" data-nd-market-form method="get" action="'.esc_url($base).'">';
  $f.='<div class="ndmk-seg" role="radiogroup" aria-label="Nhu cầu"><label><input type="radio" name="nd_m_tx" value="sale"'.checked($tx,'sale',false).'><span>Mua bán</span></label><label><input type="radio" name="nd_m_tx" value="rent"'.checked($tx,'rent',false).'><span>Cho thuê</span></label></div>';
  $f.='<label class="ndmk-f">Tỉnh / thành phố<select name="nd_m_province" data-nd-market-province required><option value="">Chọn tỉnh/thành</option>'.self::select_opts('nd_location',$province,true).'</select></label>';
  $f.='<label class="ndmk-f">Phường / xã<select name="nd_m_ward" data-nd-market-ward><option value="">Toàn tỉnh/thành</option>';
  foreach($regions as $r){if(!$r->parent)continue;$f.='<option data-parent="'.(int)$r->parent.'" value="'.(int)$r->term_id.'"'.selected($ward,(int)$r->term_id,false).'>'.esc_html($r->name).'</option>';}
  $f.='</select></label><label class="ndmk-f">Loại bất động sản<select name="nd_m_type"><option value="">Tất cả loại</option>'.self::select_opts('nd_type',$type).'</select></label>';
  $f.='<label class="ndmk-f">Loại đất (khi mua bán)<select name="nd_m_land"><option value="">Tất cả loại đất</option>';foreach($lands as $k=>$l)$f.='<option value="'.$k.'"'.selected($land,$k,false).'>'.$l.'</option>';$f.='</select></label>';
  $f.='<label class="ndmk-f">Diện tích của bạn (m²)<input type="number" name="nd_m_area" min="0" max="50000" step="0.1" inputmode="decimal" value="'.($area>0?esc_attr($area):'').'" placeholder="VD: 100"></label>';
  $f.='<button type="submit">Xem giá</button></form>';
  $o.=$f;
  if(!$province){$o.='<div class="nd-market-empty"><strong>Hãy chọn tỉnh/thành để xem giá.</strong></div></section>';return $o;}
  $region=$ward?:$province;$term=get_term($region,'nd_location');$rname=$term&&!is_wp_error($term)?$term->name:'Khu vực đã chọn';
  $tname='Tất cả loại BĐS';if($type){$tt=get_term($type,'nd_type');if($tt&&!is_wp_error($tt))$tname=$tt->name;}
  list($stats,$trend,$raw_count)=self::info($region,$type,$tx,$area,$land);
  $o.='<div class="ndmk-title"><div><h2>'.esc_html($rname).'</h2><p>'.($tx==='rent'?'Giá chào cho thuê':'Giá đất chào bán (đã trừ phần nhà)').' · '.esc_html($tname).($land?' · '.esc_html($lands[$land]):'').($ward&&$province?' · <a href="'.esc_url($q(['nd_m_ward'=>''])).'">Xem toàn tỉnh</a>':'').'</p></div>';
  if($stats['ok']){$lv=self::level($stats);$o.='<span class="ndmk-level ndmk-'.$lv[0].'">'.esc_html($lv[1]).'</span>';}
  $o.='</div>';
  if(!$stats['ok']){
   $o.='<div class="ndmk-empty"><div class="ndmk-empty-ico" aria-hidden="true">📊</div><div><strong>Chưa đủ dữ liệu để tính giá tham khảo</strong><p>Hiện có '.(int)$stats['count'].' tin hợp lệ từ '.(int)$stats['authors'].' nguồn đăng. Cần ít nhất '.self::MIN_ESTIMATE.' tin từ 2 nguồn khác nhau.</p><div class="ndmk-empty-act">'.($ward?'<a href="'.esc_url($q(['nd_m_ward'=>''])).'">Xem toàn tỉnh/thành</a>':'').($type?'<a href="'.esc_url($q(['nd_m_type'=>''])).'">Xem tất cả loại BĐS</a>':'').'<a href="'.esc_url(home_url('/gan-toi/?locate=1')).'">Giá quanh vị trí tôi</a></div></div></div>';
  }else{
   // ---- Thẻ chính + thanh khoảng giá ----
   $units=array_column($stats['rows'],'unit');$lo=self::quantile($units,.05);$hi=self::quantile($units,.95);$span=max(1,$hi-$lo);
   $pos=function($v)use($lo,$span){return max(0,min(100,round(($v-$lo)/$span*100,1)));};
   $o.='<div class="ndmk-kpi"><div class="ndmk-main"><small>Giá chào trung vị</small><strong>'.esc_html(self::unit($stats['median'])).'<em>'.$suffix.'</em></strong>'
    .(!empty($trend['ok'])?'<span class="ndmk-trend '.($trend['percent']>=0?'up':'down').'">'.($trend['percent']>=0?'▲':'▼').' '.esc_html(number_format_i18n(abs($trend['percent']),1)).'% so với 90 ngày trước</span>':'<span class="ndmk-trend">Chưa đủ mẫu để tính xu hướng</span>').'</div>'
    .'<div class="ndmk-range"><small>Phân bố giá chào'.esc_html($suffix).'</small><div class="ndmk-strip" role="img" aria-label="'.esc_attr('50% số tin có giá từ '.self::unit($stats['q1']).' đến '.self::unit($stats['q3']).$suffix.', trung vị '.self::unit($stats['median'])).'">'
    .'<span class="ndmk-strip-iqr" style="left:'.$pos($stats['q1']).'%;width:'.max(2,$pos($stats['q3'])-$pos($stats['q1'])).'%"></span><span class="ndmk-strip-med" style="left:'.$pos($stats['median']).'%"></span></div>'
    .'<div class="ndmk-strip-lab"><span>'.esc_html(self::unit($lo)).'</span><span><b>'.esc_html(self::unit($stats['q1']).' – '.self::unit($stats['q3'])).'</b> (50% số tin)</span><span>'.esc_html(self::unit($hi)).'</span></div></div>'
    .'<div class="ndmk-mini"><div><b>'.(int)$stats['count'].'</b><small>tin hợp lệ</small></div><div><b>'.(int)$stats['authors'].'</b><small>nguồn đăng</small></div><div><b>'.esc_html(self::unit(self::median(array_column($stats['rows'],'total')))).'</b><small>giá trung vị/căn</small></div></div></div>';
   if($area>0)$o.='<div class="ndmk-est"><div><small>Ước tính cho '.esc_html(rtrim(rtrim(number_format($area,1,',','.'),'0'),',')).' m² của bạn</small><strong>'.esc_html(self::unit($stats['median']*$area)).($tx==='rent'?'/tháng':'').'</strong></div><p>Khoảng phổ biến: <b>'.esc_html(self::unit($stats['q1']*$area).' – '.self::unit($stats['q3']*$area)).'</b>'.($tx==='rent'?'/tháng':'').'. Chỉ là diện tích × giá chào tham khảo, không phải định giá tài sản cụ thể.</p></div>';
   else $o.='<form class="ndmk-est ndmk-est-ask" method="get" action="'.esc_url($base).'">'.'<input type="hidden" name="nd_m_province" value="'.(int)$province.'"><input type="hidden" name="nd_m_ward" value="'.(int)$ward.'"><input type="hidden" name="nd_m_type" value="'.(int)$type.'"><input type="hidden" name="nd_m_tx" value="'.esc_attr($tx).'"><label>Ước tính nhanh: nhà/đất của bạn rộng bao nhiêu m²?<span><input type="number" name="nd_m_area" min="1" max="50000" step="0.1" inputmode="decimal" placeholder="VD: 100" required><button>Ước tính</button></span></label></form>';
  }
  // ---- So sánh theo loại BĐS & theo phường ----
  $cmp='';
  if(!$type){$rowsT=self::clean(self::rows($region,0,$tx,$land));$gt=self::groups($rowsT,'type');usort($gt,function($a,$b){return $b['median']<=>$a['median'];});
   $b=self::bars(array_slice($gt,0,8),$suffix,function($x)use($q){return $q(['nd_m_type'=>$x['id']]);});
   if($b)$cmp.='<section class="ndmk-card"><h3>Giá trung vị theo loại bất động sản</h3><p class="ndmk-sub">Đơn vị: '.esc_html(ltrim($suffix,'/')).' · bấm để xem chi tiết từng loại</p>'.$b.'</section>';}
  if(!$ward){$rowsW=self::clean(self::rows($province,$type,$tx,$land));$gw=self::groups($rowsW,'ward',$province);usort($gw,function($a,$b){return $b['n']<=>$a['n'];});$gw=array_slice($gw,0,10);usort($gw,function($a,$b){return $b['median']<=>$a['median'];});
   $b=self::bars($gw,$suffix,function($x)use($q){return $q(['nd_m_ward'=>$x['id']]);});
   if($b)$cmp.='<section class="ndmk-card"><h3>Giá trung vị theo phường / xã</h3><p class="ndmk-sub">10 khu vực có nhiều tin nhất · bấm để xem chi tiết</p>'.$b.'</section>';}
  if($cmp)$o.='<div class="ndmk-grid">'.$cmp.'</div>';
  // ---- Tin đối chiếu ----
  if($stats['rows']){
   $samples=$stats['rows'];$med=$stats['ok']?$stats['median']:0;
   if($med)usort($samples,function($a,$b)use($med){return abs($a['unit']-$med)<=>abs($b['unit']-$med);});else usort($samples,function($a,$b){return $b['date']<=>$a['date'];});
   $o.='<section class="ndmk-card"><h3>'.($med?'Tin đang chào giá gần mức trung vị':'Tin chào giá hiện có').'</h3><div class="ndmk-comps">';
   foreach(array_slice($samples,0,6) as $s){$id=$s['id'];$img=get_the_post_thumbnail_url($id,'medium');$d=$med?($s['unit']/$med-1)*100:0;$show=(bool)$med;
    // Sale: the badge is the listing's own comparison (same land class & size), identical to its detail page.
    if($tx==='sale'&&class_exists('NDVN_Valuation')){$vd=NDVN_Valuation::verdict($id);$show=$vd!==null;$d=(float)$vd;}
    $o.='<a class="ndmk-comp" href="'.esc_url(get_permalink($id)).'"><span class="ndmk-comp-img">'.($img?'<img loading="lazy" src="'.esc_url($img).'" alt="">':'<span aria-hidden="true">⌂</span>').'</span><span class="ndmk-comp-body"><span class="ndmk-comp-t">'.esc_html(get_the_title($id)).'</span>'
     .'<span class="ndmk-comp-p"><b>'.esc_html(self::unit($s['unit'])).'</b>'.$suffix.($show?'<i class="'.($d>=8?'hi':($d<=-8?'lo':'eq')).'" title="So với đất cùng loại, diện tích gần giống">'.($d>=8?'+':'').(abs($d)>=8?number_format_i18n($d,0).'%':'≈ khu vực').'</i>':'').'</span>'
     .'<small>'.esc_html(number_format_i18n($s['area'],0)).' m² · '.esc_html(self::unit($s['total'])).($tx==='rent'?'/tháng':'').' · '.esc_html(get_the_date('d/m/Y',$id)).'</small></span></a>';}
   $o.='</div>'.($raw_count>count($stats['rows'])?'<p class="ndmk-sub">Đã loại '.(int)($raw_count-count($stats['rows'])).' tin có đơn giá bất thường.</p>':'').'</section>';
  }
  $o.='<details class="ndmk-note"><summary>Cách tính &amp; giới hạn dữ liệu</summary><p>Giá lấy từ tin rao công khai trên NHADATVN.VN trong 18 tháng gần nhất; chỉ dùng tin có giá tổng và diện tích hợp lệ, loại các đơn giá lệch quá 4 lần so với trung vị. <b>Giá chào không phải giá giao dịch thực tế</b>, không phải chứng thư thẩm định giá. Giá trị thực còn phụ thuộc pháp lý, vị trí chính xác, mặt tiền, đường, hiện trạng và thời điểm giao dịch. Không sử dụng riêng số liệu này để quyết định đặt cọc, cho vay hoặc đầu tư. Xu hướng so sánh trung vị giá chào của tin đăng 90 ngày gần đây với 90 ngày trước đó.</p></details></section>';
  return $o;
 }
 public static function property_shortcode($atts){$atts=shortcode_atts(['id'=>get_the_ID()],$atts);return self::property_widget(absint($atts['id']));}
 public static function property_widget($id){
  if(!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')return '';
  list($province,$ward,$type,$tx)=self::select_for_property($id);
  if(!$province||!$tx)return '';
  // 3.17: sale listings use land-vs-building aware comparison.
  if($tx==='sale'&&class_exists('NDVN_Valuation'))return NDVN_Valuation::widget($id,$province,$ward);
  $region=$ward?:$province;$area=(float)get_post_meta($id,'_nd_area',true);
  list($stats,$trend,$raw_count)=self::info($region,$type,$tx,$area);
  // Ward has too few listings → fall back to the whole province.
  $scope='';
  if(!$stats['ok']&&$ward){list($stats,$trend,$raw_count)=self::info($province,$type,$tx,$area);if($stats['ok']){$pt=get_term($province,'nd_location');$scope=$pt&&!is_wp_error($pt)?$pt->name:'';$ward=0;}}
  $args=['nd_m_province'=>$province,'nd_m_ward'=>$ward,'nd_m_type'=>$type,'nd_m_tx'=>$tx,'nd_m_area'=>$area>0?$area:''];
  $url=add_query_arg($args,home_url('/thi-truong-bat-dong-san/'));
  $out='<section class="nd-market-widget"><h2>📊 Giá thị trường khu vực</h2><p>Giá chào trung bình của tin rao cùng loại trong khu vực, không phải giá đã giao dịch.</p>';
  if(!$stats['ok'])return ''; // không chiếm chỗ khi chưa đủ dữ liệu
  if($stats['ok'])$out.='<strong>'.esc_html(self::unit($stats['median']).($tx==='rent'?'/m²/tháng':'/m²')).'</strong><small>'.(int)$stats['count'].' tin đối chiếu'.($scope!==''?' · toàn '.esc_html($scope).' (phường chưa đủ tin)':'').'</small>';
  // Compare this listing's price per m² with the area median.
  $price=(float)get_post_meta($id,'_nd_price',true);
  if($stats['ok']&&$price>0&&$area>0&&(float)$stats['median']>0){$ppm=$price/$area;$d=($ppm-(float)$stats['median'])/(float)$stats['median']*100;
   $cls=abs($d)<5?'is-eq':($d<0?'is-low':'is-high');$txt=abs($d)<5?'ngang mức khu vực':(($d<0?'thấp hơn ':'cao hơn ').number_format_i18n(abs($d),0).'% so với khu vực');
   $out.='<p class="nd-mw-cmp '.$cls.'">Tin này: <b>'.esc_html(self::unit($ppm).($tx==='rent'?'/m²/tháng':'/m²')).'</b> · '.esc_html($txt).'</p>';}
  else $out.='<p>Chưa đủ tin so sánh trong khu vực này.</p>';
  return $out.'<a href="'.esc_url($url).'">Xem giá thị trường và các tin tương tự</a></section>';
 }
}
NDVN_Market_Insights::boot();
