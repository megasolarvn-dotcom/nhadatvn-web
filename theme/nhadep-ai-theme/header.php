<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$nd_logged_in = is_user_logged_in();
$nd_current_user = $nd_logged_in ? wp_get_current_user() : null;
$nd_profile_type = $nd_logged_in ? (string)get_user_meta($nd_current_user->ID,'nd_profile_type',true) : '';
$nd_is_agent = ($nd_profile_type === 'agent');
$nd_is_operator = $nd_logged_in && class_exists('NhaDep_AI_Operations') && NhaDep_AI_Operations::any();
$nd_account_url = $nd_logged_in && ($nd_is_agent || current_user_can('manage_options')) ? home_url('/quan-ly-moi-gioi/') : home_url('/tai-khoan/');
$nd_properties_url = get_post_type_archive_link('nd_property') ?: home_url('/nha-dat/');
$nd_login_url = home_url('/dang-nhap/');
$nd_notifications_url = home_url('/thong-bao/');
$nd_listing_url = home_url('/dang-tin/');
?>
<header class="nd-header" id="nd-site-header">
 <div class="nd-container nd-header-inner">
  <a class="nd-logo ndvn-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="NHADATVN.VN - Trang chủ"><img src="<?php echo esc_url(get_template_directory_uri().'/nhadatvn-logo.png'); ?>" alt="NHADATVN.VN" width="370" height="72" decoding="async" fetchpriority="high"></a>
  <nav class="nd-nav" id="nd-primary-nav" aria-label="Điều hướng chính">
   <?php if (has_nav_menu('primary')) { wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'nd-nav-list']); } else { ?>
    <?php $ndvn_cur=function($u){$p=trim((string)wp_parse_url($u,PHP_URL_PATH),'/');$c=trim((string)wp_parse_url((string)($_SERVER['REQUEST_URI']??''),PHP_URL_PATH),'/');$on=$p===''?$c==='':($c===$p||strpos($c.'/',$p.'/')===0);return $on?' aria-current="page"':'';}; ?>
    <a href="<?php echo esc_url(home_url('/')); ?>"<?php echo $ndvn_cur(home_url('/')); ?>>Trang chủ</a>
    <a href="<?php echo esc_url($nd_properties_url); ?>"<?php echo $ndvn_cur($nd_properties_url); ?>>Mua bán & cho thuê</a>
    <a href="<?php echo esc_url(home_url('/gan-toi/')); ?>"<?php echo $ndvn_cur(home_url('/gan-toi/')); ?>>Gần tôi</a>
    <?php if(ndvn_map_on()): ?><a href="<?php echo esc_url(home_url('/ban-do-nha-dat/')); ?>"<?php echo $ndvn_cur(home_url('/ban-do-nha-dat/')); ?>>Bản đồ</a><?php endif; ?>
    <a href="<?php echo esc_url(home_url('/dang-nhu-cau/')); ?>"<?php echo $ndvn_cur(home_url('/dang-nhu-cau/')); ?>>Cần mua / thuê</a>
    <a href="<?php echo esc_url(home_url('/du-an/')); ?>"<?php echo $ndvn_cur(home_url('/du-an/')); ?>>Dự án</a>
    <a href="<?php echo esc_url(home_url('/moi-gioi/')); ?>"<?php echo $ndvn_cur(home_url('/moi-gioi/')); ?>>Môi giới</a>
    <a href="<?php echo esc_url(home_url('/thi-truong-bat-dong-san/')); ?>"<?php echo $ndvn_cur(home_url('/thi-truong-bat-dong-san/')); ?>>Giá thị trường</a>
    <a href="<?php echo esc_url(home_url('/bang-gia-dat/')); ?>"<?php echo $ndvn_cur(home_url('/bang-gia-dat/')); ?>>Bảng giá đất</a>
    <a href="<?php echo esc_url(home_url('/tin-tuc/')); ?>"<?php echo $ndvn_cur(home_url('/tin-tuc/')); ?>>Tin tức</a>
   <?php } ?>
  </nav>
  <div class="nd-header-actions">
   <?php if($nd_logged_in): ?>
     <a class="nd-header-post nd-btn" href="<?php echo esc_url($nd_listing_url); ?>"><span aria-hidden="true">＋</span><span>Đăng tin</span></a>
     <a class="nd-header-icon nd-notice-nav" href="<?php echo esc_url($nd_notifications_url); ?>" aria-label="Xem thông báo" title="Thông báo">
       <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
       <?php if(shortcode_exists('nd_notification_count')) echo do_shortcode('[nd_notification_count]'); ?>
     </a>
     <div class="nd-account-menu" data-nd-account-menu>
      <button type="button" class="nd-avatar-button" aria-expanded="false" aria-haspopup="true" aria-controls="nd-account-panel" data-nd-account-toggle>
       <?php echo get_avatar($nd_current_user->ID, 34, '', '', ['class'=>'nd-avatar']); ?>
       <span class="nd-account-label"><?php echo esc_html($nd_current_user->display_name); ?></span>
       <svg width="20" height="20" class="nd-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
       <span class="screen-reader-text">Mở menu tài khoản</span>
      </button>
      <div class="nd-account-panel" id="nd-account-panel" hidden>
       <div class="nd-account-intro"><strong><?php echo esc_html($nd_current_user->display_name); ?></strong><small><?php echo esc_html($nd_current_user->user_email); ?></small></div>
       <?php if($nd_is_operator): ?>
        <a href="<?php echo esc_url(home_url('/dieu-hanh/')); ?>">Trung tâm điều hành</a>
       <?php endif; ?>
       <a href="<?php echo esc_url($nd_account_url); ?>"><?php echo $nd_is_agent ? 'Tổng quan môi giới' : 'Tài khoản của tôi'; ?></a>
       <?php if($nd_is_agent || current_user_can('manage_options')): ?>
        <a href="<?php echo esc_url(home_url('/tin-cua-toi/')); ?>">Quản lý tin đăng</a>
        <a href="<?php echo esc_url(home_url('/nhom-moi-gioi/')); ?>">Nhóm môi giới</a>
        <a href="<?php echo esc_url(home_url('/khach-dang-tim/')); ?>">Nhu cầu khách đang tìm kiếm</a>
        <a href="<?php echo esc_url(home_url('/khach-dang-tim/#ndvn-lead-wallet')); ?>">Ví kết nối</a>
        <a href="<?php echo esc_url(home_url('/quyen-loi-cua-toi/')); ?>">Quyền lợi đăng tin</a>
        <a href="<?php echo esc_url(home_url('/quan-ly-moi-gioi/#ndvn-profile-settings')); ?>">Hồ sơ &amp; cài đặt</a>
       <?php elseif($nd_profile_type==='owner'): ?>
        <a href="<?php echo esc_url(home_url('/tin-cua-toi/')); ?>">Tin đăng của tôi</a>
        <a href="<?php echo esc_url(home_url('/quyen-loi-cua-toi/')); ?>">Quyền lợi đăng tin</a>
       <?php elseif($nd_profile_type==='developer'): ?>
        <a href="<?php echo esc_url(home_url('/du-an-cua-toi/')); ?>">Dự án của tôi</a>
       <?php else: ?>
        <a href="<?php echo esc_url(home_url('/nhu-cau-cua-toi/')); ?>">Nhu cầu tìm nhà đất của tôi</a>
        <a href="<?php echo esc_url(home_url('/tin-yeu-thich/')); ?>">Tin đã lưu</a>
       <?php endif; ?>
       <?php if(!($nd_is_agent || current_user_can('manage_options')) && get_user_meta(get_current_user_id(),'nd_team_id',true)): ?>
        <a href="<?php echo esc_url(home_url('/nhom-moi-gioi/')); ?>">Nhóm môi giới</a>
       <?php endif; ?>
       <a href="<?php echo esc_url(home_url('/quan-ly-nha-tro/')); ?>">Quản lý nhà trọ</a>
       <a href="<?php echo esc_url($nd_notifications_url); ?>">Thông báo</a>
       <a href="<?php echo esc_url(home_url('/tin-nhan/')); ?>">Tin nhắn</a>
       <a href="<?php echo esc_url(home_url('/tim-kiem-da-luu/')); ?>">Tìm kiếm đã lưu</a>
       <?php if(current_user_can('manage_options')): ?>
        <a href="<?php echo esc_url(home_url('/dieu-hanh/?nd_tab=connections')); ?>">Kết nối môi giới · Đơn chờ</a>
        <a href="<?php echo esc_url(admin_url()); ?>">Quản trị WordPress</a>
       <?php endif; ?>
       <a class="nd-menu-logout" href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Đăng xuất</a>
      </div>
     </div>
   <?php else: ?>
     <a class="nd-login-link" href="<?php echo esc_url($nd_login_url); ?>">Đăng nhập</a>
     <a class="nd-header-post nd-btn" href="<?php echo esc_url(home_url('/dang-ky/')); ?>">Đăng ký</a>
   <?php endif; ?>
   <button class="nd-menu-toggle" type="button" aria-controls="nd-primary-nav" aria-expanded="false" aria-label="Mở menu" data-nd-nav-toggle>
    <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
   </button>
  </div>
 </div>
