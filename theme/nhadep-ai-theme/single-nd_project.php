<?php get_header(); ?>
<section class="nd-container nd-section nd-business-detail">
<?php while(have_posts()):the_post();
 if(class_exists('NDVN_Project_Plus')){NDVN_Project_Plus::render(get_the_ID());continue;}
 // Dự phòng khi plugin Core chưa cập nhật.
 $id=get_the_ID(); ?>
<nav class="nd-business-breadcrumb"><a href="<?php echo esc_url(home_url('/du-an/')); ?>">Dự án</a> / <?php the_title(); ?></nav>
<h1><?php the_title(); ?></h1>
<?php if(has_post_thumbnail()): ?><div class="nd-project-hero-photo"><?php the_post_thumbnail('large'); ?></div><?php endif; ?>
<div class="nd-content"><?php the_content(); ?></div>
<?php endwhile; ?></section><?php get_footer(); ?>
