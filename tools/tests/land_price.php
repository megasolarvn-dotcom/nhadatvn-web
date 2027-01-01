<?php
// Bảng giá đất: nạp dữ liệu gốc, tính vị trí, ẩn dòng bất thường, trang/SEO/sitemap, ô giá trên tin, nhập CSV nháp. php tools/tests/land_price.php /duong/dan/wordpress
define('WP_USE_THEMES',false);require rtrim($argv[1],'/').'/wp-load.php';
$ok=0;$bad=0;function t($n,$c){global $ok,$bad;echo ($c?'PASS':'FAIL')." $n\n";$c?$ok++:$bad++;}
global $wpdb;$T=NDVN_Land_Price::table();
delete_option('ndvn_lp_ver');NDVN_Land_Price::maybe_install();
$sets=get_option(NDVN_Land_Price::OPT_SETS,[]);$k='hcm-nq87-2025-pl4';
t('nạp bộ dữ liệu NQ 87/2025 (TP.HCM – BR-VT cũ)',!empty($sets[$k])&&$sets[$k]['doc']==='Nghị quyết số 87/2025/NQ-HĐND'&&(int)$sets[$k]['rows']>1900);
t('TP.HCM đủ 168 phường/xã/đặc khu (TP.HCM cũ + Bình Dương cũ + BR-VT cũ)',count(NDVN_Land_Price::wards('ho-chi-minh'))===168&&!empty($sets['hcm-nq87-2025-pl2'])&&!empty($sets['hcm-nq87-2025-pl3']));
$dk=$wpdb->get_row("SELECT * FROM $T WHERE ds='hcm-nq87-2025-pl2' AND ward_slug='phuong-sai-gon' AND slug='dong-khoi'");t('Đồng Khởi (P. Sài Gòn) có giá, ghi trang công báo',$dk&&(int)$dk->p_o>100000&&(int)$dk->ok===1&&(int)$dk->page>0);
$lq=$wpdb->get_results("SELECT * FROM $T WHERE ward_slug='phuong-thoi-an' AND slug='le-quang-hoa' ORDER BY sub");t('một Stt nhiều đoạn được tách đúng (Lê Quang Hòa: 33.700 / 25.000)',count($lq)===2&&(int)$lq[0]->p_o===33700&&(int)$lq[1]->p_o===25000&&$lq[1]->seg_from==='Cầu Sắt Sập');
t('sửa tên phường in khác trong công báo (Xuân Thái Sơn → Xuân Thới Sơn, Phú Bình Mỹ → Bình Mỹ)',!array_diff(['xa-xuan-thoi-son','xa-binh-my'],array_column(NDVN_Land_Price::wards('ho-chi-minh'),'ward_slug')));
$du=$wpdb->get_row("SELECT * FROM $T WHERE ward_slug='phuong-tan-hoa' AND slug='duy-tan'");t('dòng văn bản ghi bất thường (Duy Tân 60.800 < TMDV 77.000) đang ẩn',$du&&(int)$du->ok===0);
t('phường nằm vắt qua 2 số công báo vẫn đủ (Cát Lái)',in_array('phuong-cat-lai',array_column(NDVN_Land_Price::wards('ho-chi-minh'),'ward_slug'),true));

