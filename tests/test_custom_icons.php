<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
require dirname(__FILE__).'/../plugin/android_icon_menu.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/custom-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';
$skin=$b.'/flashdata/dune_skin';$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
putf($skin.'/dune_skin_config.xml','<config/>');putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");
putf($skin.'/plugins/icons/android_apps/icons/lampa.png',$png.'theme');putf($data.'/android_mode.txt','skin');
$package='top.rootu.lampa';$icons=new AndroidCustomIcons($data);$image=$b.'/selected.png';putf($image,$png.'manual');
function icon($src=''){global $package,$b,$data;return AndroidTileIcons::find($package,'LAMPA',$b,$data,null,$src);}
ck(file_get_contents(substr(icon(),7))===$png.'theme','theme initially selected');
$icons->set($package,'',$image);ck(file_get_contents(substr(icon(),7))===$png.'manual','manual image overrides skin');
ck(file_get_contents(substr(icon('atv'),7))===$png.'theme','ATV setting independent of primary Android');
unlink($image);ck(file_get_contents(substr(icon(),7))===$png.'manual','selected file copied, removal of original is safe');
putf($skin.'/plugins/icons/android_apps/icons/lampa.png',$png.'new-theme');$icons->reset($package);
ck(file_get_contents(substr(icon(),7))===$png.'new-theme','reset resolves current theme rather than stale snapshot');
putf($data.'/android_mode.txt','default');ck(icon()===null,'reset honors stock-icon preference');
putf($image,$png.'manual');$icons->set($package,'atv',$image);
ck(file_get_contents(substr(icon('atv'),7))===$png.'manual'&&icon()===null,'manual choice works with theme mode off and stays separate');
$icons->resetAll();ck(icon('atv')===null,'global reset clears manual selections');
putf($image,'not PNG');$failed=false;try{$icons->set($package,'',$image);}catch(Exception $e){$failed=true;}ck($failed&&icon()===null,'invalid image never replaces existing settings');
$failed=false;try{$icons->set('../escape','',$image);}catch(Exception $e){$failed=true;}ck($failed,'package traversal rejected');
putf($data.'/android_mode.txt','skin');$icons->reset($package);ck(icon()!==null,'reset without prior manual image is harmless');
putf($image,$png.'integrity');$icons->set($package,'',$image);$cached=$icons->find($package);file_put_contents(substr($cached,7),'damaged cache');
ck(file_get_contents(substr(icon(),7))===$png.'new-theme','damaged manual cache falls back to theme');$icons->reset($package);
/* Firmware API definitions are supplied by the runner, not copied into the release. */
$api=dirname(__FILE__).'/dune_api_fixture.php';
if(is_file($api)) {
    require $api;
    if(!class_exists('HD')){class HD {static function get($a,$k,$d=null){return isset($a->$k)?$a->$k:$d;}}}
    $post=array('handler_string_id'=>'post');$action=AndroidTileMenu::choose($post);
    ck($action['handler_string_id']===CHOOSE_FILE_ACTION_ID,'native chooser action');
    ck($action['data']['filter']['file_extensions']===array('png')&&$action['data']['post_action']===$post,'PNG filter and callback retained');
    $input=(object)array('control_id'=>'tiles_icon_chosen','tiles_package'=>$package,'tiles_src'=>'atv','action_status'=>'1','file_chooser_result_status'=>'0','file_chooser_result_urls_count'=>'1','file_chooser_result_url_0'=>'storage_uuid://test/a.png');
    $load=AndroidTileMenu::load($input,$data,$post);
    ck($load['handler_string_id']===LOAD_AND_SCALE_IMAGE_ACTION_ID&&$load['data']['icon_url']===$input->file_chooser_result_url_0,'native image loader accepts native storage URL');
    ck($load['data']['scale_if_needed']===false,'image is not resized');
    putf($load['data']['local_path'],$png.'picked');$input->control_id='tiles_icon_loaded';AndroidTileMenu::apply($input,$b,$data);
    ck(file_get_contents(substr(icon('atv'),7))===$png.'picked','loaded image becomes the per-ATV manual choice');
    ck(!is_file($load['data']['local_path']),'pending file cleaned after copy');
    $input->action_status='0';ck(AndroidTileMenu::load($input,$data,$post)===null,'chooser cancellation leaves selection unchanged');
    ck(file_get_contents(substr(icon('atv'),7))===$png.'picked','cancel preserves previous image');
    $input->control_id='tiles_reset_icon';AndroidTileMenu::apply($input,$b,$data);
    ck(file_get_contents(substr(icon('atv'),7))===$png.'new-theme','context reset restores theme icon');
}
echo 'PASS '.$n." custom icon checks\n";
