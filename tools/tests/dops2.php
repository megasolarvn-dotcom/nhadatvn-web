<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$D='NDVN_Daily_Ops';require_once ABSPATH.'wp-admin/includes/user.php';
$w=get_term_by('name','Phường Tam Long','nd_location');$ty=get_term_by('slug','nha-rieng','nd_type');
$b=wp_create_user('d2_b'.wp_rand(),'x'.wp_rand(),'d2b'.wp_rand().'@ex.test');$c=wp_create_user('d2_c'.wp_rand(),'x'.wp_rand(),'d2c'.wp_rand().'@ex.test');
$ids=[];for($i=0;$i<4;$i++){$p=wp_insert_post(['post_type'=>'nd_property','post_title'=>'D2 nhà Tam Long '.$i,'post_status'=>'publish','post_author'=>$b]);wp_set_object_terms($p,[$w->term_id],'nd_location');wp_set_object_terms($p,[$ty->term_id],'nd_type');wp_set_object_terms($p,'ban','nd_transaction');update_post_meta($p,'_nd_price',(2+$i)*1e9);update_post_meta($p,'_nd_area',100);$ids[]=$p;}
$q=wp_insert_post(['post_type'=>'ndvn_buyer_request','post_title'=>'Cần mua nhà Tam Long','post_status'=>'publish','post_author'=>$c]);update_post_meta($q,'_ndvn_req_status','active');update_post_meta($q,'_ndvn_req_ward',$w->term_id);update_post_meta($q,'_ndvn_req_type',$ty->term_id);
$D::buyers_for_brokers();$n=get_user_meta($b,NhaDep_AI_Notifications::META,true);$has=function($s)use(&$n){return (bool)array_filter((array)$n,function($x)use($s){return strpos($x['title'],$s)!==false;});};
$ok($has('khách đang tìm'),'môi giới được báo có khách đang tìm loại nhà họ có');
$D::market_newsletter();$n=get_user_meta($b,NhaDep_AI_Notifications::META,true);$ok($has('Bản tin thị trường'),'bản tin thị trường tháng');
$x=array_values(array_filter((array)$n,function($x){return strpos($x['title'],'Bản tin')!==false;}));echo '  → ',$x?end($x)['body']:'',"\n";
for($i=0;$i<25;$i++)do_action('wp_login_failed','x');$s=$D::security();$ok($s['failed']>=25,'đếm đăng nhập sai ('.$s['failed'].')');
$t=$D::digest_text($D::data());$ok(strpos($t,'đăng nhập sai')!==false,'báo cáo sáng có cảnh báo dò mật khẩu');echo "  → $t\n";
delete_transient('ndvn_fail_'.wp_date('Ymd'));foreach($ids as $i)wp_delete_post($i,true);wp_delete_post($q,true);wp_delete_user($b);wp_delete_user($c);
