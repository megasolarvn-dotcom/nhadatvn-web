<?php
// Kiểm tra chú thích đăng Fanpage chuẩn SEO. Chạy: php tools/tests/fbcaption.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'🔥🔥 B.ÁN NHÀ MẶT TIỀN KINH DOANH SIÊU ĐẸP!!! 🔥🔥',
 'post_content'=>"🔥 NHÀ MẶT TIỀN ĐƯỜNG LỚN, KINH DOANH ĐA NGÀNH.\n• Diện tích 5x20, 3 tầng kiên cố.\n• Đang cho thuê 30 triệu/tháng. Liên hệ 0909 000 111 #nhadep #banhanh\nSổ hồng riêng, công chứng ngay trong ngày. Khu dân cư đông đúc, gần chợ, trường học, bệnh viện, thuận tiện mọi mặt cho gia đình ở hoặc kinh doanh lâu dài, giá tốt nhất khu vực hiện nay cho khách thiện chí."]);
update_post_meta($id,'_nd_area',100);update_post_meta($id,'_nd_price',15000000000);
foreach(['nd_transaction'=>'ban','nd_type'=>'nha-mat-pho'] as $tx=>$slug){$tm=get_term_by('slug',$slug,$tx);if($tm)wp_set_object_terms($id,[(int)$tm->term_id],$tx);}
foreach(['p1','p2','p3','p4','p5','p6'] as $pid){$c=NDVN_FB_Page::caption($id,$pid);$l=explode("\n",$c);
 if($pid==='p1')echo "---\n$c\n---\n";
 t("$pid dòng đầu bắt đầu bằng Bán",(bool)preg_match('/^\S+ Bán /u',$l[0]));
 t("$pid không còn B.ÁN / IN HOA",strpos($c,'B.ÁN')===false&&strpos($c,'SIÊU ĐẸP')===false);
 t("$pid không lộ SĐT",strpos($c,'0909')===false);
 t("$pid có #nhadatvn, không #nhadep",strpos($c,'#nhadatvn')!==false&&strpos($c,'#nhadep')===false);
 t("$pid có link",strpos($c,get_permalink($id))!==false);}
$w=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'name'=>'Phường Tam Long']);if($w){wp_set_object_terms($id,[(int)$w[0]->term_id,(int)$w[0]->parent],'nd_location');
 $c=NDVN_FB_Page::caption($id,'p1');echo "---\n$c\n---\n";t('có phường trong dòng SEO',(bool)preg_match('/^\S+ Bán nhà mặt phố Tam Long, /u',$c));t('hashtag #nhadatTamLong',strpos($c,'#nhadatTamLong')!==false);t('không sót chữ "Liên hệ." mồ côi',strpos($c,'Liên hệ.')===false);}
wp_delete_post($id,true);echo "$ok PASS, $bad FAIL\n";
