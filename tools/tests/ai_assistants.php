<?php
// Trợ lý tự động: nhắc gọi khách nhóm, xếp hạng tuần, nhắc bổ sung tin. php tools/tests/ai_assistants.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$mk=function($login,$type){$u=wp_insert_user(['user_login'=>$login.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'role'=>'author','display_name'=>$login]);update_user_meta($u,'nd_profile_type',$type);return $u;};
$notes=function($u){return NhaDep_AI_Notifications::items($u);};
$L=$mk('asst_lead','agent');$A=$mk('asst_a','agent');$O=$mk('asst_owner','owner');$users=[$L,$A,$O];$posts=[];
$t=NDVN_Teams::create($L,'Nhóm Trợ Lý','Bà Rịa','');NDVN_Teams::join($A,get_post_meta($t,'_nd_team_token',true));
$p=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin nhóm trợ lý','post_author'=>$L]);$posts[]=$p;
$l=wp_insert_post(['post_type'=>'nd_lead','post_status'=>'private','post_title'=>'Khách thử']);$posts[]=$l;
update_post_meta($l,'_nd_property',$p);update_post_meta($l,'_nd_team',$t);update_post_meta($l,'_nd_assigned',$A);update_post_meta($l,'_nd_assigned_at',time()-3*HOUR_IN_SECONDS);
$l2=wp_insert_post(['post_type'=>'nd_lead','post_status'=>'private','post_title'=>'Khách mới']);$posts[]=$l2;
update_post_meta($l2,'_nd_team',$t);update_post_meta($l2,'_nd_assigned',$L);update_post_meta($l2,'_nd_assigned_at',time()-600);
$d=NDVN_AI_Assistants::team_nudge(true);
t('xem trước: nhắc người có khách chưa gọi quá 2 giờ',isset($d[$A])&&$d[$A]===1);
t('khách mới chia 10 phút chưa nhắc',!isset($d[$L]));
$before=count($notes($A));NDVN_AI_Assistants::team_nudge(false);
t('gửi thông báo nhắc gọi',count($notes($A))===$before+1);
NDVN_AI_Assistants::team_nudge(false);t('mỗi ngày chỉ nhắc 1 lần',count($notes($A))===$before+1);
update_post_meta($l,'_nd_team_called',time());delete_user_meta($A,'_nd_asst_nudge');
t('đã gọi thì không nhắc nữa',!isset(NDVN_AI_Assistants::team_nudge(true)[$A]));
$w=NDVN_AI_Assistants::team_weekly(true);t('xem trước xếp hạng tuần có nhóm',isset($w[$t])&&$w[$t]['new']===1&&$w[$t]['called']===1);
$bl=count($notes($L));$ba=count($notes($A));NDVN_AI_Assistants::team_weekly(false);
t('trưởng nhóm + thành viên nhận bảng tuần',count($notes($L))===$bl+1&&count($notes($A))===$ba+1);
NDVN_AI_Assistants::team_weekly(false);t('mỗi tuần chỉ gửi 1 lần',count($notes($L))===$bl+1);
// chất lượng tin
$bad1=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin thiếu thông tin','post_author'=>$O]);$posts[]=$bad1;
$q=NDVN_AI_Assistants::quality_run(true);
t('tin thiếu ảnh/giá → chủ tin được nhắc',isset($q[$O])&&$q[$O]['n']>=1&&in_array('ghi giá',$q[$O]['tips'],true));
$bo=count($notes($O));NDVN_AI_Assistants::quality_run(false);
t('gửi thông báo bổ sung tin',count($notes($O))===$bo+1);
NDVN_AI_Assistants::quality_run(false);t('2 tuần mới nhắc lại',count($notes($O))===$bo+1&&!isset(NDVN_AI_Assistants::quality_run(true)[$O]));
$c=NDVN_AI_Assistants::cfg();t('mặc định bật cả 2 trợ lý',$c['team']===1&&$c['quality']===1);
$admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user((int)$admin[0]);
ob_start();NDVN_AI_Assistants::tab();$h=ob_get_clean();t('trang Trợ lý tự động hiện xem trước + nhật ký',strpos($h,'Xem trước lần chạy tới')!==false&&strpos($h,'Nhật ký')!==false);
wp_set_current_user(0);
t('lịch chạy hằng ngày đã đặt',(bool)wp_next_scheduled('ndvn_asst_daily'));
// dọn
foreach($posts as $x)wp_delete_post($x,true);wp_delete_post($t,true);require_once ABSPATH.'wp-admin/includes/user.php';foreach($users as $u)wp_delete_user($u);
echo "Kết quả: $ok PASS, $bad FAIL\n";
