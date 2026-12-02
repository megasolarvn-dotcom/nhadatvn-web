<?php
/** Manual, permissioned CSV import: no crawling, remote media, contacts, auto-publishing. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Importer {
 const COLUMNS=['external_id','title','description','price','area','bedrooms','bathrooms','address','ward','province','width','length','frontage','road_width','legal'];
 static function boot(){add_action('admin_menu',[__CLASS__,'menu']);add_action('admin_post_nd_import_csv',[__CLASS__,'import']);}
 static function menu(){add_submenu_page('edit.php?post_type=nd_property','Nhập CSV có kiểm duyệt','Nhập CSV','manage_options','nd-import-csv',[__CLASS__,'page']);}
 static function page(){if(!current_user_can('manage_options'))wp_die('Không được phép.',403);
  echo '<div class="wrap"><h1>Nhập dữ liệu nhà đất từ CSV</h1><p>Chỉ nhập dữ liệu do bạn sở hữu hoặc có quyền sử dụng. Không tự động lấy dữ liệu từ website khác. Mọi tin nhập đều chờ duyệt và không tải ảnh từ URL.</p><p>CSV mã hóa UTF-8, hàng đầu tiên là các cột: <code>'.esc_html(implode(',',self::COLUMNS)).'</code>. <strong>external_id</strong> là mã nội bộ của bộ dữ liệu được cấp phép (không cần dùng mã của trang khác).</p>';
  $status=isset($_GET['nd_csv_status'])?sanitize_key(wp_unslash($_GET['nd_csv_status'])):'';
  if($status==='ok')echo '<div class="notice notice-success"><p>Đã xử lý. Tạo mới: '.absint($_GET['created']??0).' · Bỏ qua trùng: '.absint($_GET['skipped']??0).' · Dòng lỗi: '.absint($_GET['errors']??0).'. Tất cả tin mới đang chờ duyệt.</p></div>';
  if($status==='error')echo '<div class="notice notice-error"><p>CSV không hợp lệ hoặc không thể xử lý. Kiểm tra định dạng, giới hạn và quyền truy cập.</p></div>';
  echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_import_csv">';wp_nonce_field('nd_import_csv','nd_csv_nonce');
  echo '<p><input type="file" accept=".csv,text/csv" required name="nd_csv_file"></p><p><label><input type="checkbox" name="nd_data_rights" value="1" required> Tôi xác nhận có quyền sử dụng nội dung này và đã xử lý dữ liệu cá nhân hợp pháp (nếu có).</label></p><p><label><input type="checkbox" name="nd_confirm_import" value="1" required> Tôi hiểu các tin mới sẽ chỉ ở trạng thái chờ duyệt.</label></p><p><button class="button button-primary">Nhập CSV (tối đa 200 dòng / 1 MB)</button></p></form></div>';
 }
 private static function done($status,$stats=[]){$url=add_query_arg(array_merge(['post_type'=>'nd_property','page'=>'nd-import-csv','nd_csv_status'=>$status],$stats),admin_url('edit.php'));wp_safe_redirect($url);exit;}
 static function import(){if(!current_user_can('manage_options'))wp_die('Không được phép.',403);
  $nonce=isset($_POST['nd_csv_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_csv_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_import_csv')||empty($_POST['nd_data_rights'])||empty($_POST['nd_confirm_import']))self::done('error');
  $file=$_FILES['nd_csv_file']??null;
  if(!$file||!is_array($file)||($file['error']??99)!==UPLOAD_ERR_OK||($file['size']??0)>1024*1024||($file['size']??0)<1||!is_uploaded_file($file['tmp_name']))self::done('error');
  if(strtolower(pathinfo((string)($file['name']??''),PATHINFO_EXTENSION))!=='csv')self::done('error');
  $handle=fopen($file['tmp_name'],'rb');if(!$handle)self::done('error');
  $head=fgetcsv($handle,8192,',','"','\\');if(!is_array($head)){fclose($handle);self::done('error');}
  $head=array_map(function($s){return sanitize_key(trim(preg_replace('/^\xEF\xBB\xBF/','',(string)$s)));},$head);
  if(count($head)!==count(array_unique($head))||!in_array('external_id',$head,true)||!in_array('title',$head,true)||!in_array('description',$head,true)){fclose($handle);self::done('error');}
  $created=0;$skipped=0;$errors=0;$line=0;
  while(($values=fgetcsv($handle,8192,',','"','\\'))!==false && $line<200){$line++;
   if(count($values)!==count($head)){$errors++;continue;}
   $data=array_combine($head,$values);$external=sanitize_text_field((string)$data['external_id']);$title=sanitize_text_field((string)$data['title']);$desc=wp_kses_post((string)$data['description']);
   if(strlen($external)<3||strlen($external)>100||mb_strlen($title)<8||mb_strlen(wp_strip_all_tags($desc))<15){$errors++;continue;}
   $existing=get_posts(['post_type'=>'nd_property','post_status'=>'any','fields'=>'ids','posts_per_page'=>1,'meta_key'=>'_nd_import_key','meta_value'=>hash('sha256',$external)]);
   if($existing){$skipped++;continue;}
   $id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'pending','post_author'=>get_current_user_id(),'post_title'=>mb_substr($title,0,180),'post_content'=>$desc],true);
   if(is_wp_error($id)){$errors++;continue;}
   update_post_meta($id,'_nd_import_key',hash('sha256',$external));
   foreach(NhaDep_AI_Core::fields() as $key=>$opts)if(isset($data[$key]))update_post_meta($id,'_nd_'.$key,NhaDep_AI_Core::clean($key,$data[$key]));
   update_post_meta($id,'_nd_import_origin','permissioned_csv');$created++;
  }
  fclose($handle);self::done('ok',['created'=>$created,'skipped'=>$skipped,'errors'=>$errors]);
 }
}
NhaDep_AI_Importer::boot();
