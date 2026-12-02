<?php
/** Private property-owner contacts and independently reviewed, paid verification requests. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Verification {
 const TYPE='nd_verify_request';
 const DEFAULT_FEE=199000; // Test tariff, editable by site administrator.
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('post_updated',[__CLASS__,'on_post_updated'],10,3);
  add_shortcode('nd_verify_request',[__CLASS__,'request_screen']);
  add_shortcode('nd_verification_admin',[__CLASS__,'admin_screen']);
  add_shortcode('nd_owner_contacts',[__CLASS__,'owner_screen']);
  add_action('admin_post_nd_request_verify',[__CLASS__,'request']);
  add_action('admin_post_nd_decide_verify',[__CLASS__,'decide']);
  add_action('admin_post_nd_verify_fee',[__CLASS__,'set_fee']);
 }
 static function register(){register_post_type(self::TYPE,['label'=>'Yêu cầu xác thực NHADEP','public'=>false,'show_ui'=>false,'supports'=>['title']]);}
 static function fee(){return max(0,(int)get_option('nd_verification_fee',self::DEFAULT_FEE));}
 static function can_review(){return current_user_can('manage_options')||current_user_can('nd_review_listings');}
 static function can_pay(){return current_user_can('manage_options')||current_user_can('nd_review_payments');}
 static function owner_fields($id=0){
  $name=$id?(string)get_post_meta($id,'_nd_private_owner_name',true):'';
  $phone=$id?(string)get_post_meta($id,'_nd_private_owner_phone',true):'';
  $note=$id?(string)get_post_meta($id,'_nd_private_owner_note',true):'';
  return '<fieldset class="nd-owner-private"><legend><strong>Liên hệ chủ bất động sản – chỉ người đăng xem</strong></legend><p>Đây là sổ liên hệ riêng để môi giới quản lý nguồn nhà, không xuất hiện trên trang tin công khai. Chỉ nhập khi đã được chủ nhà đồng ý lưu thông tin.</p><label>Họ tên chủ nhà<input name="nd_private_owner_name" maxlength="120" autocomplete="off" value="'.esc_attr($name).'"></label><label>SĐT chủ nhà<input name="nd_private_owner_phone" type="tel" maxlength="22" autocomplete="off" value="'.esc_attr($phone).'"></label><label>Ghi chú nguồn nhà<textarea name="nd_private_owner_note" rows="3" maxlength="1000">'.esc_textarea($note).'</textarea></label></fieldset>';
 }
 static function save_owner($id){
  if(get_post_type($id)!=='nd_property'||!is_user_logged_in()||(int)get_post_field('post_author',$id)!==get_current_user_id())return;
  foreach(['name'=>120,'phone'=>22,'note'=>1000] as $field=>$max){$key='nd_private_owner_'.$field;if(!isset($_POST[$key]))continue;$raw=wp_unslash($_POST[$key]);$val=$field==='note'?sanitize_textarea_field($raw):sanitize_text_field($raw);$val=mb_substr($val,0,$max);update_post_meta($id,'_nd_private_owner_'.$field,$val);}
 }
 static function owner_screen(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';
  $id=isset($_GET['nd_id'])?absint($_GET['nd_id']):0;
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','private'],'author'=>get_current_user_id(),'posts_per_page'=>100,'fields'=>'ids']);
  ob_start();echo '<section class="nd-verify-card"><h2>Sổ liên hệ chủ bất động sản</h2><p>Thông tin chỉ dành cho tài khoản đang quản lý tin. Không dùng để công khai hoặc chia sẻ khi chưa được phép.</p>';
  foreach($ids as $p){echo '<p><a href="'.esc_url(add_query_arg('nd_id',$p,home_url('/chu-nha-cua-toi/'))).'">'.esc_html(get_the_title($p)).'</a> · #'.(int)$p.'</p>';}
  if($id && in_array($id,$ids,true)){echo '<h3>'.esc_html(get_the_title($id)).'</h3>';foreach(['name'=>'Chủ nhà','phone'=>'Số điện thoại','note'=>'Ghi chú'] as $k=>$label){$value=get_post_meta($id,'_nd_private_owner_'.$k,true);echo '<p><b>'.esc_html($label).':</b> '.esc_html($value?:'Chưa nhập').'</p>';}echo '<a href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Sửa thông tin chủ nhà</a>';}echo '</section>';return ob_get_clean();
 }
 static function order_for($id){
  $orders=get_posts(['post_type'=>self::TYPE,'post_status'=>'private','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_verify_property','value'=>$id,'type'=>'NUMERIC']],'orderby'=>'date','order'=>'DESC']);return $orders?(int)$orders[0]:0;
 }
 static function request_screen(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>100,'fields'=>'ids']);
  ob_start();echo '<section class="nd-verify-card"><h2>Đăng ký kiểm tra và xác thực tin</h2><p><strong>Phí kiểm tra đề xuất:</strong> '.esc_html(number_format_i18n(self::fee())).' đ/tin. Thanh toán không đồng nghĩa tin được xác thực. Nếu tài liệu hoặc thông tin không đạt, tin sẽ không có nhãn xác thực.</p><p>Chỉ gửi tài liệu qua kênh bảo mật theo hướng dẫn của nhân viên; không đăng giấy tờ tùy thân, sổ đất lên phần mô tả công khai.</p>';
  if(isset($_GET['nd_verify_result']))echo '<p role="status">'.esc_html(sanitize_text_field(wp_unslash($_GET['nd_verify_result']))==='created'?'Đã tạo yêu cầu. Nhân viên sẽ liên hệ để hướng dẫn đối soát và kiểm tra.':'Không thể tạo yêu cầu. Kiểm tra trạng thái tin và thử lại.').'</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_request_verify">';wp_nonce_field('nd_request_verify','nd_verify_nonce');echo '<label>Chọn tin đã công khai<select name="nd_property" required><option value="">Chọn tin</option>';
  foreach($ids as $id)if(get_post_status($id)==='publish')echo '<option value="'.(int)$id.'">'.esc_html(get_the_title($id)).' (#'.(int)$id.')</option>';
  echo '</select></label><label><input type="checkbox" name="nd_truth" value="1" required> Tôi xác nhận thông tin cung cấp là đúng và đồng ý được liên hệ để kiểm tra hồ sơ, hiện trạng.</label><button type="submit">Gửi yêu cầu xác thực</button></form><h3>Yêu cầu gần đây</h3>';
  foreach($ids as $id){$order=self::order_for($id);if(!$order)continue;$status=get_post_meta($order,'_nd_verify_status',true);echo '<p>#'.(int)$id.' – '.esc_html(get_the_title($id)).': <strong>'.esc_html(self::label($status)).'</strong></p>';}
  echo '</section>';return ob_get_clean();
 }
 static function label($status){return ['pending_payment'=>'Chờ đối soát','pending_review'=>'Đã đối soát – chờ xác minh','verified'=>'Đã xác thực','rejected'=>'Không đạt xác thực','revoked'=>'Cần xác thực lại'][$status]??'Chưa xử lý';}
 static function request(){
  if(!is_user_logged_in()||empty($_POST['nd_verify_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_verify_nonce'])),'nd_request_verify'))wp_die('Yêu cầu không hợp lệ',403);
  $id=isset($_POST['nd_property'])?absint($_POST['nd_property']):0;
  if(!$id||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish'||(int)get_post_field('post_author',$id)!==get_current_user_id()||empty($_POST['nd_truth']))self::go('invalid');
  $existing=self::order_for($id);
  if($existing && in_array(get_post_meta($existing,'_nd_verify_status',true),['pending_payment','pending_review','verified'],true))self::go('invalid');
  $order=wp_insert_post(['post_type'=>self::TYPE,'post_status'=>'private','post_author'=>get_current_user_id(),'post_title'=>'Yêu cầu xác thực tin #'.$id],true);
  if(is_wp_error($order)||!$order)self::go('invalid');
  update_post_meta($order,'_nd_verify_property',$id);update_post_meta($order,'_nd_verify_fee',self::fee());update_post_meta($order,'_nd_verify_status','pending_payment');update_post_meta($order,'_nd_verify_history',[['at'=>current_time('mysql'),'by'=>get_current_user_id(),'action'=>'requested']]);
  self::go('created');
 }
 static function go($result){wp_safe_redirect(add_query_arg('nd_verify_result',$result,home_url('/dang-ky-xac-thuc/')));exit;}
 static function add_history($order,$action,$note=''){$hist=get_post_meta($order,'_nd_verify_history',true);if(!is_array($hist))$hist=[];$hist[]=['at'=>current_time('mysql'),'by'=>get_current_user_id(),'action'=>$action,'note'=>$note];update_post_meta($order,'_nd_verify_history',array_slice($hist,-30));}
 static function public_badge($id){
  if(get_post_status($id)!=='publish'||get_post_meta($id,'_nd_verified_status',true)!=='verified')return '';
  $exp=(int)get_post_meta($id,'_nd_verified_until',true);if(!$exp||$exp<time())return '';
  return '<span class="nd-verified-badge" title="Thông tin được NHADATVN.VN kiểm tra theo phạm vi công bố">✓ Tin đã xác thực</span>';
 }
 static function public_box($id){if(!self::public_badge($id))return '';
  $date=(int)get_post_meta($id,'_nd_verified_at',true);$scope=(string)get_post_meta($id,'_nd_verified_scope',true);
  return '<div class="nd-verified-box">'.self::public_badge($id).'<strong>Thông tin đã được NHADATVN.VN kiểm tra</strong><p>Ngày kiểm tra: '.esc_html($date?wp_date('d/m/Y',$date):'Không rõ').'. Phạm vi: '.esc_html($scope?:'Đối chiếu thông tin theo hồ sơ cung cấp').'.</p><p>Không thay thế thẩm định pháp lý, bảo đảm quyền sở hữu hoặc cam kết giá thị trường.</p></div>';
 }
 static function on_post_updated($id,$after,$before){if($after->post_type!=='nd_property')return;if($after->post_title!==$before->post_title||$after->post_content!==$before->post_content||($after->post_status!=='publish'&&$before->post_status==='publish'))self::invalidate($id);}
 static function invalidate($id){if(get_post_meta($id,'_nd_verified_status',true)!=='verified')return;update_post_meta($id,'_nd_verified_status','revoked');delete_post_meta($id,'_nd_verified_until');$order=self::order_for($id);if($order){update_post_meta($order,'_nd_verify_status','revoked');self::add_history($order,'revoked','Tin đã sửa; cần xem xét lại.');}}
 static function admin_screen(){
  if(!self::can_review()&&!self::can_pay())return '<p>Bạn không có quyền xử lý yêu cầu xác thực.</p>';
  $ids=get_posts(['post_type'=>self::TYPE,'post_status'=>'private','posts_per_page'=>100,'fields'=>'ids']);ob_start();echo '<div class="nd-verify-card"><h2>Điều hành xác thực bất động sản</h2><p>Phân tách hai công việc: nhân viên tài chính đối soát tiền thực nhận; nhân viên kiểm duyệt kiểm tra chứng cứ trước khi cấp nhãn.</p>';
  if(current_user_can('manage_options')){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_verify_fee">';wp_nonce_field('nd_verify_fee','nd_verify_nonce');echo '<label>Phí tiếp nhận xác thực (VNĐ)<input type="number" name="nd_fee" min="0" max="100000000" value="'.(int)self::fee().'" required></label><button type="submit">Lưu phí</button></form>';}
  if(isset($_GET['nd_verified_result']) && is_scalar($_GET['nd_verified_result'])){
   $results=['pending_review'=>'Đã ghi nhận đối soát. Hồ sơ đang chờ kiểm tra chứng cứ.','verified'=>'Đã cấp nhãn xác thực sau khi kiểm tra chứng cứ.','rejected'=>'Đã ghi nhận không đạt xác thực.'];
   $result=sanitize_key(wp_unslash($_GET['nd_verified_result']));
   if(isset($results[$result]))echo '<p class="nd-alert" role="status">'.esc_html($results[$result]).'</p>';
  }
  $errors=[]; $error='';
  if(isset($_GET['nd_verified_error']) && is_scalar($_GET['nd_verified_error'])){
   $errors=[
    'permission'=>'Tài khoản chưa được cấp quyền thực hiện thao tác này.',
    'wrong_status'=>'Trạng thái đơn đã thay đổi hoặc không phù hợp. Hãy tải lại danh sách để kiểm tra.',
    'not_public'=>'Tin đăng hiện không ở trạng thái công khai. Cần công khai/duyệt tin trước khi cấp xác thực.',
    'missing_checks'=>'Vui lòng đánh dấu đủ 3 mục kiểm tra chứng cứ sau khi đã đối chiếu thực tế.',
    'note_short'=>'Vui lòng nhập Ghi chú/phạm vi kiểm tra dài ít nhất 8 ký tự, mô tả đúng nội dung đã đối chiếu.',
    'bad_property'=>'Không tìm thấy tin bất động sản hợp lệ cho yêu cầu này.',
    'invalid_action'=>'Thao tác không hợp lệ. Hãy mở lại hồ sơ để xử lý.'
   ];
   $error=sanitize_key(wp_unslash($_GET['nd_verified_error']));
   if(isset($errors[$error]))echo '<p class="nd-alert nd-verify-error" role="alert" style="background:#fff1ed;color:#a12c20;border:1px solid #f4c6bf;padding:13px;border-radius:10px">'.esc_html($errors[$error]).'</p>';
  }
  foreach($ids as $order){$id=(int)get_post_meta($order,'_nd_verify_property',true);$status=get_post_meta($order,'_nd_verify_status',true);echo '<article id="nd-verify-order-'.(int)$order.'" class="nd-verify-card" style="scroll-margin-top:100px"><h3>#'.(int)$order.' – Tin #'.(int)$id.' · '.esc_html(get_the_title($id)).'</h3><p>Trạng thái: <strong>'.esc_html(self::label($status)).'</strong> · Phí: '.esc_html(number_format_i18n((int)get_post_meta($order,'_nd_verify_fee',true))).' đ</p>';
   if(isset($_GET['nd_verify_order']) && absint($_GET['nd_verify_order'])===$order && isset($errors[$error]))
    echo '<p class="nd-alert nd-verify-error" role="alert" style="background:#fff1ed;color:#a12c20;border:1px solid #f4c6bf;padding:13px;border-radius:10px">'.esc_html($errors[$error]).'</p>';
   if($status==='pending_payment'&&self::can_pay())self::decision_form($order,'paid','Đã đối soát tiền thực nhận');
   if($status==='pending_review'&&self::can_review()){
    echo '<p>Kiểm tra hồ sơ/đối chiếu hiện trạng trước khi duyệt. Không khẳng định “đúng giá thị trường” nếu không có báo cáo thẩm định độc lập.</p>';
    self::decision_form($order,'verify','Cấp nhãn xác thực',true);self::decision_form($order,'reject','Không đạt xác thực');
   }echo '</article>';
  }echo '</div>';return ob_get_clean();
 }
 static function decision_form($id,$decision,$label,$proof=false){
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="nd-verify-decision-form">'
      .'<input type="hidden" name="action" value="nd_decide_verify">'
      .'<input type="hidden" name="nd_order" value="'.(int)$id.'">'
      .'<input type="hidden" name="nd_decision" value="'.esc_attr($decision).'">';
  wp_nonce_field('nd_decide_verify_'.$id,'nd_verify_nonce');
  if($proof){
   echo '<p><strong>Chỉ chọn sau khi đã kiểm tra chứng cứ:</strong></p>';
   echo '<label><input type="checkbox" name="nd_evidence" value="1" required> Đã đối chiếu giấy tờ nguồn gốc/quyền đăng tin trong phạm vi được phép.</label>';
   echo '<label><input type="checkbox" name="nd_location_check" value="1" required> Đã đối chiếu địa chỉ, vị trí và đặc điểm với chứng cứ phù hợp.</label>';
   echo '<label><input type="checkbox" name="nd_consent_check" value="1" required> Đã kiểm tra người đăng có quyền cung cấp các thông tin và hình ảnh này.</label>';
  }
  echo '<label>Ghi chú/phạm vi kiểm tra'.($proof?' * (tối thiểu 8 ký tự)':'')
       .'<textarea name="nd_note" maxlength="1000" rows="3" '.($proof?'required minlength="8" placeholder="Ghi rõ nội dung và phạm vi chứng cứ đã kiểm tra"':'placeholder="Lý do, ghi chú khi từ chối (nếu có)"').'></textarea></label>';
  echo '<button type="submit">'.esc_html($label).'</button></form>';
 }
 private static function back_to_admin($order,$key,$kind='nd_verified_error'){
  $url=add_query_arg(['nd_tab'=>'verification','nd_verify_order'=>(int)$order,$kind=>sanitize_key($key)],home_url('/dieu-hanh/'));
  wp_safe_redirect($url.'#nd-verify-order-'.(int)$order,303);exit;
 }
 static function decide(){
  $order=isset($_POST['nd_order'])?absint($_POST['nd_order']):0;
  $decision=isset($_POST['nd_decision'])&&is_scalar($_POST['nd_decision'])?sanitize_key(wp_unslash($_POST['nd_decision'])):'';
  $nonce=isset($_POST['nd_verify_nonce'])&&is_scalar($_POST['nd_verify_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_verify_nonce'])):'';
  if(!$order||get_post_type($order)!==self::TYPE||!wp_verify_nonce($nonce,'nd_decide_verify_'.$order))wp_die('Biểu mẫu không hợp lệ hoặc đã hết phiên. Hãy quay lại Dashboard và tải lại trang.',403);
  $status=(string)get_post_meta($order,'_nd_verify_status',true);
  $id=(int)get_post_meta($order,'_nd_verify_property',true);
  $raw_note=isset($_POST['nd_note'])&&is_scalar($_POST['nd_note'])?wp_unslash($_POST['nd_note']):'';
  $note=mb_substr(trim(sanitize_textarea_field($raw_note)),0,1000);
  if(!in_array($decision,['paid','verify','reject'],true))self::back_to_admin($order,'invalid_action');
  if(($decision==='paid'&&!self::can_pay())||($decision!=='paid'&&!self::can_review()))self::back_to_admin($order,'permission');
  $expected=$decision==='paid'?'pending_payment':'pending_review';
  if($status!==$expected)self::back_to_admin($order,'wrong_status');
  if($decision==='verify'){
   if(!$id||get_post_type($id)!=='nd_property')self::back_to_admin($order,'bad_property');
   if(get_post_status($id)!=='publish')self::back_to_admin($order,'not_public');
   if(!isset($_POST['nd_evidence'],$_POST['nd_location_check'],$_POST['nd_consent_check'])
      ||$_POST['nd_evidence']!=='1'||$_POST['nd_location_check']!=='1'||$_POST['nd_consent_check']!=='1')self::back_to_admin($order,'missing_checks');
   if(mb_strlen($note,'UTF-8')<8)self::back_to_admin($order,'note_short');
  }
  $new=['paid'=>'pending_review','verify'=>'verified','reject'=>'rejected'][$decision];
  update_post_meta($order,'_nd_verify_status',$new);
  self::add_history($order,$decision,$note);
  if($new==='verified'){
   update_post_meta($id,'_nd_verified_status','verified');
   update_post_meta($id,'_nd_verified_at',time());
   update_post_meta($id,'_nd_verified_until',time()+90*DAY_IN_SECONDS);
   update_post_meta($id,'_nd_verified_scope',$note);
  }
  if($new==='rejected'){
   update_post_meta($id,'_nd_verified_status','rejected');
   delete_post_meta($id,'_nd_verified_until');
  }
  self::back_to_admin($order,$new,'nd_verified_result');
 }
 static function set_fee(){if(!current_user_can('manage_options')||empty($_POST['nd_verify_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_verify_nonce'])),'nd_verify_fee'))wp_die('Không đủ quyền',403);$fee=isset($_POST['nd_fee'])?absint($_POST['nd_fee']):self::DEFAULT_FEE;if($fee>100000000)wp_die('Giá không hợp lệ',400);update_option('nd_verification_fee',$fee,false);wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=verification'));exit;}
}
NhaDep_AI_Verification::boot();
