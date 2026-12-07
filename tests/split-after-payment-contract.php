<?php
$_SERVER['HTTP_HOST']='localhost:10004';
require dirname(__DIR__,4).'/wp-load.php';
function a($c,$m){echo($c?'ok - ':'FAIL - ').$m."\n";if(!$c)exit(1);}
global $wpdb;
$t=wp_insert_post(['post_type'=>'siqo_tables','post_status'=>'publish','post_title'=>'ZZSP'.wp_generate_password(5,false)]);
$title=get_the_title($t);
$p1=new WC_Product_Simple();$p1->set_name('ZZSP A');$p1->set_regular_price('10');$p1->set_status('publish');$p1_id=$p1->save();
$p2=new WC_Product_Simple();$p2->set_name('ZZSP B');$p2->set_regular_price('20');$p2->set_status('publish');$p2_id=$p2->save();
$o=wc_create_order();$o->add_product(wc_get_product($p1_id),1);$o->add_product(wc_get_product($p2_id),1);$o->update_meta_data('Table_cpt',$title);$o->calculate_totals();$o->save();
$o=wc_get_order($o->get_id());$item1=0;$item2=0;
foreach($o->get_items() as $iid=>$it){if((int)$it->get_product_id()===$p1_id){$item1=(int)$iid;}else{$item2=(int)$iid;}}
$s=SIQO_Table_Billing::add_payment($t,'5','contante','',1);
a(!is_wp_error($s)&&!$s['closed'],'partial payment accepted');
$s=SIQO_Table_Billing::create_check($t,'Marco',['name'=>'Marco']);
a(!is_wp_error($s)&&2===count($s['checks']),'check created after payment');
$s=SIQO_Table_Billing::assign_items($t,[$item2],'',2);
a(!is_wp_error($s),'item moved after payment');
$s=SIQO_Table_Billing::allocate($t,1,[2],[5]);
a(!is_wp_error($s),'amount split after payment');
$bad=SIQO_Table_Billing::allocate($t,1,[2],[6]);
a(is_wp_error($bad),'split below paid amount blocked');
$bad=SIQO_Table_Billing::assign_items($t,[$item1],'',1);
a(is_wp_error($bad),'item removal below paid amount blocked');
$o->delete(true);wp_delete_post($p1_id,true);wp_delete_post($p2_id,true);
$wpdb->delete($wpdb->prefix.'siqo_table_payments',['table_id'=>$t],['%d']);
$wpdb->delete($wpdb->prefix.'siqo_table_sessions',['table_id'=>$t],['%d']);
$wpdb->delete($wpdb->prefix.'siqo_meta',['meta_key'=>'status_table_'.$t],['%s']);
foreach(['_siqo_checks','_siqo_check_customers','_siqo_check_allocations','_siqo_child_orders'] as $k){delete_post_meta($t,$k);}
wp_delete_post($t,true);


