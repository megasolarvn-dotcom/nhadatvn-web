<?php
/** Agent workspace. All lead operations are restricted to the property author or an administrator. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_CRM {
    const STATUSES = ['new'=>'Mới','contacted'=>'Đã liên hệ','appointment'=>'Đã hẹn xem','closed'=>'Đã giao dịch','lost'=>'Không phù hợp'];
    public static function boot(){
        add_shortcode('nd_agent_dashboard',[__CLASS__,'dashboard']);
        add_action('wp_enqueue_scripts',[__CLASS__,'assets'],110);
        add_action('admin_post_nd_lead_update',[__CLASS__,'update_lead']);
    }
    public static function assets(){if(!is_page('quan-ly-moi-gioi'))return;$f=dirname(__DIR__).'/assets/ndvn-dashboard-app.css';if(is_readable($f))wp_enqueue_style('ndvn-dashboard-app',plugins_url('assets/ndvn-dashboard-app.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],(string)filemtime($f));wp_enqueue_style('dashicons');}
    private static function owns_property($property_id){
        return get_post_type($property_id)==='nd_property' && (current_user_can('manage_options') || (int)get_post_field('post_author',$property_id)===get_current_user_id());
    }
    private static function my_properties(){
        return get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'author'=>get_current_user_id(),'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true]);
    }
    public static function dashboard(){
        if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(ndvn_account_login_url(home_url('/quan-ly-moi-gioi/'))).'">đăng nhập</a> để xem bảng quản lý môi giới.</p>';
        $profile=(string)get_user_meta(get_current_user_id(),'nd_profile_type',true);
        $workspace_title=($profile==='agent')?'Tổng quan môi giới':'Tổng quan tài khoản';
        $workspace_sub=($profile==='agent')?'Không gian làm việc môi giới':'Không gian quản lý tin và khách quan tâm';
        $ids=self::my_properties(); $ids=array_map('absint',$ids);
        $total=count($ids); $published=0;$pending=0;
        foreach($ids as $id){if(get_post_status($id)==='publish')$published++;if(get_post_status($id)==='pending')$pending++;}
        $page=max(1,isset($_GET['nd_lead_page'])?absint($_GET['nd_lead_page']):1);
        $q=null;$leads=[];$lead_count=0;
        if($ids){
            $q=new WP_Query(['post_type'=>'nd_lead','post_status'=>'private','posts_per_page'=>15,'paged'=>$page,'orderby'=>'date','order'=>'DESC','meta_query'=>['relation'=>'AND',['key'=>'_nd_property','value'=>$ids,'compare'=>'IN','type'=>'NUMERIC'],['key'=>'_nd_owner_share_consent','value'=>'1','compare'=>'=']]]);
            $leads=$q->posts;$lead_count=(int)$q->found_posts;
        }
        ob_start();
        echo '<div class="nd-dashboard ndvn-agent-app"><aside class="ndvn-agent-side"><div class="ndvn-side-logo">NHADATVN<span>.VN</span><small>'.esc_html($workspace_sub).'</small></div><nav aria-label="Menu môi giới">';
        foreach([['Tổng quan','/quan-ly-moi-gioi/','dashboard'],['Tin của tôi','/tin-cua-toi/','admin-post'],['Tạo tin mới','/dang-tin/','plus-alt'],['Khách mua / thuê','/khach-mua-cua-toi/','groups'],['Nhu cầu khách đang tìm kiếm','/khach-dang-tim/','search'],['Khách hàng & CRM','/quan-ly-moi-gioi/#ndvn-crm','groups'],['Tin đã lưu','/tin-yeu-thich/','heart'],['Lượt đẩy tin','/luot-day-cua-toi/','megaphone'],['Quyền lợi','/quyen-loi-cua-toi/','awards'],['Hồ sơ & cài đặt','/quan-ly-moi-gioi/#ndvn-profile-settings','admin-users']] as $item){echo '<a href="'.esc_url(home_url($item[1])).'" '.($item[1]==='/quan-ly-moi-gioi/'?'aria-current="page"':'').'><span class="dashicons dashicons-'.esc_attr($item[2]).'"></span>'.esc_html($item[0]).'</a>';}
        echo '</nav></aside><div class="ndvn-agent-main"><div class="ndvn-app-topbar"><div class="ndvn-welcome"><strong>Xin chào, '.esc_html(wp_get_current_user()->display_name).'!</strong><small>'.esc_html($workspace_sub).'</small></div><form class="ndvn-dashboard-search" role="search" method="get" action="'.esc_url(home_url('/')).'"><span class="dashicons dashicons-search"></span><input type="search" name="s" placeholder="Tìm bất động sản..." aria-label="Tìm bất động sản"><input type="hidden" name="post_type" value="nd_property"></form><div class="ndvn-app-top-actions"><a class="ndvn-top-action" href="'.esc_url(home_url('/thong-bao/')).'" aria-label="Thông báo"><span class="dashicons dashicons-bell"></span></a><a class="ndvn-top-action ndvn-user-chip" href="'.esc_url(home_url('/quan-ly-moi-gioi/#ndvn-profile-settings')).'"><span class="dashicons dashicons-admin-users"></span> Tài khoản</a></div></div><div class="nd-dashboard-heading"><div><h2>'.esc_html($workspace_title).'</h2></div><a class="nd-btn" href="'.esc_url(home_url('/dang-tin/')).'">+ Tạo tin mới</a></div>';
        if(isset($_GET['nd_crm_notice'])){
          $notice=sanitize_key(wp_unslash($_GET['nd_crm_notice']));
          if($notice==='saved') echo '<div class="nd-alert" role="status">Đã cập nhật trạng thái khách hàng.</div>';
          if($notice==='invalid') echo '<div class="nd-alert" role="alert">Dữ liệu chưa hợp lệ, vui lòng kiểm tra lại.</div>';
        }
        echo '<div class="ndvn-agent-shortcuts"><a href="'.esc_url(home_url('/khach-dang-tim/')).'"><span class="dashicons dashicons-search"></span> Nhu cầu khách đang tìm kiếm</a><a href="'.esc_url(home_url('/dang-tin/')).'"><span class="dashicons dashicons-plus-alt"></span> Tạo tin</a><a href="'.esc_url(home_url('/luot-day-cua-toi/')).'"><span class="dashicons dashicons-megaphone"></span> Đẩy tin</a><a href="'.esc_url(home_url('/khach-mua-cua-toi/')).'"><span class="dashicons dashicons-groups"></span> Ghép nhu cầu</a><a href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'"><span class="dashicons dashicons-awards"></span> Gói của tôi</a></div>';
        echo '<div class="nd-kpi"><article><span class="dashicons dashicons-admin-home"></span><small>Tổng tin của tôi</small><strong>'.esc_html($total).'</strong></article><article><span class="dashicons dashicons-yes-alt"></span><small>Đang hiển thị</small><strong>'.esc_html($published).'</strong></article><article><span class="dashicons dashicons-clock"></span><small>Chờ duyệt</small><strong>'.esc_html($pending).'</strong></article><article><span class="dashicons dashicons-groups"></span><small>Khách quan tâm</small><strong>'.esc_html($lead_count).'</strong></article></div>';
        // Khach hang hien thi ngay tren tong quan; chi hien lead da dong y chia se va thuoc tin cua tai khoan.
        echo '<section id="ndvn-customers" class="nd-panel ndvn-customers-preview"><div class="nd-panel-head"><h3><span class="dashicons dashicons-groups" aria-hidden="true"></span> Khách hàng & CRM</h3><a href="#ndvn-crm">Quản lý khách hàng</a></div>';
        if (!$leads) {
            echo '<div class="ndvn-customers-empty"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span><div><strong>Chưa có khách quan tâm</strong><small>Khi có yêu cầu tư vấn hợp lệ, khách hàng sẽ xuất hiện tại đây.</small></div></div>';
        } else {
            echo '<div class="ndvn-customers-grid">';
            $preview_count = 0;
            foreach ($leads as $lead) {
                $property_id = (int) get_post_meta($lead->ID,'_nd_property',true);
                if (!in_array($property_id,$ids,true) || !self::owns_property($property_id) || get_post_meta($lead->ID,'_nd_owner_share_consent',true)!=='1') continue;
                $status = (string) get_post_meta($lead->ID,'_nd_lead_status',true);
                $label = self::STATUSES[$status] ?? self::STATUSES['new'];
                echo '<a class="ndvn-customer-mini" href="#ndvn-crm"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span><span class="ndvn-customer-mini-copy"><strong>'.esc_html(get_post_meta($lead->ID,'_nd_name',true)).'</strong><small>'.esc_html(get_the_title($property_id)).'</small></span><span class="ndvn-customer-status">'.esc_html($label).'</span></a>';
                if (++$preview_count>=3) break;
            }
            echo '</div>';
        }
        echo '</section>';
        echo '<section class="nd-panel"><div class="nd-panel-head"><h3>Giỏ hàng bất động sản</h3><a href="'.esc_url(home_url('/tin-cua-toi/')).'">Quản lý tin đăng</a></div><div class="nd-scroll"><table class="nd-table"><thead><tr><th>Bất động sản</th><th>Trạng thái</th><th>Giá</th><th>Thao tác</th></tr></thead><tbody>';
        if(!$ids)echo '<tr><td colspan="4">Chưa có bất động sản nào. Hãy đăng tin đầu tiên.</td></tr>';
        foreach(array_slice($ids,0,10) as $id){$st=get_post_status($id);$labels=['publish'=>'Đang hiển thị','pending'=>'Chờ duyệt','draft'=>get_post_meta($id,'_nd_paused',true)==='1'?'Tạm ẩn':'Bản nháp'];$st_label=class_exists('NhaDep_AI_Listing_Actions')?NhaDep_AI_Listing_Actions::status($id):($labels[$st]??$st);/* fix-qa: same status label as Tin của tôi (Đã bán/Đã cho thuê…) */echo '<tr><td><strong>'.esc_html(get_the_title($id)).'</strong></td><td><span class="nd-status">'.esc_html($st_label).'</span></td><td>'.esc_html(function_exists('nd_price')?nd_price($id):number_format_i18n((float)get_post_meta($id,'_nd_price',true)).' đ').'</td><td><a href="'.esc_url(add_query_arg('nd_edit',$id,home_url('/sua-tin/'))).'">Chỉnh sửa</a></td></tr>';}
        echo '</tbody></table></div></section>';
        $pipeline=['new'=>0,'contacted'=>0,'appointment'=>0,'closed'=>0,'lost'=>0];$appointments=[];
        /* fix-qa: đếm trên toàn bộ khách (không chỉ trang đầu); khách chưa có trạng thái = Mới */
        $all_ids=$ids?get_posts(['post_type'=>'nd_lead','post_status'=>'private','posts_per_page'=>2000,'fields'=>'ids','no_found_rows'=>true,'meta_query'=>['relation'=>'AND',['key'=>'_nd_property','value'=>$ids,'compare'=>'IN','type'=>'NUMERIC'],['key'=>'_nd_owner_share_consent','value'=>'1','compare'=>'=']]]):[];
        foreach($all_ids as $aid){$st=(string)get_post_meta($aid,'_nd_lead_status',true);$st=$st===''?'new':$st;if(isset($pipeline[$st]))$pipeline[$st]++;}
        foreach($leads as $lead){$lid=(int)$lead->ID;$at=(string)get_post_meta($lid,'_nd_appointment_at',true);if($at!=='')$appointments[]=[$at,$lid];}
        usort($appointments,static function($a,$b){return strcmp($a[0],$b[0]);});
        echo '<div class="ndvn-agent-lower"><section class="nd-panel ndvn-pipeline"><div class="nd-panel-head"><h3>Tiến trình chăm sóc khách</h3><a href="'.esc_url(home_url('/khach-mua-cua-toi/')).'">Xem khách hàng</a></div><div class="ndvn-pipeline-stages">';
        foreach([['new','Mới','groups'],['contacted','Đang tư vấn','format-chat'],['appointment','Đặt lịch','calendar-alt'],['closed','Đã giao dịch','yes-alt'],['lost','Không phù hợp','dismiss']] as $stage){echo '<div><span class="dashicons dashicons-'.esc_attr($stage[2]).'"></span><small>'.esc_html($stage[1]).'</small><strong>'.(int)$pipeline[$stage[0]].'</strong></div>';}
        echo '</div><p class="ndvn-footnote">Dữ liệu từ các yêu cầu tư vấn đã cho phép chia sẻ, thuộc giỏ hàng của bạn.</p></section><section class="nd-panel ndvn-appointments"><div class="nd-panel-head"><h3>Lịch hẹn đã ghi nhận</h3><a href="#ndvn-crm">Quản lý lịch</a></div>';
        if(!$appointments)echo '<div class="ndvn-empty"><span class="dashicons dashicons-calendar-alt"></span><strong>Chưa có lịch hẹn</strong><small>Thêm ngày hẹn trong phần khách hàng.</small></div>';
        foreach(array_slice($appointments,0,4) as $item){$lid=$item[1];echo '<div class="ndvn-appointment-row"><span class="dashicons dashicons-calendar-alt"></span><div><strong>'.esc_html(get_post_meta($lid,'_nd_name',true)).'</strong><small>'.esc_html(str_replace('T',' ', $item[0])).'</small></div></div>';}
        echo '</section></div>';
        echo '<section id="ndvn-crm" class="nd-panel"><div class="nd-panel-head"><h3>Khách hàng quan tâm</h3><span>'.esc_html($lead_count).' yêu cầu</span></div><p class="nd-privacy-note">Dữ liệu cá nhân chỉ dùng để tư vấn theo yêu cầu khách đã gửi. Không tải lên, bán hoặc chia sẻ ra ngoài khi chưa có cơ sở phù hợp.</p>';
        if(!$leads)echo '<p>Chưa có yêu cầu tư vấn nào.</p>';
        foreach($leads as $lead){
            $property_id=(int)get_post_meta($lead->ID,'_nd_property',true);
            if(!in_array($property_id,$ids,true) || !self::owns_property($property_id) || get_post_meta($lead->ID,'_nd_owner_share_consent',true)!=='1')continue;
            $status=get_post_meta($lead->ID,'_nd_lead_status',true);if(!isset(self::STATUSES[$status]))$status='new';
            $appointment=(string)get_post_meta($lead->ID,'_nd_appointment_at',true);
            $note=(string)get_post_meta($lead->ID,'_nd_agent_note',true);
            echo '<article class="nd-lead"><div class="nd-lead-meta"><strong>'.esc_html(get_post_meta($lead->ID,'_nd_name',true)).'</strong> <a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',(string)get_post_meta($lead->ID,'_nd_phone',true))).'">'.esc_html(get_post_meta($lead->ID,'_nd_phone',true)).'</a><small>'.esc_html(get_the_date('d/m/Y H:i',$lead)).'</small></div>';
            echo '<p><b>Quan tâm:</b> '.esc_html(get_the_title($property_id)).'</p>';
            $message=(string)get_post_meta($lead->ID,'_nd_message',true);if($message!=='')echo '<p>'.esc_html($message).'</p>';
            echo '<form class="nd-crm-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="nd_lead_update"><input type="hidden" name="nd_lead_id" value="'.esc_attr($lead->ID).'">';
            wp_nonce_field('nd_lead_update_'.$lead->ID,'nd_crm_nonce');
            echo '<label>Trạng thái<select name="nd_status">';foreach(self::STATUSES as $key=>$label)echo '<option value="'.esc_attr($key).'" '.selected($key,$status,false).'>'.esc_html($label).'</option>';echo '</select></label>';
            echo '<label>Lịch hẹn xem nhà<input type="datetime-local" name="nd_appointment" value="'.esc_attr($appointment).'"></label>';
            echo '<label class="nd-note-field">Ghi chú nội bộ<textarea name="nd_note" maxlength="1000" rows="2">'.esc_textarea($note).'</textarea></label><button type="submit">Lưu cập nhật</button></form></article>';
        }
        if($q && $q->max_num_pages>1){echo '<nav class="nd-pagination" aria-label="Trang khách hàng">';for($i=1;$i<=min((int)$q->max_num_pages,100);$i++)echo '<a class="page-numbers" href="'.esc_url(add_query_arg('nd_lead_page',$i,remove_query_arg(['nd_crm_notice','nd_lead_page']))).'">'.esc_html($i).'</a> ';echo '</nav>';}
        echo '</section>';
        // Single canonical workspace: account/profile information lives inside this dashboard.
        $user=wp_get_current_user();
        $role=get_user_meta(get_current_user_id(),'nd_profile_type',true) ?: 'buyer';
        $role_names=['buyer'=>'Khách tìm mua / thuê','owner'=>'Chủ nhà / chủ đất','agent'=>'Môi giới','developer'=>'Đại diện dự án'];
        echo '<section id="ndvn-profile-settings" class="nd-panel ndvn-unified-profile" aria-labelledby="ndvn-profile-title">';
        echo '<div class="nd-panel-head"><h3 id="ndvn-profile-title"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span> Hồ sơ &amp; cài đặt</h3></div>';
        if(isset($_GET['nd_welcome']) && $_GET['nd_welcome']==='1')echo '<div class="nd-alert" role="status">Tạo tài khoản thành công. Bạn có thể đăng nhập bằng tên đăng nhập hoặc email.</div>';
        echo '<div class="ndvn-profile-identity">'.get_avatar($user->ID,60,'','',['class'=>'ndvn-profile-avatar']).'<div><strong>'.esc_html($user->display_name).'</strong><span> Tên đăng nhập: '.esc_html($user->user_login).'</span><span>Email: '.esc_html($user->user_email).'</span><span>Mục đích: '.esc_html($role_names[$role]??'Tài khoản').'</span></div></div>';
        if(shortcode_exists('nd_profile_settings'))echo do_shortcode('[nd_profile_settings]');
        echo '<div class="ndvn-profile-links"><a href="'.esc_url(wp_lostpassword_url()).'">Đổi / đặt lại mật khẩu</a><a href="'.esc_url(home_url('/thong-bao/')).'">Thông báo</a><a href="'.esc_url(wp_logout_url(home_url('/'))).'">Đăng xuất</a></div>';
        echo '</section></div></div>';
        return ob_get_clean();
    }
    public static function update_lead(){
        if(!is_user_logged_in())wp_die('Bạn cần đăng nhập.',403);
        $lead_id=isset($_POST['nd_lead_id'])?absint($_POST['nd_lead_id']):0;
        $nonce=isset($_POST['nd_crm_nonce']) && is_string($_POST['nd_crm_nonce'])?sanitize_text_field(wp_unslash($_POST['nd_crm_nonce'])):'';
        if(!$lead_id||get_post_type($lead_id)!=='nd_lead'||get_post_status($lead_id)!=='private'||!wp_verify_nonce($nonce,'nd_lead_update_'.$lead_id))wp_die('Yêu cầu không hợp lệ.',403);
        $property_id=(int)get_post_meta($lead_id,'_nd_property',true);
        if(!self::owns_property($property_id) || get_post_meta($lead_id,'_nd_owner_share_consent',true)!=='1')wp_die('Bạn không có quyền chỉnh sửa khách hàng này.',403);
        $status=isset($_POST['nd_status'])&&is_string($_POST['nd_status'])?sanitize_key(wp_unslash($_POST['nd_status'])):'';
        if(!array_key_exists($status,self::STATUSES))self::redirect('invalid');
        $appointment=isset($_POST['nd_appointment'])&&is_string($_POST['nd_appointment'])?sanitize_text_field(wp_unslash($_POST['nd_appointment'])):'';
        if($appointment!=='' && (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',$appointment) || !self::valid_date($appointment)))self::redirect('invalid');
        $note=isset($_POST['nd_note'])&&is_string($_POST['nd_note'])?sanitize_textarea_field(wp_unslash($_POST['nd_note'])):'';
        $old_status=get_post_meta($lead_id,'_nd_lead_status',true);$old_appointment=get_post_meta($lead_id,'_nd_appointment_at',true);
        update_post_meta($lead_id,'_nd_lead_status',$status);
        update_post_meta($lead_id,'_nd_appointment_at',$appointment);
        update_post_meta($lead_id,'_nd_agent_note',mb_substr($note,0,1000));
        if($old_status!==$status || $old_appointment!==$appointment)do_action('nd_crm_lead_changed',$lead_id,$property_id,$status,$appointment);
        self::redirect('saved');
    }
    private static function valid_date($str){$dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$str);return $dt && $dt->format('Y-m-d\TH:i')===$str;}
    private static function redirect($kind){$url=wp_get_referer();$fallback=home_url('/quan-ly-moi-gioi/');$url=$url?:$fallback;wp_safe_redirect(add_query_arg('nd_crm_notice',$kind,$url));exit;}
}
NhaDep_AI_CRM::boot();
