<?php
/**
 * Nhóm môi giới – Đợt 1 (chưa thu tiền).
 * 1) Tạo nhóm, mời thành viên bằng link, trang nhóm công khai /nhom/<ten>/.
 * 2) Giỏ hàng chung: trưởng nhóm xem mọi tin của thành viên.
 * 3) Tự chia khách: khách liên hệ tin của TRƯỞNG NHÓM được chia lần lượt cho thành viên (khách đã đồng ý chia sẻ với nhóm);
 *    quá 15 phút chưa bấm "Đã gọi" thì tự chuyển người kế tiếp.
 * 4) Bảng trưởng nhóm: tin, khách, tỷ lệ gọi lại, thời gian gọi lại, xếp hạng tuần.
 * 20 nhóm đầu được đánh dấu "Nhóm sáng lập" (để áp ưu đãi khi có gói trả phí).
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Teams{
 const CPT='nd_team'; const PAGE='nhom-moi-gioi'; const UMETA='nd_team_id';
 const MAX=30; const FOUNDERS=20; const WAIT=900; const CRON='ndvn_team_reassign';

 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('init',[__CLASS__,'ensure_page'],30);
  add_shortcode('nd_team',[__CLASS__,'page']);
  foreach(['create','join','leave','remove','token','settings','called','disband'] as $a)add_action('admin_post_nd_team_'.$a,[__CLASS__,'act_'.$a]);
  add_action('nd_property_lead_created',[__CLASS__,'route_lead'],5,2);
  add_filter('do_shortcode_tag',[__CLASS__,'consent_text'],10,3);
  add_filter('cron_schedules',function($s){$s['ndvn_5min']=['interval'=>300,'display'=>'5 phút'];return $s;});
  add_action('init',function(){if(!wp_next_scheduled(self::CRON))wp_schedule_event(time()+300,'ndvn_5min',self::CRON);});
  add_action(self::CRON,[__CLASS__,'reassign_due']);
  add_filter('the_content',[__CLASS__,'public_content'],20);
  add_filter('wp_robots',[__CLASS__,'robots']);
  add_action('add_meta_boxes_'.self::CPT,function(){add_meta_box('nd_team_admin','Nhóm môi giới',[__CLASS__,'admin_box'],self::CPT,'side');});
  add_action('save_post_'.self::CPT,[__CLASS__,'admin_save'],10,2);
 }
 static function register(){
  register_post_type(self::CPT,['labels'=>['name'=>'Nhóm môi giới','singular_name'=>'Nhóm môi giới'],'public'=>true,'show_ui'=>true,'show_in_menu'=>'edit.php?post_type=nd_property',
   'supports'=>['title'],'rewrite'=>['slug'=>'nhom','with_front'=>false],'has_archive'=>false,'exclude_from_search'=>true,'show_in_rest'=>false,'capability_type'=>'post',
   'capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);
  if(get_option('ndvn_team_rw')!=='1'){flush_rewrite_rules(false);update_option('ndvn_team_rw','1',false);}
 }
 static function ensure_page(){
  if(get_option('ndvn_team_page')==='1')return;
  if(!get_page_by_path(self::PAGE))wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>self::PAGE,'post_title'=>'Nhóm môi giới','post_content'=>'[nd_team]','comment_status'=>'closed']);
  update_option('ndvn_team_page','1',false);
 }
 static function url($args=[]){return add_query_arg($args,home_url('/'.self::PAGE.'/'));}

 /* ---------- dữ liệu ---------- */
 static function team_of($uid){$t=(int)get_user_meta((int)$uid,self::UMETA,true);return ($t&&get_post_type($t)===self::CPT&&get_post_status($t)==='publish')?$t:0;}
 static function members($t){$m=get_post_meta($t,'_nd_team_members',true);return array_values(array_unique(array_map('intval',is_array($m)?$m:[])));}
 static function leader($t){return (int)get_post_field('post_author',$t);}
 static function is_leader($uid,$t){return $t&&(int)$uid===self::leader($t);}
 static function can_create($uid){if(user_can($uid,'manage_options'))return true;return in_array((string)get_user_meta($uid,'nd_profile_type',true),['agent','developer'],true);}
 static function routing($t){return get_post_meta($t,'_nd_team_route',true)==='1'&&count(self::members($t))>=2&&self::has($t,'route');}
 static function has($t,$f){return class_exists('NDVN_Team_Plans')?NDVN_Team_Plans::has($t,$f):true;}
 static function limit($t){return class_exists('NDVN_Team_Plans')?NDVN_Team_Plans::limit($t):self::MAX;}
 static function founders(){return count(get_posts(['post_type'=>self::CPT,'post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'_nd_team_founder','meta_value'=>'1','no_found_rows'=>true]));}
 static function add_member($t,$uid){$m=self::members($t);if(!in_array($uid,$m,true))$m[]=$uid;update_post_meta($t,'_nd_team_members',$m);update_user_meta($uid,self::UMETA,$t);}
 static function drop_member($t,$uid){$m=array_values(array_diff(self::members($t),[(int)$uid]));update_post_meta($t,'_nd_team_members',$m);if((int)get_user_meta($uid,self::UMETA,true)===(int)$t)delete_user_meta($uid,self::UMETA);}
 static function create($uid,$name,$area,$desc){
  if(self::team_of($uid))return new WP_Error('team','Bạn đã ở trong một nhóm.');
  if(!self::can_create($uid))return new WP_Error('team','Chỉ tài khoản môi giới mới tạo được nhóm. Đổi loại tài khoản trong Cài đặt.');
  $name=trim(preg_replace('/\s+/u',' ',$name));if(mb_strlen($name)<3||mb_strlen($name)>80)return new WP_Error('team','Tên nhóm cần từ 3 đến 80 ký tự.');
  $t=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'publish','post_title'=>$name,'post_author'=>$uid,'post_name'=>sanitize_title(remove_accents($name))],true);
  if(is_wp_error($t))return $t;
  update_post_meta($t,'_nd_team_area',mb_substr(trim($area),0,80));update_post_meta($t,'_nd_team_desc',mb_substr(trim($desc),0,1000));
  update_post_meta($t,'_nd_team_token',wp_generate_password(20,false));update_post_meta($t,'_nd_team_route','1');update_post_meta($t,'_nd_team_rr',0);
  if(self::founders()<self::FOUNDERS)update_post_meta($t,'_nd_team_founder','1');
  self::add_member($t,$uid);return $t;
 }
 static function join($uid,$token){
  $token=preg_replace('/[^A-Za-z0-9]/','',(string)$token);if(strlen($token)<10)return new WP_Error('team','Link mời không hợp lệ.');
  $f=get_posts(['post_type'=>self::CPT,'post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_nd_team_token','meta_value'=>$token,'no_found_rows'=>true]);
  if(!$f)return new WP_Error('team','Link mời đã hết hiệu lực. Xin trưởng nhóm link mới.');$t=(int)$f[0];
  $cur=self::team_of($uid);if($cur===$t)return $t;if($cur)return new WP_Error('team','Bạn đang ở nhóm khác. Rời nhóm đó trước khi vào nhóm mới.');
  if(count(self::members($t))>=self::limit($t))return new WP_Error('team','Nhóm đã đủ '.self::limit($t).' thành viên theo gói hiện tại. Nhờ trưởng nhóm nâng cấp gói.');
  self::add_member($t,$uid);
  if(class_exists('NhaDep_AI_Notifications')){$u=get_userdata($uid);NhaDep_AI_Notifications::add(self::leader($t),'crm','Thành viên mới vào nhóm',($u?$u->display_name:'Một môi giới').' vừa vào nhóm '.get_the_title($t).'.',self::url());}
  return $t;
 }

 /* ---------- chia khách ---------- */
 static function team_for_property($pid){$a=(int)get_post_field('post_author',$pid);$t=self::team_of($a);return ($t&&self::is_leader($a,$t)&&self::routing($t))?$t:0;}
 static function consent_text($out,$tag,$attr){
  if($tag!=='nd_lead_form'||!is_string($out)||$out==='')return $out;
  $pid=absint(is_array($attr)&&isset($attr['id'])?$attr['id']:get_the_ID());if(!$pid||!self::team_for_property($pid))return $out;
  $out=str_replace('cho người đăng tin nhằm','cho người đăng tin hoặc thành viên nhóm môi giới của người đăng tin nhằm',$out);
  return str_replace('<input type="hidden" name="action" value="nd_contact">','<input type="hidden" name="action" value="nd_contact"><input type="hidden" name="nd_team_consent" value="1">',$out);
 }
 static function next_member($t,$skip=[]){
  $m=self::members($t);$n=count($m);if(!$n)return 0;$rr=(int)get_post_meta($t,'_nd_team_rr',true);
  for($i=0;$i<$n;$i++){$k=($rr+$i)%$n;if(!in_array($m[$k],$skip,true)){update_post_meta($t,'_nd_team_rr',($k+1)%$n);return $m[$k];}}
  return 0;
 }
 static function assign($lead,$t,$uid,$why='new'){
  update_post_meta($lead,'_nd_assigned',$uid);update_post_meta($lead,'_nd_assigned_at',time());
  $log=get_post_meta($lead,'_nd_assign_log',true);$log=is_array($log)?$log:[];$log[]=['u'=>$uid,'at'=>time(),'why'=>$why];update_post_meta($lead,'_nd_assign_log',$log);
  $pid=(int)get_post_meta($lead,'_nd_property',true);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'lead',$why==='new'?'Khách mới được chia cho bạn':'Khách được chuyển cho bạn','Tin: '.get_the_title($pid).'. Gọi lại trong 15 phút rồi bấm “Đã gọi”.',self::url(['tab'=>'khach']));
 }
 static function route_lead($lead,$pid){
  $t=self::team_for_property($pid);if(!$t)return;
  if(empty($_POST['nd_team_consent'])&&!apply_filters('ndvn_team_consent_given',false,$lead))return; // khách chưa đồng ý chia sẻ cho nhóm → giữ như cũ
  update_post_meta($lead,'_nd_team',$t);update_post_meta($lead,'_nd_team_share_consent','1');
  $u=self::next_member($t);if($u)self::assign($lead,$t,$u,'new');
 }
 static function reassign_due(){
  $q=get_posts(['post_type'=>'nd_lead','post_status'=>'private','posts_per_page'=>50,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>'24 hours ago']],
   'meta_query'=>[['key'=>'_nd_team','compare'=>'EXISTS'],['key'=>'_nd_team_called','compare'=>'NOT EXISTS'],['key'=>'_nd_assigned_at','value'=>time()-self::WAIT,'compare'=>'<','type'=>'NUMERIC']]]);
  $n=0;foreach($q as $lead){$t=(int)get_post_meta($lead,'_nd_team',true);if(!$t||get_post_type($t)!==self::CPT)continue;
   $log=get_post_meta($lead,'_nd_assign_log',true);$tried=array_map(function($x){return (int)$x['u'];},is_array($log)?$log:[]);
   $u=self::next_member($t,$tried);
   if(!$u){if(!get_post_meta($lead,'_nd_team_lapsed',true)){update_post_meta($lead,'_nd_team_lapsed','1');update_post_meta($lead,'_nd_assigned_at',PHP_INT_MAX>>1);
     if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add(self::leader($t),'lead','Khách chưa ai gọi lại','Đã chuyển qua mọi thành viên mà chưa ai bấm “Đã gọi”. Tin: '.get_the_title((int)get_post_meta($lead,'_nd_property',true)),self::url(['tab'=>'khach']));}
    continue;}
   self::assign($lead,$t,$u,'timeout');$n++;}
  return $n;
 }
 static function team_leads($t,$days=30,$uid=0){
  $mq=[['key'=>'_nd_team','value'=>$t,'type'=>'NUMERIC']];if($uid)$mq[]=['key'=>'_nd_assigned','value'=>$uid,'type'=>'NUMERIC'];
  return get_posts(['post_type'=>'nd_lead','post_status'=>'private','posts_per_page'=>200,'no_found_rows'=>true,'date_query'=>[['after'=>$days.' days ago']],'meta_query'=>$mq]);
 }

 /* ---------- hành động ---------- */
 static function back($msg,$args=[]){wp_safe_redirect(self::url(['nd_team_msg'=>rawurlencode($msg)]+$args));exit;}
 static function guard($a){if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);check_admin_referer('nd_team_'.$a);return get_current_user_id();}
 static function p($k,$max=1000){return mb_substr(sanitize_text_field(wp_unslash($_POST[$k]??'')),0,$max);}
 static function act_create(){$u=self::guard('create');$t=self::create($u,self::p('name',80),self::p('area',80),sanitize_textarea_field(wp_unslash($_POST['desc']??'')));self::back(is_wp_error($t)?$t->get_error_message():'Đã tạo nhóm. Gửi link mời cho thành viên.');}
 static function act_join(){$u=self::guard('join');$t=self::join($u,self::p('token',40));self::back(is_wp_error($t)?$t->get_error_message():'Bạn đã vào nhóm '.get_the_title($t).'.');}
 static function act_leave(){$u=self::guard('leave');$t=self::team_of($u);if(!$t)self::back('Bạn chưa ở nhóm nào.');if(self::is_leader($u,$t))self::back('Trưởng nhóm không rời nhóm được; hãy giải tán nhóm nếu không dùng nữa.');self::drop_member($t,$u);self::back('Bạn đã rời nhóm.');}
 static function act_remove(){$u=self::guard('remove');$t=self::team_of($u);$x=absint($_POST['member']??0);if(!self::is_leader($u,$t)||$x===$u)self::back('Không thực hiện được.');self::drop_member($t,$x);self::back('Đã mời thành viên ra khỏi nhóm.');}
 static function act_token(){$u=self::guard('token');$t=self::team_of($u);if(!self::is_leader($u,$t))self::back('Chỉ trưởng nhóm làm được.');update_post_meta($t,'_nd_team_token',wp_generate_password(20,false));self::back('Đã tạo link mời mới; link cũ hết hiệu lực.');}
 static function act_settings(){$u=self::guard('settings');$t=self::team_of($u);if(!self::is_leader($u,$t))self::back('Chỉ trưởng nhóm làm được.');
  $name=self::p('name',80);if(mb_strlen($name)>=3)wp_update_post(['ID'=>$t,'post_title'=>$name]);
  update_post_meta($t,'_nd_team_area',self::p('area',80));update_post_meta($t,'_nd_team_desc',mb_substr(sanitize_textarea_field(wp_unslash($_POST['desc']??'')),0,1000));
  update_post_meta($t,'_nd_team_route',empty($_POST['route'])?'0':'1');if(isset($_POST['province']))update_post_meta($t,'_nd_team_province',absint($_POST['province']));self::back('Đã lưu cài đặt nhóm.',['tab'=>'caidat']);}
 static function act_called(){$u=self::guard('called');$lead=absint($_POST['lead']??0);$t=self::team_of($u);
  if(!$t||(int)get_post_meta($lead,'_nd_team',true)!==$t||((int)get_post_meta($lead,'_nd_assigned',true)!==$u&&!self::is_leader($u,$t)))self::back('Không thực hiện được.',['tab'=>'khach']);
  if(!get_post_meta($lead,'_nd_team_called',true)){update_post_meta($lead,'_nd_team_called',time());update_post_meta($lead,'_nd_team_called_by',$u);if(!get_post_meta($lead,'_nd_lead_status',true)||get_post_meta($lead,'_nd_lead_status',true)==='new')update_post_meta($lead,'_nd_lead_status','contacted');}
  self::back('Đã ghi nhận bạn gọi khách.',['tab'=>'khach']);}
 static function act_disband(){$u=self::guard('disband');$t=self::team_of($u);if(!self::is_leader($u,$t))self::back('Chỉ trưởng nhóm làm được.');
  foreach(self::members($t) as $m)if((int)get_user_meta($m,self::UMETA,true)===$t)delete_user_meta($m,self::UMETA);wp_update_post(['ID'=>$t,'post_status'=>'draft']);self::back('Đã giải tán nhóm.');}

 /* ---------- thống kê ---------- */
 static function stats($t){
  $m=self::members($t);$rows=[];$since=time()-30*DAY_IN_SECONDS;$week=time()-7*DAY_IN_SECONDS;
  foreach($m as $u){$rows[$u]=['live'=>0,'new30'=>0,'views'=>0,'leads'=>0,'called'=>0,'secs'=>[],'week'=>0];
   foreach(get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>$u,'posts_per_page'=>500,'fields'=>'ids','no_found_rows'=>true]) as $p){$rows[$u]['live']++;$rows[$u]['views']+=(int)get_post_meta($p,'_nd_views',true);
    $d=strtotime(get_post_field('post_date_gmt',$p).' UTC');if($d>$since)$rows[$u]['new30']++;if($d>$week)$rows[$u]['week']+=1;}}
  foreach(self::team_leads($t,30) as $l){$a=(int)get_post_meta($l->ID,'_nd_assigned',true);$c=(int)get_post_meta($l->ID,'_nd_team_called',true);$by=(int)get_post_meta($l->ID,'_nd_team_called_by',true)?:$a;
   if(isset($rows[$a]))$rows[$a]['leads']++;
   if($c&&isset($rows[$by])){$rows[$by]['called']++;$log=get_post_meta($l->ID,'_nd_assign_log',true);$at=0;foreach(is_array($log)?$log:[] as $x)if(is_array($x)&&(int)($x['u']??0)===$by)$at=(int)($x['at']??0);if($at&&$c>=$at)$rows[$by]['secs'][]=$c-$at;
    if($c>$week)$rows[$by]['week']+=3;}}
  return $rows;
 }
 static function mins($s){if(!$s)return '–';$v=array_sum($s)/count($s);return $v<60?'<1 phút':round($v/60).' phút';}

 /* ---------- giao diện ---------- */
 static function form($a,$inner,$cls=''){return '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" class="'.esc_attr($cls).'"><input type="hidden" name="action" value="nd_team_'.$a.'">'.wp_nonce_field('nd_team_'.$a,'_wpnonce',true,false).$inner.'</form>';}
 static function css(){return '<style>.ndt{max-width:1100px;margin:0 auto}.ndt h2{margin:0 0 6px}.ndt .ndt-card{background:#fff;border:1px solid #e4ebef;border-radius:18px;padding:20px;margin:0 0 16px}.ndt .ndt-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 14px}.ndt .ndt-tabs a{padding:8px 14px;border-radius:999px;background:#f4f9fa;border:1px solid #e2ebec;font-weight:600}.ndt .ndt-tabs a.on{background:#008e83;color:#fff;border-color:#008e83}.ndt table{width:100%;border-collapse:collapse;font-size:14.5px}.ndt th,.ndt td{text-align:left;padding:9px 8px;border-top:1px solid #edf2f4;vertical-align:top}.ndt th{color:#5b6b7a;font-weight:600;border-top:0}.ndt .ndt-kpi{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}.ndt .ndt-kpi div{background:#f4f9fa;border-radius:14px;padding:14px}.ndt .ndt-kpi b{display:block;font-size:26px;color:#0c243d}.ndt .ndt-kpi small{color:#5b6b7a}.ndt label{display:block;margin:0 0 10px;font-weight:600}.ndt input[type=text],.ndt textarea{width:100%;padding:10px 12px;border:1px solid #d6e1e5;border-radius:10px;font:inherit}.ndt .ndt-badge{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12.5px;font-weight:700;background:#fff4d6;color:#8a5a00;margin-left:6px}.ndt .ndt-badge.v{background:#e6f6f4;color:#007a70}.ndt .ndt-link{display:flex;gap:8px}.ndt .ndt-link input{flex:1}.ndt button,.ndt .ndt-btn{background:#008e83;color:#fff;border:0;border-radius:10px;padding:9px 16px;font-weight:700;cursor:pointer}.ndt button.ghost{background:#f4f9fa;color:#0c243d;border:1px solid #d6e1e5}.ndt .ndt-msg{background:#e6f6f4;border-radius:12px;padding:10px 14px;margin:0 0 14px}.ndt .ndt-muted{color:#5b6b7a;font-size:14px}.ndt .ndt-wrap{overflow-x:auto}.ndt select{padding:9px 10px;border:1px solid #d6e1e5;border-radius:10px;font:inherit;display:block;margin-top:4px}.ndt input[type=number]{padding:9px 10px;border:1px solid #d6e1e5;border-radius:10px;font:inherit}</style>';}
 static function page(){
  $o=self::css().'<div class="ndt">';
  if(!empty($_GET['nd_team_msg']))$o.='<div class="ndt-msg" role="status">'.esc_html(wp_unslash(rawurldecode((string)$_GET['nd_team_msg']))).'</div>';
  if(!is_user_logged_in())return $o.'<div class="ndt-card"><h2>Nhóm môi giới</h2><p>Đăng nhập để tạo nhóm hoặc vào nhóm bằng link mời.</p><a class="ndt-btn" href="'.esc_url(wp_login_url(self::url(array_filter(['join'=>sanitize_text_field(wp_unslash($_GET['join']??''))])))).'">Đăng nhập</a></div></div>';
  $u=get_current_user_id();$t=self::team_of($u);$join=preg_replace('/[^A-Za-z0-9]/','',(string)($_GET['join']??''));
  if($join&&$t===0){$f=get_posts(['post_type'=>self::CPT,'post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','meta_key'=>'_nd_team_token','meta_value'=>$join,'no_found_rows'=>true]);
   if($f)return $o.'<div class="ndt-card"><h2>Lời mời vào nhóm “'.esc_html(get_the_title($f[0])).'”</h2><p>Trưởng nhóm: '.esc_html(get_the_author_meta('display_name',self::leader($f[0]))).' · '.count(self::members($f[0])).' thành viên.</p><p class="ndt-muted">Vào nhóm, trưởng nhóm sẽ thấy các tin bạn đăng và có thể chia khách cho bạn. Bạn rời nhóm lúc nào cũng được.</p>'.self::form('join','<input type="hidden" name="token" value="'.esc_attr($join).'"><button>Vào nhóm</button>').'</div></div>';
   $o.='<div class="ndt-msg">Link mời đã hết hiệu lực. Xin trưởng nhóm link mới.</div>';}
  if(!$t)return $o.self::create_view($u).'</div>';
  $lead=self::is_leader($u,$t);$tab=sanitize_key($_GET['tab']??'tongquan');
  $tabs=['tongquan'=>'Tổng quan','khach'=>'Khách được chia','gio'=>'Giỏ hàng chung','thanhvien'=>'Thành viên'];if(class_exists('NDVN_Team_Plans')){$tabs['vi']='Ví lượt';if($lead)$tabs['goi']='Gói nhóm';}if($lead)$tabs['caidat']='Cài đặt';
  $o.='<div class="ndt-card"><h2>'.esc_html(get_the_title($t)).(get_post_meta($t,'_nd_team_founder',true)?'<span class="ndt-badge">Nhóm sáng lập</span>':'').(get_post_meta($t,'_nd_team_verified',true)?'<span class="ndt-badge v">Đã xác thực</span>':'').(class_exists('NDVN_Team_Plans')?NDVN_Team_Plans::badge($t):'').'</h2><p class="ndt-muted">'.esc_html(get_post_meta($t,'_nd_team_area',true)?:'Chưa ghi khu vực').' · '.count(self::members($t)).'/'.self::limit($t).' thành viên · '.($lead?'Bạn là trưởng nhóm':'Trưởng nhóm: '.esc_html(get_the_author_meta('display_name',self::leader($t)))).' · <a href="'.esc_url(get_permalink($t)).'" target="_blank">Xem trang nhóm công khai</a></p></div>';
  $o.='<nav class="ndt-tabs">';foreach($tabs as $k=>$v)$o.='<a class="'.($tab===$k?'on':'').'" href="'.esc_url(self::url(['tab'=>$k])).'">'.esc_html($v).'</a>';$o.='</nav>';
  $tab=isset($tabs[$tab])?$tab:'tongquan';$fn='view_'.$tab;$cls=in_array($tab,['vi','goi'],true)?'NDVN_Team_Plans':__CLASS__;return $o.$cls::$fn($t,$u,$lead).'</div>';
 }
 static function create_view($u){
  if(!self::can_create($u))return '<div class="ndt-card"><h2>Nhóm môi giới</h2><p>Bạn chưa ở nhóm nào. Muốn vào nhóm, hãy xin trưởng nhóm link mời. Muốn tự lập nhóm, đổi loại tài khoản sang <b>Môi giới</b> trong Cài đặt.</p></div>';
  $left=max(0,self::FOUNDERS-self::founders());
  return '<div class="ndt-card"><h2>Lập nhóm môi giới</h2><p>Quản lý đội trên một chỗ: giỏ hàng chung, <b>tự chia khách</b> cho thành viên, xem ai gọi lại nhanh. Miễn phí.'.($left?' <span class="ndt-badge">Còn '.$left.' suất Nhóm sáng lập</span>':'').'</p>'.
   self::form('create','<label>Tên nhóm *<input type="text" name="name" required minlength="3" maxlength="80" placeholder="VD: Nhóm Nhà Đất Bà Rịa Xanh"></label><label>Khu vực hoạt động<input type="text" name="area" maxlength="80" placeholder="VD: Bà Rịa, Long Điền, Đất Đỏ"></label><label>Giới thiệu ngắn<textarea name="desc" rows="3" maxlength="1000" placeholder="Thế mạnh của nhóm, loại nhà đất chuyên…"></textarea></label><button>Tạo nhóm</button>').'</div>';
 }
 static function view_tongquan($t,$u,$lead){
  $s=self::stats($t);$live=array_sum(array_column($s,'live'));$leads=array_sum(array_column($s,'leads'));$called=array_sum(array_column($s,'called'));$secs=[];foreach($s as $r)$secs=array_merge($secs,$r['secs']);
  $o='<div class="ndt-card"><div class="ndt-kpi"><div><b>'.$live.'</b><small>Tin đang hiển thị</small></div><div><b>'.$leads.'</b><small>Khách được chia (30 ngày)</small></div><div><b>'.($leads?round($called*100/$leads).'%':'–').'</b><small>Đã gọi lại</small></div><div><b>'.esc_html(self::mins($secs)).'</b><small>Gọi lại trung bình</small></div></div></div>';
  if(!self::has($t,'stats'))return $o.(class_exists('NDVN_Team_Plans')?NDVN_Team_Plans::upsell($t,'Bảng trưởng nhóm & xếp hạng tuần'):'').($lead?'<div class="ndt-card"><h3>Mời thành viên</h3>'.self::invite_box($t).'</div>':'');
  uasort($s,function($a,$b){return $b['week']<=>$a['week'];});
  $o.='<div class="ndt-card"><h3>Bảng xếp hạng tuần</h3><p class="ndt-muted">Điểm = tin mới trong tuần + 3 điểm mỗi khách đã gọi lại.</p><div class="ndt-wrap"><table><tr><th>#</th><th>Thành viên</th><th>Điểm tuần</th><th>Tin hiển thị</th><th>Tin mới 30 ngày</th><th>Lượt xem tin</th><th>Khách được chia</th><th>Đã gọi</th><th>Gọi lại TB</th></tr>';
  $i=0;foreach($s as $m=>$r){$i++;$o.='<tr><td>'.($i<=3?['🥇','🥈','🥉'][$i-1]:$i).'</td><td>'.esc_html(get_the_author_meta('display_name',$m)).($m===self::leader($t)?' <small class="ndt-muted">(trưởng nhóm)</small>':'').'</td><td><b>'.$r['week'].'</b></td><td>'.$r['live'].'</td><td>'.$r['new30'].'</td><td>'.$r['views'].'</td><td>'.$r['leads'].'</td><td>'.$r['called'].'</td><td>'.esc_html(self::mins($r['secs'])).'</td></tr>';}
  $o.='</table></div></div>';
  if($lead)$o.='<div class="ndt-card"><h3>Mời thành viên</h3>'.self::invite_box($t).'</div>';
  return $o;
 }
 static function invite_box($t){$link=self::url(['join'=>get_post_meta($t,'_nd_team_token',true)]);
  return '<p class="ndt-muted">Gửi link này qua Zalo/Messenger cho thành viên. Họ đăng nhập rồi bấm “Vào nhóm”.</p><div class="ndt-link"><input type="text" readonly value="'.esc_attr($link).'" onclick="this.select()"><button type="button" class="ghost" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.previousElementSibling.value);this.textContent=\'Đã chép\'">Chép link</button></div>'.self::form('token','<button class="ghost" style="margin-top:10px">Tạo link mới (vô hiệu link cũ)</button>');}
 static function view_khach($t,$u,$lead){
  $route=self::routing($t);
  $o='<div class="ndt-card"><h3>Khách được chia cho bạn</h3><p class="ndt-muted">'.($route?'Khách liên hệ tin của trưởng nhóm được chia lần lượt cho từng thành viên. Gọi lại trong 15 phút rồi bấm “Đã gọi”, nếu không khách sẽ chuyển cho người kế tiếp.':'Trưởng nhóm đang tắt tự chia khách (hoặc nhóm chưa đủ 2 người).').'</p>'.self::lead_table(self::team_leads($t,30,$u),$t,$u,false).'</div>';
  if($lead)$o.='<div class="ndt-card"><h3>Tất cả khách của nhóm (30 ngày)</h3>'.self::lead_table(self::team_leads($t,30),$t,$u,true).'</div>';
  return $o;
 }
 static function lead_table($leads,$t,$u,$all){
  if(!$leads)return '<p class="ndt-muted">Chưa có khách.</p>';
  $o='<div class="ndt-wrap"><table><tr><th>Lúc</th><th>Khách</th><th>Tin</th>'.($all?'<th>Đang giao cho</th>':'').'<th>Trạng thái</th></tr>';
  foreach($leads as $l){$pid=(int)get_post_meta($l->ID,'_nd_property',true);$a=(int)get_post_meta($l->ID,'_nd_assigned',true);$c=(int)get_post_meta($l->ID,'_nd_team_called',true);$mine=$a===$u;
   $show=$mine||$all;$phone=(string)get_post_meta($l->ID,'_nd_phone',true);
   $who=$show?esc_html((string)get_post_meta($l->ID,'_nd_name',true)).'<br><a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',$phone)).'">'.esc_html($phone).'</a>'.(($m=(string)get_post_meta($l->ID,'_nd_message',true))?'<br><small class="ndt-muted">'.esc_html(mb_substr($m,0,140)).'</small>':''):'<span class="ndt-muted">Đã chuyển cho người khác</span>';
   $st=$c?'✅ Đã gọi · '.esc_html(get_the_author_meta('display_name',(int)get_post_meta($l->ID,'_nd_team_called_by',true))):(get_post_meta($l->ID,'_nd_team_lapsed',true)?'⚠️ Chưa ai gọi':(($mine||$all)?self::form('called','<input type="hidden" name="lead" value="'.(int)$l->ID.'"><button>Đã gọi</button>'):'⏳'));
   $o.='<tr><td>'.esc_html(get_date_from_gmt($l->post_date_gmt,'d/m H:i')).'</td><td>'.$who.'</td><td><a href="'.esc_url(get_permalink($pid)).'" target="_blank">'.esc_html(mb_substr(get_the_title($pid),0,60)).'</a></td>'.($all?'<td>'.esc_html($a?get_the_author_meta('display_name',$a):'–').'</td>':'').'<td>'.$st.'</td></tr>';}
  return $o.'</table></div>';
 }
 static function view_gio($t,$u,$lead){
  $m=self::members($t);$q=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending'],'author__in'=>$m?:[0],'posts_per_page'=>200,'no_found_rows'=>true]);
  $o='<div class="ndt-card"><h3>Giỏ hàng chung ('.count($q).' tin)</h3><p class="ndt-muted">Tất cả tin của các thành viên. Ai cũng xem được để giới thiệu chéo cho khách.</p>';
  if(!$q)return $o.'<p class="ndt-muted">Nhóm chưa có tin. <a href="'.esc_url(home_url('/dang-tin/')).'">Đăng tin ngay</a>.</p></div>';
  $o.='<div class="ndt-wrap"><table><tr><th>Tin</th><th>Giá</th><th>Người đăng</th><th>Lượt xem</th><th>Khách</th><th>Trạng thái</th></tr>';
  foreach($q as $p){$o.='<tr><td><a href="'.esc_url(get_permalink($p)).'" target="_blank">'.esc_html(mb_substr(get_the_title($p),0,70)).'</a></td><td>'.esc_html(function_exists('nd_price')?nd_price($p->ID):'').'</td><td>'.esc_html(get_the_author_meta('display_name',(int)$p->post_author)).'</td><td>'.(int)get_post_meta($p->ID,'_nd_views',true).'</td><td>'.(int)get_post_meta($p->ID,'_nd_lead_count',true).'</td><td>'.($p->post_status==='publish'?'Đang hiển thị':'Chờ duyệt').'</td></tr>';}
  return $o.'</table></div></div>';
 }
 static function view_thanhvien($t,$u,$lead){
  $o='<div class="ndt-card"><h3>Thành viên ('.count(self::members($t)).'/'.self::limit($t).')</h3><div class="ndt-wrap"><table><tr><th>Tên</th><th>Vai trò</th><th></th></tr>';
  foreach(self::members($t) as $m){$isl=$m===self::leader($t);$o.='<tr><td>'.esc_html(get_the_author_meta('display_name',$m)).'</td><td>'.($isl?'Trưởng nhóm':'Thành viên').'</td><td>'.(($lead&&!$isl)?self::form('remove','<input type="hidden" name="member" value="'.(int)$m.'"><button class="ghost" onclick="return confirm(\'Mời thành viên này ra khỏi nhóm?\')">Mời ra</button>'):'').'</td></tr>';}
  $o.='</table></div></div>';
  if($lead)$o.='<div class="ndt-card"><h3>Mời thành viên</h3>'.self::invite_box($t).'</div>';
  else $o.='<div class="ndt-card">'.self::form('leave','<button class="ghost" onclick="return confirm(\'Rời nhóm này?\')">Rời nhóm</button>').'</div>';
  return $o;
 }
 static function view_caidat($t,$u,$lead){
  if(!$lead)return '';
  return '<div class="ndt-card"><h3>Cài đặt nhóm</h3>'.self::form('settings','<label>Tên nhóm<input type="text" name="name" maxlength="80" value="'.esc_attr(get_the_title($t)).'"></label><label>Khu vực hoạt động<input type="text" name="area" maxlength="80" value="'.esc_attr(get_post_meta($t,'_nd_team_area',true)).'"></label><label>Giới thiệu ngắn<textarea name="desc" rows="3" maxlength="1000">'.esc_textarea(get_post_meta($t,'_nd_team_desc',true)).'</textarea></label>'.(class_exists('NDVN_Team_Plans')?'<label>Tỉnh/thành chính (để hiện ở mục Nhóm nổi bật)'.NDVN_Team_Plans::province_select(get_post_meta($t,'_nd_team_province',true)).'</label>':'').'<label style="font-weight:500"><input type="checkbox" name="route" value="1" '.checked(get_post_meta($t,'_nd_team_route',true),'1',false).'>'.(self::has($t,'route')?'':' 🔒 (cần gói Nhóm Pro)').' Tự chia khách của tin trưởng nhóm cho các thành viên (lần lượt, quá 15 phút chưa gọi thì chuyển người kế)</label><button>Lưu</button>').'</div>'.
   '<div class="ndt-card"><h3>Giải tán nhóm</h3><p class="ndt-muted">Thành viên sẽ ra khỏi nhóm; tin của họ vẫn giữ nguyên.</p>'.self::form('disband','<button class="ghost" onclick="return confirm(\'Giải tán nhóm? Không hoàn tác được.\')">Giải tán nhóm</button>').'</div>';
 }

 /* ---------- trang nhóm công khai ---------- */
 static function public_listings($t,$n=12){$m=self::members($t);return $m?new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','author__in'=>$m,'posts_per_page'=>$n]):null;}
 static function robots($r){if(is_singular(self::CPT)){$q=self::public_listings(get_queried_object_id(),3);if(!$q||$q->found_posts<3)$r['noindex']=true;}return $r;}
 static function public_content($c){
  if(!is_singular(self::CPT)||!in_the_loop()||!is_main_query())return $c;$t=get_the_ID();$q=self::public_listings($t);
  $o=self::css().'<div class="ndt"><div class="ndt-card"><p class="ndt-muted">Nhóm môi giới trên NHADATVN.VN'.(get_post_meta($t,'_nd_team_founder',true)?'<span class="ndt-badge">Nhóm sáng lập</span>':'').(get_post_meta($t,'_nd_team_verified',true)?'<span class="ndt-badge v">Đã xác thực</span>':'').'</p>';
  if($a=get_post_meta($t,'_nd_team_area',true))$o.='<p><b>Khu vực:</b> '.esc_html($a).'</p>';
  if($d=get_post_meta($t,'_nd_team_desc',true))$o.='<p>'.nl2br(esc_html($d)).'</p>';
  $o.='<p><b>Thành viên:</b> ';$names=[];foreach(self::members($t) as $m)$names[]='<a href="'.esc_url(add_query_arg('nd_poster',$m,home_url('/nha-dat/'))).'">'.esc_html(get_the_author_meta('display_name',$m)).'</a>';$o.=implode(', ',$names).'</p></div>';
  if($q&&$q->have_posts()){$o.='<h2>Tin của nhóm ('.(int)$q->found_posts.')</h2><div class="nd-grid">';ob_start();while($q->have_posts()){$q->the_post();if(function_exists('nd_card'))nd_card();else echo '<p><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></p>';}wp_reset_postdata();$o.=ob_get_clean().'</div>';}
  else $o.='<p class="ndt-muted">Nhóm chưa có tin đang hiển thị.</p>';
  return $o.'</div>';
 }
 static function admin_box($post){wp_nonce_field('nd_team_admin','nd_team_admin_n');$m=self::members($post->ID);
  echo '<p>Trưởng nhóm: <b>'.esc_html(get_the_author_meta('display_name',self::leader($post->ID))).'</b><br>Thành viên: '.count($m).'<br>Nhóm sáng lập: '.(get_post_meta($post->ID,'_nd_team_founder',true)?'Có':'Không').'</p><label><input type="checkbox" name="nd_team_verified" value="1" '.checked(get_post_meta($post->ID,'_nd_team_verified',true),'1',false).'> Đã xác thực</label>';}
 static function admin_save($id,$post){if(!isset($_POST['nd_team_admin_n'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nd_team_admin_n'])),'nd_team_admin')||!current_user_can('edit_others_posts'))return;
  if(!empty($_POST['nd_team_verified']))update_post_meta($id,'_nd_team_verified','1');else delete_post_meta($id,'_nd_team_verified');}
}
NDVN_Teams::boot();
