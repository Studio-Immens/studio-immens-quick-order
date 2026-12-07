<?php
$_SERVER['HTTP_HOST']='localhost:10004';
require dirname(__DIR__,4).'/wp-load.php';
function a($c,$m){echo($c?'ok - ':'FAIL - ').$m."\n";if(!$c)exit(1);}
global $wpdb;
$t=wp_insert_post(['post_type'=>'siqo_tables','post_status'=>'publish','post_title'=>'ZZCV'.wp_generate_password(5,false)]);
$title=get_the_title($t);
$p1=new WC_Product_Simple();$p1->set_name('ZZCV A');$p1->set_regular_price('10');$p1->set_status('publish');$p1_id=$p1->save();
$o=wc_create_order();$o->add_product(wc_get_product($p1_id),1);$o->update_meta_data('Table_cpt',$title);$o->calculate_totals();$o->save();
$o=wc_get_order($o->get_id());
$i=a(SIQO_Table_Billing::table_total($t)>=9.99,'base total');
$r=SIQO_Table_Billing::set_cover($t,2,'2,50');
a(!is_wp_error($r)&&2===$r['covers']&&abs($r['total']-5.0)<0.01,'cover applied 2 x 2.50');
a(abs(SIQO_Table_Billing::table_total($t)-15.0)<0.01,'table total includes cover');
$st=SIQO_Table_Billing::state($t);
a(abs($st['total']-15.0)<0.01,'state total includes cover');
$r=SIQO_Table_Billing::set_cover($t,3,2);
a(!is_wp_error($r)&&abs($r['total']-6.0)<0.01,'cover updated 3 x 2.00');
a(abs(SIQO_Table_Billing::table_total($t)-16.0)<0.01,'no duplicate cover fee');
$pay=SIQO_Table_Billing::add_payment($t,4,'contante');
a(!is_wp_error($pay),'partial payment ok');
$r=SIQO_Table_Billing::set_cover($t,1,2);
a(!is_wp_error($r)&&abs($r['total']-2.0)<0.01,'cover lowered while residual still above paid');
$bad=SIQO_Table_Billing::set_cover($t,0,0);
a(!is_wp_error($bad)&&0===$bad['covers'],'cover removal allowed while residual covers paid');
$r=SIQO_Table_Billing::set_cover($t,1,12);
a(!is_wp_error($r)&&abs($r['total']-12.0)<0.01,'cover raised after payment');
$st=SIQO_Table_Billing::state($t);
a(abs($st['remaining']-18.0)<0.01,'remaining = 12 + 10 - 4');
$o->delete(true);wp_delete_post($p1_id,true);
$wpdb->delete($wpdb->prefix.'siqo_table_payments',['table_id'=>$t],['%d']);
$wpdb->delete($wpdb->prefix.'siqo_table_sessions',['table_id'=>$t],['%d']);
$wpdb->delete($wpdb->prefix.'siqo_meta',['meta_key'=>'status_table_'.$t],['%s']);
foreach(['_siqo_checks','_siqo_check_customers','_siqo_check_allocations','_siqo_child_orders'] as $k){delete_post_meta($t,$k);}
wp_delete_post($t,true);
echo "done\n";
