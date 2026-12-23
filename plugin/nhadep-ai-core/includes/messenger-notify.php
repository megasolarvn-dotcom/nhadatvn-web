<?php
/**
 * 3.37 Thông báo qua Messenger (Fanpage NHADATVN gửi cho người dùng đã tự bật).
 * - Người dùng: trang Thông báo → "Nhận thông báo qua Messenger" → mở m.me/<Trang>?ref=<mã> → bấm Bắt đầu.
 *   Web nhận webhook (referral/postback hoặc tin nhắn chứa mã dự phòng) và gắn PSID vào tài khoản.
 * - Mọi NhaDep_AI_Notifications::add() đều phát nd_notification_added → gửi kèm qua Messenger
 *   (trong 24h tương tác: RESPONSE; ngoài 24h: MESSAGE_TAG ACCOUNT_UPDATE). Tối đa 30 tin/người/ngày.
 * - Người dùng gõ "TẮT" trong Messenger hoặc bấm Tắt trên web để ngừng.
 * Dùng App Secret + token Trang đã có ở tab Fanpage (NDVN_FB_Page). Không lưu nội dung tin nhắn người dùng.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Messenger {
 const OPT='ndvn_msgr'; const UM='_ndvn_msgr'; const PEND='_ndvn_msgr_pend'; const DAY_MAX=30;
 static $queue=[];

 static function boot(){
  add_action('rest_api_init',function(){register_rest_route('ndvn/v1','/messenger',[
   ['methods'=>'GET','callback'=>[__CLASS__,'verify'],'permission_callback'=>'__return_true'],
   ['methods'=>'POST','callback'=>[__CLASS__,'webhook'],'permission_callback'=>'__return_true']]);});
  add_action('nd_notification_added',[__CLASS__,'queue'],20,5);
  add_action('shutdown',[__CLASS__,'flush'],5);
  add_filter('do_shortcode_tag',[__CLASS__,'inject'],20,2);
  foreach(['off','test','later'] as $a)add_action('admin_post_ndvn_msgr_'.$a,[__CLASS__,'act_'.$a]);
  foreach(['save','activate'] as $a)add_action('admin_post_ndvn_msgr_'.$a,[__CLASS__,'adm_'.$a]);
  add_filter('ndvn_ops_tabs',function($t){$t['messenger']='Messenger';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['messenger']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['messenger']='format-chat';return $s;});
  add_action('ndvn_ops_tab_messenger',[__CLASS__,'tab']);
 }
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];$o+=['on'=>0,'page'=>'','verify'=>'','log'=>[]];
  if($o['verify']===''){$o['verify']=wp_generate_password(32,false);update_option(self::OPT,$o,false);}return $o;}
 static function put($o){$o['log']=array_slice((array)$o['log'],-30);update_option(self::OPT,$o,false);}
 static function log($m){$o=self::o();$o['log'][]=wp_date('d/m H:i').' '.sanitize_text_field($m);self::put($o);}
 static function fb(){return class_exists('NDVN_FB_Page')?NDVN_FB_Page::o():['secret'=>'','pages'=>[]];}
 static function token(){$o=self::o();$f=self::fb();return (string)($f['pages'][$o['page']]['token']??'');}
 static function ready(){$o=self::o();return !empty($o['on'])&&$o['page']!==''&&self::token()!=='';}
 static function linked($uid){$m=get_user_meta($uid,self::UM,true);return is_array($m)&&!empty($m['psid'])?$m:null;}

 /* ---------- webhook ---------- */
 static function verify(){
  $o=self::o();
  if(($_GET['hub_mode']??'')==='subscribe'&&hash_equals($o['verify'],(string)wp_unslash($_GET['hub_verify_token']??''))){
   header('Content-Type: text/plain; charset=utf-8');echo preg_replace('/[^A-Za-z0-9_\-]/','',(string)wp_unslash($_GET['hub_challenge']??''));exit;}
  return new WP_REST_Response(['ok'=>false],403);
 }
 static function webhook(WP_REST_Request $r){
  $raw=$r->get_body();$f=self::fb();$sig=(string)$r->get_header('x_hub_signature_256');
  if(empty($f['secret'])||!$sig||!hash_equals('sha256='.hash_hmac('sha256',$raw,$f['secret']),$sig))return new WP_REST_Response(['ok'=>false],403);
  $j=json_decode($raw,true);$o=self::o();
  if(is_array($j)&&($j['object']??'')==='page')foreach((array)($j['entry']??[]) as $e){
   if((string)($e['id']??'')!==(string)$o['page'])continue;
   foreach((array)($e['messaging']??[]) as $m)self::handle(is_array($m)?$m:[]);
  }
  return new WP_REST_Response(['ok'=>true],200);
 }
 static function handle($m){
  $psid=preg_replace('/\D/','',(string)($m['sender']['id']??''));if($psid==='')return;
  if(!empty($m['message']['is_echo']))return;
  $ref=(string)($m['referral']['ref']??$m['postback']['referral']['ref']??'');
  $text=trim((string)($m['message']['text']??''));
  $uid=self::uid_by_psid($psid);
  if($uid){$x=self::linked($uid);$x['last']=time();update_user_meta($uid,self::UM,$x);}
  if($uid&&$text!==''&&preg_match('/^(tắt|tat|stop|huỷ|hủy|huy)\b/iu',$text)){
   delete_user_meta($uid,self::UM);self::send_raw($psid,'Đã tắt thông báo NHADATVN qua Messenger. Bật lại bất cứ lúc nào ở trang Thông báo trên nhadatvn.vn.',true);return;}
  $target=0;
  if($ref!==''&&preg_match('/^[A-Za-z0-9]{20,40}$/',$ref))$target=(int)get_transient('ndvn_msgr_r_'.$ref);
  elseif($text!==''&&preg_match('/\b(ND[A-Z0-9]{6})\b/i',$text,$c)){
   $k='ndvn_msgr_try_'.$psid;$n=(int)get_transient($k);if($n>=5)return;set_transient($k,$n+1,HOUR_IN_SECONDS);
   $target=(int)get_transient('ndvn_msgr_c_'.strtoupper($c[1]));
   if(!$target){self::send_raw($psid,'Mã kết nối không đúng hoặc đã hết hạn. Vui lòng mở lại trang Thông báo trên nhadatvn.vn để lấy mã mới.',true);return;}
  }
  if($target&&get_userdata($target))self::link($target,$psid);
 }
 static function uid_by_psid($psid){
  $o=self::o();$u=get_users(['meta_key'=>self::UM.'_psid','meta_value'=>$o['page'].':'.$psid,'number'=>1,'fields'=>'ID']);return $u?(int)$u[0]:0;}
 static function link($uid,$psid){
  $o=self::o();
  foreach(get_users(['meta_key'=>self::UM.'_psid','meta_value'=>$o['page'].':'.$psid,'fields'=>'ID']) as $old)if((int)$old!==$uid){delete_user_meta((int)$old,self::UM);delete_user_meta((int)$old,self::UM.'_psid');}
  update_user_meta($uid,self::UM,['psid'=>$psid,'page'=>$o['page'],'at'=>time(),'last'=>time()]);
  update_user_meta($uid,self::UM.'_psid',$o['page'].':'.$psid);
  $p=get_user_meta($uid,self::PEND,true);if(is_array($p)){delete_transient('ndvn_msgr_r_'.($p['t']??''));delete_transient('ndvn_msgr_c_'.($p['c']??''));}
  delete_user_meta($uid,self::PEND);
  $u=get_userdata($uid);
  self::send_raw($psid,'✅ Đã bật thông báo NHADATVN.VN cho tài khoản "'.$u->display_name.'". Bạn sẽ nhận tin khi tin đăng được duyệt, có khách quan tâm, có tin mới khớp nhu cầu… Gõ TẮT để ngừng nhận.',true);
 }
 static function pending($uid){
  $p=get_user_meta($uid,self::PEND,true);
  if(is_array($p)&&($p['exp']??0)>time()+300&&get_transient('ndvn_msgr_r_'.$p['t']))return $p;
  $t=wp_generate_password(28,false);
  do{$c='ND'.strtoupper(substr(str_shuffle(str_repeat('ABCDEFGHJKLMNPQRSTUVWXYZ23456789',3)),0,6));}while(get_transient('ndvn_msgr_c_'.$c));
  $p=['t'=>$t,'c'=>$c,'exp'=>time()+HOUR_IN_SECONDS];
  set_transient('ndvn_msgr_r_'.$t,$uid,HOUR_IN_SECONDS);set_transient('ndvn_msgr_c_'.$c,$uid,HOUR_IN_SECONDS);
  update_user_meta($uid,self::PEND,$p);return $p;
 }

 /* ---------- gửi ---------- */
 static function queue($uid,$type,$title,$body,$url){
  if(!self::ready()||!self::linked((int)$uid))return;
  self::$queue[]=[(int)$uid,(string)$title,(string)$body,(string)($url?:home_url('/thong-bao/'))];
 }
 static function flush(){
  if(!self::$queue)return;$q=self::$queue;self::$queue=[];
  if(function_exists('fastcgi_finish_request')&&!headers_sent())@fastcgi_finish_request();
  foreach(array_slice($q,0,20) as $x)self::deliver($x[0],$x[1],$x[2],$x[3]);
 }
 static function deliver($uid,$title,$body,$url){
  $m=self::linked($uid);if(!$m)return false;$o=self::o();if((string)$m['page']!==(string)$o['page'])return false;
  $k='ndvn_msgr_n_'.$uid.'_'.wp_date('Ymd');$n=(int)get_transient($k);if($n>=self::DAY_MAX)return false;set_transient($k,$n+1,DAY_IN_SECONDS);
  $text='🔔 '.$title.($body!==''?"\n".mb_substr($body,0,strpos($title,'🤖')===0?1500:300):'')."\n👉 ".$url;
  $r=self::send_raw($m['psid'],$text,(time()-(int)($m['last']??0))<23*HOUR_IN_SECONDS);
  if(is_wp_error($r)){
   $msg=$r->get_error_message();self::log('Gửi cho tài khoản #'.$uid.' lỗi: '.$msg);
   if($r->get_error_code()==='fb551'){delete_user_meta($uid,self::UM);delete_user_meta($uid,self::UM.'_psid');}
   return false;}
  return true;
 }
 static function send_raw($psid,$text,$in_window){
  $tok=self::token();if($tok==='')return new WP_Error('cfg','Chưa chọn Trang gửi.');
  $p=['recipient'=>['id'=>(string)$psid],'message'=>['text'=>mb_substr($text,0,1900)]];
  if($in_window)$p['messaging_type']='RESPONSE';else{$p['messaging_type']='MESSAGE_TAG';$p['tag']='ACCOUNT_UPDATE';}
  $f=self::fb();$q=['access_token'=>$tok];if(!empty($f['secret']))$q['appsecret_proof']=hash_hmac('sha256',$tok,$f['secret']);
  $r=wp_remote_post(add_query_arg($q,NDVN_FB_Page::G.'/me/messages'),['timeout'=>8,'headers'=>['Content-Type'=>'application/json'],'body'=>wp_json_encode($p)]);
  if(is_wp_error($r))return $r;$j=json_decode((string)wp_remote_retrieve_body($r),true);
  if(!empty($j['error']))return new WP_Error('fb'.(int)($j['error']['code']??0),(string)($j['error']['message']??'Lỗi Messenger'));
  return true;
 }

 /* ---------- người dùng ---------- */
 static function inject($out,$tag){
  if(!is_user_logged_in()||!self::ready())return $out;
  if($tag==='nd_notifications')return self::box().$out;
  if(in_array($tag,['nd_agent_dashboard','nd_my_listings'],true)&&empty($GLOBALS['ndvn_msgr_nudged']))return self::nudge().$out;
  return $out;}
 /** Nhắc người đăng tin chưa bật Messenger (ẩn 30 ngày nếu bấm Để sau). */
 static function nudge(){
  $uid=get_current_user_id();if(self::linked($uid))return '';
  if((int)get_user_meta($uid,'_ndvn_msgr_later',true)>time())return '';
  if(!count_user_posts($uid,'nd_property',true))return '';
  $GLOBALS['ndvn_msgr_nudged']=1;$p=self::pending($uid);$o=self::o();
  return '<style>.ndmsgr-n{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px;border:1px solid #d6e4ff;background:#f4f8ff;border-radius:14px;padding:12px 14px;margin:0 0 16px}.ndmsgr-n p{margin:0;flex:1 1 260px;font-size:14px;line-height:1.5}.ndmsgr-n a.b{background:#0866ff;color:#fff!important;border-radius:10px;padding:9px 14px;font-weight:700;text-decoration:none;font-size:14px}.ndmsgr-n form{margin:0}.ndmsgr-n button{background:none;border:0;color:#475569;text-decoration:underline;cursor:pointer;font-size:13px}</style>'
   .'<div class="ndmsgr-n" role="note"><p>💬 <b>Không lỡ khách:</b> bật thông báo Messenger để biết ngay khi có khách nhắn tin hoặc quan tâm tin của bạn.</p>'
   .'<a class="b" target="_blank" rel="noopener" href="'.esc_url('https://m.me/'.$o['page'].'?ref='.$p['t']).'">Bật Messenger</a>'
   .'<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_msgr_later">'.wp_nonce_field('ndvn_msgr_later_'.$uid,'_nd',true,false).'<button>Để sau</button></form></div>';
 }
 static function box(){
  $uid=get_current_user_id();$b=admin_url('admin-post.php');$f=sanitize_key($_GET['nd_msgr']??'');
  $msg=['off'=>'Đã tắt thông báo Messenger.','sent'=>'Đã gửi tin thử – mở Messenger để xem.','fail'=>'Chưa gửi được tin thử. Hãy nhắn 1 tin bất kỳ cho Fanpage rồi thử lại.'][$f]??'';
  $h='<style>.ndmsgr{border:1px solid #d6e4ff;background:#f4f8ff;border-radius:14px;padding:14px 16px;margin:0 0 18px}.ndmsgr h3{margin:0 0 6px;font-size:16px}.ndmsgr p{margin:6px 0;font-size:14px;line-height:1.55}.ndmsgr .b{display:inline-flex;align-items:center;gap:6px;background:#0866ff;color:#fff!important;border:0;border-radius:10px;padding:10px 16px;font-weight:700;text-decoration:none;cursor:pointer;font-size:14px}.ndmsgr .g{background:#fff;color:#0f3d3e!important;border:1px solid #cbd5e1}.ndmsgr form{display:inline}.ndmsgr code{background:#fff;border:1px dashed #94a3b8;border-radius:6px;padding:2px 8px;font-size:15px;font-weight:700}.ndmsgr .ok{color:#047857;font-weight:700}</style><div class="ndmsgr"><h3>💬 Thông báo qua Messenger</h3>';
  if($msg)$h.='<p role="status"><b>'.esc_html($msg).'</b></p>';
  if($m=self::linked($uid)){
   $h.='<p class="ok">Đang bật – nhận từ ngày '.esc_html(wp_date('d/m/Y',(int)$m['at'])).'.</p><p>';
   foreach(['test'=>['Gửi tin thử','b g'],'off'=>['Tắt','b g']] as $a=>$l)$h.='<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_msgr_'.$a.'">'.wp_nonce_field('ndvn_msgr_'.$a.'_'.$uid,'_nd',true,false).'<button class="'.$l[1].'">'.esc_html($l[0]).'</button></form> ';
   $h.='</p>';
  } else {
   $p=self::pending($uid);$o=self::o();
   $h.='<p>Nhận thông báo (tin được duyệt, khách quan tâm, tin mới khớp nhu cầu, tin nhắn mới…) ngay trong Messenger.</p>'
    .'<p><a class="b" target="_blank" rel="noopener" href="'.esc_url('https://m.me/'.$o['page'].'?ref='.$p['t']).'">Nhận thông báo qua Messenger</a></p>'
    .'<p>Messenger mở ra → bấm <b>Bắt đầu</b> (hoặc gửi 1 tin). Nếu chưa thấy tin xác nhận, gửi mã <code>'.esc_html($p['c']).'</code> cho Fanpage. Mã dùng trong 1 giờ. Xong thì tải lại trang này.</p>';
  }
  return $h.'</div>';
 }
 static function uguard($a){$uid=get_current_user_id();if(!$uid||!check_admin_referer('ndvn_msgr_'.$a.'_'.$uid,'_nd'))wp_die('Phiên đã hết hạn, vui lòng tải lại trang.',403);return $uid;}
 static function uback($m){wp_safe_redirect(add_query_arg('nd_msgr',$m,wp_get_referer()?:home_url('/thong-bao/')));exit;}
 static function act_off(){$uid=self::uguard('off');$x=self::linked($uid);if($x)self::send_raw($x['psid'],'Đã tắt thông báo NHADATVN qua Messenger.',(time()-(int)$x['last'])<23*HOUR_IN_SECONDS);delete_user_meta($uid,self::UM);delete_user_meta($uid,self::UM.'_psid');self::uback('off');}
 static function act_later(){$uid=self::uguard('later');update_user_meta($uid,'_ndvn_msgr_later',time()+30*DAY_IN_SECONDS);wp_safe_redirect(wp_get_referer()?:home_url('/quan-ly-moi-gioi/'));exit;}
 static function act_test(){$uid=self::uguard('test');$k='ndvn_msgr_test_'.$uid;if(get_transient($k))self::uback('sent');set_transient($k,1,MINUTE_IN_SECONDS);
  self::uback(self::deliver($uid,'Tin thử từ NHADATVN.VN','Thông báo Messenger đang hoạt động.',home_url('/thong-bao/'))?'sent':'fail');}

 /* ---------- Điều hành ---------- */
 static function aguard($n){if(!current_user_can('manage_options')||!check_admin_referer($n,'_nd'))wp_die('Không có quyền.',403);}
 static function aback($m){wp_safe_redirect(add_query_arg('ndm',rawurlencode(mb_substr($m,0,300)),NhaDep_AI_Operations::page_url('messenger')));exit;}
 static function adm_save(){self::aguard('ndvn_msgr_save');$o=self::o();$f=self::fb();$pg=preg_replace('/\D/','',(string)wp_unslash($_POST['page']??''));
  $o['page']=isset($f['pages'][$pg])?$pg:'';$o['on']=!empty($_POST['on'])&&$o['page']!==''?1:0;self::put($o);self::aback('saved');}
 static function adm_activate(){self::aguard('ndvn_msgr_activate');$tok=self::token();if($tok==='')self::aback('nopage');$o=self::o();
  $a=NDVN_FB_Page::api('POST','/'.$o['page'].'/subscribed_apps',['access_token'=>$tok,'subscribed_fields'=>'messages,messaging_postbacks,messaging_referrals']);
  if(is_wp_error($a))self::aback('err:'.$a->get_error_message());
  $r=wp_remote_post(NDVN_FB_Page::G.'/me/messenger_profile?access_token='.rawurlencode($tok),['timeout'=>20,'headers'=>['Content-Type'=>'application/json'],'body'=>wp_json_encode(['get_started'=>['payload'=>'NDVN_START'],'greeting'=>[['locale'=>'default','text'=>'Chào {{user_first_name}}! NHADATVN.VN – mua bán, cho thuê nhà đất. Bấm Bắt đầu để nhận thông báo tài khoản.']]])]);
  $j=is_wp_error($r)?null:json_decode((string)wp_remote_retrieve_body($r),true);
  if(!empty($j['error']))self::aback('err:'.(string)$j['error']['message']);
  self::log('Đã kích hoạt Messenger cho Trang '.$o['page']);self::aback('act');}
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();$f=self::fb();$b=admin_url('admin-post.php');$q=(string)($_GET['ndm']??'');
  $m=['saved'=>'Đã lưu.','act'=>'Đã đăng ký Trang nhận tin nhắn và bật nút Bắt đầu.','nopage'=>'Chọn Trang gửi và bật tính năng trước.'];
  $msg=strpos($q,'err:')===0?'Facebook báo lỗi: '.sanitize_text_field(substr($q,4)):($m[sanitize_key($q)]??'');
  $n=count(get_users(['meta_key'=>self::UM.'_psid','fields'=>'ID','number'=>5000]));
  $perm=class_exists('NDVN_FB_Page')?NDVN_FB_Page::perms():[];$has=($perm['pages_messaging']??'')==='granted';
  echo '<div class="ndvn-card" style="padding:18px"><h2>Thông báo qua Messenger</h2>';
  if($msg)echo '<p class="notice"><b>'.esc_html($msg).'</b></p>';
  echo '<p>Người dùng bật ở trang <a href="'.esc_url(home_url('/thong-bao/')).'">Thông báo</a>. Đang có <b>'.(int)$n.'</b> tài khoản nhận thông báo Messenger. Tối đa '.self::DAY_MAX.' tin/người/ngày; chỉ gửi tin tài khoản, không gửi quảng cáo.</p>';
  echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_msgr_save">'.wp_nonce_field('ndvn_msgr_save','_nd',true,false).'<p><label>Trang gửi thông báo: <select name="page"><option value="">— chọn —</option>';
  foreach((array)$f['pages'] as $id=>$pg)echo '<option value="'.esc_attr($id).'"'.selected($o['page'],(string)$id,false).'>'.esc_html($pg['name']??$id).'</option>';
  echo '</select></label> <label><input type="checkbox" name="on" value="1"'.checked(!empty($o['on']),true,false).'> Bật tính năng</label> <button class="button button-primary">Lưu</button></p></form>';
  echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_msgr_activate">'.wp_nonce_field('ndvn_msgr_activate','_nd',true,false).'<p><button class="button">Kích hoạt Trang (nhận tin nhắn + nút Bắt đầu)</button></p></form>';
  $cp=function($label,$v){return '<p style="margin:8px 0"><b>'.esc_html($label).'</b><br><input type="text" readonly value="'.esc_attr($v).'" onclick="this.select()" style="width:min(560px,100%);font-family:monospace;padding:8px;border:1px solid #94a3b8;border-radius:8px"> <button type="button" class="button" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent=\'Đã sao chép ✓\'">Sao chép</button></p>';};
  echo '<div style="background:#f4f8ff;border:1px solid #d6e4ff;border-radius:12px;padding:12px 16px;margin:14px 0"><p style="margin:0 0 4px"><b>Dán 2 ô này vào phần Webhook trên developers.facebook.com:</b></p>'.$cp('URL gọi lại (Callback URL)',rest_url('ndvn/v1/messenger')).$cp('Mã xác minh (Verify token)',$o['verify']).'</div>';
  echo '<h3>Cài đặt trên Meta (làm 1 lần)</h3><ol style="line-height:1.8">'
   .'<li>Quyền <code>pages_messaging</code>: '.($has?'<b style="color:#047857">đã cấp</b>':'<b style="color:#b45309">chưa có</b> – sau khi bật tính năng, vào tab <b>Fanpage</b> bấm <b>Kết nối Facebook</b> lại và đồng ý quyền nhắn tin.').'</li>'
   .'<li>developers.facebook.com → ứng dụng của bạn → thêm sản phẩm <b>Messenger</b> → <b>Webhooks</b>: URL gọi lại <code>'.esc_html(rest_url('ndvn/v1/messenger')).'</code>, Mã xác minh <code>'.esc_html($o['verify']).'</code>, tích <b>messages, messaging_postbacks, messaging_referrals</b>.</li>'
   .'<li>Bấm nút <b>Kích hoạt Trang</b> ở trên.</li>'
   .'<li>Gửi <b>Xét duyệt ứng dụng</b> (App Review) quyền <code>pages_messaging</code> (Advanced Access). Trước khi được duyệt, chỉ người có vai trò trong ứng dụng (quản trị/nhà phát triển/thử nghiệm) nhận được tin.</li></ol>';
  if($o['log'])echo '<h3>Nhật ký gần đây</h3><ul style="font-size:13px">'.implode('',array_map(function($l){return '<li>'.esc_html($l).'</li>';},array_reverse(array_slice($o['log'],-10)))).'</ul>';
  echo '</div>';
 }
}
NDVN_Messenger::boot();
