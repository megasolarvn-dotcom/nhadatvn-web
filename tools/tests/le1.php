<?php require $argv[1].'/wp-load.php';
$E='NhaDep_AI_Listing_Entitlements';$now=time();$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$u=wp_create_user('le_'.wp_rand(),wp_generate_password(),'le'.wp_rand().'@ex.test');
// active pro plan for 30 days
NDVN_Broker_Growth::grant($u,30,60,60,0,'pro');
$until=$E::plan_until($u);$ok(abs($until-($now+30*86400))<60,'plan_until ~30d');
// new listing: snapshot 60d (> plan 30d)
$p=wp_insert_post(['post_type'=>'nd_property','post_title'=>'LE test','post_status'=>'pending','post_author'=>$u]);wp_update_post(['ID'=>$p,'post_status'=>'publish']);
$ex=(int)get_post_meta($p,'_nd_plan_listing_expires',true);$ok(abs($ex-($now+60*86400))<60,'new listing min 60d');
// renew +90 days -> plan to ~120d, listing extended
NDVN_Broker_Growth::grant($u,90,60,60,0,'pro');
$ex2=(int)get_post_meta($p,'_nd_plan_listing_expires',true);$ok(abs($ex2-($now+120*86400))<60,'renewal extends listing to plan end ('.round(($ex2-$now)/86400).'d)');
// simulate listing reaching its date while plan active -> cron keeps it
update_post_meta($p,'_nd_plan_listing_expires',$now-10);$E::expire_listings();clean_post_cache($p);
$ok(get_post_status($p)==='publish'&&(int)get_post_meta($p,'_nd_plan_listing_expires',true)>$now+100*86400,'cron keeps listing while plan active');
// plan lapsed -> cron expires
update_user_meta($u,'_nd_agent_expires',$now-5);delete_user_meta($u,'_nd_cp_membership');
update_post_meta($p,'_nd_plan_listing_expires',$now-10);$E::expire_listings();clean_post_cache($p);
$ok(get_post_status($p)==='draft'&&get_post_meta($p,'_nd_plan_listing_expired',true)==='1','lapsed plan -> listing expires');
// free user listing: no expiry
$f=wp_create_user('lf_'.wp_rand(),wp_generate_password(),'lf'.wp_rand().'@ex.test');
$q=wp_insert_post(['post_type'=>'nd_property','post_title'=>'LF','post_status'=>'publish','post_author'=>$f]);
$ok(!metadata_exists('post',$q,'_nd_plan_listing_expires'),'free listing never expires');
require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_post($p,true);wp_delete_post($q,true);wp_delete_user($u);wp_delete_user($f);
echo "backfill opt: ".(get_option('ndvn_listing_sync_1')?'set':'no')."\n";
