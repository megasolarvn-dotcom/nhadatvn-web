<?php
/** NHADATVN: temporary feature visibility controls (map discovery only). */
if(!defined('ABSPATH'))exit;
if(!function_exists('ndvn_map_discovery_enabled')){
 function ndvn_map_discovery_enabled(){return get_option('ndvn_map_discovery_enabled','0')==='1';}
}
// Existing map page remains in the database, and all recorded locations stay intact.
add_action('template_redirect',function(){
 if(ndvn_map_discovery_enabled()||!is_page('ban-do-nha-dat'))return;
 wp_safe_redirect(get_post_type_archive_link('nd_property')?:home_url('/nha-dat/'),302,'NHADATVN.VN');
 exit;
},1);
// Hide already saved WP primary-nav menu items, as well as theme fallback links.
add_filter('wp_nav_menu_objects',function($items){
 if(ndvn_map_discovery_enabled())return $items;
 $target=untrailingslashit((string)wp_parse_url(home_url('/ban-do-nha-dat/'),PHP_URL_PATH));
 return array_values(array_filter($items,function($item)use($target){
  $path=untrailingslashit((string)wp_parse_url((string)($item->url??''),PHP_URL_PATH));
  return $path!==$target;
 }));
},20);
// Shortcode added manually to another page should also stay hidden while disabled.
add_filter('do_shortcode_tag',function($output,$tag){
 return $tag==='ndvn_map_search' && !ndvn_map_discovery_enabled()?'':$output;
},20,2);
