<?php
/**
 * 3.24 Fanpage auto-post (the owner's OWN Facebook Page, via the official Graph API).
 * Điều hành → Fanpage: owner enters their Meta App ID/Secret, clicks "Kết nối Facebook", picks the Page.
 * The Page token is stored server-side (never shown again). Daily ~10:00: post the best new listings
 * (photos, price, not posted before) as link posts; Facebook builds the preview from the page's OG tags.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_FB_Page {
 const OPT='ndvn_fb';
 const G='https://graph.facebook.com/v21.0';
 const HOOK='ndvn_fb_daily';

 static function boot(){
  add_filter('ndvn_ops_tabs',function($t){$t['fanpage']='Fanpage';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['fanpage']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['fanpage']='facebook';return $s;});
  add_action('ndvn_ops_tab_fanpage',[__CLASS__,'tab']);
  foreach(['save','connect','callback','page','test','off'] as $a)add_action('admin_post_ndvn_fb_'.$a,[__CLASS__,'act_'.$a]);
  add_action('init',function(){if(!wp_next_scheduled(self::HOOK)&&class_exists('NDVN_Daily_Ops'))wp_schedule_event(NDVN_Daily_Ops::next_at('10:05'),'daily',self::HOOK);});
  add_action(self::HOOK,[__CLASS__,'daily']);
 }
 static function o(){$o=get_option(self::OPT,[]);return is_array($o)?$o+['app_id'=>'','secret'=>'','page_id'=>'','page_name'=>'','token'=>'','user_token'=>'','auto'=>0,'per_day'=>3,'log'=>[]]:[];}
 static function put($o){update_option(self::OPT,$o,false);}
 static function cb(){return admin_url('admin-post.php?action=ndvn_fb_callback');}
 static function back($m){wp_safe_redirect(add_query_arg('ndfb',$m,NhaDep_AI_Operations::page_url('fanpage')));exit;}
 static function guard($n){if(!current_user_can('manage_options')||!check_admin_referer($n,'_ndfb'))wp_die('Không có quyền.',403);}
 static function api($method,$path,$args=[]){
  $url=self::G.$path;$r=$method==='GET'?wp_remote_get(add_query_arg($args,$url),['timeout'=>20]):wp_remote_post($url,['timeout'=>25,'body'=>$args]);
  if(is_wp_error($r))return $r;$j=json_decode((string)wp_remote_retrieve_body($r),true);
  if(!is_array($j))return new WP_Error('fb','Facebook trả về dữ liệu lạ.');if(!empty($j['error']))return new WP_Error('fb',(string)($j['error']['message']??'Lỗi Facebook'));return $j;
 }

 /* ---------- actions ---------- */
 static function act_save(){self::guard('ndvn_fb_save');$o=self::o();
  $o['app_id']=preg_replace('/\D/','',(string)wp_unslash($_POST['app_id']??''));$s=trim((string)wp_unslash($_POST['secret']??''));if($s!=='')$o['secret']=preg_replace('/[^a-f0-9]/i','',$s);
  $o['auto']=!empty($_POST['auto'])?1:0;$o['per_day']=max(1,min(5,(int)($_POST['per_day']??3)));self::put($o);self::back('saved');}
 static function act_connect(){self::guard('ndvn_fb_connect');$o=self::o();if(!$o['app_id']||!$o['secret'])self::back('noapp');
  $st=wp_generate_password(20,false);set_transient('ndvn_fb_state_'.get_current_user_id(),$st,15*MINUTE_IN_SECONDS);
  wp_redirect(add_query_arg(['client_id'=>$o['app_id'],'redirect_uri'=>rawurlencode(self::cb()),'state'=>$st,'scope'=>'pages_show_list,pages_read_engagement,pages_manage_posts,business_management','response_type'=>'code'],'https://www.facebook.com/v21.0/dialog/oauth'));exit;}
 static function act_callback(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $st=get_transient('ndvn_fb_state_'.get_current_user_id());delete_transient('ndvn_fb_state_'.get_current_user_id());
  if(!$st||!hash_equals($st,(string)($_GET['state']??'')))self::back('state');if(empty($_GET['code']))self::back('denied');
  $o=self::o();$t=self::api('GET','/oauth/access_token',['client_id'=>$o['app_id'],'client_secret'=>$o['secret'],'redirect_uri'=>self::cb(),'code'=>sanitize_text_field(wp_unslash($_GET['code']))]);
  if(is_wp_error($t))self::back('err:'.$t->get_error_message());
  $l=self::api('GET','/oauth/access_token',['grant_type'=>'fb_exchange_token','client_id'=>$o['app_id'],'client_secret'=>$o['secret'],'fb_exchange_token'=>$t['access_token']]); // long-lived user token
  $o['user_token']=is_wp_error($l)?$t['access_token']:$l['access_token'];self::put($o);self::back('pick');}
 static function pages(){$o=self::o();if(!$o['user_token'])return [];$t=$o['user_token'];
  $r=self::api('GET','/me/accounts',['access_token'=>$t,'fields'=>'id,name,access_token,tasks','limit'=>50]);if(is_wp_error($r))return $r;$out=[];foreach(($r['data']??[]) as $x)$out[$x['id']]=$x;
  // Pages owned through a Business portfolio are not listed by /me/accounts.
  $bz=self::api('GET','/me/businesses',['access_token'=>$t,'fields'=>'id,name','limit'=>25]);
  if(!is_wp_error($bz))foreach(($bz['data']??[]) as $b)foreach(['owned_pages','client_pages'] as $edge){$pg=self::api('GET','/'.$b['id'].'/'.$edge,['access_token'=>$t,'fields'=>'id,name,access_token','limit'=>50]);if(!is_wp_error($pg))foreach(($pg['data']??[]) as $x)if(!empty($x['access_token'])&&!isset($out[$x['id']]))$out[$x['id']]=$x;}
  return array_values($out);}
 static function perms(){$o=self::o();if(!$o['user_token'])return [];$r=self::api('GET','/me/permissions',['access_token'=>$o['user_token']]);if(is_wp_error($r))return [];$m=[];foreach(($r['data']??[]) as $x)$m[$x['permission']]=$x['status'];return $m;}
 static function act_page(){self::guard('ndvn_fb_page');$id=preg_replace('/\D/','',(string)wp_unslash($_POST['page_id']??''));$p=self::pages();if(is_wp_error($p))self::back('err:'.$p->get_error_message());
  foreach($p as $x)if($x['id']===$id){$o=self::o();$o['page_id']=$id;$o['page_name']=$x['name'];$o['token']=$x['access_token'];$o['user_token']='';self::put($o);self::back('connected');}
  self::back('nopage');}
 static function act_off(){self::guard('ndvn_fb_off');$o=self::o();$o['token']='';$o['user_token']='';$o['page_id']='';$o['page_name']='';$o['auto']=0;self::put($o);self::back('off');}
 static function act_test(){self::guard('ndvn_fb_test');$ids=self::pick(1);if(!$ids)self::back('none');$r=self::post($ids[0]);self::back(is_wp_error($r)?'err:'.$r->get_error_message():'posted');}

 /* ---------- choose & post ---------- */
 static function pick($n){
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>60,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-3*DAY_IN_SECONDS),'column'=>'post_date_gmt']],'meta_query'=>[['key'=>'_ndvn_fb_posted','compare'=>'NOT EXISTS']]]);
  $sc=[];foreach($ids as $id){$imgs=array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[])))));
   if(count($imgs)<2||(float)get_post_meta($id,'_nd_price',true)<=0||get_post_meta($id,'_nd_price_display',true)==='negotiable')continue;
   $s=count($imgs)*2+min(100,(int)get_post_meta($id,'_nd_quality',true))/10;if(class_exists('NDVN_Consign')&&NDVN_Consign::active(NDVN_Consign::get($id)))$s+=20;
   $u=(int)get_post_field('post_author',$id);if((int)get_user_meta($u,'_ndvn_tier_until',true)>time())$s+=8;$sc[$id]=$s;}
  arsort($sc);return array_slice(array_keys($sc),0,$n);
 }
 static function caption($id){
  $t=wp_strip_all_tags(get_the_title($id));$price=function_exists('nd_price')?wp_strip_all_tags(nd_price($id)):'';$area=(float)get_post_meta($id,'_nd_area',true);
  $loc=function_exists('nd_location_label')?wp_strip_all_tags(nd_location_label($id,'')):'';$ty=wp_get_post_terms($id,'nd_type',['fields'=>'names']);$ty=is_wp_error($ty)||!$ty?'':$ty[0];
  $d=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags((string)get_post_field('post_content',$id))));$d=mb_substr(preg_replace('/(?:\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){8,9}/','',$d),0,220);
  $tags='#nhadat #'.preg_replace('/[^\p{L}\p{N}]/u','',str_replace(' ','',preg_replace('/^(Phường|Xã|Thị trấn|Đặc khu)\s+/u','',$loc?explode(',',$loc)[0]:'BaRia'))).' #nhadatvn';
  return "🏡 ".$t."\n💰 Giá: ".$price.($area>0?"\n📐 Diện tích: ".rtrim(rtrim(number_format($area,1,',','.'),'0'),',').' m²':'').($loc?"\n📍 ".$loc:'').($ty?"\n🏷️ ".$ty:'')."\n\n".$d.(mb_strlen($d)>=220?'…':'')."\n\n👉 Xem ảnh, vị trí & liên hệ: ".get_permalink($id)."\n".$tags;
 }
 static function post($id){
  $o=self::o();if(!$o['token']||!$o['page_id'])return new WP_Error('fb','Chưa kết nối Fanpage.');
  $r=self::api('POST','/'.$o['page_id'].'/feed',['message'=>self::caption($id),'link'=>get_permalink($id),'access_token'=>$o['token']]);
  $o['log'][]=['at'=>time(),'id'=>$id,'ok'=>!is_wp_error($r),'msg'=>is_wp_error($r)?$r->get_error_message():($r['id']??'')];$o['log']=array_slice($o['log'],-40);self::put($o);
  if(!is_wp_error($r))update_post_meta($id,'_ndvn_fb_posted',['at'=>time(),'fb'=>$r['id']??'']);return $r;
 }
 static function daily(){$o=self::o();if(!$o['auto']||!$o['token'])return;$ok=0;$err='';foreach(self::pick((int)$o['per_day']) as $id){$r=self::post($id);if(is_wp_error($r)){$err=$r->get_error_message();break;}$ok++;sleep(2);}
  if($err&&class_exists('NhaDep_AI_Notifications'))foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm','⚠️ Đăng Fanpage bị lỗi','Facebook báo: '.mb_substr($err,0,180).' – vào Điều hành → Fanpage để kết nối lại.',NhaDep_AI_Operations::page_url('fanpage'));}

 /* ---------- tab ---------- */
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();$b=admin_url('admin-post.php');$f=(string)($_GET['ndfb']??'');
  $m=['saved'=>'Đã lưu.','noapp'=>'Nhập App ID và App Secret trước.','state'=>'Phiên kết nối hết hạn, bấm Kết nối lại.','denied'=>'Bạn chưa đồng ý cấp quyền trên Facebook.','pick'=>'Đã đăng nhập Facebook – chọn Fanpage bên dưới.','connected'=>'✓ Đã kết nối Fanpage.','nopage'=>'Không tìm thấy Fanpage đã chọn.','off'=>'Đã ngắt kết nối Fanpage.','posted'=>'✓ Đã đăng thử 1 tin lên Fanpage.','none'=>'Chưa có tin mới đủ điều kiện (có ≥2 ảnh, có giá, chưa đăng).'];
  $msg=strpos($f,'err:')===0?'Facebook báo lỗi: '.sanitize_text_field(substr($f,4)):($m[sanitize_key($f)]??'');
  $nf=function($n){return wp_nonce_field($n,'_ndfb',true,false);};
  echo '<div class="nd-ops-panel ndfb"><h3>📘 Đăng tin lên Fanpage</h3>'.($msg?'<p class="ndfb-flash">'.esc_html($msg).'</p>':'');
  echo '<p class="ndfb-sub">Mỗi ngày ~10:05 web tự đăng '.(int)$o['per_day'].' tin mới đẹp nhất (có ảnh, có giá; ưu tiên tin ký gửi & thành viên) lên Fanpage <b>của bạn</b> qua API chính thức của Facebook. Mỗi tin chỉ đăng 1 lần; số điện thoại trong mô tả được bỏ đi, khách bấm link để xem & liên hệ trên web.</p>';
  if($o['token']){echo '<p>Fanpage: <b>'.esc_html($o['page_name']).'</b> ✓</p><div class="ndfb-row"><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_test">'.$nf('ndvn_fb_test').'<button class="ndvn-app-primary">Đăng thử 1 tin ngay</button></form><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_off">'.$nf('ndvn_fb_off').'<button onclick="return confirm(\'Ngắt kết nối Fanpage?\')">Ngắt kết nối</button></form></div>';}
  elseif($o['user_token']){$p=self::pages();if(is_wp_error($p))echo '<p class="ndfb-flash">'.esc_html($p->get_error_message()).'</p>';elseif(!$p){$pm=self::perms();$need=['pages_show_list'=>'Xem danh sách Trang','pages_manage_posts'=>'Đăng bài lên Trang','pages_read_engagement'=>'Đọc nội dung Trang','business_management'=>'Trang thuộc Business'];$miss=[];foreach($need as $k=>$l)if(($pm[$k]??'')!=='granted')$miss[]=$l.' ('.$k.')';
    echo '<p class="ndfb-flash">Facebook chưa trả về Fanpage nào. '.($miss?'Quyền chưa được cấp: <b>'.esc_html(implode(', ',$miss)).'</b>. Bấm “Kết nối Facebook” lại, ở bước chọn Trang hãy <b>tích Fanpage NHADATVN</b> và bật đủ các quyền.':'Đủ quyền nhưng không thấy Trang – kiểm tra tài khoản Facebook này có đúng là quản trị viên Fanpage không.').'</p>';
    echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_connect">'.$nf('ndvn_fb_connect').'<button class="ndvn-app-primary ndfb-connect">Kết nối Facebook lại</button></form>';}
   else{echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_page">'.$nf('ndvn_fb_page').'<label>Chọn Fanpage<select name="page_id">';foreach($p as $x)echo '<option value="'.esc_attr($x['id']).'">'.esc_html($x['name']).'</option>';echo '</select></label><button class="ndvn-app-primary">Dùng Fanpage này</button></form>';}}
  echo '<form class="ndfb-form" method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_save">'.$nf('ndvn_fb_save').'<label>App ID<input name="app_id" inputmode="numeric" value="'.esc_attr($o['app_id']).'"></label><label>App Secret<input name="secret" type="password" autocomplete="off" placeholder="'.($o['secret']?'•••••••• (đã lưu – để trống nếu không đổi)':'Dán App Secret').'"></label>'
   .'<label class="ndfb-chk"><input type="checkbox" name="auto" value="1"'.checked($o['auto'],1,false).'> Tự đăng mỗi ngày</label><label>Số tin mỗi ngày<select name="per_day">';for($i=1;$i<=5;$i++)echo '<option'.selected($o['per_day'],$i,false).'>'.$i.'</option>';echo '</select></label><button>Lưu</button></form>';
  if($o['app_id']&&$o['secret']&&!$o['token'])echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_fb_connect">'.$nf('ndvn_fb_connect').'<button class="ndvn-app-primary ndfb-connect">Kết nối Facebook</button></form>';
  echo '<details class="ndfb-help"><summary>Địa chỉ cần dán vào Meta App (Valid OAuth Redirect URI)</summary><input readonly value="'.esc_attr(self::cb()).'" onclick="this.select()"></details>';
  if($o['log']){echo '<h4>Đã đăng gần đây</h4><ul class="ndfb-log">';foreach(array_reverse(array_slice($o['log'],-8)) as $l)echo '<li>'.($l['ok']?'✓':'✗').' '.esc_html(wp_date('d/m H:i',(int)$l['at'])).' · <a href="'.esc_url(get_permalink((int)$l['id'])).'" target="_blank">'.esc_html(get_the_title((int)$l['id'])).'</a>'.($l['ok']?'':' – '.esc_html($l['msg'])).'</li>';echo '</ul>';}
  echo '</div><style>.ndfb-sub{color:#5b6b6b;font-size:14px}.ndfb-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}.ndfb-row{display:flex;gap:8px;flex-wrap:wrap}.ndfb-form{display:grid;gap:8px;margin:10px 0}.ndfb-form label{display:flex;flex-direction:column;font-size:13.5px}.ndfb-chk{flex-direction:row!important;gap:8px;align-items:center}.ndfb-connect{background:#1877f2!important;color:#fff!important}.ndfb-help input{width:100%;font-size:12.5px;margin-top:6px}.ndfb-log{list-style:none;padding:0}.ndfb-log li{border-top:1px solid #e6eeec;padding:6px 0;font-size:14px}</style>';
 }
}
NDVN_FB_Page::boot();
