<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/modes-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';$skin=$b.'/flashdata/dune_skin';
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
putf($skin.'/dune_skin_config.xml','<config/>');putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");
putf($skin.'/plugins/icons/shell_ext/icons/small/netflix.png',$png);
putf($skin.'/plugins/icons/android_apps/icons/lampa.png',$png);
$store=$b.'/flashdata/movie_services';putf($store.'/config.json',json_encode(array('movie_services_config'=>array('services'=>array(array('id'=>'Netflix2'))))));
$icon=$store.'/icons/small/Netflix2.png';putf($icon,'NATIVE');
$native=$b.'/firmware_ext/plugins/android_apps';$target=$b.'/flashdata/plugins/android_apps';
putf($native.'/main.php','<?php /* native */');putf($native.'/dune_plugin.xml','<dune_plugin/>');putf($native.'/model.php','<?php /* fixture */'."\n".'            $app->activity = $a->activity;');
$e=new ServiceTiles($b,$data);
ck($e->mode()==='default'&&$e->mode('android')==='default'&&!$e->active(),'both default initially');
$e->sync('skin',null);
ck(file_get_contents($icon)===$png&&$e->mode('android')==='default'&&!is_dir($target),'online only leaves Android original');
$e->sync(null,'skin');
ck(is_file($target.'/model.php')&&file_get_contents($icon)===$png,'both themed');
$e->sync('default',null);
ck(file_get_contents($icon)==='NATIVE'&&is_file($target.'/model.php')&&$e->mode('android')==='skin','online default leaves Android themed');
ck($e->active(),'background maintenance remains active for Android only');
$e->sync(null,'default');
ck(!is_dir($target)&&file_get_contents($icon)==='NATIVE'&&!$e->active(),'both default restore both families');
$e->sync(null,'skin');
ck($e->mode()==='default'&&is_file($target.'/model.php')&&file_get_contents($icon)==='NATIVE','Android only leaves services original');
$e->sync('skin','default');
ck($e->mode('android')==='default'&&!is_dir($target)&&file_get_contents($icon)===$png,'independent direct swap');
$e->sync('skin','skin');$legacy=json_decode(file_get_contents($data.'/state.json'),true);$legacy['schema']=1;unset($legacy['android_mode']);putf($data.'/state.json',json_encode($legacy));
ck($e->mode()==='skin'&&$e->mode('android')==='skin','legacy combined preference migrates to both selectors');
$e->sync();$m=json_decode(file_get_contents($data.'/state.json'),true);
ck($m['schema']===5&&$m['mode']==='skin'&&$m['android_mode']==='skin','migration saves independent schema rejected by older workers');
$e->sync('default','default');
ck(file_get_contents($icon)==='NATIVE'&&!is_dir($target),'migrated backups restore originals');
$failed=false;try{$e->sync(null,'invalid');}catch(Exception $x){$failed=$x->getMessage()==='MODE_INVALID';}ck($failed,'invalid Android mode rejected');
echo 'PASS '.$n." independent mode checks\n";
