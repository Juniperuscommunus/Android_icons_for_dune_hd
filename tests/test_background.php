<?php
require dirname(__FILE__).'/../plugin/background.php';
$n=0;function ck($x,$m){global $n;if(!$x)throw new Exception('FAIL '.$m);++$n;}
class TestBackground extends TilesBackground {
    public $root;public $playing=false;public $zooms=0;public $defaults=0;public $offered=array();public $reject=false;public $noApply=false;public $playSecond=false;private $statuses=0;
    protected function choose($files){$this->offered=$files;return parent::choose($files);}
    protected function folder(){return $this->root.'/native';}
    protected function pause(){}
    public function resetStatus(){$this->statuses=0;}
    protected function command($q){
        if($q==='cmd=status'){++$this->statuses;if($this->playSecond&&$this->statuses===2)$this->playing=true;return array('player_state'=>$this->playing?'file_playback':'navigator');}
        ck($q==='cmd=ir_code&ir_code=FD02BF00','only known native command');++$this->zooms;
        if($this->reject)return array('command_status'=>'failed');
        if($this->noApply)return array('command_status'=>'ok');
        $files=array();foreach(scandir($this->root.'/native') as $f)if(preg_match('/\.jpg$/iD',$f))$files[]=$f;sort($files);
        $current=trim((string)@file_get_contents($this->root.'/config/bg_file.txt'));$index=array_search($current,$files,true);
        $next=$index===false?0:$index+1;
        if($next>=count($files)){++$this->defaults;@unlink($this->root.'/config/bg.jpg');@unlink($this->root.'/config/bg_file.txt');}
        else{copy($this->root.'/native/'.$files[$next],$this->root.'/config/bg.jpg');file_put_contents($this->root.'/config/bg_file.txt',$files[$next]);}
        return array('command_status'=>'ok');
    }
}
$root=str_replace('\\','/',dirname(__FILE__)).'/background-test-'.getmypid();foreach(array('config','data','skin/images','native') as $d)mkdir($root.'/'.$d,0770,true);
$jpg=getenv('TILES_TEST_JPEG');if(!$jpg||!is_file($jpg))throw new Exception('JPEG fixture required');$bytes=file_get_contents($jpg);
foreach(array('bg.jpg','bg_02.jpg','BG_03.JPG','poster.jpg','bg_ignore.png') as $name)file_put_contents($root.'/skin/images/'.$name,$bytes.$name);
file_put_contents($root.'/skin/images/bg_fake.jpg','not JPEG');file_put_contents($root.'/skin/images/bg_empty.jpg','');
$bg=new TestBackground($root,$root.'/data');$bg->root=$root;
ck($bg->interval()===0&&!$bg->tick($root.'/skin',100)&&$bg->zooms===0,'default off sends no commands');ck(count(TilesBackground::images($root.'/skin'))===3,'only valid bg-prefix JPEGs');
foreach(array(0,60,1800,3600) as $v){$bg->set($v,0);ck($bg->interval()===$v,'interval persisted');}
$bad=false;try{$bg->set(120,0);}catch(Exception $e){$bad=true;}ck($bad,'reject unsupported interval');
$bg->set(60,0);ck(!$bg->tick($root.'/skin',59)&&$bg->zooms===0,'first change waits full interval');
$bg->playing=true;ck(!$bg->tick($root.'/skin',60)&&$bg->zooms===0,'defer during playback');$bg->playing=false;
ck($bg->tick($root.'/skin',60),'first picture from default');$s=$bg->state();ck($s['display']==='picture'&&!isset($s['error']),'confirmed picture state');
ck(!$bg->tick($root.'/skin',119),'minute not elapsed');$lastName=trim(file_get_contents($root.'/config/bg_file.txt'));$lastHash=hash_file('sha256',$root.'/config/bg.jpg');
copy($root.'/config/bg.jpg',$root.'/skin/images/bg_duplicate.jpg');
ck($bg->tick($root.'/skin',120),'direct next picture');ck(count($bg->offered)===2,'last picture and duplicate excluded by hash');foreach($bg->offered as $f)ck(hash_file('sha256',$f)!==$lastHash,'all candidates differ');unlink($root.'/skin/images/bg_duplicate.jpg');
for($time=180;$time<=600;$time+=60){
 $previous=trim(file_get_contents($root.'/config/bg_file.txt'));$hash=hash_file('sha256',$root.'/config/bg.jpg');
 ck($bg->tick($root.'/skin',$time),'continuous direct switch');$selected=trim(file_get_contents($root.'/config/bg_file.txt'));
 ck($selected!==$previous,'source filename alternates');ck(hash_file('sha256',$root.'/config/bg.jpg')!==$hash,'actual image changes');
 $visible=array();foreach(scandir($root.'/native') as $f)if(preg_match('/\.jpg$/iD',$f))$visible[]=$f;ck($visible===array($selected),'only next selected source remains published');
 ck($bg->defaults===0,'no default transition');
}
$bg->set(1800,600);ck(!$bg->tick($root.'/skin',2399),'half hour not elapsed');ck($bg->tick($root.'/skin',2400),'half hour elapsed');
$bg->set(3600,2400);ck(!$bg->tick($root.'/skin',5999),'hour not elapsed');ck($bg->tick($root.'/skin',6000),'hour elapsed');
$selected=trim(file_get_contents($root.'/config/bg_file.txt'));$display=file_get_contents($root.'/config/bg.jpg');$bg->set(0,6000);ck(!$bg->tick($root.'/skin',10000)&&file_get_contents($root.'/config/bg.jpg')===$display,'disabled retains displayed image');
ck($bg->release()&&!is_file($root.'/data/background.json'),'reset removes state');ck(!is_file($root.'/native/1.jpg')&&!is_file($root.'/native/2.jpg'),'reset removes both staging names');ck(file_get_contents($root.'/config/bg.jpg')===$display,'reset retains native user background');
/* Upgrade the exact single-hash state from 1.0.7. */
copy($root.'/config/bg.jpg',$root.'/native/1.jpg');file_put_contents($root.'/config/bg_file.txt','1.jpg');file_put_contents($root.'/data/background.json',json_encode(array('owned_hash'=>hash_file('sha256',$root.'/native/1.jpg'),'last'=>0,'display'=>'picture')));$bg->set(60,0);
ck($bg->tick($root.'/skin',60),'legacy 1.0.7 state upgrades without reset');ck(trim(file_get_contents($root.'/config/bg_file.txt'))==='2.jpg'&&!is_file($root.'/native/1.jpg'),'migration publishes other name');ck($bg->defaults===0,'migration does not visit default');
$bg->release();copy($root.'/config/bg.jpg',$root.'/native/bg_online_service_tiles.jpg');file_put_contents($root.'/config/bg_file.txt','bg_online_service_tiles.jpg');file_put_contents($root.'/data/background.json',json_encode(array('owned_hash'=>hash_file('sha256',$root.'/native/bg_online_service_tiles.jpg'),'last'=>0)));$bg->set(60,0);
ck($bg->tick($root.'/skin',60)&&!is_file($root.'/native/bg_online_service_tiles.jpg'),'old long filename migrates safely');
file_put_contents($root.'/native/foreign.jpg','foreign');$calls=$bg->zooms;ck(!$bg->tick($root.'/skin',120)&&$bg->zooms===$calls,'foreign image stops rotation');ck(file_get_contents($root.'/native/foreign.jpg')==='foreign','foreign image preserved');
ck($bg->release()&&is_file($root.'/native/foreign.jpg'),'reset removes own files but preserves foreign file');unlink($root.'/native/foreign.jpg');
$bg->set(60,0);ck($bg->tick($root.'/skin',60),'restart after reset');$s=$bg->state();$name=$s['slot'];$owned=file_get_contents($root.'/native/'.$name);file_put_contents($root.'/native/'.$name,'external edit');
ck(!$bg->tick($root.'/skin',120)&&file_get_contents($root.'/native/'.$name)==='external edit','owned file modified externally is preserved');ck(!$bg->release(),'reset reports external edit');file_put_contents($root.'/native/'.$name,$owned);ck($bg->release(),'reset succeeds after conflict resolved');
/* One distinct image must never alternate through default. */
foreach(TilesBackground::images($root.'/skin') as $f)unlink($f);copy($jpg,$root.'/skin/images/bg.jpg');@unlink($root.'/config/bg.jpg');@unlink($root.'/config/bg_file.txt');$bg->set(60,0);
ck($bg->tick($root.'/skin',60),'single picture loads');$calls=$bg->zooms;$hash=hash_file('sha256',$root.'/config/bg.jpg');copy($jpg,$root.'/skin/images/bg_duplicate.jpg');
ck(!$bg->tick($root.'/skin',120)&&$bg->zooms===$calls&&hash_file('sha256',$root.'/config/bg.jpg')===$hash,'same image and duplicate remain displayed without a key');$s=$bg->state();ck($s['last']===120,'single image still respects timer');unlink($root.'/skin/images/bg_duplicate.jpg');
file_put_contents($root.'/skin/images/bg_02.jpg',$bytes.'other');$bg->reject=true;ck(!$bg->tick($root.'/skin',180),'native failure reported');$calls=$bg->zooms;ck(!$bg->tick($root.'/skin',181)&&$bg->zooms===$calls,'uncertain response never sends an immediate second key');$bg->reject=false;
$bg->noApply=true;$applied=$bg->tick($root.'/skin',240);$s=$bg->state();ck(!$applied&&$s['error']==='BACKGROUND_APPLY','unconfirmed native apply fails honestly');$calls=$bg->zooms;ck(!$bg->tick($root.'/skin',241)&&$bg->zooms===$calls,'failed apply respects retry guard');$bg->noApply=false;ck($bg->tick($root.'/skin',300),'rotation recovers after failure');$bg->release();
/* Recover ownership after publishing a file but before recording completion. */
$hash=hash('sha256',$bytes.'staged');file_put_contents($root.'/native/2.jpg',$bytes.'staged');file_put_contents($root.'/data/background.json',json_encode(array('owned_files'=>array(),'pending'=>array('name'=>'2.jpg','hash'=>$hash),'last'=>0)));$bg->set(60,0);
ck($bg->release()&&!is_file($root.'/native/2.jpg'),'reset recovers pending published image');
file_put_contents($root.'/native/2.tmp',$bytes.'staged');file_put_contents($root.'/data/background.json',json_encode(array('owned_files'=>array(),'pending'=>array('name'=>'2.jpg','hash'=>$hash),'last'=>0)));
ck($bg->release()&&!is_file($root.'/native/2.tmp'),'reset removes verified pending staging file');
file_put_contents($root.'/native/2.tmp','foreign temp');file_put_contents($root.'/data/background.json',json_encode(array('owned_files'=>array(),'pending'=>array('name'=>'2.jpg','hash'=>$hash),'last'=>0)));
ck(!$bg->release()&&file_get_contents($root.'/native/2.tmp')==='foreign temp','unverified staging file is preserved');unlink($root.'/native/2.tmp');$bg->release();
/* Playback starting during preparation cannot receive a background key. */
$bg->set(60,0);$bg->playSecond=true;$bg->resetStatus();$calls=$bg->zooms;ck(!$bg->tick($root.'/skin',60)&&$bg->zooms===$calls,'playback race stops before native key');$bg->playSecond=false;$bg->playing=false;$bg->release();
$unavailable=new TilesBackground($root,$root.'/data');$unavailable->set(60,0);$unavailable->tick($root.'/skin',60);$failure=$unavailable->state();ck($failure['error']==='BACKGROUND_CONTROL','missing CGI diagnoses before staging');
function cleanBgTest($p){foreach(scandir($p) as $n)if($n!=='.'&&$n!=='..'){if(is_dir($p.'/'.$n))cleanBgTest($p.'/'.$n);else unlink($p.'/'.$n);}rmdir($p);}
cleanBgTest($root);echo 'PASS '.$n." background checks\n";
