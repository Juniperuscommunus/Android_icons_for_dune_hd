<?php
require_once dirname(__FILE__).'/android_custom_icons.php';
/* Uses the firmware's ChooseFile API, not a second file browser. */
class AndroidTileMenu {
    public static function choose($post) {
        if(!defined('CHOOSE_FILE_ACTION_ID'))return ActionFactory::show_error(false,'Выбор файла не поддерживается прошивкой.');
        return array(GuiAction::handler_string_id=>CHOOSE_FILE_ACTION_ID,GuiAction::data=>array(
            ChooseFileActionData::filter=>array(FileChooserFilter::file_type_dir=>false,FileChooserFilter::file_extensions=>array('png'),FileChooserFilter::check_writable=>false),
            ChooseFileActionData::ui_params=>array(FileChooserUiParams::with_favorite_folders=>true,FileChooserUiParams::with_network_folders=>true,FileChooserUiParams::with_network_browser=>true,FileChooserUiParams::dialog_title=>'Выберите иконку'),
            ChooseFileActionData::post_action=>$post));
    }
    private static function pending($input,$data) {
        $package=HD::get($input,'tiles_package','');$src=HD::get($input,'tiles_src','');
        if(!preg_match('/^[A-Za-z0-9_.-]+$/D',(string)$package))throw new Exception('ICON_PACKAGE_INVALID');
        $dir=$data.'/picked_android';
        if(is_link($dir))throw new Exception('ICON_WRITE_FAILED');
        if(!is_dir($dir)&&!@mkdir($dir,0770,true))throw new Exception('ICON_WRITE_FAILED');
        $p=$dir.'/'.hash('sha256',$package."\n".$src).'.png';
        if(is_link($p))throw new Exception('ICON_WRITE_FAILED');
        return $p;
    }
    public static function load($input,$data,$post) {
        if(HD::get($input,'action_status',0)!=1||HD::get($input,'file_chooser_result_status',-1)!=0||HD::get($input,'file_chooser_result_urls_count',0)!=1||!isset($input->file_chooser_result_url_0))return null;
        $path=self::pending($input,$data);
        if(is_file($path)&&!@unlink($path))throw new Exception('ICON_WRITE_FAILED');
        return array(GuiAction::handler_string_id=>LOAD_AND_SCALE_IMAGE_ACTION_ID,GuiAction::data=>array(
            LoadAndScaleImageActionData::icon_url=>$input->file_chooser_result_url_0,
            LoadAndScaleImageActionData::local_path=>$path,
            LoadAndScaleImageActionData::scale_if_needed=>false,
            LoadAndScaleImageActionData::post_action=>$post));
    }
    public static function apply($input,$base,$data) {
        $package=HD::get($input,'tiles_package','');$src=HD::get($input,'tiles_src','');
        $icons=new AndroidCustomIcons($data);
        if($input->control_id==='tiles_reset_icon'){$icons->reset($package,$src);return true;}
        $path=self::pending($input,$data);
        if(HD::get($input,'action_status',0)!=1){if(is_file($path))@unlink($path);throw new Exception('ICON_IMAGE_INVALID');}
        try{$icons->set($package,$src,$path);}catch(Exception $e){if(is_file($path))@unlink($path);throw $e;}
        @unlink($path);return true;
    }
}
