<?php
/**
 * NHADATVN SEO (theme 3.1.13): title, meta description, canonical, robots, Open Graph, JSON-LD.
 * Tự tắt khi có Yoast / Rank Math / AIOSEO để không xuất trùng thẻ.
 * Trang chi tiết tin/dự án và trang môi giới đã có description + JSON-LD từ plugin Core, nên ở đây chỉ bổ sung phần còn thiếu.
 */
if(!defined('ABSPATH'))exit;

function ndvn_seo_plugin_active(){return defined('WPSEO_VERSION')||defined('RANK_MATH_VERSION')||defined('AIOSEO_VERSION')||defined('SEOPRESS_VERSION');}
function ndvn_seo_brand(){return 'NHADATVN.VN';}

/** Bộ lọc được phép index (trang danh mục): loại, nhu cầu, tỉnh, phường. Còn lại (giá, diện tích, từ khóa, sắp xếp) => noindex. */
function ndvn_seo_archive_filters(){
 $out=[];
 foreach(['nd_transaction','nd_type','nd_location','nd_ward'] as $k){
  if(!empty($_GET[$k])&&is_scalar($_GET[$k]))$out[$k]=sanitize_title(wp_unslash($_GET[$k]));
 }
 return $out;
}
function ndvn_seo_has_noindex_params(){
 foreach(['s','nd_price_min','nd_price_max','nd_area_min','nd_bedrooms_min','nd_bathrooms_min','nd_order','nd_usage'] as $k){
  if(isset($_GET[$k])&&is_scalar($_GET[$k])&&trim((string)$_GET[$k])!==''&&!($k==='nd_order'&&$_GET[$k]==='newest'))return true;
 }
 return false;
}
function ndvn_seo_term_name($tax,$slug){
 if($tax==='nd_ward')$tax='nd_location';
 $t=$slug?get_term_by('slug',$slug,$tax):null;
 return ($t&&!is_wp_error($t))?$t->name:'';
}
/** 3.3.18 (phiếu 26/12 Các tỉnh): tên khu vực kèm tỉnh/thành, VD "Phường Tân An, Cần Thơ"; trang tỉnh giữ nguyên tên. */
function ndvn_seo_loc_full_name($t){
 if(!$t||is_wp_error($t)||empty($t->name))return '';
 $p=(int)$t->parent?get_term((int)$t->parent,'nd_location'):null;
 return $t->name.(($p&&!is_wp_error($p)&&!empty($p->name))?', '.$p->name:'');
}
/** VD: "Bán đất nền tại Phường Tam Long, Hồ Chí Minh". */
function ndvn_seo_archive_heading(){
 $f=ndvn_seo_archive_filters();
 $tx=isset($f['nd_transaction'])?ndvn_seo_term_name('nd_transaction',$f['nd_transaction']):'';
 $ty=isset($f['nd_type'])?ndvn_seo_term_name('nd_type',$f['nd_type']):'';
 $wt=isset($f['nd_ward'])?get_term_by('slug',$f['nd_ward'],'nd_location'):null;
 $where=array_filter([$wt?ndvn_seo_loc_full_name($wt):(isset($f['nd_location'])?ndvn_seo_term_name('nd_location',$f['nd_location']):'')]);
 $what=trim(($tx?:'Mua bán, cho thuê').' '.($ty?mb_strtolower($ty,'UTF-8'):'nhà đất'));
 return $what.($where?' tại '.implode(', ',$where):' toàn quốc');
}

add_filter('document_title_parts',function($parts){
 if(ndvn_seo_plugin_active())return $parts;
 if(is_front_page()){$parts['title']='Mua bán, cho thuê nhà đất chính chủ, giá tốt';$parts['site']=ndvn_seo_brand();unset($parts['tagline']);return $parts;}
 if(is_post_type_archive('nd_property')){
  $parts['title']=ndvn_seo_archive_heading();
  $paged=max(1,(int)get_query_var('paged'));if($paged>1)$parts['page']='Trang '.$paged;
 }
 if(is_tax('nd_location')&&($lt=get_queried_object())&&!empty($lt->name))$parts['title']='Nhà đất '.ndvn_seo_loc_full_name($lt).' – mua bán, cho thuê chính chủ';
 if(is_singular('nd_property')&&function_exists('nd_price')){
  $id=get_queried_object_id();$price=nd_price($id);
  if($price&&$price!=='Liên hệ')$parts['title'].=' – '.$price;
 }
 $parts['site']=ndvn_seo_brand();
 return $parts;
},20);
add_filter('document_title_separator',function(){return '|';});

