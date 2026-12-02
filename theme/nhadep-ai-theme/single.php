<?php /* Bài viết / Tin tức */ get_header(); while(have_posts()): the_post(); $ndvn_id=get_the_ID(); $ndvn_cats=get_the_category(); ?>
<main class="nd-container ndvn-article-wrap" id="main">
 <article class="ndvn-article">
  <nav class="ndvn-crumbs" aria-label="Đường dẫn"><a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a> › <?php if($ndvn_cats): ?><a href="<?php echo esc_url(get_category_link($ndvn_cats[0])); ?>"><?php echo esc_html($ndvn_cats[0]->name); ?></a><?php endif; ?></nav>
  <h1><?php the_title(); ?></h1>
  <p class="ndvn-article-meta"><time datetime="<?php echo esc_attr(get_the_date('c')); ?>"><?php echo esc_html(get_the_date('d/m/Y')); ?></time><?php if(get_the_modified_time('U')>get_the_time('U')+DAY_IN_SECONDS): ?> · cập nhật <?php echo esc_html(get_the_modified_date('d/m/Y')); ?><?php endif; ?> · <?php echo (int)max(1,round(str_word_count(wp_strip_all_tags(get_the_content()))/200)); ?> phút đọc</p>
  <?php if(has_post_thumbnail()): ?><figure class="ndvn-article-cover"><?php the_post_thumbnail('large',['loading'=>'eager','fetchpriority'=>'high']); ?></figure><?php endif; ?>
  <div class="ndvn-article-content"><?php the_content(); ?></div>
  <?php $ndvn_tags=get_the_tags(); if($ndvn_tags): ?><p class="ndvn-article-tags"><?php foreach($ndvn_tags as $t) echo '<span>#'.esc_html($t->name).'</span>'; ?></p><?php endif; ?>
  <p class="ndvn-article-share"><a href="<?php echo esc_url('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode(get_permalink())); ?>" target="_blank" rel="noopener">Chia sẻ Facebook</a><a href="<?php echo esc_url('https://zalo.me/share?url='.rawurlencode(get_permalink())); ?>" target="_blank" rel="noopener">Chia sẻ Zalo</a></p>
 </article>
 <aside class="ndvn-article-side">
  <?php $ndvn_new=get_posts(['post_type'=>'nd_property','post_status'=>'publish','numberposts'=>4]); if($ndvn_new): ?>
  <section><h2>Tin nhà đất mới</h2><ul class="ndvn-side-list"><?php foreach($ndvn_new as $p): ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo get_the_post_thumbnail($p,'thumbnail',['loading'=>'lazy','alt'=>'']); ?><span><?php echo esc_html(get_the_title($p)); ?><?php if(function_exists('nd_price')): ?><b><?php echo wp_kses_post(nd_price($p->ID)); ?></b><?php endif; ?></span></a></li><?php endforeach; ?></ul><a class="nd-btn ndvn-side-more" href="<?php echo esc_url(get_post_type_archive_link('nd_property')?:home_url('/')); ?>">Xem tất cả tin đăng</a></section>
  <?php endif; ?>
  <?php $ndvn_rel=get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>4,'post__not_in'=>[$ndvn_id],'category__in'=>wp_list_pluck($ndvn_cats,'term_id')]); if($ndvn_rel): ?>
  <section><h2>Bài viết khác</h2><ul class="ndvn-side-list is-text"><?php foreach($ndvn_rel as $p): ?><li><a href="<?php echo esc_url(get_permalink($p)); ?>"><span><?php echo esc_html(get_the_title($p)); ?><small><?php echo esc_html(get_the_date('d/m/Y',$p)); ?></small></span></a></li><?php endforeach; ?></ul></section>
  <?php endif; ?>
 </aside>
 <script type="application/ld+json"><?php echo wp_json_encode(['@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>wp_strip_all_tags(get_the_title()),'datePublished'=>get_the_date('c'),'dateModified'=>get_the_modified_date('c'),'image'=>has_post_thumbnail()?[get_the_post_thumbnail_url($ndvn_id,'large')]:[],'mainEntityOfPage'=>get_permalink(),'author'=>['@type'=>'Organization','name'=>'NHADATVN.VN','url'=>home_url('/')],'publisher'=>['@type'=>'Organization','name'=>'NHADATVN.VN','logo'=>['@type'=>'ImageObject','url'=>get_template_directory_uri().'/nhadatvn-logo.png']]],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); ?></script>
</main>
<?php endwhile; get_footer(); ?>
