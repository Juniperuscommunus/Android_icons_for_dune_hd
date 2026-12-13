<?php
require_once dirname(__FILE__).'/engine.php';
function tiles_get($a,$k,$d=null){return is_array($a)&&isset($a[$k])?$a[$k]:$d;}
function tiles_action($id,$data=null,$params=null){return array('handler_string_id'=>$id,'data'=>$data,'params'=>$params,'plugin_name'=>ServiceTiles::ID);}
function tiles_input($id){return tiles_action('plugin_handle_user_input',null,array('handler_id'=>'tiles','control_id'=>$id));}
class ServiceTilesFw extends DunePluginFw {
    private $engine;private $base;private $root;private $data;
    private function init() {
        $p=DuneSystem::$properties;$this->root=tiles_get($p,'install_dir_path',dirname(__FILE__));
        $this->data=tiles_get($p,'data_dir_path');
        $this->base=rtrim((string)getenv('FS_PREFIX'),'/');
        if(preg_match('~^(.*)/flashdata/plugins/~',$this->root,$m)&&$m[1]!=='')$this->base=$m[1];
        if(!$this->data)throw new Exception('DATA_UNAVAILABLE');
        $this->engine=new ServiceTiles($this->base,$this->data);
    }
    private function startWorker() {
        if(!$this->engine->active())return;
        $php=$this->base.'/firmware_ext/php/php-cgi';if(!is_file($php))throw new Exception('WORKER_UNAVAILABLE');
        $env='FS_PREFIX='.escapeshellarg($this->base).' LD_LIBRARY_PATH='.escapeshellarg($this->base.'/firmware_ext/php:'.$this->base.'/firmware/lib:'.$this->base.'/firmware_ext/lib');
        exec($env.' '.escapeshellarg($php).' -q -f '.escapeshellarg($this->root.'/worker.php').' < /dev/null > /dev/null 2>&1 &');
    }
    private function view() {
        $defs=array();
        $defs[]=array('name'=>'about','title'=>null,'kind'=>'button','specific_def'=>array('caption'=>'Информация о плагине','width'=>650,'push_action'=>tiles_input('about')),'params'=>null);
        $defs[]=array('kind'=>'vgap','specific_def'=>array('vgap'=>16));
        foreach(array('service_mode'=>'Онлайн-сервисы','android_mode'=>'Иконки Android','grid_mode'=>'Сетка Android') as $id=>$title)$defs[]=array('name'=>$id,'title'=>$title,'kind'=>'combobox','specific_def'=>array('initial_value'=>$this->engine->mode($id==='grid_mode'?'grid':($id==='android_mode'?'android':'services')),'value_caption_pairs'=>array('default'=>'По умолчанию','skin'=>'Из темы'),'width'=>500,'apply_action'=>tiles_input($id),'confirm_action'=>null),'params'=>null);
        $defs[]=array('name'=>'service_spacing','title'=>'Межплиточный интервал','kind'=>'combobox','specific_def'=>array('initial_value'=>(string)$this->engine->spacing(),'value_caption_pairs'=>array('0'=>'По умолчанию','2'=>'2','4'=>'4','6'=>'6','8'=>'8','10'=>'10'),'width'=>500,'apply_action'=>tiles_input('service_spacing'),'confirm_action'=>null),'params'=>null);
        $defs[]=array('name'=>'','title'=>null,'kind'=>'label','specific_def'=>array('caption'=>'После смены — быстрый перезапуск.'),'params'=>null);
        $defs[]=array('name'=>'restore_defaults','title'=>null,'kind'=>'button','specific_def'=>array('caption'=>'Восстановить по умолчанию','width'=>650,'push_action'=>tiles_input('restore_defaults')),'params'=>null);
        return array('view_kind'=>'view_controls','data'=>array('defs'=>$defs,'initial_sel_ndx'=>0,'actions'=>null,'timer'=>null,'params'=>null),'multiple_views_supported'=>false,'archive'=>null,'folder_type'=>null);
    }
    private function about() {
        $text='Плагин позволяет заменять иконки Android-приложений и плитки онлайн-сервисов изображениями из пользовательской темы оформления (Dune skin). Тема должна поддерживать эту возможность.'."\n".'Для Android-приложений также можно применить заданные в теме параметры сетки: расположение иконок, размеры рамок выделения и отступы. Расстояние между плитками онлайн-сервисов настраивается отдельно.'."\n".'Иконку отдельного Android-приложения можно изменить через контекстное меню: выделите приложение, нажмите кнопку POP UP MENU на пульте и выберите нужное изображение.'."\n".'Перед перепрошивкой Дуни рекомендуется восстановить настройки по умолчанию с помощью соответствующей кнопки в плагине.';
        $defs=array(
            array('name'=>'about_text','title'=>null,'kind'=>'label','specific_def'=>array('caption'=>$text),'params'=>array('max_lines'=>16,'lines_vgap'=>4,'pars_vgap'=>16)),
            array('kind'=>'vgap','specific_def'=>array('vgap'=>16)),
            array('name'=>'close','title'=>null,'kind'=>'button','specific_def'=>array('caption'=>'OK','width'=>250,'push_action'=>tiles_action('close_dialog_and_run',array('post_action'=>null))),'params'=>null)
        );
        return tiles_action('show_dialog',array('title'=>'Информация о плагине','defs'=>$defs,'initial_sel_ndx'=>2,'close_by_return'=>true,'preferred_width'=>1500,'max_height'=>850));
    }
    private function message($text,$restart=false) {
        $defs=array(array('name'=>'','title'=>null,'kind'=>'label','specific_def'=>array('caption'=>$text),'params'=>null));
        if($restart) {
            $action=tiles_action('plugin_handle_user_input',null,array('handler_id'=>'tiles','control_id'=>'quick_restart'));
            $defs[]=array('name'=>'restart','title'=>null,'kind'=>'button','specific_def'=>array('caption'=>'Быстрый перезапуск','width'=>600,'push_action'=>tiles_action('close_dialog_and_run',array('post_action'=>$action))),'params'=>null);
        }
        $defs[]=array('name'=>'close','title'=>null,'kind'=>'button','specific_def'=>array('caption'=>$restart?'Позже':'OK','width'=>250,'push_action'=>tiles_action('close_dialog_and_run',array('post_action'=>null))),'params'=>null);
        return tiles_action('show_dialog',array('title'=>'Иконки','defs'=>$defs,'initial_sel_ndx'=>$restart?2:1,'close_by_return'=>true,'preferred_width'=>1000));
    }
    public function call_plugin($json) {
        $ctx=json_decode($json,true);$out=array('op_id'=>tiles_get($ctx,'op_id'),'has_data'=>false,'is_error'=>false,'plugin_cookies'=>tiles_get($ctx,'plugin_cookies',(object)array()));
        try {
            $this->init();$op=tiles_get($ctx,'op_type_code');$in=tiles_get($ctx,'input_data',array());$v=null;$type=null;
            if($op==='get_folder_view'||$op==='get_next_folder_view'){
                if(is_file($this->base.'/firmware_ext/plugins/android_apps/apps_screen.php')){$this->engine->contextMenu(true);$this->engine->sync();}
                $this->startWorker();$v=$this->view();$type='plugin_folder_view';
            }
            elseif($op==='handle_user_input') {
                $id=tiles_get($in,'control_id');
                if(in_array($id,array('service_mode','android_mode','grid_mode','tile_mode'),true)) {
                    $mode=tiles_get($in,$id);if(!is_string($mode)||!in_array($mode,array('default','skin'),true))throw new Exception('MODE_INVALID');
                    if($id==='grid_mode')$n=$this->engine->sync(null,null,$mode);elseif($id==='android_mode')$n=$this->engine->sync(null,$mode);elseif($id==='service_mode')$n=$this->engine->sync($mode,null);else $n=$this->engine->sync($mode,$mode);
                    $this->startWorker();
                    $v=$this->message($mode==='skin'?'Иконки применены. Нужен перезапуск.':'Стандартные иконки восстановлены.',true);
                }elseif($id==='service_spacing'){
                    $value=tiles_get($in,'service_spacing');
                    if(!is_string($value)||!in_array($value,array('0','2','4','6','8','10'),true))throw new Exception('SPACING_INVALID');
                    $this->engine->sync(null,null,null,(int)$value);$this->startWorker();
                    $v=$this->message('Межплиточный интервал сохранён.',true);
                }elseif($id==='restore_defaults'){
                    $custom=new AndroidCustomIcons($this->data);$custom->resetAll();
                    $this->engine->sync('default','default','default',0);
                    $page=$this->view();
                    $v=tiles_action('reset_controls',array('defs'=>$page['data']['defs'],'initial_sel_ndx'=>count($page['data']['defs'])-1,'post_action'=>$this->message('Штатные иконки и сетка восстановлены.',true)));
                }elseif($id==='about'){
                    $v=$this->about();
                }elseif($id==='quick_restart'){
                    if(!defined('RESTART_ACTION_ID'))throw new Exception('RESTART_UNAVAILABLE');
                    $this->engine->sync();
                    $v=tiles_action(constant('RESTART_ACTION_ID'),array('reboot'=>false));
                }elseif($id==='uninstall'){$this->engine->contextMenu(false);$custom=new AndroidCustomIcons($this->data);$custom->resetAll();$this->engine->sync('default','default','default',0);}
                elseif($id==='boot'){
                    if(is_file($this->base.'/firmware_ext/plugins/android_apps/apps_screen.php'))$this->engine->contextMenu(true);
                    $this->engine->sync();$this->startWorker();
                }
                $type='gui_action';
            }
            if($v!==null){$out['has_data']=true;$out['data_type']=$type;$out['data']=$v;}
        }catch(Exception $e){$out['is_error']=true;$code=$e->getMessage();$text='Не удалось применить иконки.';if($code==='NO_SKIN_PNG')$text='В теме нет иконок онлайн-сервисов.';elseif($code==='NO_ANDROID_ICONS')$text='В теме нет иконок Android.';elseif($code==='NO_THEME_GRID')$text='В теме нет подходящей сетки Android.';elseif($code==='ANDROID_OVERRIDE_EXISTS'||$code==='ANDROID_OVERRIDE_CHANGED')$text='Найден другой модуль Android-приложений.';elseif($code==='ANDROID_FW_UNSUPPORTED')$text='Модуль Android этой прошивки пока не поддерживается.';$out['error_action']=$this->message($text);}
        return json_encode($out);
    }
}
DunePluginFw::$instance=new ServiceTilesFw();
