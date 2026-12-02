<?php
/** Initial controlled taxonomy vocabulary; no alteration or deletion of existing terms. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Location_Seed {
 const VERSION='1.5.0';
 public static function boot(){add_action('init',[__CLASS__,'maybe_seed'],30);add_action('admin_menu',[__CLASS__,'menu']);}
 public static function dictionary(){return [
  'nd_type'=>['Nhà riêng','Nhà mặt phố','Căn hộ chung cư','Đất nền','Đất thổ cư','Đất nông nghiệp','Biệt thự','Nhà phố thương mại (shophouse)','Bất động sản nghỉ dưỡng','Kho xưởng','Văn phòng','Mặt bằng kinh doanh','Phòng trọ','Trang trại'],
  'nd_transaction'=>['Bán','Cho thuê','Cần mua','Cần thuê'],
  'nd_location'=>['Hà Nội','Hải Phòng','Huế','Đà Nẵng','Cần Thơ','Hồ Chí Minh','Lai Châu','Điện Biên','Sơn La','Lạng Sơn','Cao Bằng','Tuyên Quang','Lào Cai','Thái Nguyên','Phú Thọ','Bắc Ninh','Quảng Ninh','Hưng Yên','Ninh Bình','Thanh Hóa','Nghệ An','Hà Tĩnh','Quảng Trị','Quảng Ngãi','Gia Lai','Khánh Hòa','Lâm Đồng','Đắk Lắk','Đồng Nai','Tây Ninh','Vĩnh Long','Đồng Tháp','An Giang','Cà Mau']
 ];}
 public static function maybe_seed(){
  if(get_option('nd_taxonomy_seed_version')===self::VERSION)return;
  if(!taxonomy_exists('nd_location') || !taxonomy_exists('nd_type') || !taxonomy_exists('nd_transaction'))return;
  // Only administrators initiate the initial migration; public traffic never writes terms.
  if(!is_admin() || !current_user_can('manage_options'))return;
  self::seed();
 }
 public static function seed(){
  if(!current_user_can('manage_options'))return [];
  $stats=['created'=>0,'existing'=>0,'errors'=>0];
  foreach(self::dictionary() as $taxonomy=>$names){
   foreach($names as $name){
    $existing=term_exists($name,$taxonomy,0);
    if($existing){$stats['existing']++;continue;}
    $created=wp_insert_term($name,$taxonomy,['parent'=>0]);
    if(is_wp_error($created))$stats['errors']++;else $stats['created']++;
   }
  }
  update_option('nd_taxonomy_seed_report',$stats,false);
  if(!$stats['errors'])update_option('nd_taxonomy_seed_version',self::VERSION,false);
  return $stats;
 }
 public static function menu(){add_management_page('Dữ liệu nhà đất','Dữ liệu nhà đất','manage_options','nd-initial-data',[__CLASS__,'screen']);}
 public static function screen(){
  if(!current_user_can('manage_options'))return;
  $report=get_option('nd_taxonomy_seed_report',[]);
  if(isset($_POST['nd_seed_action'])){
   check_admin_referer('nd_seed_action');$report=self::seed();
  }
  echo '<div class="wrap"><h1>Danh mục NHADATVN.VN</h1><p>Tạo 34 tỉnh/thành sau sáp nhập, nhóm loại nhà đất và nhu cầu. Không xóa hoặc cập nhật dữ liệu cũ. Tỉnh/thành là cấp gốc của Khu vực; phường/xã là cấp con do quản trị viên nhập theo nguồn chính thức.</p>';
  echo '<p><strong>Đã tạo:</strong> '.(int)($report['created']??0).' — <strong>Đã tồn tại:</strong> '.(int)($report['existing']??0).' — <strong>Lỗi:</strong> '.(int)($report['errors']??0).'</p>';
  echo '<form method="post">';wp_nonce_field('nd_seed_action');echo '<button class="button button-primary" name="nd_seed_action" value="1">Kiểm tra và bổ sung dữ liệu còn thiếu</button></form>';
  echo '<p>Để thêm phường/xã: <a href="'.esc_url(admin_url('edit-tags.php?taxonomy=nd_location&post_type=nd_property')).'">Bất động sản → Khu vực</a>, tạo tên phường/xã và chọn tỉnh/thành làm mục cha.</p><p>Không tự tạo danh sách phường/xã toàn quốc khi chưa có dữ liệu kiểm chứng.</p></div>';
 }
}
NhaDep_AI_Location_Seed::boot();
