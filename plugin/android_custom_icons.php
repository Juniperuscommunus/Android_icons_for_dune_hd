<?php
/* User-selected images are independent of the installed skin and Android APKs. */
class AndroidCustomIcons {
    private $data;
    function __construct($data) {$this->data=rtrim($data,'/');}
    private function key($package,$src) {
        if(!preg_match('/^[A-Za-z0-9_.-]+$/D',(string)$package))throw new Exception('ICON_PACKAGE_INVALID');
        return hash('sha256',$package."\n".(string)$src);
    }
    private function path($package,$src) {return $this->data.'/custom_android/'.$this->key($package,$src).'.json';}
    public function find($package,$src='') {
        $p=$this->path($package,$src);
        if(is_link(dirname($p))||is_link($p))return null;
        $r=json_decode((string)@file_get_contents($p),true);
        if(!is_array($r)||!isset($r['image'])||!preg_match('/^[a-f0-9]{64}\.png$/D',$r['image']))return null;
        $f=$this->data.'/custom_android/'.$r['image'];
        if(is_link($f)||!is_file($f)||@hash_file('sha256',$f)!==substr($r['image'],0,64))return null;
        return 'file://'.$f;
    }
    public function set($package,$src,$image) {
        $dest=$this->path($package,$src);
        if(strpos($image,'file://')===0)$image=substr($image,7);
        if(strpos($image,"\0")!==false||!is_file($image)||@filesize($image)>4194304)throw new Exception('ICON_IMAGE_INVALID');
        $info=@getimagesize($image);
        if(!$info||$info[2]!==IMAGETYPE_PNG||$info[0]>8192||$info[1]>8192)throw new Exception('ICON_IMAGE_INVALID');
        $bytes=@file_get_contents($image);if($bytes===false)throw new Exception('ICON_IMAGE_INVALID');
        $dir=dirname($dest);if(is_link($dir))throw new Exception('ICON_WRITE_FAILED');
        if(!is_dir($dir)&&!@mkdir($dir,0770,true))throw new Exception('ICON_WRITE_FAILED');
        $name=hash('sha256',$bytes).'.png';
        $this->write($dir.'/'.$name,$bytes);
        $this->write($dest,json_encode(array('image'=>$name)));
    }
    private function write($path,$bytes) {
        if(is_link($path))throw new Exception('ICON_WRITE_FAILED');
        $tmp=$path.'.'.getmypid().'.tmp';
        if(@file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new Exception('ICON_WRITE_FAILED');
        @chmod($tmp,0644);
        for($i=0;$i<8;$i++){if(@rename($tmp,$path))return;usleep(20000);}
        @unlink($tmp);throw new Exception('ICON_WRITE_FAILED');
    }
    public function reset($package,$src='') {
        $p=$this->path($package,$src);
        if(is_link(dirname($p))||is_link($p))throw new Exception('ICON_WRITE_FAILED');
        if(is_file($p)&&!@unlink($p))throw new Exception('ICON_WRITE_FAILED');
    }
    public function resetAll() {
        $dir=$this->data.'/custom_android';
        if(is_link($dir))throw new Exception('ICON_WRITE_FAILED');
        foreach((array)glob($dir.'/*.json') as $f)if(preg_match('/^[a-f0-9]{64}\.json$/D',basename($f))&&!is_link($f)&&!@unlink($f))throw new Exception('ICON_WRITE_FAILED');
        foreach((array)glob($dir.'/*.png') as $f)if(preg_match('/^([a-f0-9]{64})\.png$/D',basename($f),$m)&&!is_link($f)&&hash_file('sha256',$f)===$m[1]&&!@unlink($f))throw new Exception('ICON_WRITE_FAILED');
        if(is_dir($dir)&&count(scandir($dir))===2&&!@rmdir($dir))throw new Exception('ICON_WRITE_FAILED');
    }
}
