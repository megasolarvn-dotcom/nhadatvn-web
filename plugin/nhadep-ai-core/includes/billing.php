<?php
/** Manual bank-transfer VIP orders. Never automatically confirms payment. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Billing {
 const CPT='nd_vip_order';
 const PACKAGES=['vip7'=>['label'=>'VIP 7 ngày','price'=>99000,'days'=>7], 'vip30'=>['label'=>'VIP 30 ngày','price'=>299000,'days'=>30]];
 static function plans(){return class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::plans('vip'):self::PACKAGES;}
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_shortcode('nd_vip_packages',[__CLASS__,'packages']);
  add_shortcode('nd_my_orders',[__CLASS__,'orders']);
  add_action('admin_post_nd_vip_order',[__CLASS__,'create']);
  add_action('admin_post_nd_vip_decide',[__CLASS__,'decide']);
  add_action('add_meta_boxes_'.self::CPT,[__CLASS__,'meta_box']);
  add_filter('manage_'.self::CPT.'_posts_columns',[__CLASS__,'columns']);
  add_action('manage_'.self::CPT.'_posts_custom_column',[__CLASS__,'column'],10,2);
 }
 static function register(){register_post_type(self::CPT,['label'=>'Đơn VIP (đối soát)','public'=>false,'show_ui'=>true,'show_in_rest'=>false,'exclude_from_search'=>true,'publicly_queryable'=>false,'menu_icon'=>'dashicons-money-alt','supports'=>['title'],'capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);}
 static function is_vip($id){$expires=(int)get_post_meta($id,'_nd_vip_expires',true);return get_post_type($id)==='nd_property' && get_post_status($id)==='publish' && $expires>time();}
 static function clean_status($id){$state=get_post_meta($id,'_nd_order_status',true);return in_array($state,['pending','approved','rejected'],true)?$state:'pending';}
 static function money($v){return number_format((int)$v,0,',','.').'đ';} /* fix-qa: vi-VN separators like the payment box */ /* redesign-goi-day-tin: vi-VN "99.000đ" */
 /* redesign-goi-day-tin: shared status chip for order lists */
 static function chip($status,$label){return '<span class="nd-gdt-chip is-'.esc_attr($status?:'unknown').'">'.esc_html($label).'</span>';}
 static function packages(){
  if(!is_user_logged_in())return '<section class="nd-panel nd-gdt-login"><h2>Đăng ký tin VIP</h2><p>Đăng nhập để chọn tin và gói VIP. Tin VIP được ưu tiên hiển thị sau khi đơn được đối soát.</p><a class="nd-gdt-btn" href="'.esc_url(ndvn_account_login_url(home_url('/dang-ky-vip/'))).'">Đăng nhập</a></section>'; /* redesign-goi-day-tin */
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>100,'no_found_rows'=>true,'fields'=>'ids']);
  $ids=$q->posts;ob_start();echo '<section class="nd-panel nd-vip nd-gdt-form"><h2>Đăng ký tin VIP</h2><p class="nd-gdt-lead">Gửi yêu cầu, chuyển khoản theo hướng dẫn của đơn vị vận hành và chờ quản trị viên đối soát thủ công. Chưa tự động thanh toán hoặc kích hoạt VIP.</p>';
  if(isset($_GET['nd_order_notice'])){ $notice=sanitize_key(wp_unslash($_GET['nd_order_notice']));$msgs=['created'=>'Đã tạo yêu cầu VIP. Vui lòng xem đơn hàng và hướng dẫn thanh toán.','invalid'=>'Yêu cầu không hợp lệ.','duplicate'=>'Bạn đang có đơn chờ duyệt cho tin này.'];if(isset($msgs[$notice]))echo '<p class="nd-alert" role="status">'.esc_html($msgs[$notice]).'</p>';}
  if(!$ids){echo '<p>Bạn cần có ít nhất một tin đã công khai trước khi đăng ký VIP.</p></section>';return ob_get_clean();}
  echo '<form class="nd-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_vip_order">';wp_nonce_field('nd_vip_order_'.get_current_user_id(),'nd_vip_nonce');
  $pre=isset($_GET['listing'])?absint($_GET['listing']):0;if(!in_array($pre,array_map('intval',$ids),true))$pre=0; /* fix-qa: ?listing=ID preselects the user's own public listing */
  echo '<label>Chọn tin của bạn<select required name="nd_property"><option value="">Chọn tin</option>';foreach($ids as $id)echo '<option value="'.esc_attr($id).'"'.selected($pre,(int)$id,false).'>'.esc_html(get_the_title($id)).' (#'.(int)$id.')</option>';echo '</select></label>';
  /* redesign-goi-day-tin: package <select> shown as radio cards (same name, values, first one preselected like the select) */
  echo '<fieldset class="nd-gdt-picks"><legend>Gói VIP</legend>';$first=true;foreach((class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::active('vip'):self::plans()) as $code=>$package){$days=(int)($package['days']??0);echo '<label class="nd-gdt-pick"><input type="radio" required name="nd_package" value="'.esc_attr($code).'"'.($first?' checked':'').'><span class="nd-gdt-pick-body"><b>'.esc_html($package['label']).'</b>'.($days>0?'<small>Tin nổi bật trong '.$days.' ngày</small>':'').'</span><span class="nd-gdt-pick-price">'.esc_html(self::money($package['price'])).'</span></label>';$first=false;}echo '</fieldset><button type="submit" class="nd-gdt-cta">Tạo yêu cầu VIP</button></form><p class="nd-gdt-foot"><a href="'.esc_url(home_url('/don-vip-cua-toi/')).'">Xem đơn VIP của tôi</a></p></section>';return ob_get_clean();
 }
 static function create(){
  $uid=get_current_user_id();$nonce=isset($_POST['nd_vip_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_vip_nonce'])):'';
  if(!$uid||!wp_verify_nonce($nonce,'nd_vip_order_'.$uid))wp_die('Yêu cầu không hợp lệ.',403);
  $id=isset($_POST['nd_property'])?absint($_POST['nd_property']):0;$code=isset($_POST['nd_package'])?sanitize_key(wp_unslash($_POST['nd_package'])):'';
  if(!isset(self::plans()[$code]) || empty(self::plans()[$code]['enabled']) || get_post_type($id)!=='nd_property' || get_post_status($id)!=='publish' || (int)get_post_field('post_author',$id)!==$uid)self::redirect('invalid');
  /* fix-qa: atomic per user+listing lock around check-then-insert; redirect() exits, the shutdown hook releases the lock */
  $lock='nd_vip_order_lock_'.$uid.'_'.$id;if(!NhaDep_AI_Commerce_Experience::lock($lock))self::redirect('duplicate');
  $pending=new WP_Query(['post_type'=>self::CPT,'post_status'=>'private','posts_per_page'=>1,'no_found_rows'=>true,'fields'=>'ids','cache_results'=>false,'meta_query'=>[['key'=>'_nd_order_owner','value'=>$uid],['key'=>'_nd_order_property','value'=>$id],['key'=>'_nd_order_status','value'=>'pending']]]);
  if($pending->have_posts()){NhaDep_AI_Commerce_Experience::unlock($lock);self::redirect('duplicate');}
  $package=self::plans()[$code];$order=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Đơn VIP '.current_time('Y-m-d H:i').' – tin #'.$id],true);
  if(is_wp_error($order)){NhaDep_AI_Commerce_Experience::unlock($lock);self::redirect('invalid');}
  foreach(['owner'=>$uid,'property'=>$id,'package'=>$code,'price'=>$package['price'],'days'=>$package['days'],'status'=>'pending'] as $key=>$value)update_post_meta($order,'_nd_order_'.$key,$value);
  update_post_meta($order,'_nd_order_code','NDVIP-'.$order);NhaDep_AI_Commerce_Experience::unlock($lock);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Đã tạo đơn VIP','Đơn VIP đang chờ đối soát. Xem mã đơn và hướng dẫn thanh toán.',home_url('/don-vip-cua-toi/'));
  wp_mail(get_option('admin_email'),'Có đơn VIP chờ đối soát','Đơn #'.$order.' cho tin #'.$id.'. Kiểm tra chứng từ thanh toán trước khi duyệt.');
  self::redirect('created');
 }
 static function redirect($notice){wp_safe_redirect(add_query_arg('nd_order_notice',$notice,home_url('/dang-ky-vip/')));exit;}
 static function orders(){
  if(!is_user_logged_in())return '<section class="nd-panel nd-gdt-login"><h2>Đơn VIP của tôi</h2><p>Đăng nhập để xem trạng thái các đơn VIP của bạn.</p><a class="nd-gdt-btn" href="'.esc_url(function_exists('ndvn_account_login_url')?ndvn_account_login_url(home_url('/don-vip-cua-toi/')):home_url('/dang-nhap/')).'">Đăng nhập</a></section>'; /* redesign-goi-day-tin */
  $uid=get_current_user_id();$q=new WP_Query(['post_type'=>self::CPT,'post_status'=>'private','author'=>$uid,'posts_per_page'=>30,'orderby'=>'date','order'=>'DESC']);
  ob_start();echo '<section class="nd-panel nd-orders nd-gdt-orders"><h2>Đơn VIP của tôi</h2><p class="nd-gdt-lead">Chuyển khoản đúng số tiền và nội dung của từng đơn. VIP được kích hoạt sau khi nhân viên đối soát tiền thực nhận.</p>';
  if(!$q->have_posts())echo '<div class="nd-gdt-empty"><p>Chưa có đơn VIP.</p><a class="nd-gdt-btn" href="'.esc_url(home_url('/dang-ky-vip/')).'">Đăng ký tin VIP</a></div>'; /* redesign-goi-day-tin */
  while($q->have_posts()){$q->the_post();$id=get_the_ID();$property=(int)get_post_meta($id,'_nd_order_property',true);$code=get_post_meta($id,'_nd_order_code',true);$price=(int)get_post_meta($id,'_nd_order_price',true);$package=get_post_meta($id,'_nd_order_package',true);$status=self::clean_status($id);
   $labels=['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'];
   echo '<article class="nd-order-item nd-gdt-order"><div class="nd-gdt-order-main"><strong>'.esc_html($code).'</strong><p>'.esc_html(get_the_title($property)).'</p><small>'.esc_html(self::plans()[$package]['label']??$package).' · '.esc_html(get_the_date('d/m/Y',$id)).'</small></div><div class="nd-gdt-order-side"><span class="nd-gdt-amount">'.esc_html(self::money($price)).'</span>'.self::chip($status,$labels[$status]).'</div></article>'; /* redesign-goi-day-tin */
   if($status==='pending'&&class_exists('NhaDep_AI_Commerce_Experience'))echo NhaDep_AI_Commerce_Experience::payment_box($code?:'NDVIP-'.$id,$price); /* fix-qa (B3): payment instructions in the pending order */
  }wp_reset_postdata();echo '</section>';return ob_get_clean();
 }
 static function meta_box(){add_meta_box('nd_order_payment','Đối soát và kích hoạt thủ công',[__CLASS__,'box'],self::CPT,'normal','high');}
 static function box($post){$id=$post->ID;$uid=(int)get_post_meta($id,'_nd_order_owner',true);$property=(int)get_post_meta($id,'_nd_order_property',true);$status=self::clean_status($id);$code=(string)get_post_meta($id,'_nd_order_code',true);$price=(int)get_post_meta($id,'_nd_order_price',true);
  echo '<p>Mã đơn: <strong>'.esc_html($code).'</strong></p><p>Người mua: '.esc_html((string)$uid).' · Tin: <a href="'.esc_url(get_edit_post_link($property)).'">#'.(int)$property.'</a> · Số tiền: '.esc_html(self::money($price)).'</p><p>Trạng thái: <strong>'.esc_html($status).'</strong></p>';
  if($status!=='pending'){echo '<p>Đơn đã xử lý. Không thể duyệt lần hai.</p>';return;}
  if(!(current_user_can('manage_options') || current_user_can('nd_review_payments')))return;
  echo '<p><strong>Chỉ duyệt sau khi đã đối soát tiền thực nhận.</strong> Việc chọn duyệt sẽ kích hoạt VIP ngay.</p>';
  foreach(['approve'=>'Xác nhận đã thu tiền và kích hoạt VIP','reject'=>'Từ chối đơn'] as $action=>$label){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_vip_decide"><input type="hidden" name="nd_order" value="'.(int)$id.'"><input type="hidden" name="nd_decision" value="'.esc_attr($action).'">';wp_nonce_field('nd_vip_decide_'.$id,'nd_vip_decision_nonce');echo '<button type="submit" class="button '.($action==='approve'?'button-primary':'').'">'.esc_html($label).'</button></form>';}
 }
 static function decide(){
  if(!(current_user_can('manage_options') || current_user_can('nd_review_payments')))wp_die('Không đủ quyền.',403);
  $id=isset($_POST['nd_order'])?absint($_POST['nd_order']):0;$nonce=isset($_POST['nd_vip_decision_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_vip_decision_nonce'])):'';$decision=isset($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';
  if(!$id || get_post_type($id)!==self::CPT || !wp_verify_nonce($nonce,'nd_vip_decide_'.$id)||!in_array($decision,['approve','reject'],true))wp_die('Yêu cầu không hợp lệ.',403);
  /* fix-qa (B5): timestamped atomic lock, released on every exit path; status re-read from DB under the lock */
  $lock='nd_vip_decision_lock_'.$id;
  if(!NhaDep_AI_Commerce_Experience::lock($lock))wp_die('Đơn đang được xử lý, vui lòng thử lại sau ít phút.',409);
  wp_cache_delete($id,'post_meta');
  if(self::clean_status($id)!=='pending'){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Đơn đã được xử lý.',409);}
  $uid=(int)get_post_meta($id,'_nd_order_owner',true);$property=(int)get_post_meta($id,'_nd_order_property',true);$pkg=get_post_meta($id,'_nd_order_package',true);
  /* fix-qa: only an approval needs a valid listing; a reject must always be possible so the order cannot stay stuck */
  if($decision==='approve'&&(!$uid || !isset(self::plans()[$pkg]) || get_post_type($property)!=='nd_property' || (int)get_post_field('post_author',$property)!==$uid)){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Dữ liệu đơn hàng không hợp lệ (tin không còn thuộc người đặt). Chưa kích hoạt VIP; có thể từ chối đơn.',400);}
  if($decision==='approve'){
   $now=time();$old=(int)get_post_meta($property,'_nd_vip_expires',true);$days=(int)get_post_meta($id,'_nd_order_days',true);if($days<1)$days=(int)self::plans()[$pkg]['days'];$expires=max($now,$old)+$days*DAY_IN_SECONDS;
   update_post_meta($property,'_nd_vip_expires',$expires);
   update_post_meta($id,'_nd_order_vip_expires',$expires);
  }
  update_post_meta($id,'_nd_order_status',$decision==='approve'?'approved':'rejected');update_post_meta($id,'_nd_order_decided_by',get_current_user_id());update_post_meta($id,'_nd_order_decided_at',current_time('mysql',true));
  NhaDep_AI_Commerce_Experience::unlock($lock);
  if($uid&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$decision==='approve'?'Đơn VIP đã được duyệt':'Đơn VIP bị từ chối',$decision==='approve'?'Gói VIP của bạn đã được kích hoạt.':'Vui lòng liên hệ bộ phận hỗ trợ để kiểm tra.',home_url('/don-vip-cua-toi/'));
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments&nd_result=vip_'.($decision==='approve'?'approved':'rejected').'&nd_code='.rawurlencode((string)get_post_meta($id,'_nd_order_code',true)?:'NDVIP-'.$id)));exit; /* fix-qa: specific result message */
 }
 static function columns($cols){$cols['nd_bill_status']='Trạng thái';$cols['nd_bill_price']='Số tiền';return $cols;}
 static function column($col,$id){if($col==='nd_bill_status')echo esc_html(self::clean_status($id));if($col==='nd_bill_price')echo esc_html(self::money(get_post_meta($id,'_nd_order_price',true)));}
}
NhaDep_AI_Billing::boot();