function ndvn_seo_canonical(){
 if(is_front_page())return home_url('/');
 if(is_post_type_archive('nd_property')){
  $base=get_post_type_archive_link('nd_property');$paged=max(1,(int)get_query_var('paged'));
  if($paged>1)$base=trailingslashit($base).'page/'.$paged.'/';
  $f=ndvn_seo_archive_filters();
  if(!empty($f['nd_ward']))unset($f['nd_location']); // 3.3.18: phường đã xác định tỉnh → một địa chỉ chuẩn duy nhất, đúng URL trong sitemap khu vực.
  return add_query_arg($f,$base);
 }
 if(is_post_type_archive())return get_post_type_archive_link(get_query_var('post_type'));
 if(is_tax('nd_location')&&max(1,(int)get_query_var('paged'))===1){$u=ndvn_seo_loc_archive_url(get_queried_object());if($u)return $u;}
 if(is_tax()||is_category()||is_tag()){$l=get_term_link(get_queried_object());return is_wp_error($l)?'':$l;}
 return '';
}

function ndvn_seo_description(){
 if(is_front_page())return 'NHADATVN.VN – kênh mua bán, cho thuê nhà đất trên toàn quốc: nhà riêng, căn hộ, đất nền, nhà mặt phố, mặt bằng. Lọc theo tỉnh, phường, giá, diện tích; xem bản đồ và giá thị trường.';
 if(is_post_type_archive('nd_property')){
  global $wp_query;$n=(int)($wp_query->found_posts??0);
  return ndvn_seo_archive_heading().': '.($n?$n.' tin đăng ':'tin đăng ').'mới nhất, giá và diện tích rõ ràng, ảnh thực tế, liên hệ nhanh trên NHADATVN.VN.';
 }
 if(is_tax('nd_location')&&($lt=get_queried_object())){global $wp_query;$n=(int)($wp_query->found_posts??0);$old=ndvn_seo_loc_old_names($lt);
  return 'Nhà đất '.ndvn_seo_loc_full_name($lt).($old?' ('.$old.')':'').': '.($n?$n.' tin mua bán, cho thuê đang rao':'chưa có tin đang rao').', giá và diện tích rõ ràng, ảnh thực tế. Đăng tin miễn phí trên NHADATVN.VN.';}
 if(is_tax()||is_category()||is_tag()){$t=get_queried_object();$d=$t?wp_strip_all_tags(term_description($t)):'';return $d?:($t?'Tin '.$t->name.' mới nhất trên NHADATVN.VN.':'');}
 // Trang chỉ có shortcode (không có chữ) → mô tả riêng thay vì lặp lại tiêu đề.
 if(is_page('thi-truong-bat-dong-san'))return 'Giá thị trường nhà đất tham khảo theo tỉnh, phường và loại bất động sản: giá chào bán, giá thuê tính từ tin đăng công khai trên NHADATVN.VN, xem giá quanh vị trí của bạn.';
 if(is_singular(['page','post'])){$id=get_queried_object_id();$p=get_post($id);if(!$p)return '';$t=has_excerpt($id)?get_the_excerpt($id):wp_strip_all_tags(strip_shortcodes($p->post_content));$t=trim(preg_replace('/\s+/u',' ',$t));return $t?wp_trim_words($t,30,'…'):get_the_title($id).' – NHADATVN.VN';}
 return '';
}

