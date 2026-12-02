<?php
/** NHADEP AI 2.4.0: deterministic Vietnamese search normalization (no AI API). */
if (!defined('ABSPATH')) exit;
function nd24_lower($s) {
 return strtolower(strtr($s,['Á'=>'á','À'=>'à','Ả'=>'ả','Ã'=>'ã','Ạ'=>'ạ','Â'=>'â','Ấ'=>'ấ','Ầ'=>'ầ','Ẩ'=>'ẩ','Ẫ'=>'ẫ','Ậ'=>'ậ','Ă'=>'ă','Ắ'=>'ắ','Ằ'=>'ằ','Ẳ'=>'ẳ','Ẵ'=>'ẵ','Ặ'=>'ặ','É'=>'é','È'=>'è','Ẻ'=>'ẻ','Ẽ'=>'ẽ','Ẹ'=>'ẹ','Ê'=>'ê','Ế'=>'ế','Ề'=>'ề','Ể'=>'ể','Ễ'=>'ễ','Ệ'=>'ệ','Í'=>'í','Ì'=>'ì','Ỉ'=>'ỉ','Ĩ'=>'ĩ','Ị'=>'ị','Ó'=>'ó','Ò'=>'ò','Ỏ'=>'ỏ','Õ'=>'õ','Ọ'=>'ọ','Ô'=>'ô','Ố'=>'ố','Ồ'=>'ồ','Ổ'=>'ổ','Ỗ'=>'ỗ','Ộ'=>'ộ','Ơ'=>'ơ','Ớ'=>'ớ','Ờ'=>'ờ','Ở'=>'ở','Ỡ'=>'ỡ','Ợ'=>'ợ','Ú'=>'ú','Ù'=>'ù','Ủ'=>'ủ','Ũ'=>'ũ','Ụ'=>'ụ','Ư'=>'ư','Ứ'=>'ứ','Ừ'=>'ừ','Ử'=>'ử','Ữ'=>'ữ','Ự'=>'ự','Ý'=>'ý','Ỳ'=>'ỳ','Ỷ'=>'ỷ','Ỹ'=>'ỹ','Ỵ'=>'ỵ','Đ'=>'đ']));
}
function nd24_price_vnd($input) {
 if (!is_scalar($input)) return null;
 $t=nd24_lower(trim((string)$input));
 $t=preg_replace('/\s+/u',' ',$t);
 $t=str_replace(['đồng','vnđ','vnd','₫'],'',$t);
 $t=trim($t);
 if ($t==='' || strlen($t)>180) return null;
 // The colloquial '1 tỷ 5' means 1.5 billion; '1 tỷ 500 triệu' means the same.
 if (preg_match('/^(\d+)\s*(?:tỷ|tỉ|ty)\s*(\d{1,3})$/u',$t,$m)) {
  $fraction=(float)$m[2]/pow(10,strlen($m[2]));
  return (float)$m[1]*1e9+$fraction*1e9;
 }
 if (preg_match('/^(\d+(?:[,.]\d+)?)\s*(?:tỷ|tỉ|ty)\s*(\d+(?:[,.]\d+)?)\s*(?:triệu|trieu|tr)$/u',$t,$m)) {
  return (float)str_replace(',','.',$m[1])*1e9+(float)str_replace(',','.',$m[2])*1e6;
 }
 if (preg_match('/^(\d+(?:[,.]\d+)?)\s*(tỷ|tỉ|ty|triệu|trieu|tr|nghìn|ngàn|ngan|k)$/u',$t,$m)) {
  $n=(float)str_replace(',','.',$m[1]);
  $unit=$m[2];$factor=in_array($unit,['tỷ','tỉ','ty'],true)?1e9:(in_array($unit,['triệu','trieu','tr'],true)?1e6:1e3);
  return $n*$factor;
 }
 // Fully grouped VND figures, or plain digits. Legacy short numeric fields (1.5) mean billions.
 if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/',$t)) return (float)str_replace([',','.'],'',$t);
 if (preg_match('/^\d+$/',$t)) { $n=(float)$t; return $n>=1000000?$n:$n*1e9; }
 if (preg_match('/^\d+[,.]\d+$/',$t)) return (float)str_replace(',','.',$t)*1e9;
 return null;
}
/** Fold Vietnamese text to lowercase ASCII ("Dưới 2 Tỷ" → "duoi 2 ty"). */
function nd24_fold($s){
 $s=nd24_lower((string)$s);
 $s=function_exists('remove_accents')?remove_accents($s):$s;
 return strtolower(str_replace(['đ','Đ'],'d',$s));
}
/** Location names (folded, prefix stripped) → term ids. Cached; refreshed when terms change. */
function nd24_location_index(){
 static $idx=null;if($idx!==null)return $idx;
 $ver=(string)wp_cache_get_last_changed('terms');$key='nd24_locidx2_'.md5($ver);
 $idx=get_transient($key);if(is_array($idx))return $idx;
 $idx=[];$terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'number'=>8000]);
 if(!is_wp_error($terms))foreach($terms as $t){
  $full=trim(preg_replace('/\s+/',' ',nd24_fold($t->name)));
  $short=trim(preg_replace('/^(?:phuong|xa|thi tran|dac khu|quan|huyen|thi xa|thanh pho|tp\.?|tinh)\s+/','',$full));
  foreach(array_unique([$full,$short]) as $n){
   // Bare names must be specific enough ("tam long" yes, "long"/"1" no).
   if($n===$short&&$n!==$full&&(substr_count($n,' ')<1||preg_match('/^\d+$/',$n)))continue;
   if(strlen($n)<4)continue;
   // Common words that happen to be place names only count with a prefix ("phuong trung tam").
   if($n===$short&&$n!==$full&&in_array($n,['trung tam','an ninh','thong nhat','hoa binh','doc lap','tan tien','quyet thang','chien thang','thanh cong','hung thinh','phu loi'],true))continue;
   $idx[$n][]=(int)$t->term_id;
  }
 }
 set_transient($key,$idx,DAY_IN_SECONDS);
 return $idx;
}
function nd24_intent($raw) {
 $orig=trim((string)$raw);
 if (strlen($orig)>500) $orig=iconv_substr($orig,0,250,'UTF-8');
 // Parse on folded text so "duoi 2 ty" and "dưới 2 tỷ" behave the same.
 $text=' '.preg_replace('/\s+/',' ',nd24_fold($orig)).' ';
 $text=str_replace(['m²','m2 ',' met vuong',' mét vuông'],[' m2',' m2 ',' m2',' m2'],$text);
 $out=['keyword'=>'','min'=>null,'max'=>null,'beds'=>null,'baths'=>null,'area_min'=>null,'area_max'=>null,'transaction'=>'','type'=>'','types'=>[],'location'=>'','location_ids'=>[],'location_name'=>'','usage'=>'','understood'=>[]];
 $rest=$text;
 $cut=function($m)use(&$rest){$rest=substr_replace($rest,' ',$m[0][1],strlen($m[0][0]));};
 $num='\d+(?:[.,]\d+)?';
 $unit='(?:ty|ti|trieu|tr|nghin|ngan|k|t)(?![a-z])';
 $money='(?:\d{1,3}(?:[.,]\d{3}){2,}|'.$num.'\s*'.$unit.'(?:\s*\d{1,3}(?!\s*(?:pn|wc|phong|m2|m\b)))?)';
 $toVnd=function($s){$s=trim($s);$s=preg_replace('/\bt$/','ty',$s);$s=preg_replace(['/\bti\b/','/\bnghin\b/'],['ty','k'],$s);$s=preg_replace('/(\d)ti\b/','$1ty',$s);$s=preg_replace('/(\d)(ty|ti|trieu|tr|nghin|ngan|k)/','$1 $2',$s);return nd24_price_vnd($s);};
 // Area: "tren 100m2", "duoi 80 m2", "100m2" (±20%), "dt 100".
 if(preg_match('/(tren|tu|hon|it nhat|duoi|khong qua|toi da)?\s*(?:dien tich|dt)?\s*(\d+(?:[.,]\d+)?)\s*(?:m2|m\b)/',$rest,$m,PREG_OFFSET_CAPTURE)){
  $a=(float)str_replace(',','.',$m[2][0]);$w=$m[1][0];
  if($a>0&&$a<=100000){if(in_array($w,['duoi','khong qua','toi da'],true))$out['area_max']=$a;elseif($w!=='')$out['area_min']=$a;else{$out['area_min']=floor($a*0.8);$out['area_max']=ceil($a*1.2);}$cut($m);}
 }
 // Range: "1-2 ty", "tu 1 den 2 ty", "1 ty den 1 ty 5", "1 toi 2 ty".
 if(preg_match('/(?:gia\s*)?(?:tu\s*)?('.$num.')\s*('.$unit.')?(?:\s*\d{1,3})?\s*(?:-|den|toi|~)\s*('.$money.')/',$rest,$m,PREG_OFFSET_CAPTURE)){
  $hi=$toVnd($m[3][0]);$lo_s=trim(substr($m[0][0],0,strpos($m[0][0],$m[3][0])));$lo_s=preg_replace('/^(?:gia\s*)?(?:tu\s*)?|\s*(?:-|den|toi|~)\s*$/','',$lo_s);
  if(!preg_match('/'.$unit.'/',$lo_s)&&preg_match('/('.$unit.')/',$m[3][0],$u))$lo_s.=' '.$u[1];
  $lo=$toVnd($lo_s);
  if($lo!==null&&$hi!==null&&$hi>=$lo&&$hi<=1e15){$out['min']=$lo;$out['max']=$hi;$cut($m);}
 }
 if($out['min']===null&&$out['max']===null){
  foreach(['min'=>'/(?:gia\s*)?(?:tu|tren|hon|toi thieu|it nhat|>=?)\s*('.$money.')/','max'=>'/(?:gia\s*)?(?:den|toi da|duoi|khong qua|khong vuot qua|re hon|<=?)\s*('.$money.')/'] as $which=>$pattern){
   if(preg_match($pattern,$rest,$m,PREG_OFFSET_CAPTURE)){$v=$toVnd($m[1][0]);if($v!==null&&$v>=0&&$v<=1e15){$out[$which]=$v;$cut($m);}}
  }
 }
 if($out['min']===null&&$out['max']===null&&preg_match('/(?:gia\s*)?(?:khoang|tam|chung|quanh|xap xi|~)?\s*('.$money.')(?:\s*\/?\s*(?:moi\s+)?thang)?/',$rest,$m,PREG_OFFSET_CAPTURE)){
  $v=$toVnd($m[1][0]);if($v!==null&&$v>0&&$v<=1e15){$out['min']=floor($v*0.8);$out['max']=ceil($v*1.2);$cut($m);}
 }
 $rest=preg_replace('/\b(?:moi\s+thang|hang\s+thang|\/\s*thang)\b/',' ',$rest);
 foreach(['beds'=>'/(?:it nhat\s*)?(\d{1,2})\s*(?:phong ngu|pn|ngu)\b/','baths'=>'/(?:it nhat\s*)?(\d{1,2})\s*(?:phong tam|wc|toilet|ve sinh)\b/'] as $which=>$pattern){
  if(preg_match($pattern,$rest,$m,PREG_OFFSET_CAPTURE)&&(int)$m[1][0]>=1&&(int)$m[1][0]<=30){$out[$which]=(int)$m[1][0];$cut($m);}
 }
 if(preg_match('/\b(?:can thue)\b/',$rest)){$out['transaction']='can-thue';$rest=preg_replace('/\bcan thue\b/',' ',$rest,1);}
 elseif(preg_match('/\b(?:cho thue|thue)\b/',$rest)){$out['transaction']='cho-thue';$rest=preg_replace('/\b(?:cho thue|thue)\b/',' ',$rest,1);}
 elseif(preg_match('/\b(?:can mua|mua|ban)\b/',$rest)){$out['transaction']='ban';$rest=preg_replace('/\b(?:can mua|mua|ban)\b/',' ',$rest,1);}
 // Hard types filter by category. Soft types also match the listing text,
 // because owners often file "nhà mặt tiền" as "Nhà riêng".
 $types=['dat tho cu'=>['dat-tho-cu'],'dat nen'=>['dat-nen'],'dat nong nghiep'=>['dat-nong-nghiep'],'dat vuon'=>['dat-nong-nghiep'],'dat ruong'=>['dat-nong-nghiep'],'nha rieng'=>['nha-rieng'],'phong tro'=>['phong-tro'],'nha tro'=>['phong-tro'],'dat'=>['dat-nen','dat-tho-cu','dat-nong-nghiep']];
 $soft=['nha mat pho'=>['mat tien|mat pho','Nhà mặt tiền','nha-mat-pho'],'nha mat tien'=>['mat tien|mat pho','Nhà mặt tiền','nha-mat-pho'],'mat tien'=>['mat tien|mat pho','Nhà mặt tiền','nha-mat-pho'],'mat pho'=>['mat tien|mat pho','Nhà mặt tiền','nha-mat-pho'],
  'can ho chung cu'=>['can ho|chung cu','Căn hộ chung cư','can-ho-chung-cu'],'can ho'=>['can ho|chung cu','Căn hộ chung cư','can-ho-chung-cu'],'chung cu'=>['can ho|chung cu','Căn hộ chung cư','can-ho-chung-cu'],'biet thu'=>['biet thu','Biệt thự','biet-thu'],'shophouse'=>['shophouse|nha pho thuong mai','Shophouse','nha-pho-thuong-mai-shophouse'],
  'kho xuong'=>['kho|xuong','Kho xưởng','kho-xuong'],'nha xuong'=>['kho|xuong','Kho xưởng','kho-xuong'],'van phong'=>['van phong','Văn phòng','van-phong'],'trang trai'=>['trang trai','Trang trại','trang-trai'],'nghi duong'=>['nghi duong|homestay|nha vuon','Nghỉ dưỡng','bat-dong-san-nghi-duong'],'homestay'=>['nghi duong|homestay','Nghỉ dưỡng','bat-dong-san-nghi-duong'],'nha vuon'=>['nha vuon|nghi duong','Nhà vườn','bat-dong-san-nghi-duong']];
 $out['soft_type']='';$out['soft_label']='';$out['soft_slug']='';
 foreach($soft as $needle=>$cfg){if(preg_match('/\b'.preg_quote($needle,'/').'\b/',$rest)){$out['soft_type']=$cfg[0];$out['soft_label']=$cfg[1];$out['soft_slug']=$cfg[2]??'';$rest=preg_replace('/\b'.preg_quote($needle,'/').'\b/',' ',$rest,1);break;}}
 if($out['soft_type']==='')foreach($types as $needle=>$slugs){if(preg_match('/\b'.preg_quote($needle,'/').'\b/',$rest)){$ok=array_values(array_filter($slugs,function($sl){return (bool)term_exists($sl,'nd_type');}));if($ok){$out['types']=$ok;$out['type']=$ok[0];$rest=preg_replace('/\b'.preg_quote($needle,'/').'\b/',' ',$rest,1);}break;}}
 if(preg_match('/\b(?:mat bang|kinh doanh)\b/',$rest)){$out['usage']='commercial';$rest=preg_replace('/\b(?:mat bang|kinh doanh)\b/',' ',$rest);}
 // Location phrase (longest name first), e.g. "tam long", "phuong tam long", "ba ria".
 $idx=function_exists('get_terms')?nd24_location_index():[];
 if($idx){$names=array_keys($idx);usort($names,function($a,$b){return strlen($b)-strlen($a);});
  foreach($names as $n){if(preg_match('/(?:\b(?:phuong|xa|p\.?|x\.?|tp\.?|thanh pho|quan|huyen|tinh)\s+)?\b'.preg_quote($n,'/').'\b/',$rest,$m,PREG_OFFSET_CAPTURE)){
   $out['location_ids']=$idx[$n];$t=get_term($idx[$n][0],'nd_location');$out['location_name']=$t&&!is_wp_error($t)?$t->name:$n;$out['location']=$n;$cut($m);break;}}
 }
 // Filler words carry no meaning for matching. ("cho"/"tam" are kept: chợ, Tam Long.)
 $rest=preg_replace('/\b(?:tim|kiem|can tim|can|muon|toi|minh|mot|co|gia|khoang|o|tai|voi|la|va|cac|nhung|nha dat|bds|bat dong san|re|gap|nhanh|ty|ti|trieu|tr|dong|vnd)\b/',' ',$rest);
 $rest=preg_replace('/\s+/',' ',trim($rest," \t\n\r\0\x0B,;.-"));
 $kw=$rest;
 if($out['soft_type']!=='')$kw=trim($kw.' "'.$out['soft_type'].'"');
 if($out['location']!=='')$kw=trim($kw.' "'.$out['location'].'"');
 $out['keyword']=$kw;
 // Human-readable summary of what was understood.
 $u=[];
 if($out['transaction']){$t=get_term_by('slug',$out['transaction'],'nd_transaction');$u[]=$t?$t->name:$out['transaction'];}
 if($out['types']){$names=[];foreach($out['types'] as $sl){$t=get_term_by('slug',$sl,'nd_type');if($t)$names[]=$t->name;}$u[]=count($out['types'])>1?'Đất (mọi loại)':implode(', ',$names);}
 if($out['soft_label'])$u[]=$out['soft_label'];
 if($out['usage']==='commercial')$u[]='Mặt bằng kinh doanh';
 if($out['location_name'])$u[]='Khu vực '.$out['location_name'];
 $fm=function($v){return function_exists('nd_money_format')?nd_money_format($v):number_format($v);};
 if($out['min']!==null&&$out['max']!==null)$u[]='Giá '.$fm($out['min']).' – '.$fm($out['max']);
 elseif($out['max']!==null)$u[]='Giá dưới '.$fm($out['max']);
 elseif($out['min']!==null)$u[]='Giá từ '.$fm($out['min']);
 if($out['area_min']!==null&&$out['area_max']!==null)$u[]=(int)$out['area_min'].'–'.(int)$out['area_max'].' m²';elseif($out['area_min']!==null)$u[]='Từ '.(int)$out['area_min'].' m²';elseif($out['area_max']!==null)$u[]='Dưới '.(int)$out['area_max'].' m²';
 if($out['beds'])$u[]=$out['beds'].'+ phòng ngủ';
 if($out['baths'])$u[]=$out['baths'].'+ WC';
 if($rest!=='')$u[]='Từ khóa “'.$rest.'”';
 $out['understood']=$u;$out['rest']=$rest;
 return $out;
}
