<?php
// Kiểm tra thông báo Messenger (giả lập Facebook). php tools/tests/messenger.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;$t=function($c,$m)use(&$ok,&$bad){echo ($c?'PASS ':'FAIL ').$m."\n";$c?$ok++:$bad++;};
$oldfb=get_option('ndvn_fb');$oldm=get_option('ndvn_msgr');
update_option('ndvn_fb',['app_id'=>'1','secret'=>'appsecret','user_token'=>'U','pages'=>['555'=>['name'=>'Trang thử','token'=>'PT','auto'=>0]],'log'=>[],'v'=>2],false);
update_option('ndvn_msgr',['on'=>1,'page'=>'555','verify'=>'VERIFYTOKEN123','log'=>[]],false);
$sent=[];
add_filter('pre_http_request',function($pre,$a,$url)use(&$sent){
 if(strpos($url,'/me/messages')!==false){$b=json_decode($a['body'],true);$sent[]=$b;
  $r=$b['recipient']['id']==='999'?['error'=>['code'=>551,'message'=>'This person isn\'t available']]:['message_id'=>'m1'];
  return ['headers'=>[],'body'=>json_encode($r),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];}
 return $pre;},10,3);
$t(NDVN_Messenger::ready(),'tính năng sẵn sàng khi đã chọn Trang');
$u=wp_insert_user(['user_login'=>'msgr'.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'user_email'=>'m'.wp_rand(1000,9999).'@example.com','display_name'=>'Người Thử','role'=>'subscriber']);
wp_set_current_user($u);
$box=NDVN_Messenger::box();$p=get_user_meta($u,'_ndvn_msgr_pend',true);
$t(strpos($box,'https://m.me/555?ref='.$p['t'])!==false&&strpos($box,$p['c'])!==false,'trang Thông báo có nút m.me kèm mã');
$hook=function($body,$sig=null){$r=new WP_REST_Request('POST','/ndvn/v1/messenger');$r->set_body($body);$r->set_header('X-Hub-Signature-256',$sig??'sha256='.hash_hmac('sha256',$body,'appsecret'));return NDVN_Messenger::webhook($r)->get_status();};
$ev=function($m){return json_encode(['object'=>'page','entry'=>[['id'=>'555','messaging'=>[$m]]]]);};
// chữ ký sai → bỏ
$t($hook($ev(['sender'=>['id'=>'111'],'postback'=>['payload'=>'NDVN_START','referral'=>['ref'=>$p['t']]]]),'sha256=bad')===403&&!NDVN_Messenger::linked($u),'chữ ký sai bị từ chối');
// Bắt đầu với ref → liên kết
$sent=[];$t($hook($ev(['sender'=>['id'=>'111'],'postback'=>['payload'=>'NDVN_START','referral'=>['ref'=>$p['t']]]]))===200&&(NDVN_Messenger::linked($u)['psid']??'')==='111','bấm Bắt đầu → gắn Messenger vào tài khoản');
$t(count($sent)===1&&strpos($sent[0]['message']['text'],'Người Thử')!==false&&$sent[0]['messaging_type']==='RESPONSE','gửi tin xác nhận');
// thông báo → gửi Messenger
$sent=[];NhaDep_AI_Notifications::add($u,'listing','Tin đăng đã được duyệt','Tin đăng của bạn đã được công khai.',home_url('/x/'));NDVN_Messenger::flush();
$t(count($sent)===1&&strpos($sent[0]['message']['text'],'Tin đăng đã được duyệt')!==false&&$sent[0]['recipient']['id']==='111','thông báo web được gửi kèm qua Messenger');
// ngoài 24h → ACCOUNT_UPDATE
$x=NDVN_Messenger::linked($u);$x['last']=time()-2*DAY_IN_SECONDS;update_user_meta($u,'_ndvn_msgr',$x);
$sent=[];NDVN_Messenger::deliver($u,'A','B',home_url('/'));$t(($sent[0]['tag']??'')==='ACCOUNT_UPDATE'&&$sent[0]['messaging_type']==='MESSAGE_TAG','ngoài 24 giờ dùng loại tin cập nhật tài khoản');
// mã dự phòng cho người khác + chống đoán mã
$u2=wp_insert_user(['user_login'=>'msgr2'.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'user_email'=>'n'.wp_rand(1000,9999).'@example.com','role'=>'subscriber']);
$p2=NDVN_Messenger::pending($u2);
for($i=0;$i<5;$i++)$hook($ev(['sender'=>['id'=>'222'],'message'=>['text'=>'NDZZZZZ'.$i]]));
$hook($ev(['sender'=>['id'=>'222'],'message'=>['text'=>'mã của tôi '.$p2['c']]]));
$t(!NDVN_Messenger::linked($u2),'đoán sai 5 lần thì khóa 1 giờ, mã đúng sau đó không nhận');
delete_transient('ndvn_msgr_try_333');$hook($ev(['sender'=>['id'=>'333'],'message'=>['text'=>$p2['c']]]));
$t((NDVN_Messenger::linked($u2)['psid']??'')==='333','gửi mã dự phòng → liên kết');
// 1 Messenger chỉ gắn 1 tài khoản
$p3=NDVN_Messenger::pending($u);$hook($ev(['sender'=>['id'=>'333'],'referral'=>['ref'=>$p3['t']]]));
$t((NDVN_Messenger::linked($u)['psid']??'')==='333'&&!NDVN_Messenger::linked($u2),'Messenger chuyển sang tài khoản mới thì tài khoản cũ bị gỡ');
// gõ TẮT
$hook($ev(['sender'=>['id'=>'333'],'message'=>['text'=>'Tắt']]));$t(!NDVN_Messenger::linked($u),'gõ TẮT để ngừng');
// giới hạn 30 tin/ngày
$p4=NDVN_Messenger::pending($u);$hook($ev(['sender'=>['id'=>'444'],'referral'=>['ref'=>$p4['t']]]));$sent=[];delete_transient('ndvn_msgr_n_'.$u.'_'.wp_date('Ymd'));
for($i=0;$i<35;$i++)NDVN_Messenger::deliver($u,'T'.$i,'',home_url('/'));$t(count($sent)===30,'tối đa 30 tin/người/ngày');
// người dùng không còn nhận được → tự gỡ
$p5=NDVN_Messenger::pending($u2);$hook($ev(['sender'=>['id'=>'999'],'referral'=>['ref'=>$p5['t']]]));
$x=['psid'=>'999','page'=>'555','at'=>time(),'last'=>time()];update_user_meta($u2,'_ndvn_msgr',$x);update_user_meta($u2,'_ndvn_msgr_psid','555:999');
NDVN_Messenger::deliver($u2,'A','',home_url('/'));$t(!NDVN_Messenger::linked($u2),'Facebook báo người dùng không nhận được → tự tắt');
// nhắc người đăng tin chưa bật
$u3=wp_insert_user(['user_login'=>'msgr3'.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'user_email'=>'k'.wp_rand(1000,9999).'@example.com','role'=>'subscriber']);wp_set_current_user($u3);
$t(NDVN_Messenger::inject('X','nd_agent_dashboard')==='X','chưa có tin đăng thì không nhắc');
$pid=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin thử nhắc','post_author'=>$u3]);unset($GLOBALS['ndvn_msgr_nudged']);
$h=NDVN_Messenger::inject('X','nd_agent_dashboard');$t(strpos($h,'Bật Messenger')!==false&&strpos($h,'m.me/555?ref=')!==false,'có tin đăng mà chưa bật → hiện nhắc');
$t(NDVN_Messenger::inject('Y','nd_my_listings')==='Y','mỗi trang chỉ nhắc 1 lần');
unset($GLOBALS['ndvn_msgr_nudged']);update_user_meta($u3,'_ndvn_msgr_later',time()+86400);$t(NDVN_Messenger::inject('X','nd_my_listings')==='X','bấm Để sau thì ẩn');
delete_user_meta($u3,'_ndvn_msgr_later');update_user_meta($u3,'_ndvn_msgr',['psid'=>'777','page'=>'555','at'=>time(),'last'=>time()]);$t(NDVN_Messenger::inject('X','nd_my_listings')==='X','đã bật thì không nhắc');
wp_delete_post($pid,true);require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($u3);wp_set_current_user($u);
// xác minh webhook
$_GET=['hub_mode'=>'subscribe','hub_verify_token'=>'sai','hub_challenge'=>'42'];$t(NDVN_Messenger::verify()->get_status()===403,'mã xác minh sai bị từ chối');
// tắt tính năng → không gửi
update_option('ndvn_msgr',['on'=>0,'page'=>'555','verify'=>'VERIFYTOKEN123','log'=>[]],false);$sent=[];
NhaDep_AI_Notifications::add($u,'listing','X','Y','');NDVN_Messenger::flush();$t(!$sent&&NDVN_Messenger::box()!==''&&!NDVN_Messenger::ready(),'tắt tính năng thì không gửi');
require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($u);wp_delete_user($u2);
$oldfb===false?delete_option('ndvn_fb'):update_option('ndvn_fb',$oldfb,false);$oldm===false?delete_option('ndvn_msgr'):update_option('ndvn_msgr',$oldm,false);
echo "\n$ok PASS, $bad FAIL\n";
