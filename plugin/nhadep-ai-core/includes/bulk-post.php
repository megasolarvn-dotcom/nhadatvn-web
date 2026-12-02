<?php
/**
 * NHADATVN – Đăng nhiều tin một lần (/dang-nhieu-tin/).
 * Dán nhiều bài (cách nhau bằng dòng "---" hoặc 2 dòng trống) hoặc tải file CSV (Excel → Lưu thành CSV UTF-8).
 * B1 tách tin → B2 xem trước, chọn giá trị mặc định cho ô còn thiếu → B3 tạo tin; mỗi tin đi qua kiểm duyệt tự động như tin thường.
 * Sau khi tạo: thêm ảnh ngay cho từng tin trên cùng trang (tin chưa có ảnh sẽ chờ bổ sung ảnh).
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Bulk_Post{
 const PAGE='dang-nhieu-tin';const MAX=50;
 static function boot(){
  add_shortcode('ndvn_bulk_post',[__CLASS__,'page']);
  foreach(['ndvn_bulk_parse'=>'parse','ndvn_bulk_create'=>'create','ndvn_bulk_photo'=>'photo','ndvn_bulk_template'=>'template'] as $a=>$m)add_action('admin_post_'.$a,[__CLASS__,$m]);
  add_action('init',function(){if(get_option('ndvn_bulk_page')!=='1'){if(!get_page_by_path(self::PAGE))wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Đăng nhiều tin một lần','post_name'=>self::PAGE,'post_content'=>'[ndvn_bulk_post]']);update_option('ndvn_bulk_page','1',false);}},30);
  add_action('wp_ajax_ndvn_bulk_wards',function(){$p=absint($_GET['p']??0);$t=$p?get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>$p,'orderby'=>'name']):[];wp_send_json_success(is_wp_error($t)?[]:array_map(function($x){return [(int)$x->term_id,$x->name];},$t));});
  add_filter('wp_robots',function($r){if(is_page(self::PAGE)){$r['noindex']=true;unset($r['index']);}return $r;},99);
  add_filter('body_class',function($c){if(is_page(self::PAGE)&&is_user_logged_in())$c[]='ndvn-app-mode';return $c;});
 }
 static function url($a=[]){return add_query_arg($a,home_url('/'.self::PAGE.'/'));}
 private static function key($uid,$tok){return 'ndvn_bulk_'.$uid.'_'.$tok;}
 private static function norm($s){$s=remove_accents(str_replace(['đ','Đ'],['d','D'],mb_strtolower(trim((string)$s))));return trim(preg_replace('/[^a-z0-9]+/',' ',$s));}
 /** Tìm term theo tên gần đúng (bỏ dấu, bỏ "tỉnh/thành phố/phường/xã"). */
 static function term($name,$tax,$parent=null){
  $n=self::norm($name);if($n==='')return 0;$n=trim(preg_replace('/^(tinh|thanh pho|tp|phuong|xa|dac khu|thi tran)\s+/','',$n));
  static $cache=[];$ck=$tax.'|'.(int)$parent;
  if(!isset($cache[$ck])){$args=['taxonomy'=>$tax,'hide_empty'=>false];if($parent!==null)$args['parent']=(int)$parent;$cache[$ck]=get_terms($args);if(is_wp_error($cache[$ck]))$cache[$ck]=[];}
  foreach($cache[$ck] as $t){$tn=trim(preg_replace('/^(tinh|thanh pho|tp|phuong|xa|dac khu|thi tran)\s+/','',self::norm($t->name)));if($tn===$n||self::norm($t->slug)===$n)return (int)$t->term_id;}
  foreach($cache[$ck] as $t){$tn=self::norm($t->name);if($n!==''&&strlen($n)>=3&&strpos($tn,$n)!==false)return (int)$t->term_id;}
  return 0;
 }
 /** Chia nội dung dán vào thành từng bài. */
 static function split($text){
  $text=str_replace("\r",'',(string)$text);
  $parts=preg_match('/^\s*(-{3,}|={3,}|_{3,})\s*$/m',$text)?preg_split('/^\s*(?:-{3,}|={3,}|_{3,})\s*$/m',$text):preg_split('/\n\s*\n\s*\n+/',$text);
  return array_values(array_filter(array_map('trim',$parts),function($p){return mb_strlen($p)>=25;}));
 }
 /** Đọc CSV: dòng đầu là tiêu đề cột. */
 static function csv($path){
  $raw=(string)file_get_contents($path);$raw=preg_replace('/^\xEF\xBB\xBF/','',$raw);
  if(!mb_check_encoding($raw,'UTF-8'))$raw=mb_convert_encoding($raw,'UTF-8','Windows-1258,Windows-1252');
  $lines=preg_split('/\r\n|\n|\r/',$raw);$first=$lines[0]??'';$sep=substr_count($first,';')>substr_count($first,',')?';':(substr_count($first,"\t")>substr_count($first,',')?"\t":',');
  $h=fopen('php://temp','r+');fwrite($h,$raw);rewind($h);$head=null;$rows=[];
  $map=['tieu de'=>'title','mo ta'=>'desc','noi dung'=>'desc','nhu cau'=>'tx','loai'=>'type','loai nha dat'=>'type','gia'=>'price','dien tich'=>'area','tinh'=>'prov','tinh thanh'=>'prov','tinh thanh pho'=>'prov','phuong'=>'ward','phuong xa'=>'ward','xa'=>'ward','dia chi'=>'address','phap ly'=>'legal','phong ngu'=>'bed','phong tam'=>'bath','ngang'=>'width','dai'=>'length','mat tien'=>'frontage','duong truoc nha'=>'road','link ban do'=>'map','ban do'=>'map'];
  while(($r=fgetcsv($h,0,$sep,'"','\\'))!==false){if($head===null){$head=array_map(function($c)use($map){$n=self::norm($c);return $map[$n]??$n;},$r);continue;}
   if(!array_filter($r,'strlen'))continue;$row=[];foreach($head as $i=>$k)$row[$k]=trim((string)($r[$i]??''));$rows[]=$row;if(count($rows)>=self::MAX)break;}
  fclose($h);return $rows;
 }
 /** Chuẩn hóa 1 tin về các ô của form đăng tin. */
 static function item_from_text($t){$x=NDVN_Broker_Quick::extract($t);return ['f'=>$x['fields'],'src'=>mb_substr($t,0,180)];}
 static function item_from_row($r){
  $text=trim(($r['title']??'')."\n".($r['desc']??'')."\n".(($r['price']??'')!==''?'Giá '.$r['price']:'').' '.(($r['area']??'')!==''?'Diện tích '.$r['area'].'m2':'')."\n".($r['address']??'').' '.($r['ward']??'').' '.($r['prov']??''));
  $f=class_exists('NDVN_Broker_Quick')?NDVN_Broker_Quick::extract($text,(string)($r['map']??''))['fields']:[];
  $set=function($k,$v)use(&$f){if(trim((string)$v)!=='')$f[$k]=$v;};
  $set('nd_title',$r['title']??'');$set('nd_description',$r['desc']??'');
  if(($r['price']??'')!==''&&class_exists('NhaDep_AI_Quick_Intake'))$set('nd_price_text',NhaDep_AI_Quick_Intake::normalize_price($r['price']));
  $set('nd_area',preg_replace('/[^\d.,]/','',str_replace(',','.',(string)($r['area']??''))));
  foreach(['address'=>'nd_address','legal'=>'nd_legal','bed'=>'nd_bedrooms','bath'=>'nd_bathrooms','width'=>'nd_width','length'=>'nd_length','frontage'=>'nd_frontage','road'=>'nd_road_width'] as $a=>$b)$set($b,$r[$a]??'');
  if(($r['tx']??'')!==''){$id=self::term($r['tx'],'nd_transaction');if($id)$f['nd_transaction']=(string)$id;}
  if(($r['type']??'')!==''){$id=self::term($r['type'],'nd_type');if($id)$f['nd_type']=(string)$id;}
  if(($r['prov']??'')!==''){$p=self::term($r['prov'],'nd_location',0);if($p){$f['nd_location']=(string)$p;$f['nd_ward_term']='';if(($r['ward']??'')!==''){$w=self::term($r['ward'],'nd_location',$p);if($w)$f['nd_ward_term']=(string)$w;}}}
  return ['f'=>$f,'src'=>mb_substr(($r['title']??'').' · '.($r['price']??''),0,180)];
 }
 static function missing($f){$m=[];if(mb_strlen(trim($f['nd_title']??''))<8)$m[]='tiêu đề';if(empty($f['nd_transaction']))$m[]='nhu cầu';if(empty($f['nd_type']))$m[]='loại nhà đất';if(empty($f['nd_location']))$m[]='tỉnh/thành';if(trim((string)($f['nd_price_text']??''))==='')$m[]='giá';if((float)($f['nd_area']??0)<=0)$m[]='diện tích';return $m;}

 /* ---------------- B1: tách tin ---------------- */
 static function parse(){
  $uid=get_current_user_id();if(!$uid||!check_admin_referer('ndvn_bulk','_nb'))wp_die('Phiên đã hết hạn, tải lại trang.',403);
  $items=[];
  if(!empty($_FILES['csv']['tmp_name'])&&is_uploaded_file($_FILES['csv']['tmp_name'])){
   if((int)$_FILES['csv']['size']>2*1024*1024){wp_safe_redirect(self::url(['e'=>'big']));exit;}
   foreach(self::csv($_FILES['csv']['tmp_name']) as $r)$items[]=self::item_from_row($r);
  }else{foreach(array_slice(self::split(wp_unslash($_POST['text']??'')),0,self::MAX) as $t)$items[]=self::item_from_text(sanitize_textarea_field($t));}
  if(!$items){wp_safe_redirect(self::url(['e'=>'empty']));exit;}
  $tok=wp_generate_password(12,false,false);set_transient(self::key($uid,$tok),$items,HOUR_IN_SECONDS);
  wp_safe_redirect(self::url(['b'=>$tok]));exit;
 }
 /* ---------------- B3: tạo tin ---------------- */
 static function create(){
  $uid=get_current_user_id();if(!$uid||!check_admin_referer('ndvn_bulk','_nb'))wp_die('Phiên đã hết hạn, tải lại trang.',403);
  $tok=preg_replace('/[^A-Za-z0-9]/','',(string)($_POST['b']??''));$items=get_transient(self::key($uid,$tok));
  if(!is_array($items)){wp_safe_redirect(self::url(['e'=>'gone']));exit;}delete_transient(self::key($uid,$tok)); // dùng một lần, chống bấm 2 lần
  if(get_transient('ndvn_bulk_rate_'.$uid)){wp_safe_redirect(self::url(['e'=>'slow']));exit;}set_transient('ndvn_bulk_rate_'.$uid,1,60);
  $pick=array_map('absint',(array)($_POST['pick']??[]));$def=['nd_transaction'=>absint($_POST['d_tx']??0),'nd_type'=>absint($_POST['d_type']??0),'nd_location'=>absint($_POST['d_prov']??0),'nd_ward_term'=>absint($_POST['d_ward']??0)];
  $phone=(string)get_user_meta($uid,'nd_phone',true);if($phone===''){global $wpdb;$phone=(string)$wpdb->get_var($wpdb->prepare("SELECT m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_author=%d AND m.meta_key='_nd_phone' AND m.meta_value<>'' ORDER BY p.ID DESC LIMIT 1",$uid));}
  $ids=[];$keep=$_POST;
  foreach($items as $i=>$it){if(!in_array($i,$pick,true))continue;$f=$it['f'];
   foreach($def as $k=>$v)if(empty($f[$k])&&$v){$f[$k]=(string)$v;if($k==='nd_location'&&empty($f['nd_ward_term'])&&$def['nd_ward_term'])$f['nd_ward_term']=(string)$def['nd_ward_term'];}
   if(!empty($f['nd_ward_term'])&&!empty($f['nd_location'])){$w=get_term((int)$f['nd_ward_term'],'nd_location');if(!$w||is_wp_error($w)||(int)$w->parent!==(int)$f['nd_location'])$f['nd_ward_term']='';}
   foreach(['nd_title'=>'title','nd_description'=>'desc'] as $k=>$x)$f[$k]=$k==='nd_title'?mb_substr(sanitize_text_field((string)($_POST['t'][$i]??$f[$k]??'')),0,180):($f[$k]??'');
   $miss=self::missing($f);$quota=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::allows_new_listing($uid):true;
   $status=(!$miss&&$quota)?'pending':'draft';
   $id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'draft','post_title'=>$f['nd_title']?:'Tin chưa có tiêu đề','post_content'=>wp_kses_post($f['nd_description']??''),'post_author'=>$uid],true);
   if(is_wp_error($id)||!$id)continue;
   $_POST=array_merge($keep,array_map(function($v){return is_scalar($v)?wp_slash((string)$v):$v;},$f));if($phone!==''&&empty($_POST['nd_phone']))$_POST['nd_phone']=$phone;
   foreach(NhaDep_AI_Core::frontend_fields() as $key=>$x)if(isset($_POST['nd_'.$key]))update_post_meta($id,'_nd_'.$key,NhaDep_AI_Core::clean($key,wp_unslash($_POST['nd_'.$key])));
   NhaDep_AI_Core::save_extras($id);NhaDep_AI_Core::save_location($id);if(class_exists('NhaDep_AI_Verification'))NhaDep_AI_Verification::save_owner($id);
   if(!empty($f['nd_type']))wp_set_object_terms($id,[(int)$f['nd_type']],'nd_type');if(!empty($f['nd_transaction']))wp_set_object_terms($id,[(int)$f['nd_transaction']],'nd_transaction');
   foreach(['nd_lat'=>'_nd_lat','nd_lng'=>'_nd_lng'] as $k=>$m)if(isset($f[$k])&&is_numeric($f[$k]))update_post_meta($id,$m,(float)$f[$k]);
   update_post_meta($id,'_ndvn_bulk',$tok);
   if($status==='draft'){update_post_meta($id,'_nd_reject_reason',$miss?'Thiếu '.implode(', ',$miss).' – bổ sung rồi gửi duyệt.':'Đã đạt hạn mức tin của gói – nâng gói hoặc tạm ẩn tin cũ để đăng tin này.');}
   else wp_update_post(['ID'=>$id,'post_status'=>'pending']); // kiểm duyệt tự động chạy khi chuyển hướng
   $ids[]=(int)$id;
  }
  $_POST=$keep;update_user_meta($uid,'_ndvn_bulk_last',['tok'=>$tok,'ids'=>$ids,'at'=>time()]);
  if($ids)wp_mail(get_option('admin_email'),'Đăng nhiều tin: '.count($ids).' tin','Tài khoản #'.$uid.' vừa đăng '.count($ids).' tin bằng chức năng đăng nhiều tin.');
  wp_safe_redirect(self::url(['done'=>$tok]));exit;
 }
 /* ---------------- Thêm ảnh cho 1 tin vừa tạo ---------------- */
 static function photo(){
  $uid=get_current_user_id();$id=absint($_POST['id']??0);if(!$uid||!check_admin_referer('ndvn_bulk_photo_'.$id,'_np'))wp_die('Phiên đã hết hạn.',403);
  if(get_post_type($id)!=='nd_property'||(int)get_post_field('post_author',$id)!==$uid||!in_array(get_post_status($id),['draft','pending','publish'],true))wp_die('Không có quyền.',403);
  $old=array_values(array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[]))))));
  if(!empty($_FILES['nd_images']['name'][0]))NhaDep_AI_Core::receive_images($id,$old);
  $miss=(string)get_post_meta($id,'_nd_reject_reason',true);
  if(get_post_status($id)==='draft'&&strpos($miss,'Thiếu ')!==0&&strpos($miss,'Đã đạt hạn mức')!==0){$q=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::allows_new_listing($uid):true;if($q){delete_post_meta($id,'_nd_reject_reason');wp_update_post(['ID'=>$id,'post_status'=>'pending']);}}
  $last=get_user_meta($uid,'_ndvn_bulk_last',true);wp_safe_redirect(self::url(['done'=>is_array($last)?$last['tok']:'x']).'#r'.$id);exit;
 }
 static function template(){
  nocache_headers();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="mau-dang-nhieu-tin.csv"');
  $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");
  fputcsv($f,['Tiêu đề','Mô tả','Nhu cầu','Loại nhà đất','Giá','Diện tích','Tỉnh/thành','Phường/xã','Địa chỉ','Pháp lý','Phòng ngủ','Phòng tắm','Ngang','Dài','Link bản đồ']);
  fputcsv($f,['Bán nhà riêng 4x15m hẻm xe hơi','Nhà 1 trệt 2 lầu, sổ hồng riêng, gần chợ và trường học. Hẻm 6m thông, khu dân cư an ninh.','Bán','Nhà riêng','3,2 tỷ','60','Hồ Chí Minh','Phường An Đông','Hẻm 12 Võ Thị Sáu','Sổ hồng','3','2','4','15','']);
  fputcsv($f,['Cho thuê phòng trọ 20m2 có gác','Phòng mới, có gác lửng, wc riêng, giờ giấc tự do, gần chợ.','Cho thuê','Phòng trọ','3,5 triệu','20','Hồ Chí Minh','Phường Tam Long','','','','','','','']);
  fclose($f);exit;
 }

 /* ---------------- Giao diện ---------------- */
 private static function opts($tax,$sel=0,$parent=null,$ph='— Chọn —'){$a=['taxonomy'=>$tax,'hide_empty'=>false,'orderby'=>'name'];if($parent!==null)$a['parent']=$parent;$t=get_terms($a);$h='<option value="">'.esc_html($ph).'</option>';if(!is_wp_error($t))foreach($t as $x)$h.='<option value="'.(int)$x->term_id.'"'.selected((int)$sel,(int)$x->term_id,false).'>'.esc_html($x->name).'</option>';return $h;}
 private static function name($id,$tax){$t=$id?get_term((int)$id,$tax):null;return ($t&&!is_wp_error($t))?$t->name:'';}
 static function page(){
  if(!is_user_logged_in())return '<div class="nd-bulk"><div class="nd-bulk-card"><h1>Đăng nhiều tin một lần</h1><p>Đăng nhập để đăng hàng loạt tin từ Zalo, Facebook hoặc file Excel.</p><a class="nd-bulk-btn" href="'.esc_url(function_exists('ndvn_account_login_url')?ndvn_account_login_url(self::url()):wp_login_url(self::url())).'">Đăng nhập</a></div></div>';
  $uid=get_current_user_id();ob_start();echo '<div class="nd-bulk">';
  $err=['big'=>'File quá lớn (tối đa 2MB).','empty'=>'Không tách được tin nào. Mỗi tin cần ít nhất vài dòng; tách các tin bằng dòng --- .','gone'=>'Phiên xem trước đã hết hạn hoặc đã được đăng. Vui lòng tách tin lại.','slow'=>'Bạn vừa đăng một đợt, vui lòng chờ 1 phút.'][sanitize_key($_GET['e']??'')]??'';
  if($err)echo '<p class="nd-bulk-err" role="alert">'.esc_html($err).'</p>';
  if(!empty($_GET['done'])){self::results($uid);echo '</div>';return ob_get_clean();}
  $tok=preg_replace('/[^A-Za-z0-9]/','',(string)($_GET['b']??''));$items=$tok?get_transient(self::key($uid,$tok)):null;
  if(is_array($items)){self::preview($tok,$items);echo '</div>';return ob_get_clean();}
  $limit=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::listing_limit($uid):0;$used=class_exists('NhaDep_AI_Commerce_Experience')?NhaDep_AI_Commerce_Experience::usage($uid):0;
  echo '<header class="nd-bulk-head"><small>CÔNG CỤ MÔI GIỚI</small><h1>Đăng nhiều tin một lần</h1><p>Dán nhiều bài đăng hoặc tải file Excel. Hệ thống tự tách giá, diện tích, khu vực, rồi kiểm tra và duyệt từng tin. Tối đa '.self::MAX.' tin mỗi lần.'.($limit?' Gói hiện tại: đang dùng <b>'.$used.'/'.$limit.'</b> tin.':'').'</p></header>';
  echo '<form class="nd-bulk-card" method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_bulk_parse">'.wp_nonce_field('ndvn_bulk','_nb',true,false);
  echo '<div class="nd-bulk-tabs"><input type="radio" name="nbm" id="nbm1" checked><label for="nbm1">📋 Dán nội dung</label><input type="radio" name="nbm" id="nbm2"><label for="nbm2">📄 Tải file Excel (CSV)</label>';
  echo '<div class="nd-bulk-pane p1"><textarea name="text" rows="14" placeholder="Bán nhà 4x15m hẻm xe hơi Phường An Đông, sổ hồng, giá 3,2 tỷ...&#10;---&#10;Cho thuê phòng trọ 20m2 có gác, Tam Long, giá 3,5 triệu/tháng...&#10;---&#10;(dán tiếp các tin khác)"></textarea><p class="nd-bulk-hint">Tách các tin bằng một dòng <b>---</b> (hoặc 2 dòng trống). Số điện thoại trong bài sẽ được bỏ khỏi mô tả – khách liên hệ qua nút Gọi/Zalo của bạn.</p></div>';
  echo '<div class="nd-bulk-pane p2"><input type="file" name="csv" accept=".csv,text/csv"><p class="nd-bulk-hint">Trong Excel: <b>Tệp → Lưu thành → CSV UTF-8</b>. Cột: Tiêu đề, Mô tả, Nhu cầu, Loại nhà đất, Giá, Diện tích, Tỉnh/thành, Phường/xã, Địa chỉ, Pháp lý… <a href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=ndvn_bulk_template'),'ndvn_bulk_tpl')).'">⬇ Tải file mẫu</a></p></div></div>';
  echo '<button class="nd-bulk-btn">Tách tin & xem trước →</button></form>';
  echo '<ol class="nd-bulk-steps"><li><b>1</b>Dán hoặc tải file</li><li><b>2</b>Kiểm tra, chọn mặc định cho ô thiếu</li><li><b>3</b>Đăng – tin đạt chuẩn được duyệt ngay</li><li><b>4</b>Thêm ảnh cho từng tin</li></ol>';
  echo '</div>';return ob_get_clean();
 }
 static function preview($tok,$items){
  $ok=0;foreach($items as $it)if(!self::missing($it['f']))$ok++;
  echo '<header class="nd-bulk-head"><small>BƯỚC 2/3</small><h1>Đã tách được '.count($items).' tin</h1><p>'.$ok.' tin đủ thông tin chính. Tin còn thiếu sẽ dùng giá trị mặc định bên dưới (nếu chọn), hoặc được lưu nháp để bạn bổ sung sau.</p></header>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_bulk_create"><input type="hidden" name="b" value="'.esc_attr($tok).'">'.wp_nonce_field('ndvn_bulk','_nb',true,false);
  echo '<section class="nd-bulk-card nd-bulk-defaults"><h2>Giá trị mặc định cho ô còn thiếu</h2><div class="nd-bulk-grid"><label>Nhu cầu<select name="d_tx">'.self::opts('nd_transaction').'</select></label><label>Loại nhà đất<select name="d_type">'.self::opts('nd_type').'</select></label><label>Tỉnh/thành<select name="d_prov" data-nb-prov>'.self::opts('nd_location',0,0).'</select></label><label>Phường/xã<select name="d_ward" data-nb-ward disabled><option value="">— Chọn tỉnh trước —</option></select></label></div></section>';
  echo '<div class="nd-bulk-list">';
  foreach($items as $i=>$it){$f=$it['f'];$m=self::missing($f);
   $loc=trim(self::name($f['nd_ward_term']??0,'nd_location').(!empty($f['nd_ward_term'])&&!empty($f['nd_location'])?', ':'').self::name($f['nd_location']??0,'nd_location'));
   echo '<article class="nd-bulk-item'.($m?' is-miss':'').'"><label class="nd-bulk-pick"><input type="checkbox" name="pick[]" value="'.(int)$i.'" checked><span>#'.($i+1).'</span></label><div><input class="nd-bulk-title" name="t['.(int)$i.']" value="'.esc_attr($f['nd_title']??'').'" placeholder="Tiêu đề tin" maxlength="180">'
    .'<div class="nd-bulk-meta"><span>'.esc_html(self::name($f['nd_transaction']??0,'nd_transaction')?:'? nhu cầu').'</span><span>'.esc_html(self::name($f['nd_type']??0,'nd_type')?:'? loại').'</span><span><b>'.esc_html(($f['nd_price_text']??'')?:'? giá').'</b></span><span>'.esc_html(($f['nd_area']??'')!==''?$f['nd_area'].' m²':'? m²').'</span><span>'.esc_html($loc?:'? khu vực').'</span></div>'
    .($m?'<small class="nd-bulk-warn">Thiếu: '.esc_html(implode(', ',$m)).'</small>':'').'<small class="nd-bulk-src">'.esc_html(wp_trim_words(wp_strip_all_tags($f['nd_description']??$it['src']),26,'…')).'</small></div></article>';}
  echo '</div><div class="nd-bulk-bar"><a href="'.esc_url(self::url()).'">← Làm lại</a><button class="nd-bulk-btn">Đăng các tin đã chọn</button></div></form>';
  $src=esc_url_raw(admin_url('admin-ajax.php?action=ndvn_bulk_wards'));
  echo "<script>(function(){var p=document.querySelector('[data-nb-prov]'),w=document.querySelector('[data-nb-ward]');if(!p||!w)return;p.addEventListener('change',function(){w.disabled=true;w.innerHTML='<option value=\"\">Đang tải…</option>';if(!p.value){w.innerHTML='<option value=\"\">— Chọn tỉnh trước —</option>';return;}var s=p.options[p.selectedIndex];fetch('".$src."&p='+encodeURIComponent(p.value)).then(function(r){return r.json()}).then(function(j){var a=(j&&j.data)||[];var h='<option value=\"\">— Không chọn —</option>';a.forEach(function(x){h+='<option value=\"'+x[0]+'\">'+x[1]+'</option>'});w.innerHTML=h;w.disabled=false;}).catch(function(){w.innerHTML='<option value=\"\">— Không chọn —</option>';w.disabled=false;});});})();</script>";
 }
 static function results($uid){
  $last=get_user_meta($uid,'_ndvn_bulk_last',true);$ids=is_array($last)?array_map('intval',$last['ids']):[];
  if(!$ids){echo '<div class="nd-bulk-card"><h1>Chưa có tin nào được tạo</h1><p><a href="'.esc_url(self::url()).'">Đăng nhiều tin</a></p></div>';return;}
  $c=['publish'=>0,'pending'=>0,'draft'=>0];$rows='';
  foreach($ids as $id){$st=get_post_status($id);if(!$st)continue;$c[$st]=($c[$st]??0)+1;$rj=(string)get_post_meta($id,'_nd_reject_reason',true);$img=(int)get_post_thumbnail_id($id);
   $label=$st==='publish'?'<span class="nd-bulk-st is-ok">✓ Đang hiển thị</span>':($st==='pending'?'<span class="nd-bulk-st is-wait">Chờ quản trị xem</span>':'<span class="nd-bulk-st is-fix">Cần bổ sung</span>');
   $rows.='<article class="nd-bulk-item" id="r'.$id.'"><div class="nd-bulk-thumb">'.($img?wp_get_attachment_image($img,'thumbnail'):'<span>📷</span>').'</div><div><b>'.esc_html(get_the_title($id)).'</b> '.$label.($st==='draft'&&$rj?'<small class="nd-bulk-warn">'.esc_html($rj).'</small>':'')
    .'<form class="nd-bulk-photo" method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_bulk_photo"><input type="hidden" name="id" value="'.$id.'">'.wp_nonce_field('ndvn_bulk_photo_'.$id,'_np',true,false).'<input type="file" name="nd_images[]" accept="image/jpeg,image/png,image/webp" multiple required><button>'.($img?'Thêm ảnh':(strpos($rj,'Thiếu ')===0||strpos($rj,'Đã đạt')===0?'Tải ảnh':'Tải ảnh & gửi duyệt')).'</button></form>'
    .'<a class="nd-bulk-edit" href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Sửa chi tiết</a>'.($st==='publish'?' · <a href="'.esc_url(get_permalink($id)).'" target="_blank">Xem tin</a>':'').'</div></article>';}
  echo '<header class="nd-bulk-head"><small>KẾT QUẢ</small><h1>Đã tạo '.count($ids).' tin</h1><p><b>'.$c['publish'].'</b> tin đang hiển thị · <b>'.$c['pending'].'</b> chờ quản trị xem · <b>'.$c['draft'].'</b> cần bổ sung. Tin chưa có ảnh: chọn ảnh ngay tại đây – tải ảnh xong tin được gửi duyệt tự động.</p></header><div class="nd-bulk-list">'.$rows.'</div><div class="nd-bulk-bar"><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Về Tin của tôi</a><a class="nd-bulk-btn" href="'.esc_url(self::url()).'">Đăng thêm đợt khác</a></div>';
 }
}
NDVN_Bulk_Post::boot();
