<?php
// Tự chuẩn hóa tin đăng của người dùng. php tools/tests/tidy.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;$t=function($c,$m)use(&$ok,&$bad){echo ($c?'PASS ':'FAIL ').$m."\n";$c?$ok++:$bad++;};
$title='BÁN GẤP NHÀ MẶT TIỀN PHƯỜNG TAM LONG GIÁ 1TY450!!!🔥🔥🔥🔥';
$body="BÁN GẤP NHÀ 1 TRỆT 1 LẦU CHÍNH CHỦ!!!!\n\n\n- dt 5x20 =100m\n- sổ hồng riêng , công chưng ngay\n- giá 2ty5 có thương lượng.....\nLh chính chủ";
$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'pending','post_title'=>$title,'post_content'=>$body,'post_author'=>1]);
$p=get_post($id);echo "  → ".$p->post_title."\n  → ".str_replace("\n"," | ",$p->post_content)."\n";
$t($p->post_title==='Bán gấp nhà mặt tiền phường Tam Long giá 1 tỷ 450!🔥','tiêu đề hết IN HOA, dấu ! và emoji lặp');
$t(strpos($p->post_content,'Bán gấp nhà 1 trệt 1 lầu chính chủ!')===0,'dòng đầu hết IN HOA, ! lặp');
$t(strpos($p->post_content,'• Dt 5m x 20m = 100m²')!==false,'kích thước chuẩn, gạch đầu dòng');
$t(strpos($p->post_content,'công chứng')!==false&&strpos($p->post_content,'2 tỷ')!==false,'sửa chữ sai, giá');
$t(strpos($p->post_content,"\n\n\n")===false,'bỏ dòng trống thừa');
$before=[$p->post_title,$p->post_content];wp_update_post(['ID'=>$id,'post_title'=>$p->post_title,'post_content'=>$p->post_content]);$p2=get_post($id);
$t([$p2->post_title,$p2->post_content]===$before,'sửa lại nhiều lần vẫn giữ nguyên (ổn định)');
$h=wp_insert_post(['post_type'=>'nd_property','post_status'=>'pending','post_title'=>'Nhà đẹp','post_content'=>"<p>ĐOẠN HTML GIỮ NGUYÊN!!!</p>",'post_author'=>1]);
$t(get_post($h)->post_content==="<p>ĐOẠN HTML GIỮ NGUYÊN!!!</p>",'mô tả HTML không đụng tới');
$n=wp_insert_post(['post_type'=>'nd_property','post_status'=>'pending','post_title'=>'Bán đất Hòa Long 7x37m, sổ riêng','post_content'=>"Đất đẹp, đường bê tông 6m.\nGiá 2,3 tỷ.",'post_author'=>1]);
$t(get_post($n)->post_title==='Bán đất Hòa Long 7x37m, sổ riêng'&&get_post($n)->post_content==="Đất đẹp, đường bê tông 6m.\nGiá 2,3 tỷ.",'tin đã đẹp thì không đổi');
$x=wp_insert_post(['post_type'=>'post','post_status'=>'draft','post_title'=>'BÀI VIẾT IN HOA','post_content'=>'x']);
$t(get_post($x)->post_title==='BÀI VIẾT IN HOA','không đụng bài viết thường');
foreach([$id,$h,$n,$x] as $z)wp_delete_post($z,true);
echo "== $ok PASS, $bad FAIL\n";
