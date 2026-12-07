<?php
/**
 * 3.16.0 Buyer tools: loan calculator, masked phone + reveal counter, other listings
 * by the same poster, saved searches with new-listing alerts, and on-site chat.
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Buyer_Tools {
 const SS_META='_ndvn_saved_searches';
 const SS_MAX=10;
 const THREAD='ndvn_msg_thread';
 const MSG_MAX=1000;

 static function boot(){
  add_action('ndvn_property_tools',[__CLASS__,'property_tools'],10,1);
  add_action('ndvn_property_loan',[__CLASS__,'loan'],10,1);
  add_action('ndvn_property_more',[__CLASS__,'other_listings'],10,1);
  // 3.35.5 "Xem tất cả tin" của người đăng: danh sách tin nhà đất lọc theo người đăng (/nha-dat/?nd_poster=ID), không lộ tên đăng nhập
  add_action('pre_get_posts',function($q){if(is_admin()||!$q->is_main_query()||!$q->is_post_type_archive('nd_property'))return;$u=self::poster();if($u)$q->set('author',$u);});
  add_filter('wp_robots',function($r){if(self::poster()&&is_post_type_archive('nd_property')){$r['noindex']=true;$r['follow']=true;unset($r['index'],$r['max-image-preview']);}return $r;},20);
  add_action('template_redirect',function(){if(!is_author()||is_admin())return;$u=(int)get_queried_object_id();if($u&&count_user_posts($u,'nd_property',true)){wp_safe_redirect(self::poster_url($u),302);exit;}});
  add_filter('get_the_archive_title',function($t){$u=self::poster();return $u&&is_post_type_archive('nd_property')?'Tin đăng của '.self::poster_name($u):$t;});
  add_action('ndvn_contact_reveal',[__CLASS__,'contact_reveal'],10,2);
  add_action('ndvn_property_share',[__CLASS__,'share_button'],10,1);
  add_action('wp_ajax_ndvn_reveal',[__CLASS__,'ajax_reveal']);
  add_action('wp_ajax_nopriv_ndvn_reveal',[__CLASS__,'ajax_reveal']);
  add_action('wp_head',[__CLASS__,'css'],99);
  add_action('wp_footer',[__CLASS__,'js'],99);
  // Saved searches
  add_action('admin_post_ndvn_save_search',[__CLASS__,'save_search']);
  add_action('admin_post_ndvn_delete_search',[__CLASS__,'delete_search']);
  add_shortcode('ndvn_saved_searches',[__CLASS__,'saved_page']);
  add_action('transition_post_status',[__CLASS__,'on_publish'],30,3);
  add_action('ndvn_ss_match',[__CLASS__,'match_listing'],10,1);
  // Chat
  add_action('init',[__CLASS__,'register']);
  add_shortcode('ndvn_inbox',[__CLASS__,'inbox']);
  add_action('admin_post_ndvn_send_msg',[__CLASS__,'send_msg']);
 }

 /* ---------- helpers ---------- */
 static function money($v){return function_exists('nd_money_format')?nd_money_format($v):number_format_i18n($v).' đ';}
 static function page_url($slug){return home_url('/'.$slug.'/');}
 static function login_url($back){return add_query_arg('redirect_to',rawurlencode($back),home_url('/dang-nhap/'));}
 static function fold($s){return function_exists('nd24_fold')?nd24_fold($s):strtolower(remove_accents(str_replace(['đ','Đ'],'d',(string)$s)));}
 static function is_sale($id){$t=wp_get_post_terms($id,'nd_transaction',['fields'=>'slugs']);return !is_wp_error($t)&&in_array('ban',(array)$t,true);}

 /* ---------- 1. loan calculator + other listings ---------- */
 static function property_tools($id){
  $id=(int)$id;$price=(float)get_post_meta($id,'_nd_price',true);
  // Kept for older theme templates.
  self::loan($id);self::other_listings($id);
 }
 static function loan($id){
  $id=(int)$id;$price=(float)get_post_meta($id,'_nd_price',true);
  if(!self::is_sale($id)||$price<1e8)return;
  // Collapsed by default; the summary already shows the monthly estimate (30% down, 20 years, 9%).
  $loan=$price*0.7;$m=$loan/240+$loan*0.09/12;
  echo '<details class="ndbt-loan" data-ndbt-loan data-price="'.esc_attr((string)$price).'"><summary><span class="ndbt-l-ic" aria-hidden="true">🏦</span><span class="ndbt-l-t"><b>Ước tính trả góp</b><small>Khoảng <strong data-o="month2">'.esc_html(self::short($m)).'</strong>/tháng · vay 70%, 20 năm</small></span><span class="ndbt-l-ar" aria-hidden="true">⌄</span></summary><div class="ndbt-loan-body">'
   .'<div class="ndbt-loan-grid"><label>Trả trước <b data-o="pct">30%</b><input type="range" min="10" max="90" step="5" value="30" data-i="pct"></label>'
   .'<label>Thời hạn vay <b data-o="yrs">20 năm</b><input type="range" min="5" max="35" step="1" value="20" data-i="yrs"></label>'
   .'<label>Lãi suất / năm <b data-o="rate">9%</b><input type="range" min="5" max="15" step="0.5" value="9" data-i="rate"></label></div>'
   .'<div class="ndbt-loan-out"><div><small>Số tiền vay</small><strong data-o="loan">–</strong></div><div><small>Trả trước</small><strong data-o="down">–</strong></div><div class="is-main"><small>Trả góp mỗi tháng (tháng đầu)</small><strong data-o="month">–</strong></div></div>'
   .'<p class="ndbt-note">Tính theo dư nợ giảm dần, lãi suất cố định. Chỉ để tham khảo; lãi suất và hạn mức thực tế do ngân hàng quyết định.</p></div></details>';
 }
 static function poster(){$u=isset($_GET['nd_poster'])&&is_scalar($_GET['nd_poster'])?absint($_GET['nd_poster']):0;return ($u&&get_userdata($u))?$u:0;}
 static function poster_url($u){return add_query_arg('nd_poster',(int)$u,get_post_type_archive_link('nd_property'));}
 static function poster_name($u){$x=get_userdata($u);return $x?($x->display_name?:'người đăng'):'người đăng';}
 static function short($v){if($v>=1e9)return str_replace('.',',',(string)round($v/1e9,2)).' tỷ';return number_format_i18n(round($v/1e6)).' triệu';}
 static function other_listings($id){
  $author=(int)get_post_field('post_author',$id);if(!$author||!function_exists('nd_card'))return;
  $q=new WP_Query(['post_type'=>'nd_property','post_status'=>'publish','author'=>$author,'post__not_in'=>[$id],'posts_per_page'=>4,'ignore_sticky_posts'=>true]);
  if(!$q->have_posts())return;
  $total=(int)count_user_posts($author,'nd_property',true);
  $u=get_userdata($author);$name=self::poster_name($author);
  echo '<section class="nd-property-related ndbt-more"><div class="nd-section-head"><h2>Tin khác của '.esc_html($name).'</h2>';
  if($total>5)echo '<a href="'.esc_url(self::poster_url($author)).'">Xem tất cả '.(int)$total.' tin →</a>';
  echo '</div><div class="nd-grid nd-recommendation-grid">';
  while($q->have_posts()){$q->the_post();nd_card();}wp_reset_postdata();
  echo '</div></section>';
 }

 /* ---------- 2. masked phone + chat button ---------- */
 static function mask($digits){$d=preg_replace('/\D/','',$digits);if(strlen($d)<8)return $d;return substr($d,0,4).' '.substr($d,4,strlen($d)-7).' ***';}
 static function contact_reveal($id,$phone){
  $id=(int)$id;$phone=(string)$phone;
  if($phone!==''){
   $n=(int)get_post_meta($id,'_ndvn_phone_reveals',true);
   echo '<div class="ndbt-phone" data-ndbt-phone data-id="'.$id.'" data-n="'.esc_attr(wp_create_nonce('ndvn_reveal_'.$id)).'"><span class="ndbt-ph-ic" aria-hidden="true">📞</span><span class="ndbt-ph-num" data-num="'.esc_attr($phone).'">'.esc_html(self::mask($phone)).'</span><button type="button" class="ndbt-ph-btn">Hiện số</button></div>';
   if($n>=3)echo '<p class="ndbt-ph-stat">'.(int)$n.' người đã xem số điện thoại tin này</p>';
  }
  $author=(int)get_post_field('post_author',$id);
  if($author&&get_current_user_id()!==$author){
   $url=add_query_arg('listing',$id,self::page_url('tin-nhan'));
   if(!is_user_logged_in())$url=self::login_url($url);
   echo '<a class="ndbt-chat-btn" href="'.esc_url($url).'">💬 Nhắn tin cho người đăng</a>';
  }
 }
 static function ajax_reveal(){
  $id=absint($_POST['id']??0);
  if(!$id||get_post_type($id)!=='nd_property'||!wp_verify_nonce((string)($_POST['n']??''),'ndvn_reveal_'.$id))wp_send_json_error();
  $ip=isset($_SERVER['REMOTE_ADDR'])?(string)$_SERVER['REMOTE_ADDR']:'';$k='ndvn_rv_'.md5($id.'|'.$ip);
  if(!get_transient($k)){set_transient($k,1,DAY_IN_SECONDS);update_post_meta($id,'_ndvn_phone_reveals',(int)get_post_meta($id,'_ndvn_phone_reveals',true)+1);}
  wp_send_json_success(['n'=>(int)get_post_meta($id,'_ndvn_phone_reveals',true)]);
 }

 /* ---------- share ---------- */
 static function share_button($id){
  $id=(int)$id;$url=get_permalink($id);$t=wp_strip_all_tags(get_the_title($id));
  $price=function_exists('nd_price')?wp_strip_all_tags(nd_price($id)):'';$loc=function_exists('nd_location_label')?wp_strip_all_tags(nd_location_label($id,'')):'';
  $text=trim($t.($price?' – '.$price:'').($loc?' – '.$loc:''));
  $u=rawurlencode($url);$x=rawurlencode($text);$ux=rawurlencode($text."\n".$url);
  $links=[
   ['zalo','Zalo','#','💬'],
   ['fb','Facebook','https://www.facebook.com/sharer/sharer.php?u='.$u,'📘'],
   ['msg','Messenger','fb-messenger://share/?link='.$u,'🗨️'],
   ['tg','Telegram','https://t.me/share/url?url='.$u.'&text='.$x,'✈️'],
   ['x','X (Twitter)','https://twitter.com/intent/tweet?url='.$u.'&text='.$x,'𝕏'],
   ['mail','Email','mailto:?subject='.$x.'&body='.$ux,'✉️'],
   ['sms','Tin nhắn SMS','sms:?&body='.$ux,'📱'],
   ['copy','Sao chép link','#','🔗'],
   ['more','Ứng dụng khác','#','⋯'],
  ];
  $o='<button type="button" class="ndsh-btn" data-ndsh-open aria-haspopup="dialog"><span aria-hidden="true">↗</span> Chia sẻ</button>';
  $o.='<div class="ndsh" data-ndsh hidden role="dialog" aria-modal="true" aria-label="Chia sẻ tin" data-url="'.esc_attr($url).'" data-text="'.esc_attr($text).'"><div class="ndsh-bg" data-ndsh-close></div><div class="ndsh-sheet"><div class="ndsh-h"><b>Chia sẻ tin này</b><button type="button" data-ndsh-close aria-label="Đóng">×</button></div><div class="ndsh-grid">';
  foreach($links as $l){$ext=strpos($l[2],'http')===0;$o.='<a class="ndsh-i ndsh-'.$l[0].'" data-k="'.$l[0].'" href="'.esc_url($l[2],['http','https','mailto','sms','fb-messenger']).'"'.($ext?' target="_blank" rel="noopener"':'').'><span class="ndsh-ic" aria-hidden="true">'.$l[3].'</span><span>'.esc_html($l[1]).'</span></a>';}
  $o.='</div><p class="ndsh-msg" data-ndsh-msg hidden></p></div></div>';
  echo $o;
 }
 /* ---------- 3. saved searches ---------- */
 static function search_params(){
  $keys=['s','nd_transaction','nd_type','nd_location','nd_ward','nd_price_min','nd_price_max','nd_area_min','nd_bedrooms_min','nd_bathrooms_min'];$out=[];
  foreach($keys as $k)if(isset($_GET[$k])&&is_scalar($_GET[$k])&&trim((string)$_GET[$k])!=='')$out[$k]=mb_substr(sanitize_text_field(wp_unslash($_GET[$k])),0,200);
  return $out;
 }
 static function label($p){
  $parts=[];
  if(!empty($p['s'])){$i=function_exists('nd24_intent')?nd24_intent($p['s']):null;$parts[]=$i&&!empty($i['understood'])?implode(' · ',$i['understood']):'“'.$p['s'].'”';}
  foreach(['nd_transaction','nd_type'] as $tx)if(!empty($p[$tx])){$t=get_term_by('slug',$p[$tx],$tx);if($t)$parts[]=$t->name;}
  foreach(['nd_ward','nd_location'] as $tx)if(!empty($p[$tx])){$t=get_term_by('slug',$p[$tx],'nd_location');if($t){$parts[]=$t->name;break;}}
  if(!empty($p['nd_price_min'])){$v=function_exists('nd24_price_vnd')?nd24_price_vnd($p['nd_price_min']):null;if($v)$parts[]='Từ '.self::money($v);}
  if(!empty($p['nd_price_max'])){$v=function_exists('nd24_price_vnd')?nd24_price_vnd($p['nd_price_max']):null;if($v)$parts[]='Đến '.self::money($v);}
  if(!empty($p['nd_area_min']))$parts[]='Từ '.(float)$p['nd_area_min'].' m²';
  if(!empty($p['nd_bedrooms_min']))$parts[]=(int)$p['nd_bedrooms_min'].'+ PN';
  return $parts?implode(' · ',$parts):'Tất cả tin mới';
 }
 /** Button shown on search/archive pages. */
 static function save_button(){
  $p=self::search_params();if(!$p)return '';
  $back=add_query_arg($p+['post_type'=>'nd_property'],home_url('/'));
  if(!is_user_logged_in())return '<a class="ndbt-ss-btn" href="'.esc_url(self::login_url($back)).'">🔔 Báo cho tôi khi có tin mới khớp</a>';
  foreach(self::searches(get_current_user_id()) as $s)if($s['p']==$p)return '<a class="ndbt-ss-btn is-on" href="'.esc_url(self::page_url('tim-kiem-da-luu')).'">✓ Đã bật thông báo cho tìm kiếm này</a>';
  $o='<form class="ndbt-ss-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_save_search">'.wp_nonce_field('ndvn_save_search','_ndss',true,false);
  foreach($p as $k=>$v)$o.='<input type="hidden" name="p['.esc_attr($k).']" value="'.esc_attr($v).'">';
  return $o.'<button type="submit" class="ndbt-ss-btn">🔔 Báo cho tôi khi có tin mới khớp</button></form>';
 }
 static function searches($uid){$a=get_user_meta($uid,self::SS_META,true);return is_array($a)?$a:[];}
 static function save_search(){
  if(!is_user_logged_in()||!check_admin_referer('ndvn_save_search','_ndss'))wp_die('Phiên đã hết hạn.',403);
  $uid=get_current_user_id();$raw=isset($_POST['p'])&&is_array($_POST['p'])?wp_unslash($_POST['p']):[];
  $allowed=['s','nd_transaction','nd_type','nd_location','nd_ward','nd_price_min','nd_price_max','nd_area_min','nd_bedrooms_min','nd_bathrooms_min'];$p=[];
  foreach($allowed as $k)if(isset($raw[$k])&&is_scalar($raw[$k])&&trim((string)$raw[$k])!=='')$p[$k]=mb_substr(sanitize_text_field($raw[$k]),0,200);
  $list=self::searches($uid);$dupe=false;foreach($list as $s)if($s['p']==$p)$dupe=true;
  if($p&&!$dupe){if(count($list)>=self::SS_MAX)array_shift($list);$list[]=['id'=>wp_generate_uuid4(),'p'=>$p,'label'=>self::label($p),'at'=>time(),'hits'=>0];update_user_meta($uid,self::SS_META,$list);}
  wp_safe_redirect(add_query_arg('ndss','saved',self::page_url('tim-kiem-da-luu')));exit;
 }
 static function delete_search(){
  if(!is_user_logged_in()||!check_admin_referer('ndvn_delete_search','_ndss'))wp_die('Phiên đã hết hạn.',403);
  $uid=get_current_user_id();$sid=sanitize_text_field(wp_unslash($_POST['sid']??''));
  update_user_meta($uid,self::SS_META,array_values(array_filter(self::searches($uid),function($s)use($sid){return $s['id']!==$sid;})));
  wp_safe_redirect(add_query_arg('ndss','deleted',self::page_url('tim-kiem-da-luu')));exit;
 }
 static function saved_page(){
  if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(self::login_url(self::page_url('tim-kiem-da-luu'))).'">đăng nhập</a> để xem tìm kiếm đã lưu.</p>';
  $uid=get_current_user_id();$list=self::searches($uid);$o='<div class="ndbt-ss-page">';
  $flash=sanitize_key($_GET['ndss']??'');
  if($flash==='saved')$o.='<div class="nd-alert" role="status">Đã bật thông báo. Khi có tin mới khớp, bạn sẽ nhận thông báo trên web và điện thoại (nếu đã bật thông báo đẩy).</div>';
  if($flash==='deleted')$o.='<div class="nd-alert" role="status">Đã tắt thông báo cho tìm kiếm này.</div>';
  if(!$list)return $o.'<p>Bạn chưa lưu tìm kiếm nào. Hãy <a href="'.esc_url(get_post_type_archive_link('nd_property')?:home_url('/')).'">tìm nhà</a> rồi bấm <b>🔔 Báo cho tôi khi có tin mới khớp</b>.</p></div>';
  $o.='<ul class="ndbt-ss-list">';
  foreach(array_reverse($list) as $s){
   $url=add_query_arg($s['p']+['post_type'=>'nd_property'],home_url('/'));
   $o.='<li><a class="ndbt-ss-l" href="'.esc_url($url).'"><b>'.esc_html($s['label']).'</b><small>Lưu ngày '.esc_html(wp_date('d/m/Y',(int)$s['at'])).' · đã báo '.(int)($s['hits']??0).' tin mới</small></a>'
   .'<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_delete_search"><input type="hidden" name="sid" value="'.esc_attr($s['id']).'">'.wp_nonce_field('ndvn_delete_search','_ndss',true,false).'<button type="submit" class="ndbt-ss-del">Tắt</button></form></li>';
  }
  return $o.'</ul><p class="ndbt-note">Tối đa '.self::SS_MAX.' tìm kiếm. Mỗi tin mới chỉ báo một lần.</p></div>';
 }
 static function on_publish($new,$old,$post){
  if($post->post_type!=='nd_property'||$new!=='publish'||$old==='publish')return;
  if(get_post_meta($post->ID,'_ndvn_ss_done',true))return;
  wp_schedule_single_event(time()+60,'ndvn_ss_match',[(int)$post->ID]);
 }
 /** Does listing $id satisfy saved params $p? Mirrors the public search rules. */
 static function matches($id,$p){
  $i=(!empty($p['s'])&&function_exists('nd24_intent'))?nd24_intent($p['s']):['keyword'=>'','min'=>null,'max'=>null,'beds'=>null,'baths'=>null,'area_min'=>null,'area_max'=>null,'transaction'=>'','types'=>[],'type'=>'','location'=>'','soft_type'=>'','rest'=>''];
  $slugs=function($tax)use($id){$t=wp_get_post_terms($id,$tax,['fields'=>'slugs']);return is_wp_error($t)?[]:(array)$t;};
  $tx=!empty($p['nd_transaction'])?[$p['nd_transaction']]:($i['transaction']?[$i['transaction']]:[]);
  if($tx&&!array_intersect($tx,$slugs('nd_transaction')))return false;
  $ty=!empty($p['nd_type'])?[$p['nd_type']]:(!empty($i['types'])?$i['types']:[]);
  if($ty&&!array_intersect($ty,$slugs('nd_type')))return false;
  $loc=!empty($p['nd_ward'])?$p['nd_ward']:(!empty($p['nd_location'])?$p['nd_location']:'');
  if($loc){$t=get_term_by('slug',$loc,'nd_location');if(!$t)return false;$ids=wp_get_post_terms($id,'nd_location',['fields'=>'ids']);$ok=false;
   foreach((array)$ids as $x){if((int)$x===(int)$t->term_id||term_is_ancestor_of($t->term_id,(int)$x,'nd_location'))$ok=true;}if(!$ok)return false;}
  $price=(float)get_post_meta($id,'_nd_price',true);
  $min=!empty($p['nd_price_min'])&&function_exists('nd24_price_vnd')?nd24_price_vnd($p['nd_price_min']):$i['min'];
  $max=!empty($p['nd_price_max'])&&function_exists('nd24_price_vnd')?nd24_price_vnd($p['nd_price_max']):$i['max'];
  if($min!==null&&$price<$min)return false;
  if($max!==null&&($price<=0||$price>$max))return false;
  $area=(float)get_post_meta($id,'_nd_area',true);
  $amin=!empty($p['nd_area_min'])?(float)$p['nd_area_min']:($i['area_min']??null);if($amin!==null&&$area<$amin)return false;
  $amax=$i['area_max']??null;if($amax!==null&&($area<=0||$area>$amax))return false;
  $beds=!empty($p['nd_bedrooms_min'])?(int)$p['nd_bedrooms_min']:$i['beds'];if($beds&&(int)get_post_meta($id,'_nd_bedrooms',true)<$beds)return false;
  $baths=!empty($p['nd_bathrooms_min'])?(int)$p['nd_bathrooms_min']:$i['baths'];if($baths&&(int)get_post_meta($id,'_nd_bathrooms',true)<$baths)return false;
  // Keywords (incl. quoted place / soft-type phrases with "a|b" alternatives) must appear in the listing text.
  $kw=trim((string)($i['keyword']??''));
  if($kw!==''){
   $names=[];foreach(['nd_type','nd_location','nd_transaction'] as $tax){$t=wp_get_post_terms($id,$tax,['fields'=>'names']);if(!is_wp_error($t))$names=array_merge($names,(array)$t);}
   $hay=self::fold(get_the_title($id).' '.get_post_field('post_excerpt',$id).' '.wp_strip_all_tags((string)get_post_field('post_content',$id)).' '.get_post_meta($id,'_nd_address',true).' '.implode(' ',$names));
   $tokens=[];if(preg_match_all('/"([^"]+)"/',$kw,$m)){$tokens=$m[1];$kw=preg_replace('/"[^"]+"/',' ',$kw);}
   $tokens=array_merge($tokens,array_filter(preg_split('/\s+/',$kw),function($w){return strlen($w)>=2;}));
   foreach($tokens as $tok){$hit=false;foreach(explode('|',$tok) as $alt){$alt=trim(self::fold($alt));if($alt!==''&&strpos($hay,$alt)!==false){$hit=true;break;}}if(!$hit)return false;}
  }
  return true;
 }
 static function match_listing($id){
  $id=(int)$id;if(get_post_status($id)!=='publish'||get_post_meta($id,'_ndvn_ss_done',true))return;
  update_post_meta($id,'_ndvn_ss_done',time());
  $author=(int)get_post_field('post_author',$id);
  $users=get_users(['meta_key'=>self::SS_META,'meta_compare'=>'EXISTS','fields'=>'ID','number'=>2000]);
  foreach($users as $uid){$uid=(int)$uid;if($uid===$author)continue;$list=self::searches($uid);$changed=false;
   foreach($list as &$s){if(!self::matches($id,(array)$s['p']))continue;$s['hits']=(int)($s['hits']??0)+1;$changed=true;
    if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add($uid,'listing','🔔 Tin mới khớp: '.$s['label'],get_the_title($id).' – '.(function_exists('nd_price')?wp_strip_all_tags(nd_price($id)):''),get_permalink($id));
    break; // one alert per listing per user
   }unset($s);
   if($changed)update_user_meta($uid,self::SS_META,$list);
  }
 }

 /* ---------- 4. chat ---------- */
 static function register(){register_post_type(self::THREAD,['public'=>false,'show_ui'=>false,'rewrite'=>false,'query_var'=>false,'supports'=>['title'],'label'=>'Tin nhắn']);}
 static function thread_for($listing,$buyer){
  $q=get_posts(['post_type'=>self::THREAD,'post_status'=>'private','numberposts'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_listing','value'=>(int)$listing],['key'=>'_buyer','value'=>(int)$buyer]]]);
  return $q?(int)$q[0]:0;
 }
 static function msgs($t){$m=get_post_meta($t,'_msgs',true);return is_array($m)?$m:[];}
 static function party($t,$uid){return in_array((int)$uid,[(int)get_post_meta($t,'_buyer',true),(int)get_post_meta($t,'_seller',true)],true);}
 static function unread_for($t,$uid){$seen=(int)get_post_meta($t,'_seen_'.$uid,true);$n=0;foreach(self::msgs($t) as $m)if((int)$m['u']!==(int)$uid&&(int)$m['at']>$seen)$n++;return $n;}
 static function inbox(){
  $base=self::page_url('tin-nhan');
  if(!is_user_logged_in())return '<p>Vui lòng <a href="'.esc_url(self::login_url($base)).'">đăng nhập</a> để xem tin nhắn.</p>';
  $uid=get_current_user_id();$o='<div class="ndbt-inbox">';
  $listing=absint($_GET['listing']??0);$t=absint($_GET['t']??0);
  if($listing&&!$t){$t=self::thread_for($listing,$uid);}
  if($t&&(get_post_type($t)!==self::THREAD||!self::party($t,$uid)))return '<p>Không tìm thấy cuộc trò chuyện.</p>';
  if($t||$listing){
   if($t){$listing=(int)get_post_meta($t,'_listing',true);update_post_meta($t,'_seen_'.$uid,time());}
   if(get_post_type($listing)!=='nd_property')return '<p>Tin không còn tồn tại.</p>';
   $seller=(int)get_post_field('post_author',$listing);
   if(!$t&&$seller===$uid)return '<p>Đây là tin của bạn.</p>';
   $other=$t?((int)get_post_meta($t,'_buyer',true)===$uid?(int)get_post_meta($t,'_seller',true):(int)get_post_meta($t,'_buyer',true)):$seller;
   $ou=get_userdata($other);
   $o.='<p><a href="'.esc_url($base).'">← Tất cả tin nhắn</a></p><div class="ndbt-th-head"><b>'.esc_html($ou?$ou->display_name:'Người dùng').'</b><a href="'.esc_url(get_permalink($listing)).'">'.esc_html(get_the_title($listing)).'</a></div><div class="ndbt-msgs">';
   $msgs=$t?self::msgs($t):[];
   if(!$msgs)$o.='<p class="ndbt-note">Hãy bắt đầu cuộc trò chuyện. Không gửi tiền đặt cọc khi chưa xem nhà và kiểm tra giấy tờ.</p>';
   foreach($msgs as $m)$o.='<div class="ndbt-msg'.((int)$m['u']===$uid?' is-me':'').'"><p>'.nl2br(esc_html($m['x'])).'</p><small>'.esc_html(wp_date('H:i d/m',(int)$m['at'])).'</small></div>';
   $ph=$msgs?'Nhập tin nhắn…':'Chào anh/chị, tin này còn không ạ?';
   $o.='</div><form class="ndbt-send" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_send_msg"><input type="hidden" name="listing" value="'.(int)$listing.'"><input type="hidden" name="t" value="'.(int)$t.'">'.wp_nonce_field('ndvn_send_msg','_ndm',true,false)
   .'<textarea name="x" maxlength="'.self::MSG_MAX.'" rows="2" required placeholder="'.esc_attr($ph).'"></textarea><button type="submit">Gửi</button></form>';
   if(isset($_GET['ndm'])&&$_GET['ndm']==='slow')$o.='<p class="nd-alert">Bạn gửi quá nhanh, vui lòng thử lại sau ít phút.</p>';
   return $o.'</div>';
  }
  $ids=get_posts(['post_type'=>self::THREAD,'post_status'=>'private','numberposts'=>50,'fields'=>'ids','orderby'=>'modified','order'=>'DESC','meta_query'=>['relation'=>'OR',['key'=>'_buyer','value'=>$uid],['key'=>'_seller','value'=>$uid]]]);
  if(!$ids)return $o.'<p>Chưa có tin nhắn nào. Bấm <b>💬 Nhắn tin cho người đăng</b> trên trang tin nhà đất để bắt đầu.</p></div>';
  $o.='<ul class="ndbt-threads">';
  foreach($ids as $id){$msgs=self::msgs($id);$last=end($msgs);$l=(int)get_post_meta($id,'_listing',true);$b=(int)get_post_meta($id,'_buyer',true);$other=$b===$uid?(int)get_post_meta($id,'_seller',true):$b;$ou=get_userdata($other);$un=self::unread_for($id,$uid);
   $o.='<li'.($un?' class="is-new"':'').'><a href="'.esc_url(add_query_arg('t',$id,$base)).'"><b>'.esc_html($ou?$ou->display_name:'Người dùng').($un?' <span class="ndbt-badge">'.$un.'</span>':'').'</b><small>'.esc_html(get_the_title($l)).'</small><span>'.esc_html($last?wp_trim_words($last['x'],14):'').'</span></a></li>';}
  return $o.'</ul></div>';
 }
 static function send_msg(){
  if(!is_user_logged_in()||!check_admin_referer('ndvn_send_msg','_ndm'))wp_die('Phiên đã hết hạn.',403);
  $uid=get_current_user_id();$listing=absint($_POST['listing']??0);$t=absint($_POST['t']??0);
  $x=trim(mb_substr(sanitize_textarea_field(wp_unslash($_POST['x']??'')),0,self::MSG_MAX));
  $base=self::page_url('tin-nhan');
  if($x===''||get_post_type($listing)!=='nd_property'||get_post_status($listing)!=='publish'&&!$t){wp_safe_redirect($base);exit;}
  // Rate limit: 20 messages per 10 minutes.
  $rk='ndvn_msg_rl_'.$uid;$rl=(int)get_transient($rk);if($rl>=20){wp_safe_redirect(add_query_arg(['t'=>$t,'listing'=>$listing,'ndm'=>'slow'],$base));exit;}set_transient($rk,$rl+1,10*MINUTE_IN_SECONDS);
  if($t){if(get_post_type($t)!==self::THREAD||!self::party($t,$uid))wp_die('Không có quyền.',403);}
  else{
   $seller=(int)get_post_field('post_author',$listing);if($seller===$uid||!$seller){wp_safe_redirect(get_permalink($listing));exit;}
   $t=self::thread_for($listing,$uid);
   if(!$t){$t=(int)wp_insert_post(['post_type'=>self::THREAD,'post_status'=>'private','post_title'=>'Tin #'.$listing.' – '.$uid,'post_author'=>$uid],false);
    if(!$t)wp_die('Không gửi được tin nhắn.',500);update_post_meta($t,'_listing',$listing);update_post_meta($t,'_buyer',$uid);update_post_meta($t,'_seller',$seller);}
  }
  $msgs=self::msgs($t);$msgs[]=['u'=>$uid,'x'=>$x,'at'=>time()];update_post_meta($t,'_msgs',array_slice($msgs,-500));update_post_meta($t,'_seen_'.$uid,time());
  wp_update_post(['ID'=>$t,'post_modified'=>current_time('mysql'),'post_modified_gmt'=>current_time('mysql',true)]);
  $b=(int)get_post_meta($t,'_buyer',true);$to=$b===$uid?(int)get_post_meta($t,'_seller',true):$b;$me=wp_get_current_user();
  // One notification per thread per 10 minutes to avoid spam bursts.
  if(class_exists('NhaDep_AI_Notifications')&&!get_transient('ndvn_msg_nt_'.$t.'_'.$to)){set_transient('ndvn_msg_nt_'.$t.'_'.$to,1,10*MINUTE_IN_SECONDS);
   NhaDep_AI_Notifications::add($to,'lead','💬 Tin nhắn mới từ '.$me->display_name,wp_trim_words($x,20).' · '.get_the_title((int)get_post_meta($t,'_listing',true)),add_query_arg('t',$t,$base));}
  wp_safe_redirect(add_query_arg('t',$t,$base).'#ndbt-end');exit;
 }

 /* ---------- assets ---------- */
 static function css(){
  if(!is_singular('nd_property')&&!is_search()&&!is_post_type_archive('nd_property')&&!is_page(['tin-nhan','tim-kiem-da-luu']))return;
  echo '<style>
.ndbt-loan{background:#fff;border:1px solid #e3ece9;border-radius:14px;margin:14px 0}.ndbt-loan>summary{list-style:none;display:flex;align-items:center;gap:12px;padding:12px 14px;cursor:pointer}.ndbt-loan>summary::-webkit-details-marker{display:none}.ndbt-l-ic{font-size:22px}.ndbt-l-t{flex:1;display:flex;flex-direction:column}.ndbt-l-t b{color:#0f3d3e;font-size:16px}.ndbt-l-t small{color:#5b6b6b;font-size:13.5px}.ndbt-l-t strong{color:#ea580c}.ndbt-l-ar{font-size:20px;color:#0f766e;transition:transform .2s}.ndbt-loan[open] .ndbt-l-ar{transform:rotate(180deg)}.ndbt-loan-body{padding:0 14px 14px}
.ndbt-loan-grid{display:grid;gap:12px}.ndbt-loan-grid label{display:flex;flex-direction:column;font-size:14px;color:#334}.ndbt-loan-grid b{color:#0f766e}.ndbt-loan-grid input{width:100%;accent-color:#0f766e}
.ndbt-loan-out{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}.ndbt-loan-out div{background:#f4f8f7;border-radius:12px;padding:10px 12px}.ndbt-loan-out small{display:block;color:#667;font-size:12px}.ndbt-loan-out strong{font-size:17px;color:#0f3d3e}
.ndbt-loan-out .is-main{grid-column:1/-1;background:#fff4ec}.ndbt-loan-out .is-main strong{font-size:22px;color:#ea580c}
.ndsh-btn{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1.5px solid #cfe3dd;color:#0f766e;border-radius:999px;padding:9px 16px;font-weight:700;font-size:15px;cursor:pointer}
.ndsh[hidden]{display:none}.ndsh{position:fixed;inset:0;z-index:99999}.ndsh-bg{position:absolute;inset:0;background:rgba(15,23,42,.45)}
.ndsh-sheet{position:absolute;left:0;right:0;bottom:0;background:#fff;border-radius:20px 20px 0 0;padding:14px 16px calc(18px + env(safe-area-inset-bottom));max-width:560px;margin:0 auto;box-shadow:0 -8px 30px rgba(0,0,0,.15)}
.ndsh-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}.ndsh-h b{font-size:17px;color:#0f3d3e}.ndsh-h button{border:0;background:#f1f4f4;border-radius:999px;width:34px;height:34px;font-size:20px;cursor:pointer}
.ndsh-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.ndsh-i{display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 4px;border-radius:14px;background:#f6faf9;color:#1f2d2d;text-decoration:none;font-size:13.5px;text-align:center}
.ndsh-ic{font-size:24px;line-height:28px;height:28px;display:block}.ndsh-i,.ndsh-i:visited,.ndsh-i:hover,.ndsh-i:focus{color:#1f2d2d!important;text-decoration:none!important;justify-content:flex-start;margin:0!important;padding:12px 4px!important;align-self:stretch;border:0!important;box-shadow:none!important;transform:none!important;font-weight:500!important}.ndsh-i span:last-child{line-height:1.25}.ndsh-i:active{background:#e3f1ec}.ndsh-msg{margin:10px 0 0;text-align:center;color:#0f766e;font-weight:600;font-size:14px}
@media(min-width:700px){.ndsh-sheet{bottom:auto;top:50%;transform:translateY(-50%);border-radius:20px}.ndsh-grid{grid-template-columns:repeat(5,1fr)}}
.ndvl-chips{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0 6px}.ndvl-chip{background:#e8f5f1;color:#0f5c4d;border-radius:999px;padding:4px 10px;font-weight:600;font-size:13.5px}.ndvl-auto{font-size:12.5px;color:#6b7778;margin:4px 0 10px}
.ndvl-break{display:grid;grid-template-columns:1fr;gap:10px;margin:12px 0}.ndvl-break>div,.ndvl-cmp{background:#f4f8f7;border-radius:12px;padding:9px 12px}.ndvl-break small,.ndvl-cmp small{display:block;color:#667;font-size:12px}.ndvl-break b,.ndvl-cmp b{font-size:17px;color:#0f3d3e}.ndvl-break em,.ndvl-cmp em{display:block;font-style:normal;font-size:12px;color:#778}
.ndvl-break .is-land{background:#eef7ff}.ndvl-break .is-land b{color:#1d4ed8;font-size:20px}.ndvl-break>.ndvl-cmp{margin:0}.ndvl-break>div{display:flex;flex-direction:column;justify-content:center;min-height:84px}.ndvl-cmp b{color:#0f766e;font-size:20px}
.ndvl-how{margin-top:10px;font-size:13.5px}.ndvl-how summary{cursor:pointer;color:#0f766e;font-weight:600}.ndvl-how ul{padding-left:18px;margin:6px 0;color:#445}
.nd-market-widget.ndvl strong{display:none}
.ndvl-foot{margin:0 0 6px}.ndvl-foot .nd-mw-cmp{display:block;margin:0;text-align:center;font-weight:600}.ndvl .ndvl-auto{margin:8px 0 0}
.nd-mw-cmp{margin:8px 0 4px;font-size:14px;padding:6px 10px;border-radius:10px;display:inline-block}.nd-mw-cmp.is-low{background:#e8f5f1;color:#0f5c4d}.nd-mw-cmp.is-high{background:#fff4ec;color:#b54708}.nd-mw-cmp.is-eq{background:#f1f4f4;color:#334}
.ndbt-note{font-size:12.5px;color:#6b7778;margin:10px 0 0}
.ndbt-phone{display:flex;align-items:center;gap:10px;background:#f4f8f7;border:1px solid #d7e6e2;border-radius:12px;padding:10px 12px;margin:10px 0}.ndbt-ph-num{flex:1;font-weight:700;font-size:18px;letter-spacing:.5px;color:#0f3d3e}.ndbt-ph-btn{background:#0f766e;color:#fff;border:0;border-radius:999px;padding:8px 14px;font-weight:700;cursor:pointer}
.ndbt-phone.is-shown .ndbt-ph-btn{display:none}.ndbt-ph-stat{font-size:12.5px;color:#667;margin:-4px 0 8px}
.ndbt-chat-btn{display:block;text-align:center;border:1.5px solid #0f766e;color:#0f766e;border-radius:12px;padding:11px;font-weight:700;margin:10px 0;text-decoration:none}
.ndbt-ss-btn{display:inline-flex;align-items:center;gap:6px;background:#fff;border:1.5px solid #0f766e;color:#0f766e;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;margin:4px 0 12px}.ndbt-ss-btn.is-on{background:#e8f5f1;border-color:#9fd3c4}.ndbt-ss-form{display:inline}
.ndbt-ss-list,.ndbt-threads{list-style:none;padding:0;margin:0}.ndbt-ss-list li,.ndbt-threads li{display:flex;align-items:center;gap:10px;border:1px solid #e3ece9;border-radius:12px;padding:12px;margin-bottom:10px;background:#fff}
.ndbt-ss-l,.ndbt-threads a{flex:1;display:flex;flex-direction:column;text-decoration:none;color:#0f3d3e}.ndbt-ss-l small,.ndbt-threads small{color:#667}.ndbt-threads span{color:#445;font-size:14px}.ndbt-threads li.is-new{border-color:#0f766e}
.ndbt-ss-del{background:#fff;border:1px solid #e5b4b4;color:#b42318;border-radius:999px;padding:6px 12px;cursor:pointer}
.ndbt-badge{background:#ea580c;color:#fff;border-radius:999px;padding:1px 7px;font-size:12px}
.ndbt-th-head{display:flex;flex-direction:column;border-bottom:1px solid #e3ece9;padding-bottom:8px;margin-bottom:10px}
.ndbt-msgs{display:flex;flex-direction:column;gap:8px;margin-bottom:12px}.ndbt-msg{max-width:80%;background:#f1f4f4;border-radius:14px 14px 14px 4px;padding:8px 12px}.ndbt-msg p{margin:0}.ndbt-msg small{color:#778;font-size:11px}
.ndbt-msg.is-me{align-self:flex-end;background:#0f766e;color:#fff;border-radius:14px 14px 4px 14px}.ndbt-msg.is-me small{color:#cdeee6}
.ndbt-send{display:flex;gap:8px;position:sticky;bottom:80px;background:#fff;padding:8px 0}.ndbt-send textarea{flex:1;border:1px solid #cfdcd8;border-radius:12px;padding:10px;font:inherit}.ndbt-send button{background:#ea580c;color:#fff;border:0;border-radius:12px;padding:0 18px;font-weight:700}
@media(min-width:700px){.ndvl-break{grid-template-columns:1fr 1fr}.ndbt-loan-grid{grid-template-columns:repeat(3,1fr)}.ndbt-loan-out{grid-template-columns:repeat(3,1fr)}.ndbt-loan-out .is-main{grid-column:auto}}
</style>';
 }
 static function js(){
  if(!is_singular('nd_property'))return;
  $ajax=esc_url(admin_url('admin-ajax.php'));
  echo "<script>(function(){
var L=document.querySelector('[data-ndbt-loan]');
if(L){var P=parseFloat(L.dataset.price)||0;function f(v){if(v>=1e9){var t=v/1e9;return (Math.round(t*100)/100).toString().replace('.',',')+' tỷ';}return Math.round(v/1e6).toLocaleString('vi-VN')+' triệu';}
function c(){var g=function(k){return parseFloat(L.querySelector('[data-i='+k+']').value)};var pct=g('pct'),yrs=g('yrs'),r=g('rate');
var loan=P*(1-pct/100),n=yrs*12,m=loan/n+loan*r/100/12;
var o=function(k,v){L.querySelector('[data-o='+k+']').textContent=v};o('pct',pct+'%');o('yrs',yrs+' năm');o('rate',(r+'').replace('.',',')+'%');o('loan',f(loan));o('down',f(P-loan));o('month',f(m));o('month2',f(m));}
L.querySelectorAll('input').forEach(function(i){i.addEventListener('input',c)});c();}

var SH=document.querySelector('[data-ndsh]');
if(SH){var su=SH.dataset.url,stx=SH.dataset.text,msg=SH.querySelector('[data-ndsh-msg]');
 var mobile=/Android|iPhone|iPad|iPod/i.test(navigator.userAgent);if(!mobile){var m=SH.querySelector('.ndsh-msg');var me=SH.querySelector('.ndsh-msg');var mm=SH.querySelector('[data-k=msg]');if(mm)mm.remove();var ms=SH.querySelector('[data-k=sms]');if(ms)ms.remove();}
 if(!navigator.share){var mo=SH.querySelector('[data-k=more]');if(mo)mo.remove();}
 function say(t){msg.textContent=t;msg.hidden=false;}
 function copy(t){return (navigator.clipboard?navigator.clipboard.writeText(t):Promise.reject()).catch(function(){var a=document.createElement('textarea');a.value=t;document.body.appendChild(a);a.select();try{document.execCommand('copy');}catch(e){}a.remove();});}
 document.querySelectorAll('[data-ndsh-open]').forEach(function(b){b.addEventListener('click',function(){SH.hidden=false;msg.hidden=true;document.documentElement.style.overflow='hidden';});});
 SH.querySelectorAll('[data-ndsh-close]').forEach(function(b){b.addEventListener('click',function(){SH.hidden=true;document.documentElement.style.overflow='';});});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!SH.hidden){SH.hidden=true;document.documentElement.style.overflow='';}});
 SH.addEventListener('click',function(e){var a=e.target.closest('.ndsh-i');if(!a)return;var k=a.dataset.k;
  if(k==='copy'){e.preventDefault();copy(su).then(function(){say('✓ Đã sao chép link');});}
  else if(k==='more'){e.preventDefault();navigator.share({title:stx,text:stx,url:su}).catch(function(){});}
  else if(k==='zalo'){e.preventDefault();
   if(mobile&&navigator.share){navigator.share({title:stx,text:stx,url:su}).catch(function(){});say('Chọn Zalo trong danh sách ứng dụng');}
   else copy(stx+'\\n'+su).then(function(){say('✓ Đã chép nội dung – mở Zalo và dán vào cuộc trò chuyện');if(!mobile)window.open('https://chat.zalo.me/','_blank','noopener');});}
 });}
document.querySelectorAll('[data-ndbt-phone]').forEach(function(b){b.querySelector('.ndbt-ph-btn').addEventListener('click',function(){var n=b.querySelector('.ndbt-ph-num');var d=n.dataset.num;n.innerHTML='<a href=\"tel:'+d+'\">'+d.replace(/(\\d{4})(\\d{3})(\\d+)/,'$1 $2 $3')+'</a>';b.classList.add('is-shown');
var fd=new FormData();fd.append('action','ndvn_reveal');fd.append('id',b.dataset.id);fd.append('n',b.dataset.n);fetch('{$ajax}',{method:'POST',body:fd,credentials:'same-origin'}).catch(function(){});});});
})();</script>";
 }
}
NDVN_Buyer_Tools::boot();
