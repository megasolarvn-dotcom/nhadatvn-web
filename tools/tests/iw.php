<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$hcm=get_term_by('name','Hồ Chí Minh','nd_location');
$mk=function($t,$c='',$prov=true)use($hcm){$id=wp_insert_post(['post_type'=>'nd_property','post_title'=>$t,'post_content'=>$c,'post_status'=>'draft']);if($prov&&$hcm)wp_set_object_terms($id,[$hcm->term_id],'nd_location');return $id;};
$n=function($id){$w=NDVN_Auto_Review::infer_ward($id);return $w?$w->name:'-';};
$a=$mk('Đất Tam Long gần trung tâm TP Bà Rịa cũ, nay TP HCM');$ok($n($a)==='Phường Tam Long','bỏ qua "gần … Bà Rịa", chọn Tam Long ('.$n($a).')');
$b=$mk('Bán đất vườn đẹp','Đất nằm tại phường An Đông, sổ hồng riêng');$ok($n($b)==='Phường An Đông','lấy từ mô tả ('.$n($b).')');
$c=$mk('Bán nhà gần chợ Bà Rịa');$ok($n($c)==='-','chỉ có "gần Bà Rịa" → không đoán ('.$n($c).')');
$d=$mk('Bán đất Tam Long','',false);$ok($n($d)==='Phường Tam Long','chưa chọn tỉnh vẫn đoán được ('.$n($d).')');
// full auto-review flow: ward assigned, no ward complaint
$u=wp_create_user('iw_'.wp_rand(),'x'.wp_rand(),'iw'.wp_rand().'@ex.test');
$e=wp_insert_post(['post_type'=>'nd_property','post_title'=>'Đất Tam Long gần trung tâm TP Bà Rịa cũ, nay TP HCM','post_content'=>str_repeat('Đất đẹp, sổ hồng riêng, đường nhựa, gần chợ trường học. ',3),'post_status'=>'draft','post_author'=>$u]);wp_set_object_terms($e,[$hcm->term_id],'nd_location');
$r=NDVN_Auto_Review::check($e);$ok(!preg_grep('/phường\\/xã/u',$r['fix'])&&has_term('Phường Tam Long','nd_location',$e),'check(): tự gán phường, không còn lỗi thiếu phường');
foreach([$a,$b,$c,$d,$e] as $i)wp_delete_post($i,true);require_once ABSPATH.'wp-admin/includes/user.php';wp_delete_user($u);
