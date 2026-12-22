<?php
// Homepage cinema: editable media selection, with bundled approved defaults.
add_action('admin_menu',function(){add_theme_page('MSA Homepage Photos','MSA Homepage Photos','edit_theme_options','msa-home-photos','msa_cinema_admin');});
add_action('admin_enqueue_scripts',function($hook){if($hook==='appearance_page_msa-home-photos') wp_enqueue_media();});
add_action('admin_post_msa_save_cinema',function(){
 if(!current_user_can('edit_theme_options')) wp_die('Not authorized.');
 check_admin_referer('msa_save_cinema');
 $ids=array_filter(array_map('absint',explode(',',sanitize_text_field(wp_unslash($_POST['photo_ids']??'')))),'wp_attachment_is_image');
 update_option('msa_cinema_photo_ids',array_values($ids));
 wp_safe_redirect(admin_url('themes.php?page=msa-home-photos&updated=1'));exit;
});
function msa_cinema_admin(){
 $ids=get_option('msa_cinema_photo_ids',[]);
 echo '<div class="wrap"><h1>MSA Homepage Photos</h1><p>Select and reorder photographs in the Media Library. An empty selection restores the eight approved default photographs.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="msa_save_cinema">';
 wp_nonce_field('msa_save_cinema');
 echo '<input type="hidden" id="msa-photo-ids" name="photo_ids" value="'.esc_attr(implode(',',$ids)).'"><div id="msa-photo-preview">';
 foreach($ids as $id) echo wp_get_attachment_image($id,'thumbnail',false,['style'=>'margin:4px']);
 echo '</div><button type="button" class="button" id="msa-select-photos">Choose photos</button> <button type="button" class="button" id="msa-reset-photos">Restore defaults</button>';
 submit_button();echo '</form></div>';
 ?>
 <script>
 (()=>{const input=document.getElementById('msa-photo-ids'),preview=document.getElementById('msa-photo-preview');let frame;
 document.getElementById('msa-select-photos').onclick=()=>{if(!frame){frame=wp.media({title:'Choose homepage photos',multiple:true,library:{type:'image'},button:{text:'Use selected photos'}});frame.on('open',()=>{const sel=frame.state().get('selection');sel.reset();input.value.split(',').filter(Boolean).forEach(id=>{const a=wp.media.attachment(id);a.fetch();sel.add(a);});});frame.on('select',()=>{const a=frame.state().get('selection').toJSON();input.value=a.map(x=>x.id).join(',');preview.replaceChildren();a.forEach(x=>{const im=document.createElement('img');im.src=x.sizes?.thumbnail?.url||x.url;im.width=100;im.style.margin='4px';preview.append(im);});});}frame.open();};
 document.getElementById('msa-reset-photos').onclick=()=>{input.value='';preview.replaceChildren();};})();
 </script>
 <?php
}
add_action('wp_enqueue_scripts',function(){
 if(!is_front_page())return;
 wp_enqueue_script('msa-cinema',get_theme_file_uri('cinema.js'),[],'10.0',true);
 wp_register_style('msa-cinema',false,[],'10.0');wp_enqueue_style('msa-cinema');
 wp_add_inline_style('msa-cinema','.msa-cinema{width:100%;aspect-ratio:16/9;max-height:560px;margin-block:0!important;overflow:hidden;background:#fff}@media(max-width:600px){.msa-cinema{aspect-ratio:3/2;max-height:360px}}.msa-cinema canvas{display:block;width:100%;height:100%}');
});
add_filter('render_block_core/group',function($html,$block){
 if(!is_front_page()||!in_array('msa-quick-access',preg_split('/\\s+/',$block['attrs']['className']??''),true))return $html;
 $photos=[];foreach(get_option('msa_cinema_photo_ids',[]) as $id){$url=wp_get_attachment_image_url($id,'large');if($url)$photos[]=$url;}
 if(!$photos)foreach([2,3,5,6,7,8,1,4] as $i)$photos[]=get_theme_file_uri('cinema/photo-'.$i.'.jpg');
 $config=wp_json_encode(['photos'=>$photos,'logo'=>get_theme_file_uri('cinema/logo.png')],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
 return $html.'<section class="msa-cinema alignfull" id="cinema" tabindex="0" aria-label="Medina soccer animated photography" title="Press Space to pause or resume animation"><canvas id="film" role="img" aria-label="Medina soccer photographs"></canvas><noscript><img src="'.esc_url($photos[0]).'" alt="Medina soccer team"></noscript></section><script type="application/json" id="msa-cinema-config">'.$config.'</script>';
},40,2);
