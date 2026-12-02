<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$C='NhaDep_AI_Commercial_Plans';$E='NhaDep_AI_Listing_Entitlements';
require_once ABSPATH.'wp-admin/includes/user.php';
$f=wp_create_user('op_f'.wp_rand(),'x'.wp_rand(),'opf'.wp_rand().'@ex.test');$m=wp_create_user('op_m'.wp_rand(),'x'.wp_rand(),'opm'.wp_rand().'@ex.test');$ids=[];
$ok($C::open(),'chế độ đăng tin mở đang bật');$ok($C::listing_limit($f)===0,'không giới hạn số tin');
for($i=0;$i<12;$i++)$ids[]=wp_insert_post(['post_type'=>'nd_property','post_title'=>'OP free '.$i,'post_status'=>'publish','post_author'=>$f,'post_date_gmt'=>gmdate('Y-m-d H:i:s',time()-3*DAY_IN_SECONDS),'post_date'=>date('Y-m-d H:i:s',time()-3*DAY_IN_SECONDS)]);
$ok($C::allows_new_listing($f),'12 tin cũ vẫn đăng tiếp được');
for($i=0;$i<20;$i++)$ids[]=wp_insert_post(['post_type'=>'nd_property','post_title'=>'OP today '.$i,'post_status'=>'pending','post_author'=>$f]);
$ok(!$C::allows_new_listing($f),'20 tin trong 24h → chặn tin thứ 21 ('.$C::created_today($f).')');
$ok(strpos($C::quota_text(),'24 giờ')!==false,'thông báo giới hạn ngày');
// expiry: new publish gets no expiry
$p=wp_insert_post(['post_type'=>'nd_property','post_title'=>'OP exp','post_status'=>'draft','post_author'=>$m]);$ids[]=$p;NDVN_Broker_Growth::grant($m,30,60,60,0,'pro');wp_update_post(['ID'=>$p,'post_status'=>'publish']);
$ok(!metadata_exists('post',$p,'_nd_plan_listing_expires'),'tin của gói không còn hạn hiển thị');
// migration
$x=wp_insert_post(['post_type'=>'nd_property','post_title'=>'OP expired','post_status'=>'draft','post_author'=>$m]);$ids[]=$x;update_post_meta($x,'_nd_plan_listing_expired','1');
update_post_meta($p,'_nd_plan_listing_expires',time()-10);$c0=(int)get_user_meta($m,'_nd_bc_credits',true);
delete_option('ndvn_open_mig_1');$E::open_migration();clean_post_cache($x);
$ok(get_post_status($x)==='publish','tin hết hạn cũ được hiển thị lại');$ok(!metadata_exists('post',$p,'_nd_plan_listing_expires'),'xóa hạn cũ');
$ok((int)get_user_meta($m,'_nd_bc_credits',true)===$c0+2,'gói Chuyên nghiệp được tặng 2 lượt đẩy');
$E::expire_listings();clean_post_cache($p);$ok(get_post_status($p)==='publish','cron không còn ẩn tin');
// stale reminder
$s=wp_insert_post(['post_type'=>'nd_property','post_title'=>'OP stale','post_status'=>'publish','post_author'=>$f,'post_date_gmt'=>gmdate('Y-m-d H:i:s',time()-70*DAY_IN_SECONDS),'post_date'=>date('Y-m-d H:i:s',time()-70*DAY_IN_SECONDS)]);$ids[]=$s;
$E::stale_reminders();$n=get_user_meta($f,NhaDep_AI_Notifications::META,true);$ok((bool)array_filter((array)$n,function($a){return strpos($a['title'],'60 ngày')!==false;}),'nhắc tin đã đăng hơn 60 ngày');
$cnt=count(array_filter((array)$n,function($a){return strpos($a['title'],'60 ngày')!==false;}));$E::stale_reminders();$n=get_user_meta($f,NhaDep_AI_Notifications::META,true);
$ok(count(array_filter((array)$n,function($a){return strpos($a['title'],'60 ngày')!==false;}))===$cnt,'không nhắc lặp lại');
foreach($ids as $i)wp_delete_post($i,true);wp_delete_user($f);wp_delete_user($m);update_option('ndvn_open_mig_1',['at'=>time(),'test'=>1],false);
