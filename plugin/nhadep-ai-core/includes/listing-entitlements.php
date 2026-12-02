<?php
/** Listing terms are snapshotted when a NEW listing first becomes public. */
if (!defined('ABSPATH')) exit;
final class NhaDep_AI_Listing_Entitlements {
 static function boot(){
  add_action('transition_post_status',[__CLASS__,'on_transition'],20,3);
  add_action('nd_entitlements_daily',[__CLASS__,'expire_listings']);
  add_action('init',[__CLASS__,'schedule']);
  add_action('init',[__CLASS__,'open_migration'],45);
  add_action('nd_entitlements_daily',[__CLASS__,'stale_reminders'],20);
  // Paid listings stay visible for as long as the author's plan is active.
  add_action('init',[__CLASS__,'backfill'],40);
  foreach(['added_user_meta','updated_user_meta'] as $h)add_action($h,[__CLASS__,'on_plan_meta'],20,4);
 }
 static function plan_until($uid){
  $uid=(int)$uid;if(!$uid)return 0;
  if(class_exists('NhaDep_AI_Commercial_Plans')){$b=NhaDep_AI_Commercial_Plans::best_entitlement($uid);return $b?(int)$b['until']:0;}
  $e=(int)get_user_meta($uid,'_nd_agent_expires',true);return $e>time()?$e:0;
 }
 static function backfill(){
  if(get_option('ndvn_listing_sync_1'))return;update_option('ndvn_listing_sync_1',time(),false);
  global $wpdb;$uids=$wpdb->get_col($wpdb->prepare("SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE (meta_key='_nd_agent_expires' AND CAST(meta_value AS UNSIGNED)>%d) OR meta_key='_nd_cp_membership'",time()));
  foreach($uids as $u)self::sync_user((int)$u);
 }
 static function on_plan_meta($mid,$uid,$key,$val){if(in_array($key,['_nd_agent_expires','_nd_cp_membership'],true))self::sync_user((int)$uid);}
 /** Extend every live, term-limited listing of a user to their plan end. */
 static function sync_user($uid){
  $until=self::plan_until($uid);if($until<=time())return 0;$n=0;
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending'],'author'=>(int)$uid,'posts_per_page'=>-1,'fields'=>'ids','no_found_rows'=>true,'meta_query'=>[['key'=>'_nd_plan_listing_expires','value'=>$until,'compare'=>'<','type'=>'NUMERIC']]]);
  foreach($ids as $id){update_post_meta($id,'_nd_plan_listing_expires',$until);$n++;}
  return $n;
 }
 static function schedule(){if(!wp_next_scheduled('nd_entitlements_daily'))wp_schedule_event(time()+3600,'daily','nd_entitlements_daily');}
 static function listing_days($uid){
  /* fix-qa (B2): longest per-listing term among ALL active entitlements, not the commercial plan first. */
  if(class_exists('NhaDep_AI_Commercial_Plans')){$best=NhaDep_AI_Commercial_Plans::best_entitlement($uid);return $best?(int)$best['listing_days']:0;}
  if((int)get_user_meta($uid,'_nd_agent_expires',true)>time())return max(0,(int)get_user_meta($uid,'_nd_agent_listing_days',true));
  return 0; // Existing/free listings are unchanged by this migration.
 }
 static function grant_refreshes($uid,$count,$expiry){
  $count=max(0,min(500,(int)$count));if(!$count)return;
  $now=time();$end=(int)get_user_meta($uid,'_nd_refresh_credit_expires',true);
  $balance=$end>$now?(int)get_user_meta($uid,'_nd_refresh_credit_balance',true):0;
  update_user_meta($uid,'_nd_refresh_credit_balance',min(500,$balance+$count));
  update_user_meta($uid,'_nd_refresh_credit_expires',max($end,(int)$expiry));
 }
 static function remaining_refreshes($uid){
  if((int)get_user_meta($uid,'_nd_refresh_credit_expires',true)<=time())return 0;
  return max(0,(int)get_user_meta($uid,'_nd_refresh_credit_balance',true));
 }
 static function consume_refresh($uid){
  if(!add_option('nd_refresh_balance_lock_'.$uid,'1','','no'))return false;
  try{$balance=self::remaining_refreshes($uid);if(!$balance)return false;update_user_meta($uid,'_nd_refresh_credit_balance',$balance-1);return true;}
  finally{delete_option('nd_refresh_balance_lock_'.$uid);}
 }
 static function open(){return class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open();}
 /** 3.19 one-time switch to open posting: no listing expiry, restore plan-expired listings, thank paying members with boosts. */
 static function open_migration(){
  if(!self::open()||get_option('ndvn_open_mig_1')||!add_option('ndvn_open_mig_lock',time(),'','no'))return;
  try{
   global $wpdb;$wpdb->query("DELETE FROM {$wpdb->postmeta} WHERE meta_key='_nd_plan_listing_expires'");
   $ids=get_posts(['post_type'=>'nd_property','post_status'=>'draft','posts_per_page'=>-1,'fields'=>'ids','meta_key'=>'_nd_plan_listing_expired','meta_value'=>'1']);$back=0;
   foreach($ids as $id){delete_post_meta($id,'_nd_plan_listing_expired');if(get_post_meta($id,'_nd_closed',true)||get_post_meta($id,'_nd_paused',true)==='1')continue;
    $GLOBALS['ndvn_review_notifying']=true;$r=wp_update_post(['ID'=>$id,'post_status'=>'publish'],true);unset($GLOBALS['ndvn_review_notifying']);
    if(!is_wp_error($r)){$back++;if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'listing','Tin đã hiển thị lại','“'.get_the_title($id).'” đã hiển thị lại – NHADATVN.VN không còn giới hạn thời hạn tin.',get_permalink($id));}}
   $gift=['start'=>2,'pro'=>2,'office'=>10];$users=get_users(['meta_key'=>'_ndvn_tier_until','meta_value'=>time(),'meta_compare'=>'>','meta_type'=>'NUMERIC','fields'=>'ID','number'=>5000]);$thanked=0;
   foreach($users as $u){$t=(string)get_user_meta($u,'_ndvn_tier',true);$n=$gift[$t]??0;if(!$n)continue;
    update_user_meta($u,'_nd_bc_credits',(int)get_user_meta($u,'_nd_bc_credits',true)+$n);$thanked++;
    if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)$u,'billing','🎁 Tặng '.$n.' lượt đẩy tin','NHADATVN.VN mở đăng tin không giới hạn cho mọi tài khoản. Cảm ơn bạn đã dùng gói trả phí – tặng thêm '.$n.' lượt đẩy tin lên đầu 48 giờ. Gói của bạn vẫn được ưu tiên hiển thị.',home_url('/tin-cua-toi/'));}
   update_option('ndvn_open_mig_1',['at'=>time(),'restored'=>$back,'thanked'=>$thanked],false);
  } finally {delete_option('ndvn_open_mig_lock');}
 }
 /** Listings are never expired now; once every 60 days ask the owner if it is still available. */
 static function stale_reminders(){
  if(!self::open()||!class_exists('NhaDep_AI_Notifications'))return;$cut=time()-60*DAY_IN_SECONDS;
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>300,'fields'=>'ids','no_found_rows'=>true,'date_query'=>[['before'=>gmdate('Y-m-d H:i:s',$cut),'column'=>'post_date_gmt']],
   'meta_query'=>['relation'=>'AND',['relation'=>'OR',['key'=>'_nd_last_refreshed','compare'=>'NOT EXISTS'],['key'=>'_nd_last_refreshed','value'=>$cut,'compare'=>'<','type'=>'NUMERIC']],['relation'=>'OR',['key'=>'_ndvn_stale_asked','compare'=>'NOT EXISTS'],['key'=>'_ndvn_stale_asked','value'=>$cut,'compare'=>'<','type'=>'NUMERIC']]]]);
  $per=[];foreach($ids as $id){$u=(int)get_post_field('post_author',$id);update_post_meta($id,'_ndvn_stale_asked',time());$per[$u][]=$id;}
  foreach($per as $u=>$list){$t=get_the_title($list[0]);
   NhaDep_AI_Notifications::add($u,'listing',count($list)>1?count($list).' tin đã đăng hơn 60 ngày':'Tin đã đăng hơn 60 ngày',(count($list)>1?'“'.$t.'” và '.(count($list)-1).' tin khác':'“'.$t.'”').': còn bán/cho thuê thì bấm Làm mới để tin lên lại, đã giao dịch thì đánh dấu Đã bán/Đã thuê.',home_url('/tin-cua-toi/'));}
 }
 static function on_transition($new,$old,$post){
  if($post->post_type!=='nd_property'||$new!=='publish'||$old==='publish')return;
  if(self::open())return; // 3.19: listings no longer expire
  if(metadata_exists('post',$post->ID,'_nd_plan_listing_expires')){
   // Existing expiry remains fixed on ordinary editing; a previously expired listing can enter a new review cycle.
   if(get_post_meta($post->ID,'_nd_plan_listing_expired',true)!=='1')return;
   delete_post_meta($post->ID,'_nd_plan_listing_expires');
   delete_post_meta($post->ID,'_nd_plan_listing_expired');
  }
  $days=self::listing_days((int)$post->post_author);
  if($days>0){update_post_meta($post->ID,'_nd_plan_listing_expires',max(time()+$days*DAY_IN_SECONDS,self::plan_until((int)$post->post_author)));update_post_meta($post->ID,'_nd_plan_listing_days',$days);}
 }
 static function expire_listings(){
  if(self::open())return;
  $now=time();$ids=get_posts(['post_type'=>'nd_property','post_status'=>'publish','posts_per_page'=>100,'fields'=>'ids','meta_query'=>[['key'=>'_nd_plan_listing_expires','value'=>$now,'compare'=>'<=','type'=>'NUMERIC']]]);
  foreach($ids as $id){$expiry=(int)get_post_meta($id,'_nd_plan_listing_expires',true);if(!$expiry||$expiry>$now)continue;
   $until=self::plan_until((int)get_post_field('post_author',$id));if($until>$now){update_post_meta($id,'_nd_plan_listing_expires',$until);continue;}
   // Preserve data; require re-submission and editorial approval to republish.
   $result=wp_update_post(['ID'=>$id,'post_status'=>'draft'],true);
   if(!is_wp_error($result)){
    update_post_meta($id,'_nd_plan_listing_expired','1');
    if(class_exists('NhaDep_AI_Notifications'))NhaDep_AI_Notifications::add((int)get_post_field('post_author',$id),'listing','Tin đăng hết hạn hiển thị','Tin đã chuyển thành bản nháp. Bạn có thể gửi lại để kiểm duyệt.',home_url('/tin-cua-toi/'));
   }
  }
 }
}
NhaDep_AI_Listing_Entitlements::boot();