function ndvn_seo_image(){
 if(is_singular()){$u=get_the_post_thumbnail_url(get_queried_object_id(),'large');if($u)return $u;}
 // 3.3.12 Trang khu vực / loại nhà đất / danh sách: dùng ảnh tin mới nhất có ảnh (không dùng logo – Facebook cắt logo ngang thành "ADA").
 if(is_tax(['nd_location','nd_type','nd_transaction'])||is_post_type_archive('nd_property')){
  $q=['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','no_found_rows'=>true,'meta_key'=>'_thumbnail_id','orderby'=>'date','order'=>'DESC'];
  if(is_post_type_archive('nd_property')){ // 3.3.18: trang lọc dùng ảnh tin đúng khu vực/loại đang lọc (trước đây lấy tin mới nhất toàn web).
   $f=ndvn_seo_archive_filters();if(!empty($f['nd_ward']))unset($f['nd_location']);$tq=[];
   foreach($f as $k=>$v)$tq[]=['taxonomy'=>$k==='nd_ward'?'nd_location':$k,'field'=>'slug','terms'=>$v,'include_children'=>true];
   if($tq)$q['tax_query']=$tq;
  }elseif(is_tax()){$t=get_queried_object();if($t&&!empty($t->taxonomy))$q['tax_query']=[['taxonomy'=>$t->taxonomy,'field'=>'term_id','terms'=>(int)$t->term_id,'include_children'=>true]];}
  $k='ndvn_ogimg_'.md5(wp_json_encode($q));$u=get_transient($k);
  if($u===false){$ids=get_posts($q);$u=$ids?(string)get_the_post_thumbnail_url($ids[0],'large'):'';set_transient($k,$u,6*HOUR_IN_SECONDS);}
  if($u)return $u;
 }
 return get_template_directory_uri().'/og-default.jpg';
}

/** Robots: noindex cho kết quả lọc giá/từ khóa/sắp xếp, trang tài khoản và trang quản lý. */
add_filter('wp_robots',function($robots){
 if(ndvn_seo_plugin_active())return $robots;
 $private=['dang-nhap','dang-ky','tai-khoan','quan-ly-moi-gioi','tin-cua-toi','dieu-hanh','thong-bao','tin-yeu-thich','nhu-cau-cua-toi','quyen-loi-cua-toi','luot-day-cua-toi','sua-tin','dang-tin','du-an-cua-toi','khach-dang-tim','sample-page','chu-nha-cua-toi','don-dich-vu-cua-toi','khach-mua-cua-toi','thong-ke-tin','don-vip-cua-toi','xac-thuc-tin','ho-so-moi-gioi','quan-ly-nha-tro','goi-moi-gioi-cua-toi','don-quang-ba-cua-toi','doi-tac-dich-vu-cua-toi','dang-dich-vu','mua-luot-day-tin','dang-ky-vip','dang-ky-goi-moi-gioi','trang-mau','tin-nhan','tim-kiem-da-luu','dang-nhieu-tin'];
 if(is_404()||(is_post_type_archive('nd_property')&&(ndvn_seo_has_noindex_params()||(ndvn_seo_archive_filters()&&!(int)($GLOBALS['wp_query']->found_posts??0))))||is_search()||(is_tax('nd_location')&&!(int)($GLOBALS['wp_query']->found_posts??0))||(is_page()&&is_page($private))){
  $robots['noindex']=true;$robots['follow']=true;unset($robots['max-image-preview']);
 }else{$robots['max-image-preview']='large';}
 return $robots;
});

