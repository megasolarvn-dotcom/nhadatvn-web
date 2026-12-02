<?php
/**
 * NHADATVN – kiểm duyệt tin tự động.
 * Mỗi khi một tin của khách chuyển sang "Chờ duyệt" (đăng mới, sửa tin, đăng nhanh…), sau khi lưu xong ảnh/giá/vị trí:
 *  - Đạt hết tiêu chí  → công khai ngay, báo "Tin đã được duyệt tự động".
 *  - Thiếu / sai thông tin, lời lẽ thô tục, xúc phạm → trả về "Cần chỉnh sửa" kèm danh sách việc cần sửa.
 *  - Dấu hiệu cần người xem (giá bất thường, nội dung không liên quan BĐS, link rút gọn, nghi trùng) → giữ "Chờ duyệt" cho quản trị.
 * Tắt/bật và chính sách link ở Trung tâm điều hành → Duyệt tin.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Auto_Review{
 const OPT='ndvn_auto_review';
 private static $queue=[];private static $done=[];
 static function boot(){
  add_action('transition_post_status',[__CLASS__,'on_status'],20,3);
  add_filter('wp_redirect',[__CLASS__,'on_redirect'],5,2);
  add_action('shutdown',[__CLASS__,'run_queue'],1);
  add_action('admin_post_ndvn_ar_settings',[__CLASS__,'save_settings']);
 }
 static function opt(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];return array_merge(['on'=>1,'links'=>'allow'],$o);}
 static function on_status($new,$old,$post){
  if($new!=='pending'||$post->post_type!=='nd_property'||!self::opt()['on'])return;
  if(user_can((int)$post->post_author,'edit_others_posts'))return; // tin của nhân viên/quản trị: không tự xử lý
  if(is_admin()&&!wp_doing_ajax()&&current_user_can('edit_others_posts'))return; // quản trị đang sửa trong wp-admin
  self::$queue[(int)$post->ID]=1;
 }
 static function on_redirect($loc,$status){
  if(!self::$queue)return $loc;
  $res=self::run_queue();
  if($res&&(strpos((string)$loc,'/tin-cua-toi/')!==false||strpos((string)$loc,'nd_edit=')!==false||strpos((string)$loc,'/sua-tin/')!==false)){
   $last=end($res);$id=key($res);
   $loc=remove_query_arg(['nd_notice'],$loc);
   $loc=add_query_arg(['nd_auto'=>$last,'nd_auto_id'=>$id]+($last==='ok'?['nd_notice'=>'published']:[]),$loc);
  }
  return $loc;
 }
 static function run_queue(){
  $out=[];foreach(array_keys(self::$queue) as $id){unset(self::$queue[$id]);if(isset(self::$done[$id]))continue;self::$done[$id]=1;
   if(get_post_status($id)!=='pending')continue;clean_post_cache($id);$out[$id]=self::apply($id);}
  return $out;
 }

 /* ------------------------------------------------ Kiểm tra ------------------------------------------------ */
 private static function low($s){return mb_strtolower(html_entity_decode(wp_strip_all_tags((string)$s),ENT_QUOTES,'UTF-8'));}
 private static function plain($s){return remove_accents(str_replace(['đ','Đ'],['d','D'],self::low($s)));}
 /** Từ thô tục / xúc phạm. Có dấu: so khớp nguyên từ có dấu (tránh “lớn”≠“lồn”). Không dấu: chỉ các viết tắt không trùng từ thường. */
 static function bad_words($text){
  $t=' '.preg_replace('/[^\p{L}\p{N}]+/u',' ',self::low($text)).' ';$p=' '.preg_replace('/[^a-z0-9]+/',' ',self::plain($text)).' ';$hit=[];
  foreach(['đụ','địt','đéo','cặc','lồn','buồi','đĩ','điếm','đụ má','đù má','đm','đmm','đcm','con mẹ mày','mẹ mày','bố mày','thằng ngu','con ngu','đồ ngu','ngu như bò','ngu như chó','óc chó','đồ chó','chó chết','súc vật','khốn nạn','mất dạy','vô học','mặt lồn','cút mẹ','đồ điên','lũ lừa đảo','bọn lừa đảo'] as $w)if(mb_strpos($t,' '.$w.' ')!==false)$hit[]=$w;
  foreach(['dcm','dmm','dkm','vcl','vkl','vcc','clm','clmm','cmm','djt','dit me','dit con','du ma','du me','fuck','fucking','shit','bitch','motherfucker','cock','pussy'] as $w)if(strpos($p,' '.$w.' ')!==false)$hit[]=$w;
  return array_values(array_unique($hit));
 }
 static function off_topic($text){
  $p=' '.preg_replace('/[^\p{L}\p{N}]+/u',' ',self::low($text)).' ';$hit=[];
  foreach(['cờ bạc','cá độ','lô đề','đánh đề','casino','tài xỉu','nổ hũ','bắn cá ăn tiền','xóc đĩa','ma túy','ma tuý','thuốc lắc','cần sa','vay nóng','tín dụng đen','cho vay lãi','gái gọi','gái bao','sugar baby','massage kích dục','dịch vụ tình','mua bán tạng','làm giàu nhanh','forex','tiền ảo x2','hoa hồng mỗi ngày'] as $w)if(mb_strpos($p,' '.$w.' ')!==false)$hit[]=$w;
  return $hit;
 }
 static function links($text){
  preg_match_all('~(?:https?://|www\.)[^\s<>"\']+|\b[a-z0-9-]+\.(?:com|vn|net|org|info|xyz|top|club|online|site|me|ly|gl|io)(?:/[^\s<>"\']*)?~i',(string)$text,$m);
  $all=array_values(array_unique($m[0]??[]));$short=[];
  foreach($all as $u){$h=strtolower(preg_replace('~^(?:https?://)?(?:www\.)?([^/]+).*$~i','$1',$u));if(preg_match('/^(bit\.ly|tinyurl\.com|cutt\.ly|t\.ly|rebrand\.ly|is\.gd|shorturl\.at|rb\.gy|s\.id|tiny\.cc|ow\.ly|goo\.gl|t\.co|v\.gd|shorten\.asia)$/',$h))$short[]=$u;}
  return ['all'=>$all,'short'=>$short];
 }
 private static function norm_title($s){return trim(preg_replace('/\s+/',' ',preg_replace('/[^a-z0-9]+/',' ',self::plain($s))));}
 /** @return array{fix:string[],review:string[],tips:string[]} */
 /** Guess the ward from title, address, then description. Returns WP_Term or null when unsure. */
 static function infer_ward($id){
  if(!function_exists('nd24_location_index')||!function_exists('nd24_fold'))return null;
  $prov=0;$lt=get_the_terms($id,'nd_location');if($lt&&!is_wp_error($lt))foreach($lt as $t)if(!$t->parent)$prov=(int)$t->term_id;
  $idx=nd24_location_index();$names=array_keys($idx);usort($names,function($a,$b){return strlen($b)-strlen($a);});
  $src=[get_the_title($id),(string)get_post_meta($id,'_nd_address',true),wp_strip_all_tags((string)get_post_field('post_content',$id))];
  foreach($src as $text){$h=' '.preg_replace('/\s+/',' ',nd24_fold($text)).' ';if(trim($h)==='')continue;$hits=[];
   foreach($names as $n){if(!preg_match_all('/\b'.preg_quote($n,'/').'\b/',$h,$m,PREG_OFFSET_CAPTURE))continue;
    foreach($m[0] as $mm){$pos=$mm[1];$before=substr($h,max(0,$pos-28),min(28,$pos));
     if(preg_match('/\b(?:gan|cach|canh|giap|sat|doi dien|ke ben|ve|toi|den|qua|huong)\b[^.,;]*$/',$before))continue; // "gần trung tâm TP Bà Rịa"
     foreach($idx[$n] as $tid){$t=get_term($tid,'nd_location');if(!$t||is_wp_error($t)||!$t->parent)continue;if($prov&&(int)$t->parent!==$prov)continue;$hits[$tid]=min($hits[$tid]??PHP_INT_MAX,$pos);}}}
   if(!$hits)continue;asort($hits);$first=array_keys($hits);$best=$first[0];
   // Unsure if two different wards start at the same place (same name in two provinces).
   if(count($first)>1&&$hits[$first[1]]===$hits[$best])return null;
   return get_term($best,'nd_location');
  }
  return null;
 }
 static function check($id){
  $p=get_post($id);$fix=[];$review=[];$tips=[];
  $title=html_entity_decode((string)$p->post_title,ENT_QUOTES,'UTF-8');$desc=trim(preg_replace('/\s+/u',' ',html_entity_decode(wp_strip_all_tags((string)$p->post_content),ENT_QUOTES,'UTF-8')));
  $tx=get_the_terms($id,'nd_transaction');$tx=($tx&&!is_wp_error($tx))?$tx[0]->slug:'';$demand=in_array($tx,['can-mua','can-thue'],true);$rent=in_array($tx,['cho-thue','can-thue'],true);
  $type=get_the_terms($id,'nd_type');$type=($type&&!is_wp_error($type))?$type[0]->slug:'';
  // 1. Lời lẽ
  $bad=self::bad_words($title.' '.$desc);
  if($bad)$fix[]='Nội dung có từ ngữ thô tục hoặc xúc phạm ('.implode(', ',array_slice($bad,0,3)).'). Vui lòng viết lại lịch sự.';
  $ot=self::off_topic($title.' '.$desc);
  if($ot)$review[]='Nội dung có cụm từ không liên quan bất động sản ('.implode(', ',array_slice($ot,0,3)).').';
  // 2. Tiêu đề
  $tl=mb_strlen($title);
  if($tl<15)$fix[]='Tiêu đề quá ngắn – nên có loại nhà đất, diện tích, khu vực (ít nhất 15 ký tự).';
  elseif($tl>150)$fix[]='Tiêu đề quá dài (tối đa 150 ký tự) – đưa chi tiết xuống phần mô tả.';
  $letters=preg_replace('/[^\p{L}]/u','',$title);$up=preg_replace('/[^\p{Lu}]/u','',$title);
  if(mb_strlen($letters)>=12&&mb_strlen($up)/max(1,mb_strlen($letters))>0.7)$fix[]='Tiêu đề viết hoa toàn bộ – hãy viết hoa chữ đầu câu.';
  if(preg_match('/([!?.*~#$])\1{2,}/u',$title)||preg_match_all('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u',$title)>3)$fix[]='Tiêu đề có quá nhiều ký tự đặc biệt / biểu tượng (!!!, ***…).';
  if(preg_match('/(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){8,9}/',$title))$fix[]='Bỏ số điện thoại khỏi tiêu đề – số liên hệ đã hiện ở nút Gọi/Zalo.';
  // 3. Mô tả
  if(mb_strlen($desc)<80)$fix[]='Mô tả quá ngắn (ít nhất 80 ký tự): nêu vị trí, pháp lý, hiện trạng, tiện ích xung quanh.';
  if($desc!==''&&self::norm_title($desc)===self::norm_title($title))$fix[]='Mô tả đang trùng tiêu đề – hãy mô tả chi tiết hơn.';
  // 4. Nhu cầu ↔ tiêu đề
  $pt=' '.self::plain($title).' ';
  if($tx==='ban'&&preg_match('/ cho thue /',$pt)&&!preg_match('/ ban /',$pt))$fix[]='Tiêu đề ghi “cho thuê” nhưng nhu cầu đang chọn là “Bán”.';
  if($tx==='cho-thue'&&preg_match('/ (can )?ban (gap )?(nha|dat|can|lo|biet|phong)/',$pt)&&strpos($pt,' thue ')===false)$fix[]='Tiêu đề ghi “bán” nhưng nhu cầu đang chọn là “Cho thuê”.';
  // 5. Giá & diện tích
  $price=(float)get_post_meta($id,'_nd_price',true);$area=(float)get_post_meta($id,'_nd_area',true);$neg=get_post_meta($id,'_nd_price_display',true)==='negotiable';
  if($area<=0)$fix[]='Chưa nhập diện tích.';elseif($area<5)$fix[]='Diện tích '.$area.' m² quá nhỏ – kiểm tra lại đơn vị (m²).';elseif($area>2000000)$review[]='Diện tích rất lớn ('.number_format($area,0,',','.').' m²) – cần kiểm tra.';
  if(!$demand&&!$neg){
   if($price<=0)$fix[]='Chưa nhập giá (hoặc chọn “Giá thỏa thuận”).';
   elseif(!$rent&&$price<50000000)$fix[]='Giá bán '.number_format($price,0,',','.').'đ có vẻ thiếu đơn vị (VD: nhập “3,2 tỷ” hoặc “850 triệu”).';
   elseif($rent&&$price<300000)$fix[]='Giá thuê '.number_format($price,0,',','.').'đ/tháng có vẻ thiếu đơn vị (VD: “3,5 triệu”).';
   elseif($rent&&$price>3000000000)$review[]='Giá thuê trên 3 tỷ/tháng – cần kiểm tra đơn vị.';
   elseif(!$rent&&$area>0){$ppm=$price/$area;
    if($ppm>2000000000)$review[]='Giá trên m² rất cao ('.number_format($ppm/1e6,0,',','.').' triệu/m²) – kiểm tra giá hoặc diện tích.';
    elseif($ppm<20000&&!in_array($type,['dat-nong-nghiep','trang-trai'],true))$review[]='Giá trên m² rất thấp ('.number_format($ppm,0,',','.').'đ/m²) – kiểm tra giá hoặc diện tích.';}
  }
  // 6. Vị trí
  $loc=get_the_terms($id,'nd_location');$hasProv=false;$hasWard=false;if($loc&&!is_wp_error($loc))foreach($loc as $t){if($t->parent)$hasWard=true;else $hasProv=true;}
  if(!$hasWard&&($w=self::infer_ward($id))){wp_set_object_terms($id,array_values(array_unique(array_merge(wp_get_object_terms($id,'nd_location',['fields'=>'ids'])?:[],[(int)$w->term_id,(int)$w->parent]))),'nd_location');$hasWard=true;$hasProv=true;
   $tips[]='Hệ thống đã tự chọn “'.$w->name.'” theo nội dung tin – kiểm tra lại nếu chưa đúng.';update_post_meta($id,'_nd_ward_auto',(int)$w->term_id);}
  if(!$hasProv)$fix[]='Chưa chọn tỉnh/thành phố.';elseif(!$hasWard)$fix[]='Chưa chọn phường/xã – khách tìm theo phường sẽ không thấy tin.';
  // 7. Ảnh
  $imgs=array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[])))));
  if(!$demand){if(!$imgs)$fix[]='Chưa có ảnh – thêm ít nhất 1 ảnh thực tế của bất động sản.';elseif(count($imgs)<3)$tips[]='Thêm 3 ảnh trở lên để tin được xem nhiều hơn.';}
  if($imgs&&class_exists('NDVN_Photo_Redact')){$rk=array_filter($imgs,['NDVN_Photo_Redact','risky']);if($rk)$review[]='Có '.count($rk).' ảnh tên giống ảnh giấy tờ (sổ, CCCD) chưa che thông tin – kiểm tra và che họ tên, số giấy tờ.';}
  // 8. Link
  $lk=self::links($title.' '.$p->post_content);$o=self::opt();
  if($lk['short'])$review[]='Có link rút gọn ('.implode(', ',array_slice($lk['short'],0,2)).') – cần kiểm tra trang đích.';
  if(count($lk['all'])>5)$review[]='Có nhiều link ('.count($lk['all']).') – nghi tin quảng cáo.';
  elseif($lk['all']&&$o['links']==='review')$review[]='Tin có link sang website khác – chờ quản trị xem.';
  // 9. Trùng tin
  $nt=self::norm_title($title);
  if($nt!==''){global $wpdb;$rows=$wpdb->get_results($wpdb->prepare("SELECT ID,post_title FROM {$wpdb->posts} WHERE post_type='nd_property' AND post_status IN ('publish','pending') AND post_author=%d AND ID<>%d ORDER BY ID DESC LIMIT 200",$p->post_author,$id));
   foreach($rows as $r)if(self::norm_title($r->post_title)===$nt){$fix[]='Tin trùng với tin #'.$r->ID.' bạn đã đăng – hãy sửa hoặc làm mới tin cũ thay vì đăng lại.';break;}}
  return ['fix'=>array_values(array_unique($fix)),'review'=>array_values(array_unique($review)),'tips'=>$tips];
 }
 /** Áp dụng kết quả: ok / fix / review. */
 static function apply($id){
  $r=self::check($id);$res=$r['fix']?'fix':($r['review']?'review':'ok');
  if($res==='fix'&&get_post_meta($id,'_ndvn_rh_room',true)){$r['review']=array_merge($r['fix'],$r['review']);$r['fix']=[];$res='review';} // tin phòng trọ tự đăng: không trả về nháp, để quản trị xem
  update_post_meta($id,'_nd_auto_review',wp_json_encode(['result'=>$res,'at'=>current_time('mysql'),'fix'=>$r['fix'],'review'=>$r['review'],'tips'=>$r['tips']],JSON_UNESCAPED_UNICODE));
  $uid=(int)get_post_field('post_author',$id);$t=wp_specialchars_decode(get_the_title($id),ENT_QUOTES);$N=class_exists('NhaDep_AI_Notifications');
  if($res==='ok'){
   $GLOBALS['ndvn_review_notifying']=true;wp_update_post(['ID'=>$id,'post_status'=>'publish']);unset($GLOBALS['ndvn_review_notifying']);
   delete_post_meta($id,'_nd_reject_reason');update_post_meta($id,'_nd_ops_review_by',0);update_post_meta($id,'_nd_ops_review_at',current_time('mysql',true));
   if(class_exists('NhaDep_AI_Listing_Actions')&&method_exists('NhaDep_AI_Listing_Actions','record'))NhaDep_AI_Listing_Actions::record($id,'auto_approve');
   if($N)NhaDep_AI_Notifications::add($uid,'listing','Tin đã được duyệt tự động','“'.$t.'” đã công khai.'.($r['tips']?' Gợi ý: '.$r['tips'][0]:''),get_permalink($id));
  }elseif($res==='fix'){
   $reason=implode(' ',array_map(function($x,$i){return ($i+1).') '.$x;},$r['fix'],array_keys($r['fix'])));
   $GLOBALS['ndvn_review_notifying']=true;wp_update_post(['ID'=>$id,'post_status'=>'draft']);unset($GLOBALS['ndvn_review_notifying']);
   update_post_meta($id,'_nd_reject_reason',mb_substr($reason,0,900));update_post_meta($id,'_nd_reject_at',current_time('mysql',true));
   if(class_exists('NhaDep_AI_Listing_Actions')&&method_exists('NhaDep_AI_Listing_Actions','record'))NhaDep_AI_Listing_Actions::record($id,'auto_fix');
   if($N)NhaDep_AI_Notifications::add($uid,'listing','Tin cần bổ sung trước khi đăng','“'.$t.'”: '.mb_substr($reason,0,300).' Sửa tin rồi gửi lại – hệ thống sẽ duyệt lại ngay.',home_url('/tin-cua-toi/'));
  }
  // review: giữ "Chờ duyệt" để quản trị xem; email cho quản trị đã có ở luồng đăng tin.
  if($res==='review')do_action('ndvn_listing_needs_review',$id,$r['review'][0]??'');
  return $res;
 }

 /* ------------------------------------------------ Giao diện ------------------------------------------------ */
 /** Thông báo kết quả ngay sau khi gửi tin (trang Tin của tôi). */
 static function notice(){
  if(empty($_GET['nd_auto'])||!is_user_logged_in())return '';$res=sanitize_key($_GET['nd_auto']);$id=absint($_GET['nd_auto_id']??0);
  if(!$id||(int)get_post_field('post_author',$id)!==get_current_user_id())return '';
  $d=json_decode((string)get_post_meta($id,'_nd_auto_review',true),true)?:[];$edit=add_query_arg('nd_edit',$id,home_url('/sua-tin/'));
  if($res==='ok')return '<div class="nd-auto nd-auto-ok" role="status"><b>✓ Tin #'.$id.' đã được duyệt tự động và đang hiển thị.</b>'.(!empty($d['tips'])?'<span>Gợi ý: '.esc_html($d['tips'][0]).'</span>':'').' <a href="'.esc_url(get_permalink($id)).'">Xem tin →</a></div>';
  if($res==='fix'&&!empty($d['fix'])){$h='<div class="nd-auto nd-auto-fix" role="alert"><b>Tin #'.$id.' chưa đăng được – cần sửa '.count($d['fix']).' điểm:</b><ol>';foreach($d['fix'] as $x)$h.='<li>'.esc_html($x).'</li>';return $h.'</ol><a class="nd-btn" href="'.esc_url($edit).'">Sửa tin ngay</a></div>';}
  if($res==='review')return '<div class="nd-auto nd-auto-wait" role="status"><b>Tin #'.$id.' đang chờ quản trị viên xem lại</b><span>Tin có một số điểm cần người kiểm tra (thường trong giờ làm việc). Bạn sẽ nhận thông báo khi có kết quả.</span></div>';
  return '';
 }
 /** Ô tóm tắt cho hàng chờ duyệt của quản trị. */
 /** Listings auto-returned to their owners recently, with the reasons (Duyệt tin page). */
 static function returned_panel($days=7){
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'draft','posts_per_page'=>15,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'modified','order'=>'DESC',
   'meta_query'=>[['key'=>'_nd_reject_at','value'=>gmdate('Y-m-d H:i:s',time()-$days*DAY_IN_SECONDS),'compare'=>'>=','type'=>'DATETIME'],['key'=>'_nd_auto_review','compare'=>'EXISTS']]]);
  $ok=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_auto_review','value'=>'"result":"ok"','compare'=>'LIKE'],['key'=>'_nd_ops_review_at','value'=>gmdate('Y-m-d H:i:s',time()-$days*DAY_IN_SECONDS),'compare'=>'>=','type'=>'DATETIME']]]);
  $o='<div class="nd-ops-panel ndar-ret"><h3>Tin vừa tự trả về cho người đăng <span class="ndvn-count">'.count($ids).'</span></h3><p class="ndar-sub">'.(int)$ok->found_posts.' tin được tự duyệt trong '.$days.' ngày qua. Các tin dưới đây thiếu/sai thông tin nên đã trả về để người đăng sửa – người đăng đã được báo lý do.</p>';
  if(!$ids)return $o.'<p class="ndar-sub">Không có tin nào bị trả về.</p></div>';
  $o.='<ul class="ndar-list">';
  foreach($ids as $id){$a=get_userdata((int)get_post_field('post_author',$id));$why=(string)get_post_meta($id,'_nd_reject_reason',true);$at=(string)get_post_meta($id,'_nd_reject_at',true);
   $o.='<li><div class="ndar-h"><b>'.esc_html(get_the_title($id)).'</b><small>#'.(int)$id.' · '.esc_html($a?$a->display_name:'Không rõ').' · '.esc_html($at?wp_date('H:i d/m',strtotime($at.' UTC')):'').'</small></div><p>'.esc_html($why).'</p><a href="'.esc_url(get_edit_post_link($id,'')).'">Mở tin</a></li>';}
  return $o.'</ul><style>.ndar-sub{color:#667;font-size:13.5px;margin:4px 0 10px}.ndar-list{list-style:none;margin:0;padding:0}.ndar-list li{border-top:1px solid #e6eeec;padding:10px 0}.ndar-h{display:flex;flex-direction:column}.ndar-h small{color:#778}.ndar-list p{margin:6px 0;font-size:14px;color:#8a3b12;background:#fff7ed;border-radius:10px;padding:8px 10px}.ndar-list a{font-weight:600;color:#0f766e;font-size:14px}</style></div>';
 }
 static function admin_flags($id){
  $d=json_decode((string)get_post_meta($id,'_nd_auto_review',true),true);if(!$d||empty($d['review']))return '';
  $h='<div class="nd-auto-flags"><b>⚑ Hệ thống đánh dấu cần xem:</b><ul>';foreach($d['review'] as $x)$h.='<li>'.esc_html($x).'</li>';return $h.'</ul>'.(class_exists('NDVN_Photo_Redact')&&preg_grep('/giấy tờ/u',$d['review'])?NDVN_Photo_Redact::link($id):'').'</div>';
 }
 static function settings_form(){
  if(!current_user_can('manage_options'))return '';$o=self::opt();
  return '<form class="nd-auto-settings" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_ar_settings">'.wp_nonce_field('ndvn_ar','_ar',true,false)
   .'<label><input type="checkbox" name="on" value="1"'.checked($o['on'],1,false).'> <b>Tự động duyệt tin</b> đạt đủ tiêu chí (tin thiếu/sai tự trả về kèm lý do)</label>'
   .'<label>Tin có link sang website khác <select name="links"><option value="allow"'.selected($o['links'],'allow',false).'>Cho phép (vẫn chặn link rút gọn)</option><option value="review"'.selected($o['links'],'review',false).'>Giữ lại để quản trị xem</option></select></label><button type="submit">Lưu</button></form>';
 }
 static function save_settings(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_ar','_ar'))wp_die('Không đủ quyền.',403);
  update_option(self::OPT,['on'=>empty($_POST['on'])?0:1,'links'=>($_POST['links']??'')==='review'?'review':'allow'],false);
  wp_safe_redirect(wp_get_referer()?:home_url('/'));exit;
 }
}
NDVN_Auto_Review::boot();
