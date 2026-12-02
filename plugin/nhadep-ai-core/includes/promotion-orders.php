<?php
/** Manual-payment single-use promotion. No unverified payment ever activates a listing. */
if (!defined('ABSPATH'))exit;
final class NhaDep_AI_Promotion_Orders {
 const CPT='nd_promo_order';
 const PACKAGES=[
  'boost48'=>['label'=>'Đẩy tin 48 giờ','price'=>49000,'kind'=>'boost','duration'=>172800],
  'refresh'=>['label'=>'Làm mới một lần','price'=>19000,'kind'=>'refresh','duration'=>0],
 ];
 public static function plans(){return class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::plans('promo'):self::PACKAGES;}
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_shortcode('nd_promotion_packages',[__CLASS__,'packages']);
  add_shortcode('nd_promotion_orders',[__CLASS__,'orders']);
  add_action('admin_post_nd_create_promo',[__CLASS__,'create']);
  add_action('admin_post_nd_decide_promo',[__CLASS__,'decide']);
  add_action('add_meta_boxes_'.self::CPT,[__CLASS__,'box_register']);
 }
 public static function register(){register_post_type(self::CPT,['labels'=>['name'=>'Đơn đẩy/làm mới tin','singular_name'=>'Đơn quảng bá tin'],'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'supports'=>['title'],'menu_icon'=>'dashicons-arrow-up-alt','capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);}
 private static function owns($id,$uid){return $id>0 && get_post_type($id)==='nd_property' && get_post_status($id)==='publish' && (int)get_post_field('post_author',$id)===$uid;}
 private static function redirect($code){wp_safe_redirect(add_query_arg('nd_promo_notice',$code,home_url('/mua-luot-day-tin/')));exit;}
 public static function packages(){
  if(!is_user_logged_in())return '<section class="nd-panel nd-gdt-login"><h2>Mua lượt đẩy / làm mới tin</h2><p>Đăng nhập để chọn tin cần đẩy hoặc làm mới.</p><a class="nd-gdt-btn" href="'.esc_url(function_exists('ndvn_account_login_url')?ndvn_account_login_url(home_url('/mua-luot-day-tin/')):home_url('/dang-nhap/')).'">Đăng nhập</a></section>'; /* redesign-goi-day-tin */
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>100,'fields'=>'ids','no_found_rows'=>true]);
  ob_start();echo '<section class="nd-panel nd-promo nd-gdt-form"><h2>Mua lượt đẩy / làm mới tin</h2><p class="nd-gdt-lead">Đơn chờ đối soát thủ công. Chỉ khi admin xác nhận tiền thực nhận, lượt quảng bá mới có hiệu lực. Không có thanh toán QR tự động.</p>';
  $message=isset($_GET['nd_promo_notice'])&&is_scalar($_GET['nd_promo_notice'])?sanitize_key(wp_unslash($_GET['nd_promo_notice'])):'';
  foreach(['created'=>'Đã tạo đơn. Xem mã đơn và chờ xác nhận thanh toán.','invalid'=>'Yêu cầu không hợp lệ.','duplicate'=>'Tin này đã có đơn cùng loại đang chờ.'] as $key=>$label)if($key===$message)echo '<p class="nd-alert" role="status">'.esc_html($label).'</p>';
  if(!$q->posts){echo '<p>Chưa có tin công khai đủ điều kiện.</p></section>';return ob_get_clean();}
  echo '<form class="nd-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_create_promo">';wp_nonce_field('nd_create_promo_'.get_current_user_id(),'nd_promo_nonce');
  echo '<label>Chọn tin<select required name="nd_property"><option value="">Chọn tin</option>';
  $pre=isset($_GET['listing'])?absint($_GET['listing']):0;if(!in_array($pre,array_map('intval',$q->posts),true))$pre=0; /* fix-qa: ?listing=ID preselects the user's own public listing */
  foreach($q->posts as $id)echo '<option value="'.(int)$id.'"'.selected($pre,(int)$id,false).'>'.esc_html(get_the_title($id)).' (#'.(int)$id.')</option>';
  /* redesign-goi-day-tin: package <select> shown as radio cards (same name, values, first one preselected like the select) */
  echo '</select></label><fieldset class="nd-gdt-picks"><legend>Quyền lợi</legend>';$first=true;
  foreach((class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::active('promo'):self::plans()) as $code=>$pkg){$kind=(string)($pkg['kind']??'');$hours=(int)round(((int)($pkg['duration']??0))/3600);$hint=$kind==='refresh'?'Đưa tin lên đầu danh sách một lần':($hours>0?'Ưu tiên hiển thị trong '.$hours.' giờ':'');echo '<label class="nd-gdt-pick"><input type="radio" required name="nd_package" value="'.esc_attr($code).'"'.($first?' checked':'').'><span class="nd-gdt-pick-body"><b>'.esc_html($pkg['label']).'</b>'.($hint?'<small>'.esc_html($hint).'</small>':'').'</span><span class="nd-gdt-pick-price">'.esc_html(number_format_i18n($pkg['price'])).'đ</span></label>';$first=false;}
  echo '</fieldset><button type="submit" class="nd-gdt-cta">Tạo đơn yêu cầu</button></form><p class="nd-gdt-foot"><a href="'.esc_url(home_url('/don-quang-ba-cua-toi/')).'">Xem đơn của tôi</a> · <a href="'.esc_url(home_url('/combo-day-tin/')).'">Combo tiết kiệm hơn</a></p></section>';return ob_get_clean();
 }
 public static function create(){
  $uid=get_current_user_id();$nonce=isset($_POST['nd_promo_nonce'])&&is_scalar($_POST['nd_promo_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_promo_nonce'])):'';
  if(!$uid||!wp_verify_nonce($nonce,'nd_create_promo_'.$uid))wp_die('Yêu cầu không hợp lệ',403);
  $id=isset($_POST['nd_property'])?absint($_POST['nd_property']):0;$code=isset($_POST['nd_package'])&&is_scalar($_POST['nd_package'])?sanitize_key(wp_unslash($_POST['nd_package'])):'';
  if(!isset(self::plans()[$code])||empty(self::plans()[$code]['enabled'])||!self::owns($id,$uid))self::redirect('invalid');
  /* fix-qa: atomic per user+listing+package lock around check-then-insert; redirect() exits, the shutdown hook releases the lock */
  $lock='nd_promo_order_lock_'.$uid.'_'.$id.'_'.$code;if(!NhaDep_AI_Commerce_Experience::lock($lock))self::redirect('duplicate');
  $pending=get_posts(['post_type'=>self::CPT,'post_status'=>'private','fields'=>'ids','posts_per_page'=>1,'cache_results'=>false,'meta_query'=>[['key'=>'_nd_promo_owner','value'=>$uid],['key'=>'_nd_promo_property','value'=>$id],['key'=>'_nd_promo_package','value'=>$code],['key'=>'_nd_promo_status','value'=>'pending']]]);
  if($pending){NhaDep_AI_Commerce_Experience::unlock($lock);self::redirect('duplicate');}
  $order=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Yêu cầu quảng bá '.current_time('Y-m-d H:i').' – #'.$id],true);
  if(is_wp_error($order)||!$order){NhaDep_AI_Commerce_Experience::unlock($lock);self::redirect('invalid');}
  foreach(['owner'=>$uid,'property'=>$id,'package'=>$code,'price'=>self::plans()[$code]['price'],'duration'=>(int)(self::plans()[$code]['duration']??0),'status'=>'pending','code'=>'NDPROMO-'.$order] as $k=>$v)update_post_meta($order,'_nd_promo_'.$k,$v);
  NhaDep_AI_Commerce_Experience::unlock($lock); /* fix-qa */
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Đơn quảng bá đang chờ đối soát','Đã tạo yêu cầu quảng bá tin. Vui lòng kiểm tra mã đơn.',home_url('/don-quang-ba-cua-toi/'));
  wp_mail(get_option('admin_email'),'Đơn đẩy tin mới','Có đơn quảng bá #'.$order.' đang chờ đối soát.');self::redirect('created');
 }
 public static function orders(){
  if(!is_user_logged_in())return '<section class="nd-panel nd-gdt-login"><h2>Đơn quảng bá tin</h2><p>Đăng nhập để xem các đơn đẩy và làm mới tin của bạn.</p><a class="nd-gdt-btn" href="'.esc_url(function_exists('ndvn_account_login_url')?ndvn_account_login_url(home_url('/don-quang-ba-cua-toi/')):home_url('/dang-nhap/')).'">Đăng nhập</a></section>'; /* redesign-goi-day-tin */
  $q=new WP_Query(['post_type'=>self::CPT,'post_status'=>'private','author'=>get_current_user_id(),'posts_per_page'=>50]);
  $labels=['pending'=>'Chờ đối soát','approved'=>'Đã kích hoạt','rejected'=>'Đã từ chối'];
  ob_start();echo '<section class="nd-panel nd-promo-orders nd-gdt-orders"><h2>Đơn quảng bá tin</h2><p class="nd-gdt-lead">Chuyển khoản đúng số tiền và nội dung của từng đơn. Quyền lợi có hiệu lực sau khi nhân viên đối soát tiền thực nhận.</p>';
  if(!$q->have_posts())echo '<div class="nd-gdt-empty"><p>Chưa có đơn quảng bá.</p><a class="nd-gdt-btn" href="'.esc_url(home_url('/mua-luot-day-tin/')).'">Mua lượt đẩy tin</a></div>'; /* redesign-goi-day-tin */
  while($q->have_posts()){$q->the_post();$id=get_the_ID();$code=(string)get_post_meta($id,'_nd_promo_package',true);$status=(string)get_post_meta($id,'_nd_promo_status',true);
   echo '<article class="nd-order-item nd-gdt-order"><div class="nd-gdt-order-main"><strong>'.esc_html(get_post_meta($id,'_nd_promo_code',true)).'</strong><p>'.esc_html(get_the_title((int)get_post_meta($id,'_nd_promo_property',true))).'</p><small>'.esc_html(self::plans()[$code]['label']??$code).' · '.esc_html(get_the_date('d/m/Y',$id)).'</small></div><div class="nd-gdt-order-side"><span class="nd-gdt-amount">'.number_format((int)get_post_meta($id,'_nd_promo_price',true),0,',','.')./* fix-qa: vi-VN */'đ</span><span class="nd-gdt-chip is-'.esc_attr($status?:'unknown').'">'.esc_html($labels[$status]??'Không xác định').'</span></div></article>'; /* redesign-goi-day-tin */
   if($status==='pending'&&class_exists('NhaDep_AI_Commerce_Experience'))echo NhaDep_AI_Commerce_Experience::payment_box((string)get_post_meta($id,'_nd_promo_code',true)?:'NDPROMO-'.$id,(int)get_post_meta($id,'_nd_promo_price',true)); /* fix-qa (B3) */
  }wp_reset_postdata();echo '</section>';return ob_get_clean();
 }
 public static function box_register(){add_meta_box('nd_promo_verify','Đối soát quảng bá (thủ công)',[__CLASS__,'box'],self::CPT,'normal','high');}
 public static function box($post){
  if(!(current_user_can('manage_options') || current_user_can('nd_review_payments')))return;
  $id=$post->ID;$kind=(string)get_post_meta($id,'_nd_promo_package',true);$status=(string)get_post_meta($id,'_nd_promo_status',true);
  echo '<p>Mã đơn: '.esc_html(get_post_meta($id,'_nd_promo_code',true)).' · Tin #'.(int)get_post_meta($id,'_nd_promo_property',true).' · Giá: '.number_format_i18n((int)get_post_meta($id,'_nd_promo_price',true)).' đ</p><p>'.esc_html(self::plans()[$kind]['label']??$kind).' · Trạng thái: '.esc_html($status).'</p>';
  if($status!=='pending'){echo '<p>Đơn đã xử lý. Không được xác nhận lại.</p>';return;}
  echo '<p><strong>Chỉ duyệt sau khi đã đối soát tiền thực nhận.</strong></p>';
  foreach(['approve'=>'Đã nhận tiền – kích hoạt','reject'=>'Từ chối'] as $decision=>$label){
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_decide_promo"><input type="hidden" name="nd_order" value="'.(int)$id.'"><input type="hidden" name="nd_decision" value="'.esc_attr($decision).'">';wp_nonce_field('nd_decide_promo_'.$id,'nd_promo_decision_nonce');echo '<button type="submit" class="button '.($decision==='approve'?'button-primary':'').'">'.esc_html($label).'</button></form>';
  }
 }
 public static function decide(){
  if(!(current_user_can('manage_options') || current_user_can('nd_review_payments')))wp_die('Không đủ quyền',403);
  $id=isset($_POST['nd_order'])?absint($_POST['nd_order']):0;
  $nonce=isset($_POST['nd_promo_decision_nonce'])&&is_scalar($_POST['nd_promo_decision_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_promo_decision_nonce'])):'';
  $decision=isset($_POST['nd_decision'])&&is_scalar($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';
  if(!$id||get_post_type($id)!==self::CPT||!wp_verify_nonce($nonce,'nd_decide_promo_'.$id)||!in_array($decision,['approve','reject'],true))wp_die('Yêu cầu không hợp lệ',403);
  // Atomic option insert guards concurrent requests by two administrators (wp_options.option_name is unique).
  /* fix-qa (B5): timestamped atomic lock, released on every exit path (stale locks >2 min are taken over); status re-read from DB under the lock */
  $lock='nd_promo_decision_lock_'.$id;
  if(!NhaDep_AI_Commerce_Experience::lock($lock))wp_die('Đơn đang được xử lý, vui lòng thử lại sau ít phút.',409);
  wp_cache_delete($id,'post_meta');
  $status=(string)get_post_meta($id,'_nd_promo_status',true);
  if($status!=='pending'){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Đơn đã xử lý.',409);}
  $uid=(int)get_post_meta($id,'_nd_promo_owner',true);$property=(int)get_post_meta($id,'_nd_promo_property',true);$code=(string)get_post_meta($id,'_nd_promo_package',true);
  /* fix-qa: only an approval needs an eligible listing; reject is always possible */
  if($decision==='approve'&&(!isset(self::plans()[$code])||!$uid||!self::owns($property,$uid))){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Tin không còn đủ điều kiện (đã ẩn hoặc không còn thuộc người đặt). Chưa kích hoạt; bạn có thể từ chối đơn hoặc chờ tin hiển thị lại.',409);}
  if($decision==='approve'){
   $now=time();
   $kind=(string)(self::plans()[$code]['kind']??($code==='boost48'?'boost':'refresh')); /* fix-qa: decide by package kind, not only the 'boost48' key */
   if($kind==='boost'){
    $current=(int)get_post_meta($property,'_nd_paid_boost_until',true);
    update_post_meta($property,'_nd_paid_boost_until',max($now,$current)+max(1,(int)get_post_meta($id,'_nd_promo_duration',true)?: (int)self::plans()[$code]['duration']));
   }else update_post_meta($property,'_nd_last_refreshed',$now);
   if(class_exists('NhaDep_AI_Listing_Actions'))NhaDep_AI_Listing_Actions::record($property,'paid_'.$code);
  }
  update_post_meta($id,'_nd_promo_status',$decision==='approve'?'approved':'rejected');
  update_post_meta($id,'_nd_promo_handled_by',get_current_user_id());update_post_meta($id,'_nd_promo_handled_at',current_time('mysql',true));
  NhaDep_AI_Commerce_Experience::unlock($lock);
  /* fix-qa: distinct reject text */
  if($uid&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$decision==='approve'?'Đã kích hoạt quảng bá':'Yêu cầu quảng bá bị từ chối',$decision==='approve'?'Quyền lợi quảng bá đã được áp dụng cho tin của bạn.':'Đơn chưa được duyệt. Vui lòng liên hệ hỗ trợ nếu bạn đã chuyển khoản.',home_url('/don-quang-ba-cua-toi/'));
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments&nd_result=promo_'.($decision==='approve'?'approved':'rejected').'&nd_code='.rawurlencode((string)get_post_meta($id,'_nd_promo_code',true)?:'NDPROMO-'.$id)));exit; /* fix-qa: specific result message */
 }
}
NhaDep_AI_Promotion_Orders::boot();
