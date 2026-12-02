<?php
/**
 * NHADATVN Core 3.5.31 – PWA (cài như app) + Thông báo đẩy Web Push.
 * - Manifest: /?ndvn-pwa=manifest  · Service worker: /?ndvn-pwa=sw (phạm vi toàn site) · Offline: /?ndvn-pwa=offline
 * - Web Push chuẩn RFC 8291 (aes128gcm) + VAPID (RFC 8292), viết bằng OpenSSL của PHP, không cần dịch vụ ngoài.
 * - Gửi khi: tin mới được đăng (khách đăng ký theo khu vực/nhu cầu/loại), tin chờ duyệt & khách liên hệ (nhân sự),
 *   mọi thông báo nội bộ (NhaDep_AI_Notifications::add), và thông báo hàng loạt từ Trung tâm điều hành.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_PWA_Push {
 const DBV='2';const OPT_KEYS='ndvn_vapid_keys';
 static function table(){global $wpdb;return $wpdb->prefix.'ndvn_push_subs';}
 static function boot(){
  add_action('init',[__CLASS__,'maybe_install'],5);
  add_action('template_redirect',[__CLASS__,'serve'],0);
  add_action('wp_head',[__CLASS__,'head'],1);
  add_action('wp_footer',[__CLASS__,'footer'],60);
  add_action('wp_ajax_ndvn_push_sub',[__CLASS__,'ajax_subscribe']);add_action('wp_ajax_nopriv_ndvn_push_sub',[__CLASS__,'ajax_subscribe']);
  add_action('wp_ajax_ndvn_push_unsub',[__CLASS__,'ajax_unsubscribe']);add_action('wp_ajax_nopriv_ndvn_push_unsub',[__CLASS__,'ajax_unsubscribe']);
  add_action('transition_post_status',[__CLASS__,'on_status'],40,3);
  add_action('nd_property_lead_created',[__CLASS__,'on_lead'],20,2);
  add_action('nd_notification_added',[__CLASS__,'on_notification'],10,5);
  add_action('ndvn_listing_needs_review',function($id,$why){global $wpdb;$ids=$wpdb->get_col('SELECT id FROM '.NDVN_PWA_Push::table().' WHERE staff=1');
   NDVN_PWA_Push::queue($ids,NDVN_PWA_Push::msg('Tin chờ bạn duyệt','“'.get_the_title($id).'”'.($why?' – '.mb_substr($why,0,80):''),class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('listings'):admin_url('edit.php?post_type=nd_property&post_status=pending'),'pending'));},10,2);
  add_action('ndvn_push_send_batch',[__CLASS__,'send_batch'],10,2);
  add_action('ndvn_push_fallback',function($ids,$data,$key){if(!get_transient('ndvn_pq_'.$key))return;delete_transient('ndvn_pq_'.$key);NDVN_PWA_Push::send_batch($ids,$data);},10,3);
  add_filter('ndvn_ops_tabs',function($t){$t['push']='Thông báo đẩy';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['push']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['push']='megaphone';return $s;});
  add_action('ndvn_ops_tab_push',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_push_broadcast',[__CLASS__,'broadcast']);
  add_action('admin_post_ndvn_push_test',[__CLASS__,'test']);
  add_action('shutdown',[__CLASS__,'flush'],1);
 }
 static function maybe_install(){
  if(get_option('ndvn_push_dbv')===self::DBV)return;
  global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta('CREATE TABLE '.self::table().' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
   endpoint_hash char(40) NOT NULL,
   endpoint text NOT NULL,
   p256dh varchar(120) NOT NULL,
   auth varchar(60) NOT NULL,
   user_id bigint(20) unsigned NOT NULL DEFAULT 0,
   staff tinyint(1) NOT NULL DEFAULT 0,
   topic_location varchar(200) NOT NULL DEFAULT \'\',
   topic_transaction varchar(200) NOT NULL DEFAULT \'\',
   topic_type varchar(200) NOT NULL DEFAULT \'\',
   created datetime NOT NULL,
   last_sent datetime NULL,
   fails smallint(5) unsigned NOT NULL DEFAULT 0,
   last_code smallint(5) NOT NULL DEFAULT 0,
   last_error varchar(190) NOT NULL DEFAULT \'\',
   PRIMARY KEY  (id),
   UNIQUE KEY endpoint_hash (endpoint_hash),
   KEY user_id (user_id),
   KEY staff (staff)
  ) '.$wpdb->get_charset_collate().';');
  update_option('ndvn_push_dbv',self::DBV,false);
 }

 /* ---------------- Base64url & VAPID keys ---------------- */
 static function b64u($s){return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
 static function b64u_dec($s){$s=strtr((string)$s,'-_','+/');return (string)base64_decode($s.str_repeat('=',(4-strlen($s)%4)%4),true);}
 static function keys(){
  $k=get_option(self::OPT_KEYS);
  if(is_array($k)&&!empty($k['pem'])&&!empty($k['pub']))return $k;
  $key=openssl_pkey_new(['curve_name'=>'prime256v1','private_key_type'=>OPENSSL_KEYTYPE_EC]);
  if(!$key)return null;
  openssl_pkey_export($key,$pem);$d=openssl_pkey_get_details($key);
  $pub="\x04".str_pad($d['ec']['x'],32,"\0",STR_PAD_LEFT).str_pad($d['ec']['y'],32,"\0",STR_PAD_LEFT);
  $k=['pem'=>$pem,'pub'=>self::b64u($pub)];update_option(self::OPT_KEYS,$k,false);return $k;
 }
 static function public_key_pem($raw65){return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$raw65),64,"\n")."-----END PUBLIC KEY-----\n";}
 /** DER ECDSA → r||s (64 byte) cho JWT ES256. */
 static function der_to_raw($der){
  $off=2;if(ord($der[1])&0x80)$off+=ord($der[1])&0x7f;
  $rl=ord($der[$off+1]);$r=substr($der,$off+2,$rl);$off+=2+$rl;$sl=ord($der[$off+1]);$s=substr($der,$off+2,$sl);
  $r=str_pad(ltrim($r,"\0"),32,"\0",STR_PAD_LEFT);$s=str_pad(ltrim($s,"\0"),32,"\0",STR_PAD_LEFT);return $r.$s;
 }
 static function vapid_header($endpoint){
  $k=self::keys();if(!$k)return '';
  $u=wp_parse_url($endpoint);$aud=$u['scheme'].'://'.$u['host'].(isset($u['port'])?':'.$u['port']:'');
  $sub='mailto:'.(is_email(get_option('admin_email'))?get_option('admin_email'):'admin@'.wp_parse_url(home_url(),PHP_URL_HOST));
  $jwt=self::b64u(wp_json_encode(['typ'=>'JWT','alg'=>'ES256'])).'.'.self::b64u(wp_json_encode(['aud'=>$aud,'exp'=>time()+12*3600,'sub'=>$sub]));
  if(!openssl_sign($jwt,$sig,$k['pem'],OPENSSL_ALGO_SHA256))return '';
  return 'vapid t='.$jwt.'.'.self::b64u(self::der_to_raw($sig)).', k='.$k['pub'];
 }
 static function hkdf($salt,$ikm,$info,$len){$prk=hash_hmac('sha256',$ikm,$salt,true);return substr(hash_hmac('sha256',$info."\x01",$prk,true),0,$len);}
 /** RFC 8291 aes128gcm. $eph/$salt chỉ dùng khi kiểm thử. */
 static function encrypt($payload,$p256dh_b64,$auth_b64,$eph=null,$salt=null){
  $ua_pub=self::b64u_dec($p256dh_b64);$auth=self::b64u_dec($auth_b64);
  if(strlen($ua_pub)!==65||strlen($auth)<16)return null;
  $eph=$eph?:openssl_pkey_new(['curve_name'=>'prime256v1','private_key_type'=>OPENSSL_KEYTYPE_EC]);
  $d=openssl_pkey_get_details($eph);$as_pub="\x04".str_pad($d['ec']['x'],32,"\0",STR_PAD_LEFT).str_pad($d['ec']['y'],32,"\0",STR_PAD_LEFT);
  $shared=openssl_pkey_derive(openssl_pkey_get_public(self::public_key_pem($ua_pub)),$eph,32);if($shared===false)return null;
  $ikm=self::hkdf($auth,$shared,"WebPush: info\0".$ua_pub.$as_pub,32);
  $salt=$salt?:random_bytes(16);
  $cek=self::hkdf($salt,$ikm,"Content-Encoding: aes128gcm\0",16);$nonce=self::hkdf($salt,$ikm,"Content-Encoding: nonce\0",12);
  $ct=openssl_encrypt($payload."\x02",'aes-128-gcm',$cek,OPENSSL_RAW_DATA,$nonce,$tag);if($ct===false)return null;
  return $salt.pack('N',4096).chr(65).$as_pub.$ct.$tag;
 }
 /** Gửi 1 thông báo tới 1 đăng ký. Trả về mã HTTP (201 = thành công). */
 static function send_one($sub,$data){
  $body=self::encrypt(wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$sub->p256dh,$sub->auth);
  $auth=self::vapid_header($sub->endpoint);if(!$body||!$auth)return 0;
  $r=wp_remote_post($sub->endpoint,['timeout'=>10,'headers'=>['TTL'=>'86400','Urgency'=>'normal','Content-Type'=>'application/octet-stream','Content-Encoding'=>'aes128gcm','Authorization'=>$auth],'body'=>$body]);
  $code=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
  $err=is_wp_error($r)?$r->get_error_message():($code>=300?trim(wp_strip_all_tags((string)wp_remote_retrieve_body($r))):'');
  global $wpdb;self::$last_error=$err;
  if(in_array($code,[404,410],true))$wpdb->delete(self::table(),['id'=>$sub->id]);
  elseif($code>=200&&$code<300)$wpdb->update(self::table(),['last_sent'=>current_time('mysql',true),'fails'=>0,'last_code'=>$code,'last_error'=>''],['id'=>$sub->id]);
  else $wpdb->query($wpdb->prepare('UPDATE '.self::table().' SET fails=fails+1,last_code=%d,last_error=%s WHERE id=%d',$code,mb_substr($err,0,190),$sub->id));
  return $code;
 }
 public static $last_error='';private static $pending=[];
 /** Gửi ngay khi trang đã trả về cho người dùng (không chờ WP-Cron); quá 60 thiết bị thì phần còn lại qua WP-Cron. */
 static function queue($ids,$data){
  $ids=array_values(array_unique(array_map('intval',$ids)));if(!$ids){self::log(($data['title']??'').' — không có thiết bị nhận',0);return 0;}
  $now=array_slice($ids,0,60);$later=array_slice($ids,60);
  $key=md5(wp_json_encode([$now,$data,microtime()]));set_transient('ndvn_pq_'.$key,1,900);
  self::$pending[]=[$now,$data,$key];
  // Dự phòng: nếu tiến trình bị ngắt trước khi gửi, WP-Cron sẽ gửi sau ~2 phút.
  wp_schedule_single_event(time()+120,'ndvn_push_fallback',[$now,$data,$key]);
  foreach(array_chunk($later,50) as $i=>$chunk)wp_schedule_single_event(time()+($i+1)*20,'ndvn_push_send_batch',[$chunk,$data]);
  if($later&&function_exists('spawn_cron'))spawn_cron();
  return count($ids);
 }
 static function flush(){
  if(!self::$pending)return;$jobs=self::$pending;self::$pending=[];
  if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();
  ignore_user_abort(true);@set_time_limit(60);
  foreach($jobs as $j){if(!get_transient('ndvn_pq_'.$j[2]))continue;delete_transient('ndvn_pq_'.$j[2]);self::send_batch($j[0],$j[1]);}
 }
 static function send_batch($ids,$data){
  global $wpdb;$ids=array_map('intval',(array)$ids);if(!$ids)return;
  $subs=$wpdb->get_results('SELECT * FROM '.self::table().' WHERE id IN ('.implode(',',$ids).') AND fails<20');
  $ok=0;$bad=0;foreach($subs as $s){$c=self::send_one($s,$data);if($c>=200&&$c<300)$ok++;else $bad++;}
  self::log(($data['title']??'').(!empty($data['body'])?' – '.$data['body']:''),count($subs),$ok,$bad);
 }
 /** Nhật ký 40 lần gửi gần nhất (để kiểm tra vì sao không nhận được). */
 static function log($title,$n,$ok=0,$bad=0){
  $l=get_option('ndvn_push_log',[]);if(!is_array($l))$l=[];
  array_unshift($l,['t'=>time(),'title'=>mb_substr(wp_strip_all_tags((string)$title),0,90),'n'=>(int)$n,'ok'=>(int)$ok,'bad'=>(int)$bad]);
  update_option('ndvn_push_log',array_slice($l,0,40),false);
 }
 static function msg($title,$body,$url,$tag='ndvn',$image=''){
  $dec=function($t){return html_entity_decode(wp_strip_all_tags((string)$t),ENT_QUOTES|ENT_HTML5,'UTF-8');}; /* fix-qa: không hiện &#8211; */
  $m=['title'=>$dec($title),'body'=>$dec($body),'url'=>esc_url_raw($url?:home_url('/')),'tag'=>$tag,'icon'=>plugins_url('assets/pwa/icon-192.png',dirname(__DIR__).'/nhadep-ai-core.php'),'badge'=>plugins_url('assets/pwa/badge-96.png',dirname(__DIR__).'/nhadep-ai-core.php')];
  if($image)$m['image']=esc_url_raw($image);return $m;
 }

 /* ---------------- Sự kiện ---------------- */
 static function on_status($new,$old,$post){
  if(!$post||$post->post_type!=='nd_property'||$new===$old)return;
  global $wpdb;$t=self::table();
  if($new==='pending'){ // Báo nhân sự có tin chờ duyệt.
   // Auto-review will decide in this same request: only notify staff when it leaves the listing for a human (ndvn_listing_needs_review).
   if(class_exists('NDVN_Auto_Review')&&!empty(NDVN_Auto_Review::opt()['on'])&&!user_can((int)$post->post_author,'edit_others_posts')&&!(is_admin()&&!wp_doing_ajax()&&current_user_can('edit_others_posts'))){}else{
   $ids=$wpdb->get_col("SELECT id FROM $t WHERE staff=1");
   self::queue($ids,self::msg('Tin mới chờ duyệt','“'.get_the_title($post).'”',class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('listings'):admin_url('edit.php?post_type=nd_property&post_status=pending'),'pending'));
  }}
  // fix-qa: tin phòng trọ tự ẩn/hiện lại → tối đa 1 thông báo "Tin mới" mỗi 7 ngày cho mỗi tin.
  $last=(int)get_post_meta($post->ID,'_ndvn_push_last',true);
  if($new==='publish'&&!get_post_meta($post->ID,'_ndvn_push_sent',true)&&(!$last||$last<time()-7*DAY_IN_SECONDS)){
   update_post_meta($post->ID,'_ndvn_push_last',time()); // Tin mới công khai → khách đăng ký phù hợp.
   update_post_meta($post->ID,'_ndvn_push_sent',time());
   $slugs=function($tax)use($post){$x=get_the_terms($post->ID,$tax);return ($x&&!is_wp_error($x))?wp_list_pluck($x,'slug'):[];};
   $loc=$slugs('nd_location');$tx=$slugs('nd_transaction');$ty=$slugs('nd_type');
   // Lọc chủ đề bằng PHP (chạy được trên mọi CSDL). Ô trống = theo dõi tất cả.
   $ok=function($topic,$vals){if($topic==='')return true;return (bool)array_intersect(explode(',',$topic),$vals);};
   $ids=[];foreach($wpdb->get_results("SELECT id,topic_location,topic_transaction,topic_type FROM $t WHERE staff=0 LIMIT 20000") as $s)if($ok($s->topic_location,$loc)&&$ok($s->topic_transaction,$tx)&&$ok($s->topic_type,$ty))$ids[]=(int)$s->id;
   $price=function_exists('nd_price')?nd_price($post->ID):'';$where=function_exists('nd_location_label')?nd_location_label($post->ID,''):'';
   self::queue($ids,self::msg('Tin mới: '.get_the_title($post),trim($price.($where?' · '.$where:'')),get_permalink($post),'listing-'.$post->ID,get_the_post_thumbnail_url($post,'medium_large')?:''));
  }
 }
 static function on_lead($lead_id,$property_id){
  global $wpdb;$ids=$wpdb->get_col('SELECT id FROM '.self::table().' WHERE staff=1');
  self::queue($ids,self::msg('Khách mới quan tâm','Tin: '.get_the_title($property_id),admin_url('edit.php?post_type=nd_lead'),'lead'));
 }
 static function on_notification($uid,$type,$title,$body,$url){
  global $wpdb;$ids=$wpdb->get_col($wpdb->prepare('SELECT id FROM '.self::table().' WHERE user_id=%d',$uid));
  self::queue($ids,self::msg($title,$body,$url?:home_url('/thong-bao/'),'n-'.$type));
 }

 /* ---------------- Đăng ký / huỷ ---------------- */
 static function clean_list($v){$out=[];foreach(explode(',',(string)$v) as $x){$x=sanitize_title($x);if($x!=='')$out[]=$x;}return implode(',',array_slice(array_unique($out),0,5));}
 static function ajax_subscribe(){
  check_ajax_referer('ndvn_push','nonce');
  $sub=json_decode(wp_unslash($_POST['sub']??''),true);
  $ep=is_array($sub)?(string)($sub['endpoint']??''):'';$p=(string)($sub['keys']['p256dh']??'');$a=(string)($sub['keys']['auth']??'');
  if(!preg_match('~^https://~',$ep)||strlen($ep)>1000||strlen(self::b64u_dec($p))!==65||strlen(self::b64u_dec($a))<16)wp_send_json_error('invalid',400);
  global $wpdb;$uid=get_current_user_id();
  $staff=$uid&&(current_user_can('manage_options')||(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::can('nd_review_listings')))?1:0;
  $row=['endpoint_hash'=>sha1($ep),'endpoint'=>$ep,'p256dh'=>$p,'auth'=>$a,'user_id'=>$uid,'staff'=>$staff,
   'topic_location'=>self::clean_list($_POST['loc']??''),'topic_transaction'=>self::clean_list($_POST['tx']??''),'topic_type'=>self::clean_list($_POST['type']??''),'created'=>current_time('mysql',true),'fails'=>0];
  $exists=$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::table().' WHERE endpoint_hash=%s',$row['endpoint_hash']));
  if($exists&&!empty($_POST['sync'])){unset($row['topic_location'],$row['topic_transaction'],$row['topic_type']);$was=(int)$wpdb->get_var($wpdb->prepare('SELECT staff FROM '.self::table().' WHERE id=%d',$exists));
   // Máy đã nhận thông báo quản lý thì giữ nguyên khi đăng nhập thử tài khoản khác (môi giới/chủ nhà) trên cùng điện thoại.
   if(!$uid||($was&&!$staff)){unset($row['user_id'],$row['staff']);}}
  if($exists){unset($row['created']);$wpdb->update(self::table(),$row,['id'=>$exists]);}else $wpdb->insert(self::table(),$row);
  $id=$exists?:$wpdb->insert_id;
  if(!empty($_POST['welcome'])){$s=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table().' WHERE id=%d',$id));if($s)self::send_one($s,self::msg('Đã bật thông báo NHADATVN.VN',$staff?'Bạn sẽ nhận tin chờ duyệt, khách liên hệ và thông báo tài khoản.':'Bạn sẽ nhận tin mới phù hợp ngay khi được đăng.',home_url('/'),'welcome'));}
  wp_send_json_success(['id'=>(int)$id,'staff'=>$staff]);
 }
 static function ajax_unsubscribe(){
  check_ajax_referer('ndvn_push','nonce');$ep=(string)wp_unslash($_POST['endpoint']??'');
  global $wpdb;if($ep)$wpdb->delete(self::table(),['endpoint_hash'=>sha1($ep)]);wp_send_json_success();
 }

 /* ---------------- Phục vụ manifest / SW / offline ---------------- */
 static function icon($f){return plugins_url('assets/pwa/'.$f,dirname(__DIR__).'/nhadep-ai-core.php');}
 static function serve(){
  $what=isset($_GET['ndvn-pwa'])?sanitize_key(wp_unslash($_GET['ndvn-pwa'])):'';if(!$what)return;
  nocache_headers();
  if($what==='manifest'){
   header('Content-Type: application/manifest+json; charset=utf-8');header('Cache-Control: public, max-age=86400');
   echo wp_json_encode(['name'=>'NHADATVN.VN – Mua bán, cho thuê nhà đất','short_name'=>'NHADATVN','description'=>'Tìm, đăng và quản lý tin nhà đất trên toàn quốc.','lang'=>'vi','start_url'=>home_url('/?source=pwa'),'scope'=>home_url('/'),'id'=>home_url('/'),'display'=>'standalone','background_color'=>'#ffffff','theme_color'=>'#0c243d','orientation'=>'portrait',
    'icons'=>[['src'=>self::icon('icon-192.png'),'sizes'=>'192x192','type'=>'image/png'],['src'=>self::icon('icon-512.png'),'sizes'=>'512x512','type'=>'image/png'],['src'=>self::icon('icon-maskable-512.png'),'sizes'=>'512x512','type'=>'image/png','purpose'=>'maskable']],
    'shortcuts'=>[['name'=>'Tìm nhà','url'=>home_url('/nha-dat/')],['name'=>'Đăng tin','url'=>home_url('/dang-tin/')],['name'=>'Trung tâm điều hành','url'=>home_url('/dieu-hanh/')]]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   exit;
  }
  if($what==='sw'){
   header('Content-Type: application/javascript; charset=utf-8');header('Service-Worker-Allowed: /');header('Cache-Control: no-cache');
   $offline=home_url('/?ndvn-pwa=offline');$v='ndvn-3531';
   echo "const V='$v',OFF=".wp_json_encode($offline).";\n";
   echo <<<'JS'
self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.add(OFF)).then(()=>self.skipWaiting()));});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()));});
self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);
 if(u.origin!==location.origin||/\/wp-(admin|login|json)|admin-ajax|preview=|ndvn-pwa=sw/.test(u.href))return;
 if(r.mode==='navigate'){e.respondWith(fetch(r).catch(()=>caches.match(OFF)));return;}
 if(/\/wp-(content|includes)\/.+\.(css|js|woff2?|png|jpe?g|webp|svg|gif)(\?|$)/.test(u.pathname+u.search)){
  e.respondWith(caches.open(V).then(c=>c.match(r).then(hit=>{const net=fetch(r).then(res=>{if(res.ok)c.put(r,res.clone());return res;}).catch(()=>hit);return hit||net;})));}
});
self.addEventListener('push',e=>{let d={};try{d=e.data?e.data.json():{};}catch(_){d={title:'NHADATVN.VN',body:e.data&&e.data.text()};}
 e.waitUntil(self.registration.showNotification(d.title||'NHADATVN.VN',{body:d.body||'',icon:d.icon,badge:d.badge,image:d.image,tag:d.tag,renotify:!!d.tag,data:{url:d.url||'/'},lang:'vi'}));});