add_action('wp_head',function(){
 if(ndvn_seo_plugin_active())return;
 $canonical=ndvn_seo_canonical();
 if($canonical)echo '<link rel="canonical" href="'.esc_url($canonical).'">'."\n";
 // Core đã in description cho tin, dự án và trang môi giới.
 $core_handles=is_singular(['nd_property','nd_project'])||(is_page('moi-gioi')&&!empty($_GET['agent']));
 $desc=(string)apply_filters('ndvn_seo_description',$core_handles?'':ndvn_seo_description()); // 3.3.20: trang ảo (VD bảng giá đất) tự đặt mô tả
 if($desc)echo '<meta name="description" content="'.esc_attr($desc).'">'."\n";
 $title=wp_get_document_title();
 $url=(string)apply_filters('ndvn_seo_og_url',$canonical?:(is_singular()?get_permalink(get_queried_object_id()):home_url(add_query_arg([]))));
 $ogdesc=$desc?:(is_singular()?wp_trim_words(wp_strip_all_tags(get_the_excerpt(get_queried_object_id())),30,'…'):'');
 $tags=['og:locale'=>'vi_VN','og:site_name'=>ndvn_seo_brand(),'og:type'=>is_singular(['nd_property','nd_project','post'])?'article':'website','og:title'=>$title,'og:description'=>$ogdesc,'og:url'=>$url,'og:image'=>ndvn_seo_image()];
 foreach($tags as $k=>$v)if($v!=='')echo '<meta property="'.esc_attr($k).'" content="'.esc_attr($v).'">'."\n";
 if(substr($tags['og:image'],-15)==='/og-default.jpg')echo '<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">'."\n";
 echo '<meta name="twitter:card" content="summary_large_image">'."\n";

 $graph=[];
 if(is_front_page()){
  $graph[]=['@type'=>'Organization','@id'=>home_url('/#org'),'name'=>ndvn_seo_brand(),'url'=>home_url('/'),'logo'=>get_template_directory_uri().'/nhadatvn-logo.png'];
  $graph[]=['@type'=>'WebSite','@id'=>home_url('/#website'),'url'=>home_url('/'),'name'=>ndvn_seo_brand(),'inLanguage'=>'vi','publisher'=>['@id'=>home_url('/#org')],
   'potentialAction'=>['@type'=>'SearchAction','target'=>['@type'=>'EntryPoint','urlTemplate'=>add_query_arg(['post_type'=>'nd_property'],get_post_type_archive_link('nd_property')?:home_url('/nha-dat/')).'&s={search_term_string}'],'query-input'=>'required name=search_term_string']];
 }
 if(is_singular('nd_property')){
  $id=get_queried_object_id();$crumbs=[['Trang chủ',home_url('/')],['Nhà đất',get_post_type_archive_link('nd_property')]];
  $terms=get_the_terms($id,'nd_location');
  if($terms&&!is_wp_error($terms)){foreach($terms as $t)if((int)$t->parent===0){$crumbs[]=[$t->name,add_query_arg('nd_location',$t->slug,get_post_type_archive_link('nd_property'))];break;}}
  $crumbs[]=[get_the_title($id),get_permalink($id)];
  $items=[];foreach($crumbs as $i=>$c)$items[]=['@type'=>'ListItem','position'=>$i+1,'name'=>$c[0],'item'=>$c[1]];
  $graph[]=['@type'=>'BreadcrumbList','itemListElement'=>$items];
 }
 if(is_post_type_archive('nd_property')&&have_posts()){
  global $wp_query;$items=[];$i=0;
  foreach($wp_query->posts as $p){if(++$i>20)break;$items[]=['@type'=>'ListItem','position'=>$i,'url'=>get_permalink($p)];}
  if($items)$graph[]=['@type'=>'ItemList','name'=>ndvn_seo_archive_heading(),'itemListElement'=>$items];
 }
 if($graph)echo '<script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@graph'=>$graph],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";
},4);

