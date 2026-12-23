<?php
// Field directory: bundled maps with optional Media Library replacements.
function msa_field_locations(){
 return [
 ['cunningham','Cunningham Park','4410 Weymouth Road','7v7 · 9v9 · 11v11'],
 ['huffman','Huffman Park','4440 Weymouth Road','7v7 · 9v9'],
 ['greenwood','Greenwood Park','350 West Sturbridge Drive','7v7 · 9v9'],
 ['rec-center','Medina Rec Center','855 Weymouth Road','7v7 · 9v9'],
 ['ken-dukes','Ken Dukes Sports Complex','777 E. Union Street','11v11'],
 ['whitetail','Whitetail Park','4224 Deer Run Drive','11v11'],
 ['blakslee','Blakslee Park','3718 Weymouth Road','9v9'],
 ['root','Root Middle School','333 West Sturbridge Drive','3v3 · 7v7']
 ];
}
add_shortcode('msa_field_directory',function(){
 $out='<div class="msa-field-directory"><p class="msa-field-intro">Find your field. Know where to go. Select a map to view the full layout, including parking and field numbers.</p><div class="msa-field-grid">';
 foreach(msa_field_locations() as [$key,$name,$address,$formats]){
 $url=wp_get_attachment_image_url((int)get_option('msa_map_'.$key,0),'full') ?: get_theme_file_uri('field-maps/'.$key.'.png');
 $destination=rawurlencode($address.', Medina, OH 44256, USA');
 $directions='https://www.google.com/maps/dir/?api=1&destination='.$destination;
 $apple='https://maps.apple.com/?daddr='.$destination.'&dirflg=d';
 $out.='<article class="msa-field-card"><a class="msa-field-preview" href="'.esc_url($url).'" target="_blank" rel="noopener"><img loading="lazy" decoding="async" src="'.esc_url($url).'" alt="'.esc_attr($name.' field layout').'"></a><div class="msa-field-info"><h2>'.esc_html($name).'</h2><p>'.esc_html($address.', Medina, OH 44256').'</p><p class="msa-field-formats">'.esc_html($formats).'</p><div class="msa-field-actions"><a href="'.esc_url($url).'" target="_blank" rel="noopener">Enlarge map ↗</a><a class="msa-directions" data-apple="'.esc_url($apple).'" href="'.esc_url($directions).'" target="_blank" rel="noopener">Directions ↗</a></div></div></article>';
 }
 return $out.'</div></div>';
});
add_action('init',function(){
 if(!get_page_by_path('msa-fields')) wp_insert_post(['post_title'=>'Field Maps & Locations','post_name'=>'msa-fields','post_type'=>'page','post_status'=>'publish','post_content'=>'<!-- wp:shortcode -->[msa_field_directory]<!-- /wp:shortcode -->']);
});
add_filter('the_content',function($content){
 if(is_page('msa-fields') && in_the_loop() && is_main_query() && !has_shortcode(get_post_field('post_content',get_the_ID()),'msa_field_directory')) return do_shortcode('[msa_field_directory]');
 return $content;
},20);
add_action('admin_menu',function(){add_theme_page('MSA Field Maps','MSA Field Maps','edit_theme_options','msa-field-maps','msa_field_maps_admin');});
add_action('admin_enqueue_scripts',function($hook){if($hook==='appearance_page_msa-field-maps')wp_enqueue_media();});
function msa_field_maps_admin(){
 if(!current_user_can('edit_theme_options'))return;
 if(isset($_POST['msa_maps_save'])){check_admin_referer('msa_maps_save');foreach(msa_field_locations() as [$key]){ $id=absint($_POST['msa_map_'.$key]??0);update_option('msa_map_'.$key,wp_attachment_is_image($id)?$id:0);}echo '<div class="notice notice-success"><p>Field maps saved.</p></div>';}
 echo '<div class="wrap"><h1>MSA Field Maps</h1><p>Choose a replacement image or restore the bundled map.</p><form method="post">';
 wp_nonce_field('msa_maps_save');
 foreach(msa_field_locations() as [$key,$name]){ $id=(int)get_option('msa_map_'.$key,0);$url=wp_get_attachment_image_url($id,'medium')?:get_theme_file_uri('field-maps/'.$key.'.png');echo '<div class="msa-map-setting" style="margin:20px 0"><h2>'.esc_html($name).'</h2><img style="display:block;max-width:240px;margin-bottom:8px" src="'.esc_url($url).'"><input type="hidden" name="msa_map_'.esc_attr($key).'" value="'.esc_attr($id).'"><button type="button" class="button msa-map-pick">Choose image</button> <button type="button" class="button msa-map-reset" data-default="'.esc_url(get_theme_file_uri('field-maps/'.$key.'.png')).'">Restore default</button></div>';}
 submit_button('Save field maps','primary','msa_maps_save');echo '</form></div>';
 echo '<script>jQuery(function($){$(".msa-map-pick").on("click",function(){var row=$(this).closest(".msa-map-setting"),frame=wp.media({title:"Choose field map",library:{type:"image"},multiple:false});frame.on("select",function(){var a=frame.state().get("selection").first().toJSON();row.find("input").val(a.id);row.find("img").attr("src",a.url);});frame.open();});$(".msa-map-reset").on("click",function(){var row=$(this).closest(".msa-map-setting");row.find("input").val(0);row.find("img").attr("src",$(this).data("default"));});});</script>';
}

add_action('wp_enqueue_scripts',function(){if(is_page('msa-fields'))wp_enqueue_script('msa-directions',get_theme_file_uri('directions.js'),[],'1.0',true);});
