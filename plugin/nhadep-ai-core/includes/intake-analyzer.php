<?php
/**
 * NHADATVN Core 3.5.30 – Bộ phân tích tin đăng tự do (dán nguyên văn từ Zalo, Facebook, tin nhắn...).
 * Trả về đầy đủ trường cho tin: tiêu đề, nhu cầu, loại, tỉnh/phường, giá, diện tích, kích thước,
 * mặt tiền, đường, phòng, pháp lý, người gửi (tên, SĐT), link nguồn, nội dung công khai đã ẩn SĐT.
 * Hiểu tên tỉnh cũ (trước sáp nhập 7/2025) và tên quận/thành phố cũ.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Intake_Analyzer {
 /** Tên cũ / viết tắt / quận / thành phố cũ → slug tỉnh mới. Viết không dấu, chữ thường. */
 static function province_aliases(){
  return [
   'ho-chi-minh'=>['hcm','tphcm','tp hcm','tp.hcm','sai gon','saigon','sg','ho chi minh','binh duong','thu dau mot','di an','thuan an','ben cat','tan uyen','ba ria','vung tau','ba ria vung tau','brvt','br vt','phu my','long dien','dat do','xuyen moc','chau duc','con dao','thu duc','quan 1','quan 3','quan 4','quan 5','quan 6','quan 7','quan 8','quan 10','quan 11','quan 12','q1','q2','q3','q4','q5','q6','q7','q8','q9','q10','q11','q12','binh thanh','go vap','tan binh','tan phu','phu nhuan','binh tan','nha be','hoc mon','cu chi','binh chanh','can gio'],
   'ha-noi'=>['hn','ha noi','hanoi','cau giay','dong da','hoan kiem','ba dinh','hai ba trung','thanh xuan','hoang mai','long bien','tay ho','ha dong','nam tu liem','bac tu liem','gia lam','dong anh','soc son','me linh','thanh tri'],
   'dong-nai'=>['dong nai','bien hoa','long khanh','nhon trach','long thanh','trang bom','binh phuoc','dong xoai','chon thanh'],
   'tay-ninh'=>['tay ninh','long an','tan an','ben luc','duc hoa','can giuoc'],
   'da-nang'=>['da nang','danang','quang nam','hoi an','tam ky','dien ban'],
   'khanh-hoa'=>['khanh hoa','nha trang','cam ranh','ninh thuan','phan rang'],
   'lam-dong'=>['lam dong','da lat','dalat','bao loc','dak nong','gia nghia','binh thuan','phan thiet','mui ne','la gi'],
   'dak-lak'=>['dak lak','daklak','dac lac','buon ma thuot','bmt','phu yen','tuy hoa'],
   'gia-lai'=>['gia lai','pleiku','binh dinh','quy nhon'],
   'quang-ngai'=>['quang ngai','kon tum'],
   'quang-tri'=>['quang tri','dong ha','quang binh','dong hoi'],
   'hue'=>['hue','thua thien hue','tt hue'],
   'can-tho'=>['can tho','soc trang','hau giang','vi thanh'],
   'vinh-long'=>['vinh long','ben tre','tra vinh'],
   'dong-thap'=>['dong thap','cao lanh','sa dec','tien giang','my tho'],
   'an-giang'=>['an giang','long xuyen','chau doc','kien giang','rach gia','phu quoc','ha tien'],
   'ca-mau'=>['ca mau','bac lieu'],
   'hai-phong'=>['hai phong','hai duong'],
   'hung-yen'=>['hung yen','thai binh'],
   'ninh-binh'=>['ninh binh','ha nam','phu ly','nam dinh'],
   'bac-ninh'=>['bac ninh','bac giang','tu son'],
   'phu-tho'=>['phu tho','viet tri','vinh phuc','vinh yen','hoa binh'],
   'thai-nguyen'=>['thai nguyen','bac kan','bac can'],
   'tuyen-quang'=>['tuyen quang','ha giang'],
   'lao-cai'=>['lao cai','sa pa','sapa','yen bai'],
   'quang-ninh'=>['quang ninh','ha long','cam pha','mong cai','uong bi'],
   'thanh-hoa'=>['thanh hoa','sam son'],'nghe-an'=>['nghe an','tp vinh','cua lo'],'ha-tinh'=>['ha tinh'],
   'cao-bang'=>['cao bang'],'lang-son'=>['lang son'],'dien-bien'=>['dien bien'],'lai-chau'=>['lai chau'],'son-la'=>['son la','moc chau'],
  ];
 }
 static function norm($s){return trim(preg_replace('/\s+/u',' ',remove_accents(mb_strtolower((string)$s,'UTF-8'))));}
 static function has_word($hay,$needle){return $needle!==''&&preg_match('/(?<![a-z0-9])'.preg_quote($needle,'/').'(?![a-z0-9])/u',$hay);}
 static function num($s){return (float)str_replace(',','.',$s);}

 /** Xóa emoji, ký hiệu trang trí, khoảng trắng thừa. */
 /** Chữ bị chèn dấu chấm để né lọc của Facebook: "B.ÁN", "G.iá", "t.ỷ", "đ.ất", "s.ổ" → "BÁN", "Giá", "tỷ"… (chỉ ghép khi ra từ quen thuộc, giữ nguyên TP.HCM, P.Tam Long…). */
 const MASKED=['ban','gia','ty','trieu','dat','nha','so','lien','he','coc','mua','tho','cu','chinh','chu','sdt','zalo','hem','gap','lo','thuong','luong','can','phong','ngu','mat','tien','duong','hong','rieng','thue','sang','ten','cong','chung','lh','dien','tich'];
 static function unmask($t){
  return preg_replace_callback('/(?<![\p{L}\p{N}.])(\p{L}{1,3})[.·](\p{L}{1,5})(?![\p{L}\p{N}])/u',function($m){$j=$m[1].$m[2];return in_array(self::norm($j),self::MASKED,true)?$j:$m[0];},(string)$t);
 }
 static function clean_text($t){
  $t=preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{2190}-\x{21FF}\x{25A0}-\x{25FF}]/u','',(string)$t);
  $t=self::unmask($t);
  $t=preg_replace('/[ \t]+/u',' ',$t);
  $t=preg_replace("/\n{3,}/u","\n\n",$t);
  return trim($t);
 }
 /** Làm đẹp mô tả: gạch đầu dòng, bỏ "...", viết rõ "1ty450" → "1 tỷ 450", sửa khoảng trắng quanh dấu ngoặc, viết hoa đầu dòng. */
 static function pretty($t){
  $lines=[];
  foreach(preg_split('/\n/u',(string)$t) as $l){
   $l=trim($l);
   if($l===''){if($lines&&end($lines)!=='')$lines[]='';continue;}
   $bul=false;
   if(preg_match('/^(?:[*+•·\-–—>✓✔️]+|\d{1,2}[.)])\s*/u',$l,$bm)&&!preg_match('/^\d+[.,]\d/u',$l)){$l=mb_substr($l,mb_strlen($bm[0]));$bul=true;}
   $l=preg_replace('/\s*\.{2,}\s*$/u','',$l);                 // "cao tốc...." cuối dòng
   $l=preg_replace('/\s*(?:\.{2,}|…)\s*(?=\S)/u',', ',$l);       // "10 ngày..1ty450..đất" → "10 ngày, 1ty450, đất"
   $l=preg_replace_callback('/(?<![\p{L}\d.,])(\d{1,3})\s*(?:ty|tỷ|tỉ)\s*(\d{1,3})(?![\d\p{L}])/iu',function($m){return $m[1].' tỷ '.$m[2];},$l);
   $l=preg_replace('/(?<![\p{L}\d.,])(\d{1,3}(?:[.,]\d{1,2})?)\s*(?:ty|tỉ)(?![\p{L}])/iu','$1 tỷ',$l);
   $l=preg_replace(['/(\p{L})\(/u','/\(\s+/u','/\s+\)/u','/\)(\p{L})/u','/\s+([,;:!?])/u','/([,;])(?=\p{L})/u','/(?<!\d)([,;])(?=\d)/u','/[ \t]{2,}/u'],['$1 (','(',')',') $1','$1','$1 ','$1 ',' '],$l);
   $l=preg_replace('/^(?i:lh|ll|lhe|liên hệ|lien he)\s*[.:\-]*\s*(?=\[liên hệ)/u','',$l);
   $l=preg_replace('/(?<![\p{L}])(?:ban gấp|bán gap|ban gap)(?![\p{L}])/u','bán gấp',$l);
   $l=preg_replace('/(?<![\p{L}])công chưng(?![\p{L}])/u','công chứng',$l);
   $l=preg_replace('/(?<![\p{L}])(trong|sau|khoảng)\s+(\d{1,3})\s+ngay(?![\p{L}])/u','$1 $2 ngày',$l);
   $l=preg_replace('/(\d)\s*m?\s*([x×])\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*m?\s*=\s*(\d{1,6}(?:[.,]\d{1,2})?)\s*(?:m2|m²|m)?(?![\d\p{L}])/u','$1m x $3m = $4m²',$l);
   $l=preg_replace('/(\p{Ll})-(\p{Lu})/u','$1 - $2',$l);
   $l=preg_replace('/(?<![\d.,])(\d{1,5})\s*(?:m2|m²|m)?\s+thổ(?!\s*cư)(?![\p{L}])/u','$1m² thổ cư',$l);
   $l=preg_replace('/(?<![\p{L}])(?:Tp|tp)(?=[ .]\s*\p{Lu})\.?/u','TP',$l);
   $l=trim($l," \t,;");
   if($l==='')continue;
   if(!preg_match('/^\[/u',$l))$l=mb_strtoupper(mb_substr($l,0,1),'UTF-8').mb_substr($l,1);
   if(strpos($l,'[liên hệ')===0)$bul=false;
   $lines[]=($bul?'• ':'').$l;
  }
  while($lines&&end($lines)==='')array_pop($lines);
  $nb=count(array_filter($lines,function($x){return strpos($x,'• ')===0;}));
  if($nb>=3&&$nb>=count(array_filter($lines,'strlen'))*0.6)$lines=array_values(array_filter($lines,'strlen'));
  return implode("\n",$lines);
 }
 /** "BÁN GẤP NHÀ MẶT TIỀN" → "Bán gấp nhà mặt tiền". */
 static function fix_caps($s){
  $letters=preg_replace('/[^\p{L}]/u','',$s);if(mb_strlen($letters)<8)return $s;
  $upper=preg_replace('/[^\p{Lu}]/u','',$letters);
  if(mb_strlen($upper)/mb_strlen($letters)<0.7){
   // Một đoạn IN HOA (≥3 từ liền nhau) trong câu thường: chỉ hạ đoạn đó.
   $changed=preg_replace_callback('/(?<![\p{L}])(?:[\p{Lu}\d][\p{Lu}\d\/().,x×²\-]*(?:\s+|$)){3,}/u',function($m){return self::abbr(self::recap_places(mb_strtolower($m[0],'UTF-8'),false));},$s);
   if($changed===$s)return $s;
   return mb_strtoupper(mb_substr($changed,0,1),'UTF-8').mb_substr($changed,1);
  }
  $s=mb_strtolower($s,'UTF-8');
  // Giữ nguyên viết tắt phổ biến.
  $s=self::abbr(self::recap_places($s));
  return mb_strtoupper(mb_substr($s,0,1),'UTF-8').mb_substr($s,1);
 }
 /** Cụm có phải tên địa danh đã biết (tỉnh/phường hiện tại, tên cũ, quận cũ)? */
 static function is_known_place($seg){
  $n=trim(preg_replace('/^(p\.|phuong|xa|x\.|quan|q\.|tp\.?|thanh pho|tinh|huyen|thi xa)\s*/u','',self::norm($seg)));
  if(mb_strlen($n)<2||substr_count($n,' ')>3)return false;
  static $known=null;
  if($known===null){$known=[];foreach(self::province_aliases() as $names)foreach($names as $x)$known[$x]=1;
   $terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'fields'=>'names']);
   if(!is_wp_error($terms))foreach($terms as $t)$known[trim(preg_replace('/^(phuong|xa|thi tran|dac khu|thanh pho|tinh)\s+/u','',self::norm($t)))]=1;}
  return isset($known[$n]);
 }
 /** Viết hoa lại địa danh sau khi chuyển chữ IN HOA về thường. $streets: viết hoa cả tên sau "đường". */
 static function abbr($s){return preg_replace_callback('/(?<![\p{L}])(tp|hcm|tphcm|brvt|mt|dt|pn|wc|shr|sđ|sh|kdc|kcn|qsdđ)(?![\p{L}])/iu',function($m){return mb_strtoupper($m[1],'UTF-8');},$s);}
 static function recap_places($s,$streets=true){
  $up=function($m){return $m[1].mb_convert_case($m[2],MB_CASE_TITLE,'UTF-8');};
  $pre=$streets?'p\.|phường|xã|x\.|quận|q\.|tp\.?|thành phố|tỉnh|huyện|thị xã|đường|kdc':'p\.|phường|xã|x\.|quận|q\.|tp\.?|thành phố|tỉnh|huyện|thị xã';
  $s=preg_replace_callback('/(\b(?:'.$pre.')\s*)((?:[\p{L}\d]+\s?){1,3})(?=[,.\-–;:()\n]|$)/u',$up,$s);
  // Cụm ngăn bởi dấu phẩy/chấm là tên tỉnh, phường đã biết → viết hoa.
  $s=preg_replace_callback('/(^|[,.;(]\s*)([\p{L}][\p{L}\s]{1,30}?)(?=\s*(?:[,.;)]|$))/u',function($m){return self::is_known_place($m[2])?$m[1].mb_convert_case($m[2],MB_CASE_TITLE,'UTF-8'):$m[0];},$s);
  // "lô đất hoà long", "gần chợ bình chánh": 2–3 chữ sau đất/nhà/lô/tại/ở/chợ/khu/gần là địa danh đã biết (kể cả tên cũ) → viết hoa.
  $s=self::recap_tokens($s);
  return preg_replace_callback('/\b(p|q|x)\.(?=\s)/u',function($m){return mb_strtoupper($m[1]).'.';},$s);
 }
 /** 2–3 chữ viết thường liền nhau là địa danh đã biết (kể cả tên cũ) → viết hoa. Dùng cả cho tiêu đề không IN HOA. */
 static function recap_tokens($s){
  $tok=preg_split('/(\s+)/u',$s,-1,PREG_SPLIT_DELIM_CAPTURE);$lead=['đất','nhà','lô','tại','ở','chợ','khu','gần','xã','phường'];$cnt=count($tok);
  for($i=0;$i<$cnt;$i+=2){if($tok[$i]===''||in_array(mb_strtolower($tok[$i],'UTF-8'),['phường','xã','quận','huyện','tỉnh','thành','thị','trấn','đặc','trung','tâm','gần','khu','cạnh','ngay','đường','chợ','đất','nhà','lô','tại','ở','bệnh','viện','trường','cổng'],true))continue; // 3.38.3: mọi vị trí (vd "đất sào hòa long", "long phước, ...")
   for($k=3;$k>=2;$k--){if($i+2*($k-1)>=$cnt)continue;$ws=[];for($j=0;$j<$k;$j++)$ws[]=$tok[$i+2*$j];
    $tail='';if(preg_match('/^(.*?)([,.;:)!?]+)$/u',$ws[$k-1],$pm)){$ws[$k-1]=$pm[1];$tail=$pm[2];}
    if(preg_grep('/[^\p{Ll}\p{Mn}]/u',$ws)||$ws[$k-1]==='')continue;$c=implode(' ',$ws);
    if(isset(self::OLD_WARD_SEED[self::norm($c)])||in_array(self::norm($c),self::OLD_NAMES,true)||self::is_known_place($c)){for($j=0;$j<$k;$j++)$tok[$i+2*$j]=mb_convert_case($ws[$j],MB_CASE_TITLE,'UTF-8').($j===$k-1?$tail:'');break;}}}
  $s=implode('',$tok);
  return $s;
 }
 static function urls($t){preg_match_all('~https?://[^\s<>"\')]+~iu',(string)$t,$m);return array_values(array_unique($m[0]));}

 /** Tên người liên hệ: "anh Minh", "chị Lan", "Mr Tuấn", "LH: Hùng 09xx", "A. Hải". */
 static function contact_name($t){
  $hon='(?i:anh|chị|chi|chú|chu|cô|co|bác|bac|em|ông|ong|bà|ba|mrs\.?|mr\.?|ms\.?|a\.|c\.)';
  $name='(\p{Lu}[\p{Ll}]+(?:\s+\p{Lu}[\p{Ll}]+){0,2})';
  $is_place=function($full){$n=self::norm($full);foreach(self::province_aliases() as $names)if(in_array($n,$names,true))return true;$t=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'name__like'=>$full,'number'=>1,'fields'=>'ids']);return !is_wp_error($t)&&$t&&self::norm(get_term($t[0])->name)===$n;};
  if(preg_match_all('/(?<![\p{L}])('.$hon.')\s+'.$name.'/u',$t,$all,PREG_SET_ORDER))foreach($all as $m){if($is_place($m[1].' '.$m[2])||$is_place($m[2]))continue;$h=mb_strtolower(rtrim($m[1],'.'),'UTF-8');$map=['a'=>'Anh','c'=>'Chị','chi'=>'Chị','chu'=>'Chú','co'=>'Cô','bac'=>'Bác','ong'=>'Ông','ba'=>'Bà','mr'=>'Mr','mrs'=>'Mrs','ms'=>'Ms'];$h=$map[$h]??mb_convert_case($h,MB_CASE_TITLE,'UTF-8');return $h.' '.$m[2];}
  if(preg_match('/(?i:lh|liên hệ|lien he|gọi|zalo|đt|sđt|sdt|call)\s*[:\-]?\s*'.$name.'\s*[:\-–]?\s*(?:\+?84|0)\d/u',$t,$m))return $m[1];
  if(preg_match('/(?:\+?84|0)(?:[\s.\-]?\d){8,10}\s*[\-–(]\s*'.$name.'/u',$t,$m))return $m[1];
  return '';
 }

 static function province_term($slug){$t=get_term_by('slug',$slug,'nd_location');return ($t&&!is_wp_error($t)&&(int)$t->parent===0)?$t:null;}
 /** Tìm tỉnh mới + phường/xã. Ưu tiên tên tỉnh hiện tại, rồi tên cũ/quận cũ, rồi tên phường duy nhất. */
 static function location($t){
  $hay=self::norm(preg_replace('/\s*[\r\n]+\s*/u',' | ',(string)$t));$pid=0;$best=0; // " | " giữa các dòng: không ghép chữ cuối dòng này với chữ đầu dòng sau ("Hoà Long" + "Diện tích" ≠ "Long Điền")
  $provinces=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>0]);if(is_wp_error($provinces))$provinces=[];
  foreach($provinces as $p){$n=trim(preg_replace('/^(thanh pho|tinh|tp\.?)\s+/u','',self::norm($p->name)));if(mb_strlen($n)>=3&&self::has_word($hay,$n)&&strlen($n)>$best){$pid=(int)$p->term_id;$best=strlen($n);}}
  if(!$pid)foreach(self::province_aliases() as $slug=>$names)foreach($names as $n){if(self::has_word($hay,$n)&&strlen($n)>$best){$pt=self::province_term($slug);if($pt){$pid=(int)$pt->term_id;$best=strlen($n);}}}
  // Phường / xã.
  $args=['taxonomy'=>'nd_location','hide_empty'=>false];if($pid)$args['parent']=$pid;else $args['childless']=true;
  $wards=get_terms($args);if(is_wp_error($wards))$wards=[];
  $hits=[];
  foreach($wards as $w){
   if(!(int)$w->parent)continue;
   $short=trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($w->name)));if(mb_strlen($short)<3)continue;
   $prefixed=preg_match('/(?<![a-z0-9])(?:phuong|p\.|p|xa|x\.|tt|thi tran|dac khu)\s*'.preg_quote($short,'/').'(?![a-z0-9])/u',$hay);
   $multi=substr_count($short,' ')>=1&&preg_match('/(?<![a-z0-9])(?<!huyen )(?<!quan )(?<!thi xa )(?<!tx )(?<!tx\. )(?<!tp )(?<!tp\. )(?<!thanh pho )(?<!h\. )(?<!q\. )'.preg_quote($short,'/').'(?![a-z0-9])/u',$hay);
   if($prefixed||$multi)$hits[]=[$w,strlen($short)+($prefixed?100:0)];
  }
  usort($hits,function($a,$b){return $b[1]<=>$a[1];});
  $wid=0;
  if($hits){
   if($pid)$wid=(int)$hits[0][0]->term_id;
   else{ // Không rõ tỉnh: chỉ nhận phường khi kết quả tốt nhất không bị trùng tên ở tỉnh khác.
    $top=$hits[0];$same=array_filter($hits,function($h)use($top){return $h[1]===$top[1]&&(int)$h[0]->parent!==(int)$top[0]->parent;});
    if(!$same){$wid=(int)$top[0]->term_id;$pid=(int)$top[0]->parent;}
   }
  }
  return [$pid,$wid];
 }

 static function term_by_aliases($t,$tax,$extra){
  $terms=get_terms(['taxonomy'=>$tax,'hide_empty'=>false]);if(is_wp_error($terms))return 0;
  $hay=self::norm($t);$best=0;$len=0;
  foreach($terms as $term){foreach(array_merge([$term->name],$extra[$term->slug]??[]) as $n){$n=self::norm($n);if(self::has_word($hay,$n)&&strlen($n)>$len){$best=(int)$term->term_id;$len=strlen($n);}}}
  return $best;
 }
 /** Dòng/câu đầu (tiêu đề): tới xuống dòng hoặc dấu . ! ? có khoảng trắng sau (không cắt "1.5 tỷ"). */
 static function first_sentence($t){$t=preg_replace('/^[\s\p{So}\p{Sk}\x{FE0F}]+/u','',(string)$t);return trim((string)preg_split('/\n|[.!?](?=\s)/u',$t,2)[0]);}
 static function term_id($slug,$tax){$t=get_term_by('slug',$slug,$tax);return ($t&&!is_wp_error($t))?(int)$t->term_id:0;}

 /** Số tờ bản đồ / số thửa: "tờ 12 thửa 345", "thửa đất số 345, tờ bản đồ số 12", "TBĐ 12", "T12 Th345". */
 static function parcel($t){
  $n=self::norm($t);$to='';$thua='';
  if(preg_match('/(?<![a-z])(?:to ban do|tbd|to bd|to)\s*(?:so)?\s*[:.]?\s*(\d{1,4})(?!\d)/u',$n,$m))$to=$m[1];
  if(preg_match('/(?<![a-z])(?:thua dat|thua)\s*(?:so)?\s*[:.]?\s*(\d{1,5}(?:\s*(?:[,;&]|va)\s*\d{1,5}){0,6})(?!\d)/u',$n,$m))$thua=preg_replace('/\s*(?:[,;&]|va)\s*/u',', ',$m[1]);
  if(!$to&&!$thua&&preg_match('/(?<![a-z])t\s*(\d{1,4})\s*[-\/ ]?\s*th\s*(\d{1,5})(?!\d)/u',$n,$m)){$to=$m[1];$thua=$m[2];}
  return [$to,$thua];
 }
 /** Lãnh thổ Việt Nam (kể cả biển đảo) để loại số không phải tọa độ. */
 static function in_vn($lat,$lng){return $lat>=7.5&&$lat<=23.5&&$lng>=102&&$lng<=117.5;}
 /** Tọa độ từ link Google Maps / Apple Maps / OSM hoặc ghi dạng "10.4823, 107.2134". */
 static function coords($t){
  $pats=['/!3d(-?\d{1,2}\.\d{3,})!4d(-?\d{1,3}\.\d{3,})/','/@(-?\d{1,2}\.\d{3,}),\s*(-?\d{1,3}\.\d{3,})/','/[?&](?:q|query|ll|center|destination|daddr|mlat)=(-?\d{1,2}\.\d{3,})(?:,|%2C|&mlon=)\s*(-?\d{1,3}\.\d{3,})/i','/(?<![\d.])(-?\d{1,2}\.\d{4,})\s*[,;]\s*(-?\d{1,3}\.\d{4,})(?![\d.])/'];
  foreach($pats as $re)if(preg_match_all($re,$t,$all,PREG_SET_ORDER))foreach($all as $m){$lat=(float)$m[1];$lng=(float)$m[2];if(self::in_vn($lat,$lng))return [$lat,$lng];}
  return null;
 }
 /** Mở link bản đồ rút gọn (maps.app.goo.gl, goo.gl/maps) để lấy tọa độ; tối đa 4 lần chuyển hướng. */
 static function resolve_map_link($url){
  $host=strtolower((string)wp_parse_url($url,PHP_URL_HOST));
  if(!in_array($host,['maps.app.goo.gl','goo.gl','g.co','maps.google.com','www.google.com','google.com','www.google.com.vn','maps.apple.com'],true))return null;
  for($i=0;$i<4;$i++){
   $c=self::coords(rawurldecode($url));if($c)return $c;
   $r=wp_remote_get($url,['timeout'=>6,'redirection'=>0,'user-agent'=>'Mozilla/5.0 (compatible; NHADATVN)','limit_response_size'=>200000]);
   if(is_wp_error($r))return null;
   $loc=wp_remote_retrieve_header($r,'location');
   if(!$loc){$c=self::coords(rawurldecode(wp_remote_retrieve_body($r)));return $c;}
   $url=is_array($loc)?end($loc):$loc;
  }
  return self::coords(rawurldecode($url));
 }

 /* ---------- 3.28: thổ cư, hiện trạng nhà, địa chỉ đường, địa chỉ cũ ---------- */
 /** Thổ cư: "100m2 thổ cư", "TC 100", "ONT 150m", "full thổ cư", "chưa lên thổ cư", "đất CLN"… */
 static function land($n,$area){
  $o=['residential_area'=>0,'agri_land'=>0,'land_note'=>''];
  $tc='(?:tho cu|thocu|dat o|odt|ont|tc)';$num='(\d{1,5}(?:[.,]\d{1,2})?)';
  $no_tc=preg_match('/(?<![a-z])(chua (?:co |len |chuyen )?tho cu|khong (?:co )?tho cu|(?<![\d.,])0 ?m2? tho cu|chua chuyen muc dich)(?![a-z])/u',$n);
  if(!$no_tc&&preg_match('/(?<![a-z])(?:full|100 ?%|toan bo|het|tat ca|tron)\s*(?:la\s*)?'.$tc.'(?![a-z])|(?<![a-z])'.$tc.'\s*(?:full|100 ?%|toan bo|het)(?![a-z])/u',$n)){
   $o['residential_area']=$area>0?$area:0;$o['land_note']='Toàn bộ thổ cư';return $o;}
  if(!$no_tc){$c=[];
   if(preg_match_all('/(?<![\d.,])'.$num.'\s*(?:m2|m²|m|met vuong)?\s*(?:dat\s*)?(?:'.$tc.'|tho)(?![a-z])/u',$n,$mm))foreach($mm[1] as $x)$c[]=(float)str_replace(',','.',$x);
   if(preg_match_all('/(?<![a-z])(?:co\s*)?'.$tc.'\s*[:\-]?\s*'.$num.'\s*(?:m2|m²|m|met)?(?![\d%a-z])/u',$n,$mm))foreach($mm[1] as $x)$c[]=(float)str_replace(',','.',$x);
   $c=array_filter($c,function($v)use($area){return $v>=10&&($area<=0||$v<=$area*1.02);});
   if($c){$v=min($c);$o['residential_area']=$v;$o['land_note']=($area>0&&$v>=$area*0.98)?'Toàn bộ thổ cư':'Có '.rtrim(rtrim(number_format($v,1,',','.'),'0'),',').' m² thổ cư';}
  }
  $agri=preg_match('/(?<![a-z])(dat nong nghiep|nong nghiep|dat cln|cln|dat lua|dat ruong|dat ray|dat rsx|rsx|rung san xuat|dat trong cay|trong cay lau nam|cay lau nam|dat bhk|dat nts|dat vuon|dat hnk|hnk|lnk)(?![a-z])/u',$n);
  if($no_tc){$o['agri_land']=1;$o['residential_area']=0;$o['land_note']='Chưa có thổ cư';}
  elseif($agri&&!$o['residential_area']&&!preg_match('/(?<![a-z])(tho cu|odt|ont|dat o)(?![a-z])/u',$n)){$o['agri_land']=1;$o['land_note']='Đất nông nghiệp';}
  elseif($agri&&$o['residential_area'])$o['land_note'].=', còn lại đất nông nghiệp';
  elseif(!$o['residential_area']&&preg_match('/(?<![a-z])(mot phan tho cu|co tho cu|co 1 phan tho cu|tho cu 1 phan)(?![a-z])/u',$n))$o['land_note']='Có một phần thổ cư (chưa rõ m²)';
  return $o;
 }
 /** Số tầng & hiện trạng: "1 trệt 2 lầu", "nhà 3 tầng", "1 trệt 1 lửng", "cấp 4", "mới xây", "nhà cũ". */
 static function building($n,$is_land){
  $f=0;$st='';
  if(preg_match('/(\d)\s*tret(?:\s*,?\s*(\d)\s*lung)?(?:\s*,?\s*(\d)\s*(?:lau|tang|lau lung))?/u',$n,$m))$f=(int)$m[1]+(!empty($m[2])?0.5*(int)$m[2]:0)+(!empty($m[3])?(int)$m[3]:0);
  elseif(preg_match('/(?<![a-z\d])(\d)\s*(?:tang|tầng)(?![a-z])/u',$n,$m))$f=(int)$m[1];
  elseif(preg_match('/(?<![a-z\d])(\d)\s*lau(?![a-z])/u',$n,$m))$f=(int)$m[1]+1;
  elseif(preg_match('/(?<![a-z])(nha tret|1 tret|nha cap 4|cap 4|cap bon)(?![a-z])/u',$n))$f=1;
  if(preg_match('/(?<![a-z])(biet thu|villa)(?![a-z])/u',$n))$st='biet_thu';
  elseif(preg_match('/(?<![a-z])(cap 4|cap bon|nha tret)(?![a-z])/u',$n))$st='cap4';
  elseif(preg_match('/(?<![a-z])(moi xay|moi hoan cong|nha moi|xay moi|moi 100|moi tinh|moi keng|chua o)(?![a-z])/u',$n))$st='kien_co_moi';
  elseif(preg_match('/(?<![a-z])(nha cu|nha nat|xuong cap|nha xua|can sua|tien xay moi|tinh dat|gia dat)(?![a-z])/u',$n))$st='kien_co_cu';
  elseif($f>=2)$st='kien_co';
  elseif($is_land&&!preg_match('/(?<![a-z])(co nha|nha cap|nha tret|tren dat co|dang co nha|kem nha|co san nha)(?![a-z])/u',$n))$st='none';
  return [$f,$st];
 }
 /** Địa chỉ đường: "Địa chỉ: 12 Nguyễn Văn Linh…", "số 45 đường Lê Lợi", "hẻm 12 Trần Hưng Đạo". Chỉ phần số nhà/đường. */
 static function street($text){
  $a='';
  if(preg_match('/(?:^|\n|\s)(?i:địa chỉ|đ\/c|đc|dc|tọa lạc|toạ lạc|vị trí|vi tri)\s*[:\-]\s*([^\n]{4,160})/u',$text,$m))$a=$m[1];
  elseif(preg_match('/((?:(?i:số)\s*)?\d+[a-zA-Z]?(?:\/\d+[a-zA-Z]?)*\s+(?i:đường|đ\.|hẻm|hẻm số|kiệt|ngõ)?\s*\p{Lu}[\p{L}\d]*(?:\s+\p{Lu}[\p{L}\d]*){0,5})/u',$text,$m)&&preg_match('/(?i:đường|hẻm|kiệt|ngõ)|\d+\/\d+/u',$m[1].substr($text,0,0))&&!preg_match('/(?i:tỷ|triệu|m2|m²|pn|wc)/u',$m[1]))$a=$m[1];
  elseif(preg_match('/(?<![Cc]ửa )(?<!CỬA )((?i:mặt tiền đường|mt đường|đường|hẻm|kiệt|ngõ)[ \t]+(?:số[ \t]*)?\d*[ \t]*\p{Lu}[\p{L}\d]*(?:[ \t]+\p{Lu}[\p{L}\d]*){0,5})/u',$text,$m))$a=$m[1];
  $a=preg_replace('/\s*(?:[,;.(]|\s-\s).*$/u','',trim($a)); // chỉ phần trước dấu phẩy (phường/quận để mục khu vực)
  if(preg_match('/^(?i:xã|x\.|phường|p\.|thị trấn|tt\.?|huyện|quận|thị xã|tp\.?|thành phố|tỉnh)\s/u',$a))$a='';
  $a=preg_replace('/^\d+(?:[.,]\d+)?\s*m\s+/u','',$a);
  $a=preg_replace('/(?:\+?84|0)\d[\d .]{7,}/u','',$a);
  return mb_substr(trim($a," \t-–:"),0,120);
 }
 /** Tên cũ trước 7/2025: huyện/quận/thị xã/TP trực thuộc tỉnh, tỉnh cũ, xã/phường cũ. Trả về cụm nguyên văn + khóa xã cũ. */
 static function old_address($text,$ward){
  $units='(?:huyện|h\.|quận|q\.|thị xã|tx\.?|thành phố|tp\.?)';
  $old_prov='(?:bà rịa\s*[\-–]?\s*vũng tàu|br\s*[\-–]?\s*vt|brvt|bình dương|bình phước|long an|tiền giang|bến tre|trà vinh|sóc trăng|hậu giang|bạc liêu|kiên giang|ninh thuận|bình thuận|đắk nông|phú yên|bình định|kon tum|quảng bình|quảng nam|thừa thiên huế|hải dương|thái bình|hà nam|nam định|bắc giang|vĩnh phúc|hòa bình|bắc kạn|hà giang|yên bái)';
  $parts=[];$key='';
  // xã/phường cũ khi chưa khớp phường mới
  if(!$ward&&preg_match('/(?<![\p{L}])((?i:xã|x\.|phường|p\.|thị trấn|tt\.?)\s*\p{Lu}[\p{Ll}]*(?:\s+\p{Lu}[\p{Ll}]*){0,3})/u',$text,$m)){$parts[]=$m[1];$key=self::norm(preg_replace('/^(?:xã|x\.|phường|p\.|thị trấn|tt\.?)\s*/iu','',$m[1]));}
  if(preg_match('/(?<![\p{L}])((?i:'.$units.')\s*(?:\p{Lu}[\p{Ll}]+(?:\s+\p{Lu}[\p{Ll}]+){0,3}|\d{1,2}))(?![\p{L}])/u',$text,$m)&&!preg_match('/^(?i:tp\.?|thành phố)\s*(?:hcm|hồ chí minh|hà nội|đà nẵng|hải phòng|cần thơ|huế)\b/u',$m[1]))$parts[]=$m[1];
  if(preg_match('/(?<![\p{L}])((?i:tỉnh\s*)?(?i:'.$old_prov.'))(?![\p{L}])/u',$text,$m))$parts[]=$m[1];
  $parts=array_values(array_unique(array_map('trim',$parts)));
  // chỉ coi là "địa chỉ cũ" khi có cấp huyện/quận/thị xã hoặc tỉnh cũ
  $has_old=count($parts)>=1&&preg_grep('/^(?i:huyện|h\.|quận|q\.|thị xã|tx|thành phố|tp|tỉnh|bà rịa|br|brvt|bình dương|long an|bình phước|đắk nông|bình thuận|ninh thuận)/u',$parts);
  if(!$has_old&&$key!==''&&!$ward){ // "xã Phước Hưng, Long Điền": xã cũ + tên huyện/tỉnh cũ viết trơn
   $q=preg_quote($parts[0],'/');if(preg_match('/'.$q.'((?:\s*,\s*[\p{L} \-–]{2,30}){1,2})/u',$text,$mm)){$tail=[];foreach(preg_split('/\s*,\s*/u',trim($mm[1],' ,'))as $seg)if(self::is_known_place($seg))$tail[]=trim($seg);else break;if($tail)return [implode(', ',array_merge([$parts[0]],$tail)),$key];}
   return [$parts[0],$key];}
  if(!$has_old)return ['',$key];
  return [implode(', ',$parts),$key];
 }
 /** Bản đồ tên xã/phường cũ → phường mới, học từ các lần nhân viên chọn phường cho tin có địa chỉ cũ. */
 static function learned_ward($key,$prov){
  if($key==='')return 0;$map=get_option('ndvn_old_ward_map',[]);if(!is_array($map)||empty($map[$key]))return 0;
  arsort($map[$key]);foreach($map[$key] as $wid=>$cnt){$t=get_term((int)$wid,'nd_location');if($t&&!is_wp_error($t)&&(!$prov||(int)$t->parent===(int)$prov))return (int)$wid;}
  return 0;
 }
 /** Tên xã/phường cũ đã biết chắc (theo Nghị quyết sắp xếp 2025), dùng khi tin chỉ ghi tên cũ không kèm "xã/phường". */
 /** Tên địa danh cũ hay gặp (chỉ để viết hoa lại, không dùng để đoán phường). */
 const OLD_NAMES=['long phuoc','hoa long','long hung','phuoc hai','long tan','ba ria vung tau','long tam','kim dinh','long huong','phuoc trung','phuoc hiep','phuoc nguyen','long toan','phuoc hung','tan hung','long dien','dat do','long hai','phuoc tinh','phu my','chau duc','xuyen moc','con dao','ho tram','binh chau','ngai giao','ba ria','vung tau','tan thanh','my xuan','toc tien','chau pha','hac dich','song xoai','phuoc hoa','tan hai','tan phuoc','phuoc thuan','phuoc buu','loc an','phuoc long tho','an ngai','an nhut','tam phuoc','long my','phuoc hoi','lang dai','binh ba','kim long','suoi nghe','nghia thanh','bau chinh','xa bang','quang thanh','binh gia','kim hai','long son','thang nhat','thang nhi','thang tam','rach dua','nguyen an ninh','bai sau','bai truoc'];
 const OLD_WARD_SEED=['hoa long'=>['ho-chi-minh','tam long','xã Hòa Long cũ (TP Bà Rịa)'],'long tam'=>['ho-chi-minh','tam long','phường Long Tâm cũ (TP Bà Rịa)']];
 /** Tin ghi tên cũ trơn ("lô đất Hoà Long"): tìm trong bản đồ đã học + danh sách cố định. */
 static function bare_old_ward($t,$prov){
  $hay=self::norm(preg_replace('/\s*[\r\n]+\s*/u',' | ',(string)$t));
  $map=get_option('ndvn_old_ward_map',[]);$map=is_array($map)?$map:[];
  $keys=array_unique(array_merge(array_keys(self::OLD_WARD_SEED),array_keys($map)));usort($keys,function($a,$b){return strlen($b)<=>strlen($a);});
  foreach($keys as $k){if(substr_count($k,' ')<1||!self::has_word($hay,$k))continue;
   if(!empty($map[$k])&&($w=self::learned_ward($k,$prov)))return $w;
   if(isset(self::OLD_WARD_SEED[$k])){[$ps,$wn]=self::OLD_WARD_SEED[$k];$pt=self::province_term($ps);if(!$pt||($prov&&(int)$prov!==(int)$pt->term_id))continue;
    foreach(get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>$pt->term_id])?:[] as $x)if(trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($x->name)))===$wn)return (int)$x->term_id;}
  }
  return 0;
 }
 /** Tỉnh/thành được ghi RÕ trong bài (tên tỉnh, tên cũ, quận/huyện cũ) – không suy từ tên phường. */
 static function province_in($t){
  $hay=self::norm(preg_replace('/\s*[\r\n]+\s*/u',' | ',(string)$t));$pid=0;$best=0;
  $provinces=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>0]);if(is_wp_error($provinces))$provinces=[];
  foreach($provinces as $p){$n=trim(preg_replace('/^(thanh pho|tinh|tp\.?)\s+/u','',self::norm($p->name)));if(mb_strlen($n)>=3&&self::has_word($hay,$n)&&strlen($n)>$best){$pid=(int)$p->term_id;$best=strlen($n);}}
  if(!$pid)foreach(self::province_aliases() as $slug=>$names)foreach($names as $n){if(self::has_word($hay,$n)&&strlen($n)>$best){$pt=self::province_term($slug);if($pt){$pid=(int)$pt->term_id;$best=strlen($n);}}}
  return $pid;
 }
 /** Tên phường/xã trong bài trùng ở nhiều nơi (vd "Hòa Long": Phường Tam Long – TP.HCM, trước là xã Hòa Long, Bà Rịa; và Xã Hòa Long – Đồng Tháp)
  *  mà bài không ghi rõ tỉnh → trả về cảnh báo + các lựa chọn để người đăng chọn đúng. */
 static function place_doubt($t,$ward){
  $hay=self::norm(preg_replace('/\s*[\r\n]+\s*/u',' | ',(string)$t));$pexp=self::province_in($t);
  $wt=$ward?get_term((int)$ward,'nd_location'):null;$wsh=$wt&&!is_wp_error($wt)?trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($wt->name))):'';
  static $all=null;if($all===null){$all=[];$terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'childless'=>true]);if(!is_wp_error($terms))foreach($terms as $w)if((int)$w->parent){$sh=trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($w->name)));if(mb_strlen($sh)>=3)$all[$sh][]=$w;}}
  $found=[];
  foreach($all as $sh=>$ws){$pref=preg_match('/(?<![a-z0-9])(?:phuong|p\.|xa|x\.|tt|thi tran|dac khu)\s*'.preg_quote($sh,'/').'(?![a-z0-9])/u',$hay);
   if(!$pref&&(substr_count($sh,' ')<1||!self::has_word($hay,$sh)))continue;
   // tên ghi trơn (không "xã/phường"): chỉ xét khi là phường đã chọn, tên cũ đã biết, hoặc viết hoa như tên riêng ("Hòa Long", không phải "an ninh")
   if(!$pref&&$sh!==$wsh&&!isset(self::OLD_WARD_SEED[$sh])&&!self::proper_in($t,$sh))continue;
   if(self::has_word($hay,$sh))foreach($ws as $w)$found[$sh][(int)$w->term_id]=['ward'=>(int)$w->term_id,'province'=>(int)$w->parent,'old'=>''];}
  foreach(self::OLD_WARD_SEED as $k=>$sd){if(!self::has_word($hay,$k))continue;$pt=self::province_term($sd[0]);if(!$pt)continue;
   foreach($all[$sd[1]]??[] as $w)if((int)$w->parent===(int)$pt->term_id)$found[$k][(int)$w->term_id]=['ward'=>(int)$w->term_id,'province'=>(int)$w->parent,'old'=>$sd[2]];}
  // bỏ tên nằm trong tên dài hơn đã khớp ("long" trong "hoa long")
  foreach(array_keys($found) as $a)foreach(array_keys($found) as $b)if($a!==$b&&strlen($b)>strlen($a)&&self::has_word($b,$a))unset($found[$a]);
  uksort($found,function($a,$b){return strlen($b)<=>strlen($a);});
  foreach($found as $sh=>$c){
   if($pexp)$c=array_filter($c,function($x)use($pexp){return $x['province']===$pexp;});
   if(count($c)<2)continue;
   $opts=[];foreach($c as $x){$w=get_term($x['ward'],'nd_location');$p=get_term($x['province'],'nd_location');if(!$w||is_wp_error($w)||!$p||is_wp_error($p))continue;
    $opts[]=['ward'=>$x['ward'],'province'=>$x['province'],'label'=>$w->name.', '.$p->name.($x['old']?' – trước là '.$x['old']:''),'chosen'=>$x['ward']===(int)$ward];}
   usort($opts,function($a,$b){return $b['chosen']<=>$a['chosen'];});
   $disp=self::proper_in($t,$sh);$disp=mb_convert_case($disp!==''?$disp:$sh,MB_CASE_TITLE,'UTF-8');
   return ['field'=>'Khu vực','msg'=>'Bài ghi "'.$disp.'" nhưng không ghi tỉnh/thành – có '.count($opts).' nơi trùng tên. Hãy chọn đúng nơi bên dưới, hoặc ghi rõ tỉnh/thành trong bài.','options'=>$opts];
  }
  return null;
 }
 /** Cụm chữ $sh (đã bỏ dấu) xuất hiện trong bài dưới dạng tên riêng: Viết Hoa Đầu Chữ hoặc IN HOA. */
 static function proper_in($t,$sh){
  $re='/(?<![\p{L}])('.implode('\s+',array_fill(0,substr_count($sh,' ')+1,'\p{Lu}[\p{L}\p{Mn}]*')).')(?![\p{L}\p{Mn}])/u';
  if(preg_match_all($re,(string)$t,$m))foreach($m[1] as $x)if(self::norm($x)===$sh)return $x;
  return '';
 }
 /** Các điểm còn nghi ngờ để người đăng kiểm tra lại (không tự sửa). */
 static function doubts($r,$text){
  $d=[];if($x=self::place_doubt($text,$r['ward']))$d[]=$x;
  if(!$r['province']&&!$r['ward'])$d[]=['field'=>'Khu vực','msg'=>'Chưa nhận ra tỉnh/thành và phường/xã. Hãy chọn ở bước Khu vực, hoặc ghi rõ trong bài (vd "Phường Tam Long, TP.HCM").'];
  $pt=(string)($r['price_text']??'');
  if(preg_match('/^\d+\s*(?:tỷ|tỉ|ty)\s*\d{1,3}$/iu',$pt)&&$r['price'])$d[]=['field'=>'Giá','msg'=>'Bài ghi giá "'.$pt.'" (viết tắt) – đã hiểu là '.NhaDep_AI_Quick_Intake::normalize_price($pt).'. Nếu chưa đúng, sửa lại ô Giá.'];
  $area=(float)($r['area']??0);$price=(float)($r['price']??0);$tx=$r['transaction']?get_term($r['transaction'],'nd_transaction'):null;$slug=$tx&&!is_wp_error($tx)?$tx->slug:'';
  if($price>0&&$area>0&&empty($r['per_m2'])){$pm=$price/$area;
   if($slug==='ban'&&($pm<500000||$pm>1.5e9))$d[]=['field'=>'Giá','msg'=>'Giá '.NhaDep_AI_Quick_Intake::normalize_price($pt).' cho '.rtrim(rtrim(number_format($area,1,',','.'),'0'),',').' m² ≈ '.number_format($pm/1e6,1,',','.').' triệu/m² – có vẻ chưa hợp lý. Kiểm tra lại giá hoặc diện tích.'];
   if($slug==='cho-thue'&&$price>2e9)$d[]=['field'=>'Giá','msg'=>'Giá thuê '.$pt.' khá cao – kiểm tra lại là giá theo tháng hay giá bán.'];}
  $w=(float)($r['width']??0);$l=(float)($r['length']??0);
  if($w>0&&$l>0&&$area>0&&!preg_match('/no hau|nh\s*\d|top hau|vat|khong vuong|hinh thang|da giac/u',self::norm($text))){$wl=$w*$l;if(abs($wl-$area)/$area>0.25)$d[]=['field'=>'Diện tích','msg'=>'Diện tích '.rtrim(rtrim(number_format($area,1,',','.'),'0'),',').' m² nhưng kích thước '.rtrim(rtrim(number_format($w,1,',','.'),'0'),',').' × '.rtrim(rtrim(number_format($l,1,',','.'),'0'),',').' = '.rtrim(rtrim(number_format($wl,1,',','.'),'0'),',').' m². Kiểm tra lại số nào đúng.'];}
  return $d;
 }
 static function learn_ward($key,$wid){
  $key=self::norm($key);if($key===''||!$wid)return;$map=get_option('ndvn_old_ward_map',[]);$map=is_array($map)?$map:[];
  $map[$key][(int)$wid]=($map[$key][(int)$wid]??0)+1;update_option('ndvn_old_ward_map',array_slice($map,-3000,null,true),false);
 }
 static function boot(){add_action('save_post_nd_property',[__CLASS__,'on_save'],40,2);add_filter('wp_insert_post_data',[__CLASS__,'auto_tidy'],8,2);}
 /** 3.36.1 Tự chuẩn hóa MỌI tin đăng (gõ tay, sửa tin, đăng nhanh, đăng hộ): tiêu đề hết IN HOA/dấu câu lặp, mô tả gọn từng dòng.
  *  Bỏ qua khi quản trị sửa trong trình soạn thảo wp-admin, hoặc mô tả có HTML định dạng. Chạy lại nhiều lần vẫn cho cùng kết quả. */
 static function auto_tidy($d,$arr){
  if(($d['post_type']??'')!=='nd_property'||!empty($arr['ndvn_raw'])||(isset($_POST['action'])&&$_POST['action']==='editpost'))return $d;
  if(in_array($d['post_status']??'',['auto-draft','trash','inherit'],true))return $d;
  $t=wp_unslash((string)$d['post_title']);$nt=self::tidy_title($t);if($nt!==''&&$nt!==$t)$d['post_title']=wp_slash($nt);
  $c=wp_unslash((string)$d['post_content']);
  if($c!==''&&!preg_match('/<(?:p|div|ul|ol|li|h[1-6]|table|img|figure|!--)\b/i',$c)){$nc=self::tidy_body($c);if($nc!==''&&$nc!==$c)$d['post_content']=wp_slash($nc);}
  return $d;
 }
 /** 3.38.8 "Bán Lô Đất Khu Tái Định Cư Cửa Ngõ" (hoa đầu mọi chữ) → chỉ hạ các từ thông dụng; giữ tên riêng, đầu câu. */
 const COMMON_WORDS=['bán','cần','gấp','nắm','chủ','chính','lô','đất','nền','nhà','căn','hộ','khu','cửa','ngõ','mặt','tiền','tiện','ích','giá','rẻ','đẹp','tốt','sổ','hồng','đỏ','riêng','sẵn','hẻm','xe','hơi','ô','tô','thổ','cư','diện','tích','ngang','dài','rộng','tầng','lầu','trệt','phòng','ngủ','kinh','doanh','vị','trí','trung','tâm','gần','ngay','cho','thuê','biệt','thự','vườn','siêu','cực','chỉ','tỷ','triệu','hướng','mới','xây','nội','thất','dòng','đầu','tư','lớn','nở','hậu','góc','hai','view','sân','thượng','công','chứng','liền','kề','phố','đường','nhựa','bê','tông','cấp','4','đối','diện','bệnh','viện','trường','học','chợ','sầm','uất','an','ninh','yên','tĩnh','thoáng','mát','hiếm','có','một','không','và','với','của','tại','ở','sát','bên','cạnh','mua','ngợp','lỗ','thương','lượng','bớt','lộc','full','dân','sinh','sống','hiện','hữu','quy','hoạch','pháp','lý','rõ','ràng','vuông','vức','tái','định','phân','dự','án','trục','chính','chung','đô','thị','biển','sông','hồ','suối','núi','đồi','cảng','nghỉ','dưỡng','homestay','resort','trang','trại','kho','xưởng','văn','phòng','thành','tân','phường','xã'];
 /** 3.38.9 Mô tả chuẩn SEO từ kết quả phân tích: câu mở đầu chứa từ khóa (nhu cầu + loại + khu vực + giá),
  *  bảng thông tin chính, vị trí, rồi phần mô tả gốc đã làm sạch (bỏ SĐT, lời rao trống, dòng lặp). Chỉ dùng dữ kiện có trong tin. */
 static function money_vn($v){$v=(float)$v;if($v>=1e9)return rtrim(rtrim(number_format($v/1e9,2,',','.'),'0'),',').' tỷ';if($v>=1e6)return rtrim(rtrim(number_format($v/1e6,1,',','.'),'0'),',').' triệu';return $v>0?number_format($v,0,',','.').' đ':'';}
 static function num_vn($v){return rtrim(rtrim(number_format((float)$v,2,',','.'),'0'),',');}
 static function seo_description($a){
  $tn=function($id,$tax){$t=$id?get_term((int)$id,$tax):null;return ($t&&!is_wp_error($t))?$t->name:'';};
  $tx=$tn($a['transaction']??0,'nd_transaction')?:'Bán';$rent=stripos(self::norm($tx),'thue')!==false;
  $ty=$tn($a['type']??0,'nd_type');$tyl=$ty?mb_strtolower($ty,'UTF-8'):'nhà đất';
  $ward=$tn($a['ward']??0,'nd_location');$prov=$tn($a['province']??0,'nd_location');
  $wardS=preg_replace('/^(Phường|Xã|Thị trấn|Đặc khu)\s+/u','',$ward);
  if(in_array($prov,['Hồ Chí Minh','Hà Nội','Đà Nẵng','Hải Phòng','Cần Thơ','Huế'],true))$prov='TP. '.$prov;
  $place=trim(($ward?mb_strtolower(mb_substr($ward,0,mb_strlen($ward)-mb_strlen($wardS)),'UTF-8').$wardS:'').($ward&&$prov?', ':'').$prov);
  $area=(float)($a['area']??0);$w=(float)($a['width']??0);$l=(float)($a['length']??0);
  $pt=trim((string)($a['price_text']??''));$price=(float)($a['price']??0);
  $pshow=$rent?($pt!==''&&class_exists('NhaDep_AI_Quick_Intake')?NhaDep_AI_Quick_Intake::normalize_price($pt):''):($price>0?self::money_vn($price):'');
  $raw=(string)($a['public']??'');$low=mb_strtolower($raw,'UTF-8');
  $dir='';if(preg_match('/hướng\s+(đông\s*nam|đông\s*bắc|tây\s*nam|tây\s*bắc|đông|tây|nam|bắc)(?!\p{L})/u',$low,$m))$dir=mb_convert_case(preg_replace('/\s+/u',' ',$m[1]),MB_CASE_TITLE,'UTF-8');
  $street='';if(preg_match('/(?<!\p{L})(?:[Mm]ặt tiền|MẶT TIỀN|MT|mt)[ \t]+(?:(?:đường|Đường)[ \t]+)?(\p{Lu}\p{Ll}*(?:[ \t]+(?:\p{Lu}\p{Ll}*|\d{1,3}(?!\d*\s*(?:m|tr|ty|tỷ)\b))){1,4})/u',$raw,$m))$street=trim($m[1]);
  // 1) Câu mở đầu – từ khóa chính
  $old=trim((string)($a['address_old']??''));
  if(!$ward&&$old!==''){$old=preg_replace('/^Phường\s/u','phường ',$old);$place=$old.' cũ'.($prov?' (nay thuộc '.$prov.')':'');$old='';}
  $lead=$tx.' '.$tyl.($area>0?' '.self::num_vn($area).' m²':'').($street?' mặt tiền '.$street:'').($place?' tại '.$place:'');
  if($old!=='')$lead.=' (khu vực '.$old.' cũ)';
  elseif($ward&&($ol=self::old_area_label($a,$prov))!=='')$lead.=' ('.$ol.')';
  $lead.=$pshow?', giá '.$pshow.'.':'.';
  $out=[self::tidy_title($lead)];
  // 3.39.1 Không nhắc lại thông số/địa chỉ: trang tin đã có ô thông số ngay phía trên.
  // 4) Mô tả chi tiết – giữ ý của người đăng, bỏ lời rao trống/liên hệ/dòng chỉ nhắc lại giá
  $lines=[];$seen=[];
  foreach(preg_split('/\n+/u',$raw) as $ln){
   $ln=preg_replace('/\[liên hệ[^\]]*\]/u','',$ln);
   $ln=preg_replace('/(?<!\p{L})([bB])\s*[.\-*_]\s*([áÁ])\s*([nN])(?!\p{L})/u','$1$2$3',$ln);
   $ln=trim(preg_replace('/^[\s\p{So}\p{Sk}\x{FE0F}•\-–*.:]+/u','',$ln));
   $ln=trim(preg_replace('/[\s\p{So}\x{FE0F}]+$/u','',$ln));
   if(mb_strlen($ln)<6)continue;$n=self::norm($ln);
   if(preg_match('/^(lien he|lh|goi|call|zalo|inbox|ib|lam viec (voi )?chu|xem dat|xem nha|thien chi|mien trung gian|mtg|bao phi|phi moi gioi)/u',$n))continue;
   if(preg_match('/^(gia|gia ban|gia ban nhanh|gia chao|gia thue)\b[^a-z]*[\d.,]+\s*(ty|trieu|tr)\b.{0,25}$/u',$n))continue;
   if(preg_match('/^[\d.,]+\s*(ty|trieu|tr)\b.{0,40}$/u',$n))continue;
   $key=mb_substr($n,0,60);if(isset($seen[$key]))continue;$seen[$key]=1;
   $ln=preg_replace('/[\s,.;:\-–]*(?i:liên hệ|lh|gọi|zalo|call|hotline|inbox|ib)(?:\s+(?i:ngay|em|anh|chị|chính chủ))?[\s.!:]*$/u','',$ln);if(mb_strlen(trim($ln))<6)continue;
   $ln=self::tidy_title($ln);
   if(!preg_match('/[.!?:;)]$/u',$ln))$ln.='.';
   $lines[]=mb_strtoupper(mb_substr($ln,0,1),'UTF-8').mb_substr($ln,1);
  }
  // bỏ dòng đầu nếu chính là tiêu đề rao
  if(count($lines)>1&&isset($a['title'])){$h=mb_substr(self::norm($a['title']),0,30);if($h!==''&&mb_strpos(self::norm(self::tidy_title($lines[0])),$h)===0)array_shift($lines);}
  // bỏ dòng chủ yếu nhắc lại tiêu đề / câu mở đầu
  $ref=array_flip(preg_split('/[^a-z0-9]+/',self::norm(($a['title']??'').' '.$out[0]),-1,PREG_SPLIT_NO_EMPTY));
  $lines=array_values(array_filter($lines,function($ln)use($ref){$w=preg_split('/[^a-z0-9]+/',self::norm($ln),-1,PREG_SPLIT_NO_EMPTY);if(count($w)<4)return true;$hit=0;foreach($w as $x)if(isset($ref[$x]))$hit++;return $hit/count($w)<0.75;}));
  if($lines)$out[]=implode("\n",$lines);
  $out[]=($rent?'Xem ảnh thực tế, vị trí trên bản đồ và liên hệ người cho thuê ngay trên tin này.':'Xem ảnh thực tế, vị trí trên bản đồ, tiện ích xung quanh và giá thị trường khu vực ngay trên tin này.');
  return implode("\n\n",$out);
 }
 /** Tên khu vực trước sáp nhập 7/2025 nhắc trong tin (vd "xã Hòa Long cũ (TP Bà Rịa)", "TP Bà Rịa cũ") – để người tìm theo tên cũ vẫn thấy. */
 static function old_area_label($a,$prov=''){
  $txt=(string)($a['title']??'')."\n".(string)($a['public']??'');$n=self::norm($txt);
  foreach(self::OLD_WARD_SEED as $k=>$v)if(preg_match('/(?<![a-z])'.preg_quote($k,'/').'(?![a-z])/',$n))return 'trước đây là '.preg_replace(['/\s+cũ\s*\(/u','/\)\s*$/u'],[', ',''],$v[2]);
  if(preg_match('/(?<!\p{L})(TP\.?|Tp\.?|tp\.?|[Tt]hành phố|[Tt]hị xã|TX\.?|[Hh]uyện|[Qq]uận)[ \t]+((?:\p{Lu}[\p{Ll}]*|\d{1,2})(?:[ \t]+\p{Lu}[\p{Ll}]*){0,2})/u',$txt,$m)){
   $pre=mb_strtolower(rtrim($m[1],'.'),'UTF-8');$pre=in_array($pre,['tp','thành phố'],true)?'TP':($pre==='tx'?'thị xã':$pre);
   $ws=preg_split('/[ \t]+/u',trim($m[2]));while(count($ws)>1&&in_array(mb_strtolower(end($ws),'UTF-8'),array_merge(self::COMMON_WORDS,['cần','bán','cho','thuê','mua','chính','chủ','gấp','nhà','đất']),true))array_pop($ws);
   $nm=implode(' ',$ws);$nn=self::norm($nm);
   if(in_array($nn,['hcm','ho chi minh','ha noi','da nang','hai phong','can tho','hue'],true)||($prov!==''&&strpos(self::norm($prov),$nn)!==false))return '';
   if($pre==='quận'&&preg_match('/^\d/',$nm))$pre='Quận';
   return 'trước đây thuộc '.$pre.' '.$nm;
  }
  return '';
 }
 static function sentence_case($t){
  $w=preg_split('/(\s+)/u',$t,-1,PREG_SPLIT_DELIM_CAPTURE);$words=array_values(array_filter($w,function($x){return preg_match('/^\p{L}{2,}/u',$x);}));
  if(count($words)<4)return $t;$cap=count(array_filter($words,function($x){return preg_match('/^\p{Lu}\p{Ll}/u',$x);}));
  if($cap/count($words)<0.6)return $t;
  $prev='';$start=true;
  foreach($w as $i=>$x){if($i%2){continue;}
   if($x==='')continue;
   $core=preg_replace('/[^\p{L}\d]+$/u','',$x);$low=mb_strtolower($core,'UTF-8');
   $pair=$prev!==''?$prev.' '.$core:'';$place=$pair!==''&&(in_array(self::norm($pair),self::OLD_NAMES,true)||isset(self::OLD_WARD_SEED[self::norm($pair)])||self::is_known_place($pair));
   $nx=$w[$i+2]??'';$nxc=preg_replace('/[^\p{L}\d]+$/u','',$nx);
   $name=in_array($low,['văn','hồ','trung','an','hai','chính','yên','thành','mới','tân','sơn'],true)&&preg_match('/^\p{Lu}\p{Ll}*$/u',$nxc)&&!in_array(mb_strtolower($nxc,'UTF-8'),self::COMMON_WORDS,true)&&!preg_match('/[.,;:!?)]$/u',$x);
   if(!$start&&!$place&&!$name&&preg_match('/^\p{Lu}\p{Ll}*$/u',$core)&&in_array($low,self::COMMON_WORDS,true))$w[$i]=$low.mb_substr($x,mb_strlen($core));
   $prev=preg_match('/^\p{Lu}/u',$w[$i])&&$core===preg_replace('/[^\p{L}\d]+$/u','',$w[$i])?$core:'';
   $start=(bool)preg_match('/[.!?:]$/u',$x)||preg_match('/^[–—\-|]$/u',$x)&&false;
  }
  return implode('',$w);
 }
 static function tidy_title($t){
  $t=trim(preg_replace('/\s+/u',' ',$t));if($t==='')return $t;
  $t=preg_replace(['/([!?.,])\1+/u','/\s+([!?.,:;])/u','/^[\s\-–—*•.,:;!]+/u','/[\s\-–—*•,:;]+$/u'],['$1','$1','',''],$t);
  $t=preg_replace('/([\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}])\x{FE0F}?(?:\1\x{FE0F}?)+/u','$1',$t);          // 🔥🔥🔥🔥 → 🔥
  // 3.38.8 Chữ viết né lọc "B.án", "B-ÁN", "chủB.án" → "bán"; chữ dính "chủBán" → "chủ Bán".
  $t=preg_replace_callback('/(\p{Ll})?([bB])\s*[.\-*_]\s*([áÁ])\s*([nN])(?!\p{L})/u',function($m){$w=($m[2]==='B'&&!$m[1])?'Bán':'bán';return $m[1]!==''?$m[1].' '.$w:$w;},$t);
  $t=preg_replace('/(?<=[\p{Ll}])(?=\p{Lu}\p{Ll})/u',' ',$t);
  $t=self::fix_caps($t);
  $t=self::sentence_case($t);
  $t=self::recap_tokens($t); // 3.38.4: "bệnh viện bà rịa" → "Bà Rịa"
  $t=preg_replace('/(?<=\S )Trung Tâm(?= \p{Lu})/u','trung tâm',$t); // 3.38.5 sửa lỗi lượt trước
  $t=preg_replace('/(?<![\p{L}])(?:TP|Tp|tp)\s*\.?\s*(?:HCM|Hcm|hcm)(?![\p{L}])/u','TP.HCM',$t);
  $t=preg_replace_callback('/(?<![\p{L}])(cmt8|brvt|tđc|tdc|kđt|kdt|kdc|kcn|ubnd|thcs|thpt|shr|qsdđ)(?![\p{L}])/iu',function($m){return mb_strtoupper($m[1],'UTF-8');},$t);
  $t=preg_replace_callback('/(?<![\p{L}\d.,])(\d{1,3})\s*(?:ty|tỷ|tỉ)\s*(\d{1,3})(?![\d\p{L}])/iu',function($m){return $m[1].' tỷ '.$m[2];},$t);
  $t=preg_replace('/(?<![\p{L}])(?:Tp|tp)(?=[ .]\s*\p{Lu})\.?/u','TP',$t);
  return mb_strtoupper(mb_substr($t,0,1),'UTF-8').mb_substr($t,1);
 }
 static function tidy_body($c){
  $c=str_replace(["\r\n","\r"],"\n",$c);
  $c=preg_replace(['/<br\s*\/?>/i'],["\n"],$c);
  $c=preg_replace('/([!?])\1{1,}/u','$1',$c);
  $c=preg_replace('/([\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}])\x{FE0F}?(?:\1\x{FE0F}?){2,}/u','$1$1',$c);
  $c=self::pretty($c);
  $c=implode("\n",array_map([__CLASS__,'fix_caps'],explode("\n",$c)));
  $c=preg_replace("/\n{3,}/u","\n\n",$c);
  return trim($c);
 }
 /** Lưu địa chỉ cũ từ form; học "xã cũ → phường mới" khi tin có phường. */
 static function on_save($id,$post){
  if(wp_is_post_revision($id)||(defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE))return;
  if(isset($_POST['nd_address_old'])&&current_user_can('edit_post',$id)){$v=mb_substr(sanitize_text_field(wp_unslash($_POST['nd_address_old'])),0,200);
   if($v===''){delete_post_meta($id,'_nd_address_old');}else{update_post_meta($id,'_nd_address_old',$v);if(preg_match('/(?:xã|x\.|phường|p\.|thị trấn|tt\.?)\s*([^,]+)/iu',$v,$m))update_post_meta($id,'_nd_old_ward_key',self::norm($m[1]));}}
  $key=(string)get_post_meta($id,'_nd_old_ward_key',true);if($key===''||$post->post_status!=='publish')return;
  $ward=0;$t=get_the_terms($id,'nd_location');if($t&&!is_wp_error($t))foreach($t as $x)if((int)$x->parent)$ward=(int)$x->term_id;
  if($ward&&(int)get_post_meta($id,'_nd_old_ward_learned',true)!==$ward){self::learn_ward($key,$ward);update_post_meta($id,'_nd_old_ward_learned',$ward);}
 }
 static function analyze($raw){
  $raw=(string)$raw;$text=self::clean_text($raw);$n=self::norm($text);
  $r=['raw'=>$raw,'missing'=>[]];
  // Liên hệ & nguồn
  $phones=NhaDep_AI_Quick_Intake::phones($text);
  $r['phones']=array_keys($phones);$r['src_phone']=$r['phones'][0]??'';
  $r['src_name']=self::contact_name($text);
  $urls=self::urls($text);$r['src_url']='';
  foreach($urls as $u){if(!preg_match('~^https?://(?:maps\.app\.goo\.gl|goo\.gl/maps|(?:www\.)?google\.[a-z.]+/maps|maps\.google\.|maps\.apple\.com|(?:www\.)?openstreetmap\.org)~i',$u)){$r['src_url']=$u;break;}}
  // Nội dung công khai: bỏ link nguồn, thay SĐT.
  $public=$text;foreach($urls as $u)$public=str_replace($u,'',$public);
  $public=NhaDep_AI_Quick_Intake::strip_phones($public);
  $public=preg_replace('/#[\p{L}\p{N}_]+/u','',$public);
  // Tờ/thửa chỉ lưu nội bộ: xóa khỏi nội dung công khai.
  $public=preg_replace('/\(?\s*(?:thửa đất|thửa|tờ bản đồ|tờ bđ|tờ|tbđ)\s*(?:số)?\s*[:.]?\s*\d{1,5}(?:\s*(?:[,;&]|và)\s*\d{1,5})*\s*\)?/iu','',$public);
  $public=preg_replace('/(?<![\p{L}])T\s*\d{1,4}\s*[-\/ ]?\s*Th\s*\d{1,5}(?!\d)/u','',$public);
  // Nhãn còn trơ sau khi bỏ link / tờ thửa.
  $public=preg_replace(['/(?i:vị trí|định vị|tọa độ|toạ độ|link|nguồn|map|maps|google maps)\s*:?\s*(?=[.,;]|\n|$)/u','/(?i:sổ)\s*:\s*(?=[.,;]|\n|$)/u'],'',$public);
  $public=self::pretty($public);
  $public=preg_replace(['/[ \t]+([.,;])/u','/([.,;])(?:\s*[.,;])+/u','/[ \t]{2,}/u'],['$1','$1',' '],$public);
  $public=trim(preg_replace('/^[ \t.,;:\-–]+/mu','',$public));
  $public=trim(preg_replace("/[ \t]+\n/u","\n",$public));
  $public=implode("\n",array_map([__CLASS__,'fix_caps'],explode("\n",$public)));
  $r['public']=$public;
  // Nhu cầu: "bán" (kể cả viết né lọc "B.ÁN", "b á n") hoặc giá tính bằng tỷ không kèm /tháng → Bán,
  // kể cả khi bài nhắc hiện trạng "đang cho thuê 25tr/tháng". Dòng tiêu đề (dòng đầu) được ưu tiên.
  $low=mb_strtolower(preg_replace('/(?<!\p{L})b\s*[.\-*_]?\s*[áÁ]\s*[nN](?!\p{L})/u','bán',$text),'UTF-8');
  $first=self::first_sentence($low);
  $rent_re='/(?<![a-z])(cho thue|can cho thue|thue nguyen can|\/ ?thang|\/th(?![a-z])|tr\/thang|trieu\/thang|\/ ?nam)(?![a-z])/u';
  $sale_word='/(?<!\p{L})(bán|sang nhượng|chuyển nhượng)(?!\p{L})/u';
  $f_rent=preg_match($rent_re,self::norm($first));$f_sale=preg_match($sale_word,$first);
  if($f_sale&&!$f_rent)$rent=false;
  elseif($f_rent&&!$f_sale)$rent=true;
  else{
   $ty=preg_match('/\d\s*(tỷ|ty)(?!\p{L})(?!\s*\/\s*(tháng|thang|năm|nam))/u',$low);
   $rent=preg_match($rent_re,$n)&&!preg_match($sale_word,$low)&&!$ty;
  }
  $r['transaction']=self::term_id($rent?'cho-thue':'ban','nd_transaction');
  if(preg_match('/(?<![a-z])(can mua|tim mua)(?![a-z])/u',$n))$r['transaction']=self::term_id('can-mua','nd_transaction')?:$r['transaction'];
  // Loại
  $type_text=preg_replace('/(?i:thích hợp|thich hop|phù hợp|phu hop|lý tưởng|ly tuong|có thể|co the|tiện|tien|dễ|de)\s+(?i:làm|lam|xây|xay|kinh doanh|đầu tư|dau tu|mở|mo|ở|o)\b[^.\n]*/u','',$text);
  if(!$rent)$type_text=preg_replace('/[^.\n!]*(?i:đang cho thuê|đang thuê|hiện cho thuê|cho thuê được|khách thuê|dòng tiền)[^.\n!]*/u','',$type_text);
  $type_alias=[
   'nha-rieng'=>['nhà','nhà hẻm','nhà hẻm xe hơi','nhà phố','nhà riêng','nhà kiệt','nhà ngõ','nhà cấp 4','nhà 1 trệt','nhà trệt','nhà lầu','liền kề','nhà liền kề','căn liền kề'],
   'nha-mat-pho'=>['nhà mặt tiền','nhà mặt phố','mặt phố','nhà mt','mặt tiền kinh doanh','liền kề mặt tiền'],
   'can-ho-chung-cu'=>['căn hộ','chung cư','apartment','căn hộ dịch vụ','penthouse','officetel','condotel'],
   'biet-thu'=>['biệt thự','villa','nhà vườn'],
   'dat-nen'=>['đất','lô','lô đất','đất nền','nền','đất dự án','đất mặt tiền','bán đất','đất mặt tiền kinh doanh','lô đất mặt tiền kinh doanh'],
   'dat-tho-cu'=>['đất thổ cư','thổ cư','full thổ cư','đất ở','đất odt','đất ont','ont','odt'],
   'dat-nong-nghiep'=>['đất nông nghiệp','đất vườn','đất lúa','đất rẫy','đất cln','đất rsx','đất trồng cây'],
   'mat-bang-kinh-doanh'=>['mặt bằng','mặt bằng kinh doanh','kiot','ki ốt','sang quán','sang mặt bằng'],
   'nha-pho-thuong-mai-shophouse'=>['shophouse','nhà phố thương mại'],
   'van-phong'=>['văn phòng','office'],
   'kho-xuong'=>['kho','xưởng','kho xưởng','nhà xưởng'],
   'phong-tro'=>['phòng trọ','nhà trọ','phòng cho thuê','dãy trọ'],
   'trang-trai'=>['trang trại','farm'],
   'bat-dong-san-nghi-duong'=>['nghỉ dưỡng','homestay','resort'],
  ];
  // Loại theo dòng tiêu đề trước (người đăng thường ghi rõ ở đó), không có mới xét cả bài.
  $tline=self::first_sentence($type_text);
  $r['type']=($tline!==''?self::term_by_aliases($tline,'nd_type',$type_alias):0)?:self::term_by_aliases($type_text,'nd_type',$type_alias);
  // Khu vực (mới) + địa chỉ cũ trước sáp nhập
  [$r['province'],$r['ward']]=self::location($text);
  // Tin ghi rõ "xã/phường X" mà X không phải phường hiện tại → đó là tên cũ; không đoán phường mới từ tên khác trong bài.
  if($r['ward']&&preg_match_all('/(?<![a-z0-9])(?:xa|x\.|phuong|p\.|thi tran|tt)\s*([a-z]+(?: [a-z]+){0,2})/u',$n,$pm)){
   $ws=trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm(get_term($r['ward'],'nd_location')->name)));$own=false;$other=false;
   foreach($pm[1] as $cand){if(strpos($cand,$ws)===0)$own=true;else{$ct=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'search'=>explode(' ',$cand)[0],'number'=>40]);$known=false;if(!is_wp_error($ct))foreach($ct as $x)if((int)$x->parent&&strpos($cand,trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($x->name))))===0)$known=true;if(!$known)$other=true;}}
   if(!$own&&$other)$r['ward']=0;
  }
  [$r['address_old'],$r['old_key']]=self::old_address($text,$r['ward']);
  $r['ward_learned']=false;
  if(!$r['ward']&&$r['old_key']!==''&&($w=self::learned_ward($r['old_key'],$r['province']))){$r['ward']=$w;$r['province']=(int)get_term($w,'nd_location')->parent;$r['ward_learned']=true;}
  // Tên cũ đã biết + tỉnh ghi rõ khớp ("Hòa Long, Bà Rịa") thắng phường mới chỉ khớp tên trơn ("Bà Rịa")
  if($r['ward']&&($pexp=self::province_in($text))){$wt=get_term($r['ward'],'nd_location');$wsh=$wt&&!is_wp_error($wt)?trim(preg_replace('/^(phuong|xa|thi tran|dac khu)\s+/u','',self::norm($wt->name))):'';
   if($wsh!==''&&!preg_match('/(?<![a-z0-9])(?:phuong|p\.|xa|x\.|tt|thi tran|dac khu)\s*'.preg_quote($wsh,'/').'(?![a-z0-9])/u',$n)){$pt=null;
    foreach(self::OLD_WARD_SEED as $k=>$sd)if(self::has_word($n,$k)&&($pt=self::province_term($sd[0]))&&(int)$pt->term_id===$pexp){$w=self::bare_old_ward($k,$pexp);if($w){$r['ward']=$w;$r['province']=$pexp;$r['ward_learned']=true;}break;}}}
  if(!$r['ward']&&($w=self::bare_old_ward($text,$r['province']))){$r['ward']=$w;$r['province']=(int)get_term($w,'nd_location')->parent;$r['ward_learned']=true;}
  $r['address']=self::street($text);
  // Tờ / thửa và tọa độ
  [$r['so_to'],$r['so_thua']]=self::parcel($text);
  $r['lat']=null;$r['lng']=null;$r['geo_source']='';
  $c=self::coords($text);if($c){[$r['lat'],$r['lng']]=$c;$r['geo_source']='Tọa độ trong bài';}
  if(!$c)foreach($urls as $u){$c=self::resolve_map_link($u);if($c){[$r['lat'],$r['lng']]=$c;$r['geo_source']='Link bản đồ';break;}}
  // Số liệu
  $r['area']=NhaDep_AI_Quick_Intake::guess_area($text);
  $dim='/(?<!\d)(?<!\d[.,])(\d{1,3}(?:[.,]\d{1,2})?)\s*m?\s*[x×*]\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*m?(?![\d²2\p{L}])(?:\s*[=:]\s*(\d{1,6}(?:[.,]\d{1,2})?)\s*(?:m2|m²|m)?(?![\d\p{L}]))?/u';
  if(preg_match($dim,$text,$dm)){$w=self::num($dm[1]);$l=self::num($dm[2]);
   if(!empty($dm[3])&&!$r['area'])$r['area']=self::num($dm[3]);
   if(!$r['area'])$r['area']=round($w*$l,2);
  }
  if(preg_match('/(?:ngang|ng)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)\s*m?\b.{0,20}?(?:dài|dai|d)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)/iu',$text,$m)||preg_match($dim,$text,$m)){$r['width']=self::num($m[1]);$r['length']=self::num($m[2]);if(!$r['area'])$r['area']=round($r['width']*$r['length'],2);}
  if(preg_match('/(?:mặt tiền|mat tien|mt|ngang)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)\s*m(?![²2\p{L}])/iu',$text,$m))$r['frontage']=self::num($m[1]);
  if(preg_match('/(?:đường|duong|hẻm|hem|ngõ|ngo|kiệt|kiet|lộ giới|lo gioi)\s*(?:rộng|rong|nhựa|bê tông|xe hơi|ô tô|oto)?\s*(\d+(?:[.,]\d+)?)\s*m(?![²2\p{L}])/iu',$text,$m))$r['road_width']=self::num($m[1]);
  if(empty($r['road_width'])&&preg_match('/(?:hiện hữu|hien huu|đường rộng|duong rong|lộ rộng|lo rong)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)\s*m(?![²2\p{L}])/iu',$text,$m))$r['road_width']=self::num($m[1]);
  $r['bedrooms']=NhaDep_AI_Quick_Intake::guess_beds($text);$r['bathrooms']=NhaDep_AI_Quick_Intake::guess_baths($text);
  if(preg_match('/(sổ hồng riêng|sổ đỏ riêng|sổ hồng hoàn công|sổ đã hoàn công|sổ hồng|sổ đỏ|sổ riêng|shr|sổ sẵn|sổ chung|sổ phân lô|công chứng vi bằng|giấy tay|vi bằng|hđmb|hợp đồng mua bán|đang chờ sổ|chờ sổ|sổ hồng chung|sổ ủy quyền)/iu',$text,$m))$r['legal']=mb_convert_case(mb_strtolower($m[1],'UTF-8')==='shr'?'sổ hồng riêng':$m[1],MB_CASE_LOWER,'UTF-8');
  $is_land=false;if($r['type']){$tt=get_term($r['type'],'nd_type');$is_land=$tt&&!is_wp_error($tt)&&strpos($tt->slug,'dat')===0;}
  $L=self::land($n,(float)$r['area']);$r+=$L;
  [$r['floors'],$r['house_state']]=self::building($n,$is_land);
  if($is_land&&!$L['residential_area']&&!$L['agri_land']&&$L['land_note']==='')$r['missing'][]='Thổ cư (bao nhiêu m²?)';
  if($r['address_old']!==''&&!$r['ward'])$r['missing'][]='Phường/xã mới (tin ghi địa chỉ cũ: '.$r['address_old'].')';
  $r['price_text']=NhaDep_AI_Quick_Intake::guess_price_text($text);$r['price']=0;$r['per_m2']=false;
  if($r['price_text']!==''){$p=NhaDep_AI_Core::entered_price(NhaDep_AI_Quick_Intake::normalize_price($r['price_text']),(float)$r['area']);if(!empty($p['valid'])){$r['price']=(float)$p['total'];$r['per_m2']=!empty($p['per_m2']);}}
  // Tiêu đề: dòng có ý nghĩa đầu tiên, sạch emoji/hashtag, sửa chữ IN HOA.
  $title='';foreach(preg_split('/\n/u',$public) as $line){$line=trim(preg_replace('/^[\-\*•·.:\s]+/u','',$line));$line=preg_replace('/^(?i:bán gấp|ban gap|cần bán gấp|can ban gap|chính chủ|chinh chu)\s+(?:trong\s+\d+\s+\p{L}+\s*)?,?\s*/u','Bán gấp ',$line,1);if(mb_strlen(preg_replace('/[^\p{L}]/u','',$line))>=8){$title=$line;break;}}
  $title=self::tidy_title(NhaDep_AI_Quick_Intake::auto_title($title?:$public)); // 3.38.8 chuẩn hóa đầy đủ như khi lưu tin
  $title=trim(preg_replace('/\[liên hệ[^\]]*\]/u','',$title));
  $title=preg_replace('/\s*\((?i:anh|chị|chú|cô|em|mr|ms|a\.|c\.)[^)]*\)\s*$/u','',$title);
  $title=preg_replace('/[\s,.;:\-–]*(?i:lh|liên hệ|lien he|gọi|zalo|đt|sđt|sdt|call|hotline)\b.*$/u','',$title);
  $title=trim($title," \t.,;:-–");
  if(mb_strlen($title)<8){$tx=get_term($r['transaction'],'nd_transaction');$ty=get_term($r['type'],'nd_type');$title=trim(($tx&&!is_wp_error($tx)?$tx->name:'Bán').' '.($ty&&!is_wp_error($ty)?mb_strtolower($ty->name,'UTF-8'):'nhà đất'));}
  $r['title']=mb_substr($title,0,180);
  // Thiếu gì
  foreach(['type'=>'Loại nhà đất','province'=>'Tỉnh/thành','price'=>'Giá','area'=>'Diện tích','src_phone'=>'SĐT người đăng'] as $k=>$label)if(empty($r[$k]))$r['missing'][]=$label;
  $r['doubts']=self::doubts($r,$text);
  $r['seo_desc']=self::seo_description($r);
  return $r;
 }
}
NDVN_Intake_Analyzer::boot();
