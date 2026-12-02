<?php
// An ninh: khóa dò mật khẩu, ẩn tên đăng nhập, quét. php tools/tests/sec.php /path/wp
define('WP_USE_THEMES',false);$_SERVER['REMOTE_ADDR']='203.0.113.9';require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
delete_transient(NDVN_Security::lock_key('nobody'));delete_option('ndvn_sec_ips');
for($i=0;$i<5;$i++){$r=wp_authenticate('nobody','sai'.$i);}
$r=wp_authenticate('nobody','sai');$ok(is_wp_error($r)&&$r->get_error_code()==='ndvn_locked','khóa sau 5 lần sai');
$_SERVER['REMOTE_ADDR']='198.51.100.7';$r=wp_authenticate('nobody','x');$ok(!is_wp_error($r)||$r->get_error_code()!=='ndvn_locked','IP khác không bị khóa');
$e=rest_get_server()->get_routes();$ok(!isset($e['/wp/v2/users']),'ẩn /wp/v2/users với khách');
$ok(!apply_filters('xmlrpc_enabled',true),'tắt XML-RPC');
wp_set_current_user(1);$ok(!current_user_can('edit_plugins'),'tắt sửa code plugin trong admin');
$s=NDVN_Security::scan();$ok(isset($s['core_checked']),'quét: '.$s['core_checked'].' file lõi, '.count($s['core_changed']).' thay đổi, '.count($s['uploads_php']).' PHP trong uploads');
ob_start();NDVN_Security::tab();$h=ob_get_clean();$ok(strpos($h,'Chống dò mật khẩu')!==false,'tab An ninh hiển thị');
$r=NDVN_Security::report();$ok(isset($r['locks_24h'])&&$r['locks_24h']>=1,'báo cáo có lần khóa');
