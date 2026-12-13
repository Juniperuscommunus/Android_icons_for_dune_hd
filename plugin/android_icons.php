<?php
require_once dirname(__FILE__).'/android_custom_icons.php';
/* Standalone image lookup used by the local android_apps overlay. PHP 5.3. */
class AndroidTileIcons {
    public static function target($app,$iapp,$id) {
        $object=$app?$app:$iapp;if(!$object)return null;
        $src=isset($object->src)?(string)$object->src:'';
        foreach(array('package_name','package') as $field)if(isset($object->$field)&&preg_match('/^[A-Za-z0-9_.-]+$/D',(string)$object->$field))return array('tiles_package'=>(string)$object->$field,'tiles_src'=>$src);
        if(!is_string($id)||$id==='')return null;
        return array('tiles_package'=>'shortcut.'.hash('sha256',$id),'tiles_src'=>$src);
    }
    public static function applyShortcutIcon(&$vip,$app,$iapp,$id,$caption,$base,$data,$mapPath) {
        /* Installed APKs already pass through the model hook. */
        if($app&&!empty($app->installed)&&isset($app->package_name)&&!isset($app->plugin_name))return;
        $target=self::target($app,$iapp,$id);if(!$target)return;
        $object=$app?$app:$iapp;
        if(isset($object->caption))$caption=$object->caption;
        $url=self::find($target['tiles_package'],$caption,$base,$data,$mapPath,$target['tiles_src']);
        if($url!==null)$vip['icon_path']=$url;
    }
    public static function normal($s) {
        $s=strtr((string)$s,array('А'=>'а','Б'=>'б','В'=>'в','Г'=>'г','Д'=>'д','Е'=>'е','Ё'=>'ё','Ж'=>'ж','З'=>'з','И'=>'и','Й'=>'й','К'=>'к','Л'=>'л','М'=>'м','Н'=>'н','О'=>'о','П'=>'п','Р'=>'р','С'=>'с','Т'=>'т','У'=>'у','Ф'=>'ф','Х'=>'х','Ц'=>'ц','Ч'=>'ч','Ш'=>'ш','Щ'=>'щ','Ъ'=>'ъ','Ы'=>'ы','Ь'=>'ь','Э'=>'э','Ю'=>'ю','Я'=>'я'));
        $s=strtr($s,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz');
        return (string)preg_replace('/[^a-z0-9а-яё]/u','',$s);
    }
    public static function names($package,$caption,$map) {
        $names=array();
        if(preg_match('/^[A-Za-z0-9_.-]+$/D',(string)$package))$names[]=strtolower($package);
        $caption=preg_replace('/\s*\(ATV\)\s*$/i','',(string)$caption);
        $n=self::normal($caption);
        foreach($map as $slug=>$item) {
            $match=in_array($package,$item['packages'],true);
            if(!$match&&$n!=='')foreach($item['captions'] as $c)if(self::normal($c)===$n){$match=true;break;}
            if($match){$names[]=$slug;foreach($item['files'] as $alias)$names[]=$alias;break;}
        }
        return array_unique($names);
    }
    public static function skin($base) {
        $raw=@file_get_contents($base.'/tmp/dune_skin_dir.txt');
        if(!preg_match('/^\s*skin_dir\s*=\s*(.+)$/m',(string)$raw,$m))return null;
        $d=rtrim(trim($m[1]," \t\r\n\"'"),'/');
        if($d===''||$d[0]!=='/'||strpos($d,'..')!==false||strpos($d,"\0")!==false)return null;
        if($base!==''&&strpos($d,$base.'/')!==0)$d=$base.$d;
        return is_file($d.'/dune_skin_config.xml')?$d:null;
    }
    public static function pngs($dir) {
        $out=array();$ls=@scandir($dir);if(!$ls)return $out;
        foreach($ls as $name)if(preg_match('/^([A-Za-z0-9_.-]+)\.png$/iD',$name,$m)) {
            $p=$dir.'/'.$name;
            if(!is_file($p)||is_link($p)||@filesize($p)>4194304)continue;
            $i=@getimagesize($p);if(!$i||$i[2]!==IMAGETYPE_PNG)continue;
            $out[strtolower($m[1])]=$p;
        }
        return $out;
    }
    public static function find($package,$caption,$base=null,$data=null,$mapPath=null,$src='') {
        if($base===null) {
            $base=rtrim((string)getenv('FS_PREFIX'),'/');
            $root=str_replace('\\','/',dirname(__FILE__));
            if($base===''&&preg_match('~^(.*)/flashdata/plugins/online_service_tiles$~D',$root,$m))$base=$m[1];
        }
        if($data===null)$data=$base.'/flashdata/plugins_data/online_service_tiles';
        $custom=new AndroidCustomIcons($data);
        $chosen=$custom->find($package,$src);if($chosen!==null)return $chosen;
        if(trim((string)@file_get_contents($data.'/android_mode.txt'))!=='skin')return null;
        $skin=self::skin($base);if(!$skin)return null;
        if($mapPath===null)$mapPath=dirname(__FILE__).'/android_apps.json';
        $map=json_decode((string)@file_get_contents($mapPath),true);if(!is_array($map))return null;
        $pngs=self::pngs($skin.'/plugins/icons/android_apps/icons');
        $names=self::names($package,$caption,$map);
        $normalCaption=self::normal(preg_replace('/\s*\(ATV\)\s*$/i','',(string)$caption));
        if($normalCaption!=='')foreach($pngs as $name=>$file)if(self::normal($name)===$normalCaption)$names[]=$name;
        foreach(array_unique($names) as $name)if(isset($pngs[$name])) {
            $bytes=@file_get_contents($pngs[$name]);if($bytes===false)return null;
            $hash=hash('sha256',$bytes);$dir=$data.'/android_icons';$target=$dir.'/'.$hash.'.png';
            if(is_link($dir)||is_link($target))return null;
            if(!is_dir($dir)&&!@mkdir($dir,0770,true))return null;
            if(!is_file($target)||@hash_file('sha256',$target)!==$hash) {
                $tmp=$target.'.'.getmypid();
                if(@file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes)){@unlink($tmp);return null;}
                @chmod($tmp,0644);
                if(!@rename($tmp,$target)){@unlink($tmp);return null;}
            }
            return 'file://'.$target;
        }
        return null;
    }
}
