<?php
require_once dirname(__FILE__).'/ui_font.php';
/* Native installation with a human confirmation. No ui_ttf_font GUI action,
   no simulated confirmation keys, no changes to firmware or subtitles. */
class NativeFontInstaller extends TilesUiFont {
    protected function api($q){return TilesNativeControl::json($this->base,$q);}
    protected function stageRoot(){return '/storage/emulated/0/DuneHD/.icons_ui_fonts';}
    protected function stageUrl(){return 'sdcard:///DuneHD/.icons_ui_fonts';}
    protected function pause(){usleep(250000);}
    protected function now(){return time();}
    protected function actualSetting(){
        $raw=(string)@file_get_contents($this->base.'/config/settings.properties');
        if(!preg_match('/^\s*ui_ttf_font\s*=\s*([A-Za-z0-9_.-]+)\s*$/m',$raw,$m))throw new Exception('FONT_CONTROL');return $m[1];
    }
    protected function values(){
        $p=$this->base.'/config/ttf_config.json';if(!is_file($p))$p=$this->base.'/firmware/config/ttf_config.json';
        $c=json_decode((string)@file_get_contents($p),true);$out=array();
        if(!isset($c['fonts'])||!is_array($c['fonts']))throw new Exception('FONT_UNSUPPORTED');
        foreach($c['fonts'] as $f)if(isset($f['id'],$f['path'])&&preg_match('/^[A-Za-z0-9_.-]+$/D',$f['id'])&&strpos($f['path'],'/firmware/fonts/')===0&&is_file($this->base.$f['path']))$out[]=$f['id'];
        if(is_file($this->base.'/config/ui_custom_font.ttf'))$out[]='custom';return $out;
    }
    public function job(){
        $p=$this->data.'/font-install.json';if(!is_file($p))return null;$this->safe($p);$j=json_decode(file_get_contents($p),true);
        if(!is_array($j)||!isset($j['id'],$j['phase'])||!preg_match('/^[a-f0-9]{32}$/D',$j['id']))throw new Exception('FONT_STATE');return $j;
    }
    private function saveJob($j){$this->write($this->data.'/font-install.json',json_encode($j));}
    private function alive($j){$r=$this->job();return $r&&$r['id']===$j['id']&&in_array($r['phase'],array('queued','opening','waiting'),true);}
    private function updateJob(&$j,$phase,$error=null){if(!$this->alive($j))throw new Exception('FONT_CANCELLED');$j['phase']=$phase;if($error!==null)$j['error']=$error;$this->saveJob($j);}
    private function stage($id,$bytes){
        $root=$this->stageRoot();if(is_link($root)||is_link(dirname($root))||!is_dir(dirname($root)))throw new Exception('FONT_UNSUPPORTED');
        if(!is_dir($root)){if(!@mkdir($root,0770)||file_put_contents($root.'/.owner','online_service_tiles')!==20)throw new Exception('FONT_WRITE');}
        if(is_link($root.'/.owner')||@file_get_contents($root.'/.owner')!=='online_service_tiles')throw new Exception('FONT_STAGE_BUSY');
        $dir=$root.'/'.$id;if(file_exists($dir)||is_link($dir)||!@mkdir($dir,0770))throw new Exception('FONT_STAGE_BUSY');
        if(file_put_contents($dir.'/.owner',$id)!==32||file_put_contents($dir.'/Font.ttf',$bytes)!==strlen($bytes))throw new Exception('FONT_WRITE');
    }
    private function cleanStage($j){
        if(!isset($j['source_hash'])||$j['source_hash']===null)return;
        $root=$this->stageRoot();$dir=$root.'/'.$j['id'];if(!is_dir($dir))return;
        if(is_link($root)||is_link($dir)||is_link($dir.'/.owner')||@file_get_contents($dir.'/.owner')!==$j['id'])throw new Exception('FONT_STAGE_BUSY');
        $f=$dir.'/Font.ttf';if(is_link($f)||(is_file($f)&&hash_file('sha256',$f)!==$j['source_hash']))throw new Exception('FONT_STAGE_BUSY');
        if(is_file($f)&&!@unlink($f))throw new Exception('FONT_WRITE');
        if(array_values(array_diff(scandir($dir),array('.','..')))!==array('.owner'))throw new Exception('FONT_STAGE_BUSY');
        if(!@unlink($dir.'/.owner')||!@rmdir($dir))throw new Exception('FONT_WRITE');
        if(@file_get_contents($root.'/.owner')==='online_service_tiles'&&array_values(array_diff(scandir($root),array('.','..')))===array('.owner')){@unlink($root.'/.owner');@rmdir($root);}
    }
    public function set($skin,$selection){
        $old=$this->job();if($old&&in_array($old['phase'],array('queued','opening','waiting'),true))throw new Exception('FONT_BUSY');
        if($old)$this->cancel();
        $s=$this->state();$newBackup=false;$bytes=null;
        if($selection==='default'&&!$s){$this->clearPending();return false;}
        if($selection!=='default'){$fonts=self::fonts($skin);if(!isset($fonts[$selection]))throw new Exception('FONT_MISSING');$bytes=file_get_contents($fonts[$selection]['file']);}
        $this->clearPending();
        $backup=$this->data.'/ui-font-original.ttf';$slot=$this->base.'/config/ui_custom_font.ttf';$this->safe($slot);$this->safe($backup);
        if(!$s){
            if(is_file($backup))throw new Exception('FONT_STATE');
            $s=array('original_setting'=>$this->actualSetting(),'original_hash'=>is_file($slot)?hash_file('sha256',$slot):null);
            if($s['original_hash']!==null){$original=file_get_contents($slot);if(strlen($original)>8388608)throw new Exception('FONT_STATE');$this->write($backup,$original);$newBackup=true;}
        }elseif($s['original_hash']!==null&&(!is_file($backup)||hash_file('sha256',$backup)!==$s['original_hash']))throw new Exception('FONT_STATE');
        $kind='file';$mode='custom';
        if($selection==='default'){
            $mode=$s['original_setting'];
            if($mode==='custom'&&$s['original_hash']!==null)$bytes=file_get_contents($backup);
            else{$kind='builtin';if($mode==='custom')$mode='regular';}
        }
        $id=md5(uniqid('',true).mt_rand());$j=array('id'=>$id,'phase'=>'queued','selection'=>$selection,'kind'=>$kind,'mode'=>$mode,'original'=>$s,'new_backup'=>$newBackup,'source_hash'=>$bytes===null?null:hash('sha256',$bytes),'created'=>$this->now());
        try{if($bytes!==null)$this->stage($id,$bytes);$this->saveJob($j);}catch(Exception $e){try{$this->cleanStage($j);}catch(Exception $ignored){}if($newBackup&&!$this->state())@unlink($backup);throw $e;}
        return true;
    }
    public function start(){
        $php=$this->base.'/firmware_ext/php/php-cgi';if(!is_file($php))throw new Exception('FONT_CONTROL');
        $env='FS_PREFIX='.escapeshellarg($this->base).' LD_LIBRARY_PATH='.escapeshellarg($this->base.'/lib:'.$this->base.'/firmware/lib:'.$this->base.'/firmware_ext/lib');
        exec($env.' '.escapeshellarg($php).' -q -f '.escapeshellarg(dirname(__FILE__).'/font_worker.php').' < /dev/null > /dev/null 2>&1 &');
    }
    public function cancel(){
        $this->safe($this->data.'/ui-font.lock');$lock=fopen($this->data.'/ui-font.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new Exception('FONT_WRITE');
        try{$this->cancelLocked();flock($lock,LOCK_UN);fclose($lock);}catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);throw $e;}
    }
    private function cancelLocked(){
        $j=$this->job();if(!$j)return;$j['phase']='cancelled';$this->saveJob($j);$this->cleanStage($j);
        if(!empty($j['new_backup'])&&!$this->state()){@unlink($this->data.'/ui-font-original.ttf');}
    }
    public function release(){$this->cancel();$this->clearPending();$ok=parent::release();$p=$this->data.'/font-install.json';if(is_file($p)&&!@unlink($p))throw new Exception('FONT_WRITE');return $ok;}
    public function sync($skin){}
    public function selection(){try{$s=$this->state();$slot=$this->base.'/config/ui_custom_font.ttf';return $s&&is_file($slot)&&hash_file('sha256',$slot)===$s['applied_hash']?$s['selection']:'default';}catch(Exception $e){return 'default';}}
    public function status(){try{$j=$this->job();if(!$j||$j['phase']==='cancelled')return null;if(in_array($j['phase'],array('queued','opening','waiting'),true))return $j['kind']==='file'?'Подтвердите «TTF-шрифт для UI» в штатном окне Дуни.':'Подтвердите прежний шрифт в настройках Дуни.';if(isset($j['error']))return $j['error']==='FONT_UI_NOT_SELECTED'?'Шрифт UI не изменён. Выберите «TTF-шрифт для UI».':'Шрифт не применён: '.$j['error'];return null;}catch(Exception $e){return 'Не удалось прочитать состояние установки шрифта.';}}
    private function ui(){ $r=$this->api('cmd=ui_state');if(!isset($r['ui_state']['screen'])||$r['player_state']!=='navigator')throw new Exception('FONT_SCREEN_CHANGED');return $r['ui_state']; }
    private function folder($u){return isset($u['screen']['folder_id'])?rtrim($u['screen']['folder_id'],'/'):'';}
    private function ownFileUi($u,$j){$p=$this->stageUrl().'/'.$j['id'];$f=$this->folder($u);return $f===$p||$f===$p.'/Font.ttf';}
    private function button($d,$prefix){if(!isset($d['items']))return null;foreach($d['items'] as $i)if(isset($i['id'],$i['control_type'])&&$i['control_type']==='button'&&strpos($i['id'],$prefix.':')===0)return $i['id'];return null;}
    private function enter($id){$r=$this->api('cmd=ui_action_enter&timeout=2&item_id='.rawurlencode($id));if(isset($r['command_status'])&&!in_array($r['command_status'],array('ok','timeout'),true))throw new Exception('FONT_CONTROL');}
    private function launch($url){$r=$this->api('cmd=launch_media_url&timeout=2&media_url='.rawurlencode($url));if(isset($r['command_status'])&&!in_array($r['command_status'],array('ok','timeout'),true))throw new Exception('FONT_CONTROL');}
    private function clearPending(){
        /* Our confirmed native choice supersedes old 1.0.5/1.0.6 pending font
           requests. Preserve every unrelated pending preference verbatim. */
        $p=$this->base.'/config/merge_settings.properties';if(!is_file($p))return;$this->safe($p);$raw=file_get_contents($p);if(strlen($raw)>1048576)throw new Exception('FONT_STATE');
        $new=preg_replace('/^[ \t]*ui_ttf_font[ \t]*=.*(?:\r?\n|$)/m','',$raw);
        if($new===$raw)return;if(file_get_contents($p)!==$raw)throw new Exception('FONT_CHANGED');
        if(trim($new)===''){if(!@unlink($p))throw new Exception('FONT_WRITE');}else $this->write($p,$new);
    }
    private function finish($j){
        $this->safe($this->data.'/ui-font.lock');$lock=fopen($this->data.'/ui-font.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new Exception('FONT_WRITE');
        try{$this->commit($j);flock($lock,LOCK_UN);fclose($lock);}catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);throw $e;}
    }
    private function commit($j){
        if(!$this->alive($j))throw new Exception('FONT_CANCELLED');$s=$j['original'];$slot=$this->base.'/config/ui_custom_font.ttf';
        if($j['selection']==='default'){
            if($j['kind']==='builtin'){
                $active=$this->state();$current=is_file($slot)?hash_file('sha256',$slot):null;
                if($active&&$current!==$active['applied_hash']&&$current!==$active['original_hash'])throw new Exception('FONT_CHANGED');
                if($s['original_hash']!==null){$b=$this->data.'/ui-font-original.ttf';if(hash_file('sha256',$b)!==$s['original_hash'])throw new Exception('FONT_STATE');$this->write($slot,file_get_contents($b));}elseif(is_file($slot)&&!@unlink($slot))throw new Exception('FONT_WRITE');
            }
            @unlink($this->data.'/ui-font.json');@unlink($this->data.'/ui-font-original.ttf');
        }else{$s['selection']=$j['selection'];$s['applied_hash']=$j['source_hash'];$this->write($this->data.'/ui-font.json',json_encode($s));}
        $this->clearPending();$this->cleanStage($j);$j['phase']='done';unset($j['error']);$this->saveJob($j);
    }
    public function run(){
        $lock=@fopen($this->data.'/font-installer.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);return;}
        $j=null;
        try{
            $j=$this->job();if(!$j||$j['phase']!=='queued'){flock($lock,LOCK_UN);fclose($lock);return;}
            /* Let the combobox callback close before opening native controls. */
            $this->pause();$u=$this->ui();if($this->folder($u)!=='plugin://online_service_tiles/home'||!empty($u['dialogs']))throw new Exception('FONT_SCREEN_CHANGED');
            $this->updateJob($j,'opening');
            if($j['kind']==='file')$this->launch('embedded_app://{name=file_browser}{url='.$this->stageUrl().'/'.$j['id'].'}');
            else $this->launch('embedded_app://{name=setup}{kind=appearance_main}');
            $ready=false;
            for($i=0;$i<30;$i++){if(!$this->alive($j))throw new Exception('FONT_CANCELLED');$u=$this->ui();if($j['kind']==='file'&&$this->ownFileUi($u,$j)&&!empty($u['dialogs'])){$d=end($u['dialogs']);if($d['type']==='choice'&&$this->button($d,'2')&&$this->button($d,'3')&&$this->button($d,'4')){$ready=true;break;}}if($j['kind']==='file'&&$this->ownFileUi($u,$j)&&empty($u['dialogs'])){$this->enter('Font.ttf');$ready=true;break;}if($j['kind']==='builtin'&&$this->folder($u)==='setup://appearance_main'&&empty($u['dialogs'])){foreach($u['screen']['items'] as $item)if(isset($item['id'],$item['control_type'])&&$item['id']==='ui_ttf_font'&&$item['control_type']==='combobox'){$this->enter('ui_ttf_font');$ready=true;break;}if($ready)break;}$this->pause();}
            if(!$ready)throw new Exception('FONT_UNSUPPORTED');$this->updateJob($j,'waiting');$until=$this->now()+300;$shown=false;$showUntil=$this->now()+10;
            while($this->now()<$until){
                if(!$this->alive($j))throw new Exception('FONT_CANCELLED');$u=$this->ui();$dialogs=isset($u['dialogs'])?$u['dialogs']:array();$d=$dialogs?end($dialogs):null;
                if($j['kind']==='file'){
                    if(!$this->ownFileUi($u,$j))throw new Exception('FONT_CANCELLED');
                    /* The native installer briefly displays a buttonless wait dialog. */
                    if($d&&$d['type']==='choice'&&empty($d['items'])){$this->pause();continue;}
                    $slot=$this->base.'/config/ui_custom_font.ttf';$matches=is_file($slot)&&hash_file('sha256',$slot)===$j['source_hash']&&$this->actualSetting()==='custom';
                    if($d&&$d['type']==='choice'&&$this->button($d,'1')&&!$this->button($d,'2')){
                        if(!$matches)throw new Exception('FONT_UI_NOT_SELECTED');$this->enter($this->button($d,'1'));$this->finish($j);if($j['kind']==='file')$this->api('cmd=ui_action_return&timeout=2');break;
                    }
                    if(!$d){if(!$shown&&$this->now()<$showUntil){$this->pause();continue;}if($matches){$this->finish($j);if($j['kind']==='file')$this->api('cmd=ui_action_return&timeout=2');break;}throw new Exception('FONT_CANCELLED');}
                    if($d['type']!=='choice'||!$this->button($d,'2')||!$this->button($d,'3')||!$this->button($d,'4'))throw new Exception('FONT_SCREEN_CHANGED');
                    $shown=true;
                }else{
                    if($this->folder($u)!=='setup://appearance_main')throw new Exception('FONT_CANCELLED');
                    if(!$d){if($this->actualSetting()!==$j['mode'])throw new Exception('FONT_CANCELLED');$this->finish($j);if($j['kind']==='file')$this->api('cmd=ui_action_return&timeout=2');break;}
                    $values=$this->values();$index=array_search($j['mode'],$values,true);$title=null;foreach($u['screen']['items'] as $item)if(isset($item['id'])&&$item['id']==='ui_ttf_font')$title=$item['left_caption'];
                    if($d['type']!=='combobox_drop_down'||$d['title']!==$title||$index===false||count($d['items'])!==count($values))throw new Exception('FONT_UNSUPPORTED');
                    /* Only move the highlight; applying remains a human action. */
                    if(!isset($j['highlighted'])){$this->api('cmd=ui_action_scroll&timeout=2&position='.$index);$j['highlighted']=true;$this->saveJob($j);}
                }
                $this->pause();
            }
            $latest=$this->job();if($latest&&$latest['id']===$j['id']&&$latest['phase']==='waiting'){$j['phase']='expired';$j['error']='FONT_CONFIRM_TIMEOUT';$this->saveJob($j);}
        }catch(Exception $e){
            if($j){$latest=$this->job();if($latest&&$latest['id']===$j['id']&&!in_array($latest['phase'],array('done','cancelled'),true)){$j['phase']=$e->getMessage()==='FONT_CANCELLED'?'cancelled':'error';$j['error']=$e->getMessage();$this->saveJob($j);try{$this->cleanStage($j);}catch(Exception $ignored){}if(!empty($j['new_backup'])&&!$this->state())@unlink($this->data.'/ui-font-original.ttf');}}
        }
        flock($lock,LOCK_UN);fclose($lock);
    }
}
