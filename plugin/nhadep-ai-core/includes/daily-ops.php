<?php
/**
 * 3.22 Daily operations (WP-cron, ~06:00 Asia/Ho_Chi_Minh) + one morning digest for admins (~06:30).
 * Rule-based jobs that do not need AI:
 *  1. Unanswered leads (>24h, status new) → remind the listing owner (consignments → admins).
 *  2. Listing quality tips for listings published in the last 24h (once per listing).
 *  3. Paid plans expiring within 5 days → renew reminder (once per period).
 *  4. Admin digest: new listings/users/leads, unanswered leads, returned listings, pending orders,
 *     consignments, invites, buyer requests, security (new admins, updates), HTTPS certificate.
 *  5. IndexNow: ping Bing/Yandex/Seznam/Naver when listings are published or updated.
 * Every reminder is an in-site notification (+ web push when the user enabled it). Nothing is sent by Zalo/SMS.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Daily_Ops {
 const HOOK='ndvn_daily_ops';
 const DIGEST='ndvn_daily_digest';
 const LAST='ndvn_daily_last';
 const INDEXNOW_KEY='ndvn_indexnow_key';

 static function boot(){
  add_action('init',[__CLASS__,'schedule']);
  add_action(self::HOOK,[__CLASS__,'run']);
  add_action(self::DIGEST,[__CLASS__,'digest']);
  // security counters
  add_action('wp_login_failed',[__CLASS__,'count_fail']);
  add_action('ndvn_login_failed',[__CLASS__,'count_fail']);
  add_action('user_register',function($uid){if(!empty($_SERVER['REMOTE_ADDR']))update_user_meta($uid,'_ndvn_reg_ip',md5(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])).wp_salt()));});
  // IndexNow
  add_action('init',[__CLASS__,'indexnow_key_file'],1);
  add_action('transition_post_status',[__CLASS__,'indexnow_queue'],50,3);
  add_action('ndvn_indexnow_flush',[__CLASS__,'indexnow_flush']);
 }
 /** Next local time H:i in the site timezone, as a UTC timestamp. */
 static function next_at($hm){$tz=wp_timezone();$d=new DateTime('today '.$hm,$tz);if($d->getTimestamp()<=time())$d->modify('+1 day');return $d->getTimestamp();}
 static function schedule(){
  if(!wp_next_scheduled(self::HOOK))wp_schedule_event(self::next_at('06:00'),'daily',self::HOOK);
  if(!wp_next_scheduled(self::DIGEST))wp_schedule_event(self::next_at('06:30'),'daily',self::DIGEST);
  if(!get_option(self::INDEXNOW_KEY))self::indexnow_key();
 }
 static function notify($uid,$type,$title,$body,$url=''){if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)$uid,$type,$title,$body,$url);}
 static function admins(){return array_map('intval',get_users(['role'=>'administrator','fields'=>'ID']));}
 static function ops_url($tab){return class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url($tab):admin_url();}

 /* ---------- 06:00 jobs ---------- */
 static function run(){
  $r=['at'=>time()];
  $r['leads']=self::unanswered_leads();
  $r['tips']=self::quality_tips();
  $r['renew']=self::renew_reminders();
  if(wp_date('N')==='1')$r['buyers']=self::buyers_for_brokers();   // Monday
  if(wp_date('j')==='1')$r['newsletter']=self::market_newsletter(); // 1st of month
  update_option(self::LAST,$r,false);
  return $r;
 }
 /** Leads still "new" after 24h. One reminder per lead. */
 static function unanswered_leads(){
  $ids=get_posts(['post_type'=>'nd_lead','post_status'=>'any','posts_per_page'=>300,'fields'=>'ids','no_found_rows'=>true,
   'date_query'=>[['before'=>gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS),'after'=>gmdate('Y-m-d H:i:s',time()-14*DAY_IN_SECONDS),'column'=>'post_date_gmt']],
   'meta_query'=>['relation'=>'AND',['relation'=>'OR',['key'=>'_nd_lead_status','compare'=>'NOT EXISTS'],['key'=>'_nd_lead_status','value'=>['','new'],'compare'=>'IN']],['key'=>'_ndvn_lead_nudged','compare'=>'NOT EXISTS']]]);
  $per=[];$admin=[];
  foreach($ids as $l){$p=(int)get_post_meta($l,'_nd_property',true);if(!$p||get_post_type($p)!=='nd_property')continue;update_post_meta($l,'_ndvn_lead_nudged',time());
   if(class_exists('NDVN_Consign')&&NDVN_Consign::active(NDVN_Consign::get($p)))$admin[]=$p;else $per[(int)get_post_field('post_author',$p)][]=$p;}
  foreach($per as $u=>$ps)self::notify($u,'lead','📞 '.count($ps).' khách đang chờ bạn gọi lại','Khách để lại số từ hơn 24 giờ trước cho “'.get_the_title($ps[0]).'”'.(count($ps)>1?' và '.(count($ps)-1).' tin khác':'').'. Gọi sớm để không mất khách.',home_url('/quan-ly-moi-gioi/'));
  if($admin)foreach(self::admins() as $a)self::notify($a,'lead','📞 '.count($admin).' khách ký gửi chưa được gọi lại','“'.get_the_title($admin[0]).'”'.(count($admin)>1?' và '.(count($admin)-1).' căn khác':'').' – gọi khách hôm nay.',self::ops_url('consign'));
  return count($ids);
 }
 /** Concrete improvement tips for listings published in the last 24h. */
 static function quality_tips(){
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','no_found_rows'=>true,
   'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS),'column'=>'post_date_gmt']],'meta_query'=>[['key'=>'_ndvn_tips_sent','compare'=>'NOT EXISTS']]]);$n=0;
  foreach($ids as $id){update_post_meta($id,'_ndvn_tips_sent',time());$t=[];
   $imgs=array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[])))));
   if(count($imgs)<3)$t[]='thêm ảnh (đang có '.count($imgs).', nên từ 5 ảnh)';
   $desc=trim(wp_strip_all_tags((string)get_post_field('post_content',$id)));if(mb_strlen($desc)<200)$t[]='viết mô tả chi tiết hơn (đường vào, pháp lý, tiện ích)';
   if(!(float)get_post_meta($id,'_nd_width',true)&&!(float)get_post_meta($id,'_nd_frontage',true))$t[]='nhập chiều ngang/mặt tiền';
   if(get_post_meta($id,'_nd_lat',true)==='')$t[]='ghim vị trí trên bản đồ';
   $type=wp_get_post_terms($id,'nd_type',['fields'=>'slugs']);if(!is_wp_error($type)&&array_intersect((array)$type,['nha-rieng','nha-mat-pho','biet-thu'])&&!get_post_meta($id,'_nd_house_state',true))$t[]='chọn hiện trạng nhà và số tầng (để định giá chính xác)';
   if(!$t)continue;$n++;
   self::notify((int)get_post_field('post_author',$id),'listing','💡 Gợi ý để tin được xem nhiều hơn','“'.get_the_title($id).'”: '.implode('; ',array_slice($t,0,3)).'.',add_query_arg('nd_edit',$id,home_url('/sua-tin/')));}
  return $n;
 }
 /** Paid plans ending within 5 days. */
 static function renew_reminders(){
  $soon=time()+5*DAY_IN_SECONDS;$users=get_users(['meta_key'=>'_ndvn_tier_until','meta_value'=>[time(),$soon],'meta_compare'=>'BETWEEN','meta_type'=>'NUMERIC','fields'=>'ID','number'=>500]);$n=0;
  foreach($users as $u){$until=(int)get_user_meta($u,'_ndvn_tier_until',true);if((int)get_user_meta($u,'_ndvn_renew_nudged',true)===$until)continue;update_user_meta($u,'_ndvn_renew_nudged',$until);$n++;
   self::notify($u,'billing','⏳ Gói của bạn hết hạn ngày '.wp_date('d/m',$until),'Gia hạn để tin tiếp tục được ưu tiên hiển thị và giữ lượt đẩy, làm mới. Gia hạn sớm được cộng dồn thời gian.',home_url('/goi-thuong-mai/'));}
  return $n;
 }


 /* ---------- weekly: "khách đang tìm" for brokers ---------- */
 static function buyers_for_brokers(){
  if(!post_type_exists('ndvn_buyer_request'))return 0;
  $reqs=get_posts(['post_type'=>'ndvn_buyer_request','post_status'=>'publish','posts_per_page'=>500,'fields'=>'ids','no_found_rows'=>true,'meta_query'=>[['key'=>'_ndvn_req_status','value'=>'active']]]);if(!$reqs)return 0;
  $R=[];foreach($reqs as $q)$R[]=['ward'=>(int)get_post_meta($q,'_ndvn_req_ward',true),'prov'=>(int)get_post_meta($q,'_ndvn_req_province',true),'type'=>(int)get_post_meta($q,'_ndvn_req_type',true),'author'=>(int)get_post_field('post_author',$q)];
  $lst=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>2000,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-120*DAY_IN_SECONDS),'column'=>'post_modified_gmt']]]);
  $by=[];foreach($lst as $id){$a=(int)get_post_field('post_author',$id);$locs=wp_get_post_terms($id,'nd_location',['fields'=>'ids']);$ty=wp_get_post_terms($id,'nd_type',['fields'=>'ids']);
   foreach($R as $i=>$q){if($q['author']===$a)continue;$okl=$q['ward']?in_array($q['ward'],(array)$locs,true):($q['prov']&&in_array($q['prov'],(array)$locs,true));$okt=!$q['type']||in_array($q['type'],(array)$ty,true);if($okl&&$okt)$by[$a][$i]=1;}}
  $n=0;foreach($by as $a=>$set){$c=count($set);if(!$c||user_can($a,'manage_options'))continue;$n++;
   self::notify($a,'crm','👥 '.$c.' khách đang tìm loại nhà bạn có','Có '.$c.' nhu cầu mua/thuê đang mở phù hợp khu vực và loại nhà trong tin của bạn. Xem và gửi đề xuất ngay.',home_url('/khach-dang-tim/'));}
  return $n;
 }
 /* ---------- monthly market newsletter for posters ---------- */
 static function median($a){sort($a);$n=count($a);if(!$n)return 0;return $n%2?$a[intdiv($n,2)]:($a[$n/2-1]+$a[$n/2])/2;}
 static function ward_stats($ward,$from,$to){
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>1000,'fields'=>'ids','no_found_rows'=>true,'tax_query'=>[['taxonomy'=>'nd_location','field'=>'term_id','terms'=>[$ward]],['taxonomy'=>'nd_transaction','field'=>'slug','terms'=>['ban']]],'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',$from),'before'=>gmdate('Y-m-d H:i:s',$to+60),'column'=>'post_date_gmt']]]);
  $u=[];foreach($ids as $id){$p=(float)get_post_meta($id,'_nd_price',true);$a=(float)get_post_meta($id,'_nd_area',true);if($p>0&&$a>=12)$u[]=$p/$a;}
  return ['n'=>count($ids),'median'=>self::median($u),'k'=>count($u)];
 }
 static function market_newsletter(){
  $lst=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>3000,'fields'=>'ids','no_found_rows'=>true]);$main=[];
  foreach($lst as $id){$a=(int)get_post_field('post_author',$id);foreach((array)wp_get_post_terms($id,'nd_location',['fields'=>'all']) as $t){if(is_object($t)&&$t->parent){$main[$a][$t->term_id]=($main[$a][$t->term_id]??0)+1;}}}
  $cache=[];$n=0;$now=time();
  foreach($main as $a=>$w){if(user_can($a,'manage_options'))continue;arsort($w);$ward=(int)array_key_first($w);if(!$ward)continue;
   if(!isset($cache[$ward]))$cache[$ward]=[self::ward_stats($ward,$now-30*DAY_IN_SECONDS,$now),self::ward_stats($ward,$now-60*DAY_IN_SECONDS,$now-30*DAY_IN_SECONDS)];
   [$cur,$prev]=$cache[$ward];$t=get_term($ward,'nd_location');$name=$t&&!is_wp_error($t)?$t->name:'khu vực của bạn';
   $msg=$cur['n'].' tin bán mới tại '.$name.' trong 30 ngày qua'.($prev['n']?' (tháng trước '.$prev['n'].')':'').'.';
   if($cur['k']>=3){$msg.=' Giá chào trung vị khoảng '.round($cur['median']/1e6,1).' triệu/m²';if($prev['k']>=3&&$prev['median']>0){$d=($cur['median']/$prev['median']-1)*100;$msg.=' ('.($d>=0?'+':'').round($d).'% so với tháng trước)';}$msg.='.';}
   $msg.=' Giá rao trên NHADATVN, không phải giá giao dịch.';
   self::notify($a,'crm','📰 Bản tin thị trường tháng '.wp_date('m/Y'),$msg,add_query_arg(['nd_m_ward'=>$ward],home_url('/thi-truong-bat-dong-san/')));$n++;}
  return $n;
 }
 /* ---------- security counters ---------- */
 static function count_fail(){$k='ndvn_fail_'.wp_date('Ymd');set_transient($k,(int)get_transient($k)+1,2*DAY_IN_SECONDS);}
 static function security(){
  $since=gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS);$o=['failed'=>(int)get_transient('ndvn_fail_'.wp_date('Ymd',time()-DAY_IN_SECONDS))+(int)get_transient('ndvn_fail_'.wp_date('Ymd'))];
  $new=get_users(['date_query'=>[['after'=>$since,'column'=>'user_registered']],'fields'=>'ID','number'=>2000]);$ips=[];foreach($new as $u){$ip=(string)get_user_meta($u,'_ndvn_reg_ip',true);if($ip)$ips[$ip]=($ips[$ip]??0)+1;}
  $o['same_ip']=$ips?max($ips):0;
  $o['flood']=0;foreach($new as $u){$c=(new WP_Query(['post_type'=>'nd_property','author'=>$u,'post_status'=>'any','posts_per_page'=>1,'fields'=>'ids']))->found_posts;if($c>=10)$o['flood']++;}
  $o['risky_photos']=0;if(class_exists('NDVN_Photo_Redact'))foreach(get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>$since,'column'=>'post_modified_gmt']]]) as $id){foreach(NDVN_Photo_Redact::images($id) as $a)if(NDVN_Photo_Redact::risky($a)){$o['risky_photos']++;break;}}
  return $o;
 }
 /* ---------- 06:30 digest ---------- */
 static function count_posts($type,$args=[]){$q=new WP_Query(array_merge(['post_type'=>$type,'post_status'=>'any','posts_per_page'=>1,'fields'=>'ids'],$args));return (int)$q->found_posts;}
 static function data(){
  $since=gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS);$d=[];
  $d['new_listings']=self::count_posts('nd_property',['post_status'=>'publish','date_query'=>[['after'=>$since,'column'=>'post_date_gmt']]]);
  $d['live_listings']=(int)wp_count_posts('nd_property')->publish;
  $d['pending']=(int)wp_count_posts('nd_property')->pending;
  $d['returned']=self::count_posts('nd_property',['post_status'=>'draft','meta_query'=>[['key'=>'_nd_reject_at','value'=>$since,'compare'=>'>=','type'=>'DATETIME']]]);
  $d['new_users']=count(get_users(['date_query'=>[['after'=>$since,'column'=>'user_registered']],'fields'=>'ID','number'=>1000]));
  $d['new_leads']=self::count_posts('nd_lead',['date_query'=>[['after'=>$since,'column'=>'post_date_gmt']]]);
  $d['unanswered']=self::count_posts('nd_lead',['date_query'=>[['before'=>gmdate('Y-m-d H:i:s',time()-DAY_IN_SECONDS),'after'=>gmdate('Y-m-d H:i:s',time()-14*DAY_IN_SECONDS),'column'=>'post_date_gmt']],'meta_query'=>[['relation'=>'OR',['key'=>'_nd_lead_status','compare'=>'NOT EXISTS'],['key'=>'_nd_lead_status','value'=>['','new'],'compare'=>'IN']]]]);
  $d['requests']=self::count_posts('ndvn_buyer_request',['post_status'=>'publish','meta_query'=>[['key'=>'_ndvn_req_status','value'=>'active']]]);
  $d['orders_pending']=0;foreach(['nd_membership_order'=>['_nd_member_status','pending'],'ndvn_lead_order'=>['_ndvn_lead_order_status','pending']] as $t=>$m)if(post_type_exists($t))$d['orders_pending']+=self::count_posts($t,['meta_query'=>[['key'=>$m[0],'value'=>$m[1]]],'date_query'=>[['before'=>$since,'column'=>'post_date_gmt']]]);
  $kg=['active'=>0,'expiring'=>0,'expected'=>0];if(class_exists('NDVN_Consign'))foreach(get_posts(['post_type'=>'nd_property','post_status'=>'any','posts_per_page'=>300,'fields'=>'ids','meta_key'=>NDVN_Consign::META]) as $id){$k=NDVN_Consign::get($id);if(!NDVN_Consign::active($k))continue;$kg['active']++;$kg['expected']+=NDVN_Consign::expected($id,$k);if((int)$k['until']<time()+7*DAY_IN_SECONDS)$kg['expiring']++;}
  $d['consign']=$kg;
  $inv=class_exists('NDVN_Broker_Assist')?NDVN_Broker_Assist::invites():[];$d['invites_new']=count(array_filter($inv,function($x){return ($x['status']??'')==='new';}));
  $d['new_admins']=count(get_users(['role'=>'administrator','date_query'=>[['after'=>$since,'column'=>'user_registered']],'fields'=>'ID']));
  $up=get_site_transient('update_plugins');$d['plugin_updates']=is_object($up)&&!empty($up->response)?count($up->response):0;
  $core=get_site_transient('update_core');$d['core_update']=is_object($core)&&!empty($core->updates)&&isset($core->updates[0]->response)&&$core->updates[0]->response==='upgrade';
  $d['ssl_days']=self::ssl_days();
  $d['security']=self::security();
  $d['jobs']=get_option(self::LAST,[]);
  return $d;
 }
 /** Days until the HTTPS certificate of this site expires (null if unknown). */
 static function ssl_days(){
  $c=get_transient('ndvn_ssl_days');if($c!==false)return $c==='x'?null:(int)$c;
  $host=wp_parse_url(home_url(),PHP_URL_HOST);$days=null;
  if($host&&function_exists('stream_socket_client')&&function_exists('openssl_x509_parse')){
   $ctx=stream_context_create(['ssl'=>['capture_peer_cert'=>true,'verify_peer'=>false,'verify_peer_name'=>false,'SNI_enabled'=>true,'peer_name'=>$host]]);
   $s=@stream_socket_client('ssl://'.$host.':443',$e,$es,8,STREAM_CLIENT_CONNECT,$ctx);
   if($s){$p=stream_context_get_params($s);$cert=$p['options']['ssl']['peer_certificate']??null;if($cert){$i=openssl_x509_parse($cert);if(!empty($i['validTo_time_t']))$days=(int)floor(($i['validTo_time_t']-time())/DAY_IN_SECONDS);}fclose($s);}
  }
  set_transient('ndvn_ssl_days',$days===null?'x':(string)$days,12*HOUR_IN_SECONDS);return $days;
 }
 static function digest_text($d){
  $L=[];$L[]='Hôm qua: '.$d['new_listings'].' tin mới · '.$d['new_users'].' tài khoản mới · '.$d['new_leads'].' khách để lại số.';
  $todo=[];
  if($d['unanswered'])$todo[]=$d['unanswered'].' khách chưa được gọi lại';
  if($d['pending'])$todo[]=$d['pending'].' tin chờ duyệt';
  if($d['orders_pending'])$todo[]=$d['orders_pending'].' đơn thanh toán chờ đối soát >24h';
  if($d['consign']['expiring'])$todo[]=$d['consign']['expiring'].' căn ký gửi sắp hết hạn';
  if($d['invites_new'])$todo[]=$d['invites_new'].' môi giới chưa mời';
  if($d['returned'])$todo[]=$d['returned'].' tin bị trả về (khách đang vướng)';
  if($todo)$L[]='Cần làm: '.implode(' · ',$todo).'.';
  if($d['consign']['active'])$L[]='Ký gửi: '.$d['consign']['active'].' căn · HH dự kiến '.(class_exists('NDVN_Consign')?NDVN_Consign::money($d['consign']['expected']):'').'.';
  $warn=[];if($d['new_admins'])$warn[]='⚠️ '.$d['new_admins'].' tài khoản quản trị MỚI – kiểm tra ngay';if($d['plugin_updates'])$warn[]=$d['plugin_updates'].' plugin cần cập nhật';if($d['core_update'])$warn[]='WordPress có bản mới';if($d['ssl_days']!==null&&$d['ssl_days']<21)$warn[]='chứng chỉ https còn '.$d['ssl_days'].' ngày';
  $sec=$d['security']??[];if(($sec['failed']??0)>=20)$warn[]=$sec['failed'].' lần đăng nhập sai (có thể bị dò mật khẩu)';if(($sec['same_ip']??0)>=4)$warn[]=$sec['same_ip'].' tài khoản mới cùng một nơi đăng ký (nghi tài khoản ảo)';if(($sec['flood']??0))$warn[]=$sec['flood'].' tài khoản mới đăng ≥10 tin trong ngày';if(($sec['risky_photos']??0))$warn[]=$sec['risky_photos'].' tin có ảnh giống giấy tờ chưa che thông tin';
  if($warn)$L[]='Kỹ thuật: '.implode(' · ',$warn).'.';
  return implode(' ',$L);
 }
 static function digest(){
  $d=self::data();$t=self::digest_text($d);update_option('ndvn_daily_digest_last',['at'=>time(),'text'=>$t,'data'=>$d],false);
  foreach(self::admins() as $a)self::notify($a,'crm','☀️ Báo cáo sáng '.wp_date('d/m'),$t,self::ops_url('overview'));
  return $t;
 }

 /* ---------- IndexNow (Bing, Yandex, Seznam, Naver…) ---------- */
 static function indexnow_key(){$k=get_option(self::INDEXNOW_KEY);if(!$k||!preg_match('/^[a-f0-9]{32}$/',$k)){$k=md5(wp_generate_password(32,false).home_url());update_option(self::INDEXNOW_KEY,$k,false);}return $k;}
 /** Serve /{key}.txt so search engines can verify ownership. */
 static function indexnow_key_file(){
  $path=trim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');$k=get_option(self::INDEXNOW_KEY);
  if($k&&$path===$k.'.txt'){header('Content-Type: text/plain; charset=utf-8');echo $k;exit;}
 }
 static function indexnow_queue($new,$old,$post){
  if($post->post_type!=='nd_property'&&$post->post_type!=='post'&&$post->post_type!=='page')return;
  if($new!=='publish'&&$old!=='publish')return; // published, updated, or unpublished
  $q=get_option('ndvn_indexnow_q',[]);$q=is_array($q)?$q:[];$u=get_permalink($post);if(!$u)return;$q[$u]=1;
  update_option('ndvn_indexnow_q',array_slice($q,-500,null,true),false);
  if(!wp_next_scheduled('ndvn_indexnow_flush'))wp_schedule_single_event(time()+120,'ndvn_indexnow_flush');
 }
 static function indexnow_flush(){
  $q=get_option('ndvn_indexnow_q',[]);if(!is_array($q)||!$q)return;delete_option('ndvn_indexnow_q');
  $host=wp_parse_url(home_url(),PHP_URL_HOST);if(!$host||in_array($host,['localhost','127.0.0.1'],true))return;
  $k=self::indexnow_key();
  $r=wp_remote_post('https://api.indexnow.org/indexnow',['timeout'=>15,'headers'=>['Content-Type'=>'application/json; charset=utf-8'],'body'=>wp_json_encode(['host'=>$host,'key'=>$k,'keyLocation'=>home_url('/'.$k.'.txt'),'urlList'=>array_slice(array_keys($q),0,500)])]);
  update_option('ndvn_indexnow_last',['at'=>time(),'n'=>count($q),'code'=>is_wp_error($r)?$r->get_error_message():wp_remote_retrieve_response_code($r)],false);
 }
}
NDVN_Daily_Ops::boot();
