<?php
/** Administrative audit for public pages. Does not silently change existing content. */
if (!defined('ABSPATH')) exit;
add_action('admin_menu', function () {
 add_management_page('Rà soát trang NHADATVN','Rà soát trang NHADATVN','manage_options','ndvn-page-audit','ndvn_page_audit_screen');
});
function ndvn_page_inventory() {
 $data=[];
 if (class_exists('NhaDep_AI_Site_Pages') && method_exists('NhaDep_AI_Site_Pages','definitions')) {
  foreach (NhaDep_AI_Site_Pages::definitions() as $slug=>$row) $data[$slug]=['title'=>$row[0], 'content'=>$row[1], 'kind'=>'function'];
 }
 if (function_exists('ndvn_policy_sections')) {
  foreach (ndvn_policy_sections() as $slug=>$row) $data[$slug]=['title'=>$row[0], 'content'=>$row[1], 'kind'=>'information'];
 }
 return $data;
}
function ndvn_page_audit_screen(){
 if (!current_user_can('manage_options')) wp_die('Không đủ quyền.');
 $list=ndvn_page_inventory(); $notice='';
 if (isset($_POST['ndvn_fix_empty_pages'])) {
  check_admin_referer('ndvn_fix_empty_pages_action');
  $repaired=0;$created=0;$failed=0;
  foreach($list as $slug=>$item){
   $page=get_page_by_path($slug,OBJECT,'page');
   if($page){
    // Only genuinely empty pages are repaired. Preserve edits, revisions and status.
    if(trim((string)$page->post_content)!=='')continue;
    $r=wp_update_post(['ID'=>$page->ID,'post_content'=>$item['content']],true);
    if(is_wp_error($r))$failed++;else $repaired++;
   }else{
    // Legal/policy pages are drafted for review, never automatically published.
    $status=$item['kind']==='information'?'draft':'publish';
    $r=wp_insert_post(['post_type'=>'page','post_name'=>$slug,'post_title'=>$item['title'],'post_content'=>$item['content'],'post_status'=>$status,'comment_status'=>'closed'],true);
    if(is_wp_error($r))$failed++;else $created++;
   }
  }
  $notice=sprintf('Đã bổ sung nội dung %d trang trống, tạo %d trang còn thiếu; %d lỗi. Trang có nội dung sẵn không bị sửa.',$repaired,$created,$failed);
 }
 echo '<div class="wrap"><h1>Rà soát trang NHADATVN.VN</h1><p>Kiểm tra các trang trắng, shortcode thiếu hoặc trang còn ở dạng bản nháp. <strong>Không tự đăng công khai trang chính sách chưa được duyệt.</strong></p>';
 if($notice)echo '<div class="notice notice-info"><p>'.esc_html($notice).'</p></div>';
 echo '<table class="widefat striped"><thead><tr><th>Trang</th><th>Trạng thái</th><th>Kiểm tra</th><th>Thao tác</th></tr></thead><tbody>';
 foreach($list as $slug=>$item){
  $page=get_page_by_path($slug,OBJECT,'page');
  $status=$page?get_post_status($page):'missing';
  if(!$page)$issue='Chưa tạo';
  elseif(trim((string)$page->post_content)==='')$issue='Trang trắng';
  elseif($item['kind']==='function' && preg_match('/^\[([a-z0-9_]+)/i',$item['content'],$m) && !has_shortcode($page->post_content,$m[1]))$issue='Thiếu shortcode '. $m[1];
  elseif($item['kind']==='function' && preg_match('/^\[([a-z0-9_]+)/i',$item['content'],$m) && !shortcode_exists($m[1]))$issue='Chức năng shortcode chưa đăng ký trong plugin';
  elseif($status!=='publish')$issue='Chưa xuất bản';
  else $issue='Có nội dung';
  echo '<tr><td>'.esc_html($item['title']).'<br><code>'.esc_html($slug).'</code></td><td>'.esc_html($status).'</td><td>'.esc_html($issue).'</td><td>';
  if($page){echo '<a href="'.esc_url(get_edit_post_link($page->ID)).'">Sửa trang</a>';if($status==='publish')echo ' · <a target="_blank" rel="noopener" href="'.esc_url(get_permalink($page->ID)).'">Xem</a>';}
  else echo '—';
  echo '</td></tr>';
 }
 echo '</tbody></table><form method="post">';wp_nonce_field('ndvn_fix_empty_pages_action');
 echo '<p><button class="button button-primary" type="submit" name="ndvn_fix_empty_pages" value="1">Tạo trang thiếu và bổ sung nội dung trang hoàn toàn trống</button></p></form>';
 echo '<p>Trang có nội dung nhưng thiếu shortcode cần kiểm tra và chỉnh riêng. Không tự thêm shortcode vì có thể làm trùng biểu mẫu hoặc phá bố cục. Với trang bản nháp, hãy duyệt và xuất bản sau khi kiểm tra.</p></div>';
}
