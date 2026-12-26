<?php
/**
 * Plugin Name: JH Site Manager Connector
 * Description: Outbound read-only site inventory for an authorized JH Site Manager.
 * Version: 0.1.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;
function jhsm_send($path,$data,$token='') {
 $base=get_option('jhsm_server','');
 if(!is_string($base)||strpos($base,'https://')!==0) return new WP_Error('jhsm_url','HTTPS manager URL required.');
 $headers=['Content-Type'=>'application/json','Accept'=>'application/json'];
 if($token!=='')$headers['Authorization']='Bearer '.$token;
 $r=wp_safe_remote_post(rtrim($base,'/').'/api/wordpress/'.$path,['timeout'=>15,'redirection'=>0,'sslverify'=>true,'headers'=>$headers,'body'=>wp_json_encode($data),'limit_response_size'=>16384]);
 if(is_wp_error($r)||wp_remote_retrieve_response_code($r)!==200)return new WP_Error('jhsm_request','Manager rejected request or was unavailable.');
 return json_decode(wp_remote_retrieve_body($r),true);
}
function jhsm_sync() {
 $token=get_option('jhsm_token','');if(!$token)return new WP_Error('jhsm_pair','Pair first.');
 require_once ABSPATH.'wp-admin/includes/plugin.php';
 $plugins=[];$updates=get_site_transient('update_plugins');$themes=[];$theme_updates=get_site_transient('update_themes');
 foreach(array_slice(get_plugins(),0,200,true) as $file=>$p)$plugins[]=['name'=>wp_strip_all_tags($p['Name']),'version'=>(string)$p['Version'],'active'=>is_plugin_active($file),'update'=>isset($updates->response[$file])?(string)$updates->response[$file]->new_version:null];
 foreach(array_slice(wp_get_themes(),0,100,true) as $slug=>$t)$themes[]=['name'=>wp_strip_all_tags($t->get('Name')),'version'=>(string)$t->get('Version'),'active'=>get_stylesheet()===$slug,'update'=>isset($theme_updates->response[$slug])?(string)$theme_updates->response[$slug]['new_version']:null];
 $core=get_site_transient('update_core');$next=null;
 foreach(($core->updates??[]) as $u)if(($u->response??'')==='upgrade'){$next=(string)$u->current;break;}
 $seq=max(time(),(int)get_option('jhsm_sequence',0)+1);
 update_option('jhsm_sequence',$seq,false);
 return jhsm_send('snapshot',['site_url'=>rtrim(home_url(),'/'),'sequence'=>$seq,'snapshot'=>['wordpress'=>get_bloginfo('version'),'php'=>PHP_VERSION,'https'=>strpos(home_url(),'https://')===0,'core_update'=>$next,'plugins'=>$plugins,'themes'=>$themes]],$token);
}
add_action('admin_menu',function(){add_options_page('JH Site Manager','JH Site Manager','manage_options','jhsm-connector','jhsm_page');});
function jhsm_page(){
 if(!current_user_can('manage_options'))return;
 echo '<div class="wrap"><h1>JH Site Manager Connector</h1><p>Read-only inventory is sent to the HTTPS manager you specify. No remote commands or updates.</p>';
 if(isset($_POST['jhsm_action'])){
 check_admin_referer('jhsm_action');
 $action=sanitize_text_field(wp_unslash($_POST['jhsm_action']));$result=null;
 if($action==='pair'){
 $server=esc_url_raw(wp_unslash($_POST['server']??''),['https']);$code=sanitize_text_field(wp_unslash($_POST['code']??''));
 // Clear the old token before switching destination.
 delete_option('jhsm_token');update_option('jhsm_server',$server,false);
 $result=jhsm_send('pair',['code'=>$code,'site_url'=>rtrim(home_url(),'/')]);
 if(is_array($result)&&isset($result['token'])&&preg_match('/^[a-f0-9]{64}$/D',$result['token'])){update_option('jhsm_token',$result['token'],false);update_option('jhsm_sequence',0,false);}else{$result=new WP_Error('jhsm_pair','Pairing failed.');}
 }elseif($action==='sync'){$result=jhsm_sync();}elseif($action==='disconnect'){delete_option('jhsm_token');delete_option('jhsm_server');delete_option('jhsm_sequence');$result=['ok'=>true];}
 echo '<p>'.esc_html(is_wp_error($result)?$result->get_error_message():($result?'Request completed.':'No action.')).'</p>';
 }
 echo '<form method="post">';wp_nonce_field('jhsm_action');echo '<p><label>Manager HTTPS URL <input type="url" name="server" value="'.esc_attr(get_option('jhsm_server','')).'"></label></p><p><label>One-time pairing code <input type="password" name="code" autocomplete="off"></label></p><button class="button" name="jhsm_action" value="pair">Pair</button> <button class="button" name="jhsm_action" value="sync">Sync now</button> <button class="button" name="jhsm_action" value="disconnect">Disconnect locally</button></form><p>Revoke in the manager to invalidate server-side credentials. Connection tokens expire after 90 days.</p></div>';
}
add_action('jhsm_hourly_sync','jhsm_sync');
register_activation_hook(__FILE__,function(){if(!wp_next_scheduled('jhsm_hourly_sync'))wp_schedule_event(time()+300,'hourly','jhsm_hourly_sync');});
register_deactivation_hook(__FILE__,function(){wp_clear_scheduled_hook('jhsm_hourly_sync');});
