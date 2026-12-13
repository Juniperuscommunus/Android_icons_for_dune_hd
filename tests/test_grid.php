<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/grid-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';$skin=$b.'/flashdata/dune_skin';
$xml='<config><root_views><default>main</default><view><id>main</id><type>icons</type><file>misleading_5x2.properties</file></view></root_views></config>';
$props="num_cols = 6\nnum_rows = 2\ncontent_box_x = 60\ncontent_box_width = 1810\ncontent_box_y = 250\ncontent_box_height = 650\ncontent_box_padding_left = 30\ncontent_box_padding_right = 30\nicon_badge_box_width = 200\nicon_badge_box_height = 200\nicon_selection_box_width = 240\nicon_selection_box_height = 240\nicon_scale_factor = 1.0\nicon_sel_scale_factor = 1.2\ncaption_dy = -30\ncaption_sel_dy = -10\nicon.0.path = ignored.png\nicon.0.num_cols = 99\n";
putf($skin.'/dune_skin_config.xml',$xml);putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");$pf=$skin.'/large_icons/misleading_5x2.properties';putf($pf,$props);
$s=AndroidTileGrid::settings($b);ck($s['vp']['num_cols']===6&&$s['vp']['num_rows']===2,'content wins over misleading filename');
ck($s['vip']['icon_width']===200&&$s['vip']['icon_height']===200&&$s['vip']['icon_sel_scale_factor']===1.2,'canvas derived from theme geometry');
ck(!isset($s['vip']['icon_path'])&&count($s['vp'])<40,'menu assignments not imported');
ck($s['vp']['content_box_x']===60&&$s['vp']['content_box_padding_left']===30,'theme edge and inner margins retained');
foreach(array(str_replace('num_cols = 6','num_cols = 0',$props),str_replace('num_cols = 6','num_cols = 6; bad()',$props),str_replace('content_box_width = 1810','content_box_width = 3000',$props),str_replace('icon_selection_box_width = 240','icon_selection_box_width = 900',$props)) as $bad){putf($pf,$bad);ck(AndroidTileGrid::settings($b)===null,'unsafe geometry rejected');}
putf($pf,$props);putf($skin.'/dune_skin_config.xml','<!DOCTYPE x SYSTEM "http://invalid/"><config/>');ck(AndroidTileGrid::settings($b)===null,'external XML entities rejected');putf($skin.'/dune_skin_config.xml',$xml);
$native=$b.'/firmware_ext/plugins/android_apps';$target=$b.'/flashdata/plugins/android_apps';
putf($native.'/main.php','<?php /* native */');putf($native.'/dune_plugin.xml','<dune_plugin/>');putf($native.'/model.php','<?php /* model */'."\n".'            $app->activity = $a->activity;');
$screen='<?php class GridNative {'."\n".'    private function screen_get_folder_views()'."\n    {\n".'        $vp=array(); $vip=array();'."\n".'        $view = array();'."\n".'        return array($view);'."\n    }\n}";
putf($native.'/apps_screen.php',$screen);$e=new ServiceTiles($b,$data);
ck($e->mode('grid')==='default','new option defaults to stock');
$e->sync(null,null,'skin');ck(is_file($target.'/apps_screen.php')&&strpos(file_get_contents($target.'/apps_screen.php'),'AndroidTileGrid::apply')!==false,'grid-only creates screen hook');
ck($e->mode()==='default'&&$e->mode('android')==='default'&&$e->active(),'grid does not enable icon replacement');
ck(trim(file_get_contents($data.'/android_mode.txt'))==='default'&&trim(file_get_contents($data.'/grid_mode.txt'))==='skin','independent runtime flags');
$e->sync(null,'default');ck(is_dir($target),'disabling Android icons retains grid overlay');
$e->sync(null,null,'default');ck(!is_dir($target)&&!$e->active(),'all-default removes overlay');
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
putf($skin.'/plugins/icons/android_apps/icons/lampa.png',$png);putf($skin.'/plugins/icons/shell_ext/icons/small/netflix.png',$png);
$store=$b.'/flashdata/movie_services';putf($store.'/config.json',json_encode(array('movie_services_config'=>array('services'=>array(array('id'=>'Netflix2'))))));putf($store.'/icons/small/Netflix2.png','ORIGINAL');
foreach(array('default','skin') as $online)foreach(array('default','skin') as $android)foreach(array('default','skin') as $grid) {
    $e->sync($online,$android,$grid);
    ck($e->mode()===$online&&$e->mode('android')===$android&&$e->mode('grid')===$grid,'three preferences independent');
    ck(file_get_contents($store.'/icons/small/Netflix2.png')===($online==='skin'?$png:'ORIGINAL'),'service image independent');
    ck(is_dir($target)===($android==='skin'||$grid==='skin'),'overlay shared by icons and grid');
    if(is_dir($target))ck((strpos(file_get_contents($target.'/apps_screen.php'),'AndroidTileGrid::apply')!==false)===($grid==='skin'),'screen hook follows only grid preference');
}
$e->sync('default','skin','default');ck(file_get_contents($target.'/apps_screen.php')===$screen,'grid default restores exact native screen code while icons stay active');
$e->sync('default','default','skin');putf($pf,str_replace('num_rows = 2','num_rows = 99',$props));$e->sync();ck(!is_dir($target)&&$e->mode('grid')==='skin','invalid updated theme falls back without losing preference');
putf($pf,$props);$e->sync();putf($native.'/apps_screen.php','<?php /* unknown new firmware */');$failed=false;try{$e->sync();}catch(Exception $x){$failed=$x->getMessage()==='ANDROID_FW_UNSUPPORTED';}
ck($failed&&!is_dir($target)&&trim(file_get_contents($data.'/grid_mode.txt'))==='default','unrecognized firmware disables hook and falls back');
putf($native.'/apps_screen.php',$screen);$e->sync('default','default','default');
$legacy=json_decode(file_get_contents($data.'/state.json'),true);$legacy['schema']=2;unset($legacy['grid_mode']);putf($data.'/state.json',json_encode($legacy));
ck($e->mode('grid')==='default','0.2.1 migration keeps grid off');$e->sync();$state=json_decode(file_get_contents($data.'/state.json'),true);ck($state['schema']===5,'new state stops older workers');
echo 'PASS '.$n." grid checks\n";
