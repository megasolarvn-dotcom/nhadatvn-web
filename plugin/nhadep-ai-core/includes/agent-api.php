<?php
/**
 * 3.22 REST gateway for the scheduled AI assistants: /wp-json/ndvn-agent/v1/*
 * Auth: header "X-Ndvn-Agent-Key" (only a SHA-256 hash is stored; the key is shown once in Điều hành → Trợ lý AI).
 * Read: report, listings (no personal data), seo. Write (rate limited): notify admins, create draft articles,
 * deploy plugin/theme zip with automatic backup + health check + rollback.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Agent_API {
 const NS='ndvn-agent/v1';
 const HASH='ndvn_agent_key_hash';
 const BK='ndvn-backups';

 static function boot(){
  add_action('rest_api_init',[__CLASS__,'routes']);
  add_filter('ndvn_ops_tabs',function($t){$t['agent']='Trợ lý AI';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['agent']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['agent']='superhero';return $s;});
  add_action('ndvn_ops_tab_agent',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_agent_key',[__CLASS__,'new_key']);
  add_action('admin_post_ndvn_agent_restore',[__CLASS__,'restore_post']);
  add_action('admin_post_ndvn_agent_rl_reset',[__CLASS__,'rl_reset']);
 }
 /* ---------- auth ---------- */
 static function auth(WP_REST_Request $r){
  $h=get_option(self::HASH);$k=(string)$r->get_header('x_ndvn_agent_key');
  if(!$h||strlen($k)<32||!hash_equals($h,hash('sha256',$k)))return new WP_Error('ndvn_agent_forbidden','Khóa không hợp lệ.',['status'=>401]);
  $a=get_users(['role'=>'administrator','number'=>1,'orderby'=>'ID','fields'=>'ID']);if($a)wp_set_current_user((int)$a[0]);
  return true;
 }
 static function limit($what,$max){$k='ndvn_agent_rl_'.$what.'_'.wp_date('Ymd');$n=(int)get_transient($k);if($n>=$max)return false;set_transient($k,$n+1,DAY_IN_SECONDS);return true;}
 static function log($what,$detail=''){$l=get_option('ndvn_agent_log',[]);$l=is_array($l)?$l:[];$l[]=['at'=>time(),'what'=>$what,'d'=>mb_substr((string)$detail,0,300)];update_option('ndvn_agent_log',array_slice($l,-100),false);}
 static function routes(){
  $p=['permission_callback'=>[__CLASS__,'auth']];
  register_rest_route(self::NS,'/report',$p+['methods'=>'GET','callback'=>[__CLASS__,'report']]);
  register_rest_route(self::NS,'/listings',$p+['methods'=>'GET','callback'=>[__CLASS__,'listings']]);
  register_rest_route(self::NS,'/seo',$p+['methods'=>'GET','callback'=>[__CLASS__,'seo']]);
  register_rest_route(self::NS,'/notify',$p+['methods'=>'POST','callback'=>[__CLASS__,'notify']]);
  register_rest_route(self::NS,'/draft',$p+['methods'=>'POST','callback'=>[__CLASS__,'draft']]);
  register_rest_route(self::NS,'/security',$p+['methods'=>'GET','callback'=>function(){return class_exists('NDVN_Security')?NDVN_Security::report():[];}]);
  register_rest_route(self::NS,'/article',$p+['methods'=>'POST','callback'=>[__CLASS__,'article']]);
  register_rest_route(self::NS,'/fb-status',$p+['methods'=>'GET','callback'=>function(){return class_exists('NDVN_FB_Page')?NDVN_FB_Page::agent_status():['connected'=>false,'pages'=>[]];}]);
  register_rest_route(self::NS,'/fb-post',$p+['methods'=>'POST','callback'=>[__CLASS__,'fb_post']]);
  register_rest_route(self::NS,'/deploy',$p+['methods'=>'POST','callback'=>[__CLASS__,'deploy']]);
  register_rest_route(self::NS,'/fb-rescrape',$p+['methods'=>'POST','callback'=>function(WP_REST_Request $r){if(!class_exists('NDVN_FB_Page'))return new WP_Error('ndvn_off','Chưa có mục Fanpage.',['status'=>400]);if(!self::limit('fbscrape',30))return new WP_Error('ndvn_rl','Quá 30 lần/ngày.',['status'=>429]);$x=NDVN_FB_Page::rescrape(esc_url_raw((string)$r->get_param('url')));return is_wp_error($x)?new WP_Error('ndvn_fb',$x->get_error_message(),['status'=>400]):$x;}]);
  register_rest_route(self::NS,'/source',$p+['methods'=>'GET','callback'=>[__CLASS__,'source']]);
  register_rest_route(self::NS,'/backups',$p+['methods'=>'GET','callback'=>[__CLASS__,'backups']]);
  register_rest_route(self::NS,'/restore',$p+['methods'=>'POST','callback'=>[__CLASS__,'restore']]);
 }
 static function versions(){if(!function_exists('get_plugin_data'))require_once ABSPATH.'wp-admin/includes/plugin.php';$pd=get_plugin_data(dirname(__DIR__).'/nhadep-ai-core.php',false,false);return ['core'=>$pd['Version']??'','theme'=>wp_get_theme('nhadep-ai-theme')->get('Version'),'wp'=>get_bloginfo('version'),'php'=>PHP_VERSION];}

 /* ---------- read ---------- */
 static function report($r=null){
  $d=class_exists('NDVN_Daily_Ops')?NDVN_Daily_Ops::data():[];
  $h=($r instanceof WP_REST_Request)?max(1,min(24*90,(int)($r->get_param('hours')?:24))):24;$after=gmdate('Y-m-d H:i:s',time()-$h*HOUR_IN_SECONDS);
  $cnt=function($a){$q=new WP_Query($a+['posts_per_page'=>1,'fields'=>'ids']);return (int)$q->found_posts;};
  $period=['hours'=>$h,'new_listings'=>$cnt(['post_type'=>'nd_property','post_status'=>'publish','date_query'=>[['after'=>$after,'column'=>'post_date_gmt']]]),
   'live_listings'=>$cnt(['post_type'=>'nd_property','post_status'=>'publish']),
   'leads'=>$cnt(['post_type'=>'nd_lead','post_status'=>'any','date_query'=>[['after'=>$after,'column'=>'post_date_gmt']]]),
   'new_users'=>count(get_users(['fields'=>'ID','date_query'=>[['after'=>$after]],'number'=>1000]))];
  return ['site'=>home_url('/'),'now'=>wp_date('c'),'versions'=>self::versions(),'digest'=>class_exists('NDVN_Daily_Ops')?NDVN_Daily_Ops::digest_text($d):'','data'=>$d,'period'=>$period,
   'indexnow'=>get_option('ndvn_indexnow_last'),'agent_log'=>array_slice((array)get_option('ndvn_agent_log',[]),-10)];
 }
 /** Recent listings for review. No phone numbers, emails or owner data. */
 static function listings(WP_REST_Request $r){
  $h=max(1,min(24*30,(int)($r->get_param('hours')?:24)));
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft'],'posts_per_page'=>200,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>gmdate('Y-m-d H:i:s',time()-$h*HOUR_IN_SECONDS),'column'=>'post_modified_gmt']]]);
  $out=[];foreach($ids as $id){$price=(float)get_post_meta($id,'_nd_price',true);$area=(float)get_post_meta($id,'_nd_area',true);
   $imgs=array_filter(array_unique(array_merge([(int)get_post_thumbnail_id($id)],array_map('intval',(array)(get_post_meta($id,'_nd_gallery',true)?:[])))));
   $tx=wp_get_post_terms($id,'nd_transaction',['fields'=>'names']);$ty=wp_get_post_terms($id,'nd_type',['fields'=>'names']);$lo=wp_get_post_terms($id,'nd_location',['fields'=>'names']);
   $out[]=['id'=>$id,'status'=>get_post_status($id),'url'=>get_permalink($id),'title'=>get_the_title($id),'excerpt'=>mb_substr(trim(wp_strip_all_tags((string)get_post_field('post_content',$id))),0,400),
    'transaction'=>is_wp_error($tx)?[]:$tx,'type'=>is_wp_error($ty)?[]:$ty,'location'=>is_wp_error($lo)?[]:$lo,'price'=>$price,'area'=>$area,'price_per_m2'=>$area>0?round($price/$area):0,
    'images'=>count($imgs),'image'=>get_post_status($id)==='publish'&&get_post_thumbnail_id($id)?(string)wp_get_attachment_image_url((int)get_post_thumbnail_id($id),'large'):'','brvt'=>class_exists('NDVN_FB_Page')&&($bt=NDVN_FB_Page::brvt_terms())&&has_term($bt,'nd_location',$id),'author_id'=>(int)get_post_field('post_author',$id),'author'=>get_the_author_meta('display_name',(int)get_post_field('post_author',$id)),
    'published'=>get_post_field('post_date',$id),'market_diff_pct'=>class_exists('NDVN_Valuation')?NDVN_Valuation::verdict($id):null,
    'auto_review'=>json_decode((string)get_post_meta($id,'_nd_auto_review',true),true),'consign'=>class_exists('NDVN_Consign')&&NDVN_Consign::get($id)?NDVN_Consign::get($id)['stage']:null];}
  return ['hours'=>$h,'count'=>count($out),'listings'=>$out];
 }
 /** Data for the SEO assistant: what exists, where content is thin, what articles already exist. */
 static function seo(){
  $locs=[];foreach(get_terms(['taxonomy'=>'nd_location','hide_empty'=>true,'number'=>300]) as $t){if(is_wp_error($t))continue;$locs[]=['name'=>$t->name,'slug'=>$t->slug,'count'=>(int)$t->count,'url'=>get_term_link($t)];}
  usort($locs,function($a,$b){return $b['count']<=>$a['count'];});
  $types=[];foreach(get_terms(['taxonomy'=>'nd_type','hide_empty'=>true]) as $t)if(!is_wp_error($t))$types[]=['name'=>$t->name,'count'=>(int)$t->count];
  $articles=[];foreach(get_posts(['post_type'=>'post','post_status'=>['publish','draft','pending'],'numberposts'=>100]) as $p)$articles[]=['title'=>$p->post_title,'status'=>$p->post_status,'url'=>get_permalink($p),'date'=>$p->post_date];
  $thin=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>500,'fields'=>'ids','no_found_rows'=>true]);$short=0;$noimg=0;foreach($thin as $id){if(mb_strlen(trim(wp_strip_all_tags((string)get_post_field('post_content',$id))))<200)$short++;if(!get_post_thumbnail_id($id))$noimg++;}
  return ['demand'=>class_exists('NDVN_Demand')?NDVN_Demand::summary(90):null,'sitemap'=>home_url('/wp-sitemap.xml'),'robots'=>home_url('/robots.txt'),'indexnow'=>get_option('ndvn_indexnow_last'),'locations'=>array_slice($locs,0,60),'types'=>$types,'articles'=>$articles,
   'listings_total'=>count($thin),'listings_short_description'=>$short,'listings_without_image'=>$noimg,'market_page'=>home_url('/thi-truong-bat-dong-san/')];
 }

 /* ---------- write ---------- */
 static function notify(WP_REST_Request $r){
  if(!self::limit('notify',12))return new WP_Error('ndvn_rl','Đã gửi quá nhiều thông báo hôm nay.',['status'=>429]);
  $t=mb_substr(sanitize_text_field((string)$r->get_param('title')),0,120);$b=mb_substr(sanitize_textarea_field((string)$r->get_param('body')),0,1500);
  if($t===''||$b==='')return new WP_Error('ndvn_bad','Thiếu tiêu đề hoặc nội dung.',['status'=>400]);
  $u=esc_url_raw((string)$r->get_param('url'));if($u&&strpos($u,home_url())!==0)$u='';
  $n=0;foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a){if(class_exists('NhaDep_AI_Notifications')&&NhaDep_AI_Notifications::add((int)$a,'crm','🤖 '.$t,$b,$u?:home_url('/dieu-hanh/?nd_tab=agent')))$n++;}
  $rep=get_option('ndvn_agent_reports',[]);$rep=is_array($rep)?$rep:[];$rep[]=['at'=>time(),'title'=>$t,'body'=>$b];update_option('ndvn_agent_reports',array_slice($rep,-60),false);
  self::log('notify',$t);return ['sent'=>$n];
 }
 /** Trợ lý Fanpage: đăng/hẹn giờ bài lên các Trang (giới hạn trong NDVN_FB_Page::AI_MAX). */
 static function fb_post(WP_REST_Request $r){
  if(!class_exists('NDVN_FB_Page'))return new WP_Error('ndvn_off','Chưa có mục Fanpage.',['status'=>400]);
  if(!self::limit('fbpost',8))return new WP_Error('ndvn_rl','Quá 8 lần đăng Fanpage/ngày.',['status'=>429]);
  $res=NDVN_FB_Page::ai_post(['message'=>$r->get_param('message'),'link'=>$r->get_param('link'),'image_url'=>$r->get_param('image_url'),'schedule'=>$r->get_param('schedule'),'page'=>$r->get_param('page')]);
  self::log('fb-post',is_wp_error($res)?$res->get_error_message():mb_substr((string)$r->get_param('message'),0,80));return $res;
 }
 /** Draft blog article for the owner to review – never published by the assistant. */
 static function draft(WP_REST_Request $r){
  if(!self::limit('draft',5))return new WP_Error('ndvn_rl','Quá 5 bài nháp/ngày.',['status'=>429]);
  $t=mb_substr(sanitize_text_field((string)$r->get_param('title')),0,180);$c=wp_kses_post((string)$r->get_param('content'));
  if(mb_strlen($t)<10||mb_strlen(wp_strip_all_tags($c))<300)return new WP_Error('ndvn_bad','Tiêu đề hoặc nội dung quá ngắn.',['status'=>400]);
  $id=wp_insert_post(['post_type'=>'post','post_status'=>'draft','post_title'=>$t,'post_content'=>$c,'post_excerpt'=>mb_substr(sanitize_text_field((string)$r->get_param('excerpt')),0,300)],true);
  if(is_wp_error($id))return $id;update_post_meta($id,'_ndvn_ai_draft',time());
  $kw=sanitize_text_field((string)$r->get_param('keyword'));if($kw)update_post_meta($id,'_ndvn_ai_keyword',$kw);
  self::log('draft',$t);return ['id'=>$id,'edit'=>get_edit_post_link($id,''),'status'=>'draft'];
 }
 /** Publish a news article into Tin tức (AI editor). Max 2/day. */
 static function article(WP_REST_Request $r){
  if(!class_exists('NDVN_News'))return new WP_Error('ndvn_off','Chưa bật mục Tin tức.',['status'=>400]);
  if(!self::limit('article',2))return new WP_Error('ndvn_rl','Quá 2 bài/ngày.',['status'=>429]);
  $res=NDVN_News::publish(['title'=>$r->get_param('title'),'content'=>$r->get_param('content'),'excerpt'=>$r->get_param('excerpt'),'keyword'=>$r->get_param('keyword'),'tags'=>$r->get_param('tags'),'sources'=>$r->get_param('sources')]);
  if(!is_wp_error($res))self::log('article',$res['url']);return $res;
 }
 static function bkdir(){$d=WP_CONTENT_DIR.'/'.self::BK;if(!is_dir($d)){wp_mkdir_p($d);@file_put_contents($d.'/index.php','<?php // silence');@file_put_contents($d.'/.htaccess',"Require all denied\nDeny from all\n");}return $d;}
 static function target($kind){return $kind==='theme'?get_theme_root().'/nhadep-ai-theme':dirname(__DIR__);}
 static function zip_dir($src,$dest){if(!class_exists('ZipArchive'))return false;$z=new ZipArchive();if($z->open($dest,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)return false;$base=basename($src);
  $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src,FilesystemIterator::SKIP_DOTS));foreach($it as $f){$rel=$base.'/'.substr($f->getPathname(),strlen($src)+1);$z->addFile($f->getPathname(),$rel);}return $z->close();}
 /** true = OK, false = broken (HTTP 5xx / fatal text), null = could not check (loopback blocked). */
 static function healthy(){$r=wp_remote_get(add_query_arg('ndvn_hc',wp_rand(),home_url('/')),['timeout'=>25,'sslverify'=>false]);if(is_wp_error($r))return null;$b=(string)wp_remote_retrieve_body($r);$c=(int)wp_remote_retrieve_response_code($r);
  if($c>=500||stripos($b,'critical error')!==false||stripos($b,'Fatal error')!==false||stripos($b,'nghiêm trọng')!==false)return false;return $c===200?true:null;}
 static function unpack_to($zip,$kind){require_once ABSPATH.'wp-admin/includes/file.php';WP_Filesystem();global $wp_filesystem;$dir=self::target($kind);$parent=dirname($dir);
  $tmp=$parent.'/.ndvn-new-'.wp_generate_password(6,false);$r=unzip_file($zip,$tmp);if(is_wp_error($r)){$wp_filesystem->delete($tmp,true);return $r;}
  $inner=$tmp.'/'.basename($dir);if(!is_dir($inner)){$wp_filesystem->delete($tmp,true);return new WP_Error('ndvn_zip','Gói phải chứa thư mục '.basename($dir).'/');}
  $old=$parent.'/.ndvn-old-'.wp_generate_password(6,false);if(!@rename($dir,$old)){$wp_filesystem->delete($tmp,true);return new WP_Error('ndvn_mv','Không thay được thư mục.');}
  if(!@rename($inner,$dir)){@rename($old,$dir);$wp_filesystem->delete($tmp,true);return new WP_Error('ndvn_mv','Không thay được thư mục.');}
  $wp_filesystem->delete($old,true);$wp_filesystem->delete($tmp,true);if(function_exists('opcache_reset'))@opcache_reset();return true;}
 static function deploy(WP_REST_Request $r){
  /* 3.34.2: 20 lần/ngày (chủ web đồng ý); chủ web có thể mở thêm lượt trong tab Trợ lý AI. */
  if(!self::limit('deploy',self::DEPLOY_MAX))return new WP_Error('ndvn_rl','Quá '.self::DEPLOY_MAX.' lần cập nhật/ngày. Chủ web có thể bấm “Mở thêm lượt cập nhật hôm nay” trong Điều hành → Trợ lý AI.',['status'=>429]);
  $kind=$r->get_param('kind')==='theme'?'theme':'plugin';$f=$r->get_file_params()['zip']??null;
  if(!$f||!is_uploaded_file($f['tmp_name'])||(int)$f['size']>40*MB_IN_BYTES)return new WP_Error('ndvn_bad','Thiếu tệp zip.',['status'=>400]);
  $before=self::versions();$bk=self::bkdir().'/'.$kind.'-'.($kind==='theme'?$before['theme']:$before['core']).'-'.gmdate('Ymd-His').'.zip';
  if(!self::zip_dir(self::target($kind),$bk))return new WP_Error('ndvn_bk','Không sao lưu được bản hiện tại – dừng.',['status'=>500]);
  $res=self::unpack_to($f['tmp_name'],$kind);if(is_wp_error($res))return $res;
  $h=self::healthy();if($h===false){self::unpack_to($bk,$kind);self::log('deploy-rollback',$kind);return new WP_Error('ndvn_unhealthy','Web lỗi sau khi cập nhật – đã tự quay lại bản cũ.',['status'=>500,'backup'=>basename($bk)]);}
  // keep the 10 most recent backups per kind
  $all=glob(self::bkdir().'/'.$kind.'-*.zip')?:[];rsort($all);foreach(array_slice($all,10) as $old)@unlink($old);
  self::log('deploy',$kind.' '.basename($bk));return ['ok'=>true,'kind'=>$kind,'backup'=>basename($bk),'health'=>$h===null?'unknown':'ok','note'=>'Kiểm tra lại trang chủ và phiên bản mới bằng /report.'];
 }
 const DEPLOY_MAX=20;
 static function rl_reset(){if(!current_user_can('manage_options')||!check_admin_referer('ndvn_agent_rl_reset','_ndag'))wp_die('Không có quyền.',403);delete_transient('ndvn_agent_rl_deploy_'.wp_date('Ymd'));self::log('rl-reset','deploy');
  wp_safe_redirect(add_query_arg('ndag','rlreset',NhaDep_AI_Operations::page_url('agent')));exit;}
 /** 3.38.6 Chỉ đọc: mã nguồn giao diện/plugin đang chạy (để đối chiếu với kho). Không có path → danh sách md5; có path → nội dung tệp .php/.css/.js. */
 static function source(WP_REST_Request $r){
  $kind=$r->get_param('kind')==='plugin'?'plugin':'theme';$base=realpath($kind==='plugin'?dirname(__DIR__):get_template_directory());
  $path=(string)$r->get_param('path');
  if($path===''){$o=[];$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS));
   foreach($it as $f){if(!$f->isFile())continue;$rel=substr($f->getPathname(),strlen($base)+1);if(preg_match('/\.(php|css|js|json|svg)$/',$rel))$o[$rel]=md5_file($f->getPathname());}ksort($o);return ['kind'=>$kind,'files'=>$o];}
  $full=realpath($base.'/'.$path);
  if(!$full||strpos($full,$base.DIRECTORY_SEPARATOR)!==0||!preg_match('/\.(php|css|js|json|svg)$/',$full)||!is_file($full))return new WP_Error('ndvn_bad','Tệp không hợp lệ.',['status'=>400]);
  return ['path'=>$path,'content'=>file_get_contents($full)];
 }
 static function backups(){$o=[];foreach(glob(self::bkdir().'/*.zip')?:[] as $f)$o[]=['file'=>basename($f),'size'=>filesize($f),'at'=>filemtime($f)];usort($o,function($a,$b){return $b['at']<=>$a['at'];});return $o;}
 static function do_restore($file){$file=basename((string)$file);if(!preg_match('/^(plugin|theme)-[\w.\-]+\.zip$/',$file))return new WP_Error('ndvn_bad','Tên bản sao lưu không hợp lệ.');$p=self::bkdir().'/'.$file;if(!is_file($p))return new WP_Error('ndvn_404','Không có bản sao lưu.');
  $kind=strpos($file,'theme-')===0?'theme':'plugin';$r=self::unpack_to($p,$kind);if(!is_wp_error($r))self::log('restore',$file);return $r;}
 static function restore(WP_REST_Request $r){$x=self::do_restore($r->get_param('file'));return is_wp_error($x)?$x:['ok'=>true];}
 static function restore_post(){if(!current_user_can('manage_options')||!check_admin_referer('ndvn_agent_restore','_ndag'))wp_die('Không có quyền.',403);$x=self::do_restore(sanitize_file_name(wp_unslash($_POST['file']??'')));
  wp_safe_redirect(add_query_arg('ndag',is_wp_error($x)?'rfail':'restored',NhaDep_AI_Operations::page_url('agent')));exit;}

 /* ---------- admin tab ---------- */
 static function new_key(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_agent_key','_ndag'))wp_die('Không có quyền.',403);
  if(!empty($_POST['revoke'])){delete_option(self::HASH);self::log('key','revoked');wp_safe_redirect(add_query_arg('ndag','revoked',NhaDep_AI_Operations::page_url('agent')));exit;}
  $k='ndvn_'.bin2hex(random_bytes(24));update_option(self::HASH,hash('sha256',$k),false);set_transient('ndvn_agent_key_once_'.get_current_user_id(),$k,10*MINUTE_IN_SECONDS);self::log('key','new');
  wp_safe_redirect(add_query_arg('ndag','key',NhaDep_AI_Operations::page_url('agent')));exit;
 }
 static function tab(){
  if(!current_user_can('manage_options'))return;$b=admin_url('admin-post.php');$f=sanitize_key($_GET['ndag']??'');
  echo '<div class="nd-ops-panel ndag"><h3>🤖 Trợ lý AI</h3><p class="ndag-sub">Các trợ lý chạy tự động mỗi sáng đọc số liệu, rà tin, viết bài nháp và sửa lỗi nhỏ qua cổng riêng có khóa bí mật. Trợ lý <b>không</b> xóa tin/tài khoản, không đụng tới tiền, không đăng bài – bài viết chỉ là bản nháp chờ bạn duyệt.</p>';
  $once=get_transient('ndvn_agent_key_once_'.get_current_user_id());
  if($f==='key'&&$once){delete_transient('ndvn_agent_key_once_'.get_current_user_id());echo '<div class="ndag-key"><b>Khóa mới (chỉ hiện 1 lần):</b><input readonly value="'.esc_attr($once).'" onclick="this.select()"><small>Chép khóa này và dán vào ô bảo mật “X-Ndvn-Agent-Key” khi Claude hỏi. Không gửi qua chat/Zalo.</small></div>';}
  if($f==='revoked')echo '<p class="ndag-flash">Đã thu hồi khóa – trợ lý không truy cập được nữa.</p>';
  if($f==='restored')echo '<p class="ndag-flash">Đã khôi phục bản sao lưu.</p>';if($f==='rfail')echo '<p class="ndag-flash">Khôi phục thất bại.</p>';if($f==='rlreset')echo '<p class="ndag-flash">Đã mở thêm lượt cập nhật cho hôm nay.</p>';
  $used=(int)get_transient('ndvn_agent_rl_deploy_'.wp_date('Ymd'));
  echo '<form method="post" action="'.esc_url($b).'" class="ndag-rl"><input type="hidden" name="action" value="ndvn_agent_rl_reset">'.wp_nonce_field('ndvn_agent_rl_reset','_ndag',true,false).'<span>Lượt cập nhật hôm nay: <b>'.$used.'/'.self::DEPLOY_MAX.'</b> </span>'.($used>=self::DEPLOY_MAX?'<button class="button">Mở thêm lượt cập nhật hôm nay</button>':'').'</form>';
  $has=(bool)get_option(self::HASH);
  echo '<p>Trạng thái khóa: <b>'.($has?'✓ Đang có khóa':'Chưa có khóa').'</b></p><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_agent_key">'.wp_nonce_field('ndvn_agent_key','_ndag',true,false).'<button class="ndvn-app-primary">'.($has?'Tạo khóa mới (khóa cũ hết hiệu lực)':'Tạo khóa cho trợ lý').'</button>'.($has?' <button name="revoke" value="1" onclick="return confirm(\'Thu hồi khóa?\')">Thu hồi khóa</button>':'').'</form>';
  $d=get_option('ndvn_daily_digest_last');if(is_array($d))echo '<h4>Báo cáo sáng gần nhất ('.esc_html(wp_date('d/m H:i',(int)$d['at'])).')</h4><p>'.esc_html($d['text']).'</p>';
  $rep=array_reverse(array_slice((array)get_option('ndvn_agent_reports',[]),-8));if($rep){echo '<h4>Báo cáo của trợ lý</h4><ul class="ndag-list">';foreach($rep as $x)echo '<li><small>'.esc_html(wp_date('d/m H:i',(int)$x['at'])).'</small><b>'.esc_html($x['title']).'</b><p>'.nl2br(esc_html($x['body'])).'</p></li>';echo '</ul>';}
  $dr=get_posts(['post_type'=>'post','post_status'=>'draft','meta_key'=>'_ndvn_ai_draft','numberposts'=>10]);if($dr){echo '<h4>Bài nháp chờ bạn duyệt</h4><ul class="ndag-list">';foreach($dr as $p)echo '<li><a href="'.esc_url(get_edit_post_link($p->ID,'')).'">'.esc_html($p->post_title).'</a></li>';echo '</ul>';}
  $ix=get_option('ndvn_indexnow_last');echo '<h4>Báo công cụ tìm kiếm (IndexNow)</h4><p class="ndag-sub">'.(is_array($ix)?'Lần gần nhất '.esc_html(wp_date('d/m H:i',(int)$ix['at'])).': '.(int)$ix['n'].' link · kết quả '.esc_html((string)$ix['code']):'Chưa gửi lần nào – sẽ tự gửi khi có tin mới/tin sửa.').'</p>';
  $bks=array_slice(self::backups(),0,6);if($bks){echo '<h4>Bản sao lưu trước mỗi lần cập nhật</h4><ul class="ndag-list">';foreach($bks as $x)echo '<li><span>'.esc_html($x['file']).' · '.esc_html(wp_date('d/m H:i',$x['at'])).'</span><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_agent_restore"><input type="hidden" name="file" value="'.esc_attr($x['file']).'">'.wp_nonce_field('ndvn_agent_restore','_ndag',true,false).'<button onclick="return confirm(\'Quay lại bản này?\')">Quay lại bản này</button></form></li>';echo '</ul>';}
  $log=array_reverse(array_slice((array)get_option('ndvn_agent_log',[]),-10));if($log){echo '<details><summary>Nhật ký trợ lý</summary><ul class="ndag-list">';foreach($log as $l)echo '<li><small>'.esc_html(wp_date('d/m H:i',(int)$l['at'])).'</small> '.esc_html($l['what'].' '.$l['d']).'</li>';echo '</ul></details>';}
  echo '</div><style>.ndag-sub{color:#5b6b6b;font-size:14px}.ndag-key{background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:12px;margin:10px 0;display:grid;gap:6px}.ndag-key input{font-family:monospace;font-size:13px;padding:8px}.ndag-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}.ndag-list{list-style:none;margin:0;padding:0}.ndag-list li{border-top:1px solid #e6eeec;padding:8px 0;display:flex;flex-direction:column;gap:4px}.ndag-list small{color:#778}.ndag-list p{margin:0;font-size:14px}.ndag h4{margin:16px 0 6px}</style>';
 }
}
NDVN_Agent_API::boot();
