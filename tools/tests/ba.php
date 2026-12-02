<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$B='NDVN_Broker_Assist';require_once ABSPATH.'wp-admin/includes/user.php';
wp_set_current_user(1);NhaDep_AI_Site_Pages::maybe_install();$ok((bool)get_page_by_path('dang-ho'),'trang /dang-ho/ đã tạo');
$m=wp_create_user('ba_m'.wp_rand(),'x'.wp_rand(),'bam'.wp_rand().'@ex.test');update_user_meta($m,'nd_phone','0911222333');wp_update_user(['ID'=>$m,'display_name'=>'Anh Minh BA']);
$ok(!isset($B::consenting()[$m]),'chưa đồng ý → không có trong danh sách');
// self consent
wp_set_current_user($m);$_POST=['v'=>'1','agree'=>'1','_ndas'=>wp_create_nonce('ndvn_consent')];$_REQUEST=$_POST;add_filter('wp_redirect',function($l){throw new Exception($l);});
try{$B::save_consent();}catch(Exception $e){}$ok((bool)$B::consent($m),'môi giới tự bật đăng hộ');
$ok(strpos($B::consent_card(),'Đang bật')!==false,'thẻ hiện trạng thái đang bật');
// staff posts on behalf via quick intake
wp_set_current_user(1);$ok(isset($B::consenting()[$m]),'có trong danh sách đăng hộ');$ok(strpos($B::intake_select(),'Anh Minh BA')!==false,'ô chọn "Đăng dưới tên" có môi giới');
$r=NhaDep_AI_Quick_Intake::create_from_text('Bán nhà 1 trệt 1 lầu hẻm ô tô P. Tam Long, DT 5x20m, 3PN 2WC, sổ hồng riêng. Giá 3 tỷ 2. LH anh Minh 0911222333 test BA '.wp_rand());
$id=$r['id'];$B::assign($id,$m);clean_post_cache($id);
$ok((int)get_post_field('post_author',$id)===$m,'tin đứng tên môi giới');$ok(get_post_meta($id,'_nd_phone',true)==='0911222333','tin hiện SĐT môi giới');
wp_update_post(['ID'=>$id,'post_status'=>'publish']);$n=get_user_meta($m,NhaDep_AI_Notifications::META,true);
$ok((bool)array_filter((array)$n,function($x){return strpos($x['title'],'đăng hộ tin')!==false;}),'môi giới được báo khi tin lên');
// assign refused without consent
$o=wp_create_user('ba_o'.wp_rand(),'x'.wp_rand(),'bao'.wp_rand().'@ex.test');$r2=NhaDep_AI_Quick_Intake::create_from_text('Bán đất thổ cư 100m2 Bà Rịa giá 1 tỷ 5 sổ riêng test BA2 '.wp_rand());
$ok(!$B::assign($r2['id'],$o)&&(int)get_post_field('post_author',$r2['id'])===1,'không đồng ý → không đăng hộ được');
// revoke
wp_set_current_user($m);$_POST=['v'=>'0','_ndas'=>wp_create_nonce('ndvn_consent')];$_REQUEST=$_POST;try{$B::save_consent();}catch(Exception $e){}$ok(!$B::consent($m),'môi giới tự tắt');
// invites
wp_set_current_user(1);delete_option($B::INV);$_POST=['do'=>'add','rows'=>"Anh Minh - 0911 222 333 - Bà Rịa\nChị Lan, 0987654321, Long Điền\nrác không số",'_ndas'=>wp_create_nonce('ndvn_invite')];$_REQUEST=$_POST;try{$B::save_invite();}catch(Exception $e){}
$inv=$B::invites();$ok(count($inv)===2,'thêm 2 người mời (bỏ dòng không có SĐT)');$ok($B::registered('0911222333')===$m,'nhận ra người đã đăng ký');
$ok(strpos($B::message('Chị Lan'),'/dang-ho/')!==false&&strpos($B::message('Chị Lan'),'Chị Lan')!==false,'lời mời cá nhân hóa + link');
ob_start();$B::tab();$h=ob_get_clean();$ok(strpos($h,'Gửi Zalo')!==false&&strpos($h,'1 đã đăng ký')!==false,'thẻ Điều hành hiển thị');
delete_option($B::INV);foreach([$id,$r2['id']] as $p)wp_delete_post($p,true);wp_delete_user($m);wp_delete_user($o);
