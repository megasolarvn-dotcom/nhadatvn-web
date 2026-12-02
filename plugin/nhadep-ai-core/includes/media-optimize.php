<?php
/** NHADATVN Core 3.5.28: ảnh thu nhỏ (thumbnail, card, large...) tạo dưới dạng WebP nếu máy chủ hỗ trợ; ảnh gốc giữ nguyên. */
if(!defined('ABSPATH'))exit;
add_filter('image_editor_output_format',function($formats){
 if(!wp_image_editor_supports(['mime_type'=>'image/webp']))return $formats;
 $formats['image/png']='image/webp';$formats['image/jpeg']='image/webp';
 return $formats;
});
add_filter('wp_editor_set_quality',function($q,$mime=''){return $mime==='image/webp'?80:min((int)$q,82);},10,2);
/** Ảnh điện thoại thường 4000px+: giới hạn ảnh gốc 2048px để tiết kiệm dung lượng. */
add_filter('big_image_size_threshold',function(){return 2048;});
