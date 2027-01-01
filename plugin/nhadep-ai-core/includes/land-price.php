<?php
/**
 * NHADATVN – Tra cứu bảng giá đất nhà nước (Core 3.50.0).
 * Dữ liệu CHỈ lấy từ văn bản chính thức do HĐND/UBND tỉnh ban hành (kèm số văn bản, trang công báo).
 * Dòng nào kiểm tra tự động thấy bất thường sẽ ẩn (ok=0) cho tới khi quản trị đối chiếu văn bản gốc và bấm "Hiện".
 * Trang công khai: /bang-gia-dat/ → /bang-gia-dat/{tinh}/ → /bang-gia-dat/{tinh}/{phuong}/ → /bang-gia-dat/{tinh}/{phuong}/{duong}/
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Land_Price {
 const VER='1.1.0';
 const OPT_SETS='ndvn_lp_sets';   // bộ dữ liệu: key => meta
 const OPT_OK='ndvn_lp_ok';       // dòng đã được quản trị đối chiếu: "ds|ward|stt" => 1 (hiện) | 0 (ẩn)
 const PAGE='bang-gia-dat';
 private static $route=null;

 static function table(){global $wpdb;return $wpdb->prefix.'nd_land_price';}
 static function boot(){
  add_action('init',[__CLASS__,'rewrite'],9);
  add_action('init',[__CLASS__,'maybe_install'],40);
  add_filter('query_vars',function($v){$v[]='nd_lp';return $v;});
  add_shortcode('nd_land_price',[__CLASS__,'shortcode']);
  add_action('template_redirect',[__CLASS__,'guard'],5);
  add_filter('document_title_parts',[__CLASS__,'title'],40);
  add_filter('get_canonical_url',[__CLASS__,'canonical'],20,2);
  add_action('wp_head',[__CLASS__,'head'],3);
  add_filter('ndvn_seo_description',function($d){$r=self::route();return !empty($r['ok'])?self::desc($r):$d;});
  add_filter('ndvn_seo_og_url',function($u){$r=self::route();return !empty($r['ok'])?self::url($r['prov'],$r['ward'],$r['street']):$u;});
  add_filter('redirect_canonical',function($to){return (get_query_var('nd_lp')!==''||is_page(self::PAGE))?false:$to;});
  add_filter('wp_robots',[__CLASS__,'robots'],30);
  add_action('init',[__CLASS__,'sitemap'],25);
  add_action('ndvn_property_loan',[__CLASS__,'property_box'],5);
  add_filter('ndvn_ops_tabs',function($t){$t['land_price']='Bảng giá đất';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['land_price']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['land_price']='request_quote';return $s;});
  add_action('ndvn_ops_tab_land_price',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_lp_review',[__CLASS__,'act_review']);
  add_action('admin_post_ndvn_lp_csv',[__CLASS__,'act_csv']);
  add_action('admin_post_ndvn_lp_status',[__CLASS__,'act_status']);
 }

 /* ---------- Cài đặt, nạp dữ liệu ---------- */
 static function rewrite(){add_rewrite_rule('^'.self::PAGE.'/(.+?)/?$','index.php?pagename='.self::PAGE.'&nd_lp=$matches[1]','top');}
 static function maybe_install(){
  if(get_option('ndvn_lp_ver')===self::VER&&self::bundled_fresh())return;
  if(get_transient('ndvn_lp_installing'))return;
  set_transient('ndvn_lp_installing',1,120);
  self::install_table();
  foreach(glob(dirname(__DIR__).'/data/land-price/*.json.gz')?:[] as $f)self::import_bundle($f);
  if(!get_page_by_path(self::PAGE))wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>self::PAGE,'post_title'=>'Bảng giá đất nhà nước','post_content'=>'[nd_land_price]','comment_status'=>'closed']);
  if(get_option('ndvn_lp_ver')!==self::VER)flush_rewrite_rules(false);
  update_option('ndvn_lp_ver',self::VER,false);
  delete_transient('ndvn_lp_installing');
 }
 private static function bundled_fresh(){
  $sets=get_option(self::OPT_SETS,[]);
  foreach(glob(dirname(__DIR__).'/data/land-price/*.json.gz')?:[] as $f){$k=basename($f,'.json.gz');if(empty($sets[$k])||($sets[$k]['hash']??'')!==md5_file($f))return false;}
  return true;
 }
 static function install_table(){
  global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';
  $c=$wpdb->get_charset_collate();$t=self::table();
  dbDelta("CREATE TABLE $t (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  ds varchar(60) NOT NULL,
  prov varchar(60) NOT NULL,
  ward varchar(120) NOT NULL,
  ward_slug varchar(140) NOT NULL,
  stt int(11) NOT NULL DEFAULT 0,
  sub smallint(5) unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL,
  name_key varchar(255) NOT NULL,
  slug varchar(190) NOT NULL DEFAULT '',
  seg_from varchar(255) NOT NULL DEFAULT '',
  seg_to varchar(255) NOT NULL DEFAULT '',
  grp varchar(255) NOT NULL DEFAULT '',
  p_o int(10) unsigned NOT NULL DEFAULT 0,
  p_tm int(10) unsigned NOT NULL DEFAULT 0,
  p_sx int(10) unsigned NOT NULL DEFAULT 0,
  head tinyint(1) NOT NULL DEFAULT 0,
  ok tinyint(1) NOT NULL DEFAULT 0,
  src varchar(40) NOT NULL DEFAULT '',
  page smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY ds (ds),
  KEY loc (prov,ward_slug),
  KEY street (prov,ward_slug,slug)
 ) $c;");
 }
 /** Nạp một bộ dữ liệu đóng gói sẵn (data/land-price/*.json.gz). Không đụng tới dữ liệu khác. */
 static function import_bundle($file){
  $raw=function_exists('gzdecode')?@gzdecode((string)file_get_contents($file)):false;
  $d=$raw?json_decode($raw,true):null;if(!is_array($d)||empty($d['meta']['key'])||empty($d['rows']))return 0;
  $key=sanitize_key($d['meta']['key']);$sets=get_option(self::OPT_SETS,[]);$hash=md5_file($file);
  if(!empty($sets[$key])&&($sets[$key]['hash']??'')===$hash)return 0;
  $rows=[];$ix=array_flip($d['cols']);
  foreach($d['rows'] as $r){$rows[]=['ward'=>$r[$ix['ward']],'stt'=>(int)$r[$ix['stt']],'sub'=>isset($ix['sub'])?(int)$r[$ix['sub']]:0,'name'=>$r[$ix['name']],'from'=>$r[$ix['from']],'to'=>$r[$ix['to']],'o'=>(int)$r[$ix['o']],'tm'=>(int)$r[$ix['tm']],'sx'=>(int)$r[$ix['sx']],'grp'=>$r[$ix['grp']],'head'=>(int)$r[$ix['head']],'ok'=>(int)$r[$ix['ok']],'src'=>(string)$r[$ix['src']],'page'=>(int)$r[$ix['page']]];}
  $meta=$d['meta'];$meta['hash']=$hash;$meta['status']=$sets[$key]['status']??'public';$meta['bundled']=1;
  return self::store($key,$meta,$rows);
 }
 /** Ghi (thay thế) toàn bộ dòng của một bộ dữ liệu; giữ lại các quyết định hiện/ẩn đã đối chiếu. */
 static function store($key,$meta,$rows){
  global $wpdb;$t=self::table();$prov=sanitize_title($meta['prov']??'');if(!$prov)return 0;
  $wpdb->delete($t,['ds'=>$key]);$okmap=get_option(self::OPT_OK,[]);$n=0;$buf=[];
  $flush=function()use(&$buf,$wpdb,$t){if(!$buf)return;$wpdb->query("INSERT INTO $t (ds,prov,ward,ward_slug,stt,sub,name,name_key,slug,seg_from,seg_to,grp,p_o,p_tm,p_sx,head,ok,src,page) VALUES ".implode(',',$buf));$buf=[];};
  $wsc=[];$taken=[];foreach($wpdb->get_results($wpdb->prepare("SELECT DISTINCT ward,ward_slug FROM $t WHERE prov=%s",$prov)) as $e)$taken[$e->ward_slug]=$e->ward;
  $slugf=function($wn)use(&$taken){$b=self::ward_slug($wn);$s=$b;$i=2;while(isset($taken[$s])&&$taken[$s]!==$wn)$s=$b.'-'.$i++;$taken[$s]=$wn;return $s;};
  foreach($rows as $r){
   $wn=(string)$r['ward'];$ws=$wsc[$wn]??($wsc[$wn]=$slugf($wn));$name=trim(preg_replace('/\s+/u',' ',(string)$r['name']));if($name===''||$ws==='')continue;
   $sub=(int)($r['sub']??0);$ok=(int)!empty($r['ok']);$ck=self::okkey($key,$ws,(int)$r['stt'],$sub);if(isset($okmap[$ck]))$ok=(int)$okmap[$ck];
   if(empty($r['o'])&&empty($r['tm'])&&empty($r['sx']))$ok=0;
   $buf[]=$wpdb->prepare('(%s,%s,%s,%s,%d,%d,%s,%s,%s,%s,%s,%s,%d,%d,%d,%d,%d,%s,%d)',$key,$prov,mb_substr($wn,0,120),$ws,(int)$r['stt'],$sub,mb_substr($name,0,255),mb_substr(self::fold($name),0,255),self::street_slug($name),mb_substr((string)$r['from'],0,255),mb_substr((string)$r['to'],0,255),mb_substr((string)$r['grp'],0,255),max(0,(int)$r['o']),max(0,(int)$r['tm']),max(0,(int)$r['sx']),(int)!empty($r['head']),$ok,mb_substr((string)($r['src']??''),0,40),(int)($r['page']??0));
   $n++;if(count($buf)>=250)$flush();
  }
  $flush();
  $sets=get_option(self::OPT_SETS,[]);$meta['rows']=$n;$meta['imported']=time();$meta['prov']=$prov;$sets[$key]=$meta;
  update_option(self::OPT_SETS,$sets,false);self::bump();
  return $n;
 }
 static function okkey($ds,$ws,$stt,$sub=0){return $ds.'|'.$ws.'|'.(int)$stt.($sub?'.'.(int)$sub:'');}
 static function bump(){update_option('ndvn_lp_gen',(int)get_option('ndvn_lp_gen',0)+1,false);}
 private static function ck($k){return 'ndvn_lp_'.md5($k.'|'.(int)get_option('ndvn_lp_gen',0));}

 /* ---------- Tiện ích ---------- */
 static function fold($s){$s=remove_accents(str_replace(['Đ','đ'],['D','d'],(string)$s));$s=strtolower($s);$s=preg_replace('/[^a-z0-9\/]+/',' ',$s);return trim(preg_replace('/\s+/',' ',$s));}
 static function ward_slug($w){return sanitize_title(self::fold($w));}
 /** Slug phường đã lưu (phân biệt tên chỉ khác dấu, VD Xã Thạnh An / Xã Thanh An). */
 static function ward_slug_for($prov,$name){global $wpdb;$t=self::table();$v=$wpdb->get_var($wpdb->prepare("SELECT ward_slug FROM $t WHERE prov=%s AND BINARY ward=BINARY %s LIMIT 1",$prov,$name));return $v?:self::ward_slug($name);}
 static function street_slug($name){
  $n=preg_replace('/^(đường|duong)\s+/iu','',trim($name));
  if($n===''||preg_match('/^\d/u',$n)||mb_strlen($n)<3)$n=$name;
  return substr(sanitize_title(self::fold(str_replace('/','-',$n))),0,190);
 }
 /** Có trang riêng cho tuyến đường? (loại các dòng mô tả chung như "Các tuyến đường còn lại …") */
 static function street_page($r){
  $n=is_array($r)?$r['name']:$r->name;
  return mb_strlen($n)<=70&&!preg_match('/^(các|những|tuyến|đoạn|khu|đường nội bộ|đường giao thông|đường liên thôn|đường quy hoạch còn)/iu',$n);
 }
 static function money($k){ // $k: nghìn đồng/m²
  $k=(float)$k;if($k<=0)return '—';
  if($k>=1000)return str_replace('.',',',rtrim(rtrim(number_format($k/1000,($k>=100000?0:($k>=10000?1:2)),'.',''),'0'),'.')).' tr';
  return number_format($k,0,',','.').' nghìn';
 }
 static function full($k){return number_format((float)$k*1000,0,',','.').' đ/m²';}
 static function sets($public=true){$s=get_option(self::OPT_SETS,[]);if($public)$s=array_filter($s,function($m){return ($m['status']??'public')==='public';});return $s;}
 static function provs(){$o=[];foreach(self::sets() as $k=>$m){$o[$m['prov']]['name']=$m['prov_name'];$o[$m['prov']]['sets'][$k]=$m;}return $o;}
 static function url($prov='',$ward='',$street=''){$p=array_filter([$prov,$ward,$street]);return home_url('/'.self::PAGE.'/'.($p?implode('/',$p).'/':''));}
 private static function ds_in($prov){$k=[];foreach(self::sets() as $key=>$m)if($m['prov']===$prov)$k[]=esc_sql($key);return $k?"'".implode("','",$k)."'":"''";}
 static function wards($prov){
  $c=self::ck('wards'.$prov);$v=get_transient($c);if(is_array($v))return $v;
  global $wpdb;$t=self::table();$in=self::ds_in($prov);
  $v=$wpdb->get_results($wpdb->prepare("SELECT ward,ward_slug,COUNT(*) n,MAX(p_o) mx,MIN(NULLIF(p_o,0)) mn,MIN(ds) ds FROM $t WHERE prov=%s AND ds IN ($in) AND ok=1 AND head=0 GROUP BY ward,ward_slug ORDER BY ward",$prov),ARRAY_A)?:[];
  set_transient($c,$v,DAY_IN_SECONDS);return $v;
 }
 static function rows($prov,$ward_slug,$street=''){
  global $wpdb;$t=self::table();$in=self::ds_in($prov);
  $sql="SELECT * FROM $t WHERE prov=%s AND ward_slug=%s AND ds IN ($in) AND (ok=1 OR head=1)";$a=[$prov,$ward_slug];
  if($street!==''){$sql.=" AND slug=%s AND head=0";$a[]=$street;}
  return $wpdb->get_results($wpdb->prepare($sql." ORDER BY ds,stt,sub",$a))?:[];
 }
 static function search($q,$prov='',$ward=''){
  global $wpdb;$t=self::table();$f=self::fold($q);if(mb_strlen($f)<2)return [];
  $provs=$prov?[$prov]:array_keys(self::provs());if(!$provs)return [];$parts=[];
  foreach($provs as $p)$parts[]="(prov='".esc_sql($p)."' AND ds IN (".self::ds_in($p)."))";
  $where="(".implode(' OR ',$parts).") AND ok=1 AND head=0".($ward?$wpdb->prepare(" AND ward_slug=%s",$ward):'');
  $like='%'.$wpdb->esc_like($f).'%';
  $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $where AND (name_key LIKE %s OR ward_slug LIKE %s) ORDER BY (name_key LIKE %s) DESC, (CONCAT(' ',name_key,' ') LIKE %s) DESC, p_o DESC LIMIT 60",$like,'%'.$wpdb->esc_like(sanitize_title($f)).'%',$wpdb->esc_like($f).'%','% '.$wpdb->esc_like($f).' %'))?:[];
  if($rows||strpos($f,' ')===false)return $rows;
  // Không khớp nguyên cụm → mọi từ đều phải có trong tên đường (VD "duong tinh lo 52" ↔ "tinh lo 52")
  $w=[];foreach(explode(' ',$f) as $tk)if($tk!=='')$w[]=$wpdb->prepare("CONCAT(' ',name_key,' ') LIKE %s",'% '.$wpdb->esc_like($tk).' %');
  return $wpdb->get_results("SELECT * FROM $t WHERE $where AND ".implode(' AND ',$w)." ORDER BY p_o DESC LIMIT 60")?:[];
 }
 /** Hiểu câu gõ tự nhiên: "hẻm 48 tỉnh lộ 52 tam long tphcm" → đường Tỉnh lộ 52, phường Tam Long, nhà trong hẻm 48. */
 static function smart($q,$prov=''){
  $f=' '.self::fold($q).' ';$out=['rows'=>[],'alley'=>null,'ward'=>null,'street_q'=>trim($f)];
  $rows=self::search($q,$prov);if($rows){$out['rows']=$rows;}
  // hẻm / kiệt / ngõ / ngách + số
  if(preg_match('/ (?:hem|kiet|ngo|ngach|hxh|hem xe hoi)\s*(?:so\s*)?([0-9][0-9a-z\/]*)? /',$f,$m)){$out['alley']=isset($m[1])&&$m[1]!==''?$m[1]:'';$f=str_replace($m[0],' ',$f);}
  // phường/xã: lấy tên dài nhất xuất hiện trong câu
  $best=null;$bl=0;foreach(($prov?[$prov]:array_keys(self::provs())) as $pv)foreach(self::wards($pv) as $w){
   $core=preg_replace('/^(phuong|xa|dac khu|thi tran) /','',self::fold($w['ward']));
   if($core!==''&&strpos($f,' '.$core.' ')!==false&&strlen($core)>$bl){$bl=strlen($core);$best=$w+['prov'=>$pv,'core'=>$core];}}
  if($best){$out['ward']=$best;$f=preg_replace('/ (?:phuong|xa|p|dac khu) '.preg_quote($best['core'],'/').' /',' ',$f);$f=str_replace(' '.$best['core'].' ',' ',$f);}
  // bỏ chữ thừa: tp hcm, thành phố, quận/huyện cũ, dấu phẩy…
  $f=' '.preg_replace('/\s+/',' ',$f).' ';
  foreach(['tphcm','tp hcm','hcm','tp ho chi minh','thanh pho ho chi minh','ho chi minh','sai gon','thanh pho','tp','ba ria vung tau','brvt','tp can tho','thanh pho can tho','can tho','vn','viet nam','so nha','nha so','nha toi','nha'] as $n)$f=str_replace(' '.$n.' ',' ',$f);
  $f=' '.preg_replace('/\s+/',' ',$f).' ';
  $f=strtr($f,[' tl '=>' tinh lo ',' ql '=>' quoc lo ',' hl '=>' huong lo ',' dt '=>' duong tinh ']);
  $f=preg_replace('/ (tl|ql|hl)(\d+) /',' $1 $2 ',$f);$f=strtr($f,[' tl '=>' tinh lo ',' ql '=>' quoc lo ',' hl '=>' huong lo ']);
  $f=trim(preg_replace('/\s+/',' ',$f));
  // Bỏ số nhà ở đầu (VD "123 ha long")
  $f2=preg_replace('/^[0-9]+[a-z]?(\/[0-9a-z]+)*\s+(?=\D)/','',$f);
  if($out['rows']&&!$out['alley']&&!$out['ward'])return $out;
  $wslug=$out['ward']['ward_slug']??'';$pv=$out['ward']['prov']??$prov;
  foreach(array_unique([$f,$f2,preg_replace('/^duong /','',$f2)]) as $try){
   if(mb_strlen($try)<2)continue;$r=self::search($try,$pv,$wslug);
   if($r){$out['rows']=$r;$out['street_q']=$try;break;}
  }
  return $out;
 }

 /* ---------- Điều hướng trang ---------- */
 static function route(){
  if(self::$route!==null)return self::$route;
  $r=['ok'=>false];
  if(!is_page(self::PAGE))return self::$route=$r;
  $parts=array_values(array_filter(explode('/',(string)get_query_var('nd_lp'))));
  $parts=array_map('sanitize_title',$parts);$r=['ok'=>true,'level'=>count($parts),'prov'=>$parts[0]??'','ward'=>$parts[1]??'','street'=>$parts[2]??''];
  if($r['level']>3)$r['ok']=false;
  if($r['ok']&&$r['prov']){$pv=self::provs();if(empty($pv[$r['prov']]))$r['ok']=false;else $r['prov_name']=$pv[$r['prov']]['name'];}
  if($r['ok']&&$r['ward']){$w=array_values(array_filter(self::wards($r['prov']),function($x)use($r){return $x['ward_slug']===$r['ward'];}));if(!$w)$r['ok']=false;else{$r['ward_name']=$w[0]['ward'];$r['ward_n']=(int)$w[0]['n'];}}
  if($r['ok']&&$r['street']){$rows=self::rows($r['prov'],$r['ward'],$r['street']);$rows=array_values(array_filter($rows,[__CLASS__,'street_page']));if(!$rows)$r['ok']=false;else{$r['rows']=$rows;$r['street_name']=$rows[0]->name;}}
  return self::$route=$r;
 }
 static function guard(){
  if(!is_page(self::PAGE))return;$r=self::route();
  if(!$r['ok']){global $wp_query;$wp_query->set_404();status_header(404);nocache_headers();}
 }
 static function title($parts){
  $r=self::route();if(empty($r['ok']))return $parts;$y=self::year($r);
  if(!empty($r['street']))$parts['title']='Bảng giá đất '.self::street_label($r['street_name']).', '.$r['ward_name'].', '.$r['prov_name'].' '.$y;
  elseif(!empty($r['ward']))$parts['title']='Bảng giá đất '.$r['ward_name'].', '.$r['prov_name'].' '.$y.' – '.$r['ward_n'].' đoạn đường';
  elseif(!empty($r['prov']))$parts['title']='Bảng giá đất '.$r['prov_name'].' '.$y.' theo phường, xã, tuyến đường';
  else $parts['title']='Tra cứu bảng giá đất nhà nước theo tỉnh, phường, tuyến đường';
  return $parts;
 }
 private static function year($r){foreach(self::sets() as $m)if(empty($r['prov'])||$m['prov']===$r['prov'])return $m['year']??'';return '';}
 static function street_label($n){return preg_match('/^(đường|quốc lộ|tỉnh lộ|hẻm|hương lộ|đại lộ|ql|tl)\b/iu',$n)?$n:'đường '.$n;}
 static function canonical($url,$post){$r=self::route();if(empty($r['ok'])||!$post||$post->post_name!==self::PAGE)return $url;return self::url($r['prov'],$r['ward'],$r['street']);}
 static function robots($robots){$r=self::route();if(!empty($r['ok'])&&isset($_GET['q'])){$robots['noindex']=true;$robots['follow']=true;}return $robots;}
 static function head(){
  $r=self::route();if(empty($r['ok']))return;
  if(!function_exists('ndvn_seo_description'))echo '<meta name="description" content="'.esc_attr(self::desc($r)).'">'."\n";
  $bc=[['Trang chủ',home_url('/')],['Bảng giá đất',self::url()]];
  if(!empty($r['prov']))$bc[]=[$r['prov_name'],self::url($r['prov'])];
  if(!empty($r['ward']))$bc[]=[$r['ward_name'],self::url($r['prov'],$r['ward'])];
  if(!empty($r['street']))$bc[]=[$r['street_name'],self::url($r['prov'],$r['ward'],$r['street'])];
  $items=[];foreach($bc as $i=>$b)$items[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$b[0],'item'=>$b[1]];
  echo '<script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
 }
 static function desc($r){
  $set=self::first_set($r['prov']);
  $doc=$set?($set['doc'].' của '.$set['issuer'].', áp dụng từ '.$set['effective']):'văn bản chính thức của địa phương';
  if(!empty($r['street'])){$rw=$r['rows'][0];$d='Giá đất nhà nước '.self::street_label($r['street_name']).' ('.$r['ward_name'].', '.$r['prov_name'].'): đất ở vị trí 1 '.self::money($rw->p_o).'/m², thương mại dịch vụ '.self::money($rw->p_tm).'/m². Theo '.$doc.'. Có cách tính vị trí 2–4.';}
  elseif(!empty($r['ward']))$d='Bảng giá đất '.$r['ward_name'].', '.$r['prov_name'].': '.$r['ward_n'].' đoạn đường, giá đất ở, thương mại dịch vụ, sản xuất kinh doanh theo '.$doc.'. Tra nhanh theo tên đường.';
  elseif(!empty($r['prov']))$d='Bảng giá đất '.$r['prov_name'].' theo từng phường, xã và tuyến đường, trích từ '.$doc.'. Tra cứu miễn phí, có cách tính vị trí 1–4.';
  else $d='Tra cứu bảng giá đất nhà nước theo tỉnh, phường, xã và từng tuyến đường. Số liệu trích từ văn bản chính thức do HĐND/UBND tỉnh ban hành, kèm số văn bản và trang công báo.';
  return $d;
 }
 private static function cap($t){$t=(string)$t;return mb_strtoupper(mb_substr($t,0,1)).mb_substr($t,1);}
 private static function set_of($ds,$prov=''){$s=self::sets();return $s[$ds]??self::first_set($prov);}
 private static function first_set($prov){foreach(self::sets() as $m)if(!$prov||$m['prov']===$prov)return $m;return null;}

 /* ---------- Sitemap ---------- */
 static function sitemap(){
  if(!class_exists('WP_Sitemaps_Provider')||!function_exists('wp_register_sitemap_provider'))return;
  if(!class_exists('NDVN_Land_Price_Sitemap'))return;
  wp_register_sitemap_provider('banggiadat',new NDVN_Land_Price_Sitemap());
 }
 static function sitemap_urls($page){
  $c=self::ck('sm');$all=get_transient($c);
  if(!is_array($all)){
   $all=[['loc'=>self::url()]];global $wpdb;$t=self::table();
   foreach(self::provs() as $p=>$pv){
    $all[]=['loc'=>self::url($p)];
    foreach(self::wards($p) as $w)$all[]=['loc'=>self::url($p,$w['ward_slug'])];
    $rows=$wpdb->get_results($wpdb->prepare("SELECT DISTINCT ward_slug,slug,name FROM $t WHERE prov=%s AND ds IN (".self::ds_in($p).") AND ok=1 AND head=0",$p));
    $seen=[];foreach($rows as $r){$k=$r->ward_slug.'/'.$r->slug;if(isset($seen[$k])||!self::street_page($r)||$r->slug==='')continue;$seen[$k]=1;$all[]=['loc'=>self::url($p,$r->ward_slug,$r->slug)];}
   }
   set_transient($c,$all,DAY_IN_SECONDS);
  }
  if($page===0)return $all;return array_slice($all,($page-1)*2000,2000);
 }

 /* ---------- Giao diện công khai ---------- */
 static function shortcode(){
  $r=self::route();if(empty($r['ok']))return '<p>Không tìm thấy trang bảng giá đất này. <a href="'.esc_url(self::url()).'">Về trang tra cứu</a>.</p>';
  $o=self::css().'<div class="ndlp">'.self::crumbs($r);
  if(!empty($r['street']))$o.=self::view_street($r);
  elseif(!empty($r['ward']))$o.=self::view_ward($r);
  elseif(!empty($r['prov']))$o.=self::view_prov($r);
  else $o.=self::view_home();
  return $o.self::disclaimer().'</div>'.self::js();
 }
 private static function crumbs($r){
  $b=['<a href="'.esc_url(self::url()).'">Bảng giá đất</a>'];
  if(!empty($r['prov']))$b[]='<a href="'.esc_url(self::url($r['prov'])).'">'.esc_html($r['prov_name']).'</a>';
  if(!empty($r['ward']))$b[]='<a href="'.esc_url(self::url($r['prov'],$r['ward'])).'">'.esc_html($r['ward_name']).'</a>';
  if(!empty($r['street']))$b[]='<span>'.esc_html($r['street_name']).'</span>';
  return count($b)>1?'<nav class="ndlp-crumbs" aria-label="Đường dẫn">'.implode(' › ',$b).'</nav>':'';
 }
 private static function search_form($prov='',$q=''){
  return '<form class="ndlp-search" method="get" action="'.esc_url(self::url($prov)).'" role="search"><input type="search" name="q" value="'.esc_attr($q).'" placeholder="'.esc_attr(($prov&&($ps=self::first_set($prov))&&!empty($ps['example']))?$ps['example']:'VD: Hạ Long · tỉnh lộ 52 tam long · hẻm 48 tỉnh lộ 52').'" aria-label="Tên đường hoặc phường"><button type="submit">Tra cứu</button></form>';
 }
 private static function doc_card($set){
  if(!$set)return '';
  $files='';foreach((array)($set['files']??[]) as $f)$files.='<a href="'.esc_url($f[1]).'" target="_blank" rel="nofollow noopener">'.esc_html($f[0]).'</a>';
  return '<div class="ndlp-doc"><strong>Nguồn: '.esc_html($set['doc']).'</strong><span>'.esc_html($set['issuer']).' ban hành ngày '.esc_html($set['signed']).', áp dụng từ '.esc_html($set['effective']).' – '.esc_html($set['appendix'].' ('.$set['area'].')').'.</span>'.($files?'<div class="ndlp-files">Văn bản gốc: '.$files.'</div>':'').(!empty($set['note'])?'<p class="ndlp-note">'.esc_html($set['note']).'</p>':'').'</div>';
 }
 private static function results($rows,$title,$sm=null){
  $alley=$sm?$sm['alley']:null;$ward=$sm?$sm['ward']:null;$o='';
  if(!$rows){
   if($ward)return '<div class="ndlp-empty">Chưa thấy tên đường này trong bảng giá '.esc_html($ward['ward']).'. Bảng giá chỉ ghi đường chính; nhà trong hẻm lấy giá đường chính mà hẻm thông ra. <a href="'.esc_url(self::url($ward['prov'],$ward['ward_slug'])).'">Xem toàn bộ bảng giá '.esc_html($ward['ward']).' →</a></div>';
   return '<div class="ndlp-empty">Không tìm thấy đoạn đường phù hợp. Thử gõ tên đường chính kèm phường, VD "tỉnh lộ 52 tam long" hoặc "hẻm 48 tỉnh lộ 52".</div>';
  }
  $set=self::first_set($ward?$ward['prov']:$rows[0]->prov);$ru=$set['rules']??[];$vt=$ru['vt']??[1,0.5,0.4,0.32];
  $al=$ru['alley']??[['Hẻm rộng <b>từ 5m</b>: vị trí 2',1,'Hẻm ≥5m'],['Hẻm rộng <b>3m đến dưới 5m</b>: vị trí 3',2,'3–5m'],['Hẻm <b>dưới 3m</b> (còn lại): vị trí 4',3,'<3m']];
  if($alley!==null){
   $li='';foreach($al as $a)$li.='<li>'.wp_kses($a[0],['b'=>[]]).' = '.round(($vt[$a[1]]??0)*100).'% giá mặt tiền</li>';
   $o.='<div class="ndlp-alley"><b>Nhà trong hẻm'.($alley!==''?' '.esc_html($alley):'').'?</b> '.(!empty($ru['alley_note'])?esc_html($ru['alley_note']).' Hẻm không có tên trong bảng':'Bảng giá nhà nước không ghi riêng từng hẻm. Giá đất trong hẻm').' = giá đoạn đường chính mà hẻm thông ra × tỷ lệ theo bề rộng hẻm:<ul>'.$li.'</ul>Chọn đúng <b>đoạn có đầu hẻm</b> bên dưới, bấm vào để tính tiền theo diện tích.'.($ward?' Nếu hẻm là đường có tên riêng hoặc đường đất, xem thêm các dòng "Các tuyến đường…" trong <a href="'.esc_url(self::url($ward['prov'],$ward['ward_slug'])).'">bảng giá '.esc_html($ward['ward']).'</a>.':'').'</div>';
  }
  $o.='<h2>'.esc_html($title).'</h2><div class="ndlp-list">';
  foreach($rows as $x){$link=self::street_page($x)?self::url($x->prov,$x->ward_slug,$x->slug):self::url($x->prov,$x->ward_slug).'#ndlp-'.$x->id;
   $sub='';if($alley!==null){$link=add_query_arg('vt',2,$link);$xs=self::set_of($x->ds,$x->prov);$fl=(int)($xs['vt4'][$x->ward][0]??0);$ps=[];foreach($al as $a)$ps[]=esc_html($a[2]).' '.esc_html(self::money(max($fl,$x->p_o*($vt[$a[1]]??0))));$sub='<em>'.implode(' · ',$ps).'</em>';}
   $o.='<a class="ndlp-item" href="'.esc_url($link).'"><b>'.esc_html($x->name).'</b><small>'.esc_html($x->ward.self::seg($x,' · ')).'</small><span>'.($alley!==null?'Mặt tiền ':'').esc_html(self::money($x->p_o)).'/m²</span>'.$sub.'</a>';}
  return $o.'</div>';
 }
 private static function seg($x,$pre=''){$f=trim($x->seg_from);$t=trim($x->seg_to);$f=preg_replace('/^Trọn Đường/u','Trọn đường',$f);if(!$f&&!$t)return '';if(!$t||preg_match('/^trọn|^đoạn còn lại/iu',$f))return $pre.$f;return $pre.$f.' → '.$t;}
 private static function view_home(){
  $q=isset($_GET['q'])?sanitize_text_field(wp_unslash($_GET['q'])):'';
  $o='<header class="ndlp-hero"><h1>Tra cứu bảng giá đất nhà nước</h1><p>Giá đất do HĐND/UBND tỉnh ban hành, dùng để tính thuế, phí, tiền sử dụng đất, bồi thường. Số liệu trích nguyên văn từ văn bản chính thức, có ghi số văn bản và trang công báo.</p>'.self::search_form('',$q).'</header>';
  if($q!==''){$sm=self::smart($q);$o.=self::results($sm['rows'],'Kết quả cho “'.$q.'”',$sm);}
  $pv=self::provs();
  $o.='<h2>Chọn tỉnh, thành phố</h2><div class="ndlp-provs">';
  foreach($pv as $slug=>$p){$n=0;foreach(self::wards($slug) as $w)$n+=$w['n'];$areas=implode(', ',array_unique(array_map(function($m){return $m['area'];},$p['sets'])));
   $o.='<a class="ndlp-prov" href="'.esc_url(self::url($slug)).'"><b>'.esc_html($p['name']).'</b><small>'.number_format_i18n($n).' đoạn đường · '.esc_html($areas).'</small></a>';}
  $o.='</div><p class="ndlp-soon">Các tỉnh, thành khác đang được cập nhật dần từ văn bản chính thức.</p>';
  $seen=[];foreach(self::sets() as $m){if(empty($m['rules']['text'])||isset($seen[$m['prov']]))continue;$seen[$m['prov']]=1;$o.='<h2>Cách xác định vị trí thửa đất – '.esc_html($m['prov_name']).'</h2><p class="ndlp-rules">'.esc_html($m['rules']['text']).'</p>';}
  return $o;
 }
 private static function view_prov($r){
  $q=isset($_GET['q'])?sanitize_text_field(wp_unslash($_GET['q'])):'';$set=self::first_set($r['prov']);
  $o='<header class="ndlp-hero"><h1>Bảng giá đất '.esc_html($r['prov_name'].' '.self::year($r)).'</h1><p>Chọn phường, xã hoặc gõ tên đường để xem giá đất ở, đất thương mại dịch vụ và đất sản xuất kinh doanh theo từng đoạn đường.</p>'.self::search_form($r['prov'],$q).'</header>';
  if($q!==''){$sm=self::smart($q,$r['prov']);$o.=self::results($sm['rows'],'Kết quả cho “'.$q.'”',$sm);}
  $sets=array_filter(self::sets(),function($m)use($r){return $m['prov']===$r['prov'];});ksort($sets);$by=[];
  foreach(self::wards($r['prov']) as $w)$by[$w['ds']][]=$w;
  foreach($sets as $k=>$m){if(empty($by[$k]))continue;
   $o.='<h2>'.esc_html(self::cap($m['area']??'Phường, xã')).' <small class="ndlp-h2n">'.count($by[$k]).' phường, xã</small></h2>'.self::doc_card($m).'<div class="ndlp-wards">';
   foreach($by[$k] as $w)$o.='<a href="'.esc_url(self::url($r['prov'],$w['ward_slug'])).'"><b>'.esc_html($w['ward']).'</b><small>'.(int)$w['n'].' đoạn · cao nhất '.esc_html(self::money($w['mx'])).'/m²</small></a>';
   $o.='</div>';}
  if($set&&!empty($set['rules']['text']))$o.='<h2>Cách xác định vị trí thửa đất</h2><p class="ndlp-rules">'.esc_html($set['rules']['text']).'</p>';
  return $o;
 }
 private static function price_cells($x){
  $cell=function($v,$c){return '<td data-v="'.(int)$v.'" data-c="'.$c.'" title="'.esc_attr(self::full($v)).'">'.esc_html(self::money($v)).'</td>';};
  return $cell($x->p_o,0).$cell($x->p_tm,1).$cell($x->p_sx,2);
 }
 private static function controls($set,$ward=''){
  $ru=$set['rules']??[];$vt=$ru['vt']??[1,0.5,0.4,0.32];
  $lb=$ru['vt_labels']??['Vị trí 1 – mặt tiền đường','Vị trí 2 – hẻm rộng từ 5m','Vị trí 3 – hẻm 3m đến dưới 5m','Vị trí 4 – các vị trí còn lại'];
  $fl=($ward!==''&&!empty($set['vt4'][$ward]))?array_map('intval',(array)$set['vt4'][$ward]):null;
  $o='<div class="ndlp-ctl" data-vt="'.esc_attr(wp_json_encode($vt)).'"'.($fl?' data-floor="'.esc_attr(wp_json_encode($fl)).'"':'').(!empty($ru['depth'])?' data-depth="'.esc_attr(wp_json_encode(array_map(function($d){return $d[1];},$ru['depth']))).'"':'').'><label>Vị trí thửa đất <select data-ndlp-vt>';
  foreach($lb as $i=>$l)$o.='<option value="'.(int)$i.'">'.esc_html($l).'</option>';
  $o.='</select></label>';
  if(!empty($ru['depth'])){$o.='<label>Chiều sâu thửa đất <select data-ndlp-depth>';foreach($ru['depth'] as $i=>$d)$o.='<option value="'.(int)$i.'">'.esc_html($d[0]).'</option>';$o.='</select></label>';}
  else $o.='<label class="ndlp-chk"><input type="checkbox" data-ndlp-deep> Sâu từ 100m trở lên (giảm 10%)</label>';
  if($fl)$o.='<small class="ndlp-floor">Giá vị trí 4 tại '.esc_html($ward).': đất ở '.esc_html(self::money($fl[0])).'/m², thương mại dịch vụ '.esc_html(self::money($fl[1])).'/m², sản xuất kinh doanh '.esc_html(self::money($fl[2])).'/m². Giá tính ra thấp hơn mức này thì lấy bằng mức này.</small>';
  return $o.'</div>';
 }
 private static function view_ward($r){
  $rows=self::rows($r['prov'],$r['ward']);$set=self::set_of($rows?$rows[0]->ds:'',$r['prov']);
  $o='<header class="ndlp-hero"><h1>Bảng giá đất '.esc_html($r['ward_name']).', '.esc_html($r['prov_name'].' '.self::year($r)).'</h1><p>'.(int)$r['ward_n'].' đoạn đường. Đơn vị: đồng/m² (di chuột hoặc chạm vào ô để xem số đầy đủ). Chọn vị trí thửa đất để web tự tính theo quy định.</p></header>';
  $o.=self::controls($set,$r['ward_name']).'<input class="ndlp-filter" type="search" placeholder="Lọc nhanh theo tên đường trong '.esc_attr($r['ward_name']).'…" data-ndlp-filter>';
  $o.='<div class="ndlp-tablewrap"><table class="ndlp-table ndlp-wt"><thead><tr><th>Tên đường</th><th class="ndlp-segc">Đoạn từ – đến</th><th>Đất ở</th><th>Thương mại, dịch vụ</th><th>Sản xuất, kinh doanh</th></tr></thead><tbody>';
  foreach($rows as $x){
   if($x->head){$o.='<tr class="ndlp-head"><td colspan="5">'.esc_html($x->name).'</td></tr>';continue;}
   $nm=self::street_page($x)?'<a href="'.esc_url(self::url($r['prov'],$r['ward'],$x->slug)).'">'.esc_html($x->name).'</a>':esc_html($x->name);
   $o.='<tr id="ndlp-'.(int)$x->id.'" data-k="'.esc_attr($x->name_key).'"><td>'.$nm.'<small class="ndlp-segm">'.esc_html(self::seg($x)?:'Trọn đường').'</small>'.($x->grp?'<small>'.esc_html($x->grp).'</small>':'').'</td><td class="ndlp-segc">'.esc_html(self::seg($x)?:'Trọn đường').'</td>'.self::price_cells($x).'</tr>';
  }
  $o.='</tbody></table></div>';
  $hidden=self::hidden_count($r['prov'],$r['ward']);
  if($hidden)$o.='<p class="ndlp-note">Có '.(int)$hidden.' dòng trong văn bản đang được đối chiếu lại (số liệu bất thường hoặc văn bản không ghi giá) nên tạm chưa hiển thị.</p>';
  return $o.self::doc_card($set).self::market($r);
 }
 private static function hidden_count($prov,$ward){global $wpdb;$t=self::table();return (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE prov=%s AND ward_slug=%s AND ds IN (".self::ds_in($prov).") AND ok=0 AND head=0",$prov,$ward));}
 private static function view_street($r){
  $rows=$r['rows'];$set=self::set_of($rows[0]->ds,$r['prov']);$lbl=self::street_label($r['street_name']);
  $o='<header class="ndlp-hero"><h1>Bảng giá đất '.esc_html($lbl).', '.esc_html($r['ward_name']).' '.esc_html(self::year($r)).'</h1><p>'.esc_html($r['prov_name']).' · '.count($rows).' đoạn đường trong bảng giá. Giá vị trí 1 áp dụng cho thửa đất mặt tiền đường; chọn vị trí khác để web tự tính.</p></header>';
  $o.=self::controls($set,$r['ward_name']).'<div class="ndlp-tablewrap"><table class="ndlp-table"><thead><tr><th>Đoạn từ – đến</th><th>Đất ở</th><th>Thương mại, dịch vụ</th><th>Sản xuất, kinh doanh</th></tr></thead><tbody>';
  foreach($rows as $x){$f=$set['files'][$x->src]??null;
   $o.='<tr><td>'.esc_html(self::seg($x)?:'Trọn đường').($x->grp?'<small>'.esc_html($x->grp).'</small>':'').'<small class="ndlp-src">'.esc_html(($f?$f[0]:'Văn bản gốc').', trang '.$x->page.' (file PDF), dòng số '.(isset($set['wno'][$x->ward])?(int)$set['wno'][$x->ward].'.'.$x->stt:$x->stt)).'</small></td>'.self::price_cells($x).'</tr>';}
  $o.='</tbody></table></div>';
  $o.='<div class="ndlp-calc" data-ndlp-calc><h2>Tính nhanh tiền đất theo bảng giá</h2><div class="ndlp-calc-row"><label>Đoạn đường<select data-ndlp-seg>';
  foreach($rows as $i=>$x)$o.='<option value="'.(int)$x->p_o.'|'.(int)$x->p_tm.'|'.(int)$x->p_sx.'">'.esc_html(self::seg($x)?:'Trọn đường').'</option>';
  $o.='</select></label><label>Loại đất<select data-ndlp-type><option value="0">Đất ở</option><option value="1">Thương mại, dịch vụ</option><option value="2">Sản xuất, kinh doanh</option></select></label><label>Diện tích (m²)<input type="number" min="1" step="0.1" value="100" data-ndlp-area></label></div><p class="ndlp-calc-out" data-ndlp-out></p><small>Kết quả = diện tích × giá theo vị trí đã chọn ở trên. Chỉ để tham khảo; cơ quan thuế/đăng ký đất đai sẽ xác định vị trí, hệ số và số tiền chính thức.</small></div>';
  $o.=self::doc_card($set).self::market($r).self::street_listings($r);
  $others=array_slice(array_values(array_filter(self::rows($r['prov'],$r['ward']),function($x)use($r){return !$x->head&&$x->slug!==$r['street']&&self::street_page($x);})),0,200);
  if($others){$seen=[];$o.='<h2>Đường khác trong '.esc_html($r['ward_name']).'</h2><div class="ndlp-chips">';foreach($others as $x){if(isset($seen[$x->slug]))continue;$seen[$x->slug]=1;if(count($seen)>40)break;$o.='<a href="'.esc_url(self::url($r['prov'],$r['ward'],$x->slug)).'">'.esc_html($x->name).'</a>';}$o.='</div>';}
  return $o;
 }
 /** So sánh với giá chào bán trên web (trung vị giá đất/m² của tin bán trong cùng phường; cần ≥3 tin, ≥2 người đăng). */
 private static function market($r){
  $term=self::ward_term($r['prov'],$r['ward_name']);if(!$term||!class_exists('NDVN_Valuation'))return '';
  $c=self::ck('mk'.$term->term_id);$m=get_transient($c);
  if(!is_array($m)){
   $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>300,'fields'=>'ids','no_found_rows'=>true,'tax_query'=>[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>$term->term_id]]]);
   $v=[];$au=[];foreach($ids as $id){if(method_exists('NDVN_Market_Insights','select_for_property')){$tx=NDVN_Market_Insights::select_for_property($id);if(($tx[3]??'')!=='sale')continue;}$p=NDVN_Valuation::profile($id);if(($p['build']??'')==='can_ho'||($p['land_ppm']??0)<50000||$p['land_ppm']>3e9)continue;$v[]=$p['land_ppm'];$au[(int)get_post_field('post_author',$id)]=1;}
   sort($v);$n=count($v);$m=['n'=>$n,'a'=>count($au),'med'=>$n?($n%2?$v[intdiv($n,2)]:($v[$n/2-1]+$v[$n/2])/2):0];set_transient($c,$m,6*HOUR_IN_SECONDS);
  }
  $link=get_post_type_archive_link('nd_property');$link=$link?add_query_arg('nd_ward',$term->slug,$link):'';
  if($m['n']<3||$m['a']<2)return $link?'<div class="ndlp-market"><strong>Giá rao bán trên NHADATVN.VN</strong><span>Chưa đủ tin rao bán ở '.esc_html($r['ward_name']).' để so sánh. <a href="'.esc_url($link).'">Xem tin đang rao</a>.</span></div>':'';
  $vals=array_map(function($x){return (int)$x->p_o;},array_filter(self::rows($r['prov'],$r['ward'],(string)($r['street']??'')),function($x){return !$x->head&&$x->p_o;}));
  sort($vals);$k=count($vals);$gov=$k?($k%2?$vals[intdiv($k,2)]:($vals[$k/2-1]+$vals[$k/2])/2)*1000:0;
  $ratio=$gov>0?$m['med']/$gov:0;
  return '<div class="ndlp-market"><strong>So với giá rao bán trên NHADATVN.VN</strong><span>Giá đất rao bán trung vị ở '.esc_html($r['ward_name']).': <b>'.esc_html(self::money($m['med']/1000)).'/m²</b> ('.(int)$m['n'].' tin, '.(int)$m['a'].' người đăng)'.($ratio>0?', khoảng <b>'.esc_html(number_format_i18n($ratio,1)).' lần</b> giá đất ở vị trí 1 trung vị trong bảng giá':'').'. Giá rao là giá chào, không phải giá giao dịch. '.($link?'<a href="'.esc_url($link).'">Xem tin đang rao</a>':'').'</span></div>';
 }
 static function ward_term($prov,$ward_name){
  $p=get_term_by('slug',$prov,'nd_location');if(!$p||is_wp_error($p))return null;
  $t=get_terms(['taxonomy'=>'nd_location','parent'=>$p->term_id,'name'=>$ward_name,'hide_empty'=>false,'number'=>1]);
  return ($t&&!is_wp_error($t))?$t[0]:null;
 }
 private static function street_listings($r){
  $term=self::ward_term($r['prov'],$r['ward_name']);if(!$term)return '';
  $key=self::fold(preg_replace('/^(đường)\s+/iu','',$r['street_name']));if(mb_strlen($key)<3)return '';
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','no_found_rows'=>true,'tax_query'=>[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>$term->term_id]]]);
  $hit=[];foreach($ids as $id){$hay=self::fold(get_the_title($id).' '.get_post_meta($id,'_nd_address',true));if(preg_match('/(^| )'.preg_quote($key,'/').'( |$)/',$hay))$hit[]=$id;if(count($hit)>=6)break;}
  if(!$hit)return '';
  $o='<h2>Tin đang rao trên '.esc_html(self::street_label($r['street_name'])).'</h2><div class="ndlp-listings">';
  foreach($hit as $id)$o.='<a href="'.esc_url(get_permalink($id)).'">'.(has_post_thumbnail($id)?get_the_post_thumbnail($id,'medium',['loading'=>'lazy']):'').'<b>'.esc_html(get_the_title($id)).'</b>'.(function_exists('nd_price')?'<span>'.esc_html(nd_price($id)).'</span>':'').'</a>';
  return $o.'</div>';
 }
 private static function disclaimer(){return '<p class="ndlp-disc">Lưu ý: bảng giá đất nhà nước dùng để tính thuế, phí, lệ phí, tiền sử dụng đất, bồi thường… không phải giá mua bán thực tế trên thị trường. NHADATVN.VN trích nguyên văn số liệu từ văn bản gốc để tra cứu nhanh; khi làm thủ tục, vui lòng đối chiếu văn bản gốc hoặc hỏi cơ quan thuế, văn phòng đăng ký đất đai. Thấy số liệu sai khác văn bản? <a href="'.esc_url(home_url('/gop-y-bao-loi/')).'">Báo cho chúng tôi</a>.</p>';}
 private static function css(){
  static $done=false;if($done)return '';$done=true;
  return '<style>.nd-page:has(.ndlp){max-width:1180px;width:min(1180px,calc(100% - 28px))}.ndlp{margin:10px 0 50px;color:#183146}.ndlp h2{font-size:clamp(18px,2.2vw,22px);margin:28px 0 12px}.ndlp-crumbs{font-size:14px;color:#657687;margin:6px 0 12px}.ndlp-crumbs a{color:#007f77;font-weight:650}.ndlp-hero{background:linear-gradient(135deg,#0c3b57,#0a7f78);color:#fff;border-radius:18px;padding:24px 22px;margin-bottom:16px}.ndlp-hero h1{margin:0 0 8px;font-size:clamp(23px,3.4vw,34px);line-height:1.2;color:#fff}.ndlp-hero p{margin:0 0 14px;opacity:.93;line-height:1.6}.ndlp-search{display:flex;gap:8px;max-width:720px}.ndlp-search input{flex:1;min-width:0;border:0;border-radius:12px;padding:12px 14px;font-size:16px}.ndlp-search button{border:0;border-radius:12px;padding:0 18px;background:#ff6b3d;color:#fff;font-weight:800;font-size:15px;cursor:pointer}.ndlp-provs,.ndlp-wards{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}.ndlp-prov,.ndlp-wards a,.ndlp-item{display:flex;flex-direction:column;gap:3px;border:1px solid #dfe9ec;border-radius:14px;padding:12px 14px;background:#fff;text-decoration:none;color:#183146}.ndlp-prov:hover,.ndlp-wards a:hover,.ndlp-item:hover{border-color:#0a9b90;box-shadow:0 6px 18px rgba(12,59,87,.08)}.ndlp small{color:#657687;font-size:13px;line-height:1.45}.ndlp-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px}.ndlp-item span{color:#c2410c;font-weight:800}.ndlp-doc,.ndlp-market{border:1px solid #dce9eb;background:#f3f9fa;border-radius:14px;padding:14px 16px;margin:18px 0;display:flex;flex-direction:column;gap:5px;line-height:1.55;font-size:15px}.ndlp-files a{margin-right:12px;color:#007f77;font-weight:650}.ndlp-market{background:#fff8f1;border-color:#fde2c8}.ndlp-market a{color:#007f77;font-weight:700}.ndlp-ctl{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;margin:6px 0 10px}.ndlp-ctl label{display:flex;gap:8px;align-items:center;font-weight:650;font-size:14px}.ndlp-ctl select{max-width:100%}.ndlp .ndlp-floor{flex-basis:100%;font-size:13px}.ndlp-doc .ndlp-note{margin:8px 0 0;font-size:13px;color:#9a3412}.ndlp select,.ndlp input[type=number]{border:1px solid #cfdde2;border-radius:10px;padding:8px 10px;font-size:15px;background:#fff}.ndlp-filter{width:100%;max-width:520px;border:1px solid #cfdde2;border-radius:12px;padding:10px 13px;font-size:15px;margin-bottom:10px}.ndlp-tablewrap{overflow-x:auto;border:1px solid #e1eaee;border-radius:14px;background:#fff}.ndlp-table{width:100%;border-collapse:collapse;font-size:14.5px;min-width:640px}.ndlp-table th{background:#f3f8f9;text-align:left;padding:10px 12px;font-size:13px;color:#4b5d6c;position:sticky;top:0}.ndlp-table td{padding:10px 12px;border-top:1px solid #edf2f4;vertical-align:top;line-height:1.45}.ndlp-table td[data-v]{font-weight:750;white-space:nowrap;color:#0c3b57}.ndlp-table td:nth-child(3)[data-v],.ndlp-table thead+tbody td:first-child+td+td{}.ndlp-table td a{color:#007f77;font-weight:700}.ndlp-table td small{display:block;margin-top:3px}.ndlp-head td{background:#fbfaf3;font-weight:750;color:#6b5b16}.ndlp-src{font-size:12px!important}.ndlp-calc{border:1px solid #dfe9ec;border-radius:14px;padding:6px 16px 14px;margin:18px 0;background:#fff}.ndlp-calc-row{display:flex;flex-wrap:wrap;gap:10px 16px}.ndlp-calc-row label{display:flex;flex-direction:column;gap:5px;font-size:14px;font-weight:650;min-width:180px;flex:1}.ndlp-calc-out{font-size:18px;font-weight:800;color:#c2410c;margin:12px 0 4px}.ndlp-chips{display:flex;flex-wrap:wrap;gap:8px}.ndlp-chips a{border:1px solid #dfe9ec;border-radius:999px;padding:6px 12px;font-size:14px;color:#0c3b57;text-decoration:none;background:#fff}.ndlp-listings{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}.ndlp-listings a{border:1px solid #e1eaee;border-radius:14px;overflow:hidden;text-decoration:none;color:#183146;background:#fff;display:flex;flex-direction:column}.ndlp-listings img{width:100%;height:130px;object-fit:cover}.ndlp-listings b{padding:8px 10px 0;font-size:14px;line-height:1.35}.ndlp-listings span{padding:4px 10px 10px;color:#c2410c;font-weight:800}.ndlp-empty,.ndlp-note,.ndlp-soon{color:#657687;font-size:14.5px}.ndlp-rules{line-height:1.7}.ndlp-disc{margin-top:26px;font-size:13.5px;color:#657687;line-height:1.6;border-top:1px solid #e6edf0;padding-top:14px}.ndlp-disc a{color:#007f77}.ndlp-box{border:1px solid #dce9eb;background:#f3f9fa;border-radius:14px;padding:14px 16px;margin:16px 0;line-height:1.55}.ndlp-box h2{margin:0 0 6px;font-size:18px}.ndlp-box a{color:#007f77;font-weight:700}.ndlp-segm{display:none!important}.ndlp-h2n{font-size:14px;font-weight:500;color:#657687;margin-left:6px}.ndlp-alley{background:#fff8ec;border:1px solid #f3d9a8;border-radius:14px;padding:14px 16px;margin:14px 0;line-height:1.6}.ndlp-alley ul{margin:6px 0 6px 18px;padding:0}.ndlp-alley a{color:#007f77;font-weight:700}.ndlp-item em{grid-column:1/-1;font-style:normal;font-size:13px;color:#8a5a00}@media(max-width:640px){.ndlp-table{min-width:0}.ndlp-wt .ndlp-segc{display:none}.ndlp-wt .ndlp-segm{display:block!important}.ndlp-table th,.ndlp-table td{padding:9px 8px}.ndlp-table th{font-size:12px}.ndlp-hero{padding:18px 15px;border-radius:15px}.ndlp-search button{padding:0 13px}.ndlp-table{font-size:13.5px}.ndlp-ctl label{flex-wrap:wrap}}</style>';
 }
 private static function js(){
  return '<script>(function(){var d=document,root=d.querySelector(".ndlp");if(!root)return;var ctl=root.querySelector(".ndlp-ctl");function J(a,d){try{return ctl&&ctl.getAttribute(a)?JSON.parse(ctl.getAttribute(a)):d;}catch(e){return d;}}var vt=J("data-vt",[1,.5,.4,.32]),dep=J("data-depth",null),fl=J("data-floor",null);
function fm(k){if(!(k>0))return "—";if(k>=1000){var v=k/1000,dg=k>=100000?0:(k>=10000?1:2);return (+v.toFixed(dg)).toString().replace(".",",")+" tr";}return Math.round(k).toLocaleString("vi-VN")+" nghìn";}
function price(b,c){if(!(b>0))return 0;var s=root.querySelector("[data-ndlp-vt]"),f=vt[s?+s.value:0];if(f===0)return fl?fl[c]:0;var v=b*(f||1),ds=root.querySelector("[data-ndlp-depth]"),dp=root.querySelector("[data-ndlp-deep]");if(ds&&dep&&dep[+ds.value])v*=dep[+ds.value][c];else if(dp&&dp.checked)v*=0.9;if(fl&&v<fl[c])v=fl[c];return v;}
function paint(){root.querySelectorAll("td[data-v]").forEach(function(td){var v=price(+td.getAttribute("data-v"),+(td.getAttribute("data-c")||0));td.textContent=fm(v);td.title=Math.round(v*1000).toLocaleString("vi-VN")+" đ/m²";});calc();}
function calc(){var c=root.querySelector("[data-ndlp-calc]");if(!c)return;var seg=c.querySelector("[data-ndlp-seg]").value.split("|"),ty=+c.querySelector("[data-ndlp-type]").value,a=parseFloat(c.querySelector("[data-ndlp-area]").value)||0,p=price(+seg[ty]||0,ty)*1000;c.querySelector("[data-ndlp-out]").textContent=a>0&&p>0?("≈ "+Math.round(p*a).toLocaleString("vi-VN")+" đồng ("+Math.round(p).toLocaleString("vi-VN")+" đ/m² × "+a.toLocaleString("vi-VN")+" m²)"):"";}
root.addEventListener("change",function(e){if(e.target.matches("[data-ndlp-vt],[data-ndlp-deep],[data-ndlp-depth]"))paint();else if(e.target.closest("[data-ndlp-calc]"))calc();});
root.addEventListener("input",function(e){if(e.target.matches("[data-ndlp-area]"))calc();if(e.target.matches("[data-ndlp-filter]")){var q=e.target.value.normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/gi,"d").toLowerCase().trim();root.querySelectorAll("tr[data-k]").forEach(function(tr){tr.style.display=!q||tr.getAttribute("data-k").indexOf(q)>-1?"":"none";});}});
(function(){var u=+(new URLSearchParams(location.search).get("vt")||0),sel=root.querySelector("[data-ndlp-vt]");if(sel&&u>=2&&u<=4)sel.value=String(u-1);paint();})();})();</script>';
 }

 /* ---------- Ô giá nhà nước trên trang tin ---------- */
 static function match_listing($id){
  $terms=get_the_terms($id,'nd_location');if(!$terms||is_wp_error($terms))return null;$ward=null;$prov=null;
  foreach($terms as $t){if((int)$t->parent===0)$prov=$t;else $ward=$t;}
  if(!$ward){return null;}if(!$prov)$prov=get_term((int)$ward->parent,'nd_location');
  if(!$prov||is_wp_error($prov))return null;$pv=self::provs();if(empty($pv[$prov->slug]))return null;
  $ws=self::ward_slug_for($prov->slug,$ward->name);$rows=array_values(array_filter(self::rows($prov->slug,$ws),function($x){return !$x->head&&$x->p_o;}));
  if(!$rows)return null;
  $hay=' '.self::fold(get_post_meta($id,'_nd_address',true).' '.get_the_title($id)).' ';$best=null;$bl=0;
  foreach($rows as $x){if(!self::street_page($x))continue;$k=self::fold(preg_replace('/^(đường)\s+/iu','',$x->name));$k=trim(preg_replace('/\s*\(.*$/','',$k));if(mb_strlen($k)<4)continue;
   if(strpos($hay,' '.$k.' ')!==false&&strlen($k)>$bl){$best=$x;$bl=strlen($k);}}
  $segs=$best?array_values(array_filter($rows,function($x)use($best){return $x->slug===$best->slug;})):[];
  return ['prov'=>$prov->slug,'prov_name'=>$pv[$prov->slug]['name'],'ward'=>$ws,'ward_name'=>$rows[0]->ward,'street'=>$best,'segs'=>$segs];
 }
 static function property_box($id){
  $m=self::match_listing((int)$id);if(!$m)return;$set=self::first_set($m['prov']);$doc=$set?$set['doc']:'';
  echo '<section class="ndlp-box">'.self::css().'<h2>Giá đất nhà nước khu vực này</h2>';
  if($m['street']){$s=$m['street'];$segs=$m['segs'];$vals=array_map(function($x){return (int)$x->p_o;},$segs);$mn=min($vals);$mx=max($vals);
   $lb=self::street_label($s->name);echo '<div>'.esc_html(mb_strtoupper(mb_substr($lb,0,1)).mb_substr($lb,1).', '.$m['ward_name']).': đất ở vị trí 1 (mặt tiền) <b>'.esc_html($mn===$mx?self::money($mn):self::money($mn).' – '.self::money($mx)).'/m²</b>'.(count($segs)>1?' tùy đoạn ('.count($segs).' đoạn)':'').'. Theo '.esc_html($doc).'.</div><a href="'.esc_url(self::url($m['prov'],$m['ward'],$s->slug)).'">Xem chi tiết từng đoạn, vị trí 2–4 và tính tiền đất →</a>';
  }else echo '<div>Tra bảng giá đất nhà nước '.esc_html($m['ward_name'].', '.$m['prov_name']).' theo '.esc_html($doc).'.</div><a href="'.esc_url(self::url($m['prov'],$m['ward'])).'">Xem bảng giá đất '.esc_html($m['ward_name']).' →</a>';
  echo '<small style="display:block;margin-top:6px;color:#657687">Giá nhà nước dùng tính thuế, phí; không phải giá mua bán của tin này.</small></section>';
 }

 /* ---------- Điều hành: đối chiếu & nhập thêm dữ liệu ---------- */
 static function tab(){
  if(!current_user_can('manage_options'))return;global $wpdb;$t=self::table();$sets=self::sets(false);
  echo '<style>.ndlpa .card{background:#fff;border:1px solid #e4ebef;border-radius:16px;padding:16px 18px;margin:0 0 14px}.ndlpa table{width:100%;border-collapse:collapse;font-size:14px}.ndlpa td,.ndlpa th{padding:6px 8px;border-bottom:1px solid #eef2f4;text-align:left;vertical-align:top}.ndlpa small{color:#607080}.ndlpa label{display:block;margin:8px 0;font-weight:600}.ndlpa input,.ndlpa select{display:block;width:100%;max-width:460px;padding:7px 9px;border:1px solid #cfdde2;border-radius:8px;font-weight:400}.ndlpa button{border:0;border-radius:9px;background:#008e83;color:#fff;font-weight:700;padding:7px 12px;cursor:pointer}.ndlpa .ok{background:#e8f7f1;border:1px solid #bfe8d6;padding:8px 12px;border-radius:10px}</style><div class="ndlpa"><div class="card"><h3>📑 Bảng giá đất nhà nước</h3><p>Trang công khai: <a href="'.esc_url(self::url()).'" target="_blank">'.esc_html(self::url()).'</a>. Dữ liệu chỉ lấy từ văn bản chính thức của tỉnh. Dòng có số liệu bất thường tự động ẩn; hãy mở văn bản gốc (trang PDF ghi bên cạnh) để đối chiếu rồi bấm <b>Hiện</b> nếu đúng văn bản.</p>';
  if(!empty($_GET['nd_lp_msg']))echo '<p class="ok">'.esc_html(sanitize_text_field(wp_unslash($_GET['nd_lp_msg']))).'</p>';
  echo '<table><thead><tr><th>Bộ dữ liệu</th><th>Văn bản</th><th>Số dòng</th><th>Đang ẩn</th><th>Trạng thái</th></tr></thead><tbody>';
  foreach($sets as $k=>$m){$hid=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE ds=%s AND ok=0 AND head=0",$k));$st=($m['status']??'public')==='public';
   echo '<tr><td>'.esc_html($m['prov_name'].' – '.($m['area']??'')).'<br><small>'.esc_html($k).'</small></td><td>'.esc_html($m['doc'].' ('.$m['issuer'].', '.$m['signed'].')').'</td><td>'.(int)$m['rows'].'</td><td>'.$hid.'</td><td>'.($st?'Đang hiển thị':'Bản nháp').' <form method="post" action="'.esc_url(admin_url('admin-post.php')).'" style="display:inline">'.wp_nonce_field('ndvn_lp','_ndlp',true,false).'<input type="hidden" name="action" value="ndvn_lp_status"><input type="hidden" name="ds" value="'.esc_attr($k).'"><input type="hidden" name="to" value="'.($st?'draft':'public').'"><button type="submit">'.($st?'Chuyển về nháp':'Công bố').'</button></form></td></tr>';}
  echo '</tbody></table>';
  $rows=$wpdb->get_results("SELECT * FROM $t WHERE ok=0 AND head=0 ORDER BY ds,ward,stt LIMIT 200");
  echo '</div><div class="card"><h3>Dòng đang ẩn – cần đối chiếu ('.count($rows).')</h3>';
  if($rows){echo '<div style="overflow-x:auto"><table><thead><tr><th>Phường/xã</th><th>Dòng</th><th>Tên đường – đoạn</th><th>Đất ở / TMDV / SXKD (nghìn đ/m²)</th><th>Văn bản gốc</th><th></th></tr></thead><tbody>';
   foreach($rows as $x){$f=$sets[$x->ds]['files'][$x->src]??null;
    echo '<tr><td>'.esc_html($x->ward).'</td><td>'.(int)$x->stt.'</td><td>'.esc_html($x->name.self::seg($x,' · ')).'</td><td>'.number_format_i18n($x->p_o).' / '.number_format_i18n($x->p_tm).' / '.number_format_i18n($x->p_sx).'</td><td>'.($f?'<a href="'.esc_url($f[1]).'" target="_blank" rel="noopener">'.esc_html($f[0]).'</a>, trang '.(int)$x->page:'—').'</td><td>'.(($x->p_o||$x->p_tm||$x->p_sx)?'<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('ndvn_lp','_ndlp',true,false).'<input type="hidden" name="action" value="ndvn_lp_review"><input type="hidden" name="id" value="'.(int)$x->id.'"><button name="ok" value="1">Đúng văn bản – Hiện</button></form>':'<small>Văn bản không ghi giá</small>').'</td></tr>';}
   echo '</tbody></table></div>';}
  else echo '<p>Không có dòng nào cần đối chiếu.</p>';
  echo '</div><div class="card"><h3>Nhập thêm bảng giá (file CSV)</h3><p>Chỉ dùng số liệu từ văn bản chính thức. File CSV UTF-8, có dòng tiêu đề: <code>phuong,ten_duong,tu,den,dat_o,tmdv,sxkd,nhom,trang</code> (giá theo <b>nghìn đồng/m²</b>). Bộ mới được lưu ở dạng <b>nháp</b>, kiểm tra xong mới bấm Công bố.</p>';
  echo '<form method="post" enctype="multipart/form-data" action="'.esc_url(admin_url('admin-post.php')).'" >'.wp_nonce_field('ndvn_lp','_ndlp',true,false).'<input type="hidden" name="action" value="ndvn_lp_csv">';
  $prov_opts='';foreach(get_terms(['taxonomy'=>'nd_location','parent'=>0,'hide_empty'=>false]) as $p)$prov_opts.='<option value="'.esc_attr($p->slug).'">'.esc_html($p->name).'</option>';
  foreach([['key','Mã bộ dữ liệu (VD: dongnai-qd-2026)'],['doc','Số văn bản (VD: Quyết định số 12/2026/QĐ-UBND)'],['issuer','Cơ quan ban hành'],['signed','Ngày ban hành'],['effective','Áp dụng từ'],['year','Năm hiển thị (VD: 2026)'],['appendix','Phụ lục'],['area','Khu vực (VD: toàn tỉnh)'],['url','Đường dẫn văn bản gốc']] as $f)echo '<label>'.esc_html($f[1]).'<input name="'.esc_attr($f[0]).'" required></label>';
  echo '<label>Tỉnh/thành<select name="prov" required>'.$prov_opts.'</select></label><label>File CSV<input type="file" name="csv" accept=".csv,text/csv" required></label><p><button type="submit">Nhập ở dạng nháp</button></p></form></div></div>';
 }
 private static function back($msg){wp_safe_redirect(add_query_arg(['nd_lp_msg'=>rawurlencode($msg)],class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('land_price'):home_url('/dieu-hanh/?nd_tab=land_price')));exit;}
 static function act_review(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_lp','_ndlp'))wp_die('Không có quyền.');
  global $wpdb;$t=self::table();$x=$wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE id=%d",(int)($_POST['id']??0)));if(!$x)self::back('Không tìm thấy dòng.');
  $ok=(int)!empty($_POST['ok']);$wpdb->update($t,['ok'=>$ok],['id'=>$x->id]);$m=get_option(self::OPT_OK,[]);$m[self::okkey($x->ds,$x->ward_slug,$x->stt,$x->sub??0)]=$ok;update_option(self::OPT_OK,$m,false);self::bump();
  self::back('Đã cập nhật dòng '.$x->stt.' – '.$x->ward.'.');
 }
 static function act_status(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_lp','_ndlp'))wp_die('Không có quyền.');
  $k=sanitize_key($_POST['ds']??'');$sets=get_option(self::OPT_SETS,[]);if(empty($sets[$k]))self::back('Không tìm thấy bộ dữ liệu.');
  $sets[$k]['status']=($_POST['to']??'')==='public'?'public':'draft';update_option(self::OPT_SETS,$sets,false);self::bump();self::back('Đã đổi trạng thái bộ '.$k.'.');
 }
 static function act_csv(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_lp','_ndlp'))wp_die('Không có quyền.');
  $key=sanitize_key($_POST['key']??'');if(!$key||empty($_FILES['csv']['tmp_name'])||!is_uploaded_file($_FILES['csv']['tmp_name']))self::back('Thiếu mã bộ dữ liệu hoặc file.');
  $sets=get_option(self::OPT_SETS,[]);if(!empty($sets[$key]['bundled']))self::back('Mã này trùng bộ dữ liệu có sẵn, hãy đặt mã khác.');
  $fh=fopen($_FILES['csv']['tmp_name'],'r');$head=fgetcsv($fh);if(!$head)self::back('File trống.');
  $head=array_map(function($h){return self::fold(preg_replace('/^\xEF\xBB\xBF/','',$h));},$head);$ix=array_flip(str_replace(' ','_',$head));
  foreach(['phuong','ten_duong','dat_o'] as $need)if(!isset($ix[$need]))self::back('Thiếu cột '.$need.'.');
  $rows=[];$stt=[];$bad=0;$num=function($v){return (int)preg_replace('/[^\d]/','',(string)$v);};
  while(($r=fgetcsv($fh))!==false){$w=trim($r[$ix['phuong']]??'');$n=trim($r[$ix['ten_duong']]??'');if($w===''||$n==='')continue;$s=($stt[$w]=($stt[$w]??0)+1);
   $o=$num($r[$ix['dat_o']]??0);$tm=isset($ix['tmdv'])?$num($r[$ix['tmdv']]??0):0;$sx=isset($ix['sxkd'])?$num($r[$ix['sxkd']]??0):0;
   $ok=$o>0&&(!$tm||$tm<=$o)&&(!$sx||!$tm||$sx<=$tm);if(!$ok)$bad++;
   $rows[]=['ward'=>sanitize_text_field($w),'stt'=>$s,'name'=>sanitize_text_field($n),'from'=>sanitize_text_field($r[$ix['tu']??-1]??''),'to'=>sanitize_text_field($r[$ix['den']??-1]??''),'o'=>$o,'tm'=>$tm,'sx'=>$sx,'grp'=>sanitize_text_field($r[$ix['nhom']??-1]??''),'head'=>0,'ok'=>$ok?1:0,'src'=>'csv','page'=>(int)($r[$ix['trang']??-1]??0)];
   if(count($rows)>=20000)break;}
  fclose($fh);if(!$rows)self::back('Không đọc được dòng nào.');
  $p=get_term_by('slug',sanitize_title($_POST['prov']??''),'nd_location');if(!$p)self::back('Tỉnh không hợp lệ.');
  $meta=['key'=>$key,'prov'=>$p->slug,'prov_name'=>$p->name,'status'=>'draft','unit'=>1000,'files'=>['csv'=>[sanitize_text_field($_POST['doc']??''),esc_url_raw($_POST['url']??'')]],'rules'=>['vt'=>[1,0.5,0.4,0.32],'deep'=>0.9,'text'=>'']];
  foreach(['doc','issuer','signed','effective','year','appendix','area','url'] as $f)$meta[$f]=sanitize_text_field(wp_unslash($_POST[$f]??''));
  $n=self::store($key,$meta,$rows);self::back('Đã nhập '.$n.' dòng ở dạng nháp ('.$bad.' dòng bất thường đang ẩn). Kiểm tra rồi bấm Công bố.');
 }
}
if(class_exists('WP_Sitemaps_Provider')&&!class_exists('NDVN_Land_Price_Sitemap')){
 final class NDVN_Land_Price_Sitemap extends WP_Sitemaps_Provider{
  public function __construct(){$this->name='banggiadat';$this->object_type='banggiadat';}
  public function get_url_list($page_num,$object_subtype=''){return NDVN_Land_Price::sitemap_urls((int)$page_num);}
  public function get_max_num_pages($object_subtype=''){return (int)ceil(count(NDVN_Land_Price::sitemap_urls(0))/2000);}
 }
}
NDVN_Land_Price::boot();
