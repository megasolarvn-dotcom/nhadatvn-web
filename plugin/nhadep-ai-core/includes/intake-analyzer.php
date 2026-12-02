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
 static function clean_text($t){
  $t=preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{2190}-\x{21FF}\x{25A0}-\x{25FF}]/u','',(string)$t);
  $t=preg_replace('/[ \t]+/u',' ',$t);
  $t=preg_replace("/\n{3,}/u","\n\n",$t);
  return trim($t);
 }
 /** "BÁN GẤP NHÀ MẶT TIỀN" → "Bán gấp nhà mặt tiền". */
 static function fix_caps($s){
  $letters=preg_replace('/[^\p{L}]/u','',$s);if(mb_strlen($letters)<8)return $s;
  $upper=preg_replace('/[^\p{Lu}]/u','',$letters);
  if(mb_strlen($upper)/mb_strlen($letters)<0.7){
   // Một đoạn IN HOA (≥3 từ liền nhau) trong câu thường: chỉ hạ đoạn đó.
   $changed=preg_replace_callback('/(?<![\p{L}])(?:[\p{Lu}\d][\p{Lu}\d\/().,x×²\-]*(?:\s+|$)){3,}/u',function($m){return self::recap_places(mb_strtolower($m[0],'UTF-8'),false);},$s);
   if($changed===$s)return $s;
   return mb_strtoupper(mb_substr($changed,0,1),'UTF-8').mb_substr($changed,1);
  }
  $s=mb_strtolower($s,'UTF-8');
  // Giữ nguyên viết tắt phổ biến.
  $s=preg_replace_callback('/\b(tp|hcm|tphcm|brvt|mt|dt|pn|wc|shr|sđ|sh|kdc|kcn|qsdđ)\b/u',function($m){return mb_strtoupper($m[1],'UTF-8');},$s);
  $s=self::recap_places($s);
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
 static function recap_places($s,$streets=true){
  $up=function($m){return $m[1].mb_convert_case($m[2],MB_CASE_TITLE,'UTF-8');};
  $pre=$streets?'p\.|phường|xã|x\.|quận|q\.|tp\.?|thành phố|tỉnh|huyện|thị xã|đường|kdc':'p\.|phường|xã|x\.|quận|q\.|tp\.?|thành phố|tỉnh|huyện|thị xã';
  $s=preg_replace_callback('/(\b(?:'.$pre.')\s*)((?:[\p{L}\d]+\s?){1,3})(?=[,.\-–;:()\n]|$)/u',$up,$s);
  // Cụm ngăn bởi dấu phẩy/chấm là tên tỉnh, phường đã biết → viết hoa.
  $s=preg_replace_callback('/(^|[,.;(]\s*)([\p{L}][\p{L}\s]{1,30}?)(?=\s*(?:[,.;)]|$))/u',function($m){return self::is_known_place($m[2])?$m[1].mb_convert_case($m[2],MB_CASE_TITLE,'UTF-8'):$m[0];},$s);
  return preg_replace_callback('/\b(p|q|x)\.(?=\s)/u',function($m){return mb_strtoupper($m[1]).'.';},$s);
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
  $hay=self::norm($t);$pid=0;$best=0;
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
   $prefixed=preg_match('/(?:phuong|p\.|p|xa|x\.|tt|thi tran|dac khu)\s*'.preg_quote($short,'/').'(?![a-z0-9])/u',$hay);
   $multi=substr_count($short,' ')>=1&&self::has_word($hay,$short);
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
  $public=preg_replace(['/[ \t]+([.,;])/u','/([.,;])(?:\s*[.,;])+/u','/[ \t]{2,}/u'],['$1','$1',' '],$public);
  $public=trim(preg_replace('/^[ \t.,;:\-–]+/mu','',$public));
  $public=trim(preg_replace("/[ \t]+\n/u","\n",$public));
  $public=implode("\n",array_map([__CLASS__,'fix_caps'],explode("\n",$public)));
  $r['public']=$public;
  // Nhu cầu: thuê khi có dấu hiệu rõ ràng, còn lại mặc định Bán.
  $rent=preg_match('/(?<![a-z])(cho thue|can cho thue|thue nguyen can|\/ ?thang|\/th(?![a-z])|tr\/thang|trieu\/thang|thue)(?![a-z])/u',$n)&&!preg_match('/(?<![a-z])(can ban|ban gap|ban nha|ban dat|ban lo|ban can)(?![a-z])/u',$n);
  $r['transaction']=self::term_id($rent?'cho-thue':'ban','nd_transaction');
  if(preg_match('/(?<![a-z])(can mua|tim mua)(?![a-z])/u',$n))$r['transaction']=self::term_id('can-mua','nd_transaction')?:$r['transaction'];
  // Loại
  $r['type']=self::term_by_aliases($text,'nd_type',[
   'nha-rieng'=>['nhà','nhà hẻm','nhà hẻm xe hơi','nhà phố','nhà riêng','nhà kiệt','nhà ngõ','nhà cấp 4','nhà 1 trệt','nhà trệt','nhà lầu'],
   'nha-mat-pho'=>['nhà mặt tiền','nhà mặt phố','mặt phố','nhà mt'],
   'can-ho-chung-cu'=>['căn hộ','chung cư','apartment','căn hộ dịch vụ','penthouse','officetel','condotel'],
   'biet-thu'=>['biệt thự','villa','nhà vườn'],
   'dat-nen'=>['đất','lô','lô đất','đất nền','nền','đất dự án'],
   'dat-tho-cu'=>['đất thổ cư','thổ cư','full thổ cư','đất ở','đất odt','đất ont','ont','odt'],
   'dat-nong-nghiep'=>['đất nông nghiệp','đất vườn','đất lúa','đất rẫy','đất cln','đất rsx','đất trồng cây'],
   'mat-bang-kinh-doanh'=>['mặt bằng','mặt bằng kinh doanh','kiot','ki ốt','sang quán','sang mặt bằng'],
   'nha-pho-thuong-mai-shophouse'=>['shophouse','nhà phố thương mại'],
   'van-phong'=>['văn phòng','office'],
   'kho-xuong'=>['kho','xưởng','kho xưởng','nhà xưởng'],
   'phong-tro'=>['phòng trọ','nhà trọ','phòng cho thuê','dãy trọ'],
   'trang-trai'=>['trang trại','farm'],
   'bat-dong-san-nghi-duong'=>['nghỉ dưỡng','homestay','resort'],
  ]);
  // Khu vực
  [$r['province'],$r['ward']]=self::location($text);
  // Tờ / thửa và tọa độ
  [$r['so_to'],$r['so_thua']]=self::parcel($text);
  $r['lat']=null;$r['lng']=null;$r['geo_source']='';
  $c=self::coords($text);if($c){[$r['lat'],$r['lng']]=$c;$r['geo_source']='Tọa độ trong bài';}
  if(!$c)foreach($urls as $u){$c=self::resolve_map_link($u);if($c){[$r['lat'],$r['lng']]=$c;$r['geo_source']='Link bản đồ';break;}}
  // Số liệu
  $r['area']=NhaDep_AI_Quick_Intake::guess_area($text);
  if(preg_match('/(?:ngang|ng)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)\s*m?\b.{0,20}?(?:dài|dai|d)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)/iu',$text,$m)||preg_match('/(?<![\d.,])(\d{1,3}(?:[.,]\d{1,2})?)\s*[x×]\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*m?(?![\d²2])/u',$text,$m)){$r['width']=self::num($m[1]);$r['length']=self::num($m[2]);if(!$r['area'])$r['area']=round($r['width']*$r['length'],2);}
  if(preg_match('/(?:mặt tiền|mat tien|mt|ngang)\s*[:\-]?\s*(\d+(?:[.,]\d+)?)\s*m(?![²2\p{L}])/iu',$text,$m))$r['frontage']=self::num($m[1]);
  if(preg_match('/(?:đường|duong|hẻm|hem|ngõ|ngo|kiệt|kiet|lộ giới|lo gioi)\s*(?:rộng|rong|nhựa|bê tông|xe hơi|ô tô|oto)?\s*(\d+(?:[.,]\d+)?)\s*m(?![²2\p{L}])/iu',$text,$m))$r['road_width']=self::num($m[1]);
  $r['bedrooms']=NhaDep_AI_Quick_Intake::guess_beds($text);$r['bathrooms']=NhaDep_AI_Quick_Intake::guess_baths($text);
  if(preg_match('/(sổ hồng riêng|sổ hồng|sổ đỏ|sổ riêng|shr|sổ sẵn|sổ chung|giấy tay|vi bằng|hđmb|hợp đồng mua bán|đang chờ sổ|sổ hồng hoàn công|sổ đã hoàn công)/iu',$text,$m))$r['legal']=mb_convert_case(mb_strtolower($m[1],'UTF-8')==='shr'?'sổ hồng riêng':$m[1],MB_CASE_LOWER,'UTF-8');
  $r['price_text']=NhaDep_AI_Quick_Intake::guess_price_text($text);$r['price']=0;$r['per_m2']=false;
  if($r['price_text']!==''){$p=NhaDep_AI_Core::entered_price(NhaDep_AI_Quick_Intake::normalize_price($r['price_text']),(float)$r['area']);if(!empty($p['valid'])){$r['price']=(float)$p['total'];$r['per_m2']=!empty($p['per_m2']);}}
  // Tiêu đề: dòng có ý nghĩa đầu tiên, sạch emoji/hashtag, sửa chữ IN HOA.
  $title='';foreach(preg_split('/\n/u',$public) as $line){$line=trim(preg_replace('/^[\-\*•·.:\s]+/u','',$line));if(mb_strlen(preg_replace('/[^\p{L}]/u','',$line))>=8){$title=$line;break;}}
  $title=self::fix_caps(NhaDep_AI_Quick_Intake::auto_title($title?:$public));
  $title=trim(preg_replace('/\[liên hệ[^\]]*\]/u','',$title));
  $title=preg_replace('/\s*\((?i:anh|chị|chú|cô|em|mr|ms|a\.|c\.)[^)]*\)\s*$/u','',$title);
  $title=preg_replace('/[\s,.;:\-–]*(?i:lh|liên hệ|lien he|gọi|zalo|đt|sđt|sdt|call|hotline)\b.*$/u','',$title);
  $title=trim($title," \t.,;:-–");
  if(mb_strlen($title)<8){$tx=get_term($r['transaction'],'nd_transaction');$ty=get_term($r['type'],'nd_type');$title=trim(($tx&&!is_wp_error($tx)?$tx->name:'Bán').' '.($ty&&!is_wp_error($ty)?mb_strtolower($ty->name,'UTF-8'):'nhà đất'));}
  $r['title']=mb_substr($title,0,180);
  // Thiếu gì
  foreach(['type'=>'Loại nhà đất','province'=>'Tỉnh/thành','price'=>'Giá','area'=>'Diện tích','src_phone'=>'SĐT người đăng'] as $k=>$label)if(empty($r[$k]))$r['missing'][]=$label;
  return $r;
 }
}
