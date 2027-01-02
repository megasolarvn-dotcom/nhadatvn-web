<?php
// Fanpage lọc khu vực "Bà Rịa – Vũng Tàu cũ" (tin đăng + bài Tin tức). php tools/tests/fb_area.php /path/wp
define('WP_USE_THEMES',false);require $argv[1].'/wp-load.php';
$ok=function($c,$m){echo ($c?'PASS ':'FAIL ').$m."\n";};
$bak=get_option(NDVN_FB_Page::OPT);
add_filter('pre_http_request',function($pre,$a,$u){return strpos($u,'graph.facebook.com')!==false?['headers'=>[],'body'=>'{"id":"1_2"}','response'=>['code'=>200,'message'=>'OK'],'cookies'=>[]]:$pre;},10,3);
$term=function($name,$parent=0){$t=term_exists($name,'nd_location',$parent);if(!$t)$t=wp_insert_term($name,'nd_location',['parent'=>$parent]);return (int)(is_array($t)?$t['term_id']:$t);};
$hcm=get_term_by('slug','ho-chi-minh','nd_location');$hcm=$hcm?(int)$hcm->term_id:$term('Hồ Chí Minh');
$tl=$term('Phường Tam Long',$hcm);$bt=$term('Phường Bến Thành',$hcm);
$att=get_posts(['post_type'=>'attachment','numberposts'=>2,'fields'=>'ids','post_status'=>'inherit']);
$mk=function($title,$ward)use($att){$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>$title,'post_content'=>'Nhà thử nghiệm fb_area']);wp_set_object_terms($id,[$ward],'nd_location');update_post_meta($id,'_nd_price',3000000000);update_post_meta($id,'_nd_gallery',$att);if($att)set_post_thumbnail($id,$att[0]);return $id;};
$a=$mk('Nhà test Tam Long fb_area',$tl);$b=$mk('Nhà test Bến Thành fb_area',$bt);
$ok(count($att)>=2,'có 2 ảnh mẫu');
// migration: Trang tên "Nhà Đất Bà Rịa Vũng Tàu" tự chọn khu vực brvt
update_option(NDVN_FB_Page::OPT,['v'=>2,'pages'=>['111'=>['name'=>'Nhà Đất Bà Rịa Vũng Tàu','token'=>'T','auto'=>1,'per_day'=>3,'hour'=>0,'area'=>0,'news'=>1],'222'=>['name'=>'Nhà Đẹp Vũng Tàu','token'=>'T','auto'=>1,'per_day'=>3,'hour'=>0,'area'=>0,'news'=>1],'333'=>['name'=>'Nhà Đất Chính Chủ','token'=>'T','auto'=>1,'per_day'=>3,'hour'=>0,'area'=>0,'news'=>1]],'log'=>[]],false);
$o=NDVN_FB_Page::o();
$ok($o['pages']['111']['area']==='brvt'&&$o['pages']['222']['area']===0&&$o['pages']['333']['area']===0,'chỉ Trang "Nhà Đất Bà Rịa Vũng Tàu" được đặt khu vực BR-VT cũ');
$ok(in_array($tl,NDVN_FB_Page::brvt_terms(),true)&&!in_array($bt,NDVN_FB_Page::brvt_terms(),true),'Tam Long thuộc BR-VT cũ, Bến Thành thì không');
$p1=NDVN_FB_Page::pick('111',50);$ok(in_array($a,$p1,true)&&!in_array($b,$p1,true),'Trang BR-VT chỉ chọn tin BR-VT');
$p3=NDVN_FB_Page::pick('333',50);$ok(in_array($a,$p3,true)&&in_array($b,$p3,true),'Trang chung vẫn chọn mọi tin');
// news
$cat=class_exists('NDVN_News')?NDVN_News::CAT:'tin-tuc';$c=get_category_by_slug($cat);$cid=$c?$c->term_id:wp_insert_term('Tin tức','category',['slug'=>$cat])['term_id'];
$n1=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Phí chuyển đổi đất TOD tại TP.HCM fb_area','post_category'=>[$cid]]);
$ok(NDVN_FB_Page::news_fits('111',$n1)===false&&NDVN_FB_Page::news_fits('333',$n1)===true,'bài tin TP.HCM không lên Trang BR-VT, vẫn lên Trang chung');
$n2=wp_insert_post(['post_type'=>'post','post_status'=>'publish','post_title'=>'Giá đất Bà Rịa năm 2027 fb_area','post_category'=>[$cid]]);
$ok(NDVN_FB_Page::news_fits('111',$n2)===true,'bài tin Bà Rịa lên Trang BR-VT');
$np=NDVN_FB_Page::news_pick('111');$ok($np===$n2||($np&&NDVN_FB_Page::news_fits('111',$np)),'news_pick Trang BR-VT chọn bài đúng vùng');
$st=NDVN_FB_Page::agent_status();$pg=array_values(array_filter($st['pages'],function($x){return $x['id']==='111';}))[0];
$ok($pg['area']==='brvt'&&$pg['area_name']==='Bà Rịa – Vũng Tàu cũ','fb-status báo khu vực cho trợ lý');
wp_set_current_user(get_users(['role'=>'administrator','number'=>1,'fields'=>'ID'])[0]);ob_start();NDVN_FB_Page::tab();$h=ob_get_clean();
$ok(preg_match('/<option value="brvt" selected/',$h)===1,'Điều hành → Fanpage có lựa chọn BR-VT cũ (đang chọn)');
$ok(NDVN_FB_Page::area_val('brvt')==='brvt'&&NDVN_FB_Page::area_val('abc')===0&&NDVN_FB_Page::area_val((string)$tl)===$tl,'lưu giá trị khu vực an toàn');
$r=NDVN_Agent_API::listings(new WP_REST_Request('GET','/x'));$L=array_column($r['listings'],null,'id');
$ok(!empty($L[$a]['brvt'])&&empty($L[$b]['brvt'])&&strpos((string)$L[$a]['image'],'http')===0,'listings có cờ brvt + ảnh');
foreach([$a,$b,$n1,$n2] as $x)wp_delete_post($x,true);
update_option(NDVN_FB_Page::OPT,$bak,false);