/** Sitemap: bỏ sitemap người dùng (lộ tên đăng nhập), giữ tin đăng, dự án, trang. */
add_filter('wp_sitemaps_add_provider',function($provider,$name){return $name==='users'?false:$provider;},10,2);
add_filter('wp_sitemaps_post_types',function($types){unset($types['attachment']);return $types;});
add_filter('wp_sitemaps_taxonomies',function($t){return array_intersect_key($t,array_flip(['category']));});
add_filter('wp_sitemaps_posts_query_args',function($args,$post_type){
 if($post_type==='page'){
  $ids=[];foreach(['dang-nhap','dang-ky','tai-khoan','quan-ly-moi-gioi','tin-cua-toi','dieu-hanh','thong-bao','tin-yeu-thich','nhu-cau-cua-toi','quyen-loi-cua-toi','luot-day-cua-toi','sua-tin','dang-tin','du-an-cua-toi','khach-dang-tim','sample-page','chu-nha-cua-toi','don-dich-vu-cua-toi','khach-mua-cua-toi','thong-ke-tin','don-vip-cua-toi','xac-thuc-tin','ho-so-moi-gioi','quan-ly-nha-tro','goi-moi-gioi-cua-toi','don-quang-ba-cua-toi','doi-tac-dich-vu-cua-toi','dang-dich-vu','dang-du-an','mua-luot-day-tin','dang-ky-vip','dang-ky-goi-moi-gioi','trang-mau','tin-nhan','tim-kiem-da-luu','dang-nhieu-tin'] as $slug){$p=get_page_by_path($slug);if($p)$ids[]=$p->ID;}if(function_exists('ndvn_map_on')&&!ndvn_map_on()){$p=get_page_by_path('ban-do-nha-dat');if($p)$ids[]=$p->ID;}
  if($ids)$args['post__not_in']=array_merge($args['post__not_in']??[],$ids);
 }
 return $args;
},10,2);

/* 3.3.7 – Sitemap "khu vực": trang danh sách theo tỉnh/phường × nhu cầu × loại có tin thật, để Google tìm thấy nhanh các trang khớp từ khóa ngách ("bán đất Tam Long"…). */
function ndvn_area_sitemap_urls(){
 $c=get_transient('ndvn_area_sm');if(is_array($c))return $c;
 $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','numberposts'=>5000,'fields'=>'ids','no_found_rows'=>true]);
 $base=home_url('/nha-dat/');$n=[];$mod=[];
 $add=function($args,$t)use(&$n,&$mod,$base){$u=add_query_arg($args,$base);$n[$u]=($n[$u]??0)+1;if($t>($mod[$u]??0))$mod[$u]=$t;};
 foreach($ids as $id){
  $t=(int)get_post_modified_time('U',true,$id);
  $locs=get_the_terms($id,'nd_location');$prov='';$ward='';
  if($locs&&!is_wp_error($locs))foreach($locs as $l){if((int)$l->parent===0)$prov=$l->slug;else $ward=$l->slug;}
  $tx=get_the_terms($id,'nd_transaction');$tx=($tx&&!is_wp_error($tx))?$tx[0]->slug:'';
  $ty=get_the_terms($id,'nd_type');$ty=($ty&&!is_wp_error($ty))?$ty[0]->slug:'';
  foreach(array_filter(['nd_location'=>$prov,'nd_ward'=>$ward]) as $k=>$v){
   $add([$k=>$v],$t);
   if($tx){$add(['nd_transaction'=>$tx,$k=>$v],$t);if($ty)$add(['nd_transaction'=>$tx,'nd_type'=>$ty,$k=>$v],$t);}
  }
  if($tx&&$ty)$add(['nd_transaction'=>$tx,'nd_type'=>$ty],$t);
 }
 $out=[];arsort($n);
 foreach($n as $u=>$k)if($k>=2)$out[]=['loc'=>$u,'lastmod'=>gmdate('c',$mod[$u])];
 $out=array_slice($out,0,2000);set_transient('ndvn_area_sm',$out,6*HOUR_IN_SECONDS);return $out;
}
add_action('save_post_nd_property',function(){delete_transient('ndvn_area_sm');});
add_action('init',function(){
 if(ndvn_seo_plugin_active()||!class_exists('WP_Sitemaps_Provider')||!function_exists('wp_register_sitemap_provider'))return;
 if(!class_exists('NDVN_Area_Sitemap')){
  final class NDVN_Area_Sitemap extends WP_Sitemaps_Provider{
   public function __construct(){$this->name='khuvuc';$this->object_type='khuvuc';}
   public function get_url_list($page_num,$object_subtype=''){return $page_num==1?ndvn_area_sitemap_urls():[];}
   public function get_max_num_pages($object_subtype=''){return ndvn_area_sitemap_urls()?1:0;}
  }
 }
 wp_register_sitemap_provider('khuvuc',new NDVN_Area_Sitemap());
},20);

