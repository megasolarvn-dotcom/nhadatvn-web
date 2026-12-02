<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$V='NDVN_Valuation';
$id=wp_insert_post(['post_type'=>'nd_property','post_title'=>'Bán đất chính chủ phường Tam Long, Tphcm','post_content'=>'Đất gần khu biệt thự, đường 2 tầng xe','post_status'=>'draft']);update_post_meta($id,'_nd_price',1.39e9);update_post_meta($id,'_nd_area',100);wp_set_object_terms($id,'nha-rieng','nd_type');
$p=$V::profile($id);$ok($p['build']==='none'&&$p['bval']==0,'Bán đất… → đất trống, không có giá trị nhà ('.$p['build'].')');
$id2=wp_insert_post(['post_type'=>'nd_property','post_title'=>'Bán đất có sẵn nhà cấp 4','post_content'=>'','post_status'=>'draft']);update_post_meta($id2,'_nd_price',2e9);update_post_meta($id2,'_nd_area',100);
$p2=$V::profile($id2);$ok($p2['build']==='cap4','Bán đất có sẵn nhà cấp 4 → cấp 4 ('.$p2['build'].')');
wp_delete_post($id,true);wp_delete_post($id2,true);
// public vs owner on An Dong listing
$L=get_page_by_path('ban-nha-rieng-4x16m-hem-8m-phuong-an-dong-ho-chi-minh',OBJECT,'nd_property');list($pr,$wa)=NDVN_Market_Insights::select_for_property($L->ID);
wp_set_current_user(0);$h=$V::widget($L->ID,$pr,$wa);$ok(strpos($h,'Giá đất của tin này')!==false&&strpos($h,'Chi tiết định giá')===false&&strpos($h,'Giá trị nhà')===false,'public: compact, no breakdown');
wp_set_current_user((int)$L->post_author);$h=$V::widget($L->ID,$pr,$wa);$ok(strpos($h,'chỉ bạn thấy')!==false&&strpos($h,'Giá trị nhà ước tính')!==false,'owner: sees breakdown');
