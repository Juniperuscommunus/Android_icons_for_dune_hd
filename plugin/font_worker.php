<?php
ini_set('display_errors','0');ini_set('log_errors','0');set_time_limit(0);
require_once dirname(__FILE__).'/font_installer.php';
$base=rtrim((string)getenv('FS_PREFIX'),'/');
try{$font=new NativeFontInstaller($base,$base.'/flashdata/plugins_data/online_service_tiles');$font->run();}catch(Exception $e){}
