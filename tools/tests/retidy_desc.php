<?php
// Viết lại mô tả tin cũ theo khung SEO (giữ bản gốc). php tools/tests/retidy_desc.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
add_filter('pre_http_request',function($p,$a,$u){return strpos($u,'graph.facebook.com')!==false?['body'=>'{}','response'=>['code'=>200]]:$p;},10,3);
$term=function($n,$tax,$par=0){$t=term_exists($n,$tax,$par);if(!$t)$t=wp_insert_term($n,$tax,['parent'=>$par]);return (int)$t['term_id'];};
$prov=$term('Bà Rịa - Vũng Tàu','nd_location');$ward=$term('Phường Tam Long','nd_location',$prov);
$ban=$term('Bán','nd_transaction');$thue=$term('Cho thuê','nd_transaction');$dat=$term('Đất nền','nd_type');$nha=$term('Nhà phố','nd_type');
$mk=function($t,$c,$tx,$ty,$meta)use($ward){$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'tmp','post_content'=>'tmp']);
 global $wpdb;$wpdb->update($wpdb->posts,['post_title'=>$t,'post_content'=>$c],['ID'=>$id]);clean_post_cache($id);
 wp_set_object_terms($id,[$ward],'nd_location');wp_set_object_terms($id,[$tx],'nd_transaction');wp_set_object_terms($id,[$ty],'nd_type');
 foreach($meta as $k=>$v)update_post_meta($id,'_nd_'.$k,$v);return $id;};
$c1="<p>Đất đẹp gần chợ, đường nhựa 8m.<br />\nKhu dân cư đông đúc.</p>\n<p>Liên hệ 0909 000 111</p>";
$a=$mk('Bán đất Tam Long 120m2 giá 1,29 tỷ',$c1,$ban,$dat,['area'=>120,'width'=>6,'length'=>20,'price'=>1290000000,'legal'=>'sổ hồng riêng']);
$b=$mk('Cho thuê nhà phố Tam Long',"Nhà 1 trệt 1 lầu, có sân để xe.\n5tr/1.Tháng.(hđ ký 2 năm)\nLH 0909 000 111",$thue,$nha,['area'=>80,'price'=>5000000,'floors'=>2,'bedrooms'=>2]);
$c=$mk('Bán đất có hình',"<p>Xem ảnh</p><figure><img src=\"x.jpg\"></figure>",$ban,$dat,['area'=>100]);
$mod=get_post_field('post_modified',$a);
t('viết lại tin bán',NDVN_Retidy::desc_one($a));
$na=get_post_field('post_content',$a);
t('không lặp thông số/địa chỉ',strpos($na,'Thông tin chính:')===false&&strpos($na,'Vị trí:')===false&&substr_count($na,'120 m')===1);
t('câu mở đầu có loại, diện tích, nơi, giá',strpos($na,'Bán đất nền 120 m² tại phường Tam Long, Bà Rịa - Vũng Tàu, giá 1,29 tỷ')!==false);
t('giữ ý người đăng',strpos($na,'Đất đẹp gần chợ, đường nhựa 8m.')!==false&&strpos($na,'Khu dân cư đông đúc.')!==false);
t('bỏ dòng chỉ có liên hệ / số điện thoại',strpos($na,'0909')===false);
t('giữ dạng đoạn văn HTML',strpos($na,'<p>')!==false);
t('lưu bản gốc',(get_post_meta($a,'_ndvn_desc_bak',true)['content']??'')===$c1);
t('không đổi ngày sửa',get_post_field('post_modified',$a)===$mod);
t('chạy lại không đổi nữa',!NDVN_Retidy::desc_one($a));
t('viết lại tin cho thuê',NDVN_Retidy::desc_one($b));$nb=get_post_field('post_content',$b);
t('giá thuê theo tháng',strpos($nb,'5 triệu/tháng')!==false&&strpos($nb,'người cho thuê')!==false);
t('bỏ dòng chỉ nhắc lại giá kiểu 5tr/tháng',strpos($nb,'5tr')===false);
// tin đã viết lại theo khung cũ (3.39.0) -> viết lại từ bản gốc, không chồng khung
$d=$mk('Bán gấp 1 tỷ 450, đất Hòa Long – phường Tam Long, TP Bà Rịa',"<p>cũ</p>",$ban,$dat,['area'=>258,'price'=>1450000000]);
$orig="<p>Bán gấp trong 10 ngày, 1 tỷ 450, đất Hòa Long – Phường Tam Long, TP Bà Rịa.<br />\nGần điểm xuống và lên cao tốc.</p>";
update_post_meta($d,'_ndvn_desc_bak',['content'=>$orig,'at'=>1]);
t('viết lại tin đã có khung cũ',NDVN_Retidy::desc_one($d));$nd=get_post_field('post_content',$d);
t('bỏ dòng lặp tiêu đề, giữ ý mới',strpos($nd,'Bán gấp trong 10 ngày')===false&&strpos($nd,'Gần điểm xuống và lên cao tốc.')!==false);
t('ghi khu vực cũ xã Hòa Long (TP Bà Rịa)',strpos($nd,'(trước đây là xã Hòa Long, TP Bà Rịa)')!==false);
t('vẫn giữ bản gốc ban đầu',get_post_meta($d,'_ndvn_desc_bak',true)['content']===$orig);
echo $nd,"\n";wp_delete_post($d,true);
t('bài có hình/trình bày phức tạp giữ nguyên',!NDVN_Retidy::desc_one($c));
t('khôi phục được bản gốc',NDVN_Retidy::desc_restore($a)&&get_post_field('post_content',$a)===$c1);
echo $na,"\n----\n",$nb,"\n";
foreach([$a,$b,$c] as $id)wp_delete_post($id,true);
// đợt cũ đang chạy không được ghi đè trạng thái của đợt mới
$old=['phase'=>'fb','started'=>1,'web_seen'=>99];update_option('ndvn_retidy',['phase'=>'web','started'=>2],false);
t('đợt cũ không ghi đè đợt mới',!NDVN_Retidy::save($old)&&NDVN_Retidy::st()['started']===2);
t('đợt hiện tại vẫn lưu được',NDVN_Retidy::save(['phase'=>'done','started'=>2])&&NDVN_Retidy::st()['phase']==='done');
echo "\n$ok PASS, $bad FAIL\n";
