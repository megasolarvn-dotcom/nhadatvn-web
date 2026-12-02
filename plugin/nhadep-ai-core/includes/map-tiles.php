<?php
/** NHADATVN – dự phòng ảnh bản đồ.
 * Một số nhà mạng/thiết bị không tải được ảnh từ tile.openstreetmap.org. Khi trình duyệt không tải được
 * trong vài giây, bản đồ tự chuyển sang lấy ảnh qua chính nhadatvn.vn (có lưu đệm trên máy chủ 14 ngày,
 * giới hạn khu vực Việt Nam, gửi User-Agent/Referer đúng chính sách sử dụng của OpenStreetMap).
 */
if(!defined('ABSPATH'))exit;
final class NDVN_Map_Tiles{
 static function boot(){
  add_action('init',[__CLASS__,'serve'],1);
  add_action('wp_enqueue_scripts',[__CLASS__,'inline'],999);
  add_action('admin_enqueue_scripts',[__CLASS__,'inline'],999);
  add_action('wp_footer',[__CLASS__,'inline'],1);
 }
 private static $done=[];
 static function inline(){
  $proxy=home_url('/?ndvn-tile={z}/{x}/{y}');
  $js='(function(){if(!window.L||L.__ndvnTiles)return;L.__ndvnTiles=1;var P='.wp_json_encode($proxy).',orig=L.tileLayer;'
  .'L.tileLayer=function(url,opt){var layer=orig.call(L,url,opt);if(!/tile\.openstreetmap\.org/.test(url))return layer;'
  .'var ok=0,bad=0,sw=0;function swap(){if(sw)return;sw=1;layer.setUrl(P,false);}'
  .'try{if(sessionStorage.getItem("ndvn_tile_proxy")==="1")setTimeout(swap,0);}catch(e){}'
  .'layer.on("tileload",function(){ok++;});'
  .'layer.on("tileerror",function(){bad++;if(!ok&&bad>=2){try{sessionStorage.setItem("ndvn_tile_proxy","1");}catch(e){}swap();}});'
  .'layer.on("add",function(){setTimeout(function(){if(!ok&&!sw){try{sessionStorage.setItem("ndvn_tile_proxy","1");}catch(e){}swap();}},5000);});'
  .'return layer;};})();';
  foreach(['ndvn-map-leaflet','nd-leaflet'] as $h)if(empty(self::$done[$h])&&wp_script_is($h,'enqueued')&&!wp_script_is($h,'done')){wp_add_inline_script($h,$js,'after');self::$done[$h]=1;}
 }
 private static function tile_ll($z,$x,$y){$n=2**$z;$lng=$x/$n*360-180;$lat=rad2deg(atan(sinh(M_PI*(1-2*$y/$n))));return [$lat,$lng];}
 static function serve(){
  if(!isset($_GET['ndvn-tile']))return;
  if(!preg_match('~^(\d{1,2})/(\d{1,6})/(\d{1,6})$~',(string)$_GET['ndvn-tile'],$m)){status_header(400);exit;}
  $z=(int)$m[1];$x=(int)$m[2];$y=(int)$m[3];$n=2**$z;
  if($z>19||$x>=$n||$y>=$n){status_header(404);exit;}
  if($z>=7){ // chỉ phục vụ khu vực Việt Nam và lân cận
   [$la1,$lo1]=self::tile_ll($z,$x,$y);[$la2,$lo2]=self::tile_ll($z,$x+1,$y+1);
   if($lo2<100||$lo1>118||$la1<4||$la2>25){status_header(404);exit;}
  }
  $up=wp_upload_dir();$dir=$up['basedir'].'/ndvn-tiles/'.$z.'/'.$x;$file=$dir.'/'.$y.'.png';
  $fresh=is_readable($file)&&filemtime($file)>time()-14*DAY_IN_SECONDS;
  if(!$fresh){
   $r=wp_remote_get('https://tile.openstreetmap.org/'.$z.'/'.$x.'/'.$y.'.png',['timeout'=>12,'user-agent'=>'NHADATVN.VN map tile cache/1.0 (+'.home_url('/').')','headers'=>['Referer'=>home_url('/')]]);
   $code=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);$body=is_wp_error($r)?'':(string)wp_remote_retrieve_body($r);
   if($code===200&&strncmp($body,"\x89PNG",4)===0){wp_mkdir_p($dir);@file_put_contents($file,$body,LOCK_EX);}
   elseif(!is_readable($file)){status_header(502);header('Cache-Control: no-store');exit;}
  }
  nocache_headers();header_remove('Pragma');header_remove('Expires');
  header('Content-Type: image/png');header('Cache-Control: public, max-age=604800');header('Access-Control-Allow-Origin: *');
  header('Content-Length: '.filesize($file));readfile($file);exit;
 }
}
NDVN_Map_Tiles::boot();
