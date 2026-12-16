<?php
require_once dirname(__FILE__).'/android_overlay.php';
require_once dirname(__FILE__).'/service_spacing.php';
/* Service image rollback and independent preferences; Android uses its own overlay. */
class ServiceTiles {
    const ID = 'online_service_tiles';
    private $base; private $data; private $state;
    function __construct($base,$data) {
        $this->base=rtrim(str_replace('\\','/',$base),'/');
        $this->data=rtrim(str_replace('\\','/',$data),'/');
        $this->safe($this->data.'/state.json',true);
        if(!is_dir($this->data) && !@mkdir($this->data,0770,true))throw new Exception('STATE_WRITE_FAILED');
    }
    private function safe($p,$own=false) {
        if(strpos($p,"\0")!==false || preg_match('~(?:^|/)\.\.(?:/|$)~',$p))throw new Exception('UNSAFE_PATH');
        $prefix=$own ? $this->data.'/' : $this->base.'/flashdata/';
        if(strpos($p,$prefix)!==0 || strpos($p,'/firmware')!==false || strpos($p,'/dune_skin/')!==false)throw new Exception('UNSAFE_PATH');
        if(!$own && !preg_match('~/flashdata/(?:movie_services/icons/small/[A-Za-z0-9_-]+\.(?:png|jpg)|plugins/cbilling_media_library_test/icons/service[-A-Za-z0-9_]*\.png)$~D',$p))throw new Exception('UNSAFE_TARGET');
        for($d=$p;strlen($d)>strlen($this->base);$d=dirname($d))if(is_link($d))throw new Exception('SYMLINK_TARGET');
    }
    private function readState() {
        $f=$this->data.'/state.json';
        if(!is_file($f))return array('schema'=>5,'mode'=>'default','android_mode'=>'default','grid_mode'=>'default','spacing'=>0,'records'=>array());
        $s=json_decode(file_get_contents($f),true);
        if(!is_array($s)||!isset($s['schema'],$s['mode'],$s['records'])||!in_array($s['schema'],array(1,2,3,4,5),true)||!is_array($s['records']))throw new Exception('STATE_INVALID');
        if($s['schema']===1)$s['android_mode']=$s['mode'];
        if($s['schema']<3){$s['grid_mode']='default';$s['schema']=3;}
        if($s['schema']<5)$s['spacing']=0;
        $s['schema']=5;
        if(!isset($s['spacing'])||!ServiceTileSpacing::valid($s['spacing']))throw new Exception('STATE_INVALID');
        if(!isset($s['android_mode'],$s['grid_mode'])||!in_array($s['mode'],array('default','skin'),true)||!in_array($s['android_mode'],array('default','skin'),true)||!in_array($s['grid_mode'],array('default','skin'),true))throw new Exception('STATE_INVALID');
        return $s;
    }
    private function atomic($p,$bytes,$own=false) {
        $this->safe($p,$own);
        if(is_file($p) && file_get_contents($p)===$bytes)return false;
        if(!is_dir(dirname($p)) && !@mkdir(dirname($p),0770,true))throw new Exception('WRITE_FAILED');
        $tmp=$p.'.tiles.'.getmypid();
        if(@file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new Exception('WRITE_FAILED');
        @chmod($tmp,is_file($p)?fileperms($p)&0777:0644);
        $renamed=false;for($i=0;$i<8;$i++){if(@rename($tmp,$p)){$renamed=true;break;}usleep(20000);}
        if(!$renamed){@unlink($tmp);throw new Exception('WRITE_FAILED');}
        return true;
    }
    private function save() {
        $j=json_encode($this->state);if($j===false)throw new Exception('STATE_INVALID');
        $this->atomic($this->data.'/state.json',$j,true);
    }
    public function mode($kind='services') {$s=$this->readState();return $kind==='grid'?$s['grid_mode']:($kind==='android'?$s['android_mode']:$s['mode']);}
    public function spacing(){$s=$this->readState();return $s['spacing'];}
    public function active() {$s=$this->readState();return $s['mode']==='skin'||$s['android_mode']==='skin'||$s['grid_mode']==='skin'||$s['spacing']>0;}
    public function contextMenu($enabled) {
        $file=$this->data.'/context_menu.txt';$value=$enabled?'enabled':'disabled';
        if(trim((string)@file_get_contents($file))===$value)return false;
        if($enabled){$a=new AndroidTilesOverlay($this->base,$this->data);$a->preflight(false,true);}
        $this->atomic($file,$value,true);return true;
    }
    public function skinDir() {
        $raw=@file_get_contents($this->base.'/tmp/dune_skin_dir.txt');
        if(!preg_match('/^\s*skin_dir\s*=\s*(.+)$/m',(string)$raw,$m))return null;
        $d=rtrim(trim($m[1]," \t\r\n\"'"),'/');
        if($d==='' || $d[0]!=='/' || strpos($d,'..')!==false || strpos($d,"\0")!==false)return null;
        if($this->base!=='' && strpos($d,$this->base.'/')!==0)$d=$this->base.$d;
        return is_file($d.'/dune_skin_config.xml')?$d:null;
    }
    private static function norm($s) {return strtolower(preg_replace('/[^A-Za-z0-9]/','',$s));}
    public static function choose($id,$pngs) {
        $n=strtolower($id);if(isset($pngs[$n]))return $pngs[$n];
        $aliases=array('netflix2'=>array('netflix'),'max'=>array('hbomax'),'cbmllibrary'=>array('cbilling'),'amazonprimevideo'=>array('primevideo','amazonprime'));
        $key=self::norm($id);
        foreach($pngs as $name=>$file)if(self::norm($name)===$key)return $file;
        if(isset($aliases[$key]))foreach($aliases[$key] as $alias)foreach($pngs as $name=>$file)if(self::norm($name)===$alias)return $file;
        return null;
    }
    public function plan() {
        $skin=$this->skinDir();$pngs=array();$plan=array();
        if(!$skin)return $plan;
        $dir=$skin.'/plugins/icons/shell_ext/icons/small';
        $names=@scandir($dir);if(!$names)return $plan;
        foreach($names as $name)if(preg_match('/^(.+)\.png$/iD',$name,$m) && is_file($dir.'/'.$name))$pngs[strtolower($m[1])]=$dir.'/'.$name;
        $store=null;
        foreach(array('persistfs','flashdata') as $s)if(is_file($this->base.'/'.$s.'/movie_services/config.json')){$store=$this->base.'/'.$s.'/movie_services';break;}
        /* persistfs may be read-only or mounted differently; only mutable flashdata is supported. */
        if(!$store || strpos($store,$this->base.'/flashdata/')!==0)throw new Exception('UNSUPPORTED_STORAGE');
        $cfg=json_decode(file_get_contents($store.'/config.json'),true);
        if(!isset($cfg['movie_services_config']['services'])||!is_array($cfg['movie_services_config']['services']))throw new Exception('SERVICES_INVALID');
        foreach($cfg['movie_services_config']['services'] as $s) {
            if(!isset($s['id'])||!preg_match('/^[A-Za-z0-9_-]+$/D',$s['id']))continue;
            $id=$s['id'];$src=self::choose($id,$pngs);if(!$src)continue;
            $size=@filesize($src);$info=@getimagesize($src);
            if(!$size || $size>4194304 || !$info || $info[2]!==IMAGETYPE_PNG)continue;
            $bytes=file_get_contents($src);$targets=array();
            foreach(array('png','jpg') as $ext)if(is_file($store.'/icons/small/'.$id.'.'.$ext))$targets[]=$store.'/icons/small/'.$id.'.'.$ext;
            if(!$targets)$targets[]=$store.'/icons/small/'.$id.'.png';
            if($id==='cbml_library') {
                /* Its own supplier references a separate service image; never touch its entry icon. */
                foreach(array('movies','series') as $tab) {
                    $menu=json_decode(@file_get_contents($this->base.'/flashdata/plugins_epfs/rows_menu_config_'.$tab.'.json'),true);
                    if(!isset($menu['rows_menu_items']))continue;
                    foreach($menu['rows_menu_items'] as $item)if(isset($item['name'],$item['epf_id'],$item['small_icon_url']) && $item['name']==='cbilling_media_library_test' && $item['epf_id']==='cbml_'.$tab && preg_match('~^plugin_file://%cbilling_media_library_test%/icons/(service[-A-Za-z0-9_]*\.png)$~D',$item['small_icon_url'],$m)) {
                        $f=$this->base.'/flashdata/plugins/cbilling_media_library_test/icons/'.$m[1];if(is_file($f))$targets[]=$f;
                    }
                }
            }
            foreach(array_unique($targets) as $target){$this->safe($target);$plan[$target]=$bytes;}
        }
        return $plan;
    }
    private function restore($path,$record) {
        $this->safe($path);
        if(!is_file($path) || hash_file('sha256',$path)!==$record['applied'])return;
        if($record['original']===null){if(!@unlink($path))throw new Exception('RESTORE_FAILED');}
        else {
            $b=base64_decode($record['original'],true);if($b===false)throw new Exception('STATE_INVALID');
            $this->atomic($path,$b);
        }
    }
    public function sync($mode=null,$androidMode=null,$gridMode=null,$spacing=null) {
        $lock=@fopen($this->data.'/sync.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new Exception('LOCK_FAILED');
        try {
            $this->state=$this->readState();
            if($spacing!==null&&!ServiceTileSpacing::valid($spacing))throw new Exception('SPACING_INVALID');
            if($mode!==null && !in_array($mode,array('default','skin'),true))throw new Exception('MODE_INVALID');
            if($androidMode!==null && !in_array($androidMode,array('default','skin'),true))throw new Exception('MODE_INVALID');
            if($gridMode!==null && !in_array($gridMode,array('default','skin'),true))throw new Exception('MODE_INVALID');
            $next=$mode===null?$this->state['mode']:$mode;
            $nextAndroid=$androidMode===null?$this->state['android_mode']:$androidMode;
            $nextGrid=$gridMode===null?$this->state['grid_mode']:$gridMode;
            $plan=$next==='skin'?$this->plan():array();
            $android=new AndroidTilesOverlay($this->base,$this->data);
            $androidCount=$nextAndroid==='skin'?$android->countIcons():0;
            $gridSettings=$nextGrid==='skin'?AndroidTileGrid::settings($this->base):null;
            $menu=trim((string)@file_get_contents($this->data.'/context_menu.txt'))==='enabled';
            if($androidCount||$gridSettings||$menu)$android->preflight($gridSettings!==null,$menu);
            if($mode==='skin' && !$plan)throw new Exception('NO_SKIN_PNG');
            if($androidMode==='skin' && !$androidCount)throw new Exception('NO_ANDROID_ICONS');
            if($gridMode==='skin' && !$gridSettings)throw new Exception('NO_THEME_GRID');
            $this->state['mode']=$next;$this->state['android_mode']=$nextAndroid;$this->state['grid_mode']=$nextGrid;
            if($spacing!==null)$this->state['spacing']=$spacing;
            $this->save();
            $androidError=null;
            try{$android->sync($androidCount>0,$gridSettings!==null,$menu);}
            catch(Exception $e){if($next==='default'&&$nextAndroid==='default'&&$nextGrid==='default'&&$this->state['spacing']===0&&!$menu)$androidError=$e;else throw $e;}
            foreach($this->state['records'] as $path=>$record)if(!isset($plan[$path])) {
                $this->restore($path,$record);unset($this->state['records'][$path]);$this->save();
            }
            foreach($plan as $path=>$bytes) {
                $hash=hash('sha256',$bytes);$current=is_file($path)?file_get_contents($path):null;
                $old=isset($this->state['records'][$path])?$this->state['records'][$path]:null;
                if(!$old || ($current!==null && hash('sha256',$current)!==$old['applied'])) {
                    if($current!==null && strlen($current)>8388608)throw new Exception('IMAGE_TOO_LARGE');
                    $old=array('original'=>$current===null?null:base64_encode($current),'applied'=>$hash);
                }
                $old['applied']=$hash;$this->state['records'][$path]=$old;
                /* Persist rollback data before the first image mutation. */
                $this->save();$this->atomic($path,$bytes);
            }
            $gaps=new ServiceTileSpacing($this->base,$this->data);$gaps->sync($this->state['spacing']);
            if($androidError!==null)throw $androidError;
            $count=count($plan)+$androidCount;flock($lock,LOCK_UN);fclose($lock);return $count;
        }catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);throw $e;}
    }
}
