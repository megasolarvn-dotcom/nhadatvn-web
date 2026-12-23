<?php
/**
 * 3.40 Kênh YouTube của web (API chính thức của Google).
 * Điều hành → YouTube: dán Client ID/Secret (Google Cloud) một lần, bấm "Kết nối YouTube", chọn kênh.
 * Video do "Xưởng video" (trợ lý AI chạy theo lịch) dựng từ tin đăng ĐỦ ĐIỀU KIỆN:
 *   – tin của quản trị web, hoặc chủ tin đã đồng ý dùng ảnh làm video (_nd_video_ok);
 *   – đang hiển thị, có ≥3 ảnh, chưa có video.
 * Tải lên: web mở phiên tải (tiêu đề/mô tả do web soạn) → xưởng đẩy thẳng file lên Google → web ghi nhận.
 * Video mặc định ở chế độ Riêng tư để chủ web xem lại; khi chuyển Công khai, trang tin tự hiện video.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_YouTube {
 const OPT='ndvn_yt';
 const META='_ndvn_yt';
 const HOOK='ndvn_yt_daily';
 const SCOPE='https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly';

 static function boot(){
  add_filter('ndvn_ops_tabs',function($t){$t['youtube']='YouTube';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['youtube']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['youtube']='video-alt3';return $s;});
  add_action('ndvn_ops_tab_youtube',[__CLASS__,'tab']);
  foreach(['save','connect','callback','forget','sync','voice','consent'] as $a)add_action('admin_post_ndvn_yt_'.$a,[__CLASS__,'act_'.$a]);
  add_action('rest_api_init',[__CLASS__,'routes']);
  add_action('init',function(){if(!wp_next_scheduled(self::HOOK))wp_schedule_event(time()+900,'twicedaily',self::HOOK);});
  add_action(self::HOOK,[__CLASS__,'sync']);
  add_filter('the_content',[__CLASS__,'embed'],20);
  add_action('wp_head',[__CLASS__,'schema'],30);
 }
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];return $o+['client_id'=>'','secret'=>'','refresh'=>'','access'=>'','exp'=>0,'channel'=>[],'privacy'=>'private','per_day'=>3,'log'=>[],'tts_key'=>'','voice'=>'vi-VN-Chirp3-HD-Aoede','tts_use'=>[]];}
 static function put($o){update_option(self::OPT,$o,false);}
 static function cb(){return admin_url('admin-post.php?action=ndvn_yt_callback');}
 static function back($m){wp_safe_redirect(add_query_arg('ndyt',rawurlencode(mb_substr($m,0,300)),NhaDep_AI_Operations::page_url('youtube')));exit;}
 static function guard($n){if(!current_user_can('manage_options')||!check_admin_referer($n,'_ndyt'))wp_die('Không có quyền.',403);}
 static function connected(){$o=self::o();return $o['refresh']!==''&&!empty($o['channel']['id']);}
 static function log($ok,$id,$text){$o=self::o();$o['log'][]=['at'=>time(),'ok'=>$ok?1:0,'id'=>(int)$id,'t'=>mb_substr((string)$text,0,200)];$o['log']=array_slice($o['log'],-30);self::put($o);}

 /* ---------- Google OAuth ---------- */
 static function act_save(){self::guard('ndvn_yt_save');$o=self::o();
  if(isset($_POST['client_id']))$o['client_id']=preg_replace('/[^A-Za-z0-9._\-]/','',(string)wp_unslash($_POST['client_id']));
  $s=trim((string)wp_unslash($_POST['secret']??''));if($s!=='')$o['secret']=preg_replace('/[^A-Za-z0-9_\-]/','',$s);
  if(isset($_POST['privacy']))$o['privacy']=in_array($_POST['privacy'],['private','unlisted','public'],true)?$_POST['privacy']:'private';
  if(isset($_POST['per_day']))$o['per_day']=max(0,min(6,(int)$_POST['per_day']));
  $k=trim((string)wp_unslash($_POST['tts_key']??''));if($k!=='')$o['tts_key']=preg_replace('/[^A-Za-z0-9_\-]/','',$k);if(!empty($_POST['tts_forget']))$o['tts_key']='';
  if(isset($_POST['voice'])&&isset(self::voices()[$_POST['voice']]))$o['voice']=$_POST['voice'];
  self::put($o);self::back('saved');}
 static function act_connect(){self::guard('ndvn_yt_connect');$o=self::o();if(!$o['client_id']||!$o['secret'])self::back('noapp');
  $st=wp_generate_password(20,false);set_transient('ndvn_yt_state_'.get_current_user_id(),$st,15*MINUTE_IN_SECONDS);
  wp_redirect('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>$o['client_id'],'redirect_uri'=>self::cb(),'response_type'=>'code','scope'=>self::SCOPE,'access_type'=>'offline','prompt'=>'consent select_account','include_granted_scopes'=>'true','state'=>$st]));exit;}
 static function token_req($args){
  $r=wp_remote_post('https://oauth2.googleapis.com/token',['timeout'=>20,'body'=>$args]);if(is_wp_error($r))return $r;
  $j=json_decode((string)wp_remote_retrieve_body($r),true);if(!is_array($j))return new WP_Error('yt','Google trả về dữ liệu lạ.');
  if(!empty($j['error']))return new WP_Error('yt',(string)($j['error_description']??$j['error']));return $j;}
 static function act_callback(){
  if(strpos((string)($_GET['state']??''),'gsc.')===0&&class_exists('NDVN_Search_Console'))NDVN_Search_Console::callback();
  if(!current_user_can('manage_options'))wp_die('Không có quyền.',403);
  $st=get_transient('ndvn_yt_state_'.get_current_user_id());delete_transient('ndvn_yt_state_'.get_current_user_id());
  if(!$st||!hash_equals($st,(string)($_GET['state']??'')))self::back('state');if(empty($_GET['code']))self::back('denied');
  $o=self::o();$t=self::token_req(['code'=>sanitize_text_field(wp_unslash($_GET['code'])),'client_id'=>$o['client_id'],'client_secret'=>$o['secret'],'redirect_uri'=>self::cb(),'grant_type'=>'authorization_code']);
  if(is_wp_error($t))self::back('err:'.$t->get_error_message());
  if(empty($t['refresh_token']))self::back('norefresh');
  $o['refresh']=$t['refresh_token'];$o['access']=(string)$t['access_token'];$o['exp']=time()+(int)($t['expires_in']??3600)-60;self::put($o);
  $c=self::api('GET','channels',['part'=>'snippet','mine'=>'true']);
  if(is_wp_error($c))self::back('err:'.$c->get_error_message());
  if(empty($c['items'][0]['id'])){$o=self::o();$o['refresh']='';self::put($o);self::back('nochannel');}
  $it=$c['items'][0];$o=self::o();$o['channel']=['id'=>$it['id'],'title'=>(string)($it['snippet']['title']??''),'handle'=>(string)($it['snippet']['customUrl']??''),'thumb'=>(string)($it['snippet']['thumbnails']['default']['url']??'')];self::put($o);
  self::back('ok');}
 static function act_forget(){self::guard('ndvn_yt_forget');$o=self::o();
  if($o['refresh'])wp_remote_post('https://oauth2.googleapis.com/revoke',['timeout'=>10,'body'=>['token'=>$o['refresh']]]);
  $o['refresh']='';$o['access']='';$o['exp']=0;$o['channel']=[];self::put($o);self::back('forgot');}
 static function act_sync(){self::guard('ndvn_yt_sync');$n=self::sync();self::back(is_wp_error($n)?'err:'.$n->get_error_message():'synced');}
 /** Mã truy cập còn hạn (tự làm mới). */
 static function access(){$o=self::o();if(!$o['refresh'])return new WP_Error('yt','Chưa kết nối YouTube.');
  if($o['access']&&$o['exp']>time())return $o['access'];
  $t=self::token_req(['refresh_token'=>$o['refresh'],'client_id'=>$o['client_id'],'client_secret'=>$o['secret'],'grant_type'=>'refresh_token']);
  if(is_wp_error($t)){if(stripos($t->get_error_message(),'invalid_grant')!==false||stripos($t->get_error_message(),'expired')!==false){$o['refresh']='';self::put($o);}return $t;}
  $o['access']=(string)$t['access_token'];$o['exp']=time()+(int)($t['expires_in']??3600)-60;self::put($o);return $o['access'];}
 static function api($method,$path,$q=[],$body=null){
  $tok=self::access();if(is_wp_error($tok))return $tok;
  $args=['method'=>$method,'timeout'=>25,'headers'=>['Authorization'=>'Bearer '.$tok]];
  if($body!==null){$args['headers']['Content-Type']='application/json; charset=UTF-8';$args['body']=wp_json_encode($body);}
  $r=wp_remote_request('https://www.googleapis.com/youtube/v3/'.$path.($q?'?'.http_build_query($q):''),$args);if(is_wp_error($r))return $r;
  $j=json_decode((string)wp_remote_retrieve_body($r),true);if(!is_array($j))$j=[];
  if(!empty($j['error']))return new WP_Error('yt',(string)($j['error']['message']??'Lỗi YouTube'));
  if(wp_remote_retrieve_response_code($r)>=400)return new WP_Error('yt','YouTube báo lỗi '.wp_remote_retrieve_response_code($r));return $j;}

 /* ---------- Tin đủ điều kiện ---------- */
 static function images($id,$size='large',$max=10){
  $gal=array_values(array_filter(array_map('absint',(array)get_post_meta($id,'_nd_gallery',true))));$t=(int)get_post_thumbnail_id($id);if($t&&!in_array($t,$gal,true))array_unshift($gal,$t);
  $u=[];foreach($gal as $a){if(self::is_doc($a))continue;$x=wp_get_attachment_image_url($a,$size);if($x)$u[]=$x;if(count($u)>=$max)break;}return $u;}
 /** Ảnh giấy tờ (sổ đỏ, CCCD…) không bao giờ đưa vào video công khai, kể cả đã che. */
 static function is_doc($a){if(get_post_meta($a,'_nd_doc_img',true)||get_post_meta($a,'_nd_redacted',true))return true;$f=strtolower(remove_accents(basename((string)get_attached_file($a)).' '.get_the_title($a)));return (bool)preg_match('/(^|[-_ ])(so[-_ ]?(do|hong)|cccd|cmnd|can[-_ ]?cuoc|giay[-_ ]?to|giayto|gcn|qsdd|che)([-_ .]|$)/i',$f);}
 /** Ảnh dùng được cho video: tin của quản trị web, hoặc chủ tin đồng ý. */
 static function consent($id){if(get_post_meta($id,'_nd_video_ok',true)==='1')return true;$a=(int)get_post_field('post_author',$id);return $a&&user_can($a,'manage_options');}
 static function eligible($id){return get_post_type($id)==='nd_property'&&get_post_status($id)==='publish'&&!get_post_meta($id,'_nd_paused',true)&&!get_post_meta($id,self::META,true)&&self::consent($id)&&count(self::images($id,'thumbnail',3))>=3;}
 static function queue($n=3){
  $out=[];$q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>60,'fields'=>'ids','orderby'=>'date','order'=>'DESC','no_found_rows'=>true,
   'meta_query'=>[['key'=>self::META,'compare'=>'NOT EXISTS']]]);
  foreach($q->posts as $id){if(count($out)>=$n)break;if(self::eligible($id))$out[]=self::data($id);}return $out;}
 /** Tin đủ ảnh nhưng chủ tin chưa đồng ý làm video – để quản trị đánh dấu sau khi đã hỏi được chủ tin. */
 static function candidates($n=40){
  $out=[];$q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','orderby'=>'date','order'=>'DESC','no_found_rows'=>true,'meta_query'=>[['key'=>self::META,'compare'=>'NOT EXISTS']]]);
  foreach($q->posts as $id){if(count($out)>=$n)break;if(get_post_meta($id,'_nd_paused',true)||self::consent($id))continue;$c=count(self::images($id,'thumbnail',3));if($c>=3)$out[]=$id;}return $out;}
 static function act_consent(){self::guard('ndvn_yt_consent');$n=0;
  foreach(array_map('absint',(array)($_POST['ids']??[])) as $id){if(get_post_type($id)!=='nd_property')continue;update_post_meta($id,'_nd_video_ok','1');update_post_meta($id,'_nd_video_ok_by',['user'=>get_current_user_id(),'at'=>time(),'via'=>'youtube-tab']);$n++;}
  self::back($n?'consent':'noconsent');}
 static function terms($id,$tax){$t=get_the_terms($id,$tax);return ($t&&!is_wp_error($t))?$t:[];}
 /** Dữ liệu dựng video (không có SĐT, tên chủ, ghi chú nội bộ). */
 static function data($id){
  $txt=html_entity_decode(wp_strip_all_tags(preg_replace(['/<br\s*\/?>/i','/<\/p>/i'],["\n","\n"],(string)get_post_field('post_content',$id))),ENT_QUOTES,'UTF-8');
  $lines=array_values(array_filter(array_map('trim',preg_split('/\n+/',$txt))));
  $lines=array_values(array_filter($lines,function($l){return !preg_match('/(?:\d[\s.]?){9,}|@|zalo|liên hệ/iu',$l)&&mb_strpos($l,'Xem ảnh thực tế')!==0;}));
  $ward='';$prov='';foreach(self::terms($id,'nd_location') as $t){if($t->parent){$ward=$t->name;$p=get_term($t->parent,'nd_location');if($p&&!is_wp_error($p))$prov=$p->name;}elseif(!$prov)$prov=$t->name;}
  $tx=self::terms($id,'nd_transaction');$ty=self::terms($id,'nd_type');$g=function($k)use($id){return get_post_meta($id,'_nd_'.$k,true);};
  return ['id'=>$id,'url'=>get_permalink($id),'title'=>html_entity_decode(get_the_title($id),ENT_QUOTES|ENT_HTML5,'UTF-8'),'lead'=>html_entity_decode($lines[0]??'',ENT_QUOTES|ENT_HTML5,'UTF-8'),'details'=>array_slice($lines,1,8),
   'price'=>function_exists('nd_price')?nd_price($id):'','price_value'=>(float)$g('price'),'area'=>(float)$g('area'),'width'=>(float)$g('width'),'length'=>(float)$g('length'),
   'frontage'=>(float)$g('frontage'),'road_width'=>(float)$g('road_width'),'floors'=>(float)$g('floors'),'bedrooms'=>(float)$g('bedrooms'),'legal'=>(string)$g('legal'),
   'transaction'=>$tx?$tx[0]->name:'','type'=>$ty?$ty[0]->name:'','ward'=>$ward,'province'=>$prov,'address'=>(string)$g('address'),
   'lat'=>$g('lat')!==''?(float)$g('lat'):null,'lng'=>$g('lng')!==''?(float)$g('lng'):null,'images'=>self::images($id,'large',10),'nearby'=>self::nearby($id)];}
 /** Tiện ích gần nhất mỗi loại (dữ liệu OpenStreetMap đã lưu của tin). */
 static function nearby($id){if(!class_exists('NDVN_Nearby'))return [];$d=NDVN_Nearby::cached($id);if(!$d||empty($d['items']))return [];$cats=NDVN_Nearby::cats();$o=[];
  foreach($d['items'] as $c=>$list){if(empty($list[0])||$list[0]['d']>2000)continue;$x=$list[0];$o[]=['cat'=>$cats[$c][0]??$c,'icon'=>$cats[$c][1]??'📍','name'=>$x['n'],'lat'=>$x['lat'],'lng'=>$x['lng'],'m'=>(int)$x['d'],'dist'=>NDVN_Nearby::dist_label((int)$x['d']),'time'=>NDVN_Nearby::short_time((int)$x['d'])];}
  usort($o,function($a,$b){return $a['m']<=>$b['m'];});return array_slice($o,0,6);}

 /* ---------- Tiêu đề / mô tả video ---------- */
 static function meta_for($id){
  $d=self::data($id);$t=preg_replace('/\s+/u',' ',trim($d['title']));
  $title=mb_strlen($t)>88?rtrim(mb_substr($t,0,86),' ,.-–').'…':$t;$title.=' | NHADATVN';
  $tag=function($s){$s=remove_accents(str_replace(['Đ','đ'],['D','d'],(string)$s));return preg_replace('/[^A-Za-z0-9]/','',ucwords(mb_strtolower($s)));};
  $ward=preg_replace('/^(Phường|Xã|Thị trấn|Đặc khu)\s+/u','',$d['ward']);
  $hs=array_filter(['#nhadat'.$tag($ward?:$d['province']),'#'.$tag(($d['transaction']?:'Bán').$d['type']),$d['province']?'#nhadat'.$tag($d['province']):'','#nhadatvn']);
  $desc=$d['lead']."\n\n👉 Xem ảnh, bản đồ, giá thị trường và liên hệ chủ tin: ".$d['url']."\n";
  if($d['details'])$desc.="\n".implode("\n",array_slice($d['details'],0,6))."\n";
  $desc.="\nNHADATVN.VN – đăng tin nhà đất miễn phí, không giới hạn: ".home_url('/')."\n\n".implode(' ',array_unique($hs));
  $desc=str_replace(['<','>'],'',$desc);if(mb_strlen($desc)>4800)$desc=mb_substr($desc,0,4800);
  $tags=array_values(array_unique(array_filter([trim(mb_strtolower($d['transaction'].' '.$d['type'])),$ward?'nhà đất '.$ward:'',$d['province']?'nhà đất '.$d['province']:'','nhà đất chính chủ','nhadatvn'])));
  return ['snippet'=>['title'=>$title,'description'=>$desc,'tags'=>$tags,'categoryId'=>'22','defaultLanguage'=>'vi','defaultAudioLanguage'=>'vi'],
   'status'=>['privacyStatus'=>self::o()['privacy'],'selfDeclaredMadeForKids'=>false,'embeddable'=>true]];}
 static function today(){$n=0;$d=wp_date('Ymd');foreach(self::o()['log'] as $l)if(!empty($l['ok'])&&wp_date('Ymd',(int)$l['at'])===$d)$n++;return $n;}
 /** Mở phiên tải lên (Google trả về địa chỉ tải riêng cho đúng 1 video). */
 static function start($id,$bytes){
  if(!self::connected())return new WP_Error('yt','Chưa kết nối kênh YouTube.');
  if(!self::eligible($id))return new WP_Error('yt','Tin không đủ điều kiện làm video (chưa đồng ý dùng ảnh, ít ảnh, đã có video hoặc đang ẩn).');
  if(self::today()>=(int)self::o()['per_day'])return new WP_Error('yt','Đã đủ số video hôm nay.');
  $tok=self::access();if(is_wp_error($tok))return $tok;
  $r=wp_remote_post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status',['timeout'=>25,'headers'=>['Authorization'=>'Bearer '.$tok,'Content-Type'=>'application/json; charset=UTF-8','X-Upload-Content-Type'=>'video/mp4','X-Upload-Content-Length'=>(string)(int)$bytes],'body'=>wp_json_encode(self::meta_for($id))]);
  if(is_wp_error($r))return $r;$loc=wp_remote_retrieve_header($r,'location');
  if(!$loc){$j=json_decode((string)wp_remote_retrieve_body($r),true);return new WP_Error('yt',(string)($j['error']['message']??'Không mở được phiên tải lên.'));}
  set_transient('ndvn_yt_up_'.$id,1,6*HOUR_IN_SECONDS);return ['upload_url'=>$loc,'meta'=>self::meta_for($id)];}
 /** Ghi nhận video đã tải xong (kiểm tra đúng là video trên kênh của web). */
 static function done($id,$vid,$thumb=null,$fmt='doc'){
  $vid=preg_replace('/[^A-Za-z0-9_\-]/','',(string)$vid);if(!$vid||!get_transient('ndvn_yt_up_'.$id))return new WP_Error('yt','Không có phiên tải lên cho tin này.');
  $v=self::api('GET','videos',['part'=>'snippet,status','id'=>$vid]);if(is_wp_error($v))return $v;
  $it=$v['items'][0]??null;if(!$it||($it['snippet']['channelId']??'')!==(self::o()['channel']['id']??'-'))return new WP_Error('yt','Video không thuộc kênh đã kết nối.');
  delete_transient('ndvn_yt_up_'.$id);
  update_post_meta($id,self::META,['id'=>$vid,'at'=>time(),'privacy'=>(string)($it['status']['privacyStatus']??'private'),'upload'=>(string)($it['status']['uploadStatus']??''),'title'=>(string)$it['snippet']['title'],'fmt'=>$fmt==='ngang'?'ngang':'doc']);
  $th='';if($thumb&&is_readable($thumb)&&filesize($thumb)<2*1024*1024){$tok=self::access();if(!is_wp_error($tok)){$r=wp_remote_post('https://www.googleapis.com/upload/youtube/v3/thumbnails/set?videoId='.$vid.'&uploadType=media',['timeout'=>30,'headers'=>['Authorization'=>'Bearer '.$tok,'Content-Type'=>'image/jpeg'],'body'=>file_get_contents($thumb)]);$th=(!is_wp_error($r)&&wp_remote_retrieve_response_code($r)<300)?'ok':'bỏ qua (kênh cần xác minh SĐT)';}}
  self::log(true,$id,$vid);return ['video_id'=>$vid,'privacy'=>$it['status']['privacyStatus']??'','thumbnail'=>$th,'watch'=>'https://youtu.be/'.$vid];}
 /** Cập nhật chế độ hiển thị (Riêng tư → Công khai) của các video đã đăng. */
 static function sync(){
  if(!self::connected())return 0;global $wpdb;$rows=$wpdb->get_results($wpdb->prepare("SELECT post_id,meta_value FROM {$wpdb->postmeta} WHERE meta_key=%s ORDER BY meta_id DESC LIMIT 200",self::META));
  $map=[];foreach($rows as $r){$m=maybe_unserialize($r->meta_value);if(!empty($m['id']))$map[$m['id']]=[(int)$r->post_id,$m];}
  $n=0;foreach(array_chunk(array_keys($map),50) as $ch){$v=self::api('GET','videos',['part'=>'status','id'=>implode(',',$ch)]);if(is_wp_error($v))return $v;$seen=[];
   foreach($v['items']??[] as $it){$seen[$it['id']]=1;[$pid,$m]=$map[$it['id']];$p=(string)($it['status']['privacyStatus']??'');if($p!==($m['privacy']??'')){$m['privacy']=$p;update_post_meta($pid,self::META,$m);$n++;}}
   foreach($ch as $vid)if(!isset($seen[$vid])){[$pid,$m]=$map[$vid];if(($m['privacy']??'')!=='deleted'){$m['privacy']='deleted';update_post_meta($pid,self::META,$m);$n++;}}}
  return $n;}

 /* ---------- Hiện video trên trang tin ---------- */
 static function public_video($id){$m=get_post_meta($id,self::META,true);return (is_array($m)&&!empty($m['id'])&&in_array($m['privacy']??'',['public','unlisted'],true))?$m:null;}
 static function embed($c){
  if(!is_singular('nd_property')||!in_the_loop()||!is_main_query())return $c;$m=self::public_video(get_the_ID());if(!$m)return $c;
  return $c.'<div class="ndyt-video" style="margin:18px 0"><h3 style="margin:0 0 8px">🎬 Video giới thiệu</h3><div style="position:relative;'.(($m['fmt']??'')==='ngang'?'max-width:860px;aspect-ratio:16/9;':'max-width:420px;aspect-ratio:9/16;').'border-radius:14px;overflow:hidden;background:#000"><iframe src="https://www.youtube-nocookie.com/embed/'.esc_attr($m['id']).'?rel=0" title="'.esc_attr(get_the_title()).'" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen style="position:absolute;inset:0;width:100%;height:100%;border:0"></iframe></div></div>';}
 static function schema(){
  if(!is_singular('nd_property'))return;$id=get_queried_object_id();$m=self::public_video($id);if(!$m||($m['privacy']??'')!=='public')return;
  $d=['@context'=>'https://schema.org','@type'=>'VideoObject','name'=>html_entity_decode(get_the_title($id),ENT_QUOTES|ENT_HTML5,'UTF-8'),'description'=>wp_trim_words(wp_strip_all_tags((string)get_post_field('post_content',$id)),40),'thumbnailUrl'=>'https://i.ytimg.com/vi/'.$m['id'].'/hqdefault.jpg','uploadDate'=>wp_date('c',(int)$m['at']),'embedUrl'=>'https://www.youtube.com/embed/'.$m['id'],'contentUrl'=>'https://www.youtube.com/watch?v='.$m['id']];
  echo '<script type="application/ld+json">'.wp_json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).'</script>'."\n";}

 /* ---------- Cổng cho Xưởng video (trợ lý AI) ---------- */
 /* ---------- Giọng đọc (Google Cloud Text-to-Speech, khóa API riêng của chủ web) ---------- */
 const TTS_DAY=30000; // ký tự/ngày – một video ~700 ký tự, nằm trong mức miễn phí hằng tháng của Google
 static function voices(){return ['vi-VN-Chirp3-HD-Aoede'=>'Nữ – ấm, tự nhiên (khuyên dùng)','vi-VN-Chirp3-HD-Leda'=>'Nữ – trẻ, tươi','vi-VN-Chirp3-HD-Charon'=>'Nam – trầm, chắc','vi-VN-Chirp3-HD-Puck'=>'Nam – trẻ, năng động','vi-VN-Neural2-A'=>'Nữ – Neural2','vi-VN-Neural2-D'=>'Nam – Neural2'];}
 static function tts_used(){$u=self::o()['tts_use'];return (int)($u[wp_date('Ymd')]??0);}
 static function tts($text,$voice=''){
  $o=self::o();if($o['tts_key']==='')return new WP_Error('yt_tts','Chưa có khóa Google cho giọng đọc (Điều hành → YouTube → Giọng đọc).',['status'=>400]);
  $text=trim(preg_replace('/\s+/u',' ',wp_strip_all_tags((string)$text)));if($text==='')return new WP_Error('yt_tts','Thiếu nội dung đọc.',['status'=>400]);
  $text=mb_substr($text,0,1200);$n=mb_strlen($text);
  if(self::tts_used()+$n>self::TTS_DAY)return new WP_Error('yt_tts','Đã dùng hết hạn mức giọng đọc hôm nay.',['status'=>429]);
  $voice=isset(self::voices()[$voice])?$voice:$o['voice'];
  $cfg=['audioEncoding'=>'MP3','sampleRateHertz'=>24000];if(strpos($voice,'Chirp3')===false)$cfg['speakingRate']=1.05;
  $r=wp_remote_post('https://texttospeech.googleapis.com/v1/text:synthesize',['timeout'=>40,'headers'=>['Content-Type'=>'application/json','X-Goog-Api-Key'=>$o['tts_key']],'body'=>wp_json_encode(['input'=>['text'=>$text],'voice'=>['languageCode'=>'vi-VN','name'=>$voice],'audioConfig'=>$cfg])]);
  if(is_wp_error($r))return $r;$j=json_decode((string)wp_remote_retrieve_body($r),true);
  if(empty($j['audioContent'])){$m=(string)($j['error']['message']??('HTTP '.wp_remote_retrieve_response_code($r)));return new WP_Error('yt_tts','Google từ chối: '.mb_substr($m,0,200),['status'=>502]);}
  $o=self::o();$d=wp_date('Ymd');$o['tts_use']=[$d=>(int)($o['tts_use'][$d]??0)+$n];self::put($o);
  return ['audio'=>$j['audioContent'],'voice'=>$voice,'chars'=>$n];}
 static function act_voice(){self::guard('ndvn_yt_voice');$x=self::tts('Xin chào, đây là kênh Nhà Đất V N. Cho thuê căn hộ dịch vụ tại phường Bà Rịa, giá năm triệu một tháng. Quét mã để xem chi tiết.',sanitize_text_field(wp_unslash($_POST['voice']??'')));
  if(is_wp_error($x))self::back('err:'.$x->get_error_message());nocache_headers();header('Content-Type: audio/mpeg');echo base64_decode($x['audio']);exit;}

 static function routes(){
  if(!class_exists('NDVN_Agent_API'))return;$p=['permission_callback'=>['NDVN_Agent_API','auth']];$ns=NDVN_Agent_API::NS;
  register_rest_route($ns,'/yt-status',$p+['methods'=>'GET','callback'=>[__CLASS__,'status']]);
  register_rest_route($ns,'/yt-queue',$p+['methods'=>'GET','callback'=>function(WP_REST_Request $r){return ['connected'=>self::connected(),'left_today'=>max(0,(int)self::o()['per_day']-self::today()),'items'=>self::queue(max(1,min(6,(int)($r->get_param('n')?:3))))];}]);
  register_rest_route($ns,'/yt-start',$p+['methods'=>'POST','callback'=>function(WP_REST_Request $r){$x=self::start(absint($r->get_param('id')),absint($r->get_param('bytes')));NDVN_Agent_API::log('yt-start','#'.absint($r->get_param('id')).(is_wp_error($x)?' ✗ '.$x->get_error_message():''));return $x;}]);
  register_rest_route($ns,'/yt-data',$p+['methods'=>'GET','callback'=>function(WP_REST_Request $r){$id=absint($r->get_param('id'));if(get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish'||!self::consent($id))return new WP_Error('yt','Tin không dùng được cho video.',['status'=>404]);return self::data($id);}]);
  register_rest_route($ns,'/yt-tts',$p+['methods'=>'POST','callback'=>function(WP_REST_Request $r){$x=self::tts((string)$r->get_param('text'),(string)$r->get_param('voice'));if(is_wp_error($x))NDVN_Agent_API::log('yt-tts','✗ '.$x->get_error_message());return $x;}]);
  register_rest_route($ns,'/yt-done',$p+['methods'=>'POST','callback'=>function(WP_REST_Request $r){$f=$r->get_file_params();$th=!empty($f['thumb']['tmp_name'])?$f['thumb']['tmp_name']:null;$x=self::done(absint($r->get_param('id')),(string)$r->get_param('video_id'),$th,(string)$r->get_param('fmt'));NDVN_Agent_API::log('yt-done','#'.absint($r->get_param('id')).' '.(is_wp_error($x)?'✗ '.$x->get_error_message():$x['video_id']));return $x;}]);
 }
 static function status(){$o=self::o();$vids=[];global $wpdb;foreach($wpdb->get_results($wpdb->prepare("SELECT post_id,meta_value FROM {$wpdb->postmeta} WHERE meta_key=%s ORDER BY meta_id DESC LIMIT 10",self::META)) as $r){$m=maybe_unserialize($r->meta_value);$vids[]=['post'=>(int)$r->post_id,'video'=>$m['id']??'','privacy'=>$m['privacy']??'','at'=>wp_date('c',(int)($m['at']??0))];}
  return ['connected'=>self::connected(),'channel'=>$o['channel']['title']??'','privacy'=>$o['privacy'],'per_day'=>(int)$o['per_day'],'today'=>self::today(),'voice'=>$o['tts_key']!==''?$o['voice']:'','tts_today'=>self::tts_used(),'recent'=>$vids];}

 /* ---------- Tab Điều hành ---------- */
 static function tab(){
  if(!current_user_can('manage_options'))return;$o=self::o();$b=admin_url('admin-post.php');$f=(string)($_GET['ndyt']??'');
  $m=['saved'=>'Đã lưu.','noapp'=>'Dán Client ID và Client Secret trước (mục Cài đặt Google bên dưới).','state'=>'Phiên kết nối hết hạn, bấm Kết nối lại.','denied'=>'Bạn chưa đồng ý cấp quyền trên Google.','ok'=>'✓ Đã kết nối kênh YouTube.','forgot'=>'Đã ngắt kết nối YouTube.','nochannel'=>'Tài khoản Google đã chọn chưa có kênh YouTube. Bấm Kết nối lại và chọn đúng kênh NHADATVN.','norefresh'=>'Google không cấp quyền lâu dài. Bấm Kết nối lại (web sẽ hỏi lại quyền).','synced'=>'✓ Đã cập nhật trạng thái video.','consent'=>'✓ Đã ghi nhận chủ tin đồng ý – các tin này vào hàng chờ làm video.','noconsent'=>'Chưa chọn tin nào.'];
  $msg=strpos($f,'err:')===0?'Google báo lỗi: '.sanitize_text_field(substr($f,4)):($m[sanitize_key($f)]??'');
  $nf=function($n){return wp_nonce_field($n,'_ndyt',true,false);};$hid=function($k,$v){return '<input type="hidden" name="'.$k.'" value="'.esc_attr($v).'">';};
  echo '<div class="nd-ops-panel ndfb"><h3>▶️ Kênh YouTube</h3>'.($msg?'<p class="ndfb-flash">'.esc_html($msg).'</p>':'');
  echo '<p class="ndfb-sub">Mỗi ngày “Xưởng video” dựng video dọc (ảnh thật, bản đồ, tiện ích xung quanh, giá, nhạc nền) từ tin <b>đủ điều kiện</b> rồi đăng lên kênh của bạn qua API chính thức của Google. Chỉ dùng tin của quản trị web hoặc tin mà <b>chủ tin đã đồng ý dùng ảnh làm video</b> (ô tích trong trang sửa tin), có ≥3 ảnh. Video đăng ở chế độ bạn chọn bên dưới; khi video Công khai, trang tin tự hiện video.</p>';
  if(self::connected()){$c=$o['channel'];
   echo '<p class="ndyt-ch">'.(!empty($c['thumb'])?'<img src="'.esc_url($c['thumb']).'" alt="" width="40" height="40">':'').'<span><b>'.esc_html($c['title']).'</b><small>'.esc_html($c['handle']).' · '.self::today().'/'.(int)$o['per_day'].' video hôm nay</small></span></p>';
   echo '<form class="ndfb-form" method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_save').$hid('client_id',$o['client_id']).$nf('ndvn_yt_save')
    .'<label>Chế độ khi đăng<select name="privacy"><option value="private"'.selected($o['privacy'],'private',false).'>Riêng tư – tôi xem rồi tự bấm Công khai (khuyên dùng lúc đầu)</option><option value="unlisted"'.selected($o['privacy'],'unlisted',false).'>Không công khai – ai có link mới xem</option><option value="public"'.selected($o['privacy'],'public',false).'>Công khai ngay</option></select></label>'
    .'<label>Số video mỗi ngày<select name="per_day">';for($i=0;$i<=6;$i++)echo '<option value="'.$i.'"'.selected((int)$o['per_day'],$i,false).'>'.($i?$i:'0 – tạm dừng').'</option>';
   echo '</select></label><button class="ndvn-app-primary">Lưu</button></form>';
   echo '<div class="ndfb-row"><form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_sync').$nf('ndvn_yt_sync').'<button>Cập nhật trạng thái video</button></form><form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_forget').$nf('ndvn_yt_forget').'<button onclick="return confirm(\'Ngắt kết nối kênh YouTube?\')">Ngắt kết nối</button></form></div>';
   $q=self::queue(5);echo '<h4>Tin chờ làm video ('.count($q).($q?'':' – chưa có tin nào đủ điều kiện').')</h4>';if($q){echo '<ul class="ndfb-log">';foreach($q as $x)echo '<li><a href="'.esc_url($x['url']).'" target="_blank">'.esc_html(mb_substr($x['title'],0,80)).'</a> · '.count($x['images']).' ảnh</li>';echo '</ul>';}
   $cd=self::candidates(40);
   if($cd){echo '<details class="ndfb-help"><summary>🎬 Thêm tin vào hàng chờ video ('.count($cd).' tin đủ ảnh, chưa có đồng ý)</summary><p class="ndfb-sub">Chỉ tích những tin mà <b>chủ tin hoặc môi giới đã đồng ý</b> cho dùng ảnh làm video (đã hỏi qua điện thoại/Zalo), hoặc tin do chính bạn/nhân viên bạn chụp ảnh. Web ghi lại người đánh dấu và thời điểm.</p><form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_consent').$nf('ndvn_yt_consent').'<label class="ndfb-chk"><input type="checkbox" onclick="this.form.querySelectorAll(\'input[name=&quot;ids[]&quot;]\').forEach(function(c){c.checked=this.checked}.bind(this))"> <b>Chọn tất cả</b></label><ul class="ndfb-log">';
    foreach($cd as $id){$au=get_userdata((int)get_post_field('post_author',$id));echo '<li><label class="ndfb-chk"><input type="checkbox" name="ids[]" value="'.(int)$id.'"> <span><a href="'.esc_url(get_permalink($id)).'" target="_blank">'.esc_html(mb_substr(get_the_title($id),0,80)).'</a> <small style="color:#667">· '.count(self::images($id,'thumbnail',20)).' ảnh · '.esc_html($au?$au->display_name:'').'</small></span></label></li>';}
    echo '</ul><button class="ndvn-app-primary" style="margin-top:8px">Chủ tin đã đồng ý – đưa vào hàng chờ</button></form></details>';}
   $vs='';foreach(self::voices() as $k=>$v)$vs.='<option value="'.esc_attr($k).'"'.selected($o['voice'],$k,false).'>'.esc_html($v).'</option>';
   echo '<details class="ndfb-help"'.($o['tts_key']?'':' open').'><summary>🎙️ Giọng đọc cho video '.($o['tts_key']?'<b style="color:#0f766e">· đang bật</b>':'<b style="color:#b45309">· chưa bật</b>').'</summary>'
    .'<form class="ndfb-form" method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_save').$nf('ndvn_yt_save')
    .'<label>Khóa API Google (Text-to-Speech)<input name="tts_key" type="password" autocomplete="off" placeholder="'.($o['tts_key']?'•••••••• (đã lưu – để trống nếu không đổi)':'Dán khóa bắt đầu bằng AIza…').'"></label>'
    .'<label>Giọng đọc<select name="voice">'.$vs.'</select></label>'.($o['tts_key']?'<label class="ndfb-chk"><input type="checkbox" name="tts_forget" value="1"> Xóa khóa (tắt giọng đọc)</label>':'').'<button>Lưu</button></form>'
    .($o['tts_key']?'<form method="post" action="'.esc_url($b).'" target="_blank">'.$hid('action','ndvn_yt_voice').$nf('ndvn_yt_voice').'<select name="voice">'.$vs.'</select> <button>▶ Nghe thử</button></form><p class="ndfb-sub">Hôm nay đã dùng '.number_format_i18n(self::tts_used()).'/'.number_format_i18n(self::TTS_DAY).' ký tự.</p>':'')
    .'<ol class="ndfb-sub"><li>Google Cloud (cùng dự án NHADATVN Youtube) → Thư viện API → bật <b>Cloud Text-to-Speech API</b> (Google yêu cầu gắn tài khoản thanh toán; 3 video/ngày nằm trong mức miễn phí hằng tháng – nên đặt cảnh báo ngân sách).</li><li>APIs &amp; Services → Credentials → <b>Create credentials → API key</b>.</li><li>Bấm vào khóa → API restrictions → <b>Restrict key</b> → chỉ chọn Cloud Text-to-Speech API → Save.</li><li>Dán khóa vào ô trên → Lưu → Nghe thử.</li></ol></details>';
  }elseif($o['client_id']&&$o['secret'])echo '<form method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_connect').$nf('ndvn_yt_connect').'<button class="ndvn-app-primary ndyt-connect">Kết nối YouTube</button></form><p class="ndfb-sub">Google sẽ hỏi chọn tài khoản/kênh: chọn kênh <b>NHADATVN</b> (không chọn kênh cá nhân), rồi bấm Cho phép.</p>';
  echo '<details class="ndfb-help"'.($o['client_id']&&$o['secret']?'':' open').'><summary>Cài đặt Google (Client ID / Secret)</summary><form class="ndfb-form" method="post" action="'.esc_url($b).'">'.$hid('action','ndvn_yt_save').$nf('ndvn_yt_save').'<label>Client ID<input name="client_id" value="'.esc_attr($o['client_id']).'" placeholder="…apps.googleusercontent.com"></label><label>Client Secret<input name="secret" type="password" autocomplete="off" placeholder="'.($o['secret']?'•••••••• (đã lưu – để trống nếu không đổi)':'Dán Client Secret').'"></label><button>Lưu</button></form>'
   .'<small>Địa chỉ chuyển hướng – chép dán vào Google Cloud (OAuth client → Authorized redirect URIs):</small><input readonly value="'.esc_attr(self::cb()).'" onclick="this.select()">'
   .'<ol class="ndfb-sub"><li>console.cloud.google.com → tạo dự án → bật <b>YouTube Data API v3</b>.</li><li>Màn hình xin quyền OAuth: Bên ngoài (External) → điền tên, email → <b>Xuất bản (Publish app)</b>.</li><li>Thông tin xác thực → Tạo → OAuth client ID → loại <b>Web application</b> → dán địa chỉ chuyển hướng ở trên.</li><li>Chép Client ID và Client Secret dán vào đây → Lưu → Kết nối YouTube.</li></ol></details>';
  if($o['log']){echo '<h4>Video đã đăng gần đây</h4><ul class="ndfb-log">';foreach(array_reverse(array_slice($o['log'],-10)) as $l){$mm=get_post_meta((int)$l['id'],self::META,true);echo '<li>'.($l['ok']?'✓':'✗').' '.esc_html(wp_date('d/m H:i',(int)$l['at'])).' · <a href="'.esc_url(get_permalink((int)$l['id'])).'" target="_blank">'.esc_html(mb_substr(get_the_title((int)$l['id']),0,60)).'</a>'.(!empty($mm['id'])?' · <a href="https://youtu.be/'.esc_attr($mm['id']).'" target="_blank">xem video</a> ('.esc_html(['public'=>'công khai','private'=>'riêng tư','unlisted'=>'không công khai','deleted'=>'đã xóa'][$mm['privacy']??'']??'').')':'').'</li>';}echo '</ul>';}
  echo '</div><style>.ndfb-sub{color:#5b6b6b;font-size:14px}.ndfb-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px}.ndfb-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:6px}.ndfb-form{display:grid;gap:8px;margin:10px 0}.ndfb-form label{display:flex;flex-direction:column;font-size:13.5px}.ndfb-chk{display:flex!important;flex-direction:row!important;gap:8px;align-items:center}.ndfb-checks{display:grid;gap:6px;margin:8px 0}.ndfb-connect{background:#1877f2!important;color:#fff!important;margin-top:8px}.ndfb-help{margin-top:12px}.ndfb-help input[readonly]{width:100%;font-size:12.5px;margin-top:4px}.ndfb-pages,.ndfb-log{list-style:none;padding:0;margin:0}.ndfb-pages li{border:1px solid #e3ece9;border-radius:12px;padding:10px 12px;margin-bottom:8px}.ndfb-ph{display:flex;flex-direction:column}.ndfb-ph small{color:#667}.ndfb-pages summary{cursor:pointer;color:#0f766e;font-weight:600;margin-top:4px}.ndfb-log li{border-top:1px solid #e6eeec;padding:6px 0;font-size:14px}.ndyt-ch{display:flex;gap:10px;align-items:center}.ndyt-ch img{border-radius:50%}.ndyt-ch small{display:block;color:#5b6b6b}.ndyt-connect{background:#ff0000!important;color:#fff!important}</style>';
 }
}
NDVN_YouTube::boot();