/* 3.3.13 – Trang khu vực /nd_location/…/ (phiếu 12/12 phòng Các tỉnh): tiêu đề "Nhà đất {Tỉnh} – …", mô tả có số tin + tên cũ sau sáp nhập,
   canonical về trang danh sách lọc /nha-dat/?nd_location=… (hoặc ?nd_ward=…) – đúng URL đang có trong sitemap, tránh 2 trang trùng nội dung. */
function ndvn_seo_loc_archive_url($t){
 if(!$t||is_wp_error($t)||empty($t->slug))return '';
 $base=get_post_type_archive_link('nd_property')?:home_url('/nha-dat/');
 return add_query_arg(((int)$t->parent===0?'nd_location':'nd_ward'),$t->slug,$base);
}
/** Tên tỉnh cũ đã nhập vào tỉnh mới từ 01/07/2025. */
function ndvn_seo_loc_old_names($t){
 if(!$t||is_wp_error($t)||(int)$t->parent!==0)return ''; // chỉ trang tỉnh; phường/xã không ghi kèm để tránh hiểu sai
 $map=['ho-chi-minh'=>'Bình Dương, Bà Rịa – Vũng Tàu','da-nang'=>'Quảng Nam','khanh-hoa'=>'Ninh Thuận','dong-nai'=>'Bình Phước','tay-ninh'=>'Long An','can-tho'=>'Sóc Trăng, Hậu Giang','hai-phong'=>'Hải Dương','lam-dong'=>'Đắk Nông, Bình Thuận','dak-lak'=>'Phú Yên','gia-lai'=>'Bình Định','quang-ngai'=>'Kon Tum','an-giang'=>'Kiên Giang','vinh-long'=>'Bến Tre, Trà Vinh','dong-thap'=>'Tiền Giang','ca-mau'=>'Bạc Liêu','bac-ninh'=>'Bắc Giang','hung-yen'=>'Thái Bình','ninh-binh'=>'Hà Nam, Nam Định','thai-nguyen'=>'Bắc Kạn','phu-tho'=>'Vĩnh Phúc, Hòa Bình','quang-tri'=>'Quảng Bình','lao-cai'=>'Yên Bái','tuyen-quang'=>'Hà Giang'];
 $k=sanitize_title(remove_accents(str_replace(['Đ','đ'],['D','d'],$t->name)));$k=preg_replace('/^(tinh|thanh-pho|tp)-/','',$k);
 return isset($map[$k])?'gồm '.$map[$k].' cũ':'';
}


/* 3.3.14 – Phiếu 12/12 (Các tỉnh): đoạn giới thiệu ngắn trên trang tỉnh /nha-dat/?nd_location=… (chỉ khi lọc đúng 1 tỉnh, trang 1, có tin):
   tên tỉnh cũ sau sáp nhập, số tin đang rao, link đăng tin miễn phí. Không tạo trang mới. */
function ndvn_seo_province_intro(){
 if(!is_post_type_archive('nd_property')||ndvn_seo_has_noindex_params()||max(1,(int)get_query_var('paged'))>1)return '';
 $f=ndvn_seo_archive_filters();
 if(array_keys($f)!==['nd_location'])return '';
 $t=get_term_by('slug',$f['nd_location'],'nd_location');
 if(!$t||is_wp_error($t)||(int)$t->parent!==0)return '';
 $n=(int)($GLOBALS['wp_query']->found_posts??0);if(!$n)return '';
 $old=ndvn_seo_loc_old_names($t);
 $txt='Nhà đất '.$t->name.($old?' ('.$old.' sau sáp nhập 01/07/2025)':'').': hiện có '.$n.' tin mua bán, cho thuê đang rao trên NHADATVN.VN, giá và diện tích rõ ràng, ảnh thực tế. Chủ nhà, môi giới ở '.$t->name.' có thể ';
 return '<p class="nd-loc-intro">'.esc_html($txt).'<a href="'.esc_url(home_url('/dang-tin/')).'">đăng tin miễn phí</a>, tin không hết hạn.</p>';
}
