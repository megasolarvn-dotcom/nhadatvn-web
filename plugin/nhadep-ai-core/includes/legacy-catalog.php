<?php
/** Editable legacy product catalogue. Historical orders keep their own snapshots. */
if(!defined('ABSPATH'))exit;
final class NhaDep_AI_Legacy_Catalog {
 const OPTION='nd_legacy_catalog_v1';
 static function boot(){add_action('admin_post_nd_legacy_save',[__CLASS__,'save']);}
 static function defaults(){return [
 'vip'=>NhaDep_AI_Billing::PACKAGES,
 'agent'=>[
  'agent30'=>['label'=>'Môi giới Cơ bản 30 ngày','price'=>299000,'days'=>30,'limit'=>15,'listing_days'=>30,'refresh_credits'=>0],
  'agent90'=>['label'=>'Môi giới Pro 90 ngày','price'=>799000,'days'=>90,'limit'=>50,'listing_days'=>60,'refresh_credits'=>5],
 ]+(class_exists('NDVN_Broker_Growth')?array_map(function($p){return array_intersect_key($p,array_flip(['label','price','days','limit','listing_days','refresh_credits']));},NDVN_Broker_Growth::plans()):[]),
 'promo'=>NhaDep_AI_Promotion_Orders::PACKAGES
 ];}
 static function plans($type){$defaults=self::defaults();if(!isset($defaults[$type]))return [];$custom=get_option(self::OPTION,[]);$rows=[];
 foreach($defaults[$type] as $code=>$base){$over=(array)($custom[$type][$code]??[]);$row=$base;
  foreach(['price','days','limit','listing_days','refresh_credits','duration'] as $k)if(array_key_exists($k,$over)&&is_numeric($over[$k]))$row[$k]=(int)$over[$k];
  $row['enabled']=!isset($over['enabled'])||(int)$over['enabled']===1;
  $rows[$code]=$row;
 }return $rows;}
 static function active($type){return array_filter(self::plans($type),function($p){return !empty($p['enabled']);});}
 static function admin(){if(!current_user_can('manage_options')&&!current_user_can('nd_manage_packages'))return;
  $groups=['vip'=>'Tin VIP','agent'=>'Thành viên môi giới','promo'=>'Đẩy / làm mới'];
  echo '<div class="nd-ops-panel"><h3>Gói đang kinh doanh – chỉnh sửa tập trung</h3><p>Cấu hình áp dụng cho đơn đăng ký <strong>mới</strong>. Đơn cũ giữ nguyên giá và thời hạn đã ghi khi đặt hàng. Các gói tạo riêng nằm bên dưới.</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('nd_legacy_save','nd_legacy_nonce',true,false).'<input type="hidden" name="action" value="nd_legacy_save">';
  foreach($groups as $type=>$label){echo '<h4>'.esc_html($label).'</h4><div class="nd-ops-catalog">';foreach(self::plans($type) as $code=>$p){$prefix='items['.$type.']['.$code.']';echo '<div class="nd-ops-plan"><strong>'.esc_html($p['label']).'</strong><label>Giá (VNĐ)<input type="number" min="0" max="1000000000" name="'.esc_attr($prefix.'[price]').'" value="'.(int)$p['price'].'" required></label>';
   if($type!=='promo')echo '<label>Thời hạn (ngày)<select name="'.esc_attr($prefix.'[days]').'">'.self::duration_options((int)$p['days']).'</select></label>';
   elseif($code==='boost48')echo '<label>Thời gian ưu tiên (giờ)<select name="'.esc_attr($prefix.'[hours]').'">'.self::hours_options((int)$p['duration']/3600).'</select></label>';
   if($type==='agent')echo '<label>Hạn mức tin công khai + chờ duyệt đồng thời (0 = không giới hạn)<input type="number" min="0" max="10000" name="'.esc_attr($prefix.'[limit]').'" value="'.(int)($p['limit']??0).'" required></label>';
   if($type==='agent')echo '<label>Thời hạn mỗi tin kể từ ngày duyệt (ngày)<select name="'.esc_attr($prefix.'[listing_days]').'">'.self::duration_options((int)($p['listing_days']??30)).'</select></label>';
   if($type==='agent')echo '<label>Lượt làm mới thêm khi kích hoạt gói<input type="number" min="0" max="100" name="'.esc_attr($prefix.'[refresh_credits]').'" value="'.(int)($p['refresh_credits']??0).'"></label>';
   echo '<label class="nd-cp-check"><input type="checkbox" name="'.esc_attr($prefix.'[enabled]').'" value="1" '.checked(!empty($p['enabled']),true,false).'>Đang bán</label></div>';
  }echo '</div>';}
  echo '<div class="nd-legacy-save"><button type="submit">Lưu cấu hình gói cũ</button></div></form></div>';
 }
 static function duration_options($selected){$out='';foreach([7,30,60,90,365] as $d)$out.='<option value="'.$d.'" '.selected($d,$selected,false).'>'.($d===365?'1 năm':$d.' ngày').'</option>';return $out;}
 static function hours_options($selected){$out='';foreach([24,48,72,168] as $h)$out.='<option value="'.$h.'" '.selected($h,$selected,false).'>'.$h.' giờ</option>';return $out;}
 static function save(){if(!current_user_can('manage_options')&&!current_user_can('nd_manage_packages'))wp_die('Không đủ quyền.',403);check_admin_referer('nd_legacy_save','nd_legacy_nonce');
  $incoming=isset($_POST['items'])&&is_array($_POST['items'])?wp_unslash($_POST['items']):[];$defaults=self::defaults();$saved=[];
  foreach($defaults as $group=>$plans)foreach($plans as $code=>$base){$entry=$incoming[$group][$code]??[];if(!is_array($entry))wp_die('Dữ liệu gói không hợp lệ.',400);
   $price=filter_var($entry['price']??null,FILTER_VALIDATE_INT);if($price===false||$price<0||$price>1000000000)wp_die('Giá gói không hợp lệ.',400);
   $data=['price'=>$price,'enabled'=>!empty($entry['enabled'])?1:0];
   if($group==='promo'&&$code==='boost48'){$hours=(int)($entry['hours']??0);if(!in_array($hours,[24,48,72,168],true))wp_die('Thời gian quảng bá không hợp lệ.',400);$data['duration']=$hours*HOUR_IN_SECONDS;}
   if($group!=='promo'){$days=(int)($entry['days']??0);if(!in_array($days,[7,30,60,90,365],true))wp_die('Số ngày không hợp lệ.',400);$data['days']=$days;}
   if($group==='agent'){$limit=filter_var($entry['limit']??null,FILTER_VALIDATE_INT);if($limit===false||$limit<0||$limit>10000)wp_die('Hạn mức tin không hợp lệ.',400);$data['limit']=$limit;$ld=absint($entry['listing_days']??0);if(!in_array($ld,[7,30,60,90,365],true))wp_die('Thời hạn mỗi tin không hợp lệ.',400);$data['listing_days']=$ld;$credits=filter_var($entry['refresh_credits']??null,FILTER_VALIDATE_INT);if($credits===false||$credits<0||$credits>100)wp_die('Số lượt làm mới không hợp lệ.',400);$data['refresh_credits']=$credits;}
   $saved[$group][$code]=$data;
  }
  update_option(self::OPTION,$saved,false);wp_safe_redirect(home_url('/dieu-hanh/?nd_tab=commerce&nd_result=saved'));exit;
 }
}
NhaDep_AI_Legacy_Catalog::boot();
