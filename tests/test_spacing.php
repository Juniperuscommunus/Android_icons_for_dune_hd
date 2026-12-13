<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/spacing-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';$file=$b.'/flashdata/plugins_epfs/rows_menu_config_movies.json';
$config=array('metadata'=>'preserve','rows_menu_items'=>array(array('name'=>'shell_ext','epf_id'=>'movies_all'),array('name'=>'shell_ext','epf_id'=>'movies_netflix','left'=>-16,'caption'=>'Netflix'),array('name'=>'cbilling_media_library_test','epf_id'=>'cbml_movies','caption'=>'Медиатека cbilling')));
$raw=json_encode($config);putf($file,$raw);$e=new ServiceTiles($b,$data);$e->sync();
ck($e->spacing()===0&&file_get_contents($file)===$raw&&!file_exists($file.'.update'),'default is byte-identical and does not stage an update');
foreach(array(0,2,4,6,8,10) as $value)ck(ServiceTileSpacing::valid($value),'allowed spacing value');
foreach(array(-2,1,3,11,12,'2',2.0,false) as $value)ck(!ServiceTileSpacing::valid($value),'invalid spacing rejected');
$e->sync(null,null,null,6);$u=json_decode(file_get_contents($file.'.update'),true);
ck($e->active()&&$e->spacing()===6,'spacing keeps the watcher active independently of icons');
ck(!isset($u['rows_menu_items'][0]['left']),'first tile position is unchanged');
ck($u['rows_menu_items'][1]['left']===-10&&$u['rows_menu_items'][2]['left']===6,'six pixels added to native margins, including plugin service');
ck($u['metadata']==='preserve'&&count($u['rows_menu_items'])===3,'unknown metadata and service list retained');
ck(file_get_contents($file)===$raw,'changes are staged through the native .update protocol');
$flag=$b.'/tmp/plugins/shell_ext/update_epfs_if_needed_flag';ck(file_get_contents($flag)==='1','native shell_ext notification is emitted');
rename($file.'.update',$file);unlink($flag);$s=new ServiceTileSpacing($b,$data);ck($s->sync(6)===0&&!file_exists($file.'.update'),'repeat application does not accumulate margins');
$e->sync(null,null,null,10);$u=json_decode(file_get_contents($file.'.update'),true);ck($u['rows_menu_items'][1]['left']===-6,'changing six to ten uses original baseline');rename($file.'.update',$file);
/* A native reorder, added service and changed caption must survive rollback. */
$u['rows_menu_items'][1]['caption']='Renamed';$u['rows_menu_items'][]=array('name'=>'shell_ext','epf_id'=>'movies_new','left'=>-8);putf($file,json_encode($u));
$e->sync(null,null,null,0);$r=json_decode(file_get_contents($file.'.update'),true);
ck($r['rows_menu_items'][1]['left']===-16&&!isset($r['rows_menu_items'][2]['left']),'zero restores original and absent margin fields');
ck($r['rows_menu_items'][1]['caption']==='Renamed'&&count($r['rows_menu_items'])===4&&$r['rows_menu_items'][3]['left']===-8,'rollback preserves new services and native edits');
rename($file.'.update',$file);$e->sync(null,null,null,2);$r=json_decode(file_get_contents($file.'.update'),true);rename($file.'.update',$file);
$r['rows_menu_items'][1]['left']=77;putf($file,json_encode($r));$e->sync(null,null,null,0);$r=json_decode(file_get_contents($file.'.update'),true);ck($r['rows_menu_items'][1]['left']===77,'external margin change is not overwritten on restore');rename($file.'.update',$file);
putf($flag,(string)(time()+100));$future=file_get_contents($flag);$e->sync(null,null,null,4);ck(file_get_contents($flag)===$future,'native delayed refresh is preserved');
$pending=json_decode(file_get_contents($file.'.update'),true);$pending['new_native_property']='keep';putf($file.'.update',json_encode($pending));$e->sync(null,null,null,8);$u=json_decode(file_get_contents($file.'.update'),true);ck($u['new_native_property']==='keep','new pending native configuration is merged rather than lost');
$old=json_encode(array('schema'=>4,'mode'=>'default','android_mode'=>'default','grid_mode'=>'default','records'=>array()));putf($data.'/state.json',$old);$e=new ServiceTiles($b,$data);ck($e->spacing()===0,'0.4.0 state migrates to default spacing');
/* Probe the Android runtime alias without writing the real shell_ext flag. */
ck(ServiceTileSpacing::runtimeRoot($b)===$b.'/tmp','ordinary fixture runtime remains isolated');
$safe=new ReflectionMethod('ServiceTileSpacing','safe');$safe->setAccessible(true);
foreach(array($b.'/../outside',$b.'-other/file') as $bad){
    $rejected=false;try{$safe->invoke($s,$bad);}catch(Exception $ex){$rejected=$ex->getMessage()==='SPACING_UNSAFE_PATH';}
    ck($rejected,'traversal and paths outside storage remain rejected');
}
if(DIRECTORY_SEPARATOR==='/'){
    $alias=$b.'/android-runtime';mkdir($alias,0770,true);symlink('/tmp',$alias.'/tmp');
    ck(ServiceTileSpacing::runtimeRoot($alias)==='/tmp','stock Android absolute tmp alias resolves');
    $safe->invoke($s,'/tmp/plugins/shell_ext/update_epfs_if_needed_flag','/tmp');
    ck(true,'resolved native notification path passes validation without writing it');
    unlink($alias.'/tmp');symlink($b.'/tmp',$alias.'/tmp');
    $rejected=false;try{ServiceTileSpacing::runtimeRoot($alias);}catch(Exception $ex){$rejected=$ex->getMessage()==='SPACING_UNSAFE_PATH';}
    ck($rejected,'arbitrary runtime symlink stays forbidden');
    unlink($alias.'/tmp');
    $flagTarget=$b.'/untouched-flag';putf($flagTarget,'sentinel');unlink($flag);symlink($flagTarget,$flag);
    $rejected=false;try{$s->sync(10);}catch(Exception $ex){$rejected=$ex->getMessage()==='SPACING_UNSAFE_PATH';}
    ck($rejected&&file_get_contents($flagTarget)==='sentinel','notification-file symlink is rejected without modifying its target');
    unlink($flag);
}
echo 'PASS '.$n." service spacing checks\n";
