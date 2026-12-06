<?php
// Bài thật dạng "7m x 37m =258m có 70m thổ", "thích hợp làm nhà vườn nghỉ dưỡng". php tools/tests/qi3.php /path/wp
define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$t="*Bán gấp trong 10 ngay..1ty450..đất Hòa Long-Phường Tam Long, Tp Bà Rịa..\n*gần điểm xuống và lên cao tốc....\n*Mặt tiền ngang 7m x 37m =258m có 70m thổ..có 3m thoát hiểm\n*Đất mặt tiền đường số 15 Hòa Long( nay là Đại lộ 1) hiện hữu 10m, sắp mở rộng 22m..thích hợp làm nhà vườn nghỉ dưỡng rất đẹp.\n\n*Trước Mua 2ty1 giờ kẹt...ban gấp 1ty450 sổ sẵn..công chưng sang tên thoải mái..\n\n**Lh. 0909 000 111";
$a=NDVN_Intake_Analyzer::analyze($t);
if(!empty($argv[2]))print_r(array_diff_key($a,['raw'=>1]));
$ty=get_term($a['type'],'nd_type');
$ok($ty&&!is_wp_error($ty)&&strpos($ty->slug,'dat')===0,'loại là đất, không phải nghỉ dưỡng ('.($ty->name??'-').')');
$ok($a['area']==258,'diện tích 258 ('.$a['area'].')');
$ok($a['width']==7&&$a['length']==37,'ngang 7 dài 37');
$ok($a['residential_area']==70,'70m thổ ('.$a['residential_area'].')');
$ok($a['price']==1450000000,'giá 1ty450');
$a=NDVN_Intake_Analyzer::analyze("Bán homestay nghỉ dưỡng 500m2 Đà Lạt giá 9 tỷ");$ty=get_term($a['type'],'nd_type');
$ok($ty&&$ty->slug==='bat-dong-san-nghi-duong','homestay vẫn là nghỉ dưỡng');
$a=NDVN_Intake_Analyzer::analyze($t);$p=$a['public'];
$ok(strpos($p,'• Bán gấp trong 10 ngày, 1 tỷ 450, đất Hòa Long')===0,'mô tả có gạch đầu dòng, bỏ "..", viết rõ giá');
$ok(strpos($p,'7m x 37m = 258m² có 70m² thổ cư')!==false,'kích thước + thổ cư viết đẹp');
$ok(strpos($p,'Long (nay là')!==false&&strpos($p,'công chứng')!==false&&strpos($p,"\n\n")===false,'ngoặc, chính tả, không dòng trống');
$ok($a['road_width']==10,'đường hiện hữu 10m');
