<?php
/** Trợ lý tự động (Điều hành → Trợ lý tự động): chăm sóc Nhóm môi giới + kiểm tra chất lượng tin. Chạy mỗi sáng 08:15 bằng WP-Cron, chỉ gửi thông báo trong web. */
if(!defined('ABSPATH'))exit;
final class NDVN_AI_Assistants{
 const OPT='ndvn_ai_asst';
 const HOOK='ndvn_asst_daily';
 const MAX_AUTHORS=300;

 static function boot(){
  add_action(self::HOOK,[__CLASS__,'daily']);
  add_action('init',function(){if(!wp_next_scheduled(self::HOOK)){$d=new DateTime('today 08:15',wp_timezone());if($d->getTimestamp()<=time())$d->modify('+1 day');wp_schedule_event($d->getTimestamp(),'daily',self::HOOK);}});
  add_filter('ndvn_ops_tabs',function($t){$t['assistants']='Trợ lý tự động';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['assistants']=current_user_can('manage_options');return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['assistants']='smart_toy';return $s;});
  add_action('ndvn_ops_tab_assistants',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_asst_save',[__CLASS__,'save']);
 }
 static function cfg(){return wp_parse_args((array)get_option(self::OPT,[]),['team'=>1,'quality'=>1,'log'=>[]]);}
 static function log($who,$msg){$c=self::cfg();array_unshift($c['log'],['at'=>time(),'who'=>$who,'msg'=>$msg]);$c['log']=array_slice($c['log'],0,30);update_option(self::OPT,$c,false);}
 static function notify($uid,$type,$title,$body,$url){return class_exists('NhaDep_AI_Notifications')?NhaDep_AI_Notifications::add($uid,$type,$title,$body,$url):false;}

 static function daily(){
  $c=self::cfg();$dow=(int)wp_date('N');
  if($c['team']&&class_exists('NDVN_Teams')){$n=self::team_nudge(false);if($n)self::log('team','Nhắc '.count($n).' môi giới gọi lại khách.');
   if($dow===1){$w=self::team_weekly(false);if($w)self::log('team','Gửi bảng xếp hạng tuần cho '.count($w).' nhóm.');}}
  if($c['quality']&&$dow===3){$q=self::quality_run(false);self::log('quality',$q?'Nhắc '.count($q).' người bổ sung tin còn thiếu.':'Không có tin nào cần nhắc.');}
 }

 /* ---------- 1. Chăm sóc Nhóm môi giới ---------- */
 static function teams(){return get_posts(['post_type'=>'nd_team','post_status'=>'publish','posts_per_page'=>200,'fields'=>'ids','no_found_rows'=>true]);}
 /** Khách được chia nhưng chưa gọi (2 giờ – 7 ngày). Mỗi người tối đa 1 lần/ngày. */
 static function team_nudge($dry){
  $today=wp_date('Y-m-d');$by=[];
  foreach(self::teams() as $t)foreach(NDVN_Teams::team_leads($t,7) as $l){
   $a=(int)get_post_meta($l->ID,'_nd_assigned',true);if(!$a||get_post_meta($l->ID,'_nd_team_called',true)||get_post_meta($l->ID,'_nd_team_lapsed',true))continue;
   if((int)get_post_meta($l->ID,'_nd_assigned_at',true)>time()-2*HOUR_IN_SECONDS)continue;
   if(NDVN_Teams::team_of($a)!==$t)continue;
   $by[$a]=($by[$a]??0)+1;}
  $out=[];
  foreach($by as $u=>$n){if(get_user_meta($u,'_nd_asst_nudge',true)===$today)continue;$out[$u]=$n;
   if(!$dry){update_user_meta($u,'_nd_asst_nudge',$today);self::notify($u,'lead','📞 Bạn còn '.$n.' khách chưa gọi lại','Khách đã để lại số trên tin của nhóm. Gọi sớm để không mất khách, gọi xong bấm “Đã gọi”.',NDVN_Teams::url(['tab'=>'khach']));}}
  return $out;
 }
 /** Thứ Hai: bảng xếp hạng tuần cho trưởng nhóm và từng thành viên. */
 static function team_weekly($dry){
  $wk=wp_date('o-W');$out=[];
  foreach(self::teams() as $t){
   if(get_post_meta($t,'_nd_team_weekly',true)===$wk)continue;
   $m=NDVN_Teams::members($t);if(count($m)<2)continue;
   $rows=NDVN_Teams::stats($t);uasort($rows,function($a,$b){return $b['week']<=>$a['week'];});
   $leads=NDVN_Teams::team_leads($t,7);$called=0;$open=0;foreach($leads as $l){if(get_post_meta($l->ID,'_nd_team_called',true))$called++;else $open++;}
   $wnew=0;foreach($m as $u)foreach(get_posts(['post_type'=>'nd_property','post_status'=>'publish','author'=>$u,'posts_per_page'=>500,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['after'=>'7 days ago']]]) as $p)$wnew++;
   $rank=[];$i=0;foreach($rows as $u=>$r){$i++;if($i<=3)$rank[]=$i.'. '.get_the_author_meta('display_name',$u).' ('.$r['week'].' điểm)';}
   $name=get_the_title($t);$out[$t]=['name'=>$name,'new'=>$wnew,'leads'=>count($leads),'called'=>$called,'open'=>$open,'top'=>$rank];
   if($dry)continue;
   update_post_meta($t,'_nd_team_weekly',$wk);
   $body='Tuần qua: '.$wnew.' tin mới · '.count($leads).' khách liên hệ · đã gọi '.$called.($open?' · còn '.$open.' khách chưa gọi':'').'. Xếp hạng: '.($rank?implode(' · ',$rank):'chưa có điểm').'.';
   self::notify(NDVN_Teams::leader($t),'crm','📊 Tuần qua của nhóm “'.$name.'”',$body,NDVN_Teams::url());
   $i=0;$n=count($rows);foreach($rows as $u=>$r){$i++;if($u===NDVN_Teams::leader($t))continue;
    self::notify($u,'crm','🏆 Bạn đứng hạng '.$i.'/'.$n.' trong nhóm tuần qua',$r['week'].' điểm (mỗi tin mới 1 điểm, mỗi khách đã gọi 3 điểm). Đăng thêm tin và gọi khách sớm để lên hạng.',NDVN_Teams::url());}
  }
  return $out;
 }

