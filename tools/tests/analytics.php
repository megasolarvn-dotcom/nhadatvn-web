<?php
// Thống kê PostHog: có mã ở trang công khai cho khách, không có cho quản trị / trang Điều hành. php tools/tests/analytics.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$head=function(){ob_start();NDVN_Analytics::head();return ob_get_clean();};
wp_set_current_user(0);$_SERVER['REQUEST_URI']='/';$h=$head();
t('khách thường → có mã thống kê',strpos($h,'posthog.init(')!==false&&strpos($h,NDVN_Analytics::KEY)!==false);
t('không tạo hồ sơ người dùng, che ô nhập',strpos($h,'"person_profiles":"identified_only"')!==false&&strpos($h,'"maskAllInputs":true')!==false);
t('xóa số điện thoại trước khi gửi',strpos($h,'before_send')!==false&&strpos($h,'[sđt]')!==false);
t('gắn nhãn web nhadatvn.vn',strpos($h,'"site":"nhadatvn.vn"')!==false);
$_SERVER['REQUEST_URI']='/dieu-hanh/';t('trang Điều hành → không gắn',$head()==='');$_SERVER['REQUEST_URI']='/';
$admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0];wp_set_current_user($admin);t('quản trị viên → không gắn',$head()==='');wp_set_current_user(0);
update_option('ndvn_posthog',['on'=>0]);t('tắt trong tùy chọn → không gắn',$head()==='');delete_option('ndvn_posthog');
echo "\n$ok PASS, $bad FAIL\n";
