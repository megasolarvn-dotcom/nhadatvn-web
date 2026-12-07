<?php
/**
 * 3.27 Tin tức: category "Tin tức" at /tin-tuc/, auto cover image (title on brand background),
 * articles published by the AI editor through the agent API (/ndvn-agent/v1/article),
 * one-time hide of WordPress' default "Hello world" post.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_News {
 const CAT='tin-tuc';
 static function boot(){
  add_filter('the_content',function($c){return strpos($c,' với hỗ trợ của AI')!==false?str_replace(['Bài viết được biên soạn bởi Ban biên tập NHADATVN.VN với hỗ trợ của AI;'],['Bài viết do Ban biên tập NHADATVN.VN biên soạn;'],$c):$c;},5);
  add_action('init',[__CLASS__,'setup'],6);
  add_action('transition_post_status',[__CLASS__,'on_publish'],20,3);
  add_action('admin_init',[__CLASS__,'refresh_covers']);add_action('wp_loaded',function(){if(wp_doing_cron())NDVN_News::refresh_covers();});
 }
 static function cat_id(){$t=get_term_by('slug',self::CAT,'category');return $t?(int)$t->term_id:0;}
 static function url(){return home_url('/'.self::CAT.'/');}
 static function setup(){
  add_rewrite_rule('^tin-tuc/?$','index.php?category_name=tin-tuc','top');
  add_rewrite_rule('^tin-tuc/page/([0-9]+)/?$','index.php?category_name=tin-tuc&paged=$matches[1]','top');
  if(get_option('ndvn_news_v')!=='1'){
   if(!self::cat_id())wp_insert_term('Tin tức','category',['slug'=>self::CAT,'description'=>'Tin tức, phân tích thị trường và kinh nghiệm mua bán nhà đất.']);
   foreach(get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>5,'post_name__in'=>['chao-moi-nguoi','hello-world']]) as $p)
    if(in_array(trim($p->post_title),['Chào tất cả mọi người!','Hello world!'],true))wp_update_post(['ID'=>$p->ID,'post_status'=>'draft']);
   flush_rewrite_rules(false);update_option('ndvn_news_v','1',false);
  }
  // pretty link for the category itself
  add_filter('term_link',function($l,$t,$tax){return ($tax==='category'&&$t->slug===self::CAT)?self::url():$l;},10,3);
 }
 static function on_publish($new,$old,$post){
  if($new!=='publish'||$post->post_type!=='post')return;
  if(!has_post_thumbnail($post->ID))self::cover($post->ID);
 }
 /** Topic theme for a cover: palette + motif chosen from title keywords, else rotated by id. */
 static function theme($id,$title){
  $T=[
   'cho-thue'=>['CHO THUÊ',[232,112,32],[150,46,18],[255,230,140],'key','/cho thuê|thuê|phòng trọ|mặt bằng/u'],
   'nhu-cau'=>['NHU CẦU',[112,60,190],[48,22,98],[255,200,90],'search','/khách đang tìm|nhu cầu|cần mua|cần thuê|tìm mua|tìm nhà/u'],
   'phap-ly'=>['PHÁP LÝ',[24,44,96],[8,18,48],[240,190,80],'doc','/pháp lý|sổ hồng|sổ đỏ|thủ tục|công chứng|thuế|luật|giấy phép|quy hoạch|tranh chấp|hợp đồng|sang tên/u'],
   'du-an'=>['DỰ ÁN',[44,58,82],[14,20,34],[90,220,200],'city','/dự án|căn hộ|chung cư|khu đô thị|condotel/u'],
   'kinh-nghiem'=>['KINH NGHIỆM',[28,140,78],[8,66,40],[255,214,90],'house','/kinh nghiệm|mẹo|lưu ý|cách |hướng dẫn|bí quyết|sai lầm|nên mua|có nên/u'],
   'thi-truong'=>['THỊ TRƯỜNG',[22,96,206],[10,36,104],[120,220,255],'chart','/giá|thị trường|thống kê|tăng|giảm|biến động|xu hướng|lãi suất|báo cáo|tuần qua|tháng/u'],
   'khu-vuc'=>['KHU VỰC',[0,142,131],[12,52,61],[255,194,61],'pin','/đất nền|phường|xã|quận|huyện|tp\.|thành phố|tỉnh|vũng tàu|bà rịa|hồ chí minh|hà nội|đà nẵng|cần thơ|đồng nai|bình dương/u'],
  ];
  $low=mb_strtolower($title);
  foreach($T as $k=>$t)if(preg_match($t[5],$low))return $t+['k'=>$k];
  $keys=array_keys($T);$k=$keys[abs(crc32((string)$id))%count($keys)];return $T[$k]+['k'=>$k];
 }
 /** Branded 1200x630 cover with the title – used as featured image and Facebook preview. Varies colour + drawing by topic. */
 static function cover($id){
  if(!function_exists('imagettftext'))return 0;$font=dirname(__DIR__).'/assets/fonts/inter-bold-vi.otf';if(!is_readable($font))return 0;
  $title=html_entity_decode(get_the_title($id),ENT_QUOTES,'UTF-8');$th=self::theme($id,$title);[$lab,$c1,$c2,$ac,$motif]=$th;$var=abs(crc32('v'.$id))%3;
  $W=1200;$H=630;$im=imagecreatetruecolor($W,$H);imagealphablending($im,true);
  for($y=0;$y<$H;$y++){$k=$y/$H;$c=imagecolorallocate($im,(int)($c1[0]+($c2[0]-$c1[0])*$k),(int)($c1[1]+($c2[1]-$c1[1])*$k),(int)($c1[2]+($c2[2]-$c1[2])*$k));imageline($im,0,$y,$W,$y,$c);}
  $wh=imagecolorallocate($im,255,255,255);$acc=imagecolorallocate($im,$ac[0],$ac[1],$ac[2]);$soft=imagecolorallocatealpha($im,255,255,255,104);$soft2=imagecolorallocatealpha($im,255,255,255,116);
  // background pattern (3 variants)
  if($var===0){imagefilledellipse($im,1080,80,420,420,$soft);imagefilledellipse($im,120,640,300,300,$soft2);}
  elseif($var===1){for($i=-6;$i<14;$i++){$x=$i*110;imagefilledpolygon($im,[$x,0,$x+40,0,$x+40-260,$H,$x-260,$H],$soft2);}}
  else{for($gx=640;$gx<$W;$gx+=44)for($gy=30;$gy<$H;$gy+=44)imagefilledellipse($im,$gx,$gy,7,7,$soft);}
  $L=imagecreatetruecolor($W,$H);$key=imagecolorallocate($L,255,0,255);imagefill($L,0,0,$key);imagecolortransparent($L,$key);
  self::motif($L,$motif,imagecolorallocate($L,255,255,255),$key);imagecopymerge($im,$L,0,0,0,0,$W,$H,15);imagedestroy($L);
  // accent bar + label
  imagefilledrectangle($im,70,74,78,118,$acc);
  imagettftext($im,24,0,96,110,$acc,$font,$lab.' · NHÀ ĐẤT');
  $size=54;$maxw=$W-140;
  do{$lines=self::wrap($title,$font,$size,$maxw);$size-=4;}while((count($lines)>4)&&$size>30);$size+=4;
  $y=200;foreach(array_slice($lines,0,4) as $ln){imagettftext($im,$size,0,70,$y,$wh,$font,$ln);$y+=(int)($size*1.35);}
  $bb=imagettftext($im,28,0,70,575,$wh,$font,'NHADATVN.VN');
  imagettftext($im,20,0,$bb[2]+24,573,$acc,$font,wp_date('d/m/Y',get_post_timestamp($id)?:time()));
  $up=wp_upload_dir();if(!empty($up['error'])){imagedestroy($im);return 0;}$fn='tin-tuc-'.$id.'-'.substr(md5($title.$th['k']),0,6).'.jpg';$path=trailingslashit($up['path']).$fn;
  imagejpeg($im,$path,86);imagedestroy($im);
  $aid=wp_insert_attachment(['post_mime_type'=>'image/jpeg','post_title'=>$title,'post_status'=>'inherit'],$path,$id);
  if(!$aid||is_wp_error($aid))return 0;require_once ABSPATH.'wp-admin/includes/image.php';wp_update_attachment_metadata($aid,wp_generate_attachment_metadata($aid,$path));
  update_post_meta($aid,'_wp_attachment_image_alt',$title);update_post_meta($aid,'_ndvn_auto_cover',2);set_post_thumbnail($id,$aid);return $aid;
 }
 /** Large translucent drawing in the lower-right corner. */
 static function motif($im,$m,$c,$bg){
  $x=930;$y=350;imagesetthickness($im,14);
  switch($m){
   case 'house':imagefilledpolygon($im,[$x-170,$y+40,$x,$y-110,$x+170,$y+40],$c);imagefilledrectangle($im,$x-130,$y+40,$x+130,$y+250,$c);imagefilledrectangle($im,$x+70,$y-90,$x+110,$y-20,$c);break;
   case 'city':foreach([[-230,120,90],[-130,10,80],[-40,-90,100],[70,40,70],[150,-30,90],[250,90,60]] as $b)imagefilledrectangle($im,$x+$b[0],$y+$b[1],$x+$b[0]+$b[2],$y+300,$c);break;
   case 'chart':foreach([[0,180],[1,120],[2,150],[3,60],[4,-20]] as $b)imagefilledrectangle($im,$x-210+$b[0]*90,$y+$b[1],$x-150+$b[0]*90,$y+290,$c);imageline($im,$x-200,$y+150,$x+170,$y-80,$c);imagefilledpolygon($im,[$x+190,$y-100,$x+120,$y-90,$x+170,$y-40],$c);break;
   case 'key':imageellipse($im,$x-90,$y+90,190,190,$c);imagefilledellipse($im,$x-90,$y+90,70,70,$bg);imagefilledrectangle($im,$x+5,$y+80,$x+260,$y+104,$c);imagefilledrectangle($im,$x+200,$y+104,$x+226,$y+160,$c);imagefilledrectangle($im,$x+150,$y+104,$x+174,$y+140,$c);break;
   case 'search':imageellipse($im,$x-40,$y+60,250,250,$c);imagesetthickness($im,34);imageline($im,$x+55,$y+155,$x+190,$y+290,$c);break;
   case 'doc':imagefilledrectangle($im,$x-150,$y-60,$x+90,$y+260,$c);foreach([0,50,100,150]as$i)imagefilledrectangle($im,$x-110,$y+$i,$x+50,$y+$i+18,$bg);imagefilledellipse($im,$x+110,$y+220,150,150,$c);imagefilledellipse($im,$x+110,$y+220,90,90,$bg);break;
   default:imagefilledpolygon($im,[$x-100,$y+80,$x+100,$y+80,$x,$y+260],$c);imagefilledellipse($im,$x,$y+40,230,230,$c);imagefilledellipse($im,$x,$y+40,90,90,$bg);
  }
  imagesetthickness($im,1);
 }
 /** One-time refresh: replace the old single-style auto covers (tin-tuc-*.jpg) with the new topic covers, 6 per request. */
 static function refresh_covers(){
  if(get_option('ndvn_cover_v')==='2'||!function_exists('imagettftext'))return;
  if(get_transient('ndvn_cover_lock'))return;set_transient('ndvn_cover_lock',1,60);
  $done=0;
  foreach(get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>200,'category_name'=>self::CAT,'fields'=>'ids']) as $pid){
   $tid=(int)get_post_thumbnail_id($pid);if(!$tid||get_post_meta($tid,'_ndvn_auto_cover',true))continue;
   if(strpos(basename((string)get_attached_file($tid)),'tin-tuc-'.$pid.'-')!==0)continue; // owner's own photo – keep
   if($done>=6){delete_transient('ndvn_cover_lock');return;}
   self::cover($pid);$done++;
  }
  update_option('ndvn_cover_v','2',false);delete_transient('ndvn_cover_lock');
 }
 static function wrap($t,$font,$size,$max){$out=[];$cur='';foreach(preg_split('/\s+/u',trim($t)) as $w){$try=$cur===''?$w:$cur.' '.$w;$b=imagettfbbox($size,0,$font,$try);if($b[2]-$b[0]>$max&&$cur!==''){$out[]=$cur;$cur=$w;}else $cur=$try;}if($cur!=='')$out[]=$cur;return $out;}
 /** Called by the agent API. Publishes into Tin tức, appends sources, notifies admins. */
 static function publish(array $a){
  $t=mb_substr(sanitize_text_field($a['title']??''),0,180);$c=wp_kses_post((string)($a['content']??''));
  if(mb_strlen($t)<15||mb_strlen(wp_strip_all_tags($c))<1500)return new WP_Error('ndvn_bad','Tiêu đề hoặc nội dung quá ngắn (cần ≥1.500 ký tự).',['status'=>400]);
  foreach(get_posts(['post_type'=>'post','post_status'=>['publish','draft','pending'],'numberposts'=>60,'fields'=>'ids']) as $p)if(mb_strtolower(html_entity_decode(get_the_title($p),ENT_QUOTES,'UTF-8'))===mb_strtolower($t))return new WP_Error('ndvn_dup','Đã có bài trùng tiêu đề.',['status'=>409]);
  $src=[];foreach((array)($a['sources']??[]) as $s){$u=esc_url_raw(is_array($s)?($s['url']??''):$s);if(!$u)continue;$n=sanitize_text_field(is_array($s)?($s['title']??''):'')?:wp_parse_url($u,PHP_URL_HOST);$src[]='<li><a href="'.esc_url($u).'" target="_blank" rel="nofollow noopener">'.esc_html($n).'</a></li>';}
  if($src)$c.="\n<h2>Nguồn tham khảo</h2>\n<ul class=\"ndvn-sources\">".implode('',array_slice($src,0,8)).'</ul>';
  $c.="\n<p class=\"ndvn-ai-note\"><em>Bài viết do Ban biên tập NHADATVN.VN biên soạn; số liệu thị trường lấy từ tin đăng trên NHADATVN.VN và các nguồn nêu trên. Thông tin mang tính tham khảo, không phải tư vấn pháp lý hay đầu tư.</em></p>";
  $author=(int)(get_users(['role'=>'administrator','fields'=>'ID','number'=>1])[0]??0);
  $id=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>$t,'post_content'=>$c,'post_author'=>$author,'post_excerpt'=>mb_substr(sanitize_text_field($a['excerpt']??''),0,300),'post_category'=>[self::cat_id()]],true);
  if(is_wp_error($id))return $id;update_post_meta($id,'_ndvn_ai_article',time());
  if(!empty($a['keyword']))update_post_meta($id,'_ndvn_ai_keyword',sanitize_text_field($a['keyword']));
  $tags=array_slice(array_filter(array_map('sanitize_text_field',(array)($a['tags']??[]))),0,6);if($tags)wp_set_post_tags($id,$tags);
  if(!has_post_thumbnail($id))self::cover($id);
  if(class_exists('NhaDep_AI_Notifications'))foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $u)NhaDep_AI_Notifications::add((int)$u,'crm','📰 Bài tin tức mới: '.mb_substr($t,0,80),'Trợ lý đã đăng bài lên mục Tin tức. Bấm xem; nếu chưa ổn, vào Bài viết để sửa hoặc chuyển về Nháp.',get_permalink($id));
  return ['id'=>$id,'url'=>get_permalink($id),'status'=>'publish','cover'=>has_post_thumbnail($id)];
 }
 /** Latest articles (for theme blocks). */
 static function latest($n=3){return get_posts(['post_type'=>'post','post_status'=>'publish','numberposts'=>$n,'category_name'=>self::CAT]);}
}
NDVN_News::boot();
