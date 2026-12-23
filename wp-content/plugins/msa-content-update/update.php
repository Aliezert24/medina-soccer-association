<?php
/* Plugin Name: MSA Website Content Update
Version: 2.7.4
*/
register_activation_hook(__FILE__,function(){
 if(get_option('msa_content_27'))return;
 $pages=json_decode(file_get_contents(__DIR__.'/pages.json'),true);
 foreach($pages as $slug=>$data){$old=get_page_by_path($slug);$post=['post_title'=>$data['title'],'post_name'=>$slug,'post_content'=>$data['content'],'post_type'=>'page','post_status'=>'publish'];if($old){$backup=wp_insert_post(wp_slash(['post_title'=>$old->post_title.' (before 2.7)','post_content'=>$old->post_content,'post_type'=>'page','post_status'=>'draft']),true);if(is_wp_error($backup)||!$backup)continue;$post['ID']=$old->ID;}wp_insert_post(wp_slash($post),true);}
 $g=get_page_by_path('msa-governance');if($g)wp_update_post(['ID'=>$g->ID,'post_title'=>'Bylaws & Policies']);update_option('msa_content_27',1);
});
// Restore missing leadership pages without replacing existing nonempty content.
function msa_restore_leadership_pages(){
 $pages=json_decode(file_get_contents(__DIR__.'/pages.json'),true);
 if(!is_array($pages))return;
 foreach(['msa-board','msa-hall-of-fame','msa-governance','msa-volunteer','msa-volunteer-interest','msa-scholarships','msa-sponsors'] as $slug){
  if(empty($pages[$slug]))continue;
  $old=get_page_by_path($slug);
  if($old && trim($old->post_content)!=='')continue;
  $data=$pages[$slug];
  $post=['post_title'=>$data['title'],'post_name'=>$slug,'post_content'=>$data['content'],'post_type'=>'page','post_status'=>'publish'];
  if($old)$post['ID']=$old->ID;
  wp_insert_post(wp_slash($post),true);
 }
}
register_activation_hook(__FILE__,'msa_restore_leadership_pages');
add_action('admin_init',function(){if(current_user_can('manage_options'))msa_restore_leadership_pages();});
add_shortcode('msa_volunteer_interest',function(){
 $options=['Coaching','Team Management','Tournaments & Events','Fundraising & Sponsorships','Committees & Special Projects','Other / Wherever Needed'];
 $out=(isset($_GET['msa_volunteer']) && $_GET['msa_volunteer']==='received' ? '<p role="status">Thank you for your volunteer interest. Your submission has been received.</p>' : '').'<form class="msa-vol-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('msa_volunteer','msa_nonce',true,false).'<input type="hidden" name="action" value="msa_volunteer"><label>First name *<input name="first" autocomplete="given-name" maxlength="100" required></label><label>Last name *<input name="last" autocomplete="family-name" maxlength="100" required></label><label>Email *<input type="email" name="email" autocomplete="email" required></label><label>Phone<input name="phone" type="tel" autocomplete="tel"></label><label>Program affiliation<select name="program">';foreach(['Little Bees','Recreation','Rangers','Classics','Adult Soccer','Multiple programs','No current affiliation'] as $v)$out.='<option>'.esc_html($v).'</option>'; $out.='</select></label><fieldset><legend>Areas of interest</legend>';foreach($options as $v)$out.='<label><input type="checkbox" name="interest[]" value="'.esc_attr($v).'"> '.esc_html($v).'</label>';return $out.'</fieldset><label>Availability<select name="availability"><option>Occasional events</option><option>Seasonal commitment</option><option>Year-round involvement</option><option>Flexible</option></select></label><label>Experience<textarea name="experience" maxlength="4000"></textarea></label><label>Additional information<textarea name="comments" maxlength="4000"></textarea></label><label><input type="checkbox" name="consent" required> I agree to be contacted about volunteer opportunities.</label><div hidden><input name="website" tabindex="-1" autocomplete="off"></div><button>Submit Volunteer Interest</button></form>';
});
// Private volunteer submissions: accessible only to administrators.
add_action('init',function(){
 register_post_type('msa_vol_interest',[
  'labels'=>['name'=>'Volunteer Interests','singular_name'=>'Volunteer Interest'],
  'public'=>false,'show_ui'=>true,'show_in_rest'=>false,'exclude_from_search'=>true,
  'capabilities'=>array_fill_keys(['edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts'],'manage_options'),
  'map_meta_cap'=>false,'supports'=>['title','editor'],'menu_icon'=>'dashicons-groups'
 ]);
});
function msa_volunteer_submit(){
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Invalid request.', '', ['response'=>405]);
 $get=function($key){return isset($_POST[$key])&&is_string($_POST[$key])?sanitize_textarea_field(wp_unslash($_POST[$key])):'';};
 if(!wp_verify_nonce($get('msa_nonce'),'msa_volunteer')||!empty($_POST['website'])||$get('consent')!=='on')wp_die('Invalid submission.', '', ['response'=>400]);
 $email=sanitize_email($get('email'));$first=sanitize_text_field($get('first'));$last=sanitize_text_field($get('last'));
 if(!is_email($email)||!$first||!$last||strlen($first)>100||strlen($last)>100)wp_die('Please provide your name and valid email.', '', ['response'=>400]);
 $program=$get('program');$availability=$get('availability');
 if(!in_array($program,['Little Bees','Recreation','Rangers','Classics','Adult Soccer','Multiple programs','No current affiliation'],true)||!in_array($availability,['Occasional events','Seasonal commitment','Year-round involvement','Flexible'],true))wp_die('Please select valid options.', '', ['response'=>400]);
 $allowed=['Coaching','Team Management','Tournaments & Events','Fundraising & Sponsorships','Committees & Special Projects','Other / Wherever Needed'];
 $interests=[];foreach((array)($_POST['interest']??[]) as $v){if(is_string($v)&&in_array(wp_unslash($v),$allowed,true))$interests[]=wp_unslash($v);}
 $key='msa_vol_'.hash_hmac('sha256',strtolower($email),wp_salt('nonce'));
 if(get_transient($key))wp_die('Please wait before submitting again.', '', ['response'=>429]);
 $body="Name: $first $last\nEmail: $email\n";
 foreach(['phone','program','availability','experience','comments'] as $k)$body.=ucfirst($k).': '.substr($get($k),0,4000)."\n";
 $body.='Interests: '.implode(', ',array_unique($interests))."\nConsent to contact: Yes";
 $id=wp_insert_post(wp_slash(['post_type'=>'msa_vol_interest','post_status'=>'private','post_title'=>$first.' '.$last,'post_content'=>$body]),true);
 if(is_wp_error($id)||!$id)wp_die('Unable to save your submission. Please contact soccer@medinasoccer.org.', '', ['response'=>500]);
 set_transient($key,1,60);
 $recipient=get_option('msa_volunteer_recipient','fields@medinasoccer.org');
 $sent=wp_mail($recipient,'MSA | New Volunteer Interest – '.$first.' '.$last,$body,['Reply-To: '.$email]);
 $confirmed=wp_mail($email,'MSA Volunteer Interest','Thank you for your interest in volunteering with Medina Soccer Association. We have received your submission.');
 update_post_meta($id,'_msa_board_mail_accepted',$sent?'yes':'no');
 update_post_meta($id,'_msa_confirmation_mail_accepted',$confirmed?'yes':'no');
 wp_safe_redirect(add_query_arg('msa_volunteer','received',home_url('/msa-volunteer-interest/')));exit;
}
add_action('admin_post_msa_volunteer','msa_volunteer_submit');add_action('admin_post_nopriv_msa_volunteer','msa_volunteer_submit');
add_action('admin_init',function(){register_setting('general','msa_volunteer_recipient',['type'=>'string','sanitize_callback'=>'sanitize_email','default'=>'fields@medinasoccer.org']);add_settings_field('msa_volunteer_recipient','MSA volunteer recipient',function(){echo '<input type="email" name="msa_volunteer_recipient" value="'.esc_attr(get_option('msa_volunteer_recipient','fields@medinasoccer.org')).'">';},'general');});

 // Explicit administrator-only refresh of the approved development pages.
 add_action('admin_menu',function(){
  add_management_page('MSA Content Refresh','MSA Content Refresh','manage_options','msa-content-refresh',function(){
   if(!current_user_can('manage_options'))return;
   echo '<div class="wrap"><h1>MSA Content Refresh</h1><p>Apply the bundled approved content to Adult Coed, Rangers, Classics, Volunteer Opportunities, Volunteer Interest, Scholarships, Contact Us and Board of Directors. Changed existing pages are backed up as drafts first. This replaces edits on those pages; other pages and the theme are untouched.</p>';
   if(isset($_GET['msa_updated']))echo '<p>Updated: '.absint($_GET['msa_updated']).'; failed: '.absint($_GET['msa_failed']??0).'.</p>';
   echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="msa_refresh_content">';
   wp_nonce_field('msa_refresh_content');submit_button('Apply approved page content');echo '</form></div>';
  });
 });
 add_action('admin_post_msa_refresh_content',function(){
  if(!current_user_can('manage_options'))wp_die('Not authorized.', '', ['response'=>403]);
  check_admin_referer('msa_refresh_content');
  $pages=json_decode(file_get_contents(__DIR__.'/pages.json'),true);
  if(!is_array($pages))wp_die('Unable to read bundled content.');
  $updated=0;$failed=0;
  foreach(['msa-adult','msa-rangers','msa-classics','msa-volunteer','msa-volunteer-interest','msa-scholarships','msa-contact','msa-board','msa-governance'] as $slug){
   if(empty($pages[$slug])){$failed++;continue;}
   $data=$pages[$slug];$old=get_page_by_path($slug);
   if($old && $old->post_content===$data['content'] && $old->post_title===$data['title'])continue;
   $post=['post_title'=>$data['title'],'post_name'=>$slug,'post_content'=>$data['content'],'post_type'=>'page','post_status'=>'publish'];
   if($old){
    $backup=wp_insert_post(wp_slash(['post_title'=>$old->post_title.' (before content refresh '.current_time('mysql').')','post_content'=>$old->post_content,'post_type'=>'page','post_status'=>'draft']),true);
    if(is_wp_error($backup)||!$backup){$failed++;continue;}
    $post['ID']=$old->ID;
   }
   $result=wp_insert_post(wp_slash($post),true);
   if(is_wp_error($result)||!$result)$failed++;else $updated++;
  }
  wp_safe_redirect(add_query_arg(['page'=>'msa-content-refresh','msa_updated'=>$updated,'msa_failed'=>$failed],admin_url('tools.php')));exit;
 });

