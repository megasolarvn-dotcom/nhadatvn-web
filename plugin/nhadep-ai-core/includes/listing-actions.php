<?php
/** Self-service listing lifecycle, separate from editorial review and payment verification. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Listing_Actions {
 const REFRESH_COOLDOWN=604800; // 7 days
 const BOOST_COOLDOWN=604800; // 7 days; only active VIP listings
 const BOOST_DURATION=172800; // 48h
 public static function boot(){
  add_action('admin_post_nd_listing_action',[__CLASS__,'handle']);
  add_shortcode('nd_listing_manager',[__CLASS__,'listings']);
 }
 public static function owned($id){return is_user_logged_in() && $id>0 && get_post_type($id)==='nd_property' && (int)get_post_field('post_author',$id)===get_current_user_id();}
 /* fix-qa: shared logged-out card with login/register links that return to the page. */
 public static function login_card($target,$title,$text){
  $login=function_exists('ndvn_account_login_url')?ndvn_account_login_url($target):home_url('/dang-nhap/');$login=add_query_arg('redirect_to',rawurlencode($target),$login);
  $register=add_query_arg('nd_return',rawurlencode($target),home_url('/dang-ky/'));
  return '<section class="nd-panel nd-login-card" style="max-width:520px;margin:16px auto;padding:20px;text-align:center"><h2 style="margin:0 0 8px">'.esc_html($title).'</h2><p style="margin:0 0 14px">'.esc_html($text).'</p><p style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin:0"><a class="nd-btn" href="'.esc_url($login).'">Đăng nhập</a><a class="nd-btn nd-btn-ghost" href="'.esc_url($register).'">Tạo tài khoản miễn phí</a></p></section>';
 }
 public static function record($id,$action){
  $events=get_post_meta($id,'_nd_listing_history',true);if(!is_array($events))$events=[];
  $events[]=['action'=>sanitize_key($action),'uid'=>get_current_user_id(),'at'=>current_time('mysql',true)];
  update_post_meta($id,'_nd_listing_history',array_slice($events,-30));
 }
 private static function url($result){
  $base=home_url('/tin-cua-toi/');
  $query=[];
  foreach(['nd_q','nd_status','nd_sort','nd_page'] as $key){if(isset($_REQUEST[$key]) && is_scalar($_REQUEST[$key]))$query[$key]=sanitize_text_field(wp_unslash($_REQUEST[$key]));}
  $query['nd_listing_result']=$result;
  wp_safe_redirect(add_query_arg(array_map('rawurlencode',$query),$base));exit; /* fix-qa: encode values so "#149" stays in nd_q, not a fragment */
 }
 public static function handle(){
  $id=isset($_POST['nd_listing_id'])?absint($_POST['nd_listing_id']):0;
  $action=isset($_POST['nd_listing_do'])&&is_string($_POST['nd_listing_do'])?sanitize_key(wp_unslash($_POST['nd_listing_do'])):'';
  $nonce=isset($_POST['nd_listing_nonce'])&&is_string($_POST['nd_listing_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_listing_nonce'])):'';
  if(!self::owned($id)||!in_array($action,['pause','resume','trash','restore','refresh','boost','boostc'],true)||!wp_verify_nonce($nonce,'nd_listing_'.$action.'_'.$id))wp_die('Không có quyền thao tác với tin này.',403);
  $status=get_post_status($id);$paused=get_post_meta($id,'_nd_paused',true)==='1';$now=time();
  if(get_transient('nd_listing_busy_'.$id))self::url('slow');
  set_transient('nd_listing_busy_'.$id,1,3);
  $result='invalid';
  if($action==='pause' && in_array($status,['publish','pending'],true)){
   update_post_meta($id,'_nd_paused','1');delete_post_meta($id,'_nd_boost_until');delete_post_meta($id,'_nd_paid_boost_until');
   $updated=wp_update_post(['ID'=>$id,'post_status'=>'draft'],true);
   if(!is_wp_error($updated)){$result='paused';self::record($id,'paused');}
  }elseif($action==='resume' && $status==='draft' && $paused){
   if(class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::allows_new_listing(get_current_user_id()))self::url('quota');
   $updated=wp_update_post(['ID'=>$id,'post_status'=>'pending'],true);
   if(!is_wp_error($updated)){delete_post_meta($id,'_nd_paused');$result='resumed';self::record($id,'resumed');wp_mail(get_option('admin_email'),'Tin đăng lại chờ duyệt','Tin nhà đất #'.$id.' được gửi duyệt lại.');}
  }elseif($action==='trash' && in_array($status,['publish','pending','draft'],true)){
   $trashed=wp_trash_post($id);
   if($trashed && !is_wp_error($trashed)){$result='trashed';delete_post_meta($id,'_nd_boost_until');delete_post_meta($id,'_nd_paid_boost_until');self::record($id,'trashed');}
  }elseif($action==='restore' && $status==='trash'){
   if(class_exists('NhaDep_AI_Commercial_Plans') && !NhaDep_AI_Commercial_Plans::allows_new_listing(get_current_user_id()))self::url('quota');
   add_filter('wp_untrash_post_status',[__CLASS__,'restore_to_pending'],99);
   $restored=wp_untrash_post($id);
   remove_filter('wp_untrash_post_status',[__CLASS__,'restore_to_pending'],99);
   if($restored && !is_wp_error($restored)){
    if(get_post_status($id)!=='pending')wp_update_post(['ID'=>$id,'post_status'=>'pending']);
    delete_post_meta($id,'_nd_paused');$result='restored';self::record($id,'restored');
   }
  }elseif($action==='refresh' && $status==='publish'){
   $last=(int)get_post_meta($id,'_nd_last_refreshed',true);
   if($now-$last>=self::REFRESH_COOLDOWN){update_post_meta($id,'_nd_last_refreshed',$now);self::record($id,'refreshed');$result='refreshed';}
   elseif(class_exists('NhaDep_AI_Listing_Entitlements')&&NhaDep_AI_Listing_Entitlements::consume_refresh(get_current_user_id())){update_post_meta($id,'_nd_last_refreshed',$now);self::record($id,'refreshed_credit');$result='refreshed_credit';}
   else $result='cooldown';
  }elseif($action==='boost' && $status==='publish' && class_exists('NhaDep_AI_Billing') && NhaDep_AI_Billing::is_vip($id)){
   $last=(int)get_post_meta($id,'_nd_last_boost',true);
   if($now-$last>=self::BOOST_COOLDOWN){update_post_meta($id,'_nd_last_boost',$now);update_post_meta($id,'_nd_boost_until',$now+self::BOOST_DURATION);self::record($id,'boosted');$result='boosted';}
   else $result='cooldown';
  }
  elseif($action==='boostc' && $status==='publish' && class_exists('NhaDep_AI_Boost_Combos')){
   $uid=get_current_user_id();
   if(!NhaDep_AI_Boost_Combos::wallet_lock($uid))$result='slow';
   else{try{$bal=NhaDep_AI_Boost_Combos::balance($uid);
    if($bal>=1){update_user_meta($uid,'_nd_bc_credits',$bal-1);$end=max($now,(int)get_post_meta($id,'_nd_paid_boost_until',true))+48*HOUR_IN_SECONDS;update_post_meta($id,'_nd_paid_boost_until',$end);self::record($id,'combo_boost_now');$result='boosted_credit';}
    else $result='nocredit';
   }finally{NhaDep_AI_Boost_Combos::wallet_unlock($uid);}}
  }
  delete_transient('nd_listing_busy_'.$id);
  self::url($result);
 }
 public static function restore_to_pending($status){return 'pending';}
 public static function status($id){
  if(class_exists('NhaDep_AI_Listing_Insights') && NhaDep_AI_Listing_Insights::completed($id))return get_post_meta($id,'_nd_closed',true)==='sold'?'Đã bán':'Đã cho thuê';
  $s=get_post_status($id);if($s==='draft'&&get_post_meta($id,'_nd_paused',true)==='1')return 'Tạm ẩn';
  if($s==='draft'&&get_post_meta($id,'_nd_plan_listing_expired',true)==='1')return 'Hết hạn';
  if($s==='draft'&&get_post_meta($id,'_nd_reject_reason',true)!=='')return 'Cần chỉnh sửa';
  return ['publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','draft'=>'Bản nháp','trash'=>'Trong thùng rác'][$s]??'Không xác định';
 }
 public static function status_key($id){
  if(class_exists('NhaDep_AI_Listing_Insights') && NhaDep_AI_Listing_Insights::completed($id))return 'closed';
  $s=get_post_status($id);
  if($s==='publish')return 'publish';
  if($s==='pending')return 'pending';
  if($s==='trash')return 'trash';
  if($s==='draft'&&get_post_meta($id,'_nd_paused',true)==='1')return 'paused';
  if($s==='draft'&&get_post_meta($id,'_nd_plan_listing_expired',true)==='1')return 'expired';
  return 'draft';
 }
 private static function status_class($id){
  return 'nd-status-'.self::status_key($id);
 }
 private static function form($id,$action,$label,$danger=false){
  $confirm=$danger?" onsubmit=\"return confirm('Chuyển tin vào Thùng rác? Tin sẽ ngừng hiển thị và có thể khôi phục.')\"":'';
  $out='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"'.$confirm.'><input type="hidden" name="action" value="nd_listing_action"><input type="hidden" name="nd_listing_id" value="'.(int)$id.'"><input type="hidden" name="nd_listing_do" value="'.esc_attr($action).'">';
  foreach(['nd_q','nd_status','nd_sort','nd_page'] as $key){if(isset($_GET[$key]) && is_scalar($_GET[$key]))$out.='<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr(wp_unslash($_GET[$key])).'">';}
  $out.=wp_nonce_field('nd_listing_'.$action.'_'.$id,'nd_listing_nonce',true,false);
  return $out.'<button type="submit"'.($danger?' class="nd-danger"':'').'>'.esc_html($label).'</button></form>';
 }
 private static function location($id){
  if(function_exists('nd_location_label'))return nd_location_label($id,'Vị trí đang cập nhật'); /* fix-qa: Phường …, Tỉnh/Thành – giống trang công khai */
  $terms=get_the_terms($id,'nd_location');
  if(!$terms||is_wp_error($terms))return 'Vị trí đang cập nhật';
  $chains=[];
  foreach($terms as $term){
   $chain=[$term->name];$parent=(int)$term->parent;
   while($parent){$p=get_term($parent,'nd_location');if(!$p||is_wp_error($p))break;array_unshift($chain,$p->name);$parent=(int)$p->parent;}
   $chains[]=$chain;
  }
  usort($chains,function($a,$b){return count($b)<=>count($a);});
  $best=$chains[0]??[];
  if(count($best)>=2)return $best[0].' · '.$best[count($best)-1];
  return $best[0]??'Vị trí đang cập nhật';
 }
 private static function price($id){
  if(function_exists('nd_price'))return nd_price($id);
  $v=(float)get_post_meta($id,'_nd_price',true);
  return $v>0?number_format($v,0,',','.').' đ':'Liên hệ'; /* fix-qa: vi-VN separators */
 }
 private static function owner_meta($id){
  $name=(string)get_post_meta($id,'_nd_private_owner_name',true);
  $phone=(string)get_post_meta($id,'_nd_private_owner_phone',true);
  return trim($name.' '.$phone);
 }
 private static function matches_query($id,$needle){
  if($needle==='')return true;
  $needle=remove_accents(mb_strtolower($needle,'UTF-8'));
  $haystack=[
   '#'.$id,
   get_the_title($id),
   self::location($id),
   self::owner_meta($id),
   (string)get_post_meta($id,'_nd_address',true),
   (string)get_post_meta($id,'_nd_province',true),
   (string)get_post_meta($id,'_nd_ward',true),
  ];
  $joined=remove_accents(mb_strtolower(implode(' | ',array_filter($haystack)),'UTF-8'));
  if(strpos($joined,$needle)!==false)return true;
  /* fix-qa: phone search compares digits only ("0909111222" matches "0909 111 222", +84 = 0). */
  if(preg_match('/^[\d\s.+()\-]+$/',$needle)){
   $norm=function($v){$d=preg_replace('/\D+/','',(string)$v);return strpos($d,'84')===0&&strlen($d)>=11?'0'.substr($d,2):$d;};
   $nd=$norm($needle);
   if(strlen($nd)>=4)foreach([get_post_meta($id,'_nd_private_owner_phone',true),get_post_meta($id,'_nd_phone',true)] as $ph){$pd=$norm($ph);if($pd!==''&&strpos($pd,$nd)!==false)return true;}
  }
  return false;
 }
 public static function controls($id){
  if(!self::owned($id))return '';
  $status=get_post_status($id);$paused=get_post_meta($id,'_nd_paused',true)==='1';$now=time();
  $out='<div class="nd-listing-controls">';
  $closed=class_exists('NhaDep_AI_Listing_Insights')&&NhaDep_AI_Listing_Insights::completed($id);
  if(!$closed && in_array($status,['publish','pending','draft'],true))$out.='<a href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Sửa</a>';
  if(!$closed && in_array($status,['publish','pending'],true))$out.=self::form($id,'pause','Tạm ẩn');
  if(!$closed && $status==='draft'&&$paused)$out.=self::form($id,'resume','Đăng lại');
  if(!$closed && $status==='publish'){
   $last=(int)get_post_meta($id,'_nd_last_refreshed',true);$days=max(0,ceil(($last+self::REFRESH_COOLDOWN-$now)/DAY_IN_SECONDS));
   $credits=class_exists('NhaDep_AI_Listing_Entitlements')?NhaDep_AI_Listing_Entitlements::remaining_refreshes(get_current_user_id()):0;
   $out.=($last && $days>0 && !$credits)?'<small>Làm mới miễn phí sau '.$days.' ngày</small>':self::form($id,'refresh',($last&&$days>0?'Dùng 1 lượt làm mới (còn '.$credits.')':'Làm mới'));
   $bc=class_exists('NhaDep_AI_Boost_Combos')?NhaDep_AI_Boost_Combos::balance(get_current_user_id()):0;$bu=(int)get_post_meta($id,'_nd_paid_boost_until',true);
   if($bu>$now)$out.='<small class="nd-boost-on">↑ Đang đẩy đến '.esc_html(wp_date('H:i d/m',$bu)).'</small>';
   if($bc>0)$out.=self::form($id,'boostc',($bu>$now?'Đẩy thêm 48 giờ':'Đẩy tin 48 giờ').' (còn '.$bc.' lượt)');
   if(class_exists('NhaDep_AI_Billing')&&NhaDep_AI_Billing::is_vip($id)){
    $boost=(int)get_post_meta($id,'_nd_last_boost',true);$days=max(0,ceil(($boost+self::BOOST_COOLDOWN-$now)/DAY_IN_SECONDS));
    $out.=($boost && $days>0)?'<small>Đẩy đầu sau '.$days.' ngày</small>':self::form($id,'boost','Đẩy lên đầu');
   }else{if(!$bc)$out.='<a href="'.esc_url(add_query_arg('listing',(int)$id,home_url('/mua-luot-day-tin/'))).'">Mua lượt đẩy</a>';$out.='<a href="'.esc_url(add_query_arg('listing',(int)$id,home_url('/dang-ky-vip/'))).'">Đăng ký VIP</a>';} /* fix-qa: preselect this listing */
  }
  if(class_exists('NhaDep_AI_Listing_Insights'))$out.=$closed?NhaDep_AI_Listing_Insights::reopen_form($id):NhaDep_AI_Listing_Insights::complete_form($id);
  if(in_array($status,['publish','pending','draft'],true))$out.=self::form($id,'trash','Xóa tin',$status!=='trash');
  if($status==='trash')$out.=self::form($id,'restore','Khôi phục');
  return $out.'</div>';
 }
 private static function tabs($counts,$current){
  /* fix-qa: chips add up — "Tất cả" excludes trash; closed/draft/trash chips appear when non-empty. */
  $labels=['all'=>'Tất cả','publish'=>'Hiển thị','pending'=>'Chờ duyệt','paused'=>'Tạm ẩn','expired'=>'Hết hạn','closed'=>'Đã giao dịch','draft'=>'Nháp / cần sửa','trash'=>'Thùng rác'];
  $out='<div class="nd-manager-tabs">';
  foreach($labels as $key=>$label){
   if(in_array($key,['closed','draft','trash'],true)&&empty($counts[$key])&&$current!==$key)continue;
   $url_args=[];foreach(['nd_q','nd_sort'] as $keep){if(isset($_GET[$keep])&&is_scalar($_GET[$keep]))$url_args[$keep]=rawurlencode(sanitize_text_field(wp_unslash($_GET[$keep])));}
   if($key!=='all')$url_args['nd_status']=$key; else $url_args['nd_status']='all';
   $url_args['nd_page']=1;
   $out.='<a class="nd-tab'.($current===$key?' is-active':'').'" href="'.esc_url(add_query_arg($url_args,home_url('/tin-cua-toi/'))).'">'.esc_html($label).' <span>'.(int)($counts[$key]??0).'</span></a>';
  }
  return $out.'</div>';
 }
 public static function listings(){
  if(!is_user_logged_in())return self::login_card(home_url('/tin-cua-toi/'),'Đăng nhập để quản lý tin','Xem, sửa, tạm ẩn hoặc đẩy tin đã đăng của bạn.'); /* fix-qa */
  $page=max(1,isset($_GET['nd_page'])?absint($_GET['nd_page']):1);
  $status_filter=isset($_GET['nd_status'])?sanitize_key(wp_unslash($_GET['nd_status'])):'all';
  if(!in_array($status_filter,['all','publish','pending','paused','expired','closed','trash','draft'],true))$status_filter='all'; /* fix-qa: closed */
  $keyword=isset($_GET['nd_q'])&&is_scalar($_GET['nd_q'])?sanitize_text_field(wp_unslash($_GET['nd_q'])):'';
  $sort=isset($_GET['nd_sort'])?sanitize_key(wp_unslash($_GET['nd_sort'])):'newest';
  if(!in_array($sort,['newest','oldest','price_desc','price_asc'],true))$sort='newest';
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','trash'],'author'=>get_current_user_id(),'posts_per_page'=>-1,'orderby'=>'date','order'=>'DESC','fields'=>'ids']);
  $ids=$q->posts;
  $counts=['all'=>0,'publish'=>0,'pending'=>0,'paused'=>0,'expired'=>0,'closed'=>0,'trash'=>0,'draft'=>0];
  foreach($ids as $id){$k=self::status_key($id);if(isset($counts[$k]))$counts[$k]++;if($k!=='trash')$counts['all']++;} /* fix-qa: "Tất cả" = not in trash, same as /thong-ke-tin/ */
  $filtered=[];
  foreach($ids as $id){
   $key=self::status_key($id);
   if($status_filter==='all' ? $key==='trash' : $status_filter!==$key)continue; /* fix-qa */
   if(!self::matches_query($id,$keyword))continue;
   $filtered[]=$id;
  }
  usort($filtered,function($a,$b) use($sort){
   if($sort==='price_asc'||$sort==='price_desc'){
    $pa=(float)get_post_meta($a,'_nd_price',true);$pb=(float)get_post_meta($b,'_nd_price',true);
    if($pa===$pb)return strcmp((string)get_post_field('post_date',$b),(string)get_post_field('post_date',$a));
    return $sort==='price_asc'?($pa<=>$pb):($pb<=>$pa);
   }
   $da=strtotime((string)get_post_field('post_date',$a));$db=strtotime((string)get_post_field('post_date',$b));
   return $sort==='oldest'?($da<=>$db):($db<=>$da);
  });
  $per_page=12;$total=count($filtered);$max_pages=max(1,(int)ceil($total/$per_page));$page=min($page,$max_pages);$slice=array_slice($filtered,($page-1)*$per_page,$per_page);
  ob_start();
  echo NhaDep_AI_Core::message('property');
  if(!empty($_GET['nd_id']) && in_array(sanitize_key($_GET['nd_notice']??''),['published','submitted'],true))echo '<p><strong>Mã tin #'.absint($_GET['nd_id']).'</strong></p>';
  echo '<section class="nd-panel nd-listing-manager">';
  echo '<div class="nd-listing-head"><div><h2>Tin của tôi</h2></div><span class="nd-listing-create-wrap"><a class="nd-btn nd-listing-create" href="'.esc_url(home_url('/dang-tin/')).'">+ Đăng tin</a><a class="nd-listing-bulk" href="'.esc_url(home_url('/dang-nhieu-tin/')).'">Đăng nhiều tin</a></span></div>';
  $notices=['paused'=>'Đã tạm ẩn tin.','resumed'=>'Đã gửi đăng lại, chờ quản trị viên duyệt.','trashed'=>'Đã chuyển vào Thùng rác.','restored'=>'Đã khôi phục và gửi kiểm duyệt.','refreshed'=>'Đã làm mới tin.','refreshed_credit'=>'Đã làm mới bằng 1 lượt quyền lợi.','boosted'=>'Đã đưa tin VIP vào vị trí ưu tiên trong 48 giờ.','cooldown'=>'Chưa đến hạn được thực hiện lại thao tác này.','invalid'=>'Không thể thực hiện thao tác trong trạng thái hiện tại.','slow'=>'Thao tác quá nhanh, vui lòng thử lại.','quota'=>(class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open()?NhaDep_AI_Commercial_Plans::quota_text():'Đã đạt hạn mức tin của gói ('.(class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::listing_limit(get_current_user_id()):5).' tin đang hiển thị hoặc chờ duyệt). Hãy ẩn bớt tin hoặc nâng cấp gói.'),'boosted_credit'=>'Đã đẩy tin lên đầu trong 48 giờ (trừ 1 lượt đẩy).','nocredit'=>'Bạn đã hết lượt đẩy tin. Mua thêm lượt hoặc nâng cấp gói.','completed'=>'Đã lưu kết quả giao dịch và ẩn tin.','reopened'=>'Đã gửi tin mở lại để kiểm duyệt.','duplicate'=>'Tin này đã được gửi trước đó, không tạo thêm tin trùng.']; /* fix-qa: duplicate */
  if(isset($_GET['nd_listing_result'])&&is_string($_GET['nd_listing_result'])){$key=sanitize_key(wp_unslash($_GET['nd_listing_result']));if(isset($notices[$key]))echo '<p class="nd-alert" role="status">'.esc_html($notices[$key]).'</p>';}
  if(class_exists('NDVN_Plan_Status'))echo NDVN_Plan_Status::box(get_current_user_id(),'listings');
  echo '<p class="nd-listing-note">Làm mới miễn phí tối đa 1 lần mỗi 7 ngày. Lượt đẩy tin (từ gói hoặc combo) đưa tin lên đầu 48 giờ. Tin VIP còn hạn có thể đẩy lên đầu theo chu kỳ 7 ngày. Tạm ẩn hoặc xóa sẽ ngừng hiển thị công khai nhưng không mất dữ liệu nguồn nhà.</p>';
  echo self::tabs($counts,$status_filter);
  /* redesign-quan-ly-tin: inline search + collapsible "Bộ lọc" (status/sort). Same field names and GET action. */
  $nd_more_active=$sort!=='newest'?1:0; // status is already visible on the chips row; keep the panel collapsed
  echo '<form class="nd-manager-filter" method="get" action="'.esc_url(home_url('/tin-cua-toi/')).'"><input type="hidden" name="nd_page" value="1"><label class="nd-filter-keyword"><span>Tìm nhanh</span><input type="search" name="nd_q" value="'.esc_attr($keyword).'" placeholder="Mã tin, tiêu đề, khu vực, SĐT" enterkeyhint="search"><button type="submit" class="nd-filter-go" aria-label="Tìm tin"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></button></label>';
  echo '<details class="nd-manager-filter-more"><summary><svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 6h16M7 12h10M10 18h4"/></svg><span>Bộ lọc</span>'.($nd_more_active?'<b>'.(int)$nd_more_active.'</b>':'').'</summary><div class="nd-manager-filter-body"><label><span>Trạng thái</span><select name="nd_status">';
  foreach(['all'=>'Tất cả','publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','paused'=>'Tạm ẩn','expired'=>'Hết hạn','closed'=>'Đã giao dịch','draft'=>'Nháp / cần sửa','trash'=>'Thùng rác'] as $value=>$label) /* fix-qa */echo '<option value="'.esc_attr($value).'" '.selected($status_filter,$value,false).'>'.esc_html($label).'</option>';
  echo '</select></label><label><span>Sắp xếp</span><select name="nd_sort"><option value="newest" '.selected($sort,'newest',false).'>Mới nhất</option><option value="oldest" '.selected($sort,'oldest',false).'>Cũ nhất</option><option value="price_desc" '.selected($sort,'price_desc',false).'>Giá cao trước</option><option value="price_asc" '.selected($sort,'price_asc',false).'>Giá thấp trước</option></select></label><div class="nd-filter-actions"><button type="submit">Áp dụng</button><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Xóa lọc</a></div></div></details></form>';
  /* redesign-quan-ly-tin: laptop keeps the filter row expanded; only one ⋯ menu open at a time, closes on outside tap / Esc. */
  echo "<script>(function(){var d=document.querySelector('.nd-manager-filter-more');if(d&&window.matchMedia&&matchMedia('(min-width:1024px)').matches)d.open=true;function shut(x){[].forEach.call(document.querySelectorAll('.nd-manager-actions[open]'),function(m){if(m!==x)m.open=false;});}document.addEventListener('click',function(e){shut(e.target.closest?e.target.closest('.nd-manager-actions'):null);});document.addEventListener('keydown',function(e){if(e.key==='Escape')shut(null);});/* fix-qa: open the ⋯ menu upward when there is no room above the bottom tab bar; lift the open card above its neighbours. */function place(m){var c=m.closest('.nd-manager-card'),box=m.querySelector('.nd-listing-controls');if(c)c.classList.toggle('nd-menu-open',m.open);m.classList.remove('nd-menu-up');if(!m.open||!box)return;var r=box.getBoundingClientRect(),s=m.querySelector('summary').getBoundingClientRect(),nav=document.querySelector('.nd-bottom-nav'),lim=innerHeight-8;if(nav&&getComputedStyle(nav).display!=='none'){var nr=nav.getBoundingClientRect();if(nr.top<lim)lim=nr.top-8;}var hd=document.querySelector('.site-header,header');var top=8;if(hd&&/fixed|sticky/.test(getComputedStyle(hd).position))top=Math.max(8,hd.getBoundingClientRect().bottom+8);if(r.bottom>lim&&(s.top-r.height-6>=top||s.top-top>lim-s.bottom))m.classList.add('nd-menu-up');}document.addEventListener('toggle',function(e){if(e.target&&e.target.classList&&e.target.classList.contains('nd-manager-actions'))place(e.target);},true);addEventListener('resize',function(){[].forEach.call(document.querySelectorAll('.nd-manager-actions[open]'),place);});})();</script>";
  echo '<style>/* fix-qa */body .nd-listing-manager .nd-manager-card.nd-menu-open{z-index:45}body .nd-listing-manager .nd-manager-actions.nd-menu-up .nd-listing-controls{top:auto!important;bottom:calc(100% + 6px)!important}body .nd-listing-manager .nd-manager-cards:has(.nd-manager-actions.nd-menu-up){padding-bottom:0!important}body .nd-listing-manager .nd-manager-card .nd-manager-card-owner{white-space:normal!important;overflow-wrap:anywhere}body .nd-listing-manager .nd-manager-card .nd-manager-card-owner a{white-space:nowrap}</style>';
  echo '<div class="nd-manager-result-head"><strong>'.(int)$total.' tin phù hợp</strong></div>';
  if(!$slice){
   echo '<div class="nd-listing-empty"><strong>Chưa có tin phù hợp.</strong><p>Hãy thử lại bộ lọc hoặc đăng một tin mới.</p></div>';
  }else{
   echo '<div class="nd-manager-cards">';
   foreach($slice as $id){
    $title=get_the_title($id);$status=self::status($id);$loc=self::location($id);$thumb=get_the_post_thumbnail($id,'medium',['loading'=>'lazy']);
    if(!$thumb)$thumb='<span class="nd-placeholder">⌂</span>';
    $area=(float)get_post_meta($id,'_nd_area',true);$views=(int)get_post_meta($id,'_nd_views',true);$date=get_the_date('d/m/Y',$id);
    echo '<article class="nd-manager-card"><div class="nd-manager-card-media"><a href="'.esc_url(get_permalink($id)).'">'.$thumb.'</a></div><div class="nd-manager-card-body">';
    echo '<div class="nd-manager-card-top"><span class="nd-status '.esc_attr(self::status_class($id)).'">'.esc_html($status).'</span>';
    if(class_exists('NhaDep_AI_Billing') && NhaDep_AI_Billing::is_vip($id))echo '<span class="nd-vip-label">VIP</span>';
    if((int)get_post_meta($id,'_nd_paid_boost_until',true)>time())echo '<span class="nd-boost-label">↑ Đang đẩy</span>';
    echo '</div>';
    echo '<h3 class="nd-manager-card-title"><a href="'.esc_url(get_permalink($id)).'">'.esc_html($title).'</a></h3>';
    /* redesign-quan-ly-tin: price · area on one line; views/leads moved to the card footer stats. */
    $area_txt=$area>0?rtrim(rtrim(number_format($area,2,',',''),'0'),',').' m²':'';
    echo '<div class="nd-manager-card-price"><strong>'.esc_html(self::price($id)).'</strong>'.($area_txt?'<span class="nd-manager-card-area">'.esc_html($area_txt).'</span>':'').'</div>';
    echo '<div class="nd-manager-card-location">'.esc_html($loc).'</div>';
    $rj=get_post_status($id)==='draft'?(string)get_post_meta($id,'_nd_reject_reason',true):'';if($rj!=='')echo '<div class="nd-manager-card-reject" style="margin:4px 0;padding:6px 9px;border-radius:9px;background:#fff3dc;color:#7a4d00;font-size:12.5px;line-height:1.4"><b>Cần sửa:</b> '.esc_html($rj).'</div>';elseif(class_exists('NDVN_Broker_Growth')&&in_array(get_post_status($id),['publish','pending'],true))echo NDVN_Broker_Growth::quality_line($id);
    echo '<div class="nd-manager-card-meta"><span>Mã #'.(int)$id.'</span><span>'.$date.'</span></div>';
    $owner_name=(string)get_post_meta($id,'_nd_private_owner_name',true);$owner_phone=(string)get_post_meta($id,'_nd_private_owner_phone',true);
    if($owner_name||$owner_phone)echo '<div class="nd-manager-card-owner">'.($owner_name?'<strong>Chủ nhà:</strong> '.esc_html($owner_name):'').($owner_phone?' <a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',$owner_phone)).'">'.esc_html($owner_phone).'</a>':'').'</div>';
    echo '</div>';
    /* redesign-quan-ly-tin: compact footer = mini stats + quick "Sửa" + ⋯ menu holding the unchanged controls() forms. */
    $leads=class_exists('NhaDep_AI_Listing_Insights')?NhaDep_AI_Listing_Insights::figures($id)['leads']:0;
    $can_edit=!(class_exists('NhaDep_AI_Listing_Insights')&&NhaDep_AI_Listing_Insights::completed($id)) && in_array(get_post_status($id),['publish','pending','draft'],true);
    echo '<div class="nd-manager-card-foot"><div class="nd-manager-card-stats"><span title="Lượt xem tham khảo"><svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><b>'.number_format_i18n($views).'</b> xem</span><span title="Liên hệ"><svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg><b>'.number_format_i18n((int)$leads).'</b> liên hệ</span></div><div class="nd-manager-card-cta">';
    if($can_edit)echo '<a class="nd-manager-card-edit" href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Sửa</a>';
    echo '<details class="nd-manager-actions"><summary aria-label="Thao tác khác"><span aria-hidden="true">⋯</span></summary>'.self::controls($id).'</details>';
    echo '</div></div></article>';
   }
   echo '</div>';
  }
  if($max_pages>1){
   echo '<nav class="nd-pagination">';
   for($i=1;$i<=$max_pages;$i++)echo '<a class="page-numbers'.($i===$page?' current':'').'" href="'.esc_url(add_query_arg('nd_page',$i,remove_query_arg(['nd_listing_result','nd_page']))).'">'.(int)$i.'</a>';
   echo '</nav>';
  }
  echo '</section>';
  return ob_get_clean();
 }
}
NhaDep_AI_Listing_Actions::boot();
