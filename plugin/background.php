<?php
require_once dirname(__FILE__).'/native_control.php';
/* PHP 5.3. Alternate source names while exposing only the next JPEG.
   Native /config/bg.jpg remains displayed until the single ZOOM transition. */
class TilesBackground {
    private $base; private $data;
    function __construct($base,$data){$this->base=rtrim($base,'/');$this->data=rtrim($data,'/');}
    public function state(){$s=json_decode((string)@file_get_contents($this->data.'/background.json'),true);return is_array($s)?$s:array('interval'=>0);}
    public function interval(){$n=trim((string)@file_get_contents($this->data.'/background-interval.txt'));return in_array($n,array('0','60','1800','3600'),true)?(int)$n:0;}
    private function save($s){
        $p=$this->data.'/background.json';$tmp=$p.'.tmp.'.getmypid();
        if(is_link($p)||is_link($tmp))throw new Exception('BACKGROUND_FOLDER_BUSY');
        $raw=json_encode($s);if($raw===false||file_put_contents($tmp,$raw,LOCK_EX)!==strlen($raw)||!rename($tmp,$p))throw new Exception('BACKGROUND_WRITE');
    }
    public function set($n,$now=null){
        if(!in_array($n,array(0,60,1800,3600),true))throw new Exception('BACKGROUND_INTERVAL');
        if(is_link($this->data.'/background.lock'))throw new Exception('BACKGROUND_FOLDER_BUSY');
        $lock=@fopen($this->data.'/background.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new Exception('BACKGROUND_WRITE');
        try{$s=$this->state();$s['last']=$now===null?time():$now;unset($s['retry']);$this->save($s);$p=$this->data.'/background-interval.txt';$tmp=$p.'.tmp.'.getmypid();if(is_link($p)||is_link($tmp))throw new Exception('BACKGROUND_FOLDER_BUSY');if(file_put_contents($tmp,(string)$n,LOCK_EX)!==strlen((string)$n)||!rename($tmp,$p))throw new Exception('BACKGROUND_WRITE');}
        catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);throw $e;}
        flock($lock,LOCK_UN);fclose($lock);
    }
    public static function images($skin){$out=array();if(!$skin)return $out;foreach((array)@scandir($skin.'/images') as $n){$p=$skin.'/images/'.$n;if(preg_match('/^bg.*\.jpg$/iD',$n)&&is_file($p)&&!is_link($p)&&filesize($p)>0&&filesize($p)<=16777216){$i=@getimagesize($p);if($i&&$i[2]===IMAGETYPE_JPEG)$out[]=$p;}}sort($out,SORT_STRING);return $out;}
    protected function command($query){try{return TilesNativeControl::call($this->base,$query);}catch(Exception $e){throw new Exception('BACKGROUND_CONTROL');}}
    protected function folder(){return '/storage/emulated/0/DuneHD/dune_background';}
    protected function choose($files){return $files[mt_rand(0,count($files)-1)];}
    protected function pause(){usleep(100000);}
    private function hashValid($h){return is_string($h)&&preg_match('/^[a-f0-9]{64}$/D',$h);}
    private function owned($s){
        $out=array();
        if(isset($s['owned_files'])){
            if(!is_array($s['owned_files']))throw new Exception('BACKGROUND_FOLDER_BUSY');
            foreach($s['owned_files'] as $name=>$hash){if(!in_array($name,array('1.jpg','2.jpg','bg_online_service_tiles.jpg'),true)||!$this->hashValid($hash))throw new Exception('BACKGROUND_FOLDER_BUSY');$out[$name]=$hash;}
        }elseif(isset($s['owned_hash'])){
            if(!$this->hashValid($s['owned_hash']))throw new Exception('BACKGROUND_FOLDER_BUSY');
            $out=array('1.jpg'=>$s['owned_hash'],'bg_online_service_tiles.jpg'=>$s['owned_hash']);
        }
        return $out;
    }
    private function inventory(&$s,$strict){
        $dir=$this->folder();if(is_link($dir))throw new Exception('BACKGROUND_FOLDER_BUSY');$owned=$this->owned($s);
        if(!is_dir($dir))return $owned;
        $pending=isset($s['pending'])?$s['pending']:null;
        if($pending!==null){
            if(!is_array($pending)||!isset($pending['name'],$pending['hash'])||!in_array($pending['name'],array('1.jpg','2.jpg'),true)||!$this->hashValid($pending['hash']))throw new Exception('BACKGROUND_FOLDER_BUSY');
            $p=$dir.'/'.$pending['name'];if(is_file($p)&&!is_link($p)&&hash_file('sha256',$p)===$pending['hash'])$owned[$pending['name']]=$pending['hash'];
        }
        foreach(array('1.tmp','2.tmp') as $name){
            $p=$dir.'/'.$name;if(!file_exists($p)&&!is_link($p))continue;
            if(is_link($p)||!$pending||$name!==str_replace('.jpg','.tmp',$pending['name'])||hash_file('sha256',$p)!==$pending['hash'])throw new Exception('BACKGROUND_FOLDER_BUSY');
            if(!@unlink($p))throw new Exception('BACKGROUND_WRITE');
        }
        foreach($owned as $name=>$hash){$p=$dir.'/'.$name;if((file_exists($p)||is_link($p))&&(is_link($p)||!is_file($p)||hash_file('sha256',$p)!==$hash))throw new Exception('BACKGROUND_FOLDER_BUSY');}
        if($strict)foreach(scandir($dir) as $name)if(preg_match('/\.jpg$/iD',$name)&&!isset($owned[$name]))throw new Exception('BACKGROUND_FOLDER_BUSY');
        return $owned;
    }
    public function release(){
        $this->set(0);
        $lock=@fopen($this->data.'/background.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return false;}
        try{
            $s=$this->state();$owned=$this->inventory($s,false);
            foreach($owned as $name=>$hash){$p=$this->folder().'/'.$name;if(is_file($p)&&!@unlink($p))throw new Exception('BACKGROUND_WRITE');}
            if(is_file($this->data.'/background.json')&&!@unlink($this->data.'/background.json'))throw new Exception('BACKGROUND_WRITE');
            flock($lock,LOCK_UN);fclose($lock);return true;
        }catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);return false;}
    }
    public function tick($skin,$now){
        if(!$this->interval())return false;
        if(is_link($this->data.'/background.lock'))return false;
        $lock=@fopen($this->data.'/background.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return false;}
        try{$result=$this->run($skin,$now);flock($lock,LOCK_UN);fclose($lock);return $result;}
        catch(Exception $e){$s=$this->state();$s['error']=in_array($e->getMessage(),array('BACKGROUND_EMPTY','BACKGROUND_FOLDER_BUSY','BACKGROUND_CONTROL','BACKGROUND_WRITE','BACKGROUND_APPLY'),true)?$e->getMessage():'BACKGROUND_FAILED';$s['retry']=$now+60;try{$this->save($s);}catch(Exception $ignored){}flock($lock,LOCK_UN);fclose($lock);return false;}
    }
    private function run($skin,$now){
        $s=$this->state();$interval=$this->interval();if(!$interval)return false;
        if(isset($s['retry'])&&$now<$s['retry'])return false;
        if(!isset($s['last'])||$now<$s['last']){$s['last']=$now;$this->save($s);return false;}
        if($now-$s['last']<$interval)return false;
        $files=self::images($skin);if(!$files)throw new Exception('BACKGROUND_EMPTY');
        $status=$this->command('cmd=status');if(!isset($status['player_state'])||$status['player_state']!=='navigator')return false;
        $dir=$this->folder();if(is_link($dir))throw new Exception('BACKGROUND_FOLDER_BUSY');
        if(!is_dir($dir)&&!@mkdir($dir,0770,true))throw new Exception('BACKGROUND_WRITE');
        $owned=$this->inventory($s,true);
        $bg=$this->base.'/config/bg.jpg';$selected=$this->base.'/config/bg_file.txt';if(is_link($bg)||is_link($selected))throw new Exception('BACKGROUND_FOLDER_BUSY');
        $current=is_file($bg)?hash_file('sha256',$bg):false;
        $candidates=array();foreach($files as $file)if(hash_file('sha256',$file)!==$current)$candidates[]=$file;
        /* A sole distinct image stays displayed. No default just to reload it. */
        if(!$candidates){$s['last']=$now;$s['display']='picture';unset($s['retry'],$s['error']);$this->save($s);return false;}
        $file=$this->choose($candidates);$bytes=file_get_contents($file);$hash=hash('sha256',$bytes);
        $active=trim((string)@file_get_contents($selected));
        $name=$active==='1.jpg'?'2.jpg':($active==='2.jpg'?'1.jpg':(isset($s['slot'])&&$s['slot']==='1.jpg'?'2.jpg':'1.jpg'));
        $dest=$dir.'/'.$name;$tmp=$dir.'/'.str_replace('.jpg','.tmp',$name);
        $s['owned_files']=$owned;$s['pending']=array('name'=>$name,'hash'=>$hash);$this->save($s);
        if(file_exists($tmp)||is_link($tmp)||is_link($dest))throw new Exception('BACKGROUND_FOLDER_BUSY');
        /* Shared Android storage cannot flock; background.lock serializes us. */
        if(file_put_contents($tmp,$bytes)!==strlen($bytes))throw new Exception('BACKGROUND_WRITE');
        if(file_exists($dest)&&(!isset($owned[$name])||hash_file('sha256',$dest)!==$owned[$name]))throw new Exception('BACKGROUND_FOLDER_BUSY');
        if(!@rename($tmp,$dest))throw new Exception('BACKGROUND_WRITE');
        $owned[$name]=$hash;$s['owned_files']=$owned;$this->save($s);
        /* Native copy remains on screen; expose only the differently named next source. */
        foreach($owned as $old=>$oldhash)if($old!==$name){
            $p=$dir.'/'.$old;if(file_exists($p)||is_link($p)){if(is_link($p)||hash_file('sha256',$p)!==$oldhash)throw new Exception('BACKGROUND_FOLDER_BUSY');if(!@unlink($p))throw new Exception('BACKGROUND_WRITE');}
            unset($owned[$old]);
        }
        $s['owned_files']=$owned;$s['owned_hash']=$hash;$s['slot']=$name;unset($s['pending']);
        /* Persist attempt before key; an uncertain reply must not send a second key. */
        $s['last']=$now;$this->save($s);
        $r=$this->command('cmd=status');if(!isset($r['player_state'])||$r['player_state']!=='navigator')return false;
        $r=$this->command('cmd=ir_code&ir_code=FD02BF00');if(isset($r['command_status'])&&$r['command_status']!=='ok')throw new Exception('BACKGROUND_CONTROL');
        $applied=false;
        for($i=0;$i<20;$i++){$this->pause();clearstatcache();if(is_file($bg)&&hash_file('sha256',$bg)===$hash&&trim((string)@file_get_contents($selected))===$name){$applied=true;break;}}
        if(!$applied)throw new Exception('BACKGROUND_APPLY');
        $s['source']=$file;$s['picture_hash']=$hash;$s['display']='picture';unset($s['index'],$s['retry'],$s['error']);$this->save($s);return true;
    }
}
