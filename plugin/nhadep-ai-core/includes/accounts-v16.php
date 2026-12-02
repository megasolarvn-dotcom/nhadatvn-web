<?php
if(!defined('ABSPATH'))exit;
final class NhaDep_AI_Accounts_V16 {
 static function boot(){
  add_shortcode('nd_register',[__CLASS__,'registration']);add_shortcode('nd_login',[__CLASS__,'login']);
  add_action('admin_post_nopriv_nd_login',[__CLASS__,'process_login']);add_action('admin_post_nd_login',[__CLASS__,'process_login']);add_action('admin_post_nopriv_nd_register',[__CLASS__,'create']);add_action('admin_post_nd_change_profile',[__CLASS__,'change_profile']);add_filter('the_content',[__CLASS__,'ensure_auth_page'],25);add_shortcode('nd_profile_settings',[__CLASS__,'profile_settings']);
  add_action('show_user_profile',[__CLASS__,'admin_field']);add_action('edit_user_profile',[__CLASS__,'admin_field']);
  add_action('personal_options_update',[__CLASS__,'save_admin']);add_action('edit_user_profile_update',[__CLASS__,'save_admin']);
 }
 static function ensure_auth_page($content){
  // No synthetic injection when the page already contains shortcode or rendered form.
  if(!is_main_query()||!in_the_loop()||!is_singular('page'))return $content;
  $page=get_queried_object();if(!$page||!isset($page->post_content))return $content;
  foreach(['dang-ky'=>'nd_register','dang-nhap'=>'nd_login'] as $slug=>$shortcode){
   if(!is_page($slug))continue;
   if(has_shortcode($page->post_content,$shortcode)||strpos($page->post_content,'<!-- wp:shortcode -->')!==false)return $content;
   // Avoid duplicating forms already rendered by page builder/other content filters.
   if(strpos($content,'nd-auth-layout')!==false||strpos($content,'nd-register-shell')!==false||strpos($content,'name="nd_register"')!==false)return $content;
   return $content.do_shortcode('['.$shortcode.']');
  }
  return $content;
 }
 static function login(){
  static $rendered=false;if($rendered)return ''; $rendered=true;
  if(is_user_logged_in())return '<section class="nd-auth-complete"><h2>Bạn đã đăng nhập</h2><p>Mở bảng điều khiển để quản lý tin và tài khoản.</p><a class="nd-btn" href="'.esc_url(home_url('/quan-ly-moi-gioi/')).'">Vào tài khoản</a></section>';
  $return_url=ndvn_safe_return_url(isset($_GET['nd_return'])&&is_scalar($_GET['nd_return'])?wp_unslash($_GET['nd_return']):'');
  $notice=isset($_GET['nd_login_error'])?sanitize_key(wp_unslash($_GET['nd_login_error'])):'';
  $messages=['invalid'=>'Thông tin đăng nhập chưa đúng. Vui lòng kiểm tra email hoặc tên đăng nhập và mật khẩu.','missing'=>'Vui lòng nhập tên đăng nhập và mật khẩu.','expired'=>'Phiên biểu mẫu đã hết hạn. Vui lòng thử lại.','slow'=>'Bạn đã thử đăng nhập quá nhiều lần. Vui lòng thử lại sau.'];
  $alert=isset($messages[$notice])?'<div class="nd-alert nd-auth-error" role="alert" aria-live="polite">'.esc_html($messages[$notice]).'</div>':'';
  $form='<form name="loginform" id="loginform" action="'.esc_url(admin_url('admin-post.php')).'" method="post">'
    .'<input type="hidden" name="action" value="nd_login">'.wp_nonce_field('nd_login','nd_login_nonce',true,false)
    .($return_url?'<input type="hidden" name="nd_return" value="'.esc_attr($return_url).'">':'')
    .'<p class="login-username"><label for="user_login">Email hoặc tên đăng nhập</label><input type="text" name="log" id="user_login" class="input" autocomplete="username" required maxlength="160"></p>'
    .'<p class="login-password"><label for="user_pass">Mật khẩu</label><input type="password" name="pwd" id="user_pass" class="input" autocomplete="current-password" required></p>'
    .'<p class="login-remember"><label><input name="rememberme" type="checkbox" value="forever"> Ghi nhớ đăng nhập</label></p>'
    .'<p class="login-submit"><input type="submit" name="wp-submit" class="button button-primary" value="Đăng nhập"></p></form>';
  $save_id=isset($_GET['nd_save_id'])?absint($_GET['nd_save_id']):0;
  if($save_id&&get_post_type($save_id)!=='nd_property')$save_id=0;
  if($save_id)$form=str_replace('<p class="login-username">','<input type="hidden" name="nd_save_id" value="'.(int)$save_id.'"><p class="login-username">',$form);
  $register_url=home_url('/dang-ky/');
  $params=[];if($return_url)$params['nd_return']=rawurlencode($return_url);if($save_id)$params['nd_save_id']=$save_id;
  if($params)$register_url=add_query_arg($params,$register_url);
  $register=esc_url($register_url);
  $lost=esc_url(wp_lostpassword_url(home_url('/dang-nhap/')));
  return '<div class="nd-auth-layout"><aside class="nd-auth-aside"><span class="nd-auth-tag">NHADATVN.VN · TÀI KHOẢN</span><h2>Chào mừng trở lại</h2><p>Một tài khoản để tìm nhà, đăng bán, cho thuê và quản lý khách hàng.</p><ul><li>Quản lý tin nhà đất của bạn</li><li>Lưu bất động sản yêu thích</li><li>Nhận thông báo và chăm sóc khách hàng</li></ul></aside><section class="nd-auth-card"><div class="nd-auth-logo"><img src="'.esc_url(get_template_directory_uri().'/nhadatvn-logo.png').'" alt="NHADATVN.VN" width="200" height="39" style="height:auto;max-width:200px"></div><h2>Đăng nhập</h2><p class="nd-auth-sub">Truy cập tài khoản bất động sản của bạn</p>'.$alert.$form.'<div class="nd-auth-links"><a href="'.$lost.'">Quên mật khẩu?</a><span>Chưa có tài khoản? <a href="'.$register.'">Đăng ký miễn phí</a></span></div></section></div>';
 }
 static function login_fail($code){
  if(in_array($code,['invalid','slow'],true))do_action('ndvn_login_failed',$code);
  $raw=isset($_POST['nd_return'])&&is_scalar($_POST['nd_return'])?wp_unslash($_POST['nd_return']):'';
  $return=ndvn_safe_return_url($raw);
  $url=home_url('/dang-nhap/');if($return)$url=add_query_arg('nd_return',rawurlencode($return),$url);
  $save_id=isset($_POST['nd_save_id'])?absint($_POST['nd_save_id']):0;
  if($save_id)$url=add_query_arg('nd_save_id',$save_id,$url);
  nocache_headers();wp_safe_redirect(add_query_arg('nd_login_error',$code,$url));exit;
 }
 static function process_login(){
  if(empty($_POST['nd_login_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_login_nonce'])),'nd_login'))self::login_fail('expired');
  if(is_user_logged_in()){
   $save_id=isset($_POST['nd_save_id'])?absint($_POST['nd_save_id']):0;
   if($save_id&&class_exists('NhaDep_AI_Favorites'))NhaDep_AI_Favorites::save_after_auth(get_current_user_id(),$save_id);
   wp_safe_redirect(ndvn_safe_return_url(isset($_POST['nd_return'])&&is_scalar($_POST['nd_return'])?wp_unslash($_POST['nd_return']):'')?:home_url('/quan-ly-moi-gioi/'));exit;
  }
  $username=isset($_POST['log'])?trim(sanitize_text_field(wp_unslash($_POST['log']))):'';
  $password=isset($_POST['pwd'])?(string)wp_unslash($_POST['pwd']):'';
  if($username===''||$password==='')self::login_fail('missing');
  // Giới hạn thử sai trên form công khai, không tiết lộ tài khoản có tồn tại.
  $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';
  $limit_key='nd_login_attempt_'.md5($ip.'|'.strtolower($username));
  if((int)get_transient($limit_key)>=5)self::login_fail('slow');
  $user=wp_signon(['user_login'=>$username,'user_password'=>$password,'remember'=>!empty($_POST['rememberme'])],is_ssl());
  if(is_wp_error($user)){
   set_transient($limit_key,(int)get_transient($limit_key)+1,15*MINUTE_IN_SECONDS);
   self::login_fail('invalid');
  }
  delete_transient($limit_key);
  $target=ndvn_safe_return_url(isset($_POST['nd_return'])&&is_scalar($_POST['nd_return'])?wp_unslash($_POST['nd_return']):'');
  $save_id=isset($_POST['nd_save_id'])?absint($_POST['nd_save_id']):0;
  if($save_id&&class_exists('NhaDep_AI_Favorites')&&NhaDep_AI_Favorites::save_after_auth((int)$user->ID,$save_id) && $target)$target=add_query_arg('nd_saved','1',$target);
  wp_safe_redirect($target?:home_url('/quan-ly-moi-gioi/'));exit;
 }
 static function profile_settings(){
  if(!is_user_logged_in())return '<p>Vui lòng đăng nhập để cập nhật mục đích sử dụng.</p>';
  $current=get_user_meta(get_current_user_id(),'nd_profile_type',true)?:'buyer';
  $options=['buyer'=>'Tìm mua / thuê','owner'=>'Chủ nhà / chủ đất','agent'=>'Môi giới bất động sản','developer'=>'Đại diện dự án','service_partner'=>'Đơn vị dịch vụ nhà đất'];
  $notice=isset($_GET['nd_profile_updated'])?'<p class="nd-alert" role="status">Đã cập nhật mục đích sử dụng.</p>':'';
  $out='<section class="nd-profile-settings"><h3>Mục đích sử dụng tài khoản</h3><p>Bạn có thể tìm, lưu tin và đăng bán/cho thuê dù chọn mục nào. Mục đích chỉ thay đổi các công cụ được gợi ý, không cấp quyền duyệt tin hay xác minh môi giới.</p>'.$notice.'<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_change_profile">'.wp_nonce_field('nd_change_profile','nd_nonce',true,false).'<label for="nd-account-purpose">Tôi chủ yếu sử dụng để</label><select id="nd-account-purpose" name="nd_profile">';
  foreach($options as $value=>$label)$out.='<option value="'.esc_attr($value).'" '.selected($current,$value,false).'>'.esc_html($label).'</option>';
  return $out.'</select><button type="submit">Lưu mục đích sử dụng</button></form></section>';
 }
 static function change_profile(){
  if(!is_user_logged_in()||empty($_POST['nd_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_nonce'])),'nd_change_profile'))wp_die('Yêu cầu không hợp lệ.',403);
  $profile=isset($_POST['nd_profile'])?sanitize_key(wp_unslash($_POST['nd_profile'])):'';
  if(!in_array($profile,['buyer','owner','agent','developer','service_partner'],true))wp_die('Mục đích sử dụng không hợp lệ.',400);
  update_user_meta(get_current_user_id(),'nd_profile_type',$profile);
  wp_safe_redirect(add_query_arg('nd_profile_updated','1',home_url('/quan-ly-moi-gioi/')).'#ndvn-profile-settings');exit;
 }
 static function registration(){
  static $rendered=false;if($rendered)return ''; $rendered=true;
  if(is_user_logged_in())return '<p>Bạn đã đăng nhập. <a href="'.esc_url(home_url('/quan-ly-moi-gioi/')).'">Vào dashboard</a></p>';
  ob_start();$error=isset($_GET['nd_error'])?sanitize_key(wp_unslash($_GET['nd_error'])):'';
  $errors=['invalid'=>'Thông tin không hợp lệ. Vui lòng kiểm tra các ô nhập.','email'=>'Email đã được sử dụng. Hãy đăng nhập hoặc khôi phục mật khẩu.','retry'=>'Không thể tạo tài khoản. Vui lòng thử lại.','slow'=>'Bạn vừa gửi yêu cầu. Vui lòng thử sau.','username'=>'Tên đăng nhập không hợp lệ. Hãy dùng 4–30 ký tự: a–z, 0–9, dấu chấm, gạch dưới hoặc gạch ngang.','username_taken'=>'Tên đăng nhập này đã được sử dụng. Vui lòng chọn tên khác.'];
  if(isset($errors[$error]))echo '<p class="nd-alert" role="alert">'.esc_html($errors[$error]).'</p>';
  ?><div class="nd-register-shell"><div class="nd-register-intro"><span class="nd-auth-tag">BẮT ĐẦU MIỄN PHÍ</span><h2>Một tài khoản, nhiều nhu cầu nhà đất</h2><p>Tìm mua, đăng bán hoặc cho thuê đều có thể dùng chung một tài khoản. Người đăng tin mới mặc định chờ kiểm duyệt.</p></div><form class="nd-form nd-auth-panel nd-register-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><h2>Tạo tài khoản</h2><p>Chỉ cần vài thông tin để bắt đầu.</p>
  <input type="hidden" name="action" value="nd_register"><?php wp_nonce_field('nd_register','nd_nonce'); ?>
  <?php $nd_return=ndvn_safe_return_url(isset($_GET['nd_return'])&&is_scalar($_GET['nd_return'])?wp_unslash($_GET['nd_return']):''); $nd_save=isset($_GET['nd_save_id'])?absint($_GET['nd_save_id']):0; if($nd_return): ?><input type="hidden" name="nd_return" value="<?php echo esc_attr($nd_return); ?>"><?php endif; if($nd_save): ?><input type="hidden" name="nd_save_id" value="<?php echo (int)$nd_save; ?>"><?php endif; ?>
  <label>Họ tên *<input required maxlength="100" name="nd_name" autocomplete="name"></label>
  <label>Tên đăng nhập *<input required name="nd_username" type="text" pattern="[a-z0-9._-]{4,30}" minlength="4" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="Ví dụ: nguyenvana"></label><p class="nd-field-help">Dùng 4–30 ký tự không dấu (a–z, 0–9, dấu chấm, _ hoặc -). Đây là tên tài khoản của bạn, không phải họ tên hiển thị.</p>
  <label>Email *<input required type="email" name="nd_email" autocomplete="email"></label><p class="nd-field-help">Bạn có thể đăng nhập bằng <strong>tên đăng nhập hoặc email</strong>.</p>
  <label>Mật khẩu *<input required type="password" minlength="10" name="nd_password" autocomplete="new-password"></label>
  <label>Mục đích sử dụng chính<select name="nd_profile"><option value="buyer">Khách tìm mua / thuê</option><option value="owner">Chủ nhà / chủ đất</option><option value="agent">Môi giới</option><option value="developer">Đại diện chủ dự án</option><option value="service_partner">Đơn vị cung cấp dịch vụ nhà đất</option></select></label>
  <label class="nd-consent"><input type="checkbox" value="1" name="nd_terms" required> Tôi đồng ý với điều khoản sử dụng và chính sách quyền riêng tư được công bố trên website.</label>
  <div class="nd-hp" aria-hidden="true"><label>Website<input name="nd_website" tabindex="-1" autocomplete="off"></label></div>
  <p class="nd-role-note"><?php if(class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open()): ?>Đăng tin miễn phí không giới hạn, tin không hết hạn.<?php else: ?>Tài khoản miễn phí được đăng tối đa <?php echo class_exists('NhaDep_AI_Commercial_Plans')?(int)NhaDep_AI_Commercial_Plans::free_limit():3; ?> tin đang hiển thị hoặc chờ duyệt.<?php endif; ?> Gửi kết nối môi giới cần lượt đã thanh toán hoặc do Admin cấp. Không tự cấp quyền duyệt tin hay xác minh.</p><button type="submit">Tạo tài khoản miễn phí</button><p>Đã có tài khoản? <a href="<?php echo esc_url(ndvn_account_login_url($nd_return,$nd_save)); ?>">Đăng nhập</a></p></form></div><?php return ob_get_clean();
 }
 static function fail($code){
  $url=home_url('/dang-ky/');$args=['nd_error'=>$code];
  $return=ndvn_safe_return_url(isset($_POST['nd_return'])&&is_scalar($_POST['nd_return'])?wp_unslash($_POST['nd_return']):'');
  $save=isset($_POST['nd_save_id'])?absint($_POST['nd_save_id']):0;
  if($return)$args['nd_return']=rawurlencode($return);
  if($save)$args['nd_save_id']=$save;
  wp_safe_redirect(add_query_arg($args,$url));exit;
 }
 static function create(){
  if(empty($_POST['nd_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_nonce'])),'nd_register')||!empty($_POST['nd_website'])||empty($_POST['nd_terms']))self::fail('invalid');
  $name=isset($_POST['nd_name'])?sanitize_text_field(wp_unslash($_POST['nd_name'])):'';
  $email=isset($_POST['nd_email'])?sanitize_email(wp_unslash($_POST['nd_email'])):'';
  $username=isset($_POST['nd_username'])?strtolower(trim((string)wp_unslash($_POST['nd_username']))):'';
  $password=isset($_POST['nd_password'])?(string)wp_unslash($_POST['nd_password']):'';
  $profile=isset($_POST['nd_profile'])?sanitize_key(wp_unslash($_POST['nd_profile'])):'buyer';
  if(mb_strlen($name)<2||!is_email($email)||strlen($password)<10||!in_array($profile,['buyer','owner','agent','developer','service_partner'],true))self::fail('invalid');
  if(!preg_match('/^[a-z0-9._-]{4,30}$/D',$username)||!validate_username($username))self::fail('username');
  if(username_exists($username))self::fail('username_taken');
  if(email_exists($email))self::fail('email');
  if(get_transient('nd_registration_'.md5(strtolower($email))))self::fail('slow');
  set_transient('nd_registration_'.md5(strtolower($email)),1,120);
  $user=wp_create_user($username,$password,$email);if(is_wp_error($user)){
   if($user->get_error_code()==='existing_user_login')self::fail('username_taken');
   if($user->get_error_code()==='existing_user_email')self::fail('email');
   self::fail('retry');
  }
  // Luôn tạo tài khoản quyền thấp nhất, bất kể cấu hình vai trò mặc định của WordPress.
  (new WP_User($user))->set_role('subscriber');
  wp_update_user(['ID'=>$user,'display_name'=>$name,'first_name'=>$name]);update_user_meta($user,'nd_profile_type',$profile);
  // No automatic approval of listings for new accounts; admin must opt-in per user.
  wp_set_current_user($user);wp_set_auth_cookie($user,true,is_ssl());
  $target=ndvn_safe_return_url(isset($_POST['nd_return'])&&is_scalar($_POST['nd_return'])?wp_unslash($_POST['nd_return']):'');
  $save_id=isset($_POST['nd_save_id'])?absint($_POST['nd_save_id']):0;
  if($save_id&&class_exists('NhaDep_AI_Favorites')&&NhaDep_AI_Favorites::save_after_auth($user,$save_id)&&$target)$target=add_query_arg('nd_saved','1',$target);
  wp_safe_redirect($target?:add_query_arg('nd_welcome','1',home_url('/quan-ly-moi-gioi/')).'#ndvn-profile-settings');exit;
 }
 static function admin_field($user){if(!current_user_can('manage_options'))return;
  $checked=get_user_meta($user->ID,'nd_auto_approve',true)==='1';
  echo '<h2>NHADATVN.VN – quyền đăng tin</h2><table class="form-table"><tr><th>Tự động duyệt tin mới</th><td><label><input type="checkbox" name="nd_auto_approve" value="1" '.checked($checked,true,false).'> Cho phép tài khoản này đăng tin mới không cần duyệt</label><p class="description">Chỉ admin được cấp. Không áp dụng tự động cho tài khoản mới đăng ký hoặc tin sửa lại.</p></td></tr></table>';
  wp_nonce_field('nd_user_approval_'.$user->ID,'nd_user_approval_nonce');
 }
 static function save_admin($id){
  if(!current_user_can('manage_options')||empty($_POST['nd_user_approval_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_user_approval_nonce'])),'nd_user_approval_'.$id))return;
  update_user_meta($id,'nd_auto_approve',!empty($_POST['nd_auto_approve'])?'1':'0');
 }
}
NhaDep_AI_Accounts_V16::boot();
