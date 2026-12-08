<?php
/**
 * 3.36 Đăng nhập bằng Google, Facebook, Zalo (OAuth 2.0 chính thức của từng bên).
 *  - Chủ web nhập Client ID / App ID và Secret ở Điều hành → Đăng nhập MXH (secret không hiện lại, không in ra).
 *  - Nút chỉ hiện khi bên đó đã cấu hình. Đường quay về: /dang-nhap-mxh/<google|facebook|zalo>/
 *  - Khớp tài khoản: đã liên kết → đăng nhập; email đã xác minh trùng tài khoản thường → tự liên kết;
 *    tài khoản quản trị/nhân viên KHÔNG tự liên kết theo email (phải đăng nhập mật khẩu rồi bấm Liên kết).
 *  - Không lưu token của Google/Facebook/Zalo; chỉ lưu mã định danh tài khoản bên đó.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Social_Login {
 const OPT='ndvn_sso';const V='1';
 const P=['google'=>'Google','facebook'=>'Facebook','zalo'=>'Zalo'];
 static function boot(){
  add_action('init',[__CLASS__,'rewrite'],9);
  add_filter('query_vars',function($v){$v[]='ndvn_sso';return $v;});
  add_action('template_redirect',[__CLASS__,'route'],0);
  add_filter('do_shortcode_tag',[__CLASS__,'inject'],20,2);
  add_action('admin_post_ndvn_sso_save',[__CLASS__,'save']);
  add_action('admin_post_ndvn_sso_unlink',[__CLASS__,'unlink']);
  add_filter('ndvn_ops_tabs',function($t){$t['dangnhap']='Đăng nhập MXH';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['dangnhap']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['dangnhap']='login';return $s;});
  add_action('ndvn_ops_tab_dangnhap',[__CLASS__,'tab']);
 }
 static function rewrite(){
  add_rewrite_rule('^dang-nhap-mxh/(google|facebook|zalo)/?$','index.php?ndvn_sso=$matches[1]','top');
  if(get_option('ndvn_sso_rw')!==self::V){flush_rewrite_rules(false);update_option('ndvn_sso_rw',self::V,false);}
 }
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];foreach(array_keys(self::P) as $p)$o+=[$p.'_id'=>'',$p.'_secret'=>''];return $o;}
 /** [id, secret] – Facebook dùng lại App của Fanpage nếu chưa nhập riêng. */
 static function cred($p){$o=self::o();$id=trim((string)$o[$p.'_id']);$sec=trim((string)$o[$p.'_secret']);
  if($p==='facebook'&&(!$id||!$sec)&&class_exists('NDVN_FB_Page')&&!empty($o['facebook_reuse'])){$f=NDVN_FB_Page::o();$id=trim((string)$f['app_id']);$sec=trim((string)$f['secret']);}
  return [$id,$sec];}
 static function on($p){[$i,$s]=self::cred($p);return $i!==''&&$s!=='';}
 static function enabled(){return array_values(array_filter(array_keys(self::P),[__CLASS__,'on']));}
 static function cb($p){return home_url('/dang-nhap-mxh/'.$p.'/');}
 static function start_url($p,$ret='',$save=0,$link=false){$a=['go'=>1];if($ret)$a['ret']=rawurlencode($ret);if($save)$a['save']=(int)$save;if($link)$a['link']=wp_create_nonce('ndvn_sso_link');return add_query_arg($a,self::cb($p));}
 static function b64u($s){return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}

 /* ---------- luồng đăng nhập ---------- */
 static function route(){
  $p=get_query_var('ndvn_sso');if(!$p||!isset(self::P[$p]))return;
  nocache_headers();header('X-Robots-Tag: noindex, nofollow');
  if(!self::on($p))self::fail('off');
  if(!empty($_GET['go']))self::start($p);
  self::callback($p);
 }
 static function start($p){
  $link=0;
  if(!empty($_GET['link'])){if(!is_user_logged_in()||!wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['link'])),'ndvn_sso_link'))self::fail('state');$link=get_current_user_id();}
  $ret=ndvn_safe_return_url(isset($_GET['ret'])&&is_scalar($_GET['ret'])?wp_unslash($_GET['ret']):'');
  $state=wp_generate_password(32,false,false);$ver=wp_generate_password(64,false,false);
  set_transient('ndvn_sso_'.md5($state),['p'=>$p,'ret'=>$ret,'save'=>absint($_GET['save']??0),'ver'=>$ver,'link'=>$link],10*MINUTE_IN_SECONDS);
  setcookie('ndvn_sso',hash_hmac('sha256',$state,wp_salt('auth')),['expires'=>time()+600,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
  [$id]=self::cred($p);$cb=self::cb($p);
  $q=function($a){return http_build_query($a,'','&',PHP_QUERY_RFC3986);};
  if($p==='google')$u='https://accounts.google.com/o/oauth2/v2/auth?'.$q(['client_id'=>$id,'redirect_uri'=>$cb,'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account']);
  elseif($p==='facebook')$u='https://www.facebook.com/v21.0/dialog/oauth?'.$q(['client_id'=>$id,'redirect_uri'=>$cb,'response_type'=>'code','scope'=>'public_profile,email','state'=>$state]);
  else $u='https://oauth.zaloapp.com/v4/permission?'.$q(['app_id'=>$id,'redirect_uri'=>$cb,'code_challenge'=>self::b64u(hash('sha256',$ver,true)),'state'=>$state]);
  add_filter('allowed_redirect_hosts',function($h){return array_merge($h,['accounts.google.com','www.facebook.com','oauth.zaloapp.com']);});
  wp_safe_redirect($u);exit;
 }
 static function callback($p){
  $state=isset($_GET['state'])&&is_scalar($_GET['state'])?sanitize_text_field(wp_unslash($_GET['state'])):'';
  $code=isset($_GET['code'])&&is_scalar($_GET['code'])?sanitize_text_field(wp_unslash($_GET['code'])):'';
  if(!$code)self::fail(isset($_GET['error'])||isset($_GET['error_code'])?'denied':'state');
  $ck=isset($_COOKIE['ndvn_sso'])?(string)$_COOKIE['ndvn_sso']:'';
  $st=$state?get_transient('ndvn_sso_'.md5($state)):false;
  if(!$st||($st['p']??'')!==$p||!hash_equals(hash_hmac('sha256',$state,wp_salt('auth')),$ck))self::fail('state');
  delete_transient('ndvn_sso_'.md5($state));setcookie('ndvn_sso','',['expires'=>time()-3600,'path'=>'/','secure'=>is_ssl(),'httponly'=>true,'samesite'=>'Lax']);
  $ip=isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'';$rk='ndvn_sso_rl_'.md5($ip);
  if((int)get_transient($rk)>=20)self::fail('slow');set_transient($rk,(int)get_transient($rk)+1,10*MINUTE_IN_SECONDS);
  $who=self::fetch($p,$code,$st['ver']??'');
  if(is_wp_error($who))self::fail('provider',$st);
  self::finish($p,$who,$st);
 }
 /** Đổi code lấy hồ sơ: ['uid','email','verified','name']. */
 static function fetch($p,$code,$ver){
  [$id,$sec]=self::cred($p);$cb=self::cb($p);$o=['timeout'=>20];
  $j=function($r){if(is_wp_error($r))return $r;$b=json_decode(wp_remote_retrieve_body($r),true);return is_array($b)?$b:new WP_Error('ndvn_sso','bad');};
  if($p==='google'){
   $t=$j(wp_remote_post('https://oauth2.googleapis.com/token',$o+['body'=>['code'=>$code,'client_id'=>$id,'client_secret'=>$sec,'redirect_uri'=>$cb,'grant_type'=>'authorization_code']]));
   if(is_wp_error($t)||empty($t['access_token']))return new WP_Error('ndvn_sso','token');
   $u=$j(wp_remote_get('https://openidconnect.googleapis.com/v1/userinfo',$o+['headers'=>['Authorization'=>'Bearer '.$t['access_token']]]));
   if(is_wp_error($u)||empty($u['sub']))return new WP_Error('ndvn_sso','me');
   return ['uid'=>(string)$u['sub'],'email'=>(string)($u['email']??''),'verified'=>!empty($u['email_verified'])&&$u['email_verified']!=='false','name'=>(string)($u['name']??'')];
  }
  if($p==='facebook'){
   $t=$j(wp_remote_get('https://graph.facebook.com/v21.0/oauth/access_token?'.http_build_query(['client_id'=>$id,'client_secret'=>$sec,'redirect_uri'=>$cb,'code'=>$code],'','&',PHP_QUERY_RFC3986),$o));
   if(is_wp_error($t)||empty($t['access_token']))return new WP_Error('ndvn_sso','token');
   $u=$j(wp_remote_get('https://graph.facebook.com/v21.0/me?'.http_build_query(['fields'=>'id,name,email','access_token'=>$t['access_token'],'appsecret_proof'=>hash_hmac('sha256',$t['access_token'],$sec)],'','&',PHP_QUERY_RFC3986),$o));
   if(is_wp_error($u)||empty($u['id']))return new WP_Error('ndvn_sso','me');
   return ['uid'=>(string)$u['id'],'email'=>(string)($u['email']??''),'verified'=>!empty($u['email']),'name'=>(string)($u['name']??'')];
  }
  $t=$j(wp_remote_post('https://oauth.zaloapp.com/v4/access_token',$o+['headers'=>['secret_key'=>$sec],'body'=>['code'=>$code,'app_id'=>$id,'grant_type'=>'authorization_code','code_verifier'=>$ver]]));
  if(is_wp_error($t)||empty($t['access_token']))return new WP_Error('ndvn_sso','token');
  $u=$j(wp_remote_get('https://graph.zalo.me/v2.0/me?fields=id,name',$o+['headers'=>['access_token'=>$t['access_token']]]));
  if(is_wp_error($u)||empty($u['id']))return new WP_Error('ndvn_sso','me');
  return ['uid'=>(string)$u['id'],'email'=>'','verified'=>false,'name'=>(string)($u['name']??'')];
 }
 static function key($p){return '_ndvn_sso_'.$p;}
 static function find($p,$uid){$u=get_users(['meta_key'=>self::key($p),'meta_value'=>$uid,'number'=>1,'fields'=>'ID']);return (int)($u[0]??0);}
 static function staff($id){return user_can($id,'manage_options')||user_can($id,'edit_others_posts')||user_can($id,'list_users');}
 /** Xử lý sau khi bên kia xác nhận: liên kết / đăng nhập / tạo tài khoản. */
 static function finish($p,array $who,array $st){
  $uid=$who['uid'];$have=self::find($p,$uid);$name=sanitize_text_field($who['name']);
  if(!empty($st['link'])){
   $me=(int)$st['link'];if(!$me||!get_userdata($me))self::fail('state');
   if($have&&$have!==$me)self::fail('taken');
   update_user_meta($me,self::key($p),$uid);
   wp_safe_redirect(add_query_arg('nd_sso','linked-'.$p,home_url('/quan-ly-moi-gioi/')).'#ndvn-profile-settings');exit;
  }
  $user=$have;$new=false;
  if(!$user&&$who['verified']&&is_email($who['email'])&&($ex=email_exists($who['email']))){
   if(self::staff($ex))self::fail('staff');
   $user=(int)$ex;update_user_meta($user,self::key($p),$uid);
  }
  if(!$user){
   do{$login='tk'.wp_rand(10000000,99999999);}while(username_exists($login));
   $email=($who['verified']&&is_email($who['email'])&&!email_exists($who['email']))?$who['email']:'';
   $user=wp_insert_user(['user_login'=>$login,'user_pass'=>wp_generate_password(32,true,true),'user_email'=>$email,'display_name'=>$name?:'Thành viên NHADATVN','first_name'=>$name,'role'=>'subscriber']);
   if(is_wp_error($user))self::fail('retry');
   (new WP_User($user))->set_role('subscriber');update_user_meta($user,'nd_profile_type','buyer');update_user_meta($user,self::key($p),$uid);update_user_meta($user,'_ndvn_sso_created',$p);$new=true;
  }
  $u=get_userdata($user);if(!$u)self::fail('retry');
  wp_set_current_user($user);wp_set_auth_cookie($user,true,is_ssl());do_action('wp_login',$u->user_login,$u);
  $target=(string)($st['ret']??'');$save=(int)($st['save']??0);
  if($save&&class_exists('NhaDep_AI_Favorites')&&NhaDep_AI_Favorites::save_after_auth($user,$save)&&$target)$target=add_query_arg('nd_saved','1',$target);
  if($new)$target=add_query_arg('nd_welcome','1',home_url('/quan-ly-moi-gioi/')).'#ndvn-profile-settings';
  wp_safe_redirect($target?:home_url('/quan-ly-moi-gioi/'));exit;
 }
 static function fail($c,$st=null){
  $url=home_url('/dang-nhap/');if(is_array($st)&&!empty($st['link']))$url=home_url('/quan-ly-moi-gioi/');
  wp_safe_redirect(add_query_arg('nd_sso_err',$c,$url));exit;
 }
 static function msg($c){return ['off'=>'Cách đăng nhập này chưa được bật.','state'=>'Phiên đăng nhập đã hết hạn, vui lòng bấm lại nút đăng nhập.','denied'=>'Bạn đã hủy hoặc chưa cho phép đăng nhập.','provider'=>'Chưa lấy được thông tin tài khoản, vui lòng thử lại sau ít phút.','slow'=>'Bạn thử quá nhiều lần, vui lòng thử lại sau 10 phút.','taken'=>'Tài khoản mạng xã hội này đã liên kết với một tài khoản NHADATVN khác.','staff'=>'Email này thuộc tài khoản quản trị. Hãy đăng nhập bằng mật khẩu rồi bấm "Liên kết" trong Hồ sơ.','retry'=>'Chưa tạo được tài khoản, vui lòng thử lại.','last'=>'Không thể bỏ liên kết cách đăng nhập duy nhất. Hãy thêm email và đặt mật khẩu trước.'][$c]??'';}

 /* ---------- giao diện ---------- */
 static function icon($p){
  if($p==='google')return '<svg viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>';
  if($p==='facebook')return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1877F2"/><path fill="#fff" d="M15.1 12.6l.4-2.7h-2.6V8.2c0-.7.4-1.5 1.5-1.5h1.2V4.4s-1.1-.2-2.1-.2c-2.1 0-3.5 1.3-3.5 3.6v2.1H7.7v2.7H10V19h2.9v-6.4h2.2z"/></svg>';
  return '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="6" fill="#0068FF"/><text x="12" y="15.6" text-anchor="middle" font-family="Arial,sans-serif" font-weight="700" font-size="8.6" fill="#fff">Zalo</text></svg>';
 }
 static function css(){return '<style>.ndsso{display:grid;gap:10px;margin:4px 0 16px}.ndsso a{display:flex;align-items:center;justify-content:center;gap:10px;min-height:46px;border:1px solid #d9e2e7;border-radius:12px;background:#fff;color:#1f2937;font-weight:600;text-decoration:none;font-size:15px}.ndsso a:hover{border-color:#0f766e;background:#f4fbfa}.ndsso-or{display:flex;align-items:center;gap:10px;color:#6b7280;font-size:13px;margin:4px 0 12px}.ndsso-or:before,.ndsso-or:after{content:"";flex:1;height:1px;background:#e5e7eb}.ndsso-err{background:#fff4f2;border:1px solid #f6cfc8;color:#9f2a16;border-radius:10px;padding:10px 12px;margin-bottom:12px;font-size:14px}.ndsso-links{margin-top:18px;border-top:1px solid #e5edf0;padding-top:14px}.ndsso-links h3{font-size:16px;margin:0 0 4px}.ndsso-links p{margin:0 0 10px;color:#6b7280;font-size:13px}.ndsso-row{display:flex;align-items:center;gap:10px;padding:8px 0}.ndsso-row b{flex:1;font-weight:600}.ndsso-row form{margin:0}.ndsso-row a,.ndsso-row button{border:1px solid #d6e6e2;background:#fff;color:#0f766e;border-radius:999px;padding:6px 12px;font-weight:600;font-size:13px;text-decoration:none;cursor:pointer}.ndsso-row .ok{color:#15803d;font-size:13px}.ndsso-row button{color:#9f2a16;border-color:#f3d0cc}</style>';}
 static function buttons($verb='Đăng nhập'){
  $on=self::enabled();if(!$on)return '';
  $ret=ndvn_safe_return_url(isset($_GET['nd_return'])&&is_scalar($_GET['nd_return'])?wp_unslash($_GET['nd_return']):'');
  $save=isset($_GET['nd_save_id'])?absint($_GET['nd_save_id']):0;
  $h=self::css().'<div class="ndsso" aria-label="'.esc_attr($verb).' nhanh">';
  foreach($on as $p)$h.='<a rel="nofollow" href="'.esc_url(self::start_url($p,$ret,$save)).'">'.self::icon($p).'<span>'.esc_html($verb.' bằng '.self::P[$p]).'</span></a>';
  return $h.'</div><div class="ndsso-or">hoặc dùng email</div>';
 }
 static function inject($out,$tag){
  if($tag==='nd_login'||$tag==='nd_register'){
   if(is_user_logged_in())return $out;
   $err=isset($_GET['nd_sso_err'])?self::msg(sanitize_key(wp_unslash($_GET['nd_sso_err']))):'';
   $add=($err?'<div class="ndsso-err" role="alert">'.esc_html($err).'</div>':'').self::buttons($tag==='nd_login'?'Đăng nhập':'Đăng ký');
   if($add==='')return $out;
   $pos=strpos($out,'<form');return $pos===false?$out:substr($out,0,$pos).$add.substr($out,$pos);
  }
  if($tag==='nd_profile_settings'&&is_user_logged_in())return $out.self::links_box();
  return $out;
 }
 static function links_box(){
  $on=self::enabled();if(!$on)return '';$me=get_current_user_id();
  $flag=isset($_GET['nd_sso'])?sanitize_text_field(wp_unslash($_GET['nd_sso'])):'';$err=isset($_GET['nd_sso_err'])?self::msg(sanitize_key(wp_unslash($_GET['nd_sso_err']))):'';
  $h=self::css().'<section class="ndsso-links" id="ndvn-sso-links"><h3>Đăng nhập nhanh</h3><p>Liên kết để lần sau đăng nhập bằng 1 chạm, không cần nhớ mật khẩu.</p>';
  if($err)$h.='<div class="ndsso-err" role="alert">'.esc_html($err).'</div>';
  if(strpos($flag,'linked-')===0)$h.='<p class="ok" role="status">✓ Đã liên kết '.esc_html(self::P[substr($flag,7)]??'').'.</p>';
  if($flag==='unlinked')$h.='<p class="ok" role="status">Đã bỏ liên kết.</p>';
  foreach($on as $p){
   $h.='<div class="ndsso-row">'.self::icon($p).'<b>'.esc_html(self::P[$p]).'</b>';
   if(get_user_meta($me,self::key($p),true)){$h.='<span class="ok">Đã liên kết</span><form method="post" action="'.esc_url(admin_url('admin-post.php')).'" onsubmit="return confirm(\'Bỏ liên kết '.esc_js(self::P[$p]).'?\')"><input type="hidden" name="action" value="ndvn_sso_unlink"><input type="hidden" name="p" value="'.esc_attr($p).'">'.wp_nonce_field('ndvn_sso_unlink_'.$me,'_ndsso',true,false).'<button type="submit">Bỏ</button></form>';}
   else $h.='<a rel="nofollow" href="'.esc_url(self::start_url($p,'',0,true)).'">Liên kết</a>';
   $h.='</div>';
  }
  return $h.'</section>';
 }
 static function unlink(){
  if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);$me=get_current_user_id();
  if(!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_ndsso']??'')),'ndvn_sso_unlink_'.$me))wp_die('Yêu cầu không hợp lệ.',403);
  $p=sanitize_key(wp_unslash($_POST['p']??''));if(!isset(self::P[$p]))wp_die('Không hợp lệ.',400);
  $back=home_url('/quan-ly-moi-gioi/');
  $others=0;foreach(array_keys(self::P) as $q)if($q!==$p&&get_user_meta($me,self::key($q),true))$others++;
  $u=get_userdata($me);
  if(!$others&&get_user_meta($me,'_ndvn_sso_created',true)&&!is_email($u->user_email)){wp_safe_redirect(add_query_arg('nd_sso_err','last',$back).'#ndvn-sso-links');exit;}
  delete_user_meta($me,self::key($p));
  wp_safe_redirect(add_query_arg('nd_sso','unlinked',$back).'#ndvn-sso-links');exit;
 }

 /* ---------- Điều hành ---------- */
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();
  $f=isset($_GET['ndsso'])?sanitize_key(wp_unslash($_GET['ndsso'])):'';
  echo '<div class="nd-ops-panel"><h3>🔑 Đăng nhập bằng Google, Facebook, Zalo</h3>'.($f==='saved'?'<p class="ndfb-flash">Đã lưu.</p>':'');
  echo '<p>Khách bấm 1 nút để đăng nhập/đăng ký. Mỗi bên cần tạo 1 ứng dụng (miễn phí) rồi dán mã vào đây. Nút chỉ hiện trên trang Đăng nhập khi đã nhập đủ mã. Ô <b>Secret</b> để trống = giữ mã đã lưu.</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_sso_save">';wp_nonce_field('ndvn_sso_save','_ndsso');
  $guide=['google'=>['Google Cloud Console → APIs & Services → Credentials → Create OAuth client ID (Web application)','https://console.cloud.google.com/apis/credentials','Client ID','Client secret'],
   'facebook'=>['developers.facebook.com → ứng dụng → thêm sản phẩm "Facebook Login" → Settings → Valid OAuth Redirect URIs','https://developers.facebook.com/apps/','App ID','App Secret'],
   'zalo'=>['developers.zalo.me → tạo ứng dụng → Đăng nhập (Social API) → Callback URL','https://developers.zalo.me/','App ID','Khóa bí mật (Secret key)']];
  foreach(self::P as $p=>$n){$g=$guide[$p];
   echo '<fieldset style="border:1px solid #e3ece9;border-radius:12px;padding:12px 14px;margin:0 0 12px"><legend><b>'.self::icon($p).' '.esc_html($n).'</b> '.(self::on($p)?'<span style="color:#15803d">● đang bật</span>':'<span style="color:#9ca3af">○ chưa bật</span>').'</legend>';
   echo '<p style="margin:4px 0;font-size:13px">'.esc_html($g[0]).' – <a href="'.esc_url($g[1]).'" target="_blank" rel="noopener">mở trang</a></p>';
   echo '<p style="margin:4px 0;font-size:13px">Đường quay về (dán vào ô Redirect/Callback): <code style="user-select:all">'.esc_html(self::cb($p)).'</code></p>';
   echo '<p><label>'.esc_html($g[2]).'<br><input type="text" name="'.$p.'_id" value="'.esc_attr($o[$p.'_id']).'" style="width:100%" autocomplete="off"></label></p>';
   echo '<p><label>'.esc_html($g[3]).($o[$p.'_secret']?' <small>(đã lưu)</small>':'').'<br><input type="password" name="'.$p.'_secret" value="" style="width:100%" autocomplete="new-password" placeholder="'.($o[$p.'_secret']?'••••••••':'').'"></label></p>';
   if($p==='facebook'&&class_exists('NDVN_FB_Page'))echo '<p><label><input type="checkbox" name="facebook_reuse" value="1" '.checked(!empty($o['facebook_reuse']),true,false).'> Dùng chung ứng dụng Facebook của mục Fanpage (khi để trống 2 ô trên)</label></p>';
   echo '<p><label><input type="checkbox" name="'.$p.'_clear" value="1"> Tắt và xóa mã '.esc_html($n).'</label></p></fieldset>';
  }
  echo '<p><button type="submit" class="button button-primary">Lưu</button></p></form>';
  echo '<p style="font-size:13px;color:#6b7280">An toàn: web không lưu mật khẩu Google/Facebook/Zalo, chỉ lưu mã định danh tài khoản. Tài khoản quản trị không tự liên kết theo email; quản trị viên muốn dùng thì đăng nhập mật khẩu rồi bấm "Liên kết" trong Hồ sơ. Zalo không cung cấp email, khách đăng nhập Zalo nên bổ sung email trong Hồ sơ.</p></div>';
 }
 static function save(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_sso_save','_ndsso'))wp_die('Không có quyền.',403);
  $o=self::o();
  foreach(array_keys(self::P) as $p){
   if(!empty($_POST[$p.'_clear'])){$o[$p.'_id']='';$o[$p.'_secret']='';continue;}
   $o[$p.'_id']=preg_replace('/[^A-Za-z0-9._\-]/','',(string)wp_unslash($_POST[$p.'_id']??''));
   $s=trim((string)wp_unslash($_POST[$p.'_secret']??''));if($s!=='')$o[$p.'_secret']=preg_replace('/[^A-Za-z0-9._\-]/','',$s);
  }
  $o['facebook_reuse']=!empty($_POST['facebook_reuse'])?1:0;
  update_option(self::OPT,$o,false);
  wp_safe_redirect(add_query_arg('ndsso','saved',NhaDep_AI_Operations::page_url('dangnhap')));exit;
 }
}
NDVN_Social_Login::boot();
