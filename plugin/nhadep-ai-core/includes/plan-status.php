<?php
/** NHADATVN – trạng thái gói của thành viên: gói đang dùng, quyền lợi còn lại, đơn chờ thanh toán.
 *  Dùng chung cho trang Bảng giá, Tin của tôi, Quyền lợi của tôi. Cấp bù lượt cho thành viên sáng lập. */
if(!defined('ABSPATH'))exit;
final class NDVN_Plan_Status{
 const RANK=['start'=>1,'pro'=>2,'office'=>3];
 const NAME=['start'=>'Khởi đầu','pro'=>'Chuyên nghiệp','office'=>'Văn phòng'];
 const FIX='ndvn_plan_fix_1';
 static function boot(){
  add_action('init',[__CLASS__,'backfill'],30);
  add_action('ndvn_growth_daily',[__CLASS__,'founder_topup'],20);
  add_action('wp_head',[__CLASS__,'css'],99);
 }
 static function css(){echo '<style id="ndps-css">.nd-boost-label{display:inline-flex;align-items:center;gap:3px;background:#ff6b4a;color:#fff;font-size:11.5px;font-weight:800;border-radius:999px;padding:3px 9px;line-height:1.2}'
  .'.ndps{background:linear-gradient(135deg,#f0fbf9,#fff);border:1px solid #bfe7e0;border-radius:16px;padding:14px 16px;margin:0 0 16px;color:#0c243d;display:flex;flex-wrap:wrap;gap:12px 18px;align-items:center}.ndps-head{flex:1 1 240px}.ndps-stats{flex:0 1 auto;flex-wrap:wrap}.ndps-pending,.ndps-tip{flex-basis:100%}'
  .'.ndps.is-free{background:#f7f9fb;border-color:#e2e8f0}.ndps-head{display:flex;flex-direction:column;gap:2px;min-width:0}.ndps-kicker{font-size:12px;font-weight:700;color:#008e83;text-transform:uppercase;letter-spacing:.04em}'
  .'.ndps-name{font-size:20px;line-height:1.3}.ndps-until{font-size:13px;color:#5b6b7b}.ndps-stats{list-style:none;margin:0;padding:0;display:flex;gap:8px}'
  .'.ndps-stats li{margin:0;background:#fff;border:1px solid #e4ebef;border-radius:12px;padding:7px 12px;text-align:center;min-width:84px}.ndps-stats b{display:block;font-size:18px;color:#008e83;line-height:1.2}.ndps-stats span{font-size:12px;color:#5b6b7b;white-space:nowrap}'
  .'.ndps-acts{flex-basis:100%;display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-start;border-top:1px dashed #cfe6e1;padding-top:12px}.ndps .ndps-btn{display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 14px;border-radius:10px;border:1px solid #cfdde3;background:#fff;color:#0c243d!important;font-weight:700;font-size:14px;text-decoration:none;white-space:nowrap}'
  .'.ndps .ndps-btn.is-gift{background:#fff3ee;border-color:#ffc9b8;color:#c2410c!important}.ndps .ndps-btn.is-main{background:#008e83;border-color:#008e83;color:#fff!important}.ndps-pending,.ndps-tip{grid-column:1/-1;margin:0;font-size:13.5px;border-radius:10px;padding:8px 11px}.ndps-pending{background:#fff6da;color:#7a4d00}.ndps-pending a{color:#7a4d00;font-weight:700}.ndps-tip{background:#eef6ff;color:#1d4f86}'
  .'.nd-grow-plan.is-current{border:2px solid #008e83!important;box-shadow:0 8px 24px rgba(0,142,131,.15)}.nd-grow-pop.is-cur{background:#008e83!important;color:#fff!important}.nd-grow-plan.is-lower{opacity:.62}.nd-grow-state{margin:10px 0 0;font-size:13.5px;color:#0b6b4f;background:#e6f8f4;border-radius:10px;padding:8px 10px}.nd-grow-state.is-muted{color:#5b6b7b;background:#f1f5f7}'
  .'.nd-listing-controls .nd-boost-on{color:#c2410c;font-weight:700}'
  .'@media(max-width:860px){.ndps{grid-template-columns:1fr}.ndps-stats li{flex:1;min-width:0}.ndps-acts{justify-content:stretch}.ndps .ndps-btn{flex:1}}</style>';}
 static function rank($tier){return self::RANK[$tier]??0;}
 /** Gói đang dùng (null = miễn phí). */
 static function current($uid){
  if(!$uid)return null;
  $best=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::best_entitlement($uid):null;
  if(!$best)return null;
  $tier=class_exists('NDVN_Broker_Growth')?NDVN_Broker_Growth::tier($uid):'';
  $founder=class_exists('NDVN_Broker_Growth')?NDVN_Broker_Growth::founder($uid):'';
  $label=$tier?'Gói '.self::NAME[$tier]:(($best['source']??'')==='commercial'?'Gói đăng tin':'Gói môi giới');
  if($founder==='trial'&&$tier==='pro')$label='Gói Chuyên nghiệp (dùng thử sáng lập)';
  elseif($founder==='confirmed'&&$tier==='pro')$label='Gói Chuyên nghiệp · Thành viên sáng lập';
  return ['tier'=>$tier,'label'=>$label,'until'=>(int)$best['until'],'limit'=>(int)$best['limit'],'founder'=>$founder];
 }
 static function used($uid){return class_exists('NhaDep_AI_Commerce_Experience')?NhaDep_AI_Commerce_Experience::usage($uid):0;}
 static function boosts($uid){return class_exists('NhaDep_AI_Boost_Combos')?NhaDep_AI_Boost_Combos::balance($uid):max(0,(int)get_user_meta($uid,'_nd_bc_credits',true));}
 static function refreshes($uid){return class_exists('NhaDep_AI_Listing_Entitlements')?NhaDep_AI_Listing_Entitlements::remaining_refreshes($uid):0;}
 /** Đơn gói môi giới đang chờ thanh toán. */
 static function pending($uid){
  $ids=get_posts(['post_type'=>'nd_membership_order','post_status'=>'private','author'=>$uid,'posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_member_status','value'=>'pending']]]);
  if(!$ids)return null;$id=(int)$ids[0];$plan=(string)get_post_meta($id,'_nd_member_plan',true);$P=class_exists('NDVN_Broker_Growth')?NDVN_Broker_Growth::plans():[];
  return ['id'=>$id,'code'=>(string)get_post_meta($id,'_nd_member_code',true)?:'NDAG-'.$id,'plan'=>$plan,'label'=>isset($P[$plan])?'Gói '.$P[$plan]['label']:$plan,'price'=>(int)get_post_meta($id,'_nd_member_price',true)];
 }
 static function money($v){return number_format((int)$v,0,',','.').'đ';}
 /** Hộp “Gói của bạn” – $where: pricing | listings | account. */
 static function box($uid,$where='pricing'){
  if(!$uid)return '';
  $c=self::current($uid);$used=self::used($uid);$bo=self::boosts($uid);$re=self::refreshes($uid);$pe=self::pending($uid);
  $free=class_exists('NhaDep_AI_Commercial_Plans')?NhaDep_AI_Commercial_Plans::free_limit():5;
  $open=class_exists('NhaDep_AI_Commercial_Plans')&&NhaDep_AI_Commercial_Plans::open();
  $limit=$open?0:($c?$c['limit']:$free);
  $days=$c?max(0,(int)ceil(($c['until']-time())/DAY_IN_SECONDS)):0;
  $h='<section class="ndps ndps-'.esc_attr($where).($c?' is-paid':' is-free').'"><div class="ndps-head"><span class="ndps-kicker">Gói bạn đang dùng</span><b class="ndps-name">'.esc_html($c?$c['label']:'Miễn phí').'</b>';
  $h.=$c?'<span class="ndps-until">Còn '.$days.' ngày · hết hạn '.esc_html(wp_date('d/m/Y',$c['until'])).'</span>':'<span class="ndps-until">'.($open?'Đăng tin không giới hạn · tin không hết hạn':'Đăng tối đa '.(int)$free.' tin cùng lúc').'</span>';
  $h.='</div><ul class="ndps-stats">';
  $h.='<li><b>'.(int)$used.($limit===0?'':'/'.(int)$limit).'</b><span>tin đang hiển thị</span></li>';
  $h.='<li><b>'.(int)$bo.'</b><span>lượt đẩy tin</span></li>';
  $h.='<li><b>'.(int)$re.'</b><span>lượt làm mới</span></li>';
  $h.='</ul><div class="ndps-acts">';
  if($bo>0&&$where!=='listings')$h.='<a class="ndps-btn is-main" href="'.esc_url(home_url('/tin-cua-toi/?nd_status=publish')).'">Dùng lượt đẩy tin</a>';
  if($where!=='pricing')$h.='<a class="ndps-btn'.($bo>0&&$where!=='listings'?'':' is-main').'" href="'.esc_url(home_url('/goi-thuong-mai/')).'">'.($c?'Gia hạn / nâng cấp':'Xem các gói').'</a>';
  if($where!=='account')$h.='<a class="ndps-btn" href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'">Chi tiết quyền lợi</a>';
  $h.='<a class="ndps-btn is-gift" href="'.esc_url(home_url('/quyen-loi-cua-toi/#gioi-thieu')).'">🎁 Mời bạn – nhận 30 ngày</a>';
  $h.='</div>';
  if($pe)$h.='<p class="ndps-pending">⏳ Đơn <b>'.esc_html($pe['code']).'</b> ('.esc_html($pe['label']).' · '.self::money($pe['price']).') đang chờ thanh toán. <a href="'.esc_url(home_url('/quyen-loi-cua-toi/')).'">Xem hướng dẫn chuyển khoản →</a></p>';
  if($where==='listings'&&$bo>0)$h.='<p class="ndps-tip">Mở menu <b>⋯</b> trên tin đang hiển thị → <b>Đẩy tin 48 giờ</b> để đưa tin lên đầu trang tìm kiếm và trang chủ.</p>';
  return $h.'</section>';
 }
 /** Nhãn trạng thái thẻ gói trên bảng giá. */
 static function card_state($uid,$tier){
  $c=$uid?self::current($uid):null;if(!$c||!$c['tier'])return '';
  if($c['tier']===$tier)return 'current';
  return self::rank($tier)<self::rank($c['tier'])?'lower':'upgrade';
 }
 /* ---------- Sửa dữ liệu & cấp bù ---------- */
 /** Một lần: thành viên sáng lập đang dùng thử trước đây chưa được cấp lượt đẩy / làm mới của gói Chuyên nghiệp. */
 static function backfill(){
  if(get_option(self::FIX)||!class_exists('NDVN_Broker_Growth'))return;
  update_option(self::FIX,current_time('mysql'),false);
  global $wpdb;$p=NDVN_Broker_Growth::plans()['pro30'];
  foreach($wpdb->get_col("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='_ndvn_founder' AND meta_value IN ('trial','confirmed') LIMIT 500") as $u){
   $u=(int)$u;$end=(int)get_user_meta($u,'_nd_agent_expires',true);if($end<=time()||get_user_meta($u,'_ndvn_founder_grants',true)!=='')continue;
   self::founder_grant($u,$end,$p);
  }
 }
 static function founder_grant($u,$end,$p=null){
  $p=$p?:NDVN_Broker_Growth::plans()['pro30'];
  update_user_meta($u,'_nd_bc_credits',max(0,(int)get_user_meta($u,'_nd_bc_credits',true))+(int)$p['boosts']);
  if(class_exists('NhaDep_AI_Listing_Entitlements'))NhaDep_AI_Listing_Entitlements::grant_refreshes($u,(int)$p['refresh_credits'],$end);
  update_user_meta($u,'_ndvn_founder_grants',(int)get_user_meta($u,'_ndvn_founder_grants',true)+1);
 }
 /** Hằng ngày: sáng lập đã xác nhận được cấp lượt mỗi 30 ngày (tháng 2, tháng 3) như gói Chuyên nghiệp tháng. */
 static function founder_topup(){
  if(!class_exists('NDVN_Broker_Growth'))return;global $wpdb;
  foreach($wpdb->get_col("SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='_ndvn_founder' AND meta_value='confirmed' LIMIT 500") as $u){
   $u=(int)$u;$at=(int)get_user_meta($u,'_ndvn_founder_at',true);$end=(int)get_user_meta($u,'_nd_agent_expires',true);if(!$at||$end<=time())continue;
   $due=min(3,1+intdiv(time()-$at,30*DAY_IN_SECONDS));$got=(int)get_user_meta($u,'_ndvn_founder_grants',true);
   if($got<$due){self::founder_grant($u,$end);NDVN_Broker_Growth::notify($u,'Đã cộng lượt tháng mới','Gói Chuyên nghiệp sáng lập: +2 lượt đẩy tin và +20 lượt làm mới.',home_url('/tin-cua-toi/'));}
  }
 }
}
NDVN_Plan_Status::boot();
