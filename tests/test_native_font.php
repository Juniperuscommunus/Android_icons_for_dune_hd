<?php
require dirname(__FILE__).'/../plugin/font_installer.php';
$n=0;function ck($v,$m){global $n;if(!$v)throw new Exception('FAIL '.$m);++$n;}
class MockNativeFont extends NativeFontInstaller {
    public $root;public $mode='custom';public $choice='ui';public $clock=100;public $uiState;public $commands=array();private $acted=false;private $waitFrame=false;
    protected function stageRoot(){return $this->root.'/public/.icons_ui_fonts';}
    protected function stageUrl(){return 'sdcard:///DuneHD/.icons_ui_fonts';}
    protected function now(){return $this->clock;}
    protected function pause(){++$this->clock;}
    protected function actualSetting(){return $this->mode;}
    protected function values(){return array('light','regular','condensed','custom');}
    public function start(){}
    protected function control($q){parse_str($q,$p);if($p['cmd']==='get_config')return array('ui_ttf_font'=>$this->mode);$this->mode=$p['value'];return array('command_status'=>'ok');}
    public function origin(){ $this->acted=false;$this->uiState=array('screen'=>array('folder_id'=>'plugin://online_service_tiles/home','items'=>array()),'dialogs'=>array()); }
    protected function api($q){
        $this->commands[]=$q;parse_str($q,$p);$j=$this->job();
        if($p['cmd']==='ui_action_return')$this->origin();
        if($p['cmd']==='launch_media_url'){
            if($p['media_url']==='plugin://online_service_tiles/home'){$this->origin();}
            elseif(strpos($p['media_url'],'name=setup')!==false)$this->uiState=array('screen'=>array('folder_id'=>'setup://appearance_main','items'=>array(array('id'=>'ui_ttf_font','control_type'=>'combobox','left_caption'=>'Native UI font'))),'dialogs'=>array());
            else $this->uiState=array('screen'=>array('folder_id'=>$this->stageUrl().'/'.$j['id'],'items'=>array(array('id'=>'Font.ttf'))),'dialogs'=>array());
        }
        if($p['cmd']==='ui_action_enter'){
            if($p['item_id']==='Font.ttf'){$buttons=array(array('control_type'=>'label','caption'=>'Use font as'));foreach(array('Subtitles','UI','Both','Cancel') as $i=>$text)$buttons[]=array('id'=>($i+1).':'.$text,'control_type'=>'button');$this->uiState['dialogs']=array(array('type'=>'choice','title'=>'Native font installer','items'=>$buttons));}
            elseif($p['item_id']==='ui_ttf_font'){$items=array();foreach(array('Light','Regular','Condensed','Custom') as $text)$items[]=array('id'=>$text);$this->uiState['dialogs']=array(array('type'=>'combobox_drop_down','title'=>'Native UI font','items'=>$items,'items_preselected_position'=>3));}
            elseif($p['item_id']==='1:OK')$this->uiState['dialogs']=array();
            else throw new Exception('FAIL unexpected automatic click '.$p['item_id']);
        }
        /* An explicit simulated human decision, never a worker command. */
        if($p['cmd']==='ui_state'&&$j&&$j['phase']==='waiting'&&!$this->acted&&$this->choice!=='wait'&&$this->uiState['dialogs']){
            $this->acted=true;
            if($this->choice==='away'){$this->uiState=array('screen'=>array('folder_id'=>'root://movies'),'dialogs'=>array());}
            elseif($j['kind']==='builtin'){$this->mode=$j['mode'];$this->uiState['dialogs']=array();}
            elseif($this->choice==='cancel')$this->uiState['dialogs']=array();
            else{if($this->choice==='ui'){copy($this->stageRoot().'/'.$j['id'].'/Font.ttf',$this->root.'/config/ui_custom_font.ttf');$this->mode='custom';}$this->waitFrame=true;$this->uiState['dialogs']=array(array('type'=>'choice','title'=>'Native font installer','items'=>array(array('control_type'=>'label'),array('id'=>'1:OK','control_type'=>'button'))));}
        }
        $out=$this->uiState;if($p['cmd']==='ui_state'&&$this->waitFrame){$out['dialogs']=array(array('type'=>'choice','title'=>'Please wait','items'=>array()));$this->waitFrame=false;}
        return array('command_status'=>'ok','player_state'=>'navigator','android_app_active'=>'1','ui_state'=>$out);
    }
}
$root=str_replace('\\','/',dirname(__FILE__)).'/native-font-'.getmypid();foreach(array('config','data','skin/fonts','public') as $dir)mkdir($root.'/'.$dir,0770,true);
$fixture=getenv('TILES_TEST_FONT');if(!$fixture||!is_file($fixture))throw new Exception('TTF fixture required');$bytes=file_get_contents($fixture);
copy($fixture,$root.'/skin/fonts/Roboto.ttf');file_put_contents($root.'/skin/fonts/Other.ttf',$bytes.'other');file_put_contents($root.'/skin/fonts/bad.ttf','not a font');
$f=new MockNativeFont($root,$root.'/data');$f->root=$root;$f->origin();$fonts=TilesUiFont::fonts($root.'/skin');$keys=array_keys($fonts);$a=$keys[0];$b=$keys[1];
ck(count($fonts)===2,'validated static fonts only');ck(TilesUiFont::fonts($root.'/no-skin')===array(),'missing fonts folder');ck($f->selection()==='default','starts default');
$slot=$root.'/config/ui_custom_font.ttf';file_put_contents($slot,'original font');
ck(!$f->set($root.'/skin','default'),'unmanaged default is no-op');
$bad=false;try{$f->set($root.'/skin','../font.ttf');}catch(Exception $e){$bad=true;}ck($bad,'unlisted font rejected');
$f->set($root.'/skin',$a);ck(file_get_contents($slot)==='original font','preparation does not replace UI file');ck(!$f->state(),'preparation does not report installed selection');ck(file_get_contents($root.'/data/ui-font-original.ttf')==='original font','baseline backed up');
$bad=false;try{$f->set($root.'/skin',$b);}catch(Exception $e){$bad=$e->getMessage()==='FONT_BUSY';}ck($bad,'parallel confirmation cannot replace pending job');
file_put_contents($root.'/config/merge_settings.properties',"ui_ttf_font = regular\nvolume = 12\n");
$f->run();$j=$f->job();ck($j['phase']==='done','native UI confirmation completes job');ck(file_get_contents($slot)===file_get_contents($fonts[$a]['file']),'native handler installs selected bytes');ck($f->selection()===$a,'selection committed only after native success');
ck(file_get_contents($root.'/config/merge_settings.properties')==="volume = 12\n",'old pending font removed, unrelated preference preserved');ck(!is_dir($root.'/public/.icons_ui_fonts'),'temporary public staging removed');
$automaticConfirm=false;$unsupported=false;foreach($f->commands as $q){if(strpos($q,'item_id=2')!==false)$automaticConfirm=true;if(strpos($q,'set_config')!==false||strpos($q,'change_settings')!==false)$unsupported=true;}
ck(!$automaticConfirm,'UI install confirmation is never automated');ck(!$unsupported,'normal installation does not use blocked settings API');
$f->set($root.'/skin',$b);$f->origin();$f->run();ck(file_get_contents($root.'/data/ui-font-original.ttf')==='original font','second font keeps first baseline');ck($f->selection()===$b,'second selection confirmed');
$f->set($root.'/skin','default');$f->origin();$f->run();ck(file_get_contents($slot)==='original font','custom default restored by native installer');ck(!$f->state()&&!is_file($root.'/data/ui-font-original.ttf'),'default removes baseline and active record');
$f->choice='cancel';$f->set($root.'/skin',$a);$f->origin();$f->run();ck(file_get_contents($slot)==='original font'&&!$f->state(),'cancel leaves UI and selection untouched');ck(!is_file($root.'/data/ui-font-original.ttf')&&!is_dir($root.'/public/.icons_ui_fonts'),'cancel removes new backup and stage');
$f->choice='subs';$f->set($root.'/skin',$a);$f->origin();$f->run();$j=$f->job();ck($j['error']==='FONT_UI_NOT_SELECTED'&&!$f->state(),'subtitles-only choice is not reported as UI success');
$f->choice='away';$f->set($root.'/skin',$a);$f->origin();$f->run();$j=$f->job();ck($j['phase']==='cancelled'&&!$f->state(),'navigation away cancels job');
$f->choice='wait';$f->set($root.'/skin',$a);$f->origin();$f->run();$j=$f->job();ck($j['phase']==='expired'&&file_get_contents($slot)==='original font','no confirmation times out without changing UI');$f->release();ck(!is_dir($root.'/public/.icons_ui_fonts')&&!is_file($root.'/data/ui-font-original.ttf'),'reset cleans timed-out staging and backup');
$f->choice='ui';$f->mode='regular';$f->set($root.'/skin',$a);$f->origin();$f->run();$f->set($root.'/skin','default');$f->origin();$f->run();ck($f->mode==='regular'&&file_get_contents($slot)==='original font','builtin default restores native preference and original custom slot');ck(!$f->state(),'builtin default clears active data');
$f->mode='custom';$f->set($root.'/skin',$a);$f->origin();$f->run();$owned=file_get_contents($slot);file_put_contents($slot,'external font');$bad=false;try{$f->release();}catch(Exception $e){$bad=$e->getMessage()==='FONT_CHANGED';}ck($bad&&file_get_contents($slot)==='external font','silent reset preserves external edits');file_put_contents($slot,$owned);$f->release();ck(file_get_contents($slot)==='original font'&&!$f->state(),'silent reset restores owned original for subsequent GUI restart');
mkdir($root.'/public/.icons_ui_fonts');file_put_contents($root.'/public/.icons_ui_fonts/foreign.txt','foreign');$bad=false;try{$f->set($root.'/skin',$a);}catch(Exception $e){$bad=true;}ck($bad&&file_get_contents($root.'/public/.icons_ui_fonts/foreign.txt')==='foreign','foreign staging folder is never overwritten');unlink($root.'/public/.icons_ui_fonts/foreign.txt');rmdir($root.'/public/.icons_ui_fonts');
function cleanFont($p){foreach(scandir($p) as $v)if($v!=='.'&&$v!=='..'){if(is_dir($p.'/'.$v)&&!is_link($p.'/'.$v))cleanFont($p.'/'.$v);else unlink($p.'/'.$v);}rmdir($p);}
cleanFont($root);echo 'PASS '.$n." native font checks\n";
