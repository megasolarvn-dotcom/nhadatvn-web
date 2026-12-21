<?php
/**
 * Nhóm môi giới – Đợt 2: gói Nhóm (trả phí), ví lượt dùng chung, Nhóm nổi bật khu vực.
 * - Bán gói mặc định TẮT: khi tắt, mọi nhóm dùng đủ tính năng miễn phí như đợt 1.
 * - Khi bật: Miễn phí (≤3 người, giỏ hàng chung + trang nhóm), Nhóm Pro (≤10, đủ tính năng), Doanh nghiệp (≤30, thêm Nổi bật khu vực).
 * - Nhóm sáng lập: dùng Pro miễn phí N tháng kể từ ngày bật bán (nếu giữ ≥ X tin đang hiển thị), sau đó giảm % mãi mãi.
 * - Đơn chuyển khoản: chỉ cấp gói khi nhân viên xác nhận đã nhận tiền (Điều hành → Duyệt đơn).
 * - Ví lượt chung: chuyển lượt đẩy tin (lượt combo) giữa trưởng nhóm và thành viên; không tạo thêm lượt.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Team_Plans{
 const ORDER='nd_team_order'; const OPT='ndvn_team_plans'; const MONTH=30*DAY_IN_SECONDS;
 const LIMITS=['free'=>3,'pro'=>10,'business'=>30,'open'=>30];
 const NAMES=['free'=>'Miễn phí','pro'=>'Nhóm Pro','business'=>'Doanh nghiệp','open'=>'Miễn phí (giai đoạn đầu)'];

 static function boot(){
  add_action('init',function(){register_post_type(self::ORDER,['label'=>'Đơn gói nhóm','public'=>false,'show_ui'=>false,'supports'=>['title']]);});
  add_action('admin_post_nd_team_order',[__CLASS__,'order']);
  add_action('admin_post_nd_team_decide',[__CLASS__,'decide']);
  add_action('admin_post_nd_team_give',[__CLASS__,'give']);
  add_action('admin_post_nd_team_plans_save',[__CLASS__,'save_settings']);
  add_action('admin_post_nd_team_admin_set',[__CLASS__,'admin_set']);
  add_filter('ndvn_order_groups',[__CLASS__,'order_group']);
  add_filter('ndvn_order_what',function($w,$type,$id){return $type===self::ORDER?(self::NAMES[get_post_meta($id,'_nd_to_plan',true)]??'Gói nhóm').' · '.(int)get_post_meta($id,'_nd_to_months',true).' tháng · '.get_the_title((int)get_post_meta($id,'_nd_to_team',true)):$w;},10,3);
  add_filter('ndvn_ops_tabs',function($t){$t['teams']='Nhóm môi giới';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['teams']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['teams']='groups';return $s;});
  add_action('ndvn_ops_tab_teams',[__CLASS__,'ops_tab']);
  add_action('init',function(){if(!wp_next_scheduled('ndvn_team_daily'))wp_schedule_event(time()+3600,'daily','ndvn_team_daily');});
  add_action('ndvn_team_daily',[__CLASS__,'daily']);
 }

 /* ---------- cấu hình ---------- */
 static function cfg(){$d=['on'=>0,'pro'=>199000,'business'=>599000,'founder_pct'=>50,'founder_months'=>6,'founder_min'=>10,'start'=>0];$c=get_option(self::OPT,[]);return array_merge($d,is_array($c)?$c:[]);}
 static function on(){return !empty(self::cfg()['on']);}
 static function live($t){$m=NDVN_Teams::members($t);if(!$m)return 0;$q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','author__in'=>$m,'posts_per_page'=>1,'fields'=>'ids']);return (int)$q->found_posts;}
 static function founder_free_until(){$c=self::cfg();return $c['start']?(int)$c['start']+(int)$c['founder_months']*self::MONTH:0;}
 static function founder_trial($t){if(!self::on()||get_post_meta($t,'_nd_team_founder',true)!=='1')return false;$u=self::founder_free_until();return $u>time()&&self::live($t)>=(int)self::cfg()['founder_min'];}
 static function paid($t){$p=(string)get_post_meta($t,'_nd_team_plan',true);return (isset(self::LIMITS[$p])&&(int)get_post_meta($t,'_nd_team_plan_until',true)>time())?$p:'';}
 /** Gói đang có hiệu lực của nhóm. */
 static function plan($t){if(!self::on())return 'open';$p=self::paid($t);if($p)return $p;if(self::founder_trial($t))return 'pro';return 'free';}
 static function limit($t){return self::LIMITS[self::plan($t)];}
 /** route = tự chia khách, stats = bảng trưởng nhóm, wallet = ví lượt chung, featured = nổi bật khu vực */
 static function has($t,$f){$p=self::plan($t);if($f==='featured')return $p==='business'||(int)get_post_meta($t,'_nd_team_featured_until',true)>time();return $p!=='free';}
 static function price($t,$plan){$c=self::cfg();$v=(int)($c[$plan]??0);if(get_post_meta($t,'_nd_team_founder',true)==='1')$v=(int)round($v*(100-(int)$c['founder_pct'])/100/1000)*1000;return max(0,$v);}

 /* ---------- đơn hàng ---------- */
 static function back($msg){wp_safe_redirect(add_query_arg(['tab'=>'goi','nd_team_msg'=>rawurlencode($msg)],home_url('/'.NDVN_Teams::PAGE.'/')));exit;}
 static function create_order($uid,$plan,$months){
  $t=NDVN_Teams::team_of($uid);
  if(!$t||!NDVN_Teams::is_leader($uid,$t))return new WP_Error('o','Chỉ trưởng nhóm đặt được gói.');
  if(!self::on())return new WP_Error('o','Hiện các nhóm đang dùng miễn phí, chưa cần mua gói.');
  if(!in_array($plan,['pro','business'],true)||!in_array($months,[1,3,6,12],true))return new WP_Error('o','Gói không hợp lệ.');
  $dup=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_to_team','value'=>$t],['key'=>'_nd_to_status','value'=>'pending']]]);
  if($dup)return new WP_Error('o','Nhóm đang có đơn chờ xác nhận. Vui lòng chuyển khoản cho đơn đó trước.');
  $price=self::price($t,$plan)*$months;
  $id=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_author'=>$uid,'post_title'=>self::NAMES[$plan].' · '.get_the_title($t).' · '.current_time('Y-m-d H:i')],true);
  if(is_wp_error($id))return $id;
  foreach(['code'=>'NDTEAM-'.$id,'team'=>$t,'plan'=>$plan,'months'=>$months,'price'=>$price,'status'=>'pending'] as $k=>$v)update_post_meta($id,'_nd_to_'.$k,$v);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Đã tạo đơn gói nhóm','Đơn NDTEAM-'.$id.' đang chờ chuyển khoản và đối soát.',add_query_arg('tab','goi',home_url('/'.NDVN_Teams::PAGE.'/')));
  wp_mail(get_option('admin_email'),'NHADATVN.VN: đơn gói nhóm mới','Đơn NDTEAM-'.$id.' ('.number_format($price,0,',','.').'đ) chờ đối soát trong Điều hành → Duyệt đơn.');
  return $id;
 }
 static function order(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);check_admin_referer('nd_team_order');
  $r=self::create_order(get_current_user_id(),sanitize_key($_POST['plan']??''),absint($_POST['months']??0));
  self::back(is_wp_error($r)?$r->get_error_message():'Đã tạo đơn. Chuyển khoản theo hướng dẫn bên dưới; gói được bật sau khi đối soát.');
 }
 /** Cấp gói sau khi nhân viên xác nhận đã nhận tiền. */
 static function apply($id,$choice,$by){
  if(get_post_type($id)!==self::ORDER||!in_array($choice,['approve','reject'],true))return new WP_Error('o','Đơn không hợp lệ.');
  $lock='nd_team_order_lock_'.$id;if(!NhaDep_AI_Commerce_Experience::lock($lock))return new WP_Error('o','Đơn đang được xử lý.');
  wp_cache_delete($id,'post_meta');
  if(get_post_meta($id,'_nd_to_status',true)!=='pending'){NhaDep_AI_Commerce_Experience::unlock($lock);return new WP_Error('o','Đơn đã xử lý.');}
  $t=(int)get_post_meta($id,'_nd_to_team',true);$plan=(string)get_post_meta($id,'_nd_to_plan',true);$m=(int)get_post_meta($id,'_nd_to_months',true);
  if($choice==='approve'){
   if(get_post_type($t)!==NDVN_Teams::CPT||!in_array($plan,['pro','business'],true)||$m<1){NhaDep_AI_Commerce_Experience::unlock($lock);return new WP_Error('o','Đơn thiếu dữ liệu; chưa cấp gói.');}
   $cur=self::paid($t);$until=(int)get_post_meta($t,'_nd_team_plan_until',true);$base=max(time(),$until);
   if($cur&&$cur!==$plan&&$until>time()){ // đổi gói: quy đổi thời gian còn lại theo giá
    $c=self::cfg();$left=$until-time();$base=time()+(int)round($left*max(1,(int)$c[$cur])/max(1,(int)$c[$plan]));}
   update_post_meta($t,'_nd_team_plan',$plan);update_post_meta($t,'_nd_team_plan_until',$base+$m*self::MONTH);delete_post_meta($t,'_nd_team_reminded');
  }
  update_post_meta($id,'_nd_to_status',$choice==='approve'?'approved':'rejected');update_post_meta($id,'_nd_to_decided_by',(int)$by);update_post_meta($id,'_nd_to_decided_at',current_time('mysql',true));
  NhaDep_AI_Commerce_Experience::unlock($lock);
  $leader=(int)get_post_field('post_author',$id);
  if($leader&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($leader,'billing',$choice==='approve'?'Đã bật '.self::NAMES[$plan].' cho nhóm':'Đơn gói nhóm bị từ chối',$choice==='approve'?'Gói có hiệu lực đến '.wp_date('d/m/Y',(int)get_post_meta($t,'_nd_team_plan_until',true)).'.':'Liên hệ hỗ trợ để biết thêm chi tiết.',add_query_arg('tab','goi',home_url('/'.NDVN_Teams::PAGE.'/')));
  return true;
 }
 static function decide(){
  if(!(current_user_can('manage_options')||current_user_can('nd_review_payments')))wp_die('Không đủ quyền.',403);
  $id=absint($_POST['order_id']??0);check_admin_referer('nd_team_decide_'.$id,'nd_team_nonce');
  $r=self::apply($id,sanitize_key($_POST['decision']??''),get_current_user_id());if(is_wp_error($r))wp_die(esc_html($r->get_error_message()),409);
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments'));exit;
 }
 static function order_group($g){$g[]=['Gói nhóm môi giới',self::ORDER,'_nd_to_status','_nd_to_price','nd_team_decide','nd_team_nonce','nd_team_decide_','id'=>'order_id','field'=>'decision','values'=>['approve','reject'],'code'=>'_nd_to_code','prefix'=>'NDTEAM-','property'=>'','owner'=>''];return $g;}
 static function daily(){
  if(!self::on()||!class_exists('NhaDep_AI_Notifications'))return;
  $teams=get_posts(['post_type'=>NDVN_Teams::CPT,'post_status'=>'publish','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'_nd_team_plan_until','meta_value'=>time(),'meta_compare'=>'>','meta_type'=>'NUMERIC']);
  foreach($teams as $t){$u=(int)get_post_meta($t,'_nd_team_plan_until',true);if($u-time()<3*DAY_IN_SECONDS&&!get_post_meta($t,'_nd_team_reminded',true)){update_post_meta($t,'_nd_team_reminded','1');
   NhaDep_AI_Notifications::add(NDVN_Teams::leader($t),'billing','Gói nhóm sắp hết hạn','Gói '.self::NAMES[self::paid($t)?:'pro'].' của nhóm hết hạn ngày '.wp_date('d/m/Y',$u).'. Gia hạn để giữ tự chia khách và bảng trưởng nhóm.',add_query_arg('tab','goi',home_url('/'.NDVN_Teams::PAGE.'/')));}}
 }

 /* ---------- ví lượt chung ---------- */
 static function give_credits($from,$to,$n){
  $t=NDVN_Teams::team_of($from);$n=(int)$n;
  if(!$t||NDVN_Teams::team_of($to)!==$t||$from===$to)return new WP_Error('w','Chỉ chuyển được cho người trong cùng nhóm.');
  if(!NDVN_Teams::is_leader($from,$t)&&!NDVN_Teams::is_leader($to,$t))return new WP_Error('w','Thành viên chỉ trả lượt lại cho trưởng nhóm.');
  if(!self::has($t,'wallet'))return new WP_Error('w','Ví lượt chung có trong gói Nhóm Pro.');
  if($n<1||$n>100)return new WP_Error('w','Số lượt không hợp lệ.');
  $a='nd_bc_wallet_lock_'.min($from,$to);$b='nd_bc_wallet_lock_'.max($from,$to);
  if(!NhaDep_AI_Commerce_Experience::lock($a))return new WP_Error('w','Ví đang bận, thử lại sau ít phút.');
  if(!NhaDep_AI_Commerce_Experience::lock($b)){NhaDep_AI_Commerce_Experience::unlock($a);return new WP_Error('w','Ví đang bận, thử lại sau ít phút.');}
  wp_cache_delete($from,'user_meta');wp_cache_delete($to,'user_meta');
  $have=max(0,(int)get_user_meta($from,'_nd_bc_credits',true));
  if($have<$n){NhaDep_AI_Commerce_Experience::unlock($b);NhaDep_AI_Commerce_Experience::unlock($a);return new WP_Error('w','Không đủ lượt (còn '.$have.').');}
  update_user_meta($from,'_nd_bc_credits',$have-$n);update_user_meta($to,'_nd_bc_credits',max(0,(int)get_user_meta($to,'_nd_bc_credits',true))+$n);
  NhaDep_AI_Commerce_Experience::unlock($b);NhaDep_AI_Commerce_Experience::unlock($a);
  $log=get_post_meta($t,'_nd_team_wallet_log',true);$log=is_array($log)?$log:[];array_unshift($log,['f'=>$from,'t'=>$to,'n'=>$n,'at'=>time()]);update_post_meta($t,'_nd_team_wallet_log',array_slice($log,0,50));
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($to,'billing','Bạn nhận '.$n.' lượt đẩy tin',get_the_author_meta('display_name',$from).' vừa chuyển cho bạn '.$n.' lượt đẩy tin trong nhóm.',home_url('/luot-day-cua-toi/'));
  return true;
 }
 static function give(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);check_admin_referer('nd_team_give');
  $r=self::give_credits(get_current_user_id(),absint($_POST['to']??0),absint($_POST['n']??0));
  wp_safe_redirect(add_query_arg(['tab'=>'vi','nd_team_msg'=>rawurlencode(is_wp_error($r)?$r->get_error_message():'Đã chuyển lượt.')],home_url('/'.NDVN_Teams::PAGE.'/')));exit;
 }

 /* ---------- giao diện trong trang nhóm ---------- */
 static function badge($t){$p=self::plan($t);return $p==='open'?'':'<span class="ndt-badge v">'.esc_html(self::NAMES[$p]).'</span>';}
 static function upsell($t,$what){
  $lead=NDVN_Teams::is_leader(get_current_user_id(),$t);
  return '<div class="ndt-card"><h3>🔒 '.esc_html($what).'</h3><p>Tính năng này có trong gói <b>Nhóm Pro</b>. '.($lead?'<a class="ndt-btn" href="'.esc_url(add_query_arg('tab','goi',home_url('/'.NDVN_Teams::PAGE.'/'))).'">Xem gói nhóm</a>':'Nhờ trưởng nhóm nâng cấp gói.').'</p></div>';
 }
 static function view_goi($t,$u,$lead){
  $c=self::cfg();$p=self::plan($t);$f=get_post_meta($t,'_nd_team_founder',true)==='1';
  $o='<div class="ndt-card"><h3>Gói của nhóm: '.esc_html(self::NAMES[$p]).'</h3>';
  if($p==='open')return $o.'<p>Giai đoạn đầu: <b>mọi nhóm được dùng đủ tính năng miễn phí</b> (tối đa '.self::LIMITS['open'].' người). Khi web áp dụng gói trả phí, nhóm sẽ được báo trước.'.($f?' Nhóm của bạn là <b>Nhóm sáng lập</b>: được dùng Nhóm Pro miễn phí '.(int)$c['founder_months'].' tháng đầu (nếu giữ từ '.(int)$c['founder_min'].' tin đang hiển thị) và giảm '.(int)$c['founder_pct'].'% mãi mãi sau đó.':'').'</p></div>';
  $paid=self::paid($t);
  if($paid)$o.='<p>Hiệu lực đến <b>'.esc_html(wp_date('d/m/Y',(int)get_post_meta($t,'_nd_team_plan_until',true))).'</b>.</p>';
  elseif(self::founder_trial($t))$o.='<p>Nhóm sáng lập: dùng Nhóm Pro miễn phí đến <b>'.esc_html(wp_date('d/m/Y',self::founder_free_until())).'</b> (cần giữ từ '.(int)$c['founder_min'].' tin đang hiển thị; hiện có '.self::live($t).').</p>';
  elseif($f&&self::founder_free_until()>time())$o.='<p>Nhóm sáng lập: cần từ <b>'.(int)$c['founder_min'].' tin đang hiển thị</b> để dùng Nhóm Pro miễn phí (hiện có '.self::live($t).').</p>';
  $o.='</div>';
  $rows=[['','Miễn phí','Nhóm Pro','Doanh nghiệp'],['Số thành viên','3','10','30'],['Giỏ hàng chung, trang nhóm','✓','✓','✓'],['Tự chia khách, quá 15 phút tự chuyển','–','✓','✓'],['Bảng trưởng nhóm, xếp hạng tuần','–','✓','✓'],['Ví lượt dùng chung','–','✓','✓'],['Nổi bật trên trang tỉnh/thành','–','–','✓'],
   ['Giá / tháng','0đ',self::money(self::price($t,'pro'),(int)$c['pro'],$f),self::money(self::price($t,'business'),(int)$c['business'],$f)]];
  $o.='<div class="ndt-card"><div class="ndt-wrap"><table>';foreach($rows as $i=>$r){$o.='<tr>';foreach($r as $j=>$x)$o.=$i===0?'<th>'.esc_html($x).'</th>':'<td>'.($j===0?esc_html($x):$x).'</td>';$o.='</tr>';}$o.='</table></div>';
  if($lead){$o.='<h3 style="margin-top:18px">Đăng ký / gia hạn</h3>'.NDVN_Teams::form('order','<label>Gói<select name="plan"><option value="pro">Nhóm Pro</option><option value="business">Doanh nghiệp</option></select></label><label>Thời gian<select name="months"><option value="1">1 tháng</option><option value="3">3 tháng</option><option value="6">6 tháng</option><option value="12">12 tháng</option></select></label><button>Tạo đơn chuyển khoản</button><p class="ndt-muted">Gói được bật sau khi nhân viên đối soát tiền. Gia hạn sớm được cộng nối tiếp thời gian còn lại.</p>');}
  $o.='</div>';
  $orders=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>10,'meta_key'=>'_nd_to_team','meta_value'=>$t]);
  if($orders&&$lead){$o.='<div class="ndt-card"><h3>Đơn của nhóm</h3>';foreach($orders as $x){$st=(string)get_post_meta($x->ID,'_nd_to_status',true);$o.='<p><b>'.esc_html(get_post_meta($x->ID,'_nd_to_code',true)).'</b> · '.esc_html(self::NAMES[get_post_meta($x->ID,'_nd_to_plan',true)]??'').' · '.(int)get_post_meta($x->ID,'_nd_to_months',true).' tháng · '.esc_html(number_format((int)get_post_meta($x->ID,'_nd_to_price',true),0,',','.')).'đ · '.esc_html(['pending'=>'Chờ đối soát','approved'=>'Đã kích hoạt','rejected'=>'Đã từ chối'][$st]??$st).'</p>';
    if($st==='pending'&&class_exists('NhaDep_AI_Commerce_Experience'))$o.=NhaDep_AI_Commerce_Experience::payment_box((string)get_post_meta($x->ID,'_nd_to_code',true),(int)get_post_meta($x->ID,'_nd_to_price',true));}
   $o.='</div>';}
  return $o;
 }
 static function money($v,$base,$f){return $f&&$v<$base?'<s class="ndt-muted">'.number_format($base,0,',','.').'đ</s> <b>'.number_format($v,0,',','.').'đ</b>':'<b>'.number_format($v,0,',','.').'đ</b>';}
 static function view_vi($t,$u,$lead){
  if(!self::has($t,'wallet'))return self::upsell($t,'Ví lượt dùng chung');
  $bal=function($x){return max(0,(int)get_user_meta($x,'_nd_bc_credits',true));};
  $o='<div class="ndt-card"><h3>Ví lượt đẩy tin của nhóm</h3><p class="ndt-muted">Trưởng nhóm mua lượt đẩy (combo) rồi chia cho thành viên. Thành viên dùng lượt để đặt lịch đẩy tin của mình trong mục <a href="'.esc_url(home_url('/luot-day-cua-toi/')).'">Lượt đẩy của tôi</a>. Thành viên có thể trả lượt lại cho trưởng nhóm.</p><p>Bạn đang có <b>'.$bal($u).' lượt</b>. <a href="'.esc_url(home_url('/combo-day-tin/')).'">Mua thêm lượt</a></p>';
  $opts='';foreach(NDVN_Teams::members($t) as $m)if($m!==$u&&($lead||NDVN_Teams::is_leader($m,$t)))$opts.='<option value="'.(int)$m.'">'.esc_html(get_the_author_meta('display_name',$m)).' (đang có '.$bal($m).')</option>';
  if($opts&&$bal($u)>0)$o.=NDVN_Teams::form('give','<label>Chuyển cho<select name="to">'.$opts.'</select></label><label>Số lượt<input type="number" name="n" min="1" max="'.min(100,$bal($u)).'" value="1" style="width:120px"></label><button>Chuyển lượt</button>');
  $o.='</div>';
  $log=get_post_meta($t,'_nd_team_wallet_log',true);
  if($log){$o.='<div class="ndt-card"><h3>Lịch sử chuyển lượt</h3><div class="ndt-wrap"><table><tr><th>Lúc</th><th>Từ</th><th>Đến</th><th>Số lượt</th></tr>';foreach(array_slice($log,0,20) as $x)$o.='<tr><td>'.esc_html(wp_date('d/m H:i',(int)$x['at'])).'</td><td>'.esc_html(get_the_author_meta('display_name',(int)$x['f'])).'</td><td>'.esc_html(get_the_author_meta('display_name',(int)$x['t'])).'</td><td>'.(int)$x['n'].'</td></tr>';$o.='</table></div></div>';}
  return $o;
 }

 /* ---------- nổi bật khu vực ---------- */
 static function featured_teams($term_id,$n=3){
  $ids=get_posts(['post_type'=>NDVN_Teams::CPT,'post_status'=>'publish','posts_per_page'=>50,'fields'=>'ids','meta_key'=>'_nd_team_province','meta_value'=>(int)$term_id,'no_found_rows'=>true]);
  $ids=array_values(array_filter($ids,function($t){return self::has($t,'featured')&&self::live($t)>0;}));shuffle($ids);return array_slice($ids,0,$n);
 }
 static function featured_box($term_id){
  $ids=self::featured_teams($term_id);if(!$ids)return '';$term=get_term($term_id);
  $o='<section class="ndt-feat" aria-label="Nhóm môi giới nổi bật"><style>.ndt-feat{margin:14px 0 18px}.ndt-feat h2{font-size:18px;margin:0 0 10px}.ndt-feat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}.ndt-feat a.ndt-feat-card{display:block;background:#fff;border:1px solid #e4ebef;border-radius:16px;padding:14px 16px;color:inherit;text-decoration:none}.ndt-feat a.ndt-feat-card:hover{border-color:#008e83}.ndt-feat b{display:block;font-size:16px;color:#0c243d}.ndt-feat small{color:#5b6b7a}.ndt-feat .tag{display:inline-block;font-size:11.5px;font-weight:700;color:#007a70;background:#e6f6f4;border-radius:999px;padding:2px 8px;margin-bottom:6px}</style><h2>Nhóm môi giới nổi bật'.($term&&!is_wp_error($term)?' tại '.esc_html($term->name):'').'</h2><div class="ndt-feat-grid">';
  foreach($ids as $t)$o.='<a class="ndt-feat-card" href="'.esc_url(get_permalink($t)).'"><span class="tag">Nổi bật</span><b>'.esc_html(get_the_title($t)).'</b><small>'.count(NDVN_Teams::members($t)).' môi giới · '.self::live($t).' tin đang rao'.(($a=get_post_meta($t,'_nd_team_area',true))?' · '.esc_html($a):'').'</small></a>';
  return $o.'</div></section>';
 }
 /** Ô Nhóm nổi bật trên trang danh sách lọc theo tỉnh/thành (trang 1). */
 static function archive_box(){
  if(!is_post_type_archive('nd_property')||max(1,(int)get_query_var('paged'))>1||empty($_GET['nd_location'])||!is_scalar($_GET['nd_location']))return '';
  $term=get_term_by('slug',sanitize_title(wp_unslash($_GET['nd_location'])),'nd_location');if(!$term||is_wp_error($term))return '';
  while((int)$term->parent){$p=get_term((int)$term->parent,'nd_location');if(!$p||is_wp_error($p))break;$term=$p;}
  return self::featured_box((int)$term->term_id);
 }
 static function provinces(){$t=get_terms(['taxonomy'=>'nd_location','parent'=>0,'hide_empty'=>false]);return is_wp_error($t)?[]:$t;}
 static function province_select($cur){$o='<select name="province"><option value="0">— Chọn tỉnh/thành —</option>';foreach(self::provinces() as $p)$o.='<option value="'.(int)$p->term_id.'" '.selected((int)$cur,(int)$p->term_id,false).'>'.esc_html($p->name).'</option>';return $o.'</select>';}

 /* ---------- Điều hành ---------- */
 static function save_settings(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);check_admin_referer('nd_team_plans_save');$c=self::cfg();$was=!empty($c['on']);
  $c['on']=empty($_POST['on'])?0:1;foreach(['pro','business'] as $k)$c[$k]=max(0,min(100000000,absint($_POST[$k]??$c[$k])));
  $c['founder_pct']=max(0,min(100,absint($_POST['founder_pct']??50)));$c['founder_months']=max(0,min(24,absint($_POST['founder_months']??6)));$c['founder_min']=max(0,min(500,absint($_POST['founder_min']??10)));
  if($c['on']&&!$was&&!$c['start'])$c['start']=time();
  update_option(self::OPT,$c,false);wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=teams&saved=1'));exit;
 }
 static function admin_set(){
  if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);$t=absint($_POST['team']??0);check_admin_referer('nd_team_admin_set_'.$t);
  if(get_post_type($t)!==NDVN_Teams::CPT)wp_die('Nhóm không hợp lệ.',400);
  if(!empty($_POST['verified']))update_post_meta($t,'_nd_team_verified','1');else delete_post_meta($t,'_nd_team_verified');
  $d=absint($_POST['feat_days']??0);if(isset($_POST['feat_off']))delete_post_meta($t,'_nd_team_featured_until');elseif($d)update_post_meta($t,'_nd_team_featured_until',max(time(),(int)get_post_meta($t,'_nd_team_featured_until',true))+$d*DAY_IN_SECONDS);
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=teams&saved=1'));exit;
 }
 static function ops_tab(){
  if(!current_user_can('manage_options'))return;$c=self::cfg();$f=function($a,$in){return '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr($a).'">'.$in.'</form>';};
  if(!empty($_GET['saved']))echo '<div class="nd-ops-panel"><p>✅ Đã lưu.</p></div>';
  echo '<div class="nd-ops-panel"><h3>Gói nhóm môi giới</h3><p>'.($c['on']?'<b style="color:#007a70">Đang bán gói nhóm</b> (bật từ '.esc_html(wp_date('d/m/Y',(int)$c['start'])).').':'<b>Đang TẮT bán:</b> mọi nhóm dùng đủ tính năng miễn phí, tối đa 30 người.').' Gợi ý: chỉ bật khi web có khoảng 300 tin đang hiển thị và 200 khách/ngày.</p>'.
   $f('nd_team_plans_save',wp_nonce_field('nd_team_plans_save','_wpnonce',true,false).'<p><label><input type="checkbox" name="on" value="1" '.checked($c['on'],1,false).'> Bật bán gói nhóm</label></p><p><label>Giá Nhóm Pro / tháng (≤10 người) <input type="number" name="pro" value="'.(int)$c['pro'].'" step="1000"> đ</label></p><p><label>Giá Doanh nghiệp / tháng (≤30 người, có Nổi bật khu vực) <input type="number" name="business" value="'.(int)$c['business'].'" step="1000"> đ</label></p><p><label>Nhóm sáng lập: miễn phí Nhóm Pro <input type="number" name="founder_months" value="'.(int)$c['founder_months'].'" style="width:70px"> tháng kể từ ngày bật bán, nếu giữ từ <input type="number" name="founder_min" value="'.(int)$c['founder_min'].'" style="width:70px"> tin; sau đó giảm <input type="number" name="founder_pct" value="'.(int)$c['founder_pct'].'" style="width:70px">% mãi mãi</label></p><button>Lưu</button>').'</div>';
  $teams=get_posts(['post_type'=>NDVN_Teams::CPT,'post_status'=>'publish','posts_per_page'=>200]);
  echo '<div class="nd-ops-panel"><h3>Các nhóm ('.count($teams).')</h3>';if(!$teams)echo '<p>Chưa có nhóm nào.</p>';
  foreach($teams as $tp){$t=$tp->ID;$fu=(int)get_post_meta($t,'_nd_team_featured_until',true);
   echo '<div class="nd-ops-order"><div><strong><a href="'.esc_url(get_permalink($t)).'" target="_blank">'.esc_html($tp->post_title).'</a></strong>'.(get_post_meta($t,'_nd_team_founder',true)?' · Sáng lập':'').'<br><small>Trưởng nhóm: '.esc_html(get_the_author_meta('display_name',(int)$tp->post_author)).' · '.count(NDVN_Teams::members($t)).' người · '.self::live($t).' tin · Gói: '.esc_html(self::NAMES[self::plan($t)]).(self::paid($t)?' đến '.esc_html(wp_date('d/m/Y',(int)get_post_meta($t,'_nd_team_plan_until',true))):'').($fu>time()?' · Nổi bật đến '.esc_html(wp_date('d/m/Y',$fu)):'').'</small></div><div class="nd-ops-actions">'.
    $f('nd_team_admin_set',wp_nonce_field('nd_team_admin_set_'.$t,'_wpnonce',true,false).'<input type="hidden" name="team" value="'.(int)$t.'"><div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center"><label><input type="checkbox" name="verified" value="1" '.checked(get_post_meta($t,'_nd_team_verified',true),'1',false).'> Đã xác thực</label> <label>Nổi bật thêm <select name="feat_days" style="width:auto;display:inline-block"><option value="0">—</option><option value="7">7 ngày</option><option value="30">30 ngày</option><option value="90">90 ngày</option></select></label> '.($fu>time()?'<label><input type="checkbox" name="feat_off" value="1"> Tắt nổi bật</label> ':'').'<button>Lưu</button></div>').'</div></div>';}
  echo '<p class="ndt-muted"><small>Nổi bật thủ công dùng khi anh bán/tặng chỗ nổi bật ngoài gói. Nhóm cần chọn tỉnh/thành trong Cài đặt nhóm thì mới hiện trên trang tỉnh đó.</small></p></div>';
 }
}
NDVN_Team_Plans::boot();
