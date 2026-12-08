<?php
// Kiểm tra đăng nhập Google/Facebook/Zalo (giả lập máy chủ của từng bên). php tools/tests/sso.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;$t=function($c,$m)use(&$ok,&$bad){echo ($c?'PASS ':'FAIL ').$m."\n";$c?$ok++:$bad++;};
$old=get_option('ndvn_sso');
update_option('ndvn_sso',['google_id'=>'gid.apps.googleusercontent.com','google_secret'=>'GOCSPX-x','facebook_id'=>'','facebook_secret'=>'','zalo_id'=>'123','zalo_secret'=>'zsec'],false);
$t(NDVN_Social_Login::enabled()===['google','zalo'],'chỉ bật bên đã nhập đủ mã');
$h=NDVN_Social_Login::buttons();
$t(strpos($h,'Đăng nhập bằng Google')!==false&&strpos($h,'Đăng nhập bằng Zalo')!==false&&strpos($h,'Facebook')===false,'nút hiện đúng');
$who=['sub'=>'g-'.wp_rand(),'email'=>'sso'.wp_rand(1000,9999).'@example.com'];
add_filter('pre_http_request',function($pre,$a,$url)use(&$who){
 $r=function($b){return ['headers'=>[],'body'=>json_encode($b),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];};
 if(strpos($url,'oauth2.googleapis.com/token')!==false)return $r(['access_token'=>'AT']);
 if(strpos($url,'openidconnect.googleapis.com')!==false)return $r(['sub'=>$who['sub'],'email'=>$who['email'],'email_verified'=>true,'name'=>'Nguyễn Văn Thử']);
 if(strpos($url,'oauth.zaloapp.com/v4/access_token')!==false)return ($a['headers']['secret_key']??'')==='zsec'&&!empty($a['body']['code_verifier'])?$r(['access_token'=>'ZT']):$r(['error'=>1]);
 if(strpos($url,'graph.zalo.me')!==false)return $r(['id'=>'z-777','name'=>'Khách Zalo']);
 return $pre;},10,3);
$g=NDVN_Social_Login::fetch('google','CODE','');
$t(!is_wp_error($g)&&$g['verified']&&$g['email']===$who['email'],'đọc hồ sơ Google');
$z=NDVN_Social_Login::fetch('zalo','CODE','verifier123');
$t(!is_wp_error($z)&&$z['uid']==='z-777'&&$z['email']==='','đọc hồ sơ Zalo (PKCE + secret_key)');
add_filter('wp_redirect',function($l){throw new Exception('R:'.$l);});
add_filter('wp_die_handler',function(){return function($m){throw new Exception('D:'.(is_string($m)?$m:''));};});
$run=function($p,$w,$st=[])use($t){try{NDVN_Social_Login::finish($p,$w,$st+['ret'=>'','save'=>0,'link'=>0]);}catch(Exception $e){return $e->getMessage();}return '';};
// 1) tài khoản mới
$r=$run('google',$g);$u=NDVN_Social_Login::find('google',$g['uid']);$ud=get_userdata($u);
$t($u&&$ud->user_email===$who['email']&&in_array('subscriber',$ud->roles,true)&&strpos($r,'nd_welcome=1')!==false,'tạo tài khoản mới quyền thấp nhất, vào trang chào mừng');
$t(get_current_user_id()===$u,'đã đăng nhập');
// 2) lần sau đăng nhập lại đúng tài khoản
wp_set_current_user(0);$run('google',$g);$t(get_current_user_id()===$u,'lần sau vào đúng tài khoản cũ');
// 3) email trùng tài khoản thường → tự liên kết
$e2='old'.wp_rand(1000,9999).'@example.com';$old_u=wp_insert_user(['user_login'=>'olduser'.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'user_email'=>$e2,'role'=>'subscriber']);
$run('google',['uid'=>'g2-'.wp_rand(),'email'=>$e2,'verified'=>true,'name'=>'A']);$t(get_current_user_id()===$old_u,'email trùng tài khoản thường → liên kết vào tài khoản đó');
// 4) email của quản trị → chặn
$e3='adm'.wp_rand(1000,9999).'@example.com';$adm=wp_insert_user(['user_login'=>'admx'.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'user_email'=>$e3,'role'=>'administrator']);
wp_set_current_user(0);$r=$run('google',['uid'=>'g3-'.wp_rand(),'email'=>$e3,'verified'=>true,'name'=>'B']);
$t(strpos($r,'nd_sso_err=staff')!==false&&get_current_user_id()!==$adm,'không tự đăng nhập vào tài khoản quản trị qua email');
// 5) email chưa xác minh → không liên kết
wp_set_current_user(0);$run('google',['uid'=>'g4-'.wp_rand(),'email'=>$e2,'verified'=>false,'name'=>'C']);$t(get_current_user_id()!==$old_u,'email chưa xác minh không chiếm tài khoản có sẵn');
$extra=get_current_user_id();
// 6) Zalo không email
wp_set_current_user(0);$run('zalo',$z);$zu=get_current_user_id();$t($zu&&get_userdata($zu)->user_email==='','Zalo tạo tài khoản không cần email');
// 7) liên kết từ Hồ sơ: đã thuộc người khác → báo lỗi
$r=$run('zalo',$z,['link'=>$old_u]);$t(strpos($r,'nd_sso_err=taken')!==false,'không liên kết tài khoản Zalo đã thuộc người khác');
// 8) callback sai state bị chặn
$_GET=['state'=>'sai','code'=>'x'];try{NDVN_Social_Login::callback('google');$t(false,'state');}catch(Exception $e){$t(strpos($e->getMessage(),'nd_sso_err=state')!==false,'chặn state giả');}
// 9) bỏ liên kết cách duy nhất của tài khoản Zalo (không email) bị chặn
wp_set_current_user($zu);$_POST=['p'=>'zalo','_ndsso'=>wp_create_nonce('ndvn_sso_unlink_'.$zu)];try{NDVN_Social_Login::unlink();}catch(Exception $e){$t(strpos($e->getMessage(),'nd_sso_err=last')!==false&&get_user_meta($zu,'_ndvn_sso_zalo',true),'không cho bỏ cách đăng nhập duy nhất');}
// 10) trang quản trị chỉ hiện "đã lưu", không in secret
wp_set_current_user($adm);ob_start();NDVN_Social_Login::tab();$tab=ob_get_clean();$t(strpos($tab,'GOCSPX-x')===false&&strpos($tab,'zsec')===false&&strpos($tab,'/dang-nhap-mxh/google/')!==false,'trang cài đặt không in Secret, có đường quay về');
require_once ABSPATH.'wp-admin/includes/user.php';foreach(array_unique(array_filter([$u,$old_u,$adm,$zu,$extra])) as $x)wp_delete_user($x);
$old===false?delete_option('ndvn_sso'):update_option('ndvn_sso',$old,false);
echo "== $ok PASS, $bad FAIL\n";
