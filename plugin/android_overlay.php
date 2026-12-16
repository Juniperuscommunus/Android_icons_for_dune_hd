<?php
require_once dirname(__FILE__).'/android_icons.php';
require_once dirname(__FILE__).'/android_grid.php';
/* Own only a marked local overlay. Never write firmware or application APKs. */
class AndroidTilesOverlay {
    private $base;private $data;private $root;private $native;private $target;
    const MARKER='.online_service_tiles.json';
    function __construct($base,$data,$root=null) {
        $this->base=rtrim(str_replace('\\','/',$base),'/');$this->data=rtrim(str_replace('\\','/',$data),'/');
        $this->root=$root===null?str_replace('\\','/',dirname(__FILE__)):$root;
        $this->native=$this->base.'/firmware_ext/plugins/android_apps';
        $this->target=$this->base.'/flashdata/plugins/android_apps';
    }
    public function countIcons() {
        $skin=AndroidTileIcons::skin($this->base);if(!$skin)return 0;
        $pngs=AndroidTileIcons::pngs($skin.'/plugins/icons/android_apps/icons');
        $map=json_decode((string)@file_get_contents($this->root.'/android_apps.json'),true);$used=array();
        if(is_array($map))foreach($map as $slug=>$r)foreach(array_merge(array($slug),$r['files'],$r['packages']) as $n)if(isset($pngs[strtolower($n)]))$used[$n]=1;
        foreach($pngs as $n=>$v)if(strpos($n,'.')!==false)$used[$n]=1;
        return count($used);
    }
    private function marker($path) {
        if(is_link($path))throw new Exception('ANDROID_OVERRIDE_EXISTS');
        if(!is_dir($path))return null;
        $m=json_decode((string)@file_get_contents($path.'/'.self::MARKER),true);
        if(!is_array($m)||!isset($m['owner'],$m['files'],$m['source'])||$m['owner']!=='online_service_tiles'||!is_array($m['files']))throw new Exception('ANDROID_OVERRIDE_EXISTS');
        $actual=@scandir($path);if(!$actual)throw new Exception('ANDROID_OVERRIDE_EXISTS');
        foreach($actual as $name)if($name!=='.'&&$name!=='..'&&$name!==self::MARKER) {
            if(!isset($m['files'][$name]))throw new Exception('ANDROID_OVERRIDE_CHANGED');
            $f=$path.'/'.$name;$r=$m['files'][$name];
            if($r['kind']==='link') {if(!is_link($f)||readlink($f)!==$r['value'])throw new Exception('ANDROID_OVERRIDE_CHANGED');}
            elseif(!is_file($f)||is_link($f)||hash_file('sha256',$f)!==$r['value'])throw new Exception('ANDROID_OVERRIDE_CHANGED');
        }
        return $m;
    }
    private function removeOwned($path) {
        $m=$this->marker($path);if(!$m)return;
        foreach($m['files'] as $name=>$r) {
            if(!preg_match('/^[A-Za-z0-9_.-]+$/D',$name))throw new Exception('ANDROID_OVERRIDE_CHANGED');
            $f=$path.'/'.$name;if((is_link($f)||is_file($f))&&!@unlink($f))throw new Exception('ANDROID_WRITE_FAILED');
        }
        if(!@unlink($path.'/'.self::MARKER)||!@rmdir($path))throw new Exception('ANDROID_WRITE_FAILED');
    }
    private function source() {
        $src=@file_get_contents($this->native.'/model.php');
        $anchor='            $app->activity = $a->activity;';
        if($src===false||substr_count($src,$anchor)!==1)throw new Exception('ANDROID_FW_UNSUPPORTED');
        $file=var_export($this->root.'/android_icons.php',true);
        $hook="            /* online_service_tiles: image only, after native icon priority. */\n".
            "            if (is_file(".$file.")) {\n".
            "                require_once ".$file.";\n".
            "                \$tiles_icon = AndroidTileIcons::find(isset(\$app->package_name)?\$app->package_name:\$a->package_name, \$app->caption, ".var_export($this->base,true).", ".var_export($this->data,true).", ".var_export($this->root.'/android_apps.json',true).", isset(\$app->src)?\$app->src:'');\n".
            "                if (\$tiles_icon !== null) \$app->icon_url = \$tiles_icon;\n".
            "            }\n\n";
        return str_replace($anchor,$hook.$anchor,$src);
    }
    private function gridSource() {
        $src=@file_get_contents($this->native.'/apps_screen.php');
        $start='    private function screen_get_folder_views()';$end='        return array($view);';
        if($src===false||substr_count($src,$start)!==1)throw new Exception('ANDROID_FW_UNSUPPORTED');
        $a=strpos($src,$start);$b=strpos($src,$end,$a);if($b===false)throw new Exception('ANDROID_FW_UNSUPPORTED');
        $part=substr($src,$a,$b-$a);$anchor='        $view = array(';if(substr_count($part,$anchor)!==1)throw new Exception('ANDROID_FW_UNSUPPORTED');
        $file=var_export($this->root.'/android_grid.php',true);
        $hook="        /* online_service_tiles: checked theme geometry for Android screens. */\n".
            "        if (is_file(".$file.")) {\n".
            "            require_once ".$file.";\n".
            "            AndroidTileGrid::apply(\$vp, \$vip, \$this->get_id(), ".var_export($this->base,true).", ".var_export($this->data,true).");\n".
            "        }\n\n";
        $part=str_replace($anchor,$hook.$anchor,$part);
        return substr($src,0,$a).$part.substr($src,$b);
    }
    private function menuSource($src) {
        $anchor="        if (\$user_input->control_id == 'popup')";
        $list='            $popup_items = array();';
        if(substr_count($src,$anchor)!==1||substr_count($src,$list)!==1||preg_match_all('/public function handle_user_input\([^)]*\)\s*\{/',$src,$matches)!==1)throw new Exception('ANDROID_FW_UNSUPPORTED');
        $entry=$matches[0][0];
        $route=<<<'PHP'
        /* online_service_tiles: native file chooser for Android application icons. */
        if (isset($user_input->control_id) && in_array($user_input->control_id, array('tiles_choose_icon','tiles_icon_chosen','tiles_icon_loaded','tiles_reset_icon'), true)) {
            if (!is_file(%FILE%)) return null;
            require_once %FILE%;
            if ($user_input->control_id === 'tiles_choose_icon') {
                $post = ActionFactory::action_from_user_input($user_input,array('control_id'=>'tiles_icon_chosen'));
                return AndroidTileMenu::choose($post);
            }
            try {
                if ($user_input->control_id === 'tiles_icon_chosen') {
                    $post = ActionFactory::action_from_user_input($user_input,array('control_id'=>'tiles_icon_loaded'));
                    return AndroidTileMenu::load($user_input,%DATA%,$post);
                }
                if (!AndroidTileMenu::apply($user_input,%BASE%,%DATA%)) return null;
                $this->model->reload_apps($plugin_cookies);
                EpfsHandler::update_apps_epfs();
                return ActionFactory::invalidate_all_folders();
            } catch (Exception $e) {
                return ActionFactory::show_error(false,'Не удалось применить иконку. Выберите PNG до 4 МБ.');
            }
        }

PHP;
        $route=strtr($route,array('%FILE%'=>var_export($this->root.'/android_icon_menu.php',true),'%BASE%'=>var_export($this->base,true),'%DATA%'=>var_export($this->data,true)));
        $items=<<<'PHP'

            if (($iapp || ($app && $this->model->get_app_by_url_object($surl))) && is_file(%ICONS%)) {
                require_once %ICONS%;
                $params = AndroidTileIcons::target($app,$iapp,$sel_media_url);
                if ($params) {
                $popup_items[] = ActionFactory::get_menu_item('Изменить иконку…',$this->custom_action('tiles_choose_icon',$params));
                $popup_items[] = ActionFactory::get_menu_item('Сбросить иконку',$this->custom_action('tiles_reset_icon',$params));
                $popup_items[] = ActionFactory::get_menu_separator();
                }
            }
PHP;
        $items=str_replace('%ICONS%',var_export($this->root.'/android_icons.php',true),$items);
        foreach(array('app'=>'            $caption = $this->model->app_get_caption($app);','intent'=>'            $caption = $this->model->app_get_caption(null, $iapp);') as $kind=>$captionAnchor) {
            if(substr_count($src,$captionAnchor)!==1)throw new Exception('ANDROID_FW_UNSUPPORTED');
            $file=var_export($this->root.'/android_icons.php',true);
            $object=$kind==='app'?'$app, null, $id':'null, $iapp, "intent:$iapp->id"';
            $render="\n            if (is_file(".$file.")) {\n                require_once ".$file.";\n                AndroidTileIcons::applyShortcutIcon(\$vip, ".$object.", \$caption, ".var_export($this->base,true).", ".var_export($this->data,true).", ".var_export($this->root.'/android_apps.json',true).");\n            }\n";
            $src=str_replace($captionAnchor,$captionAnchor.$render,$src);
        }
        /* Dispatch our callbacks before the native diagnostic dump of user_input:
           file-chooser URLs can contain private network folder information. */
        return str_replace($list,$list.$items,str_replace($entry,$entry."\n".$route,$src));
    }
    public function preflight($grid=false,$menu=false) {
        $owned=$this->marker($this->target);
        try {
            if(!is_file($this->native.'/main.php')||!is_file($this->native.'/dune_plugin.xml'))throw new Exception('ANDROID_FW_UNSUPPORTED');
            $this->source();
            if($grid)$this->gridSource();
            if($menu){if(!is_file($this->native.'/apps_screen.php'))throw new Exception('ANDROID_FW_UNSUPPORTED');$this->menuSource(file_get_contents($this->native.'/apps_screen.php'));}
        }catch(Exception $e){
            if($e->getMessage()==='ANDROID_FW_UNSUPPORTED'){$this->modeFile('default');$this->modeFile('default','grid_mode.txt');if($owned)$this->removeOwned($this->target);}
            throw $e;
        }
    }
    private function modeFile($mode,$name='android_mode.txt') {
        $p=$this->data.'/'.$name;
        if(trim((string)@file_get_contents($p))===$mode)return;
        $tmp=$p.'.'.getmypid();if(@file_put_contents($tmp,$mode,LOCK_EX)!==strlen($mode))throw new Exception('ANDROID_WRITE_FAILED');
        $ok=false;for($i=0;$i<8;$i++){if(@rename($tmp,$p)){$ok=true;break;}usleep(20000);}if(!$ok){@unlink($tmp);throw new Exception('ANDROID_WRITE_FAILED');}
    }
    public function sync($on,$grid=false,$menu=false) {
        if(!$on&&!$grid&&!$menu){$this->modeFile('default');$this->modeFile('default','grid_mode.txt');$this->removeOwned($this->target);$this->removeOwned($this->data.'/android-stage');$this->removeOwned($this->data.'/android-previous');return;}
        $this->preflight($grid,$menu);$model=$this->source();$gridSource=$grid?$this->gridSource():($menu?file_get_contents($this->native.'/apps_screen.php'):null);
        if($menu)$gridSource=$this->menuSource($gridSource);
        $items=scandir($this->native);$files=array();$sig=array();
        foreach($items as $name)if($name!=='.'&&$name!=='..') {
            if(!preg_match('/^[A-Za-z0-9_.-]+$/D',$name))throw new Exception('ANDROID_FW_UNSUPPORTED');
            $f=$this->native.'/'.$name;
            if(is_dir($f))$files[$name]=array('kind'=>'link','value'=>$f);
            else {$bytes=$name==='model.php'?$model:($name==='apps_screen.php'&&($grid||$menu)?$gridSource:file_get_contents($f));$files[$name]=array('kind'=>'file','value'=>hash('sha256',$bytes));}
            $sig[$name]=$files[$name];
        }
        $digest=hash('sha256',json_encode($sig));$old=$this->marker($this->target);
        if($old&&$old['source']===$digest){$this->modeFile($on?'skin':'default');$this->modeFile($grid?'skin':'default','grid_mode.txt');return;}
        $stage=$this->data.'/android-stage';$backup=$this->data.'/android-previous';
        if(is_dir($stage)||is_link($stage))$this->removeOwned($stage);
        if(is_dir($backup)||is_link($backup))$this->removeOwned($backup);
        if(!@mkdir($stage,0770,true))throw new Exception('ANDROID_WRITE_FAILED');
        $manifest=array('owner'=>'online_service_tiles','source'=>$digest,'files'=>array());
        file_put_contents($stage.'/'.self::MARKER,json_encode($manifest));
        try {
            foreach($files as $name=>$r) {
                $dest=$stage.'/'.$name;
                if($r['kind']==='link'){$ok=@symlink($r['value'],$dest);}
                else {$bytes=$name==='model.php'?$model:($name==='apps_screen.php'&&($grid||$menu)?$gridSource:file_get_contents($this->native.'/'.$name));$ok=@file_put_contents($dest,$bytes)===strlen($bytes);if($ok)@chmod($dest,0644);}
                if(!$ok)throw new Exception('ANDROID_WRITE_FAILED');
                $manifest['files'][$name]=$r;file_put_contents($stage.'/'.self::MARKER,json_encode($manifest));
            }
            if(!is_dir(dirname($this->target))&&!@mkdir(dirname($this->target),0770,true))throw new Exception('ANDROID_WRITE_FAILED');
            if($old&&!@rename($this->target,$backup))throw new Exception('ANDROID_WRITE_FAILED');
            if(!@rename($stage,$this->target)) {
                if($old)@rename($backup,$this->target);
                throw new Exception('ANDROID_WRITE_FAILED');
            }
            $this->modeFile($on?'skin':'default');$this->modeFile($grid?'skin':'default','grid_mode.txt');
            if($old)$this->removeOwned($backup);
        }catch(Exception $e){if(is_dir($stage))$this->removeOwned($stage);throw $e;}
    }
}
