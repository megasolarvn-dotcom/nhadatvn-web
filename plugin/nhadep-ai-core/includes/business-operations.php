<?php
/** Centralized review of existing projects, service partners and advertising in /dieu-hanh/.
 * This is a presentation layer over NDVN_Business_Workflows::admin_review().
 * Authoritative approval/payment checks remain in business-workflows.php.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Business_Operations {
 const GROUPS=[
  'projects'=>['Dự án','nd_project','building'],
  'partners'=>['Đối tác dịch vụ','nd_partner_request','groups'],
  'services'=>['Dịch vụ','nd_service_offer','admin-tools'],
  'ads'=>['Banner & quảng cáo','nd_service_ad_order','megaphone'],
 ];
 static function boot(){
  add_action('admin_post_ndvn_dashboard_ad_toggle',[__CLASS__,'toggle_ad']);
 }
 static function can(){return current_user_can('manage_options');}
 static function url($tab='projects',$status='queue',$extra=[]){
  return add_query_arg(array_merge(['nd_tab'=>'business','ndb_tab'=>$tab,'ndb_status'=>$status],$extra),home_url('/dieu-hanh/'));
 }
 static function pending_args($tab){
  if($tab==='projects'||$tab==='services')return ['post_status'=>'pending'];
  if($tab==='partners')return ['post_status'=>'private','meta_query'=>[['key'=>'_nd_partner_status','value'=>'pending']]];
  return ['post_status'=>'private','meta_query'=>[['key'=>'_ndb_ad_status','value'=>['pending','quoted','awaiting_verification'],'compare'=>'IN']]];
 }
 static function query_args($tab,$filter){
  if($filter==='queue')return self::pending_args($tab);
  if($tab==='projects'||$tab==='services'){
   $map=['approved'=>'publish','rejected'=>'draft'];
   return ['post_status'=>$map[$filter]??['pending','publish','draft']];
  }
  $key=$tab==='partners'?'_nd_partner_status':'_ndb_ad_status';
  $map=['approved'=>$tab==='partners'?'approved':'active','rejected'=>$tab==='partners'?['rejected','suspended']:['rejected','suspended','paused']];
  if($filter==='all')return ['post_status'=>'private','meta_query'=>[['key'=>$key,'compare'=>'EXISTS']]];
  return ['post_status'=>'private','meta_query'=>[['key'=>$key,'value'=>$map[$filter]??'pending','compare'=>is_array($map[$filter]??null)?'IN':'=']]];
 }
 static function count_queue($tab){
  $type=self::GROUPS[$tab][1];
  if(in_array($tab,['projects','services'],true)){
   $counts=wp_count_posts($type);
   return $counts? (int)$counts->pending:0;
  }
  $q=new WP_Query(array_merge(['post_type'=>$type,'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false,'ignore_sticky_posts'=>true],self::pending_args($tab)));
  return (int)$q->found_posts;
 }
 static function summary(){
  if(!self::can())return [];
  $stats=[];
  foreach(self::GROUPS as $key=>$spec)$stats[$key]=self::count_queue($key);
  return $stats;
 }
 static function status_text($tab,$value){
  if($tab==='projects'||$tab==='services')return ['pending'=>'Chờ duyệt','publish'=>'Đang hiển thị','draft'=>'Tạm ẩn / cần bổ sung'][$value]??'Cần kiểm tra';
  if($tab==='partners')return ['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối','suspended'=>'Tạm khóa'][$value]??'Cần kiểm tra';
  return ['pending'=>'Chờ báo giá','quoted'=>'Đã báo giá','awaiting_verification'=>'Chờ đối soát tiền','active'=>'Đang chạy','paused'=>'Đã tạm dừng','rejected'=>'Từ chối','suspended'=>'Đối tác bị khóa'][$value]??'Cần kiểm tra';
 }
 static function state($tab,$id){
  if($tab==='projects'||$tab==='services')return get_post_status($id);
  return get_post_meta($id,$tab==='partners'?'_nd_partner_status':'_ndb_ad_status',true);
 }
 static function entry($title,$value,$link=false){
  if(!is_scalar($value)||trim((string)$value)==='')return;
  echo '<div class="ndb-ops-fact"><dt>'.esc_html($title).'</dt><dd>';
  if($link&&wp_http_validate_url((string)$value))echo '<a href="'.esc_url((string)$value).'" target="_blank" rel="noopener noreferrer">Mở nguồn <span aria-hidden="true">↗</span></a>';
  else echo esc_html((string)$value);
  echo '</dd></div>';
 }
 static function field($id,$prefix,$key,$label,$link=false){self::entry($label,get_post_meta($id,$prefix.$key,true),$link);}
 static function review_form_start($tab,$id){
  echo '<form class="ndb-ops-review" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
  echo '<input type="hidden" name="action" value="ndvn_business_review">';
  echo '<input type="hidden" name="ndb_origin" value="dashboard">';
  echo '<input type="hidden" name="ndb_type" value="'.esc_attr($tab).'">';
  echo '<input type="hidden" name="ndb_id" value="'.(int)$id.'">';
  wp_nonce_field('ndvn_business_review_'.$tab.'_'.$id,'_ndb_nonce');
 }
 static function btn($decision,$label,$kind='primary'){
  echo '<button type="submit" name="ndb_decision" value="'.esc_attr($decision).'" class="ndb-ops-btn ndb-ops-'.$kind.'">'.esc_html($label).'</button>';
 }
 static function dashboard(){
  if(!self::can()){echo '<div class="nd-ops-panel">Chỉ quản trị viên được quản lý dự án, đối tác và quảng cáo.</div>';return;}
  $tab=isset($_GET['ndb_tab'])&&is_scalar($_GET['ndb_tab'])?sanitize_key(wp_unslash($_GET['ndb_tab'])):'projects';
  if(!isset(self::GROUPS[$tab]))$tab='projects';
  $filter=isset($_GET['ndb_status'])&&is_scalar($_GET['ndb_status'])?sanitize_key(wp_unslash($_GET['ndb_status'])):'queue';
  if(!in_array($filter,['queue','all','approved','rejected'],true))$filter='queue';
  $search=isset($_GET['ndb_q'])&&is_scalar($_GET['ndb_q'])?mb_substr(sanitize_text_field(wp_unslash($_GET['ndb_q'])),0,90):'';
  $page=isset($_GET['ndb_page'])?max(1,absint($_GET['ndb_page'])):1;
  $stats=self::summary();
  echo '<div class="ndb-ops" id="ndb-business-center">';
  echo '<div class="ndvn-section-title"><div><h3>Dự án &amp; Đối tác dịch vụ</h3><p>Kiểm duyệt nội dung, quản lý tài khoản hợp tác, báo giá và đối soát quảng cáo ngay trong Dashboard.</p></div></div>';
  echo '<div class="ndb-ops-metrics">';
  foreach(self::GROUPS as $key=>$spec){
   echo '<a class="ndb-ops-metric" href="'.esc_url(self::url($key)).'"><span class="dashicons dashicons-'.esc_attr($spec[2]).'"></span><strong>'.(int)$stats[$key].'</strong><small>'.esc_html($spec[0]).' chờ xử lý</small></a>';
  }
  echo '</div>';
  echo '<nav class="ndb-ops-tabs" aria-label="Các hàng chờ">';
  foreach(self::GROUPS as $key=>$spec)echo '<a '.($tab===$key?'aria-current="page"':'').' href="'.esc_url(self::url($key)).'">'.esc_html($spec[0]).' <span>'.(int)$stats[$key].'</span></a>';
  echo '</nav>';
  if(isset($_GET['ndb_admin_result'])&&is_scalar($_GET['ndb_admin_result'])){
   $result=sanitize_key(wp_unslash($_GET['ndb_admin_result']));
   if($result==='1'||$result==='updated')echo '<div class="nd-alert" role="status">Đã ghi nhận thao tác. Danh sách bên dưới đã được tải lại theo trạng thái mới.</div>';
  }
  echo '<div class="nd-ops-panel ndb-ops-workspace"><div class="ndb-ops-toolbar"><div><h3>'.esc_html(self::GROUPS[$tab][0]).'</h3><p>Chỉ duyệt hồ sơ đã kiểm tra; xác nhận tiền thực nhận trước khi kích hoạt quảng cáo.</p></div>';
  echo '<div class="ndb-ops-tools"><a href="'.esc_url(home_url($tab==='projects'?'/du-an/':($tab==='services'?'/dich-vu-nha-dat/':'/'))).'">Xem trang công khai</a></div></div>';
  echo '<nav class="ndb-ops-filters" aria-label="Lọc trạng thái">';
  foreach(['queue'=>'Chờ xử lý','all'=>'Tất cả','approved'=>'Đã duyệt','rejected'=>'Cần bổ sung / tạm ẩn'] as $key=>$label)echo '<a '.($filter===$key?'aria-current="page"':'').' href="'.esc_url(self::url($tab,$key)).'">'.esc_html($label).'</a>';
  echo '</nav>';
  echo '<form class="ndb-ops-search" method="get" action="'.esc_url(home_url('/dieu-hanh/')).'"><input type="hidden" name="nd_tab" value="business"><input type="hidden" name="ndb_tab" value="'.esc_attr($tab).'"><input type="hidden" name="ndb_status" value="'.esc_attr($filter).'"><label for="ndb-ops-query">Tìm hồ sơ</label><input type="search" id="ndb-ops-query" name="ndb_q" value="'.esc_attr($search).'" maxlength="90" placeholder="Tên dự án, công ty, dịch vụ hoặc mã đơn"><button type="submit">Tìm</button>'.($search!==''?'<a href="'.esc_url(self::url($tab,$filter)).'">Xóa lọc</a>':'').'</form>';
  $args=['post_type'=>self::GROUPS[$tab][1],'posts_per_page'=>10,'paged'=>$page,'orderby'=>'date','order'=>'DESC','ignore_sticky_posts'=>true];
  $args=array_merge($args,self::query_args($tab,$filter));
  if($search!==''){
   if(preg_match('/^#?\d+$/',$search)){$args['p']=absint(ltrim($search,'#'));unset($args['paged']);$page=1;}
   else $args['s']=$search;
  }
  $q=new WP_Query($args);$count=(int)$q->found_posts;
  echo '<p class="ndb-ops-list-count">'.esc_html(number_format_i18n($count)).' hồ sơ phù hợp</p>';
  if(!$q->have_posts())echo '<div class="ndb-ops-empty"><span class="dashicons dashicons-yes-alt"></span><strong>Không có hồ sơ phù hợp</strong><p>Hàng chờ đã được xử lý hoặc chưa có yêu cầu mới.</p></div>';
  else {echo '<div class="ndb-ops-list">';while($q->have_posts()){$q->the_post();self::card($tab,get_the_ID());}echo '</div>';wp_reset_postdata();}
  if($q->max_num_pages>1){echo '<nav class="ndb-ops-pages" aria-label="Phân trang">';for($i=1;$i<=min(100,(int)$q->max_num_pages);$i++)echo '<a '.($page===$i?'aria-current="page"':'').' href="'.esc_url(self::url($tab,$filter,array_filter(['ndb_q'=>$search,'ndb_page'=>$i]))).'">'.$i.'</a>';echo '</nav>';}
  echo '</div></div>';
 }
 static function card($tab,$id){
  $post=get_post($id);if(!$post)return;
  $uid=(int)$post->post_author;$user=$uid?get_userdata($uid):false;$status=self::state($tab,$id);
  $thumb=($tab==='projects'||$tab==='services')?get_the_post_thumbnail($id,'thumbnail',['loading'=>'lazy']):'';
  if($tab==='ads'){$aid=absint(get_post_meta($id,'_ndb_ad_image',true));if($aid)$thumb=wp_get_attachment_image($aid,'thumbnail',false,['loading'=>'lazy']);}
  echo '<article class="ndb-ops-card"><header class="ndb-ops-card-head"><div class="ndb-ops-card-title">';
  if($thumb)echo '<div class="ndb-ops-thumb">'.$thumb.'</div>';
  echo '<div class="ndb-ops-identity"><span class="ndb-ops-status ndb-ops-state-'.esc_attr(sanitize_html_class((string)$status)).'">'.esc_html(self::status_text($tab,$status)).'</span><h4>'.esc_html(get_the_title($id)).'</h4><small>#'.(int)$id.' · '.esc_html(get_the_date('d/m/Y H:i',$id)).' · '.esc_html($user?$user->display_name:'Không xác định tài khoản').'</small></div></div>';
  echo '<details class="ndb-ops-details"><summary>Xem và xử lý <span aria-hidden="true">⌄</span></summary>';
  echo '<div class="ndb-ops-details-inner"><dl class="ndb-ops-facts">';
  if($user)self::entry('Email tài khoản',$user->user_email);
  if($tab==='projects'){
   foreach(['developer'=>'Chủ đầu tư','location'=>'Địa chỉ','province'=>'Tỉnh / Thành','ward'=>'Phường / Xã','project_type'=>'Loại dự án','status'=>'Tiến độ','price'=>'Giá tham khảo','scale'=>'Quy mô','legal'=>'Thông tin pháp lý'] as $key=>$label)self::field($id,'_nd_project_',$key,$label);
   foreach(['legal_source'=>'Nguồn pháp lý','source'=>'Nguồn công khai'] as $key=>$label)self::field($id,'_nd_project_',$key,$label,true);
   self::entry('Vai trò người đăng',get_post_meta($id,'_nd_project_role',true));
  }elseif($tab==='partners'){
   foreach(['company'=>'Đơn vị','representative'=>'Đại diện','phone'=>'Điện thoại','tax'=>'MST','category'=>'Nhóm dịch vụ','area'=>'Khu vực','note'=>'Năng lực / ghi chú'] as $key=>$label)self::field($id,'_nd_partner_',$key,$label);
  }elseif($tab==='services'){
   foreach(['category'=>'Ngành','area'=>'Khu vực','phone'=>'Liên hệ','price'=>'Giá dịch vụ','address'=>'Địa chỉ'] as $key=>$label)self::field($id,'_nd_service_',$key,$label);
   self::field($id,'_nd_service_','website','Website',true);
   self::entry('Nội dung',wp_trim_words(wp_strip_all_tags($post->post_content),65));
  }else{
   $svc=absint(get_post_meta($id,'_ndb_ad_service',true));self::entry('Dịch vụ',get_the_title($svc).' (#'.$svc.')');
   foreach(['slot'=>'Vị trí','days'=>'Thời hạn (ngày)','start'=>'Ngày đề xuất','reference'=>'Mã chuyển khoản'] as $key=>$label){
    if($key==='reference')self::field($id,'_ndb_ad_','payment_reference',$label);
    else self::field($id,'_ndb_ad_',$key,$label);
   }
   $quote=(int)get_post_meta($id,'_ndb_ad_quoted_price',true);if($quote)self::entry('Giá đã báo',number_format_i18n($quote).' đ');
   self::field($id,'_ndb_ad_','end','Ngày kết thúc');
  }
  echo '</dl>';
  $note=get_post_meta($id,$tab==='projects'?'_nd_project_review_note':($tab==='services'?'_nd_service_review_note':($tab==='partners'?'_nd_partner_review_note':'_ndb_ad_review_note')),true);
  if($note)echo '<p class="ndb-ops-prevnote"><strong>Ghi chú duyệt trước:</strong> '.esc_html($note).'</p>';
  echo '<div class="ndb-ops-quicklinks">';
  if($tab==='projects'||$tab==='services'){
   echo '<a href="'.esc_url(get_edit_post_link($id,'')).'" target="_blank" rel="noopener">Sửa nội dung</a>';
   if($status==='publish')echo '<a href="'.esc_url(get_permalink($id)).'" target="_blank" rel="noopener">Xem công khai</a>';
   else echo '<a href="'.esc_url(get_preview_post_link($post)).'" target="_blank" rel="noopener">Xem trước</a>';
  }
  if($tab==='partners'&&$uid)echo '<a href="'.esc_url(get_edit_user_link($uid)).'" target="_blank" rel="noopener">Kiểm tra tài khoản</a>';
  if($tab==='ads'){
   $sponsor=absint(get_post_meta($id,'_ndb_ad_sponsor',true));
   if($sponsor)echo '<a href="'.esc_url(get_edit_post_link($sponsor,'')).'" target="_blank" rel="noopener">Xem banner #'.(int)$sponsor.'</a>';
  }
  echo '</div>';
  if($tab==='ads'&&in_array($status,['active','paused'],true)){
   self::toggle_form($id,$status); echo '</div></details></header></article>';return;
  }
  if($tab==='ads'&&!in_array($status,['pending','quoted','awaiting_verification'],true)){
   echo '<p class="ndb-ops-hint">Đơn này không còn trong quy trình duyệt. Đối tác cần tạo yêu cầu quảng cáo mới nếu muốn tiếp tục quảng bá.</p></div></details></header></article>';return;
  }
  self::review_form_start($tab,$id);
  if($tab==='projects'){
   echo '<label class="ndb-ops-check"><input type="checkbox" name="ndb_verified" value="1"> Tôi đã kiểm tra nguồn công khai và thông tin dự án.</label>';
   echo '<label class="ndb-ops-check"><input type="checkbox" name="ndb_dev_verified" value="1"> Đã xác minh ủy quyền của chủ đầu tư (nếu có).</label>';
  }
  if($tab==='ads'){
   echo '<div class="ndb-ops-fields"><label>Giá báo / xác nhận (VNĐ)<input type="number" min="1" name="ndb_ad_price" value="'.esc_attr((int)get_post_meta($id,'_ndb_ad_quoted_price',true)).'"></label>';
   echo '<label>Ngày bắt đầu thực tế<input type="date" name="ndb_ad_go_live" value="'.esc_attr(current_time('Y-m-d')).'" min="'.esc_attr(current_time('Y-m-d')).'"></label></div>';
   echo '<label class="ndb-ops-check"><input type="checkbox" name="ndb_paid" value="1"> Đã đối soát tiền thực nhận, kiểm tra banner và đường dẫn.</label>';
   echo '<p class="ndb-ops-hint">Gửi báo giá không kích hoạt quảng cáo. Chỉ nút “Xác nhận tiền &amp; kích hoạt” mới cần xác minh thanh toán.</p>';
  }
  echo '<label class="ndb-ops-note">Ghi chú kiểm duyệt / yêu cầu bổ sung<input maxlength="400" type="text" name="ndb_note"'.($tab==='partners'&&$status==='approved'?' required':'').' placeholder="Ghi rõ nội dung cần bổ sung hoặc lý do từ chối"></label>';
  echo '<div class="ndb-ops-action-row">';
  if($tab==='partners'&&$status==='approved'){
   self::btn('suspend','Tạm khóa đối tác','danger');
  }else{
   self::btn('approve',$tab==='ads'?'Xác nhận tiền & kích hoạt':($status==='publish'?'Xác nhận tiếp tục hiển thị':'Duyệt công khai'));
   if($tab==='ads'&&in_array($status,['pending','quoted'],true))self::btn('quote','Gửi báo giá','light');
   self::btn('reject',in_array($status,['publish','approved'],true)?'Tạm ẩn / yêu cầu bổ sung':'Từ chối / yêu cầu bổ sung','danger');
  }
  echo '</div></form></div></details></header></article>';
 }
 static function toggle_form($id,$status){
  $decision=$status==='active'?'pause':'resume';
  echo '<form class="ndb-ops-review" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
  echo '<input type="hidden" name="action" value="ndvn_dashboard_ad_toggle"><input type="hidden" name="ndb_id" value="'.(int)$id.'"><input type="hidden" name="ndb_decision" value="'.esc_attr($decision).'">';
  wp_nonce_field('ndvn_dashboard_ad_'.$id,'_ndb_nonce');
  echo '<p>'.($decision==='pause'?'Tạm dừng sẽ ẩn banner ngay. Thời hạn kết thúc đã thanh toán không tự kéo dài.':'Chỉ bật lại nếu còn thời hạn và dịch vụ/đối tác đủ điều kiện.').'</p>';
  $banner=absint(get_post_meta($id,'_ndb_ad_sponsor',true));
  $expiry=$banner?(string)get_post_meta($banner,'_nd_ad_end',true):'';
  $expired=$decision==='resume'&&$expiry!==''&&$expiry<current_time('Y-m-d');
  if($expired)echo '<p class="ndb-ops-hint">Đơn đã quá ngày kết thúc '.$expiry.'. Không thể bật lại; cần làm rõ thời hạn thương mại và xử lý một đơn mới.</p>';
  else{
   echo '<label class="ndb-ops-note">Ghi chú nội bộ<input name="ndb_note" maxlength="300" placeholder="Lý do tạm dừng / mở lại"></label><div class="ndb-ops-action-row">';
   self::btn($decision,$decision==='pause'?'Tạm dừng banner':'Tiếp tục chạy',$decision==='pause'?'danger':'primary');
   echo '</div>';
  }
  echo '</form>';
 }
 static function toggle_ad(){
  if(!self::can())wp_die('Chỉ Admin được điều chỉnh quảng cáo.',403);
  $id=isset($_POST['ndb_id'])?absint($_POST['ndb_id']):0;
  $nonce=isset($_POST['_ndb_nonce'])&&is_scalar($_POST['_ndb_nonce'])?sanitize_text_field(wp_unslash($_POST['_ndb_nonce'])):'';
  $decision=isset($_POST['ndb_decision'])&&is_scalar($_POST['ndb_decision'])?sanitize_key(wp_unslash($_POST['ndb_decision'])):'';
  if(!$id||get_post_type($id)!==NDVN_Business_Workflows::ORDER||!wp_verify_nonce($nonce,'ndvn_dashboard_ad_'.$id)||!in_array($decision,['pause','resume'],true))wp_die('Yêu cầu không hợp lệ.',403);
  $status=get_post_meta($id,'_ndb_ad_status',true);$banner=absint(get_post_meta($id,'_ndb_ad_sponsor',true));
  if(!$banner||get_post_type($banner)!==NhaDep_AI_Partners::AD||absint(get_post_meta($banner,'_nd_ad_order',true))!==$id)wp_die('Không tìm thấy banner của đơn hàng.',400);
  if($decision==='pause'&&$status!=='active')wp_die('Quảng cáo chưa ở trạng thái đang chạy.',409);
  if($decision==='resume'){
   if($status!=='paused')wp_die('Đơn chưa được tạm dừng.',409);
   $uid=(int)get_post_field('post_author',$id);$svc=absint(get_post_meta($id,'_ndb_ad_service',true));
   if(get_user_meta($uid,'_nd_service_partner_status',true)!=='approved'||get_post_status($svc)!=='publish'||(int)get_post_field('post_author',$svc)!==$uid)wp_die('Đối tác hoặc dịch vụ chưa đủ điều kiện để chạy lại.',403);
   $start=(string)get_post_meta($banner,'_nd_ad_start',true);$end=(string)get_post_meta($banner,'_nd_ad_end',true);$today=current_time('Y-m-d');
   if(($start&&$start>$today)||($end&&$end<$today))wp_die('Banner nằm ngoài thời hạn đã duyệt. Vui lòng kiểm tra lịch.',400);
  }
  $result=wp_update_post(['ID'=>$banner,'post_status'=>$decision==='pause'?'draft':'publish'],true);
  if(is_wp_error($result))wp_die('Không cập nhật được banner.',500);
  update_post_meta($id,'_ndb_ad_status',$decision==='pause'?'paused':'active');
  update_post_meta($id,'_ndb_ad_review_note',isset($_POST['ndb_note'])&&is_scalar($_POST['ndb_note'])?sanitize_text_field(wp_unslash($_POST['ndb_note'])):'');
  update_post_meta($id,'_ndb_review_by',get_current_user_id());update_post_meta($id,'_ndb_review_at',current_time('mysql',true));
  wp_safe_redirect(self::url('ads','all',['ndb_admin_result'=>'updated']));exit;
 }
}
NDVN_Business_Operations::boot();