</header>
<nav class="nd-bottom-nav" aria-label="Điều hướng nhanh trên điện thoại">
 <a href="<?php echo esc_url(home_url('/')); ?>" <?php echo is_front_page() ? 'aria-current="page"' : ''; ?>><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/></svg><span>Trang chủ</span></a>
 <a href="<?php echo esc_url($nd_properties_url); ?>" <?php echo is_post_type_archive('nd_property') ? 'aria-current="page"' : ''; ?>><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span>Tìm nhà</span></a>
 <a class="nd-bottom-create" href="<?php echo esc_url($nd_listing_url); ?>"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg><span>Đăng tin</span></a>
 <a href="<?php echo esc_url($nd_logged_in ? $nd_notifications_url : home_url('/tin-yeu-thich/')); ?>" <?php echo is_page($nd_logged_in?'thong-bao':'tin-yeu-thich') ? 'aria-current="page"' : ''; ?>><?php if($nd_logged_in): ?><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><?php else: ?><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/></svg><?php endif; ?><span><?php echo $nd_logged_in ? 'Thông báo' : 'Đã lưu'; ?></span></a>
 <a href="<?php echo esc_url($nd_logged_in ? $nd_account_url : $nd_login_url); ?>" <?php echo is_page(['tai-khoan','dang-nhap','dang-ky','quan-ly-moi-gioi','dieu-hanh','tin-cua-toi','quan-ly-nha-tro']) ? 'aria-current="page"' : ''; ?>><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 3.2-8 8-8s8 3 8 8"/></svg><span>Tài khoản</span></a>
</nav>
<main id="content">
