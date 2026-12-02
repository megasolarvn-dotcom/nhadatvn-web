<?php
/**
 * NHADATVN Core 3.7.0 – Trang dự án nâng cao.
 * Thêm vào form Đăng dự án: trạng thái bán, giá từ–đến, bảng sản phẩm, chính sách bán hàng & hạn ưu đãi, bản đồ & liên kết vùng,
 * mặt bằng, video, tour 360°, brochure PDF, tiến độ thi công, hỏi đáp, Zalo.
 * Trang chi tiết mới: thanh liên hệ cố định, form "Nhận bảng giá / Đăng ký tham quan" (khách → chủ dự án + admin, có thông báo đẩy), JSON-LD.
 * Danh sách dự án: lọc tỉnh (chọn), loại, trạng thái bán, giá; thẻ có giá & trạng thái.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Project_Plus {
 const PT='nd_project';
 static $sales=['upcoming'=>'Sắp mở bán','selling'=>'Đang mở bán','building'=>'Đang xây dựng','handed'=>'Đã bàn giao'];
 static function boot(){
  add_action('ndvn_project_form_extra',[__CLASS__,'form']);
  add_action('ndvn_project_saved',[__CLASS__,'save']);
  add_action('admin_post_ndvn_project_lead',[__CLASS__,'lead']);add_action('admin_post_nopriv_ndvn_project_lead',[__CLASS__,'lead']);
  add_action('wp_head',[__CLASS__,'jsonld'],6);
  add_action('init',function(){remove_shortcode('nd_project_catalog');add_shortcode('nd_project_catalog',[__CLASS__,'catalog']);},30);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],40);
  add_filter('do_shortcode_tag',function($out,$tag){return $tag==='nd_my_projects'&&is_user_logged_in()?$out.self::my_leads():$out;},10,2);
 }
 /** Khách đã đăng ký nhận bảng giá cho các dự án của người dùng hiện tại. */
 static function my_leads(){
  $mine=get_posts(['post_type'=>self::PT,'post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>200,'fields'=>'ids']);if(!$mine)return '';
  $leads=get_posts(['post_type'=>'nd_lead','post_status'=>'private','posts_per_page'=>100,'meta_query'=>[['key'=>'_nd_project','value'=>$mine,'compare'=>'IN']]]);
  $h='<section class="ndpp-myleads"><h2>Khách đăng ký nhận bảng giá ('.count($leads).')</h2>';
  if(!$leads)return $h.'<p class="ndpp-muted">Chưa có khách đăng ký. Bổ sung bảng sản phẩm, chính sách ưu đãi và brochure để tăng lượt đăng ký.</p></section>';
  $h.='<ul>';
  foreach($leads as $l){$ph=(string)get_post_meta($l->ID,'_nd_phone',true);$pid=(int)get_post_meta($l->ID,'_nd_project',true);
   $h.='<li><div><b>'.esc_html(get_post_meta($l->ID,'_nd_name',true)).'</b> · <a href="tel:'.esc_attr($ph).'">'.esc_html($ph).'</a> · <a target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($ph).'">Zalo</a><small>'.esc_html(get_the_title($pid).' · '.get_post_meta($l->ID,'_nd_message',true).' · '.get_the_date('d/m/Y H:i',$l)).'</small></div></li>';}
  return $h.'</ul></section>';
 }
 static function m($id,$k){return get_post_meta($id,'_nd_project_'.$k,true);}
 static function asset($f){return plugins_url('assets/'.$f,dirname(__DIR__).'/nhadep-ai-core.php');}
 static function assets(){
  if(!is_singular(self::PT)&&!is_post_type_archive(self::PT)&&!is_page(['du-an','dang-du-an','du-an-cua-toi'])&&!is_front_page())return;
  $f=dirname(__DIR__).'/assets/project-plus.css';wp_enqueue_style('ndvn-project-plus',self::asset('project-plus.css'),[],is_readable($f)?(string)filemtime($f):'1');
 }
 static function money_short($v){$v=(float)$v;if($v<=0)return '';return function_exists('nd_money_format')?nd_money_format($v):number_format($v,0,',','.').' đ';}
 static function parse_money($t){$t=trim((string)$t);if($t==='')return 0;if(class_exists('NhaDep_AI_Quick_Intake'))$t=NhaDep_AI_Quick_Intake::normalize_price($t);return class_exists('NhaDep_AI_Core')?(float)NhaDep_AI_Core::parse_price($t):(float)preg_replace('/\D/','',$t);}
 static function lines($t){return array_values(array_filter(array_map('trim',preg_split('/\r?\n/',(string)$t))));}
 static function price_range($id){
  $a=(float)self::m($id,'price_from');$b=(float)self::m($id,'price_to');$u=self::m($id,'price_unit')==='m2'?'/m²':'';
  if($a&&$b&&$b>$a)return self::money_short($a).' – '.self::money_short($b).$u;if($a)return 'Từ '.self::money_short($a).$u;
  return (string)self::m($id,'price');
 }

 /* ------------------------------------------------ Form đăng dự án ------------------------------------------------ */
 static function form($id){
  $v=function($k)use($id){return $id?self::m($id,$k):'';};$money=function($k)use($v){$x=(float)$v($k);return $x?self::money_short($x):'';};
  $products=$id?(array)json_decode((string)self::m($id,'products'),true):[];
  echo '<fieldset class="ndpp"><legend>03 · Trạng thái bán, giá và sản phẩm</legend><div class="nd-business-form-grid">';
  echo '<label>Trạng thái bán<select name="ndpp_sales"><option value="">Chọn trạng thái</option>';foreach(self::$sales as $k=>$l)echo '<option value="'.$k.'"'.selected($v('sales'),$k,false).'>'.$l.'</option>';echo '</select></label>';
  echo '<label>Đơn vị giá<select name="ndpp_price_unit"><option value="total"'.selected($v('price_unit'),'total',false).'>Giá mỗi sản phẩm</option><option value="m2"'.selected($v('price_unit'),'m2',false).'>Giá mỗi m²</option></select></label>';
  echo '<label>Giá từ<input name="ndpp_price_from" value="'.esc_attr($money('price_from')).'" placeholder="VD: 1 tỷ 8, 35 triệu"></label><label>Giá đến<input name="ndpp_price_to" value="'.esc_attr($money('price_to')).'" placeholder="VD: 4,5 tỷ"></label>';
  echo '<div class="nd-wide ndpp-table"><b>Bảng sản phẩm</b><small>Mỗi dòng một loại sản phẩm. Để trống dòng không dùng.</small><div class="ndpp-row ndpp-head"><span>Loại sản phẩm</span><span>Diện tích (m²)</span><span>Giá từ</span><span>Số lượng còn</span></div>';
  for($i=0;$i<max(4,count($products)+1)&&$i<10;$i++){$p=$products[$i]??[];
   echo '<div class="ndpp-row"><input name="ndpp_prod['.$i.'][type]" maxlength="60" placeholder="VD: Căn 2PN" value="'.esc_attr($p['type']??'').'"><input name="ndpp_prod['.$i.'][area]" maxlength="30" placeholder="65 – 75" value="'.esc_attr($p['area']??'').'"><input name="ndpp_prod['.$i.'][price]" maxlength="40" placeholder="2,1 tỷ" value="'.esc_attr($p['price']??'').'"><input name="ndpp_prod['.$i.'][left]" maxlength="20" placeholder="12" value="'.esc_attr($p['left']??'').'"></div>';}
  echo '</div></div></fieldset>';
  echo '<fieldset class="ndpp"><legend>04 · Chính sách bán hàng</legend><div class="nd-business-form-grid">';
  echo '<label class="nd-wide">Ưu đãi / chính sách<textarea name="ndpp_policy" rows="4" maxlength="3000" placeholder="VD: Chiết khấu 5% thanh toán nhanh; tặng gói nội thất 100 triệu; miễn phí quản lý 2 năm">'.esc_textarea($v('policy')).'</textarea></label>';
  echo '<label>Ưu đãi áp dụng đến<input type="date" name="ndpp_promo_end" value="'.esc_attr($v('promo_end')).'"></label><label>Hỗ trợ vay<input name="ndpp_loan" maxlength="200" value="'.esc_attr($v('loan')).'" placeholder="VD: Vay 70%, ân hạn gốc lãi 24 tháng – VCB, BIDV"></label>';
  echo '<label class="nd-wide">Lịch thanh toán<textarea name="ndpp_payment" rows="3" maxlength="2000" placeholder="Mỗi dòng một đợt. VD: Đợt 1 – 15% ký HĐMB">'.esc_textarea($v('payment')).'</textarea></label></div></fieldset>';
  echo '<fieldset class="ndpp"><legend>05 · Vị trí trên bản đồ và liên kết vùng</legend><div class="nd-business-form-grid">';
  echo '<label class="nd-wide">Link Google Maps hoặc tọa độ<input name="ndpp_map" maxlength="500" placeholder="https://maps.app.goo.gl/… hoặc 10.48, 107.21" value="">'.($v('lat')?'<small>Đã có vị trí: '.esc_html(round((float)$v('lat'),5).', '.round((float)$v('lng'),5)).' – để trống nếu không đổi.</small>':'').'</label>';
  echo '<label class="nd-wide">Liên kết vùng<textarea name="ndpp_nearby" rows="4" maxlength="2000" placeholder="Mỗi dòng một địa điểm. VD:&#10;5 phút – Chợ Bà Rịa&#10;15 phút – Trung tâm Vũng Tàu&#10;30 phút – Sân bay Long Thành">'.esc_textarea($v('nearby')).'</textarea></label></div></fieldset>';
  $plans=array_filter(array_map('absint',(array)$v('plans')));$bro=(int)$v('brochure');
  echo '<fieldset class="ndpp"><legend>06 · Hình ảnh, mặt bằng, video và tài liệu</legend><div class="nd-business-form-grid">';
  echo '<label class="nd-wide">Thêm ảnh dự án (tổng tối đa 20 ảnh)<input type="file" name="ndpp_gallery[]" multiple accept="image/jpeg,image/png,image/webp"></label>';
  echo '<label class="nd-wide">Ảnh mặt bằng tổng thể / mặt bằng căn (tối đa 10)<input type="file" name="ndpp_plans[]" multiple accept="image/jpeg,image/png,image/webp"></label>';
  if($plans){echo '<div class="nd-wide nd-business-thumbrow">';foreach($plans as $pl)echo wp_get_attachment_image($pl,'thumbnail');echo '</div>';}
  echo '<label>Video YouTube<input type="url" name="ndpp_video" maxlength="300" value="'.esc_attr($v('video')).'" placeholder="https://youtu.be/…"></label><label>Tour thực tế ảo 360°<input type="url" name="ndpp_tour" maxlength="300" value="'.esc_attr($v('tour')).'" placeholder="https://…"></label>';
  echo '<label class="nd-wide">Brochure / bảng giá PDF (tối đa 15 MB – khách nhận sau khi để lại liên hệ)<input type="file" name="ndpp_brochure" accept="application/pdf">'.($bro?'<small>Đã có: '.esc_html(basename((string)get_attached_file($bro))).'</small>':'').'</label></div></fieldset>';
  echo '<fieldset class="ndpp"><legend>07 · Tiến độ, hỏi đáp và liên hệ</legend><div class="nd-business-form-grid">';
  echo '<label class="nd-wide">Tiến độ thi công<textarea name="ndpp_progress" rows="4" maxlength="3000" placeholder="Mỗi dòng: thời gian – nội dung. VD:&#10;03/2026 – Khởi công&#10;11/2026 – Hoàn thiện phần thô block A">'.esc_textarea($v('progress')).'</textarea></label>';
  echo '<label class="nd-wide">Hỏi đáp<textarea name="ndpp_faq" rows="4" maxlength="4000" placeholder="Mỗi dòng: Câu hỏi | Trả lời. VD:&#10;Dự án có sổ hồng riêng không? | Có, cấp sổ riêng từng căn sau bàn giao.">'.esc_textarea($v('faq')).'</textarea></label>';
  echo '<label>Số Zalo tư vấn<input name="ndpp_zalo" inputmode="tel" maxlength="15" value="'.esc_attr($v('zalo')).'"></label><label>Tên người tư vấn<input name="ndpp_consultant" maxlength="80" value="'.esc_attr($v('consultant')).'" placeholder="VD: Phòng kinh doanh"></label></div></fieldset>';
 }
 static function upload($field,$parent,$max,$pdf=false){
  if(empty($_FILES[$field]))return [];require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';
  $f=$_FILES[$field];$multi=is_array($f['name']);$n=$multi?count($f['name']):1;$ids=[];
  for($i=0;$i<$n&&count($ids)<$max;$i++){
   $one=$multi?['name'=>$f['name'][$i],'tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]]:$f;
   if(($one['error']??1)!==UPLOAD_ERR_OK||$one['name']==='')continue;
   $limit=$pdf?15*MB_IN_BYTES:10*MB_IN_BYTES;if($one['size']>$limit)continue;
   $ty=wp_check_filetype_and_ext($one['tmp_name'],$one['name']);$ok=$pdf?['application/pdf']:['image/jpeg','image/png','image/webp'];
   if(!in_array($ty['type'],$ok,true))continue;
   $_FILES['ndpp_one']=array_merge($one,['type'=>$ty['type']]);$a=media_handle_upload('ndpp_one',$parent,[],['test_form'=>false]);if(!is_wp_error($a))$ids[]=(int)$a;
  }
  unset($_FILES['ndpp_one']);return $ids;
 }
 static function save($id){
  $t=function($k,$max=500){return isset($_POST[$k])?mb_substr(sanitize_textarea_field(wp_unslash($_POST[$k])),0,$max):'';};
  $set=function($k,$v)use($id){update_post_meta($id,'_nd_project_'.$k,$v);};
  $set('sales',array_key_exists($t('ndpp_sales'),self::$sales)?$t('ndpp_sales'):'');
  $set('price_unit',$t('ndpp_price_unit')==='m2'?'m2':'total');
  $a=self::parse_money($t('ndpp_price_from'));$b=self::parse_money($t('ndpp_price_to'));$set('price_from',$a?:'');$set('price_to',$b?:'');
  if(($a||$b)&&!self::m($id,'price'))$set('price',self::price_range($id));
  $rows=[];foreach((array)($_POST['ndpp_prod']??[]) as $r){$r=array_map(function($x){return mb_substr(sanitize_text_field(wp_unslash((string)$x)),0,60);},(array)$r);if(trim($r['type']??'')!=='')$rows[]=['type'=>$r['type'],'area'=>$r['area']??'','price'=>$r['price']??'','left'=>$r['left']??''];}
  $set('products',wp_json_encode(array_slice($rows,0,10),JSON_UNESCAPED_UNICODE));
  foreach(['policy'=>3000,'payment'=>2000,'nearby'=>2000,'progress'=>3000,'faq'=>4000] as $k=>$max)$set($k,$t('ndpp_'.$k,$max));
  $set('loan',$t('ndpp_loan',200));$set('consultant',$t('ndpp_consultant',80));$set('zalo',preg_replace('/[^\d+]/','',$t('ndpp_zalo',15)));
  $d=$t('ndpp_promo_end',10);$set('promo_end',preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)?$d:'');
  foreach(['video','tour'] as $k){$u=esc_url_raw(wp_unslash($_POST['ndpp_'.$k]??''));$set($k,preg_match('~^https://~',$u)?$u:'');}
  $map=$t('ndpp_map',500);if($map!==''&&class_exists('NDVN_Broker_Quick')){$c=NDVN_Broker_Quick::coords_from($map);if($c){$set('lat',round($c[0],6));$set('lng',round($c[1],6));}}
  $gal=array_values(array_filter(array_map('absint',(array)self::m($id,'gallery'))));$new=self::upload('ndpp_gallery',$id,max(0,20-count($gal)));
  if($new){$gal=array_merge($gal,$new);$set('gallery',$gal);if(!has_post_thumbnail($id))set_post_thumbnail($id,$gal[0]);}
  $plans=array_values(array_filter(array_map('absint',(array)self::m($id,'plans'))));$new=self::upload('ndpp_plans',$id,max(0,10-count($plans)));if($new)$set('plans',array_merge($plans,$new));
  $pdf=self::upload('ndpp_brochure',$id,1,true);if($pdf)$set('brochure',$pdf[0]);
 }

 /* ------------------------------------------------ Khách đăng ký nhận bảng giá ------------------------------------------------ */
 static function lead(){
  $id=absint($_POST['project']??0);$back=$id?get_permalink($id):home_url('/du-an/');
  $go=function($r)use($back){wp_safe_redirect(add_query_arg('dk',$r,$back).'#dang-ky');exit;};
  if(!$id||get_post_type($id)!==self::PT||get_post_status($id)!=='publish'||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_ndpp']??'')),'ndpp_lead_'.$id))$go('loi');
  if(!empty($_POST['website']))$go('ok'); // bẫy bot
  $name=mb_substr(sanitize_text_field(wp_unslash($_POST['name']??'')),0,80);$phone=preg_replace('/[^\d+]/','',(string)wp_unslash($_POST['phone']??''));
  $need=sanitize_text_field(wp_unslash($_POST['need']??''));$note=mb_substr(sanitize_textarea_field(wp_unslash($_POST['note']??'')),0,500);
  if(mb_strlen($name)<2||!preg_match('/^(\+?84|0)\d{9,10}$/',$phone)||empty($_POST['consent']))$go('thieu');
  /* fix-qa: chống gửi lặp theo số điện thoại (không theo IP – văn phòng dùng chung mạng vẫn gửi được) */
  $ip=md5(($_SERVER['REMOTE_ADDR']??'').'|'.$id);$dup='ndpp_p_'.md5($phone.'|'.$id);if(get_transient($dup)){set_transient('ndpp_ok_'.$ip,1,HOUR_IN_SECONDS);$go('ok');}set_transient($dup,1,120);
  $lead=wp_insert_post(['post_type'=>'nd_lead','post_status'=>'private','post_title'=>'Dự án: '.$name.' — '.get_the_title($id)],true);
  if(is_wp_error($lead))$go('loi');
  foreach(['project'=>$id,'property'=>0,'name'=>$name,'phone'=>$phone,'message'=>trim($need.($note?' – '.$note:'')),'consent'=>'Có','owner_share_consent'=>'1','source'=>'project'] as $k=>$v)update_post_meta($lead,'_nd_'.$k,$v);
  $title='Khách mới quan tâm dự án';$body=trim(($need?$need.' · ':'').wp_specialchars_decode(get_the_title($id),ENT_QUOTES)).'. Xem thông tin liên hệ trong mục khách quan tâm.'; /* fix-qa: không đưa tên/SĐT khách vào thông báo & thông báo đẩy */
  if(class_exists('NhaDep_AI_Notifications')){
   $notified=[(int)get_post_field('post_author',$id)];NhaDep_AI_Notifications::add($notified[0],'lead',$title,$body,home_url('/du-an-cua-toi/'));
   foreach(get_users(['role'=>'administrator','fields'=>'ID','number'=>5]) as $a)if(!in_array((int)$a,$notified,true))NhaDep_AI_Notifications::add((int)$a,'lead',$title,$body,admin_url('edit.php?post_type=nd_lead'));
  }
  do_action('ndvn_project_lead_created',$lead,$id);
  set_transient('ndpp_ok_'.$ip,1,HOUR_IN_SECONDS); // cho phép tải brochure
  $go('ok');
 }

 /* ------------------------------------------------ Trang chi tiết ------------------------------------------------ */
 static function yt($url){if(preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~',(string)$url,$m))return $m[1];return '';}
 static function render($id){
  $m=function($k)use($id){return self::m($id,$k);};
  $sales=$m('sales');$range=self::price_range($id);$where=trim(implode(', ',array_filter([$m('ward'),$m('province')])));
  $phone=preg_replace('/[^\d+]/','',(string)$m('phone'));$zalo=$m('zalo')?:$phone;$verified=$m('dev_verified')==='1';
  $gallery=array_values(array_filter(array_map('absint',(array)$m('gallery'))));$plans=array_values(array_filter(array_map('absint',(array)$m('plans'))));
  $products=(array)json_decode((string)$m('products'),true);$faq=[];foreach(self::lines($m('faq')) as $l){$p=array_map('trim',explode('|',$l,2));if(count($p)===2&&$p[0]!=='')$faq[]=$p;}
  $promo=$m('promo_end');$days=$promo?(int)floor((strtotime($promo.' 23:59:59')-current_time('timestamp'))/DAY_IN_SECONDS):null;
  $sections=['tong-quan'=>'Tổng quan'];if($products)$sections['san-pham']='Sản phẩm & giá';if($m('policy')||$m('payment')||$m('loan'))$sections['chinh-sach']='Chính sách';$sections['vi-tri']='Vị trí';if($plans)$sections['mat-bang']='Mặt bằng';if($m('amenities'))$sections['tien-ich']='Tiện ích';if(self::lines($m('progress')))$sections['tien-do']='Tiến độ';if($m('legal'))$sections['phap-ly']='Pháp lý';if($faq)$sections['hoi-dap']='Hỏi đáp';$sections['dang-ky']='Nhận bảng giá';
  echo '<article class="ndpp-page">';
  echo '<nav class="nd-business-breadcrumb"><a href="'.esc_url(home_url('/du-an/')).'">Dự án</a>'.($m('province')?' / '.esc_html($m('province')):'').' / '.esc_html(get_the_title($id)).'</nav>';
  // Hero
  echo '<header class="ndpp-hero">';
  if(has_post_thumbnail($id))echo '<div class="ndpp-cover">'.get_the_post_thumbnail($id,'large',['fetchpriority'=>'high']).'</div>';
  echo '<div class="ndpp-head"><div class="ndpp-badges">'.($sales?'<span class="ndpp-badge ndpp-'.$sales.'">'.esc_html(self::$sales[$sales]).'</span>':'').($m('project_type')?'<span class="ndpp-badge">'.esc_html($m('project_type')).'</span>':'').($verified?'<span class="ndpp-badge ndpp-ver">✓ Chủ đầu tư xác minh</span>':'').'</div>';
  echo '<h1>'.esc_html(get_the_title($id)).'</h1><p class="ndpp-loc">📍 '.esc_html($m('location')?:$where).'</p>';
  if($range)echo '<p class="ndpp-price">'.esc_html($range).'</p>';
  echo '<div class="ndpp-facts">';foreach(['developer'=>'Chủ đầu tư','scale'=>'Quy mô','land_area'=>'Diện tích đất','units'=>'Số sản phẩm','delivery'=>'Bàn giao','ownership'=>'Sở hữu','status'=>'Giai đoạn'] as $k=>$l){$x=$m($k);if($x)echo '<div><small>'.esc_html($l).'</small><b>'.esc_html($x).($k==='land_area'&&is_numeric($x)?' m²':'').'</b></div>';}echo '</div>';
  echo '<div class="ndpp-cta">'.($phone?'<a class="ndpp-btn" href="tel:'.esc_attr($phone).'">📞 Gọi tư vấn</a>':'').($zalo?'<a class="ndpp-btn ndpp-zalo" target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($zalo).'">Zalo</a>':'').'<a class="ndpp-btn ndpp-ghost" href="#dang-ky">Nhận bảng giá</a></div></div></header>';
  if(!$verified)echo '<p class="nd-business-disclaimer">Dự án do môi giới/đơn vị phân phối giới thiệu, không phải nội dung xác nhận trực tiếp từ chủ đầu tư.</p>';
  echo '<nav class="ndpp-tabs" aria-label="Mục lục dự án">';foreach($sections as $k=>$l)echo '<a href="#'.$k.'">'.esc_html($l).'</a>';echo '</nav>';
  if($gallery){echo '<div class="ndpp-gallery">';foreach(array_slice($gallery,0,20) as $g){$full=wp_get_attachment_image_url($g,'large');echo '<a href="'.esc_url($full).'" target="_blank" rel="noopener">'.wp_get_attachment_image($g,'medium',false,['loading'=>'lazy']).'</a>';}echo '</div>';}
  echo '<section id="tong-quan" class="ndpp-sec"><h2>Tổng quan dự án</h2><div class="nd-content">'.apply_filters('the_content',get_post_field('post_content',$id)).'</div>';
  $vid=self::yt($m('video'));if($vid)echo '<div class="ndpp-video"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/'.esc_attr($vid).'" title="Video dự án" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
  if($m('tour'))echo '<p><a class="ndpp-btn ndpp-ghost" target="_blank" rel="noopener nofollow" href="'.esc_url($m('tour')).'">🕶 Tham quan thực tế ảo 360°</a></p>';
  echo '</section>';
  if($products){echo '<section id="san-pham" class="ndpp-sec"><h2>Sản phẩm & giá tham khảo</h2><div class="ndpp-tablewrap"><table class="ndpp-table"><thead><tr><th>Loại sản phẩm</th><th>Diện tích</th><th>Giá từ</th><th>Còn</th></tr></thead><tbody>';
   foreach($products as $p)echo '<tr><td>'.esc_html($p['type']).'</td><td>'.esc_html($p['area']?$p['area'].' m²':'—').'</td><td><b>'.esc_html($p['price']?:'Liên hệ').'</b></td><td>'.esc_html($p['left']?:'—').'</td></tr>';
   echo '</tbody></table></div><p><a class="ndpp-btn" href="#dang-ky">Nhận bảng giá chi tiết từng căn</a></p></section>';}
  if(isset($sections['chinh-sach'])){echo '<section id="chinh-sach" class="ndpp-sec ndpp-policy"><h2>Chính sách bán hàng</h2>';
   if($promo&&$days!==null&&$days>=0)echo '<p class="ndpp-countdown">⏳ Ưu đãi còn <b>'.($days?$days.' ngày':'hôm nay').'</b> (đến '.esc_html(date_i18n('d/m/Y',strtotime($promo))).')</p>';
   if($m('policy'))echo '<ul class="ndpp-ticks">'.implode('',array_map(function($l){return '<li>'.esc_html($l).'</li>';},self::lines($m('policy')))).'</ul>';
   if($m('loan'))echo '<p><b>Hỗ trợ vay:</b> '.esc_html($m('loan')).'</p>';
   if($m('payment'))echo '<h3>Lịch thanh toán</h3><ol class="ndpp-steps">'.implode('',array_map(function($l){return '<li>'.esc_html($l).'</li>';},self::lines($m('payment')))).'</ol>';
   echo '</section>';}
  echo '<section id="vi-tri" class="ndpp-sec"><h2>Vị trí & liên kết vùng</h2><p>'.esc_html($m('location')).($where&&strpos((string)$m('location'),(string)$m('province'))===false?', '.esc_html($where):'').'</p>';
  $lat=(float)$m('lat');$lng=(float)$m('lng');
  if($lat&&$lng)echo '<div class="ndpp-map" data-lat="'.esc_attr($lat).'" data-lng="'.esc_attr($lng).'" data-title="'.esc_attr(get_the_title($id)).'"></div><p><a class="ndpp-btn ndpp-ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination='.esc_attr($lat.','.$lng).'">↗ Chỉ đường Google Maps</a></p>';
  $near=self::lines($m('nearby'));if($near){echo '<ul class="ndpp-near">';foreach($near as $l){$p=preg_split('/\s*[–\-:]\s*/u',$l,2);echo '<li>'.(count($p)===2?'<b>'.esc_html($p[0]).'</b><span>'.esc_html($p[1]).'</span>':'<span>'.esc_html($l).'</span>').'</li>';}echo '</ul>';}
  echo '</section>';
  if($plans){echo '<section id="mat-bang" class="ndpp-sec"><h2>Mặt bằng</h2><div class="ndpp-gallery ndpp-plans">';foreach($plans as $g)echo '<a href="'.esc_url(wp_get_attachment_image_url($g,'full')).'" target="_blank" rel="noopener">'.wp_get_attachment_image($g,'medium_large',false,['loading'=>'lazy']).'</a>';echo '</div></section>';}
  if($m('amenities')){$am=array_values(array_filter(array_map('trim',preg_split('/[,;\n]+/u',(string)$m('amenities')))));echo '<section id="tien-ich" class="ndpp-sec"><h2>Tiện ích</h2><ul class="ndpp-chips">';foreach($am as $a)echo '<li>'.esc_html($a).'</li>';echo '</ul></section>';}
  $prog=self::lines($m('progress'));if($prog){echo '<section id="tien-do" class="ndpp-sec"><h2>Tiến độ thi công</h2><ol class="ndpp-timeline">';foreach($prog as $l){$p=preg_split('/\s*[–\-:]\s*/u',$l,2);echo '<li>'.(count($p)===2?'<b>'.esc_html($p[0]).'</b><span>'.esc_html($p[1]).'</span>':'<span>'.esc_html($l).'</span>').'</li>';}echo '</ol></section>';}
  if($m('legal')||$m('legal_source')){echo '<section id="phap-ly" class="ndpp-sec"><h2>Pháp lý theo tài liệu công bố</h2>'.($m('legal')?'<p>'.nl2br(esc_html($m('legal'))).'</p>':'');foreach(['legal_source'=>'Nguồn pháp lý công bố','source'=>'Trang thông tin chính thức'] as $k=>$l)if($m($k))echo '<p><a target="_blank" rel="nofollow noopener noreferrer" href="'.esc_url($m($k)).'">'.esc_html($l).' ↗</a></p>';echo '</section>';}
  if($faq){echo '<section id="hoi-dap" class="ndpp-sec"><h2>Hỏi đáp</h2>';foreach($faq as $q)echo '<details class="ndpp-faq"><summary>'.esc_html($q[0]).'</summary><p>'.esc_html($q[1]).'</p></details>';echo '</section>';}
  self::listings($id);
  self::lead_form($id);
  echo '<p class="nd-business-disclaimer">Thông tin tham khảo và chịu trách nhiệm bởi người đăng. Việc đăng tải không xác nhận pháp lý, tiến độ, giá giao dịch hoặc đủ điều kiện mở bán. Hãy đối chiếu thông tin từ chủ đầu tư và cơ quan có thẩm quyền.</p>';
  echo '<div class="ndpp-sticky">'.($phone?'<a href="tel:'.esc_attr($phone).'">📞 Gọi</a>':'').($zalo?'<a target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($zalo).'">Zalo</a>':'').'<a class="is-main" href="#dang-ky">Nhận bảng giá</a></div>';
  echo '</article>';
  if($lat&&$lng)echo "<script>(function(){var el=document.querySelector('.ndpp-map');if(!el)return;function go(){var css=document.createElement('link');css.rel='stylesheet';css.href='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';document.head.appendChild(css);var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';s.onload=function(){var ll=[+el.dataset.lat,+el.dataset.lng];var m=L.map(el,{scrollWheelZoom:false}).setView(ll,15);L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(m);L.marker(ll).addTo(m).bindPopup(el.dataset.title);};document.head.appendChild(s);}if('IntersectionObserver' in window){var o=new IntersectionObserver(function(e){if(e[0].isIntersecting){o.disconnect();go();}},{rootMargin:'300px'});o.observe(el);}else go();})();</script>";
 }
 /** Tin rao bán/cho thuê có tên dự án trong tiêu đề. */
 static function listings($id){
  $name=trim(preg_replace('/^(dự án|khu đô thị|kđt)\s+/iu','',get_the_title($id)));if(mb_strlen($name)<4)return;
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>6,'s'=>$name,'no_found_rows'=>true]);
  if(!$q->have_posts())return;
  echo '<section class="ndpp-sec"><h2>Tin đăng trong dự án</h2><div class="nd-grid">';while($q->have_posts()){$q->the_post();if(function_exists('nd_card'))nd_card();}wp_reset_postdata();echo '</div></section>';
 }
 static function lead_form($id){
  $st=sanitize_key($_GET['dk']??'');$ip=md5(($_SERVER['REMOTE_ADDR']??'').'|'.$id);$bro=(int)self::m($id,'brochure');
  echo '<section id="dang-ky" class="ndpp-sec ndpp-lead"><h2>Nhận bảng giá & đăng ký tham quan</h2>';
  if($st==='ok'){echo '<div class="ndpp-ok">✓ Đã gửi! Tư vấn viên sẽ liên hệ bạn sớm.'.($bro&&get_transient('ndpp_ok_'.$ip)?' <a class="ndpp-btn" href="'.esc_url(wp_get_attachment_url($bro)).'" target="_blank" rel="noopener">⬇ Tải brochure / bảng giá</a>':'').'</div>';}
  elseif($st==='thieu')echo '<div class="ndpp-err">Vui lòng nhập họ tên, số điện thoại hợp lệ và đồng ý để được liên hệ.</div>';
  elseif($st==='loi')echo '<div class="ndpp-err">Phiên làm việc đã hết hạn, vui lòng thử lại.</div>';
  if($st!=='ok'){
   echo '<p class="ndpp-muted">'.($bro?'Để lại thông tin để nhận ngay brochure, bảng giá và chính sách mới nhất.':'Để lại thông tin, tư vấn viên sẽ gửi bảng giá và lịch tham quan nhà mẫu.').'</p>';
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="ndpp-form"><input type="hidden" name="action" value="ndvn_project_lead"><input type="hidden" name="project" value="'.(int)$id.'">'.wp_nonce_field('ndpp_lead_'.$id,'_ndpp',false,false);
   echo '<input class="ndpp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><label>Họ tên *<input name="name" required maxlength="80" autocomplete="name"></label><label>Số điện thoại *<input name="phone" required inputmode="tel" autocomplete="tel" maxlength="15"></label>';
   echo '<label>Bạn cần<select name="need"><option>Nhận bảng giá & chính sách</option><option>Đăng ký tham quan nhà mẫu</option><option>Tư vấn hỗ trợ vay</option><option>Tư vấn đầu tư / cho thuê lại</option></select></label><label>Ghi chú<input name="note" maxlength="300" placeholder="VD: cần căn 2PN, tầng trung"></label>';
   echo '<label class="ndpp-consent"><input type="checkbox" name="consent" value="1" required> Tôi đồng ý để chủ dự án/đơn vị tư vấn trên NHADATVN.VN liên hệ qua điện thoại, Zalo.</label><button class="ndpp-btn">Gửi đăng ký</button></form>';
  }
  echo '</section>';
 }
 static function jsonld(){
  if(!is_singular(self::PT))return;$id=get_queried_object_id();if(get_post_status($id)!=='publish')return;
  $types=['Căn hộ / chung cư'=>'ApartmentComplex'];$type=$types[self::m($id,'project_type')]??'Place';
  $d=['@context'=>'https://schema.org','@type'=>$type,'name'=>get_the_title($id),'url'=>get_permalink($id),'description'=>wp_trim_words(wp_strip_all_tags(get_post_field('post_content',$id)),40,'…'),
   'address'=>['@type'=>'PostalAddress','streetAddress'=>(string)self::m($id,'location'),'addressLocality'=>(string)self::m($id,'ward'),'addressRegion'=>(string)self::m($id,'province'),'addressCountry'=>'VN']];
  $img=get_the_post_thumbnail_url($id,'large');if($img)$d['image']=$img;
  if((float)self::m($id,'lat'))$d['geo']=['@type'=>'GeoCoordinates','latitude'=>(float)self::m($id,'lat'),'longitude'=>(float)self::m($id,'lng')];
  $a=(float)self::m($id,'price_from');$b=(float)self::m($id,'price_to');
  if($a&&self::m($id,'price_unit')!=='m2'&&$type!=='Place')$d['containsPlace']=['@type'=>'Accommodation','offers'=>['@type'=>'AggregateOffer','priceCurrency'=>'VND','lowPrice'=>$a]+($b>$a?['highPrice'=>$b]:[])];
  echo '<script type="application/ld+json">'.wp_json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
 }

 /* ------------------------------------------------ Danh sách dự án ------------------------------------------------ */
 static function catalog($atts=[]){
  $atts=shortcode_atts(['limit'=>9],(array)$atts,'nd_project_catalog');$home=is_front_page();$limit=max(1,min(30,absint($atts['limit'])));
  $g=function($k){return isset($_GET[$k])&&is_scalar($_GET[$k])?sanitize_text_field(wp_unslash($_GET[$k])):'';};
  $qtext=$g('proj_q');$prov=absint($g('proj_prov'));$type=$g('proj_type');$sales=$g('proj_sales');$pmax=self::parse_money($g('proj_pmax'));$sort=$g('proj_sort');
  $args=['post_type'=>self::PT,'post_status'=>'publish','posts_per_page'=>$home?$limit:12,'orderby'=>'date','order'=>'DESC'];
  if(!$home){
   if($qtext)$args['s']=$qtext;$meta=[];
   if($type)$meta[]=['key'=>'_nd_project_project_type','value'=>$type];
   if($prov)$meta[]=['key'=>'_nd_project_province_term','value'=>$prov];
   if($sales&&isset(self::$sales[$sales]))$meta[]=['key'=>'_nd_project_sales','value'=>$sales];
   if($pmax)$meta[]=['key'=>'_nd_project_price_from','value'=>$pmax,'type'=>'NUMERIC','compare'=>'<='];
   if($meta)$args['meta_query']=$meta;
   if($sort==='price'){$args['meta_key']='_nd_project_price_from';$args['orderby']='meta_value_num';$args['order']='ASC';}
   $args['paged']=max(1,absint($g('proj_page'))?:1);
  }
  $q=new WP_Query($args);ob_start();
  echo '<section class="nd-business-workspace nd-project-section ndpp-catalog"><div class="nd-business-heading"><div><span class="nd-eyebrow">THỊ TRƯỜNG DỰ ÁN</span><h2>Dự án bất động sản</h2><p>Bảng giá, chính sách bán hàng, vị trí và tiến độ các dự án. Nội dung được kiểm duyệt trước khi công khai.</p></div><a class="nd-btn nd-btn-outline" href="'.esc_url(home_url('/dang-du-an/')).'">+ Đăng dự án</a></div>';
  if(!$home){
   $provs=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>0,'orderby'=>'name']);if(is_wp_error($provs))$provs=[];
   echo '<form class="nd-business-filter ndpp-filter" method="get" action="'.esc_url(home_url('/du-an/')).'"><label>Tên dự án<input name="proj_q" value="'.esc_attr($qtext).'" placeholder="Tìm dự án…"></label>';
   echo '<label>Tỉnh/thành<select name="proj_prov"><option value="">Toàn quốc</option>';foreach($provs as $p)echo '<option value="'.(int)$p->term_id.'"'.selected($prov,$p->term_id,false).'>'.esc_html($p->name).'</option>';echo '</select></label>';
   echo '<label>Loại dự án<select name="proj_type"><option value="">Tất cả</option>';foreach(['Căn hộ / chung cư','Khu đô thị','Nhà phố / biệt thự','Đất nền','Bất động sản thương mại','Khu công nghiệp','Dự án khác'] as $k)echo '<option'.selected($type,$k,false).'>'.esc_html($k).'</option>';echo '</select></label>';
   echo '<label>Trạng thái<select name="proj_sales"><option value="">Tất cả</option>';foreach(self::$sales as $k=>$l)echo '<option value="'.$k.'"'.selected($sales,$k,false).'>'.$l.'</option>';echo '</select></label>';
   echo '<label>Giá từ tối đa<input name="proj_pmax" value="'.esc_attr($g('proj_pmax')).'" placeholder="VD: 3 tỷ"></label><label>Sắp xếp<select name="proj_sort"><option value="">Mới nhất</option><option value="price"'.selected($sort,'price',false).'>Giá thấp trước</option></select></label><button class="nd-btn" type="submit">Tìm dự án</button></form>';
   if(shortcode_exists('nd_ad_slot'))echo do_shortcode('[nd_ad_slot placement="project_archive"]');
  }
  echo '<div class="ndpp-cards">';
  if(!$q->have_posts())echo '<div class="nd-business-empty">Chưa có dự án phù hợp. '.($home?'':'Hãy thử bộ lọc khác hoặc ').'<a href="'.esc_url(home_url('/dang-du-an/')).'">đăng dự án đầu tiên</a>.</div>';
  while($q->have_posts()){$q->the_post();$id=get_the_ID();$s=self::m($id,'sales');$range=self::price_range($id);$promo=self::m($id,'promo_end');
   echo '<article class="ndpp-card"><a class="ndpp-card-img" href="'.esc_url(get_permalink()).'">'.(has_post_thumbnail()?get_the_post_thumbnail($id,'nd-card',['loading'=>'lazy']):'<span>🏢</span>').($s?'<span class="ndpp-badge ndpp-'.$s.'">'.esc_html(self::$sales[$s]).'</span>':'').($promo&&strtotime($promo)>=current_time('timestamp')?'<span class="ndpp-badge ndpp-promo">Ưu đãi</span>':'').'</a>';
   echo '<div class="ndpp-card-body"><small>'.esc_html(self::m($id,'project_type')).'</small><h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3><p class="ndpp-loc">📍 '.esc_html(trim(implode(', ',array_filter([self::m($id,'ward'),self::m($id,'province')])))?:self::m($id,'location')).'</p>'.($range?'<p class="ndpp-price">'.esc_html($range).'</p>':'').'<p class="ndpp-dev">'.esc_html(self::m($id,'developer')).'</p></div></article>';}
  wp_reset_postdata();echo '</div>';
  if(!$home&&$q->max_num_pages>1){echo '<nav class="nd-pagination">';for($i=1;$i<=min(40,(int)$q->max_num_pages);$i++)echo '<a class="page-numbers" href="'.esc_url(add_query_arg('proj_page',$i)).'">'.(int)$i.'</a>';echo '</nav>';}
  if($home)echo '<p class="nd-business-see-all"><a href="'.esc_url(home_url('/du-an/')).'">Xem tất cả dự án →</a></p>';
  echo '</section>';return ob_get_clean();
 }
}
NDVN_Project_Plus::boot();
