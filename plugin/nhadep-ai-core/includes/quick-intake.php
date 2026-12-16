<?php
/**
 * NHADATVN Core 3.5.28 – Nhập tin nhanh (dành cho quản trị).
 * Dán nội dung tin mà bạn được chủ nhà / môi giới gửi hoặc đồng ý cho đăng → hệ thống tự nhận diện giá, diện tích,
 * nhu cầu, loại nhà đất, số điện thoại; tạo tin CHỜ DUYỆT.
 * - SĐT công khai trên tin = SĐT của website (cài đặt bên dưới, mặc định 0914117879).
 * - Tên / SĐT / link nguồn của người gửi tin được lưu vào "Liên hệ chủ bất động sản – chỉ người đăng xem"
 *   (_nd_private_owner_*) và _nd_source_url; không bao giờ hiển thị công khai.
 * - SĐT trong nội dung mô tả được ẩn khỏi phần công khai.
 * Không tự truy cập hay sao chép website khác; không tải ảnh từ URL bên ngoài.
 */
if(!defined('ABSPATH'))exit;
final class NhaDep_AI_Quick_Intake {
 const CAP='edit_others_posts';
 const OPT_PHONE='ndvn_intake_public_phone';
 const DEFAULT_PHONE='0914117879';

 static function boot(){
  add_action('admin_menu',[__CLASS__,'menu']);
  add_action('admin_post_ndvn_quick_intake',[__CLASS__,'handle']);
  add_action('admin_post_ndvn_qi_publish',[__CLASS__,'publish']);
  add_action('wp_ajax_ndvn_qi_set_coords',[__CLASS__,'set_coords']);
  add_action('add_meta_boxes_nd_property',[__CLASS__,'box']);
  add_action('save_post_nd_property',[__CLASS__,'save_box'],20,2);
  add_filter('manage_nd_property_posts_columns',[__CLASS__,'columns']);
  add_action('manage_nd_property_posts_custom_column',[__CLASS__,'column'],10,2);
  // Tìm theo SĐT nguồn ngay trong danh sách tin ở wp-admin.
  add_action('pre_get_posts',[__CLASS__,'admin_search']);
 }
 static function public_phone(){$p=preg_replace('/[^0-9+]/','',(string)get_option(self::OPT_PHONE,self::DEFAULT_PHONE));return $p?:self::DEFAULT_PHONE;}

 static function menu(){add_submenu_page('edit.php?post_type=nd_property','Nhập tin nhanh','Nhập tin nhanh',self::CAP,'ndvn-quick-intake',[__CLASS__,'page']);}

