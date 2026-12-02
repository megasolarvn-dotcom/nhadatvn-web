<?php require $argv[1].'/wp-load.php';$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};$K='NDVN_Consign';wp_set_current_user(1);
add_filter('wp_redirect',function($l){throw new Exception($l);});
$r=NhaDep_AI_Quick_Intake::create_from_text('Bán nhà 1 trệt 1 lầu P. Tam Long, DT 5x20m, sổ hồng riêng. Giá 3 tỷ. LH chị Hoa 0977111222 test KG '.wp_rand());$id=$r['id'];
$K::mark($id,'owner');$k=$K::get($id);
$ok($k&&$k['rate']==2&&$k['ours']==2,'chủ nhà: 2% về NHADATVN');$ok($k['src_phone']==='0977111222','tự lấy SĐT chủ từ tin');
$ok(abs($K::expected($id,$k)-60e6)<1,'HH dự kiến 3 tỷ × 2% = 60 triệu ('.$K::money($K::expected($id,$k)).')');
$ok(get_post_meta($id,'_nd_phone',true)===NhaDep_AI_Quick_Intake::public_phone(),'tin hiện hotline NHADATVN');
// switch to broker via save
$_POST=['listing'=>(string)$id,'source'=>'broker','src_name'=>'MG Tuấn','src_phone'=>'0909000111','rate'=>'2','ours'=>'1','contract'=>'verbal','contract_note'=>'Zalo 02/12','until'=>date('Y-m-d',time()+60*86400),'stage'=>'viewing','deal_price'=>'','received'=>'','note'=>'khách xem 15h','_ndkg'=>wp_create_nonce('ndvn_kg')];$_REQUEST=$_POST;
try{$K::save();}catch(Exception $e){}$k=$K::get($id);
$ok($k['source']==='broker'&&$k['ours']==1&&abs($K::expected($id,$k)-30e6)<1,'qua MG: 1% = 30 triệu');$ok($k['stage']==='viewing'&&count($k['notes'])===1&&count($k['log'])===1,'lưu trạng thái + ghi chú + nhật ký');
// deal price + received
$_POST=array_merge($_POST,['stage'=>'paid','deal_price'=>'2 tỷ 8','received'=>'28 triệu','note'=>'']);$_REQUEST=$_POST;try{$K::save();}catch(Exception $e){}$k=$K::get($id);
$ok(abs($K::expected($id,$k)-28e6)<1&&abs($k['received']-28e6)<1&&$k['received_at']>0,'giá chốt 2,8 tỷ → HH 28 triệu, đã nhận ghi ngày');
$ok(!$K::active($k),'đã nhận HH → không còn đang ký gửi');
$ok(strpos($K::agreement($id,$k),'mỗi bên 1%')!==false,'thỏa thuận có ghi chia mỗi bên 1%');
ob_start();$K::tab();$h=ob_get_clean();$ok(strpos($h,'Quản lý ký gửi')!==false&&strpos($h,'28 triệu')!==false,'thẻ Ký gửi hiển thị số liệu');
ob_start();$K::badge($id);$ok(ob_get_clean()==='','tin đã xong → ẩn nhãn ký gửi');
$k['stage']='open';update_post_meta($id,$K::META,$k);ob_start();$K::badge($id);$ok(strpos(ob_get_clean(),'Ký gửi NHADATVN')!==false,'đang bán → hiện nhãn ký gửi');
$k['until']=time()+3*86400;update_post_meta($id,$K::META,$k);$K::reminders();$n=get_user_meta(1,NhaDep_AI_Notifications::META,true);$ok((bool)array_filter((array)$n,function($x){return strpos($x['title'],'sắp hết hạn')!==false;}),'nhắc sắp hết hạn ký gửi');
$c0=count(array_filter((array)$n,function($x){return strpos($x['title'],'sắp hết hạn')!==false;}));$K::reminders();$n=get_user_meta(1,NhaDep_AI_Notifications::META,true);$ok(count(array_filter((array)$n,function($x){return strpos($x['title'],'sắp hết hạn')!==false;}))===$c0,'không nhắc lặp');
wp_delete_post($id,true);
