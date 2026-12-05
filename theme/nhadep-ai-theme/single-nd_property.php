<?php get_header(); while(have_posts()){the_post();$id=get_the_ID();$area=get_post_meta($id,'_nd_area',true);$address=get_post_meta($id,'_nd_address',true);$loc=function_exists('nd_location_label')?nd_location_label($id,''):'';?><div class="nd-container nd-section"><div class="nd-breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Trang chủ</a> / <a href="<?php echo esc_url(get_post_type_archive_link('nd_property')); ?>">Nhà đất</a></div><div class="nd-detail-layout"><article><?php
$gallery_ids = get_post_meta($id, '_nd_gallery', true);
$photo_ids = [];
$featured_id = (int) get_post_thumbnail_id($id);
if ($featured_id) $photo_ids[] = $featured_id;
if (is_array($gallery_ids)) {
    foreach ($gallery_ids as $attachment_id) {
        $attachment_id = absint($attachment_id);
        if ($attachment_id && !in_array($attachment_id, $photo_ids, true)) $photo_ids[] = $attachment_id;
    }
}
$photos = [];
foreach ($photo_ids as $attachment_id) {
    $large = wp_get_attachment_image_url($attachment_id, 'large');
    $full = wp_get_attachment_image_url($attachment_id, '1536x1536') ?: wp_get_attachment_image_url($attachment_id, 'full');
    $thumb = wp_get_attachment_image_url($attachment_id, 'medium');
    if (!$large || !$full) continue;
    $photos[] = ['large'=>$large, 'full'=>$full, 'thumb'=>$thumb ?: $large, 'alt'=>get_post_meta($attachment_id,'_wp_attachment_image_alt',true) ?: get_the_title($id)];
}
if ($photos): ?>
<div class="nd-photo-viewer" data-nd-photo-viewer>
  <div class="nd-photo-stage">
    <button type="button" class="nd-photo-main" data-nd-open-photo aria-label="Xem ảnh lớn">
      <img data-nd-main-photo src="<?php echo esc_url($photos[0]['large']); ?>" alt="<?php echo esc_attr($photos[0]['alt']); ?>" loading="eager" decoding="async">
    </button>
    <?php if(count($photos)>1): ?>
    <button type="button" class="nd-photo-arrow nd-photo-prev" data-nd-prev aria-label="Ảnh trước">&#10094;</button>
    <button type="button" class="nd-photo-arrow nd-photo-next" data-nd-next aria-label="Ảnh tiếp theo">&#10095;</button>
    <span class="nd-photo-counter" data-nd-photo-counter>1 / <?php echo count($photos); ?></span>
    <?php endif; ?>
    <button type="button" class="nd-photo-expand" data-nd-open-photo aria-label="Mở ảnh toàn màn hình">⛶</button>
  </div>
  <?php if(count($photos)>1): ?>
  <div class="nd-photo-thumbs" aria-label="Chọn hình ảnh">
    <?php foreach($photos as $index=>$photo): ?>
    <button type="button" class="nd-photo-thumb<?php echo $index===0?' is-active':''; ?>" data-nd-photo-index="<?php echo esc_attr($index); ?>" aria-label="Xem ảnh <?php echo esc_attr($index+1); ?>" aria-pressed="<?php echo $index===0?'true':'false'; ?>">
      <img src="<?php echo esc_url($photo['thumb']); ?>" alt="" loading="lazy">
    </button>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <script type="application/json" class="nd-photo-data"><?php echo wp_json_encode($photos, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
</div>
<?php else: ?><div class="nd-detail-image"><div class="nd-placeholder">⌂</div></div><?php endif; ?>
<?php
$public_phone = trim((string) get_post_meta($id, '_nd_phone', true));
$phone_digits = preg_replace('/[^0-9+]/', '', $public_phone);
$phone_ok = (bool) preg_match('/^(?:\+84|0)[0-9]{9,10}$/', $phone_digits);
$zalo_number = $phone_ok ? preg_replace('/^\+84/', '0', $phone_digits) : '';
$public_location = implode(', ', array_filter([$address, $loc]));
?>
<?php if(isset($_GET['nd_saved'])&&$_GET['nd_saved']==='1'&&is_user_logged_in()&&class_exists('NhaDep_AI_Favorites')&&in_array($id,NhaDep_AI_Favorites::ids(),true)): ?><div class="nd-alert" role="status">Đã lưu tin vào danh sách yêu thích của bạn.</div><?php endif; ?>
<div class="nd-property-intro">
  <p class="nd-property-kicker">THÔNG TIN BẤT ĐỘNG SẢN</p>
  <h1><?php the_title(); ?></h1>
  <div class="nd-property-price-row"><strong class="nd-price nd-detail-price"><?php echo esc_html(nd_price($id)); ?></strong>
  <?php if(class_exists('NhaDep_AI_Favorites')) echo NhaDep_AI_Favorites::button($id); ?><?php do_action('ndvn_property_share',$id); ?></div>
  <?php if($public_location): ?><p class="nd-location nd-property-address"><svg class="nd-pin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg> <?php echo esc_html($public_location); ?></p><?php endif; ?><?php if(function_exists('ndvn_property_location_links')): ?><div class="nd-property-region-links">Xem thêm tại: <?php echo ndvn_property_location_links($id); ?></div><?php endif; ?>
</div>
<?php if(class_exists('NhaDep_AI_Verification')) echo NhaDep_AI_Verification::public_box($id); ?>
<?php
// One compact specification grid: area joins frontage, width and road width.
$specs = [];
if ((float) $area > 0) {
    $specs[] = ['Diện tích', rtrim(rtrim(number_format((float) $area, 2, '.', ''), '0'), '.') . ' m²', 'area'];
}
foreach (['width' => 'Chiều ngang', 'frontage' => 'Mặt tiền', 'road_width' => 'Đường trước nhà', 'length' => 'Chiều dài', 'bedrooms' => 'Phòng ngủ', 'bathrooms' => 'Phòng tắm', 'legal' => 'Pháp lý'] as $key => $label) {
    $value = get_post_meta($id, '_nd_' . $key, true);
    if ($value === '' || $value === null || (is_numeric($value) && (float) $value <= 0)) continue;
    $unit = in_array($key, ['width', 'frontage', 'road_width', 'length'], true) ? ' m' : '';
    $specs[] = [$label, trim((string) $value) . $unit, $key];
}
$nd_res = (float) get_post_meta($id, '_nd_residential_area', true);
$nd_land = trim((string) get_post_meta($id, '_nd_land_note', true));
if ($nd_land === '' && $nd_res > 0) $nd_land = rtrim(rtrim(number_format($nd_res, 1, ',', '.'), '0'), ',') . ' m² thổ cư';
if ($nd_land === '' && get_post_meta($id, '_nd_agri_land', true)) $nd_land = 'Đất nông nghiệp';
if ($nd_land !== '') $specs[] = ['Thổ cư', $nd_land, 'land'];
$nd_fl = (float) get_post_meta($id, '_nd_floors', true);
if ($nd_fl > 0) $specs[] = ['Số tầng', rtrim(rtrim(number_format($nd_fl, 1, ',', ''), '0'), ','), 'floors'];
$nd_old = trim((string) get_post_meta($id, '_nd_address_old', true));
if ($nd_old !== '') $specs[] = ['Địa chỉ cũ (trước 7/2025)', $nd_old, 'old'];
if ($specs): ?>
<div class="nd-detail-facts-grid nd-property-specs-compact" aria-label="Thông số bất động sản">
<?php foreach ($specs as $spec): ?>
<?php $nd_ico = ['area' => '📐', 'width' => '↔️', 'frontage' => '🏪', 'road_width' => '🛣️', 'length' => '↕️', 'bedrooms' => '🛏️', 'bathrooms' => '🚿', 'legal' => '📜', 'land' => '🌱', 'floors' => '🏢', 'old' => '🗺️'][$spec[2] ?? ''] ?? ''; ?>
<div class="nd-property-spec nd-spec-<?php echo esc_attr($spec[2] ?? 'x'); ?>"><small><?php if ($nd_ico) echo '<i class="nd-spec-ico" aria-hidden="true">' . $nd_ico . '</i>'; echo esc_html($spec[0]); ?></small><strong><?php echo esc_html($spec[1]); ?></strong></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if(class_exists('NDVN_Market_Insights'))echo NDVN_Market_Insights::property_widget($id); ?><?php do_action('ndvn_property_loan',$id); ?>
<section class="nd-description-section" aria-labelledby="nd-description-title"><h2 id="nd-description-title">Mô tả bất động sản</h2><div class="nd-content nd-property-description" id="nd-property-description"><?php the_content(); ?></div><button type="button" class="nd-description-toggle" aria-controls="nd-property-description" aria-expanded="true" hidden>Xem thêm <span aria-hidden="true">⌄</span></button></section>
<?php $lat=get_post_meta($id,"_nd_lat",true);$lng=get_post_meta($id,"_nd_lng",true);if($lat!==""&&$lng!==""&&is_numeric($lat)&&is_numeric($lng)&&abs((float)$lat)<=90&&abs((float)$lng)<=180): ?><section class="nd-public-map"><h2>Vị trí bất động sản</h2><div class="nd-map-canvas" data-nd-static-map data-lat="<?php echo esc_attr($lat); ?>" data-lng="<?php echo esc_attr($lng); ?>"></div><div class="nd-map-links"><a class="nd-map-directions" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url('https://www.google.com/maps/dir/?api=1&destination='.rawurlencode((string)(float)$lat.','.(string)(float)$lng)); ?>">↗ Chỉ đường Google Maps</a><a class="nd-map-secondary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url('https://www.openstreetmap.org/?mlat='.rawurlencode((string)(float)$lat).'&mlon='.rawurlencode((string)(float)$lng).'#map=16/'.rawurlencode((string)(float)$lat).'/'.rawurlencode((string)(float)$lng)); ?>">Mở bản đồ lớn</a></div><p class="nd-map-privacy">Vị trí do người đăng tự chọn, có thể chỉ mang tính tham khảo.</p></section><?php endif; ?><?php do_action('ndvn_property_after_map',$id); ?><p class="nd-disclaimer">Thông tin do người đăng cung cấp, chưa được nền tảng xác minh độc lập. Cần kiểm tra hồ sơ và hiện trạng trước khi đặt cọc hoặc giao dịch.</p><?php if(shortcode_exists('nd_ad_slot'))echo do_shortcode('[nd_ad_slot placement="property_detail"]'); ?></article><aside class="nd-aside"><div class="nd-property-contact" id="nd-contact-property">
  <h2>Liên hệ người đăng</h2><?php do_action('ndvn_contact_badge',$id); ?>
  <?php do_action('ndvn_contact_reveal',$id,$phone_ok?$phone_digits:''); ?>
  <?php if($phone_ok): ?><div class="nd-contact-actions nd-contact-actions-side"><a class="nd-contact-call" href="<?php echo esc_url('tel:'.$phone_digits); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg> Gọi điện</a><a class="nd-contact-zalo" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url('https://zalo.me/'.$zalo_number); ?>">Zalo</a></div><?php endif; ?>
  <?php if(shortcode_exists('nd_lead_form')){ $nd_open=!empty($_GET['nd_notice']); echo '<details class="nd-lead-collapse" id="nd-lead-details"'.($nd_open?' open':'').'><summary><span class="nd-lc-ic" aria-hidden="true">✉️</span><span class="nd-lc-t"><b>Để lại số, người đăng gọi lại</b><small>Hỏi giá, xin thêm ảnh hoặc hẹn xem nhà</small></span><span class="nd-lc-ar" aria-hidden="true">⌄</span></summary>'.do_shortcode('[nd_lead_form id="'.$id.'"]').'</details>'; } else echo '<p>Liên hệ quản trị viên để được hỗ trợ.</p>'; ?>
  </div><?php do_action('ndvn_property_sidebar',$id,['tel'=>$phone_ok?$phone_digits:'','zalo'=>$zalo_number]); ?></aside></div>
<div class="nd-property-mobile-actions" aria-label="Liên hệ bất động sản">
  <?php if($phone_ok): ?><a class="nd-mobile-call" href="<?php echo esc_url('tel:'.$phone_digits); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg> <span>Gọi điện</span></a><a class="nd-mobile-zalo" href="<?php echo esc_url('https://zalo.me/'.$zalo_number); ?>" target="_blank" rel="noopener noreferrer">Zalo</a><?php endif; ?>
  <a class="nd-mobile-appointment" href="#nd-contact-property" data-nd-schedule>Đặt lịch xem</a>
</div>
</div>
<div class="nd-container nd-property-recommendations">
<?php do_action('ndvn_property_more',$id); ?>
<?php if(function_exists('ndvn_similar_listings'))ndvn_similar_listings($id,4); ?>
<section class="nd-property-related" data-ndvn-recent-section hidden>
 <div class="nd-section-head"><h2>Bất động sản đã xem gần đây</h2></div>
 <div class="nd-grid nd-recommendation-grid" data-ndvn-recent-list></div>
</section>
</div>
<?php }get_footer(); ?>
