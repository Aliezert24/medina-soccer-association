<?php
/* Plugin Name: MSA Website Content Update
Version: 2.7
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
 $out='<form class="msa-vol-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'">'.wp_nonce_field('msa_volunteer','msa_nonce',true,false).'<input type="hidden" name="action" value="msa_volunteer"><label>First name *<input name="first" required></label><label>Last name *<input name="last" required></label><label>Email *<input type="email" name="email" required></label><label>Phone<input name="phone" type="tel"></label><label>Program affiliation<select name="program">';foreach(['Little Bees','Recreation','Rangers','Classics','Adult Soccer','Multiple programs','No current affiliation'] as $v)$out.='<option>'.esc_html($v).'</option>'; $out.='</select></label><fieldset><legend>Areas of interest</legend>';foreach($options as $v)$out.='<label><input type="checkbox" name="interest[]" value="'.esc_attr($v).'"> '.esc_html($v).'</label>';return $out.'</fieldset><label>Availability<select name="availability"><option>Occasional events</option><option>Seasonal commitment</option><option>Year-round involvement</option><option>Flexible</option></select></label><label>Experience<textarea name="experience"></textarea></label><label>Additional information<textarea name="comments"></textarea></label><label><input type="checkbox" name="consent" required> I agree to be contacted about volunteer opportunities.</label><div hidden><input name="website" tabindex="-1" autocomplete="off"></div><button>Submit Volunteer Interest</button></form>';
});
function msa_volunteer_submit(){
 if(!isset($_POST['msa_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['msa_nonce'])),'msa_volunteer')||!empty($_POST['website'])||empty($_POST['consent']))wp_die('Invalid submission.');
 $email=sanitize_email(wp_unslash($_POST['email']??''));$first=sanitize_text_field(wp_unslash($_POST['first']??''));$last=sanitize_text_field(wp_unslash($_POST['last']??''));if(!is_email($email)||!$first||!$last)wp_die('Please provide your name and valid email.');
 $body="Name: $first $last\nEmail: $email\n";foreach(['phone','program','availability','experience','comments'] as $k)$body.=ucfirst($k).': '.sanitize_textarea_field(wp_unslash($_POST[$k]??''))."\n";$body.='Interests: '.implode(', ',array_map('sanitize_text_field',(array)wp_unslash($_POST['interest']??[])));
 $recipient=get_option('msa_volunteer_recipient','soccer@medinasoccer.org');$sent=wp_mail($recipient,'MSA | New Volunteer Interest',$body,['Reply-To: '.$email]);if(!$sent)wp_die('Email could not be sent. Please contact soccer@medinasoccer.org directly.');wp_mail($email,'MSA Volunteer Interest','Thank you for your interest in volunteering with MSA.');wp_die('Thank you for your volunteer interest.','Volunteer interest',['response'=>200,'back_link'=>true]);
}
add_action('admin_post_msa_volunteer','msa_volunteer_submit');add_action('admin_post_nopriv_msa_volunteer','msa_volunteer_submit');
add_action('admin_init',function(){register_setting('general','msa_volunteer_recipient',['type'=>'string','sanitize_callback'=>'sanitize_email','default'=>'soccer@medinasoccer.org']);add_settings_field('msa_volunteer_recipient','MSA volunteer recipient',function(){echo '<input type="email" name="msa_volunteer_recipient" value="'.esc_attr(get_option('msa_volunteer_recipient','soccer@medinasoccer.org')).'">';},'general');});
