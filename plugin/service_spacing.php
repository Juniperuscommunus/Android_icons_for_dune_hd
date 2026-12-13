<?php
/* Native rows-menu protocol: stage .json.update, then signal shell_ext.
   Keep only per-item left values; never restore a whole old service list. */
class ServiceTileSpacing {
    private $base;private $data;
    function __construct($base,$data){$this->base=rtrim($base,'/');$this->data=rtrim($data,'/');}
    public static function valid($n){return is_int($n)&&in_array($n,array(0,2,4,6,8,10),true);}
    private function safe($p,$root=null){
        if($root===null)$root=$this->base;
        if(strpos($p,"\0")!==false||preg_match('~(?:^|/)\.\.(?:/|$)~',$p)||strpos($p,$root.'/')!==0)throw new Exception('SPACING_UNSAFE_PATH');
        for($d=$p;strlen($d)>strlen($root);$d=dirname($d))if(is_link($d))throw new Exception('SPACING_UNSAFE_PATH');
    }
    /* Android Dune exposes FS_PREFIX/tmp as the stock absolute /tmp link.
       Resolve only this known alias; arbitrary links remain forbidden. */
    public static function runtimeRoot($base){
        $tmp=rtrim($base,'/').'/tmp';
        if(!is_link($tmp))return $tmp;
        /* Dune PHP reports is_link('/tmp') for its virtual FS alias too.
           The exact target and canonical path are the reliable checks. */
        if(readlink($tmp)!=='/tmp'||realpath($tmp)!=='/tmp'||!is_dir('/tmp'))throw new Exception('SPACING_UNSAFE_PATH');
        return '/tmp';
    }
    private function write($p,$bytes,$root=null){
        $this->safe($p,$root);if(is_file($p)&&file_get_contents($p)===$bytes)return;
        if(!is_dir(dirname($p))&&!@mkdir(dirname($p),0770,true))throw new Exception('SPACING_WRITE_FAILED');
        $tmp=$p.'.tiles.'.getmypid();
        if(@file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new Exception('SPACING_WRITE_FAILED');
        for($i=0;$i<8;$i++){if(@rename($tmp,$p))return;usleep(20000);}
        @unlink($tmp);throw new Exception('SPACING_WRITE_FAILED');
    }
    public static function patch($config,$n,$records){
        if(!self::valid($n))throw new Exception('SPACING_INVALID');
        $next=array();$changed=false;
        foreach($config['rows_menu_items'] as $index=>$item){
            if(!is_array($item)||!isset($item['name'],$item['epf_id'])||!is_string($item['name'])||!is_string($item['epf_id']))continue;
            $key=hash('sha256',$item['name']."\n".$item['epf_id']);
            $had=array_key_exists('left',$item);$value=$had?$item['left']:null;
            if($value!==null&&!is_int($value))continue;
            $originalHad=$had;$original=$value;
            if(isset($records[$key])&&is_array($records[$key])){
                $r=$records[$key];
                if(isset($r['applied'],$r['had'])&&array_key_exists('original',$r)&&is_bool($r['had'])&&($r['original']===null||is_int($r['original']))&&$had&&$value===$r['applied']){
                    $originalHad=$r['had'];$original=$r['original'];
                }
            }
            if($n>0&&$index>0){
                $desired=($original===null?0:$original)+$n;
                $next[$key]=array('had'=>$originalHad,'original'=>$original,'applied'=>$desired);
                if(!$had||$value!==$desired){$item['left']=$desired;$changed=true;}
            }else{
                if($originalHad){if(!$had||$value!==$original){$item['left']=$original;$changed=true;}}
                elseif($had){unset($item['left']);$changed=true;}
            }
            $config['rows_menu_items'][$index]=$item;
        }
        return array($config,$next,$changed);
    }
    private function signal(){
        $runtime=self::runtimeRoot($this->base);
        $flag=$runtime.'/plugins/shell_ext/update_epfs_if_needed_flag';
        $this->safe($flag,$runtime);
        $old=trim((string)@file_get_contents($flag));
        /* Preserve native delayed refreshes requested by another operation. */
        if($old!==''&&preg_match('/^[0-9]+$/D',$old)&&(float)$old>=1)return;
        $this->write($flag,'1',$runtime);
    }
    public function sync($n){
        if(!self::valid($n))throw new Exception('SPACING_INVALID');
        $statePath=$this->data.'/service_spacing.json';$this->safe($statePath);
        if(!is_file($statePath)&&$n===0)return 0;
        $state=is_file($statePath)?json_decode(file_get_contents($statePath),true):array('schema'=>1,'tabs'=>array());
        if(!is_array($state)||!isset($state['schema'],$state['tabs'])||$state['schema']!==1||!is_array($state['tabs']))throw new Exception('SPACING_STATE_INVALID');
        $count=0;
        foreach(array('movies','series') as $tab){
            $path=$this->base.'/flashdata/plugins_epfs/rows_menu_config_'.$tab.'.json';$update=$path.'.update';
            $this->safe($path);$this->safe($update);
            clearstatcache();$before=is_file($path)?file_get_contents($path):false;$pending=is_file($update)?file_get_contents($update):false;
            $raw=$pending!==false?$pending:$before;if($raw===false||strlen($raw)>8388608)continue;
            $config=json_decode($raw,true);if(!is_array($config)||!isset($config['rows_menu_items'])||!is_array($config['rows_menu_items']))continue;
            $old=isset($state['tabs'][$tab])?$state['tabs'][$tab]:array();
            list($patched,$records,$changed)=self::patch($config,$n,$old);
            if(!$changed){
                if($old!==$records){$state['tabs'][$tab]=$records;$this->write($statePath,json_encode($state));}
                if($pending!==false)$this->signal();continue;
            }
            /* Do not replace a new native reorder/configuration that arrived meanwhile. */
            clearstatcache();
            if((is_file($path)?file_get_contents($path):false)!==$before||(is_file($update)?file_get_contents($update):false)!==$pending)continue;
            $state['tabs'][$tab]=$records;
            $this->write($statePath,json_encode($state));
            $this->write($update,json_encode($patched));$this->signal();++$count;
        }
        return $count;
    }
}
