<?php
/**
 * NHADATVN Core 3.6.0 – Quản lý nhà trọ / phòng trọ cho chủ trọ.
 * Khu trọ → Phòng → Khách thuê (hợp đồng) → Chốt điện nước → Hóa đơn → Thu tiền / công nợ → Nhắc hạn.
 * Phòng trống (hoặc khách báo trả phòng) → tự đăng tin "Cho thuê phòng trọ"; có người thuê / đã cọc / đang sửa → tự ẩn tin.
 * Trang: /quan-ly-nha-tro/ (shortcode [ndvn_rental_manager]). Khách xem hóa đơn qua link riêng không cần đăng nhập.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Rental {
 const DBV='5'; /* 5 = thông tin khách cọc giữ phòng (rooms.res_*) */ /* 4 = giới tính/quan hệ người ở, thông tin chủ nhà cho biểu mẫu, hoàn cọc khi trả phòng */ /* fix-qa: 3 = hóa đơn theo hợp đồng+kỳ (+loại), nhắc việc chống trùng */const PAGE='quan-ly-nha-tro';
 static $status=['vacant'=>'Trống','reserved'=>'Đã cọc','occupied'=>'Đang thuê','leaving'=>'Báo trả phòng','maintenance'=>'Đang sửa'];
 static function t($n){global $wpdb;return $wpdb->prefix.'ndvn_rh_'.$n;}
 static function boot(){
  add_action('init',[__CLASS__,'install'],6);
  add_shortcode('ndvn_rental_manager',[__CLASS__,'shortcode']);
  add_action('admin_post_ndvn_rh',[__CLASS__,'handle']);
  add_action('transition_post_status',[__CLASS__,'on_listing_status'],15,3);
  add_action('ndvn_rh_daily',[__CLASS__,'daily']);
  add_action('wp_enqueue_scripts',[__CLASS__,'assets'],40);
  /* fix-qa F8: trang hóa đơn công khai (?hd=) không được lập chỉ mục. */
  add_filter('wp_robots',function($r){if(!empty($_GET['hd'])&&is_page(self::PAGE)){$r['noindex']=true;$r['nofollow']=true;$r['noarchive']=true;unset($r['index'],$r['follow'],$r['max-image-preview']);}return $r;},99);
  /* fix-qa F10: slug tin phòng trọ bỏ "²" (WP xóa post_name của tin chờ duyệt → khi duyệt slug sinh từ tiêu đề có "m²"). */
  add_filter('wp_insert_post_data',function($d,$arr){
   if(($d['post_type']??'')!=='nd_property'||($d['post_status']??'')!=='publish'||empty($arr['ID']))return $d;
   if(!empty($d['post_name'])&&stripos($d['post_name'],'%c2%b2')===false)return $d;
   if(!get_post_meta((int)$arr['ID'],'_ndvn_rh_room',true))return $d;
   $old=(string)$d['post_name'];$d['post_name']=wp_unique_post_slug(sanitize_title(str_replace('²','2',wp_unslash($d['post_title']))),(int)$arr['ID'],'publish','nd_property',0);
   if($old!==''&&$old!==$d['post_name'])add_post_meta((int)$arr['ID'],'_wp_old_slug',$old);
   return $d;
  },10,2);
  add_action('template_redirect',function(){if(!empty($_GET['hd'])&&is_page(self::PAGE)&&!headers_sent()){header('X-Robots-Tag: noindex, nofollow, noarchive',true);nocache_headers();}});
  add_filter('body_class',function($c){if(is_page(self::PAGE)&&is_user_logged_in())$c[]='ndvn-app-mode';return $c;});
  if(!wp_next_scheduled('ndvn_rh_daily'))wp_schedule_event(strtotime('tomorrow 01:30')-(int)(get_option('gmt_offset')*HOUR_IN_SECONDS),'daily','ndvn_rh_daily');
 }
 static function install(){
  if(get_option('ndvn_rh_dbv')===self::DBV){return;}
  global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$c=$wpdb->get_charset_collate();
  /* fix-qa: dbDelta chỉ dùng để TẠO bảng còn thiếu. Với bảng đã có, các dòng khai báo nhiều cột làm dbDelta sinh ALTER sai (lỗi DB mỗi lần nâng cấp) → nâng cấp bằng ALTER rõ ràng bên dưới. */
  $mk=function($n,$sql)use($wpdb){$t=self::t($n);if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$t))!==$t)dbDelta($sql);};
  $mk('buildings','CREATE TABLE '.self::t('buildings').' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT, owner_id bigint(20) unsigned NOT NULL, name varchar(150) NOT NULL, address varchar(255) NOT NULL DEFAULT \'\',
   province bigint(20) unsigned NOT NULL DEFAULT 0, ward bigint(20) unsigned NOT NULL DEFAULT 0, lat decimal(10,6) NULL, lng decimal(10,6) NULL,
   elec_price int(10) unsigned NOT NULL DEFAULT 3500, water_mode varchar(10) NOT NULL DEFAULT \'meter\', water_price int(10) unsigned NOT NULL DEFAULT 20000, water_person int(10) unsigned NOT NULL DEFAULT 100000,
   services text NULL, bill_day tinyint(3) unsigned NOT NULL DEFAULT 5, bank_code varchar(30) NOT NULL DEFAULT \'\', bank_acc varchar(40) NOT NULL DEFAULT \'\', bank_name varchar(100) NOT NULL DEFAULT \'\',
   description text NULL, photos text NULL, created datetime NOT NULL, PRIMARY KEY  (id), KEY owner_id (owner_id)) '.$c.';');
  $mk('rooms','CREATE TABLE '.self::t('rooms').' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT, building_id bigint(20) unsigned NOT NULL, owner_id bigint(20) unsigned NOT NULL, name varchar(60) NOT NULL, floor varchar(20) NOT NULL DEFAULT \'\',
   area decimal(8,2) NOT NULL DEFAULT 0, price int(10) unsigned NOT NULL DEFAULT 0, deposit int(10) unsigned NOT NULL DEFAULT 0, max_people tinyint(3) unsigned NOT NULL DEFAULT 2, amenities text NULL,
   status varchar(15) NOT NULL DEFAULT \'vacant\', available_from date NULL, auto_list tinyint(1) NOT NULL DEFAULT 1, listing_id bigint(20) unsigned NOT NULL DEFAULT 0, list_note varchar(190) NOT NULL DEFAULT \'\',
   photos text NULL, elec_last int(10) unsigned NOT NULL DEFAULT 0, water_last int(10) unsigned NOT NULL DEFAULT 0, note text NULL, created datetime NOT NULL,
   PRIMARY KEY  (id), KEY building_id (building_id), KEY owner_id (owner_id), KEY status (status)) '.$c.';');
  $mk('stays','CREATE TABLE '.self::t('stays').' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT, room_id bigint(20) unsigned NOT NULL, owner_id bigint(20) unsigned NOT NULL, tenant_name varchar(120) NOT NULL, tenant_phone varchar(20) NOT NULL DEFAULT \'\',
   tenant_idno varchar(20) NOT NULL DEFAULT \'\', people tinyint(3) unsigned NOT NULL DEFAULT 1, vehicles varchar(120) NOT NULL DEFAULT \'\', start_date date NOT NULL, end_date date NULL,
   rent int(10) unsigned NOT NULL DEFAULT 0, deposit int(10) unsigned NOT NULL DEFAULT 0, elec_start int(10) unsigned NOT NULL DEFAULT 0, water_start int(10) unsigned NOT NULL DEFAULT 0,
   status varchar(10) NOT NULL DEFAULT \'active\', leave_date date NULL, ended_at datetime NULL, note text NULL, reminders text NULL, created datetime NOT NULL,
   PRIMARY KEY  (id), KEY room_id (room_id), KEY owner_id (owner_id), KEY status (status)) '.$c.';');
  /* fix-qa F1: khóa duy nhất cũ (room_id,period) chặn hóa đơn của khách mới vào giữa tháng → bỏ, thay bằng (stay_id,period,kind). Idempotent. */
  $inv=self::t('invoices');
  if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$inv))===$inv){
   $old=$wpdb->get_results("SHOW INDEX FROM `$inv` WHERE Key_name='room_period'");
   if($old&&(int)$old[0]->Non_unique===0)$wpdb->query("ALTER TABLE `$inv` DROP INDEX room_period");
  }
  $mk('invoices','CREATE TABLE '.self::t('invoices').' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT, room_id bigint(20) unsigned NOT NULL, stay_id bigint(20) unsigned NOT NULL, owner_id bigint(20) unsigned NOT NULL, period char(7) NOT NULL, kind varchar(10) NOT NULL DEFAULT \'month\', rent_note varchar(100) NOT NULL DEFAULT \'\',
   elec_old int(10) unsigned NOT NULL DEFAULT 0, elec_new int(10) unsigned NOT NULL DEFAULT 0, water_old int(10) unsigned NOT NULL DEFAULT 0, water_new int(10) unsigned NOT NULL DEFAULT 0,
   rent int(10) unsigned NOT NULL DEFAULT 0, elec_amount int(10) unsigned NOT NULL DEFAULT 0, water_amount int(10) unsigned NOT NULL DEFAULT 0, services_amount int(10) unsigned NOT NULL DEFAULT 0, services_detail text NULL,
   other_amount int(11) NOT NULL DEFAULT 0, other_note varchar(190) NOT NULL DEFAULT \'\', total int(10) unsigned NOT NULL DEFAULT 0, paid int(10) unsigned NOT NULL DEFAULT 0, status varchar(10) NOT NULL DEFAULT \'unpaid\',
   payments text NULL, token char(24) NOT NULL, created datetime NOT NULL, paid_at datetime NULL,
   PRIMARY KEY  (id), UNIQUE KEY stay_period (stay_id,period,kind), KEY room_period (room_id,period), KEY owner_id (owner_id), KEY status (status), KEY token (token)) '.$c.';');
  $mk('occupants','CREATE TABLE '.self::t('occupants').' (
   id bigint(20) unsigned NOT NULL AUTO_INCREMENT, stay_id bigint(20) unsigned NOT NULL, owner_id bigint(20) unsigned NOT NULL, is_main tinyint(1) NOT NULL DEFAULT 0, name varchar(120) NOT NULL,
   idno varchar(20) NOT NULL DEFAULT \'\', dob date NULL, phone varchar(20) NOT NULL DEFAULT \'\', address varchar(255) NOT NULL DEFAULT \'\',
   residence varchar(10) NOT NULL DEFAULT \'none\', residence_date date NULL, note varchar(190) NOT NULL DEFAULT \'\', created datetime NOT NULL,
   PRIMARY KEY  (id), KEY stay_id (stay_id), KEY owner_id (owner_id)) '.$c.';');
  /* fix-qa: dbDelta chỉ nhận 1 cột/1 khóa mỗi dòng → nâng cấp bảng cũ bằng ALTER rõ ràng, idempotent. */
  $cols=function($t)use($wpdb){return $wpdb->get_col('SHOW COLUMNS FROM `'.$t.'`');};
  $idx=function($t,$k)use($wpdb){return (bool)$wpdb->get_results($wpdb->prepare('SHOW INDEX FROM `'.$t.'` WHERE Key_name=%s',$k));};
  $ic=$cols($inv);
  if(!in_array('kind',$ic,true))$wpdb->query("ALTER TABLE `$inv` ADD COLUMN kind varchar(10) NOT NULL DEFAULT 'month' AFTER period");
  if(!in_array('rent_note',$ic,true))$wpdb->query("ALTER TABLE `$inv` ADD COLUMN rent_note varchar(100) NOT NULL DEFAULT '' AFTER kind");
  if(!$idx($inv,'stay_period'))$wpdb->query("ALTER TABLE `$inv` ADD UNIQUE KEY stay_period (stay_id,period,kind)");
  if(!$idx($inv,'room_period'))$wpdb->query("ALTER TABLE `$inv` ADD KEY room_period (room_id,period)");
  $st=self::t('stays');if(!in_array('reminders',$cols($st),true))$wpdb->query("ALTER TABLE `$st` ADD COLUMN reminders text NULL AFTER note");
  $sc=$cols($st);foreach(['refund'=>'int(11) NULL','deduct_note'=>"varchar(190) NOT NULL DEFAULT ''",'elec_end'=>'int(10) unsigned NULL','water_end'=>'int(10) unsigned NULL'] as $k=>$def)if(!in_array($k,$sc,true))$wpdb->query("ALTER TABLE `$st` ADD COLUMN $k $def");
  $rt=self::t('rooms');$rc=$cols($rt);foreach(['res_name'=>"varchar(120) NOT NULL DEFAULT ''",'res_phone'=>"varchar(20) NOT NULL DEFAULT ''",'res_amount'=>'int(10) unsigned NOT NULL DEFAULT 0','res_until'=>'date NULL','res_date'=>'date NULL'] as $k=>$def)if(!in_array($k,$rc,true))$wpdb->query("ALTER TABLE `$rt` ADD COLUMN $k $def");
  $ot=self::t('occupants');$oc=$cols($ot);foreach(['gender'=>"varchar(5) NOT NULL DEFAULT ''",'relation'=>"varchar(40) NOT NULL DEFAULT ''"] as $k=>$def)if(!in_array($k,$oc,true))$wpdb->query("ALTER TABLE `$ot` ADD COLUMN $k $def");
  $bt=self::t('buildings');$bc=$cols($bt);foreach(['owner_name'=>"varchar(120) NOT NULL DEFAULT ''",'owner_idno'=>"varchar(20) NOT NULL DEFAULT ''",'owner_phone'=>"varchar(20) NOT NULL DEFAULT ''",'owner_dob'=>'date NULL'] as $k=>$def)if(!in_array($k,$bc,true))$wpdb->query("ALTER TABLE `$bt` ADD COLUMN $k $def");
  // Chuyển dữ liệu cũ: người đứng tên các hợp đồng đang ở → danh sách người ở.
  foreach($wpdb->get_results('SELECT s.* FROM '.self::t('stays').' s LEFT JOIN '.self::t('occupants').' o ON o.stay_id=s.id WHERE s.status=\'active\' AND o.id IS NULL') as $st)
   $wpdb->insert(self::t('occupants'),['stay_id'=>$st->id,'owner_id'=>$st->owner_id,'is_main'=>1,'name'=>$st->tenant_name,'idno'=>$st->tenant_idno,'phone'=>$st->tenant_phone,'residence'=>'none','created'=>current_time('mysql')]);
  update_option('ndvn_rh_dbv',self::DBV,false);
  if(!get_page_by_path(self::PAGE))wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>'Quản lý nhà trọ','post_name'=>self::PAGE,'post_content'=>'[ndvn_rental_manager]']);
 }
 static function assets(){
  if(!is_page(self::PAGE))return;
  $f=dirname(__DIR__).'/assets/rental.css';wp_enqueue_style('ndvn-rental',plugins_url('assets/rental.css',dirname(__DIR__).'/nhadep-ai-core.php'),[],is_readable($f)?(string)filemtime($f):'1');
  wp_enqueue_style('dashicons');
 }

 /* ------------------------------------------------ Dữ liệu ------------------------------------------------ */
 static function uid(){return get_current_user_id();}
 static function money($v){return number_format((float)$v,0,',','.').'đ';}
 static function date_vn($d){return $d?date_i18n('d/m/Y',strtotime($d)):'';}
 static function url($tab='overview',$args=[]){return add_query_arg(array_merge(['tab'=>$tab],$args),home_url('/'.self::PAGE.'/'));}
 static function building($id,$owner=null){global $wpdb;$b=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('buildings').' WHERE id=%d',$id));if(!$b)return null;if($owner!==null&&(int)$b->owner_id!==(int)$owner)return null;$b->services_list=json_decode((string)$b->services,true)?:[];return $b;}
 static function buildings($owner){global $wpdb;return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::t('buildings').' WHERE owner_id=%d ORDER BY id',$owner));}
 static function room($id,$owner=null){global $wpdb;$r=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('rooms').' WHERE id=%d',$id));if(!$r)return null;if($owner!==null&&(int)$r->owner_id!==(int)$owner)return null;return $r;}
 static function rooms($owner,$building=0){global $wpdb;$sql='SELECT * FROM '.self::t('rooms').' WHERE owner_id=%d'.($building?' AND building_id=%d':'').' ORDER BY building_id, floor+0, floor, name+0, name';return $building?$wpdb->get_results($wpdb->prepare($sql,$owner,$building)):$wpdb->get_results($wpdb->prepare($sql,$owner));}
 static function stay($room_id){global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('stays').' WHERE room_id=%d AND status=\'active\' ORDER BY id DESC LIMIT 1',$room_id));}
 /* fix-qa: khóa nguyên tử bằng add_option (khóa quá 2 phút được chiếm lại). */
 static $locks=[];
 static function lock($key){
  $o='ndvn_rh_lock_'.$key;
  for($i=0;$i<2;$i++){
   if(add_option($o,time(),'','no')){self::$locks[$o]=1;return true;}
   $t=(int)get_option($o);if($t&&$t<time()-120){delete_option($o);continue;}
   return false;
  }
  return false;
 }
 static function unlock($key){$o='ndvn_rh_lock_'.$key;if(isset(self::$locks[$o])){delete_option($o);unset(self::$locks[$o]);}}
 static function unlock_all(){foreach(array_keys(self::$locks) as $o)delete_option($o);self::$locks=[];}
 /* fix-qa: báo lỗi thân thiện (thay vì im lặng) – lưu thông báo ngắn hạn rồi quay lại trang. */
 static function fail($tab,$args,$msg,$keep=null){
  self::unlock_all();set_transient('ndvn_rh_err_'.self::uid(),['msg'=>$msg,'keep'=>$keep],300);
  $args['err']=1;wp_safe_redirect(self::url($tab,$args));exit;
 }
 static function take_err(){static $e=false;if($e===false){$e=get_transient('ndvn_rh_err_'.self::uid())?:null;if($e)delete_transient('ndvn_rh_err_'.self::uid());}return $e;}
 /* fix-qa F8: mã khu trọ ngắn (ASCII) để phân biệt phòng trùng tên giữa các khu: chữ đầu tên khu + id, VD "KT2". */
 static function bcode($b){
  if(!$b)return '';$n=strtoupper(preg_replace('/[^A-Za-z0-9 ]/','',remove_accents(str_replace(['đ','Đ'],['d','D'],(string)$b->name))));
  $ini='';foreach(preg_split('/\s+/',trim($n)) as $w){if($w!==''&&!ctype_digit($w))$ini.=$w[0];if(strlen($ini)>=3)break;}
  return ($ini?:'K').(int)$b->id;
 }
 static function transfer_info($b,$i,$r=null){
  $r=$r?:self::room($i->room_id);[$y,$m]=explode('-',$i->period);
  $tail=' '.(($i->kind??'month')==='final'?'TP':'T').$m.'-'.$y;$code=self::bcode($b);
  $room=strtoupper(preg_replace('/[^A-Za-z0-9]/','',remove_accents(str_replace(['đ','Đ'],['d','D'],(string)($r?$r->name:'')))));
  $room=preg_replace('/^PHONG/','',$room);
  $max=25-strlen($code)-strlen($tail)-2;$room=substr($room,0,max(1,$max));
  return substr(trim($code.' P'.$room.$tail),0,25);
 }
 static function ids_csv($v){return implode(',',array_slice(array_values(array_filter(array_map('absint',is_array($v)?$v:explode(',',(string)$v)))),0,20));}

 /* ------------------------------------------------ Tin đăng tự động ------------------------------------------------ */
 static function term($slug,$tax){$t=get_term_by('slug',$slug,$tax);return ($t&&!is_wp_error($t))?(int)$t->term_id:0;}
 static function sync_listing($room_id){
  $GLOBALS['ndvn_rh_syncing']=true;
  try{return (string)self::sync_listing_inner($room_id);}finally{$GLOBALS['ndvn_rh_syncing']=false;} /* fix-qa F7: trả về kết quả thật để flash() báo đúng */
 }
 static function sync_listing_inner($room_id){
  /* fix-qa F7 – mã kết quả: new|newpub|shown|reshown|pending|quota|noprov|err|hidden|nolist|off */
  $r=self::room($room_id);if(!$r)return '';$b=self::building($r->building_id);if(!$b)return '';$res='';
  global $wpdb;$want=in_array($r->status,['vacant','leaving'],true)&&(int)$r->auto_list===1;
  $lid=(int)$r->listing_id;$post=$lid?get_post($lid):null;if($post&&($post->post_type!=='nd_property'||$post->post_status==='trash'))$post=null;
  $note='';
  if($want){
   if(!$b->province){self::set_note($r->id,'Chưa đăng: khu trọ chưa chọn tỉnh/thành.');return 'noprov';}
   $owner=(int)$r->owner_id;$is_admin=user_can($owner,'manage_options');
   $ward=$b->ward?get_term((int)$b->ward,'nd_location'):null;$prov=get_term((int)$b->province,'nd_location');
   $where=trim(($ward&&!is_wp_error($ward)?$ward->name.', ':'').($prov&&!is_wp_error($prov)?$prov->name:''));
   $rn=trim(preg_replace('/^(phòng|phong|p\.)\s*/iu','',(string)$r->name));if($rn==='')$rn=(string)$r->name; /* fix-qa F10: tiêu đề có tên phòng */
   $title='Cho thuê phòng '.$rn.((float)$r->area>0?' '.rtrim(rtrim(number_format((float)$r->area,1,',',''),'0'),',').'m²':'').' – '.$b->name.($where?', '.$where:'');
   $slug=sanitize_title(str_replace(['m²','²'],['m2','2'],$title)); /* fix-qa F10: bỏ "²" khỏi slug */
   $lines=[];
   if($r->status==='leaving'&&$r->available_from)$lines[]='Phòng trống từ ngày '.self::date_vn($r->available_from).' – có thể xem phòng và đặt cọc trước.';
   $lines[]='Giá thuê: '.self::money($r->price).'/tháng'.((int)$r->deposit?' · Cọc: '.self::money($r->deposit):'').'.';
   $lines[]='Điện: '.self::money($b->elec_price).'/kWh · Nước: '.($b->water_mode==='person'?self::money($b->water_person).'/người/tháng':self::money($b->water_price).'/m³').'.';
   foreach($b->services_list as $s)$lines[]=$s['name'].': '.self::money($s['price']).($s['per']==='person'?'/người':'/phòng').'/tháng.';
   if($r->max_people)$lines[]='Tối đa '.(int)$r->max_people.' người.';
   if(trim((string)$r->amenities)!=='')$lines[]='Tiện ích: '.trim($r->amenities).'.';
   if(trim((string)$b->description)!=='')$lines[]=trim($b->description);
   if($b->address)$lines[]='Địa chỉ: '.$b->address.'.';
   $content=wpautop(esc_html(implode("\n",$lines)));
   if(!$post){
    if(!$is_admin&&class_exists('NhaDep_AI_Commercial_Plans')&&!NhaDep_AI_Commercial_Plans::allows_new_listing($owner)){self::set_note($r->id,'Chưa đăng: tài khoản đã hết hạn mức tin. Ẩn bớt tin khác hoặc nâng gói.');return 'quota';}
    $lid=wp_insert_post(['post_type'=>'nd_property','post_status'=>$is_admin?'publish':'pending','post_title'=>$title,'post_name'=>$slug,'post_content'=>$content,'post_author'=>$owner],true);
    if(is_wp_error($lid)){self::set_note($r->id,'Chưa đăng được tin, thử lại.');return 'err';}$res=$is_admin?'newpub':'new';
    $wpdb->update(self::t('rooms'),['listing_id'=>$lid],['id'=>$r->id]);update_post_meta($lid,'_ndvn_rh_room',(int)$r->id);
    $note=$is_admin?'Tin đang hiển thị.':'Tin mới đang chờ duyệt lần đầu. Sau khi duyệt, các lần phòng trống sau sẽ tự hiện ngay.';
   }else{
    $up=['ID'=>$lid,'post_title'=>$title,'post_content'=>$content];if($post->post_name===''||stripos($post->post_name,'%c2%b2')!==false)$up['post_name']=$slug; /* fix-qa F10 */
    wp_update_post($up);
    if($post->post_status==='draft'){
     $approved=get_post_meta($lid,'_ndvn_rh_approved',true)==='1'||$is_admin;
     if(!$approved&&class_exists('NhaDep_AI_Commercial_Plans')&&!NhaDep_AI_Commercial_Plans::allows_new_listing($owner)){self::set_note($r->id,'Chưa hiện tin: tài khoản đã hết hạn mức tin.');return 'quota';}
     delete_post_meta($lid,'_nd_paused');wp_update_post(['ID'=>$lid,'post_status'=>$approved?'publish':'pending']);update_post_meta($lid,'_nd_last_refreshed',time());
     $note=$approved?'Tin đã tự hiện lại.':'Tin đang chờ duyệt.';$res=$approved?'reshown':'pending';
    }else{$note=$post->post_status==='publish'?'Tin đang hiển thị.':'Tin đang chờ duyệt.';$res=$post->post_status==='publish'?'shown':'pending';}
   }
   update_post_meta($lid,'_nd_price',(float)$r->price);update_post_meta($lid,'_nd_area',(float)$r->area);update_post_meta($lid,'_nd_price_display','auto');
   if($b->lat!==null&&$b->lng!==null&&(float)$b->lat){update_post_meta($lid,'_nd_lat',(float)$b->lat);update_post_meta($lid,'_nd_lng',(float)$b->lng);}
   $tx=self::term('cho-thue','nd_transaction');if($tx)wp_set_object_terms($lid,[$tx],'nd_transaction');
   $ty=self::term('phong-tro','nd_type')?:self::term('nha-rieng','nd_type');if($ty)wp_set_object_terms($lid,[$ty],'nd_type');
   wp_set_object_terms($lid,array_values(array_filter([(int)$b->province,(int)$b->ward])),'nd_location');
   if($prov&&!is_wp_error($prov))update_post_meta($lid,'_nd_province',$prov->name);if($ward&&!is_wp_error($ward))update_post_meta($lid,'_nd_ward',$ward->name);
   update_post_meta($lid,'_nd_bedrooms',1);
   $photos=array_values(array_filter(array_map('absint',explode(',',trim($r->photos.','.$b->photos,',')))));
   if($photos){update_post_meta($lid,'_nd_gallery',array_slice($photos,0,20));set_post_thumbnail($lid,$photos[0]);}
  }elseif($post){
   if(in_array($post->post_status,['publish','pending'],true)){
    update_post_meta($lid,'_nd_paused','1');delete_post_meta($lid,'_nd_boost_until');delete_post_meta($lid,'_ndvn_push_sent');
    wp_update_post(['ID'=>$lid,'post_status'=>'draft']);
   }
   $note=(int)$r->auto_list?'Tin đã tự ẩn ('.self::$status[$r->status].').':'Tự đăng tin đang tắt.';$res=(int)$r->auto_list?'hidden':'off';
  }else{
   /* fix-qa F7: chưa từng có tin → không có gì để ẩn; giữ nguyên ghi chú "Chưa đăng…" (VD hết hạn mức) thay vì xóa trắng. */
   if(!(int)$r->auto_list){$note='Tự đăng tin đang tắt.';$res='off';}
   else{$res='nolist';$note=(strpos((string)$r->list_note,'Chưa')===0)?$r->list_note:'';}
  }
  self::set_note($r->id,$note);
  return $res;
 }
 static function set_note($id,$n){global $wpdb;$wpdb->update(self::t('rooms'),['list_note'=>mb_substr($n,0,190)],['id'=>$id]);}
 /** Khi tin của phòng được duyệt lần đầu → đánh dấu để các lần sau tự hiện không cần duyệt. */
 static function on_listing_status($new,$old,$post){
  if(!$post||$post->post_type!=='nd_property'||$new!=='publish')return;
  $rid=(int)get_post_meta($post->ID,'_ndvn_rh_room',true);if(!$rid)return;
  update_post_meta($post->ID,'_ndvn_rh_approved','1');
  global $wpdb;$r=self::room($rid);if($r&&!in_array($r->status,['vacant','leaving'],true)){ // phòng đã có người trong lúc chờ duyệt
   remove_action('transition_post_status',[__CLASS__,'on_listing_status'],15);self::sync_listing($rid);add_action('transition_post_status',[__CLASS__,'on_listing_status'],15,3);
  }else self::set_note($rid,'Tin đang hiển thị.');
 }

 /* ------------------------------------------------ Hóa đơn ------------------------------------------------ */
 static function calc($b,$r,$s,$elec_new,$water_new,$other=0,$other_note='',$opt=[]){ /* fix-qa: $opt */
  /* fix-qa F3/F4: $opt = reset (đã thay đồng hồ → chỉ số mới là mốc), fixed=false (chỉ tính điện nước), prorate (tính tiền phòng theo ngày ở), period.
     Chỉ số thấp hơn chỉ số cũ phải được chặn trước khi gọi calc() (xem readings_errors). */
  $opt=(array)$opt;$elec_old=(int)$r->elec_last;$water_old=(int)$r->water_last;
  if(!empty($opt['reset'])){if((int)$elec_new<$elec_old)$elec_old=(int)$elec_new;if((int)$water_new<$water_old)$water_old=(int)$water_new;}
  $eu=max(0,(int)$elec_new-$elec_old);$wu=max(0,(int)$water_new-$water_old);
  $people=max(1,(int)$s->people);$fixed=!isset($opt['fixed'])||$opt['fixed'];
  $elec=$eu*(int)$b->elec_price;$water=$b->water_mode==='person'?($fixed?$people*(int)$b->water_person:0):$wu*(int)$b->water_price;
  $svc=0;$detail=[];if($fixed)foreach($b->services_list as $x){$amt=(int)$x['price']*($x['per']==='person'?$people:1);$svc+=$amt;$detail[]=['name'=>$x['name'],'amount'=>$amt];}
  $rent=$fixed?(int)$s->rent:0;$rent_note='';
  if($fixed&&!empty($opt['prorate'])&&!empty($opt['period'])){$pr=self::prorate($s,$opt['period'],$opt['until']??null);if($pr){$rent=$pr['rent'];$rent_note=$pr['note'];}}
  return ['elec_old'=>$elec_old,'elec_new'=>max($elec_old,(int)$elec_new),'water_old'=>$water_old,'water_new'=>max($water_old,(int)$water_new),'rent'=>$rent,'rent_note'=>$rent_note,'elec_amount'=>$elec,'water_amount'=>$water,'services_amount'=>$svc,'services_detail'=>wp_json_encode($detail,JSON_UNESCAPED_UNICODE),'other_amount'=>(int)$other,'other_note'=>mb_substr($other_note,0,190),'total'=>max(0,$rent+$elec+$water+$svc+(int)$other)];
 }
 /** fix-qa F4: tiền phòng theo ngày ở = giá thuê × số ngày ở trong tháng / số ngày của tháng (làm tròn đến đồng).
  Ngày ở tính từ max(ngày vào ở, ngày 1) đến min(ngày trả phòng/báo trả, cuối tháng), tính cả hai đầu. Null nếu ở trọn tháng. */
 static function prorate($s,$period,$until=null){
  if(!preg_match('/^(\d{4})-(\d{2})$/',(string)$period,$m))return null;
  $first=$period.'-01';$dim=(int)date('t',strtotime($first));$last=$period.'-'.sprintf('%02d',$dim);
  $from=max($first,(string)$s->start_date);$to=$until?:($s->leave_date?:$last);$to=min($last,(string)$to);
  if($to<$from)return null;$days=(int)round((strtotime($to)-strtotime($from))/DAY_IN_SECONDS)+1;
  if($days>=$dim)return null;
  return ['rent'=>(int)round((int)$s->rent*$days/$dim),'days'=>$days,'note'=>$days.'/'.$dim.' ngày ('.date('d/m',strtotime($from)).'–'.date('d/m',strtotime($to)).')'];
 }
 /** fix-qa F4: tháng đầu (vào ở trong kỳ) hoặc tháng cuối (báo trả trong kỳ) → cho phép tính theo ngày. */
 static function can_prorate($s,$period){return substr((string)$s->start_date,0,7)===$period||($s->leave_date&&substr((string)$s->leave_date,0,7)===$period);}
 static function invoice_by_token($tok){global $wpdb;return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE token=%s',$tok));}
 /** 3.34: các hóa đơn CŨ HƠN của cùng hợp đồng còn nợ (nợ kỳ trước) – tính động, không cộng vào tổng hóa đơn để không bị tính trùng. */
 static function older_due($i){global $wpdb;return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE stay_id=%d AND id<>%d AND status<>\'paid\' AND (period<%s OR (period=%s AND id<%d)) ORDER BY period,id',$i->stay_id,$i->id,$i->period,$i->period,$i->id));}
 static function due($i){return max(0,(int)$i->total-(int)$i->paid);}
 static function sum_due($rows){$t=0;foreach($rows as $x)$t+=self::due($x);return $t;}
 static function plabel($i){return 'T'.substr($i->period,5).'/'.substr($i->period,0,4).(($i->kind??'')==='final'?' (trả phòng)':'');}
 /** Tất cả hóa đơn còn nợ của một hợp đồng (cũ trước). */
 static function stay_due($stay_id){global $wpdb;return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE stay_id=%d AND status<>\'paid\' ORDER BY period,id',$stay_id));}
 /** Ghi nhận thu cho một hóa đơn (không vượt số còn nợ). Trả về số tiền đã ghi. */
 static function apply_pay($i,$amt,$method){
  global $wpdb;$amt=min((int)$amt,self::due($i));if($amt<=0)return 0;
  $log=json_decode((string)$i->payments,true)?:[];$log[]=['at'=>current_time('mysql'),'amount'=>$amt,'method'=>$method];
  $paid=(int)$i->paid+$amt;$st=$paid>=(int)$i->total?'paid':'partial';
  $ok=$wpdb->update(self::t('invoices'),['paid'=>$paid,'status'=>$st,'payments'=>wp_json_encode($log,JSON_UNESCAPED_UNICODE),'paid_at'=>$st==='paid'?current_time('mysql'):null],['id'=>$i->id,'paid'=>(int)$i->paid]);
  return $ok?$amt:0;
 }
 /** Tin nhắn nhắc nợ ngắn (dùng cho SMS/Zalo). */
 static function remind_text($s,$rows,$b=null){
  $tot=self::sum_due($rows);if(!$rows)return '';$last=end($rows);$parts=[];foreach($rows as $x)$parts[]=self::plabel($x).': '.self::money(self::due($x));
  $rn=$s->room??(($rr=self::room($last->room_id))?$rr->name:'');
  $t='Chào '.$s->tenant_name.', phòng '.$rn.' còn '.self::money($tot).' chưa thanh toán ('.implode('; ',$parts).').';
  if($b&&$b->bank_acc)$t.=' CK: '.$b->bank_code.' '.$b->bank_acc.' – '.$b->bank_name.', ND: '.self::transfer_info($b,$last,self::room($last->room_id)).'.';
  return $t.' Chi tiết: '.add_query_arg('hd',$last->token,home_url('/'.self::PAGE.'/')).' Cảm ơn anh/chị!';
 }
 static function invoice_text($i){
  $r=self::room($i->room_id);$b=$r?self::building($r->building_id):null;$s=null;global $wpdb;$s=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('stays').' WHERE id=%d',$i->stay_id));
  [$y,$m]=explode('-',$i->period);
  $t=(($i->kind??'month')==='final'?"HÓA ĐƠN TRẢ PHÒNG – THÁNG $m/$y\n":"HÓA ĐƠN TIỀN PHÒNG THÁNG $m/$y\n")./* fix-qa F4 */($b?$b->name.' – ':'').'Phòng '.($r?$r->name:'').($s?"\nKhách: ".$s->tenant_name:'')."\n";
  $t.='• Tiền phòng'.(!empty($i->rent_note)?' ('.$i->rent_note.')':'').': '.self::money($i->rent)."\n";
  $t.='• Điện: '.$i->elec_old.' → '.$i->elec_new.' = '.($i->elec_new-$i->elec_old).' kWh: '.self::money($i->elec_amount)."\n";
  $t.='• Nước'.($b&&$b->water_mode==='person'?' (theo người)':': '.$i->water_old.' → '.$i->water_new.' = '.($i->water_new-$i->water_old).' m³').': '.self::money($i->water_amount)."\n";
  foreach(json_decode((string)$i->services_detail,true)?:[] as $d)$t.='• '.$d['name'].': '.self::money($d['amount'])."\n";
  if((int)$i->other_amount)$t.='• '.($i->other_note?:'Khác').': '.self::money($i->other_amount)."\n";
  $t.='TỔNG CỘNG: '.self::money($i->total).((int)$i->paid?' · Đã trả: '.self::money($i->paid).' · Còn lại: '.self::money(max(0,(int)$i->total-(int)$i->paid)):'')."\n";
  $old=self::older_due($i);if($old){$od=self::sum_due($old);$ps=[];foreach($old as $x)$ps[]=self::plabel($x).' '.self::money(self::due($x));$t.='• Nợ kỳ trước ('.implode(', ',$ps).'): '.self::money($od)."\nTỔNG CẦN THANH TOÁN: ".self::money(self::due($i)+$od)."\n";}
  if($b&&$b->bank_acc)$t.='Chuyển khoản: '.$b->bank_code.' '.$b->bank_acc.' – '.$b->bank_name."\nNội dung CK: ".self::transfer_info($b,$i,$r)."\n"; /* fix-qa F8 */
  $t.='Xem chi tiết: '.add_query_arg('hd',$i->token,home_url('/'.self::PAGE.'/'));
  return $t;
 }
 static function qr_url($b,$i,$due=null){
  if(!$b||!$b->bank_code||!$b->bank_acc)return '';
  $due=$due===null?max(0,(int)$i->total-(int)$i->paid):(int)$due;
  return 'https://img.vietqr.io/image/'.rawurlencode(strtolower($b->bank_code)).'-'.rawurlencode($b->bank_acc).'-compact2.png?'.http_build_query(['amount'=>$due,'addInfo'=>self::transfer_info($b,$i),'accountName'=>$b->bank_name]); /* fix-qa F8: nội dung CK có mã khu */
 }

 /* ------------------------------------------------ Xử lý form ------------------------------------------------ */
 static function back($tab,$args=[]){wp_safe_redirect(self::url($tab,$args));exit;}
 static function in($k,$d=''){return isset($_POST[$k])?wp_unslash($_POST[$k]):$d;}
 static function int_in($k){return (int)preg_replace('/[^\d]/','',(string)self::in($k,'0'));}
 static function date_in($k){$v=sanitize_text_field(self::in($k));return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)?$v:null;}
 static function upload_photos($field){
  if(empty($_FILES[$field])||!is_array($_FILES[$field]['name']))return [];
  require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/media.php';
  $ids=[];$f=$_FILES[$field];
  for($i=0;$i<count($f['name'])&&$i<10;$i++){
   if($f['error'][$i]!==UPLOAD_ERR_OK||$f['size'][$i]>10*MB_IN_BYTES)continue;
   $ty=wp_check_filetype_and_ext($f['tmp_name'][$i],$f['name'][$i]);if(!in_array($ty['type'],['image/jpeg','image/png','image/webp'],true))continue;
   $_FILES['ndvn_rh_one']=['name'=>$f['name'][$i],'type'=>$ty['type'],'tmp_name'=>$f['tmp_name'][$i],'error'=>0,'size'=>$f['size'][$i]];
   $a=media_handle_upload('ndvn_rh_one',0,[],['test_form'=>false]);if(!is_wp_error($a))$ids[]=(int)$a;
  }
  return $ids;
 }
 static function handle(){
  if(!is_user_logged_in())wp_die('Vui lòng đăng nhập.',403);check_admin_referer('ndvn_rh','_rh');
  if(($_GET['do']??'')==='export_csv')self::export_csv(self::uid());
  if(($_GET['do']??'')==='print'&&class_exists('NDVN_Rental_Docs'))NDVN_Rental_Docs::render(self::uid());
  global $wpdb;$uid=self::uid();$do=sanitize_key(self::in('do'));$now=current_time('mysql');
  switch($do){
   case 'save_building':
    $id=absint(self::in('id'));if($id&&!self::building($id,$uid))wp_die('Không có quyền.',403);
    $svc=[];$names=(array)self::in('svc_name',[]);$prices=(array)self::in('svc_price',[]);$pers=(array)self::in('svc_per',[]);
    foreach($names as $k=>$n){$n=sanitize_text_field($n);$p=(int)preg_replace('/[^\d]/','',(string)($prices[$k]??''));if($n!==''&&$p>0)$svc[]=['name'=>mb_substr($n,0,40),'price'=>$p,'per'=>($pers[$k]??'')==='person'?'person':'room'];}
    $lat=self::in('lat');$lng=self::in('lng');$geo=null;
    if(class_exists('NDVN_Broker_Quick')&&trim((string)self::in('maplink'))!==''){$geo=NDVN_Broker_Quick::coords_from(self::in('maplink'));}
    $row=['owner_id'=>$uid,'name'=>mb_substr(sanitize_text_field(self::in('name')),0,150)?:'Khu trọ của tôi','address'=>mb_substr(sanitize_text_field(self::in('address')),0,255),
     'province'=>absint(self::in('nd_location')),'ward'=>absint(self::in('nd_ward_term')),'elec_price'=>self::int_in('elec_price'),'water_mode'=>self::in('water_mode')==='person'?'person':'meter',
     'water_price'=>self::int_in('water_price'),'water_person'=>self::int_in('water_person'),'services'=>wp_json_encode($svc,JSON_UNESCAPED_UNICODE),'bill_day'=>max(1,min(28,absint(self::in('bill_day')))),
     'bank_code'=>mb_substr(preg_replace('/[^A-Za-z0-9]/','',(string)self::in('bank_code')),0,30),'bank_acc'=>mb_substr(preg_replace('/[^\d]/','',(string)self::in('bank_acc')),0,40),'bank_name'=>mb_substr(sanitize_text_field(self::in('bank_name')),0,100),
     'description'=>mb_substr(sanitize_textarea_field(self::in('description')),0,2000),
     'owner_name'=>mb_substr(sanitize_text_field(self::in('owner_name')),0,120),'owner_idno'=>mb_substr(preg_replace('/\D/','',(string)self::in('owner_idno')),0,20),'owner_phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)self::in('owner_phone')),0,20),'owner_dob'=>self::date_in('owner_dob')];
    if($geo){$row['lat']=$geo[0];$row['lng']=$geo[1];}elseif(is_numeric($lat)&&is_numeric($lng)&&(float)$lat){$row['lat']=(float)$lat;$row['lng']=(float)$lng;}
    $new=self::upload_photos('photos');
    if($id){$old=self::building($id);$row['photos']=self::ids_csv(array_merge(explode(',',(string)$old->photos),$new));$wpdb->update(self::t('buildings'),$row,['id'=>$id]);}
    else{$row['photos']=self::ids_csv($new);$row['created']=$now;$wpdb->insert(self::t('buildings'),$row);$id=$wpdb->insert_id;}
    foreach(self::rooms($uid,$id) as $r)self::sync_listing($r->id);
    self::back('rooms',['b'=>$id,'ok'=>'building']);
   case 'save_room':
    $id=absint(self::in('id'));$bid=absint(self::in('building_id'));if(!self::building($bid,$uid))wp_die('Không có quyền.',403);if($id&&!self::room($id,$uid))wp_die('Không có quyền.',403);
    $row=['building_id'=>$bid,'owner_id'=>$uid,'name'=>mb_substr(sanitize_text_field(self::in('name')),0,60)?:'Phòng','floor'=>mb_substr(sanitize_text_field(self::in('floor')),0,20),'area'=>max(0,(float)str_replace(',','.',(string)self::in('area'))),
     'price'=>self::int_in('price'),'deposit'=>self::int_in('deposit'),'max_people'=>max(1,min(20,absint(self::in('max_people')))),'amenities'=>mb_substr(sanitize_text_field(self::in('amenities')),0,500),'auto_list'=>self::in('auto_list')?1:0,'note'=>mb_substr(sanitize_textarea_field(self::in('note')),0,1000)];
    /* fix-qa F10: khóa theo khu + kiểm tra trùng tên (building_id,name) → bấm "Thêm phòng" song song không tạo phòng trùng. */
    $back=$id?['room',['id'=>$id]]:['rooms',['b'=>$bid]];
    if(!self::lock('b'.$bid))self::fail($back[0],$back[1],'Đang lưu phòng khác của khu này, vui lòng thử lại sau vài giây.');
    if($id){
     if($wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::t('rooms').' WHERE building_id=%d AND name=%s AND id<>%d LIMIT 1',$bid,$row['name'],$id)))self::fail('room',['id'=>$id],'Khu trọ này đã có phòng tên “'.$row['name'].'”. Chọn tên khác.');
     $new=self::upload_photos('photos');
     $old=self::room($id);$keep=array_diff(explode(',',(string)$old->photos),array_map('strval',(array)self::in('remove_photos',[])));$row['photos']=self::ids_csv(array_merge($keep,$new));$wpdb->update(self::t('rooms'),$row,['id'=>$id]);
     self::unlock('b'.$bid);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'saved','ls'=>$ls]);
    }
    $count=max(1,min(50,absint(self::in('count'))));$base=$row['name'];$names=[];
    for($k=0;$k<$count;$k++)$names[]=$count>1?(is_numeric($base)?(string)((int)$base+$k):$base.' '.($k+1)):$base;
    $dup=$wpdb->get_col($wpdb->prepare('SELECT name FROM '.self::t('rooms').' WHERE building_id=%d AND name IN ('.implode(',',array_fill(0,count($names),'%s')).')',array_merge([$bid],$names)));
    if($dup)self::fail('rooms',['b'=>$bid],'Khu trọ này đã có phòng: '.implode(', ',array_slice($dup,0,10)).'. Đổi tên hoặc số phòng bắt đầu.');
    $new=self::upload_photos('photos');$codes=[];
    foreach($names as $nm){$rr=$row;$rr['name']=$nm;$rr['status']='vacant';$rr['photos']=self::ids_csv($new);$rr['elec_last']=self::int_in('elec_last');$rr['water_last']=self::int_in('water_last');$rr['created']=$now;
     if($wpdb->insert(self::t('rooms'),$rr)){$codes[]=self::sync_listing($wpdb->insert_id);}}
    self::unlock('b'.$bid);
    self::back('rooms',['b'=>$bid,'ok'=>'room','n'=>count($codes),'ls'=>implode('.',$codes)]);
   case 'checkin':
    $id=absint(self::in('id'));$r=self::room($id,$uid);if(!$r||self::stay($id))wp_die('Phòng không hợp lệ hoặc đang có khách.',403);
    $start=self::date_in('start_date')?:current_time('Y-m-d');
    $wpdb->insert(self::t('stays'),['room_id'=>$id,'owner_id'=>$uid,'tenant_name'=>mb_substr(sanitize_text_field(self::in('tenant_name')),0,120)?:'Khách thuê','tenant_phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)self::in('tenant_phone')),0,20),
     'tenant_idno'=>mb_substr(preg_replace('/[^\dA-Za-z]/','',(string)self::in('tenant_idno')),0,20),'people'=>max(1,min(20,absint(self::in('people')))),'vehicles'=>mb_substr(sanitize_text_field(self::in('vehicles')),0,120),
     'start_date'=>$start,'end_date'=>self::date_in('end_date'),'rent'=>self::int_in('rent')?:(int)$r->price,'deposit'=>self::int_in('deposit'),'elec_start'=>self::int_in('elec_start'),'water_start'=>self::int_in('water_start'),'status'=>'active','note'=>mb_substr(sanitize_textarea_field(self::in('note')),0,1000),'created'=>$now]);
    $sid=$wpdb->insert_id;
    $wpdb->insert(self::t('occupants'),['stay_id'=>$sid,'owner_id'=>$uid,'is_main'=>1,'name'=>mb_substr(sanitize_text_field(self::in('tenant_name')),0,120)?:'Khách thuê','idno'=>mb_substr(preg_replace('/\D/','',(string)self::in('tenant_idno')),0,20),'dob'=>self::date_in('tenant_dob'),'phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)self::in('tenant_phone')),0,20),'address'=>mb_substr(sanitize_text_field(self::in('tenant_address')),0,255),'residence'=>self::in('tenant_residence')?'done':'none','residence_date'=>self::in('tenant_residence')?current_time('Y-m-d'):null,'gender'=>in_array(self::in('tenant_gender'),['nam','nu'],true)?self::in('tenant_gender'):'','relation'=>'Chủ hộ','created'=>$now]);
    $wpdb->update(self::t('rooms'),['status'=>'occupied','available_from'=>null,'elec_last'=>self::int_in('elec_start'),'water_last'=>self::int_in('water_start'),'res_name'=>'','res_phone'=>'','res_amount'=>0,'res_until'=>null,'res_date'=>null],['id'=>$id]); /* 3.34: tiền cọc giữ chỗ đã chuyển vào hợp đồng */
    $ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'checkin','ls'=>$ls]); /* fix-qa F7 */
   case 'reserve':
    $id=absint(self::in('id'));$r=self::room($id,$uid);if(!$r)wp_die('Không có quyền.',403);
    if(self::stay($id))self::fail('room',['id'=>$id],'Phòng đang có khách thuê – không thể đánh dấu “đã cọc giữ phòng”.'); /* fix-qa F5 */
    if($r->status==='maintenance')self::fail('room',['id'=>$id],'Phòng đang sửa – bấm “Sửa xong” trước.');
    /* 3.34: lưu người cọc giữ chỗ, số tiền, hạn giữ phòng → khi nhận khách tự điền sẵn. */
    $res=['status'=>'reserved','res_name'=>mb_substr(sanitize_text_field(self::in('res_name')),0,120),'res_phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)self::in('res_phone')),0,20),'res_amount'=>self::int_in('res_amount'),'res_until'=>self::date_in('res_until'),'res_date'=>$r->status==='reserved'&&$r->res_date?$r->res_date:current_time('Y-m-d')];
    $wpdb->update(self::t('rooms'),$res,['id'=>$id]);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'reserved','ls'=>$ls]);
   case 'unreserve':
    $id=absint(self::in('id'));$r=self::room($id,$uid);if(!$r||$r->status!=='reserved')wp_die('Phòng không ở trạng thái giữ chỗ.',403);
    $wpdb->update(self::t('rooms'),['status'=>'vacant','res_name'=>'','res_phone'=>'','res_amount'=>0,'res_until'=>null,'res_date'=>null],['id'=>$id]);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'unreserved','ls'=>$ls]);
   case 'leaving':
    $id=absint(self::in('id'));$r=self::room($id,$uid);$s=self::stay($id);if(!$r||!$s)wp_die('Phòng không có khách.',403);
    $d=self::date_in('leave_date');
    if($d){$wpdb->update(self::t('stays'),['leave_date'=>$d],['id'=>$s->id]);$wpdb->update(self::t('rooms'),['status'=>'leaving','available_from'=>$d],['id'=>$id]);}
    else{$wpdb->update(self::t('stays'),['leave_date'=>null],['id'=>$s->id]);$wpdb->update(self::t('rooms'),['status'=>'occupied','available_from'=>null],['id'=>$id]);}
    $ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'status','ls'=>$ls]);
   case 'save_stay':
    $id=absint(self::in('id'));$r=self::room($id,$uid);$s=$r?self::stay($id):null;if(!$s)wp_die('Phòng không có khách.',403);
    $up=['end_date'=>self::date_in('end_date'),'rent'=>self::int_in('rent')?:(int)$s->rent,'deposit'=>self::int_in('deposit'),'people'=>max(1,min(20,absint(self::in('people')))),'vehicles'=>mb_substr(sanitize_text_field(self::in('vehicles')),0,120),'note'=>mb_substr(sanitize_textarea_field(self::in('note')),0,1000)];
    $sd=self::date_in('start_date');if($sd)$up['start_date']=$sd;
    $wpdb->update(self::t('stays'),$up,['id'=>$s->id]);self::back('room',['id'=>$id,'ok'=>'stay']);
   case 'save_occupant':
    $sid=absint(self::in('stay_id'));$st=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('stays').' WHERE id=%d AND owner_id=%d',$sid,$uid));if(!$st)wp_die('Không có quyền.',403);
    $oid=absint(self::in('occ_id'));
    $row=['name'=>mb_substr(sanitize_text_field(self::in('occ_name')),0,120)?:'Người ở','idno'=>mb_substr(preg_replace('/\D/','',(string)self::in('occ_idno')),0,20),'dob'=>self::date_in('occ_dob'),'phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)self::in('occ_phone')),0,20),'address'=>mb_substr(sanitize_text_field(self::in('occ_address')),0,255),'residence'=>self::in('occ_residence')==='done'?'done':'none','residence_date'=>self::date_in('occ_residence_date'),'note'=>mb_substr(sanitize_text_field(self::in('occ_note')),0,190),'gender'=>in_array(self::in('occ_gender'),['nam','nu'],true)?self::in('occ_gender'):'','relation'=>mb_substr(sanitize_text_field(self::in('occ_relation')),0,40)];
    if($row['residence']==='done'&&!$row['residence_date'])$row['residence_date']=current_time('Y-m-d');
    if($oid){$o=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('occupants').' WHERE id=%d AND stay_id=%d',$oid,$sid));if(!$o)wp_die('Không có quyền.',403);$wpdb->update(self::t('occupants'),$row,['id'=>$oid]);
     if($o->is_main)$wpdb->update(self::t('stays'),['tenant_name'=>$row['name'],'tenant_idno'=>$row['idno'],'tenant_phone'=>$row['phone']],['id'=>$sid]);}
    else $wpdb->insert(self::t('occupants'),array_merge($row,['stay_id'=>$sid,'owner_id'=>$uid,'is_main'=>0,'created'=>$now]));
    $n=(int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM '.self::t('occupants').' WHERE stay_id=%d',$sid));if($n>(int)$st->people)$wpdb->update(self::t('stays'),['people'=>$n],['id'=>$sid]);
    wp_safe_redirect(self::url('room',['id'=>absint(self::in('room_id')),'ok'=>'occupant']).'#nguoi-o');exit;
   case 'delete_occupant':
    $oid=absint(self::in('occ_id'));$wpdb->query($wpdb->prepare('DELETE FROM '.self::t('occupants').' WHERE id=%d AND owner_id=%d AND is_main=0',$oid,$uid));
    wp_safe_redirect(self::url('room',['id'=>absint(self::in('room_id')),'ok'=>'occupant']).'#nguoi-o');exit;
   case 'checkout':
    $id=absint(self::in('id'));if(!self::room($id,$uid))wp_die('Phòng không có khách.',403);
    if(!self::lock('co'.$id))self::fail('room',['id'=>$id],'Đang xử lý trả phòng, vui lòng chờ vài giây.');
    $r=self::room($id,$uid);$s=self::stay($id);if(!$r||!$s){self::unlock_all();wp_die('Phòng không có khách.',403);}
    /* fix-qa F3/F4: chỉ số cuối không được thấp hơn chỉ số đã chốt; ô trống = giữ chỉ số cũ. */
    $ed=preg_replace('/\D/','',(string)self::in('elec_end'));$wd=preg_replace('/\D/','',(string)self::in('water_end'));
    $e=$ed===''?(int)$r->elec_last:(int)$ed;$w=$wd===''?(int)$r->water_last:(int)$wd;$b=self::building($r->building_id);
    if($b->water_mode==='person')$w=(int)$r->water_last;
    $er=[];if($e<(int)$r->elec_last)$er[]='chỉ số điện cuối ('.$e.') thấp hơn chỉ số đã chốt ('.(int)$r->elec_last.')';if($w<(int)$r->water_last)$er[]='chỉ số nước cuối ('.$w.') thấp hơn chỉ số đã chốt ('.(int)$r->water_last.')';
    if($er)self::fail('room',['id'=>$id],'Chưa trả phòng '.$r->name.': '.implode('; ',$er).'.');
    /* 3.34 quyết toán cọc: khấu trừ hư hỏng → ghi vào hóa đơn trả phòng; tích "Trừ vào cọc" → lấy tiền cọc trả các hóa đơn còn nợ (cũ trước), phần còn lại hoàn cho khách. */
    $damage=self::int_in('damage');$dnote=mb_substr(sanitize_text_field(self::in('deduct_note')),0,120);$offset=(bool)self::in('offset');
    $rf=$offset?'':preg_replace('/\D/','',(string)self::in('refund'));
    if($rf!==''&&(int)$rf>(int)$s->deposit)self::fail('room',['id'=>$id],'Số tiền hoàn cọc '.self::money((int)$rf).' lớn hơn tiền cọc đã nhận '.self::money($s->deposit).'. Sửa lại số tiền hoặc cập nhật tiền cọc ở mục “Sửa hợp đồng”.');
    /* fix-qa F4: lập hóa đơn trả phòng cho kỳ hiện tại – điện nước từ lần chốt trước; tiền phòng + phí dịch vụ chỉ tính khi kỳ này chưa có hóa đơn tháng. */
    $inv_id=0;$period=current_time('Y-m');$fi=(bool)self::in('final_invoice');
    if($fi||$damage>0){
     $has_month=(int)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::t('invoices').' WHERE stay_id=%d AND period=%s AND kind=\'month\'',$s->id,$period));
     $dn=$damage>0?('Bồi thường'.($dnote!==''?': '.$dnote:' hư hỏng')):'';
     if($fi){$c=self::calc($b,$r,$s,$e,$w,$damage,$dn,['fixed'=>!$has_month,'prorate'=>(bool)self::in('prorate'),'period'=>$period,'until'=>current_time('Y-m-d')]);if($has_month)$c['rent_note']='đã tính trong hóa đơn tháng';}
     else{$c=self::calc($b,$r,$s,(int)$r->elec_last,(int)$r->water_last,$damage,$dn,['fixed'=>false]);$c['rent_note']='chỉ khấu trừ';}
     $ex=$wpdb->get_row($wpdb->prepare('SELECT id FROM '.self::t('invoices').' WHERE stay_id=%d AND period=%s AND kind=\'final\'',$s->id,$period));
     if(!$ex&&(int)$c['total']>0&&$wpdb->insert(self::t('invoices'),array_merge($c,['room_id'=>$id,'stay_id'=>$s->id,'owner_id'=>$uid,'period'=>$period,'kind'=>'final','status'=>'unpaid','token'=>wp_generate_password(24,false,false),'created'=>$now])))$inv_id=(int)$wpdb->insert_id;
    }
    $notes=[];
    if($offset){
     $left=(int)$s->deposit;
     foreach(self::stay_due($s->id) as $x){if($left<=0)break;$got=self::apply_pay($x,min($left,self::due($x)),'Trừ tiền cọc');if($got){$left-=$got;$notes[]=self::plabel($x).' '.self::money($got);}}
     $rf=(string)$left;
    }
    $remain=self::sum_due(self::stay_due($s->id));
    $dn_save=$notes?'Trừ cọc: '.implode('; ',$notes).($damage>0?' (gồm khấu trừ '.self::money($damage).($dnote!==''?' – '.$dnote:'').')':''):($damage>0?'Khấu trừ '.self::money($damage).($dnote!==''?' – '.$dnote:''):$dnote);
    $wpdb->update(self::t('stays'),['status'=>'ended','ended_at'=>$now,'leave_date'=>$s->leave_date?:current_time('Y-m-d'),'elec_end'=>$e,'water_end'=>$w,'refund'=>$rf===''?null:min((int)$rf,4294967295),'deduct_note'=>mb_substr($dn_save,0,190),'note'=>trim($s->note.(trim((string)self::in('checkout_note'))!==''?"\nTrả phòng: ".sanitize_textarea_field(self::in('checkout_note')):''))],['id'=>$s->id]);
    $up=['status'=>self::in('next')==='maintenance'?'maintenance':'vacant','available_from'=>null,'elec_last'=>$e,'water_last'=>$w];
    $wpdb->update(self::t('rooms'),$up,['id'=>$id]);self::unlock('co'.$id);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'checkout','ls'=>$ls,'inv'=>$inv_id,'fi'=>$fi?1:0,'sid'=>$s->id,'rf'=>$rf===''?'':(int)$rf,'rm'=>$remain]);
   case 'maintenance':
    $id=absint(self::in('id'));$r=self::room($id,$uid);if(!$r||self::stay($id))wp_die('Không đổi được trạng thái.',403);
    $wpdb->update(self::t('rooms'),['status'=>$r->status==='maintenance'?'vacant':'maintenance'],['id'=>$id]);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'status','ls'=>$ls]); /* fix-qa F7 */
   case 'relist':
    $id=absint(self::in('id'));if(!self::room($id,$uid))wp_die('Không có quyền.',403);$ls=self::sync_listing($id);self::back('room',['id'=>$id,'ok'=>'relist','ls'=>$ls]); /* fix-qa F7 */
   case 'delete_room':
    $id=absint(self::in('id'));$r=self::room($id,$uid);if(!$r||self::stay($id))wp_die('Không xóa được phòng đang có khách.',403);
    if($r->listing_id&&get_post($r->listing_id))wp_trash_post($r->listing_id);$wpdb->delete(self::t('rooms'),['id'=>$id]);self::back('rooms',['b'=>$r->building_id,'ok'=>'deleted']);
   case 'readings':
    /* fix-qa F1/F3: hóa đơn theo hợp đồng (stay) + kỳ; chặn chỉ số lùi (trừ khi tích "Thay đồng hồ"); không bao giờ ghi đè hóa đơn của hợp đồng khác. */
    $period=preg_match('/^\d{4}-\d{2}$/',(string)self::in('period'))?self::in('period'):current_time('Y-m');$made=0;$skip=0;$rows=(array)self::in('room',[]);
    $keep=['period'=>$period,'room'=>$rows];
    if(!self::lock('rd'.$uid))self::fail('readings',[],'Đang tạo hóa đơn, chờ vài giây rồi thử lại.',$keep);
    $todo=[];$errs=[];
    foreach($rows as $rid=>$v){
     $rid=absint($rid);$v=(array)$v;$r=$rid?self::room($rid,$uid):null;$s=$r?self::stay($rid):null;if(!$r||!$s)continue;
     $er=preg_replace('/\D/','',(string)($v['elec']??''));$wr=preg_replace('/\D/','',(string)($v['water']??''));if($er===''&&$wr==='')continue;
     $b=self::building($r->building_id);$reset=!empty($v['reset']);
     $ex=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE stay_id=%d AND period=%s AND kind=\'month\'',$s->id,$period));
     if($ex&&$ex->status!=='unpaid'){$skip++;continue;}
     $base=clone $r;if($ex){$base->elec_last=$ex->elec_old;$base->water_last=$ex->water_old;}
     $en=$er===''?(int)$r->elec_last:(int)$er;$wn=$wr===''?(int)$r->water_last:(int)$wr;if($b->water_mode==='person')$wn=(int)$base->water_last;
     if(!$reset){
      if($en<(int)$base->elec_last)$errs[]='Phòng '.$r->name.': số điện mới ('.$en.') thấp hơn số cũ ('.(int)$base->elec_last.').';
      if($wn<(int)$base->water_last)$errs[]='Phòng '.$r->name.': số nước mới ('.$wn.') thấp hơn số cũ ('.(int)$base->water_last.').';
     }
     $todo[]=[$r,$s,$b,$base,$ex,$en,$wn,$reset,$v];
    }
    if($errs)self::fail('readings',[],'Chưa tạo hóa đơn nào. '.implode(' ',$errs).' Nếu đã thay đồng hồ mới, tích ô “Thay đồng hồ” của phòng đó.',$keep);
    foreach($todo as [$r,$s,$b,$base,$ex,$en,$wn,$reset,$v]){
     $c=self::calc($b,$base,$s,$en,$wn,(int)preg_replace('/[^\d\-]/','',(string)($v['other']??'0')),sanitize_text_field($v['other_note']??''),['reset'=>$reset,'prorate'=>!empty($v['prorate'])&&self::can_prorate($s,$period),'period'=>$period]);
     if($ex)$ok=$wpdb->update(self::t('invoices'),$c,['id'=>$ex->id,'stay_id'=>$s->id,'status'=>'unpaid'])!==false;
     else $ok=(bool)$wpdb->insert(self::t('invoices'),array_merge($c,['room_id'=>$r->id,'stay_id'=>$s->id,'owner_id'=>$uid,'period'=>$period,'kind'=>'month','status'=>'unpaid','token'=>wp_generate_password(24,false,false),'created'=>$now]));
     if(!$ok)continue;
     $wpdb->update(self::t('rooms'),['elec_last'=>$c['elec_new'],'water_last'=>$c['water_new']],['id'=>$r->id]);$made++;
    }
    self::unlock('rd'.$uid);
    self::back('invoices',['period'=>$period,'ok'=>'made','n'=>$made,'sk'=>$skip]);
   case 'pay':
    /* fix-qa F2: không nhận thu vượt số còn phải thu; khóa chống bấm 2 lần. */
    $id=absint(self::in('id'));
    if(!self::lock('pay'.$id))self::fail('invoice',['id'=>$id],'Đang ghi nhận một khoản thu khác của hóa đơn này, thử lại sau vài giây.');
    $i=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE id=%d AND owner_id=%d',$id,$uid));if(!$i){self::unlock_all();wp_die('Không có quyền.',403);}
    $due=max(0,(int)$i->total-(int)$i->paid);if($due<=0){self::unlock_all();self::back('invoice',['id'=>$id]);}
    $amt=self::in('full')?$due:self::int_in('amount');
    if($amt<=0)self::fail('invoice',['id'=>$id],'Nhập số tiền đã thu.');
    if($amt>$due)self::fail('invoice',['id'=>$id],'Số tiền thu '.self::money($amt).' lớn hơn số còn phải thu '.self::money($due).'. Nhập tối đa '.self::money($due).' hoặc bấm “Đã thu đủ”.');
    $log=json_decode((string)$i->payments,true)?:[];$log[]=['at'=>$now,'amount'=>$amt,'method'=>sanitize_text_field(self::in('method','Tiền mặt'))];
    $paid=(int)$i->paid+$amt;$st=$paid>=(int)$i->total?'paid':'partial';
    $wpdb->update(self::t('invoices'),['paid'=>$paid,'status'=>$st,'payments'=>wp_json_encode($log,JSON_UNESCAPED_UNICODE),'paid_at'=>$st==='paid'?$now:null],['id'=>$id,'paid'=>(int)$i->paid]);
    self::unlock('pay'.$id);self::back('invoice',['id'=>$id,'ok'=>'paid']);
   case 'pay_all':
    /* 3.34: thu đủ hóa đơn này + toàn bộ nợ kỳ trước của cùng hợp đồng (cũ trước). */
    $id=absint(self::in('id'));$i=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE id=%d AND owner_id=%d',$id,$uid));if(!$i)wp_die('Không có quyền.',403);
    if(!self::lock('payst'.$i->stay_id))self::fail('invoice',['id'=>$id],'Đang ghi nhận một khoản thu khác, thử lại sau vài giây.');
    $method=sanitize_text_field(self::in('method','Tiền mặt'));$n=0;
    foreach(array_merge(self::older_due($i),[$i]) as $x){$x=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE id=%d',$x->id));if($x&&self::apply_pay($x,self::due($x),$method))$n++;}
    self::unlock('payst'.$i->stay_id);self::back('invoice',['id'=>$id,'ok'=>'paidall','n'=>$n]);
   case 'delete_invoice':
    $id=absint(self::in('id'));$i=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE id=%d AND owner_id=%d',$id,$uid));if(!$i||$i->status!=='unpaid')wp_die('Chỉ xóa được hóa đơn chưa thu.',403);
    $last=$wpdb->get_var($wpdb->prepare('SELECT MAX(id) FROM '.self::t('invoices').' WHERE room_id=%d',$i->room_id));
    /* fix-qa: chỉ trả chỉ số về mốc cũ nếu phòng vẫn đang ở đúng chỉ số của hóa đơn này (tránh làm sai chỉ số của khách mới). */
    $rm=self::room($i->room_id);
    if((int)$last===(int)$i->id&&$rm&&(int)$rm->elec_last===(int)$i->elec_new&&(int)$rm->water_last===(int)$i->water_new)$wpdb->update(self::t('rooms'),['elec_last'=>$i->elec_old,'water_last'=>$i->water_old],['id'=>$i->room_id]);
    $wpdb->delete(self::t('invoices'),['id'=>$id]);self::back('invoices',['ok'=>'deleted']);
  }
  self::back('overview');
 }

 /* ------------------------------------------------ Nhắc việc hằng ngày ------------------------------------------------ */
 /* fix-qa F9: chống gửi trùng. Mốc đã gửi lưu ở stays.reminders (JSON: kind => ngày/hạn) cho nhắc theo hợp đồng,
    và user meta _ndvn_rh_sent cho nhắc theo chủ trọ. Mỗi loại tối đa 1 lần/hợp đồng/ngày; "sắp hết hạn" chỉ 1 lần lúc còn ≤7 ngày và 1 lần lúc còn ≤1 ngày. */
 static function stay_sent($s,$kind,$val){$log=json_decode((string)($s->reminders??''),true)?:[];return ($log[$kind]??'')===$val;}
 static function stay_mark($s,$kind,$val){global $wpdb;$log=json_decode((string)($s->reminders??''),true)?:[];$log[$kind]=$val;$s->reminders=wp_json_encode($log);$wpdb->update(self::t('stays'),['reminders'=>$s->reminders],['id'=>$s->id]);}
 static function owner_once($uid,$kind,$day){$log=get_user_meta($uid,'_ndvn_rh_sent',true);$log=is_array($log)?$log:[];if(($log[$kind]??'')===$day)return false;$log[$kind]=$day;update_user_meta($uid,'_ndvn_rh_sent',$log);return true;}
 static function daily(){
  if(!class_exists('NhaDep_AI_Notifications'))return;
  if(!self::lock('daily'))return;
  try{self::daily_run();}finally{self::unlock('daily');}
 }
 static function daily_run(){
  global $wpdb;$today=current_time('Y-m-d');$monday=(int)current_time('w')===1;
  $sel='SELECT s.*,r.name room,r.status room_status,b.name building FROM '.self::t('stays').' s JOIN '.self::t('rooms').' r ON r.id=s.room_id JOIN '.self::t('buildings').' b ON b.id=r.building_id WHERE s.status=\'active\' ';
  foreach($wpdb->get_results($wpdb->prepare($sel.'AND s.end_date IS NOT NULL AND s.end_date BETWEEN %s AND %s AND s.leave_date IS NULL AND r.status<>\'leaving\'',$today,gmdate('Y-m-d',strtotime($today.' +7 days')))) as $s){
   $left=(int)round((strtotime($s->end_date)-strtotime($today))/DAY_IN_SECONDS);$kind=$left<=1?'exp1':'exp7';
   if(self::stay_sent($s,$kind,$s->end_date))continue; // mốc gắn với ngày hết hạn → gia hạn thì nhắc lại theo hạn mới
   if($kind==='exp1')self::stay_mark($s,'exp7',$s->end_date);
   self::stay_mark($s,$kind,$s->end_date);
   NhaDep_AI_Notifications::add($s->owner_id,'crm','Hợp đồng phòng '.$s->room.' – '.$s->building.' '.($left<=0?'hết hạn hôm nay':($left===1?'hết hạn ngày mai':'còn '.$left.' ngày')),'Khách '.$s->tenant_name.' – hết hạn '.self::date_vn($s->end_date).'. Gia hạn hoặc báo trả phòng để tin tự đăng.',self::url('room',['id'=>$s->room_id]));
  }
  if($monday)foreach($wpdb->get_results('SELECT owner_id, COUNT(*) n, SUM(GREATEST(CAST(total AS SIGNED)-CAST(paid AS SIGNED),0)) due FROM '.self::t('invoices').' WHERE status<>\'paid\' AND created < DATE_SUB(NOW(), INTERVAL 5 DAY) GROUP BY owner_id') as $o){
   if(!self::owner_once((int)$o->owner_id,'debt',$today))continue;
   $bn=$wpdb->get_col($wpdb->prepare('SELECT DISTINCT b.name FROM '.self::t('invoices').' i JOIN '.self::t('rooms').' r ON r.id=i.room_id JOIN '.self::t('buildings').' b ON b.id=r.building_id WHERE i.owner_id=%d AND i.status<>\'paid\' LIMIT 3',$o->owner_id));
   NhaDep_AI_Notifications::add($o->owner_id,'billing','Còn '.$o->n.' hóa đơn tiền phòng chưa thu','Tổng còn nợ '.self::money($o->due).($bn?' – '.implode(', ',$bn):'').'.',self::url('invoices',['status'=>'due']));
  }
  if($monday)foreach($wpdb->get_col('SELECT DISTINCT owner_id FROM '.self::t('stays').' WHERE status=\'active\'') as $own){$cc=self::compliance_counts((int)$own);
   if($cc['rooms']&&self::owner_once((int)$own,'docs',$today))NhaDep_AI_Notifications::add((int)$own,'crm',$cc['rooms'].' phòng trọ chưa đủ giấy tờ / tạm trú',$cc['no_id'].' người thiếu CCCD, '.$cc['no_res'].' người chưa khai báo tạm trú'.($cc['undeclared']?', '.$cc['undeclared'].' người chưa có thông tin':'').'.',self::url('docs'));}
  // Ngày báo trả phòng đã tới mà chưa bấm "Trả phòng" → nhắc (1 lần/ngày).
  foreach($wpdb->get_results($wpdb->prepare($sel.'AND s.leave_date=%s',$today)) as $s){
   if(self::stay_sent($s,'leave',$today))continue;self::stay_mark($s,'leave',$today);
   NhaDep_AI_Notifications::add($s->owner_id,'crm','Hôm nay phòng '.$s->room.' – '.$s->building.' trả phòng','Chốt điện nước, hoàn cọc rồi bấm Trả phòng.',self::url('room',['id'=>$s->room_id]));
  }
 }

 /* ------------------------------------------------ Người ở, giấy tờ & tạm trú ------------------------------------------------ */
 static function occupants($stay_id){global $wpdb;return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::t('occupants').' WHERE stay_id=%d ORDER BY id',$stay_id));}
 /** Hợp đồng chưa có ai trong danh sách người ở → tự thêm người đứng tên (dữ liệu trước 3.6.1). */
 static function ensure_main($s){
  global $wpdb;if($s->status!=='active'||$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::t('occupants').' WHERE stay_id=%d LIMIT 1',$s->id)))return;
  $wpdb->insert(self::t('occupants'),['stay_id'=>$s->id,'owner_id'=>$s->owner_id,'is_main'=>1,'name'=>$s->tenant_name,'idno'=>$s->tenant_idno,'phone'=>$s->tenant_phone,'residence'=>'none','created'=>current_time('mysql')]);
 }
 static function id_state($idno){$d=preg_replace('/\D/','',(string)$idno);if($d==='')return 'missing';if(strlen($d)===12)return 'ok';if(strlen($d)===9)return 'old';return 'invalid';}
 static function mask($idno){$d=preg_replace('/\D/','',(string)$idno);return $d===''?'':(strlen($d)>4?str_repeat('•',strlen($d)-4).substr($d,-4):$d);}
 /** Vấn đề giấy tờ của một người ở. */
 static function occ_issues($o){
  $x=[];$st=self::id_state($o->idno);
  if($st==='missing')$x[]='Thiếu CCCD';elseif($st==='old')$x[]='CMND 9 số – cần CCCD';elseif($st==='invalid')$x[]='Số CCCD sai (phải 12 số)';
  if(!$o->dob)$x[]='Thiếu ngày sinh';if(trim((string)$o->address)==='')$x[]='Thiếu nơi thường trú';
  if($o->residence!=='done')$x[]='Chưa khai báo tạm trú';
  return $x;
 }
 /** Báo cáo theo phòng: [room, stay, occupants, issues[], missing_people]. */
 static function compliance($uid){
  global $wpdb;$out=[];
  $stays=$wpdb->get_results($wpdb->prepare('SELECT s.*,r.name room,r.building_id FROM '.self::t('stays').' s JOIN '.self::t('rooms').' r ON r.id=s.room_id WHERE s.owner_id=%d AND s.status=\'active\' ORDER BY r.building_id, r.name+0, r.name',$uid));
  foreach($stays as $s){
   self::ensure_main($s);$occ=self::occupants($s->id);$issues=[];$people_issues=0;
   foreach($occ as $o){$i=self::occ_issues($o);if($i){$issues[]=['who'=>$o->name,'what'=>$i];$people_issues++;}}
   $missing=max(0,(int)$s->people-count($occ));
   $out[]=['stay'=>$s,'occ'=>$occ,'issues'=>$issues,'missing'=>$missing,'ok'=>!$issues&&!$missing];
  }
  return $out;
 }
 static function compliance_counts($uid){
  $c=['rooms'=>0,'people'=>0,'no_id'=>0,'no_res'=>0,'undeclared'=>0];
  foreach(self::compliance($uid) as $row){if(!$row['ok'])$c['rooms']++;$c['undeclared']+=$row['missing'];
   foreach($row['occ'] as $o){$c['people']++;if(self::id_state($o->idno)!=='ok')$c['no_id']++;if($o->residence!=='done')$c['no_res']++;}}
  return $c;
 }
 static function v_occupants($r,$s){
  self::ensure_main($s);$occ=self::occupants($s->id);$missing=max(0,(int)$s->people-count($occ));
  echo '<section class="rh-card" id="nguoi-o"><h2>Người ở & tạm trú <small class="rh-muted">('.count($occ).'/'.(int)$s->people.' người đã khai)</small></h2>';
  if($missing)echo '<p class="rh-warn">⚠ Phòng có '.(int)$s->people.' người nhưng mới khai '.count($occ).' người. Thêm đủ người ở bên dưới.</p>';
  echo '<ul class="rh-occ">';
  foreach($occ as $o){$iss=self::occ_issues($o);
   echo '<li class="'.($iss?'is-bad':'is-ok').'"><div><strong>'.esc_html($o->name).'</strong>'.($o->is_main?' <span class="rh-chip">Đứng tên</span>':'').' <span class="rh-sub">CCCD '.esc_html(self::mask($o->idno)?:'—').' · '.($o->dob?esc_html(self::date_vn($o->dob)):'chưa có ngày sinh').($o->residence==='done'?' · ✓ Đã khai báo tạm trú'.($o->residence_date?' '.esc_html(self::date_vn($o->residence_date)):''):'').'</span>'.($iss?'<span class="rh-issues">'.esc_html(implode(' · ',$iss)).'</span>':'').'</div>';
   echo '<div class="rh-occ-act"><details><summary>Sửa</summary>'.self::occ_form($r->id,$s->id,$o).'</details><a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('confirm',['occ'=>$o->id])).'">🖨 Giấy xác nhận đang ở trọ</a></div></li>';}
  echo '</ul><details class="rh-sub-card"'.($missing&&!$occ?' open':'').'><summary>+ Thêm người ở</summary>'.self::occ_form($r->id,$s->id,null).'</details>';
  echo '<p class="rh-muted">Khai báo tạm trú qua ứng dụng VNeID, <a href="https://dichvucong.bocongan.gov.vn" target="_blank" rel="noopener">Cổng dịch vụ công Bộ Công an</a> hoặc nộp tờ khai CT01 (nút in ở trên) tại công an phường/xã, rồi đánh dấu “Đã khai báo” kèm ngày và mã hồ sơ để theo dõi. Thời hạn và thủ tục cụ thể theo hướng dẫn của công an phường/xã.</p></section>';
 }
 static function occ_form($room_id,$stay_id,$o){
  $h=self::form_open('save_occupant').'<input type="hidden" name="room_id" value="'.(int)$room_id.'"><input type="hidden" name="stay_id" value="'.(int)$stay_id.'"><input type="hidden" name="occ_id" value="'.($o?(int)$o->id:0).'"><div class="rh-form">';
  $h.='<label>Họ tên *<input name="occ_name" required value="'.esc_attr($o->name??'').'"></label><label>Số CCCD (12 số)<input name="occ_idno" inputmode="numeric" maxlength="12" autocomplete="off" value="'.esc_attr($o->idno??'').'"></label>';
  $g=$o->gender??'';$h.='<label>Giới tính<select name="occ_gender"><option value="">—</option><option value="nam"'.selected($g,'nam',false).'>Nam</option><option value="nu"'.selected($g,'nu',false).'>Nữ</option></select></label><label>Quan hệ với chủ hộ<input name="occ_relation" list="rh-rel" value="'.esc_attr(($o->relation??'')?:(($o->is_main??0)?'Chủ hộ':'')).'" placeholder="Chủ hộ, vợ, con, bạn ở cùng…"><datalist id="rh-rel"><option>Chủ hộ</option><option>Vợ</option><option>Chồng</option><option>Con</option><option>Anh/chị/em</option><option>Bạn ở cùng</option></datalist></label>';
  $h.='<label>Ngày sinh<input type="date" name="occ_dob" value="'.esc_attr($o->dob??'').'"></label><label>Số điện thoại<input name="occ_phone" inputmode="tel" value="'.esc_attr($o->phone??'').'"></label>';
  $h.='<label class="rh-wide">Nơi thường trú<input name="occ_address" value="'.esc_attr($o->address??'').'" placeholder="Xã/phường, tỉnh/thành"></label>';
  $h.='<label>Tạm trú<select name="occ_residence"><option value="none"'.selected($o->residence??'none','none',false).'>Chưa khai báo</option><option value="done"'.selected($o->residence??'','done',false).'>Đã khai báo</option></select></label><label>Ngày khai báo<input type="date" name="occ_residence_date" value="'.esc_attr($o->residence_date??'').'"></label>';
  $h.='<label class="rh-wide">Mã hồ sơ / ghi chú<input name="occ_note" value="'.esc_attr($o->note??'').'" placeholder="VD: mã hồ sơ VNeID"></label></div><button class="rh-btn">'.($o?'Lưu':'Thêm người').'</button></form>';
  if($o&&!$o->is_main)$h.=self::form_open('delete_occupant').'<input type="hidden" name="occ_id" value="'.(int)$o->id.'"><input type="hidden" name="room_id" value="'.(int)$room_id.'"><button class="rh-link rh-danger" onclick="return confirm(\'Xóa người này khỏi danh sách?\')">Xóa khỏi phòng</button></form>';
  return $h;
 }
 static function v_docs($uid){
  $rows=self::compliance($uid);$c=self::compliance_counts($uid);
  echo '<section class="rh-stats rh-stats-4"><div class="'.($c['rooms']?'is-red':'is-green').'"><strong>'.$c['rooms'].'</strong><span>Phòng cần bổ sung</span></div><div class="'.($c['undeclared']?'is-red':'').'"><strong>'.$c['undeclared'].'</strong><span>Người chưa được khai</span></div><div class="'.($c['no_id']?'is-red':'').'"><strong>'.$c['no_id'].'</strong><span>Thiếu / sai CCCD</span></div><div class="'.($c['no_res']?'is-red':'').'"><strong>'.$c['no_res'].'</strong><span>Chưa khai báo tạm trú</span></div></section>';
  $bs=self::buildings($uid);
  $m0=current_time('Y-m');$miss=false;foreach($bs as $b)if(trim((string)$b->owner_name)===''||trim((string)$b->owner_idno)==='')$miss=true;
  echo '<section class="rh-card rh-forms"><h2>Biểu mẫu in cho công an khu vực</h2><p class="rh-muted">Mở ra là bản in khổ A4 đã điền sẵn – bấm “In / Lưu PDF”. Ô còn trống là thông tin chưa nhập, điền tay khi in.</p>';
  foreach($bs as $b){echo '<div class="rh-formrow">'.(count($bs)>1?'<b>'.esc_html($b->name).'</b>':'').'<div class="rh-docbtns">'
   .'<a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('list',['b'=>$b->id])).'">🖨 Danh sách người đang tạm trú / lưu trú</a>'
   .'<a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('left',['b'=>$b->id,'m'=>$m0])).'">🖨 Người đã chuyển đi tháng '.esc_html(date_i18n('m/Y')).'</a>'
   .'<a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('ct01',['b'=>$b->id])).'">🖨 Tờ khai CT01 trống</a>'
   .'<a class="rh-chipbtn" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=ndvn_rh&do=export_csv&b='.(int)$b->id),'ndvn_rh','_rh')).'">⬇ Xuất Excel (CSV)</a></div></div>';}
  echo '<p class="rh-muted">Theo từng phòng (mở phòng): <b>Tờ khai CT01</b>, <b>Văn bản đồng ý cho đăng ký tạm trú</b>, <b>Hợp đồng thuê</b>; mỗi người ở có <b>Giấy xác nhận đang ở trọ</b>.'.($miss?' <a href="'.esc_url(self::url('building')).'">Nhập thông tin chủ nhà</a> để biểu mẫu tự điền phần chủ nhà.':'').'</p></section>';
  if(!$rows){echo '<div class="rh-empty"><p>Chưa có phòng nào đang cho thuê.</p></div>';return;}
  $bad=array_filter($rows,function($x){return !$x['ok'];});$good=count($rows)-count($bad);
  echo '<section class="rh-card"><h2>Phòng cần bổ sung ('.count($bad).')</h2>';
  if(!$bad)echo '<p class="rh-ok">✓ Tất cả phòng đang thuê đã đủ CCCD và khai báo tạm trú.</p>';
  else{echo '<ul class="rh-list rh-docs">';foreach($bad as $x){$s=$x['stay'];
   echo '<li><a href="'.esc_url(self::url('room',['id'=>$s->room_id]).'#nguoi-o').'"><strong>Phòng '.esc_html($s->room).'</strong> – '.esc_html($s->tenant_name).' <small>('.count($x['occ']).'/'.(int)$s->people.' người đã khai)</small>';
   if($x['missing'])echo '<span class="rh-issues">Còn '.(int)$x['missing'].' người chưa có thông tin</span>';
   foreach($x['issues'] as $i)echo '<span class="rh-issues">'.esc_html($i['who'].': '.implode(', ',$i['what'])).'</span>';
   echo '</a></li>';}echo '</ul>';}
  echo '</section><p class="rh-muted">'.(int)$good.' phòng đã đủ giấy tờ. Số liệu dựa trên thông tin chủ trọ tự nhập; NHADATVN.VN không kết nối với hệ thống của cơ quan công an.</p>';
 }
 static function export_csv($uid){
  $b=self::building(absint($_GET['b']??0),$uid);if(!$b)wp_die('Không có quyền.',403);
  global $wpdb;$rows=$wpdb->get_results($wpdb->prepare('SELECT o.*,r.name room,s.start_date,s.end_date FROM '.self::t('occupants').' o JOIN '.self::t('stays').' s ON s.id=o.stay_id JOIN '.self::t('rooms').' r ON r.id=s.room_id WHERE r.building_id=%d AND s.status=\'active\' ORDER BY r.name+0, r.name, o.id',$b->id));
  nocache_headers();header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="nguoi-luu-tru-'.sanitize_title($b->name).'-'.current_time('Ymd').'.csv"');
  $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");
  fputcsv($f,['Phòng','Họ tên','Số CCCD','Ngày sinh','Nơi thường trú','SĐT','Ngày đến ở','Hết hạn HĐ','Tạm trú','Ngày khai báo','Ghi chú']);
  $csv=function($v){$v=(string)$v;return preg_match('/^[=+\-@]/',$v)?"'".$v:$v;}; // chống chèn công thức
  $txt=function($d){$d=preg_replace('/\D/','',(string)$d);return $d===''?'':'="'.$d.'"';}; // chỉ chữ số → giữ số 0 đầu trong Excel
  $tel=function($d){$d=preg_replace('/[^\d+]/','',(string)$d);$d=($d!==''&&$d[0]==='+'?'+':'').str_replace('+','',$d);return $d===''?'':'="'.$d.'"';}; // fix-qa F11: giữ dấu + đầu số
  foreach($rows as $o)fputcsv($f,array_merge(array_map($csv,[$o->room,$o->name]),[$txt($o->idno)],array_map($csv,[$o->dob?date('d/m/Y',strtotime($o->dob)):'',$o->address]),[$tel($o->phone)],array_map($csv,[date('d/m/Y',strtotime($o->start_date)),$o->end_date?date('d/m/Y',strtotime($o->end_date)):'',$o->residence==='done'?'Đã khai báo':'Chưa',$o->residence_date?date('d/m/Y',strtotime($o->residence_date)):'',$o->note])));
  fclose($f);exit;
 }
 /* ------------------------------------------------ Giao diện ------------------------------------------------ */
 static function form_open($do,$extra=''){return '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'" enctype="multipart/form-data" '.$extra.'><input type="hidden" name="action" value="ndvn_rh"><input type="hidden" name="do" value="'.esc_attr($do).'">'.wp_nonce_field('ndvn_rh','_rh',true,false);}
 static function short($v){$v=(float)$v;if(abs($v)>=1e9)return rtrim(rtrim(number_format($v/1e9,2,',','.'),'0'),',').' tỷ';if(abs($v)>=1e6)return rtrim(rtrim(number_format($v/1e6,2,',','.'),'0'),',').' tr';return number_format($v,0,',','.').'đ';}
 static function rname($n){$n=trim((string)$n);return preg_match('/^(phòng|p\.?\s|nhà|căn|kiot|ki ốt)/iu',$n)?$n:'Phòng '.$n;}
 static function print_url($doc,$args=[]){return wp_nonce_url(add_query_arg(array_merge(['action'=>'ndvn_rh','do'=>'print','doc'=>$doc],$args),admin_url('admin-post.php')),'ndvn_rh','_rh');}
 static function chip($st){return '<span class="rh-chip rh-'.esc_attr($st).'">'.esc_html(self::$status[$st]??$st).'</span>';}
 static function flash(){
  /* fix-qa F7: thông báo theo kết quả đồng bộ tin thật (ls=…), không hứa trước. */
  $out='';$e=self::take_err();if($e&&!empty($_GET['err']))$out.='<div class="rh-flash rh-flash-err" role="alert">'.esc_html($e['msg']).'</div>';
  $ok=sanitize_key($_GET['ok']??'');$n=absint($_GET['n']??0);$sk=absint($_GET['sk']??0);
  $m=['building'=>'Đã lưu khu trọ.','room'=>'Đã thêm '.max(1,$n).' phòng.','saved'=>'Đã lưu phòng.','checkin'=>'Đã nhận khách.','checkout'=>'Đã trả phòng.','status'=>'Đã cập nhật trạng thái phòng.','relist'=>'Đã cập nhật tin đăng.','deleted'=>'Đã xóa.',
   'made'=>($n?'Đã tạo/cập nhật '.$n.' hóa đơn.':'Chưa tạo hóa đơn nào – chưa nhập chỉ số mới.').($sk?' '.$sk.' phòng đã thu tiền kỳ này nên không lập lại.':''),'paid'=>'Đã ghi nhận thanh toán.','paidall'=>'Đã ghi nhận thu đủ '.max(1,$n).' hóa đơn (gồm nợ kỳ trước).','reserved'=>'Đã lưu thông tin khách cọc giữ phòng.','unreserved'=>'Đã hủy giữ phòng – phòng trống lại.','occupant'=>'Đã lưu thông tin người ở.','stay'=>'Đã lưu hợp đồng.'];
  if(!isset($m[$ok]))return $out;
  $txt=['new'=>'Đã tự đăng tin – tin mới chờ duyệt lần đầu.','newpub'=>'Đã tự đăng tin.','shown'=>'Tin đăng đang hiển thị.','reshown'=>'Tin đăng đã tự hiện lại.','pending'=>'Tin đăng đang chờ duyệt.',
   'quota'=>'Chưa đăng tin vì vượt giới hạn tin mới trong ngày hoặc hạn mức tin.','noprov'=>'Chưa đăng tin: khu trọ chưa chọn tỉnh/thành.','err'=>'Chưa đăng được tin, bấm “Cập nhật / đăng lại tin”.','hidden'=>'Tin đăng của phòng đã tự ẩn.','off'=>'Tự đăng tin đang tắt.'];
  $codes=array_filter(explode('.',sanitize_text_field(wp_unslash($_GET['ls']??''))),function($c)use($txt){return isset($txt[$c]);});
  $msg=$m[$ok];$cnt=array_count_values($codes);$many=count($codes)>1;
  foreach($cnt as $c=>$k)$msg.=' '.($many?$k.' phòng: ':'').$txt[$c];
  if($ok==='checkout'&&isset($_GET['rf'])&&$_GET['rf']!=='')$msg.=' Hoàn cọc cho khách: '.self::money(absint($_GET['rf'])).'.';
  if($ok==='checkout'&&absint($_GET['rm']??0))$msg.=' Khách còn nợ '.self::money(absint($_GET['rm'])).' (tiền cọc không đủ trừ).';
  if($ok==='made'&&$n)$msg.=' ';
  $inv=absint($_GET['inv']??0);
  if($ok==='made'&&$n)return $out.'<div class="rh-flash">'.esc_html($msg).'<a href="'.esc_url(self::url('send')).'"><b>📤 Gửi hóa đơn cho khách →</b></a></div>';
  return $out.'<div class="rh-flash">'.esc_html($msg).($inv?' <a href="'.esc_url(self::url('invoice',['id'=>$inv])).'">Xem hóa đơn trả phòng →</a>':($ok==='checkout'&&!empty($_GET['fi'])?' Không có khoản nào cần lập hóa đơn trả phòng.':'')).($ok==='checkout'&&absint($_GET['sid']??0)?' <a href="'.esc_url(self::print_url('handover',['stay'=>absint($_GET['sid'])])).'" target="_blank">In biên bản trả phòng →</a>':'').'</div>';
 }
 static function shortcode(){
  if(!empty($_GET['hd']))return self::public_invoice(sanitize_text_field(wp_unslash($_GET['hd'])));
  if(!is_user_logged_in())return '<div class="rh-empty"><h2>Quản lý nhà trọ miễn phí</h2><p>Quản lý phòng, khách thuê, điện nước, hóa đơn và tự đăng tin khi phòng trống.</p><p><a class="rh-btn" href="'.esc_url(function_exists('ndvn_account_login_url')?ndvn_account_login_url(home_url('/'.self::PAGE.'/')):wp_login_url(home_url('/'.self::PAGE.'/'))).'">Đăng nhập để bắt đầu</a></p></div>';
  $uid=self::uid();$tab=sanitize_key($_GET['tab']??'overview');
  /* 3.34: gộp 7 thẻ → 4 thẻ chính. Thu tiền = Chốt điện nước · Hóa đơn · Gửi & nhắc nợ; Thêm = Khách thuê · Giấy tờ · Khu trọ. */
  $tabs=['overview'=>['dashboard','Tổng quan',self::url('overview'),['overview']],'rooms'=>['admin-home','Phòng',self::url('rooms'),['rooms','room']],
   'money'=>['money-alt','Thu tiền',self::url('invoices',['period'=>current_time('Y-m'),'view'=>'receivable']),['money','readings','invoices','invoice','send']],'more'=>['menu-alt','Thêm',self::url('more'),['more','tenants','docs','building']]];
  if($tab==='money'){$tab='invoices';if(empty($_GET['period'])&&empty($_GET['status'])){$_GET['period']=current_time('Y-m');$_GET['view']='receivable';}}
  $titles=['overview'=>'Tổng quan','rooms'=>'Phòng','room'=>'Chi tiết phòng','readings'=>'Chốt điện nước','invoices'=>'Hóa đơn','invoice'=>'Hóa đơn','send'=>'Gửi hóa đơn & nhắc nợ','more'=>'Thêm','tenants'=>'Khách thuê','docs'=>'Giấy tờ & tạm trú','building'=>'Khu trọ'];
  ob_start();
  echo '<div class="rh-app"><header class="rh-top"><div><small>QUẢN LÝ NHÀ TRỌ</small><h1>'.esc_html($titles[$tab]??'Quản lý nhà trọ').'</h1></div><a class="rh-help" href="'.esc_url(home_url('/huong-dan/#chu-tro')).'" style="margin-left:auto;align-self:center;font-size:13px;font-weight:700;color:#007d74;background:#e8f6f4;border-radius:999px;padding:6px 12px;text-decoration:none;white-space:nowrap">❓ Hướng dẫn</a></header>';
  echo '<nav class="rh-tabs rh-tabs4" aria-label="Quản lý nhà trọ">';foreach($tabs as $k=>$v)echo '<a href="'.esc_url($v[2]).'"'.(in_array($tab,$v[3],true)?' aria-current="page"':'').'><span class="dashicons dashicons-'.$v[0].'"></span><span>'.esc_html($v[1]).'</span></a>';echo '</nav>';
  if(in_array($tab,['readings','invoices','invoice','send'],true)){$cur=$tab==='invoice'?'invoices':$tab;echo '<nav class="rh-subnav" aria-label="Thu tiền">';foreach(['readings'=>['⚡','Chốt điện nước',self::url('readings')],'invoices'=>['🧾','Hóa đơn',self::url('invoices',['period'=>current_time('Y-m'),'view'=>'receivable'])],'send'=>['📤','Gửi & nhắc nợ',self::url('send')]] as $k=>$v)echo '<a href="'.esc_url($v[2]).'"'.($cur===$k?' aria-current="page"':'').'><span aria-hidden="true">'.$v[0].'</span> '.esc_html($v[1]).'</a>';echo '</nav>';}
  if(in_array($tab,['tenants','docs','building'],true))echo '<a class="rh-back" href="'.esc_url(self::url('more')).'">← Thêm</a>';
  echo self::flash();
  $bs=self::buildings($uid);
  if(!$bs&&$tab!=='building'){echo '<div class="rh-empty"><h2>Bắt đầu: tạo khu trọ đầu tiên</h2><p>Nhập địa chỉ, giá điện nước và phí dịch vụ một lần. Sau đó thêm phòng – phòng trống sẽ tự đăng tin cho thuê.</p><a class="rh-btn" href="'.esc_url(self::url('building')).'">+ Tạo khu trọ</a></div></div>';return ob_get_clean();}
  switch($tab){case 'rooms':self::v_rooms($uid,$bs);break;case 'room':self::v_room($uid);break;case 'readings':self::v_readings($uid);break;case 'invoices':self::v_invoices($uid);break;case 'invoice':self::v_invoice($uid);break;case 'tenants':self::v_tenants($uid);break;case 'send':self::v_send($uid);break;case 'more':self::v_more($uid,$bs);break;case 'docs':self::v_docs($uid);break;case 'building':self::v_building($uid,$bs);break;default:self::v_overview($uid,$bs);}
  echo '</div>';return ob_get_clean();
 }
 /** Phòng đang thuê chưa lập hóa đơn của tháng: tạm tính tiền phòng + dịch vụ (+ nước theo người). Chưa gồm điện/nước theo đồng hồ. */
 static function unbilled($uid,$period){
  global $wpdb;$out=[];$bc=[];
  $rows=$wpdb->get_results($wpdb->prepare('SELECT s.*,r.name room,r.building_id FROM '.self::t('stays').' s JOIN '.self::t('rooms').' r ON r.id=s.room_id LEFT JOIN '.self::t('invoices').' i ON i.stay_id=s.id AND i.period=%s WHERE s.owner_id=%d AND s.status=\'active\' AND i.id IS NULL ORDER BY r.building_id, r.name+0, r.name',$period,$uid));
  foreach($rows as $s){$b=$bc[$s->building_id]??($bc[$s->building_id]=self::building($s->building_id));$people=max(1,(int)$s->people);$svc=0;
   foreach($b->services_list as $x)$svc+=(int)$x['price']*($x['per']==='person'?$people:1);
   $water=$b->water_mode==='person'?$people*(int)$b->water_person:0;
   $out[]=['stay'=>$s,'expected'=>(int)$s->rent+$svc+$water,'metered'=>$b->water_mode!=='person'];}
  return $out;
 }
 static function v_overview($uid,$bs){
  global $wpdb;$rooms=self::rooms($uid);$cnt=array_fill_keys(array_keys(self::$status),0);foreach($rooms as $r)$cnt[$r->status]=($cnt[$r->status]??0)+1;
  $total=count($rooms);$busy=$cnt['occupied']+$cnt['leaving']+$cnt['reserved'];$period=current_time('Y-m');
  $m=$wpdb->get_row($wpdb->prepare('SELECT COALESCE(SUM(total),0) billed, COALESCE(SUM(paid),0) paid FROM '.self::t('invoices').' WHERE owner_id=%d AND period=%s',$uid,$period));
  $debt=(int)$wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(GREATEST(CAST(total AS SIGNED)-CAST(paid AS SIGNED),0)),0) FROM '/* fix-qa F2 */.self::t('invoices').' WHERE owner_id=%d AND status<>\'paid\'',$uid));
  $un=self::unbilled($uid,$period);$expect=0;foreach($un as $x)$expect+=$x['expected'];$receivable=(int)$m->billed+$expect;$mm=date_i18n('m');
  $tile=function($href,$cls,$val,$label,$hint=''){return '<a class="'.$cls.'" href="'.esc_url($href).'"><strong>'.$val.'</strong><span>'.$label.'</span>'.($hint?'<small>'.$hint.'</small>':'').'</a>';};
  $occ=$total?round($busy*100/$total):0;$col=$receivable?min(100,round($m->paid*100/$receivable)):0;
  $it=function($href,$cls,$val,$label,$hint=''){return '<a class="rh-ov-item '.$cls.'" href="'.esc_url($href).'"><span>'.$label.'</span><strong>'.$val.'</strong>'.($hint?'<small>'.$hint.'</small>':'').'</a>';};
  echo '<section class="rh-ov">'
   .'<div class="rh-ov-card"><div class="rh-ov-head"><b>Phòng</b><span>Lấp đầy '.$occ.'%</span></div><div class="rh-bar"><i style="width:'.$occ.'%"></i></div><div class="rh-ov-row">'
   .$it(self::url('rooms',['st'=>'all']),'',$total,'Tổng phòng')
   .$it(self::url('rooms',['st'=>'busy']),'is-blue',$busy,'Đang thuê')
   .$it(self::url('rooms',['st'=>'vacant']),'is-green',$cnt['vacant'],'Phòng trống')
   .'</div></div>'
   .'<div class="rh-ov-card"><div class="rh-ov-head"><b>Tiền tháng '.$mm.'</b><span>Đã thu '.$col.'%</span></div><div class="rh-bar rh-bar-blue"><i style="width:'.$col.'%"></i></div><div class="rh-ov-row">'
   .$it(self::url('invoices',['period'=>$period,'view'=>'receivable']),'',self::short($receivable),'Phải thu',$un?count($un).' phòng chưa lập HĐ':'')
   .$it(self::url('invoices',['period'=>$period,'status'=>'paid']),'is-blue',self::short($m->paid),'Đã thu')
   .$it(self::url('invoices',['status'=>'due']),$debt?'is-red':'',self::short($debt),'Còn nợ')
   .'</div></div></section>';
  $cc=self::compliance_counts($uid);if($cc['rooms'])echo '<a class="rh-alert" href="'.esc_url(self::url('docs')).'">⚠ <b>'.$cc['rooms'].' phòng</b> chưa đủ giấy tờ: '.($cc['undeclared']?$cc['undeclared'].' người chưa khai, ':'').$cc['no_id'].' thiếu/sai CCCD, '.$cc['no_res'].' chưa khai báo tạm trú → Xem báo cáo</a>';
  $rx=array_filter($rooms,function($r){return $r->status==='reserved'&&!empty($r->res_until)&&$r->res_until<current_time('Y-m-d');});
  foreach($rx as $r)echo '<a class="rh-alert" href="'.esc_url(self::url('room',['id'=>$r->id])).'">⏰ <b>Phòng '.esc_html($r->name).'</b> đã quá hạn giữ phòng ('.esc_html(self::date_vn($r->res_until)).')'.(!empty($r->res_name)?' – '.esc_html($r->res_name):'').' → Nhận khách hoặc hủy giữ phòng</a>';
  echo '<div class="rh-quick rh-quick-2"><a class="rh-btn" href="'.esc_url(self::url('readings')).'">⚡ Chốt điện nước</a>'.($debt?'<a class="rh-btn rh-btn-ghost" href="'.esc_url(self::url('send')).'">📤 Gửi hóa đơn / nhắc nợ</a>':'<a class="rh-btn rh-btn-ghost" href="'.esc_url(self::url('rooms').'#rh-add').'">+ Thêm phòng</a>').'</div>';
  $vac=array_filter($rooms,function($r){return in_array($r->status,['vacant','leaving'],true);});
  echo '<section class="rh-card"><h2>Phòng trống & sắp trống</h2>';
  if(!$vac)echo '<p class="rh-muted">Không có phòng trống. 🎉</p>';else{echo '<ul class="rh-list">';foreach($vac as $r){$lst=$r->listing_id?get_post_status($r->listing_id):'';echo '<li><a href="'.esc_url(self::url('room',['id'=>$r->id])).'"><strong>Phòng '.esc_html($r->name).'</strong> '.self::chip($r->status).($r->available_from?' <small>từ '.esc_html(self::date_vn($r->available_from)).'</small>':'').'<small class="rh-sub">'.esc_html($r->list_note?:'').($lst==='publish'?' <b class="rh-live">● Tin đang hiện</b>':'').'</small></a></li>';}echo '</ul>';}
  echo '</section>';
  $ending=$wpdb->get_results($wpdb->prepare('SELECT s.*,r.name room FROM '.self::t('stays').' s JOIN '.self::t('rooms').' r ON r.id=s.room_id WHERE s.owner_id=%d AND s.status=\'active\' AND s.end_date IS NOT NULL AND s.end_date<=%s ORDER BY s.end_date LIMIT 10',$uid,gmdate('Y-m-d',strtotime('+30 days'))));
  if($ending){echo '<section class="rh-card"><h2>Hợp đồng sắp hết hạn (30 ngày)</h2><ul class="rh-list">';foreach($ending as $s)echo '<li><a href="'.esc_url(self::url('room',['id'=>$s->room_id])).'"><strong>Phòng '.esc_html($s->room).'</strong> – '.esc_html($s->tenant_name).' <small>hết hạn '.esc_html(self::date_vn($s->end_date)).'</small></a></li>';echo '</ul></section>';}
  $due=$wpdb->get_results($wpdb->prepare('SELECT i.*,r.name room FROM '.self::t('invoices').' i JOIN '.self::t('rooms').' r ON r.id=i.room_id WHERE i.owner_id=%d AND i.status<>\'paid\' ORDER BY i.period, r.name LIMIT 15',$uid));
  if($due){echo '<section class="rh-card"><h2>Hóa đơn chưa thu</h2><ul class="rh-list">';foreach($due as $i)echo '<li><a href="'.esc_url(self::url('invoice',['id'=>$i->id])).'"><strong>Phòng '.esc_html($i->room).'</strong> · T'.esc_html(substr($i->period,5).'/'.substr($i->period,0,4)).' <b class="rh-due">'.self::money(max(0,$i->total-$i->paid)).'</b></a></li>';echo '</ul></section>';}
 }
 static function v_rooms($uid,$bs){
  $bid=absint($_GET['b']??0);if(!$bid||!self::building($bid,$uid))$bid=(int)$bs[0]->id;
  if(count($bs)>1){echo '<div class="rh-seg">';foreach($bs as $b)echo '<a href="'.esc_url(self::url('rooms',['b'=>$b->id])).'"'.((int)$b->id===$bid?' aria-current="page"':'').'>'.esc_html($b->name).'</a>';echo '</div>';}
  $st=sanitize_key($_GET['st']??'');$filters=['all'=>'Tất cả','vacant'=>'Trống','busy'=>'Đang có khách','occupied'=>'Đang thuê','leaving'=>'Báo trả phòng','reserved'=>'Đã cọc','maintenance'=>'Đang sửa'];
  if($st&&isset($filters[$st])){
   $all=self::rooms($uid);$rooms=array_values(array_filter($all,function($r)use($st){return $st==='all'||($st==='busy'?in_array($r->status,['occupied','leaving','reserved'],true):$r->status===$st);}));
   echo '<div class="rh-seg">';foreach($filters as $k=>$v)echo '<a href="'.esc_url(self::url('rooms',['st'=>$k])).'"'.($k===$st?' aria-current="page"':'').'>'.esc_html($v).'</a>';echo '</div>';
   echo '<p class="rh-muted">'.count($rooms).' phòng'.(count($bs)>1?' ở tất cả khu trọ':'').'.</p>';
   if(!$rooms){echo '<div class="rh-empty"><p>Không có phòng nào ở trạng thái này.</p></div>';return;}
  }else $rooms=self::rooms($uid,$bid);
  global $wpdb;$debts=[];if($rooms){foreach($wpdb->get_results($wpdb->prepare('SELECT room_id, SUM(GREATEST(CAST(total AS SIGNED)-CAST(paid AS SIGNED),0)) d FROM '.self::t('invoices').' WHERE owner_id=%d AND status<>\'paid\' GROUP BY room_id',$uid)) as $x)$debts[(int)$x->room_id]=(int)$x->d;}
  $ico=['vacant'=>'unlock','reserved'=>'clock','occupied'=>'admin-users','leaving'=>'calendar-alt','maintenance'=>'admin-tools'];
  echo '<div class="rh-grid">';
  foreach($rooms as $r){$s=in_array($r->status,['occupied','leaving'],true)?self::stay($r->id):null;$d=$debts[(int)$r->id]??0;
   $who=$s?esc_html($s->tenant_name).((int)$s->people>1?' <em>· '.(int)$s->people.' người</em>':''):($r->status==='vacant'?($r->available_from?'Trống từ '.esc_html(self::date_vn($r->available_from)):'Sẵn sàng cho thuê'):($r->status==='reserved'?(!empty($r->res_name)?esc_html($r->res_name).' đã cọc':'Khách đã cọc giữ chỗ').(!empty($r->res_until)?'<em> · giữ đến '.esc_html(date_i18n('d/m',strtotime($r->res_until))).'</em>':''):($r->status==='maintenance'?'Đang sửa chữa':'')));
   if($s&&$r->status==='leaving'&&$s->leave_date)$who.='<em> · trả '.esc_html(date_i18n('d/m',strtotime($s->leave_date))).'</em>';
   echo '<a class="rh-room is-'.esc_attr($r->status).'" href="'.esc_url(self::url('room',['id'=>$r->id])).'"><span class="rh-room-top"><span class="rh-room-ico dashicons dashicons-'.($ico[$r->status]??'admin-home').'" aria-hidden="true"></span><span class="rh-room-name">'.esc_html($r->name).'</span></span>'
    .'<span class="rh-room-st">'.esc_html(self::$status[$r->status]??$r->status).'</span>'
    .'<span class="rh-room-price">'.self::short($r->price).'<em>/tháng</em></span>'
    .'<small class="rh-room-who">'.($who?:'&nbsp;').'</small>'
    .($d?'<span class="rh-room-debt">Nợ '.self::short($d).'</span>':'').'</a>';}
  echo '</div>';
  if($st&&isset($filters[$st]))return;
  echo '<details id="rh-add" class="rh-card rh-add"'.($rooms?'':' open').'><summary>+ Thêm phòng</summary>'.self::form_open('save_room').'<input type="hidden" name="building_id" value="'.$bid.'">';
  echo '<div class="rh-form"><label>Tên / số phòng<input name="name" required placeholder="VD: 101"></label><label>Số phòng tạo cùng lúc<input name="count" type="number" min="1" max="50" value="1"><small>Nhập 5 với tên 101 → tạo 101…105</small></label><label>Tầng<input name="floor" placeholder="1"></label><label>Diện tích (m²)<input name="area" inputmode="decimal" placeholder="20"></label><label>Giá thuê/tháng<input name="price" inputmode="numeric" required placeholder="2500000"></label><label>Tiền cọc<input name="deposit" inputmode="numeric" placeholder="2500000"></label><label>Số người tối đa<input name="max_people" type="number" min="1" value="2"></label><label>Chỉ số điện hiện tại<input name="elec_last" inputmode="numeric" placeholder="0"></label><label>Chỉ số nước hiện tại<input name="water_last" inputmode="numeric" placeholder="0"></label><label class="rh-wide">Tiện ích<input name="amenities" placeholder="Máy lạnh, WC riêng, gác lửng, chỗ để xe, giờ giấc tự do"></label><label class="rh-wide">Ảnh phòng<input type="file" name="photos[]" accept="image/*" multiple></label><label class="rh-check rh-wide"><input type="checkbox" name="auto_list" value="1" checked> Tự đăng tin khi phòng trống, tự ẩn khi có người thuê</label></div><button class="rh-btn">Thêm phòng</button></form></details>';
 }
 static function v_room($uid){
  global $wpdb;$r=self::room(absint($_GET['id']??0),$uid);if(!$r){echo '<p>Không tìm thấy phòng.</p>';return;}
  $b=self::building($r->building_id);$s=self::stay($r->id);$lst=$r->listing_id?get_post($r->listing_id):null;
  echo '<a class="rh-back" href="'.esc_url(self::url('rooms',['b'=>$r->building_id])).'">← '.esc_html($b->name).'</a>';
  echo '<section class="rh-card rh-roomhead"><div><h2>'.esc_html(self::rname($r->name)).'</h2>'.self::chip($r->status).'</div><div class="rh-kv"><span>Giá <b>'.self::money($r->price).'</b></span><span>Cọc <b>'.self::money($r->deposit).'</b></span><span>'.esc_html((float)$r->area).' m²</span><span>Điện <b>'.(int)$r->elec_last.'</b></span><span>Nước <b>'.(int)$r->water_last.'</b></span></div>';
  echo '<div class="rh-listing"><span class="dashicons dashicons-megaphone"></span> <b>Tin đăng:</b> '.esc_html($r->list_note?:((int)$r->auto_list?'—':'Tự đăng tin đang tắt.')).($lst&&$lst->post_status==='publish'?' <a href="'.esc_url(get_permalink($lst)).'" target="_blank">Xem tin ↗</a>':'').'</div></section>';
  if($s){
   echo '<section class="rh-card"><h2>Khách đang thuê</h2><div class="rh-kv"><span><b>'.esc_html($s->tenant_name).'</b></span>'.($s->tenant_phone?'<span><a href="tel:'.esc_attr($s->tenant_phone).'">'.esc_html($s->tenant_phone).'</a> · <a target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($s->tenant_phone).'">Zalo</a></span>':'').'<span>'.(int)$s->people.' người</span><span>Từ '.esc_html(self::date_vn($s->start_date)).($s->end_date?' đến '.esc_html(self::date_vn($s->end_date)):'').'</span><span>Cọc '.self::money($s->deposit).'</span>'.($s->vehicles?'<span>Xe: '.esc_html($s->vehicles).'</span>':'').'</div>';
   if($s->leave_date)echo '<div class="rh-leavebar"><span>📅 Khách báo trả phòng ngày <b>'.esc_html(self::date_vn($s->leave_date)).'</b>. Tin đăng hiện “Phòng trống từ '.esc_html(self::date_vn($s->leave_date)).'”.</span>'.self::form_open('leaving','class="rh-inline"').'<input type="hidden" name="id" value="'.$r->id.'"><input type="hidden" name="leave_date" value=""><button class="rh-link">Khách ở tiếp</button></form></div>';
   echo '<div class="rh-docbtns"><a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('contract',['stay'=>$s->id])).'">🖨 Hợp đồng thuê</a><a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('ct01',['stay'=>$s->id])).'">🖨 Tờ khai tạm trú CT01</a><a class="rh-chipbtn" target="_blank" href="'.esc_url(self::print_url('consent',['stay'=>$s->id])).'">🖨 Văn bản đồng ý cho tạm trú</a></div>';
   echo '<details class="rh-sub-card"><summary>Sửa hợp đồng / gia hạn</summary>'.self::form_open('save_stay').'<input type="hidden" name="id" value="'.$r->id.'"><div class="rh-form"><label>Ngày vào ở<input type="date" name="start_date" value="'.esc_attr($s->start_date).'"></label><label>Hết hạn hợp đồng<input type="date" name="end_date" value="'.esc_attr((string)($s->end_date)).'"></label><label>Giá thuê/tháng<input name="rent" inputmode="numeric" value="'.(int)$s->rent.'"><small>Áp dụng từ hóa đơn lập sau khi lưu.</small></label><label>Tiền cọc đã nhận<input name="deposit" inputmode="numeric" value="'.(int)$s->deposit.'"></label><label>Số người ở<input name="people" type="number" min="1" value="'.(int)$s->people.'"></label><label>Biển số xe<input name="vehicles" value="'.esc_attr((string)($s->vehicles)).'"></label><label class="rh-wide">Ghi chú hợp đồng<textarea name="note" rows="2">'.esc_textarea((string)($s->note)).'</textarea></label></div><button class="rh-btn">Lưu hợp đồng</button></form></details>';
   echo '</section>';
   self::v_occupants($r,$s);
   $has_month_inv=(int)$wpdb->get_var($wpdb->prepare('SELECT id FROM '.self::t('invoices').' WHERE stay_id=%d AND period=%s AND kind=\'month\'',$s->id,current_time('Y-m')));
   $due_day=$s->leave_date&&$s->leave_date<=current_time('Y-m-d');
   echo '<details class="rh-card rh-checkout" id="tra-phong"'.(!empty($_GET['err'])||$due_day?' open':'').'><summary>Trả phòng'.($s->leave_date?' <small class="rh-muted">· dự kiến '.esc_html(self::date_vn($s->leave_date)).'</small>':'').'</summary>';
   if(!$s->leave_date)echo '<div class="rh-step"><b>Khách báo trước?</b> Ghi ngày dự kiến trả để tin đăng tự hiện “Phòng trống từ ngày…” và tìm khách mới sớm.'.self::form_open('leaving','class="rh-inline"').'<input type="hidden" name="id" value="'.$r->id.'"><label>Ngày dự kiến trả<input type="date" name="leave_date" min="'.esc_attr(current_time('Y-m-d')).'"></label><button class="rh-btn rh-btn-ghost">Lưu ngày báo trả</button></form></div>';
   else echo '<div class="rh-step">'.self::form_open('leaving','class="rh-inline"').'<input type="hidden" name="id" value="'.$r->id.'"><label>Đổi ngày dự kiến trả<input type="date" name="leave_date" value="'.esc_attr($s->leave_date).'"></label><button class="rh-btn rh-btn-ghost">Cập nhật</button></form></div>';
   /* 3.34: quyết toán cọc tự động: hoàn cọc = cọc − nợ cũ − hóa đơn trả phòng − khấu trừ (xem trước bằng JS, server tính lại chính xác). */
   $debt=self::sum_due(self::stay_due($s->id));$people=max(1,(int)$s->people);$svc=0;foreach($b->services_list as $x)$svc+=(int)$x['price']*($x['per']==='person'?$people:1);
   $fixed=$has_month_inv?0:(int)$s->rent+$svc+($b->water_mode==='person'?$people*(int)$b->water_person:0);$pr=$has_month_inv?null:self::prorate($s,current_time('Y-m'),current_time('Y-m-d'));
   $cfg=['dep'=>(int)$s->deposit,'debt'=>$debt,'el'=>(int)$r->elec_last,'wl'=>(int)$r->water_last,'ep'=>(int)$b->elec_price,'wp'=>$b->water_mode==='person'?0:(int)$b->water_price,'fixed'=>$fixed,'pfixed'=>$pr?$fixed-(int)$s->rent+(int)$pr['rent']:$fixed];
   echo '<div class="rh-step"><b>Khách trả phòng hôm nay</b> – chốt điện nước cuối, lập hóa đơn cuối, trừ nợ vào tiền cọc và tính số tiền hoàn lại.'.self::form_open('checkout','class="rh-co-form" data-co="'.esc_attr(wp_json_encode($cfg)).'"').'<input type="hidden" name="id" value="'.$r->id.'"><div class="rh-form"><label>Chỉ số điện cuối<input name="elec_end" inputmode="numeric" placeholder="'.(int)$r->elec_last.'"></label>'.($b->water_mode==='person'?'':'<label>Chỉ số nước cuối<input name="water_end" inputmode="numeric" placeholder="'.(int)$r->water_last.'"></label>')
    .'<label>Khấu trừ hư hỏng / khác<input name="damage" inputmode="numeric" placeholder="0"><small>Ghi vào hóa đơn trả phòng</small></label><label>Lý do khấu trừ<input name="deduct_note" placeholder="VD: hư khóa cửa"></label>'
    /* fix-qa F4 */.'<label class="rh-check rh-wide"><input type="checkbox" name="final_invoice" value="1" checked> Lập hóa đơn trả phòng tháng '.esc_html(current_time('m/Y')).' (điện nước từ lần chốt trước'.($has_month_inv?'; tiền phòng tháng này đã lập hóa đơn':' + tiền phòng, phí dịch vụ').')</label>'
    .($has_month_inv?'':'<label class="rh-check rh-wide"><input type="checkbox" name="prorate" value="1"> Tính tiền phòng theo ngày ở'.($pr?': '.esc_html($pr['note']).' = '.self::money($pr['rent']):'').'</label>')
    .'<label class="rh-check rh-wide"><input type="checkbox" name="offset" value="1" checked> Trừ các khoản còn nợ vào tiền cọc (ghi “đã thu – trừ tiền cọc” cho các hóa đơn)</label>'
    .'<div class="rh-wide rh-settle" aria-live="polite"><table><tr><td>Tiền cọc đã nhận</td><td data-k="dep"></td></tr><tr><td>Nợ hóa đơn cũ chưa thu</td><td data-k="debt"></td></tr><tr><td>Hóa đơn trả phòng (tạm tính)</td><td data-k="fin"></td></tr><tr><td>Trừ vào cọc</td><td data-k="use"></td></tr><tr class="rh-total"><td>Hoàn lại cho khách</td><td data-k="ref"></td></tr><tr class="rh-settle-owe" hidden><td>Khách còn phải trả thêm</td><td data-k="owe"></td></tr></table></div>'
    .'<label class="rh-wide">Ghi chú (tình trạng phòng, bàn giao chìa khóa…)<input name="checkout_note"></label><label>Sau khi trả<select name="next"><option value="vacant">Phòng trống – tự đăng tin</option><option value="maintenance">Cần sửa – chưa đăng tin</option></select></label>'
    .'</div><button class="rh-btn" onclick="return confirm(\'Xác nhận khách trả phòng?\')">Xác nhận trả phòng</button></form><p class="rh-muted">Sau khi trả phòng có thể in biên bản thanh lý (đã điền sẵn số tiền). Nhớ báo công an phường xóa đăng ký tạm trú của người đã đi (danh sách ở mục Thêm → Giấy tờ & tạm trú).</p></div></details>';
   echo "<script>(function(){var f=document.querySelector('.rh-co-form');if(!f)return;var c=JSON.parse(f.getAttribute('data-co')),q=function(n){return f.querySelector('[name='+n+']')},v=function(n){var e=q(n);return e?parseInt((e.value||'').replace(/\\D/g,''),10):NaN},m=function(x){return Math.round(x).toLocaleString('vi-VN')+'đ'},o=function(k,x){f.querySelector('[data-k='+k+']').textContent=m(x)};
function run(){var e=v('elec_end'),w=v('water_end'),fi=q('final_invoice').checked,p=q('prorate'),d=v('damage')||0;if(isNaN(e))e=c.el;if(isNaN(w))w=c.wl;var fin=fi?Math.max(0,e-c.el)*c.ep+Math.max(0,w-c.wl)*c.wp+(p&&p.checked?c.pfixed:c.fixed):0;fin+=d;var all=c.debt+fin,use=q('offset').checked?Math.min(c.dep,all):0;
o('dep',c.dep);o('debt',c.debt);o('fin',fin);o('use',use);o('ref',c.dep-use);var ow=f.querySelector('.rh-settle-owe');ow.hidden=!(all-use>0);o('owe',all-use);}
f.addEventListener('input',run);f.addEventListener('change',run);run();})();</script>";
  }else{
   $rv=$r->status==='reserved';$ra=(int)($r->res_amount??0);
   if($rv){$exp=!empty($r->res_until)&&$r->res_until<current_time('Y-m-d');
    echo '<section class="rh-card rh-resv'.($exp?' is-expired':'').'"><h2>🔒 Khách đã cọc giữ phòng</h2>'.(empty($r->res_name)&&!$ra?'<p class="rh-muted">Chưa ghi tên khách và tiền cọc – mở “Sửa thông tin giữ phòng” bên dưới để ghi lại.</p>':'').'<div class="rh-kv">'.(!empty($r->res_name)?'<span><b>'.esc_html($r->res_name).'</b></span>':'').(!empty($r->res_phone)?'<span><a href="tel:'.esc_attr($r->res_phone).'">'.esc_html($r->res_phone).'</a> · <a target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($r->res_phone).'">Zalo</a></span>':'').($ra?'<span>Tiền cọc giữ chỗ <b>'.self::money($ra).'</b></span>':'').(!empty($r->res_date)?'<span>Ngày cọc '.esc_html(self::date_vn($r->res_date)).'</span>':'').(!empty($r->res_until)?'<span>Giữ đến <b>'.esc_html(self::date_vn($r->res_until)).'</b></span>':'').'</div>'
     .($exp?'<p class="rh-flash rh-flash-err">Đã quá hạn giữ phòng. Liên hệ khách: vào ở thì bấm “Nhận khách” bên dưới, không đến thì bấm “Hủy giữ phòng”.</p>':'<p class="rh-muted">Khi khách đến ở, form “Nhận khách” bên dưới đã điền sẵn tên, số điện thoại và tiền cọc.</p>')
     .self::form_open('unreserve','class="rh-inline"').'<input type="hidden" name="id" value="'.$r->id.'"><button class="rh-link rh-danger" onclick="return confirm(\'Hủy giữ phòng? Phòng sẽ trống lại và tự đăng tin. Nhớ xử lý tiền cọc giữ chỗ với khách.\')">Hủy giữ phòng</button></form></section>';}
   $dep=$rv?max((int)$r->deposit,$ra):(int)$r->deposit;
   echo '<section class="rh-card"><h2>Nhận khách thuê</h2>'.self::form_open('checkin').'<input type="hidden" name="id" value="'.$r->id.'"><div class="rh-form"><label>Họ tên khách *<input name="tenant_name" required value="'.esc_attr($rv?(string)$r->res_name:'').'"></label><label>Số điện thoại<input name="tenant_phone" inputmode="tel" value="'.esc_attr($rv?(string)$r->res_phone:'').'"></label><label>Số CCCD (12 số)<input name="tenant_idno" inputmode="numeric" maxlength="12" autocomplete="off"></label><label>Ngày sinh<input type="date" name="tenant_dob"></label><label>Giới tính<select name="tenant_gender"><option value="">—</option><option value="nam">Nam</option><option value="nu">Nữ</option></select></label><label class="rh-wide">Nơi thường trú<input name="tenant_address" placeholder="Xã/phường, tỉnh/thành"></label><label class="rh-check rh-wide"><input type="checkbox" name="tenant_residence" value="1"> Đã khai báo tạm trú</label><label>Số người ở<input name="people" type="number" min="1" value="1"></label><label>Ngày vào ở<input type="date" name="start_date" value="'.esc_attr(current_time('Y-m-d')).'"></label><label>Hết hạn hợp đồng<input type="date" name="end_date"></label><label>Giá thuê<input name="rent" inputmode="numeric" value="'.(int)$r->price.'"></label><label>Tiền cọc đã nhận<input name="deposit" inputmode="numeric" value="'.$dep.'">'.($rv&&$ra?'<small>Gồm '.self::money($ra).' cọc giữ chỗ'.($dep>$ra?' + thu thêm '.self::money($dep-$ra):'').'</small>':'').'</label><label>Chỉ số điện đầu<input name="elec_start" inputmode="numeric" value="'.(int)$r->elec_last.'"></label><label>Chỉ số nước đầu<input name="water_start" inputmode="numeric" value="'.(int)$r->water_last.'"></label><label class="rh-wide">Biển số xe<input name="vehicles" placeholder="59A1-123.45"></label></div><button class="rh-btn">Nhận khách – ẩn tin đăng</button></form>';
   if($r->status==='vacant')echo '<details class="rh-sub-card"><summary>🔒 Khách đã cọc giữ phòng (ẩn tin)</summary>'.self::form_open('reserve').'<input type="hidden" name="id" value="'.$r->id.'"><div class="rh-form"><label>Tên khách cọc<input name="res_name"></label><label>Số điện thoại<input name="res_phone" inputmode="tel"></label><label>Tiền cọc giữ chỗ<input name="res_amount" inputmode="numeric" placeholder="'.(int)$r->deposit.'"></label><label>Giữ phòng đến ngày<input type="date" name="res_until" min="'.esc_attr(current_time('Y-m-d')).'"><small>Quá hạn sẽ được nhắc ở Tổng quan.</small></label></div><button class="rh-btn">Lưu giữ phòng</button></form></details>';
   elseif($rv)echo '<details class="rh-sub-card"><summary>Sửa thông tin giữ phòng</summary>'.self::form_open('reserve').'<input type="hidden" name="id" value="'.$r->id.'"><div class="rh-form"><label>Tên khách cọc<input name="res_name" value="'.esc_attr((string)$r->res_name).'"></label><label>Số điện thoại<input name="res_phone" inputmode="tel" value="'.esc_attr((string)$r->res_phone).'"></label><label>Tiền cọc giữ chỗ<input name="res_amount" inputmode="numeric" value="'.$ra.'"></label><label>Giữ phòng đến ngày<input type="date" name="res_until" value="'.esc_attr((string)$r->res_until).'"></label></div><button class="rh-btn">Lưu</button></form></details>';
   echo '<div class="rh-actions">';
   if(!$rv)echo self::form_open('maintenance','class="rh-inline"').'<input type="hidden" name="id" value="'.$r->id.'"><button class="rh-btn rh-btn-ghost">'.($r->status==='maintenance'?'Sửa xong – mở cho thuê':'Đang sửa phòng (ẩn tin)').'</button></form>';echo '</div></section>';
  }
  $inv=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE room_id=%d ORDER BY period DESC LIMIT 12',$r->id));
  if($inv){echo '<section class="rh-card"><h2>Hóa đơn của phòng</h2><ul class="rh-list">';foreach($inv as $i)echo '<li><a href="'.esc_url(self::url('invoice',['id'=>$i->id])).'">T'.esc_html(substr($i->period,5).'/'.substr($i->period,0,4)).(($i->kind??'')==='final'?' (trả phòng)':'').' · '.self::money($i->total).' <span class="rh-pay rh-pay-'.$i->status.'">'.($i->status==='paid'?'Đã thu':($i->status==='partial'?'Thu một phần':'Chưa thu')).'</span></a></li>';echo '</ul></section>';}
  echo '<details class="rh-card"><summary>Sửa thông tin phòng</summary>'.self::form_open('save_room').'<input type="hidden" name="id" value="'.$r->id.'"><input type="hidden" name="building_id" value="'.$r->building_id.'"><div class="rh-form"><label>Tên / số phòng<input name="name" value="'.esc_attr($r->name).'"></label><label>Tầng<input name="floor" value="'.esc_attr($r->floor).'"></label><label>Diện tích (m²)<input name="area" value="'.esc_attr((float)$r->area).'"></label><label>Giá thuê<input name="price" inputmode="numeric" value="'.(int)$r->price.'"></label><label>Tiền cọc<input name="deposit" inputmode="numeric" value="'.(int)$r->deposit.'"></label><label>Số người tối đa<input name="max_people" type="number" min="1" value="'.(int)$r->max_people.'"></label><label class="rh-wide">Tiện ích<input name="amenities" value="'.esc_attr($r->amenities).'"></label>';
  $ph=array_filter(explode(',',(string)$r->photos));if($ph){echo '<div class="rh-wide rh-photos">';foreach($ph as $p){$u=wp_get_attachment_image_url((int)$p,'thumbnail');if($u)echo '<label><img src="'.esc_url($u).'" alt=""><span><input type="checkbox" name="remove_photos[]" value="'.(int)$p.'"> Xóa</span></label>';}echo '</div>';}
  echo '<label class="rh-wide">Thêm ảnh<input type="file" name="photos[]" accept="image/*" multiple></label><label class="rh-wide">Ghi chú riêng<textarea name="note" rows="2">'.esc_textarea($r->note).'</textarea></label><label class="rh-check rh-wide"><input type="checkbox" name="auto_list" value="1"'.checked((int)$r->auto_list,1,false).'> Tự đăng tin khi phòng trống, tự ẩn khi có người thuê</label></div><button class="rh-btn">Lưu phòng</button></form>';
  if(!$s)echo self::form_open('delete_room').'<input type="hidden" name="id" value="'.$r->id.'"><button class="rh-link rh-danger" onclick="return confirm(\'Xóa phòng này? Tin đăng của phòng cũng bị xóa.\')">Xóa phòng</button></form>';
  echo '</details>';
  if((int)$r->auto_list&&in_array($r->status,['vacant','leaving'],true))echo self::form_open('relist').'<input type="hidden" name="id" value="'.$r->id.'"><button class="rh-link">↻ Cập nhật / đăng lại tin của phòng</button></form>';
 }
 static function v_readings($uid){
  $rooms=array_filter(self::rooms($uid),function($r){return in_array($r->status,['occupied','leaving'],true);});
  $period=current_time('Y-m');$err=self::take_err();$keep=is_array($err['keep']??null)?$err['keep']:[];$kv=(array)($keep['room']??[]); /* fix-qa F3: giữ số đã nhập khi bị chặn */
  if(!empty($keep['period'])&&preg_match('/^\d{4}-\d{2}$/',(string)$keep['period']))$period=$keep['period'];
  $val=function($rid,$k)use($kv){return esc_attr((string)($kv[$rid][$k]??''));};
  if(!$rooms){echo '<div class="rh-empty"><p>Chưa có phòng nào đang cho thuê.</p></div>';return;}
  echo self::form_open('readings','class="rh-readings"').'<label class="rh-period">Tháng tính tiền<input type="month" name="period" value="'.esc_attr($period).'"></label>';
  echo '<p class="rh-muted">Nhập chỉ số mới. Ô để trống = giữ chỉ số cũ. Chỉ số mới thấp hơn chỉ số cũ sẽ bị chặn, trừ khi tích “Thay đồng hồ”. Nước tính theo người thì không cần nhập. Tháng đầu/tháng cuối mặc định tính đủ tiền phòng cả tháng. Bấm nút dưới cùng để tạo hóa đơn cho tất cả phòng đã nhập.</p>';
  $bcache=[];
  foreach($rooms as $r){$b=$bcache[$r->building_id]??($bcache[$r->building_id]=self::building($r->building_id));$s=self::stay($r->id);
   echo '<div class="rh-read"><div class="rh-read-head"><strong>Phòng '.esc_html($r->name).'</strong><small>'.esc_html($s?$s->tenant_name:'').' · '.self::money($s?$s->rent:$r->price).'</small></div><div class="rh-read-in"><label>Điện (cũ '.(int)$r->elec_last.')<input name="room['.$r->id.'][elec]" inputmode="numeric" placeholder="'.(int)$r->elec_last.'" data-old="'.(int)$r->elec_last.'" value="'.$val($r->id,'elec').'"></label>';
   if($b->water_mode!=='person')echo '<label>Nước (cũ '.(int)$r->water_last.')<input name="room['.$r->id.'][water]" inputmode="numeric" placeholder="'.(int)$r->water_last.'" value="'.$val($r->id,'water').'"></label>';else echo '<input type="hidden" name="room['.$r->id.'][water]" value="'.(int)$r->water_last.'">';
   echo '<label>Phát sinh (+/−)<input name="room['.$r->id.'][other]" inputmode="numeric" placeholder="0" value="'.$val($r->id,'other').'"></label><label>Ghi chú phát sinh<input name="room['.$r->id.'][other_note]" placeholder="VD: sửa ống nước" value="'.$val($r->id,'other_note').'"></label></div>';
   /* fix-qa F3: thay đồng hồ → cho phép chỉ số mới thấp hơn, lấy làm mốc mới. F4: tháng đầu/cuối → tùy chọn tính tiền phòng theo ngày ở (mặc định tắt = cả tháng). */
   echo '<div class="rh-read-opt"><label class="rh-check"><input type="checkbox" name="room['.$r->id.'][reset]" value="1"'.checked(!empty($kv[$r->id]['reset']),true,false).'> Thay đồng hồ (chỉ số mới làm mốc, kỳ này không tính phần chênh)</label>';
   if($s&&self::can_prorate($s,$period)){$pr=self::prorate($s,$period);if($pr)echo '<label class="rh-check"><input type="checkbox" name="room['.$r->id.'][prorate]" value="1"'.checked(!empty($kv[$r->id]['prorate']),true,false).'> Tính tiền phòng theo ngày ở: '.esc_html($pr['note']).' = '.self::money($pr['rent']).'</label>';}
   echo '</div></div>';}
  echo '<button class="rh-btn rh-sticky">Tạo hóa đơn</button></form>';
 }
 static function v_invoices($uid){
  global $wpdb;$period=preg_match('/^\d{4}-\d{2}$/',(string)($_GET['period']??''))?$_GET['period']:'';$st=sanitize_key($_GET['status']??'');$view=sanitize_key($_GET['view']??'');
  $w=$wpdb->prepare('i.owner_id=%d',$uid);if($period)$w.=$wpdb->prepare(' AND i.period=%s',$period);
  if($st==='due')$w.=' AND i.status<>\'paid\'';elseif($st==='paid')$w.=' AND i.paid>0';
  $rows=$wpdb->get_results('SELECT i.*,r.name room FROM '.self::t('invoices').' i JOIN '.self::t('rooms').' r ON r.id=i.room_id WHERE '.$w.' ORDER BY i.period DESC, r.name+0, r.name LIMIT 300');
  $mlabel=$period?'tháng '.substr($period,5).'/'.substr($period,0,4):'';
  $title=$view==='receivable'?'Các khoản phải thu '.$mlabel:($st==='paid'?'Đã thu '.$mlabel:($st==='due'?'Hóa đơn còn nợ':'Hóa đơn '.$mlabel));
  echo '<div class="rh-seg">';foreach([['Phải thu',['period'=>current_time('Y-m'),'view'=>'receivable']],['Đã thu',['period'=>current_time('Y-m'),'status'=>'paid']],['Còn nợ',['status'=>'due']],['Tất cả',[]]] as $f){$on=(($f[1]['view']??'')===$view)&&(($f[1]['status']??'')===$st)&&(($f[1]['period']??'')===$period);echo '<a href="'.esc_url(self::url('invoices',$f[1])).'"'.($on?' aria-current="page"':'').'>'.esc_html($f[0]).'</a>';}echo '</div>';
  echo '<h2 class="rh-h2">'.esc_html(trim($title)).'</h2>';
  // Phòng chưa lập hóa đơn (chỉ trong chế độ Phải thu).
  $un=$view==='receivable'&&$period?self::unbilled($uid,$period):[];
  $sum=0;$paid=0;$rem=0;foreach($rows as $i){$sum+=$i->total;$paid+=$i->paid;$rem+=max(0,(int)$i->total-(int)$i->paid);}$exp=0;foreach($un as $x)$exp+=$x['expected']; /* fix-qa F2: còn phải thu tính theo từng HĐ, không âm */
  $cell=function($l,$v,$c=''){return '<div class="'.$c.'"><span>'.$l.'</span><b>'.$v.'</b></div>';};
  if($view==='receivable')echo '<div class="rh-sumgrid">'.$cell('Còn phải thu',self::money($rem+$exp),'is-main'.($rem+$exp>0?'':' is-zero')).$cell('Tổng phải thu',self::money($sum+$exp)).$cell('Đã thu',self::money($paid),'is-green').$cell('Đã lập HĐ',self::money($sum)).($un?$cell('Chưa lập (tạm tính)',self::money($exp),'is-warn'):'').'</div>';
  elseif($rows)echo '<div class="rh-sumgrid">'.$cell('Còn phải thu',self::money($rem),'is-main'.($rem>0?'':' is-zero')).$cell('Tổng',self::money($sum)).$cell('Đã thu',self::money($paid),'is-green').'</div>';
  if($un){
   echo '<section class="rh-card"><h2>Chưa lập hóa đơn ('.count($un).' phòng)</h2><p class="rh-muted">Tạm tính tiền phòng + phí dịch vụ'.(array_filter($un,function($x){return $x['metered'];})?', chưa gồm điện nước theo đồng hồ':'').'. Chốt điện nước để có số chính xác.</p><ul class="rh-list">';
   foreach($un as $x){$s2=$x['stay'];echo '<li><a class="rh-row" href="'.esc_url(self::url('room',['id'=>$s2->room_id])).'"><span class="rh-row-main"><strong>Phòng '.esc_html($s2->room).'</strong><small>'.esc_html($s2->tenant_name).'</small></span><span class="rh-row-end"><b>~'.self::money($x['expected']).'</b><small class="rh-pay-unpaid">Chưa lập HĐ</small></span></a></li>';}
   echo '</ul><a class="rh-btn" href="'.esc_url(self::url('readings')).'">⚡ Chốt điện nước & tạo hóa đơn</a></section>';
  }
  if($rows){
   echo '<section class="rh-card">'.($un?'<h2>Đã lập hóa đơn</h2>':'').'<ul class="rh-list">';
   foreach($rows as $i){
    $sub='Tháng '.substr($i->period,5).'/'.substr($i->period,0,4);
    if($st==='paid')foreach(json_decode((string)$i->payments,true)?:[] as $pm)$sub.=' · '.date_i18n('d/m',strtotime($pm['at'])).' '.$pm['method'];
    $lab=$i->status==='paid'?'Đã thu':($i->status==='partial'?'Còn '.self::money(max(0,$i->total-$i->paid)):'Chưa thu');if(($i->kind??'')==='final')$sub.=' · Trả phòng';
    echo '<li><a class="rh-row" href="'.esc_url(self::url('invoice',['id'=>$i->id])).'"><span class="rh-row-main"><strong>Phòng '.esc_html($i->room).'</strong><small>'.esc_html($sub).'</small></span><span class="rh-row-end"><b>'.self::money($i->total).'</b><small class="rh-pay-'.esc_attr($i->status).'">'.esc_html($lab).'</small></span></a></li>';}
   echo '</ul></section>';
  }elseif(!$un)echo '<div class="rh-empty"><p>'.($st==='paid'?'Chưa thu khoản nào trong '.esc_html($mlabel?:'kỳ này').'.':($st==='due'?'Không còn khoản nợ nào. 🎉':'Chưa có hóa đơn. Vào <a href="'.esc_url(self::url('readings')).'">Chốt điện nước</a> để tạo.')).'</p></div>';
  echo '<details class="rh-card"><summary>Lọc theo tháng khác</summary><form class="rh-filter" method="get" action="'.esc_url(home_url('/'.self::PAGE.'/')).'"><input type="hidden" name="tab" value="invoices"><input type="month" name="period" value="'.esc_attr($period).'"><select name="status"><option value="">Tất cả</option><option value="due"'.selected($st,'due',false).'>Chưa thu xong</option><option value="paid"'.selected($st,'paid',false).'>Đã thu</option></select><button class="rh-btn rh-btn-ghost">Lọc</button></form></details>';
 }
 static function invoice_html($i,$public=false){
  $r=self::room($i->room_id);$b=$r?self::building($r->building_id):null;[$y,$m]=explode('-',$i->period);
  $h='<div class="rh-invoice"><h2>'.(($i->kind??'month')==='final'?'Hóa đơn trả phòng – tháng ':'Hóa đơn tháng ').esc_html($m.'/'.$y).'</h2><p class="rh-muted">'.esc_html(($b?$b->name:'').' – Phòng '.($r?$r->name:'')).'</p><table>';
  $h.='<tr><td>Tiền phòng'.(!empty($i->rent_note)?' <small class="rh-muted">('.esc_html($i->rent_note).')</small>':'').'</td><td>'.self::money($i->rent).'</td></tr><tr><td>Điện '.(int)$i->elec_old.' → '.(int)$i->elec_new.' ('.((int)$i->elec_new-(int)$i->elec_old).' kWh)</td><td>'.self::money($i->elec_amount).'</td></tr>';
  $h.='<tr><td>Nước'.($b&&$b->water_mode==='person'?' (theo người)':' '.(int)$i->water_old.' → '.(int)$i->water_new.' ('.((int)$i->water_new-(int)$i->water_old).' m³)').'</td><td>'.self::money($i->water_amount).'</td></tr>';
  foreach(json_decode((string)$i->services_detail,true)?:[] as $d)$h.='<tr><td>'.esc_html($d['name']).'</td><td>'.self::money($d['amount']).'</td></tr>';
  if((int)$i->other_amount)$h.='<tr><td>'.esc_html($i->other_note?:'Phát sinh').'</td><td>'.self::money($i->other_amount).'</td></tr>';
  $h.='<tr class="rh-total"><td>Tổng cộng</td><td>'.self::money($i->total).'</td></tr>';
  if((int)$i->paid)$h.='<tr><td>Đã thanh toán</td><td>'.self::money($i->paid).'</td></tr><tr class="rh-total"><td>Còn lại</td><td>'.self::money(max(0,$i->total-$i->paid)).'</td></tr>';
  /* 3.34: nợ các kỳ trước của cùng hợp đồng */
  $old=$i->status!=='paid'?self::older_due($i):[];$od=self::sum_due($old);
  if($old){foreach($old as $x)$h.='<tr class="rh-olddebt"><td>Nợ '.esc_html(self::plabel($x)).'</td><td>'.self::money(self::due($x)).'</td></tr>';$h.='<tr class="rh-total rh-grand"><td>Tổng cần thanh toán</td><td>'.self::money(self::due($i)+$od).'</td></tr>';}
  $h.='</table>';
  $qr=$i->status!=='paid'?self::qr_url($b,$i,self::due($i)+$od):'';
  if($qr){$ck=self::transfer_info($b,$i,$r); /* fix-qa F8: in nội dung CK dạng chữ + nút sao chép */
   $cp='var b=this,t=b.getAttribute(\'data-copy\');(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){b.textContent=\'✓ Đã chép\'}).catch(function(){window.prompt(\'Sao chép:\',t)})';
   $h.='<div class="rh-qr"><img src="'.esc_url($qr).'" alt="Mã QR chuyển khoản" width="260" loading="lazy"><p>'.esc_html($b->bank_code.' · '.$b->bank_acc.' · '.$b->bank_name).'</p>'
    .'<p class="rh-ck"><span>Số tiền: <b>'.self::money(self::due($i)+$od).'</b>'.($od?' <small>(gồm nợ kỳ trước)</small>':'').'</span></p>'
    .'<p class="rh-ck"><span>Nội dung CK: <code>'.esc_html($ck).'</code></span> <button type="button" class="rh-copy" data-copy="'.esc_attr($ck).'" onclick="'.esc_attr($cp).'">Sao chép</button></p>'
    .'<p class="rh-ck"><span>Số TK: <code>'.esc_html($b->bank_acc).'</code></span> <button type="button" class="rh-copy" data-copy="'.esc_attr($b->bank_acc).'" onclick="'.esc_attr($cp).'">Sao chép</button></p></div>';}
  if($i->status==='paid')$h.='<p class="rh-paid-stamp">✓ ĐÃ THANH TOÁN</p>';
  return $h.'</div>';
 }
 static function v_invoice($uid){
  global $wpdb;$i=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('invoices').' WHERE id=%d AND owner_id=%d',absint($_GET['id']??0),$uid));if(!$i){echo '<p>Không tìm thấy hóa đơn.</p>';return;}
  $s=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::t('stays').' WHERE id=%d',$i->stay_id));
  echo '<a class="rh-back" href="'.esc_url(self::url('invoices')).'">← Hóa đơn</a>'.self::invoice_html($i);
  $text=self::invoice_text($i);
  echo '<div class="rh-actions"><button type="button" class="rh-btn" onclick="var t=this.nextElementSibling.value;(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(()=>{this.textContent=\'✓ Đã sao chép – dán vào Zalo\'}).catch(()=>{this.nextElementSibling.hidden=false;this.nextElementSibling.select()})">Sao chép gửi Zalo</button><textarea hidden readonly rows="8">'.esc_textarea($text).'</textarea>';
  if($s&&$s->tenant_phone){echo '<a class="rh-btn rh-btn-ghost" target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($s->tenant_phone).'">Mở Zalo khách</a>';
   if($i->status!=='paid'){$rem=self::remind_text($s,array_merge(self::older_due($i),[$i]),self::building(self::room($i->room_id)->building_id??0));echo '<a class="rh-btn rh-btn-ghost" href="'.esc_attr('sms:'.preg_replace('/[^\d+]/','',$s->tenant_phone).'?&body='.rawurlencode($rem)).'">Nhắn SMS nhắc nợ</a>';}}
  echo '<button type="button" class="rh-btn rh-btn-ghost" onclick="window.print()">In</button></div>';
  if($i->status!=='paid'){
   echo '<section class="rh-card"><h2>Ghi nhận thanh toán</h2>'.self::form_open('pay').'<input type="hidden" name="id" value="'.$i->id.'"><div class="rh-form"><label>Số tiền<input name="amount" inputmode="numeric" placeholder="'.max(0,(int)($i->total-$i->paid)).'" max="'.max(0,(int)($i->total-$i->paid)).'"></label><label>Hình thức<select name="method"><option>Tiền mặt</option><option>Chuyển khoản</option></select></label></div><button class="rh-btn" name="full" value="1">Đã thu đủ '.self::money(max(0,$i->total-$i->paid)).'</button> <button class="rh-btn rh-btn-ghost">Thu một phần</button></form>';
   $old=self::older_due($i);if($old){$od=self::sum_due($old);echo '<div class="rh-step rh-payall"><b>Khách còn nợ kỳ trước '.self::money($od).'</b> ('.esc_html(implode(', ',array_map([__CLASS__,'plabel'],$old))).').'.self::form_open('pay_all').'<input type="hidden" name="id" value="'.$i->id.'"><label>Hình thức<select name="method"><option>Tiền mặt</option><option>Chuyển khoản</option></select></label><button class="rh-btn" onclick="return confirm(\'Ghi nhận đã thu đủ '.esc_js(self::money(self::due($i)+$od)).' cho tất cả hóa đơn còn nợ của khách này?\')">Thu tất cả '.self::money(self::due($i)+$od).'</button></form></div>';}
   echo '</section>';
   if($i->status==='unpaid')echo self::form_open('delete_invoice').'<input type="hidden" name="id" value="'.$i->id.'"><button class="rh-link rh-danger" onclick="return confirm(\'Xóa hóa đơn này?\')">Xóa hóa đơn (chốt lại chỉ số)</button></form>';
  }
  $log=json_decode((string)$i->payments,true)?:[];if($log){echo '<section class="rh-card"><h2>Lịch sử thanh toán</h2><ul class="rh-list">';foreach($log as $p)echo '<li>'.esc_html(date_i18n('d/m/Y H:i',strtotime($p['at']))).' · '.self::money($p['amount']).' · '.esc_html($p['method']).'</li>';echo '</ul></section>';}
 }
 static function public_invoice($tok){
  if(!preg_match('/^[A-Za-z0-9]{24}$/',$tok))return '<p>Liên kết không hợp lệ.</p>';$i=self::invoice_by_token($tok);if(!$i)return '<p>Không tìm thấy hóa đơn.</p>';
  return '<div class="rh-app rh-public">'.self::invoice_html($i,true).'<p class="rh-muted">Hóa đơn do chủ trọ lập trên NHADATVN.VN. Thắc mắc vui lòng liên hệ chủ trọ.</p></div>';
 }
 /** 3.34: trang "Thêm" – gom các mục ít dùng. */
 static function v_more($uid,$bs){
  $cc=self::compliance_counts($uid);global $wpdb;$nt=(int)$wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM '.self::t('stays').' WHERE owner_id=%d AND status=\'active\'',$uid));
  $it=[['groups','Khách thuê',$nt.' khách đang ở · lịch sử, biên bản trả phòng',self::url('tenants'),''],
   ['id-alt','Giấy tờ & tạm trú',$cc['rooms']?$cc['rooms'].' phòng chưa đủ giấy tờ':'CCCD, khai báo tạm trú, xuất danh sách',self::url('docs'),$cc['rooms']?'is-warn':''],
   ['admin-generic','Khu trọ & cài đặt','Giá điện nước, phí dịch vụ, tài khoản nhận tiền, thông tin chủ nhà',self::url('building'),''],
   ['book','Hướng dẫn sử dụng','Cầm tay chỉ việc, có hình minh họa',home_url('/huong-dan/#chu-tro'),'']];
  echo '<ul class="rh-menu">';foreach($it as $x)echo '<li><a class="'.esc_attr($x[4]).'" href="'.esc_url($x[3]).'"><span class="dashicons dashicons-'.$x[0].'" aria-hidden="true"></span><span><b>'.esc_html($x[1]).'</b><small>'.esc_html($x[2]).'</small></span><i aria-hidden="true">›</i></a></li>';echo '</ul>';
 }
 /** 3.34: gửi hóa đơn / nhắc nợ hàng loạt – mỗi khách 1 dòng, bấm sao chép / Zalo / SMS. Đánh dấu "đã gửi" lưu trên máy. */
 static function v_send($uid){
  global $wpdb;$period=current_time('Y-m');$today=(int)current_time('j');
  $rows=$wpdb->get_results($wpdb->prepare('SELECT i.*,r.name room,r.building_id FROM '.self::t('invoices').' i JOIN '.self::t('rooms').' r ON r.id=i.room_id WHERE i.owner_id=%d AND i.status<>\'paid\' ORDER BY i.period,i.id',$uid));
  if(!$rows){echo '<div class="rh-empty"><p>Không còn hóa đơn nào chưa thu. 🎉</p><p><a class="rh-btn" href="'.esc_url(self::url('readings')).'">⚡ Chốt điện nước tháng này</a></p></div>';return;}
  $by=[];foreach($rows as $i)$by[(int)$i->stay_id][]=$i;
  $stays=[];foreach($wpdb->get_results('SELECT * FROM '.self::t('stays').' WHERE id IN ('.implode(',',array_map('intval',array_keys($by))).')') as $x)$stays[(int)$x->id]=$x;
  $f=sanitize_key($_GET['f']??'');$bc=[];$list=[];
  foreach($by as $sid=>$inv){$s=$stays[$sid]??null;if(!$s)continue;$last=end($inv);$b=$bc[$last->building_id]??($bc[$last->building_id]=self::building($last->building_id));$s->room=$last->room;
   $over=$inv[0]->period<$period||($inv[0]->period===$period&&$today>(int)($b->bill_day?:5));
   $list[]=['s'=>$s,'inv'=>$inv,'last'=>$last,'b'=>$b,'over'=>$over,'tot'=>self::sum_due($inv)];}
  usort($list,function($a,$b){return [$b['over'],$b['tot']]<=>[$a['over'],$a['tot']];});
  $no=count(array_filter($list,function($x){return $x['over'];}));$sum=array_sum(array_column($list,'tot'));
  echo '<div class="rh-sumgrid"><div class="is-main"><span>Còn phải thu</span><b>'.self::money($sum).'</b></div><div><span>Số khách cần gửi</span><b>'.count($list).'</b></div><div class="'.($no?'is-warn':'').'"><span>Quá hạn</span><b>'.$no.'</b></div></div>';
  echo '<div class="rh-seg">';foreach([''=>'Tất cả ('.count($list).')','over'=>'Quá hạn ('.$no.')','new'=>'Trong hạn ('.(count($list)-$no).')'] as $k=>$v)echo '<a href="'.esc_url(self::url('send',$k?['f'=>$k]:[])).'"'.($f===$k?' aria-current="page"':'').'>'.esc_html($v).'</a>';echo '</div>';
  echo '<p class="rh-muted">Mỗi khách một dòng. <b>Gửi hóa đơn</b> = sao chép hóa đơn đầy đủ (đã gồm nợ kỳ trước) rồi dán vào Zalo. <b>Nhắc nợ</b> = tin ngắn, bấm <b>SMS</b> để mở sẵn tin nhắn. Dòng đã bấm gửi sẽ có dấu ✓ (lưu trên máy này).</p>';
  echo '<ul class="rh-list rh-send">';
  foreach($list as $x){if($f==='over'&&!$x['over']||$f==='new'&&$x['over'])continue;$s=$x['s'];$last=$x['last'];$ph=preg_replace('/[^\d+]/','',(string)$s->tenant_phone);
   $bill=self::invoice_text($last);$rem=self::remind_text($s,$x['inv'],$x['b']);$ids=implode('-',array_map(function($i){return (int)$i->id;},$x['inv']));
   $parts=[];foreach($x['inv'] as $i)$parts[]=self::plabel($i).' '.self::short(self::due($i));
   echo '<li class="rh-send-row" data-sent-key="'.esc_attr($ids).'"><div class="rh-send-head"><a href="'.esc_url(self::url('invoice',['id'=>$last->id])).'"><strong>'.esc_html(self::rname($s->room)).'</strong> · '.esc_html($s->tenant_name).($s->status!=='active'?' <span class="rh-chip">Đã trả phòng</span>':'').'</a><b class="rh-due">'.self::money($x['tot']).'</b></div>'
    .'<small class="rh-sub">'.esc_html(implode(' · ',$parts)).($x['over']?' <span class="rh-over">Quá hạn</span>':'').' <span class="rh-sent" hidden></span></small>'
    .'<div class="rh-send-act"><button type="button" class="rh-chipbtn" data-copy="'.esc_attr($bill).'">📋 Gửi hóa đơn</button><button type="button" class="rh-chipbtn" data-copy="'.esc_attr($rem).'">🔔 Nhắc nợ</button>'
    .($ph?'<a class="rh-chipbtn" data-mark target="_blank" rel="noopener" href="https://zalo.me/'.esc_attr($ph).'">💬 Zalo</a><a class="rh-chipbtn" data-mark href="'.esc_attr('sms:'.$ph.'?&body='.rawurlencode($rem)).'">✉️ SMS</a>':'<small class="rh-muted">Chưa có SĐT khách</small>')
    .'</div></li>';}
  echo '</ul>';
  echo "<script>(function(){var K='ndvn_rh_sent',d={};try{d=JSON.parse(localStorage.getItem(K)||'{}')}catch(e){}function show(li){var k=li.getAttribute('data-sent-key'),t=d[k],s=li.querySelector('.rh-sent');if(t&&s){s.hidden=false;s.textContent='✓ Đã gửi '+t;li.classList.add('is-sent');}}
function mark(li){var n=new Date(),t=('0'+n.getDate()).slice(-2)+'/'+('0'+(n.getMonth()+1)).slice(-2)+' '+('0'+n.getHours()).slice(-2)+':'+('0'+n.getMinutes()).slice(-2);d[li.getAttribute('data-sent-key')]=t;try{localStorage.setItem(K,JSON.stringify(d))}catch(e){}show(li);}
document.querySelectorAll('.rh-send-row').forEach(function(li){show(li);li.addEventListener('click',function(e){var b=e.target.closest('[data-copy]');if(b){var t=b.getAttribute('data-copy'),o=b.textContent;(navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).then(function(){b.textContent='✓ Đã chép – dán vào Zalo';setTimeout(function(){b.textContent=o},2500)}).catch(function(){window.prompt('Sao chép tin nhắn:',t)});mark(li);return;}if(e.target.closest('[data-mark]'))mark(li);});});})();</script>";
 }
 static function v_tenants($uid){
  global $wpdb;$rows=$wpdb->get_results($wpdb->prepare('SELECT s.*,r.name room FROM '.self::t('stays').' s JOIN '.self::t('rooms').' r ON r.id=s.room_id WHERE s.owner_id=%d ORDER BY s.status=\'active\' DESC, s.start_date DESC LIMIT 300',$uid));
  if(!$rows){echo '<div class="rh-empty"><p>Chưa có khách thuê.</p></div>';return;}
  echo '<ul class="rh-list rh-tenants">';foreach($rows as $s)echo '<li><a href="'.esc_url(self::url('room',['id'=>$s->room_id])).'"><strong>'.esc_html($s->tenant_name).'</strong> · '.esc_html(self::rname($s->room)).' '.($s->status==='active'?'<span class="rh-chip rh-occupied">Đang ở</span>':'<span class="rh-chip">Đã trả</span>').'<small class="rh-sub">'.esc_html($s->tenant_phone).' · '.esc_html(self::date_vn($s->start_date)).($s->status==='active'?($s->end_date?' → '.self::date_vn($s->end_date):''):' → '.self::date_vn($s->ended_at)).' · Cọc '.self::money($s->deposit).'</small></a>'.($s->status==='active'?'':'<a class="rh-chipbtn rh-li-act" target="_blank" href="'.esc_url(self::print_url('handover',['stay'=>$s->id])).'">🖨 Biên bản trả phòng</a>').'</li>';echo '</ul>';
 }
 static function v_building($uid,$bs){
  $id=absint($_GET['b']??($bs?$bs[0]->id:0));$b=$id?self::building($id,$uid):null;
  if(count($bs)>0){echo '<div class="rh-seg">';foreach($bs as $x)echo '<a href="'.esc_url(self::url('building',['b'=>$x->id])).'"'.($b&&(int)$x->id===(int)$b->id?' aria-current="page"':'').'>'.esc_html($x->name).'</a>';echo '<a href="'.esc_url(self::url('building',['b'=>'new'])).'"'.(isset($_GET['b'])&&$_GET['b']==='new'?' aria-current="page"':'').'>+ Khu mới</a></div>';}
  if(isset($_GET['b'])&&$_GET['b']==='new')$b=null;
  $svc=$b?$b->services_list:[['name'=>'Wifi','price'=>100000,'per'=>'room'],['name'=>'Rác','price'=>20000,'per'=>'room']];
  $loc=class_exists('NhaDep_AI_Core')?str_replace(' required ',' ',NhaDep_AI_Core::location_fields($b?(int)$b->province:0,$b?(int)$b->ward:0)):'';
  echo '<section class="rh-card">'.self::form_open('save_building').'<input type="hidden" name="id" value="'.($b?(int)$b->id:0).'"><div class="rh-form">';
  echo '<label class="rh-wide">Tên khu trọ *<input name="name" required value="'.esc_attr($b->name??'').'" placeholder="VD: Nhà trọ Hòa Long"></label><div class="rh-wide rh-loc">'.$loc.'</div>'/* fix-qa U1 */.'<label class="rh-wide">Địa chỉ (hiện trên tin đăng)<input name="address" value="'.esc_attr($b->address??'').'" placeholder="Hẻm 12 Võ Thị Sáu"></label>';
  echo '<label class="rh-wide">Vị trí: dán link Google Maps hoặc tọa độ<input name="maplink" placeholder="https://maps.app.goo.gl/… hoặc 10.48, 107.21">'.($b&&$b->lat?'<small>Đã có vị trí: '.esc_html(round((float)$b->lat,5).', '.round((float)$b->lng,5)).'</small>':'').'</label>';
  echo '<label>Giá điện (đ/kWh)<input name="elec_price" inputmode="numeric" value="'.esc_attr($b->elec_price??3500).'"></label><label>Tính nước<select name="water_mode"><option value="meter"'.selected($b->water_mode??'meter','meter',false).'>Theo đồng hồ (m³)</option><option value="person"'.selected($b->water_mode??'','person',false).'>Theo đầu người</option></select></label><label>Giá nước (đ/m³)<input name="water_price" inputmode="numeric" value="'.esc_attr($b->water_price??20000).'"></label><label>Nước theo người (đ/người/tháng)<input name="water_person" inputmode="numeric" value="'.esc_attr($b->water_person??100000).'"></label><label>Ngày chốt tiền hằng tháng<input name="bill_day" type="number" min="1" max="28" value="'.esc_attr($b->bill_day??5).'"></label>';
  echo '<fieldset class="rh-wide rh-svc"><legend>Phí dịch vụ hằng tháng</legend>';for($k=0;$k<max(4,count($svc)+1);$k++){$x=$svc[$k]??['name'=>'','price'=>'','per'=>'room'];echo '<div><input name="svc_name[]" placeholder="Tên phí (Wifi, Rác, Gửi xe…)" value="'.esc_attr($x['name']).'"><input name="svc_price[]" inputmode="numeric" placeholder="Số tiền" value="'.esc_attr($x['price']).'"><select name="svc_per[]"><option value="room"'.selected($x['per'],'room',false).'>/phòng</option><option value="person"'.selected($x['per'],'person',false).'>/người</option></select></div>';}echo '</fieldset>';
  echo '<fieldset class="rh-wide rh-bank"><legend>Tài khoản nhận tiền (in mã QR trên hóa đơn)</legend><input name="bank_code" placeholder="Mã ngân hàng: VCB, MB, ACB, TCB…" value="'.esc_attr($b->bank_code??'').'"><input name="bank_acc" inputmode="numeric" placeholder="Số tài khoản" value="'.esc_attr($b->bank_acc??'').'"><input name="bank_name" placeholder="Tên chủ tài khoản" value="'.esc_attr($b->bank_name??'').'"></fieldset>';
  $cu=wp_get_current_user();echo '<fieldset class="rh-wide rh-bank rh-owner"><legend>Thông tin chủ nhà (điền sẵn vào hợp đồng, tờ khai tạm trú – không hiện trên tin đăng)</legend><input name="owner_name" placeholder="Họ tên chủ nhà / người được ủy quyền" value="'.esc_attr(($b->owner_name??'')?:($b?'':$cu->display_name)).'"><input name="owner_idno" inputmode="numeric" maxlength="12" placeholder="Số CCCD / định danh cá nhân" value="'.esc_attr($b->owner_idno??'').'"><input name="owner_phone" inputmode="tel" placeholder="Số điện thoại" value="'.esc_attr($b->owner_phone??'').'"><label class="rh-mini-l">Ngày sinh<input type="date" name="owner_dob" value="'.esc_attr((string)($b->owner_dob??'')).'"></label></fieldset>';
  echo '<label class="rh-wide">Mô tả chung (hiện trên tin đăng)<textarea name="description" rows="3" placeholder="Giờ giấc tự do, khóa vân tay, camera an ninh, gần chợ, trường học…">'.esc_textarea($b->description??'').'</textarea></label><label class="rh-wide">Ảnh khu trọ (dùng chung cho tin các phòng)<input type="file" name="photos[]" accept="image/*" multiple></label></div><button class="rh-btn">Lưu khu trọ</button></form></section>';
  echo "<script>(function(){var f=document.querySelector('.rh-app [data-nd-location-form]');if(!f)return;var p=f.querySelector('[data-nd-province]'),w=f.querySelector('[data-nd-ward]');var all=[].slice.call(w.options).filter(function(o){return o.dataset.parent;});var keep=w.value;function s(first){if(!first)w.value='';all.forEach(function(o){var off=o.dataset.parent!==p.value;o.hidden=off;o.disabled=off;});w.disabled=!p.value;if(first)w.value=keep;}p.addEventListener('change',function(){s(false)});s(true);})();</script>";
 }
}
NDVN_Rental::boot();
