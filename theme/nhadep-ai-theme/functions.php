<?php
if(!defined('ABSPATH'))exit;
require_once __DIR__.'/search-intent.php';
require_once __DIR__.'/nhadatvn-pages.php';
require_once __DIR__.'/ndvn-page-audit.php';
require_once __DIR__.'/seo.php';
require_once __DIR__.'/performance.php';
add_action('after_setup_theme',function(){add_theme_support('title-tag');add_theme_support('post-thumbnails');add_theme_support('html5',['search-form','gallery','caption','style','script']);register_nav_menus(['primary'=>'Menu chính']);add_image_size('nd-card',800,550,true);});
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('nd-main',get_stylesheet_uri(),[], (string)filemtime(get_stylesheet_directory().'/style.css'));});
add_action('wp_enqueue_scripts',function(){$f=get_template_directory().'/brand-colors.css';if(is_readable($f))wp_enqueue_style('nd-brand-colors',get_template_directory_uri().'/brand-colors.css',[],(string)filemtime($f));},200);
add_action('wp_enqueue_scripts',function(){if(!(is_singular('post')||is_category()||is_home()||is_front_page()))return;$f=get_template_directory().'/news.css';if(is_readable($f))wp_enqueue_style('nd-news',get_template_directory_uri().'/news.css',['nd-main'],(string)filemtime($f));},45);
add_action('wp_enqueue_scripts',function(){$f=get_template_directory().'/ui-refresh.css';if(is_readable($f))wp_enqueue_style('nd-ui-refresh',get_template_directory_uri().'/ui-refresh.css',['nd-main'],(string)filemtime($f));},40);
function nd_money_format($value){
 $v=(float)$value;if($v<=0)return 'Liên hệ';
 $f=function($x,$d){return rtrim(rtrim(number_format($x,$d,',','.'),'0'),',');}; // kiểu Việt Nam: 1,25 tỷ; 3.380 tỷ
 if($v>=1000000000)return $f($v/1000000000,2).' tỷ';
 if($v>=1000000)return $f($v/1000000,2).' triệu';
 if($v>=1000)return $f($v/1000,1).' nghìn';
 return number_format_i18n($v).' đ';
}
function nd_price($id){
 $v=(float)get_post_meta($id,'_nd_price',true);$area=(float)get_post_meta($id,'_nd_area',true);
 $mode=get_post_meta($id,'_nd_price_display',true)?:'auto';if($mode==='negotiable')return 'Giá thỏa thuận';
 if($v<=0)return 'Liên hệ';
 $tx=get_the_terms($id,'nd_transaction');$is_rent=false;
 if($tx&&!is_wp_error($tx))foreach($tx as $term){$name=mb_strtolower($term->name,'UTF-8');if(strpos($name,'thuê')!==false && strpos($name,'cần thuê')===false)$is_rent=true;}
 if($mode==='per_m2' && $area>0)return nd_money_format($v/$area).'/m²';
 return nd_money_format($v).($is_rent?'/tháng':'');
}
function nd_location_label($id,$fallback='Vị trí đang cập nhật'){
 $terms=get_the_terms($id,'nd_location');
 if(!$terms||is_wp_error($terms))return $fallback;
 $chains=[];
 foreach($terms as $term){
  $chain=[$term->name];
  $parent=(int)$term->parent;
  while($parent){
   $p=get_term($parent,'nd_location');
   if(!$p||is_wp_error($p))break;
   array_unshift($chain,$p->name);
   $parent=(int)$p->parent;
  }
  $chains[]=$chain;
 }
 usort($chains,function($a,$b){return count($b)<=>count($a);});
 $best=$chains[0]??[];
 if(!$best)return $fallback;
 // Ưu tiên hiển thị đầy đủ phường/xã + tỉnh/thành; nếu có nhiều cấp thì lấy cấp đầu và cấp cuối.
 if(count($best)>=2){
  $first=$best[0];
  $last=$best[count($best)-1];
  return $first=== $last ? $first : ($last.', '.$first); // Phường …, Tỉnh/Thành
 }
 return $best[0];
}
/** Link to filtered property results, keeping province/ward hierarchy and optionally property intent. */
function ndvn_property_location_links($id,$keep_context=true){
 $terms=get_the_terms($id,'nd_location');if(!$terms||is_wp_error($terms))return '';
 $province=null;$ward=null;
 foreach($terms as $term){
  if((int)$term->parent===0)$province=$term;
  elseif(!$ward)$ward=$term;
 }
 if($ward&&!$province){$p=get_term($ward->parent,'nd_location');if($p&&!is_wp_error($p))$province=$p;}
 if(!$province&&!$ward)return '';
 $base=get_post_type_archive_link('nd_property')?:home_url('/nha-dat/');
 $context=[];
 if($keep_context){
  foreach(['nd_type','nd_transaction'] as $tax){$tt=get_the_terms($id,$tax);if($tt&&!is_wp_error($tt))$context[$tax]=$tt[0]->slug;}
 }
 $parts=[];
 if($ward&&$province){$args=array_merge($context,['nd_location'=>$province->slug,'nd_ward'=>$ward->slug]);$parts[]='<a href="'.esc_url(add_query_arg($args,$base)).'" title="Xem bất động sản tương tự tại '.esc_attr($ward->name).'">'.esc_html($ward->name).'</a>';}
 if($province){$args=array_merge($context,['nd_location'=>$province->slug]);$parts[]='<a href="'.esc_url(add_query_arg($args,$base)).'" title="Xem bất động sản tại '.esc_attr($province->name).'">'.esc_html($province->name).'</a>';}
 return implode(' · ',$parts);
}
/** Read-only AJAX: retrieve publicly visible cards, never private listing details. */
function ndvn_recent_listings_ajax(){
 $raw=isset($_POST['ids'])&&is_array($_POST['ids'])?array_slice($_POST['ids'],0,8):[];
 $ids=array_values(array_unique(array_filter(array_map('absint',$raw))));
 if(!$ids){wp_send_json_success([]);}
 $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','post__in'=>$ids,'orderby'=>'post__in','posts_per_page'=>4,'ignore_sticky_posts'=>true]);
 $result=[];
 foreach($q->posts as $post){
  $id=$post->ID;
  $result[]=['id'=>$id,'title'=>get_the_title($id),'url'=>get_permalink($id),'price'=>nd_price($id),'location'=>wp_strip_all_tags(ndvn_property_location_links($id,false)),'thumb'=>get_the_post_thumbnail_url($id,'medium')?:''];
 }
 wp_send_json_success($result);
}
add_action('wp_ajax_ndvn_recent_listings','ndvn_recent_listings_ajax');
add_action('wp_ajax_nopriv_ndvn_recent_listings','ndvn_recent_listings_ajax');
add_action('wp_enqueue_scripts',function(){
 if(!is_singular('nd_property'))return;
 $path=get_template_directory().'/ndvn-recent-viewed.js';
 wp_enqueue_script('ndvn-recent-viewed',get_template_directory_uri().'/ndvn-recent-viewed.js',[],(string)filemtime($path),true);
 wp_localize_script('ndvn-recent-viewed','ndvnRecent',['ajax'=>admin_url('admin-ajax.php'),'id'=>get_queried_object_id()]);
});
function ndvn_similar_listings($id,$limit=4){
 $terms=get_the_terms($id,'nd_location');
 $ward=0;$province=0;
 if($terms&&!is_wp_error($terms))foreach($terms as $t){if((int)$t->parent)$ward=$t->term_id;else $province=$t->term_id;}
 if($ward&&!$province){$t=get_term($ward,'nd_location');if($t&&!is_wp_error($t))$province=(int)$t->parent;}
 $tax=[];
 foreach(['nd_transaction','nd_type'] as $taxonomy){$tt=get_the_terms($id,$taxonomy);if($tt&&!is_wp_error($tt))$tax[]=['taxonomy'=>$taxonomy,'field'=>'term_id','terms'=>[$tt[0]->term_id]];}
 $price=(float)get_post_meta($id,'_nd_price',true);$found=[];
 $areas=array_unique(array_filter([$ward,$province]));
 foreach($areas as $area){
  $filters=$tax;
  $filters[]=['taxonomy'=>'nd_location','field'=>'term_id','terms'=>[$area],'include_children'=>true];
  $query=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','post__not_in'=>array_merge([$id],$found),'tax_query'=>$filters,'posts_per_page'=>20,'fields'=>'ids','ignore_sticky_posts'=>true]);
  $candidates=$query->posts;
  if($price>0)usort($candidates,function($a,$b)use($price){return abs((float)get_post_meta($a,'_nd_price',true)-$price)<=>abs((float)get_post_meta($b,'_nd_price',true)-$price);});
  foreach($candidates as $candidate){if(!in_array($candidate,$found,true))$found[]=$candidate;if(count($found)>=$limit)break;}
  if(count($found)>=$limit)break;
 }
 if(!$found)return;
 echo '<section class="nd-property-related"><div class="nd-section-head"><h2>Bất động sản tương tự</h2></div><div class="nd-grid nd-recommendation-grid">';
 foreach($found as $candidate){$GLOBALS['post']=get_post($candidate);setup_postdata($GLOBALS['post']);nd_card();}
 wp_reset_postdata();echo '</div></section>';
}
function nd_card(){
 // v3.1.14: thẻ tin dạng dọc, ảnh lớn, giá nổi bật, nút lưu nằm trên ảnh.
 $id=get_the_ID();$area=(float)get_post_meta($id,'_nd_area',true);$price=(float)get_post_meta($id,'_nd_price',true);
 $loc=nd_location_label($id);
 $bed=(int)get_post_meta($id,'_nd_bedrooms',true);$bath=(int)get_post_meta($id,'_nd_bathrooms',true);
 $tx=get_the_terms($id,'nd_transaction');$tx_name=($tx&&!is_wp_error($tx))?$tx[0]->name:'';
 $is_rent=$tx_name!==''&&mb_stripos($tx_name,'thuê')!==false;
 $display=nd_price($id);$ppm='';
 if(!$is_rent&&$price>0&&$area>0&&get_post_meta($id,'_nd_price_display',true)!=='per_m2'&&strpos($display,'/m²')===false)$ppm=nd_money_format($price/$area).'/m²';
 $chips=[];
 if($area>0)$chips[]=['M3 3h18v18H3zM3 9h18M9 3v18',rtrim(rtrim(number_format($area,2,',','.'),'0'),',').' m²'];
 if($bed>0)$chips[]=['M3 18v-6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v6M3 14h18M7 9V6h4v3',$bed.' PN'];
 if($bath>0)$chips[]=['M4 12h16v3a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5zM6 12V5a2 2 0 0 1 4 0',$bath.' WC'];
 $type=get_the_terms($id,'nd_type');$type_name=($type&&!is_wp_error($type))?$type[0]->name:'';
 ?><article class="nd-card nd-card-v2">
 <div class="nd-card-media">
  <a class="nd-card-image" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr(get_the_title()); ?>"><?php if(has_post_thumbnail())the_post_thumbnail('nd-card',['loading'=>'lazy','sizes'=>'(max-width:600px) 100vw, (max-width:1000px) 50vw, 380px']);else echo '<span class="nd-placeholder">⌂</span>';?></a>
  <div class="nd-card-tags"><?php if(class_exists('NhaDep_AI_Billing') && NhaDep_AI_Billing::is_vip($id))echo '<span class="nd-vip-label">VIP</span>'; if($tx_name)echo '<span class="nd-tx-label'.($is_rent?' is-rent':'').'">'.esc_html($tx_name).'</span>'; if(class_exists('NDVN_Broker_Growth'))echo NDVN_Broker_Growth::quality_badge($id); ?></div>
  <?php if(class_exists('NhaDep_AI_Favorites'))echo '<div class="nd-card-fav">'.NhaDep_AI_Favorites::button($id).'</div>'; ?>
 </div>
 <div class="nd-card-body">
  <div class="nd-card-price"><strong class="nd-price"><?php echo esc_html($display); ?></strong><?php if($ppm)echo '<span class="nd-ppm">~'.esc_html($ppm).'</span>'; ?></div>
  <h3 class="nd-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
  <div class="nd-meta nd-listing-location"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg><span><?php echo ndvn_property_location_links($id)?:esc_html($loc?:'Vị trí đang cập nhật'); ?></span></div>
  <?php if($chips||$type_name): ?><div class="nd-card-chips"><?php if($type_name)echo '<span class="nd-chip-type">'.esc_html($type_name).'</span>'; foreach($chips as $c)echo '<span><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="'.esc_attr($c[0]).'"/></svg>'.esc_html($c[1]).'</span>'; ?></div><?php endif; ?>
  <?php if(class_exists('NhaDep_AI_Verification'))echo NhaDep_AI_Verification::public_badge($id); ?>
 </div></article><?php
}
/** Danh sách phường/xã [slug,tên] của một tỉnh, cache 12 giờ. */
function ndvn_wards_for_province($province_slug){
 $province_slug=sanitize_title($province_slug);if($province_slug==='')return [];
 $key='ndvn_wards_'.md5($province_slug);$cached=get_transient($key);if(is_array($cached))return $cached;
 $p=get_term_by('slug',$province_slug,'nd_location');$out=[];
 if($p&&!is_wp_error($p)){$terms=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'orderby'=>'name','child_of'=>(int)$p->term_id]);if(!is_wp_error($terms))foreach($terms as $t)$out[]=[$t->slug,$t->name];}
 set_transient($key,$out,12*HOUR_IN_SECONDS);return $out;
}
function ndvn_wards_ajax(){
 $slug=isset($_GET['province'])&&is_scalar($_GET['province'])?sanitize_title(wp_unslash($_GET['province'])):'';
 header('Cache-Control: public, max-age=86400');
 wp_send_json_success(ndvn_wards_for_province($slug));
}
add_action('wp_ajax_ndvn_wards','ndvn_wards_ajax');
add_action('wp_ajax_nopriv_ndvn_wards','ndvn_wards_ajax');
add_action('created_nd_location','ndvn_flush_ward_cache');add_action('edited_nd_location','ndvn_flush_ward_cache');add_action('delete_nd_location','ndvn_flush_ward_cache');
function ndvn_flush_ward_cache($term_id=0){global $wpdb;$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_ndvn\\_wards\\_%' OR option_name LIKE '\\_transient\\_timeout\\_ndvn\\_wards\\_%'");}
/** Trang bản đồ tìm nhà có đang bật không (tùy chọn trong Trung tâm điều hành → Bản đồ). */
function ndvn_map_on(){return !function_exists('ndvn_map_discovery_enabled')||ndvn_map_discovery_enabled();}
/** Nút lọc nhanh "Nhu cầu" (Tất cả / Mua bán / Cho thuê…) – nằm ngoài khung lọc để luôn thấy trên điện thoại, bấm là lọc ngay. */
function ndvn_tx_chips(){
 $sel=isset($_GET['nd_transaction'])&&is_scalar($_GET['nd_transaction'])?sanitize_title(wp_unslash($_GET['nd_transaction'])):'';
 $terms=get_terms(['taxonomy'=>'nd_transaction','hide_empty'=>false]);if(is_wp_error($terms))$terms=[];
 $style=['ban'=>['🏷️','Mua bán','sale'],'cho-thue'=>['🔑','Cho thuê','rent'],'can-mua'=>['🙋','Cần mua','want'],'can-thue'=>['🤝','Cần thuê','want']];
 $order=['ban'=>1,'cho-thue'=>2,'can-mua'=>3,'can-thue'=>4];
 usort($terms,function($a,$b)use($order){return ($order[$a->slug]??9)<=>($order[$b->slug]??9);});
 $total=0;foreach($terms as $t)$total+=(int)$t->count;
 echo '<div class="nd-tx-chips" role="radiogroup" aria-label="Nhu cầu">';
 echo '<label class="nd-tx nd-tx-all"><input type="radio" form="nd-main-filter" name="nd_transaction" value=""'.checked($sel,'',false).'><span><i class="nd-tx-ico">✨</i>Tất cả</span></label>';
 foreach($terms as $t){
  if((int)$t->count<1&&$sel!==$t->slug)continue; // ẩn nhóm chưa có tin
  $st=$style[$t->slug]??['🏠',$t->name,'other'];
  echo '<label class="nd-tx nd-tx-'.esc_attr($st[2]).'"><input type="radio" form="nd-main-filter" name="nd_transaction" value="'.esc_attr($t->slug).'"'.checked($sel,$t->slug,false).'><span><i class="nd-tx-ico">'.$st[0].'</i>'.esc_html($st[1]).'</span></label>';
 }
 echo '</div><script>document.querySelectorAll(".nd-tx-chips input").forEach(function(i){i.addEventListener("change",function(){var f=document.getElementById("nd-main-filter");if(!f)return;var u=new URL(f.action,location.href),d=new FormData(f);d.forEach(function(v,k){v=String(v).trim();if(v===""||k==="post_type"||(k==="nd_order"&&v==="newest"))return;u.searchParams.set(k,v);});location.href=u.toString();});});</script>';
}
function nd_search_form(){
 $archive=get_post_type_archive_link('nd_property')?:home_url('/');
 ndvn_tx_chips();
 echo '<button type="button" class="nd-filter-toggle" aria-expanded="false" aria-controls="nd-main-filter"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg> Bộ lọc</button>';
 echo '<form id="nd-main-filter" class="nd-search nd-search-v2" data-nd-location-search action="'.esc_url($archive).'" method="get"><input type="hidden" name="post_type" value="nd_property">';
 $keyword=isset($_GET['s'])&&is_scalar($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
 echo '<label class="nd-search-query"><span>Bạn muốn tìm gì?</span><input type="search" name="s" placeholder="Tìm: nhà dưới 5 tỷ, 3 phòng ngủ ở Bà Rịa…" value="'.esc_attr($keyword).'"></label>';
 foreach(['nd_type'=>'Loại nhà đất'] as $tax=>$label){
  $sel=isset($_GET[$tax])&&is_scalar($_GET[$tax])?sanitize_title(wp_unslash($_GET[$tax])):'';
  echo '<label><span>'.esc_html($label).'</span><select name="'.esc_attr($tax).'"><option value="">Tất cả</option>';
  $terms=get_terms(['taxonomy'=>$tax,'hide_empty'=>false,'orderby'=>'name']);
  if(!is_wp_error($terms))foreach($terms as $term)echo '<option value="'.esc_attr($term->slug).'" '.selected($sel,$term->slug,false).'>'.esc_html($term->name).'</option>';
  echo '</select></label>';
 }
 $selected=isset($_GET['nd_location'])&&is_scalar($_GET['nd_location'])?sanitize_title(wp_unslash($_GET['nd_location'])):'';
 $ward=isset($_GET['nd_ward'])&&is_scalar($_GET['nd_ward'])?sanitize_title(wp_unslash($_GET['nd_ward'])):'';
 // v3.1.13: chỉ in tỉnh/thành; phường/xã của tỉnh đang chọn. Các tỉnh khác tải qua AJAX (trước đây in 3.300+ phường, ~265KB mỗi trang).
 $parents=get_terms(['taxonomy'=>'nd_location','hide_empty'=>false,'orderby'=>'name','parent'=>0]);if(is_wp_error($parents))$parents=[];
 echo '<label><span>Tỉnh / thành phố</span><select data-nd-province name="nd_location"><option value="">Toàn quốc</option>';
 foreach($parents as $term)echo '<option value="'.esc_attr($term->slug).'" '.selected($selected,$term->slug,false).'>'.esc_html($term->name).'</option>';
 echo '</select></label><label><span>Phường / xã</span><select data-nd-ward data-selected="'.esc_attr($ward).'" data-nd-ward-src="'.esc_url(admin_url('admin-ajax.php?action=ndvn_wards')).'" name="nd_ward"><option value="">Tất cả phường/xã</option>';
 if($selected)foreach(ndvn_wards_for_province($selected) as $w)echo '<option data-parent="'.esc_attr($selected).'" value="'.esc_attr($w[0]).'">'.esc_html($w[1]).'</option>';
 echo '</select></label>';
 $adv_open=false;foreach(['nd_price_min','nd_price_max','nd_area_min','nd_bedrooms_min','nd_bathrooms_min'] as $k)if(!empty($_GET[$k]))$adv_open=true;
 if(!empty($_GET['nd_order'])&&$_GET['nd_order']!=='newest')$adv_open=true;
 echo '<button type="submit" class="nd-search-submit"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span>Tìm kiếm</span></button>';
 echo '<button type="button" class="nd-adv-toggle" aria-expanded="'.($adv_open?'true':'false').'" aria-controls="nd-search-adv" onclick="var a=document.getElementById(\'nd-search-adv\');a.hidden=!a.hidden;this.setAttribute(\'aria-expanded\',a.hidden?\'false\':\'true\')"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="18" r="2"/></svg>Giá, diện tích, số phòng</button>';
 echo '<div class="nd-search-advanced" id="nd-search-adv"'.($adv_open?'':' hidden').'>';
 foreach(['nd_price_min'=>['Giá từ','VD: 1 tỷ 5, 1,5 tỷ'], 'nd_price_max'=>['Giá đến','VD: 5 tỷ, 5000000000']] as $param=>$spec){
  $value=isset($_GET[$param])&&is_scalar($_GET[$param])?sanitize_text_field(wp_unslash($_GET[$param])):'';
  if(preg_match('/^\d{7,}$/',$value))$value=nd_money_format($value);
  echo '<label class="nd-price-search"><span>'.esc_html($spec[0]).'</span><input type="text" inputmode="decimal" maxlength="85" name="'.esc_attr($param).'" placeholder="'.esc_attr($spec[1]).'" value="'.esc_attr($value).'"></label>';
 }
 $area=isset($_GET['nd_area_min'])&&is_scalar($_GET['nd_area_min'])?sanitize_text_field(wp_unslash($_GET['nd_area_min'])):'';
 echo '<label><span>Diện tích từ (m²)</span><input type="number" min="0" step="1" name="nd_area_min" value="'.esc_attr($area).'"></label>';
 foreach(['nd_bedrooms_min'=>'Phòng ngủ từ','nd_bathrooms_min'=>'Phòng tắm từ'] as $param=>$label){
  $v=isset($_GET[$param])&&is_scalar($_GET[$param])?sanitize_text_field(wp_unslash($_GET[$param])):'';
  echo '<label data-nd-room-filter hidden><span>'.esc_html($label).'</span><input type="number" min="1" max="30" step="1" name="'.esc_attr($param).'" value="'.esc_attr($v).'" disabled></label>';
 }
 echo '<small class="nd-search-help">Nhập giá kiểu “1 tỷ 5”, “800 triệu”. Ô tìm kiếm hiểu được câu như “nhà dưới 5 tỷ, 3 phòng ngủ”.</small>';
 $order=isset($_GET['nd_order'])&&is_scalar($_GET['nd_order'])?sanitize_key(wp_unslash($_GET['nd_order'])):'';
 echo '<label><span>Sắp xếp</span><select name="nd_order"><option value="newest">Mới nhất</option><option value="price_asc" '.selected($order,'price_asc',false).'>Giá thấp trước</option><option value="price_desc" '.selected($order,'price_desc',false).'>Giá cao trước</option></select></label></div></form>';
}
add_action('wp_enqueue_scripts',function(){if(is_front_page()||is_post_type_archive('nd_property')||is_search()||is_page(['dang-tin','sua-tin','dang-du-an']))wp_enqueue_script('nd-location-search',get_template_directory_uri().'/location-filter.js',[],(string)filemtime(get_template_directory().'/location-filter.js'),true);});
add_action('pre_get_posts',function($q){
 if(is_admin()||!$q->is_main_query()||!($q->is_post_type_archive('nd_property')||($q->is_search() && $q->get('post_type')==='nd_property')))return;
 $raw=isset($_GET['s']) && is_scalar($_GET['s'])?sanitize_text_field(wp_unslash($_GET['s'])):'';
 $intent=nd24_intent($raw);$GLOBALS['nd_search_intent']=$raw!==''?$intent:null;
 if(!empty($intent['usage']))$q->set('nd_usage',$intent['usage']);
 // A natural-language price/room condition must not be searched verbatim in the listing title.
 if($raw!=='')$q->set('s',$intent['keyword']);
 $filters=[];
 foreach(['nd_type','nd_transaction'] as $tax){
  $slug=!empty($_GET[$tax])&&is_scalar($_GET[$tax])?sanitize_title(wp_unslash($_GET[$tax])):'';
  if($slug){$filters[]=['taxonomy'=>$tax,'field'=>'slug','terms'=>$slug];continue;}
  $inferred=$tax==='nd_type'?(!empty($intent['types'])?$intent['types']:($intent['type']?[$intent['type']]:[])):($intent['transaction']?[$intent['transaction']]:[]);
  $inferred=array_values(array_filter($inferred,function($x)use($tax){return (bool)term_exists($x,$tax);}));
  if($inferred)$filters[]=['taxonomy'=>$tax,'field'=>'slug','terms'=>$inferred];
 }
 $chosen_location=!empty($_GET['nd_ward'])&&is_scalar($_GET['nd_ward'])?sanitize_title(wp_unslash($_GET['nd_ward'])):(!empty($_GET['nd_location'])&&is_scalar($_GET['nd_location'])?sanitize_title(wp_unslash($_GET['nd_location'])):'');
 if($chosen_location)$filters[]=['taxonomy'=>'nd_location','field'=>'slug','terms'=>$chosen_location,'include_children'=>true];
 if($filters)$q->set('tax_query',$filters);
 $meta=[];
 foreach(['nd_price_min'=>'min','nd_price_max'=>'max'] as $param=>$side){
  $value=isset($_GET[$param])&&is_scalar($_GET[$param])&&trim((string)$_GET[$param])!==''?nd24_price_vnd(sanitize_text_field(wp_unslash($_GET[$param]))):$intent[$side];
  if($value!==null && $value>=0 && $value<=1e15){$meta[]=['key'=>'_nd_price','value'=>$value,'type'=>'NUMERIC','compare'=>$side==='min'?'>=':'<='];
   // "Dưới 2 tỷ" must not return 'giá thỏa thuận' (price 0) listings.
   if($side==='max')$meta[]=['key'=>'_nd_price','value'=>0,'type'=>'NUMERIC','compare'=>'>'];}
 }
 foreach(['nd_area_min'=>['_nd_area',100000,$intent['area_min']??null,'>='],'nd_area_max'=>['_nd_area',100000,$intent['area_max']??null,'<='],'nd_bedrooms_min'=>['_nd_bedrooms',30,$intent['beds'],'>='],'nd_bathrooms_min'=>['_nd_bathrooms',30,$intent['baths'],'>=']] as $param=>$config){
  $v=isset($_GET[$param]) && is_scalar($_GET[$param]) && $_GET[$param]!=='' && is_numeric($_GET[$param])?(float)$_GET[$param]:$config[2];
  if($v!==null && $v>=0 && $v<=$config[1])$meta[]=['key'=>$config[0],'value'=>$v,'type'=>'NUMERIC','compare'=>$config[3]];
 }
 if($meta)$q->set('meta_query',$meta);
 $order=isset($_GET['nd_order'])&&is_scalar($_GET['nd_order'])?sanitize_key(wp_unslash($_GET['nd_order'])):'newest';
 if(in_array($order,['price_asc','price_desc'],true)){$q->set('meta_key','_nd_price');$q->set('orderby','meta_value_num');$q->set('order',$order==='price_asc'?'ASC':'DESC');}
});

/** VIP-first on newest archive search. Explicit price sorting remains price-first. */
add_filter('posts_clauses',function($clauses,$query){
 if(is_admin()||!($query->get('nd_rank_home') || ($query->is_main_query() && ($query->is_post_type_archive('nd_property')||($query->is_search()&&$query->get('post_type')==='nd_property')))))return $clauses;
 $sort=isset($_GET['nd_order'])&&is_scalar($_GET['nd_order'])?sanitize_key(wp_unslash($_GET['nd_order'])):'newest';
 if($sort!=='newest')return $clauses;
 global $wpdb;
 $clauses['join'].=" LEFT JOIN {$wpdb->postmeta} nd_vip_rank ON ({$wpdb->posts}.ID=nd_vip_rank.post_id AND nd_vip_rank.meta_key='_nd_vip_expires') ";
 $now=time();
 $vip="CASE WHEN CAST(nd_vip_rank.meta_value AS UNSIGNED) > ".(int)$now." THEN 1 ELSE 0 END";
 $clauses['join'].=" LEFT JOIN {$wpdb->postmeta} nd_boost_rank ON ({$wpdb->posts}.ID=nd_boost_rank.post_id AND nd_boost_rank.meta_key='_nd_boost_until') ";
 $clauses['join'].=" LEFT JOIN {$wpdb->postmeta} nd_refresh_rank ON ({$wpdb->posts}.ID=nd_refresh_rank.post_id AND nd_refresh_rank.meta_key='_nd_last_refreshed') ";
 $clauses['join'].=" LEFT JOIN {$wpdb->postmeta} nd_paid_rank ON ({$wpdb->posts}.ID=nd_paid_rank.post_id AND nd_paid_rank.meta_key='_nd_paid_boost_until') ";
 $boost="CASE WHEN (CAST(nd_boost_rank.meta_value AS UNSIGNED) > ".(int)$now." AND (".$vip.") = 1) OR CAST(nd_paid_rank.meta_value AS UNSIGNED) > ".(int)$now." THEN 1 ELSE 0 END";
 $clauses['join'].=" LEFT JOIN {$wpdb->postmeta} nd_quality_rank ON ({$wpdb->posts}.ID=nd_quality_rank.post_id AND nd_quality_rank.meta_key='_nd_quality') ";
 // 3.1.26: tin chất lượng cao được cộng tối đa 7 ngày "độ mới" (100 điểm = 7 ngày) → tin tốt nổi lên mà không cần trả tiền.
 // 3.1.35: paying members rank above free listings of similar freshness (Khởi đầu +7, Chuyên nghiệp +14, Văn phòng +21 ngày "độ mới").
 $clauses['join'].=" LEFT JOIN {$wpdb->usermeta} nd_tier_u ON ({$wpdb->posts}.post_author=nd_tier_u.user_id AND nd_tier_u.meta_key='_ndvn_tier_until') LEFT JOIN {$wpdb->usermeta} nd_tier_k ON ({$wpdb->posts}.post_author=nd_tier_k.user_id AND nd_tier_k.meta_key='_ndvn_tier') ";
 $member="(CASE WHEN CAST(nd_tier_u.meta_value AS UNSIGNED) > ".(int)$now." THEN (CASE nd_tier_k.meta_value WHEN 'office' THEN 21 WHEN 'pro' THEN 14 WHEN 'start' THEN 7 ELSE 0 END) ELSE 0 END)*86400";
 $fresh="(GREATEST(COALESCE(UNIX_TIMESTAMP({$wpdb->posts}.post_date_gmt),0),COALESCE(CAST(nd_refresh_rank.meta_value AS UNSIGNED),0))+LEAST(100,COALESCE(CAST(nd_quality_rank.meta_value AS UNSIGNED),0))*6048+".$member.")";
 $clauses['orderby']=$boost." DESC, ".$vip." DESC, ".$fresh." DESC, {$wpdb->posts}.ID DESC";
 return $clauses;
},20,2);

function nd_category_icon($name){$paths=['house'=>'<path d="m3 10 9-7 9 7v10h-6v-6H9v6H3z"/>','apartment'=>'<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2m3 0h2M9 11h2m3 0h2M9 15h2m3 0h2M11 21v-4h3v4"/>','store'=>'<path d="M3 10 5 4h14l2 6M3 10h18v11H3zM7 21v-7h6v7M4 10c0 3 4 3 4 0 0 3 4 3 4 0 0 3 4 3 4 0 0 3 4 3 4 0"/>','land'=>'<path d="m3 18 5-3 4 2 5-5 4 3v6H3zM12 17V4m0 7c-4 0-5-3-5-5 4 0 5 2 5 5Zm0-2c0-4 2-5 5-5 0 4-2 5-5 5Z"/>','villa'=>'<path d="m2 12 10-9 10 9M5 10v11h14V10M9 21v-7h6v7M18 7V4h3v6"/>','office'=>'<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M8 7h2m4 0h2M8 11h2m4 0h2M8 15h2m4 0h2M10 21v-4h4v4"/>'];return '<svg width="20" height="20" class="nd-category-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$name]??$paths['house']).'</svg>'; }

/** App-style frontend: the WordPress admin bar remains available in wp-admin. */
add_filter('show_admin_bar', function($show){
    if (is_admin()) return $show;
    return false;
}, 100);
add_action('wp_enqueue_scripts', function(){
    wp_enqueue_script('nd-app-nav', get_template_directory_uri().'/app-nav.js', [], '1.10.0', true);
}, 20);

// Interactive property gallery: loaded only on public property detail pages.
add_action('wp_enqueue_scripts', function(){
 if(is_singular('nd_property')) wp_enqueue_script('nd-property-gallery', get_template_directory_uri().'/property-gallery.js', [], (string)filemtime(get_template_directory().'/property-gallery.js'), true);
});

// Detail behavior only on real estate posts. File mtime prevents stale browser cache.
add_action('wp_enqueue_scripts', function () {
 if (!is_singular('nd_property')) return;
 $file = get_template_directory().'/property-detail.js';
 if (is_readable($file)) wp_enqueue_script('nd-property-detail',get_template_directory_uri().'/property-detail.js',[],(string)filemtime($file),true);
});

/* 3.1.21 – 12 tin/trang (khít lưới 3 cột) & tiêu đề trang danh sách theo bộ lọc. */
add_action('pre_get_posts',function($q){if(!is_admin()&&$q->is_main_query()&&$q->is_post_type_archive('nd_property'))$q->set('posts_per_page',12);},99);
function ndvn_archive_heading(){
 if(class_exists('NDVN_Buyer_Tools')&&method_exists('NDVN_Buyer_Tools','poster')&&($pu=NDVN_Buyer_Tools::poster()))return 'Tin đăng của '.NDVN_Buyer_Tools::poster_name($pu);
 $g=function($k,$tax){$v=isset($_GET[$k])&&is_scalar($_GET[$k])?sanitize_title(wp_unslash($_GET[$k])):'';if($v==='')return null;$t=get_term_by('slug',$v,$tax);if(!$t&&is_numeric($v))$t=get_term((int)$v,$tax);return ($t&&!is_wp_error($t))?$t:null;};
 $tx=$g('nd_transaction','nd_transaction');$ty=$g('nd_type','nd_type');$lo=$g('nd_location','nd_location');$wa=$g('nd_ward','nd_location');
 if(!$tx&&!$ty&&!$lo&&!$wa)return 'Nhà đất đang giao dịch';
 $h=($tx?$tx->name.' ':'Mua bán & cho thuê ').($ty?mb_strtolower($ty->name):'nhà đất');
 $place=$wa?(function_exists('ndvn_seo_loc_full_name')?ndvn_seo_loc_full_name($wa):$wa->name.($lo?', '.$lo->name:'')):($lo?$lo->name:'');
 return trim($h.($place!==''?' tại '.$place:''));
}

/** 3.1.25: nhãn bộ lọc đang áp dụng (bấm × để bỏ từng điều kiện) + lối tắt. */
function ndvn_active_filters(){
 $arch=get_post_type_archive_link('nd_property')?:home_url('/');$all=[];
 foreach(['s','nd_transaction','nd_type','nd_location','nd_ward','nd_price_min','nd_price_max','nd_area_min','nd_bedrooms_min','nd_bathrooms_min','nd_order'] as $k)if(isset($_GET[$k])&&is_scalar($_GET[$k])&&trim((string)$_GET[$k])!=='')$all[$k]=sanitize_text_field(wp_unslash($_GET[$k]));
 $term=function($v,$tax){$t=get_term_by('slug',sanitize_title($v),$tax);return ($t&&!is_wp_error($t))?$t->name:$v;};
 $price=function($v){$n=function_exists('nd24_price_vnd')?nd24_price_vnd($v):null;return $n?nd_money_format($n):$v;};
 $lab=['s'=>function($v){return '“'.$v.'”';},'nd_transaction'=>function($v)use($term){return $term($v,'nd_transaction');},'nd_type'=>function($v)use($term){return $term($v,'nd_type');},'nd_location'=>function($v)use($term){return $term($v,'nd_location');},'nd_ward'=>function($v)use($term){return $term($v,'nd_location');},
  'nd_price_min'=>function($v)use($price){return 'Từ '.$price($v);},'nd_price_max'=>function($v)use($price){return 'Đến '.$price($v);},'nd_area_min'=>function($v){return 'Từ '.$v.' m²';},'nd_bedrooms_min'=>function($v){return $v.'+ phòng ngủ';},'nd_bathrooms_min'=>function($v){return $v.'+ phòng tắm';},'nd_order'=>function($v){return ['price_asc'=>'Giá thấp trước','price_desc'=>'Giá cao trước'][$v]??'';}];
 $chips='';foreach($all as $k=>$v){$t=$lab[$k]($v);if($t==='')continue;$rest=$all;unset($rest[$k]);if($k==='nd_location')unset($rest['nd_ward']);$chips.='<a class="nd-fchip" href="'.esc_url(add_query_arg($rest,$arch)).'" title="Bỏ điều kiện này">'.esc_html($t).'<span aria-hidden="true">×</span></a>';}
 $links='<a href="'.esc_url(home_url('/gan-toi/?locate=1')).'">📍 Gần tôi</a>'.(ndvn_map_on()?'<a href="'.esc_url(home_url('/ban-do-nha-dat/')).'">🗺 Bản đồ</a>':'').'<a href="'.esc_url(home_url('/dang-nhu-cau/')).'">📝 Đăng nhu cầu</a>';
 return '<div class="nd-filterbar">'.($chips?'<div class="nd-fchips">'.$chips.'<a class="nd-fclear" href="'.esc_url($arch).'">Xóa lọc</a></div>':'<div></div>').'<nav class="nd-flinks" aria-label="Lối tắt">'.$links.'</nav></div>';
}


/** 3.1.28: show what the smart search understood ("Đang tìm: Bán · Khu vực Tam Long · Giá dưới 2 tỷ"). */
function ndvn_search_understood(){
 $i=$GLOBALS['nd_search_intent']??null;if(!$i||empty($i['understood']))return class_exists('NDVN_Buyer_Tools')?NDVN_Buyer_Tools::save_button():'';
 $o='<div class="nd-understood" role="status"><span class="nd-understood-h">🔎 Đang tìm:</span>';
 foreach($i['understood'] as $x)$o.='<span class="nd-understood-c">'.esc_html($x).'</span>';
 return $o.'</div>'.(class_exists('NDVN_Buyer_Tools')?NDVN_Buyer_Tools::save_button():'');
}
add_action('wp_head',function(){if(!is_search()&&!is_post_type_archive('nd_property'))return;echo '<style>.nd-understood{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin:10px 0 14px;font-size:14px}.nd-understood-h{font-weight:700;color:#0f3d3e}.nd-understood-c{background:#e8f5f1;color:#0f5c4d;border-radius:999px;padding:4px 10px;font-weight:600}</style>';},99);

/** 3.1.30: no exact match → relax conditions step by step and show close alternatives. */
function ndvn_search_fallback(){
 $i=$GLOBALS['nd_search_intent']??null;
 $cta='<p class="nd-fb-cta">Chưa thấy căn ưng ý? <a href="'.esc_url(home_url('/dang-nhu-cau/')).'">📝 Đăng nhu cầu</a> để môi giới gửi tin phù hợp cho bạn.</p>';
 if(!$i)return '<p>Không có kết quả phù hợp.</p>'.$cta;
 $tx=$i['transaction']?[['taxonomy'=>'nd_transaction','field'=>'slug','terms'=>[$i['transaction']]]]:[];
 $kwRest=trim((string)($i['rest']??''));$loc=$i['location']!==''?'"'.$i['location'].'"':'';$soft=$i['soft_type']!==''?'"'.$i['soft_type'].'"':'';
 $steps=[];
 if($soft!==''&&$loc!=='')$steps[]=[trim($soft.' '.$loc),'cùng loại, cùng khu vực (bỏ điều kiện giá/diện tích)'];
 if($loc!=='')$steps[]=[trim($kwRest.' '.$loc),'cùng khu vực'];
 if($loc!==''&&$kwRest!=='')$steps[]=[$loc,'cùng khu vực'];
 if($soft!=='')$steps[]=[$kwRest,'cùng loại, khu vực khác',$i['soft_slug']??''];
 if($kwRest!==''&&!$loc&&!$soft)$steps[]=[$kwRest,'gần với từ khóa'];
 foreach($steps as $st){
  $tq=$tx;if(!empty($st[2])){if(!term_exists($st[2],'nd_type'))continue;$tq[]=['taxonomy'=>'nd_type','field'=>'slug','terms'=>[$st[2]]];}
  $args=['post_type'=>'nd_property','post_status'=>'publish','tax_query'=>$tq,'posts_per_page'=>6,'no_found_rows'=>true,'ignore_sticky_posts'=>true];if($st[0]!==''){$args['s']=$st[0];$args['nd_smart_search']=1;}
  $q=new WP_Query($args);
  if($q->have_posts()){
   ob_start();echo '<div class="nd-fb"><p class="nd-fb-h">Chưa có tin khớp hoàn toàn. Tin <b>'.esc_html($st[1]).'</b> bạn có thể quan tâm:</p><div class="nd-grid nd-results">';
   while($q->have_posts()){$q->the_post();nd_card();}wp_reset_postdata();
   echo '</div>'.$cta.'</div>';return ob_get_clean();
  }
 }
 return '<p>Chưa có tin phù hợp với yêu cầu này.</p>'.$cta;
}
add_action('wp_head',function(){if(!is_search()&&!is_post_type_archive('nd_property'))return;echo '<style>.nd-fb-h{font-size:15px;margin:4px 0 12px;color:#334}.nd-fb-cta{margin:16px 0;padding:12px 14px;background:#fff7ed;border-radius:12px;font-size:15px}.nd-fb-cta a{font-weight:700;color:#ea580c}</style>';},99);
