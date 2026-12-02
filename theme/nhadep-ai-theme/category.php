<?php /* Tin tức – danh sách bài viết */ get_header(); $ndvn_cat=get_queried_object(); $ndvn_paged=max(1,(int)get_query_var('paged')); ?>
<main class="nd-container ndvn-news" id="main">
 <header class="ndvn-news-head">
  <h1><?php echo esc_html($ndvn_cat?$ndvn_cat->name:'Tin tức'); ?><?php echo $ndvn_paged>1?' – trang '.(int)$ndvn_paged:''; ?></h1>
  <?php if($ndvn_cat&&$ndvn_cat->description): ?><p><?php echo esc_html($ndvn_cat->description); ?></p><?php endif; ?>
 </header>
 <?php if(have_posts()): $i=0; ?>
 <div class="ndvn-news-grid">
  <?php while(have_posts()): the_post(); $i++; $big=($i===1&&$ndvn_paged===1); ?>
  <article class="ndvn-news-card<?php echo $big?' is-lead':''; ?>">
   <a class="ndvn-news-img" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php if(has_post_thumbnail()) the_post_thumbnail($big?'large':'medium_large',['loading'=>$i<3?'eager':'lazy','alt'=>'']); else echo '<span class="ndvn-news-ph">📰</span>'; ?></a>
   <div class="ndvn-news-body">
    <time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d/m/Y')); ?></time>
    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
    <p><?php echo esc_html(wp_trim_words(get_the_excerpt(),$big?40:22,'…')); ?></p>
   </div>
  </article>
  <?php endwhile; ?>
 </div>
 <?php the_posts_pagination(['mid_size'=>1,'prev_text'=>'‹ Trước','next_text'=>'Sau ›']); ?>
 <?php else: ?><p class="ndvn-news-empty">Chưa có bài viết. Mời bạn quay lại sau.</p><?php endif; ?>
</main>
<?php get_footer(); ?>