 /* ---------- 2. Kiểm tra chất lượng tin ---------- */
 /** Thứ Tư: nhắc chủ tin bổ sung tin điểm thấp (<40), thiếu ảnh, thiếu giá hoặc thiếu khu vực. Mỗi người tối đa 1 lần/14 ngày. */
 static function quality_run($dry){
  if(!class_exists('NDVN_Broker_Growth'))return [];
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>3000,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'date','order'=>'DESC']);
  $by=[];
  foreach($ids as $id){
   [$q,$tips]=NDVN_Broker_Growth::quality($id);
   if((float)get_post_meta($id,'_nd_price',true)<=0)array_unshift($tips,'ghi giá');
   $terms=get_the_terms($id,'nd_location');if(!$terms||is_wp_error($terms))array_unshift($tips,'chọn tỉnh/thành và phường/xã');
   $noimg=!get_post_thumbnail_id($id)&&!array_filter((array)get_post_meta($id,'_nd_gallery',true));
   if($q>=40&&!$noimg&&!in_array('ghi giá',$tips,true)&&($terms&&!is_wp_error($terms)))continue;
   $u=(int)get_post_field('post_author',$id);if(!$u)continue;
   $by[$u][]=['id'=>$id,'q'=>$q,'tips'=>array_values(array_unique($tips))];}
  $out=[];
  foreach($by as $u=>$list){
   if(count($out)>=self::MAX_AUTHORS)break;
   if((int)get_user_meta($u,'_nd_asst_quality',true)>time()-13*DAY_IN_SECONDS)continue;
   usort($list,function($a,$b){return $a['q']<=>$b['q'];});
   $first=$list[0];$out[$u]=['n'=>count($list),'title'=>get_the_title($first['id']),'tips'=>array_slice($first['tips'],0,3)];
   if($dry)continue;
   update_user_meta($u,'_nd_asst_quality',time());
   $body='Ví dụ tin “'.wp_trim_words(get_the_title($first['id']),12,'…').'” nên: '.implode(', ',array_slice($first['tips'],0,3)).'. Tin đủ ảnh, giá, vị trí được ưu tiên hiển thị và nhiều người gọi hơn.';
   self::notify($u,'listing','🛠 '.count($list).' tin của bạn nên bổ sung thông tin',$body,home_url('/tin-cua-toi/'));}
  return $out;
 }

 /* ---------- Trang Điều hành → Trợ lý AI ---------- */
 static function save(){
  if(!current_user_can('manage_options')||!check_admin_referer('ndvn_asst_save'))wp_die('Không có quyền.',403);
  $c=self::cfg();$c['team']=empty($_POST['team'])?0:1;$c['quality']=empty($_POST['quality'])?0:1;update_option(self::OPT,$c,false);
  wp_safe_redirect(NhaDep_AI_Operations::page_url('assistants',['saved'=>1]));exit;
 }
 static function tab(){
  if(!current_user_can('manage_options'))return;$c=self::cfg();
  echo '<style>.ndaa .card{background:#fff;border:1px solid #e4ebef;border-radius:16px;padding:16px 18px;margin:0 0 14px}.ndaa h3{margin:0 0 6px}.ndaa small,.ndaa .mut{color:#607080}.ndaa table{width:100%;border-collapse:collapse;font-size:14px}.ndaa td,.ndaa th{padding:6px 8px;border-bottom:1px solid #eef2f4;text-align:left;vertical-align:top}.ndaa label{display:block;margin:8px 0}.ndaa .ok{color:#0a7a55;font-weight:600}</style><div class="ndaa">';
  if(!empty($_GET['saved']))echo '<p class="ok">Đã lưu.</p>';
  echo '<div class="card"><h3>🤖 Trợ lý tự động</h3><p class="mut">Các trợ lý chạy mỗi sáng 08:15, chỉ gửi thông báo trong web (kèm thông báo đẩy nếu người dùng đã bật). Không sửa, không xóa tin của ai.</p>';
  echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_asst_save">'.wp_nonce_field('ndvn_asst_save','_wpnonce',true,false);
  echo '<label><input type="checkbox" name="team" value="1"'.checked($c['team'],1,false).'> <b>Chăm sóc Nhóm môi giới</b> – mỗi ngày nhắc thành viên còn khách chưa gọi (quá 2 giờ); Thứ Hai gửi bảng xếp hạng tuần cho trưởng nhóm và từng thành viên.</label>';
  echo '<label><input type="checkbox" name="quality" value="1"'.checked($c['quality'],1,false).'> <b>Kiểm tra chất lượng tin</b> – Thứ Tư nhắc người đăng bổ sung tin thiếu ảnh, giá, khu vực hoặc điểm chất lượng dưới 40 (mỗi người tối đa 1 lần/2 tuần).</label>';
  echo '<label class="mut">📈 <b>Báo cáo lượt truy cập</b> – trợ lý AI đọc số liệu PostHog và Google Search Console mỗi sáng Thứ Hai, gửi báo cáo vào thông báo, Messenger, email và Google Drive (chạy ngoài web, không cần bật ở đây).</label>';
  echo '<p><button class="button button-primary" type="submit">Lưu</button></p></form></div>';
  // Xem trước (không gửi gì)
  $q=self::quality_run(true);
  echo '<div class="card"><h3>👀 Xem trước lần chạy tới</h3><p class="mut">Chỉ xem, chưa gửi cho ai.</p>';
  if(class_exists('NDVN_Teams')){$n=self::team_nudge(true);$w=self::team_weekly(true);
   echo '<p><b>Nhóm môi giới:</b> '.count($n).' người sẽ được nhắc gọi khách · '.count($w).' nhóm sẽ nhận bảng xếp hạng (Thứ Hai).</p>';
   if($w){echo '<table><tr><th>Nhóm</th><th>Tin mới 7 ngày</th><th>Khách</th><th>Đã gọi</th><th>Top 3</th></tr>';foreach($w as $x)echo '<tr><td>'.esc_html($x['name']).'</td><td>'.(int)$x['new'].'</td><td>'.(int)$x['leads'].'</td><td>'.(int)$x['called'].'</td><td>'.esc_html(implode(' · ',$x['top'])).'</td></tr>';echo '</table>';}}
  echo '<p style="margin-top:12px"><b>Chất lượng tin:</b> '.count($q).' người sẽ được nhắc (Thứ Tư).</p>';
  if($q){echo '<table><tr><th>Người đăng</th><th>Số tin cần bổ sung</th><th>Ví dụ</th><th>Nên làm</th></tr>';foreach(array_slice($q,0,30,true) as $u=>$x)echo '<tr><td>'.esc_html(get_the_author_meta('display_name',$u)).'</td><td>'.(int)$x['n'].'</td><td>'.esc_html(wp_trim_words($x['title'],10,'…')).'</td><td>'.esc_html(implode(', ',$x['tips'])).'</td></tr>';echo '</table>';if(count($q)>30)echo '<small>… và '.(count($q)-30).' người khác.</small>';}
  echo '</div>';do_action('ndvn_asst_tab_extra');echo '<div class="card"><h3>📝 Nhật ký</h3>';
  if($c['log']){echo '<table>';foreach($c['log'] as $l)echo '<tr><td style="white-space:nowrap">'.esc_html(wp_date('d/m H:i',(int)$l['at'])).'</td><td>'.esc_html($l['who']==='team'?'Nhóm môi giới':($l['who']==='quality'?'Chất lượng tin':$l['who'])).'</td><td>'.esc_html($l['msg']).'</td></tr>';echo '</table>';}
  else echo '<p class="mut">Chưa chạy lần nào.</p>';
  $nx=wp_next_scheduled(self::HOOK);echo ($nx?'<small>Lần chạy tới: '.esc_html(wp_date('d/m/Y H:i',$nx)).'</small>':'').'</div></div>';
 }
}
NDVN_AI_Assistants::boot();
