<?php
/**
 * 3.17.0 Smarter market comparison for SALE listings.
 * - Profiles each listing: land class (full residential / partly residential / agricultural),
 *   building kind (vacant land, level-4 house, solid house, villa), floors, condition.
 *   Structured fields win; otherwise parsed from title/description (marked "tự nhận").
 * - Subtracts an ESTIMATED construction value so houses and land compare on land price/m².
 * - Compares only within the same land class and a similar lot size.
 * All numbers come from our own asking-price listings; construction costs are rough public
 * averages and are always shown as estimates.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Valuation {
 const MIN_COMPS=5;
 const PROFILE_VER='v3';
 /** Rough construction cost per m² of floor (VNĐ), and kind labels. */
 const COST=['cap4'=>4000000,'kien_co'=>6500000,'biet_thu'=>9000000];
 const COND=['moi'=>0.95,'tb'=>0.7,'cu'=>0.4];
 const LAND_LABEL=['tho_cu_full'=>'Đất thổ cư toàn bộ','tho_cu_mot_phan'=>'Đất có một phần thổ cư','nong_nghiep'=>'Đất nông nghiệp / vườn','khong_ro'=>'Chưa rõ loại đất'];
 const BUILD_LABEL=['none'=>'Đất trống','cap4'=>'Nhà cấp 4','kien_co'=>'Nhà kiên cố','biet_thu'=>'Biệt thự','can_ho'=>'Căn hộ'];
 const STATES=[''=>'— Tự nhận từ mô tả —','none'=>'Đất trống (chưa có nhà)','cap4'=>'Nhà cấp 4','kien_co_moi'=>'Nhà kiên cố – mới xây (dưới 5 năm)','kien_co'=>'Nhà kiên cố – đã sử dụng','kien_co_cu'=>'Nhà cũ / xuống cấp','biet_thu'=>'Biệt thự'];

 static function boot(){
  add_action('save_post_nd_property',[__CLASS__,'save_fields'],30,2);
  add_action('nd_wizard_extra_fields',[__CLASS__,'wizard_fields']);
 }

 /* ---------- structured fields (editors) ---------- */
 static function field_html($id=0,$prefix='nd_'){
  $g=function($k)use($id){return $id?(string)get_post_meta($id,'_nd_'.$k,true):'';};
  $o='<label>Diện tích thổ cư (m²)<input type="number" min="0" step="any" name="'.$prefix.'residential_area" value="'.esc_attr($g('residential_area')).'" placeholder="Bỏ trống nếu toàn bộ là thổ cư"></label>';
  $o.='<label>Số tầng của nhà<input type="number" min="0" max="60" step="0.5" name="'.$prefix.'floors" value="'.esc_attr($g('floors')).'" placeholder="VD: 2 (1 trệt 1 lầu)"></label>';
  $o.='<label>Hiện trạng<select name="'.$prefix.'house_state">';foreach(self::STATES as $k=>$l)$o.='<option value="'.esc_attr($k).'"'.selected($g('house_state'),$k,false).'>'.esc_html($l).'</option>';
  return $o.'</select></label><label class="ndvl-check"><input type="checkbox" name="'.$prefix.'agri_land" value="1"'.checked($g('agri_land'),'1',false).'> Đất nông nghiệp / chưa lên thổ cư</label>';
 }
 static function wizard_fields(){echo self::field_html(0,'nd_');}
 static function save_fields($id,$post){
  if(wp_is_post_revision($id)||!current_user_can('edit_post',$id))return;
  foreach(['nd_','ndae_',''] as $p){
   if(!isset($_POST[$p.'house_state'])&&!isset($_POST[$p.'floors'])&&!isset($_POST[$p.'residential_area']))continue;
   foreach(['residential_area'=>100000,'floors'=>60] as $k=>$max){$v=isset($_POST[$p.$k])?trim((string)wp_unslash($_POST[$p.$k])):'';
    if($v==='')delete_post_meta($id,'_nd_'.$k);else update_post_meta($id,'_nd_'.$k,min($max,max(0,(float)str_replace(',','.',$v))));}
   $st=sanitize_key(wp_unslash($_POST[$p.'house_state']??''));if(isset(self::STATES[$st])&&$st!=='')update_post_meta($id,'_nd_house_state',$st);else delete_post_meta($id,'_nd_house_state');
   if(!empty($_POST[$p.'agri_land']))update_post_meta($id,'_nd_agri_land','1');else delete_post_meta($id,'_nd_agri_land');
   delete_post_meta($id,'_ndvn_val_profile');
   break;
  }
 }

 /* ---------- profiling ---------- */
 static function fold($s){return function_exists('nd24_fold')?nd24_fold($s):strtolower(remove_accents(str_replace(['đ','Đ'],'d',(string)$s)));}
 static function num($s){return (float)str_replace(',','.',$s);}
 static function profile($id){
  $id=(int)$id;$stamp=self::PROFILE_VER.'|'.get_post_field('post_modified_gmt',$id);
  $c=get_post_meta($id,'_ndvn_val_profile',true);if(is_array($c)&&($c['stamp']??'')===$stamp)return $c;
  $area=(float)get_post_meta($id,'_nd_area',true);$price=(float)get_post_meta($id,'_nd_price',true);
  $types=wp_get_post_terms($id,'nd_type',['fields'=>'slugs']);$type=is_wp_error($types)||!$types?'':$types[0];
  $tt=trim(self::fold(get_the_title($id)));
  $t=self::fold(get_the_title($id).' . '.wp_strip_all_tags((string)get_post_field('post_content',$id)).' . '.get_post_meta($id,'_nd_legal',true));
  $auto=[];
  // Land class
  $res=(float)get_post_meta($id,'_nd_residential_area',true);
  if(!$res&&preg_match('/(\d+(?:[.,]\d+)?)\s*m2?\s*(?:dat\s*)?(?:tho cu|o\s*dt|odt|ont|dat o)\b/',$t,$m))$res=self::num($m[1]);
  elseif(!$res&&preg_match('/(?:tho cu|dat o|odt|ont)\s*(?:la|:|co)?\s*(\d+(?:[.,]\d+)?)\s*m/',$t,$m))$res=self::num($m[1]);
  if($res&&!get_post_meta($id,'_nd_residential_area',true))$auto[]='thổ cư';
  $res_meta=(float)get_post_meta($id,'_nd_residential_area',true)>0;
  $full=!$res_meta&&(bool)preg_match('/(?:full|100\s*%|toan bo|het|tron)\s*(?:dat\s*)?tho cu|tho cu\s*(?:full|100\s*%|toan bo|het)/',$t);
  $agri=get_post_meta($id,'_nd_agri_land',true)==='1'||$type==='dat-nong-nghiep'||(bool)preg_match('/\b(?:dat nong nghiep|dat vuon|dat ruong|dat lua|cln|bhk|lua nuoc|chua (?:len|co) tho cu|chua chuyen)\b/',$t);
  if($full||($res&&$area>0&&$res>=$area*0.95))$land='tho_cu_full';
  elseif($res&&$area>0&&$res<$area*0.95)$land='tho_cu_mot_phan';
  elseif($agri)$land=preg_match('/\btho cu\b/',$t)&&!preg_match('/chua (?:len|co) tho cu/',$t)?'tho_cu_mot_phan':'nong_nghiep';
  elseif(in_array($type,['dat-tho-cu','dat-nen','nha-rieng','nha-mat-pho','nha-pho-thuong-mai-shophouse','biet-thu','can-ho-chung-cu'],true))$land='tho_cu_full';
  else $land='khong_ro';
  if(!$full&&!$res&&!$agri&&$land!=='khong_ro')$auto[]='loại đất';
  // Building
  $state=(string)get_post_meta($id,'_nd_house_state',true);$cond='tb';
  if($state!==''){$build=['none'=>'none','cap4'=>'cap4','kien_co_moi'=>'kien_co','kien_co'=>'kien_co','kien_co_cu'=>'kien_co','biet_thu'=>'biet_thu'][$state]??'kien_co';$cond=$state==='kien_co_moi'?'moi':($state==='kien_co_cu'?'cu':'tb');}
  else{
   // Title decides first: "Bán đất…" is vacant land even if the description mentions nearby villas.
   $title_land=(bool)preg_match('/^(?:ban\s+|can ban\s+|chinh chu ban\s+|chinh chu\s+)?(?:gap\s+)?(?:lo\s+|nen\s+|mieng\s+|thua\s+)?dat\b/',$tt)&&!preg_match('/\b(?:co|kem|tang|san|tren dat co)\s+(?:san\s+)?(?:nha|day tro|kiot)\b/',$tt);
   if($type==='can-ho-chung-cu')$build='can_ho';
   elseif($title_land)$build='none';
   elseif(preg_match('/\bbiet thu\b/',$tt)||$type==='biet-thu')$build='biet_thu';
   elseif(preg_match('/\b(?:nha )?cap 4\b|\bnha c4\b|\bnha tam\b|\bnha vuon\b/',$t))$build='cap4';
   elseif(preg_match('/^(?:ban\s+|can ban\s+|chinh chu ban\s+)?(?:gap\s+)?nha\b|\bnha (?:moi|pho|dep|kien co|\d)|\b\d\s*(?:tret|lau)\b/',$tt))$build='kien_co';
   elseif(in_array($type,['nha-rieng','nha-mat-pho','nha-pho-thuong-mai-shophouse'],true)||(strpos($type,'dat')!==0&&preg_match('/\b\d\s*(?:tret|lau|tang)\b|\bnha (?:moi|pho|dep|kien co)\b/',$t)))$build='kien_co';
   elseif(strpos($type,'dat')===0||preg_match('/\bdat (?:trong|nen|tho cu)\b/',$t))$build='none';
   elseif($type==='bat-dong-san-nghi-duong')$build=preg_match('/\bnha\b/',$t)?'cap4':'none';
   else $build='none';
   if(preg_match('/\b(?:moi xay|nha moi|moi hoan thien|moi 100|xay moi|moi tinh|vua xay)\b/',$t))$cond='moi';
   elseif(preg_match('/\b(?:nha cu|xuong cap|nha nat|nha nát|can sua|tien xay moi)\b/',$t))$cond='cu';
   $auto[]='hiện trạng';
  }
  // Floors
  $floors=(float)get_post_meta($id,'_nd_floors',true);
  if(!$floors&&$build!=='none'&&$build!=='can_ho'){
   if(preg_match('/(\d)\s*tret\s*(\d)\s*lau/',$t,$m))$floors=(int)$m[1]+(int)$m[2];
   elseif(preg_match('/\b(\d)\s*lau\b/',$t,$m))$floors=(int)$m[1]+1;
   elseif(preg_match('/\b(\d)\s*tang\b/',$t,$m))$floors=(int)$m[1];
   elseif(preg_match('/\b(?:1|mot)\s*tret\b/',$t))$floors=1;
   if($floors&&preg_match('/\blung\b/',$t))$floors+=0.5;
   if(!$floors)$floors=$build==='kien_co'?2:($build==='biet_thu'?2:1);
   $auto[]='số tầng';
  }
  $floors=min(10,max(0,$floors));
  // Footprint: built-on part of the lot.
  $w=(float)get_post_meta($id,'_nd_width',true);$l=(float)get_post_meta($id,'_nd_length',true);
  $foot=0;if($build!=='none'&&$build!=='can_ho'&&$area>0){
   $base=$res>0?min($res,$area):$area;
   $cap=$build==='biet_thu'?300:($build==='cap4'?150:200);
   $foot=min($base*($area<=120?0.9:0.7),$cap);
   if($w>0&&$l>0&&$w*$l<=$area*1.05)$foot=min($foot,$w*$l*0.9);
  }
  $floor_area=round($foot*$floors);
  $bval=$build==='none'||$build==='can_ho'?0:$floor_area*(self::COST[$build]??self::COST['kien_co'])*(self::COND[$cond]??0.7);
  if($price>0)$bval=min($bval,$price*0.7); // never let the house exceed 70% of the asking price
  $land_val=$price>0?$price-$bval:0;
  $p=['stamp'=>$stamp,'land'=>$land,'res'=>$res,'build'=>$build,'cond'=>$cond,'floors'=>$floors,'floor_area'=>$floor_area,'bval'=>$bval,'land_val'=>$land_val,
   'land_ppm'=>$area>0?$land_val/$area:0,'area'=>$area,'price'=>$price,'auto'=>array_values(array_unique($auto)),'type'=>$type];
  update_post_meta($id,'_ndvn_val_profile',$p);
  return $p;
 }
 static function land_group($land){return $land==='tho_cu_full'?'tho_cu':($land==='tho_cu_mot_phan'?'mot_phan':($land==='nong_nghiep'?'nong_nghiep':'khong_ro'));}

 /* ---------- comparables ---------- */
 static function comps($id,$region){
  $me=self::profile($id);$group=self::land_group($me['land']);
  $key='ndvl_c_'.md5($id.'|'.$region.'|'.$me['stamp'].'|'.(class_exists('NDVN_Near_Me')?NDVN_Near_Me::ver():''));
  $c=get_transient($key);if(is_array($c))return $c;
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>400,'fields'=>'ids','post__not_in'=>[$id],'no_found_rows'=>true,
   'tax_query'=>[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>[$region],'include_children'=>true],['taxonomy'=>'nd_transaction','field'=>'slug','terms'=>['ban']]],
   'date_query'=>[['after'=>gmdate('Y-m-d',time()-540*DAY_IN_SECONDS)]]]);
  $rows=[];
  foreach($ids as $x){if(get_post_meta($x,'_nd_price_display',true)==='negotiable')continue;$p=self::profile($x);
   if($p['price']<=0||$p['area']<12||$p['build']==='can_ho'||$me['build']==='can_ho')continue;
   if(self::land_group($p['land'])!==$group)continue;
   if($p['land_ppm']<50000||$p['land_ppm']>3e9)continue;
   $rows[]=['id'=>(int)$x,'ppm'=>$p['land_ppm'],'area'=>$p['area'],'author'=>(int)get_post_field('post_author',$x),'build'=>$p['build']];}
  // Prefer similar lot size (½×–2×), relax to ⅓×–3×, then all.
  $sel=[];$band=[0,INF];
  foreach([[0.5,2],[0.33,3],[0,INF]] as $bd){
   $cand=array_values(array_filter($rows,function($r)use($me,$bd){return $me['area']<=0||($r['area']>=$me['area']*$bd[0]&&$r['area']<=$me['area']*$bd[1]);}));
   $sel=$cand;$band=$bd;
   if(count($cand)>=self::MIN_COMPS&&count(array_unique(array_column($cand,'author')))>=2)break;
  }
  // Trim extreme input errors.
  if(count($sel)>=4){$med=self::median(array_column($sel,'ppm'));$sel=array_values(array_filter($sel,function($r)use($med){return $r['ppm']>=$med/4&&$r['ppm']<=$med*4;}));}
  $out=['rows'=>$sel,'band'=>$band,'n_all'=>count($rows)];
  set_transient($key,$out,30*MINUTE_IN_SECONDS);
  return $out;
 }
 static function median($v){sort($v,SORT_NUMERIC);$n=count($v);if(!$n)return 0;$h=(int)floor($n/2);return $n%2?$v[$h]:($v[$h-1]+$v[$h])/2;}
 static function q($v,$q){sort($v,SORT_NUMERIC);$n=count($v);if(!$n)return 0;$p=($n-1)*$q;$lo=(int)floor($p);$hi=(int)ceil($p);return $v[$lo]+($v[$hi]-$v[$lo])*($p-$lo);}
 static function money($v){$f=function($x,$d){return rtrim(rtrim(number_format($x,$d,',','.'),'0'),',');};if($v>=1e9)return $f($v/1e9,2).' tỷ';if($v>=1e6)return $f($v/1e6,2).' triệu';if($v>=1e3)return $f($v/1e3,0).' nghìn';return number_format($v,0,',','.').' đ';}

 /* ---------- widget ---------- */
 /** Same comparison everywhere (detail page + market page badges). */
 static function compare($id,$province=null,$ward=null){
  if($province===null){list($province,$ward)=class_exists('NDVN_Market_Insights')?array_slice(NDVN_Market_Insights::select_for_property($id),0,2):[0,0];}
  $me=self::profile($id);$scope='';$c=$ward?self::comps($id,$ward):['rows'=>[],'band'=>[0,INF]];
  $okf=function($c){return count($c['rows'])>=self::MIN_COMPS&&count(array_unique(array_column($c['rows'],'author')))>=2;};
  if(!$okf($c)&&$province){$c=self::comps($id,$province);$pt=get_term($province,'nd_location');$scope=$pt&&!is_wp_error($pt)?$pt->name:'';}
  return [$c,$scope,$me['land']!=='khong_ro'&&$me['build']!=='can_ho'&&$okf($c)];
 }
 /** Percent difference of this listing's land price vs. its comparison group, or null. */
 static function verdict($id){
  $me=self::profile($id);if($me['price']<=0||$me['area']<=0)return null;
  list($c,$scope,$ok)=self::compare($id);if(!$ok)return null;
  $med=self::median(array_column($c['rows'],'ppm'));if($med<=0||$me['land_ppm']>$med*4||$me['land_ppm']<$med/4)return null;return ($me['land_ppm']-$med)/$med*100;
 }
 static function widget($id,$province,$ward){
  $me=self::profile($id);if($me['price']<=0||$me['area']<=0||$me['build']==='can_ho')return '';
  $owner=is_user_logged_in()&&(current_user_can('manage_options')||(int)get_post_field('post_author',$id)===get_current_user_id());
  list($c,$scope,$ok)=self::compare($id,$province,$ward);
  if($ok){$m0=self::median(array_column($c['rows'],'ppm'));if($m0<=0||$me['land_ppm']>$m0*4||$me['land_ppm']<$m0/4)$ok=false;} // likely input error: don't publish a comparison
  // Visitors only see a comparison we can stand behind.
  if(!$ok&&!$owner)return '';
  $land_lbl=self::LAND_LABEL[$me['land']].($me['res']>0&&$me['land']==='tho_cu_mot_phan'?' ('.(float)$me['res'].' m²)':'');
  $bl=self::BUILD_LABEL[$me['build']]??'';if($me['build']!=='none')$bl.=($me['floors']?' · '.rtrim(rtrim(number_format($me['floors'],1,',',''),'0'),',').' tầng':'').($me['cond']==='moi'?' · mới xây':($me['cond']==='cu'?' · nhà cũ':''));
  $o='<section class="nd-market-widget ndvl"><h2>📊 Giá thị trường khu vực</h2><div class="ndvl-chips"><span class="ndvl-chip">'.esc_html($land_lbl).'</span><span class="ndvl-chip">'.esc_html($bl).'</span></div>';
  $o.='<div class="ndvl-break"><div class="is-land"><small>Giá đất của tin này'.($me['bval']>0?' (đã trừ phần nhà)':'').'</small><b>'.esc_html(self::money($me['land_ppm'])).'/m²</b></div>';
  if($ok){
   $v=array_column($c['rows'],'ppm');$med=self::median($v);$q1=self::q($v,.25);$q3=self::q($v,.75);$d=$med>0?($me['land_ppm']-$med)/$med*100:0;
   $grp=['tho_cu'=>'thổ cư','mot_phan'=>'có một phần thổ cư','nong_nghiep'=>'nông nghiệp/vườn','khong_ro'=>'cùng nhóm'][self::land_group($me['land'])];
   $o.='<div class="ndvl-cmp"><small>Giá đất cùng loại '.($scope!==''?'toàn '.esc_html($scope):'quanh đây').'</small><b>'.esc_html(self::money($med)).'/m²</b><em>Phổ biến '.esc_html(self::money($q1)).' – '.esc_html(self::money($q3)).' · '.count($c['rows']).' tin</em></div></div>';
   $cls=abs($d)<8?'is-eq':($d<0?'is-low':'is-high');$txt=abs($d)<8?'Ngang mặt bằng khu vực':(($d<0?'Thấp hơn ':'Cao hơn ').number_format_i18n(abs($d),0).'% so với khu vực');
   $o.='<div class="ndvl-foot"><p class="nd-mw-cmp '.$cls.'">'.esc_html($txt).'</p></div><p class="ndvl-auto">Tham khảo từ giá rao trên NHADATVN.VN, không phải giá giao dịch.</p>';
  } else $o.='</div>';
  if($owner){
   $o.='<details class="ndvl-how ndvl-owner"><summary>🔒 Chi tiết định giá (chỉ bạn thấy)</summary><ul><li>Giá rao: '.esc_html(self::money($me['price'])).'</li>';
   if($me['bval']>0)$o.='<li>Giá trị nhà ước tính: '.esc_html(self::money($me['bval'])).' ('.(int)$me['floor_area'].' m² sàn × đơn giá xây × độ mới)</li>';
   $o.='<li>Giá đất còn lại: '.esc_html(self::money($me['land_val'])).' ÷ '.(float)$me['area'].' m²</li>';
   if(!$ok)$o.='<li>Khách xem <b>chưa thấy</b> khung này vì '.($me['land']==='khong_ro'?'chưa xác định được loại đất':'chưa đủ 5 tin cùng loại đất từ 2 người đăng').'.</li>';
   if($me['auto'])$o.='<li>Hệ thống tự đoán: '.esc_html(implode(', ',$me['auto'])).'. <a href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Điền diện tích thổ cư, số tầng, hiện trạng</a> để chính xác hơn.</li>';
   $o.='</ul></details>';
  }
  return $o.'</section>';
 }
}
NDVN_Valuation::boot();
