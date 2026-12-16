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
 const OPT='ndvn_retidy';const VER='4';const HOOK='ndvn_retidy_run';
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
 static function web($s){
  global $wpdb;
  $ids=$wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='nd_property' AND post_status IN ('publish','pending','draft','private') AND ID>%d ORDER BY ID ASC LIMIT 60",(int)$s['last']));
  foreach($ids as $id){$s['last']=(int)$id;$s['web_seen']++;if(self::tidy_one((int)$id))$s['web_changed']++;}
  if(count($ids)<60){$s['phase']=class_exists('NDVN_FB_Page')?'fb':'done';}
  update_option(self::OPT,$s,false);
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
  if($s['streak']>=5){$s['phase']='paused';update_option(self::OPT,$s,false);self::finish($s);return;}
  if(count($rows)<40&&$edits<8)$s['phase']='done';
  update_option(self::OPT,$s,false);
  if($s['phase']==='done')self::finish($s);else self::next($edits?180:20);
 }
 static function finish($s){
  if(!class_exists('NhaDep_AI_Notifications'))return;
  $body='Tin trên web: đã rà '.(int)$s['web_seen'].', chuẩn hóa '.(int)$s['web_changed'].'. Bài Fanpage: đã rà '.(int)$s['fb_seen'].', sửa '.(int)$s['fb_changed'].($s['fb_err']?', lỗi '.(int)$s['fb_err'].' ('.mb_substr((string)$s['msg'],0,80).')':'').'.'.(($s['phase']??'')==='paused'?' Đã tạm dừng vì Facebook báo lỗi liên tiếp.':'');
  foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm','✅ Đã chuẩn hóa tin cũ',$body,class_exists('NhaDep_AI_Operations')?NhaDep_AI_Operations::page_url('fanpage'):home_url('/'));
 }
 /** Cho trợ lý / tab Fanpage xem tiến độ. */
 static function status(){$s=self::st();if(!$s)return null;return ['phase'=>$s['phase']??'','web_seen'=>(int)($s['web_seen']??0),'web_changed'=>(int)($s['web_changed']??0),'fb_seen'=>(int)($s['fb_seen']??0),'fb_changed'=>(int)($s['fb_changed']??0),'fb_err'=>(int)($s['fb_err']??0),'last_error'=>(string)($s['msg']??'')];}
}
NDVN_Retidy::boot();
