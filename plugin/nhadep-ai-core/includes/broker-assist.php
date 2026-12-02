<?php
/**
 * 3.20 Broker assist (consent-based):
 *  - Brokers opt in to "NHADATVN đăng hộ" (logged consent; staff may record consent received over Zalo with evidence).
 *  - Quick intake can post on behalf of a consenting broker: listing belongs to the broker, shows the broker's phone,
 *    broker is notified and can edit/hide it.
 *  - Ops tab "Mời môi giới": invite list with personalised Zalo message + referral link, status tracking.
 * No automatic collection from Facebook/Zalo: content always comes from the broker or with their consent.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Broker_Assist {
 const META='_ndvn_post_consent';
 const LOG='_ndvn_post_consent_log';
 const INV='ndvn_broker_invites';

 static function boot(){
  add_shortcode('ndvn_post_consent',[__CLASS__,'consent_card']);
  add_action('admin_post_ndvn_consent',[__CLASS__,'save_consent']);
  add_action('admin_post_ndvn_consent_staff',[__CLASS__,'staff_consent']);
  add_action('admin_post_ndvn_invite',[__CLASS__,'save_invite']);
  add_filter('ndvn_ops_tabs',function($t){$t['assist']='Đăng hộ & mời môi giới';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['assist']=self::staff();return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['assist']='businessperson';return $s;});
  add_action('ndvn_ops_tab_assist',[__CLASS__,'tab']);
  add_action('transition_post_status',function($n,$o,$p){if($n==='publish'&&$o!=='publish'&&$p->post_type==='nd_property'&&get_post_meta($p->ID,'_ndvn_posted_for',true))self::notify_published($p->ID);},40,3);
 }
 static function staff(){return current_user_can('manage_options')||(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::can('nd_review_listings'));}
 static function phone($uid){$p=preg_replace('/[^0-9+]/','',(string)get_user_meta($uid,'_nd_brand_phone',true));if(!$p)$p=preg_replace('/[^0-9+]/','',(string)get_user_meta($uid,'nd_phone',true));return $p;}
 static function consent($uid){$c=get_user_meta((int)$uid,self::META,true);return is_array($c)?$c:null;}
 static function log($uid,$what,$extra=''){$l=get_user_meta($uid,self::LOG,true);$l=is_array($l)?$l:[];$l[]=['at'=>time(),'what'=>$what,'by'=>get_current_user_id(),'note'=>mb_substr((string)$extra,0,300)];update_user_meta($uid,self::LOG,array_slice($l,-50));}
 /** Brokers who allow posting on their behalf. */
 static function consenting(){$ids=get_users(['meta_key'=>self::META,'meta_compare'=>'EXISTS','fields'=>'ID','number'=>500]);$o=[];foreach($ids as $id){$u=get_userdata($id);if($u)$ph=self::phone($id);$o[(int)$id]=$u->display_name.($ph?' · '.$ph:'');}asort($o);return $o;}

 /* ---------- broker side ---------- */
 static function consent_card(){
  $back=home_url('/dang-ho/');
  if(!is_user_logged_in())return '<section class="ndas-card"><h3>Để NHADATVN đăng tin hộ bạn</h3><p>Bận không kịp đăng? Gửi bài qua Zalo, đội ngũ NHADATVN đăng lên tài khoản của bạn – tin vẫn đứng tên và số điện thoại của bạn.</p><p><a class="ndas-btn" href="'.esc_url(add_query_arg('redirect_to',rawurlencode($back),home_url('/dang-ky/'))).'">Tạo tài khoản miễn phí</a> <a href="'.esc_url(add_query_arg('redirect_to',rawurlencode($back),home_url('/dang-nhap/'))).'">Đã có tài khoản? Đăng nhập</a></p></section>';
  $uid=get_current_user_id();$c=self::consent($uid);$ph=self::phone($uid);
  $o='<section class="ndas-card" id="dang-ho"><h3>🤝 NHADATVN đăng tin hộ bạn</h3><p>Gửi bài (nội dung + ảnh) qua Zalo cho NHADATVN, chúng tôi đăng lên <b>tài khoản của bạn</b>, hiển thị <b>số điện thoại của bạn</b>. Bạn nhận thông báo mỗi khi có tin được đăng hộ và có thể sửa, ẩn hoặc xóa bất cứ lúc nào.</p>';
  if(isset($_GET['ndas'])){$m=['on'=>'✓ Đã bật đăng hộ.','off'=>'Đã tắt đăng hộ. Các tin đã đăng vẫn giữ nguyên.','nophone'=>'Vui lòng cập nhật số điện thoại trong hồ sơ trước khi bật đăng hộ.'][sanitize_key($_GET['ndas'])]??'';if($m)$o.='<p class="ndas-flash">'.esc_html($m).'</p>';}
  $o.='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_consent">'.wp_nonce_field('ndvn_consent','_ndas',true,false);
  if($c){$o.='<p class="ndas-on">✓ Đang bật từ '.esc_html(wp_date('d/m/Y',(int)$c['at'])).($ph?' · tin hiển thị số '.esc_html($ph):'').'</p><button class="ndas-btn is-off" name="v" value="0">Tắt đăng hộ</button>';}
  else $o.='<label class="ndas-chk"><input type="checkbox" name="agree" value="1" required><span>Tôi đồng ý cho NHADATVN.VN đăng các tin <b>do tôi gửi</b> lên tài khoản này. Tôi chịu trách nhiệm về nội dung tin và có quyền tắt bất cứ lúc nào.</span></label><button class="ndas-btn" name="v" value="1">Bật đăng hộ</button>';
  $o.='</form>';
  $z=class_exists('NhaDep_AI_Quick_Intake')?NhaDep_AI_Quick_Intake::public_phone():'';if($z)$o.='<p class="ndas-zalo">Gửi bài qua Zalo: <a href="'.esc_url('https://zalo.me/'.preg_replace('/^\+84/','0',$z)).'" target="_blank" rel="noopener">'.esc_html($z).'</a></p>';
  return $o.'</section>'.self::css();
 }
 static function save_consent(){
  if(!is_user_logged_in()||!check_admin_referer('ndvn_consent','_ndas'))wp_die('Phiên đã hết hạn.',403);
  $uid=get_current_user_id();$back=wp_get_referer()?:home_url('/dang-ho/');
  if(!empty($_POST['v'])&&!empty($_POST['agree'])){
   if(!self::phone($uid)){wp_safe_redirect(add_query_arg('ndas','nophone',$back));exit;}
   update_user_meta($uid,self::META,['at'=>time(),'by'=>'self','ip'=>isset($_SERVER['REMOTE_ADDR'])?sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])):'']);self::log($uid,'on','self');
   wp_safe_redirect(add_query_arg('ndas','on',$back));exit;}
  delete_user_meta($uid,self::META);self::log($uid,'off','self');wp_safe_redirect(add_query_arg('ndas','off',$back));exit;
 }

 /* ---------- staff: record consent received over Zalo/phone ---------- */
 static function staff_consent(){
  if(!self::staff()||!check_admin_referer('ndvn_consent_staff','_ndas'))wp_die('Không có quyền.',403);
  $q=sanitize_text_field(wp_unslash($_POST['who']??''));$ev=sanitize_text_field(wp_unslash($_POST['evidence']??''));$off=!empty($_POST['off']);
  $u=is_email($q)?get_user_by('email',$q):(get_user_by('login',$q)?:null);
  if(!$u&&preg_match('/\d{9,}/',preg_replace('/\D/','',$q))){$d=preg_replace('/\D/','',$q);foreach(['_nd_brand_phone','nd_phone'] as $k){$f=get_users(['meta_key'=>$k,'meta_value'=>$d,'meta_compare'=>'LIKE','number'=>1]);if($f){$u=$f[0];break;}}}
  $base=NhaDep_AI_Operations::page_url('assist');
  if(!$u){wp_safe_redirect(add_query_arg('ndas','nouser',$base));exit;}
  if($off){delete_user_meta($u->ID,self::META);self::log($u->ID,'off','staff');wp_safe_redirect(add_query_arg('ndas','off',$base));exit;}
  if(mb_strlen($ev)<5){wp_safe_redirect(add_query_arg('ndas','noev',$base));exit;}
  update_user_meta($u->ID,self::META,['at'=>time(),'by'=>'staff','staff'=>get_current_user_id(),'evidence'=>mb_substr($ev,0,300)]);self::log($u->ID,'on','staff: '.$ev);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($u->ID,'listing','Đã bật “NHADATVN đăng hộ”','Theo yêu cầu của bạn ('.$ev.'), NHADATVN sẽ đăng các tin bạn gửi lên tài khoản này. Bạn có thể tắt trong trang Đăng hộ.',home_url('/dang-ho/'));
  wp_safe_redirect(add_query_arg('ndas','on',$base));exit;
 }

 /* ---------- quick intake on behalf ---------- */
 static function intake_select(){
  $list=self::consenting();
  $o='<label class="ndvn-qi-label" for="ndvn_qi_for">Đăng dưới tên</label><select id="ndvn_qi_for" name="ndvn_qi_for"><option value="0">NHADATVN (tin do nhân viên nhập)</option>'.(class_exists('NDVN_Consign')?'<option value="kg-owner">Ký gửi NHADATVN – chủ nhà (HH 2%)</option><option value="kg-broker">Ký gửi NHADATVN – qua môi giới (1% + 1%)</option>':'');
  foreach($list as $id=>$n)$o.='<option value="'.(int)$id.'">Đăng hộ: '.esc_html($n).'</option>';
  return $o.'</select><p class="description">Chỉ hiện môi giới <b>đã đồng ý</b> cho đăng hộ. Tin sẽ đứng tên và số điện thoại của môi giới; môi giới được báo để kiểm tra.</p>';
 }
 /** After quick intake created $id for broker $for: move ownership, phone, notify. */
 static function assign($id,$for){
  $for=(int)$for;if(!$for||!self::consent($for)||!self::staff())return false;
  wp_update_post(['ID'=>$id,'post_author'=>$for]);
  $ph=self::phone($for);if($ph)update_post_meta($id,'_nd_phone',$ph);
  update_post_meta($id,'_ndvn_posted_for',['by'=>get_current_user_id(),'at'=>time()]);
  return true;
 }
 static function notify_published($id){
  $f=get_post_meta($id,'_ndvn_posted_for',true);if(!is_array($f)||!empty($f['told']))return;
  $uid=(int)get_post_field('post_author',$id);$f['told']=time();update_post_meta($id,'_ndvn_posted_for',$f);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'listing','NHADATVN đã đăng hộ tin của bạn','“'.get_the_title($id).'” đã được đăng từ bài bạn gửi. Kiểm tra lại giá, ảnh; bấm Sửa nếu cần.',get_permalink($id));
 }

 /* ---------- invites ---------- */
 static function invites(){$a=get_option(self::INV,[]);return is_array($a)?$a:[];}
 static function registered($phone){$d=preg_replace('/\D/','',$phone);if(strlen($d)<9)return 0;$d=substr($d,-9);foreach(['nd_phone','_nd_brand_phone'] as $k){$f=get_users(['meta_key'=>$k,'meta_value'=>$d,'meta_compare'=>'LIKE','number'=>1,'fields'=>'ID']);if($f)return (int)$f[0];}return 0;}
 static function message($name){
  $uid=get_current_user_id();$link=class_exists('NDVN_Invite')?NDVN_Invite::url($uid):home_url('/dang-ky/');
  return 'Chào '.($name?:'anh/chị').', em bên NHADATVN.VN – web nhà đất mới ở khu vực mình. Hiện web cho môi giới đăng tin MIỄN PHÍ, không giới hạn số tin, tin không hết hạn, duyệt tự động vài giây; dán bài từ Zalo/Facebook là tự điền giá, diện tích, vị trí. '
   ."\nNếu anh/chị bận, có thể gửi bài qua Zalo để bên em đăng hộ lên tài khoản của anh/chị (đứng tên và số điện thoại của anh/chị)."
   ."\n👉 Đăng ký: ".$link."\n👉 Đồng ý cho đăng hộ: ".home_url('/dang-ho/');
 }
 static function save_invite(){
  if(!self::staff()||!check_admin_referer('ndvn_invite','_ndas'))wp_die('Không có quyền.',403);
  $list=self::invites();$do=sanitize_key($_POST['do']??'');
  if($do==='add'){foreach(preg_split('/\r?\n/',(string)wp_unslash($_POST['rows']??'')) as $line){$line=trim(sanitize_text_field($line));if($line==='')continue;
    if(!preg_match('/((?:\+?84|0)[\d .]{8,13})/',$line,$m))continue;$ph=preg_replace('/[^\d]/','',$m[1]);$ph=preg_replace('/^84/','0',$ph);
    $rest=trim(str_replace($m[1],'',$line)," -–,;|\t");$parts=array_map('trim',preg_split('/\s*[-–,;|]\s*/u',$rest,2));
    foreach($list as $x)if($x['phone']===$ph)continue 2;
    $list[]=['id'=>wp_generate_uuid4(),'name'=>mb_substr($parts[0]??'',0,80),'phone'=>$ph,'area'=>mb_substr($parts[1]??'',0,80),'status'=>'new','at'=>time(),'by'=>get_current_user_id()];}}
  elseif(in_array($do,['sent','no','del'],true)){$id=sanitize_text_field(wp_unslash($_POST['id']??''));foreach($list as $k=>$x)if($x['id']===$id){if($do==='del')unset($list[$k]);else{$list[$k]['status']=$do;$list[$k]['sent_at']=time();}}}
  update_option(self::INV,array_values(array_slice($list,-1000)),false);
  wp_safe_redirect(NhaDep_AI_Operations::page_url('assist').'#moi');exit;
 }

 /* ---------- ops tab ---------- */
 static function tab(){
  if(!self::staff())return;$b=admin_url('admin-post.php');
  $f=sanitize_key($_GET['ndas']??'');$msg=['on'=>'Đã ghi nhận đồng ý đăng hộ.','off'=>'Đã tắt đăng hộ cho môi giới.','nouser'=>'Không tìm thấy tài khoản theo SĐT/email/tên đăng nhập.','noev'=>'Cần ghi bằng chứng đồng ý (VD: “Zalo 02/12 nhắn đồng ý”).'][$f]??'';
  echo '<div class="nd-ops-panel">'.($msg?'<p class="ndas-flash">'.esc_html($msg).'</p>':'').'<h3>🤝 Môi giới cho phép đăng hộ</h3><p class="ndas-sub">Môi giới tự bật tại <a href="'.esc_url(home_url('/dang-ho/')).'" target="_blank">'.esc_html(home_url('/dang-ho/')).'</a>, hoặc nhân viên ghi nhận khi môi giới đồng ý qua Zalo/điện thoại (ghi rõ bằng chứng). Đăng hộ: vào <b>Nhập tin</b>, chọn “Đăng dưới tên”.</p>';
  $list=self::consenting();
  if($list){echo '<ul class="ndas-list">';foreach($list as $id=>$n){$c=self::consent($id);$cnt=(int)(new WP_Query(['post_type'=>'nd_property','author'=>$id,'post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_ndvn_posted_for']))->found_posts;
   echo '<li><b>'.esc_html($n).'</b><small>'.($c['by']==='self'?'Tự bật':'NV ghi nhận: '.esc_html($c['evidence']??'')).' · '.esc_html(wp_date('d/m/Y',(int)$c['at'])).' · đã đăng hộ '.$cnt.' tin</small></li>';}echo '</ul>';}
  else echo '<p class="ndas-sub">Chưa có môi giới nào bật đăng hộ.</p>';
  echo '<details class="ndas-more"><summary>+ Ghi nhận đồng ý qua Zalo / điện thoại</summary><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_consent_staff">'.wp_nonce_field('ndvn_consent_staff','_ndas',true,false).'<label>SĐT / email / tên đăng nhập của môi giới<input name="who" required></label><label>Bằng chứng đồng ý<input name="evidence" placeholder="VD: Zalo 02/12/2026 anh Minh nhắn đồng ý đăng hộ"></label><button class="ndvn-app-primary">Bật đăng hộ</button> <button name="off" value="1">Tắt</button></form></details></div>';
  // invites
  $inv=self::invites();$st=['new'=>'Chưa mời','sent'=>'Đã mời','no'=>'Không quan tâm'];
  echo '<div class="nd-ops-panel" id="moi"><h3>📨 Mời môi giới tham gia</h3><p class="ndas-sub">Thêm danh sách môi giới bạn quen (mỗi dòng: <code>Tên - SĐT - khu vực</code>). Bấm <b>Gửi Zalo</b>: nội dung mời (kèm link giới thiệu của bạn) được chép sẵn, mở Zalo của người đó để dán & gửi.</p>';
  echo '<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_invite"><input type="hidden" name="do" value="add">'.wp_nonce_field('ndvn_invite','_ndas',true,false).'<textarea name="rows" rows="3" placeholder="Anh Minh - 0903123456 - Bà Rịa&#10;Chị Lan - 0912345678 - Long Điền"></textarea><button class="ndvn-app-primary">Thêm vào danh sách</button></form>';
  if($inv){$cnt=['new'=>0,'sent'=>0,'no'=>0,'reg'=>0];
   $rows='';foreach(array_reverse($inv) as $x){$reg=self::registered($x['phone']);if($reg)$cnt['reg']++;else $cnt[$x['status']]++;
    $msg=self::message($x['name']);
    $rows.='<li class="ndas-inv is-'.($reg?'reg':esc_attr($x['status'])).'"><div><b>'.esc_html($x['name']?:'(chưa có tên)').'</b><small>'.esc_html($x['phone']).($x['area']?' · '.esc_html($x['area']):'').' · '.($reg?'✓ Đã đăng ký':esc_html($st[$x['status']]??'')).'</small></div><div class="ndas-acts">'
     .($reg?'':'<a class="ndas-zalo-btn" href="'.esc_url('https://zalo.me/'.$x['phone']).'" target="_blank" rel="noopener" data-msg="'.esc_attr($msg).'">Gửi Zalo</a>')
     .'<form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_invite"><input type="hidden" name="id" value="'.esc_attr($x['id']).'">'.wp_nonce_field('ndvn_invite','_ndas',true,false).($reg?'':'<button name="do" value="sent">Đã mời</button><button name="do" value="no">Không QT</button>').'<button name="do" value="del" aria-label="Xóa">×</button></form></div></li>';}
   echo '<p class="ndas-stat">'.$cnt['new'].' chưa mời · '.$cnt['sent'].' đã mời · <b>'.$cnt['reg'].' đã đăng ký</b> · '.$cnt['no'].' không quan tâm</p><ul class="ndas-list">'.$rows.'</ul>';}
  echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".ndas-zalo-btn");if(!a)return;var t=a.dataset.msg;try{navigator.clipboard.writeText(t);}catch(x){}var s=a.closest("li").querySelector("small");if(s&&!/chép/.test(s.textContent))s.textContent+=" · đã chép lời mời, dán vào Zalo";});</script></div>'.self::css();
 }
 static function css(){return '<style>.ndas-card{border:1px solid #d7e6e2;border-radius:16px;padding:16px;background:#f6fbf9;margin:16px 0}.ndas-card h3{margin:0 0 8px}.ndas-btn{display:inline-block;background:#0f766e;color:#fff!important;border:0;border-radius:999px;padding:10px 18px;font-weight:700;text-decoration:none;cursor:pointer}.ndas-btn.is-off{background:#fff;color:#b42318!important;border:1px solid #e5b4b4}.ndas-chk{display:flex;gap:10px;align-items:flex-start;margin:10px 0;font-size:14.5px}.ndas-chk input{margin-top:4px;flex:none}.ndas-chk span{flex:1}.ndas-on{color:#0f5c4d;font-weight:700}.ndas-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px;font-weight:600}.ndas-sub{color:#5b6b6b;font-size:14px}.ndas-list{list-style:none;margin:8px 0;padding:0}.ndas-list li{display:flex;justify-content:space-between;gap:10px;align-items:center;border-top:1px solid #e6eeec;padding:9px 0;flex-wrap:wrap}.ndas-list li small{display:block;color:#6b7778}.ndas-acts{display:flex;gap:6px;align-items:center}.ndas-acts form{display:flex;gap:4px}.ndas-acts button,.ndas-zalo-btn{border:1px solid #cfdcd8;background:#fff;border-radius:999px;padding:5px 10px;font-size:13px;cursor:pointer;color:#0f3d3e;text-decoration:none}.ndas-zalo-btn{background:#0068ff;color:#fff!important;border-color:#0068ff;font-weight:700}.ndas-inv.is-reg b{color:#0f766e}.ndas-stat{font-size:14px}.ndas-more form,.nd-ops-panel>form{display:grid;gap:8px;margin-top:8px}.nd-ops-panel textarea{width:100%}</style>';}
}
NDVN_Broker_Assist::boot();
