<?php
/** Saved listings, stored privately in authenticated WordPress user meta. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Favorites {
 const KEY='nd_saved_property_ids';
 public static function boot(){
  add_shortcode('nd_favorites',[__CLASS__,'page']);
  add_shortcode('nd_save_button',[__CLASS__,'button_shortcode']);
  add_action('admin_post_nd_toggle_favorite',[__CLASS__,'toggle']);
 }
 public static function ids($uid=0){
  $uid=$uid?:get_current_user_id();if(!$uid)return [];
  $ids=get_user_meta($uid,self::KEY,true);
  return is_array($ids)?array_values(array_unique(array_filter(array_map('absint',$ids)))):[];
 }
 public static function button_shortcode($atts){
  $atts=shortcode_atts(['id'=>get_the_ID()],$atts);
  return self::button(absint($atts['id']));
 }
 public static function button($id){
  if(!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')return '';
  if(!is_user_logged_in())return '<a class="nd-save-link" href="'.esc_url(ndvn_account_login_url(get_permalink($id),$id)).'">♡ Lưu tin (đăng nhập)</a>';
  $saved=in_array($id,self::ids(),true);
  $out='<form class="nd-save-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
  $out.='<input type="hidden" name="action" value="nd_toggle_favorite"><input type="hidden" name="nd_property_id" value="'.esc_attr($id).'">';
  $out.=wp_nonce_field('nd_toggle_favorite_'.$id,'nd_fav_nonce',true,false);
  $out.='<button class="nd-save-link" type="submit" aria-label="'.esc_attr($saved?'Bỏ lưu tin':'Lưu tin').'">'.esc_html($saved?'♥ Đã lưu':'♡ Lưu tin').'</button></form>';
  return $out;
 }
 /** Sau khi khách chủ động bấm Lưu tin rồi đăng nhập, lưu đúng tin đó (không cần bấm lại). */
 public static function save_after_auth($uid,$id){
  $uid=absint($uid);$id=absint($id);
  if(!$uid||!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')return false;
  $ids=self::ids($uid);
  if(in_array($id,$ids,true))return true;
  if(count($ids)>=200)return false;
  $ids[]=$id;
  update_user_meta($uid,self::KEY,array_values(array_unique($ids)));
  return true;
 }
 public static function toggle(){
  if(!is_user_logged_in())wp_die('Yêu cầu đăng nhập.',403);
  $id=isset($_POST['nd_property_id'])?absint($_POST['nd_property_id']):0;
  $nonce=isset($_POST['nd_fav_nonce'])&&is_string($_POST['nd_fav_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_fav_nonce'])):'';
  if(!$id||!wp_verify_nonce($nonce,'nd_toggle_favorite_'.$id)||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')wp_die('Yêu cầu không hợp lệ.',403);
  $ids=self::ids();$was_saved=in_array($id,$ids,true);
  if($was_saved)$ids=array_values(array_diff($ids,[$id]));
  elseif(count($ids)<200)$ids[]=$id;
  else wp_die('Giới hạn tối đa 200 tin đã lưu.',400);
  update_user_meta(get_current_user_id(),self::KEY,$ids);
  $url=wp_get_referer();
  $fallback=get_permalink($id);
  if(!$url||!wp_validate_redirect($url,false))$url=$fallback;
  wp_safe_redirect($url);exit;
 }
 public static function page(){
  if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(ndvn_account_login_url(home_url('/tin-yeu-thich/'))).'">đăng nhập</a> để xem tin đã lưu.</p>';
  $ids=self::ids();
  if(!$ids)return '<section class="nd-panel"><h2>Tin đã lưu</h2><p>Chưa có tin đã lưu.</p></section>';
  $posts=get_posts(['post_type'=>'nd_property','post_status'=>'publish','post__in'=>$ids,'orderby'=>'post__in','posts_per_page'=>200]);
  ob_start();echo '<section class="nd-panel"><h2>Tin đã lưu</h2><div class="nd-grid">';
  foreach($posts as $post){$GLOBALS['post']=$post;setup_postdata($post);if(function_exists('nd_card'))nd_card();else echo '<p><a href="'.esc_url(get_permalink($post)).'">'.esc_html(get_the_title($post)).'</a></p>';}
  wp_reset_postdata();echo '</div></section>';return ob_get_clean();
 }
}
NhaDep_AI_Favorites::boot();
