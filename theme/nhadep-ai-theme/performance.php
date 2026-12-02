<?php
/** NHADATVN performance (theme 3.1.13): bỏ các thành phần WordPress mặc định không dùng ở giao diện công khai. */
if(!defined('ABSPATH'))exit;
add_action('init',function(){
 if(is_admin())return;
 remove_action('wp_head','print_emoji_detection_script',7);
 remove_action('wp_print_styles','print_emoji_styles');
 remove_action('wp_enqueue_scripts','wp_enqueue_emoji_styles');
 remove_filter('the_content_feed','wp_staticize_emoji');
 remove_filter('comment_text_rss','wp_staticize_emoji');
 remove_filter('wp_mail','wp_staticize_emoji_for_email');
 remove_action('wp_head','wp_generator');
 remove_action('wp_head','wlwmanifest_link');
 remove_action('wp_head','rsd_link');
 remove_action('wp_head','wp_shortlink_wp_head');
 remove_action('wp_head','wp_oembed_add_discovery_links');
});
add_filter('emoji_svg_url','__return_false');
/** Logo trên header tải ngay (ảnh LCP trên mobile), không lazy. */
add_action('wp_head',function(){echo '<link rel="preload" as="image" href="'.esc_url(get_template_directory_uri().'/nhadatvn-logo.png').'" fetchpriority="high">'."\n";},2);
