<?php
/**
 * Thống kê hành vi khách (PostHog) – chỉ trang công khai.
 * - Không gắn cho quản trị viên/biên tập viên và trang Điều hành, để số liệu không lẫn thao tác nội bộ.
 * - Không nhận diện người dùng (không gửi tên, email, SĐT); số điện thoại trong dữ liệu gửi đi bị xóa trước khi gửi.
 * - Ô nhập liệu luôn bị che nếu sau này bật ghi lại thao tác.
 * Mã dự án PostHog là mã công khai (vốn nằm trong mã nguồn trang), có thể đổi bằng tùy chọn ndvn_posthog.
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Analytics{
 const OPT='ndvn_posthog';
 const KEY='phc_tBccthQMJT3HwP9nqjGiwCRxhNKUioUayzzwSHiCoaPM';
 const HOST='https://us.i.posthog.com';
 static function init(){add_action('wp_head',[__CLASS__,'head'],2);}
 static function o(){$o=get_option(self::OPT,[]);$o=is_array($o)?$o:[];return $o+['on'=>1,'key'=>self::KEY,'host'=>self::HOST];}
 static function enabled(){
  $o=self::o();
  if(empty($o['on'])||!preg_match('/^phc_[A-Za-z0-9]{20,}$/',(string)$o['key']))return false;
  if(is_admin()||wp_doing_ajax()||is_feed()||is_preview()||is_customize_preview())return false;
  if(current_user_can('edit_others_posts'))return false;
  $p=(string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
  if(preg_match('#^/(dieu-hanh|wp-login\.php|wp-admin)(/|$)#',$p))return false;
  return (bool)apply_filters('ndvn_analytics_enabled',true);
 }
 static function page(){
  if(is_singular('nd_property'))return ['nd_page'=>'tin','nd_listing'=>(int)get_queried_object_id()];
  if(is_front_page())return ['nd_page'=>'trang-chu'];
  if(is_post_type_archive('nd_property')||is_tax())return ['nd_page'=>'danh-sach'];
  if(is_search())return ['nd_page'=>'tim-kiem'];
  if(is_singular())return ['nd_page'=>get_post_type()];
  return ['nd_page'=>'khac'];
 }
 static function head(){
  if(!self::enabled())return;$o=self::o();
  $cfg=['api_host'=>$o['host'],'defaults'=>'2025-05-24','person_profiles'=>'identified_only','capture_pageview'=>'history_change','capture_pageleave'=>true,
   'disable_session_recording'=>true,'session_recording'=>['maskAllInputs'=>true,'maskTextSelector'=>'a[href^="tel:"],[data-phone],.nd-phone,.nd-contact'],'mask_all_element_attributes'=>false,'respect_dnt'=>true];
  $reg=['site'=>'nhadatvn.vn']+self::page()+['logged_in'=>is_user_logged_in()];
  ?>
<script>
!function(t,e){var o,n,p,r;e.__SV||(window.posthog=e,e._i=[],e.init=function(i,s,a){function g(t,e){var o=e.split(".");2==o.length&&(t=t[o[0]],e=o[1]),t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}}(p=t.createElement("script")).type="text/javascript",p.crossOrigin="anonymous",p.async=!0,p.src=s.api_host.replace(".i.posthog.com","-assets.i.posthog.com")+"/static/array.js",(r=t.getElementsByTagName("script")[0]).parentNode.insertBefore(p,r);var u=e;for(void 0!==a?u=e[a]=[]:a="posthog",u.people=u.people||[],u.toString=function(t){var e="posthog";return"posthog"!==a&&(e+="."+a),t||(e+=" (stub)"),e},u.people.toString=function(){return u.toString(1)+".people (stub)"},o="init capture register register_once register_for_session unregister unregister_for_session getFeatureFlag getFeatureFlagPayload isFeatureEnabled reloadFeatureFlags onFeatureFlags onSessionId identify setPersonProperties group resetGroups reset get_distinct_id get_session_id alias set_config startSessionRecording stopSessionRecording sessionRecordingStarted captureException get_property getSessionProperty opt_in_capturing opt_out_capturing has_opted_in_capturing has_opted_out_capturing debug".split(" "),n=0;n<o.length;n++)g(u,o[n]);e._i.push([i,s,a])},e.__SV=1)}(document,window.posthog||[]);
(function(){var PH=/(\+?84|0)[\s.\-]?\d(?:[\s.\-]?\d){7,9}/g;function clean(v,d){if(typeof v==='string')return v.replace(PH,'[sđt]');if(d>4||!v||typeof v!=='object')return v;for(var k in v)if(Object.prototype.hasOwnProperty.call(v,k))v[k]=clean(v[k],d+1);return v;}
var c=<?php echo wp_json_encode($cfg); ?>;c.before_send=function(ev){if(ev&&ev.properties)clean(ev.properties,0);return ev;};
c.loaded=function(ph){ph.register(<?php echo wp_json_encode($reg); ?>);};
posthog.init(<?php echo wp_json_encode((string)$o['key']); ?>,c);})();
</script>
<?php }
}
NDVN_Analytics::init();
