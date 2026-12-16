<?php
// Mô tả chuẩn SEO từ form phân tích tin. php tools/tests/seo_desc.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
wp_set_current_user((int)(get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0]??1));
$raw="Nắm chủB.án Lô Đất Khu tđc Kim Dinh – Phường Kim Dinh – TP Bà Rịa. Cửa Ngõ TP Bà Rịa\nDiện tích 5x20=100m2 full thổ cư, đường 12m, sổ hồng riêng.\nGần chợ, trường học, KCN.\nGiá 1,88 tỷ. LH 0909 000 111";
$a=NDVN_Intake_Analyzer::analyze($raw);$d=$a['seo_desc'];
t('câu đầu có nhu cầu + loại + diện tích + giá',(bool)preg_match('/^Bán đất[^\n]*100 m²[^\n]*giá 1,88 tỷ\./u',$d));
t('không lặp lại thông số (trang đã có ô thông số)',strpos($d,'Thông tin chính:')===false&&strpos($d,'Vị trí:')===false);
t('ghi tên khu vực cũ để người tìm tên cũ vẫn thấy',strpos(explode("\n",$d)[0],'TP Bà Rịa')!==false);
t('không lộ SĐT',strpos($d,'0909')===false);
t('không còn B.án, không lặp dòng tiêu đề',strpos($d,'B.án')===false&&substr_count($d,'Kim Dinh –')===0);
t('giữ chi tiết gốc',strpos($d,'Gần chợ, trường học, KCN.')!==false);
t('không bịa tiện ích/hướng',strpos($d,'Hướng:')===false);
$b=NDVN_Intake_Analyzer::analyze("Cho thuê nhà nguyên căn 1 trệt 1 lầu hẻm xe hơi Bà Rịa, 2PN 2WC, giá 8 triệu/tháng. Liên hệ 0909000111");
t('cho thuê: giá theo tháng, không ghi /m²',strpos($b['seo_desc'],'8 triệu/tháng')!==false&&strpos($b['seo_desc'],'/m²')===false);
t('cho thuê: không sót chữ "Liên hệ."',strpos($b['seo_desc'],'Liên hệ.')===false);
$f=NDVN_Broker_Quick::extract($raw);t('form điền sẵn mô tả chuẩn SEO',strpos($f['fields']['nd_description'],'Gần chợ, trường học, KCN.')!==false&&strpos($f['fields']['nd_description'],'Thông tin chính:')===false);
$res=NhaDep_AI_Quick_Intake::create_from_text($raw."\nmã thử ".wp_generate_password(6,false));$c=get_post_field('post_content',$res['id']);
t('tin nhập nhanh dùng mô tả chuẩn SEO',strpos($c,'Gần chợ, trường học, KCN.')!==false&&strpos($c,'Thông tin chính:')===false);
echo "---\n".wp_strip_all_tags($c)."\n---\n";
wp_delete_post($res['id'],true);
echo "== $ok PASS, $bad FAIL\n";