add_shortcode('msa_bylaws_controls',function(){
 return '<div class="msa-bylaws-controls"><label for="msa-bylaws-search">Search the bylaws</label><input id="msa-bylaws-search" type="search" placeholder="Search by keyword"><button type="button" id="msa-bylaws-expand">Expand All</button> <button type="button" id="msa-bylaws-collapse">Collapse All</button><p id="msa-bylaws-results" role="status"></p></div>';
});
add_action('wp_enqueue_scripts',function(){
 if(is_page('msa-governance'))wp_enqueue_script('msa-bylaws',plugins_url('bylaws.js',__FILE__),[],'1.0',true);
});

// One-time recipient migration for existing installations; later admin edits remain supported.
add_action('init',function(){if(get_option('msa_volunteer_fields_migrated'))return;update_option('msa_volunteer_recipient','fields@medinasoccer.org');update_option('msa_volunteer_fields_migrated',1);});

// Ensure the news destination exists on existing installations without overwriting edits.
add_action('init',function(){if(get_page_by_path('msa-news-events'))return;$pages=json_decode(file_get_contents(__DIR__.'/pages.json'),true);$data=$pages['msa-news-events']??null;if($data)wp_insert_post(wp_slash(['post_title'=>$data['title'],'post_name'=>'msa-news-events','post_content'=>$data['content'],'post_type'=>'page','post_status'=>'publish']));});
