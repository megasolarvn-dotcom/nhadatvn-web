<?php
/**
 * NHADATVN Core 3.7.2 – Sửa tin ngay trong app điều hành (/dieu-hanh/?nd_tab=edit&id=…), tối ưu điện thoại.
 * - Mọi nút "Sửa" phía người dùng (Nguồn tin, thẻ Nhập tin, Duyệt tin) mở màn hình này thay vì trình soạn thảo WordPress.
 * - Trong wp-admin, tin bất động sản dùng trình soạn thảo cổ điển (gọn, hiện đủ hộp thông tin).
 * - Sửa: tiêu đề, mô tả, nhu cầu, loại, khu vực, địa chỉ, giá, diện tích & kích thước, phòng, pháp lý, SĐT, vị trí bản đồ,
 *   trạng thái, ảnh (xóa, chọn ảnh đại diện, thêm), nguồn tin nội bộ & tờ/thửa.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_App_Editor {
 static function boot(){
  add_filter('ndvn_ops_tabs',function($t){$t['edit']='Sửa tin';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['edit']=self::can_use();return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['edit']='edit';return $s;});
  add_action('ndvn_ops_tab_edit',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_app_edit',[__CLASS__,'save']);
  add_filter('get_edit_post_link',[__CLASS__,'edit_link'],20,2);
  add_filter('use_block_editor_for_post_type',function($use,$pt){return $pt==='nd_property'?false:$use;},20,2);
  add_action('admin_init',[__CLASS__,'migrate_placeholders']);
 }
 static function can_use(){return class_exists('NhaDep_AI_Quick_Intake')&&NhaDep_AI_Quick_Intake::can_use();}
 static function url($id,$args=[]){return add_query_arg(array_merge(['nd_tab'=>'edit','id'=>(int)$id],$args),home_url('/dieu-hanh/'));}
 /** Ngoài wp-admin: link sửa tin BĐS của nhân sự → màn hình sửa trong app. */
 static function edit_link($link,$id){
  if(is_admin()||wp_doing_ajax()||get_post_type($id)!=='nd_property'||!self::can_use()||!current_user_can('edit_post',$id))return $link;
  return self::url($id);
 }
 /** Đổi "[liên hệ 09…]" trong các tin đã nhập trước đây thành số điện thoại thường (chạy một lần). */
 static function migrate_placeholders(){
  if(get_option('ndvn_placeholder_fix')==='1'||!current_user_can('manage_options'))return;
  global $wpdb;
  $rows=$wpdb->get_results("SELECT ID,post_content FROM {$wpdb->posts} WHERE post_type='nd_property' AND post_content LIKE '%[liên hệ %' LIMIT 500");
  foreach($rows as $r){$c=preg_replace('/\[liên hệ\s*([^\]]*)\]/u','$1',$r->post_content);if($c!==$r->post_content)$wpdb->update($wpdb->posts,['post_content'=>$c],['ID'=>$r->ID]);clean_post_cache($r->ID);}
  if(count($rows)<500)update_option('ndvn_placeholder_fix','1',false);
 }
 static function plain($html){$t=preg_replace('~<br\s*/?>~i',"\n",(string)$html);$t=preg_replace('~</p>\s*~i',"\n",$t);return trim(html_entity_decode(wp_strip_all_tags($t),ENT_QUOTES,'UTF-8'));}
 /* fix-qa: exact prefill (no rounding), e.g. 8750000 -> "8.750.000". */
 static function money_text($v){$v=(float)$v;if($v<=0)return '';return number_format(round($v),0,',','.');}
 static function tab(){
  $id=absint($_GET['id']??0);$p=$id?get_post($id):null;
  if(!$p||$p->post_type!=='nd_property'||!current_user_can('edit_post',$id)){echo '<div class="nd-ops-panel"><p>Không tìm thấy tin hoặc bạn không có quyền sửa. <a href="'.esc_url(NhaDep_AI_Operations::page_url('sources')).'">← Nguồn tin</a></p></div>';return;}
  $g=function($k)use($id){return (string)get_post_meta($id,$k,true);};
  $terms=function($tax)use($id){$t=get_the_terms($id,$tax);return ($t&&!is_wp_error($t))?$t:[];};
  $tx=$terms('nd_transaction');$ty=$terms('nd_type');$prov=0;$ward=0;foreach($terms('nd_location') as $t){if((int)$t->parent)$ward=(int)$t->term_id;else $prov=(int)$t->term_id;}
  $ok=sanitize_key($_GET['ok']??'');
  if($ok)echo '<div class="ndvn-flash">'.($ok==='saved'?'✓ Đã lưu thay đổi.':'✓ Đã lưu.').' <a href="'.esc_url(get_permalink($id)).'" target="_blank">Xem tin ↗</a></div>';
  $st=$p->post_status;$stl=['publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','draft'=>'Tạm ẩn'];
  echo '<div class="ndae-top"><a href="'.esc_url(NhaDep_AI_Operations::page_url('sources')).'">← Nguồn tin</a><span>#'.(int)$id.' · <span class="ndvn-chip ndvn-chip-'.esc_attr($st).'">'.esc_html($stl[$st]??$st).'</span></span><a href="'.esc_url(get_permalink($id)).'" target="_blank">Xem tin ↗</a></div>';
  echo '<form class="ndae" method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_app_edit"><input type="hidden" name="id" value="'.(int)$id.'">'.wp_nonce_field('ndvn_app_edit_'.$id,'_ndae',true,false);
  // Nội dung
  echo '<section class="nd-ops-panel"><h3>Nội dung tin</h3><label>Tiêu đề<input name="title" required maxlength="180" value="'.esc_attr($p->post_title).'"></label><label>Mô tả<textarea name="content" rows="9">'.esc_textarea(self::plain($p->post_content)).'</textarea></label><div class="ndae-grid">';
  foreach(['nd_transaction'=>['Nhu cầu',$tx],'nd_type'=>['Loại nhà đất',$ty]] as $tax=>$d){echo '<label>'.$d[0].'<select name="'.$tax.'"><option value="">—</option>';$all=get_terms(['taxonomy'=>$tax,'hide_empty'=>false]);$cur=$d[1]?(int)$d[1][0]->term_id:0;if(!is_wp_error($all))foreach($all as $t)echo '<option value="'.(int)$t->term_id.'"'.selected($cur,$t->term_id,false).'>'.esc_html($t->name).'</option>';echo '</select></label>';}
  echo '<label>Trạng thái<select name="status">';foreach($stl as $k=>$l)echo '<option value="'.$k.'"'.selected($st,$k,false).'>'.$l.'</option>';echo '</select></label></div></section>';
  // Giá & thông số
  echo '<section class="nd-ops-panel"><h3>Giá & thông số</h3><div class="ndae-grid"><label>Giá<input name="price_text" value="'.esc_attr(self::money_text($g('_nd_price'))).'" placeholder="VD: 2 tỷ 2, 15 triệu"></label><label class="ndae-inline"><input type="hidden" name="negotiable_present" value="1"><input type="checkbox" name="negotiable" value="1"'.checked($g('_nd_price_display'),'negotiable',false).'> Giá thỏa thuận</label>'./* fix-qa */'<label>Diện tích (m²)<input name="area" inputmode="decimal" value="'.esc_attr($g('_nd_area')).'"></label>';
  foreach(['width'=>'Ngang (m)','length'=>'Dài (m)','frontage'=>'Mặt tiền (m)','road_width'=>'Đường trước (m)','bedrooms'=>'Phòng ngủ','bathrooms'=>'WC'] as $k=>$l)echo '<label>'.$l.'<input name="'.$k.'" inputmode="decimal" value="'.esc_attr($g('_nd_'.$k)).'"></label>';
  if(class_exists('NDVN_Valuation'))echo NDVN_Valuation::field_html($id,'');
  echo '<label class="ndae-wide">Pháp lý<input name="legal" value="'.esc_attr($g('_nd_legal')).'" placeholder="Sổ hồng riêng, sổ đỏ…"></label><label class="ndae-wide">SĐT hiển thị trên tin<input name="phone" inputmode="tel" value="'.esc_attr($g('_nd_phone')).'"></label></div></section>';
  // Vị trí
  $loc=class_exists('NhaDep_AI_Core')?str_replace(' required ',' ',NhaDep_AI_Core::location_fields($prov,$ward)):'';
  echo '<section class="nd-ops-panel"><h3>Vị trí</h3><div class="ndae-loc">'.$loc.'</div><label>Địa chỉ<input name="address" value="'.esc_attr($g('_nd_address')).'" placeholder="Số nhà, tên đường"></label>';
  echo '<label>Link Google Maps hoặc tọa độ<input name="maplink" placeholder="https://maps.app.goo.gl/… hoặc 10.48, 107.21">'.($g('_nd_lat')!==''?'<small>Đang ghim: '.esc_html(round((float)$g('_nd_lat'),5).', '.round((float)$g('_nd_lng'),5)).' · <label class="ndae-inline"><input type="checkbox" name="clear_geo" value="1"> Xóa ghim</label></small>':'<small>Chưa có vị trí trên bản đồ.</small>').'</label></section>';
  // Ảnh
  $gal=array_values(array_filter(array_map('absint',(array)get_post_meta($id,'_nd_gallery',true))));$thumb=(int)get_post_thumbnail_id($id);if($thumb&&!in_array($thumb,$gal,true))array_unshift($gal,$thumb);
  echo '<section class="nd-ops-panel"><h3>Hình ảnh ('.count($gal).')</h3>';
  if($gal){echo '<div class="ndae-photos">';foreach($gal as $a){$u=wp_get_attachment_image_url($a,'thumbnail');if(!$u)continue;echo '<div class="ndae-photo"><img src="'.esc_url($u).'" alt="" loading="lazy"><label class="ndae-cover"><input type="radio" name="cover" value="'.$a.'"'.checked($thumb,$a,false).'> Ảnh bìa</label><label class="ndae-del"><input type="checkbox" name="remove[]" value="'.$a.'"> Xóa</label></div>';}echo '</div>';}
  if($gal&&class_exists('NDVN_Photo_Redact'))echo NDVN_Photo_Redact::link($id);echo '<label class="ndae-upload">📷 Thêm ảnh<input type="file" name="photos[]" accept="image/*" multiple></label>';
  if(class_exists('NDVN_YouTube'))echo '<input type="hidden" name="video_ok_present" value="1"><label class="ndae-inline"><input type="checkbox" name="video_ok" value="1"'.checked($g('_nd_video_ok'),'1',false).'> Chủ tin <b>đồng ý</b> cho dùng ảnh tin này làm video giới thiệu trên kênh YouTube của web</label>'.(($ym=get_post_meta($id,'_ndvn_yt',true))&&!empty($ym['id'])?' <a href="https://youtu.be/'.esc_attr($ym['id']).'" target="_blank">▶ Xem video đã đăng</a>':'');
  echo '</section>';
  // Nguồn tin nội bộ
  echo '<section class="nd-ops-panel ndae-private"><h3>Nguồn tin (nội bộ – không công khai)</h3><div class="ndae-grid"><label>Tên người gửi<input name="src_name" value="'.esc_attr($g('_nd_private_owner_name')).'"></label><label>SĐT người gửi<input name="src_phone" inputmode="tel" value="'.esc_attr($g('_nd_private_owner_phone')).'"></label><label>Số tờ<input name="so_to" value="'.esc_attr($g('_nd_so_to')).'"></label><label>Số thửa<input name="so_thua" value="'.esc_attr($g('_nd_so_thua')).'"></label><label class="ndae-wide">Link nguồn<input type="url" name="src_url" value="'.esc_attr($g('_nd_source_url')).'"></label><label class="ndae-wide">Ghi chú<textarea name="src_note" rows="2">'.esc_textarea($g('_nd_private_owner_note')).'</textarea></label></div>';
  $raw=$g('_nd_source_raw');if($raw)echo '<details><summary>Nội dung gốc khi nhập</summary><pre class="ndae-raw">'.esc_html($raw).'</pre></details>';
  echo '</section><div class="ndae-save"><button class="ndvn-app-primary" type="submit">Lưu thay đổi</button></div></form>';
  echo "<script>(function(){var f=document.querySelector('.ndae [data-nd-location-form]');if(!f)return;var p=f.querySelector('[data-nd-province]'),w=f.querySelector('[data-nd-ward]');var all=[].slice.call(w.options).filter(function(o){return o.dataset.parent;});var keep=w.value;function s(first){if(!first)w.value='';all.forEach(function(o){var off=o.dataset.parent!==p.value;o.hidden=off;o.disabled=off;});w.disabled=!p.value;if(first)w.value=keep;}p.addEventListener('change',function(){s(false)});s(true);})();</script>";
 }
 static function save(){
  $id=absint($_POST['id']??0);
  if(!$id||get_post_type($id)!=='nd_property'||!self::can_use()||!current_user_can('edit_post',$id))wp_die('Không có quyền.',403);
  check_admin_referer('ndvn_app_edit_'.$id,'_ndae');
  $in=function($k){return isset($_POST[$k])?wp_unslash($_POST[$k]):'';};$txt=function($k,$max=500)use($in){return mb_substr(sanitize_text_field((string)$in($k)),0,$max);};
  $status=in_array($in('status'),['publish','pending','draft'],true)?$in('status'):get_post_status($id);
  $title=$txt('title',180);$content=sanitize_textarea_field((string)$in('content'));
  wp_update_post(['ID'=>$id,'post_title'=>$title?:get_the_title($id),'post_content'=>wpautop(esc_html($content)),'post_status'=>$status]);
  if($status==='draft')update_post_meta($id,'_nd_paused','1');else delete_post_meta($id,'_nd_paused');
  foreach(['nd_transaction','nd_type'] as $tax){$t=absint($in($tax));if($t&&term_exists($t,$tax))wp_set_object_terms($id,[$t],$tax);}
  if(absint($in('nd_location'))&&class_exists('NhaDep_AI_Core'))NhaDep_AI_Core::save_location($id);
  $area=(float)str_replace(',','.',(string)$in('area'));if($area>0)update_post_meta($id,'_nd_area',$area);
  /* fix-qa: only re-parse the price when the field changed; keep _nd_price_display unless the user changes it. */
  $pt=$txt('price_text',60);$mode_old=(string)get_post_meta($id,'_nd_price_display',true);$mode=$mode_old;
  if($pt!==''&&trim($pt)!==self::money_text(get_post_meta($id,'_nd_price',true))&&class_exists('NhaDep_AI_Core')){$pr=NhaDep_AI_Core::entered_price(class_exists('NhaDep_AI_Quick_Intake')?NhaDep_AI_Quick_Intake::normalize_price($pt):$pt,$area);if(!empty($pr['valid'])){update_post_meta($id,'_nd_price',(float)$pr['total']);update_post_meta($id,'_nd_price_input_unit',!empty($pr['per_m2'])?'per_m2':'total');if(!empty($pr['per_m2']))update_post_meta($id,'_nd_price_unit_amount',$pr['unit']);else delete_post_meta($id,'_nd_price_unit_amount');if(!empty($pr['per_m2']))$mode='per_m2';elseif($mode==='per_m2'||$mode==='')$mode='auto';}}
  if($in('negotiable_present')){if($in('negotiable'))$mode='negotiable';elseif($mode==='negotiable')$mode=get_post_meta($id,'_nd_price_input_unit',true)==='per_m2'?'per_m2':'auto';}
  if($mode!==$mode_old&&in_array($mode,['auto','total','per_m2','negotiable'],true))update_post_meta($id,'_nd_price_display',$mode);
  foreach(['width','length','frontage','road_width','bedrooms','bathrooms'] as $k){$v=trim((string)$in($k));if($v==='')delete_post_meta($id,'_nd_'.$k);else update_post_meta($id,'_nd_'.$k,max(0,(float)str_replace(',','.',$v)));}
  if($in('video_ok_present')){if($in('video_ok'))update_post_meta($id,'_nd_video_ok','1');else delete_post_meta($id,'_nd_video_ok');}
  update_post_meta($id,'_nd_legal',$txt('legal',200));update_post_meta($id,'_nd_address',$txt('address',255));
  if(trim((string)$in('phone'))!==(string)get_post_meta($id,'_nd_phone',true)){$ph=preg_replace('/[^\d+]/','',(string)$in('phone'));update_post_meta($id,'_nd_phone',mb_substr($ph,0,15));} /* fix-qa: keep formatting unless changed */
  if($in('clear_geo')){delete_post_meta($id,'_nd_lat');delete_post_meta($id,'_nd_lng');}
  elseif(trim((string)$in('maplink'))!==''&&class_exists('NDVN_Broker_Quick')){$c=NDVN_Broker_Quick::coords_from($in('maplink'));if($c){update_post_meta($id,'_nd_lat',round($c[0],6));update_post_meta($id,'_nd_lng',round($c[1],6));update_post_meta($id,'_nd_geo_source','Link bản đồ');}}
  // Ảnh: xóa, thêm, ảnh bìa
  $gal=array_values(array_filter(array_map('absint',(array)get_post_meta($id,'_nd_gallery',true))));$thumb=(int)get_post_thumbnail_id($id);if($thumb&&!in_array($thumb,$gal,true))array_unshift($gal,$thumb);
  $rm=array_map('absint',(array)($_POST['remove']??[]));$gal=array_values(array_diff($gal,$rm));
  if(!empty($_FILES['photos'])&&is_array($_FILES['photos']['name'])){
   require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';
   $f=$_FILES['photos'];for($i=0;$i<count($f['name'])&&count($gal)<20;$i++){
    if($f['error'][$i]!==UPLOAD_ERR_OK||$f['size'][$i]>10*MB_IN_BYTES)continue;$t=wp_check_filetype_and_ext($f['tmp_name'][$i],$f['name'][$i]);if(!in_array($t['type'],['image/jpeg','image/png','image/webp'],true))continue;
    $_FILES['ndae_one']=['name'=>$f['name'][$i],'type'=>$t['type'],'tmp_name'=>$f['tmp_name'][$i],'error'=>0,'size'=>$f['size'][$i]];$a=media_handle_upload('ndae_one',$id,[],['test_form'=>false]);if(!is_wp_error($a))$gal[]=(int)$a;}
  }
  $cover=absint($in('cover'));if(!$cover||!in_array($cover,$gal,true)||in_array($cover,$rm,true))$cover=$gal[0]??0;
  if($cover){$gal=array_values(array_unique(array_merge([$cover],$gal)));set_post_thumbnail($id,$cover);}else delete_post_thumbnail($id);
  if($gal)update_post_meta($id,'_nd_gallery',$gal);else delete_post_meta($id,'_nd_gallery');
  // Nguồn tin nội bộ
  update_post_meta($id,'_nd_private_owner_name',$txt('src_name',120));if(trim((string)$in('src_phone'))!==(string)get_post_meta($id,'_nd_private_owner_phone',true))update_post_meta($id,'_nd_private_owner_phone',mb_substr(preg_replace('/[^\d+]/','',(string)$in('src_phone')),0,22)); /* fix-qa: keep owner-phone formatting unless changed */
  update_post_meta($id,'_nd_private_owner_note',mb_substr(sanitize_textarea_field((string)$in('src_note')),0,1000));
  foreach(['so_to'=>'_nd_so_to','so_thua'=>'_nd_so_thua'] as $k=>$m){$v=$txt($k,40);if($v==='')delete_post_meta($id,$m);else update_post_meta($id,$m,$v);}
  $u=esc_url_raw((string)$in('src_url'));if($u)update_post_meta($id,'_nd_source_url',$u);else delete_post_meta($id,'_nd_source_url');
  wp_safe_redirect(self::url($id,['ok'=>'saved']));exit;
 }
}
NDVN_App_Editor::boot();
