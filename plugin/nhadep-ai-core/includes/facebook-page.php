<?php
/**
 * 3.25 Fanpage auto-post to SEVERAL Facebook Pages owned by the site owner (official Graph API).
 * Điều hành → Fanpage: App ID/Secret once, "Kết nối Facebook", tick the Pages to add.
 * Per Page: on/off, area (province/ward), hour, posts per day. Hourly cron posts for Pages whose hour has come.
 * Same listing may go to several Pages but at different hours and with a different caption wording
 * (identical posts across many Pages at once look like spam to Facebook).
 */
if (!defined('ABSPATH')) exit;
final class NDVN_FB_Page {
 const OPT='ndvn_fb';
 const G='https://graph.facebook.com/v21.0';
 const HOOK='ndvn_fb_hourly';

 static function boot(){
  add_filter('ndvn_ops_tabs',function($t){$t['fanpage']='Fanpage';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['fanpage']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['fanpage']='facebook';return $s;});
  add_action('ndvn_ops_tab_fanpage',[__CLASS__,'tab']);
  foreach(['save','connect','callback','add','pset','test','remove','forget'] as $a)add_action('admin_post_ndvn_fb_'.$a,[__CLASS__,'act_'.$a]);
  add_action('init',function(){
   if($t=wp_next_scheduled('ndvn_fb_daily'))wp_unschedule_event($t,'ndvn_fb_daily'); // 3.24 single-page job
   if(!wp_next_scheduled(self::HOOK))wp_schedule_event(time()+300,'hourly',self::HOOK);
   if(!wp_next_scheduled('ndvn_fb_news')){$t=(new DateTime('today 06:10',wp_timezone()))->getTimestamp();if($t<=time())$t+=DAY_IN_SECONDS;wp_schedule_event($t,'daily','ndvn_fb_news');}});
  add_action('ndvn_fb_news',[__CLASS__,'hourly']);
  add_action(self::HOOK,[__CLASS__,'hourly']);
 }
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];$o+=['app_id'=>'','secret'=>'','user_token'=>'','pages'=>[],'log'=>[]];
  // migrate 3.24 single page
  if(!empty($o['page_id'])&&!empty($o['token'])&&!isset($o['pages'][$o['page_id']])){$o['pages'][$o['page_id']]=['name'=>$o['page_name']??'Fanpage','token'=>$o['token'],'auto'=>(int)($o['auto']??0),'per_day'=>(int)($o['per_day']??3),'hour'=>10,'area'=>0,'last'=>'','legacy'=>1];unset($o['page_id'],$o['page_name'],$o['token'],$o['auto'],$o['per_day']);update_option(self::OPT,$o,false);}
  if(($o['v']??0)<2){foreach($o['pages'] as $k=>$pg){$o['pages'][$k]['hour']=0;$o['pages'][$k]['news']=1;}$o['v']=2;update_option(self::OPT,$o,false);}
  // 3.51: Trang "Nhà Đất Bà Rịa Vũng Tàu" chỉ đăng tin/bài của vùng Bà Rịa – Vũng Tàu cũ (chủ web yêu cầu 02/01/2027)
  if(($o['v']??0)<3){foreach($o['pages'] as $k=>$pg)if(empty($pg['area'])&&preg_match('/b(à|a)\s*r(ị|i)a.*v(ũ|u)ng\s*t(à|a)u/iu',(string)($pg['name']??'')))$o['pages'][$k]['area']='brvt';$o['v']=3;update_option(self::OPT,$o,false);}
  return $o;}
 /* ---------- 3.51: vùng Bà Rịa – Vũng Tàu cũ (nay thuộc TP.HCM) ---------- */
 const BRVT=['Phường Bà Rịa','Phường Long Hương','Phường Phú Mỹ','Phường Phước Thắng','Phường Rạch Dừa','Phường Tam Long','Phường Tam Thắng','Phường Tân Hải','Phường Tân Phước','Phường Tân Thành','Phường Vũng Tàu','Xã Bàu Lâm','Xã Bình Châu','Xã Bình Giã','Xã Châu Pha','Xã Châu Đức','Xã Hòa Hiệp','Xã Hòa Hội','Xã Hồ Tràm','Xã Kim Long','Xã Long Hải','Xã Long Sơn','Xã Long Điền','Xã Nghĩa Thành','Xã Ngãi Giao','Xã Phước Hải','Xã Xuyên Mộc','Xã Xuân Sơn','Xã Đất Đỏ','Đặc khu Côn Đảo'];
 /** term_id các phường/xã BR-VT cũ (con của TP.HCM). */
 static function brvt_terms(){static $c=null;if($c!==null)return $c;$c=[];$hcm=get_term_by('slug','ho-chi-minh','nd_location');
  $ts=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'parent'=>$hcm?(int)$hcm->term_id:0,'number'=>400]);
  if(!is_wp_error($ts)){$want=array_map(function($n){return mb_strtolower($n,'UTF-8');},self::BRVT);foreach($ts as $t)if(in_array(mb_strtolower($t->name,'UTF-8'),$want,true))$c[]=(int)$t->term_id;}
  return $c;}
 /** Giá trị khu vực của Trang: 0 = mọi nơi, 'brvt' = BR-VT cũ, số = term nd_location. */
 static function area_val($v){if($v==='brvt')return 'brvt';$v=absint($v);return ($v&&get_term($v,'nd_location'))?$v:0;}
 static function area_terms($a){if($a==='brvt')return self::brvt_terms()?:[-1];return $a?[(int)$a]:[];}
 static function area_name($a){if($a==='brvt')return 'Bà Rịa – Vũng Tàu cũ';if(!$a)return '';$t=get_term((int)$a,'nd_location');return ($t&&!is_wp_error($t))?$t->name:'';}
 /** Từ khóa để biết bài Tin tức có nói về khu vực của Trang không. */
 static function area_words($a){if(!$a)return [];
  if($a==='brvt'){$w=['vũng tàu','bà rịa','brvt','br-vt','phú mỹ','long điền','đất đỏ','xuyên mộc','châu đức','côn đảo','long hải','hồ tràm','phước hải','tam long','long hương','rạch dừa','long sơn','ngãi giao','bình châu','tân thành'];return $w;}
  $n=self::area_name($a);$n=trim(preg_replace('/^(phường|xã|đặc khu|thành phố|tỉnh)\s+/iu','',$n));return $n?[mb_strtolower($n,'UTF-8')]:[];}
 static function news_fits($pid,$id){$o=self::o();$a=$o['pages'][$pid]['area']??0;$w=self::area_words($a);if(!$w)return true;
  $tags=wp_get_post_terms($id,'post_tag',['fields'=>'names']);$t=mb_strtolower(get_the_title($id).' '.get_post_field('post_excerpt',$id).' '.(is_wp_error($tags)?'':implode(' ',$tags)),'UTF-8');
  foreach($w as $x)if(mb_strpos($t,$x)!==false)return true;return false;}
 const GOLD=[12,20,9,17,15];
 /** Hours of the day this Page posts listings. hour=0 → golden hours (lunch 12h, evening 20h…), staggered by Page. */
 static function slots($pid,$pg){$n=max(1,min(5,(int)($pg['per_day']??3)));$o=self::o();$i=array_search((string)$pid,array_map('strval',array_keys($o['pages'])),true);$off=((int)$i)%2;
  if(empty($pg['hour'])){$s=array_slice(self::GOLD,0,$n);}
  else{$s=[];for($k=0;$k<$n;$k++)$s[]=min(22,(int)$pg['hour']+$k*3);}
  $s=array_values(array_unique($s));sort($s);return $s;}
 const NEWS_MIN=370; // 6:10 sáng
 static function news_hour($pid){return 6;}
 static function news_label(){return '6:10';}
 static function put($o){update_option(self::OPT,$o,false);}
 static function cb(){return admin_url('admin-post.php?action=ndvn_fb_callback');}
 static function back($m){wp_safe_redirect(add_query_arg('ndfb',rawurlencode(mb_substr($m,0,300)),NhaDep_AI_Operations::page_url('fanpage')));exit;}
 static function guard($n){if(!current_user_can('manage_options')||!check_admin_referer($n,'_ndfb'))wp_die('Không có quyền.',403);}
 static function pid(){return preg_replace('/\D/','',(string)wp_unslash($_POST['pid']??''));}
 static function api($method,$path,$args=[]){
  $url=self::G.$path;$r=$method==='GET'?wp_remote_get(add_query_arg($args,$url),['timeout'=>20]):wp_remote_post($url,['timeout'=>25,'body'=>$args]);
  if(is_wp_error($r))return $r;$j=json_decode((string)wp_remote_retrieve_body($r),true);
  if(!is_array($j))return new WP_Error('fb','Facebook trả về dữ liệu lạ.');if(!empty($j['error']))return new WP_Error('fb',(string)($j['error']['message']??'Lỗi Facebook'));return $j;
 }

 /* ---------- connect ---------- */
 static function act_save(){self::guard('ndvn_fb_save');$o=self::o();
  $o['app_id']=preg_replace('/\D/','',(string)wp_unslash($_POST['app_id']??''));$s=trim((string)wp_unslash($_POST['secret']??''));if($s!=='')$o['secret']=preg_replace('/[^a-f0-9]/i','',$s);self::put($o);self::back('saved');}
 static function act_connect(){self::guard('ndvn_fb_connect');$o=self::o();if(!$o['app_id']||!$o['secret'])self::back('noapp');
  $st=wp_generate_password(20,false);set_transient('ndvn_fb_state_'.get_current_user_id(),$st,15*MINUTE_IN_SECONDS);
  wp_redirect(add_query_arg(['client_id'=>$o['app_id'],'redirect_uri'=>rawurlencode(self::cb()),'state'=>$st,'scope'=>'pages_show_list,pages_read_engagement,pages_manage_posts,business_management'.(get_option('ndvn_msgr')['on']??0?',pages_messaging,pages_manage_metadata':''),'response_type'=>'code'],'https://www.facebook.com/v21.0/dialog/oauth'));exit;}
 static function act_callback(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $st=get_transient('ndvn_fb_state_'.get_current_user_id());delete_transient('ndvn_fb_state_'.get_current_user_id());
  if(!$st||!hash_equals($st,(string)($_GET['state']??'')))self::back('state');if(empty($_GET['code']))self::back('denied');
  $o=self::o();$t=self::api('GET','/oauth/access_token',['client_id'=>$o['app_id'],'client_secret'=>$o['secret'],'redirect_uri'=>self::cb(),'code'=>sanitize_text_field(wp_unslash($_GET['code']))]);
  if(is_wp_error($t))self::back('err:'.$t->get_error_message());
  $l=self::api('GET','/oauth/access_token',['grant_type'=>'fb_exchange_token','client_id'=>$o['app_id'],'client_secret'=>$o['secret'],'fb_exchange_token'=>$t['access_token']]);
  $o['user_token']=is_wp_error($l)?$t['access_token']:$l['access_token'];
  // refresh tokens of Pages already added
  $p=self::pages($o['user_token']);if(!is_wp_error($p))foreach($p as $x)if(isset($o['pages'][$x['id']]))$o['pages'][$x['id']]['token']=$x['access_token'];
  self::put($o);self::back('pick');}
 static function pages($t=null){$o=self::o();$t=$t?:$o['user_token'];if(!$t)return [];
  $r=self::api('GET','/me/accounts',['access_token'=>$t,'fields'=>'id,name,access_token','limit'=>100]);if(is_wp_error($r))return $r;$out=[];foreach(($r['data']??[]) as $x)$out[$x['id']]=$x;
  $bz=self::api('GET','/me/businesses',['access_token'=>$t,'fields'=>'id,name','limit'=>25]); // Pages owned through a Business portfolio
  if(!is_wp_error($bz))foreach(($bz['data']??[]) as $b)foreach(['owned_pages','client_pages'] as $edge){$pg=self::api('GET','/'.$b['id'].'/'.$edge,['access_token'=>$t,'fields'=>'id,name,access_token','limit'=>100]);if(!is_wp_error($pg))foreach(($pg['data']??[]) as $x)if(!empty($x['access_token'])&&!isset($out[$x['id']]))$out[$x['id']]=$x;}
  return array_values($out);}
 static function perms(){$o=self::o();if(!$o['user_token'])return [];$r=self::api('GET','/me/permissions',['access_token'=>$o['user_token']]);if(is_wp_error($r))return [];$m=[];foreach(($r['data']??[]) as $x)$m[$x['permission']]=$x['status'];return $m;}
 static function act_add(){self::guard('ndvn_fb_add');$want=array_map(function($v){return preg_replace('/\D/','',(string)$v);},(array)wp_unslash($_POST['pids']??[]));$p=self::pages();if(is_wp_error($p))self::back('err:'.$p->get_error_message());
  $o=self::o();$n=0;$h=[10,14,19,8,16,20,11,17];foreach($p as $x)if(in_array($x['id'],$want,true)&&!isset($o['pages'][$x['id']])){$o['pages'][$x['id']]=['name'=>$x['name'],'token'=>$x['access_token'],'auto'=>1,'per_day'=>3,'hour'=>0,'news'=>1,'area'=>0,'last'=>''];$n++;}
  self::put($o);self::back($n?'added':'nopage');}
 static function act_pset(){self::guard('ndvn_fb_pset');$o=self::o();$id=self::pid();if(!isset($o['pages'][$id]))self::back('nopage');
  $o['pages'][$id]['auto']=!empty($_POST['auto'])?1:0;$o['pages'][$id]['per_day']=max(1,min(5,(int)($_POST['per_day']??3)));$hr=(int)($_POST['hour']??0);$o['pages'][$id]['hour']=$hr?max(6,min(22,$hr)):0;$o['pages'][$id]['news']=!empty($_POST['news'])?1:0;
  $o['pages'][$id]['area']=self::area_val(sanitize_key(wp_unslash($_POST['area']??'0')));self::put($o);self::back('saved');}
 static function act_remove(){self::guard('ndvn_fb_remove');$o=self::o();unset($o['pages'][self::pid()]);self::put($o);self::back('removed');}
 static function act_forget(){self::guard('ndvn_fb_forget');$o=self::o();$o['user_token']='';self::put($o);self::back('saved');}
 static function act_test(){self::guard('ndvn_fb_test');$id=self::pid();$ids=self::pick($id,1);if(!$ids)self::back('none');$r=self::post($id,$ids[0]);self::back(is_wp_error($r)?'err:'.$r->get_error_message():'posted');}

 /* ---------- choose & post ---------- */
 static function posted($pid,$id){$o=self::o();if(get_post_meta($id,'_ndvn_fb_p_'.$pid,true))return true;return !empty($o['pages'][$pid]['legacy'])&&get_post_meta($id,'_ndvn_fb_posted',true);}
 static function pick($pid,$n){
  $o=self::o();$pg=$o['pages'][$pid]??null;if(!$pg)return [];
  $q=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>80,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-(empty($pg['area'])?4:30)*DAY_IN_SECONDS),'column'=>'post_date_gmt']]]; // Trang theo khu vực ít tin → lấy tin 30 ngày (mỗi tin vẫn chỉ đăng 1 lần)
  if(!empty($pg['area']))$q['tax_query']=[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>self::area_terms($pg['area']),'include_children'=>true]];
  $sc=[];foreach(get_posts($q) as $id){if(self::posted($pid,$id))continue;
   $imgs=array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[])))));
   if(count($imgs)<2||(float)get_post_meta($id,'_nd_price',true)<=0||get_post_meta($id,'_nd_price_display',true)==='negotiable')continue;
   $s=count($imgs)*2+min(100,(int)get_post_meta($id,'_nd_quality',true))/10;if(class_exists('NDVN_Consign')&&NDVN_Consign::active(NDVN_Consign::get($id)))$s+=20;
   $u=(int)get_post_field('post_author',$id);if((int)get_user_meta($u,'_ndvn_tier_until',true)>time())$s+=8;
   // already posted on another Page today → lower priority so Pages do not all show the same listings
   foreach(array_keys($o['pages']) as $other)if($other!==$pid&&($m=get_post_meta($id,'_ndvn_fb_p_'.$other,true))&&($m['at']??0)>time()-DAY_IN_SECONDS)$s-=15;
   $sc[$id]=$s;}
  arsort($sc);return array_slice(array_keys($sc),0,$n);
 }
 static function caption($id,$pid=''){
  if(get_post_type($id)==='post'){$ex=trim(wp_strip_all_tags(get_the_excerpt($id)));if($ex==='')$ex=mb_substr(trim(preg_replace('/\s+/u',' ',wp_strip_all_tags(strip_shortcodes((string)get_post_field('post_content',$id))))),0,260).'…';$tg=wp_get_post_tags($id,['fields'=>'names']);$tg=$tg?' #'.implode(' #',array_map(function($x){return preg_replace('/[^\p{L}\p{N}]/u','',$x);},array_slice($tg,0,3))):'';return '📰 '.wp_strip_all_tags(get_the_title($id))."\n\n".$ex."\n\n👉 Đọc tiếp: ".get_permalink($id)."\n#tintucnhadat #batdongsan".$tg;}
  $t=self::clean_title(wp_strip_all_tags(get_the_title($id)));$price=function_exists('nd_price')?wp_strip_all_tags(nd_price($id)):'';$area=(float)get_post_meta($id,'_nd_area',true);
  $loc=function_exists('nd_location_label')?wp_strip_all_tags(nd_location_label($id,'')):'';$ty=wp_get_post_terms($id,'nd_type',['fields'=>'names']);$ty=is_wp_error($ty)||!$ty?'':$ty[0];
  $tx=wp_get_post_terms($id,'nd_transaction',['fields'=>'names']);$tx=is_wp_error($tx)||!$tx?'Bán':$tx[0];
  $d=self::clean_desc((string)get_post_field('post_content',$id),240);
  $parts=array_map('trim',explode(',',$loc));$ward=preg_replace('/^(Phường|Xã|Thị trấn|Đặc khu)\s+/u','',$parts[0]??'');$prov=preg_replace('/^(Thành phố|Tỉnh)\s+/u','',end($parts)?:'');
  $provs=['Hồ Chí Minh'=>'TP.HCM','Hà Nội'=>'Hà Nội'];$provl=$provs[$prov]??$prov;
  // Dòng đầu = cụm từ khóa người ta gõ tìm trên Facebook: "Bán nhà mặt phố Tam Long, TP.HCM – 15 tỷ"
  $seo=trim($tx.' '.($ty?mb_strtolower($ty,'UTF-8'):'nhà đất').($ward!==''?' '.$ward:'').($provl!==''&&$provl!==$ward?', '.$provl:'')).($price?' – '.$price:'');
  $h=function($x){$x=remove_accents((string)$x);return preg_replace('/[^A-Za-z0-9]/','',ucwords(strtolower($x)));};
  $ps=['TP.HCM'=>'hcm'];$tags=array_values(array_unique(array_filter(['#nhadatvn',$ward!==''?'#nhadat'.$h($ward):'',$ty?'#'.strtolower($h($tx.' '.$ty)):'',$provl!==''?'#nhadat'.strtolower($ps[$provl]??$h($provl)):''])));
  $tag=implode(' ',$tags);
  $ar=$area>0?rtrim(rtrim(number_format($area,1,',','.'),'0'),',').' m²':'';$url=get_permalink($id);
  $same=mb_strtolower($t,'UTF-8')===mb_strtolower($seo,'UTF-8');
  switch(abs(crc32($pid.'|'.$id))%3){
   case 1: return "📢 ".$seo."\n".($same?'':$t."\n")."\n• Giá: ".$price.($ar?"\n• Diện tích: ".$ar:'').($loc?"\n• Khu vực: ".$loc:'')."\n\n".$d."\n\n🔗 Chi tiết, hình ảnh, bản đồ: ".$url."\n".$tag;
   case 2: return "✨ ".$seo."\n".($same?'':$t.($ar?" (".$ar.")":'')."\n")."\n".$d."\n\n📲 Xem đầy đủ & liên hệ chính chủ: ".$url."\n".$tag;
   default: return "🏡 ".$seo."\n".($same?'':$t."\n").($ar?"📐 Diện tích: ".$ar."\n":'').($loc?"📍 ".$loc."\n":'')."\n".$d."\n\n👉 Xem ảnh, vị trí & liên hệ: ".$url."\n".$tag;
  }
 }
 /** Tiêu đề chuẩn: bỏ emoji, viết né lọc "B.ÁN" → "bán", hạ chữ IN HOA, gọn dấu câu. */
 static function clean_title($t){
  $t=preg_replace('/(?<!\p{L})([bB])\s*[.\-*_]\s*([áÁ])\s*([nN])(?!\p{L})/u','$1$2$3',$t);
  $t=preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]/u',' ',$t);
  $t=trim(preg_replace('/\s+/u',' ',$t));
  if(class_exists('NDVN_Intake_Analyzer'))$t=NDVN_Intake_Analyzer::tidy_title($t);
  $t=trim(preg_replace('/\s+/u',' ',$t)," -–—,.:;");
  return mb_strlen($t)>120?rtrim(mb_substr($t,0,117)).'…':$t;
 }
 /** Mô tả ngắn chuẩn: bỏ SĐT, hashtag, emoji trang trí; hạ IN HOA; cắt trọn câu. */
 static function clean_desc($c,$max=240){
  $c=wp_strip_all_tags(strip_shortcodes($c));
  $c=preg_replace('/(?:(?:liên hệ|lh|gọi|call|zalo|sđt|sdt|đt|hotline)\s*[:.\-]?\s*)*(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){8,9}\.?/iu','',$c);
  $c=preg_replace('/#[\p{L}\p{N}_]+/u','',$c);
  $c=preg_replace('/(?<!\p{L})([bB])\s*[.\-*_]\s*([áÁ])\s*([nN])(?!\p{L})/u','$1$2$3',$c);
  $c=preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}\x{20E3}]+/u',' ',$c);
  if(class_exists('NDVN_Intake_Analyzer'))$c=NDVN_Intake_Analyzer::tidy_body($c);
  $c=preg_replace('/^\s*•\s*/mu','',$c);
  $c=trim(preg_replace('/\s*\n+\s*/u','. ',$c));$c=preg_replace(['/([.!?:;,])\s*\.(?=\s|$)/u','/\s+/u','/\.{2,}/u'],['$1',' ','.'],$c);
  if(mb_strlen($c)<=$max)return $c;
  $cut=mb_substr($c,0,$max);$p=max(mb_strrpos($cut,'. '),mb_strrpos($cut,'! '),mb_strrpos($cut,'? '));
  return $p>80?mb_substr($cut,0,$p+1):rtrim(mb_substr($cut,0,mb_strrpos($cut,' ')?:$max)," ,;:").'…';
 }
 static function post($pid,$id){
  $o=self::o();$pg=$o['pages'][$pid]??null;if(!$pg||empty($pg['token']))return new WP_Error('fb','Chưa kết nối Fanpage này.');
  $r=self::api('POST','/'.$pid.'/feed',['message'=>self::caption($id,$pid),'link'=>get_permalink($id),'access_token'=>$pg['token']]);
  $o=self::o();$o['log'][]=['at'=>time(),'pid'=>$pid,'id'=>$id,'ok'=>!is_wp_error($r),'msg'=>is_wp_error($r)?$r->get_error_message():($r['id']??'')];$o['log']=array_slice($o['log'],-60);self::put($o);
  if(!is_wp_error($r))update_post_meta($id,'_ndvn_fb_p_'.$pid,['at'=>time(),'fb'=>$r['id']??'']);return $r;
 }
 static function hourly(){
  $o=self::o();$h=(int)wp_date('G');$today=wp_date('Ymd');$errs=[];
  foreach($o['pages'] as $pid=>$pg){if(empty($pg['auto'])||empty($pg['token']))continue;$pid=(string)$pid;
   $d=(is_array($pg['done']??null)&&($pg['done']['d']??'')===$today)?$pg['done']:['d'=>$today,'n'=>0,'news'=>0];
   // news article of the morning
   if(!empty($pg['news'])&&!$d['news']&&((int)wp_date('G')*60+(int)wp_date('i'))>=self::NEWS_MIN&&$h<12&&($a=self::news_pick($pid))){$d['news']=1;self::save_done($pid,$d);$r=self::post($pid,$a);if(is_wp_error($r))$errs[]=$pg['name'].': '.$r->get_error_message();}
   // listings: one post per golden hour that has come
   $due=count(array_filter(self::slots($pid,$pg),function($x)use($h){return $x<=$h;}));
   if($d['n']<$due&&$h<=22){$ids=self::pick($pid,1);$d['n']=$due;self::save_done($pid,$d);if($ids){$r=self::post($pid,$ids[0]);if(is_wp_error($r))$errs[]=$pg['name'].': '.$r->get_error_message();}}}
  if($errs&&class_exists('NhaDep_AI_Notifications'))foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm','⚠️ Đăng Fanpage bị lỗi',mb_substr(implode(' · ',$errs),0,250).' – vào Điều hành → Fanpage, bấm “Kết nối Facebook” để làm mới quyền.',NhaDep_AI_Operations::page_url('fanpage'));
 }
 /* ---------- 3.35: bài do Trợ lý Fanpage AI soạn (qua cổng ndvn-agent) ---------- */
 const AI_MAX=2; // bài AI tối đa / Trang / ngày (web đã tự đăng tin + tin tức)
 /** Tình trạng Trang cho trợ lý: không có token. */
 static function agent_status(){
  $o=self::o();$pages=[];
  foreach($o['pages'] as $pid=>$pg){$pages[]=['id'=>(string)$pid,'name'=>(string)($pg['name']??''),'connected'=>!empty($pg['token']),'auto'=>!empty($pg['auto']),'area'=>($pg['area']??0)==='brvt'?'brvt':(int)($pg['area']??0),'area_name'=>self::area_name($pg['area']??0),'listing_hours'=>self::slots((string)$pid,$pg),'news_time'=>!empty($pg['news'])?self::news_label():'','ai_today'=>self::ai_count((string)$pid)];}
  $recent=[];foreach(array_reverse(array_slice($o['log'],-25)) as $l){$id=(int)($l['id']??0);$recent[]=['at'=>wp_date('Y-m-d H:i',(int)$l['at']),'page'=>(string)($l['pid']??''),'kind'=>!empty($l['ai'])?'ai':($id&&get_post_type($id)==='post'?'tin-tuc':'tin-dang'),'ok'=>!empty($l['ok']),'text'=>!empty($l['ai'])?(string)($l['text']??''):($id?html_entity_decode(wp_strip_all_tags(get_the_title($id)),ENT_QUOTES,'UTF-8'):''),'scheduled'=>(string)($l['sched']??''),'error'=>empty($l['ok'])?(string)($l['msg']??''):''];}
  return ['connected'=>(bool)array_filter($pages,function($x){return $x['connected'];}),'pages'=>$pages,'ai_max_per_page_day'=>self::AI_MAX,'recent'=>$recent,'retidy'=>class_exists('NDVN_Retidy')?NDVN_Retidy::status():null];
 }
 static function ai_count($pid){$n=0;$day=wp_date('Ymd');foreach(self::o()['log'] as $l)if(!empty($l['ai'])&&(string)$l['pid']===$pid&&wp_date('Ymd',(int)$l['at'])===$day&&!empty($l['ok']))$n++;return $n;}
 /** Đăng/hẹn giờ 1 bài AI lên các Trang đã kết nối. $a: message, link, image_url, schedule ("Y-m-d\TH:i:s" giờ VN), page (id, rỗng = mọi Trang bật tự đăng). */
 /** 3.38.7 Nhờ Facebook đọc lại link của web (làm mới ảnh/tiêu đề xem trước). Trả về ảnh Facebook nhận được hoặc WP_Error. */
 static function rescrape($url){
  $o=self::o();$home=wp_parse_url(home_url(),PHP_URL_HOST);
  if(wp_parse_url($url,PHP_URL_HOST)!==$home)return new WP_Error('ndvn_bad','Chỉ làm mới link của '.$home.'.');
  if(!$o['app_id']||!$o['secret'])return new WP_Error('ndvn_off','Chưa cài App ID/Secret Facebook.');
  $r=self::api('POST','/',['id'=>$url,'scrape'=>'true','access_token'=>$o['app_id'].'|'.$o['secret']]);
  if(is_wp_error($r))return $r;$im=$r['image'][0]['url']??'';return ['url'=>$url,'title'=>(string)($r['title']??''),'image'=>(string)$im];
 }
 static function ai_post($a){
  $msg=trim(sanitize_textarea_field((string)($a['message']??'')));
  if(mb_strlen($msg)<40||mb_strlen($msg)>1500)return new WP_Error('ndvn_bad','Nội dung 40–1.500 ký tự.',['status'=>400]);
  if(preg_match('/(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){8,9}/',$msg)&&!preg_match('/0914[\s.]?117[\s.]?879/',$msg))return new WP_Error('ndvn_bad','Không ghi số điện thoại cá nhân trong bài.',['status'=>400]);
  $home=wp_parse_url(home_url(),PHP_URL_HOST);
  $link=esc_url_raw(trim((string)($a['link']??'')));if($link&&wp_parse_url($link,PHP_URL_HOST)!==$home)return new WP_Error('ndvn_bad','Link phải là trang trên '.$home.'.',['status'=>400]);
  if($link)self::rescrape($link); // 3.38.7 Facebook lấy ảnh xem trước mới nhất của trang
  $img=esc_url_raw(trim((string)($a['image_url']??'')));if($img&&wp_parse_url($img,PHP_URL_HOST)!==$home)return new WP_Error('ndvn_bad','Ảnh phải nằm trên '.$home.'.',['status'=>400]);
  $when=0;$sc=trim((string)($a['schedule']??''));
  if($sc!==''){try{$when=(new DateTime($sc,wp_timezone()))->getTimestamp();}catch(Exception $e){return new WP_Error('ndvn_bad','Giờ hẹn sai dạng (YYYY-MM-DDTHH:MM:00).',['status'=>400]);}
   if($when<time()+15*MINUTE_IN_SECONDS||$when>time()+20*DAY_IN_SECONDS)return new WP_Error('ndvn_bad','Giờ hẹn phải sau ít nhất 15 phút và trong 20 ngày.',['status'=>400]);}
  $o=self::o();$h=md5(preg_replace('/\W+/u','',mb_strtolower($msg,'UTF-8')));
  foreach($o['log'] as $l)if(!empty($l['ai'])&&($l['h']??'')===$h&&!empty($l['ok']))return new WP_Error('ndvn_dup','Bài này đã đăng rồi.',['status'=>409]);
  $want=preg_replace('/\D/','',(string)($a['page']??''));$out=[];
  foreach($o['pages'] as $pid=>$pg){$pid=(string)$pid;
   if($want!==''?$pid!==$want:empty($pg['auto']))continue;
   if(empty($pg['token'])){$out[]=['page'=>$pid,'ok'=>false,'error'=>'Trang chưa kết nối'];continue;}
   if(self::ai_count($pid)>=self::AI_MAX){$out[]=['page'=>$pid,'ok'=>false,'error'=>'Đã đủ '.self::AI_MAX.' bài AI hôm nay'];continue;}
   $args=['access_token'=>$pg['token']];
   if($img){$path='/'.$pid.'/photos';$args+=['url'=>$img,'caption'=>$msg.($link?"\n\n👉 ".$link:'')];}
   else{$path='/'.$pid.'/feed';$args+=['message'=>$msg];if($link)$args['link']=$link;}
   if($when){$args['published']='false';$args['scheduled_publish_time']=$when;}
   $r=self::api('POST',$path,$args);
   $o=self::o();$o['log'][]=['at'=>time(),'pid'=>$pid,'id'=>0,'ai'=>1,'h'=>$h,'text'=>mb_substr($msg,0,140),'sched'=>$when?wp_date('Y-m-d H:i',$when):'','ok'=>!is_wp_error($r),'msg'=>is_wp_error($r)?$r->get_error_message():(string)($r['post_id']??$r['id']??'')];$o['log']=array_slice($o['log'],-80);self::put($o);
   $out[]=is_wp_error($r)?['page'=>$pid,'ok'=>false,'error'=>$r->get_error_message()]:['page'=>$pid,'ok'=>true,'id'=>(string)($r['post_id']??$r['id']??''),'scheduled'=>$when?wp_date('Y-m-d H:i',$when):''];
  }
  if(!$out)return new WP_Error('ndvn_nopage','Chưa có Trang nào bật tự đăng (Điều hành → Fanpage).',['status'=>400]);
  return ['results'=>$out];
 }
 static function save_done($pid,$d){$o=self::o();if(isset($o['pages'][$pid])){$o['pages'][$pid]['done']=$d;$o['pages'][$pid]['last']=$d['d'];self::put($o);}}
 /** Newest Tin tức article (≤36h) not yet shared on this Page. */
 static function news_pick($pid){if(!class_exists('NDVN_News'))return 0;foreach(get_posts(['post_type'=>'post','post_status'=>'publish','category_name'=>NDVN_News::CAT,'numberposts'=>3,'fields'=>'ids','date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-36*HOUR_IN_SECONDS),'column'=>'post_date_gmt']]]) as $id)if(!get_post_meta($id,'_ndvn_fb_p_'.$pid,true)&&self::news_fits($pid,$id))return (int)$id;return 0;}
 /* ---------- tab ---------- */
 static function area_options($sel){$o='<option value="0">Mọi khu vực</option><option value="brvt"'.selected($sel==='brvt',true,false).'>Bà Rịa – Vũng Tàu cũ (30 phường/xã)</option>';$sel=is_numeric($sel)?(int)$sel:-1;$prov=get_terms(['taxonomy'=>'nd_location','hide_empty'=>true,'parent'=>0]);
  if(!is_wp_error($prov))foreach($prov as $p){$o.='<option value="'.(int)$p->term_id.'"'.selected($sel,$p->term_id,false).'>'.esc_html($p->name).' (toàn tỉnh/thành)</option>';
   $w=get_terms(['taxonomy'=>'nd_location','hide_empty'=>true,'parent'=>$p->term_id]);if(!is_wp_error($w))foreach($w as $x)$o.='<option value="'.(int)$x->term_id.'"'.selected($sel,$x->term_id,false).'>— '.esc_html($x->name).' ('.(int)$x->count.')</option>';}
  return $o;}
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();$b=admin_url('admin-post.php');$f=(string)($_GET['ndfb']??'');
  $m=['saved'=>'Đã lưu.','noapp'=>'Nhập App ID và App Secret trước.','state'=>'Phiên kết nối hết hạn, bấm Kết nối lại.','denied'=>'Bạn chưa đồng ý cấp quyền trên Facebook.','pick'=>'Đã đăng nhập Facebook – tích các Fanpage muốn thêm bên dưới.','added'=>'✓ Đã thêm Fanpage.','removed'=>'Đã gỡ Fanpage.','nopage'=>'Không tìm thấy Fanpage đã chọn.','posted'=>'✓ Đã đăng thử 1 tin.','none'=>'Chưa có tin mới đủ điều kiện cho trang này (≥2 ảnh, có giá, đúng khu vực, chưa đăng).'];
  $msg=strpos($f,'err:')===0?'Facebook báo lỗi: '.sanitize_text_field(substr($f,4)):($m[sanitize_key($f)]??'');
  $nf=function($n){return wp_nonce_field($n,'_ndfb',true,false);};$hid=function($k,$v){return '<input type="hidden" name="'.$k.'" value="'.esc_attr($v).'">';};
  echo '<div class="nd-ops-panel ndfb"><h3>📘 Đăng tin lên Fanpage</h3>'.($msg?'<p class="ndfb-flash">'.esc_html($msg).'</p>':'');
  echo '<p class="ndfb-sub">Web tự đăng tin mới đẹp nhất (≥2 ảnh, có giá; ưu tiên ký gửi & thành viên) lên các Fanpage <b>của bạn</b> qua API chính thức của Facebook. Mỗi trang có khu vực, giờ đăng và số tin riêng; mặc định: <b>6:10</b> bài Tin tức, <b>9h, 12h, 20h</b> mỗi giờ 1 tin nhà đất (các trang chọn tin khác nhau); cùng một tin sang trang khác sẽ được viết khác đi và đăng giờ khác để Facebook không coi là spam. Số điện thoại trong mô tả được bỏ đi.</p>';
  // connected pages
  if($o['pages']){echo '<h4>Fanpage đang đăng ('.count($o['pages']).')</h4><ul class="ndfb-pages">';
   foreach($o['pages'] as $pid=>$pg){$n=0;foreach($o['log'] as $l)if(($l['pid']??'')===(string)$pid&&$l['ok']&&$l['at']>time()-7*DAY_IN_SECONDS)$n++;
    echo '<li><div class="ndfb-ph"><b>'.esc_html($pg['name']).'</b><small>'.(!empty($pg['auto'])?'Đang tự đăng · '.(int)$pg['per_day'].' tin/ngày lúc '.implode('h, ',self::slots($pid,$pg)).'h'.(!empty($pg['news'])?' · tin tức '.self::news_label().' sáng':''):'Đang tắt').' · '.$n.' bài/7 ngày</small></div>'
     .'<details><summary>Cài đặt</summary><form class="ndfb-form" method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_pset').$hid('pid',$pid).$nf('ndvn_fb_pset')
     .'<label class="ndfb-chk"><input type="checkbox" name="auto" value="1"'.checked(!empty($pg['auto']),true,false).'> Tự đăng mỗi ngày</label>'
     .'<label>Khu vực tin<select name="area">'.self::area_options($pg['area']??0).'</select></label><label class="ndfb-chk"><input type="checkbox" name="news" value="1"'.checked(!empty($pg['news']),true,false).'> Chia sẻ bài Tin tức mới lúc 6:10 sáng (Trang có chọn khu vực: chỉ bài nói về khu vực đó)</label><label>Giờ đăng tin<select name="hour">';$hs='<option value="0"'.selected((int)$pg['hour'],0,false).'>Tự động: 9h, 12h, 20h</option>';for($i=6;$i<=22;$i++)$hs.='<option value="'.$i.'"'.selected((int)$pg['hour'],$i,false).'>Bắt đầu từ '.$i.'h (cách nhau 3 tiếng)</option>';
    echo $hs.'</select></label><label>Số tin mỗi ngày<select name="per_day">';for($i=1;$i<=5;$i++)echo '<option'.selected((int)$pg['per_day'],$i,false).'>'.$i.'</option>';
    echo '</select></label><button class="ndvn-app-primary">Lưu</button></form><div class="ndfb-row"><form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_test').$hid('pid',$pid).$nf('ndvn_fb_test').'<button>Đăng thử 1 tin</button></form><form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_remove').$hid('pid',$pid).$nf('ndvn_fb_remove').'<button onclick="return confirm(\'Gỡ trang này?\')">Gỡ trang</button></form></div></details></li>';}
   echo '</ul>';}
  // add pages
  echo '<h4>Thêm Fanpage</h4>';
  if($o['user_token']){$p=self::pages();
   if(is_wp_error($p))echo '<p class="ndfb-flash">'.esc_html($p->get_error_message()).'</p>';
   else{$avail=array_filter($p,function($x)use($o){return !isset($o['pages'][$x['id']]);});
    if(!$p){$pm=self::perms();$need=['pages_show_list'=>'Xem danh sách Trang','pages_manage_posts'=>'Đăng bài lên Trang','pages_read_engagement'=>'Đọc nội dung Trang','business_management'=>'Trang thuộc Business'];$miss=[];foreach($need as $k=>$l)if(($pm[$k]??'')!=='granted')$miss[]=$l.' ('.$k.')';
     echo '<p class="ndfb-flash">Facebook chưa trả về Fanpage nào.'.($miss?' Quyền chưa được cấp: <b>'.esc_html(implode(', ',$miss)).'</b>.':'').'</p>';}
    elseif(!$avail)echo '<p class="ndfb-sub">Tất cả Fanpage bạn cấp quyền đã được thêm. Muốn thêm trang khác: bấm “Kết nối Facebook” và tích thêm trang đó.</p>';
    else{echo '<form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_add').$nf('ndvn_fb_add').'<div class="ndfb-checks">';foreach($avail as $x)echo '<label class="ndfb-chk"><input type="checkbox" name="pids[]" value="'.esc_attr($x['id']).'"> '.esc_html($x['name']).'</label>';echo '</div><button class="ndvn-app-primary">Thêm các trang đã chọn</button></form>';}}}
  if($o['app_id']&&$o['secret'])echo '<form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_connect').$nf('ndvn_fb_connect').'<button class="ndvn-app-primary ndfb-connect">Kết nối Facebook'.($o['pages']?' (thêm trang / làm mới quyền)':'').'</button></form><p class="ndfb-sub">Ở bước Facebook hỏi chọn Trang/Doanh nghiệp, hãy tích <b>tất cả</b> Fanpage muốn đăng.</p>';
  echo '<details class="ndfb-help"'.($o['app_id']&&$o['secret']?'':' open').'><summary>Cài đặt ứng dụng Facebook (App ID / Secret)</summary><form class="ndfb-form" method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_fb_save').$nf('ndvn_fb_save').'<label>App ID<input name="app_id" inputmode="numeric" value="'.esc_attr($o['app_id']).'"></label><label>App Secret<input name="secret" type="password" autocomplete="off" placeholder="'.($o['secret']?'•••••••• (đã lưu – để trống nếu không đổi)':'Dán App Secret').'"></label><button>Lưu</button></form>'
   .'<small>Địa chỉ dán vào Meta App (Valid OAuth Redirect URI):</small><input readonly value="'.esc_attr(self::cb()).'" onclick="this.select()"></details>';
  if(class_exists('NDVN_Retidy')&&($rs=NDVN_Retidy::status()))echo '<p class="ndfb-sub">🧹 Chuẩn hóa tin cũ: '.(in_array($rs['phase'],['done','paused'],true)?($rs['phase']==='done'?'xong':'tạm dừng'):'đang chạy').' · web '.$rs['web_changed'].'/'.$rs['web_seen'].' tin · Fanpage sửa '.$rs['fb_changed'].'/'.$rs['fb_seen'].' bài'.($rs['fb_err']?' · lỗi '.$rs['fb_err']:'').'</p>';
  if($o['log']){$names=[];foreach($o['pages'] as $pid=>$pg)$names[$pid]=$pg['name'];echo '<h4>Đã đăng gần đây</h4><ul class="ndfb-log">';foreach(array_reverse(array_slice($o['log'],-10)) as $l)echo '<li>'.($l['ok']?'✓':'✗').' '.esc_html(wp_date('d/m H:i',(int)$l['at'])).' · '.esc_html($names[$l['pid']??'']??'Fanpage').' · '.(!empty($l['ai'])?'🤖 '.esc_html(mb_substr((string)($l['text']??''),0,90)).(!empty($l['sched'])?' <em>(hẹn '.esc_html(wp_date('d/m H:i',strtotime((string)$l['sched']))).')</em>':''):'<a href="'.esc_url(get_permalink((int)$l['id'])).'" target="_blank">'.esc_html(get_the_title((int)$l['id'])).'</a>').($l['ok']?'':' – '.esc_html($l['msg'])).'</li>';echo '</ul>';}
  echo '</div><style>.ndfb-sub{color:#5b6b6b;font-size:14px}.ndfb-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}.ndfb-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:6px}.ndfb-form{display:grid;gap:8px;margin:10px 0}.ndfb-form label{display:flex;flex-direction:column;font-size:13.5px}.ndfb-chk{display:flex!important;flex-direction:row!important;gap:8px;align-items:center}.ndfb-checks{display:grid;gap:6px;margin:8px 0}.ndfb-connect{background:#1877f2!important;color:#fff!important;margin-top:8px}.ndfb-help{margin-top:12px}.ndfb-help input[readonly]{width:100%;font-size:12.5px;margin-top:4px}.ndfb-pages,.ndfb-log{list-style:none;padding:0;margin:0}.ndfb-pages li{border:1px solid #e3ece9;border-radius:12px;padding:10px 12px;margin-bottom:8px}.ndfb-ph{display:flex;flex-direction:column}.ndfb-ph small{color:#667}.ndfb-pages summary{cursor:pointer;color:#0f766e;font-weight:600;margin-top:4px}.ndfb-log li{border-top:1px solid #e6eeec;padding:6px 0;font-size:14px}</style>';
 }
}
NDVN_FB_Page::boot();