$hl=$wpdb->get_row("SELECT * FROM $T WHERE ds='$k' AND ward_slug='phuong-vung-tau' AND slug='ha-long'");
t('Hạ Long (P. Vũng Tàu) đúng văn bản: 146.310 / 87.786 / 73.155',$hl&&(int)$hl->p_o===146310&&(int)$hl->p_tm===87786&&(int)$hl->p_sx===73155&&(int)$hl->page>0);
$tt=$wpdb->get_row("SELECT * FROM $T WHERE ds='$k' AND ward_slug='phuong-tam-thang' AND stt=4");
t('dòng bất thường trong văn bản (Tam Thắng dòng 4) đang ẩn chờ đối chiếu',$tt&&(int)$tt->ok===0);
$nop=(int)$wpdb->get_var("SELECT COUNT(*) FROM $T WHERE ds='$k' AND ok=1 AND (p_o=0 OR p_tm=0 OR p_sx=0)");
t('không hiện dòng thiếu giá',$nop===0);
t('không còn lỗi chữ TRÀN/QUÔC',!(int)$wpdb->get_var("SELECT COUNT(*) FROM $T WHERE BINARY name LIKE BINARY '%Tràn %' OR BINARY seg_from LIKE BINARY '%Quôc%' OR BINARY seg_to LIKE BINARY '%Quôc%'"));
t('tiền tệ: 146.310 nghìn → "146 tr", 405 → "405 nghìn"',NDVN_Land_Price::money(146310)==='146 tr'&&NDVN_Land_Price::money(405)==='405 nghìn'&&NDVN_Land_Price::money(2149)==='2,15 tr');
t('slug đường: "Đường 30/4" giữ chữ đường, "Đường Bình Giã" bỏ',NDVN_Land_Price::street_slug('Đường 30/4')==='duong-30-4'&&NDVN_Land_Price::street_slug('Đường Bình Giã')==='binh-gia');
t('dòng mô tả chung không có trang riêng',!NDVN_Land_Price::street_page(['name'=>'Các tuyến đường còn lại đã láng nhựa'])&&NDVN_Land_Price::street_page(['name'=>'Hạ Long']));
$s=NDVN_Land_Price::search('ha long');t('tìm "ha long" (không dấu) ra Hạ Long',$s&&$s[0]->name==='Hạ Long');
$sm=NDVN_Land_Price::smart('Tam Long, đường tỉnh lộ 52, tphcm, hẻm 48');t('gõ tự nhiên "hẻm 48 tỉnh lộ 52 Tam Long" → Tỉnh lộ 52 ở Tam Long, nhận biết hẻm',$sm['alley']==='48'&&($sm['ward']['ward_slug']??'')==='phuong-tam-long'&&$sm['rows']&&$sm['rows'][0]->slug==='tinh-lo-52'&&count(array_unique(array_column($sm['rows'],'ward_slug')))===1);
$sm=NDVN_Land_Price::smart('tl52 tam long');t('viết tắt "tl52" = tỉnh lộ 52',$sm['rows']&&$sm['rows'][0]->slug==='tinh-lo-52'&&$sm['alley']===null);
$sm=NDVN_Land_Price::smart('123 Hạ Long');t('bỏ số nhà ở đầu, xếp đúng đường Hạ Long lên trước',$sm['rows']&&$sm['rows'][0]->name==='Hạ Long');
$sm=NDVN_Land_Price::smart('đường 48 tam long');$h=(function($sm){$m=new ReflectionMethod('NDVN_Land_Price','results');$m->setAccessible(true);return $m->invoke(null,$sm['rows'],'x',$sm);})($sm);t('đường không có trong bảng → chỉ về bảng giá phường',strpos($h,'phuong-tam-long')!==false);
$sm=NDVN_Land_Price::smart('hẻm 48 tỉnh lộ 52 tam long');$h=(function($sm){$m=new ReflectionMethod('NDVN_Land_Price','results');$m->setAccessible(true);return $m->invoke(null,$sm['rows'],'x',$sm);})($sm);t('kết quả hẻm có hướng dẫn vị trí 2–4 + giá hẻm + link ?vt=2',strpos($h,'Nhà trong hẻm 48')!==false&&strpos($h,'Hẻm ≥5m 3,9 tr')!==false&&strpos($h,'vt=2')!==false);
// Cần Thơ (NQ 41/2025): quy tắc vị trí riêng, hẻm có tên riêng
$C='ct-nq41-2025';$sets=get_option(NDVN_Land_Price::OPT_SETS,[]);
t('nạp bảng giá Cần Thơ NQ 41/2025, đủ 103 phường/xã',!empty($sets[$C])&&$sets[$C]['doc']==='Nghị quyết số 41/2025/NQ-HĐND'&&count(NDVN_Land_Price::wards('can-tho'))===103);
$hb=$wpdb->get_row("SELECT * FROM $T WHERE ds='$C' AND ward_slug='phuong-ninh-kieu' AND slug='hoa-binh'");
t('Cần Thơ: đường Hòa Bình (P. Ninh Kiều) đúng văn bản 177.800 / 142.240 / 124.460',$hb&&(int)$hb->p_o===177800&&(int)$hb->p_tm===142240&&(int)$hb->p_sx===124460&&(int)$hb->ok===1);
t('Cần Thơ: không hiện dòng thiếu giá thương mại/sản xuất',!(int)$wpdb->get_var("SELECT COUNT(*) FROM $T WHERE ds='$C' AND ok=1 AND (p_o=0 OR p_tm=0 OR p_sx=0)"));
t('Cần Thơ: hẻm có tên riêng trong bảng giá được giữ (VD Hẻm … – Đường …)',(int)$wpdb->get_var("SELECT COUNT(*) FROM $T WHERE ds='$C' AND ok=1 AND name LIKE 'Hẻm % – Đường %'")>100);
$sm=NDVN_Land_Price::smart('hẻm 5 đường hòa bình ninh kiều cần thơ');$h=(function($sm){$m=new ReflectionMethod('NDVN_Land_Price','results');$m->setAccessible(true);return $m->invoke(null,$sm['rows'],'x',$sm);})($sm);
t('Cần Thơ: gõ "hẻm 5 đường hòa bình ninh kiều" → đúng đường, tỷ lệ hẻm 30%/20%',($sm['ward']['ward_slug']??'')==='phuong-ninh-kieu'&&$sm['rows']&&$sm['rows'][0]->slug==='hoa-binh'&&strpos($h,'= 30% giá mặt tiền')!==false&&strpos($h,'= 20% giá mặt tiền')!==false&&strpos($h,'Hẻm ≥3m 53,3 tr')!==false);
// Trang công khai
function lp_go($path){global $wp,$wp_query,$wp_the_query;$_SERVER['REQUEST_URI']=$path;$wp=new WP();$wp->main();$wp_the_query=$wp_query;$r=new ReflectionProperty('NDVN_Land_Price','route');$r->setAccessible(true);$r->setValue(null,null);return NDVN_Land_Price::route();}
flush_rewrite_rules(false);
$r=lp_go('/bang-gia-dat/ho-chi-minh/phuong-vung-tau/ha-long/');t('đường dẫn đường hợp lệ',!empty($r['ok'])&&$r['street_name']==='Hạ Long');
$parts=NDVN_Land_Price::title(['title'=>'x']);t('tiêu đề SEO có tên đường, phường, năm',strpos($parts['title'],'Bảng giá đất đường Hạ Long, Phường Vũng Tàu')===0&&strpos($parts['title'],'2026')!==false);
$post=get_page_by_path('bang-gia-dat');t('canonical trỏ đúng trang đường',NDVN_Land_Price::canonical('x',$post)===home_url('/bang-gia-dat/ho-chi-minh/phuong-vung-tau/ha-long/'));
$html=do_shortcode('[nd_land_price]');t('trang đường có bảng giá + nguồn văn bản + máy tính',strpos($html,'146 tr')!==false&&strpos($html,'Nghị quyết số 87/2025/NQ-HĐND')!==false&&strpos($html,'data-ndlp-calc')!==false&&strpos($html,'trang '.$hl->page)!==false);
$r=lp_go('/bang-gia-dat/ho-chi-minh/phuong-vung-tau/');$html=do_shortcode('[nd_land_price]');t('trang phường liệt kê các đường',!empty($r['ok'])&&substr_count($html,'<tr id="ndlp-')>100);
$r=lp_go('/bang-gia-dat/ho-chi-minh/khong-co-phuong/');t('phường không có → 404',empty($r['ok']));
$r=lp_go('/bang-gia-dat/ha-noi/');t('tỉnh chưa có dữ liệu → 404',empty($r['ok']));
$r=lp_go('/bang-gia-dat/can-tho/phuong-ninh-kieu/');$html=do_shortcode('[nd_land_price]');
t('trang phường Cần Thơ: giá vị trí 4 cố định, chọn chiều sâu, ghi chú NQ 57/2026',!empty($r['ok'])&&strpos($html,'data-floor="[2000,1600,1400]"')!==false&&strpos($html,'data-ndlp-depth')!==false&&strpos($html,'57/2026')!==false&&strpos($html,'type="checkbox" data-ndlp-deep')===false);
$r=lp_go('/bang-gia-dat/can-tho/phuong-ninh-kieu/hoa-binh/');$html=do_shortcode('[nd_land_price]');
t('trang đường Cần Thơ ghi đúng số dòng văn bản (1.19) và phụ lục',!empty($r['ok'])&&strpos($html,'dòng số 1.19')!==false&&strpos($html,'Phụ lục V – Giá đất ở tại đô thị')!==false);
$r=lp_go('/bang-gia-dat/ho-chi-minh/phuong-vung-tau/');$html=do_shortcode('[nd_land_price]');
t('TP.HCM giữ quy tắc cũ (hẻm ≥5m, sâu 100m giảm 10%, không có giá sàn)',strpos($html,'type="checkbox" data-ndlp-deep')!==false&&strpos($html,'data-floor="')===false&&strpos($html,'hẻm rộng từ 5m')!==false);
$urls=NDVN_Land_Price::sitemap_urls(0);t('sitemap có trang tỉnh, phường, đường',count($urls)>1000&&in_array(home_url('/bang-gia-dat/ho-chi-minh/phuong-vung-tau/ha-long/'),array_column($urls,'loc'),true));
// Ô giá trên tin
$p=term_exists('ho-chi-minh','nd_location')?:wp_insert_term('Hồ Chí Minh','nd_location',['slug'=>'ho-chi-minh']);$pid=(int)(is_array($p)?$p['term_id']:$p);
$w=term_exists('Phường Vũng Tàu','nd_location',$pid)?:wp_insert_term('Phường Vũng Tàu','nd_location',['parent'=>$pid]);$wid=(int)(is_array($w)?$w['term_id']:$w);
$id=wp_insert_post(['post_type'=>'nd_property','post_status'=>'publish','post_title'=>'Test bán nhà Hạ Long','post_content'=>'Liên hệ 0909 000 111']);
update_post_meta($id,'_nd_address','12 Hạ Long, Phường Vũng Tàu');wp_set_object_terms($id,[$pid,$wid],'nd_location');
$m=NDVN_Land_Price::match_listing($id);t('tin ở đường Hạ Long → khớp đúng đường',$m&&$m['street']&&$m['street']->slug==='ha-long');
ob_start();NDVN_Land_Price::property_box($id);$box=ob_get_clean();t('ô giá nhà nước hiện trên tin',strpos($box,'Giá đất nhà nước khu vực này')!==false&&strpos($box,'146 tr')!==false);
update_post_meta($id,'_nd_address','Hẻm nhỏ, Phường Vũng Tàu');wp_update_post(['ID'=>$id,'post_title'=>'Test bán nhà hẻm']);$m=NDVN_Land_Price::match_listing($id);t('không rõ đường → chỉ gợi ý bảng giá phường',$m&&!$m['street']);
wp_delete_post($id,true);
// Điều hành: nhập CSV thành nháp, không hiện công khai
$n=NDVN_Land_Price::store('test-csv',['key'=>'test-csv','prov'=>'ho-chi-minh','prov_name'=>'TP. Hồ Chí Minh','status'=>'draft','doc'=>'QĐ thử','issuer'=>'x','signed'=>'','effective'=>'','year'=>'2026','appendix'=>'','area'=>'thử','files'=>[],'rules'=>['vt'=>[1,.5,.4,.32]]],[['ward'=>'Phường Thử Nghiệm','stt'=>1,'name'=>'Đường Thử','from'=>'','to'=>'','o'=>1000,'tm'=>500,'sx'=>400,'grp'=>'','head'=>0,'ok'=>1,'src'=>'csv','page'=>1]]);
t('CSV lưu nháp, chưa hiện công khai',$n===1&&!in_array('phuong-thu-nghiem',array_column(NDVN_Land_Price::wards('ho-chi-minh'),'ward_slug'),true));
$wpdb->delete($T,['ds'=>'test-csv']);$sets=get_option(NDVN_Land_Price::OPT_SETS,[]);unset($sets['test-csv']);update_option(NDVN_Land_Price::OPT_SETS,$sets,false);NDVN_Land_Price::bump();
$admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']);wp_set_current_user((int)$admin[0]);
ob_start();NDVN_Land_Price::tab();$tab=ob_get_clean();t('tab Điều hành có danh sách dòng cần đối chiếu',strpos($tab,'cần đối chiếu')!==false&&strpos($tab,'Đúng văn bản – Hiện')!==false);
wp_set_current_user(0);
echo "Kết quả: $ok PASS, $bad FAIL\n";