 /** Số điện thoại di động / cố định Việt Nam trong một đoạn văn bản. */
 static function phones($text){
  preg_match_all('/(?<!\d)(?:\+?84|0)[\s.\-]?(?:\d[\s.\-]?){8,9}(?!\d)/u',(string)$text,$m);
  $out=[];foreach($m[0] as $raw){$raw=trim($raw," .-");$d=preg_replace('/\D/','',$raw);if(strpos($d,'84')===0)$d='0'.substr($d,2);if(strlen($d)>=10&&strlen($d)<=11)$out[$d]=$raw;}
  return $out; // [chuẩn hóa => nguyên văn]
 }
 static function strip_phones($text){
  foreach(self::phones($text) as $raw)$text=str_replace($raw,'[liên hệ '.self::public_phone().']',$text);
  return preg_replace('/\b(?:zalo|zl)\s*[:\-]?\s*\[liên hệ/iu','[liên hệ',$text);
 }
 static function guess_area($text){
  if(preg_match('/(?<![\d.,])(\d{1,3}(?:[.,]\d{3})+|\d{1,6}(?:[.,]\d{1,2})?)\s*(?:m2|m²|m\s*vuông|mét vuông)/iu',$text,$m)){$v=$m[1];if(preg_match('/^\d{1,3}(?:[.,]\d{3})+$/',$v))return (float)preg_replace('/[.,]/','',$v);return (float)str_replace(',','.',$v);}
  if(preg_match('/(\d{1,3}(?:[.,]\d{1,2})?)\s*[x×]\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*m?\b/u',$text,$m))return round((float)str_replace(',','.',$m[1])*(float)str_replace(',','.',$m[2]),2);
  return 0;
 }
 static function guess_price_text($text){
  $L='(?![\p{L}])'; // không khớp "tr" trong "trệt", "ty" trong "tyre"...
  $num='\d+(?:[.,]\d+)?';
  $ty='(?:tỷ|tỉ|ty)'.$L.'(?:\s*\d{1,3}(?!\d|[.,]\d|\s*(?:m|pn|wc|tầng|lầu))(?:\s*(?:triệu|trieu|tr)'.$L.')?)?';
  $tr='(?:triệu|trieu|tr)'.$L.'(?:\s*\/\s*(?:tháng|th|m2|m²))?';
  $patterns=[
   '/(?:giá|gia)\s*(?:bán|ban|thuê|thue|chào|chao)?\s*[:\-]?\s*('.$num.'\s*'.$ty.'(?:\s*'.$num.'\s*'.$tr.')?|'.$num.'\s*'.$tr.')/iu',
   '/('.$num.'\s*'.$ty.'(?:\s*'.$num.'\s*'.$tr.')?)/iu',
   '/(?:thuê|thue)[^\d\n]{0,20}('.$num.'\s*'.$tr.')/iu',
   '/('.$num.'\s*'.$tr.')/iu',
  ];
  foreach($patterns as $re)if(preg_match($re,$text,$m))return trim($m[1]);
  return '';
 }
 /** "3 tỷ 2" → "3.2 tỷ", "1 tỷ 750" → "1 tỷ 750 triệu" (cách viết tắt phổ biến). */
 static function normalize_price($t){
  $t=trim((string)$t);
  // "1 tỷ 750" → "1 tỷ 750 triệu", "3 tỷ 2" → "3 tỷ 200 triệu" (rõ nghĩa, không nhầm "1.750 tỷ" là 1.750 tỷ)
  if(preg_match('/^(\d+)(?:[.,](\d+))?\s*(?:tỷ|tỉ|ty)\s*(\d{1,3})(\s*(?:triệu|trieu|tr))?\s*$/iu',$t,$m)&&empty($m[2])){$tr=empty($m[4])?(int)str_pad($m[3],3,'0'):(int)$m[3];return $m[1].' tỷ'.($tr?' '.$tr.' triệu':'');}
  return $t;
 }
 /** Tiêu đề từ dòng đầu: cắt ở dấu câu gần nhất trong ~100 ký tự, không cắt giữa giá. */
 static function auto_title($text){
  $first=trim((string)strtok(str_replace('[liên hệ '.self::public_phone().']','',(string)$text),"\n"));
  if(mb_strlen($first)<=100)return rtrim($first,' .,;');
  $cut=mb_substr($first,0,100);$best=0;
  foreach(['. ',', ',' - ','; '] as $sep){$pos=mb_strrpos($cut,$sep);if($pos!==false&&$pos>=40){$best=$pos;break;}}
  if(!$best){$best=mb_strrpos($cut,' ')?:100;}
  return rtrim(mb_substr($first,0,$best),' .,;');
 }
 static function guess_beds($text){return preg_match('/(\d{1,2})\s*(?:pn|phòng ngủ|phong ngu)\b/iu',$text,$m)?(int)$m[1]:0;}
 static function guess_baths($text){return preg_match('/(\d{1,2})\s*(?:wc|toilet|phòng tắm|vệ sinh|vs)\b/iu',$text,$m)?(int)$m[1]:0;}
 /** Đoán term theo tên xuất hiện trong văn bản (dài nhất trước để "nhà mặt phố" thắng "nhà"). */
 static function guess_term($text,$tax,$extra=[]){
  $terms=get_terms(['taxonomy'=>$tax,'hide_empty'=>false]);if(is_wp_error($terms))return 0;
  $hay=' '.remove_accents(mb_strtolower($text,'UTF-8')).' ';$best=0;$len=0;
  foreach($terms as $t){
   $names=array_merge([$t->name],$extra[$t->slug]??[]);
   foreach($names as $n){$n=remove_accents(mb_strtolower($n,'UTF-8'));if($n!==''&&preg_match('/\\b'.preg_quote($n,'/').'\\b/u',$hay)&&strlen($n)>$len){$best=(int)$t->term_id;$len=strlen($n);}}
  }
  return $best;
 }
 static function guess_location($text){
  $provinces=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>0]);if(is_wp_error($provinces))return [0,0];
  $hay=remove_accents(mb_strtolower($text,'UTF-8'));$pid=0;$plen=0;
  $alias=['ho-chi-minh'=>['hcm','tphcm','tp hcm','sai gon','saigon'],'ha-noi'=>['hn','ha noi']];
  foreach($provinces as $p){
   $short=trim(preg_replace('/^(thanh pho|tinh|tp\.?)\s+/u','',remove_accents(mb_strtolower($p->name,'UTF-8'))));
   foreach(array_merge([$short],$alias[$p->slug]??[]) as $n)if($n!==''&&preg_match('/\b'.preg_quote($n,'/').'\b/u',$hay)&&strlen($n)>$plen){$pid=(int)$p->term_id;$plen=strlen($n);}
  }
  if(!$pid)return [0,0];
  $wid=0;$wlen=0;$wards=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>$pid]);
  if(!is_wp_error($wards))foreach($wards as $w){
   $short=trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',remove_accents(mb_strtolower($w->name,'UTF-8'))));
   if(mb_strlen($short)>=3&&preg_match('/\b(?:p\.?|phuong|xa)?\s*'.preg_quote($short,'/').'\b/u',$hay)&&strlen($short)>$wlen){$wid=(int)$w->term_id;$wlen=strlen($short);}
  }
  return [$pid,$wid];
 }

 static function page(){
  if(!current_user_can(self::CAP))wp_die('Không được phép.',403);
  $notice=isset($_GET['ndvn_qi'])?sanitize_key(wp_unslash($_GET['ndvn_qi'])):'';
  echo '<div class="wrap"><h1>Nhập tin nhanh</h1>';
  self::notices();self::result_cards();
  echo '<p>Dán nội dung tin mà chủ nhà hoặc môi giới đã gửi cho bạn / đồng ý cho đăng. Hệ thống tự nhận diện giá, diện tích, phòng, nhu cầu, loại và khu vực; ô nào để trống sẽ được đoán từ nội dung. Tin được tạo ở trạng thái <strong>chờ duyệt</strong> để bạn kiểm tra và thêm ảnh của bạn.</p>';
  echo '<p><strong>SĐT công khai trên tin:</strong> '.esc_html(self::public_phone()).'. Tên, SĐT và link của người gửi tin chỉ lưu trong mục <em>Nguồn tin (nội bộ)</em>, không hiện ra ngoài; số điện thoại trong nội dung sẽ được thay bằng SĐT công khai.</p>';
  self::form('admin');
  echo '<hr><h2>Cài đặt</h2><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_quick_intake">';wp_nonce_field('ndvn_quick_intake','ndvn_qi_nonce');
  echo '<input type="hidden" name="ndvn_qi_settings" value="1"><p><label>SĐT công khai cho tin nhập nhanh <input name="ndvn_qi_public_phone" value="'.esc_attr(self::public_phone()).'" maxlength="15"></label> ';submit_button('Lưu','secondary','submit',false);echo '</p></form>';
  echo '</div>';
 }

 /** Thông báo sau khi gửi form. */
 static function notices(){
  $notice=isset($_GET['ndvn_qi'])?sanitize_key(wp_unslash($_GET['ndvn_qi'])):'';
  $n=count(array_filter(explode(',',(string)($_GET['posts']??''))));
  if($notice==='ok')echo '<div class="notice notice-success"><p>Đã phân tích và tạo '.(int)$n.' tin chờ duyệt. Kiểm tra kết quả bên dưới rồi bấm <strong>Đăng ngay</strong>.</p></div>';
  if($notice==='invalid')echo '<div class="notice notice-error"><p>Nội dung quá ngắn. Hãy dán nguyên văn bài đăng (ít nhất 15 ký tự).</p></div>';
  if($notice==='saved')echo '<div class="notice notice-success"><p>Đã lưu cài đặt.</p></div>';
  if($notice==='fblink')echo '<div class="notice notice-warning"><p>Facebook không cho đọc bài tự động từ link. Hãy mở bài trên Facebook, bấm <b>…</b> → <b>Sao chép văn bản</b> (hoặc chọn hết nội dung và sao chép), rồi dán vào đây. Có thể dán link bài ở dòng cuối để lưu làm nguồn.</p></div>';
 }
 /** Form nhập tin: chỉ một ô dán nội dung; mọi trường được phân tích tự động. $mode='admin' | 'app'. */
 static function form($mode='admin'){
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="ndvn-qi-form ndvn-qi-'.esc_attr($mode).'">';
  echo '<input type="hidden" name="action" value="ndvn_quick_intake"><input type="hidden" name="ndvn_qi_return" value="'.esc_attr($mode).'">';wp_nonce_field('ndvn_quick_intake','ndvn_qi_nonce');
  echo '<label class="ndvn-qi-label" for="ndvn_qi_text">Dán nội dung tin</label>';
  echo '<textarea id="ndvn_qi_text" name="ndvn_qi_text" rows="12" class="large-text" required placeholder="Dán nguyên văn bài đăng từ Zalo, Facebook, tin nhắn…&#10;&#10;VD: Bán nhà 1 trệt 1 lầu hẻm ô tô P. Tam Long, Vũng Tàu. DT 5x20m, 3PN 2WC, sổ hồng riêng. Giá 3 tỷ 2. LH anh Minh 0903 123 456"></textarea>';
  echo '<p class="description ndvn-qi-tip">Hệ thống tự nhận ra tiêu đề, nhu cầu, loại, tỉnh/phường (kể cả tên tỉnh cũ), giá, diện tích, kích thước, số phòng, pháp lý, tên và SĐT người đăng, link nguồn. Nhiều tin một lần: ngăn cách bằng một dòng <code>---</code>.</p>';
  echo '<details class="ndvn-qi-more"><summary>Ghi chú nội bộ (không bắt buộc)</summary><textarea name="ndvn_qi_src_note" rows="2" class="large-text" maxlength="1000" placeholder="VD: hoa hồng 1%, nhóm Zalo Nhà đất Bà Rịa"></textarea></details>';
  if(class_exists('NDVN_Broker_Assist'))echo NDVN_Broker_Assist::intake_select();
  echo $mode==='app'?'<p class="ndvn-qi-submit"><button type="submit" class="ndvn-app-primary">Phân tích &amp; tạo tin</button></p>':get_submit_button('Phân tích & tạo tin');
  echo '</form>';
 }

 static function back($args){
  $app=isset($_POST['ndvn_qi_return'])&&$_POST['ndvn_qi_return']==='app'&&class_exists('NhaDep_AI_Operations');
  $base=$app?NhaDep_AI_Operations::page_url('intake'):admin_url('edit.php?post_type=nd_property&page=ndvn-quick-intake');
  wp_safe_redirect(add_query_arg($args,$base));exit;
 }
 /** Nhân sự có quyền kiểm duyệt tin cũng được nhập tin nhanh. */
 static function can_use(){return current_user_can(self::CAP)||current_user_can('nd_review_listings')||current_user_can('manage_options');}
 static function can_publish(){return current_user_can('manage_options')||(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::can('nd_review_listings'));}

 static function handle(){
  if(!self::can_use()||empty($_POST['ndvn_qi_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ndvn_qi_nonce'])),'ndvn_quick_intake'))wp_die('Yêu cầu không hợp lệ',403);
  if(!empty($_POST['ndvn_qi_settings'])&&current_user_can('manage_options')){
   $ph=preg_replace('/[^0-9+]/','',sanitize_text_field(wp_unslash($_POST['ndvn_qi_public_phone']??'')));
   if(strlen($ph)>=9)update_option(self::OPT_PHONE,$ph,false);
   self::back(['ndvn_qi'=>'saved']);
  }
  $all=isset($_POST['ndvn_qi_text'])?sanitize_textarea_field(wp_unslash($_POST['ndvn_qi_text'])):'';
  $note=sanitize_textarea_field(wp_unslash($_POST['ndvn_qi_src_note']??''));
  $parts=array_values(array_filter(array_map('trim',preg_split('/^\s*(?:-{3,}|={3,}|_{3,})\s*$/mu',$all)),function($p){return mb_strlen($p)>=15;}));
  if(!$parts)self::back(['ndvn_qi'=>'invalid']);
  $created=[];$dups=[];
  $for_raw=sanitize_key(wp_unslash($_POST['ndvn_qi_for']??''));$kg=strpos($for_raw,'kg-')===0?substr($for_raw,3):'';$for=$kg?0:absint($for_raw);
  // Cách 1: a bare Facebook link cannot be read automatically (Facebook forbids it) – ask for the post text.
  if(preg_match('~^\s*https?://\S*(?:facebook\.com|fb\.com|fb\.watch)\S*\s*$~i',$all))self::back(['ndvn_qi'=>'fblink']);
  foreach(array_slice($parts,0,20) as $raw){$res=self::create_from_text($raw,$note);if($res['dup'])$dups[]=$res['id'];else{$created[]=$res['id'];if($for&&class_exists('NDVN_Broker_Assist'))NDVN_Broker_Assist::assign($res['id'],$for);if($kg&&class_exists('NDVN_Consign'))NDVN_Consign::mark($res['id'],$kg);}}
  self::back(['ndvn_qi'=>$created?'ok':'dup','posts'=>implode(',',$created),'dups'=>implode(',',$dups)]);
 }

 /** Tạo một tin chờ duyệt từ văn bản tự do. Trả về ['id'=>,'dup'=>bool]. */
 static function create_from_text($raw,$note=''){
  $a=NDVN_Intake_Analyzer::analyze($raw);
  $fingerprint=md5($a['src_phone'].'|'.mb_substr(NDVN_Intake_Analyzer::norm($raw),0,80));
  $q=['post_type'=>'nd_property','post_status'=>'any','fields'=>'ids','posts_per_page'=>1,'meta_query'=>['relation'=>'OR',['key'=>'_nd_source_fingerprint','value'=>$fingerprint]]];
  if($a['src_url'])$q['meta_query'][]=['key'=>'_nd_source_url','value'=>$a['src_url']];
  $dup=get_posts($q);if($dup)return ['id'=>(int)$dup[0],'dup'=>true];
  $id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'pending','post_title'=>$a['title'],'post_content'=>wpautop(esc_html(preg_replace('/\[liên hệ\s*([^\]]*)\]/u','$1',($a['seo_desc']??'')?:$a['public']))),'post_author'=>get_current_user_id()],true);
  if(is_wp_error($id))return ['id'=>0,'dup'=>false];
  if($a['transaction'])wp_set_object_terms($id,[(int)$a['transaction']],'nd_transaction');
  if($a['type'])wp_set_object_terms($id,[(int)$a['type']],'nd_type');
  if($a['province']){$_POST['nd_location']=$a['province'];$_POST['nd_ward_term']=$a['ward'];NhaDep_AI_Core::save_location($id);}
  foreach(['area','width','length','frontage','road_width','bedrooms','bathrooms','legal'] as $k)if(!empty($a[$k]))update_post_meta($id,'_nd_'.$k,$a[$k]);
  if(!empty($a['residential_area']))update_post_meta($id,'_nd_residential_area',$a['residential_area']);
  if(!empty($a['agri_land']))update_post_meta($id,'_nd_agri_land','1');
  if(!empty($a['land_note']))update_post_meta($id,'_nd_land_note',$a['land_note']);
  if(!empty($a['floors']))update_post_meta($id,'_nd_floors',$a['floors']);
  if(!empty($a['house_state']))update_post_meta($id,'_nd_house_state',$a['house_state']);
  if(!empty($a['address']))update_post_meta($id,'_nd_address',$a['address']);
  if(!empty($a['address_old']))update_post_meta($id,'_nd_address_old',$a['address_old']);
  if(!empty($a['old_key']))update_post_meta($id,'_nd_old_ward_key',$a['old_key']);
  if($a['so_to']!=='')update_post_meta($id,'_nd_so_to',$a['so_to']);
  if($a['so_thua']!=='')update_post_meta($id,'_nd_so_thua',$a['so_thua']);
  if($a['lat']!==null){update_post_meta($id,'_nd_lat',round($a['lat'],6));update_post_meta($id,'_nd_lng',round($a['lng'],6));update_post_meta($id,'_nd_geo_source',$a['geo_source']);}
  if($a['price']>0){update_post_meta($id,'_nd_price',$a['price']);if($a['per_m2'])update_post_meta($id,'_nd_price_display','per_m2');}
  update_post_meta($id,'_nd_phone',self::public_phone());
  update_post_meta($id,'_nd_private_owner_name',mb_substr($a['src_name'],0,120));
  update_post_meta($id,'_nd_private_owner_phone',mb_substr($a['src_phone'],0,22));
  $n=trim($note.(count($a['phones'])>1?"\nSĐT khác trong tin: ".implode(', ',array_slice($a['phones'],1)):''));
  if($n!=='')update_post_meta($id,'_nd_private_owner_note',mb_substr($n,0,1000));
  if($a['src_url'])update_post_meta($id,'_nd_source_url',esc_url_raw($a['src_url']));
  update_post_meta($id,'_nd_source_fingerprint',$fingerprint);
  update_post_meta($id,'_nd_source_raw',$raw);
  update_post_meta($id,'_nd_intake_by',get_current_user_id());
  update_post_meta($id,'_nd_intake_missing',$a['missing']);
  update_post_meta($id,'_nd_intake_doubts',array_map(function($d){return $d['field'].': '.$d['msg'].(!empty($d['options'])?' ('.implode(' / ',wp_list_pluck($d['options'],'label')).')':'');},(array)($a['doubts']??[])));
  return ['id'=>(int)$id,'dup'=>false];
 }

 /** Thẻ kết quả: hệ thống đã nhận ra gì, còn thiếu gì, nút Đăng ngay / Sửa. */
 static function result_cards(){
  if(empty($_GET['ndvn_qi']))return;
  $flag=sanitize_key(wp_unslash($_GET['ndvn_qi']));
  if($flag==='published')echo '<div class="notice notice-success"><p>Đã đăng tin #'.absint($_GET['post']??0).' lên website. <a href="'.esc_url(get_permalink(absint($_GET['post']??0))).'" target="_blank">Xem tin →</a></p></div>';
  $ids=array_filter(array_map('absint',explode(',',(string)($_GET['posts']??($_GET['post']??'')))));
  $dups=array_filter(array_map('absint',explode(',',(string)($_GET['dups']??''))));
  foreach($dups as $d)echo '<div class="notice notice-warning"><p>Tin này đã nhập trước đó (#'.(int)$d.' – '.esc_html(get_the_title($d)).'). Không tạo trùng. <a href="'.esc_url(get_edit_post_link($d)).'">Mở tin cũ</a></p></div>';
  if($flag==='published')return;
  if($ids){$js=dirname(__DIR__).'/assets/qi-pin.js';echo '<script>window.ndvnQiPin={ajax:'.wp_json_encode(admin_url('admin-ajax.php')).',bq:'.wp_json_encode(wp_create_nonce('ndvn_broker_quick')).'};</script><script src="'.esc_url(plugins_url('assets/qi-pin.js',dirname(__DIR__).'/nhadep-ai-core.php').'?v='.(is_readable($js)?filemtime($js):1)).'" defer></script>';}
  foreach($ids as $id){
   if(get_post_type($id)!=='nd_property')continue;
   $g=function($k)use($id){return get_post_meta($id,$k,true);};
   $terms=function($tax)use($id){$t=get_the_terms($id,$tax);return ($t&&!is_wp_error($t))?implode(', ',wp_list_pluck($t,'name')):'';};
   $loc=function_exists('nd_location_label')?nd_location_label($id,''):$terms('nd_location');
   $f=function($v){return rtrim(rtrim(number_format((float)$v,2,',','.'),'0'),',');};$size=($g('_nd_width')&&$g('_nd_length'))?$f($g('_nd_width')).' × '.$f($g('_nd_length')).' m':'';
   $rows=['Nhu cầu'=>$terms('nd_transaction'),'Loại'=>$terms('nd_type'),'Khu vực'=>$loc,'Giá'=>(float)$g('_nd_price')>0&&function_exists('nd_price')?nd_price($id):'','Diện tích'=>(float)$g('_nd_area')>0?$f($g('_nd_area')).' m²':'','Kích thước'=>$size,'Mặt tiền / đường'=>trim(($g('_nd_frontage')?'MT '.$g('_nd_frontage').' m':'').($g('_nd_road_width')?' · đường '.$g('_nd_road_width').' m':''),' ·'),'Phòng'=>trim(($g('_nd_bedrooms')?$g('_nd_bedrooms').' PN':'').($g('_nd_bathrooms')?' · '.$g('_nd_bathrooms').' WC':''),' ·'),'Địa chỉ'=>(string)$g('_nd_address'),'Địa chỉ cũ (trước 7/2025)'=>(string)$g('_nd_address_old'),'Thổ cư'=>(string)$g('_nd_land_note')?:((float)$g('_nd_residential_area')>0?$f($g('_nd_residential_area')).' m² thổ cư':($g('_nd_agri_land')?'Đất nông nghiệp':'')),'Nhà trên đất'=>trim(((float)$g('_nd_floors')>0?$f($g('_nd_floors')).' tầng':'').(class_exists('NDVN_Valuation')&&$g('_nd_house_state')?' · '.(NDVN_Valuation::STATES[$g('_nd_house_state')]??''):''),' ·'),'Pháp lý'=>(string)$g('_nd_legal'),'Tờ / thửa (nội bộ)'=>trim(($g('_nd_so_to')!==''?'Tờ '.$g('_nd_so_to'):'').($g('_nd_so_thua')!==''?' · Thửa '.$g('_nd_so_thua'):''),' ·'),'Vị trí bản đồ'=>$g('_nd_lat')!==''?(($g('_nd_geo_source')?:'Đã ghim').' ('.round((float)$g('_nd_lat'),5).', '.round((float)$g('_nd_lng'),5).')'):'','Người đăng (nội bộ)'=>trim($g('_nd_private_owner_name').' '.$g('_nd_private_owner_phone')),'Link nguồn'=>(string)$g('_nd_source_url'),'SĐT hiển thị'=>(string)$g('_nd_phone')];
   $must=['Nhu cầu','Loại','Khu vực','Giá','Diện tích','Người đăng (nội bộ)','Vị trí bản đồ'];$tyt=get_the_terms($id,'nd_type');if($tyt&&!is_wp_error($tyt)&&strpos($tyt[0]->slug,'dat')===0)$must[]='Thổ cư';
   echo '<div class="ndvn-qi-result"><div class="ndvn-qi-result-head"><span class="ndvn-chip ndvn-chip-pending">Chờ duyệt #'.(int)$id.'</span><h3>'.esc_html(get_the_title($id)).'</h3></div><dl>';
   foreach($rows as $label=>$val){if($val===''&&!in_array($label,$must,true))continue;echo '<div class="'.($val===''?'is-missing':'').'"><dt>'.esc_html($label).'</dt><dd>'.($val===''?($label==='Vị trí bản đồ'?'⚠ Chưa có – chạm bản đồ bên dưới để ghim':'⚠ Chưa nhận ra – bổ sung khi sửa'):esc_html($val)).'</dd></div>';}
   echo '</dl>';
   $dbt=(array)get_post_meta($id,'_nd_intake_doubts',true);$dbt=array_filter($dbt);if($dbt){echo '<div class="ndvn-qi-doubts" style="background:#fff7e8;border:1px solid #f3cf8b;border-radius:12px;padding:10px 14px;margin:10px 0;color:#6b4508"><b>⚠ Cần kiểm tra lại</b><ul style="margin:6px 0 0 18px;list-style:disc">';foreach($dbt as $x)echo '<li>'.esc_html($x).'</li>';echo '</ul></div>';}
   $terms_loc=get_the_terms($id,'nd_location');$prov=0;$ward=0;if($terms_loc&&!is_wp_error($terms_loc))foreach($terms_loc as $tl){if((int)$tl->parent)$ward=(int)$tl->term_id;else $prov=(int)$tl->term_id;}
   $has=$g('_nd_lat')!=='';
   $near=$has?null:self::area_center($ward?:$prov,$id);
   echo '<div class="ndvn-qi-pin" data-id="'.(int)$id.'" data-lat="'.esc_attr($g('_nd_lat')).'" data-lng="'.esc_attr($g('_nd_lng')).'" data-province="'.$prov.'" data-ward="'.$ward.'"'.($near?' data-near-lat="'.esc_attr($near[0]).'" data-near-lng="'.esc_attr($near[1]).'" data-near-zoom="'.($ward&&$near[2]==='ward'?16:12).'"':'').' data-nonce="'.esc_attr(wp_create_nonce('ndvn_qi_pin_'.$id)).'" data-gnonce="'.esc_attr(wp_create_nonce('ndvn_property_geocode')).'"><button type="button" class="ndvn-act ndvn-qi-pin-open">'.($has?'Xem / chỉnh vị trí trên bản đồ':'📍 Ghim vị trí miếng đất').'</button></div>';
   $gal=array_values(array_filter(array_map('absint',(array)get_post_meta($id,'_nd_gallery',true))));
   echo '<div class="ndvn-qi-photos" data-id="'.(int)$id.'" data-nonce="'.esc_attr(wp_create_nonce('ndvn_qi_pin_'.$id)).'"><div class="ndvn-qi-thumbs">';
   foreach(array_slice($gal,0,20) as $aid){$u=wp_get_attachment_image_url($aid,'thumbnail');if($u)echo '<img src="'.esc_url($u).'" alt="" width="56" height="56" loading="lazy">';}
   echo '</div><label class="ndvn-act ndvn-qi-upload">📷 Tải ảnh lên (chọn nhiều)<input type="file" accept="image/*" multiple class="ndvn-qi-file"></label><small class="ndvn-qi-photomsg" aria-live="polite">'.($gal?count($gal).' ảnh':'Chưa có ảnh').'</small></div>';
   echo '<div class="ndvn-qi-actions">';
   if(self::can_publish()){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_qi_publish"><input type="hidden" name="id" value="'.(int)$id.'"><input type="hidden" name="ndvn_qi_return" value="'.(is_admin()?'admin':'app').'">'.wp_nonce_field('ndvn_qi_publish_'.$id,'_wpnonce',true,false).'<button type="submit" class="ndvn-app-primary button button-primary">Đăng ngay</button></form>';}
   echo '<a class="ndvn-act button" href="'.esc_url(get_edit_post_link($id)).'">Sửa / thêm ảnh</a><a class="ndvn-act button" href="'.esc_url(get_preview_post_link($id)).'" target="_blank">Xem trước</a></div></div>';
  }
 }
 /** Tâm khu vực từ các tin đã ghim trong cùng phường (hoặc tỉnh) – không cần dịch vụ ngoài. */
 static function area_center($term_id,$exclude=0){
  if(!$term_id)return null;$t=get_term($term_id,'nd_location');if(!$t||is_wp_error($t))return null;
  foreach([[$t->term_id,(int)$t->parent?'ward':'province'],[(int)$t->parent,'province']] as $try){
   if(!$try[0])continue;
   $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>30,'fields'=>'ids','post__not_in'=>[$exclude],'tax_query'=>[['taxonomy'=>'nd_location','terms'=>[$try[0]],'include_children'=>true]],'meta_query'=>[['key'=>'_nd_lat','compare'=>'EXISTS']]]);
   $pts=[];foreach($ids as $i){$la=(float)get_post_meta($i,'_nd_lat',true);$ln=(float)get_post_meta($i,'_nd_lng',true);if(NDVN_Intake_Analyzer::in_vn($la,$ln))$pts[]=[$la,$ln];}
   if($pts){sort($pts);$m=$pts[intdiv(count($pts),2)];return [round($m[0],6),round($m[1],6),$try[1]];}
  }
  return null;
 }
 static function set_coords(){
  $id=absint($_POST['id']??0);
  if(!$id||get_post_type($id)!=='nd_property'||!self::can_use()||!check_ajax_referer('ndvn_qi_pin_'.$id,'nonce',false))wp_send_json_error('forbidden',403);
  $lat=(float)($_POST['lat']??0);$lng=(float)($_POST['lng']??0);
  if(!NDVN_Intake_Analyzer::in_vn($lat,$lng))wp_send_json_error('bounds',400);
  update_post_meta($id,'_nd_lat',round($lat,6));update_post_meta($id,'_nd_lng',round($lng,6));update_post_meta($id,'_nd_geo_source','Ghim thủ công');
  wp_send_json_success(['lat'=>round($lat,6),'lng'=>round($lng,6)]);
 }
 static function publish(){
  $id=absint($_POST['id']??0);
  if(!$id||get_post_type($id)!=='nd_property'||!self::can_publish())wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_qi_publish_'.$id);
  wp_update_post(['ID'=>$id,'post_status'=>'publish']);
  self::back(['ndvn_qi'=>'published','post'=>$id]);
 }

 /** Hộp "Nguồn tin (nội bộ)" trong màn hình sửa tin. */
 static function box(){if(current_user_can(self::CAP))add_meta_box('ndvn_source','Nguồn tin (nội bộ – không công khai)',[__CLASS__,'render_box'],'nd_property','side','high');}
 static function render_box($post){
  wp_nonce_field('ndvn_source_box','ndvn_source_nonce');
  $g=function($k)use($post){return (string)get_post_meta($post->ID,$k,true);};
  $phone=$g('_nd_private_owner_phone');
  echo '<p><label>Tên người gửi<br><input class="widefat" name="ndvn_src_name" value="'.esc_attr($g('_nd_private_owner_name')).'"></label></p>';
  echo '<p><label>SĐT người gửi'.($phone?' · <a href="tel:'.esc_attr($phone).'">Gọi</a> · <a target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($phone).'">Zalo</a>':'').'<br><input class="widefat" name="ndvn_src_phone" value="'.esc_attr($phone).'"></label></p>';
  $url=$g('_nd_source_url');
  echo '<p><label>Link nguồn'.($url?' · <a target="_blank" rel="noopener noreferrer" href="'.esc_url($url).'">Mở</a>':'').'<br><input class="widefat" type="url" name="ndvn_src_url" value="'.esc_attr($url).'"></label></p>';
  echo '<p><label>Ghi chú<br><textarea class="widefat" rows="3" name="ndvn_src_note">'.esc_textarea($g('_nd_private_owner_note')).'</textarea></label></p>';
  if($g('_nd_so_to')!==''||$g('_nd_so_thua')!=='')echo '<p><strong>Tờ / thửa:</strong> '.esc_html(trim('Tờ '.$g('_nd_so_to').' · Thửa '.$g('_nd_so_thua'))).'</p>';
  $raw=$g('_nd_source_raw');if($raw)echo '<details><summary>Nội dung gốc</summary><pre style="white-space:pre-wrap;font-size:12px">'.esc_html($raw).'</pre></details>';
 }
 static function save_box($id,$post){
  if(empty($_POST['ndvn_source_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ndvn_source_nonce'])),'ndvn_source_box')||!current_user_can(self::CAP)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  update_post_meta($id,'_nd_private_owner_name',mb_substr(sanitize_text_field(wp_unslash($_POST['ndvn_src_name']??'')),0,120));
  update_post_meta($id,'_nd_private_owner_phone',mb_substr(preg_replace('/[^0-9+]/','',sanitize_text_field(wp_unslash($_POST['ndvn_src_phone']??''))),0,22));
  update_post_meta($id,'_nd_private_owner_note',mb_substr(sanitize_textarea_field(wp_unslash($_POST['ndvn_src_note']??'')),0,1000));
  $u=esc_url_raw(wp_unslash($_POST['ndvn_src_url']??''));if($u)update_post_meta($id,'_nd_source_url',$u);else delete_post_meta($id,'_nd_source_url');
 }
 static function columns($cols){if(current_user_can(self::CAP))$cols['ndvn_source']='Nguồn (nội bộ)';return $cols;}
 static function column($col,$id){
  if($col!=='ndvn_source'||!current_user_can(self::CAP))return;
  $n=(string)get_post_meta($id,'_nd_private_owner_name',true);$p=(string)get_post_meta($id,'_nd_private_owner_phone',true);
  echo esc_html(trim($n.' '.$p))?:'—';
 }
 /** Ô tìm kiếm trong wp-admin → Bất động sản: gõ SĐT nguồn để ra tin. */
 static function admin_search($q){
  if(!is_admin()||!$q->is_main_query()||$q->get('post_type')!=='nd_property'||!current_user_can(self::CAP))return;
  $s=(string)$q->get('s');$d=preg_replace('/\D/','',$s);
  if(strlen($d)>=8&&strlen($d)===strlen(preg_replace('/[\s.\-+]/','',$s))){
   $q->set('s','');$q->set('meta_query',[['key'=>'_nd_private_owner_phone','value'=>$d,'compare'=>'LIKE']]);
  }
 }
}
NhaDep_AI_Quick_Intake::boot();
