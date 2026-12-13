<?php
// Nhận đúng Bán / Cho thuê và loại BĐS khi phân tích tin dán vào. php tools/tests/intake_tx.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;
$cases=[
 ["⭐🍃NẮM CHỦ💥💥 B.ÁN NHANH 1 CẶP LIỀN KỀ ĐỐI DIỆN CỔNG BỆNH VIỆN BÀ RỊA - MẶT TIỀN KINH DOANH VÕ VĂN KIỆT - PHƯỜNG TAM LONG\n\n💢KHÁCH MỞ PHÒNG KHÁM, Nhà Thuốc quá oke luôn.\n💢Diện tích 10*20,5 tổng 205m2 có 160m2 thổ cư. Sổ hồng riêng.\n💢Hiện đang cho thuê mặt bằng kinh doanh 25tr/tháng.\n💢Giá: 15 tỷ",'ban','nha-mat-pho','"B.ÁN" + đang cho thuê → Bán, nhà mặt phố'],
 ["Nhà phố 2 lầu Long Điền. Giá 3,2 tỷ. Hiện đang cho thuê 7tr/tháng. Sổ hồng riêng.",'ban','nha-rieng','giá tỷ + hiện trạng cho thuê → Bán'],
 ["Bán gấp nhà 1.5 tỷ Bà Rịa. Đang cho thuê 5tr/tháng.",'ban','nha-rieng','tiêu đề Bán thắng'],
 ["Cho thuê nhà nguyên căn 1 trệt 1 lầu hẻm xe hơi Bà Rịa, giá 8 triệu/tháng.",'cho-thue','nha-rieng','cho thuê nhà'],
 ["Cho thuê mặt bằng kinh doanh mặt tiền Võ Văn Kiệt 10x20, giá 25tr/tháng. Thích hợp mở nhà thuốc.",'cho-thue','mat-bang-kinh-doanh','cho thuê mặt bằng'],
 ["Phòng trọ cho thuê gần KCN Phú Mỹ, 2tr5/tháng, có gác.",'cho-thue','phong-tro','phòng trọ'],
 ["Căn hộ chung cư 2PN Vũng Tàu cho thuê 6 triệu/tháng. Bạn liên hệ xem nhà.",'cho-thue','can-ho-chung-cu','"bạn" không bị hiểu là "bán"'],
 ["Nhà nguyên căn cho thuê Phú Mỹ 7 triệu. Bán hàng online được.",'cho-thue','nha-rieng','tiêu đề Cho thuê thắng chữ "bán hàng" ở thân bài'],
 ["Cần bán đất thổ cư Tam Long 5x30 full thổ cư, giá 1 tỷ 450.",'ban','dat-tho-cu','bán đất thổ cư'],
];
foreach($cases as [$txt,$tx,$ty,$m]){$r=NDVN_Intake_Analyzer::analyze($txt);
 $a=$r['transaction']?get_term($r['transaction'],'nd_transaction')->slug:'';$b=$r['type']?get_term($r['type'],'nd_type')->slug:'';
 $c=($a===$tx&&$b===$ty);echo ($c?'PASS ':'FAIL ').$m.($c?'':" (ra: $a / $b)")."\n";$c?$ok++:$bad++;}
echo "\n$ok PASS, $bad FAIL\n";
