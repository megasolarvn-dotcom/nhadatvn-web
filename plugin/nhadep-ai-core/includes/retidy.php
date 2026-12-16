<?php
/**
 * 3.38.3 Rà soát & chuẩn hóa lại tin CŨ (một lần, chạy nền từng đợt nhỏ):
 *  1) Tin trên web: tiêu đề/mô tả qua NDVN_Intake_Analyzer::tidy_title/tidy_body (như tin mới). Giữ bản gốc ở _ndvn_retidy_bak.
 *     Ghi thẳng vào CSDL: không đổi ngày sửa, không bắn thông báo/duyệt lại.
 *  2) Bài Fanpage đã đăng: sửa chữ bài cũ thành chú thích chuẩn SEO mới (NDVN_FB_Page::caption). Lưu chữ cũ trong meta (old).
 *     Mỗi đợt 8 bài, cách 3 phút; lỗi liên tiếp 5 lần thì tạm dừng.
 */
if(!defined('ABSPATH'))exit;
class NDVN_Retidy{
 const OPT='ndvn_retidy';const VER='10';const HOOK='ndvn_retidy_run';
 static function boot(){
  add_action(self::HOOK,[__CLASS__,'run']);
  add_action('init',function(){
   if(get_option('ndvn_retidy_v')===self::VER)return;
   update_option('ndvn_retidy_v',self::VER,false);
   update_option(self::OPT,['phase'=>'web','last'=>0,'web_seen'=>0,'web_changed'=>0,'fb_last'=>0,'fb_seen'=>0,'fb_changed'=>0,'fb_err'=>0,'streak'=>0,'started'=>time(),'msg'=>''],false);
   if(!wp_next_scheduled(self::HOOK))wp_schedule_single_event(time()+60,self::HOOK);
  },30);
 }
 static function st(){$s=get_option(self::OPT,[]);return is_array($s)?$s:[];}
 /** Lưu trạng thái – trừ khi trong lúc chạy đã có đợt mới bắt đầu (tránh đợt cũ ghi đè). */
 static function save($s){wp_cache_delete(self::OPT,'options');wp_cache_delete('alloptions','options');$cur=get_option(self::OPT,[]);if(is_array($cur)&&(int)($cur['started']??0)!==(int)($s['started']??0))return false;update_option(self::OPT,$s,false);return true;}
 static function next($sec){if(!wp_next_scheduled(self::HOOK))wp_schedule_single_event(time()+$sec,self::HOOK);}
 static function run(){
  $s=self::st();if(!$s||($s['phase']??'')==='done')return;
  if($s['phase']==='web'){self::web($s);}elseif($s['phase']==='fb'){self::fb($s);}
 }
 /** Chuẩn hóa một tin; trả về true nếu có đổi. */
 static function tidy_one($id){
  if(!class_exists('NDVN_Intake_Analyzer'))return false;global $wpdb;
  $p=get_post($id);if(!$p||$p->post_type!=='nd_property')return false;
  $t=(string)$p->post_title;$c=(string)$p->post_content;
  $nt=NDVN_Intake_Analyzer::tidy_title($t);if($nt==='')$nt=$t;
  $nc=$c;if($c!==''&&!preg_match('/<(?:p|div|ul|ol|li|h[1-6]|table|img|figure|!--)\b/i',$c)){$nc=NDVN_Intake_Analyzer::tidy_body($c);if($nc==='')$nc=$c;}
  if($nt===$t&&$nc===$c)return false;
  if(!get_post_meta($id,'_ndvn_retidy_bak',true))update_post_meta($id,'_ndvn_retidy_bak',['title'=>$t,'content'=>$c,'at'=>time()]);
  $wpdb->update($wpdb->posts,['post_title'=>$nt,'post_content'=>$nc],['ID'=>$id]);clean_post_cache($id);
  return true;
 }
 /** 3.39.0 Viết lại MÔ TẢ tin cũ theo khung chuẩn SEO (như form phân tích). Bản gốc lưu ở _ndvn_desc_bak. Trả về true nếu có đổi. */
 static function desc_one($id){
  if(!class_exists('NDVN_Intake_Analyzer')||!method_exists('NDVN_Intake_Analyzer','seo_description'))return false;global $wpdb;
  $p=get_post($id);if(!$p||$p->post_type!=='nd_property')return false;
  $cur=(string)$p->post_content;$bak=get_post_meta($id,'_ndvn_desc_bak',true);
  // 3.39.1 Viết lại từ BẢN GỐC (nếu đã lưu) để không chồng khung cũ lên nhau.
  $c=(is_array($bak)&&isset($bak['content']))?(string)$bak['content']:$cur;
  if(!$bak&&strpos($c,'Thông tin chính:')!==false){                                                         // khung cũ của form 3.38.9: chỉ lấy phần mô tả chi tiết
   if(!preg_match('/Mô tả chi tiết:(.*?)(?:Xem ảnh thực tế|$)/su',$c,$mm))return false;$c=trim($mm[1]);if($c==='')return false;$c=preg_replace('/^(?:<br\s*\/?>|\s)+/i','',$c);
  }
  if(preg_match('/<(?:img|table|figure|iframe|video|h[1-6])\b|<!--/i',$c))return false;                   // bài trình bày phức tạp: giữ nguyên
  $html=(bool)preg_match('/<(?:p|br|div|li)\b/i',$cur);
  $txt=preg_replace(['/<br\s*\/?>/i','/<\/(?:p|div|li)>/i','/<li[^>]*>/i'],["\n","\n","• "],$c);
  $txt=html_entity_decode(wp_strip_all_tags($txt,false),ENT_QUOTES,'UTF-8');
  $txt=trim(preg_replace("/\n{3,}/","\n\n",str_replace("\r",'',$txt)));
  $tid=function($tax,$pid){$t=get_the_terms($pid,$tax);return ($t&&!is_wp_error($t))?$t:[];};
  $a=['title'=>(string)$p->post_title,'public'=>$txt];
  $tx=$tid('nd_transaction',$id);$a['transaction']=$tx?(int)$tx[0]->term_id:0;
  $ty=$tid('nd_type',$id);$a['type']=$ty?(int)$ty[0]->term_id:0;
  $ward=0;$prov=0;
  foreach($tid('nd_location',$id) as $t){$top=$t;$d=0;while($top->parent){$pp=get_term((int)$top->parent,'nd_location');if(!$pp||is_wp_error($pp))break;$top=$pp;$d++;}
   if($d>0&&!$ward){$ward=(int)$t->term_id;$prov=(int)$top->term_id;}elseif($d===0&&!$prov)$prov=(int)$t->term_id;}
  $a['ward']=$ward;$a['province']=$prov;
  $g=function($k)use($id){return get_post_meta($id,'_nd_'.$k,true);};
  foreach(['area','width','length','frontage','road_width','bedrooms','bathrooms','floors','residential_area'] as $k){$v=(float)$g($k);$a[$k]=$v>0?$v:0;}
  foreach(['legal','land_note','address','address_old'] as $k)$a[$k]=trim((string)$g($k));
  $price=(float)$g('price');if($g('price_display')==='negotiable')$price=0;
  $rent=false;foreach($tx as $t){$n=mb_strtolower($t->name,'UTF-8');if(strpos($n,'thuê')!==false&&strpos($n,'cần thuê')===false)$rent=true;}
  $a['price']=$price;$a['price_text']=($rent&&$price>0)?NDVN_Intake_Analyzer::money_vn($price).'/tháng':'';
  $nc=trim((string)NDVN_Intake_Analyzer::seo_description($a));
  if($nc===''||mb_strlen($nc)<40)return false;
  if($html)$nc=wpautop(esc_html($nc));
  if(trim($nc)===trim($cur))return false;
  if(!$bak)update_post_meta($id,'_ndvn_desc_bak',['content'=>$cur,'at'=>time()]);
  $wpdb->update($wpdb->posts,['post_content'=>$nc],['ID'=>$id]);clean_post_cache($id);
  return true;
 }
 /** Khôi phục mô tả gốc (dùng khi cần quay lại). */
 static function desc_restore($id){$b=get_post_meta($id,'_ndvn_desc_bak',true);if(!is_array($b)||!isset($b['content']))return false;global $wpdb;$wpdb->update($wpdb->posts,['post_content'=>$b['content']],['ID'=>$id]);delete_post_meta($id,'_ndvn_desc_bak');clean_post_cache($id);return true;}
 static function web($s){
  global $wpdb;
  $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='nd_property' AND post_status IN ('publish','pending','draft','private') AND ID>%d ORDER BY ID ASC LIMIT 60",(int)$s['last']));
  foreach($ids as $id){$s['last']=(int)$id;$s['web_seen']++;$ch=self::tidy_one((int)$id);if(self::desc_one((int)$id)){$ch=true;$s['desc_changed']=($s['desc_changed']??0)+1;}if($ch)$s['web_changed']++;}
  if(count($ids)<60){$s['phase']=class_exists('NDVN_FB_Page')?'fb':'done';}
  if(!self::save($s))return;
  if($s['phase']==='done')self::finish($s);else self::next(30);
 }
 static function fb($s){
  global $wpdb;$o=NDVN_FB_Page::o();
  $rows=$wpdb->get_results($wpdb->prepare("SELECT meta_id,post_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE meta_key LIKE %s AND meta_id>%d ORDER BY meta_id ASC LIMIT 40",$wpdb->esc_like('_ndvn_fb_p_').'%',(int)$s['fb_last']));
  $edits=0;
  foreach($rows as $r){
   if($edits>=8)break;
   $s['fb_last']=(int)$r->meta_id;$pid=substr($r->meta_key,strlen('_ndvn_fb_p_'));$m=maybe_unserialize($r->meta_value);$id=(int)$r->post_id;
   if(!is_array($m)||empty($m['fb'])||(!empty($m['fx'])&&($m['fxv']??'1')===self::VER)||get_post_type($id)!=='nd_property'||get_post_status($id)!=='publish')continue;
   $tok=$o['pages'][$pid]['token']??'';if(!$tok)continue;
   $s['fb_seen']++;$edits++;
   $cur=NDVN_FB_Page::api('GET','/'.$m['fb'],['fields'=>'message','access_token'=>$tok]);
   if(is_wp_error($cur)){$s['fb_err']++;$s['streak']++;$s['msg']=$cur->get_error_message();$m['fx']=-1;update_post_meta($id,$r->meta_key,$m);if($s['streak']>=5)break;continue;}
   $old=(string)($cur['message']??'');$new=NDVN_FB_Page::caption($id,$pid);
   if(trim($old)!==trim($new)){
    $res=NDVN_FB_Page::api('POST','/'.$m['fb'],['message'=>$new,'access_token'=>$tok]);
    if(is_wp_error($res)){$s['fb_err']++;$s['streak']++;$s['msg']=$res->get_error_message();$m['fx']=-1;update_post_meta($id,$r->meta_key,$m);if($s['streak']>=5)break;continue;}
    $s['fb_changed']++;$m['old']=mb_substr($old,0,3000);
   }
   $s['streak']=0;$m['fx']=time();$m['fxv']=self::VER;update_post_meta($id,$r->meta_key,$m);
  }
  if($s['streak']>=5){$s['phase']='paused';if(self::save($s))self::finish($s);return;}
  if(count($rows)<40&&$edits<8)$s['phase']='done';
  if(!self::save($s))return;
  if($s['phase']==='done')self::finish($s);else self::next($edits?180:20);
 }
 static function finish($s){
  if(!class_exists('NhaDep_AI_Notifications'))return;
  $body='Tin trên web: đã rà '.(int)$s['web_seen'].', chuẩn hóa '.(int)$s['web_changed'].' (viết lại mô tả '.(int)($s['desc_changed']??0).'). Bài Fanpage: đã rà '.(int)$s['fb_seen'].', sửa '.(int)$s['fb_changed'].($s['fb_err']?', lỗi '.(int)$s['fb_err'].' ('.mb_substr((string)$s['msg'],0,80).')':'').'.'.(($s['phase']??'')==='paused'?' Đã tạm dừng vì Facebook báo lỗi liên tiếp.':'');
  foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm','✅ Đã chuẩn hóa tin cũ',$body,class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('fanpage'):home_url('/'));
 }
 /** Cho trợ lý / tab Fanpage xem tiến độ. */
 static function status(){$s=self::st();if(!$s)return null;return ['ver'=>(string)get_option('ndvn_retidy_v'),'code_ver'=>self::VER,'started'=>(int)($s['started']??0),'phase'=>$s['phase']??'','web_seen'=>(int)($s['web_seen']??0),'web_changed'=>(int)($s['web_changed']??0),'desc_changed'=>(int)($s['desc_changed']??0),'fb_seen'=>(int)($s['fb_seen']??0),'fb_changed'=>(int)($s['fb_changed']??0),'fb_err'=>(int)($s['fb_err']??0),'last_error'=>(string)($s['msg']??'')];}
}
NDVN_Retidy::boot();
