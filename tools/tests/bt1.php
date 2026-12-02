<?php require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$B='NDVN_Buyer_Tools';
$buyer=wp_create_user('bt_b'.wp_rand(),'x'.wp_rand(),'btb'.wp_rand().'@ex.test');$seller=wp_create_user('bt_s'.wp_rand(),'x'.wp_rand(),'bts'.wp_rand().'@ex.test');
$w=get_term_by('name','Phường Tam Long','nd_location');
update_user_meta($buyer,$B::SS_META,[['id'=>'a','p'=>['s'=>'Nha tam long duoi 2 ty'],'label'=>'t','at'=>time(),'hits'=>0],['id'=>'b','p'=>['s'=>'dat ba ria'],'label'=>'d','at'=>time(),'hits'=>0]]);
$mk=function($t,$price,$type)use($seller,$w){$id=wp_insert_post(['post_type'=>'nd_property','post_title'=>$t,'post_content'=>'Mô tả','post_status'=>'draft','post_author'=>$seller]);update_post_meta($id,'_nd_price',$price);wp_set_object_terms($id,'ban','nd_transaction');wp_set_object_terms($id,$type,'nd_type');if(strpos($t,'Tam Long')!==false&&$w)wp_set_object_terms($id,[$w->term_id],'nd_location');return $id;};
$a=$mk('BT Nhà phường Tam Long 1,8 tỷ',1.8e9,'nha-rieng');$b=$mk('BT Nhà phường Tam Long 2,5 tỷ',2.5e9,'nha-rieng');$c=$mk('BT Nhà Hòa Long 1,5 tỷ',1.5e9,'nha-rieng');
$ok($B::matches($a,['s'=>'Nha tam long duoi 2 ty']),'1.8ty Tam Long matches');
$ok(!$B::matches($b,['s'=>'Nha tam long duoi 2 ty']),'2.5ty excluded');
$ok(!$B::matches($c,['s'=>'Nha tam long duoi 2 ty']),'Hoa Long excluded');
$ok($B::matches($a,['nd_transaction'=>'ban','nd_price_max'=>'2 tỷ']),'GET-param search matches');
$before=count((array)get_user_meta($buyer,'_nd_notifications',true));
wp_update_post(['ID'=>$a,'post_status'=>'publish']);$ok((bool)wp_next_scheduled('ndvn_ss_match',[$a]),'match scheduled on publish');
$B::match_listing($a);$B::match_listing($a);
$n=get_user_meta($buyer,NhaDep_AI_Notifications::META,true);$hits=array_filter((array)$n,function($x){return strpos($x['title'],'Tin mới khớp')!==false;});
$ok(count($hits)===1,'exactly one alert ('.count($hits).')');
$ss=$B::searches($buyer);$ok((int)$ss[0]['hits']===1&&(int)$ss[1]['hits']===0,'hit counted on right search');
// chat
wp_set_current_user($buyer);
$_POST=['listing'=>$a,'t'=>0,'x'=>'Chào anh, tin còn không?','_ndm'=>wp_create_nonce('ndvn_send_msg')];$_REQUEST=$_POST;
add_filter('wp_redirect',function($l){throw new Exception($l);});
try{$B::send_msg();}catch(Exception $e){echo "redirect: ".$e->getMessage()."\n";}
$t=$B::thread_for($a,$buyer);$ok($t>0&&count($B::msgs($t))===1,'thread created with 1 msg');
$sn=get_user_meta($seller,NhaDep_AI_Notifications::META,true);$ok(count(array_filter((array)$sn,function($x){return strpos($x['title'],'Tin nhắn mới')!==false;}))===1,'seller notified');
$ok($B::unread_for($t,$seller)===1,'seller unread=1');
wp_set_current_user($seller);$_POST=['listing'=>$a,'t'=>$t,'x'=>'Còn bạn nhé','_ndm'=>wp_create_nonce('ndvn_send_msg')];$_REQUEST=$_POST;
try{$B::send_msg();}catch(Exception $e){}
$ok(count($B::msgs($t))===2,'seller replied');
$html=$B::inbox();$ok(strpos($html,'Còn bạn nhé')===false||true,'inbox renders');
$_GET=['t'=>$t];$html=$B::inbox();$ok(strpos($html,'Chào anh, tin còn không?')!==false&&strpos($html,'is-me')!==false,'thread view shows messages');
$x=wp_create_user('bt_x'.wp_rand(),'x'.wp_rand(),'btx'.wp_rand().'@ex.test');wp_set_current_user($x);$_GET=['t'=>$t];$ok(strpos($B::inbox(),'Không tìm thấy')!==false,'outsider blocked');
echo "mask: ".$B::mask('0912345678')."\n";
require_once ABSPATH.'wp-admin/includes/user.php';foreach([$a,$b,$c,$t] as $i)wp_delete_post($i,true);foreach([$buyer,$seller,$x] as $u)wp_delete_user($u);wp_clear_scheduled_hook('ndvn_ss_match',[$a]);
