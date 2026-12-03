<?php define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$a=get_users(['role'=>'administrator','number'=>1])[0];wp_set_current_user($a->ID);
ob_start();do_action('ndvn_ops_tab_email');$h=ob_get_clean();echo (strpos($h,'Bật gửi qua SMTP')!==false?'PASS':'FAIL')." tab\n";
echo (NDVN_SMTP::active()?'FAIL':'PASS')." inactive by default\n";
update_option('ndvn_smtp',['on'=>1,'host'=>'smtp.gmail.com','port'=>587,'secure'=>'tls','user'=>'test@example.com','pass'=>'abcdabcdabcdabcd','from'=>'','name'=>'NHADATVN.VN']);
echo (NDVN_SMTP::active()?'PASS':'FAIL')." active\n";echo (apply_filters('wp_mail_from','x@y')==='test@example.com'?'PASS':'FAIL')." from\n";
ob_start();do_action('ndvn_ops_tab_email');$h=ob_get_clean();echo (strpos($h,'abcdabcd')===false?'PASS':'FAIL')." no pass leak\n";
$t=microtime(true);$ok=wp_mail('a@example.com','t','t');echo ($ok?'?':'PASS')." smtp fails gracefully ".round(microtime(true)-$t,1)."s\n";
delete_option('ndvn_smtp');