self.addEventListener('notificationclick',e=>{e.notification.close();const url=(e.notification.data&&e.notification.data.url)||'/';
 e.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(ws=>{for(const w of ws){if(w.url===url&&'focus' in w)return w.focus();}return clients.openWindow(url);}));});
JS;
   exit;
  }
  if($what==='offline'){
   header('Content-Type: text/html; charset=utf-8');
   echo '<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mất kết nối – NHADATVN.VN</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;font:16px/1.5 system-ui,sans-serif;background:#f5f8fa;color:#132d42;text-align:center;padding:24px}img{width:96px;height:96px;border-radius:22px}h1{font-size:22px;margin:16px 0 6px}button{margin-top:16px;padding:12px 22px;border:0;border-radius:12px;background:#008e83;color:#fff;font-weight:700;font-size:16px}</style><div><img src="'.esc_url(self::icon('icon-192.png')).'" alt=""><h1>Bạn đang ngoại tuyến</h1><p>Kiểm tra kết nối mạng rồi thử lại.</p><button onclick="location.reload()">Thử lại</button></div></html>';
   exit;
  }
 }
 static function head(){
  echo '<link rel="manifest" href="'.esc_url(home_url('/?ndvn-pwa=manifest')).'">'."\n";
  echo '<meta name="theme-color" content="#0c243d"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="NHADATVN"><meta name="apple-mobile-web-app-status-bar-style" content="default">'."\n";
  echo '<link rel="apple-touch-icon" href="'.esc_url(self::icon('apple-touch-icon.png')).'">'."\n";
 }
 /** Chủ đề đăng ký lấy từ trang đang xem (danh sách đã lọc hoặc chi tiết tin). */
 static function page_topics(){
  $t=['loc'=>'','tx'=>'','type'=>'','label'=>'tin mới trên toàn quốc'];
  if(is_post_type_archive('nd_property')){
   $loc=sanitize_title(wp_unslash($_GET['nd_ward']??''))?:sanitize_title(wp_unslash($_GET['nd_location']??''));
   $t['loc']=$loc;$t['tx']=sanitize_title(wp_unslash($_GET['nd_transaction']??''));$t['type']=sanitize_title(wp_unslash($_GET['nd_type']??''));
  }elseif(is_singular('nd_property')){
   $id=get_queried_object_id();$x=get_the_terms($id,'nd_location');if($x&&!is_wp_error($x))foreach($x as $term)if(!(int)$term->parent)$t['loc']=$term->slug;
   $x=get_the_terms($id,'nd_transaction');if($x&&!is_wp_error($x))$t['tx']=$x[0]->slug;$x=get_the_terms($id,'nd_type');if($x&&!is_wp_error($x))$t['type']=$x[0]->slug;
  }
  $parts=[];foreach([['tx','nd_transaction'],['type','nd_type'],['loc','nd_location']] as $p)if($t[$p[0]]){$term=get_term_by('slug',$t[$p[0]],$p[1]);if($term&&!is_wp_error($term))$parts[]=($p[0]==='loc'?'tại ':'').$term->name;}
  if($parts)$t['label']='tin mới: '.implode(' ',$parts);
  return $t;
 }
 static function footer(){
  if(is_admin())return;$k=self::keys();if(!$k)return;
  $staff=is_user_logged_in()&&(current_user_can('manage_options')||(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::can('nd_review_listings')));
  $cfg=['sw'=>home_url('/?ndvn-pwa=sw'),'scope'=>home_url('/'),'ajax'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('ndvn_push'),'vapid'=>$k['pub'],'topics'=>self::page_topics(),'staff'=>$staff,'user'=>is_user_logged_in(),'uid'=>get_current_user_id(),'icon'=>self::icon('icon-192.png')];
  $f=dirname(__DIR__).'/assets/pwa/pwa.js';$css=dirname(__DIR__).'/assets/pwa/pwa.css';
  echo '<script>window.ndvnPWA='.wp_json_encode($cfg,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).';</script>';
  if(is_readable($css))echo '<link rel="stylesheet" href="'.esc_url(plugins_url('assets/pwa/pwa.css',dirname(__DIR__).'/nhadep-ai-core.php').'?v='.filemtime($css)).'">';
  if(is_readable($f))echo '<script src="'.esc_url(plugins_url('assets/pwa/pwa.js',dirname(__DIR__).'/nhadep-ai-core.php').'?v='.filemtime($f)).'" defer></script>';
 }

 /* ---------------- Trung tâm điều hành: thông báo hàng loạt ---------------- */
 static function tab(){
  if(!current_user_can('manage_options'))return;global $wpdb;$t=self::table();
  $total=(int)$wpdb->get_var("SELECT COUNT(*) FROM $t");$staff=(int)$wpdb->get_var("SELECT COUNT(*) FROM $t WHERE staff=1");$users=(int)$wpdb->get_var("SELECT COUNT(DISTINCT user_id) FROM $t WHERE user_id>0");
  if(isset($_GET['nd_push']))echo '<div class="ndvn-flash">Đã gửi tới '.absint($_GET['nd_push']).' thiết bị. Thông báo sẽ đến trong vài giây.</div>';
  echo '<div class="nd-ops-panel"><div class="ndvn-push-stats"><div><strong>'.$total.'</strong><span>Thiết bị đã bật</span></div><div><strong>'.$users.'</strong><span>Tài khoản</span></div><div><strong>'.$staff.'</strong><span>Nhân sự</span></div></div>';
  echo '<p class="ndvn-hint">Tự động: báo khách khi có tin mới đúng khu vực/nhu cầu họ theo dõi; báo nhân sự khi có tin chờ duyệt hoặc khách liên hệ; đẩy mọi thông báo tài khoản ra điện thoại. Bạn cũng bật thông báo cho chính mình bằng nút chuông ở góc màn hình.</p></div>';
  if(isset($_GET['nd_test'])){$res=json_decode(wp_unslash((string)get_transient('ndvn_push_test_'.get_current_user_id())),true)?:[];delete_transient('ndvn_push_test_'.get_current_user_id());
   if(!$res)echo '<div class="ndvn-flash" style="background:#fff3dc;color:#7a4d00">Chưa có thiết bị nào để gửi thử. Trên điện thoại: đăng nhập, bấm nút chuông “Bật thông báo”, chọn Cho phép.</div>';
   else{echo '<div class="nd-ops-panel"><h3>Kết quả gửi thử</h3><ul class="ndvn-push-res">';foreach($res as $x)echo '<li class="'.($x['code']>=200&&$x['code']<300?'ok':'bad').'"><b>'.esc_html($x['who']).'</b> · '.esc_html($x['host']).' → '.esc_html(self::explain($x['code'],$x['err'])).'</li>';echo '</ul></div>';}}
  $nonce=wp_nonce_field('ndvn_push_test','_wpnonce',true,false);
  echo '<div class="nd-ops-panel"><h3>Kiểm tra gửi thông báo</h3><p class="ndvn-hint">Gửi ngay một thông báo thử và xem kết quả từng thiết bị. Thông báo sẽ hiện trên điện thoại trong vài giây.</p><div class="ndvn-push-testbtns"><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_push_test"><input type="hidden" name="scope" value="me">'.$nonce.'<button class="ndvn-app-primary">Gửi thử tới thiết bị của tôi</button></form><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_push_test"><input type="hidden" name="scope" value="all">'.$nonce.'<button class="ndvn-act">Gửi thử tới tất cả thiết bị ('.$total.')</button></form></div>';
  $rows=$wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 50");
  if($rows){echo '<ul class="ndvn-push-devices">';foreach($rows as $d){$u=$d->user_id?get_userdata($d->user_id):null;
   echo '<li><b>'.esc_html($u?$u->display_name:'Khách (chưa đăng nhập)').'</b>'.($d->staff?' <span class="ndvn-chip ndvn-chip-publish">Nhân sự</span>':'').'<small>'.esc_html(self::host_label($d->endpoint)).' · bật '.esc_html(get_date_from_gmt($d->created,'d/m H:i')).' · '.($d->last_sent?'gửi được lần cuối '.esc_html(get_date_from_gmt($d->last_sent,'d/m H:i')):'chưa gửi lần nào').($d->fails?' · <span style="color:#b42318">lỗi '.(int)$d->fails.' lần ('.esc_html(self::explain((int)$d->last_code,$d->last_error)).')</span>':'').'</small></li>';}
   echo '</ul>';}
  echo '</div>';
  $lg=get_option('ndvn_push_log',[]);
  if(is_array($lg)&&$lg){echo '<div class="nd-ops-panel"><h3>Nhật ký gửi gần đây</h3><ul class="ndvn-push-devices">';foreach(array_slice($lg,0,15) as $x)echo '<li><b>'.esc_html($x['title']).'</b><small>'.esc_html(wp_date('d/m H:i',$x['t'])).' · '.($x['n']?(int)$x['ok'].'/'.(int)$x['n'].' thiết bị nhận'.($x['bad']?' · <span style="color:#b42318">'.(int)$x['bad'].' lỗi</span>':''):'<span style="color:#b42318">0 thiết bị</span>').'</small></li>';echo '</ul></div>';}
  echo '<div class="nd-ops-panel"><h3>Gửi thông báo hàng loạt</h3><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="ndvn-push-form"><input type="hidden" name="action" value="ndvn_push_broadcast">'.wp_nonce_field('ndvn_push_broadcast','_wpnonce',true,false);
  echo '<label>Tiêu đề<input name="title" maxlength="80" required placeholder="VD: 15 lô đất mới tại Bà Rịa tuần này"></label><label>Nội dung<textarea name="body" maxlength="180" rows="3" required placeholder="VD: Giá từ 900 triệu, sổ sẵn, xem ngay trên NHADATVN.VN"></textarea></label><label>Link mở khi bấm<input name="url" type="url" placeholder="'.esc_attr(home_url('/nha-dat/')).'"></label>';
  echo '<label>Gửi tới<select name="aud"><option value="all">Tất cả thiết bị ('.$total.')</option><option value="guests">Khách (không phải nhân sự)</option><option value="staff">Chỉ nhân sự ('.$staff.')</option></select></label><button type="submit" class="ndvn-app-primary">Gửi thông báo</button></form></div>';
 }
 static function host_label($ep){$h=(string)wp_parse_url($ep,PHP_URL_HOST);if(strpos($h,'fcm.googleapis.com')!==false)return 'Android / Chrome';if(strpos($h,'push.apple.com')!==false)return 'iPhone / Safari';if(strpos($h,'mozilla')!==false)return 'Firefox';if(strpos($h,'notify.windows')!==false)return 'Windows / Edge';return $h;}
 static function explain($code,$err){
  if($code>=200&&$code<300)return '✓ Đã gửi tới dịch vụ đẩy';
  if($code===0)return 'Máy chủ web không kết nối được dịch vụ đẩy'.($err?' ('.mb_substr($err,0,80).')':'').' – nhờ hosting mở kết nối HTTPS ra ngoài';
  if($code===403||$code===401)return 'Bị từ chối xác thực (VAPID) – thiết bị cần bật lại thông báo';
  if($code===404||$code===410)return 'Thiết bị đã hủy đăng ký – đã xóa khỏi danh sách';
  if($code===413)return 'Nội dung quá dài';if($code===429)return 'Gửi quá nhiều – thử lại sau';
  return 'Lỗi '.$code.($err?' – '.mb_substr($err,0,80):'');
 }
 /** Gửi thử đồng bộ & ghi lại kết quả để hiển thị. */
 static function test(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);check_admin_referer('ndvn_push_test');
  global $wpdb;$t=self::table();$uid=get_current_user_id();
  $subs=($_POST['scope']??'')==='all'?$wpdb->get_results("SELECT * FROM $t ORDER BY id DESC LIMIT 30"):$wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE user_id=%d",$uid));
  $res=[];foreach($subs as $s){$u=$s->user_id?get_userdata($s->user_id):null;$code=self::send_one($s,self::msg('Thông báo thử từ NHADATVN.VN','Nếu bạn thấy dòng này, thông báo điện thoại đã hoạt động ✓',home_url('/dieu-hanh/?nd_tab=push'),'test-'.time()));
   $res[]=['who'=>$u?$u->display_name:'Khách','host'=>self::host_label($s->endpoint),'code'=>$code,'err'=>self::$last_error];}
  set_transient('ndvn_push_test_'.$uid,wp_slash(wp_json_encode($res,JSON_UNESCAPED_UNICODE)),300);
  wp_safe_redirect(add_query_arg('nd_test','1',NhaDep_AI_Operations::page_url('push')));exit;
 }
 static function broadcast(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);check_admin_referer('ndvn_push_broadcast');
  global $wpdb;$t=self::table();$aud=sanitize_key($_POST['aud']??'all');
  $where=$aud==='staff'?'WHERE staff=1':($aud==='guests'?'WHERE staff=0':'');
  $ids=$wpdb->get_col("SELECT id FROM $t $where");
  $url=esc_url_raw(wp_unslash($_POST['url']??''));if($url&&wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST))$url=home_url('/');
  $n=self::queue($ids,self::msg(sanitize_text_field(wp_unslash($_POST['title']??'')),sanitize_text_field(wp_unslash($_POST['body']??'')),$url?:home_url('/'),'broadcast-'.time()));
  wp_safe_redirect(add_query_arg('nd_push',$n,NhaDep_AI_Operations::page_url('push')));exit; // gửi ngay ở shutdown
 }
}
NDVN_PWA_Push::boot();
