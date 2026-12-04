<?php define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$ward=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'childless'=>true,'number'=>1])[0];$type=get_terms(['taxonomy'=>'nd_type','hide_empty'=>false,'number'=>1])[0];
$ids=[];for($i=0;$i<3;$i++){$id=wp_insert_post(['post_type'=>'ndvn_buyer_request','post_status'=>'publish','post_title'=>'t']);foreach(['purpose'=>'sale','type'=>$type->term_id,'province'=>$ward->parent,'ward'=>$ward->term_id,'min'=>0,'max'=>1500000000,'phone'=>'0909123456','note'=>'SECRETNOTE','status'=>'active'] as $k=>$v)update_post_meta($id,'_ndvn_req_'.$k,$v);$ids[]=$id;}
$u=get_users(['number'=>1])[0];$old=get_user_meta($u->ID,'_ndvn_saved_searches',true);
update_user_meta($u->ID,'_ndvn_saved_searches',[['id'=>'x','p'=>['nd_transaction'=>'cho-thue','nd_ward'=>$ward->slug,'nd_price_max'=>'5 triệu','s'=>'phòng trọ 0909123456'],'label'=>'x','at'=>time(),'hits'=>0]]);
delete_transient('ndvn_demand_90');$d=NDVN_Demand::summary(90);$j=wp_json_encode($d,JSON_UNESCAPED_UNICODE);
echo ($d['requests']>=3?'PASS':'FAIL')." requests {$d['requests']}\n";echo ($d['saved_searches']>=1?'PASS':'FAIL')." saved\n";
echo (strpos($j,'0909123456')===false&&strpos($j,'SECRETNOTE')===false?'PASS':'FAIL')." no personal data\n";
echo (strpos($j,'1–2 tỷ')!==false?'PASS':'FAIL')." price bucket\n";echo (isset($d['prices']['3–7 triệu/tháng'])?'PASS':'FAIL')." rent bucket\n";
echo $d['top'][0]['label']."\n";
foreach($ids as $id)wp_delete_post($id,true);if($old)update_user_meta($u->ID,'_ndvn_saved_searches',$old);else delete_user_meta($u->ID,'_ndvn_saved_searches');delete_transient('ndvn_demand_90');
