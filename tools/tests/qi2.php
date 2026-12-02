<?php
// Phân tích Nhập tin nhanh: thổ cư, tầng, địa chỉ đường, địa chỉ cũ trước sáp nhập. php tools/tests/qi2.php /path/wp
define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$A=function($t){return NDVN_Intake_Analyzer::analyze($t);};
$a=$A("BÁN ĐẤT AN NGÃI LONG ĐIỀN\nDT 10x30 = 300m2, có 100m2 thổ cư, còn lại CLN\nĐịa chỉ: xã An Ngãi, huyện Long Điền, tỉnh BR-VT\nGiá 2 tỷ 3");
$ok($a['residential_area']==100&&!$a['agri_land'],'100m2 thổ cư / 300');
$ok(strpos($a['address_old'],'huyện Long Điền')!==false&&$a['old_key']==='an ngai','địa chỉ cũ + xã cũ');
$a=$A("Bán lô đất full thổ cư 5x25 hẻm 6m đường Nguyễn Văn Linh, P. Phước Hiệp, TP Bà Rịa. Giá 1ty950");
$ok($a['residential_area']==125&&$a['address']==='đường Nguyễn Văn Linh','full thổ cư + tên đường');
$a=$A("Cần bán nhà 1 trệt 2 lầu mới xây, 4x16, số 12/5 đường Lê Lợi, phường Tam Long, TP.HCM. Giá 4,5 tỷ");
$ok($a['floors']==3&&$a['house_state']==='kien_co_moi'&&$a['address_old']==='','1 trệt 2 lầu, không nhầm TP.HCM là địa chỉ cũ');
$a=$A("Đất vườn 1000m2 chưa lên thổ cư, xã Phước Hưng, Long Điền. Giá 3 tỷ");
$ok($a['agri_land']===1&&$a['residential_area']==0,'chưa lên thổ cư → nông nghiệp');
$a=$A("Bán đất 250m2 thổ cư 150m2, Tam Long. Giá 1,2 tỷ");
$ok($a['residential_area']==150,'250m2 thổ cư 150m2 → 150');
$a=$A("Bán căn hộ chung cư 2PN 70m2 Quận 7 giá 3 tỷ");
$ok($a['address_old']==='Quận 7'&&!$a['ward'],'Quận 7 là địa chỉ cũ, cần chọn phường mới');
