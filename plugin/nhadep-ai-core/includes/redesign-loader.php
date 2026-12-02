<?php
/** Nạp các stylesheet thiết kế lại theo khu vực (assets/redesign-*.css), sau CSS của theme (priority 200). */
if(!defined('ABSPATH'))exit;
add_action('wp_enqueue_scripts',function(){
 $dir=dirname(__DIR__).'/assets/';
 foreach(glob($dir.'redesign-*.css')?:[] as $f){$h='ndvn-'.basename($f,'.css');wp_enqueue_style($h,plugins_url('../assets/'.basename($f),__FILE__),[],(string)filemtime($f));}
},210);
