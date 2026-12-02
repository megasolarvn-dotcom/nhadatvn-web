<?php
/** Editorial audit trail, not a certification of ownership, pricing, or legal status. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Review {
 public static function boot(){
  add_action('transition_post_status',[__CLASS__,'log_status'],10,3);
  add_action('add_meta_boxes_nd_property',[__CLASS__,'box']);
  add_action('save_post_nd_property',[__CLASS__,'save'],20,2);
 }
 public static function box(){add_meta_box('nd_review','Kiểm duyệt và lịch sử',[__CLASS__,'render'],'nd_property','side','default');}
 public static function render($post){
  wp_nonce_field('nd_review_'.$post->ID,'nd_review_nonce');
  $checked=get_post_meta($post->ID,'_nd_editor_checked',true)==='1';
  echo '<p><label><input type="checkbox" name="nd_editor_checked" value="1" '.checked($checked,true,false).'> Đã rà soát nội dung tin đăng</label></p>';
  echo '<p><small>Đánh dấu chỉ xác nhận biên tập viên đã kiểm tra nội dung, KHÔNG xác nhận quyền sở hữu, giấy tờ pháp lý hay tính chính xác của giá.</small></p>';
  $log=get_post_meta($post->ID,'_nd_review_log',true);if(!is_array($log))$log=[];
  echo '<p><b>Lịch sử (tối đa 30 sự kiện):</b></p><ol>';
  foreach(array_reverse(array_slice($log,-10)) as $event){echo '<li><small>'.esc_html(($event['at']??'').' · '.($event['by']??'').' · '.($event['event']??'')).'</small></li>';}
  echo '</ol>';
 }
 private static function event($id,$event){
  $log=get_post_meta($id,'_nd_review_log',true);if(!is_array($log))$log=[];
  $log[]=['at'=>current_time('mysql'),'by'=>get_current_user_id()?:'system','event'=>$event];
  update_post_meta($id,'_nd_review_log',array_slice($log,-30));
 }
 public static function log_status($new,$old,$post){
  if($post->post_type!=='nd_property'||$old===$new)return;
  self::event($post->ID,$old.' → '.$new);
 }
 public static function save($id,$post){
  if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  if(!current_user_can('edit_others_posts')||!current_user_can('edit_post',$id))return;
  $nonce=isset($_POST['nd_review_nonce'])&&is_string($_POST['nd_review_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_review_nonce'])):'';
  if(!$nonce||!wp_verify_nonce($nonce,'nd_review_'.$id))return;
  $old=get_post_meta($id,'_nd_editor_checked',true)==='1';
  $new=!empty($_POST['nd_editor_checked']);
  update_post_meta($id,'_nd_editor_checked',$new?'1':'0');
  if($old!==$new)self::event($id,$new?'Rà soát nội dung: có':'Rà soát nội dung: bỏ đánh dấu');
 }
}
NhaDep_AI_Review::boot();
