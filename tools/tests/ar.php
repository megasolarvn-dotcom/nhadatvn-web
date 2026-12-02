<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
global $wpdb;$sent=[];add_filter('pre_http_request',function($r,$a,$u){return $r;},10,3);
// capture push queue calls
$q=[];add_action('ndvn_listing_needs_review',function($id,$w)use(&$q){$q[]=['review',$id,$w];},5,2);
$u=wp_create_user('ar_'.wp_rand(),'x'.wp_rand(),'ar'.wp_rand().'@ex.test');wp_set_current_user($u);
$id=wp_insert_post(['post_type'=>'nd_property','post_title'=>'Đất Châu Pha','post_content'=>'ngắn','post_status'=>'draft','post_author'=>$u]);
$t=NDVN_PWA_Push::table();$wpdb->query("INSERT INTO $t (user_id,endpoint,p256dh,auth,staff) VALUES (1,'https://example.invalid/x','a','b',1)") ;$sid=$wpdb->insert_id;
$cnt0=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '_transient_ndvn_pq_%'");
wp_update_post(['ID'=>$id,'post_status'=>'pending']);NDVN_Auto_Review::run_queue();clean_post_cache($id);
$ok(get_post_status($id)==='draft','tin thiếu → tự trả về nháp');
$ok(!$q,'không báo "chờ duyệt" cho quản trị khi tin bị tự trả về');
$ok(strpos(NDVN_Auto_Review::returned_panel(),'Đất Châu Pha')!==false,'mục "Tin vừa tự trả về" hiện tin + lý do');
echo "lý do: ",get_post_meta($id,'_nd_reject_reason',true),"\n";
$wpdb->delete($t,['id'=>$sid]);wp_delete_post($id,true);require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($u);
