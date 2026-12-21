<?php
// Nhóm môi giới: tạo nhóm, mời bằng link, chia khách lần lượt, tự chuyển khi quá 15 phút. php tools/tests/teams.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$mk=function($login,$type){$u=wp_insert_user(['user_login'=>$login.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'role'=>'author','display_name'=>$login]);update_user_meta($u,'nd_profile_type',$type);return $u;};
$L=$mk('truongnhom','agent');$A=$mk('tv_a','agent');$B=$mk('tv_b','agent');$O=$mk('chunha','owner');$users=[$L,$A,$B,$O];
t('chủ nhà không tạo được nhóm',is_wp_error(NDVN_Teams::create($O,'Nhóm thử','','')));
$t=NDVN_Teams::create($L,'Nhóm Thử Nghiệm','Bà Rịa','Giới thiệu');
t('môi giới tạo được nhóm',!is_wp_error($t)&&get_post_type($t)==='nd_team');
t('trưởng nhóm là thành viên + đánh dấu',NDVN_Teams::team_of($L)===$t&&NDVN_Teams::is_leader($L,$t));
t('không tạo nhóm thứ 2',is_wp_error(NDVN_Teams::create($L,'Nhóm khác','','')));
t('link sai → báo lỗi',is_wp_error(NDVN_Teams::join($A,'sai-link-123456')));
$tok=get_post_meta($t,'_nd_team_token',true);
t('vào nhóm bằng link',NDVN_Teams::join($A,$tok)===$t&&NDVN_Teams::join($B,$tok)===$t&&count(NDVN_Teams::members($t))===3);
t('bật tự chia khách khi ≥2 người',NDVN_Teams::routing($t));
$p=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin thử nhóm','post_author'=>$L]);
t('tin trưởng nhóm thuộc nhóm chia khách',NDVN_Teams::team_for_property($p)===$t);
$pa=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin thử thành viên','post_author'=>$A]);
t('tin thành viên không chia (giữ cho người đăng)',NDVN_Teams::team_for_property($pa)===0);
$f=do_shortcode('[nd_lead_form id="'.$p.'"]');
t('form ghi rõ chia cho nhóm + ô đồng ý',strpos($f,'thành viên nhóm môi giới')!==false&&strpos($f,'nd_team_consent')!==false);
$fa=do_shortcode('[nd_lead_form id="'.$pa.'"]');t('form tin thường giữ nguyên',strpos($fa,'nd_team_consent')===false);
$lead=function()use($p){$l=wp_insert_post(['post_type'=>'nd_lead','post_status'=>'private','post_title'=>'Khách thử']);update_post_meta($l,'_nd_property',$p);update_post_meta($l,'_nd_phone','0909000111');return $l;};
$_POST=[];$l0=$lead();NDVN_Teams::route_lead($l0,$p);t('khách chưa đồng ý → không chia',!get_post_meta($l0,'_nd_assigned',true));
$_POST['nd_team_consent']='1';$got=[];$ls=[];for($i=0;$i<3;$i++){$l=$lead();NDVN_Teams::route_lead($l,$p);$ls[]=$l;$got[]=(int)get_post_meta($l,'_nd_assigned',true);}
sort($got);$exp=[$L,$A,$B];sort($exp);t('chia lần lượt cho đủ 3 người',$got===$exp);$_POST=[];
$l=$ls[0];$first=(int)get_post_meta($l,'_nd_assigned',true);update_post_meta($l,'_nd_assigned_at',time()-1000);
NDVN_Teams::reassign_due();$second=(int)get_post_meta($l,'_nd_assigned',true);
t('quá 15 phút chưa gọi → chuyển người khác',$second&&$second!==$first);
update_post_meta($l,'_nd_assigned_at',time()-1000);NDVN_Teams::reassign_due();$third=(int)get_post_meta($l,'_nd_assigned',true);
t('lần 2 chuyển người thứ 3',!in_array($third,[$first,$second],true));
update_post_meta($l,'_nd_assigned_at',time()-1000);NDVN_Teams::reassign_due();
t('hết người → báo trưởng nhóm, ngừng chuyển',get_post_meta($l,'_nd_team_lapsed',true)==='1'&&(int)get_post_meta($l,'_nd_assigned',true)===$third);
$l2=$ls[1];update_post_meta($l2,'_nd_team_called',time());update_post_meta($l2,'_nd_assigned_at',time()-1000);$who=(int)get_post_meta($l2,'_nd_assigned',true);NDVN_Teams::reassign_due();
t('đã gọi → không chuyển',(int)get_post_meta($l2,'_nd_assigned',true)===$who);
$s=NDVN_Teams::stats($t);t('thống kê có đủ thành viên',count($s)===3&&$s[$L]['live']===1&&$s[$A]['live']===1);
wp_set_current_user($L);$_GET=['tab'=>'gio'];$h=NDVN_Teams::page();t('giỏ hàng chung thấy tin thành viên',strpos($h,'Tin thử thành viên')!==false);
$_GET=['tab'=>'khach'];$h=NDVN_Teams::page();t('trưởng nhóm thấy khách của nhóm',strpos($h,'Tất cả khách của nhóm')!==false&&strpos($h,'0909000111')!==false);
wp_set_current_user($A);$_GET=['tab'=>'caidat'];$h=NDVN_Teams::page();t('thành viên không có tab Cài đặt',strpos($h,'Cài đặt nhóm')===false);
$_GET=[];wp_set_current_user(0);
NDVN_Teams::drop_member($t,$B);t('rời nhóm',NDVN_Teams::team_of($B)===0&&count(NDVN_Teams::members($t))===2);
// dọn
foreach(array_merge([$l0],$ls) as $x)wp_delete_post($x,true);wp_delete_post($p,true);wp_delete_post($pa,true);wp_delete_post($t,true);
require_once ABSPATH.'wp-admin/includes/user.php';foreach($users as $u)wp_delete_user($u);
echo "\n$ok PASS, $bad FAIL\n";
