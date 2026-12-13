<?php
ini_set('display_errors','0');ini_set('log_errors','0');set_time_limit(0);
require_once dirname(__FILE__).'/engine.php';
$base=rtrim((string)getenv('FS_PREFIX'),'/');$data=$base.'/flashdata/plugins_data/'.ServiceTiles::ID;
try {
    $e=new ServiceTiles($base,$data);$l=fopen($data.'/worker-v040.lock','c');
    if(!$l || !flock($l,LOCK_EX|LOCK_NB))exit;
    while($e->active()) {try{$e->sync();}catch(Exception $x){} sleep(5);}
    flock($l,LOCK_UN);fclose($l);
}catch(Exception $e){}
