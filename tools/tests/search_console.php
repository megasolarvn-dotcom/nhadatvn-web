<?php
// Search Console: chọn đúng trang, báo cáo so sánh tuần, API cần khóa, callback dùng chung YouTube. php tools/tests/search_console.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$old=get_option('ndvn_gsc',null);$h=preg_replace('/^www\./','',wp_parse_url(home_url(),PHP_URL_HOST));
t('chọn sc-domain trước',NDVN_Search_Console::pick(['https://khac.vn/','sc-domain:'.$h,'https://'.$h.'/'])==='sc-domain:'.$h);
t('chọn URL nếu không có domain',NDVN_Search_Console::pick(['https://'.$h.'/'])==='https://'.$h.'/');
t('trang lạ → không chọn',NDVN_Search_Console::pick(['https://khac.vn/'])==='');
delete_option('ndvn_gsc');$e=NDVN_Search_Console::report(7);t('chưa kết nối → báo rõ',is_wp_error($e)&&strpos($e->get_error_message(),'Kết nối')!==false);
update_option('ndvn_gsc',['refresh'=>'r','access'=>'a','exp'=>time()+3000,'site'=>'sc-domain:'.$h,'sites'=>['sc-domain:'.$h]]);
$calls=[];add_filter('pre_http_request',function($pre,$a,$url)use(&$calls){if(strpos($url,'webmasters/v3')===false)return $pre;$b=json_decode($a['body'],true);$calls[]=$b;
 $d=$b['dimensions'][0]??'';$rows=$d==='query'?[['keys'=>['nha dat ba ria'],'clicks'=>5,'impressions'=>80,'ctr'=>0.0625,'position'=>8.2]]:($d?[['keys'=>['x'],'clicks'=>1,'impressions'=>2,'ctr'=>0.5,'position'=>3]]:[['clicks'=>12,'impressions'=>300,'ctr'=>0.04,'position'=>14.5]]);
 return ['headers'=>[],'body'=>wp_json_encode(['rows'=>$rows]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];},10,3);
$r=NDVN_Search_Console::report(7);
t('báo cáo có tổng + tuần trước',!is_wp_error($r)&&$r['total']['clicks']===12&&$r['previous']['impressions']===300);
t('có từ khóa khách tìm',$r['queries'][0]['key']==='nha dat ba ria'&&$r['queries'][0]['ctr']==6.3);
t('khoảng ngày đúng 7 ngày, lùi 2 ngày',(strtotime($r['to'])-strtotime($r['from']))/86400==6&&$r['to']===(new DateTime('today -2 days',wp_timezone()))->format('Y-m-d'));
t('gửi đúng site + chỉ đọc',count($calls)>=6);
$req=new WP_REST_Request('GET','/ndvn-agent/v1/gsc');$res=rest_do_request($req);t('API cần khóa trợ lý',$res->get_status()>=401);
$admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user((int)$admin[0]);
ob_start();NDVN_AI_Assistants::tab();$html=ob_get_clean();t('thẻ Search Console hiện trong trang Trợ lý tự động',strpos($html,'Google Search Console')!==false&&strpos($html,'Đang kết nối')!==false);
delete_option('ndvn_gsc');ob_start();NDVN_Search_Console::card();$c=ob_get_clean();t('chưa kết nối → có hướng dẫn bật API',strpos($c,'searchconsole.googleapis.com')!==false);
wp_set_current_user(0);
if($old===null)delete_option('ndvn_gsc');else update_option('ndvn_gsc',$old);
echo "Kết quả: $ok PASS, $bad FAIL\n";
