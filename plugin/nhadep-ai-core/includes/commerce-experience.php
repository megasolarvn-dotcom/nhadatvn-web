<?php
/** Consolidated public checkout and entitlements; payment remains manual. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Commerce_Experience {
 const BANK_OPTION='nd_commerce_bank_v1';
 static function boot(){
  add_action('init',[__CLASS__,'shortcodes'],50);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],80);
  add_action('admin_post_nd_commerce_bank_save',[__CLASS__,'save_bank']);
  add_filter('body_class',[__CLASS__,'body_class']); /* redesign-goi-day-tin */
 }
 /* redesign-goi-day-tin: scope class for the packages / VIP / boost pages (presentation only). */
 const GDT_PAGES=['goi-thuong-mai','dang-ky-vip','don-vip-cua-toi','dang-ky-goi-moi-gioi','goi-moi-gioi-cua-toi','quyen-loi-cua-toi','combo-day-tin','luot-day-cua-toi','mua-luot-day-tin','don-quang-ba-cua-toi','quang-ba-du-an'];
 static function body_class($c){if(function_exists('is_page')&&is_page(self::GDT_PAGES)){$c[]='nd-gdt';$slug=get_post_field('post_name',get_queried_object_id());if($slug)$c[]='nd-gdt-'.sanitize_html_class($slug);}return $c;}
 static function shortcodes(){
  foreach(['nd_commercial_plans'=>'catalog','nd_agent_packages'=>'catalog','nd_commercial_account'=>'account','nd_agent_membership'=>'account'] as $name=>$method){remove_shortcode($name);add_shortcode($name,[__CLASS__,$method]);}
 }
 static function assets(){if(!is_page(['goi-thuong-mai','dang-ky-goi-moi-gioi','quyen-loi-cua-toi','goi-moi-gioi-cua-toi','dieu-hanh']))return;
  $file=dirname(__DIR__).'/assets/commerce-experience.css';if(file_exists($file))wp_enqueue_style('nd-commerce-experience',plugins_url('assets/commerce-experience.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($file));}
 static function money($price){return number_format((int)$price,0,',','.').'đ';} /* redesign-goi-day-tin: vi-VN "299.000đ" */ /* fix-qa: explicit vi-VN separators, independent of the site locale */
 static function days($days){return (int)$days===365?'1 năm':(int)$days.' ngày';}
 /* fix-qa: shared atomic lock for order creation and payment decisions.
    INSERT IGNORE is atomic on the unique option_name (add_option() falls back to ON DUPLICATE KEY UPDATE, so two racing
    requests can both "win"). The value starts with a timestamp, so a lock older than $ttl seconds (crashed request,
    or legacy locks stored as "1"/user id) can be taken over with a compare-and-swap. Every lock taken here is released
    at shutdown too, so wp_die()/exit can never leave it behind. */
 private static $locks=[];
 static function lock($name,$ttl=120){
  global $wpdb;$name=substr(sanitize_key($name),0,190);$token=time().':'.wp_generate_password(10,false,false);
  $ok=(int)$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$name,$token))===1;
  if(!$ok){
   $old=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$name));
   if($old===null)$ok=(int)$wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')",$name,$token))===1;
   elseif(time()-(int)$old>$ttl)$ok=(int)$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",$token,$name,$old))===1;
  }
  wp_cache_delete($name,'options');wp_cache_delete('notoptions','options');
  if(!$ok)return false;
  if(!self::$locks)register_shutdown_function([__CLASS__,'unlock_all']);
  self::$locks[$name]=$token;return true;
 }
 static function unlock($name){
  global $wpdb;$name=substr(sanitize_key($name),0,190);if(!isset(self::$locks[$name]))return;
  $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s",$name,self::$locks[$name]));
  unset(self::$locks[$name]);wp_cache_delete($name,'options');
 }
 static function unlock_all(){foreach(array_keys(self::$locks) as $name)self::unlock($name);}
 /* fix-qa: buyer label for staff reconciliation: display name + phone (if the account has one). */
 static function buyer($uid){$u=get_userdata((int)$uid);if(!$u)return 'Tài khoản #'.(int)$uid.' (không còn)';$phone='';foreach(['_nd_brand_phone','nd_phone','_nd_phone','phone','billing_phone'] as $k){$v=trim((string)get_user_meta($u->ID,$k,true));if($v!==''){$phone=$v;break;}}return $u->display_name.($phone!==''?' · '.$phone:'').' (#'.(int)$u->ID.')';}
 /* fix-qa: payment box for any pending order (VIP / combo / promo pages reuse the account-page box). */
 static function payment_box($code,$price){return '<div class="nd-ce nd-ce-inline-pay" style="max-width:none!important;margin:0 0 14px!important;padding:0!important">'.self::instructions(['code'=>(string)$code,'price'=>(int)$price],get_option(self::BANK_OPTION,[])).'</div>';}
 static function purchase_form($id,$kind,$data,$cta=false){ /* redesign-goi-day-tin: $cta only adds a class */
  $btn='nd-ce-btn'.($cta?' nd-ce-btn-cta':'');
  if(!is_user_logged_in())return '<a class="'.$btn.'" href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập để đăng ký</a>';
  $commercial=$kind==='commercial';$featured= $commercial && ($data['kind']??'')==='featured';
  $form='<details class="nd-ce-checkout"><summary class="'.$btn.'">'.esc_html(!empty($data['cta'])?$data['cta']:'Đăng ký gói').'</summary><div class="nd-ce-confirm"><p><strong>Xác nhận gói:</strong> '.esc_html($data['label']).'</p><p>Số tiền: <strong>'.esc_html(self::money($data['price'])).'</strong></p><p>Thời hạn: '.esc_html(self::days($data['days'])).'</p><p class="nd-ce-muted">Gửi đăng ký chưa phải thanh toán thành công. Quyền lợi chỉ có hiệu lực khi admin xác nhận tiền thực nhận.</p>';
  $form.='<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
  if($commercial){$form.=wp_nonce_field('nd_cp_order_'.$id,'nd_cp_nonce',true,false).'<input type="hidden" name="action" value="nd_cp_order"><input type="hidden" name="plan_id" value="'.(int)$id.'">';
   if($featured){$list=get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>get_current_user_id(),'posts_per_page'=>200]);$form.='<label>Chọn tin công khai cần quảng bá<select required name="property_id"><option value="">Chọn tin của bạn</option>';foreach($list as $p)$form.='<option value="'.(int)$p->ID.'">'.esc_html($p->post_title).'</option>';$form.='</select></label>';if(!$list)$form.='<p>Chưa có tin công khai. Hãy đăng và được duyệt tin trước.</p>';}
  }else{$form.=wp_nonce_field('nd_member_order_'.get_current_user_id(),'nd_member_nonce',true,false).'<input type="hidden" name="action" value="nd_member_order"><input type="hidden" name="nd_plan" value="'.esc_attr($id).'">';}
  $form.='<button type="submit" class="'.$btn.'">Xác nhận đăng ký</button></form></div></details>';return $form;
 }
 static function catalog(){
  $all=[];$legacy=class_exists('NDVN_Broker_Growth')?[]:(class_exists('NhaDep_AI_Legacy_Catalog')?NhaDep_AI_Legacy_Catalog::active('agent'):NhaDep_AI_Monetization::plans());
  foreach($legacy as $id=>$data)$all[]=['id'=>$id,'kind'=>'legacy','label'=>$data['label'],'price'=>$data['price'],'days'=>$data['days'],'limit'=>(int)($data['limit']??0),'listing_days'=>(int)($data['listing_days']??0),'refresh_credits'=>(int)($data['refresh_credits']??0),'description'=>'Trang hồ sơ môi giới · quản lý giỏ hàng và khách quan tâm. Hạn mức tin áp dụng nếu gói có cấu hình.'];
  if(class_exists('NhaDep_AI_Commercial_Plans')){$ids=get_posts(['post_type'=>NhaDep_AI_Commercial_Plans::PLAN,'post_status'=>'publish','posts_per_page'=>100,'fields'=>'ids']);foreach($ids as $id){$cfg=NhaDep_AI_Commercial_Plans::cfg($id);$all[]=['id'=>$id,'kind'=>'commercial','label'=>get_the_title($id),'price'=>(int)$cfg['price'],'days'=>(int)$cfg['days'],'limit'=>(int)$cfg['limit'],'listing_days'=>(int)($cfg['listing_days']??0),'refresh_credits'=>(int)($cfg['refresh_credits']??0),'placements'=>$cfg['placements'],'description'=>get_post_field('post_content',$id),'type'=>$cfg['kind']];}}
  /* redesign-goi-day-tin: steps are a plain inline list inside the hero, not clickable boxes */
  if(class_exists('NDVN_Broker_Growth')){ob_start();echo NDVN_Broker_Growth::pricing();$growth=ob_get_clean();}else $growth='';
  ob_start();
  if($growth)echo $growth.'<section class="nd-ce nd-ce-catalog">'.($all?'<h2 class="nd-ce-section-title">Gói đăng tin & tin nổi bật khác</h2>':'');
  else echo '<section class="nd-ce nd-ce-catalog"><header class="nd-ce-head"><h1>Chọn gói phù hợp với bạn</h1><p>Xem rõ giá, thời hạn và quyền lợi trước khi đăng ký. Không cần chuyển tiền trước khi có mã đơn.</p><ol class="nd-ce-steps" aria-label="Các bước đăng ký"><li><b>1</b>Chọn gói</li><li><b>2</b>Tạo đơn</li><li><b>3</b>Đối soát và kích hoạt</li></ol></header>';
  $popular=count($all)>=2?(int)apply_filters('nd_ce_popular_index',1,$all):-1;
  if(!$all&&!$growth)echo '<div class="nd-ce-empty">Chưa có gói nào được mở bán. Vui lòng quay lại sau.</div>';
  echo '<div class="nd-ce-grid nd-ce-count-'.count($all).'">';foreach($all as $i=>$p){$is_pop=($i===$popular);echo '<article class="nd-ce-plan'.($is_pop?' is-popular':'').'"><div class="nd-ce-plan-top"><span class="nd-ce-pill">'.($p['kind']==='legacy'?'Gói môi giới':(($p['type']??'')==='featured'?'Tin nổi bật':'Gói đăng tin')).'</span>'.($is_pop?'<span class="nd-ce-badge">Phổ biến</span>':'').'</div><h2>'.esc_html($p['label']).'</h2><div class="nd-ce-pricebox"><span class="nd-ce-price">'.esc_html(self::money($p['price'])).'</span><span class="nd-ce-sub">/ '.esc_html(self::days($p['days'])).'</span></div><ul class="nd-ce-checks"><li>Thời hạn '.esc_html(self::days($p['days'])).'</li>';
   if(($p['type']??'')==='featured')echo '<li>Quảng bá tin tại vị trí được chọn</li>';else echo '<li>'.($p['limit']>0?'Tối đa '.(int)$p['limit'].' tin công khai/chờ duyệt cùng lúc':'Không giới hạn tin công khai/chờ duyệt').'</li>';
   if(($p['type']??'membership')!=='featured' && !empty($p['listing_days']))echo (class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open())?'<li>Ưu tiên hiển thị trên tin miễn phí</li>':'<li>Tin hiển thị suốt thời gian gói còn hạn (tối thiểu '.(int)$p['listing_days'].' ngày kể từ khi duyệt)</li>';if(($p['type']??'membership')!=='featured'&&!empty($p['refresh_credits']))echo '<li>'.(int)$p['refresh_credits'].' lượt làm mới thêm trong thời hạn gói</li>';echo '<li>Quản lý nguồn nhà, khách quan tâm và lịch hẹn (CRM)</li></ul>'; if(!empty($p['description']))echo '<p class="nd-ce-description">'.esc_html($p['description']).'</p>';echo self::purchase_form($p['id'],$p['kind'],['label'=>$p['label'],'price'=>$p['price'],'days'=>$p['days'],'kind'=>$p['type']??'membership'],$is_pop).'</article>';}
  echo '</div><h2 class="nd-ce-section-title">Các dịch vụ quảng bá khác</h2><div class="nd-ce-actions nd-ce-links">'; /* redesign-goi-day-tin */
  foreach(['Tin VIP'=>'dang-ky-vip','Đẩy / làm mới tin'=>'mua-luot-day-tin','Xác thực tin'=>'dang-ky-xac-thuc'] as $name=>$slug)echo '<a href="'.esc_url(home_url('/'.$slug.'/')).'">'.esc_html($name).'</a>';
  echo '</div><p class="nd-ce-bottom"><a href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'">Xem đơn và quyền lợi của tôi</a></p></section>';return ob_get_clean();
 }
 static function usage($uid){$q=new WP_Query(['post_type'=>'nd_property','author'=>$uid,'post_status'=>['publish','pending'],'posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>false]);return (int)$q->found_posts;}
 static function account(){if(!is_user_logged_in())return '<div class="nd-ce"><div class="nd-ce-login"><h1>Gói và quyền lợi</h1><p>Đăng nhập để xem gói, hạn mức tin và đơn hàng của bạn.</p><a class="nd-ce-btn" href="'.esc_url(home_url('/dang-nhap/')).'">Đăng nhập</a></div></div>'; /* redesign-goi-day-tin: login card */
  $uid=get_current_user_id();/* fix-qa (B2): show the BEST active entitlement (commercial plan or broker membership), never just the commercial one. */
  $best=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::best_entitlement($uid):null;
  if(!$best&&!class_exists('NhaDep_AI_Commercial_Plans')){$old=(int)get_user_meta($uid,'_nd_agent_expires',true);if($old>time())$best=['limit'=>(int)get_user_meta($uid,'_nd_agent_limit',true),'expires'=>$old,'until'=>$old,'listing_days'=>(int)get_user_meta($uid,'_nd_agent_listing_days',true),'all'=>[]];}
  $active=(bool)$best;$end=$best?(int)$best['until']:0;$limit=$best?(int)$best['limit']:0;$used=self::usage($uid);$credits=class_exists('NhaDep_AI_Listing_Entitlements')?NhaDep_AI_Listing_Entitlements::remaining_refreshes($uid):0;$listing_days=$best?(int)$best['listing_days']:0;
  $orders=[];$legacy=get_posts(['post_type'=>'nd_membership_order','post_status'=>'private','author'=>$uid,'posts_per_page'=>100,'fields'=>'ids']);foreach($legacy as $id)$orders[]=['id'=>$id,'code'=>get_post_meta($id,'_nd_member_code',true)?:'NDAG-'.$id,'status'=>get_post_meta($id,'_nd_member_status',true),'price'=>(int)get_post_meta($id,'_nd_member_price',true),'label'=>get_post_meta($id,'_nd_member_plan',true),'time'=>get_post_time('U',true,$id)];
  if(class_exists('NhaDep_AI_Commercial_Plans'))foreach(NhaDep_AI_Commercial_Plans::my_orders($uid) as $id){$snapshot=NhaDep_AI_Commercial_Plans::meta($id,'snapshot');$orders[]=['id'=>$id,'code'=>'NDCP-'.$id,'status'=>NhaDep_AI_Commercial_Plans::meta($id,'status'),'price'=>(int)NhaDep_AI_Commercial_Plans::meta($id,'price'),'label'=>get_the_title((int)NhaDep_AI_Commercial_Plans::meta($id,'plan_id'))?:'Gói thương mại','time'=>get_post_time('U',true,$id)];}
  usort($orders,function($a,$b){return $b['time']<=>$a['time'];});
  $status_labels=['pending'=>'Chờ xác nhận thanh toán','approved'=>'Đã kích hoạt','rejected'=>'Từ chối'];ob_start();echo '<section class="nd-ce"><header class="nd-ce-head"><h1>Gói và quyền lợi</h1><p>Theo dõi trạng thái đăng ký, thời hạn và hạn mức tin ngay tại một nơi.</p></header>';if(class_exists('NDVN_Plan_Status'))echo NDVN_Plan_Status::box($uid,'account');if(class_exists('NDVN_Broker_Growth'))echo NDVN_Broker_Growth::referral_box();if(class_exists('NDVN_Broker_Assist'))echo NDVN_Broker_Assist::consent_card();
  /* fix-qa: result messages for the order redirects (?nd_membership=created|pending, ?nd_cp_result=requested|duplicate) */
  $flash=['lower'=>'Bạn đang dùng gói cao hơn nên không cần mua gói thấp hơn. Hãy gia hạn gói hiện tại hoặc nâng cấp.','created'=>'Đã tạo đơn gói môi giới. Vui lòng chuyển khoản theo hướng dẫn bên dưới để được kích hoạt.','pending'=>'Bạn đang có một đơn gói môi giới chờ đối soát. Vui lòng thanh toán đơn đó hoặc chờ xử lý trước khi tạo đơn mới.'];
  $m=isset($_GET['nd_membership'])&&is_scalar($_GET['nd_membership'])?sanitize_key(wp_unslash($_GET['nd_membership'])):'';if(isset($flash[$m]))echo '<p class="nd-alert" role="status">'.esc_html($flash[$m]).'</p>';
  $cpflash=['requested'=>'Đã tạo đơn gói. Vui lòng chuyển khoản theo hướng dẫn bên dưới; quyền lợi có hiệu lực sau khi đối soát.','duplicate'=>'Bạn đã có đơn tương tự đang chờ đối soát. Vui lòng thanh toán đơn đó.'];
  $m=isset($_GET['nd_cp_result'])&&is_scalar($_GET['nd_cp_result'])?sanitize_key(wp_unslash($_GET['nd_cp_result'])):'';if(isset($cpflash[$m]))echo '<p class="nd-alert" role="status">'.esc_html($cpflash[$m]).'</p>';
  $state=$active?'active':(array_filter($orders,function($r){return $r['status']==='pending';})?'pending':'none');if(!class_exists('NDVN_Plan_Status'))echo '<div class="nd-ce-dashboard"><article class="nd-ce-summary nd-ce-state-'.esc_attr($state).'"><span class="nd-ce-pill">'.esc_html(['active'=>'Đang hoạt động','pending'=>'Chờ thanh toán / đối soát','none'=>'Chưa có gói'][ $state ]).'</span><h2>Thành viên môi giới</h2><p>'.($active?'Có hiệu lực đến '.esc_html(wp_date('d/m/Y',$end)):($state==='pending'?'Đơn đã được ghi nhận. Quyền lợi sẽ được cấp sau khi xác nhận tiền thực nhận.':'Đăng ký gói để mở rộng quyền lợi.')).'</p><a class="nd-ce-btn" href="'.esc_url(home_url('/goi-thuong-mai/')).'">'.($active?'Gia hạn / nâng cấp':'Xem các gói').'</a></article><div class="nd-ce-stats"><article><small>Tin đang quản lý</small><strong>'.(int)$used.'</strong></article><article><small>Hạn mức đăng tin</small><strong>'.($active?($limit===0?'Không giới hạn':(int)$limit):'Theo gói miễn phí').'</strong></article><article><small>Tin còn có thể tạo</small><strong>'.($active&&$limit>0?max(0,$limit-$used):'—').'</strong></article><article><small>Ngày hết hạn</small><strong>'.($active?esc_html(wp_date('d/m/Y',$end)):'—').'</strong></article></div></div>';
  if($active){echo '<details class="nd-ce-clarify"><summary>Cách tính hạn mức và thời hạn tin</summary><p>'.((class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open())?'Mọi tài khoản được đăng tin không giới hạn và tin không hết hạn. Gói trả phí giúp tin được ưu tiên hiển thị, thêm lượt làm mới và đẩy tin. ':'').'Gói thành viên hết hạn không tự xóa tin cũ. '.((class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open())?'':($listing_days>0?'Tin được giữ hiển thị suốt thời gian gói còn hạn (tối thiểu '.(int)$listing_days.' ngày kể từ khi được duyệt); gia hạn gói thì tin tự gia hạn theo.':'Thời hạn mỗi tin tuân theo chính sách trước đây của tài khoản.')).' Số tin được tính gồm tin công khai và tin chờ duyệt; bản nháp/tạm ẩn không chiếm hạn mức. Bạn còn '.(int)$credits.' lượt làm mới thêm. VIP và đẩy tin là dịch vụ mua riêng.</p>';
   /* fix-qa (B2): when several entitlements overlap, say which limit applies until when */
   if(!empty($best['all'])&&count($best['all'])>1){echo '<ul>';foreach($best['all'] as $e)echo '<li>'.esc_html(($e['source']==='agent'?'Gói môi giới':'Gói đăng tin thương mại').': '.((int)$e['limit']===0?'không giới hạn tin':(int)$e['limit'].' tin').' · đến '.wp_date('d/m/Y',(int)$e['expires'])).'</li>';echo '</ul><p>Hệ thống luôn áp dụng hạn mức cao nhất còn hiệu lực.</p>';}
   echo '</details>'; } /* redesign-goi-day-tin: collapsed by default */
  echo '<h2 class="nd-ce-section-title">Đơn hàng gần đây</h2>';if(!$orders)echo '<div class="nd-ce-empty">Bạn chưa có đơn hàng nào.</div>';
  /* redesign-goi-day-tin: compact order cards; legacy plan code shown as its plan label; payment box inside the pending card */
  $agent_plans=class_exists('NhaDep_AI_Monetization')?NhaDep_AI_Monetization::plans():[];
  $bank=get_option(self::BANK_OPTION,[]);echo '<div class="nd-ce-orders">';foreach(array_slice($orders,0,30) as $r){$label=isset($agent_plans[$r['label']]['label'])?$agent_plans[$r['label']]['label']:$r['label'];echo '<article class="nd-ce-order is-'.esc_attr($r['status']?:'unknown').'"><div class="nd-ce-order-row"><div class="nd-ce-order-main"><strong>'.esc_html($r['code']).'</strong><p>'.esc_html($label).'</p>'.($r['time']?'<small>'.esc_html(wp_date('d/m/Y',$r['time'])).'</small>':'').'</div><div class="nd-ce-order-side"><span class="nd-ce-amount">'.esc_html(self::money($r['price'])).'</span><span class="nd-ce-status nd-ce-'.esc_attr($r['status']).'">'.esc_html($status_labels[$r['status']]??'Đang xử lý').'</span></div></div>';
   if($r['status']==='pending')echo self::instructions($r,$bank);
   echo '</article>';
  }
  echo '</div><div class="nd-ce-actions nd-ce-links"><a href="'.esc_url(home_url('/dang-tin/')).'">Đăng tin mới</a><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Quản lý tin</a><a href="'.esc_url(home_url('/goi-thuong-mai/')).'">Mua / gia hạn gói</a><a href="'.esc_url(home_url('/don-vip-cua-toi/')).'">Đơn VIP</a><a href="'.esc_url(home_url('/don-quang-ba-cua-toi/')).'">Đơn đẩy tin</a></div></section>';return ob_get_clean();
 }
 /** Mã BIN Napas theo tên ngân hàng (khi admin chưa nhập BIN) để hiện mã VietQR. */
 static function bin_from_name($name){
  $n=strtolower(preg_replace('/[^a-z]/i','',remove_accents((string)$name)));
  $map=['vietcombank'=>'970436','vcb'=>'970436','ngoaithuong'=>'970436','vietinbank'=>'970415','congthuong'=>'970415','bidv'=>'970418','dautuvaphattrien'=>'970418','agribank'=>'970405','nongnghiep'=>'970405','techcombank'=>'970407','tcb'=>'970407','mbbank'=>'970422','mb'=>'970422','quandoi'=>'970422','acb'=>'970416','achau'=>'970416','vpbank'=>'970432','tpbank'=>'970423','tienphong'=>'970423','sacombank'=>'970403','vib'=>'970441','quocte'=>'970441','shb'=>'970443','hdbank'=>'970437','ocb'=>'970448','phuongdong'=>'970448','msb'=>'970426','hanghai'=>'970426','seabank'=>'970440','eximbank'=>'970431','lpbank'=>'970449','lienviet'=>'970449','namabank'=>'970428','nama'=>'970428','bacabank'=>'970409','baca'=>'970409','scb'=>'970429','abbank'=>'970425','vietabank'=>'970427','pvcombank'=>'970412','kienlongbank'=>'970452','ncb'=>'970419','oceanbank'=>'970414','baovietbank'=>'970438','vikki'=>'970406','dongabank'=>'970406','cake'=>'546034','timo'=>'963388'];
  if(isset($map[$n]))return $map[$n];
  foreach($map as $k=>$v)if(strlen($k)>=4&&strpos($n,$k)!==false)return $v;
  $m=str_replace(['nganhang','thuongmaicophan','tmcp'],'',$n);if(isset($map[$m]))return $map[$m];
  $m2=preg_replace('/bank$/','',$m);if(isset($map[$m2]))return $map[$m2];
  return '';
 }
 static function instructions($r,$bank){$bankname=trim((string)($bank['bank_name']??''));$account=trim((string)($bank['account']??''));$owner=trim((string)($bank['owner']??''));$bin=trim((string)($bank['bin']??''));if($bin===''&&$bankname!=='')$bin=self::bin_from_name($bankname);if(!$bankname||!$account||!$owner)return '<div class="nd-ce-payment"><strong>Đơn đang chờ đối soát</strong><p>Vui lòng liên hệ bộ phận hỗ trợ để nhận thông tin thanh toán chính thức. Chưa chuyển tiền nếu chưa được cung cấp thông tin xác thực.</p></div>';
  $reference=preg_replace('/[^A-Z0-9-]/','',strtoupper($r['code']));
  /* redesign-goi-day-tin: same fields and QR URL, laid out as a definition list with copy buttons */
  $copy=function($value){return '<button type="button" class="nd-ce-copy" data-copy="'.esc_attr($value).'" onclick="var b=this;if(navigator.clipboard){navigator.clipboard.writeText(b.getAttribute(\'data-copy\')).then(function(){b.textContent=\'Đã chép\';setTimeout(function(){b.textContent=\'Sao chép\'},1600)})}">Sao chép</button>';};
  $row=function($label,$value,$copy_value=null,$cls='')use($copy){return '<div class="nd-ce-pay-row'.($cls?' '.$cls:'').'"><dt>'.esc_html($label).'</dt><dd><strong>'.esc_html($value).'</strong>'.($copy_value!==null?$copy($copy_value):'').'</dd></div>';};
  $html='<div class="nd-ce-payment"><div class="nd-ce-pay-head"><h3>Chuyển khoản cho đơn '.esc_html($reference).'</h3><span class="nd-ce-pay-total">'.esc_html(self::money($r['price'])).'</span></div><div class="nd-ce-pay-body">';
  if(preg_match('/^\d{6}$/',$bin)&&preg_match('/^[0-9]{5,25}$/',$account)){$url='https://img.vietqr.io/image/'.rawurlencode($bin).'-'.rawurlencode($account).'-compact2.png?amount='.(int)$r['price'].'&addInfo='.rawurlencode($reference).'&accountName='.rawurlencode($owner);$html.='<figure class="nd-ce-pay-qr"><img class="nd-ce-qr" loading="lazy" referrerpolicy="no-referrer" alt="Mã QR hướng dẫn chuyển khoản" src="'.esc_url($url).'"><figcaption>Quét bằng ứng dụng ngân hàng</figcaption></figure>';}
  $html.='<dl class="nd-ce-pay-list">'.$row('Số tiền',self::money($r['price']),(string)(int)$r['price'],'is-amount').$row('Ngân hàng',$bankname).$row('Số tài khoản',$account,$account).$row('Chủ tài khoản',$owner).$row('Nội dung chuyển khoản',$reference,$reference,'is-ref').'</dl></div>';
  return $html.'<p class="nd-ce-muted">Vui lòng đối chiếu người thụ hưởng và số tiền trên ứng dụng ngân hàng trước khi xác nhận chuyển. Mã QR không xác nhận giao dịch thành công; chỉ nhân viên có quyền mới duyệt sau đối soát.</p></div>';
 }
 static function bank_settings(){if(!current_user_can('manage_options'))return;$bank=get_option(self::BANK_OPTION,[]);echo '<div class="nd-ops-panel"><h3>Thông tin nhận thanh toán chuyển khoản</h3><p>Chỉ quản trị viên được sửa. Chỉ hiển thị hướng dẫn chuyển khoản khi đã lưu đủ ngân hàng, số tài khoản và tên người nhận. VietQR là mã hướng dẫn, không phải đối soát tự động.</p><form class="nd-ops-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('nd_commerce_bank_save','nd_ce_nonce',true,false).'<input type="hidden" name="action" value="nd_commerce_bank_save">';foreach(['bank_name'=>'Tên ngân hàng','bin'=>'Mã BIN ngân hàng (6 chữ số, tùy chọn)','account'=>'Số tài khoản','owner'=>'Tên người thụ hưởng'] as $key=>$label)echo '<label>'.esc_html($label).'<input name="nd_ce_'.esc_attr($key).'" value="'.esc_attr($bank[$key]??'').'" autocomplete="off"></label>';echo '<button type="submit">Lưu tài khoản nhận tiền</button></form></div>';
 }
 static function save_bank(){if(!current_user_can('manage_options'))wp_die('Không đủ quyền.',403);check_admin_referer('nd_commerce_bank_save','nd_ce_nonce');$bank=[];foreach(['bank_name','bin','account','owner'] as $key)$bank[$key]=sanitize_text_field(wp_unslash($_POST['nd_ce_'.$key]??''));if($bank['bin']!==''&&!preg_match('/^\d{6}$/',$bank['bin']))wp_die('Mã ngân hàng BIN phải gồm 6 chữ số.',400);if($bank['account']!==''&&!preg_match('/^[0-9]{5,25}$/',$bank['account']))wp_die('Số tài khoản không hợp lệ.',400);update_option(self::BANK_OPTION,$bank,false);wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=commerce&nd_result=bank_saved'));exit;}
}
NhaDep_AI_Commerce_Experience::boot();
