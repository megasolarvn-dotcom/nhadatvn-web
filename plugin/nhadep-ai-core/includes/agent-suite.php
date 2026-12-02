<?php
/** Private buyer needs and property matching for listing authors. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Agent_Suite {
 const CPT='nd_buyer_need';
 const STAGES=['new'=>'Mới','qualified'=>'Đã xác nhận nhu cầu','matching'=>'Đang giới thiệu nhà','viewing'=>'Đã hẹn xem','negotiating'=>'Đang thương lượng','won'=>'Đã giao dịch','lost'=>'Không phù hợp'];
 public static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('wp_enqueue_scripts',[__CLASS__,'styles']);
  add_shortcode('nd_agent_buyers',[__CLASS__,'page']);
  add_action('admin_post_nd_agent_buyer_save',[__CLASS__,'save']);
  add_action('admin_post_nd_agent_buyer_archive',[__CLASS__,'archive']);
  // Keep the existing CRM as-is. Add a direct navigation to the new buyer workflow.
  add_filter('nd_agent_suite_links',[__CLASS__,'links']);
 }
 public static function register(){register_post_type(self::CPT,['label'=>'Nhu cầu khách (riêng tư)','public'=>false,'publicly_queryable'=>false,'exclude_from_search'=>true,'show_ui'=>false,'show_in_rest'=>false,'supports'=>['title','author']]);}
 public static function styles(){
  if(!is_page(['khach-mua-cua-toi','quan-ly-moi-gioi']))return;
  wp_enqueue_style('nd-agent-suite',plugins_url('../assets/agent-suite.css',__FILE__),[],'2.4.0');
 }
 public static function links($links){$links[]=['url'=>home_url('/khach-mua-cua-toi/'),'label'=>'Nhu cầu khách mua / thuê'];return $links;}
 private static function own($id){return get_post_type($id)===self::CPT && (int)get_post_field('post_author',$id)===get_current_user_id();}
 private static function err($code){wp_safe_redirect(add_query_arg('nd_buyer_msg',$code,home_url('/khach-mua-cua-toi/')));exit;}
 private static function price($s){
  $s=trim(function_exists('mb_strtolower')?mb_strtolower((string)$s,'UTF-8'):strtolower((string)$s));if($s==='')return 0;
  if(preg_match('/^\s*([0-9]+(?:[.,][0-9]+)?)\s*(tỷ|tỉ|ty|triệu|tr|trieu)\s*$/u',$s,$m)){
   $v=(float)str_replace(',','.',$m[1]);return (int)round($v*(in_array($m[2],['tỷ','tỉ','ty'],true)?1e9:1e6));
  }
  if(preg_match('/^([0-9]+)\s*(tỷ|tỉ|ty)\s*([0-9]{1,3})$/u',$s,$m))return (int)$m[1]*1000000000+(int)$m[3]*pow(10,9-strlen($m[3]));
  if(preg_match('/^[0-9]{1,3}(?:[.,][0-9]{3})+$/',$s))return (int)str_replace([',','.'],'',$s);
  if(preg_match('/^[0-9]+$/',$s))return (int)$s;
  return -1;
 }
 public static function save(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);
  $nonce=isset($_POST['_nd_buyer_nonce'])?sanitize_text_field(wp_unslash($_POST['_nd_buyer_nonce'])):'';
  if(!wp_verify_nonce($nonce,'nd_agent_buyer_save'))wp_die('Phiên biểu mẫu không hợp lệ.',403);
  $id=isset($_POST['buyer_id'])?absint($_POST['buyer_id']):0;
  if($id&&!self::own($id))wp_die('Không có quyền sửa nhu cầu này.',403);
  $name=isset($_POST['buyer_name'])?sanitize_text_field(wp_unslash($_POST['buyer_name'])):'';
  $phone=isset($_POST['buyer_phone'])?sanitize_text_field(wp_unslash($_POST['buyer_phone'])):'';
  $phone=preg_replace('/[^0-9+]/','',$phone);
  $purpose=isset($_POST['buyer_purpose'])?sanitize_key(wp_unslash($_POST['buyer_purpose'])):'';
  $type=isset($_POST['buyer_type'])?absint($_POST['buyer_type']):0;
  $location=isset($_POST['buyer_location'])?absint($_POST['buyer_location']):0;
  $min=isset($_POST['buyer_budget_min'])?self::price(wp_unslash($_POST['buyer_budget_min'])):0;
  $max=isset($_POST['buyer_budget_max'])?self::price(wp_unslash($_POST['buyer_budget_max'])):0;
  $area=isset($_POST['buyer_area'])?(float)wp_unslash($_POST['buyer_area']):0;
  $stage=isset($_POST['buyer_stage'])?sanitize_key(wp_unslash($_POST['buyer_stage'])):'new';
  $note=isset($_POST['buyer_note'])?sanitize_textarea_field(wp_unslash($_POST['buyer_note'])):'';
  $consent=!empty($_POST['buyer_consent']);
  if(!$consent || mb_strlen($name)<2 || mb_strlen($name)>100 || !preg_match('/^\+?[0-9]{9,15}$/',$phone) || !in_array($purpose,['sale','rent'],true) || !isset(self::STAGES[$stage]) || $min<0 || $max<0 || ($max>0&&$min>$max) || $area<0||$area>10000000||mb_strlen($note)>1500)self::err('invalid');
  if($type&&!term_exists($type,'nd_type'))self::err('invalid');
  if($location&&!term_exists($location,'nd_location'))self::err('invalid');
  if(!$id){
   if(get_transient('nd_buyer_rate_'.get_current_user_id()))self::err('slow');
   $id=wp_insert_post(['post_type'=>self::CPT,'post_status'=>'private','post_author'=>get_current_user_id(),'post_title'=>'Nhu cầu: '.$name],true);
   if(is_wp_error($id)||!$id)self::err('invalid');
   set_transient('nd_buyer_rate_'.get_current_user_id(),1,8);
   update_post_meta($id,'_nd_buyer_consent_at',current_time('mysql'));
  } else wp_update_post(['ID'=>$id,'post_title'=>'Nhu cầu: '.$name]);
  foreach(['name'=>$name,'phone'=>$phone,'purpose'=>$purpose,'type'=>$type,'location'=>$location,'budget_min'=>$min,'budget_max'=>$max,'area'=>$area,'stage'=>$stage,'note'=>$note] as $k=>$v)update_post_meta($id,'_nd_buyer_'.$k,$v);
  update_post_meta($id,'_nd_buyer_updated_at',current_time('mysql'));
  self::err('saved');
 }
 public static function archive(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);
  $id=isset($_POST['buyer_id'])?absint($_POST['buyer_id']):0;
  $nonce=isset($_POST['_nd_buyer_nonce'])?sanitize_text_field(wp_unslash($_POST['_nd_buyer_nonce'])):'';
  if(!$id||!self::own($id)||!wp_verify_nonce($nonce,'nd_buyer_archive_'.$id))wp_die('Thao tác không hợp lệ.',403);
  wp_trash_post($id);self::err('archived');
 }
 private static function terms($tax,$selected=0){
  $html='<option value="0">Tất cả</option>';
  $terms=get_terms(['taxonomy'=>$tax,'hide_empty'=>false,'number'=>5000]);
  if(!is_wp_error($terms)){
   $names=[];foreach($terms as $t)$names[(int)$t->term_id]=$t->name;
   foreach($terms as $t){
    $label=$t->name;
    // Duplicate ward names are disambiguated in search without changing saved term IDs.
    if($tax==='nd_location' && (int)$t->parent && isset($names[(int)$t->parent]))$label.=' — '.$names[(int)$t->parent];
    $html.='<option value="'.(int)$t->term_id.'" '.selected($selected,$t->term_id,false).'>'.esc_html($label).'</option>';
   }
  }
  return $html;
 }
 private static function value($id,$key,$default=''){return $id?get_post_meta($id,'_nd_buyer_'.$key,true):$default;}
 private static function edit_form($id){
  $name=self::value($id,'name');$phone=self::value($id,'phone');$purpose=self::value($id,'purpose','sale');$stage=self::value($id,'stage','new');
  echo '<form class="nd-agent-form" action="'.esc_url(admin_url('admin-post.php')).'" method="post"><input type="hidden" name="action" value="nd_agent_buyer_save"><input type="hidden" name="buyer_id" value="'.(int)$id.'">';
  wp_nonce_field('nd_agent_buyer_save','_nd_buyer_nonce');
  echo '<div class="nd-agent-fieldgrid"><label>Tên khách *<input name="buyer_name" maxlength="100" required value="'.esc_attr($name).'"></label><label>Số điện thoại *<input name="buyer_phone" required inputmode="tel" maxlength="18" value="'.esc_attr($phone).'"></label>';
  echo '<label>Nhu cầu<select name="buyer_purpose"><option value="sale" '.selected($purpose,'sale',false).'>Cần mua</option><option value="rent" '.selected($purpose,'rent',false).'>Cần thuê</option></select></label>';
  echo '<label>Loại nhà đất<select name="buyer_type">'.self::terms('nd_type',(int)self::value($id,'type')).'</select></label>';
  echo '<label>Khu vực ưu tiên<select name="buyer_location">'.self::terms('nd_location',(int)self::value($id,'location')).'</select></label>';
  echo '<label>Giá từ<input name="buyer_budget_min" placeholder="Ví dụ: 1,5 tỷ" value="'.esc_attr(self::value($id,'budget_min')).'"></label>';
  echo '<label>Giá đến<input name="buyer_budget_max" placeholder="Ví dụ: 5 tỷ" value="'.esc_attr(self::value($id,'budget_max')).'"></label>';
  echo '<label>Diện tích tối thiểu (m²)<input type="number" step="0.1" min="0" name="buyer_area" value="'.esc_attr(self::value($id,'area')).'"></label>';
  echo '<label>Trạng thái chăm sóc<select name="buyer_stage">';foreach(self::STAGES as $k=>$v)echo '<option value="'.esc_attr($k).'" '.selected($k,$stage,false).'>'.esc_html($v).'</option>';echo '</select></label></div>';
  echo '<label>Ghi chú nội bộ<textarea rows="3" name="buyer_note" maxlength="1500">'.esc_textarea(self::value($id,'note')).'</textarea></label>';
  echo '<label class="nd-agent-consent"><input type="checkbox" required name="buyer_consent" value="1"> Tôi xác nhận khách đã đồng ý cho lưu thông tin để tư vấn nhu cầu bất động sản này. Không chia sẻ cho bên thứ ba khi chưa có cơ sở phù hợp.</label>';
  echo '<button class="nd-agent-primary" type="submit">'.($id?'Lưu thay đổi':'Thêm khách hàng').'</button></form>';
 }
 private static function matches($id){
  $purpose=self::value($id,'purpose');$type=(int)self::value($id,'type');$location=(int)self::value($id,'location');
  $min=(float)self::value($id,'budget_min');$max=(float)self::value($id,'budget_max');$area=(float)self::value($id,'area');
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>200,'fields'=>'ids','orderby'=>'date','order'=>'DESC']);
  $out=[];foreach($ids as $property){
   $terms=wp_get_object_terms($property,'nd_transaction',['fields'=>'names']);if(is_wp_error($terms))$terms=[];
   $joined=mb_strtolower(implode(' ',$terms),'UTF-8');
   if($purpose==='rent'&&!preg_match('/thuê|thue/u',$joined))continue;
   if($purpose==='sale'&&preg_match('/thuê|thue/u',$joined))continue;
   if($type&&!has_term($type,'nd_type',$property))continue;
   if($location&&!has_term($location,'nd_location',$property)){
    $ancestors=get_ancestors($location,'nd_location','taxonomy');
    if(!$ancestors||!has_term($ancestors,'nd_location',$property))continue;
   }
   $price=(float)get_post_meta($property,'_nd_price',true);$sqm=(float)get_post_meta($property,'_nd_area',true);
   if($min>0&&$price>0&&$price<$min)continue;
   if($max>0&&$price>0&&$price>$max)continue;
   if($area>0&&$sqm>0&&$sqm<$area)continue;
   // Unknown data should not be advertised as a strong match to specific numeric limits.
   if(($min>0||$max>0)&&$price<=0)continue;
   if($area>0&&$sqm<=0)continue;
   $score=1+($type?2:0)+($location?2:0)+(($min>0||$max>0)?2:0)+($area>0?1:0);
   $out[]=['id'=>$property,'score'=>$score];
  }
  usort($out,function($a,$b){return $b['score']<=>$a['score'];});return array_slice($out,0,5);
 }
 public static function page(){
  if(!is_user_logged_in()){$back=home_url('/khach-mua-cua-toi/');$login=function_exists('ndvn_account_login_url')?ndvn_account_login_url($back):wp_login_url($back); /* fix-qa */
   return '<div class="nd-agent-suite" style="max-width:520px;margin:20px auto;padding:22px;border:1px solid #e3eaf0;border-radius:18px;background:#fff;text-align:center"><h2 style="margin:0 0 6px;font-size:20px">Sổ khách mua/thuê cho môi giới</h2><p style="color:#64748b;margin:0 0 14px">Lưu nhu cầu khách, theo dõi giai đoạn chăm sóc và ghép tin phù hợp. Đăng nhập để sử dụng.</p><p><a class="nd-btn" href="'.esc_url($login).'">Đăng nhập</a> <a href="'.esc_url(home_url('/dang-ky/')).'" style="margin-left:10px">Tạo tài khoản</a></p></div>';}
  $uid=get_current_user_id();$edit=isset($_GET['nd_buyer_edit'])?absint($_GET['nd_buyer_edit']):0;if($edit&&!self::own($edit))$edit=0;
  $buyers=get_posts(['post_type'=>self::CPT,'post_status'=>'private','author'=>$uid,'posts_per_page'=>100,'orderby'=>'modified','order'=>'DESC']);
  /* redesign-moi-gioi: tiêu đề khớp menu, nút thêm khách gọn ở đầu trang. */
  ob_start();echo '<div class="nd-agent-suite"><div class="nd-agent-top"><div><h1>Sổ khách mua/thuê</h1><small>'.esc_html(count($buyers)).' khách đang chăm sóc</small></div><a class="nd-agent-link nd-agent-add" href="#nd-buyer-add">+ Thêm khách</a></div>';
  $message=isset($_GET['nd_buyer_msg'])?sanitize_key(wp_unslash($_GET['nd_buyer_msg'])):'';
  if($message)echo '<div class="nd-agent-msg" role="status">'.esc_html(['saved'=>'Đã lưu thông tin khách.','archived'=>'Đã chuyển khách vào thùng rác.','invalid'=>'Dữ liệu không hợp lệ hoặc thiếu sự đồng ý.','slow'=>'Vui lòng thử lại sau ít giây.'][$message]??'Vui lòng kiểm tra lại.').'</div>';
  /* redesign-moi-gioi: các giai đoạn thành chip lọc có số đếm (thay 3 ô số liệu). */
  $counts=array_fill_keys(array_keys(self::STAGES),0);foreach($buyers as $b){$st=(string)get_post_meta($b->ID,'_nd_buyer_stage',true);if(isset($counts[$st]))$counts[$st]++;else $counts['new']++;}
  echo '<div class="nd-stage-chips" role="toolbar" aria-label="Lọc theo giai đoạn"><button type="button" class="is-on" data-stage="" aria-pressed="true">Tất cả <b>'.count($buyers).'</b></button>';
  foreach(self::STAGES as $k=>$v)echo '<button type="button" class="nd-stage-'.esc_attr($k).'" data-stage="'.esc_attr($k).'" aria-pressed="false"'.($counts[$k]?'':' data-empty="1"').'>'.esc_html($v).' <b>'.(int)$counts[$k].'</b></button>';
  echo '</div>';
  echo '<details id="nd-buyer-add" class="nd-agent-panel nd-agent-addpanel" '.($edit?'open':'').'><summary>'.($edit?'Chỉnh sửa nhu cầu khách':' + Thêm nhu cầu khách mới').'</summary>';self::edit_form($edit);echo '</details>';
  echo '<h3 class="nd-agent-listhead">Danh sách khách hàng</h3><div class="nd-buyer-list">';
  if(!$buyers)echo '<div class="nd-agent-panel nd-agent-empty"><span class="dashicons dashicons-clipboard" aria-hidden="true"></span><p>Chưa có khách nào. Thêm khách đầu tiên để ghép với tin đăng của bạn.</p><a class="nd-agent-add" href="#nd-buyer-add">+ Thêm khách</a></div>';
  foreach($buyers as $buyer){$id=$buyer->ID;$stage=self::value($id,'stage','new');$phone=self::value($id,'phone');$matches=self::matches($id);
   /* redesign-moi-gioi: thẻ khách gọn – tên + chip giai đoạn, 1 dòng nhu cầu, gợi ý thu gọn, hàng thao tác. */
   $bname=(string)self::value($id,'name');$edit_url=add_query_arg('nd_buyer_edit',$id,home_url('/khach-mua-cua-toi/'));if(!isset(self::STAGES[$stage]))$stage='new';
   echo '<section class="nd-agent-panel nd-buyer-card" data-stage="'.esc_attr($stage).'"><div class="nd-agent-buyer-head"><span class="nd-buyer-initial" aria-hidden="true">'.esc_html(mb_strtoupper(mb_substr($bname,0,1,'UTF-8'),'UTF-8')).'</span><div><h4>'.esc_html($bname).'</h4><span class="nd-stage-chip nd-stage-'.esc_attr($stage).'">'.esc_html(self::STAGES[$stage]).'</span></div></div>';
   echo '<p class="nd-buyer-meta"><strong>'.(self::value($id,'purpose')==='rent'?'Cần thuê':'Cần mua').'</strong> · '.esc_html($phone).'</p>';
   if(self::value($id,'note'))echo '<p class="nd-agent-note">'.esc_html(self::value($id,'note')).'</p>';
   echo '<details class="nd-agent-match"><summary><strong>Gợi ý từ giỏ hàng</strong> <b>'.count($matches).'</b></summary>';
   if(!$matches)echo '<p>Chưa có tin phù hợp theo các tiêu chí đã nhập.</p>';
   foreach($matches as $match){$property=$match['id'];echo '<div class="nd-agent-result"><a href="'.esc_url(get_permalink($property)).'">'.esc_html(get_the_title($property)).'</a><span>'.esc_html(function_exists('nd_price')?nd_price($property):number_format_i18n((float)get_post_meta($property,'_nd_price',true)).' đ').'</span></div>';}
   echo '</details><div class="nd-buyer-actions">'.($phone?'<a class="nd-buyer-call" href="tel:'.esc_attr($phone).'"><span class="dashicons dashicons-phone" aria-hidden="true"></span>Gọi</a>':'').'<a class="nd-buyer-edit" href="'.esc_url($edit_url).'"><span class="dashicons dashicons-edit" aria-hidden="true"></span>Sửa</a>';
   echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post" onsubmit="return confirm(\'Chuyển nhu cầu này vào thùng rác?\')"><input type="hidden" name="action" value="nd_agent_buyer_archive"><input type="hidden" name="buyer_id" value="'.(int)$id.'">';wp_nonce_field('nd_buyer_archive_'.$id,'_nd_buyer_nonce');echo '<button class="nd-agent-archive" type="submit">Lưu trữ</button></form></div></section>';
  }
  echo '<p class="nd-buyer-nomatch" hidden>Không có khách ở giai đoạn này.</p></div>';
  echo "<script>(function(){var w=document.currentScript.parentNode,c=w.querySelector('.nd-stage-chips'),d=document.getElementById('nd-buyer-add');if(c)c.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;var s=b.dataset.stage,n=0;c.querySelectorAll('button').forEach(function(x){var on=x===b;x.classList.toggle('is-on',on);x.setAttribute('aria-pressed',on);});w.querySelectorAll('.nd-buyer-card').forEach(function(x){var v=!s||x.dataset.stage===s;x.hidden=!v;if(v)n++;});var m=w.querySelector('.nd-buyer-nomatch');if(m)m.hidden=!!n||!w.querySelector('.nd-buyer-card');});w.querySelectorAll('.nd-agent-add').forEach(function(a){a.addEventListener('click',function(e){if(!d)return;e.preventDefault();d.open=true;d.scrollIntoView({behavior:'smooth',block:'start'});var f=d.querySelector('input:not([type=hidden])');if(f)setTimeout(function(){f.focus({preventScroll:true});},300);});});})();</script>";
  echo '<p class="nd-agent-footnote">Khớp theo bộ lọc quy tắc, không phải điểm AI. Chỉ so khớp với tin của chính tài khoản này; giá và vị trí thiếu dữ liệu không được suy đoán. Thông tin khách không hiển thị công khai.</p></div>';
  return ob_get_clean();
 }
}
NhaDep_AI_Agent_Suite::boot();
