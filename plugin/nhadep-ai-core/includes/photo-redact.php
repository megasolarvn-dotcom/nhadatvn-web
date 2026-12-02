<?php
/** NHADATVN – che thông tin cá nhân trên ảnh tin đăng (sổ đỏ, CCCD…).
 * - Ảnh mới: làm mờ trong trình duyệt trước khi tải lên (assets/photo-redact.js).
 * - Ảnh đã đăng: trang “Che thông tin ảnh” thay ảnh cũ bằng bản đã che và XÓA hẳn file gốc.
 * - Ảnh giấy tờ (đánh dấu khi che) không bao giờ làm ảnh bìa.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Photo_Redact{
 const DOC_RE='/(^|[-_ ])(so[-_ ]?(do|hong)|cccd|cmnd|can[-_ ]?cuoc|giay[-_ ]?to|giayto|gcn|qsdd)([-_ .]|$)/i';
 private static $busy=false;
 static function boot(){
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],30);
  add_action('add_attachment',[__CLASS__,'tag']);
  add_action('added_post_meta',[__CLASS__,'meta_changed'],20,3);
  add_action('updated_post_meta',[__CLASS__,'meta_changed'],20,3);
  add_action('admin_post_ndvn_redact',[__CLASS__,'page']);
  add_action('wp_ajax_ndvn_redact_save',[__CLASS__,'save']);
 }
 static function ver(){return (string)@filemtime(dirname(__DIR__).'/assets/photo-redact.js');}
 static function assets(){
  if(!is_user_logged_in())return;
  $b=plugins_url('assets/',dirname(__DIR__).'/nhadep-ai-core.php');
  wp_enqueue_script('ndvn-photo-redact',$b.'photo-redact.js',[],self::ver(),true);
  wp_add_inline_script('ndvn-photo-redact','window.NDVN_OCR={base:'.wp_json_encode($b.'ocr/').'};','before');
  wp_enqueue_style('ndvn-photo-redact',$b.'photo-redact.css',[],(string)@filemtime(dirname(__DIR__).'/assets/photo-redact.css'));
 }
 static function url($id){return wp_nonce_url(admin_url('admin-post.php?action=ndvn_redact&id='.(int)$id),'ndvn_redact_page_'.(int)$id,'_np');}
 static function link($id,$cls='ndr-link'){return '<a class="'.esc_attr($cls).'" href="'.esc_url(self::url($id)).'">🛡 Che thông tin trên ảnh đã đăng</a>';}
 static function can($id){$p=get_post($id);if(!$p||$p->post_type!=='nd_property')return false;$u=get_current_user_id();return $u&&((int)$p->post_author===$u||current_user_can('edit_others_posts')||current_user_can('manage_options'));}
 static function images($id){return array_values(array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[]))))));}
 static function is_doc($a){return (bool)get_post_meta($a,'_nd_doc_img',true);}
 /** Ảnh có tên giống giấy tờ mà chưa được che. */
 static function risky($a){if(get_post_meta($a,'_nd_redacted',true))return false;$f=strtolower(remove_accents(basename((string)get_attached_file($a)).' '.get_the_title($a)));return (bool)preg_match(self::DOC_RE,$f);}
 static function tag($a){
  $f=basename((string)get_attached_file($a));
  if(preg_match('/-che(-\d+)?\.jpe?g$/i',$f))update_post_meta($a,'_nd_redacted',1);
  if(preg_match('/^giayto-/i',$f))update_post_meta($a,'_nd_doc_img',1);
 }
 static function meta_changed($mid,$pid,$key){
  if(self::$busy||($key!=='_nd_gallery'&&$key!=='_thumbnail_id')||get_post_type($pid)!=='nd_property')return;
  self::fix_cover($pid);
 }
 /** Đưa ảnh giấy tờ xuống cuối, ảnh bìa luôn là ảnh thực tế (nếu có). */
 static function fix_cover($pid){
  $gal=array_values(array_filter(array_map('intval',(array)(get_post_meta($pid,'_nd_gallery',true)?:[]))));$th=(int)get_post_thumbnail_id($pid);
  if(!$gal&&!$th)return;
  $all=$gal?:[$th];$real=[];$doc=[];foreach($all as $a)if(self::is_doc($a))$doc[]=$a;else $real[]=$a;
  if(!$doc)return;
  $new=array_merge($real,$doc);$cover=$real?$real[0]:$th;
  self::$busy=true;
  if($gal&&$new!==$gal)update_post_meta($pid,'_nd_gallery',$new);
  if($real&&$th!==$cover)set_post_thumbnail($pid,$cover);
  self::$busy=false;
 }
 /* ---------- Trang che ảnh đã đăng ---------- */
 static function page(){
  $id=absint($_GET['id']??0);
  if(!is_user_logged_in()||!wp_verify_nonce((string)($_GET['_np']??''),'ndvn_redact_page_'.$id)||!self::can($id))wp_die('Không có quyền với tin này.',403);
  nocache_headers();header('X-Robots-Tag: noindex, nofollow');
  $imgs=self::images($id);$b=plugins_url('assets/',dirname(__DIR__).'/nhadep-ai-core.php');
  $back=get_post_status($id)==='publish'?get_permalink($id):home_url('/tin-cua-toi/');
  $cards='';
  foreach($imgs as $a){$th=wp_get_attachment_image_url($a,'medium');$full=wp_get_attachment_image_url($a,'large')?:wp_get_attachment_url($a);if(!$th)continue;
   $done=get_post_meta($a,'_nd_redacted',true);$doc=self::is_doc($a);$risk=self::risky($a);
   $cards.='<figure class="ndr-att'.($done?' is-done':'').($risk?' is-risk':'').'"><img src="'.esc_url($th).'" alt=""><figcaption><span class="ndr-state">'.($done?'✓ Đã che'.($doc?' · ảnh giấy tờ':''):($risk?'⚠ Có thể là ảnh giấy tờ':'Ảnh '.($a===(int)get_post_thumbnail_id($id)?'bìa':'tin'))).'</span><button type="button" data-ndr-att="'.$a.'" data-src="'.esc_url($full).'">🛡 Che thông tin</button></figcaption></figure>';}
  $cfg=wp_json_encode(['id'=>$id,'nonce'=>wp_create_nonce('ndvn_redact_save_'.$id),'ajax'=>admin_url('admin-ajax.php')]);
  echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Che thông tin trên ảnh – NHADATVN.VN</title>'
   .'<link rel="stylesheet" href="'.esc_url($b.'photo-redact.css?v='.self::ver()).'"></head><body class="ndr-page"><main>'
   .'<p><a href="'.esc_url($back).'">← Quay lại</a></p><h1>Che thông tin trên ảnh</h1><p class="ndr-sub"><b>'.esc_html(get_the_title($id)).'</b></p>'
   .'<div class="ndr-note"><p>Bấm <b>🛡 Che thông tin</b> trên ảnh có sổ đỏ, sổ hồng, CCCD… rồi kéo khung lên <b>họ tên, số giấy tờ, ngày sinh, địa chỉ thường trú, mã QR</b>. Bấm <b>Xong</b> để lưu.</p><p>Ảnh gốc chưa che sẽ bị <b>xóa hẳn</b> khỏi máy chủ. Ảnh đánh dấu là giấy tờ sẽ không được dùng làm ảnh bìa.</p></div>'
   .($cards?'<div class="ndr-grid">'.$cards.'</div>':'<p>Tin này chưa có ảnh.</p>')
   .'</main><script>window.NDVN_REDACT='.$cfg.';window.NDVN_OCR={base:'.wp_json_encode($b.'ocr/').'};</script><script src="'.esc_url($b.'photo-redact.js?v='.self::ver()).'"></script></body></html>';
  exit;
 }
 static function save(){
  $id=absint($_POST['id']??0);$old=absint($_POST['att']??0);
  if(!check_ajax_referer('ndvn_redact_save_'.$id,'_np',false)||!self::can($id))wp_send_json_error('Phiên làm việc đã hết hạn hoặc không có quyền. Hãy tải lại trang.',403);
  $imgs=self::images($id);if(!in_array($old,$imgs,true))wp_send_json_error('Ảnh không thuộc tin này.');
  $f=$_FILES['file']??null;if(!$f||(int)$f['error']!==UPLOAD_ERR_OK||(int)$f['size']<1||(int)$f['size']>8*MB_IN_BYTES||!is_uploaded_file($f['tmp_name']))wp_send_json_error('Ảnh tải lên không hợp lệ.');
  $info=@getimagesize($f['tmp_name']);if(!$info||$info[2]!==IMAGETYPE_JPEG)wp_send_json_error('Ảnh phải là JPG.');
  if(!function_exists('media_handle_sideload')){require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';}
  $doc=!empty($_POST['doc']);$name=($doc?'giayto-':'').'nhadatvn-'.$id.'-'.wp_generate_password(6,false,false).'-che.jpg';
  $new=media_handle_sideload(['name'=>$name,'type'=>'image/jpeg','tmp_name'=>$f['tmp_name'],'error'=>0,'size'=>(int)$f['size']],$id);
  if(is_wp_error($new))wp_send_json_error('Không lưu được ảnh: '.$new->get_error_message());
  update_post_meta($new,'_nd_redacted',1);if($doc)update_post_meta($new,'_nd_doc_img',1);
  $alt=get_post_meta($old,'_wp_attachment_image_alt',true);if($alt)update_post_meta($new,'_wp_attachment_image_alt',$alt);
  self::$busy=true;
  $gal=array_values(array_filter(array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[]))));
  if($gal){$gal=array_map(function($a)use($old,$new){return $a===$old?(int)$new:$a;},$gal);update_post_meta($id,'_nd_gallery',$gal);}
  if((int)get_post_thumbnail_id($id)===$old)set_post_thumbnail($id,$new);
  self::$busy=false;
  wp_delete_attachment($old,true); // xóa hẳn ảnh gốc + mọi kích thước
  self::fix_cover($id);clean_post_cache($id);
  if(get_current_user_id()!==(int)get_post_field('post_author',$id)&&class_exists('NhaDep_AI_Notifications'))
   NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'listing','Ảnh tin đã được che thông tin cá nhân','Ban quản trị đã làm mờ thông tin cá nhân trên ảnh giấy tờ của tin “'.get_the_title($id).'” để bảo vệ chủ nhà.',get_permalink($id));
  do_action('ndvn_photo_redacted',$id,$new,$old);
  wp_send_json_success(['att'=>(int)$new,'thumb'=>wp_get_attachment_image_url($new,'medium'),'full'=>wp_get_attachment_image_url($new,'large')?:wp_get_attachment_url($new)]);
 }
}
NDVN_Photo_Redact::boot();
