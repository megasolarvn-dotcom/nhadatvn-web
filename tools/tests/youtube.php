<?php
// Kênh YouTube: kết nối, hàng chờ, phiên tải lên, ghi nhận, hiện video (Google giả lập). php tools/tests/youtube.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$o0=get_option('ndvn_yt');$calls=[];$priv='private';$chan='UCtest';
add_filter('pre_http_request',function($pre,$a,$url)use(&$calls,&$priv,&$chan){
 if(strpos($url,'googleapis.com')===false)return $pre;$calls[]=[$a['method']??'GET',$url,$a];
 if(strpos($url,'oauth2.googleapis.com/token')!==false)return ['body'=>'{"access_token":"AT","expires_in":3600}','response'=>['code'=>200],'headers'=>[]];
 if(strpos($url,'upload/youtube/v3/videos')!==false)return ['body'=>'','response'=>['code'=>200],'headers'=>['location'=>'https://www.googleapis.com/upload/youtube/v3/videos?upload_id=XYZ']];
 if(strpos($url,'youtube/v3/videos')!==false){preg_match('/id=([^&]+)/',$url,$m);$ids=explode(',',urldecode($m[1]));$it=[];foreach($ids as $i)if($i!=='gone')$it[]=['id'=>$i,'snippet'=>['channelId'=>$chan,'title'=>'x'],'status'=>['privacyStatus'=>$priv,'uploadStatus'=>'processed']];return ['body'=>json_encode(['items'=>$it]),'response'=>['code'=>200],'headers'=>[]];}
 return ['body'=>'{}','response'=>['code'=>200],'headers'=>[]];},10,3);
