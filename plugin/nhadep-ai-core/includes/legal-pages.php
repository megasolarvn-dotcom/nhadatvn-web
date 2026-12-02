<?php
/** NHADATVN – Icon trang web (favicon) + các trang pháp lý, giới thiệu, góp ý, sitemap. */
if(!defined('ABSPATH'))exit;
final class NDVN_Legal_Pages{
 const VER='1';
 const DATE='26/11/2026';
 static function boot(){
  // Favicon
  add_action('wp_head',[__CLASS__,'icons'],2);add_action('admin_head',[__CLASS__,'icons'],2);add_action('login_head',[__CLASS__,'icons'],2);
  add_action('do_faviconico',[__CLASS__,'favicon_ico'],1);
  add_filter('get_site_icon_url',function($url,$size){if($url)return $url;return $size<=48?self::asset('favicon-32.png'):($size<=192?self::asset('icon-192.png'):self::asset('icon-512.png'));},10,2);
  // Trang
  add_action('init',[__CLASS__,'ensure_pages'],40);
  add_shortcode('ndvn_legal',[__CLASS__,'legal']);
  add_shortcode('ndvn_feedback',[__CLASS__,'feedback']);
  add_shortcode('ndvn_sitemap',[__CLASS__,'sitemap']);
  add_action('admin_post_ndvn_feedback',[__CLASS__,'feedback_save']);add_action('admin_post_ndvn_fb_shot',[__CLASS__,'shot']);add_action('admin_post_nopriv_ndvn_feedback',[__CLASS__,'feedback_save']);
  add_action('wp_enqueue_scripts',function(){global $post;if(is_page()&&$post&&preg_match('/\[ndvn_(legal|feedback|sitemap)/',(string)$post->post_content)){$f=dirname(__DIR__).'/assets/legal.css';wp_enqueue_style('ndvn-legal',plugins_url('../assets/legal.css',__FILE__),[],(string)filemtime($f));}});
  add_action('ndvn_ops_tab_feedback',[__CLASS__,'ops_tab']);
  // Tên nội bộ cũ "NHADEP AI" còn trong tiêu đề trang đã tạo trước đây → hiển thị đúng thương hiệu.
  $fix=function($t){return is_string($t)?str_replace(['NHADEP AI','NhaDep AI','NHADEP'],'NHADATVN.VN',$t):$t;};
  add_filter('the_title',$fix,99);add_filter('single_post_title',$fix,99);
  add_filter('document_title_parts',function($p)use($fix){return array_map($fix,$p);},99);
  add_action('ndvn_property_after_map',function($id){echo '<p class="ndlg-report"><a href="'.esc_url(add_query_arg(['loai'=>'bao-cao-tin','tin'=>rawurlencode(get_permalink($id))],home_url('/gop-y-bao-loi/'))).'" rel="nofollow">⚑ Báo cáo tin sai sự thật / có dấu hiệu lừa đảo</a></p>';},30);
  add_action('wp_head',function(){if(is_singular('nd_property'))echo '<style>.ndlg-report{margin:4px 0 16px;font-size:13px}.ndlg-report a{color:#b42318!important;text-decoration:none!important;font-weight:600}</style>';});
  add_filter('ndvn_ops_tabs',function($t){$t['feedback']='Góp ý & khiếu nại';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['feedback']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['feedback']='format-chat';return $s;});
 }
 static function asset($f){return plugins_url('assets/pwa/'.$f,dirname(__DIR__).'/nhadep-ai-core.php');}
 static function icons(){
  if((int)get_option('site_icon'))return; // admin đã tự chọn biểu tượng trang web trong Tùy biến → giữ nguyên
  echo '<link rel="icon" href="'.esc_url(self::asset('favicon.ico')).'" sizes="any">'."\n";
  echo '<link rel="icon" type="image/png" sizes="16x16" href="'.esc_url(self::asset('favicon-16.png')).'">'."\n";
 }
 static function favicon_ico(){
  if((int)get_option('site_icon'))return;
  $f=dirname(__DIR__).'/assets/pwa/favicon.ico';if(!is_readable($f))return;
  header('Content-Type: image/x-icon');header('Cache-Control: public, max-age=604800');header('Content-Length: '.filesize($f));readfile($f);exit;
 }
 /* ---------- Thông tin công ty ---------- */
 static function company(){
  $c=wp_parse_args(get_option('ndvn_company',[]),['name'=>'Công ty TNHH Quảng Cáo Trực Tuyến SEO','mst'=>'3501846222','email'=>'nhadatvn@gmail.com','phone'=>'0914 117 879','address'=>'']);
  if(trim((string)$c['address'])==='')$c['address']='Số 317 Tỉnh lộ 52, Phường Tam Long, Thành phố Hồ Chí Minh';
  return $c;
 }
 static function fill($html){
  $c=self::company();
  return strtr($html,['{CTY}'=>esc_html($c['name']),'{MST}'=>esc_html($c['mst']),'{EMAIL}'=>esc_html($c['email']),'{PHONE}'=>esc_html($c['phone']),'{PHONE_RAW}'=>esc_attr(preg_replace('/\D/','',$c['phone'])),
   '{WEB}'=>esc_url(home_url('/')),'{NGAY}'=>self::DATE,'{DIACHI}'=>$c['address']!==''?'<p>Địa chỉ: '.esc_html($c['address']).'</p>':'','{ADDR}'=>esc_html($c['address'])]);
 }
 static function content(){static $c=null;if($c===null)$c=include __DIR__.'/legal-content.php';return $c;}
 static function pages(){
  $p=[];foreach(self::content() as $slug=>$x)$p[$slug]=[$x[0],'[ndvn_legal page="'.$slug.'"]'];
  $p['gop-y-bao-loi']=['Góp ý / Báo lỗi','[ndvn_feedback]'];
  $p['sitemap']=['Sơ đồ trang web','[ndvn_sitemap]'];
  return $p;
 }
 /** Tạo trang còn thiếu; chỉ điền nội dung vào trang trống hoặc trang chỉ có vài dòng, không ghi đè nội dung admin đã viết. */
 static function ensure_pages(){
  if(get_option('ndvn_legal_ver')===self::VER)return;
  foreach(self::pages() as $slug=>$x){
   $pg=get_page_by_path($slug);
   if(!$pg){wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_name'=>$slug,'post_title'=>$x[0],'post_content'=>$x[1],'comment_status'=>'closed']);continue;}
   $txt=trim(wp_strip_all_tags((string)$pg->post_content));
   if($pg->post_status!=='publish'||mb_strlen($txt)<200&&strpos((string)$pg->post_content,'[ndvn_')===false)wp_update_post(['ID'=>$pg->ID,'post_status'=>'publish','post_content'=>$x[1]]);
  }
  update_option('ndvn_legal_ver',self::VER,false);
 }
 /* ---------- Trang pháp lý ---------- */
 static function legal($a){
  $slug=sanitize_title($a['page']??'');$all=self::content();if(!isset($all[$slug]))return '';
  [$title,$html]=$all[$slug];$html=self::fill($html);
  // Gắn id cho các mục h2 và dựng mục lục.
  $toc=[];$i=0;
  $html=preg_replace_callback('~<h2>(.*?)</h2>~u',function($m)use(&$toc,&$i){$i++;$id='muc-'.$i;$toc[]=[$id,wp_strip_all_tags($m[1])];return '<h2 id="'.$id.'">'.$m[1].'</h2>';},$html);
  $nav='';foreach(self::content() as $s=>$x)$nav.='<a href="'.esc_url(home_url('/'.$s.'/')).'"'.($s===$slug?' aria-current="page"':'').'>'.esc_html($x[0]).'</a>';
  $o='<div class="ndlg"><header class="ndlg-head"><small>NHADATVN.VN</small><h1>'.esc_html($title).'</h1><p>Cập nhật lần cuối: '.self::DATE.'</p></header>';
  $o.='<nav class="ndlg-nav" aria-label="Chính sách">'.$nav.'</nav>';
  $o.='<div class="ndlg-wrap">';
  if(count($toc)>3){$o.='<aside class="ndlg-toc"><details open><summary>Mục lục <span>('.count($toc).' mục)</span></summary><ol>';foreach($toc as $t)$o.='<li><a href="#'.$t[0].'">'.esc_html(preg_replace('/^\d+\.\s*/u','',$t[1])).'</a></li>';$o.='</ol></details></aside><script>if(innerWidth<860){var d=document.querySelector(".ndlg-toc details");d&&d.removeAttribute("open");}var a=document.querySelector(".ndlg-nav [aria-current]");if(a&&a.scrollIntoView)a.scrollIntoView({block:"nearest",inline:"center"});</script>';}
  $o.='<article class="ndlg-body">'.$html.'<p class="ndlg-foot">Mọi thắc mắc về nội dung này, vui lòng liên hệ <a href="'.esc_url(home_url('/gop-y-bao-loi/')).'">Góp ý / Báo lỗi</a>.</p></article></div></div>';
  return $o;
 }
 /* ---------- Góp ý / Báo lỗi ---------- */
 static function types(){return ['gop-y'=>'Góp ý cải thiện','bao-loi'=>'Báo lỗi website','khieu-nai'=>'Khiếu nại','bao-cao-tin'=>'Báo cáo tin sai / lừa đảo','du-lieu'=>'Yêu cầu về dữ liệu cá nhân','hop-tac'=>'Hợp tác, quảng cáo'];}
 static function feedback(){
  $c=self::company();$u=wp_get_current_user();$sent=isset($_GET['fb'])?sanitize_key($_GET['fb']):'';
  $type=sanitize_key($_GET['loai']??'');$link=esc_url(rawurldecode((string)($_GET['tin']??'')));
  $ipk=md5(preg_replace('/[^0-9a-f:.]/i','',(string)($_SERVER['REMOTE_ADDR']??'')));$d=in_array($sent,['err','big'],true)?get_transient('ndvn_fbd_'.$ipk):false;$d=is_array($d)?$d:[];
  if($d){$type=$d['type']?:$type;$link=$d['link']?:$link;}
  $o='<div class="ndlg ndlg-fb"><header class="ndlg-head"><small>NHADATVN.VN</small><h1>Góp ý / Báo lỗi</h1><p>Mỗi góp ý giúp NHADATVN.VN tốt hơn. Chúng tôi phản hồi trong vòng 24 giờ làm việc.</p></header>';
  if($sent==='ok')$o.='<div class="ndlg-ok">✓ Đã gửi thành công. Cảm ơn bạn! Chúng tôi sẽ liên hệ lại sớm nhất.</div>';
  elseif($sent==='err')$o.='<div class="ndlg-err">Vui lòng nhập nội dung (ít nhất 10 ký tự) và số điện thoại hoặc email để chúng tôi liên hệ lại.</div>';
  elseif($sent==='big')$o.='<div class="ndlg-err">Ảnh chụp lớn hơn 5 MB. Vui lòng chọn ảnh nhỏ hơn hoặc gửi không kèm ảnh.</div>';
  elseif($sent==='slow')$o.='<div class="ndlg-err">Bạn vừa gửi góp ý. Vui lòng đợi 1 phút rồi gửi tiếp.</div>';
  $opt='';foreach(self::types() as $k=>$v)$opt.='<option value="'.esc_attr($k).'"'.selected($type,$k,false).'>'.esc_html($v).'</option>';
  $o.='<div class="ndlg-fbgrid"><form class="ndlg-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'" enctype="multipart/form-data">'
   .'<input type="hidden" name="action" value="ndvn_feedback">'.wp_nonce_field('ndvn_fb','_fb',true,false)
   .'<label>Bạn cần<select name="type">'.$opt.'</select></label>'
   .'<label>Họ tên<input name="name" maxlength="80" value="'.esc_attr($d['name']??($u->exists()?$u->display_name:'')).'" autocomplete="name"></label>'
   .'<div class="ndlg-2"><label>Số điện thoại<input name="phone" inputmode="tel" maxlength="20" autocomplete="tel" value="'.esc_attr($d['phone']??'').'"></label><label>Email<input type="email" name="email" maxlength="120" value="'.esc_attr($d['email']??($u->exists()?$u->user_email:'')).'" autocomplete="email"></label></div>'
   .'<label>Link tin đăng hoặc trang liên quan <small>(nếu có)</small><input name="link" maxlength="300" value="'.esc_attr($link).'" placeholder="https://nhadatvn.vn/nha-dat/…"></label>'
   .'<label>Nội dung<textarea name="msg" rows="6" maxlength="4000" required placeholder="Mô tả cụ thể góp ý hoặc lỗi bạn gặp (trang nào, thao tác gì, trên điện thoại hay máy tính)…">'.esc_textarea($d['msg']??'').'</textarea></label>'
   .'<label>Ảnh chụp màn hình <small>(tùy chọn, tối đa 5 MB)</small><input type="file" name="shot" accept="image/*"></label>'
   .'<label class="ndlg-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>'
   .'<p class="ndlg-note">Thông tin của bạn chỉ dùng để phản hồi góp ý, theo <a href="'.esc_url(home_url('/chinh-sach-bao-mat/')).'">Chính sách bảo mật</a>.</p>'
   .'<button type="submit">Gửi góp ý</button></form>'
   .'<aside class="ndlg-side"><h2>Liên hệ trực tiếp</h2><div class="ndlg-contact ndlg-contact-col">'
   .'<a href="tel:'.esc_attr(preg_replace('/\D/','',$c['phone'])).'"><strong>Điện thoại / Zalo</strong><span>'.esc_html($c['phone']).'</span><small>8:00 – 17:30, thứ Hai – thứ Bảy</small></a>'
   .'<a href="mailto:'.esc_attr($c['email']).'"><strong>Email</strong><span>'.esc_html($c['email']).'</span><small>Tiếp nhận 24/7</small></a></div>'
   .'<p class="ndlg-note">Khiếu nại được xử lý theo <a href="'.esc_url(home_url('/giai-quyet-khieu-nai/')).'">quy trình giải quyết khiếu nại</a>.</p></aside></div></div>';
  return $o;
 }
 static function private_dir(){$up=wp_upload_dir();$d=$up['basedir'].'/ndvn-private/feedback';if(!is_dir($d)){wp_mkdir_p($d);@file_put_contents($up['basedir'].'/ndvn-private/.htaccess',"Require all denied\nDeny from all\n");@file_put_contents($up['basedir'].'/ndvn-private/index.php','<?php // silence');@file_put_contents($d.'/index.php','<?php // silence');}return $d;}
 static function shot(){
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);$f=basename((string)($_GET['f']??''));
  if(!preg_match('/^[A-Za-z0-9]{24}\.(jpe?g|png|webp|gif)$/',$f))wp_die('Không tìm thấy.',404);$p=self::private_dir().'/'.$f;if(!is_readable($p))wp_die('Không tìm thấy.',404);
  $t=wp_check_filetype($p);nocache_headers();header('Content-Type: '.($t['type']?:'application/octet-stream'));header('Content-Length: '.filesize($p));readfile($p);exit;
 }
 static function feedback_save(){
  $back=home_url('/gop-y-bao-loi/');
  if(!isset($_POST['_fb'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_fb'])),'ndvn_fb')){wp_safe_redirect(add_query_arg('fb','err',$back));exit;}
  if(!empty($_POST['website'])){wp_safe_redirect(add_query_arg('fb','ok',$back));exit;} // bẫy bot
  $ip=preg_replace('/[^0-9a-f:.]/i','',(string)($_SERVER['REMOTE_ADDR']??''));$pk=preg_replace('/[^\d+ ]/','',mb_substr(trim(sanitize_text_field(wp_unslash($_POST['phone']??''))),0,20)).'|'.sanitize_email(wp_unslash($_POST['email']??''));if(get_transient('ndvn_fb_'.md5($ip.'|'.$pk))){wp_safe_redirect(add_query_arg('fb','slow',$back));exit;}
  $g=function($k,$n=4000){return mb_substr(trim(sanitize_textarea_field(wp_unslash($_POST[$k]??''))),0,$n);};
  $type=sanitize_key($_POST['type']??'gop-y');if(!isset(self::types()[$type]))$type='gop-y';
  $msg=$g('msg');$phone=preg_replace('/[^\d+ ]/','',$g('phone',20));$email=sanitize_email($g('email',120));
  $draft=['type'=>$type,'name'=>$g('name',80),'phone'=>$phone,'email'=>$email,'link'=>$g('link',300),'msg'=>$msg];
  if(mb_strlen($msg)<10||($phone===''&&!is_email($email))){set_transient('ndvn_fbd_'.md5($ip),$draft,600);wp_safe_redirect(add_query_arg('fb','err',$back));exit;} /* fix-qa: giữ nội dung đã nhập */
  if(!empty($_FILES['shot']['name'])&&(int)$_FILES['shot']['size']>5*1024*1024){set_transient('ndvn_fbd_'.md5($ip),$draft,600);wp_safe_redirect(add_query_arg('fb','big',$back));exit;}
  $shot=0;$shotf='';
  if(!empty($_FILES['shot']['name'])&&(int)$_FILES['shot']['size']<=5*1024*1024){
   require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/media.php';
   $ft=wp_check_filetype_and_ext($_FILES['shot']['tmp_name'],$_FILES['shot']['name']);
   /* fix-qa: ảnh góp ý lưu riêng tư (không vào thư viện ảnh công khai), chỉ admin xem qua liên kết có kiểm tra quyền */
   if(!empty($ft['type'])&&in_array($ft['type'],['image/jpeg','image/png','image/webp','image/gif'],true)&&@getimagesize($_FILES['shot']['tmp_name'])){$dir=self::private_dir();$shotf=wp_generate_password(24,false).'.'.$ft['ext'];if(!@move_uploaded_file($_FILES['shot']['tmp_name'],$dir.'/'.$shotf))$shotf='';}
  }
  $items=get_option('ndvn_feedback',[]);if(!is_array($items))$items=[];
  $item=['id'=>wp_generate_password(8,false),'t'=>time(),'type'=>$type,'name'=>$g('name',80),'phone'=>$phone,'email'=>$email,'link'=>esc_url_raw($g('link',300)),'msg'=>$msg,'shot'=>$shot,'shotf'=>$shotf,'uid'=>get_current_user_id(),'status'=>'new'];
  array_unshift($items,$item);update_option('ndvn_feedback',array_slice($items,0,500),false);
  set_transient('ndvn_fb_'.md5($ip.'|'.$phone.'|'.$email),1,60);delete_transient('ndvn_fbd_'.md5($ip));
  // Báo admin: thông báo trong web (kèm thông báo đẩy điện thoại) + email.
  $label=self::types()[$type];
  foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $aid)if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($aid,'crm',$label.' mới',mb_substr($msg,0,120),class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('feedback'):home_url('/'));
  wp_mail(self::company()['email'],'[NHADATVN] '.$label.' từ '.($item['name']?:'khách'),"Loại: $label\nHọ tên: {$item['name']}\nSĐT: $phone\nEmail: $email\nLink: {$item['link']}\n\n$msg".($shotf?"\n\nẢnh (cần đăng nhập admin): ".admin_url('admin-post.php?action=ndvn_fb_shot&f='.$shotf):''));
  wp_safe_redirect(add_query_arg('fb','ok',$back));exit;
 }
 static function ops_tab(){
  if(!current_user_can('manage_options')){echo '<p>Không có quyền.</p>';return;}
  $items=get_option('ndvn_feedback',[]);if(!is_array($items))$items=[];
  if(isset($_GET['fb_done'])&&check_admin_referer('ndvn_fb_done')){foreach($items as &$x)if($x['id']===$_GET['fb_done'])$x['status']='done';unset($x);update_option('ndvn_feedback',$items,false);echo '<div class="ndvn-flash">✓ Đã đánh dấu đã xử lý.</div><script>history.replaceState(null,"",location.pathname+"?nd_tab=feedback")</script>';}
  $new=count(array_filter($items,function($x){return $x['status']==='new';}));
  echo '<div class="nd-ops-panel"><h3>Góp ý, báo lỗi & khiếu nại</h3><p class="ndvn-hint">'.count($items).' phản hồi · <b>'.$new.'</b> chưa xử lý. Nội dung gửi từ trang <a href="'.esc_url(home_url('/gop-y-bao-loi/')).'" target="_blank">Góp ý / Báo lỗi</a>.</p>';
  if(!$items){echo '<p>Chưa có phản hồi nào.</p></div>';return;}
  echo '<ul class="ndvn-push-devices">';
  foreach(array_slice($items,0,100) as $x){$done=$x['status']==='done';
   echo '<li style="'.($done?'opacity:.6':'border-left:4px solid #ff6b4a').'"><b>'.esc_html(self::types()[$x['type']]??$x['type']).'</b> · '.esc_html($x['name']?:'Khách').' · '.esc_html(wp_date('d/m/Y H:i',$x['t']))
    .'<small>'.($x['phone']?'☎ <a href="tel:'.esc_attr($x['phone']).'">'.esc_html($x['phone']).'</a> ':'').($x['email']?'✉ <a href="mailto:'.esc_attr($x['email']).'">'.esc_html($x['email']).'</a> ':'').($x['link']?'· <a href="'.esc_url($x['link']).'" target="_blank">Link liên quan</a> ':'').(!empty($x['shotf'])?'· <a href="'.esc_url(admin_url('admin-post.php?action=ndvn_fb_shot&f='.$x['shotf'])).'" target="_blank">Ảnh</a>':($x['shot']?'· <a href="'.esc_url(wp_get_attachment_url($x['shot'])).'" target="_blank">Ảnh</a>':'')).'</small>'
    .'<p style="margin:6px 0;white-space:pre-line">'.esc_html($x['msg']).'</p>'
    .($done?'<small>✓ Đã xử lý</small>':'<a class="ndvn-act" href="'.esc_url(wp_nonce_url(add_query_arg(['nd_tab'=>'feedback','fb_done'=>$x['id']],NhaDep_AI_Operations::page_url('feedback')),'ndvn_fb_done')).'">Đánh dấu đã xử lý</a>').'</li>';}
  echo '</ul></div>';
 }
 /* ---------- Sitemap HTML ---------- */
 static function sitemap(){
  $o='<div class="ndlg ndlg-sm"><header class="ndlg-head"><small>NHADATVN.VN</small><h1>Sơ đồ trang web</h1><p>Toàn bộ chuyên mục và trang chính của NHADATVN.VN.</p></header><div class="ndlg-smgrid">';
  $box=function($t,$links){$h='<section><h2>'.esc_html($t).'</h2><ul>';foreach($links as $l)$h.='<li><a href="'.esc_url($l[1]).'">'.esc_html($l[0]).'</a></li>';return $h.'</ul></section>';};
  $arch=get_post_type_archive_link('nd_property')?:home_url('/');
  $mapl=(function_exists('ndvn_map_on')&&!ndvn_map_on())?[]:[['Bản đồ nhà đất',home_url('/ban-do-nha-dat/')]];
  $o.=$box('Tìm nhà đất',array_merge([['Tất cả nhà đất',$arch],['Nhà đất bán',add_query_arg('nd_transaction','ban',$arch)],['Nhà đất cho thuê',add_query_arg('nd_transaction','cho-thue',$arch)],['Nhà đất gần tôi',home_url('/gan-toi/')]],$mapl,[['Dự án',home_url('/du-an/')],['Giá thị trường tham khảo',home_url('/thi-truong-bat-dong-san/')],['Khách đang tìm mua/thuê',home_url('/khach-dang-tim/')]]));
  $types=get_terms(['taxonomy'=>'nd_type','hide_empty'=>false]);$tl=[];if(!is_wp_error($types))foreach($types as $t)$tl[]=[$t->name,add_query_arg('nd_type',$t->slug,$arch)];
  $o.=$box('Loại bất động sản',$tl);
  $prov=get_terms(['taxonomy'=>'nd_location','parent'=>0,'hide_empty'=>false]);$pl=[];if(!is_wp_error($prov))foreach($prov as $t){$l=get_term_link($t);$pl[]=[$t->name,is_wp_error($l)?add_query_arg('nd_location',$t->slug,$arch):$l];}
  $o.=$box('Tỉnh, thành phố',$pl);
  $o.=$box('Đăng tin & công cụ',[['Đăng tin nhà đất',home_url('/dang-tin/')],['Đăng nhu cầu mua/thuê',home_url('/dang-nhu-cau/')],['Đăng dự án',home_url('/dang-du-an/')],['Quản lý nhà trọ',home_url('/quan-ly-nha-tro/')],['Gói đăng tin & quảng bá',home_url('/goi-thuong-mai/')],['Danh sách môi giới',home_url('/moi-gioi/')],['Dịch vụ nhà đất',home_url('/dich-vu-nha-dat/')]]);
  $ll=[];foreach(self::content() as $s=>$x)$ll[]=[$x[0],home_url('/'.$s.'/')];$ll[]=['Góp ý / Báo lỗi',home_url('/gop-y-bao-loi/')];
  $o.=$box('Thông tin & chính sách',$ll);
  $o.='</div></div>';return $o;
 }
}
NDVN_Legal_Pages::boot();
