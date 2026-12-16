<?php
require_once dirname(__FILE__).'/native_control.php';
/* UI fonts only: native custom-font slot, with ownership-checked rollback. */
class TilesUiFont {
    protected $base;protected $data;
    function __construct($base,$data){$this->base=rtrim($base,'/');$this->data=rtrim($data,'/');}
    protected function control($query){try{return TilesNativeControl::call($this->base,$query);}catch(Exception $e){throw new Exception('FONT_CONTROL');}}
    protected function safe($p){for($d=$p;strlen($d)>strlen($this->base);$d=dirname($d))if(is_link($d))throw new Exception('FONT_UNSAFE');}
    protected function write($p,$bytes){$this->safe($p);$tmp=$p.'.icons.tmp';if(is_link($tmp))throw new Exception('FONT_UNSAFE');if(@file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes)||!@rename($tmp,$p)){@unlink($tmp);throw new Exception('FONT_WRITE');}}
    public static function valid($file){
        if(!is_file($file)||is_link($file)||filesize($file)<100||filesize($file)>8388608)return false;
        $b=@file_get_contents($file);if($b===false||!in_array(substr($b,0,4),array("\x00\x01\x00\x00",'OTTO'),true))return false;
        $v=unpack('ncount',substr($b,4,2));$n=$v['count'];if($n<5||$n>200||12+16*$n>strlen($b))return false;$tables=array();
        for($i=0;$i<$n;$i++){$p=12+16*$i;$tag=substr($b,$p,4);$v=unpack('Noffset/Nlength',substr($b,$p+8,8));if(isset($tables[$tag])||$v['offset']<12+16*$n||$v['offset']>strlen($b)||$v['length']>strlen($b)-$v['offset'])return false;$tables[$tag]=$v;}
        /* Older firmware FreeType builds are not assumed to support variations. */
        if(isset($tables['fvar']))return false;
        foreach(array('head','maxp','cmap','name','hhea','hmtx') as $tag)if(!isset($tables[$tag])||$tables[$tag]['length']<4)return false;
        if(!isset($tables['glyf'],$tables['loca'])&&!isset($tables['CFF ']))return false;
        if($tables['head']['length']<54||substr($b,$tables['head']['offset']+12,4)!=="\x5f\x0f\x3c\xf5")return false;
        return true;
    }
    public static function fonts($skin){
        $out=array();$dir=$skin?$skin.'/fonts':null;if(!$dir||!is_dir($dir)||is_link($dir))return $out;
        foreach((array)@scandir($dir) as $name){if(!preg_match('/\.(ttf|otf)$/iD',$name)||strpos($name,"\0")!==false)continue;$p=$dir.'/'.$name;if(self::valid($p))$out['font_'.sha1($name)]=array('file'=>$p,'caption'=>$name);}
        return $out;
    }
    public function state(){
        $p=$this->data.'/ui-font.json';if(!is_file($p))return null;$this->safe($p);
        $s=json_decode(file_get_contents($p),true);if(!is_array($s)||!isset($s['selection'],$s['original_setting'],$s['applied_hash'])||!array_key_exists('original_hash',$s))throw new Exception('FONT_STATE');
        if(!is_string($s['selection'])||!preg_match('/^font_[a-f0-9]{40}$/D',$s['selection'])||!is_string($s['original_setting'])||!preg_match('/^[A-Za-z0-9_.-]+$/D',$s['original_setting'])||!is_string($s['applied_hash'])||!preg_match('/^[a-f0-9]{64}$/D',$s['applied_hash'])||($s['original_hash']!==null&&(!is_string($s['original_hash'])||!preg_match('/^[a-f0-9]{64}$/D',$s['original_hash']))))throw new Exception('FONT_STATE');return $s;
    }
    public function selection(){try{$s=$this->state();return $s?$s['selection']:'default';}catch(Exception $e){return 'default';}}
    private function setting(){ $r=$this->control('cmd=get_config');if(!isset($r['ui_ttf_font'])||!preg_match('/^[A-Za-z0-9_.-]+$/D',$r['ui_ttf_font']))throw new Exception('FONT_CONTROL');return $r['ui_ttf_font']; }
    private function setSetting($value){$r=$this->control('cmd=set_config&param=ui_ttf_font&value='.rawurlencode($value));if(!isset($r['command_status'])||$r['command_status']!=='ok'||$this->setting()!==$value)throw new Exception('FONT_CONTROL');}
    public function liveAction($post=null){return $post;}
    public function release(){
        $this->safe($this->data.'/ui-font.lock');$lock=fopen($this->data.'/ui-font.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new Exception('FONT_WRITE');
        try{
            $s=$this->state();if(!$s){flock($lock,LOCK_UN);fclose($lock);return true;}
            $target=$this->base.'/config/ui_custom_font.ttf';$backup=$this->data.'/ui-font-original.ttf';$this->safe($target);$this->safe($backup);
            $current=is_file($target)?hash_file('sha256',$target):null;
            if($current!==$s['applied_hash']&&$current!==$s['original_hash'])throw new Exception('FONT_CHANGED');
            if($s['original_hash']!==null){if(!is_file($backup)||hash_file('sha256',$backup)!==$s['original_hash'])throw new Exception('FONT_STATE');$this->write($target,file_get_contents($backup));}
            elseif(is_file($target)&&!@unlink($target))throw new Exception('FONT_WRITE');
            /* Preserve a native preference explicitly changed outside the plugin. */
            if($this->setting()==='custom')$this->setSetting($s['original_setting']);
            if(is_file($backup)&&!@unlink($backup))throw new Exception('FONT_WRITE');
            if(!@unlink($this->data.'/ui-font.json'))throw new Exception('FONT_WRITE');
            flock($lock,LOCK_UN);fclose($lock);return true;
        }catch(Exception $e){flock($lock,LOCK_UN);fclose($lock);throw $e;}
    }
    public function sync($skin){}
}
