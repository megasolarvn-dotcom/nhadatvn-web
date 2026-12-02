<?php get_header(); ?>
<section class="nd-container nd-section nd-business-detail">
<?php while(have_posts()):the_post();$id=get_the_ID();$uid=(int)get_post_field('post_author',$id); ?>
<nav class="nd-business-breadcrumb"><a href="<?php echo esc_url(home_url('/dich-vu-nha-dat/')); ?>">Dịch vụ nhà đất</a> / <?php the_title(); ?></nav>
<p class="nd-eyebrow">DỊCH VỤ ĐỐI TÁC</p><h1><?php the_title(); ?></h1>
<?php if(has_post_thumbnail()): ?><div class="nd-project-hero-photo"><?php the_post_thumbnail('large'); ?></div><?php endif; ?>
<div class="nd-project-detail-grid"><?php foreach(['area'=>'Khu vực phục vụ','price'=>'Giá / báo giá','address'=>'Địa chỉ đơn vị','warranty'=>'Bảo hành / cam kết'] as $key=>$label){$v=get_post_meta($id,'_nd_service_'.$key,true);if($v)echo '<div><small>'.esc_html($label).'</small><strong>'.esc_html($v).'</strong></div>';} ?></div>
<div class="nd-business-section"><h2>Chi tiết dịch vụ</h2><div class="nd-content"><?php the_content(); ?></div></div>
<div class="nd-business-section"><h2>Liên hệ đơn vị dịch vụ</h2>
<?php $phone=(string)get_post_meta($id,'_nd_service_phone',true);$digits=preg_replace('/[^0-9+]/','',$phone);if(preg_match('/^\+?[0-9]{9,15}$/',$digits))echo '<a class="nd-btn" href="tel:'.esc_attr($digits).'">☎ '.esc_html($phone).'</a> ';$website=get_post_meta($id,'_nd_service_website',true);if($website)echo '<a class="nd-btn nd-btn-outline" href="'.esc_url($website).'" target="_blank" rel="nofollow noopener noreferrer">Website đối tác</a>'; ?>
<p class="nd-business-disclaimer">Dịch vụ do đối tác tự cung cấp và chịu trách nhiệm; việc đăng tải không đồng nghĩa NHADATVN.VN bảo đảm chất lượng, giá hoặc hợp đồng.</p>
</div><?php endwhile; ?></section><?php get_footer(); ?>
