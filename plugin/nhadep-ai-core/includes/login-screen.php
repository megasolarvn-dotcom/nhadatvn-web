<?php
/**
 * 3.30 Giao diện trang wp-login.php (Quên mật khẩu, Kiểm tra email, Đặt mật khẩu mới…)
 * theo nhận diện NHADATVN.VN. Chỉ đổi giao diện + chữ, không đổi luồng đăng nhập/đặt lại mật khẩu.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Login_Screen {
 static function boot(){
  add_action('login_enqueue_scripts',[__CLASS__,'css']);
  add_filter('login_headerurl',function(){return home_url('/');});
  add_filter('login_headertext',function(){return 'NHADATVN.VN – Nhà đất Việt Nam';});
  add_filter('login_display_language_dropdown','__return_false');
  add_filter('login_message',[__CLASS__,'intro']);
  add_filter('login_body_class',function($c,$a){$c[]='ndvn-login';$c[]='ndvn-login-'.sanitize_html_class($a);return $c;},10,2);
  add_filter('gettext',[__CLASS__,'text'],20,3);
  // Liên kết "Đăng nhập" ở các trang quên/đặt lại mật khẩu → trang đăng nhập của web
  add_filter('login_url',function($url,$redirect){
   if(($GLOBALS['pagenow']??'')!=='wp-login.php'||!in_array(self::action(),['lostpassword','retrievepassword','rp','resetpass','checkemail'],true))return $url;
   $u=home_url('/dang-nhap/');return $redirect?add_query_arg('nd_return',rawurlencode($redirect),$u):$u;},10,2);
  add_action('login_footer',[__CLASS__,'help']);
  add_filter('shake_error_codes','__return_empty_array');
 }
 static function action(){
  $a=isset($_REQUEST['action'])&&is_string($_REQUEST['action'])?sanitize_key($_REQUEST['action']):'login';
  if(!empty($_GET['checkemail']))$a='checkemail';
  return $a;
 }
 static function intro($m){
  $a=self::action();
  $map=[
   'lostpassword'=>['🔑','Quên mật khẩu?','Nhập email hoặc tên đăng nhập của bạn. Chúng tôi sẽ gửi đường link để đặt mật khẩu mới.'],
   'retrievepassword'=>['🔑','Quên mật khẩu?','Nhập email hoặc tên đăng nhập của bạn. Chúng tôi sẽ gửi đường link để đặt mật khẩu mới.'],
   'checkemail'=>['📩','Kiểm tra hộp thư','Nếu thông tin đúng, email có đường link đặt lại mật khẩu đã được gửi tới bạn. Mở email và bấm vào link để tiếp tục.'],
   'rp'=>['🔒','Đặt mật khẩu mới','Nhập mật khẩu mới cho tài khoản của bạn. Nên dùng ít nhất 8 ký tự, có chữ và số.'],
   'resetpass'=>['✅','Đặt mật khẩu mới','Nhập mật khẩu mới cho tài khoản của bạn.'],
  ];
  if(!isset($map[$a]))return $m;
  [$i,$h,$p]=$map[$a];
  // Bỏ khung hướng dẫn mặc định của WordPress (đã có lời dẫn mới bên dưới)
  return '<div class="ndvn-lg-head"><span class="ndvn-lg-ico" aria-hidden="true">'.$i.'</span><h2>'.esc_html($h).'</h2><p>'.esc_html($p).'</p></div>';
 }
 static function text($t,$orig,$dom){
  if($dom!=='default'||($GLOBALS['pagenow']??'')!=='wp-login.php')return $t;
  static $m=null;
  if($m===null)$m=[
   'Username or Email Address'=>'Email hoặc tên đăng nhập',
   'Get New Password'=>'Gửi link đặt lại mật khẩu',
   'Log in'=>'Đăng nhập',
   'Register'=>'Đăng ký',
   'New password'=>'Mật khẩu mới',
   'Save Password'=>'Lưu mật khẩu mới',
   'Generate Password'=>'Tạo mật khẩu ngẫu nhiên',
   'Check your email for the confirmation link, then visit the <a href="%s">login page</a>.'=>'Không thấy email? Hãy xem cả mục <b>Thư rác / Spam</b>, rồi quay lại <a href="%s">trang đăng nhập</a> sau khi đặt mật khẩu mới.',
   'Your password has been reset.'=>'Đã đổi mật khẩu thành công.',
   '<strong>Error:</strong> There is no account with that username or email address.'=>'<strong>Không tìm thấy tài khoản</strong> với email hoặc tên đăng nhập này. Hãy kiểm tra lại chính tả, hoặc <a href="'.esc_url(home_url('/dang-ky/')).'">đăng ký tài khoản mới</a>.',
   '<strong>Error:</strong> Please enter a username or email address.'=>'<strong>Bạn chưa nhập</strong> email hoặc tên đăng nhập.',
   '<strong>Error:</strong> The email could not be sent. Your site may not be correctly configured to send emails. <a href="%s">Get support for resetting your password</a>.'=>'<strong>Chưa gửi được email.</strong> Hệ thống gửi thư đang gặp sự cố, vui lòng thử lại sau ít phút hoặc liên hệ NHADATVN.VN để được hỗ trợ.<!-- %s -->',
   '<strong>Error:</strong> Your password reset link appears to be invalid. Please request a new link below.'=>'<strong>Link đặt lại mật khẩu không hợp lệ.</strong> Vui lòng yêu cầu link mới bên dưới.',
   '<strong>Error:</strong> Your password reset link has expired. Please request a new link below.'=>'<strong>Link đặt lại mật khẩu đã hết hạn.</strong> Vui lòng yêu cầu link mới bên dưới.',
  ];
  return $m[$orig]??$t;
 }
 static function help(){
  $a=self::action();
  if(!in_array($a,['lostpassword','retrievepassword','checkemail'],true))return;
  echo '<div class="ndvn-lg-help"><b>Lưu ý</b><ul><li>Email có thể vào mục <b>Thư rác / Spam</b> hoặc <b>Quảng cáo</b>.</li><li>Link đặt lại mật khẩu chỉ dùng được 1 lần và có hạn 24 giờ.</li><li>Đăng ký bằng số điện thoại mà chưa có email? Liên hệ NHADATVN.VN để được hỗ trợ.</li></ul></div>';
 }
 static function css(){
  $logo=esc_url(get_template_directory_uri().'/nhadatvn-logo.png');
  $css=<<<CSS
html{background:#eef5f6}
body.ndvn-login{background:#eef5f6 linear-gradient(180deg,#0c2945 0,#104c62 210px,#eef5f6 210px) no-repeat;font-family:Inter,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;color:#183146;min-height:100vh;padding:48px 0 0;margin:0}
body.ndvn-login #login{width:440px;max-width:calc(100% - 32px);margin:0 auto 24px;padding:34px 34px 26px;background:#fff;border-radius:22px;box-shadow:0 22px 60px #0b273322;border:1px solid #e0e9ef;box-sizing:border-box}
body.ndvn-login h1{margin:0 0 22px}
body.ndvn-login h1 a{background:url("$logo") center/contain no-repeat;width:210px;height:41px;margin:0 auto;display:block}
.ndvn-lg-head{text-align:center;margin:0 0 20px}
.ndvn-lg-ico{display:inline-flex;align-items:center;justify-content:center;width:58px;height:58px;border-radius:50%;background:#e7f6f4;font-size:27px;margin-bottom:12px}
.ndvn-lg-head h2{font-size:26px;line-height:1.25;margin:0 0 8px;color:#102b42;font-weight:800;letter-spacing:-.4px}
.ndvn-lg-head p{font-size:15px;line-height:1.6;color:#5d7282;margin:0}
body.ndvn-login form{margin:0;padding:0;border:0;box-shadow:none;background:none;overflow:visible}
body.ndvn-login form p,body.ndvn-login .user-pass1-wrap,body.ndvn-login .user-pass2-wrap{margin:0 0 16px}
body.ndvn-login label{font-size:14px;font-weight:700;color:#263c4f;display:block;margin-bottom:7px}
body.ndvn-login input[type=text],body.ndvn-login input[type=email],body.ndvn-login input[type=password]{width:100%;height:52px;border:1px solid #cddde4;border-radius:12px;padding:12px 15px;font-size:16px;color:#183146;background:#fff;box-shadow:none;margin:0 0 16px!important;box-sizing:border-box}
body.ndvn-login input[type=text]:focus,body.ndvn-login input[type=password]:focus{border-color:#008e83;box-shadow:0 0 0 3px #008e8326;outline:0}
body.ndvn-login .wp-pwd{position:relative}
body.ndvn-login .wp-pwd .button.wp-hide-pw{height:52px;top:0;right:4px;color:#007d74;background:none;border:0;box-shadow:none}
body.ndvn-login .submit,body.ndvn-login p.submit{margin:14px 0 0;padding:0;clear:both;float:none;text-align:center}
body.ndvn-login .button-primary,body.ndvn-login #wp-submit{float:none;width:100%;height:52px;border:0;border-radius:12px;background:#008e83;color:#fff;font-size:16px;font-weight:800;box-shadow:none;text-shadow:none;cursor:pointer;transition:background .15s}
body.ndvn-login .button-primary:hover,body.ndvn-login #wp-submit:hover{background:#006e68}
body.ndvn-login .button-primary:focus{box-shadow:0 0 0 3px #008e8340}
body.ndvn-login .reset-pass-submit{display:flex;flex-direction:column-reverse;gap:10px}
body.ndvn-login .reset-pass-submit .button:not(.button-primary){float:none;width:100%;height:44px;border-radius:12px;border:1px solid #cddde4;background:#fff;color:#263c4f;font-weight:700}
body.ndvn-login .description.indicator-hint{font-size:13px;color:#667b89;margin:0 0 14px}
body.ndvn-login #pass-strength-result{border-radius:8px;margin:8px 0 0;width:100%;box-sizing:border-box}
body.ndvn-login .message,body.ndvn-login .notice,body.ndvn-login #login_error{margin:0 0 18px;padding:13px 15px;border:0;border-left:4px solid #008e83;border-radius:12px;background:#eef8f7;box-shadow:none;font-size:14px;line-height:1.6;color:#183146}
body.ndvn-login #login_error,body.ndvn-login .notice-error{border-left-color:#d94c3d;background:#fdf0ee}
body.ndvn-login .message a,body.ndvn-login #login_error a{color:#007d74;font-weight:700}
body.ndvn-login.ndvn-login-checkemail form{display:none}
body.ndvn-login #nav,body.ndvn-login #backtoblog{margin:0;padding:0;text-align:center;font-size:14px}
body.ndvn-login #nav{border-top:1px solid #e4ebef;padding-top:18px;margin-top:22px;color:#a7b6c0}
body.ndvn-login #nav a,body.ndvn-login #backtoblog a{color:#007d74;font-weight:700;text-decoration:none}
body.ndvn-login #backtoblog{margin-top:12px}
body.ndvn-login #backtoblog a{color:#667b89;font-weight:600}
body.ndvn-login #nav a:hover,body.ndvn-login #backtoblog a:hover{text-decoration:underline;color:#006e68}
.ndvn-lg-help{width:440px;max-width:calc(100% - 32px);margin:0 auto 18px!important;display:block;padding:16px 20px!important;background:#fff;border:1px solid #e0e9ef;border-radius:16px;font-size:13.5px;line-height:1.6;color:#4f6676;box-sizing:border-box}
.ndvn-lg-help b{color:#263c4f}
.ndvn-lg-help ul{margin:6px 0 0;padding-left:18px}
body.ndvn-login .privacy-policy-page-link{margin:6px 0 30px;text-align:center}
body.ndvn-login .privacy-policy-page-link a{color:#7b8f9c;font-size:13px}
@media (max-width:480px){body.ndvn-login{background:#eef5f6 linear-gradient(180deg,#0c2945 0,#104c62 150px,#eef5f6 150px) no-repeat}body.ndvn-login #login{margin:28px auto 20px;padding:26px 20px 22px;border-radius:18px}.ndvn-lg-head h2{font-size:23px}body.ndvn-login h1 a{width:180px;height:35px}}
CSS;
  echo '<style id="ndvn-login-css">'.$css.'</style>';
 }
}
NDVN_Login_Screen::boot();
