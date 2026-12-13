<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/shortcuts-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';$skin=$b.'/flashdata/dune_skin';
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
putf($skin.'/dune_skin_config.xml','<config/>');putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");putf($data.'/android_mode.txt','skin');
$custom=new AndroidCustomIcons($data);$manual=$b.'/manual.png';putf($manual,$png.'manual');
$apps=array(
    (object)array('package_name'=>'com.teamsmart.videomanager.tv','caption'=>'SmartTube','installed'=>false,'src'=>''),
    (object)array('package_name'=>'org.xbmc.kodi','caption'=>'Kodi','installed'=>false,'src'=>''),
    (object)array('package_name'=>'com.hiby.music','caption'=>'HiByMusic','installed'=>false,'src'=>''),
    (object)array('package_name'=>'com.waxrain.airplaydmr','caption'=>'AirpinPRO','installed'=>false,'src'=>''),
    (object)array('plugin_name'=>'android_apps','ep_media_url'=>'android_tv','caption'=>'Android TV','installed'=>false,'src'=>''));
$primaryFiles=array('smarttube','kodi','hibymusic','airpin','android_tv');
foreach($apps as $index=>$app){
    $id=isset($app->package_name)?'android_app:'.$app->package_name:'plugin:android_apps:android_tv';
    $target=AndroidTileIcons::target($app,null,$id);ck($target!==null,'installer/launcher has stable identity: '.$app->caption);
    $custom->set($target['tiles_package'],$target['tiles_src'],$manual);
    $vip=array('icon_path'=>'original','item_badge_icon_path'=>'badge','launch'=>'unchanged');
    AndroidTileIcons::applyShortcutIcon($vip,$app,null,$id,$app->caption,$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
    ck(file_get_contents(substr($vip['icon_path'],7))===$png.'manual','manual icon applied to uninstalled shortcut: '.$app->caption);
    ck($vip['item_badge_icon_path']==='badge'&&$vip['launch']==='unchanged'&&!$app->installed,'native badge and installer state retained');
    $custom->reset($target['tiles_package'],$target['tiles_src']);
    putf($skin.'/plugins/icons/android_apps/icons/'.$primaryFiles[$index].'.png',$png.'automatic-'.$index);
    $vip=array('icon_path'=>'original');AndroidTileIcons::applyShortcutIcon($vip,$app,null,$id,$app->caption,$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
    ck(file_get_contents(substr($vip['icon_path'],7))===$png.'automatic-'.$index,'documented PNG name automatically covers shortcut: '.$app->caption);
}
$atv=$apps[4];putf($skin.'/plugins/icons/android_apps/icons/android_tv.png',$png.'theme');
$id='plugin:android_apps:android_tv';$target=AndroidTileIcons::target($atv,null,$id);$custom->set($target['tiles_package'],'',$manual);$custom->reset($target['tiles_package']);
$vip=array('icon_path'=>'native');AndroidTileIcons::applyShortcutIcon($vip,$atv,null,$id,'Android TV',$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
ck(file_get_contents(substr($vip['icon_path'],7))===$png.'theme','launcher reset resolves theme icon by normalized caption');
$intent=(object)array('id'=>'atv-switch','caption'=>'Android TV','src'=>'atv');$it=AndroidTileIcons::target(null,$intent,'intent:atv-switch');
ck($it['tiles_src']==='atv'&&$it['tiles_package']!==$target['tiles_package'],'intent and plugin launchers remain distinct');
$custom->set($it['tiles_package'],$it['tiles_src'],$manual);$vip=array('icon_path'=>'native');AndroidTileIcons::applyShortcutIcon($vip,null,$intent,'intent:atv-switch','Android TV',$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
ck(file_get_contents(substr($vip['icon_path'],7))===$png.'manual','intent launcher supports manual icon');
$installed=clone $apps[1];$installed->installed=true;$vip=array('icon_path'=>'model-result');AndroidTileIcons::applyShortcutIcon($vip,$installed,null,'android_app:org.xbmc.kodi','Kodi',$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
ck($vip['icon_path']==='model-result','installed APK retains the model hook result');
$before=AndroidTileIcons::target($apps[1],null,'android_app:org.xbmc.kodi');$after=AndroidTileIcons::target($installed,null,'android_app:org.xbmc.kodi');ck($before===$after,'installer and installed APK share the same saved choice');
ck(AndroidTileIcons::target(null,null,'')===null,'empty selection rejected');
$hybi=clone $apps[2];$hybi->caption='HybiMusic';$vip=array('icon_path'=>'native');AndroidTileIcons::applyShortcutIcon($vip,$hybi,null,'android_app:'.$hybi->package_name,$hybi->caption,$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
ck(file_get_contents(substr($vip['icon_path'],7))===$png.'automatic-2','HybiMusic spelling maps to documented hibymusic.png');
$vip=array('icon_path'=>'native');AndroidTileIcons::applyShortcutIcon($vip,$atv,null,'plugin:android_apps:android_tv','Переименованный ярлык',$b,$data,dirname(__FILE__).'/../plugin/android_apps.json');
ck(file_get_contents(substr($vip['icon_path'],7))===$png.'theme','renaming the visible shortcut keeps the canonical theme mapping');
echo 'PASS '.$n." predefined shortcut checks\n";
