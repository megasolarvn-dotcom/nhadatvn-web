<?php
// Rà soát & chuẩn hóa tin cũ + sửa chữ bài Fanpage cũ (Facebook giả lập). php tools/tests/retidy.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$o0=get_option('ndvn_fb');$o=NDVN_FB_Page::o();$o['pages']['999']=['name'=>'Trang thử','token'=>'tok','auto'=>0];NDVN_FB_Page::put($o);
$calls=[];$fbmsg=['999_1'=>'🔥🔥 B.ÁN NHÀ GẤP!!! LH 0909 000 111','999_2'=>'x','999_3'=>'y'];$fail=false;
add_filter('pre_http_request',function($pre,$a,$url)use(&$calls,&$fbmsg,&$fail){if(strpos($url,'graph.facebook.com')===false)return $pre;$calls[]=[$a['method'],$url,$a['body']??null];
 if(preg_match('#/(999_\d)#',$url,$m)){if($fail)return ['body'=>'{"error":{"message":"(#100) lỗi thử"}}','response'=>['code'=>400]];
  if($a['method']==='POST'){$fbmsg[$m[1]]=$a['body']['message'];return ['body'=>'{"success":true}','response'=>['code'=>200]];}
  return ['body'=>json_encode(['message'=>$fbmsg[$m[1]]??'','id'=>$m[1]]),'response'=>['code'=>200]];}
 return $pre;},10,3);
$mk=function($t,$c,$fb=null){$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'tmp','post_content'=>'tmp','ndvn_raw'=>1]);
 global $wpdb;$wpdb->update($wpdb->posts,['post_title'=>$t,'post_content'=>$c],['ID'=>$id]);clean_post_cache($id);if($fb)update_post_meta($id,'_ndvn_fb_p_999',['at'=>time(),'fb'=>$fb]);return $id;};
$a=$mk('BÁN ĐẤT LONG PHƯỚC, PHƯỜNG TAM LONG (BRVT) – CHỈ 1 TỶ 290 TRIỆU',"ĐẤT ĐẸP!!!!\nSỔ HỒNG RIÊNG",'999_1');
$b=$mk('Bán nhà phố 2 lầu Long Điền giá 3,2 tỷ',"Nhà đẹp, sổ hồng riêng.",'999_2');
$mod=get_post_field('post_modified',$a);
// Chạy như lần đầu sau khi cập nhật
delete_option('ndvn_retidy_v');wp_clear_scheduled_hook('ndvn_retidy_run');do_action('init');
$st=NDVN_Retidy::st();t('tự bắt đầu sau cập nhật',($st['phase']??'')==='web'&&wp_next_scheduled('ndvn_retidy_run'));
for($i=0;$i<200&&!in_array(NDVN_Retidy::st()['phase'],['done','paused'],true);$i++){wp_clear_scheduled_hook('ndvn_retidy_run');NDVN_Retidy::run();}
$st=NDVN_Retidy::st();t('chạy xong',$st['phase']==='done');
t('tiêu đề tin cũ đã chuẩn',get_the_title($a)==='Bán đất Long Phước, phường Tam Long (BRVT) – chỉ 1 tỷ 290 triệu');
t('mô tả tin cũ hết IN HOA',strpos(get_post_field('post_content',$a),'SỔ HỒNG')===false);
t('giữ bản gốc để khôi phục',(get_post_meta($a,'_ndvn_retidy_bak',true)['title']??'')==='BÁN ĐẤT LONG PHƯỚC, PHƯỜNG TAM LONG (BRVT) – CHỈ 1 TỶ 290 TRIỆU');
t('không đổi ngày sửa tin',get_post_field('post_modified',$a)===$mod);
t('tin đã đẹp không bị đụng',!get_post_meta($b,'_ndvn_retidy_bak',true));
t('bài Fanpage cũ đã sửa chữ',strpos($fbmsg['999_1'],'Bán đất Long Phước')!==false&&strpos($fbmsg['999_1'],'0909')===false);
$m=get_post_meta($a,'_ndvn_fb_p_999',true);t('lưu chữ cũ của bài Fanpage',($m['old']??'')==='🔥🔥 B.ÁN NHÀ GẤP!!! LH 0909 000 111'&&!empty($m['fx']));
t('không gọi API ngoài bài của web',!array_filter($calls,function($c){return !preg_match('#/999_\d#',$c[1]);}));
$n=count($calls);NDVN_Retidy::run();t('chạy lại không làm gì thêm',count($calls)===$n);
// Lỗi liên tiếp → tạm dừng
$ids=[];for($i=3;$i<9;$i++)$ids[]=$mk('BÁN NHÀ SỐ '.$i.' ĐẸP LẮM','x','999_'.$i);
$fail=true;delete_option('ndvn_retidy_v');wp_clear_scheduled_hook('ndvn_retidy_run');do_action('init');
for($i=0;$i<200&&!in_array(NDVN_Retidy::st()['phase'],['done','paused'],true);$i++){wp_clear_scheduled_hook('ndvn_retidy_run');NDVN_Retidy::run();}
t('Facebook lỗi liên tiếp thì tạm dừng',NDVN_Retidy::st()['phase']==='paused'&&NDVN_Retidy::st()['fb_err']===5);
foreach(array_merge([$a,$b],$ids) as $x)wp_delete_post($x,true);
if($o0===false)delete_option('ndvn_fb');else update_option('ndvn_fb',$o0,false);
update_option('ndvn_retidy_v',NDVN_Retidy::VER,false);update_option('ndvn_retidy',['phase'=>'done'],false);wp_clear_scheduled_hook('ndvn_retidy_run');
echo "== $ok PASS, $bad FAIL\n";
