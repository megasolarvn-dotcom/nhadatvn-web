<?php require $argv[1].'/wp-load.php';wp_set_current_user(0);$bad=0;$n=0;
foreach(get_posts(['post_type'=>'nd_property','post_status'=>'publish','numberposts'=>80,'tax_query'=>[['taxonomy'=>'nd_transaction','field'=>'slug','terms'=>'ban']]]) as $p){
 list($pr,$wa)=NDVN_Market_Insights::select_for_property($p->ID);$h=NDVN_Valuation::widget($p->ID,$pr,$wa);$v=NDVN_Valuation::verdict($p->ID);
 $w=null;if(preg_match('/(Thấp|Cao) hơn (\d+)%/u',$h,$m))$w=($m[1]==='Thấp'?-1:1)*(int)$m[2];elseif(strpos($h,'Ngang mặt bằng')!==false)$w=0;
 if($v===null&&$w===null)continue;$n++;$vv=abs($v)<8?0:(int)round($v);
 if($w!==$vv&&!(abs($w-$vv)<=1)){$bad++;echo "MISMATCH {$p->ID} widget=$w verdict=$vv\n";}}
echo "compared=$n mismatches=$bad\n";
