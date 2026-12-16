<?php
ini_set('display_errors','0');ini_set('log_errors','0');set_time_limit(0);
require_once dirname(__FILE__).'/engine.php';
require_once dirname(__FILE__).'/background.php';
$base=rtrim((string)getenv('FS_PREFIX'),'/');$data=$base.'/flashdata/plugins_data/'.ServiceTiles::ID;
try {
    $e=new ServiceTiles($base,$data);$bg=new TilesBackground($base,$data);$l=fopen($data.'/worker-v108.lock','c');
    if(!$l || !flock($l,LOCK_EX|LOCK_NB))exit;
    $generation=sha1_file(__FILE__);
    while(sha1_file(__FILE__)===$generation && ($e->active()||$bg->interval()>0)) {try{$e->sync();}catch(Exception $x){} try{$bg->tick($e->skinDir(),time());}catch(Exception $x){} sleep(5);clearstatcache();}
    flock($l,LOCK_UN);fclose($l);
}catch(Exception $e){}
