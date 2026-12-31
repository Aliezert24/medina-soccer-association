<?php
add_action('wp_enqueue_scripts', function(){wp_enqueue_style('msa-club',get_stylesheet_uri(),[], '2.6');},20);
add_action('after_setup_theme',function(){add_theme_support('editor-styles');add_editor_style('style.css');});
add_action('after_switch_theme',function(){
 if (is_multisite() && !current_user_can('manage_options')) return;
 $page=get_page_by_path('msa-club-home');
 if (!$page) { $id=wp_insert_post(['post_title'=>'Medina Soccer Home','post_name'=>'msa-club-home','post_type'=>'page','post_status'=>'publish','post_content'=>file_get_contents(get_theme_file_path('home-content.html'))],true); } else {$id=$page->ID;}
 if (!is_wp_error($id) && $id){update_option('show_on_front','page');update_option('page_on_front',$id);}
});

// Replace legacy numbered card labels at render time without changing saved blocks.
add_filter('render_block_core/group', function($html, $block){
 if (!in_array('msa-card-top', preg_split('/\s+/', $block['attrs']['className'] ?? ''), true)) return $html;
 return preg_replace_callback('~<p(?:\s[^>]*)?>\s*0?([1-5])\s*</p>~', function($m){return '<p aria-hidden="true" data-msa-icon="'. $m[1] .'"></p>';}, $html);
}, 10, 2);

add_action('wp_enqueue_scripts',function(){wp_enqueue_script('msa-foundation',get_theme_file_uri('foundation.js'),[], '2.6',true);});

// Presentation upgrades for existing saved blocks; no database overwrite.
add_filter('render_block_core/paragraph',function($html){
 if(preg_match('~^\s*<p[^>]*>\s*(Proposed statements for board review\.|This demo does not publish live closures\. Consult current MSA communications\.|Demo directory based on the published roster before the November 2026 election; confirm names and full position titles before launch\.)\s*</p>\s*$~i',$html)) return '';
 if(strpos($html,'Demo only')!==false && strpos($html,'FIELD INFORMATION')!==false) return '<p>Find field locations, layouts and directions for practices and matches across Medina. Check team communications for weather-related changes before heading out.</p><p><a href="/msa-fields/">Explore field maps and locations →</a></p>';
 return $html;
});
add_filter('render_block_core/group',function($html,$block){
 if(!is_front_page()) return $html;
 $classes=$block['attrs']['className']??'';
 if(strpos($classes,'msa-status')!==false) return preg_replace('~(<div[^>]*>)~','$1<h2 class="msa-section-title">Find your field.</h2>',$html,1);
 if(($block['attrs']['align']??'')!=='full') return $html;
 if(strpos($html,'Stay in the game.')!==false) $html=preg_replace('~class="wp-block-group~','class="msa-events wp-block-group',$html,1);
 if(strpos($html,'Powered by our community.')!==false) $html=preg_replace('~class="wp-block-group~','class="msa-community wp-block-group',$html,1);
 return $html;
},20,2);
// Replace the legacy homepage news group with a full-width bulletin board.
add_filter('render_block_core/group',function($html,$block){
 if(!is_front_page() || ($block['attrs']['align']??'')!=='full' || strpos($html,'Stay in the game.')===false) return $html;
 $events=[
 ['Mid-Jan – Mar','Spring Recreation Registration','Plan for the upcoming outdoor recreation season.','msa-registration'],
 ['June 4–6, 2027','MIST Tournament','Travel soccer competition for Rangers, Classics and visiting teams.','msa-news-events'],
 ['June 12, 2027','Soccer Days','Celebrate the spring recreation season.','msa-news-events'],
 ['Late June – Mid-July','Fall Recreation Registration','Prepare for the next outdoor recreation season.','msa-registration']
 ];
 $out='<section class="wp-block-group alignfull msa-events msa-billboard-section" aria-labelledby="msa-billboard-title"><div class="msa-billboard"><header class="msa-billboard-header"><p>MEDINA SOCCER ASSOCIATION</p><h2 id="msa-billboard-title">News &amp; Upcoming Events</h2><p>Your guide to what’s happening at MSA.</p></header><div class="msa-billboard-list">';
 foreach($events as [$date,$title,$description,$slug]){
 $out.='<details class="msa-billboard-event"><summary><span class="msa-billboard-date">'.esc_html($date).'</span><span class="msa-billboard-name">'.esc_html($title).'</span><span class="msa-billboard-chevron" aria-hidden="true"></span></summary><div class="msa-billboard-detail"><p>'.esc_html($description).'</p><a href="'.esc_url(home_url('/'.$slug.'/')).'">More information</a></div></details>';
 }
 return $out.'</div><footer class="msa-billboard-footer"><a href="'.esc_url(home_url('/msa-news-events/')).'">View all news &amp; events →</a><a href="'.esc_url(home_url('/msa-registration/')).'">Registration information →</a></footer></div></section>';
},30,2);

// Remove only the standalone community CTA from existing saved homepage blocks.
add_filter('render_block_core/buttons',function($html){
 if(is_front_page() && preg_match('~<a\b[^>]*>\s*Get involved\s*</a>~i',$html) && substr_count($html,'<a ')===1) return '';
 return $html;
});

// Correct the heading in existing saved homepage blocks.
add_filter('render_block_core/heading',function($html){
 return is_front_page() ? str_replace('The foundation of MSA','The Foundation of MSA',$html) : $html;
});

require_once get_theme_file_path('sponsors.php');

require_once get_theme_file_path('cinema.php');

require_once get_theme_file_path('field-maps.php');

add_action('wp_enqueue_scripts',function(){wp_enqueue_script('msa-mobile-nav',get_theme_file_uri('mobile-nav.js'),[], '1.0',true);});
