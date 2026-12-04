<?php define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
/* 3.34 Nhà trọ: nợ kỳ trước, thu gộp, tin nhắc nợ. Tạo dữ liệu tạm rồi xóa. */
global $wpdb;$T=function($n){return NDVN_Rental::t($n);};$now=current_time('mysql');
$wpdb->insert($T('stays'),['room_id'=>999999,'owner_id'=>999999,'tenant_name'=>'Khach Test','tenant_phone'=>'0900000000','start_date'=>'2026-09-01','rent'=>1000000,'deposit'=>1500000,'status'=>'active','created'=>$now]);$sid=$wpdb->insert_id;
$mk=function($p,$tot,$paid)use($wpdb,$T,$sid,$now){$wpdb->insert($T('invoices'),['room_id'=>999999,'stay_id'=>$sid,'owner_id'=>999999,'period'=>$p,'kind'=>'month','total'=>$tot,'paid'=>$paid,'status'=>$paid?'partial':'unpaid','payments'=>'[]','token'=>substr(md5($p.$sid),0,24),'created'=>$now]);return $wpdb->get_row('SELECT * FROM '.$T('invoices').' WHERE id='.(int)$wpdb->insert_id);};
$a=$mk('2026-09',1000000,400000);$b=$mk('2026-10',1100000,0);$c=$mk('2026-11',1200000,0);
$old=NDVN_Rental::older_due($c);
echo (count($old)===2&&NDVN_Rental::sum_due($old)===1700000?'PASS':'FAIL')." nợ kỳ trước = 1.700.000\n";
echo (count(NDVN_Rental::older_due($a))===0?'PASS':'FAIL')." kỳ đầu không có nợ cũ\n";
$t=NDVN_Rental::invoice_text($c);echo (strpos($t,'TỔNG CẦN THANH TOÁN: 2.900.000đ')!==false?'PASS':'FAIL')." tin hóa đơn có tổng gồm nợ cũ\n";
$s=$wpdb->get_row('SELECT * FROM '.$T('stays').' WHERE id='.$sid);$r=NDVN_Rental::remind_text($s,NDVN_Rental::stay_due($sid));
echo (strpos($r,'2.900.000đ')!==false&&strpos($r,'T09/2026')!==false?'PASS':'FAIL')." tin nhắc nợ\n";
$got=NDVN_Rental::apply_pay($a,9999999,'Test');echo ($got===600000?'PASS':'FAIL')." thu không vượt số nợ\n";
$left=1500000;foreach(NDVN_Rental::stay_due($sid) as $x){$left-=NDVN_Rental::apply_pay($x,min($left,NDVN_Rental::due($x)),'Trừ tiền cọc');}
echo ($left===0&&NDVN_Rental::sum_due(NDVN_Rental::stay_due($sid))===800000?'PASS':'FAIL')." trừ cọc cũ trước, còn nợ 800.000\n";
$wpdb->query('DELETE FROM '.$T('invoices').' WHERE stay_id='.(int)$sid);$wpdb->delete($T('stays'),['id'=>$sid]);
