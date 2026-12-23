<?php
/** Google Search Console (chỉ đọc): dùng lại ứng dụng Google của tab YouTube, lưu mã riêng. Trợ lý báo cáo tuần đọc qua /ndvn-agent/v1/gsc. */
if(!defined('ABSPATH'))exit;
final class NDVN_Search_Console{
 const OPT='ndvn_gsc';
 const SCOPE='https://www.googleapis.com/auth/webmasters.readonly';

 static function boot(){
  foreach(['connect','forget','site'] as $a)add_action('admin_post_ndvn_gsc_'.$a,[__CLASS__,'act_'.$a]);
  add_action('rest_api_init',[__CLASS__,'routes']);
  add_action('ndvn_asst_tab_extra',[__CLASS__,'card']);
 }
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];return $o+['refresh'=>'','access'=>'','exp'=>0,'site'=>'','sites'=>[],'err'=>''];}
 static function put($o){update_option(self::OPT,$o,false);}
 static function app(){$y=class_exists('NDVN_YouTube')?NDVN_YouTube::o():[];return [(string)($y['client_id']??''),(string)($y['secret']??'')];}
 static function cb(){return admin_url('admin-post.php?action=ndvn_yt_callback');} // dùng chung địa chỉ đã khai báo cho YouTube
 static function page($m=''){return NhaDep_AI_Operations::page_url('assistants',$m?['gsc'=>$m]:[]).'#gsc';}
 static function back($m){wp_safe_redirect(self::page(mb_substr($m,0,200)));exit;}
 static function guard($n){if(!current_user_can('manage_options')||!check_admin_referer($n,'_ndgsc'))wp_die('Không có quyền.',403);}
 static function connected(){$o=self::o();return $o['refresh']!==''&&$o['site']!=='';}

 static function act_connect(){self::guard('ndvn_gsc_connect');[$id,$sec]=self::app();if(!$id||!$sec)self::back('noapp');
  $st='gsc.'.wp_generate_password(20,false);set_transient('ndvn_gsc_state_'.get_current_user_id(),$st,15*MINUTE_IN_SECONDS);
  wp_redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>$id,'redirect_uri'=>self::cb(),'response_type'=>'code','scope'=>self::SCOPE,'access_type'=>'offline','prompt'=>'consent select_account','state'=>$st]));exit;}
 /** Gọi từ callback của YouTube khi state bắt đầu bằng "gsc." */
 static function callback(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $st=get_transient('ndvn_gsc_state_'.get_current_user_id());delete_transient('ndvn_gsc_state_'.get_current_user_id());
  if(!$st||!hash_equals($st,(string)($_GET['state']??'')))self::back('state');if(empty($_GET['code']))self::back('denied');
  [$id,$sec]=self::app();$t=NDVN_YouTube::token_req(['code'=>sanitize_text_field(wp_unslash($_GET['code'])),'client_id'=>$id,'client_secret'=>$sec,'redirect_uri'=>self::cb(),'grant_type'=>'authorization_code']);
  if(is_wp_error($t))self::back('err:'.$t->get_error_message());if(empty($t['refresh_token']))self::back('norefresh');
  $o=self::o();$o['refresh']=$t['refresh_token'];$o['access']=(string)$t['access_token'];$o['exp']=time()+(int)($t['expires_in']??3600)-60;$o['err']='';self::put($o);
  $s=self::api('GET','sites');if(is_wp_error($s))self::back('err:'.$s->get_error_message());
  $list=[];foreach((array)($s['siteEntry']??[]) as $e)if(($e['permissionLevel']??'')!=='siteUnverifiedUser')$list[]=(string)$e['siteUrl'];
  $o=self::o();$o['sites']=$list;$o['site']=self::pick($list);self::put($o);
  self::back($o['site']?'ok':'nosite');}
 static function pick($list){$h=wp_parse_url(home_url(),PHP_URL_HOST);$h=preg_replace('/^www\./','',(string)$h);
  foreach(['sc-domain:'.$h,'https://'.$h.'/','https://www.'.$h.'/','http://'.$h.'/'] as $c)if(in_array($c,$list,true))return $c;return '';}
 static function act_site(){self::guard('ndvn_gsc_site');$o=self::o();$s=sanitize_text_field(wp_unslash($_POST['site']??''));if(in_array($s,$o['sites'],true)){$o['site']=$s;self::put($o);}self::back('saved');}
 static function act_forget(){self::guard('ndvn_gsc_forget');$o=self::o();
  if($o['refresh'])wp_remote_post('https://oauth2.googleapis.com/revoke',['timeout'=>10,'body'=>['token'=>$o['refresh']]]);
  self::put(['refresh'=>'','access'=>'','exp'=>0,'site'=>'','sites'=>[],'err'=>'']);self::back('forgot');}

 static function access(){$o=self::o();if(!$o['refresh'])return new WP_Error('gsc','Chưa kết nối Search Console.');
  if($o['access']&&$o['exp']>time())return $o['access'];[$id,$sec]=self::app();
  $t=NDVN_YouTube::token_req(['refresh_token'=>$o['refresh'],'client_id'=>$id,'client_secret'=>$sec,'grant_type'=>'refresh_token']);
  if(is_wp_error($t)){$m=$t->get_error_message();if(stripos($m,'invalid_grant')!==false||stripos($m,'expired')!==false){$o['refresh']='';$o['err']='Google đã hủy quyền, cần bấm Kết nối lại.';self::put($o);}return $t;}
  $o['access']=(string)$t['access_token'];$o['exp']=time()+(int)($t['expires_in']??3600)-60;self::put($o);return $o['access'];}
 static function api($method,$path,$body=null){
  $tok=self::access();if(is_wp_error($tok))return $tok;
  $args=['method'=>$method,'timeout'=>25,'headers'=>['Authorization'=>'Bearer '.$tok]];
  if($body!==null){$args['headers']['Content-Type']='application/json';$args['body']=wp_json_encode($body);}
  $r=wp_remote_request('https://www.googleapis.com/webmasters/v3/'.$path,$args);if(is_wp_error($r))return $r;
  $j=json_decode((string)wp_remote_retrieve_body($r),true);if(!is_array($j))$j=[];
  if(!empty($j['error']))return new WP_Error('gsc',(string)($j['error']['message']??'Lỗi Search Console'));
  if(wp_remote_retrieve_response_code($r)>=400)return new WP_Error('gsc','Search Console báo lỗi '.wp_remote_retrieve_response_code($r));return $j;}
 static function query($start,$end,$dims=[],$limit=10){
  $o=self::o();$b=['startDate'=>$start,'endDate'=>$end,'rowLimit'=>$limit,'dataState'=>'all'];if($dims)$b['dimensions']=$dims;
  $r=self::api('POST','sites/'.rawurlencode($o['site']).'/searchAnalytics/query',$b);if(is_wp_error($r))return $r;
  $out=[];foreach((array)($r['rows']??[]) as $x)$out[]=['key'=>implode(' | ',(array)($x['keys']??[])),'clicks'=>(int)$x['clicks'],'impressions'=>(int)$x['impressions'],'ctr'=>round((float)$x['ctr']*100,1),'position'=>round((float)$x['position'],1)];
  return $out;}
 /** Số liệu N ngày gần nhất so với N ngày trước đó (Google chậm ~2 ngày). */
 static function report($days=7){
  if(!self::connected())return new WP_Error('gsc','Chưa kết nối Search Console. Vào Điều hành → Trợ lý tự động → Kết nối Search Console.',['status'=>409]);
  $days=max(1,min(90,(int)$days));$tz=wp_timezone();$end=new DateTime('today -2 days',$tz);
  $s=(clone $end)->modify('-'.($days-1).' days');$pe=(clone $s)->modify('-1 day');$ps=(clone $pe)->modify('-'.($days-1).' days');$f='Y-m-d';
  $tot=self::query($s->format($f),$end->format($f));if(is_wp_error($tot))return $tot;$prev=self::query($ps->format($f),$pe->format($f));
  return ['site'=>self::o()['site'],'from'=>$s->format($f),'to'=>$end->format($f),'note'=>'Google cập nhật chậm khoảng 2 ngày.',
   'total'=>$tot[0]??['clicks'=>0,'impressions'=>0,'ctr'=>0,'position'=>0],'previous'=>is_wp_error($prev)?null:($prev[0]??['clicks'=>0,'impressions'=>0,'ctr'=>0,'position'=>0]),
   'queries'=>self::query($s->format($f),$end->format($f),['query'],15),'pages'=>self::query($s->format($f),$end->format($f),['page'],10),
   'devices'=>self::query($s->format($f),$end->format($f),['device'],5),'last28'=>(self::query((new DateTime('today -29 days',$tz))->format($f),$end->format($f))[0]??null)];}
 static function routes(){
  if(!class_exists('NDVN_Agent_API'))return;
  register_rest_route(NDVN_Agent_API::NS,'/gsc',['methods'=>'GET','permission_callback'=>['NDVN_Agent_API','auth'],'callback'=>function(WP_REST_Request $r){$x=self::report((int)($r->get_param('days')?:7));if(is_wp_error($x))NDVN_Agent_API::log('gsc','✗ '.$x->get_error_message());return $x;}]);
 }

 static function card(){
  $o=self::o();[$id]=self::app();$b=esc_url(admin_url('admin-post.php'));
  $msg=['ok'=>'✅ Đã kết nối Search Console.','nosite'=>'Đã kết nối nhưng tài khoản Google này không quản lý nhadatvn.vn trong Search Console. Bấm Kết nối lại và chọn đúng tài khoản nhận email của Google Search Console.','noapp'=>'Cần kết nối YouTube trước (tab YouTube) – Search Console dùng chung ứng dụng Google đó.','state'=>'Phiên kết nối hết hạn, bấm lại.','denied'=>'Bạn đã không cho phép.','norefresh'=>'Google không trả mã lâu dài. Bấm Kết nối lại.','forgot'=>'Đã ngắt kết nối.','saved'=>'Đã lưu.'];
  $g=sanitize_text_field(wp_unslash($_GET['gsc']??''));$m=$msg[$g]??(strpos($g,'err:')===0?'Lỗi: '.substr($g,4):'');
  echo '<div class="card" id="gsc"><h3>🔎 Google Search Console</h3>';
  if($m)echo '<p class="'.($g==='ok'||$g==='saved'?'ok':'').'">'.esc_html($m).'</p>';
  if(strpos($g,'err:')===0&&(stripos($g,'has not been used')!==false||stripos($g,'disabled')!==false))echo '<p>👉 Bật “Google Search Console API” cho ứng dụng Google: <a href="https://console.cloud.google.com/apis/library/searchconsole.googleapis.com" target="_blank" rel="noopener">mở trang bật API</a>, bấm <b>Bật (Enable)</b>, đợi 1 phút rồi bấm Kết nối lại.</p>';
  if($o['err'])echo '<p>⚠️ '.esc_html($o['err']).'</p>';
  if(self::connected()){
   echo '<p class="ok">Đang kết nối: <b>'.esc_html($o['site']).'</b>. Trợ lý báo cáo tuần sẽ thêm lượt bấm từ Google, từ khóa khách tìm và vị trí trung bình.</p>';
   if(count($o['sites'])>1){echo '<form method="post" action="'.$b.'"><input type="hidden" name="action" value="ndvn_gsc_site">'.wp_nonce_field('ndvn_gsc_site','_ndgsc',true,false).'<select name="site">';foreach($o['sites'] as $s)echo '<option'.selected($s,$o['site'],false).'>'.esc_html($s).'</option>';echo '</select> <button class="button">Đổi trang</button></form>';}
   echo '<form method="post" action="'.$b.'" onsubmit="return confirm(\'Ngắt kết nối Search Console?\')"><input type="hidden" name="action" value="ndvn_gsc_forget">'.wp_nonce_field('ndvn_gsc_forget','_ndgsc',true,false).'<button class="button">Ngắt kết nối</button></form>';
  }else{
   echo '<p class="mut">Cho trợ lý đọc (chỉ đọc) số liệu Google: bao nhiêu người bấm vào web từ Google, họ tìm từ khóa gì, trang nào được bấm nhiều.</p>';
   echo '<ol class="mut"><li>Mở <a href="https://console.cloud.google.com/apis/library/searchconsole.googleapis.com" target="_blank" rel="noopener">trang bật Google Search Console API</a> (cùng dự án Google đã dùng cho YouTube) → bấm <b>Bật (Enable)</b>.</li><li>Bấm nút dưới, chọn tài khoản Google đang nhận email của Search Console, bấm Cho phép.</li></ol>';
   echo $id?'<form method="post" action="'.$b.'"><input type="hidden" name="action" value="ndvn_gsc_connect">'.wp_nonce_field('ndvn_gsc_connect','_ndgsc',true,false).'<button class="button button-primary">Kết nối Search Console</button></form>':'<p>Cần kết nối YouTube trước (tab YouTube) – Search Console dùng chung ứng dụng Google đó.</p>';
  }
  echo '</div>';
 }
}
NDVN_Search_Console::boot();
