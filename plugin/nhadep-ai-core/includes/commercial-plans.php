<?php
/** NHADATVN.VN commercial packages: configurable term, posting limit and featured inventory. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Commercial_Plans {
 const PLAN='nd_commercial_plan'; const ORDER='nd_commercial_order';
 static function boot(){
  add_action('init',[__CLASS__,'register']);
  add_action('wp_enqueue_scripts',[__CLASS__,'style'],120);
  add_action('admin_post_nd_cp_save',[__CLASS__,'save']);
  add_action('admin_post_nd_cp_order',[__CLASS__,'order']);
  add_action('admin_post_nd_cp_decide',[__CLASS__,'decide']);
  add_shortcode('nd_commercial_plans',[__CLASS__,'catalog']);
  add_shortcode('nd_commercial_account',[__CLASS__,'account']);
  add_shortcode('nd_commercial_featured',[__CLASS__,'featured']);
 }
 static function style(){ if(!is_page(['goi-thuong-mai','quyen-loi-cua-toi'])&&!is_front_page()&&!is_post_type_archive('nd_property'))return; $file=dirname(__DIR__).'/assets/operations.css';if(file_exists($file))wp_enqueue_style('nd-commercial-plans',plugins_url('assets/operations.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($file)); }
 static function register(){
  register_post_type(self::PLAN,['label'=>'Gói thương mại NHADEP','public'=>false,'show_ui'=>false,'supports'=>['title','editor']]);
  register_post_type(self::ORDER,['label'=>'Đơn gói thương mại','public'=>false,'show_ui'=>false,'supports'=>['title']]);
 }
 static function can_manage(){return current_user_can('manage_options')||current_user_can('nd_manage_packages');}
 static function can_pay(){return current_user_can('manage_options')||current_user_can('nd_review_payments');}
 static function nonce($name){return wp_nonce_field($name,'nd_cp_nonce',true,false);}
 static function meta($id,$field){return get_post_meta($id,'_nd_cp_'.$field,true);}
 static function types(){return get_terms(['taxonomy'=>'nd_type','hide_empty'=>false]);}
 static function fields(){return ['price','days','limit','listing_days','refresh_credits','placements','types','kind'];}
 static function cfg($id){$out=[];foreach(self::fields() as $field)$out[$field]=self::meta($id,$field);return $out;}
 static function form($id=0){
  $p=$id?get_post($id):null;$c=$id?self::cfg($id):['days'=>30,'limit'=>10,'listing_days'=>30,'refresh_credits'=>0,'price'=>0,'placements'=>['home'],'types'=>[],'kind'=>'membership'];
  $selected=(array)($c['placements']?:[]);$types=array_map('intval',(array)($c['types']?:[]));
  echo '<form class="nd-ops-form nd-cp-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_cp_save').'<input type="hidden" name="action" value="nd_cp_save"><input type="hidden" name="plan_id" value="'.(int)$id.'">';
  echo '<label>Tên gói<input name="plan_name" required maxlength="100" value="'.esc_attr($p?$p->post_title:'').'"></label>';
  echo '<label>Loại gói<select name="kind"><option value="membership" '.selected($c['kind'],'membership',false).'>Thành viên / Hạn mức tin</option><option value="featured" '.selected($c['kind'],'featured',false).'>Tin nổi bật theo vị trí</option></select></label>';
  echo '<label>Giá (VNĐ)<input type="number" name="price" required min="0" max="1000000000" value="'.esc_attr((string)$c['price']).'"></label>';
  echo '<label>Thời hạn<select name="days">';foreach([30,60,365] as $d)echo '<option value="'.$d.'" '.selected((int)$c['days'],$d,false).'>'.($d===365?'1 năm':$d.' ngày').'</option>';echo '</select></label>';
  echo '<label>Giới hạn số tin đang quản lý (0 = không giới hạn)<input type="number" name="limit" min="0" max="10000" value="'.(int)$c['limit'].'"></label>';
  echo '<label>Thời hạn riêng của mỗi tin (kể từ ngày công khai)<select name="listing_days">';foreach([30,60,90,365] as $d)echo '<option value="'.$d.'" '.selected((int)($c['listing_days']?:30),$d,false).'>'.($d===365?'1 năm':$d.' ngày').'</option>';echo '</select></label>';
  echo '<label>Lượt làm mới thêm (0–100)<input type="number" name="refresh_credits" min="0" max="100" value="'.(int)($c['refresh_credits']??0).'"></label>';
  echo '<fieldset><legend>Vị trí hiển thị nổi bật (dùng cho gói tin nổi bật)</legend>';foreach(['home'=>'Trang chủ','archive'=>'Trang mua bán / cho thuê','category'=>'Danh mục loại BĐS'] as $k=>$name)echo '<label class="nd-cp-check"><input type="checkbox" name="placements[]" value="'.esc_attr($k).'" '.checked(in_array($k,$selected,true),true,false).'>'.esc_html($name).'</label>';echo '</fieldset>';
  echo '<fieldset><legend>Áp dụng loại bất động sản (không chọn = tất cả)</legend>';$terms=self::types();if(!is_wp_error($terms))foreach($terms as $t)echo '<label class="nd-cp-check"><input type="checkbox" name="types[]" value="'.(int)$t->term_id.'" '.checked(in_array((int)$t->term_id,$types,true),true,false).'>'.esc_html($t->name).'</label>';echo '</fieldset>';
  echo '<label>Quyền lợi / điều kiện<textarea maxlength="2000" name="description">'.esc_textarea($p?$p->post_content:'').'</textarea></label>';
  echo '<label>Trạng thái<select name="status"><option value="publish" '.selected($p?$p->post_status:'publish','publish',false).'>Đang bán</option><option value="draft" '.selected($p?$p->post_status:'publish','draft',false).'>Tạm ẩn</option></select></label><button type="submit">'.($id?'Lưu thay đổi':'Tạo gói').'</button></form>';
 }
 static function admin(){if(!self::can_manage())return;if(class_exists('NhaDep_AI_Legacy_Catalog'))NhaDep_AI_Legacy_Catalog::admin();echo '<div class="nd-commerce-ideas"><h3>Gợi ý sản phẩm quảng bá tiếp theo</h3><p>Gói đẩy tin 3/6 lượt, lịch đẩy tự động, cấp VIP theo tầng và banner dự án theo địa phương là các hướng phát triển nên cân nhắc. Đây là đề xuất, chưa phải dịch vụ đã kích hoạt.</p></div>';echo '<div class="nd-ops-panel"><h3>Gói thương mại có quyền lợi thực</h3><p>Thiết lập thời hạn 30/60 ngày hoặc 1 năm, số lượng tin được quản lý, vị trí nổi bật và danh mục áp dụng. Gói cũ vẫn giữ nguyên, không bị sửa dữ liệu.</p>';
  echo '<details class="nd-ops-order"><summary><strong>+ Tạo gói thương mại mới</strong></summary>';self::form();echo '</details>';
  $ids=get_posts(['post_type'=>self::PLAN,'post_status'=>['publish','draft'],'posts_per_page'=>100,'fields'=>'ids']);
  foreach($ids as $id){$c=self::cfg($id);echo '<details class="nd-ops-order"><summary><strong>'.esc_html(get_the_title($id)).'</strong> · '.esc_html(number_format_i18n((int)$c['price'])).' đ · '.(int)$c['days'].' ngày · '.esc_html(get_post_status($id)).'</summary>';self::form($id);echo '</details>';}
  if(!$ids)echo '<p>Chưa có gói thương mại. Hãy tạo gói đầu tiên.</p>';echo '</div>';if(class_exists('NhaDep_AI_Commerce_Experience'))NhaDep_AI_Commerce_Experience::bank_settings();
 }
 static function save(){if(!self::can_manage())wp_die('Không đủ quyền.',403);check_admin_referer('nd_cp_save','nd_cp_nonce');
  $id=isset($_POST['plan_id'])?absint($_POST['plan_id']):0;if($id&&get_post_type($id)!==self::PLAN)wp_die('Gói không hợp lệ.',400);
  $name=sanitize_text_field(wp_unslash($_POST['plan_name']??''));$desc=sanitize_textarea_field(wp_unslash($_POST['description']??''));$price=filter_var(wp_unslash($_POST['price']??''),FILTER_VALIDATE_INT);
  $days=absint($_POST['days']??0);$listing_days=absint($_POST['listing_days']??30);$refresh_credits=filter_var(wp_unslash($_POST['refresh_credits']??'0'),FILTER_VALIDATE_INT);$limit=filter_var(wp_unslash($_POST['limit']??''),FILTER_VALIDATE_INT);$kind=sanitize_key($_POST['kind']??'');$status=($_POST['status']??'')==='draft'?'draft':'publish';
  if(mb_strlen($name)<4||$price===false||$price<0||$price>1000000000||!in_array($days,[30,60,365],true)||!in_array($listing_days,[30,60,90,365],true)||$refresh_credits===false||$refresh_credits<0||$refresh_credits>100||$limit===false||$limit<0||$limit>10000||!in_array($kind,['membership','featured'],true))wp_die('Thông số gói không hợp lệ.',400);
  $places=array_values(array_intersect(['home','archive','category'],array_map('sanitize_key',(array)($_POST['placements']??[]))));
  $terms=array_values(array_filter(array_map('absint',(array)($_POST['types']??[])),function($t){return term_exists($t,'nd_type');}));
  if($kind==='featured'&&!$places)wp_die('Gói nổi bật phải có ít nhất một vị trí.',400);
  $post=['post_type'=>self::PLAN,'post_title'=>$name,'post_content'=>$desc,'post_status'=>$status];if($id)$post['ID']=$id;
  $saved=$id?wp_update_post($post,true):wp_insert_post($post,true);if(is_wp_error($saved)||!$saved)wp_die('Không thể lưu gói.',500);
  foreach(['price'=>$price,'days'=>$days,'limit'=>$limit,'listing_days'=>$listing_days,'refresh_credits'=>$refresh_credits,'kind'=>$kind,'placements'=>$places,'types'=>$terms] as $k=>$v)update_post_meta($saved,'_nd_cp_'.$k,$v);
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=commerce&nd_result=saved'));exit;
 }
 static function catalog(){
  $ids=get_posts(['post_type'=>self::PLAN,'post_status'=>'publish','posts_per_page'=>100,'fields'=>'ids']);ob_start();echo '<section class="nd-cp-catalog"><h2>Gói dịch vụ đăng tin & quảng bá</h2><p>Chọn gói, tạo đơn và chờ đối soát. Chỉ khi đã nhận tiền và duyệt đơn, quyền lợi mới có hiệu lực.</p><div class="nd-cp-grid">';
  foreach($ids as $id){$c=self::cfg($id);echo '<article class="nd-cp-card"><h3>'.esc_html(get_the_title($id)).'</h3><strong>'.esc_html(number_format_i18n((int)$c['price'])).' đ</strong><p>Thời hạn: '.(int)$c['days'].' ngày · '.($c['kind']==='featured'?'Đẩy tin nổi bật':'Gói đăng tin').'</p><p>Giới hạn: '.((int)$c['limit']>0?(int)$c['limit'].' tin':'Không giới hạn').'</p>';
  if($c['kind']==='featured')echo '<p>Vị trí: '.esc_html(implode(', ',(array)$c['placements'])).'</p>';echo '<p>'.esc_html(get_post_field('post_content',$id)).'</p>';
  if(is_user_logged_in()){echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_cp_order_'.$id).'<input type="hidden" name="action" value="nd_cp_order"><input type="hidden" name="plan_id" value="'.(int)$id.'">';
   if($c['kind']==='featured'){$props=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>200]);echo '<label>Chọn tin cần nổi bật<select name="property_id" required><option value="">Chọn tin</option>';foreach($props as $p)echo '<option value="'.(int)$p->ID.'">'.esc_html($p->post_title).'</option>';echo '</select></label>';}echo '<button type="submit">Đăng ký gói</button></form>';
  }else echo '<a href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập để đăng ký</a>';echo '</article>';}
  echo '</div><p><a href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'">Xem đơn và quyền lợi của tôi</a></p></section>';if(!$ids){
   echo '<div class="nd-cp-empty"><h3>Chưa có gói thương mại mới được mở bán</h3><p>Quản trị viên có thể tạo và công bố gói tại Dashboard điều hành → Quản lý gói. Các gói dịch vụ hiện có vẫn có thể đăng ký bên dưới.</p></div>';
   if(class_exists('NhaDep_AI_Legacy_Catalog')){
    $legacy_links=['vip'=>['Tin VIP','dang-ky-vip'],'agent'=>['Gói thành viên môi giới','dang-ky-goi-moi-gioi'],'promo'=>['Đẩy / làm mới tin','mua-luot-day-tin']];
    echo '<div class="nd-cp-grid nd-cp-legacy">';
    foreach($legacy_links as $group=>$info){
     foreach(NhaDep_AI_Legacy_Catalog::active($group) as $package){
      echo '<article class="nd-cp-card"><h3>'.esc_html($package['label']??$info[0]).'</h3><strong>'.esc_html(number_format_i18n((int)($package['price']??0))).' đ</strong><p>Đăng ký tại trang dịch vụ hiện có.</p><a class="nd-btn" href="'.esc_url(home_url('/'.$info[1].'/')).'">Xem và đăng ký</a></article>';
     }
    }
    echo '</div>';
   }
  }
  return ob_get_clean();
 }
 static function order(){if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);$id=absint($_POST['plan_id']??0);check_admin_referer('nd_cp_order_'.$id,'nd_cp_nonce');if(get_post_type($id)!==self::PLAN||get_post_status($id)!=='publish')wp_die('Gói không tồn tại.',400);
  $uid=get_current_user_id();$c=self::cfg($id);$property=absint($_POST['property_id']??0);
  if($c['kind']==='featured'&&(!$property||get_post_type($property)!=='nd_property'||get_post_status($property)!=='publish'||(int)get_post_field('post_author',$property)!==$uid))wp_die('Tin quảng bá không hợp lệ.',403);
  if($c['kind']==='featured' && !empty($c['types'])){$actual=wp_get_object_terms($property,'nd_type',['fields'=>'ids']);if(is_wp_error($actual)||!array_intersect(array_map('intval',(array)$c['types']),array_map('intval',$actual)))wp_die('Tin không thuộc loại BĐS được phép quảng bá của gói này.',400);}
  /* fix-qa: atomic per user+plan+listing lock around check-then-insert (released on every exit path) */
  $lock='nd_cp_order_lock_'.$uid.'_'.$id.'_'.$property;
  if(!NhaDep_AI_Commerce_Experience::lock($lock)){wp_safe_redirect(home_url('/quyen-loi-cua-toi/?nd_cp_result=duplicate'));exit;}
  $dup=get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>1,'fields'=>'ids','suppress_filters'=>true,'cache_results'=>false,'meta_query'=>[['key'=>'_nd_cp_status','value'=>'pending'],['key'=>'_nd_cp_plan_id','value'=>$id],['key'=>'_nd_cp_property','value'=>$property]]]);if($dup){NhaDep_AI_Commerce_Experience::unlock($lock);wp_safe_redirect(home_url('/quyen-loi-cua-toi/?nd_cp_result=duplicate'));exit;}
  $order=wp_insert_post(['post_type'=>self::ORDER,'post_status'=>'private','post_author'=>$uid,'post_title'=>'Gói '.$id.' - '.get_the_title($id).' · '.current_time('Y-m-d H:i')],true);if(is_wp_error($order)||!$order){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Không tạo được đơn.',500);}
  foreach(['status'=>'pending','plan_id'=>$id,'property'=>$property,'price'=>(int)$c['price'],'snapshot'=>$c,'code'=>'NDCP-'.$order] as $k=>$v)update_post_meta($order,'_nd_cp_'.$k,$v);
  NhaDep_AI_Commerce_Experience::unlock($lock);
  if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing','Đã tạo đơn gói','Đơn NDCP-'.$order.' đang chờ đối soát. Xem hướng dẫn chuyển khoản.',home_url('/quyen-loi-cua-toi/')); /* fix-qa */
  wp_mail(get_option('admin_email'),'Đơn gói NHADEP mới','Đơn NDCP-'.$order.' đang chờ đối soát tại Dashboard điều hành.');wp_safe_redirect(home_url('/quyen-loi-cua-toi/?nd_cp_result=requested'));exit;
 }
 static function my_orders($uid){return get_posts(['post_type'=>self::ORDER,'post_status'=>'private','author'=>$uid,'posts_per_page'=>100,'fields'=>'ids']);}
 static function account(){if(!is_user_logged_in())return '<p>Vui lòng đăng nhập.</p>';$uid=get_current_user_id();$ids=self::my_orders($uid);ob_start();echo '<section class="nd-cp-catalog"><h2>Quyền lợi và đơn gói của tôi</h2>';
  $r=isset($_GET['nd_cp_result'])?sanitize_key($_GET['nd_cp_result']):'';if($r==='requested')echo '<p class="nd-alert">Đã tạo đơn. Chưa ghi nhận thanh toán.</p>';
  $active=self::best_entitlement($uid);/* fix-qa (B2) */if($active)echo '<p>Gói đăng tin còn hiệu lực đến '.esc_html(wp_date('d/m/Y',(int)$active['until'])).' · Số tin tối đa '.((int)$active['limit']?:'không giới hạn').'.</p>';else echo '<p>Chưa có gói đăng tin thương mại đang hoạt động. Tài khoản miễn phí được tối đa '.(int)self::free_limit().' tin đang hiển thị hoặc chờ duyệt. Tin cũ vượt giới hạn vẫn được giữ nguyên, nhưng không thể đăng thêm khi chưa giảm số tin hoặc mua gói.</p>';
  foreach($ids as $id){$st=self::meta($id,'status');echo '<article class="nd-cp-card"><strong>Đơn #'.(int)$id.'</strong> · '.esc_html(get_the_title($id)).'<p>'.esc_html(['pending'=>'Chờ đối soát','approved'=>'Đã duyệt','rejected'=>'Từ chối'][$st]??'Chưa rõ').'</p></article>';}echo '<p><a href="'.esc_url(home_url('/goi-thuong-mai/')).'">Xem các gói</a></p></section>';return ob_get_clean();
 }
 static function pending(){return get_posts(['post_type'=>self::ORDER,'post_status'=>'private','posts_per_page'=>100,'fields'=>'ids','meta_query'=>[['key'=>'_nd_cp_status','value'=>'pending']]]);}
 static function admin_orders(){if(!self::can_pay())return;echo '<div class="nd-ops-panel"><h3>Đơn gói thương mại</h3><p>Đối soát chuyển khoản trước khi cấp quyền. Kích hoạt chỉ thực hiện một lần cho mỗi đơn.</p>';$ids=self::pending();if(!$ids)echo '<p>Không có đơn đang chờ.</p>';foreach($ids as $id){$c=self::meta($id,'snapshot');echo '<article class="nd-ops-order"><div><strong>#'.(int)$id.' '.esc_html(get_the_title($id)).'</strong><p>Khách #'.(int)get_post_field('post_author',$id).' · Tin #'.(int)self::meta($id,'property').' · '.esc_html(number_format_i18n((int)self::meta($id,'price'))).' đ · '.(int)($c['days']??0).' ngày</p></div><div class="nd-ops-actions">';foreach(['approved'=>'Đã nhận tiền, kích hoạt','rejected'=>'Từ chối'] as $val=>$text)echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.self::nonce('nd_cp_decide_'.$id).'<input type="hidden" name="action" value="nd_cp_decide"><input type="hidden" name="order_id" value="'.(int)$id.'"><input type="hidden" name="decision" value="'.esc_attr($val).'"><button type="submit">'.esc_html($text).'</button></form>';echo '</div></article>';}echo '</div>';}
 static function decide(){if(!self::can_pay())wp_die('Không đủ quyền.',403);$id=absint($_POST['order_id']??0);check_admin_referer('nd_cp_decide_'.$id,'nd_cp_nonce');$choice=sanitize_key($_POST['decision']??'');if(!in_array($choice,['approved','rejected'],true)||get_post_type($id)!==self::ORDER)wp_die('Đơn không hợp lệ.',400);
  /* fix-qa (B5): timestamped atomic lock, released on every exit path (wp_die included); status re-read from DB under the lock */
  $lock='nd_cp_lock_'.$id;
  if(!NhaDep_AI_Commerce_Experience::lock($lock))wp_die('Đơn đang được xử lý, vui lòng thử lại sau ít phút.',409);
  wp_cache_delete($id,'post_meta');
  if(self::meta($id,'status')!=='pending'){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Đơn đã xử lý.',409);}
  $uid=(int)get_post_field('post_author',$id);$c=self::meta($id,'snapshot');$property=(int)self::meta($id,'property');
  if($choice==='approved'&&(!get_userdata($uid)||!is_array($c)||!in_array($c['kind']??'', ['membership','featured'],true))){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Đơn thiếu thông tin, chưa cấp quyền.',400);}
  if($choice==='approved'){
   $now=time();$expiry=$now+max(1,(int)$c['days'])*DAY_IN_SECONDS;
   if($c['kind']==='membership'){
    $current=self::active_membership($uid);$expiry=max($now,(int)($current['expires']??0))+((int)$c['days'])*DAY_IN_SECONDS;
    update_user_meta($uid,'_nd_cp_membership',['order'=>$id,'expires'=>$expiry,'limit'=>(int)$c['limit'],'listing_days'=>(int)($c['listing_days']??0)]);if(class_exists('NhaDep_AI_Listing_Entitlements'))NhaDep_AI_Listing_Entitlements::grant_refreshes($uid,(int)($c['refresh_credits']??0),$expiry);
   }else{
    if(!$property||get_post_type($property)!=='nd_property'||(int)get_post_field('post_author',$property)!==$uid){NhaDep_AI_Commerce_Experience::unlock($lock);wp_die('Tin không còn thuộc tài khoản đặt hàng. Chưa cấp quyền.',409);}
    $expiry=$now+((int)$c['days'])*DAY_IN_SECONDS;
    $slots=get_post_meta($property,'_nd_cp_featured_slots',true);if(!is_array($slots))$slots=[];
    $slots=array_values(array_filter($slots,function($slot)use($now){return is_array($slot)&&(int)($slot['expires']??0)>$now;}));
    $slots[]=['order'=>$id,'expires'=>$expiry,'placements'=>array_values((array)$c['placements']),'types'=>array_map('intval',(array)$c['types'])];
    update_post_meta($property,'_nd_cp_featured_slots',$slots);
    update_post_meta($property,'_nd_cp_featured_until',max(array_map(function($slot){return (int)$slot['expires'];},$slots)));
    update_post_meta($property,'_nd_cp_featured_order',$id);
   }
   update_post_meta($id,'_nd_cp_expires',$expiry);
  }
  update_post_meta($id,'_nd_cp_status',$choice);update_post_meta($id,'_nd_cp_decided_at',current_time('mysql',true));update_post_meta($id,'_nd_cp_decided_by',get_current_user_id());
  NhaDep_AI_Commerce_Experience::unlock($lock);
  if($uid&&class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'billing',$choice==='approved'?'Gói đã kích hoạt':'Đơn gói không được duyệt',$choice==='approved'?'Quyền lợi đã có hiệu lực.':'Vui lòng liên hệ hỗ trợ để được giải đáp.',home_url('/quyen-loi-cua-toi/'));
  wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=payments&nd_result=cp_'.$choice.'&nd_code=NDCP-'.$id));exit; /* fix-qa: specific result message */
 }
 static function active_membership($uid){$a=get_user_meta($uid,'_nd_cp_membership',true);return is_array($a)&&((int)($a['expires']??0))>time()?$a:null;}
 static function free_limit(){
  // Global default for accounts without an active listing package.
  $stored=get_option('ndvn_free_listing_limit',3);
  $limit=filter_var($stored,FILTER_VALIDATE_INT);
  return $limit===false?3:max(1,min(200,$limit));
 }
 /* fix-qa (B2): every active paid entitlement (commercial plan + broker membership), best first.
    A cheaper commercial plan must never cap a paid Pro membership. limit 0 = unlimited. */
 static function entitlements($uid){
  $now=time();$out=[];
  $a=self::active_membership($uid);
  if($a)$out[]=['source'=>'commercial','limit'=>max(0,(int)($a['limit']??0)),'expires'=>(int)$a['expires'],'listing_days'=>max(0,(int)($a['listing_days']??0))];
  $end=(int)get_user_meta($uid,'_nd_agent_expires',true);
  if($end>$now)$out[]=['source'=>'agent','limit'=>max(0,(int)get_user_meta($uid,'_nd_agent_limit',true)),'expires'=>$end,'listing_days'=>max(0,(int)get_user_meta($uid,'_nd_agent_listing_days',true))];
  usort($out,function($x,$y){$lx=$x['limit']===0?PHP_INT_MAX:$x['limit'];$ly=$y['limit']===0?PHP_INT_MAX:$y['limit'];return [$ly,$y['expires']]<=>[$lx,$x['expires']];});
  return $out;
 }
 /* fix-qa (B2): combined view: best limit, latest expiry among active ones, longest per-listing term. null = none active. */
 static function best_entitlement($uid){
  $all=self::entitlements($uid);if(!$all)return null;$best=$all[0];
  $best['until']=max(array_column($all,'expires'));
  $best['listing_days']=max(array_column($all,'listing_days'));
  $best['all']=$all;return $best;
 }
 /** 3.19: open posting – unlimited listings for everyone; paid plans sell visibility. Only a daily anti-spam cap. */
 const DAILY_CAP=20;
 static function open(){return get_option('ndvn_open_posting','1')==='1';}
 static function created_today($uid){$q=new WP_Query(['post_type'=>'nd_property','author'=>(int)$uid,'post_status'=>['publish','pending','draft','private','future'],'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false,'date_query'=>[['after'=>wp_date('Y-m-d H:i:s',time()-DAY_IN_SECONDS),'column'=>'post_date','inclusive'=>true]]]);return (int)$q->found_posts;}
 static function quota_text(){return self::open()?'Bạn đã đăng '.self::DAILY_CAP.' tin mới trong 24 giờ qua (giới hạn chống tin rác). Vui lòng đăng tiếp sau ít giờ nữa.':'Bạn đã đạt giới hạn số tin của gói đang sử dụng. Hãy quản lý tin hiện có hoặc đăng ký gói phù hợp.';}
 static function listing_limit($uid){
  if(user_can($uid,'manage_options'))return 0;
  if(self::open())return 0;
  $best=self::best_entitlement($uid); /* fix-qa (B2) */
  if($best)return (int)$best['limit'];
  return self::free_limit();
 }
 static function allows_new_listing($uid){if(user_can($uid,'manage_options'))return true;if(self::open())return self::created_today($uid)<self::DAILY_CAP;$limit=self::listing_limit($uid);if($limit===0)return true;
  $q=new WP_Query(['post_type'=>'nd_property','author'=>$uid,'post_status'=>['publish','pending'],'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false]);return (int)$q->found_posts<$limit;
 }
 static function featured($atts=[]){$a=shortcode_atts(['place'=>'home','limit'=>4],$atts);$place=sanitize_key($a['place']);if(!in_array($place,['home','archive','category'],true))return '';
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>100,'fields'=>'ids','meta_query'=>[['key'=>'_nd_cp_featured_until','value'=>time(),'type'=>'NUMERIC','compare'=>'>']]]);$cards=[];
  $currentType=isset($_GET['nd_type'])?sanitize_title(wp_unslash($_GET['nd_type'])):'';
  foreach($ids as $id){$slots=get_post_meta($id,'_nd_cp_featured_slots',true);if(!is_array($slots))$slots=[];
   $actual=wp_get_object_terms($id,'nd_type',['fields'=>'ids']);if(is_wp_error($actual))continue;$actual=array_map('intval',$actual);
   $matches=false;
   foreach($slots as $slot){if(!is_array($slot)||(int)($slot['expires']??0)<=time()||!in_array($place,(array)($slot['placements']??[]),true))continue;
    $types=array_map('intval',(array)($slot['types']??[]));if($types&&!array_intersect($types,$actual))continue;
    if($place==='category'){if(!$currentType)continue;$term=get_term_by('slug',$currentType,'nd_type');if(!$term||!in_array((int)$term->term_id,$actual,true))continue;}
    $matches=true;break;
   }
   if(!$matches)continue;$cards[]=$id;if(count($cards)>=min(12,max(1,absint($a['limit']))))break;
  }
  if(!$cards)return '';$out='<section class="nd-cp-featured"><h2>Tin nổi bật <small>Quảng bá trả phí</small></h2><div class="nd-cp-grid">';foreach($cards as $id){$photo=get_the_post_thumbnail($id,'medium');$out.='<article class="nd-cp-card"><a href="'.esc_url(get_permalink($id)).'">'.$photo.'<strong>'.esc_html(get_the_title($id)).'</strong></a><p>'.esc_html(get_post_meta($id,'_nd_price',true)?number_format_i18n((float)get_post_meta($id,'_nd_price',true)).' đ':'Liên hệ').'</p></article>';}return $out.'</div></section>';
 }
}
NhaDep_AI_Commercial_Plans::boot();
