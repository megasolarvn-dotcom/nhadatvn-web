<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$V='NDVN_Valuation';
wp_set_current_user(1);
$mk=function($t,$c,$price,$area,$type){$id=wp_insert_post(['post_type'=>'nd_property','post_title'=>$t,'post_content'=>$c,'post_status'=>'draft']);update_post_meta($id,'_nd_price',$price);update_post_meta($id,'_nd_area',$area);wp_set_object_terms($id,'ban','nd_transaction');wp_set_object_terms($id,$type,'nd_type');return $id;};
$a=$mk('Đất vườn 1000m2 có 100m2 thổ cư','Đất trồng cây lâu năm, có 100m2 thổ cư',2e9,1000,'dat-nong-nghiep');$pa=$V::profile($a);
$ok($pa['land']==='tho_cu_mot_phan'&&(int)$pa['res']===100&&$pa['build']==='none','vườn+100 thổ cư → một phần ('.$pa['land'].','.$pa['res'].')');
$b=$mk('Đất ruộng chưa lên thổ cư','Đất lúa',8e8,2000,'dat-nong-nghiep');$pb=$V::profile($b);$ok($pb['land']==='nong_nghiep','đất ruộng → nông nghiệp');
$c=$mk('Nhà cấp 4 cũ cần sửa','Nhà cấp 4, nhà cũ, full thổ cư',3e9,100,'nha-rieng');$pc=$V::profile($c);$ok($pc['build']==='cap4'&&$pc['cond']==='cu'&&$pc['land']==='tho_cu_full','cấp 4 cũ full thổ cư');
$d=$mk('Biệt thự mới xây 1 trệt 2 lầu','Biệt thự sân vườn mới xây',20e9,300,'biet-thu');$pd=$V::profile($d);$ok($pd['build']==='biet_thu'&&(int)$pd['floors']===3&&$pd['cond']==='moi','biệt thự mới 3 tầng ('.$pd['floors'].')');
$e=$mk('Đất nền tặng sổ','Đất nền thổ cư, tặng bàn ghế',1.5e9,100,'dat-nen');$pe=$V::profile($e);$ok($pe['build']==='none','"tặng" không bị hiểu thành tầng');
// structured override via POST
$_POST=['nd_residential_area'=>'60','nd_floors'=>'4','nd_house_state'=>'kien_co_moi'];do_action('save_post_nd_property',$c,get_post($c));
wp_update_post(['ID'=>$c,'post_title'=>'Nhà cấp 4 cũ cần sửa (đã xây lại)']);$pc2=$V::profile($c);
$ok($pc2['build']==='kien_co'&&$pc2['cond']==='moi'&&(int)$pc2['floors']===4&&(int)$pc2['res']===60&&$pc2['land']==='tho_cu_mot_phan','nhập tay ghi đè ('.$pc2['build'].','.$pc2['floors'].','.$pc2['land'].')');
$_POST=[];
foreach([$a,$b,$c,$d,$e] as $i)wp_delete_post($i,true);
echo strlen($V::field_html(0,'nd_'))>200?"PASS field html\n":"FAIL field html\n";
