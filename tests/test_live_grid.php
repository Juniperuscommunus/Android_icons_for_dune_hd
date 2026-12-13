<?php
/* Real stock view method, isolated filesystem, actual theme, no active module edits. */
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$actual=rtrim((string)getenv('FS_PREFIX'),'/');$b=$actual.'/tmp/tiles030-grid-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';
putf($data.'/android_mode.txt','default');symlink($actual.'/firmware_ext',$b.'/firmware_ext');
$skin=AndroidTileIcons::skin($actual);ck($skin!==null,'real user theme found');
putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");symlink($skin,$b.'/flashdata/dune_skin');
$layout=AndroidTileGrid::settings($b);ck(is_array($layout)&&$layout['vp']['num_cols']===6&&$layout['vp']['num_rows']===2,'actual properties parsed as 6x2');
$source=$actual.'/firmware_ext/plugins/android_apps/apps_screen.php';$stock=file_get_contents($source);$hash=hash('sha256',$stock);
$prefs=$actual.'/flashdata/plugins_data/online_service_tiles/state.json';$prefsHash=is_file($prefs)?hash_file('sha256',$prefs):null;
$overlay=new AndroidTilesOverlay($b,$data);$overlay->sync(false,true);$target=$b.'/flashdata/plugins/android_apps/apps_screen.php';$patched=file_get_contents($target);
$restored=preg_replace('~        /\* online_service_tiles: checked theme geometry for Android screens\. \*/\n.*?        \}\n\n~s','',$patched,1,$replacements);
ck($replacements===1&&$restored===$stock,'only geometry hook differs from stock apps screen');
$o=array();$rc=0;exec(escapeshellarg($actual.'/firmware_ext/php/php-cgi').' -q -l '.escapeshellarg($target).' 2>&1',$o,$rc);ck($rc===0,'patched complete screen passes device PHP lint');
$start=strpos($patched,'    private function screen_get_folder_views()');$end=strpos($patched,'        return array($view);',$start);$close=strpos($patched,"\n    }",$end);ck($start!==false&&$close!==false,'exact native view method isolated');
$method=substr($patched,$start,$close+6-$start);
preg_match_all('/(ViewParams|ViewItemParams|PluginRegularFolderView)::([A-Za-z_][A-Za-z0-9_]*)/',$method,$matches,PREG_SET_ORDER);$classes=array();
foreach($matches as $m)$classes[$m[1]][$m[2]]=true;
foreach($classes as $class=>$keys)if(!class_exists($class,false)){$def='class '.$class.' {';foreach($keys as $key=>$v)$def.='const '.$key.'='.var_export($key,true).';';eval($def.'}');}
if(!defined('FONT_SIZE_SMALL'))define('FONT_SIZE_SMALL',30);if(!defined('VALIGN_TOP'))define('VALIGN_TOP','top');
if(!class_exists('MainHelper',false))eval('class MainHelper { public static $ktv_product=false; }');
eval('class NativeGridFixture { private $id; function __construct($id){$this->id=$id;} function get_id(){return $this->id;} function render(){return $this->screen_get_folder_views();} '.$method.' }');
foreach(array('apps','atv_apps','all_android_apps') as $id){
    $f=new NativeGridFixture($id);$views=$f->render();$vp=$views[0]['view_params'];$vip=$views[0]['base_view_item_params'];
    ck($vp['num_cols']===6&&$vp['num_rows']===2,'real native method returns themed grid: '.$id);
    ck($vp['content_box_x']===60&&$vp['content_box_width']===1810&&$vp['content_box_padding_left']===30,'real edge margins: '.$id);
    ck($vip['icon_width']===200&&$vip['icon_height']===200&&$vip['icon_sel_scale_factor']===1.2,'selected icon is 240px and fits frame: '.$id);
    ck($vp['icon_selection_box_width']===240&&$vp['icon_selection_box_height']===240,'theme selection frame: '.$id);
}
$f=new NativeGridFixture('all_apps');$v=$f->render();ck($v[0]['view_params']['num_cols']===5&&$v[0]['view_params']['num_rows']===2,'mixed Dune applications screen stays native');
$overlay->sync(false,false);$f=new NativeGridFixture('apps');$v=$f->render();ck($v[0]['view_params']['num_cols']===5&&$v[0]['view_params']['num_rows']===2,'loaded view method falls back to native 5x2');
ck(!is_dir($b.'/flashdata/plugins/android_apps'),'fixture overlay removed');
ck(hash_file('sha256',$source)===$hash,'firmware source unchanged');
ck($prefsHash===(is_file($prefs)?hash_file('sha256',$prefs):null),'active user preferences unchanged');
echo 'PASS '.$n." real native grid checks\n";
