<?php
/**
 * 3.31 Gửi email qua SMTP (Gmail, email tên miền…) để email quên mật khẩu/thông báo tới được hộp thư.
 * Cài trong Điều hành → Email. Mật khẩu chỉ nhập trong trang quản trị, không hiển thị lại.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_SMTP {
 const OPT='ndvn_smtp';
 static function boot(){
  add_action('phpmailer_init',[__CLASS__,'mailer'],99);
  add_filter('wp_mail_from',[__CLASS__,'from'],99);
  add_filter('wp_mail_from_name',[__CLASS__,'from_name'],99);
  add_filter('ndvn_ops_tabs',function($t){$t['email']='Email';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['email']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['email']='mail';return $s;});
  add_action('ndvn_ops_tab_email',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_smtp',[__CLASS__,'act']);
 }
 static function o(){return wp_parse_args((array)get_option(self::OPT,[]),['on'=>0,'host'=>'','port'=>587,'secure'=>'tls','user'=>'','pass'=>'','from'=>'','name'=>'NHADATVN.VN']);}
 static function active(){$o=self::o();return $o['on']&&$o['host']&&$o['user']&&$o['pass'];}
 static function mailer($m){
  if(!self::active())return;$o=self::o();
  $m->isSMTP();$m->Host=$o['host'];$m->Port=(int)$o['port'];$m->SMTPAuth=true;
  $m->Username=$o['user'];$m->Password=$o['pass'];$m->SMTPSecure=in_array($o['secure'],['ssl','tls'],true)?$o['secure']:'';
  $m->SMTPAutoTLS=$o['secure']!=='';$m->Timeout=20;$m->CharSet='UTF-8';
  if(!$m->Sender)$m->Sender=self::from('');
 }
 static function from($f){if(!self::active())return $f;$o=self::o();return is_email($o['from'])?$o['from']:$o['user'];}
 static function from_name($n){if(!self::active())return $n;$o=self::o();return $o['name']?:$n;}
 static function act(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_smtp','_ndsmtp'))wp_die('Không có quyền.',403);
  $do=sanitize_key($_POST['do']??'save');$o=self::o();$msg='saved';
  if($do==='save'){
   $preset=sanitize_key($_POST['preset']??'');
   $o['on']=empty($_POST['on'])?0:1;
   $o['host']=sanitize_text_field(wp_unslash($_POST['host']??''));$o['port']=max(1,min(65535,absint($_POST['port']??587)));
   $o['secure']=in_array($_POST['secure']??'',['tls','ssl',''],true)?$_POST['secure']:'tls';
   if($preset==='gmail'){$o['host']='smtp.gmail.com';$o['port']=587;$o['secure']='tls';}
   $o['user']=sanitize_text_field(wp_unslash($_POST['user']??''));
   $p=(string)wp_unslash($_POST['pass']??'');if($p!=='')$o['pass']=$o['host']==='smtp.gmail.com'?str_replace(' ','',$p):$p;
   $o['from']=sanitize_email(wp_unslash($_POST['from']??''));$o['name']=sanitize_text_field(wp_unslash($_POST['name']??'NHADATVN.VN'));
   update_option(self::OPT,$o,false);
  } elseif($do==='forget'){$o['pass']='';$o['on']=0;update_option(self::OPT,$o,false);$msg='forgot';}
  elseif($do==='test'){
   $to=wp_get_current_user()->user_email;$err='';
   $cb=function($e)use(&$err){$err=is_wp_error($e)?$e->get_error_message():'lỗi';};add_action('wp_mail_failed',$cb);
   $ok=wp_mail($to,'Thử gửi email từ NHADATVN.VN','Nếu bạn nhận được thư này, web đã gửi email thành công ('.wp_date('H:i d/m/Y').').');
   remove_action('wp_mail_failed',$cb);
   $msg=$ok?'test_ok':'test_fail';if(!$ok)set_transient('ndvn_smtp_err_'.get_current_user_id(),mb_substr(preg_replace('/[^\s@<>]+@[^\s@<>]+/','[email]',wp_strip_all_tags($err)),0,300),300);
  }
  wp_safe_redirect(add_query_arg('ndsmtp',$msg,NhaDep_AI_Operations::page_url('email')));exit;
 }
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();$st=get_option('ndvn_mail_stat',[]);
  $flash=['saved'=>'Đã lưu cài đặt.','forgot'=>'Đã xóa mật khẩu SMTP, web quay về cách gửi mặc định.','test_ok'=>'Đã gửi thư thử tới email của bạn. Hãy kiểm tra hộp thư (cả mục Spam).','test_fail'=>'Gửi thử KHÔNG thành công: '.(string)get_transient('ndvn_smtp_err_'.get_current_user_id())];
  $f=sanitize_key($_GET['ndsmtp']??'');$me=wp_get_current_user()->user_email;
  echo '<div class="nd-ops-panel ndsmtp"><h3>✉️ Email gửi đi</h3>';
  if(isset($flash[$f]))echo '<p class="ndsmtp-flash '.($f==='test_fail'?'bad':'').'">'.esc_html($flash[$f]).'</p>';
  echo '<p>Trạng thái: <b>'.(self::active()?'Đang gửi qua SMTP ('.esc_html($o['host']).')':'Đang gửi bằng máy chủ hosting (dễ bị Gmail chặn hoặc vào Spam)').'</b><br><small>Hôm nay: '.(int)($st['ok']??0).' thư đã đưa đi, '.(int)($st['fail']??0).' lỗi.</small></p>';
  echo '<details class="ndsmtp-help" '.(self::active()?'':'open').'><summary>Cách lấy "Mật khẩu ứng dụng" Gmail (5 phút)</summary><ol><li>Dùng 1 tài khoản Gmail riêng cho web (vd nhadatvn.vn@gmail.com) – không nên dùng Gmail cá nhân.</li><li>Bật <b>Xác minh 2 bước</b> cho Gmail đó: myaccount.google.com → Bảo mật.</li><li>Vào <b>myaccount.google.com/apppasswords</b>, đặt tên "NHADATVN", bấm Tạo → Google hiện 16 chữ cái.</li><li>Dán 16 chữ đó vào ô "Mật khẩu" dưới đây (không phải mật khẩu Gmail thường), bấm Lưu rồi Gửi thử.</li></ol></details>';
  $u=esc_url(admin_url('admin-post.php'));$n=wp_nonce_field('ndvn_smtp','_ndsmtp',true,false);
  echo '<form method="post" action="'.$u.'" class="ndsmtp-form" autocomplete="off">'.$n.'<input type="hidden" name="action" value="ndvn_smtp"><input type="hidden" name="do" value="save">'
   .'<label class="ndsmtp-on"><input type="checkbox" name="on" value="1" '.checked($o['on'],1,false).'> Bật gửi qua SMTP</label>'
   .'<label>Loại<select name="preset"><option value="gmail" '.selected($o['host'],'smtp.gmail.com',false).'>Gmail (smtp.gmail.com)</option><option value="custom" '.($o['host']&&$o['host']!=='smtp.gmail.com'?'selected':'').'>Khác (email tên miền, Brevo…)</option></select></label>'
   .'<div class="ndsmtp-custom"><label>Máy chủ SMTP<input name="host" value="'.esc_attr($o['host']).'" placeholder="mail.nhadatvn.vn"></label><label>Cổng<input name="port" type="number" value="'.(int)$o['port'].'"></label><label>Mã hóa<select name="secure"><option value="tls" '.selected($o['secure'],'tls',false).'>TLS (587)</option><option value="ssl" '.selected($o['secure'],'ssl',false).'>SSL (465)</option><option value="" '.selected($o['secure'],'',false).'>Không</option></select></label></div>'
   .'<label>Tài khoản email gửi<input name="user" type="email" value="'.esc_attr($o['user']).'" placeholder="nhadatvn.vn@gmail.com" autocomplete="off"></label>'
   .'<label>Mật khẩu (Gmail: mật khẩu ứng dụng 16 chữ)<input name="pass" type="password" value="" placeholder="'.($o['pass']?'•••••••• đã lưu – để trống nếu không đổi':'').'" autocomplete="new-password"></label>'
   .'<label>Tên người gửi<input name="name" value="'.esc_attr($o['name']).'"></label>'
   .'<label>Email người gửi (để trống = giống tài khoản)<input name="from" type="email" value="'.esc_attr($o['from']).'"></label>'
   .'<button class="button button-primary">Lưu cài đặt</button></form>';
  echo '<div class="ndsmtp-row"><form method="post" action="'.$u.'">'.$n.'<input type="hidden" name="action" value="ndvn_smtp"><input type="hidden" name="do" value="test"><button class="button">Gửi thư thử tới '.esc_html($me).'</button></form>';
  if($o['pass'])echo '<form method="post" action="'.$u.'" onsubmit="return confirm(\'Xóa mật khẩu SMTP?\')">'.$n.'<input type="hidden" name="action" value="ndvn_smtp"><input type="hidden" name="do" value="forget"><button class="button">Xóa mật khẩu SMTP</button></form>';
  echo '</div></div><style>.ndsmtp-form{display:grid;gap:10px;max-width:520px;margin:12px 0}.ndsmtp-form label{display:grid;gap:4px;font-weight:600;font-size:14px}.ndsmtp-form label.ndsmtp-on{display:flex;gap:8px;align-items:center}.ndsmtp-form input:not([type=checkbox]),.ndsmtp-form select{height:40px;border:1px solid #cddde4;border-radius:9px;padding:0 10px;font-size:15px}.ndsmtp-custom{display:grid;gap:10px}.ndsmtp-form:has(select[name=preset] option[value=gmail]:checked) .ndsmtp-custom{display:none}.ndsmtp-row{display:flex;gap:8px;flex-wrap:wrap}.ndsmtp-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}.ndsmtp-flash.bad{background:#fdecea;color:#b42318}.ndsmtp-help{background:#f6faf9;border-radius:10px;padding:8px 12px;margin:8px 0}.ndsmtp-help summary{font-weight:700;cursor:pointer}.ndsmtp-help ol{margin:8px 0 0 18px;font-size:14px;line-height:1.6}</style>';
 }
}
NDVN_SMTP::boot();
