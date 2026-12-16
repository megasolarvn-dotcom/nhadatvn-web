<?php
// Chuẩn hóa tiêu đề: viết né lọc, Hoa Đầu Mọi Chữ, viết tắt, giữ tên riêng. php tools/tests/title_case.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';$ok=0;$bad=0;
$c=[['Nắm chủB.án Lô Đất Khu tđc Kim Dinh – Phường Kim Dinh – TP Bà Rịa. Cửa Ngõ TP Bà Rịa','Nắm chủ bán lô đất khu TĐC Kim Dinh – phường Kim Dinh – TP Bà Rịa. Cửa ngõ TP Bà Rịa'],
 ['Bán Nhà Mặt Tiền Đường Võ Văn Kiệt Phường Long Tâm Giá Rẻ','Bán nhà mặt tiền đường Võ Văn Kiệt phường Long Tâm giá rẻ'],
 ['B.ÁN GẤP LÔ ĐẤT HÒA LONG GIÁ 1TY450','Bán gấp lô đất Hòa Long giá 1 tỷ 450'],
 ['Cho Thuê Căn Hộ Chung Cư Gò Cát 2 Phòng Ngủ','Cho thuê căn hộ chung cư Gò Cát 2 phòng ngủ'],
 ['Bán Nhà Trung Tâm Thành Phố Vũng Tàu Sổ Hồng Riêng','Bán nhà trung tâm thành phố Vũng Tàu sổ hồng riêng'],
 ['Bán Lô Đất Mặt Tiền Nguyễn Trung Trực Giá Tốt','Bán lô đất mặt tiền Nguyễn Trung Trực giá tốt'],
 ['Biệt Thự Sân Vườn Hồ Tràm View Biển','Biệt thự sân vườn Hồ Tràm view biển'],
 ['Nhà đẹp phường Tam Long, TP.HCM','Nhà đẹp phường Tam Long, TP.HCM'],
 ['Bạn cần bán nhà gần chợ Bà Rịa','Bạn cần bán nhà gần chợ Bà Rịa']];
foreach($c as [$in,$want]){$got=NDVN_Intake_Analyzer::tidy_title($in);$p=$got===$want;echo ($p?'PASS':'FAIL')." $in\n".($p?'':"   → $got\n");$p?$ok++:$bad++;}
$a=NDVN_Intake_Analyzer::analyze("Nắm chủB.án Lô Đất Khu tđc Kim Dinh – Phường Kim Dinh – TP Bà Rịa. Cửa Ngõ TP Bà Rịa\nDiện tích 5x20, giá 1,88 tỷ");
$p=strpos($a['title'],'B.án')===false&&strpos($a['title'],'TĐC')!==false&&strpos($a['title'],'Lô Đất')===false;echo ($p?'PASS':'FAIL')." form phân tích trả tiêu đề đã chuẩn: {$a['title']}\n";$p?$ok++:$bad++;
echo "== $ok PASS, $bad FAIL\n";