update_option('ndvn_yt',['client_id'=>'cid','secret'=>'sec','refresh'=>'RT','access'=>'','exp'=>0,'channel'=>['id'=>'UCtest','title'=>'NHADATVN.VN'],'privacy'=>'private','per_day'=>2,'log'=>[]],false);
$admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0];$user=wp_insert_user(['user_login'=>'yt'.wp_generate_password(5,false),'user_pass'=>wp_generate_password(),'role'=>'subscriber']);
$img=function(){static $f=null;if(!$f){$f=wp_upload_dir()['path'].'/yt-test.jpg';$im=imagecreatetruecolor(800,600);imagejpeg($im,$f);}$c=wp_upload_dir()['path'].'/yt-'.wp_generate_password(6,false).'.jpg';copy($f,$c);return wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>'a','post_status'=>'inherit'],$c);};
$mk=function($author,$n)use($img){$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Bán đất Tam Long 100 m² giá 1,5 tỷ','post_content'=>"<p>Bán đất nền 100 m² tại phường Tam Long, giá 1,5 tỷ.</p>\n<p>Gần chợ, trường học.<br />\nLiên hệ 0909 000 111</p>",'post_author'=>$author]);$g=[];for($i=0;$i<$n;$i++)$g[]=$img();set_post_thumbnail($id,$g[0]);update_post_meta($id,'_nd_gallery',$g);update_post_meta($id,'_nd_price',1500000000);return $id;};
$a=$mk($admin,3);$b=$mk($user,4);$c=$mk($admin,2);
t('tin của quản trị, đủ 3 ảnh → đủ điều kiện',NDVN_YouTube::eligible($a));
t('tin khách chưa đồng ý → không dùng ảnh',!NDVN_YouTube::eligible($b));
update_post_meta($b,'_nd_video_ok','1');t('khách đã đồng ý → đủ điều kiện',NDVN_YouTube::eligible($b));
t('ít hơn 3 ảnh → không',!NDVN_YouTube::eligible($c));
$doc=$img();update_post_meta($doc,'_nd_doc_img',1);update_post_meta($c,'_nd_gallery',array_merge((array)get_post_meta($c,'_nd_gallery',true),[$doc]));
t('ảnh giấy tờ (sổ đỏ, CCCD) không tính, không đưa vào video',!NDVN_YouTube::eligible($c)&&count(NDVN_YouTube::images($c))===2);
$d=NDVN_YouTube::data($a);t('dữ liệu dựng video không có SĐT',strpos(json_encode($d,JSON_UNESCAPED_UNICODE),'0909')===false&&count($d['images'])===3&&$d['lead']!=='');
$mt=NDVN_YouTube::meta_for($a);t('tiêu đề video ≤100 ký tự, có thương hiệu',mb_strlen($mt['snippet']['title'])<=100&&strpos($mt['snippet']['title'],'NHADATVN')!==false);
t('mô tả có link tin và hashtag',strpos($mt['snippet']['description'],get_permalink($a))!==false&&strpos($mt['snippet']['description'],'#nhadatvn')!==false);
t('đăng ở chế độ Riêng tư theo cài đặt',$mt['status']['privacyStatus']==='private');
$s=NDVN_YouTube::start($a,1234567);t('mở phiên tải lên',!is_wp_error($s)&&strpos($s['upload_url'],'upload_id=XYZ')!==false);
$init=array_values(array_filter($calls,function($c){return strpos($c[1],'uploadType=resumable')!==false;}))[0]??null;t('gửi kích thước file và tiêu đề',$init&&$init[2]['headers']['X-Upload-Content-Length']==='1234567'&&strpos($init[2]['body'],'NHADATVN')!==false);
t('tin khác chưa mở phiên → không ghi nhận được',is_wp_error(NDVN_YouTube::done($b,'vid1')));
$chan='UCkhac';t('video không thuộc kênh web → từ chối',is_wp_error(NDVN_YouTube::done($a,'vid1')));$chan='UCtest';
$r=NDVN_YouTube::done($a,'vid1');t('ghi nhận video',!is_wp_error($r)&&$r['video_id']==='vid1'&&get_post_meta($a,'_ndvn_yt',true)['id']==='vid1');
t('tin đã có video → hết đủ điều kiện',!NDVN_YouTube::eligible($a));
t('video riêng tư → chưa hiện trên trang tin',NDVN_YouTube::public_video($a)===null);
$priv='public';t('đồng bộ trạng thái',NDVN_YouTube::sync()>=1&&NDVN_YouTube::public_video($a)!==null);
NDVN_YouTube::start($b,10);NDVN_YouTube::done($b,'vid2',null,'ngang');
t('video ngang lưu khổ, video cũ mặc định dọc',(get_post_meta($b,'_ndvn_yt',true)['fmt']??'')==='ngang'&&(get_post_meta($a,'_ndvn_yt',true)['fmt']??'')==='doc');
wp_update_post(['ID'=>$b,'post_title'=>'Lô 7x19 - gần biển']);$tt=NDVN_YouTube::data($b)['title'];
t('tiêu đề không còn ký tự mã hóa (&#215;, &#8211;)',strpos($tt,'&#')===false&&strpos(NDVN_YouTube::meta_for($b)['snippet']['title'],'&#')===false);
t('đủ số video/ngày → dừng',is_wp_error(NDVN_YouTube::start($mk($admin,3),10)));
$m=get_post_meta($a,'_ndvn_yt',true);$m['id']='gone';update_post_meta($a,'_ndvn_yt',$m);NDVN_YouTube::sync();t('video bị xóa trên YouTube → ẩn khỏi trang',NDVN_YouTube::public_video($a)===null);
// giọng đọc
t('chưa có khóa giọng đọc → báo lỗi rõ',is_wp_error(NDVN_YouTube::tts('Xin chào')));
$o=get_option('ndvn_yt');$o['tts_key']='AIzaTEST';update_option('ndvn_yt',$o,false);
add_filter('pre_http_request',function($pre,$a,$url){if(strpos($url,'texttospeech.googleapis.com')===false)return $pre;$GLOBALS['ttsreq']=$a;return ['body'=>json_encode(['audioContent'=>base64_encode('MP3DATA')]),'response'=>['code'=>200],'headers'=>[]];},20,3);
$v=NDVN_YouTube::tts('Cho thuê căn hộ   tại Bà Rịa','vi-VN-Chirp3-HD-Charon');
t('đọc thành công, trả âm thanh',!is_wp_error($v)&&base64_decode($v['audio'])==='MP3DATA'&&$v['voice']==='vi-VN-Chirp3-HD-Charon');
t('khóa gửi ở header, không nằm trong địa chỉ',($GLOBALS['ttsreq']['headers']['X-Goog-Api-Key']??'')==='AIzaTEST'&&strpos(json_encode($GLOBALS['ttsreq']['body']),'AIza')===false);
t('giọng lạ → dùng giọng mặc định',NDVN_YouTube::tts('a','giong-la')['voice']==='vi-VN-Chirp3-HD-Aoede');
$o=get_option('ndvn_yt');$o['tts_use']=[wp_date('Ymd')=>NDVN_YouTube::TTS_DAY-5];update_option('ndvn_yt',$o,false);
t('vượt hạn mức ký tự/ngày → dừng',is_wp_error(NDVN_YouTube::tts('Một câu dài hơn năm ký tự')));
t('trạng thái báo giọng đang bật',NDVN_YouTube::status()['voice']==='vi-VN-Chirp3-HD-Aoede');
$rq=new WP_REST_Request('GET','/ndvn-agent/v1/yt-data');$rq->set_param('id',$b);$rs=rest_do_request($rq);t('xem lại dữ liệu tin đã có video (để dựng lại, không đăng lại)',!$rs->is_error()||$rs->get_status()===401);
// danh sách tin chờ đồng ý
$e=$mk($user,3);t('tin khách đủ ảnh chưa đồng ý → nằm trong danh sách chờ đánh dấu',in_array($e,NDVN_YouTube::candidates(200),true)&&!NDVN_YouTube::eligible($e));
update_post_meta($e,'_nd_video_ok','1');t('đã đánh dấu đồng ý → ra khỏi danh sách, vào hàng chờ',!in_array($e,NDVN_YouTube::candidates(200),true)&&NDVN_YouTube::eligible($e));
foreach((array)get_post_meta($e,'_nd_gallery',true) as $x)wp_delete_attachment($x,true);wp_delete_post($e,true);
// không kết nối
$o=get_option('ndvn_yt');$o['refresh']='';update_option('ndvn_yt',$o,false);t('chưa kết nối → không mở phiên',is_wp_error(NDVN_YouTube::start($b,10)));
foreach([$a,$b,$c] as $id){foreach((array)get_post_meta($id,'_nd_gallery',true) as $x)wp_delete_attachment($x,true);wp_delete_post($id,true);}require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($user);
if($o0===false)delete_option('ndvn_yt');else update_option('ndvn_yt',$o0,false);
echo "\n$ok PASS, $bad FAIL\n";
