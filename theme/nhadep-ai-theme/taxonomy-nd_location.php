<?php
/* 3.3.13 – Trang khu vực theo tỉnh/phường (/nd_location/…/): có h1, đoạn giới thiệu ngắn (tên cũ sau sáp nhập, số tin), danh sách tin và nút đăng tin miễn phí. */
get_header();
$t=get_queried_object();global $wp_query;$n=(int)($wp_query->found_posts??0);
$name=($t&&!empty($t->name))?(function_exists('ndvn_seo_loc_full_name')?ndvn_seo_loc_full_name($t):$t->name):'';
$old=function_exists('ndvn_seo_loc_old_names')?ndvn_seo_loc_old_names($t):'';
$list=function_exists('ndvn_seo_loc_archive_url')?ndvn_seo_loc_archive_url($t):'';
$post_url=home_url('/dang-tin/');
?><div class="nd-container nd-section"><div class="nd-breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a> / <a href="<?php echo esc_url(get_post_type_archive_link('nd_property')); ?>">Nhà đất</a> / <?php echo esc_html($name); ?></div>
<h1><?php echo esc_html('Nhà đất '.$name); ?></h1>
<p class="nd-loc-intro"><?php
 echo esc_html('Mua bán, cho thuê nhà đất '.$name.($old?' ('.$old.')':'').': '.($n?'hiện có '.$n.' tin đang rao trên NHADATVN.VN, giá là giá rao của người đăng.':'hiện chưa có tin đang rao.').' Bạn có nhà đất ở khu vực này? Đăng tin miễn phí, không giới hạn, tin không hết hạn.');
?></p>
<p><a class="nd-btn" href="<?php echo esc_url($post_url); ?>">Đăng tin miễn phí</a><?php if($list&&$n){ ?> <a class="nd-btn nd-btn-outline" href="<?php echo esc_url($list); ?>">Lọc tin tại <?php echo esc_html($name); ?></a><?php } ?></p>
<div class="nd-grid nd-results"><?php if(have_posts()){while(have_posts()){the_post();if(get_post_type()==='nd_property'&&function_exists('nd_card'))nd_card();else{ ?><article class="nd-card nd-card-body"><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2></article><?php }}} ?></div>
<div class="nd-pagination"><?php the_posts_pagination(); ?></div></div><?php get_footer(); ?>
