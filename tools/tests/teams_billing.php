<?php
// Nhóm môi giới đợt 2: gói nhóm, nhóm sáng lập, đơn chuyển khoản, ví lượt chung, nổi bật khu vực. php tools/tests/teams_billing.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$saved=get_option(NDVN_Team_Plans::OPT,null);delete_option(NDVN_Team_Plans::OPT);
$mk=function($login){$u=wp_insert_user(['user_login'=>$login.wp_rand(1000,9999),'user_pass'=>wp_generate_password(),'role'=>'author','display_name'=>$login]);update_user_meta($u,'nd_profile_type','agent');return $u;};
$L=$mk('tn');$A=$mk('a');$B=$mk('b');$C=$mk('c');$D=$mk('d');$users=[$L,$A,$B,$C,$D];
$t=NDVN_Teams::create($L,'Nhóm Gói Thử','','');$tok=get_post_meta($t,'_nd_team_token',true);
update_post_meta($t,'_nd_team_founder','0');
t('mặc định TẮT bán → miễn phí đủ tính năng',NDVN_Team_Plans::plan($t)==='open'&&NDVN_Team_Plans::has($t,'route')&&NDVN_Team_Plans::limit($t)===30);
t('tắt bán → không tạo được đơn',is_wp_error(NDVN_Team_Plans::create_order($L,'pro',1)));
update_option(NDVN_Team_Plans::OPT,['on'=>1,'start'=>time()]);
t('bật bán → nhóm thường về gói Miễn phí',NDVN_Team_Plans::plan($t)==='free'&&!NDVN_Team_Plans::has($t,'route')&&!NDVN_Team_Plans::has($t,'stats'));
NDVN_Teams::join($A,$tok);NDVN_Teams::join($B,$tok);
t('gói Miễn phí tối đa 3 người',is_wp_error(NDVN_Teams::join($C,$tok))&&count(NDVN_Teams::members($t))===3);
update_post_meta($t,'_nd_team_route','1');t('gói Miễn phí không tự chia khách',!NDVN_Teams::routing($t));
t('thành viên không đặt được gói',is_wp_error(NDVN_Team_Plans::create_order($A,'pro',1)));
$o=NDVN_Team_Plans::create_order($L,'pro',3);
t('trưởng nhóm tạo đơn Pro 3 tháng = 597.000đ',!is_wp_error($o)&&(int)get_post_meta($o,'_nd_to_price',true)===597000&&get_post_meta($o,'_nd_to_code',true)==='NDTEAM-'.$o);
t('không tạo 2 đơn chờ cùng lúc',is_wp_error(NDVN_Team_Plans::create_order($L,'business',1)));
t('đơn chờ chưa bật gói',NDVN_Team_Plans::plan($t)==='free');
$g=apply_filters('ndvn_order_groups',[]);t('đơn hiện trong Duyệt đơn',in_array(NDVN_Team_Plans::ORDER,array_column($g,1),true));
t('xác nhận đã nhận tiền → bật Pro',NDVN_Team_Plans::apply($o,'approve',1)===true&&NDVN_Team_Plans::plan($t)==='pro');
$u1=(int)get_post_meta($t,'_nd_team_plan_until',true);t('hạn khoảng 90 ngày',abs($u1-time()-90*DAY_IN_SECONDS)<60);
t('không duyệt lại đơn đã xử lý',is_wp_error(NDVN_Team_Plans::apply($o,'approve',1))&&(int)get_post_meta($t,'_nd_team_plan_until',true)===$u1);
t('Pro: tự chia khách + bảng + 10 người',NDVN_Teams::routing($t)&&NDVN_Team_Plans::has($t,'stats')&&NDVN_Teams::join($C,$tok)===$t);
$o2=NDVN_Team_Plans::create_order($L,'pro',1);NDVN_Team_Plans::apply($o2,'approve',1);
t('gia hạn cộng nối tiếp',abs((int)get_post_meta($t,'_nd_team_plan_until',true)-$u1-30*DAY_IN_SECONDS)<60);
$o3=NDVN_Team_Plans::create_order($L,'pro',1);NDVN_Team_Plans::apply($o3,'reject',1);t('từ chối → không đổi hạn',get_post_meta($o3,'_nd_to_status',true)==='rejected'&&abs((int)get_post_meta($t,'_nd_team_plan_until',true)-$u1-30*DAY_IN_SECONDS)<60);
update_post_meta($t,'_nd_team_plan_until',time()-10);t('hết hạn → về Miễn phí',NDVN_Team_Plans::plan($t)==='free');
// nhóm sáng lập
update_post_meta($t,'_nd_team_founder','1');t('sáng lập giảm 50%: Pro 100.000đ',NDVN_Team_Plans::price($t,'pro')===100000);
t('sáng lập chưa đủ 10 tin → chưa miễn phí',NDVN_Team_Plans::plan($t)==='free');
$ps=[];for($i=0;$i<10;$i++)$ps[]=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Tin gói '.$i,'post_author'=>$i%2?$A:$L]);
t('sáng lập đủ 10 tin → Pro miễn phí',NDVN_Team_Plans::plan($t)==='pro');
update_option(NDVN_Team_Plans::OPT,['on'=>1,'start'=>time()-7*30*DAY_IN_SECONDS]);t('quá 6 tháng → hết miễn phí',NDVN_Team_Plans::plan($t)==='free');
// ví lượt
update_post_meta($t,'_nd_team_plan','pro');update_post_meta($t,'_nd_team_plan_until',time()+DAY_IN_SECONDS);
update_user_meta($L,'_nd_bc_credits',5);
t('trưởng nhóm chia 3 lượt cho thành viên',NDVN_Team_Plans::give_credits($L,$A,3)===true&&(int)get_user_meta($L,'_nd_bc_credits',true)===2&&(int)get_user_meta($A,'_nd_bc_credits',true)===3);
t('không chuyển quá số đang có',is_wp_error(NDVN_Team_Plans::give_credits($L,$A,9))&&(int)get_user_meta($L,'_nd_bc_credits',true)===2);
t('thành viên không chuyển cho thành viên khác',is_wp_error(NDVN_Team_Plans::give_credits($A,$B,1)));
t('thành viên trả lượt cho trưởng nhóm',NDVN_Team_Plans::give_credits($A,$L,1)===true&&(int)get_user_meta($L,'_nd_bc_credits',true)===3);
t('không chuyển ra ngoài nhóm',is_wp_error(NDVN_Team_Plans::give_credits($L,$D,1)));
t('có lịch sử chuyển lượt',count((array)get_post_meta($t,'_nd_team_wallet_log',true))===2);
update_post_meta($t,'_nd_team_plan_until',time()-10);update_option(NDVN_Team_Plans::OPT,['on'=>1,'start'=>time()-7*30*DAY_IN_SECONDS]);
t('gói Miễn phí → khóa ví lượt',is_wp_error(NDVN_Team_Plans::give_credits($L,$A,1)));
// nổi bật
$term=wp_insert_term('Tỉnh Thử '.wp_rand(100,999),'nd_location');$tid=$term['term_id'];update_post_meta($t,'_nd_team_province',$tid);
t('gói thường không nổi bật',NDVN_Team_Plans::featured_box($tid)==='');
update_post_meta($t,'_nd_team_plan','business');update_post_meta($t,'_nd_team_plan_until',time()+DAY_IN_SECONDS);
t('Doanh nghiệp → hiện ở Nhóm nổi bật của tỉnh',strpos(NDVN_Team_Plans::featured_box($tid),'Nhóm Gói Thử')!==false);
update_post_meta($t,'_nd_team_plan_until',time()-10);update_post_meta($t,'_nd_team_featured_until',time()+DAY_IN_SECONDS);
t('nổi bật thủ công (quản trị bật) cũng hiện',strpos(NDVN_Team_Plans::featured_box($tid),'Nhóm Gói Thử')!==false);
wp_set_current_user($L);$_GET=['tab'=>'goi'];$h=NDVN_Teams::page();t('tab Gói nhóm có bảng giá + nút tạo đơn',strpos($h,'Tạo đơn chuyển khoản')!==false&&strpos($h,'NDTEAM-'.$o)!==false);
$_GET=['tab'=>'tongquan'];$h=NDVN_Teams::page();t('gói Miễn phí → bảng trưởng nhóm bị khóa',strpos($h,'🔒')!==false&&strpos($h,'Bảng xếp hạng tuần')===false);
wp_set_current_user(0);$_GET=[];
// dọn
foreach(array_merge($ps,[$o,$o2,$o3]) as $x)wp_delete_post($x,true);foreach(NDVN_Teams::members($t) as $m)delete_user_meta($m,'nd_team_id');wp_delete_post($t,true);wp_delete_term($tid,'nd_location');
require_once ABSPATH.'wp-admin/includes/user.php';foreach($users as $u)wp_delete_user($u);
if($saved===null)delete_option(NDVN_Team_Plans::OPT);else update_option(NDVN_Team_Plans::OPT,$saved);
echo "\n$ok PASS, $bad FAIL\n";
