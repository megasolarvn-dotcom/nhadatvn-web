<?php
// Trợ lý Fanpage AI: fb-status / fb-post (giả lập Facebook, không gọi mạng). php tools/tests/fbai.php /path/wp
define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$bak=get_option(NDVN_FB_Page::OPT);
$calls=[];add_filter('pre_http_request',function($pre,$args,$url)use(&$calls){if(strpos($url,'graph.facebook.com')===false)return $pre;$calls[]=['url'=>$url,'body'=>$args['body']??[]];return ['headers'=>[],'body'=>json_encode(['id'=>'111_'.count($calls)]),'response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]];},10,3);
update_option(NDVN_FB_Page::OPT,['v'=>2,'app_id'=>'','secret'=>'','user_token'=>'','pages'=>['111'=>['name'=>'Trang A','token'=>'T','auto'=>1,'per_day'=>3,'hour'=>0,'area'=>0,'news'=>1],'222'=>['name'=>'Trang B','token'=>'T2','auto'=>0]],'log'=>[]],false);
$st=NDVN_FB_Page::agent_status();
$ok($st['connected']&&count($st['pages'])===2&&strpos(json_encode($st),'"T"')===false,'fb-status: 2 trang, không lộ token');
$m="Mua đất Tam Long dưới 2 tỷ cần lưu ý gì? 3 mẹo nhỏ cho người mua lần đầu 🏡 #nhadatbaria";
$r=NDVN_FB_Page::ai_post(['message'=>$m,'link'=>home_url('/tin-tuc/'),'schedule'=>wp_date('Y-m-d\TH:i:00',time()+3600)]);
$ok(!is_wp_error($r)&&count($r['results'])===1&&$r['results'][0]['ok']&&$r['results'][0]['scheduled']!=='','đăng hẹn giờ chỉ lên Trang bật tự đăng');
$ok(($calls[0]['body']['published']??'')==='false'&&!empty($calls[0]['body']['scheduled_publish_time'])&&strpos($calls[0]['url'],'/111/feed')!==false,'gửi đúng tham số hẹn giờ');
$r=NDVN_FB_Page::ai_post(['message'=>$m]);$ok(is_wp_error($r)&&$r->get_error_code()==='ndvn_dup','chặn bài trùng');
$r=NDVN_FB_Page::ai_post(['message'=>$m.' x','link'=>'https://batdongsan.com.vn/abc']);$ok(is_wp_error($r),'chặn link web khác');
$r=NDVN_FB_Page::ai_post(['message'=>'Bán đất đẹp giá tốt liên hệ ngay 0987 654 321 để xem đất nhé mọi người']);$ok(is_wp_error($r),'chặn SĐT cá nhân');
$r=NDVN_FB_Page::ai_post(['message'=>'Bài thứ hai trong ngày về kinh nghiệm thuê nhà ở Bà Rịa cho sinh viên','image_url'=>home_url('/wp-content/uploads/a.jpg')]);
$ok(!is_wp_error($r)&&strpos(end($calls)['url'],'/111/photos')!==false,'bài có ảnh → đăng dạng ảnh');
$r=NDVN_FB_Page::ai_post(['message'=>'Bài thứ ba trong ngày: hỏi đáp pháp lý sổ hồng riêng và sổ chung khác nhau thế nào']);
$ok(!is_wp_error($r)&&!$r['results'][0]['ok'],'giới hạn 2 bài AI/trang/ngày');
$r=NDVN_FB_Page::ai_post(['message'=>'Bài riêng cho trang B về thị trường cho thuê mặt bằng kinh doanh tại Long Điền','page'=>'222']);
$ok(!is_wp_error($r)&&$r['results'][0]['ok'],'chọn đúng 1 trang');
$r=NDVN_FB_Page::ai_post(['message'=>'Bài hẹn giờ quá gần không hợp lệ vì Facebook cần ít nhất mười lăm phút','schedule'=>wp_date('Y-m-d\TH:i:00',time()+120),'page'=>'222']);$ok(is_wp_error($r),'giờ hẹn quá gần bị chặn');
wp_set_current_user(get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0]);ob_start();NDVN_FB_Page::tab();$h=ob_get_clean();$ok(strpos($h,'🤖')!==false,'trang Fanpage hiện bài AI trong nhật ký');
$st=NDVN_FB_Page::agent_status();$ok($st['recent'][0]['kind']==='ai'&&$st['pages'][0]['ai_today']===2,'nhật ký cho trợ lý');
update_option(NDVN_FB_Page::OPT,$bak,false);
