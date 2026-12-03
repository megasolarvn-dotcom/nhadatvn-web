<?php
/**
 * 3.29 An ninh: chống dò mật khẩu (wp-login, XML-RPC, REST), ẩn tên đăng nhập, header bảo mật,
 * tắt sửa code trong trang quản trị, báo ngay khi có quản trị viên mới, quét hằng ngày
 * (file PHP lạ trong uploads, file lõi WordPress bị sửa, file plugin/giao diện thay đổi).
 * Tab Điều hành → An ninh; GET /ndvn-agent/v1/security cho trợ lý AI.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Security {
 const LOG='ndvn_sec_log';const SCAN='ndvn_sec_scan';const HOOK='ndvn_sec_daily';
 const MAX=5;            // sai 5 lần / 15 phút → khóa
 static function boot(){
  // --- login brute force ---
  add_filter('authenticate',[__CLASS__,'gate'],99,3);
  add_action('wp_login_failed',[__CLASS__,'failed']);
  add_action('wp_login',[__CLASS__,'ok'],10,2);
  // chỉ che lỗi ở form ĐĂNG NHẬP; trang Quên mật khẩu / Đặt lại mật khẩu giữ thông báo thật (vd không gửi được email)
  add_filter('login_errors',function($m){$a=$_REQUEST['action']??'login';return in_array($a,['login',''],true)&&empty($_GET['checkemail'])?'<strong>Lỗi:</strong> Tên đăng nhập hoặc mật khẩu chưa đúng.':$m;});
  // --- email: ghi lại lần gửi lỗi/thành công (không lưu địa chỉ email) ---
  add_action('wp_mail_failed',[__CLASS__,'mail_fail']);
  add_action('wp_mail_succeeded',function(){self::mail_count('ok');});
  add_filter('xmlrpc_enabled','__return_false');
  add_filter('xmlrpc_methods',function(){return [];});
  // --- tắt bình luận/pingback (web không dùng bình luận; bot hay gửi bình luận dò lỗ hổng) ---
  add_filter('comments_open','__return_false',99);add_filter('pings_open','__return_false',99);
  add_action('pre_comment_on_post',function(){wp_die('Web không nhận bình luận.','Đã tắt bình luận',['response'=>403]);},1);
  add_filter('rest_endpoints',function($e){if(!current_user_can('moderate_comments'))foreach(array_keys($e) as $r)if(strpos($r,'/wp/v2/comments')===0)unset($e[$r]);return $e;});
  add_filter('wp_headers',function($h){unset($h['X-Pingback']);return $h;});
  add_filter('pre_option_default_comment_status',function(){return 'closed';});add_filter('pre_option_default_ping_status',function(){return 'closed';});
  // --- hide usernames ---
  add_action('template_redirect',[__CLASS__,'no_author_scan'],1);
  add_filter('rest_endpoints',[__CLASS__,'rest_users']);
  add_filter('wp_sitemaps_add_provider',function($p,$name){return $name==='users'?false:$p;},10,2);
  add_filter('oembed_response_data',function($d){unset($d['author_name'],$d['author_url']);return $d;});
  // --- headers ---
  add_action('send_headers',[__CLASS__,'headers']);
  add_action('login_init',[__CLASS__,'headers']);
  add_action('admin_init',[__CLASS__,'headers']);
  // --- no code editor in admin ---
  add_filter('map_meta_cap',function($caps,$cap){return in_array($cap,['edit_plugins','edit_themes','edit_files'],true)?['do_not_allow']:$caps;},10,2);
  // --- new admin alert ---
  add_action('set_user_role',[__CLASS__,'role_watch'],10,3);
  add_action('user_register',function($uid){$u=get_userdata($uid);if($u&&in_array('administrator',(array)$u->roles,true))self::alert_admin($uid);},20);
  // --- daily scan ---
  add_action('init',function(){if(!wp_next_scheduled(self::HOOK))wp_schedule_event(strtotime('tomorrow 03:10')-(int)(get_option('gmt_offset')*HOUR_IN_SECONDS),'daily',self::HOOK);});
  add_action(self::HOOK,[__CLASS__,'scan']);
  // --- ops tab ---
  add_filter('ndvn_ops_tabs',function($t){$t['security']='An ninh';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['security']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['security']='shield';return $s;});
  add_action('ndvn_ops_tab_security',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_sec',[__CLASS__,'act']);
 }

 /* ---------- IP ---------- */
 /** IP thật của khách. Nếu web đứng sau proxy/WAF (REMOTE_ADDR riêng tư, hoặc mọi yêu cầu cùng 1 IP) thì đọc header do proxy gắn. */
 static function ip(){
  $r=(string)($_SERVER['REMOTE_ADDR']??'');
  $pub=function($c){$c=trim($c);return filter_var($c,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)?$c:'';};
  $behind=!$pub($r)||self::shared_ip();
  if($behind){
   foreach(['HTTP_X_REAL_IP','HTTP_CF_CONNECTING_IP','HTTP_TRUE_CLIENT_IP'] as $h)if(!empty($_SERVER[$h])&&($c=$pub((string)$_SERVER[$h]))&&$c!==$r)return $c;
   if(!empty($_SERVER['HTTP_X_FORWARDED_FOR'])){$l=array_reverse(explode(',',(string)$_SERVER['HTTP_X_FORWARDED_FOR']));foreach($l as $c)if(($c=$pub($c))&&$c!==$r)return $c;} // proxy gắn IP thật ở CUỐI
  }
  return $r;
 }
 /** true khi không biết IP thật (mọi người chung 1 IP) → chỉ khóa ngắn để kẻ dò không khóa được chủ web lâu */
 static function ip_unknown(){return self::shared_ip()&&self::ip()===(string)($_SERVER['REMOTE_ADDR']??'');}
 static function mask($ip){return preg_replace('/(\d+)\.(\d+)$/','x.x',preg_replace('/:[0-9a-f]*:[0-9a-f]*$/i',':x:x',$ip));}
 static function key($ip){return 'ndvn_sec_f2_'.md5($ip.wp_salt());} // f2: 3.31.1 bỏ các lần khóa cũ
 /** Khi mọi yêu cầu đều đến từ cùng 1 IP (proxy giấu IP thật) → khóa theo IP + tên đăng nhập để không khóa nhầm mọi người. */
 static function shared_ip(){$s=get_option('ndvn_sec_ips',[]);return is_array($s)&&count($s['ips']??[])===1&&($s['n']??0)>=30;}
 static function seen($ip){$s=get_option('ndvn_sec_ips',['ips'=>[],'n'=>0]);if(!is_array($s))$s=['ips'=>[],'n'=>0];$h=md5($ip);if(count($s['ips'])<20)$s['ips'][$h]=1;$s['n']=min(1000,(int)$s['n']+1);update_option('ndvn_sec_ips',$s,false);}
 static function lock_key($user=''){return self::key(self::ip().'|'.strtolower(trim((string)$user)));} // theo IP + tên đăng nhập: không bao giờ khóa nhầm người khác

 /* ---------- login ---------- */
 static function gate($user,$username,$password){
  if($username===''||$username===null)return $user;
  $k=self::lock_key($username);$st=get_transient($k);
  if(is_array($st)&&($st['until']??0)>time()&&!self::trusted($username)){
   $min=max(1,(int)ceil(($st['until']-time())/60));
   return new WP_Error('ndvn_locked','Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau '.$min.' phút.');
  }
  return $user;
 }
 static function failed($username){
  $ip=self::ip();self::seen((string)($_SERVER['REMOTE_ADDR']??''));$k=self::lock_key($username);$st=get_transient($k);$st=is_array($st)?$st:['n'=>0,'until'=>0,'locks'=>0];
  $st['n']++;
  if($st['n']>=self::MAX){$st['locks']++;$mins=self::ip_unknown()?15:($st['locks']>=3?24*60:($st['locks']==2?120:30));$st['until']=time()+$mins*MINUTE_IN_SECONDS;$st['n']=0;
   self::log('lock','Khóa đăng nhập '.$mins.' phút · IP '.self::mask($ip).' · tên thử: '.mb_substr(sanitize_user((string)$username),0,40));}
  set_transient($k,$st,DAY_IN_SECONDS);
  $c='ndvn_sec_fails_'.wp_date('Ymd');set_transient($c,(int)get_transient($c)+1,3*DAY_IN_SECONDS);
 }
 /** Thiết bị tin cậy: trình duyệt đã đăng nhập thành công trước đây không bị khóa vì người khác dò mật khẩu */
 const TD='ndvn_td';
 static function td_sig($uid){return hash_hmac('sha256','td|'.$uid,wp_salt('auth'));}
 static function trusted($username){
  $u=get_user_by('login',(string)$username);if(!$u&&is_email($username))$u=get_user_by('email',$username);if(!$u)return false;
  $c=(string)($_COOKIE[self::TD]??'');return $c!==''&&hash_equals(self::td_sig($u->ID),$c);}
 static function ok($login,$user){
  if(!headers_sent())setcookie(self::TD,self::td_sig($user->ID),['expires'=>time()+180*DAY_IN_SECONDS,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
  $ip=self::ip();self::seen((string)($_SERVER['REMOTE_ADDR']??''));delete_transient(self::lock_key($login));
  if(in_array('administrator',(array)$user->roles,true)){
   $known=(array)get_user_meta($user->ID,'_ndvn_sec_ips',true);$h=md5($ip.wp_salt());
   if(!in_array($h,$known,true)){
    if($known)self::notify_admins('🔐 Quản trị viên đăng nhập từ nơi mới','Tài khoản '.$user->user_login.' vừa đăng nhập từ IP '.self::mask($ip).' lúc '.wp_date('H:i d/m').'. Nếu không phải bạn: đổi mật khẩu ngay và báo kỹ thuật.');
    $known[]=$h;update_user_meta($user->ID,'_ndvn_sec_ips',array_slice($known,-20));
   }
   self::log('admin_login',$user->user_login.' · IP '.self::mask($ip));
  }
 }

 /* ---------- hide usernames ---------- */
 static function no_author_scan(){
  if(is_user_logged_in())return;
  if(isset($_GET['author'])){wp_safe_redirect(home_url('/'),301);exit;}
  if(is_author()){$a=get_queried_object();if($a instanceof WP_User&&(user_can($a,'manage_options')||user_can($a,'edit_others_posts'))){wp_safe_redirect(home_url('/'),301);exit;}}
 }
 static function rest_users($e){
  if(current_user_can('list_users'))return $e;
  foreach(array_keys($e) as $r)if(strpos($r,'/wp/v2/users')===0)unset($e[$r]);
  return $e;
 }

 /* ---------- headers ---------- */
 static function headers(){
  if(headers_sent())return;
  header_remove('X-Powered-By');
  header('X-Content-Type-Options: nosniff');
  header('X-Frame-Options: SAMEORIGIN');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: camera=(self), microphone=(), geolocation=(self), payment=()');
  if(is_ssl())header('Strict-Transport-Security: max-age=31536000');
 }

 /* ---------- admin role watch ---------- */
 static function role_watch($uid,$role,$old){if($role==='administrator'&&!in_array('administrator',(array)$old,true))self::alert_admin($uid);}
 static function alert_admin($uid){$u=get_userdata($uid);if(!$u)return;$by=wp_get_current_user();
  self::log('new_admin','Quản trị viên mới: '.$u->user_login.($by&&$by->ID?' (do '.$by->user_login.')':''));
  self::notify_admins('⚠️ Có quản trị viên MỚI','Tài khoản "'.$u->user_login.'" vừa được cấp quyền quản trị lúc '.wp_date('H:i d/m').'. Nếu bạn không làm việc này: vào Người dùng, hạ quyền/xóa tài khoản đó và đổi mật khẩu ngay.');}

 /* ---------- log & notify ---------- */
 static function log($type,$msg){$l=get_option(self::LOG,[]);$l=is_array($l)?$l:[];$l[]=['at'=>time(),'t'=>$type,'m'=>mb_substr($msg,0,240)];update_option(self::LOG,array_slice($l,-200),false);}
 static function notify_admins($title,$body){if(!class_exists('NhaDep_AI_Notifications'))return;$url=class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('security'):admin_url();foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm',$title,$body,$url);}

 /* ---------- daily scan ---------- */
 static function scan(){
  @set_time_limit(120);$r=['at'=>time(),'uploads_php'=>[],'core_changed'=>[],'core_checked'=>0,'own_changed'=>[],'admins'=>[],'plugins_update'=>0,'debug'=>(defined('WP_DEBUG_DISPLAY')&&WP_DEBUG_DISPLAY&&defined('WP_DEBUG')&&WP_DEBUG)];
  // 1. PHP/executables trong uploads (nơi mã độc hay ẩn)
  $up=wp_upload_dir();$base=$up['basedir'];$n=0;
  if(is_dir($base)){$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));
   foreach($it as $f){if(++$n>200000)break;$e=strtolower($f->getExtension());if(in_array($e,['php','phtml','php5','php7','phar','pht','cgi','pl','sh'],true)){$rel=substr($f->getPathname(),strlen($base));if(basename($rel)==='index.php'&&$f->getSize()<200)continue;$r['uploads_php'][]=$rel;}}}
  // 2. Lõi WordPress so với checksum chính thức
  if(!function_exists('get_core_checksums'))require_once ABSPATH.'wp-admin/includes/update.php';
  global $wp_version;$sums=get_core_checksums($wp_version,get_locale()==='vi'?'vi':'en_US');if(!$sums)$sums=get_core_checksums($wp_version,'en_US');
  if(is_array($sums))foreach($sums as $file=>$md5){if(strpos($file,'wp-content/')===0)continue;$p=ABSPATH.$file;if(!is_file($p))continue;$r['core_checked']++;if(md5_file($p)!==$md5)$r['core_changed'][]=$file;}
  foreach(['wp-admin','wp-includes'] as $d){if(!is_array($sums))break;$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ABSPATH.$d,FilesystemIterator::SKIP_DOTS));foreach($it as $f){if(strtolower($f->getExtension())!=='php')continue;$rel=substr($f->getPathname(),strlen(ABSPATH));if(!isset($sums[$rel]))$r['core_changed'][]=$rel.' (file lạ)';}}
  $r['core_changed']=array_slice($r['core_changed'],0,50);
  // 3. Plugin + giao diện của mình: thay đổi so với lần quét trước (ngoài lần cập nhật)
  $own=[WP_PLUGIN_DIR.'/nhadep-ai-core',get_template_directory()];$h=[];
  foreach($own as $dir){if(!is_dir($dir))continue;$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS));foreach($it as $f){if(!in_array(strtolower($f->getExtension()),['php','js'],true))continue;$h[substr($f->getPathname(),strlen(WP_CONTENT_DIR))]=md5_file($f->getPathname());}}
  $prev=get_option('ndvn_sec_own',[]);$ver=self::versions();
  if(is_array($prev)&&!empty($prev['h'])&&($prev['v']??'')===$ver){foreach($h as $k=>$v)if(!isset($prev['h'][$k])||$prev['h'][$k]!==$v)$r['own_changed'][]=$k;}
  update_option('ndvn_sec_own',['v'=>$ver,'h'=>$h],false);
  $r['own_changed']=array_slice($r['own_changed'],0,30);
  // 4. Quản trị viên & cập nhật
  foreach(get_users(['role'=>'administrator']) as $u)$r['admins'][]=$u->user_login;
  $pu=get_site_transient('update_plugins');$r['plugins_update']=is_object($pu)&&!empty($pu->response)?count($pu->response):0;
  $r['fails_24h']=(int)get_transient('ndvn_sec_fails_'.wp_date('Ymd'))+(int)get_transient('ndvn_sec_fails_'.wp_date('Ymd',time()-DAY_IN_SECONDS));
  update_option(self::SCAN,$r,false);
  $bad=[];if($r['uploads_php'])$bad[]=count($r['uploads_php']).' file PHP lạ trong thư mục ảnh';if($r['core_changed'])$bad[]=count($r['core_changed']).' file lõi WordPress bị sửa/lạ';if($r['own_changed'])$bad[]=count($r['own_changed']).' file của plugin/giao diện bị sửa ngoài lần cập nhật';
  if($bad){self::log('scan_alert',implode(' · ',$bad));self::notify_admins('🚨 Quét an ninh phát hiện bất thường',implode(' · ',$bad).'. Vào Điều hành → An ninh để xem chi tiết.');}
  else self::log('scan_ok','Quét an ninh: không phát hiện bất thường ('.$r['core_checked'].' file lõi).');
  return $r;
 }
 static function versions(){$f=WP_PLUGIN_DIR.'/nhadep-ai-core/nhadep-ai-core.php';$d=is_file($f)?get_file_data($f,['v'=>'Version']):['v'=>''];return $d['v'].'|'.wp_get_theme()->get('Version');}

 /** Tóm tắt cho trợ lý AI và tab. Không chứa mật khẩu/khóa. */
 static function mail_count($k){$o=get_option('ndvn_mail_stat',[]);$d=wp_date('Ymd');if(($o['d']??'')!==$d)$o=['d'=>$d,'ok'=>0,'fail'=>0,'last'=>$o['last']??null,'last_ok'=>$o['last_ok']??null];$o[$k]=(int)($o[$k]??0)+1;if($k==='ok')$o['last_ok']=time();update_option('ndvn_mail_stat',$o,false);}
 static function mail_fail($e){self::mail_count('fail');$o=get_option('ndvn_mail_stat',[]);
  $msg=is_wp_error($e)?$e->get_error_message():'';$msg=preg_replace('/[^\s@<>]+@[^\s@<>]+/','[email]',wp_strip_all_tags((string)$msg));
  $d=is_wp_error($e)?(array)$e->get_error_data():[];$subj=isset($d['subject'])?mb_substr(wp_strip_all_tags($d['subject']),0,80):'';
  $o['last']=['at'=>time(),'err'=>mb_substr($msg,0,200),'subject'=>$subj];update_option('ndvn_mail_stat',$o,false);}
 static function report(){
  global $wp_version;$s=get_option(self::SCAN,[]);$l=array_slice((array)get_option(self::LOG,[]),-30);
  $locks=count(array_filter($l,function($x){return ($x['t']??'')==='lock'&&$x['at']>time()-DAY_IN_SECONDS;}));
  $admins=get_users(['role'=>'administrator']);$weak=[];foreach($admins as $u)if(in_array(strtolower($u->user_login),['admin','administrator','adminseo','root','test'],true))$weak[]=$u->user_login;
  return ['wp'=>$wp_version,'php'=>PHP_VERSION,'ssl'=>is_ssl(),'scan'=>$s,'locks_24h'=>$locks,'fails_today'=>(int)get_transient('ndvn_sec_fails_'.wp_date('Ymd')),'shared_ip_mode'=>self::shared_ip(),'ip_known'=>!self::ip_unknown(),'proxy_headers'=>array_values(array_filter(['HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','HTTP_CF_CONNECTING_IP','HTTP_TRUE_CLIENT_IP'],function($h){return !empty($_SERVER[$h]);})),
   'admins'=>count($admins),'guessable_admin_names'=>$weak,'file_edit_disabled'=>true,'xmlrpc'=>'off','comments'=>'off','user_enum'=>'blocked','mail'=>get_option('ndvn_mail_stat',[]),'log'=>$l];
 }

 /* ---------- tab ---------- */
 static function act(){if(!current_user_can('manage_options')||!check_admin_referer('ndvn_sec','_ndsec'))wp_die('Không có quyền.',403);
  $do=sanitize_key($_POST['do']??'');if($do==='scan')self::scan();
  wp_safe_redirect(add_query_arg('ndsec',$do,NhaDep_AI_Operations::page_url('security')));exit;}
 static function tab(){
  if(!current_user_can('manage_options'))return;$r=self::report();$s=$r['scan'];$b=admin_url('admin-post.php');
  $row=function($ok,$t,$d=''){return '<li class="'.($ok?'ok':'bad').'"><b>'.($ok?'✓':'⚠').' '.esc_html($t).'</b>'.($d?'<small>'.esc_html($d).'</small>':'').'</li>';};
  echo '<div class="nd-ops-panel ndsec"><h3>🛡️ An ninh web</h3>'.(!empty($_GET['ndsec'])?'<p class="ndsec-flash">Đã quét xong.</p>':'');
  echo '<ul class="ndsec-list">';
  echo $row(true,'Chống dò mật khẩu','Sai 5 lần → khóa 30 phút, lần 2: 2 giờ, lần 3: 24 giờ (khi web không biết IP thật: khóa 15 phút). Máy đã từng đăng nhập thành công không bị khóa. 24h qua: '.$r['locks_24h'].' lần khóa, '.$r['fails_today'].' lần sai hôm nay.');
  echo $row(true,'Đã tắt bình luận & pingback','Bot không gửi được bình luận dò lỗ hổng/quảng cáo. Bình luận cũ vẫn xem/xóa được ở mục Bình luận.');
  echo $row(true,'Ẩn tên đăng nhập quản trị','Chặn dò tên qua ?author= và /wp-json/wp/v2/users.');
  $ms=$r['mail'];$mf=(int)($ms['fail']??0);$ml=$ms['last']??null;
  echo $row($mf===0,'Gửi email (quên mật khẩu, thông báo)','Hôm nay: '.(int)($ms['ok']??0).' email gửi được, '.$mf.' lỗi.'.(!empty($ms['last_ok'])?' Lần gửi được gần nhất: '.wp_date('H:i d/m',$ms['last_ok']).'.':'').($ml?' Lỗi gần nhất ('.wp_date('H:i d/m',$ml['at']).'): '.esc_html($ml['err']):''));
  echo $row(true,'Tắt XML-RPC & sửa code trong trang quản trị','Hacker có mật khẩu cũng không sửa được file PHP từ trang quản trị.');
  echo $row(true,'Header bảo mật trình duyệt','Chống nhúng trang lừa đảo (clickjacking), ép HTTPS.');
  echo $row(true,'Báo ngay khi có quản trị viên mới / đăng nhập quản trị từ nơi lạ');
  echo $row(empty($r['guessable_admin_names']),'Tên đăng nhập quản trị khó đoán',$r['guessable_admin_names']?'Đang dùng: '.implode(', ',$r['guessable_admin_names']).' – nên đặt mật khẩu dài ≥16 ký tự; có thể tạo tài khoản quản trị tên khác rồi hạ quyền tài khoản này.':'');
  if($s){echo $row(empty($s['uploads_php']),'Thư mục ảnh không chứa mã chạy được',$s['uploads_php']?implode(', ',array_slice($s['uploads_php'],0,5)):'');
   echo $row(empty($s['core_changed']),'File lõi WordPress nguyên vẹn','Đã so '.(int)$s['core_checked'].' file với bản chính thức'.($s['core_changed']?': '.implode(', ',array_slice($s['core_changed'],0,5)):'').'.');
   echo $row(empty($s['own_changed']),'Plugin & giao diện NHADATVN không bị sửa lén',$s['own_changed']?implode(', ',array_slice($s['own_changed'],0,5)):'');
   echo $row(!$s['plugins_update'],'Plugin đã cập nhật',$s['plugins_update']?$s['plugins_update'].' plugin có bản mới':'');
   echo '<li class="ndsec-at">Lần quét gần nhất: '.esc_html(wp_date('H:i d/m/Y',(int)$s['at'])).' · Quản trị viên: '.esc_html(implode(', ',$s['admins'])).'</li>';}
  echo '</ul><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_sec"><input type="hidden" name="do" value="scan">'.wp_nonce_field('ndvn_sec','_ndsec',true,false).'<button class="ndvn-app-primary">Quét ngay</button></form>';
  if($r['log']){echo '<h4>Nhật ký</h4><ul class="ndsec-log">';foreach(array_reverse(array_slice($r['log'],-15)) as $x)echo '<li>'.esc_html(wp_date('d/m H:i',(int)$x['at'])).' · '.esc_html($x['m']).'</li>';echo '</ul>';}
  echo '</div><style>.ndsec-list,.ndsec-log{list-style:none;margin:8px 0;padding:0}.ndsec-list li{border-top:1px solid #e6eeec;padding:8px 0}.ndsec-list li small{display:block;color:#5b6b6b;font-size:13px}.ndsec-list li.ok b{color:#0f5c4d}.ndsec-list li.bad b{color:#b42318}.ndsec-at{color:#667;font-size:13px}.ndsec-log li{font-size:13.5px;border-top:1px solid #eef3f2;padding:5px 0}.ndsec-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}</style>';
 }
}
NDVN_Security::boot();
