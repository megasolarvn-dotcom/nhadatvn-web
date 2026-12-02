<?php
/**
 * NHADATVN – Biểu mẫu in cho chủ trọ: tờ khai tạm trú CT01, văn bản đồng ý cho đăng ký tạm trú, hợp đồng thuê phòng,
 * giấy xác nhận đang ở trọ, danh sách người tạm trú/lưu trú, danh sách người đã chuyển đi, biên bản trả phòng.
 * Gọi qua admin-post.php?action=ndvn_rh&do=print&doc=… (có nonce, chỉ chủ trọ của dữ liệu xem được).
 * Bản in khổ A4, điền sẵn từ dữ liệu chủ trọ đã nhập; ô thiếu để dòng chấm điền tay.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Rental_Docs{
 const DOCS=['ct01'=>'Tờ khai thay đổi thông tin cư trú (CT01)','consent'=>'Văn bản đồng ý cho đăng ký tạm trú','contract'=>'Hợp đồng thuê phòng trọ','confirm'=>'Giấy xác nhận đang ở trọ','list'=>'Danh sách người đang tạm trú, lưu trú','left'=>'Danh sách người đã chuyển đi','handover'=>'Biên bản trả phòng và thanh lý hợp đồng'];
 private static function T($n){return NDVN_Rental::t($n);}
 private static function e($v){return esc_html((string)$v);}
 /** Ô điền: có dữ liệu → in đậm; trống → dòng chấm. */
 private static function f($v,$w=''){$v=trim((string)$v);return $v!==''?'<b class="v">'.esc_html($v).'</b>':'<span class="dots"'.($w?' style="min-width:'.esc_attr($w).'"':'').'></span>';}
 private static function d($d){return $d?date('d/m/Y',strtotime($d)):'';}
 private static function g($g){return $g==='nam'?'Nam':($g==='nu'?'Nữ':'');}
 private static function idno($v){return preg_replace('/\D/','',(string)$v);}
 private static function term($id){$t=$id?get_term((int)$id):null;return ($t&&!is_wp_error($t))?$t->name:'';}
 static function addr($b,$room=''){
  $p=array_filter([trim((string)$b->address),self::term($b->ward),self::term($b->province)]);
  return ($room!==''?NDVN_Rental::rname($room).', ':'').($b->name?$b->name.', ':'').implode(', ',$p);
 }
 static function police($b){$w=self::term($b->ward);return $w!==''?'Công an '.$w:'';}
 static function place($b){$w=self::term($b->ward);return $w!==''?$w:(self::term($b->province)?:'');}
 static function today_line($b){$t=current_time('timestamp');$pl=self::place($b);return ($pl!==''?esc_html($pl):'<span class="dots" style="min-width:30mm"></span>').', ngày '.date('d',$t).' tháng '.date('m',$t).' năm '.date('Y',$t);}
 static function blank_date_line($b){$pl=self::place($b);return ($pl!==''?esc_html($pl):'<span class="dots" style="min-width:30mm"></span>').', ngày <span class="dots" style="min-width:8mm"></span> tháng <span class="dots" style="min-width:8mm"></span> năm <span class="dots" style="min-width:12mm"></span>';}
 static function owner($b){
  $u=get_userdata((int)$b->owner_id);
  return (object)['name'=>trim((string)($b->owner_name??''))?:($u?$u->display_name:''),'idno'=>self::idno($b->owner_idno??''),'phone'=>trim((string)($b->owner_phone??''))?:($u?(string)get_user_meta($u->ID,'nd_phone',true):''),'dob'=>$b->owner_dob??null];
 }
 static function head(){return '<div class="nat"><div>CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div><div class="u">Độc lập - Tự do - Hạnh phúc</div></div>';}
 /** Số tiền bằng chữ (tiếng Việt). */
 static function words($n){
  $n=(int)$n;if($n===0)return 'Không đồng';
  $ch=['không','một','hai','ba','bốn','năm','sáu','bảy','tám','chín'];$units=['',' nghìn',' triệu',' tỷ',' nghìn tỷ',' triệu tỷ'];
  $read3=function($x,$full)use($ch){$h=intdiv($x,100);$t=intdiv($x%100,10);$u=$x%10;$s=[];
   if($full||$h){$s[]=$ch[$h].' trăm';}
   if($t>1){$s[]=$ch[$t].' mươi';if($u===1)$s[]='mốt';elseif($u===5)$s[]='lăm';elseif($u===4)$s[]='tư';elseif($u)$s[]=$ch[$u];}
   elseif($t===1){$s[]='mười';if($u===5)$s[]='lăm';elseif($u)$s[]=$ch[$u];}
   else{if($u&&($full||$h))$s[]='lẻ';if($u)$s[]=$ch[$u];}
   return implode(' ',$s);};
  $parts=[];$i=0;while($n>0){$parts[$i++]=$n%1000;$n=intdiv($n,1000);}
  $out=[];for($k=count($parts)-1;$k>=0;$k--){if($parts[$k]===0)continue;$out[]=$read3($parts[$k],$k<count($parts)-1).$units[$k];}
  $s=trim(implode(' ',$out));return mb_strtoupper(mb_substr($s,0,1)).mb_substr($s,1).' đồng';
 }
 private static function stay($id,$uid){global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::T('stays').' WHERE id=%d AND owner_id=%d',$id,$uid));}

 static function render($uid){
  $doc=sanitize_key($_GET['doc']??'');if(!isset(self::DOCS[$doc]))wp_die('Biểu mẫu không hợp lệ.',404);
  global $wpdb;$title=self::DOCS[$doc];$body='';$land=false;
  $sid=absint($_GET['stay']??0);$s=null;$r=null;$b=null;$occ=[];
  if($sid){$s=self::stay($sid,$uid);if(!$s)wp_die('Không có quyền.',403);$r=NDVN_Rental::room($s->room_id,$uid);if(!$r)wp_die('Không có quyền.',403);$b=NDVN_Rental::building($r->building_id,$uid);NDVN_Rental::ensure_main($s);$occ=NDVN_Rental::occupants($s->id);}
  if(!empty($_GET['b'])){$b=NDVN_Rental::building(absint($_GET['b']),$uid);if(!$b)wp_die('Không có quyền.',403);}
  switch($doc){
   case 'ct01':if(!$b)wp_die('Thiếu khu trọ.',400);$body=self::ct01($b,$r,$s,$occ);break;
   case 'consent':if(!$s)wp_die('Thiếu hợp đồng.',400);$body=self::consent($b,$r,$s,$occ);break;
   case 'contract':if(!$s)wp_die('Thiếu hợp đồng.',400);$body=self::contract($b,$r,$s,$occ);break;
   case 'handover':if(!$s)wp_die('Thiếu hợp đồng.',400);$body=self::handover($b,$r,$s,$occ);break;
   case 'confirm':
    $o=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::T('occupants').' WHERE id=%d AND owner_id=%d',absint($_GET['occ']??0),$uid));if(!$o)wp_die('Không có quyền.',403);
    $s=self::stay($o->stay_id,$uid);$r=$s?NDVN_Rental::room($s->room_id,$uid):null;$b=$r?NDVN_Rental::building($r->building_id,$uid):null;if(!$b)wp_die('Không có quyền.',403);
    $body=self::confirm($b,$r,$s,$o);break;
   case 'list':if(!$b)wp_die('Thiếu khu trọ.',400);$land=true;$body=self::plist($b);break;
   case 'left':if(!$b)wp_die('Thiếu khu trọ.',400);$land=true;$m=preg_match('/^\d{4}-\d{2}$/',(string)($_GET['m']??''))?$_GET['m']:current_time('Y-m');$body=self::left($b,$m);break;
  }
  nocache_headers();header('Content-Type: text/html; charset=utf-8');header('X-Robots-Tag: noindex, nofollow, noarchive');header('Referrer-Policy: no-referrer');
  $back=$s?NDVN_Rental::url('room',['id'=>$s->room_id]):NDVN_Rental::url('docs');
  echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.esc_html($title).'</title><style>'.self::css($land).'</style></head><body>';
  echo '<div class="bar"><a href="'.esc_url($back).'">← Quay lại</a><b>'.esc_html($title).'</b><button onclick="window.print()">🖨 In / Lưu PDF</button></div>';
  echo '<p class="hint">Bản điền sẵn từ thông tin bạn đã nhập trên NHADATVN.VN. Kiểm tra lại trước khi ký; ô có dòng chấm là thông tin còn thiếu, điền tay sau khi in. Biểu mẫu nhà nước có thể được cập nhật – nếu công an phường/xã yêu cầu mẫu khác, dùng mẫu tại trụ sở hoặc khai trực tuyến trên VNeID.</p>';
  echo '<main class="page">'.$body.'</main></body></html>';exit;
 }
 static function css($land){
  return '@page{size:A4 '.($land?'landscape':'portrait').';margin:15mm 15mm 15mm 20mm}
*{box-sizing:border-box}body{margin:0;background:#eef2f5;font-family:"Times New Roman",Times,serif;font-size:13.5pt;line-height:1.45;color:#000}
.bar{position:sticky;top:0;z-index:2;display:flex;gap:12px;align-items:center;justify-content:space-between;padding:10px 16px;background:#0b3a4a;color:#fff;font:600 15px/1.3 system-ui,Arial,sans-serif}
.bar a{color:#fff;text-decoration:none}.bar b{flex:1;text-align:center;font-weight:700;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.bar button{font:700 15px system-ui,Arial,sans-serif;padding:10px 16px;border:0;border-radius:10px;background:#ff6b4a;color:#fff;cursor:pointer;min-height:44px}
.hint{max-width:'.($land?'297':'210').'mm;margin:12px auto;padding:0 16px;font:13px/1.5 system-ui,Arial,sans-serif;color:#4a5b66}
.page{background:#fff;max-width:'.($land?'297':'210').'mm;margin:0 auto 30px;padding:15mm 15mm 18mm 20mm;box-shadow:0 4px 18px rgba(0,0,0,.12)}
@media (max-width:820px){.page{padding:8mm 6mm;font-size:12.5pt}.page table{font-size:10.5pt}}
.form-id{text-align:right;font-style:italic;font-size:11pt;margin:0 0 6px}
.nat{text-align:center;font-weight:700;margin-bottom:10px}.nat .u{display:inline-block;border-bottom:1px solid #000;padding-bottom:2px}
h1{text-align:center;font-size:15.5pt;margin:14px 0 10px;text-transform:uppercase}h1+.sub{text-align:center;font-style:italic;margin:-6px 0 12px}
h2{font-size:13.5pt;margin:12px 0 4px}p{margin:4px 0;text-align:justify}
.v{font-weight:700}.dots{display:inline-block;min-width:45mm;border-bottom:1px dotted #000;height:1em;vertical-align:-2px}
.row{display:flex;flex-wrap:wrap;column-gap:10mm}.row>span{flex:1 1 auto}
table{width:100%;border-collapse:collapse;margin:6px 0 10px;font-size:11.5pt}th,td{border:1px solid #000;padding:4px 5px;vertical-align:top}th{text-align:center;font-weight:700}td.c{text-align:center}
.date{text-align:right;font-style:italic;margin:12px 0 4px}
.sign{display:grid;gap:8px;margin-top:6px;text-align:center}.sign>div{min-height:34mm;display:flex;flex-direction:column}.sign b{display:block;font-size:12pt}.sign i{display:block;font-size:11pt}.sign .nm{margin-top:auto;padding-top:18mm;font-weight:700}
.s2{grid-template-columns:1fr 1fr}.s3{grid-template-columns:1fr 1fr 1fr}.s4{grid-template-columns:repeat(4,1fr)}.s4 b{font-size:10.5pt}
.notes{margin-top:8px;font-size:10.5pt;line-height:1.3}.notes p{margin:2px 0}
.box{border:1px solid #000;padding:6px 8px;margin:8px 0}
@media print{body{background:#fff}.bar,.hint{display:none!important}.page{box-shadow:none;margin:0;padding:0;max-width:none}}';
 }
 private static function sigs($cols,$cls){$h='<div class="sign '.$cls.'">';foreach($cols as $c)$h.='<div><b>'.$c[0].'</b><i>'.($c[1]??'(Ký, ghi rõ họ tên)').'</i>'.(!empty($c[2])?'<div class="nm">'.esc_html($c[2]).'</div>':'').'</div>';return $h.'</div>';}

 /* ---------------- CT01 ---------------- */
 static function ct01($b,$r,$s,$occ){
  $main=null;$others=[];foreach($occ as $o){if($o->is_main&&!$main)$main=$o;else $others[]=$o;}
  if(!$main&&$others)$main=array_shift($others);
  $ow=self::owner($b);$m=$main?:(object)['name'=>'','dob'=>null,'gender'=>'','idno'=>'','phone'=>'','relation'=>''];
  $content=$s?'Đăng ký tạm trú tại: '.self::addr($b,$r->name).'. Thời hạn tạm trú: từ ngày '.self::d($s->start_date).($s->end_date?' đến ngày '.self::d($s->end_date):'').'.':'Đăng ký tạm trú tại: '.self::addr($b);
  $h='<p class="form-id">Mẫu CT01 ban hành kèm theo Thông tư số 66/2023/TT-BCA<br>ngày 17/11/2023 của Bộ trưởng Bộ Công an</p>'.self::head();
  $h.='<h1>Tờ khai thay đổi thông tin cư trú</h1>';
  $h.='<p>Kính gửi<sup>(1)</sup>: '.self::f(self::police($b),'110mm').'</p>';
  $h.='<p>1. Họ, chữ đệm và tên: '.self::f(mb_strtoupper((string)$m->name),'110mm').'</p>';
  $h.='<div class="row"><span>2. Ngày, tháng, năm sinh: '.self::f(self::d($m->dob),'35mm').'</span><span>3. Giới tính: '.self::f(self::g($m->gender??''),'25mm').'</span></div>';
  $h.='<p>4. Số định danh cá nhân: '.self::f(self::idno($m->idno),'60mm').'</p>';
  $h.='<div class="row"><span>5. Số điện thoại liên hệ: '.self::f($m->phone,'40mm').'</span><span>6. Email: '.self::f('','50mm').'</span></div>';
  $h.='<div class="row"><span>7. Họ, chữ đệm và tên chủ hộ: '.self::f(mb_strtoupper((string)$m->name),'55mm').'</span><span>8. Mối quan hệ với chủ hộ: '.self::f($m->name?'Chủ hộ':'','25mm').'</span></div>';
  $h.='<p>9. Số định danh cá nhân của chủ hộ: '.self::f(self::idno($m->idno),'60mm').'</p>';
  $h.='<p>10. Nội dung đề nghị<sup>(2)</sup>: '.self::f($content,'120mm').'</p>';
  $h.='<p>11. Những thành viên trong hộ gia đình cùng thay đổi:</p><table><thead><tr><th style="width:8%">TT</th><th>Họ, chữ đệm và tên</th><th style="width:15%">Ngày, tháng, năm sinh</th><th style="width:10%">Giới tính</th><th style="width:20%">Số định danh cá nhân</th><th style="width:17%">Mối quan hệ với chủ hộ</th></tr></thead><tbody>';
  $rows=max(3,count($others));for($i=0;$i<$rows;$i++){$o=$others[$i]??null;$h.='<tr><td class="c">'.($i+1).'</td><td>'.($o?self::e($o->name):'&nbsp;').'</td><td class="c">'.($o?self::e(self::d($o->dob)):'').'</td><td class="c">'.($o?self::e(self::g($o->gender)):'').'</td><td class="c">'.($o?self::e(self::idno($o->idno)):'').'</td><td class="c">'.($o?self::e($o->relation):'').'</td></tr>';}
  $h.='</tbody></table><p class="date">'.self::blank_date_line($b).'</p>';
  $h.=self::sigs([['Ý KIẾN CỦA CHỦ HỘ<sup>(3)</sup>','(Ghi rõ nội dung, họ tên, chữ ký)'],['Ý KIẾN CỦA CHỦ SỞ HỮU HOẶC NGƯỜI ĐƯỢC ỦY QUYỀN CỦA CHỖ Ở HỢP PHÁP<sup>(3)</sup>','(Ghi rõ nội dung, họ tên, chữ ký)',$ow->name],['Ý KIẾN CỦA CHA, MẸ HOẶC NGƯỜI GIÁM HỘ<sup>(4)</sup>','(Ghi rõ họ tên, chữ ký)'],['NGƯỜI KÊ KHAI','(Ghi rõ họ tên, chữ ký)',$m->name]],'s4');
  $h.='<div class="notes"><p><i>Ghi chú:</i></p><p>(1) Cơ quan đăng ký cư trú (công an xã, phường, đặc khu nơi có chỗ ở).</p><p>(2) Ghi rõ nội dung đề nghị, ví dụ: đăng ký tạm trú, gia hạn tạm trú, xóa đăng ký tạm trú…</p><p>(3) Chủ sở hữu chỗ ở (chủ nhà trọ) hoặc người được ủy quyền ghi ý kiến “Đồng ý cho đăng ký tạm trú”, ký và ghi rõ họ tên. Có thể thay bằng văn bản đồng ý riêng.</p><p>(4) Áp dụng khi người kê khai là người chưa thành niên, người hạn chế năng lực hành vi dân sự…</p></div>';
  return $h;
 }
 /* ---------------- Văn bản đồng ý ---------------- */
 static function consent($b,$r,$s,$occ){
  $ow=self::owner($b);
  $h=self::head().'<h1>Văn bản đồng ý cho đăng ký tạm trú</h1>';
  $h.='<p>Kính gửi: '.self::f(self::police($b),'100mm').'</p>';
  $h.='<p>Tôi tên là: '.self::f(mb_strtoupper($ow->name),'90mm').'</p>';
  $h.='<div class="row"><span>Ngày sinh: '.self::f(self::d($ow->dob),'35mm').'</span><span>Số định danh cá nhân/CCCD: '.self::f($ow->idno,'55mm').'</span></div>';
  $h.='<p>Số điện thoại: '.self::f($ow->phone,'45mm').'</p>';
  $h.='<p>Là chủ sở hữu (hoặc người được chủ sở hữu ủy quyền quản lý, cho thuê) chỗ ở hợp pháp tại địa chỉ: '.self::f(self::addr($b),'100mm').'.</p>';
  $h.='<p>Tôi đồng ý cho những người có tên dưới đây được đăng ký tạm trú tại '.self::f(NDVN_Rental::rname($r->name)).' thuộc chỗ ở nêu trên, thời hạn từ ngày '.self::f(self::d($s->start_date),'30mm').' đến ngày '.self::f(self::d($s->end_date),'30mm').':</p>';
  $h.='<table><thead><tr><th style="width:7%">TT</th><th>Họ, chữ đệm và tên</th><th style="width:14%">Ngày sinh</th><th style="width:9%">Giới tính</th><th style="width:19%">Số định danh cá nhân</th><th style="width:26%">Nơi thường trú</th></tr></thead><tbody>';
  $n=max(count($occ),2);for($i=0;$i<$n;$i++){$o=$occ[$i]??null;$h.='<tr><td class="c">'.($i+1).'</td><td>'.($o?self::e($o->name):'&nbsp;').'</td><td class="c">'.($o?self::e(self::d($o->dob)):'').'</td><td class="c">'.($o?self::e(self::g($o->gender)):'').'</td><td class="c">'.($o?self::e(self::idno($o->idno)):'').'</td><td>'.($o?self::e($o->address):'').'</td></tr>';}
  $h.='</tbody></table>';
  $h.='<p>Tôi cam đoan những thông tin trên là đúng sự thật và chịu trách nhiệm trước pháp luật về nội dung đồng ý này.</p>';
  $h.='<p><i>Kèm theo: bản sao giấy tờ chứng minh chỗ ở hợp pháp (giấy chứng nhận quyền sử dụng đất/quyền sở hữu nhà, hoặc hợp đồng thuê/văn bản ủy quyền…).</i></p>';
  $h.='<p class="date">'.self::today_line($b).'</p>'.self::sigs([['',''],['NGƯỜI ĐỒNG Ý','(Ký, ghi rõ họ tên)',$ow->name]],'s2');
  return $h;
 }
 /* ---------------- Hợp đồng thuê ---------------- */
 static function contract($b,$r,$s,$occ){
  $ow=self::owner($b);$main=null;foreach($occ as $o)if($o->is_main){$main=$o;break;}if(!$main)$main=$occ[0]??(object)['name'=>$s->tenant_name,'dob'=>null,'idno'=>$s->tenant_idno,'address'=>'','phone'=>$s->tenant_phone,'gender'=>''];
  $svc=$b->services_list;$t=strtotime($s->start_date);
  $h=self::head().'<h1>Hợp đồng thuê phòng trọ</h1><p class="sub">Số: '.esc_html(NDVN_Rental::bcode($b).'-'.$s->id).'/HĐTP</p>';
  $h.='<p>Hôm nay, ngày '.date('d',$t).' tháng '.date('m',$t).' năm '.date('Y',$t).', tại '.self::f(self::addr($b),'90mm').', chúng tôi gồm:</p>';
  $h.='<h2>BÊN CHO THUÊ (Bên A)</h2><p>Ông/Bà: '.self::f(mb_strtoupper($ow->name),'80mm').'</p><div class="row"><span>Ngày sinh: '.self::f(self::d($ow->dob),'30mm').'</span><span>Số CCCD: '.self::f($ow->idno,'50mm').'</span></div><p>Điện thoại: '.self::f($ow->phone,'45mm').'</p>';
  $h.='<h2>BÊN THUÊ (Bên B)</h2><p>Ông/Bà: '.self::f(mb_strtoupper((string)$main->name),'80mm').'</p><div class="row"><span>Ngày sinh: '.self::f(self::d($main->dob),'30mm').'</span><span>Số CCCD: '.self::f(self::idno($main->idno),'50mm').'</span></div><p>Nơi thường trú: '.self::f($main->address,'110mm').'</p><p>Điện thoại: '.self::f($main->phone,'45mm').'</p>';
  $h.='<p>Hai bên thống nhất ký kết hợp đồng thuê phòng với các điều khoản sau:</p>';
  $h.='<h2>Điều 1. Phòng cho thuê</h2><p>Bên A cho Bên B thuê '.self::f(NDVN_Rental::rname($r->name)).($r->floor!==''?', tầng '.self::e($r->floor):'').((float)$r->area?', diện tích khoảng '.self::e((float)$r->area).' m²':'').' tại '.self::f(self::addr($b),'80mm').' để ở. Số người ở: '.(int)$s->people.' người'.((int)$r->max_people?' (tối đa '.(int)$r->max_people.' người)':'').'.'.($r->amenities?' Trang thiết bị, tiện ích kèm theo: '.self::e($r->amenities).'.':'').'</p>';
  $h.='<p>Chỉ số công tơ khi bàn giao: điện '.self::f((string)(int)$s->elec_start,'20mm').' kWh'.($b->water_mode==='person'?'':'; nước '.self::f((string)(int)$s->water_start,'20mm').' m³').'.'.($s->vehicles?' Phương tiện gửi kèm: '.self::e($s->vehicles).'.':'').'</p>';
  $h.='<h2>Điều 2. Thời hạn thuê</h2><p>Từ ngày '.self::f(self::d($s->start_date),'30mm').' đến ngày '.self::f(self::d($s->end_date),'30mm').'. Hết hạn, nếu hai bên không có ý kiến khác thì hợp đồng được gia hạn theo thỏa thuận.</p>';
  $h.='<h2>Điều 3. Giá thuê và thanh toán</h2><p>Giá thuê: <b>'.esc_html(NDVN_Rental::money($s->rent)).'/tháng</b> (Bằng chữ: '.esc_html(self::words($s->rent)).').</p>';
  $h.='<p>Tiền điện: '.esc_html(NDVN_Rental::money($b->elec_price)).'/kWh. Tiền nước: '.esc_html($b->water_mode==='person'?NDVN_Rental::money($b->water_person).'/người/tháng':NDVN_Rental::money($b->water_price).'/m³').'.';
  if($svc){$x=[];foreach($svc as $v)$x[]=$v['name'].' '.NDVN_Rental::money($v['price']).($v['per']==='person'?'/người':'/phòng');$h.=' Phí dịch vụ hằng tháng: '.esc_html(implode('; ',$x)).'.';}
  $h.='</p><p>Bên B thanh toán tiền thuê và các khoản phí mỗi tháng một lần, chậm nhất vào ngày '.(int)$b->bill_day.' hằng tháng, bằng tiền mặt hoặc chuyển khoản'.($b->bank_acc?' vào tài khoản '.self::e($b->bank_acc).' – '.self::e($b->bank_code).($b->bank_name?' – '.self::e($b->bank_name):''):'').'.</p>';
  $h.='<h2>Điều 4. Tiền đặt cọc</h2><p>Bên B đặt cọc cho Bên A số tiền <b>'.esc_html(NDVN_Rental::money($s->deposit)).'</b> (Bằng chữ: '.esc_html(self::words($s->deposit)).'). Khi chấm dứt hợp đồng, Bên A hoàn lại tiền cọc cho Bên B sau khi trừ các khoản tiền thuê, điện nước, phí còn nợ và chi phí khắc phục hư hỏng do Bên B gây ra (nếu có). Bên B tự ý chấm dứt hợp đồng trước hạn mà không báo trước theo Điều 7 thì không được hoàn cọc, trừ khi hai bên có thỏa thuận khác.</p>';
  $h.='<h2>Điều 5. Quyền và nghĩa vụ của Bên A</h2><p>– Bàn giao phòng và trang thiết bị đúng hiện trạng thỏa thuận; bảo đảm quyền sử dụng ổn định của Bên B trong thời hạn thuê.</p><p>– Sửa chữa hư hỏng thuộc kết cấu chung không do lỗi của Bên B; bảo đảm điều kiện an toàn phòng cháy, chữa cháy theo quy định.</p><p>– Đồng ý và phối hợp để Bên B đăng ký tạm trú theo quy định của pháp luật về cư trú.</p><p>– Thông báo trước ít nhất 30 ngày khi điều chỉnh giá thuê (áp dụng khi gia hạn) hoặc khi cần lấy lại phòng.</p>';
  $h.='<h2>Điều 6. Quyền và nghĩa vụ của Bên B</h2><p>– Thanh toán đầy đủ, đúng hạn các khoản tại Điều 3; sử dụng phòng đúng mục đích để ở, giữ gìn tài sản, bồi thường nếu làm hư hỏng.</p><p>– Không tự ý sửa chữa, cải tạo, cho thuê lại hoặc cho người khác vào ở khi chưa được Bên A đồng ý.</p><p>– Thực hiện đăng ký tạm trú theo quy định; chấp hành quy định về an ninh trật tự, phòng cháy chữa cháy, vệ sinh môi trường và nội quy khu trọ.</p><p>– Khi trả phòng, bàn giao lại phòng, chìa khóa và trang thiết bị theo hiện trạng ban đầu (trừ hao mòn tự nhiên).</p>';
  $h.='<h2>Điều 7. Chấm dứt hợp đồng</h2><p>Bên nào muốn chấm dứt hợp đồng trước hạn phải báo cho bên kia trước ít nhất 30 ngày. Hợp đồng chấm dứt khi hết hạn mà không gia hạn, khi hai bên thỏa thuận, hoặc khi một bên vi phạm nghiêm trọng nghĩa vụ đã cam kết.</p>';
  $h.='<h2>Điều 8. Điều khoản chung</h2><p>Hai bên cam kết thực hiện đúng hợp đồng; tranh chấp phát sinh được giải quyết trên tinh thần thương lượng, nếu không thành thì đề nghị cơ quan có thẩm quyền giải quyết. Hợp đồng lập thành 02 bản có giá trị như nhau, mỗi bên giữ 01 bản, có hiệu lực từ ngày ký.</p>';
  if(trim((string)$s->note)!=='')$h.='<p><i>Thỏa thuận khác:</i> '.nl2br(self::e($s->note)).'</p>';
  $h.=self::sigs([['BÊN A','(Ký, ghi rõ họ tên)',$ow->name],['BÊN B','(Ký, ghi rõ họ tên)',$main->name]],'s2');
  return $h;
 }
 /* ---------------- Giấy xác nhận đang ở trọ ---------------- */
 static function confirm($b,$r,$s,$o){
  $ow=self::owner($b);$active=$s&&$s->status==='active';
  $h=self::head().'<h1>Giấy xác nhận</h1><p class="sub">(V/v người đang thuê ở tại nhà trọ)</p>';
  $h.='<p>Tôi tên là: '.self::f(mb_strtoupper($ow->name),'90mm').'</p><div class="row"><span>Số CCCD: '.self::f($ow->idno,'50mm').'</span><span>Điện thoại: '.self::f($ow->phone,'40mm').'</span></div>';
  $h.='<p>Là chủ nhà trọ (hoặc người quản lý) tại địa chỉ: '.self::f(self::addr($b),'100mm').'.</p>';
  $h.='<p><b>Xác nhận:</b> Ông/Bà '.self::f(mb_strtoupper((string)$o->name),'70mm').'</p><div class="row"><span>Ngày sinh: '.self::f(self::d($o->dob),'30mm').'</span><span>Giới tính: '.self::f(self::g($o->gender),'20mm').'</span><span>Số CCCD: '.self::f(self::idno($o->idno),'45mm').'</span></div>';
  $h.='<p>Nơi thường trú: '.self::f($o->address,'110mm').'</p>';
  $h.='<p>'.($active?'Hiện đang thuê ở':'Đã thuê ở').' tại '.self::f(NDVN_Rental::rname($r->name)).' thuộc nhà trọ nêu trên từ ngày '.self::f(self::d($s->start_date),'30mm').($active?' đến nay':' đến ngày '.self::f(self::d($s->leave_date?:$s->ended_at),'30mm')).'.</p>';
  $h.='<p>Tình trạng đăng ký tạm trú: '.($o->residence==='done'?'đã đăng ký tạm trú'.($o->residence_date?' ngày '.self::e(self::d($o->residence_date)):'').'.':'<span class="dots" style="min-width:80mm"></span>').'</p>';
  $h.='<p>Giấy xác nhận này được cấp theo đề nghị của người thuê để bổ sung hồ sơ: <span class="dots" style="min-width:90mm"></span></p>';
  $h.='<p>Tôi xin cam đoan những nội dung xác nhận trên là đúng sự thật.</p>';
  $h.='<p class="date">'.self::today_line($b).'</p>'.self::sigs([['XÁC NHẬN CỦA CÔNG AN XÃ/PHƯỜNG','(nếu nơi nhận hồ sơ yêu cầu)'],['NGƯỜI XÁC NHẬN','(Ký, ghi rõ họ tên)',$ow->name]],'s2');
  $h.='<div class="notes"><p><i>Lưu ý: đây là xác nhận của chủ nhà trọ. Khi cần giấy tờ chứng minh nơi cư trú do cơ quan nhà nước cấp, người thuê đề nghị “Xác nhận thông tin về cư trú” trên ứng dụng VNeID hoặc tại công an xã/phường.</i></p></div>';
  return $h;
 }
 /* ---------------- Danh sách người đang ở ---------------- */
 static function plist($b){
  global $wpdb;$ow=self::owner($b);
  $rows=$wpdb->get_results($wpdb->prepare('SELECT o.*,r.name room,s.start_date,s.end_date FROM '.self::T('occupants').' o JOIN '.self::T('stays').' s ON s.id=o.stay_id JOIN '.self::T('rooms').' r ON r.id=s.room_id WHERE r.building_id=%d AND s.status=\'active\' ORDER BY r.name+0, r.name, o.is_main DESC, o.id',$b->id));
  $h=self::head().'<h1>Danh sách người đang tạm trú, lưu trú</h1><p class="sub">Tại: '.self::e(self::addr($b)).' – tính đến ngày '.esc_html(date_i18n('d/m/Y')).'</p>';
  $h.='<p>Kính gửi: '.self::f(self::police($b),'90mm').'</p><p>Chủ nhà trọ/người quản lý: '.self::f($ow->name,'60mm').' – CCCD: '.self::f($ow->idno,'45mm').' – Điện thoại: '.self::f($ow->phone,'35mm').'</p>';
  $h.='<table><thead><tr><th>STT</th><th>Phòng</th><th>Họ, chữ đệm và tên</th><th>Ngày sinh</th><th>Giới tính</th><th>Số định danh cá nhân</th><th>Nơi thường trú</th><th>Điện thoại</th><th>Ngày đến ở</th><th>Thuê đến</th><th>Tạm trú</th></tr></thead><tbody>';
  $i=0;foreach($rows as $o){$i++;$h.='<tr><td class="c">'.$i.'</td><td class="c">'.self::e($o->room).'</td><td>'.self::e($o->name).'</td><td class="c">'.self::e(self::d($o->dob)).'</td><td class="c">'.self::e(self::g($o->gender)).'</td><td class="c">'.self::e(self::idno($o->idno)).'</td><td>'.self::e($o->address).'</td><td class="c">'.self::e($o->phone).'</td><td class="c">'.self::e(self::d($o->start_date)).'</td><td class="c">'.self::e(self::d($o->end_date)).'</td><td class="c">'.($o->residence==='done'?'Đã ĐK'.($o->residence_date?'<br>'.self::e(self::d($o->residence_date)):''):'Chưa').'</td></tr>';}
  if(!$i)$h.='<tr><td colspan="11" class="c">Không có người đang ở.</td></tr>';
  $h.='</tbody></table><p>Tổng cộng: <b>'.$i.'</b> người. Người lưu trú ngắn ngày (dưới 30 ngày) đã được thông báo lưu trú theo quy định.</p>';
  $h.='<p class="date">'.self::today_line($b).'</p>'.self::sigs([['XÁC NHẬN CỦA CÔNG AN KHU VỰC','(Ký, ghi rõ họ tên)'],['CHỦ NHÀ TRỌ / NGƯỜI QUẢN LÝ','(Ký, ghi rõ họ tên)',$ow->name]],'s2');
  return $h;
 }
 /* ---------------- Người đã chuyển đi ---------------- */
 static function left($b,$m){
  global $wpdb;$ow=self::owner($b);$from=$m.'-01 00:00:00';$to=date('Y-m-t',strtotime($m.'-01')).' 23:59:59';
  $rows=$wpdb->get_results($wpdb->prepare('SELECT o.*,r.name room,s.start_date,s.leave_date,s.ended_at FROM '.self::T('occupants').' o JOIN '.self::T('stays').' s ON s.id=o.stay_id JOIN '.self::T('rooms').' r ON r.id=s.room_id WHERE r.building_id=%d AND s.status=\'ended\' AND s.ended_at BETWEEN %s AND %s ORDER BY s.ended_at, r.name, o.id',$b->id,$from,$to));
  $h=self::head().'<h1>Danh sách người đã chuyển đi khỏi nơi tạm trú</h1><p class="sub">Tại: '.self::e(self::addr($b)).' – tháng '.esc_html(date('m/Y',strtotime($m.'-01'))).'</p>';
  $h.='<p>Kính gửi: '.self::f(self::police($b),'90mm').'</p><p>Chủ nhà trọ/người quản lý: '.self::f($ow->name,'60mm').' – Điện thoại: '.self::f($ow->phone,'35mm').'</p><p>Thông báo những người có tên dưới đây đã chấm dứt việc thuê ở, đề nghị cơ quan đăng ký cư trú xem xét xóa đăng ký tạm trú theo quy định:</p>';
  $h.='<table><thead><tr><th>STT</th><th>Phòng</th><th>Họ, chữ đệm và tên</th><th>Ngày sinh</th><th>Giới tính</th><th>Số định danh cá nhân</th><th>Nơi thường trú</th><th>Ngày đến ở</th><th>Ngày chuyển đi</th><th>Đã ĐK tạm trú</th></tr></thead><tbody>';
  $i=0;foreach($rows as $o){$i++;$h.='<tr><td class="c">'.$i.'</td><td class="c">'.self::e($o->room).'</td><td>'.self::e($o->name).'</td><td class="c">'.self::e(self::d($o->dob)).'</td><td class="c">'.self::e(self::g($o->gender)).'</td><td class="c">'.self::e(self::idno($o->idno)).'</td><td>'.self::e($o->address).'</td><td class="c">'.self::e(self::d($o->start_date)).'</td><td class="c">'.self::e(self::d($o->leave_date?:$o->ended_at)).'</td><td class="c">'.($o->residence==='done'?'Có':'Không').'</td></tr>';}
  if(!$i)$h.='<tr><td colspan="10" class="c">Không có người chuyển đi trong tháng.</td></tr>';
  $h.='</tbody></table><p class="date">'.self::today_line($b).'</p>'.self::sigs([['CÁN BỘ TIẾP NHẬN','(Ký, ghi rõ họ tên)'],['CHỦ NHÀ TRỌ / NGƯỜI QUẢN LÝ','(Ký, ghi rõ họ tên)',$ow->name]],'s2');
  return $h;
 }
 /* ---------------- Biên bản trả phòng ---------------- */
 static function handover($b,$r,$s,$occ){
  global $wpdb;$ow=self::owner($b);$main=null;foreach($occ as $o)if($o->is_main){$main=$o;break;}$name=$main?$main->name:$s->tenant_name;
  $fin=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::T('invoices').' WHERE stay_id=%d AND kind=\'final\' ORDER BY id DESC LIMIT 1',$s->id));
  $debt=(int)$wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(GREATEST(CAST(total AS SIGNED)-CAST(paid AS SIGNED),0)),0) FROM '.self::T('invoices').' WHERE stay_id=%d AND status<>\'paid\'',$s->id));
  $ended=$s->status==='ended';$refund=$s->refund??null;$ded=$refund!==null?max(0,(int)$s->deposit-(int)$refund):null;
  $day=$ended?($s->leave_date?:substr((string)$s->ended_at,0,10)):'';
  $h=self::head().'<h1>Biên bản trả phòng và thanh lý hợp đồng</h1>';
  $h.='<p>Hôm nay, ngày '.self::f(self::d($day),'30mm').', tại '.self::f(self::addr($b,$r->name),'90mm').', chúng tôi gồm:</p>';
  $h.='<p><b>Bên cho thuê (Bên A):</b> '.self::f($ow->name,'60mm').' – Điện thoại: '.self::f($ow->phone,'35mm').'</p><p><b>Bên thuê (Bên B):</b> '.self::f($name,'60mm').' – CCCD: '.self::f(self::idno($main->idno??$s->tenant_idno),'45mm').'</p>';
  $h.='<p>Cùng thống nhất thanh lý hợp đồng thuê '.self::e(NDVN_Rental::rname($r->name)).' (thuê từ ngày '.self::e(self::d($s->start_date)).') với nội dung sau:</p>';
  $h.='<h2>1. Chỉ số công tơ khi trả phòng</h2><p>Điện: '.self::f($ended&&$s->elec_end!==null?(string)(int)$s->elec_end:'','25mm').' kWh'.($b->water_mode==='person'?'':' – Nước: '.self::f($ended&&$s->water_end!==null?(string)(int)$s->water_end:'','25mm').' m³').'</p>';
  $h.='<h2>2. Tình trạng phòng, trang thiết bị, chìa khóa</h2><p><span class="dots" style="min-width:160mm"></span></p><p><span class="dots" style="min-width:160mm"></span></p>';
  $h.='<h2>3. Thanh toán và hoàn cọc</h2><table><tbody>';
  $h.='<tr><td>Tiền cọc Bên B đã đặt</td><td style="width:35%;text-align:right"><b>'.esc_html(NDVN_Rental::money($s->deposit)).'</b></td></tr>';
  if($fin)$h.='<tr><td>Hóa đơn trả phòng tháng '.esc_html(substr($fin->period,5).'/'.substr($fin->period,0,4)).($fin->status==='paid'?' (đã thanh toán)':'').'</td><td style="text-align:right">'.esc_html(NDVN_Rental::money($fin->total)).'</td></tr>';
  $h.='<tr><td>Các khoản Bên B còn nợ (chưa thanh toán)</td><td style="text-align:right">'.esc_html(NDVN_Rental::money($debt)).'</td></tr>';
  $h.='<tr><td>Khấu trừ từ tiền cọc'.(!empty($s->deduct_note)?' – '.self::e($s->deduct_note):'').'</td><td style="text-align:right">'.($ded!==null?esc_html(NDVN_Rental::money($ded)):'').'</td></tr>';
  $h.='<tr><td><b>Bên A hoàn lại cho Bên B</b></td><td style="text-align:right"><b>'.($refund!==null?esc_html(NDVN_Rental::money($refund)):'').'</b></td></tr></tbody></table>';
  if($refund!==null)$h.='<p>Bằng chữ: '.esc_html(self::words($refund)).'.</p>';
  $h.='<p>Kể từ ngày ký biên bản này, hai bên không còn khiếu nại gì về hợp đồng thuê nêu trên, trừ các nội dung ghi tại mục 2 (nếu có). Bên B có trách nhiệm làm thủ tục xóa đăng ký tạm trú hoặc đăng ký tạm trú tại nơi ở mới theo quy định.</p>';
  $h.='<p>Biên bản lập thành 02 bản, mỗi bên giữ 01 bản.</p>'.self::sigs([['BÊN A','(Ký, ghi rõ họ tên)',$ow->name],['BÊN B','(Ký, ghi rõ họ tên)',$name]],'s2');
  return $h;
 }
}
