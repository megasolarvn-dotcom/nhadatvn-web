<?php
/**
 * 3.21 Ký gửi (consignment / co-brokerage) management.
 * Defaults: direct from owner 2% (NHADATVN keeps 2%); via another broker 2% total, 1% each side.
 * Listing shows NHADATVN hotline; owner/broker data stays internal (quick-intake private fields).
 */
if (!defined('ABSPATH')) exit;
final class NDVN_Consign {
 const META='_ndvn_kg';
 const STAGES=['open'=>'Đang bán','lead'=>'Có khách quan tâm','viewing'=>'Đã dẫn xem','deposit'=>'Đã đặt cọc','sold'=>'Đã bán – chờ nhận HH','paid'=>'Đã nhận hoa hồng','cancelled'=>'Ngưng ký gửi'];
 const CONTRACT=['none'=>'Chưa có thỏa thuận','verbal'=>'Đồng ý qua Zalo/điện thoại','signed'=>'Đã ký văn bản'];

 static function boot(){
  add_filter('ndvn_ops_tabs',function($t){$t['consign']='Ký gửi';return $t;});
  add_filter('ndvn_ops_allowed',function($a){$a['consign']=self::staff();return $a;});
  add_filter('ndvn_ops_symbols',function($s){$s['consign']='portfolio';return $s;});
  add_action('ndvn_ops_tab_consign',[__CLASS__,'tab']);
  add_action('admin_post_ndvn_kg_save',[__CLASS__,'save']);
  add_action('ndvn_property_share',[__CLASS__,'badge'],5,1);
  add_action('nd_entitlements_daily',[__CLASS__,'reminders'],30);
 }
 static function staff(){return current_user_can('manage_options')||(class_exists('NhaDep_AI_Operations')&&NhaDep_AI_Operations::can('nd_review_listings'));}
 static function get($id){$k=get_post_meta((int)$id,self::META,true);return is_array($k)?$k:null;}
 static function active($k){return $k&&!in_array($k['stage']??'open',['sold','paid','cancelled'],true);}
 static function defaults($source){return $source==='broker'?['rate'=>2.0,'ours'=>1.0]:['rate'=>2.0,'ours'=>2.0];}
 static function money($v){$v=(float)$v;if($v>=1e9)return rtrim(rtrim(number_format($v/1e9,2,',','.'),'0'),',').' tỷ';if($v>=1e6)return rtrim(rtrim(number_format($v/1e6,1,',','.'),'0'),',').' triệu';return number_format($v,0,',','.').'đ';}
 static function base_price($id,$k){$p=(float)($k['deal_price']??0);return $p>0?$p:(float)get_post_meta($id,'_nd_price',true);}
 static function expected($id,$k){return self::base_price($id,$k)*((float)($k['ours']??0))/100;}
 static function leads($id){$q=new WP_Query(['post_type'=>'nd_lead','post_status'=>'any','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_property','value'=>(int)$id]]]);$a=new WP_Query(['post_type'=>'nd_lead','post_status'=>'any','posts_per_page'=>1,'fields'=>'ids','meta_query'=>[['key'=>'_nd_property','value'=>(int)$id],['key'=>'_nd_appointment_at','value'=>'','compare'=>'!=']]]);
  $chat=class_exists('NDVN_Buyer_Tools')?count(get_posts(['post_type'=>NDVN_Buyer_Tools::THREAD,'post_status'=>'private','numberposts'=>-1,'fields'=>'ids','meta_key'=>'_listing','meta_value'=>(int)$id])):0;
  return ['leads'=>(int)$q->found_posts+$chat,'appts'=>(int)$a->found_posts];}

 /** Public trust badge next to the share button. */
 static function badge($id){$k=self::get($id);if(!self::active($k))return;echo '<span class="ndkg-badge" title="NHADATVN nhận ký gửi trực tiếp, đã kiểm tra thông tin với chủ nhà/môi giới nguồn">✓ Ký gửi NHADATVN</span><style>.ndkg-badge{display:inline-flex;align-items:center;background:#fff7ed;color:#b54708;border:1px solid #fed7aa;border-radius:999px;padding:7px 12px;font-weight:700;font-size:13.5px}</style>';}

 static function save(){
  if(!self::staff()||!check_admin_referer('ndvn_kg','_ndkg'))wp_die('Không có quyền.',403);
  $base=NhaDep_AI_Operations::page_url('consign');$raw=trim((string)wp_unslash($_POST['listing']??''));
  $id=absint($raw);if(!$id&&$raw!=='')$id=url_to_postid(esc_url_raw($raw));
  if(!$id||get_post_type($id)!=='nd_property'){wp_safe_redirect(add_query_arg('ndkg','nolisting',$base));exit;}
  if(!empty($_POST['remove'])){delete_post_meta($id,self::META);wp_safe_redirect(add_query_arg('ndkg','removed',$base));exit;}
  $old=self::get($id)?:[];$src=($_POST['source']??'owner')==='broker'?'broker':'owner';$d=self::defaults($src);
  $num=function($k,$def,$max){$v=isset($_POST[$k])?str_replace(',','.',trim((string)wp_unslash($_POST[$k]))):'';return $v===''?$def:max(0,min($max,(float)$v));};
  $stage=sanitize_key($_POST['stage']??($old['stage']??'open'));if(!isset(self::STAGES[$stage]))$stage='open';
  $contract=sanitize_key($_POST['contract']??($old['contract']??'none'));if(!isset(self::CONTRACT[$contract]))$contract='none';
  $price_in=trim((string)wp_unslash($_POST['deal_price']??''));$deal=$price_in===''?0:(function_exists('nd24_price_vnd')?(float)nd24_price_vnd($price_in):(float)$price_in);
  $rec_in=trim((string)wp_unslash($_POST['received']??''));$rec=$rec_in===''?(float)($old['received']??0):(function_exists('nd24_price_vnd')?(float)nd24_price_vnd($rec_in):(float)$rec_in);
  $k=array_merge($old,[
   'source'=>$src,'src_name'=>mb_substr(sanitize_text_field(wp_unslash($_POST['src_name']??'')),0,100),'src_phone'=>mb_substr(preg_replace('/[^\d+]/','',(string)wp_unslash($_POST['src_phone']??'')),0,15),
   'rate'=>$num('rate',$d['rate'],10),'ours'=>$num('ours',$d['ours'],10),'contract'=>$contract,'contract_note'=>mb_substr(sanitize_text_field(wp_unslash($_POST['contract_note']??'')),0,300),
   'until'=>($u=strtotime(sanitize_text_field(wp_unslash($_POST['until']??''))))?$u:($old['until']??time()+90*DAY_IN_SECONDS),
   'stage'=>$stage,'deal_price'=>$deal>0?$deal:0,'received'=>max(0,$rec),'received_at'=>($rec>0&&$rec!=(float)($old['received']??0))?time():($old['received_at']??0),'by'=>$old['by']??get_current_user_id(),'at'=>$old['at']??time(),'updated'=>time()]);
  if(($old['stage']??'')!==$stage){$k['log'][]=['at'=>time(),'by'=>get_current_user_id(),'stage'=>$stage];$k['log']=array_slice($k['log'],-30);}
  $note=trim(sanitize_text_field(wp_unslash($_POST['note']??'')));if($note!==''){$k['notes'][]=['at'=>time(),'by'=>get_current_user_id(),'t'=>mb_substr($note,0,500)];$k['notes']=array_slice($k['notes'],-30);}
  if($k['src_name']===''&&!$old){$k['src_name']=(string)get_post_meta($id,'_nd_private_owner_name',true);}
  if($k['src_phone']===''&&!$old){$k['src_phone']=(string)get_post_meta($id,'_nd_private_owner_phone',true);}
  update_post_meta($id,self::META,$k);
  // Consigned listings show the NHADATVN hotline.
  if(class_exists('NhaDep_AI_Quick_Intake')&&self::active($k))update_post_meta($id,'_nd_phone',NhaDep_AI_Quick_Intake::public_phone());
  wp_safe_redirect(add_query_arg('ndkg','saved',$base).'#kg-'.$id);exit;
 }

 /** Mark a freshly entered listing as consignment with defaults (used by quick intake). */
 static function mark($id,$source){$source=$source==='broker'?'broker':'owner';$d=self::defaults($source);if(self::get($id))return;
  update_post_meta($id,self::META,['source'=>$source,'src_name'=>(string)get_post_meta($id,'_nd_private_owner_name',true),'src_phone'=>(string)get_post_meta($id,'_nd_private_owner_phone',true),'rate'=>$d['rate'],'ours'=>$d['ours'],'contract'=>'none','contract_note'=>'','until'=>time()+90*DAY_IN_SECONDS,'stage'=>'open','deal_price'=>0,'received'=>0,'by'=>get_current_user_id(),'at'=>time(),'updated'=>time()]);
  if(class_exists('NhaDep_AI_Quick_Intake'))update_post_meta($id,'_nd_phone',NhaDep_AI_Quick_Intake::public_phone());}
 /** Text to send the owner/broker over Zalo to confirm the arrangement. */
 static function agreement($id,$k){
  $p=self::base_price($id,$k);
  return 'THỎA THUẬN KÝ GỬI / HỢP TÁC MÔI GIỚI – NHADATVN.VN'
   ."\nBất động sản: ".get_the_title($id)
   ."\nGiá chào: ".self::money($p)
   ."\nBên ký gửi: ".($k['src_name']?:'…').' – '.($k['src_phone']?:'…').($k['source']==='broker'?' (môi giới)':' (chủ nhà)')
   ."\nPhí môi giới: ".rtrim(rtrim(number_format($k['rate'],2,',',''),'0'),',').'% giá bán thực tế'.($k['source']==='broker'?', chia mỗi bên '.rtrim(rtrim(number_format($k['ours'],2,',',''),'0'),',').'%':'').', thanh toán khi giao dịch hoàn tất (ký hợp đồng mua bán/công chứng).'
   ."\nThời hạn ký gửi: đến ".wp_date('d/m/Y',(int)$k['until'])
   ."\nNHADATVN.VN đăng tin, nhận khách, dẫn xem. Bên ký gửi cung cấp thông tin trung thực, báo ngay khi đã bán hoặc đổi giá."
   ."\nNếu đồng ý, anh/chị vui lòng trả lời: “Tôi đồng ý”.";
 }

 static function tab(){
  if(!self::staff())return;$b=admin_url('admin-post.php');
  $f=sanitize_key($_GET['ndkg']??'');$msg=['saved'=>'Đã lưu.','removed'=>'Đã bỏ khỏi danh sách ký gửi.','nolisting'=>'Không tìm thấy tin – nhập mã tin (#) hoặc dán link tin.'][$f]??'';
  $ids=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending','draft','private'],'posts_per_page'=>300,'fields'=>'ids','meta_key'=>self::META,'no_found_rows'=>true]);
  $rows=[];$kpi=['active'=>0,'leads'=>0,'appts'=>0,'expected'=>0,'pipeline'=>0,'received_m'=>0,'expiring'=>0];$m0=strtotime(wp_date('Y-m-01'));
  foreach($ids as $id){$k=self::get($id);if(!$k)continue;$l=self::leads($id);$exp=self::expected($id,$k);$act=self::active($k);
   if($act){$kpi['active']++;$kpi['leads']+=$l['leads'];$kpi['appts']+=$l['appts'];$kpi['expected']+=$exp;if(in_array($k['stage'],['deposit'],true))$kpi['pipeline']+=$exp;if((int)$k['until']<time()+7*DAY_IN_SECONDS)$kpi['expiring']++;}
   if($k['stage']==='sold')$kpi['pipeline']+=$exp;
   if((int)($k['received_at']??0)>=$m0)$kpi['received_m']+=(float)$k['received'];
   $rows[]=[$id,$k,$l,$exp,$act];}
  usort($rows,function($a,$b){return [(int)!$a[4],(int)$a[1]['until']]<=>[(int)!$b[4],(int)$b[1]['until']];});
  echo self::css().'<div class="nd-ops-panel ndkg">'.($msg?'<p class="ndkg-flash">'.esc_html($msg).'</p>':'').'<h3>🏷️ Quản lý ký gửi</h3>';
  echo '<div class="ndkg-kpi"><div><b>'.$kpi['active'].'</b><small>căn đang ký gửi</small></div><div><b>'.$kpi['leads'].'</b><small>khách hỏi</small></div><div><b>'.$kpi['appts'].'</b><small>lịch hẹn xem</small></div><div class="is-money"><b>'.esc_html(self::money($kpi['expected'])).'</b><small>HH dự kiến (đang bán)</small></div><div class="is-money"><b>'.esc_html(self::money($kpi['pipeline'])).'</b><small>HH sắp về (đã cọc/đã bán)</small></div><div><b>'.esc_html(self::money($kpi['received_m'])).'</b><small>đã nhận tháng này</small></div></div>';
  if($kpi['expiring'])echo '<p class="ndkg-warn">⏰ '.$kpi['expiring'].' căn sắp hết hạn ký gửi trong 7 ngày – gọi chủ gia hạn.</p>';
  // add form
  echo '<details class="ndkg-add"'.($rows?'':' open').'><summary>+ Thêm căn ký gửi</summary>'.self::form(0,null).'</details>';
  // recent staff listings not yet consigned
  $cand=get_posts(['post_type'=>'nd_property','post_status'=>['publish','pending'],'posts_per_page'=>8,'fields'=>'ids','meta_query'=>[['key'=>'_nd_intake_by','compare'=>'EXISTS'],['key'=>self::META,'compare'=>'NOT EXISTS'],['key'=>'_ndvn_posted_for','compare'=>'NOT EXISTS']]]);
  if($cand){echo '<p class="ndkg-sub">Tin nhân viên vừa nhập, chưa đánh dấu ký gửi:</p><ul class="ndkg-cand">';foreach($cand as $c)echo '<li><a href="'.esc_url(get_permalink($c)).'" target="_blank">#'.(int)$c.' '.esc_html(get_the_title($c)).'</a><form method="post" action="'.esc_url($b).'"><input type="hidden" name="action" value="ndvn_kg_save"><input type="hidden" name="listing" value="'.(int)$c.'"><input type="hidden" name="source" value="owner">'.wp_nonce_field('ndvn_kg','_ndkg',true,false).'<button>Ký gửi (chủ nhà 2%)</button><button name="source" value="broker">Qua MG (1%+1%)</button></form></li>';echo '</ul>';}
  echo '</div>';
  if(!$rows)return;
  echo '<div class="nd-ops-panel ndkg"><ul class="ndkg-list">';
  foreach($rows as [$id,$k,$l,$exp,$act]){
   $days=(int)ceil(((int)$k['until']-time())/DAY_IN_SECONDS);
   echo '<li id="kg-'.(int)$id.'" class="ndkg-item is-'.esc_attr($k['stage']).'"><div class="ndkg-top"><a href="'.esc_url(get_permalink($id)).'" target="_blank"><b>'.esc_html(get_the_title($id)).'</b></a><span class="ndkg-stage">'.esc_html(self::STAGES[$k['stage']]).'</span></div>'
    .'<div class="ndkg-meta">#'.(int)$id.' · '.esc_html(self::money(self::base_price($id,$k))).' · '.($k['source']==='broker'?'Qua MG ':'Chủ nhà ').esc_html($k['src_name']).' '.($k['src_phone']?'<a href="tel:'.esc_attr($k['src_phone']).'">'.esc_html($k['src_phone']).'</a>':'').'</div>'
    .'<div class="ndkg-nums"><span>👥 '.$l['leads'].' khách</span><span>📅 '.$l['appts'].' lịch xem</span><span>💰 HH '.esc_html(rtrim(rtrim(number_format($k['ours'],2,',',''),'0'),',')).'% ≈ <b>'.esc_html(self::money($exp)).'</b></span>'.($k['received']>0?'<span>✓ đã nhận '.esc_html(self::money($k['received'])).'</span>':'').'<span class="'.($k['contract']==='none'?'is-bad':'').'">📝 '.esc_html(self::CONTRACT[$k['contract']]).'</span>'.($act?'<span class="'.($days<=7?'is-bad':'').'">⏳ còn '.max(0,$days).' ngày</span>':'').'</div>'
    .'<details><summary>Cập nhật / thỏa thuận</summary>'.self::form($id,$k)
    .'<div class="ndkg-agree"><small>Thỏa thuận gửi qua Zalo cho bên ký gửi:</small><textarea readonly rows="7">'.esc_textarea(self::agreement($id,$k)).'</textarea>'.($k['src_phone']?'<a class="ndkg-zalo" href="'.esc_url('https://zalo.me/'.preg_replace('/^\+84/','0',$k['src_phone'])).'" target="_blank" rel="noopener" data-copy>Chép & mở Zalo</a>':'').'</div>';
   if(!empty($k['notes'])){echo '<ul class="ndkg-notes">';foreach(array_reverse($k['notes']) as $n)echo '<li><small>'.esc_html(wp_date('d/m H:i',(int)$n['at'])).'</small> '.esc_html($n['t']).'</li>';echo '</ul>';}
   echo '</details></li>';}
  echo '</ul></div><script>document.addEventListener("click",function(e){var a=e.target.closest("[data-copy]");if(!a)return;var t=a.parentNode.querySelector("textarea");if(t){try{navigator.clipboard.writeText(t.value)}catch(x){t.select();document.execCommand("copy")}}});</script>';
 }
 static function form($id,$k){
  $k=$k?:['source'=>'owner','src_name'=>'','src_phone'=>'','rate'=>2,'ours'=>2,'contract'=>'none','contract_note'=>'','until'=>time()+90*DAY_IN_SECONDS,'stage'=>'open','deal_price'=>0,'received'=>0];
  $o='<form class="ndkg-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ndvn_kg_save">'.wp_nonce_field('ndvn_kg','_ndkg',true,false);
  $o.=$id?'<input type="hidden" name="listing" value="'.(int)$id.'">':'<label class="w">Mã tin (#) hoặc link tin<input name="listing" required placeholder="VD: 362 hoặc https://nhadatvn.vn/nha-dat/…"></label>';
  $o.='<label>Nguồn<select name="source" data-kg-src><option value="owner"'.selected($k['source'],'owner',false).'>Chủ nhà trực tiếp (2%)</option><option value="broker"'.selected($k['source'],'broker',false).'>Qua môi giới (1% + 1%)</option></select></label>';
  $o.='<label>Tên chủ/MG<input name="src_name" value="'.esc_attr($k['src_name']).'" placeholder="Tự lấy từ tin nếu trống"></label><label>SĐT<input name="src_phone" inputmode="tel" value="'.esc_attr($k['src_phone']).'"></label>';
  $o.='<label>Tổng phí MG (%)<input name="rate" inputmode="decimal" value="'.esc_attr($k['rate']).'" data-kg-rate></label><label>NHADATVN hưởng (%)<input name="ours" inputmode="decimal" value="'.esc_attr($k['ours']).'" data-kg-ours></label>';
  $o.='<label>Thỏa thuận<select name="contract">';foreach(self::CONTRACT as $v=>$l)$o.='<option value="'.$v.'"'.selected($k['contract'],$v,false).'>'.$l.'</option>';$o.='</select></label><label>Bằng chứng / ghi chú thỏa thuận<input name="contract_note" value="'.esc_attr($k['contract_note']).'" placeholder="VD: Zalo 02/12 chủ nhắn “Tôi đồng ý”"></label>';
  $o.='<label>Hạn ký gửi<input type="date" name="until" value="'.esc_attr(wp_date('Y-m-d',(int)$k['until'])).'"></label><label>Trạng thái<select name="stage">';foreach(self::STAGES as $v=>$l)$o.='<option value="'.$v.'"'.selected($k['stage'],$v,false).'>'.$l.'</option>';$o.='</select></label>';
  if($id)$o.='<label>Giá chốt thực tế<input name="deal_price" value="'.($k['deal_price']>0?esc_attr(self::money($k['deal_price'])):'').'" placeholder="Bỏ trống = giá tin"></label><label>Hoa hồng đã nhận<input name="received" value="'.($k['received']>0?esc_attr(self::money($k['received'])):'').'" placeholder="VD: 40 triệu"></label><label class="w">Ghi chú mới<input name="note" placeholder="VD: khách anh Tuấn hẹn xem 15h thứ 7"></label>';
  $o.='<div class="w ndkg-btns"><button class="ndvn-app-primary">'.($id?'Lưu':'Thêm ký gửi').'</button>'.($id?'<button name="remove" value="1" class="is-del" onclick="return confirm(\'Bỏ căn này khỏi ký gửi?\')">Bỏ ký gửi</button>':'').'</div></form>';
  return $o.'<script>(function(){var f=document.currentScript.previousElementSibling;var s=f.querySelector("[data-kg-src]");if(s)s.addEventListener("change",function(){f.querySelector("[data-kg-rate]").value=2;f.querySelector("[data-kg-ours]").value=s.value==="broker"?1:2;});})();</script>';
 }
 /** Daily: warn staff about consignments expiring within 7 days. */
 static function reminders(){
  if(!class_exists('NhaDep_AI_Notifications'))return;$ids=get_posts(['post_type'=>'nd_property','post_status'=>'any','posts_per_page'=>300,'fields'=>'ids','meta_key'=>self::META]);$soon=[];
  foreach($ids as $id){$k=self::get($id);if(self::active($k)&&(int)$k['until']<time()+7*DAY_IN_SECONDS&&empty($k['warned'.wp_date('Ymd',(int)$k['until'])])){$soon[]=$id;$k['warned'.wp_date('Ymd',(int)$k['until'])]=1;update_post_meta($id,self::META,$k);}}
  if(!$soon)return;foreach(get_users(['role'=>'administrator','fields'=>'ID']) as $a)NhaDep_AI_Notifications::add((int)$a,'crm','⏰ '.count($soon).' căn ký gửi sắp hết hạn','“'.get_the_title($soon[0]).'”'.(count($soon)>1?' và '.(count($soon)-1).' căn khác':'').' – gọi chủ nhà/môi giới để gia hạn.',NhaDep_AI_Operations::page_url('consign'));
 }
 static function css(){return '<style>.ndkg-kpi{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:10px 0}.ndkg-kpi div{background:#f4f8f7;border-radius:12px;padding:10px}.ndkg-kpi b{display:block;font-size:20px;color:#0f3d3e}.ndkg-kpi .is-money b{color:#b54708}.ndkg-kpi small{color:#667;font-size:12px}.ndkg-flash{background:#e8f5f1;color:#0f5c4d;border-radius:10px;padding:8px 12px;font-weight:600}.ndkg-warn{background:#fff7ed;color:#b54708;border-radius:10px;padding:8px 12px}.ndkg-sub{color:#5b6b6b;font-size:14px}.ndkg-list,.ndkg-cand,.ndkg-notes{list-style:none;margin:0;padding:0}.ndkg-item{border-top:1px solid #e6eeec;padding:12px 0}.ndkg-top{display:flex;justify-content:space-between;gap:8px;align-items:flex-start}.ndkg-top a{color:#0f3d3e;text-decoration:none}.ndkg-stage{background:#e8f5f1;color:#0f5c4d;border-radius:999px;padding:3px 10px;font-size:12.5px;font-weight:700;white-space:nowrap}.is-deposit .ndkg-stage,.is-sold .ndkg-stage{background:#fff4ec;color:#b54708}.is-cancelled{opacity:.6}.ndkg-meta{color:#667;font-size:13px;margin:4px 0}.ndkg-nums{display:flex;flex-wrap:wrap;gap:6px}.ndkg-nums span{background:#f4f8f7;border-radius:999px;padding:3px 9px;font-size:12.5px}.ndkg-nums .is-bad{background:#fdecec;color:#b42318}.ndkg-item details{margin-top:6px}.ndkg-item summary,.ndkg-add summary{cursor:pointer;color:#0f766e;font-weight:600}.ndkg-form{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:8px 0}.ndkg-form label{display:flex;flex-direction:column;font-size:13px;color:#445}.ndkg-form .w{grid-column:1/-1}.ndkg-btns{display:flex;gap:8px}.ndkg-btns .is-del{background:#fff;color:#b42318;border:1px solid #e5b4b4;border-radius:10px;padding:8px 12px}.ndkg-agree textarea{width:100%;font-size:12.5px}.ndkg-zalo{display:inline-block;margin-top:6px;background:#0068ff;color:#fff!important;border-radius:999px;padding:7px 14px;font-weight:700;text-decoration:none}.ndkg-cand li{display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap;border-top:1px solid #eef3f2;padding:6px 0;font-size:14px}.ndkg-cand form{display:flex;gap:4px}.ndkg-cand button{border:1px solid #0f766e!important;background:#fff!important;color:#0f766e!important;border-radius:999px!important;padding:5px 10px!important;font-size:12.5px!important;font-weight:700;cursor:pointer;min-height:0!important;width:auto!important}@media(min-width:800px){.ndkg-kpi{grid-template-columns:repeat(6,1fr)}}</style>';}
}
NDVN_Consign::boot();
