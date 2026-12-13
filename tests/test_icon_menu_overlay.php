<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$fixture=dirname(__FILE__).'/native_apps_screen.fixture';
if(!is_file($fixture))throw new Exception('Provide native apps_screen.php as tests/native_apps_screen.fixture');
$nativeSource=file_get_contents($fixture);
$b=str_replace('\\','/',dirname(__FILE__)).'/menu-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';$native=$b.'/firmware_ext/plugins/android_apps';$target=$b.'/flashdata/plugins/android_apps';
putf($native.'/main.php','<?php /* native entry */');putf($native.'/dune_plugin.xml','<dune_plugin/>');
putf($native.'/model.php','<?php /* model */'."\n".'            $app->activity = $a->activity;');
putf($native.'/apps_screen.php',$nativeSource);
$engine=new ServiceTiles($b,$data);ck($engine->contextMenu(true),'first activation enables menu');$engine->sync();
$patched=file_get_contents($target.'/apps_screen.php');
file_put_contents(dirname(__FILE__).'/patched_apps_screen.fixture',$patched);
ck(strpos($patched,'AndroidTileMenu::choose')!==false&&strpos($patched,'AndroidTileMenu::load')!==false,'native screen routes chooser and image-loading callbacks');
ck(substr_count($patched,"get_menu_item('Изменить иконку…'")===1&&substr_count($patched,"get_menu_item('Сбросить иконку'")===1,'exactly two menu entries added');
ck(strpos($patched,'AndroidTileIcons::target($app,$iapp,$sel_media_url)')!==false,'menu uses stable app or shortcut identity');
ck(substr_count($patched,'AndroidTileIcons::applyShortcutIcon')===2,'predefined apps and intent shortcuts receive icon overrides');
ck(strpos($patched,'ActionFactory::action_from_user_input')!==false,'callback preserves native folder context');
$a=strpos($nativeSource,'    private function screen_get_folder_views()');$z=strpos($nativeSource,'    private function custom_action(',$a);
$originalGeometry=substr($nativeSource,$a,$z-$a);
ck(strpos($patched,$originalGeometry)!==false,'default grid and native view remain byte-identical');
ck(strpos($patched,'navigator_popup_delete_app')!==false&&strpos($patched,'navigator_popup_rename')!==false,'native app menu remains intact');
ck(file_get_contents($native.'/apps_screen.php')===$nativeSource,'firmware source remains untouched');
ck($engine->contextMenu(true)===false,'repeated activation is idempotent');
$engine->sync('default','default','default');
ck(is_file($target.'/apps_screen.php'),'default appearance keeps icon context menu available');
$m=json_decode(file_get_contents($target.'/.online_service_tiles.json'),true);
ck(hash_file('sha256',$target.'/apps_screen.php')===$m['files']['apps_screen.php']['value'],'menu participates in overlay ownership verification');
$engine->contextMenu(false);$engine->sync('default','default','default');
ck(!is_dir($target),'uninstall removes owned overlay completely');
$engine->contextMenu(true);$engine->sync();putf($native.'/apps_screen.php','<?php /* unsupported new firmware */');
$failed=false;try{$engine->sync();}catch(Exception $e){$failed=$e->getMessage()==='ANDROID_FW_UNSUPPORTED';}
ck($failed&&!is_dir($target),'unsupported firmware discards stale overlay and falls back to native screen');
echo 'PASS '.$n." native screen overlay checks\n";
