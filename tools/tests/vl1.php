<?php require $argv[1].'/wp-load.php';
foreach(get_posts(['post_type'=>'nd_property','post_status'=>'publish','numberposts'=>60,'tax_query'=>[['taxonomy'=>'nd_transaction','field'=>'slug','terms'=>'ban']]]) as $p){$v=NDVN_Valuation::profile($p->ID);
 printf("%-55s | %-15s %-8s f=%-3s %-3s sàn=%-4d nhà=%-8s đất/m2=%-8s auto=%s\n",mb_substr($p->post_title,0,55),$v['land'],$v['build'],$v['floors'],$v['cond'],$v['floor_area'],NDVN_Valuation::money($v['bval']),NDVN_Valuation::money($v['land_ppm']),implode(',',$v['auto']));}
