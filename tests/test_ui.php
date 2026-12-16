<?php
if(!defined('RESTART_ACTION_ID'))define('RESTART_ACTION_ID','fixture_native_restart');
class DunePluginFw {public static $instance;}
class DuneSystem {public static $properties;}
$b=str_replace('\\','/',dirname(__FILE__)).'/ui-'.getmypid();
DuneSystem::$properties=array('install_dir_path'=>$b.'/flashdata/plugins/online_service_tiles','data_dir_path'=>$b.'/flashdata/plugins_data/online_service_tiles');
require dirname(__FILE__).'/../plugin/main.php';
class UiTestBackground extends TilesBackground {protected function folder(){return DuneSystem::$properties['data_dir_path'].'/native-background-test';}}
class UiTestFont extends NativeFontInstaller {
    public static $value='light';
    public function set($skin,$selection){if($selection==='default'&&!$this->state())return false;$fonts=self::fonts($skin);if($selection!=='default'&&!isset($fonts[$selection]))throw new Exception('FONT_MISSING');file_put_contents(DuneSystem::$properties['data_dir_path'].'/test-font-request.txt',$selection);return true;}
    public function start(){}
    public function status(){return null;}
    public function release(){@unlink(DuneSystem::$properties['data_dir_path'].'/test-font-request.txt');return parent::release();}

    protected function control($q){if($q==='cmd=get_config')return array('ui_ttf_font'=>self::$value);parse_str($q,$p);self::$value=$p['value'];return array('command_status'=>'ok');}
}
class UiTestFw extends ServiceTilesFw {
    protected function background(){return new UiTestBackground('',DuneSystem::$properties['data_dir_path']);}
    protected function font(){return new UiTestFont(dirname(dirname(dirname(DuneSystem::$properties['data_dir_path']))),DuneSystem::$properties['data_dir_path']);}
}
DunePluginFw::$instance=new UiTestFw();

/* Real stock apps_screen anchors ensure reopen/boot tests exercise overlays. */
$native=$b.'/firmware_ext/plugins/android_apps';mkdir($native,0770,true);
file_put_contents($native.'/main.php','<?php /* native */');file_put_contents($native.'/dune_plugin.xml','<dune_plugin/>');
file_put_contents($native.'/model.php','<?php /* native model */'."\n".'            $app->activity = $a->activity;');
copy(dirname(__FILE__).'/native_apps_screen.fixture',$native.'/apps_screen.php');
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function callp($op,$in){return json_decode(DunePluginFw::$instance->call_plugin(json_encode(array('op_id'=>'t','op_type_code'=>$op,'input_data'=>$in,'plugin_cookies'=>(object)array()))),true);}
$r=callp('get_folder_view',array('media_url'=>'home'));
ck(!$r['is_error'] && $r['has_data'] && $r['data_type']==='plugin_folder_view','valid default page');
$overlay=$b.'/flashdata/plugins/android_apps';ck(is_dir($overlay),'native fixture installs actual context overlay');$overlayFiles=array();foreach(scandir($overlay) as $name)if($name!=='.'&&$name!=='..')$overlayFiles[$name]=file_get_contents($overlay.'/'.$name);
$nativeHash=hash_file('sha256',$native.'/apps_screen.php');
$homeDefs=$r['data']['data']['defs'];
ck($homeDefs[0]['name']==='about'&&$homeDefs[0]['specific_def']['caption']==='Информация о плагине','information button comes first');
ck($homeDefs[0]['specific_def']['push_action']['params']['control_id']==='about','information callback');
ck($homeDefs[1]['kind']==='vgap'&&$homeDefs[1]['specific_def']['vgap']===16,'extra space before online services');
$d=$r['data']['data']['defs'][2];
ck($d['kind']==='combobox' && $d['name']==='service_mode','native combobox');
ck($d['specific_def']['initial_value']==='default','starts with default choice');
ck($d['specific_def']['value_caption_pairs']===array('default'=>'По умолчанию','skin'=>'Из темы'),'short choices');
ck($d['title']==='Онлайн-сервисы'&&strpos(json_encode($r),'PNG')===false,'short title and no PNG sentence');
ck($d['specific_def']['apply_action']['plugin_name']==='online_service_tiles','callback belongs to new plugin');
$androidDef=$r['data']['data']['defs'][3];
ck($androidDef['name']==='android_mode'&&$androidDef['title']==='Иконки Android','second independent selector');
ck($androidDef['specific_def']['apply_action']['params']['control_id']==='android_mode','Android callback isolated');
ck($d['specific_def']['apply_action']['params']['control_id']==='service_mode','online callback isolated');
$gridDef=$r['data']['data']['defs'][4];
ck($gridDef['name']==='grid_mode'&&$gridDef['title']==='Сетка Android'&&$gridDef['specific_def']['initial_value']==='default','third selector starts with stock grid');
ck($gridDef['specific_def']['apply_action']['params']['control_id']==='grid_mode','grid callback independent');
$r=callp('handle_user_input',array('control_id'=>'service_mode','service_mode'=>'default'));
ck(!$r['is_error'] && $r['data']['handler_string_id']==='show_dialog','default application returns GUI action');
$r=callp('handle_user_input',array('control_id'=>'tile_mode','tile_mode'=>'invalid'));
ck($r['is_error'] && isset($r['error_action']),'invalid selection rejected');
$r=callp('handle_user_input',array('control_id'=>'tile_mode'));
ck($r['is_error'],'missing selection rejected');
$r=callp('handle_user_input',array('control_id'=>'uninstall'));
ck(!$r['is_error'],'uninstall restores defaults without error');
$r=callp('handle_user_input',array('control_id'=>'tile_mode','tile_mode'=>'default'));
$dd=$r['data']['data'];
ck($dd['defs'][1]['specific_def']['caption']==='Быстрый перезапуск','restart button offered after mode switch');
$pa=$dd['defs'][1]['specific_def']['push_action'];
ck($pa['handler_string_id']==='close_dialog_and_run' && $pa['data']['post_action']['params']['control_id']==='quick_restart','restart runs through explicit button callback');
ck($dd['initial_sel_ndx']===2 && $dd['defs'][2]['specific_def']['caption']==='Позже','later selected by default');
$r=callp('handle_user_input',array('control_id'=>'quick_restart'));
ck(!$r['is_error'] && $r['data']['handler_string_id']===RESTART_ACTION_ID && $r['data']['data']['reboot']===false,'native quick restart action without full reboot');
$r=callp('handle_user_input',array('control_id'=>'prepare'));
ck(!$r['is_error']&&!$r['has_data'],'obsolete install callback does not launch or request restart');
$r=callp('get_folder_view',array('media_url'=>'home'));
ck(!$r['is_error']&&$r['data_type']==='plugin_folder_view'&&$r['data']['view_kind']==='view_controls','manual opening shows settings directly');
$statePath=$b.'/flashdata/plugins_data/online_service_tiles/state.json';$savedState=file_get_contents($statePath);
$activeState=json_encode(array('schema'=>3,'mode'=>'skin','android_mode'=>'default','grid_mode'=>'default','records'=>array()));file_put_contents($statePath,$activeState);
$r=callp('handle_user_input',array('control_id'=>'prepare'));
ck(!$r['is_error']&&!$r['has_data'],'update with saved theme preference does not open restart dialog');
ck(file_get_contents($statePath)===$activeState,'install callback performs no applying or state mutation');file_put_contents($statePath,$savedState);
$r=callp('get_folder_view',array('media_url'=>'home'));
$buttons=array();foreach($r['data']['data']['defs'] as $def)if($def['kind']==='button')$buttons[$def['name']]=$def;
ck(isset($buttons['restore_defaults']),'global restore button available');
$backgroundDef=null;$spacingDef=null;
foreach($r['data']['data']['defs'] as $def){if(isset($def['name'])&&$def['name']==='background_interval')$backgroundDef=$def;if(isset($def['name'])&&$def['name']==='service_spacing')$spacingDef=$def;}
ck($backgroundDef['title']==='Смена фона','background option present');
ck(array_keys($backgroundDef['specific_def']['value_caption_pairs'])===array(0,60,1800,3600),'background intervals exact');
ck($backgroundDef['specific_def']['initial_value']==='0','background disabled by default');
$bgOff=callp('handle_user_input',array('control_id'=>'background_interval','background_interval'=>'0'));
ck(!$bgOff['is_error']&&$bgOff['data']['handler_string_id']==='show_dialog','background disable callback works');
$bgBad=callp('handle_user_input',array('control_id'=>'background_interval','background_interval'=>'120'));
ck($bgBad['is_error'],'invalid background interval rejected');
ck($spacingDef['name']==='service_spacing'&&$spacingDef['title']==='Межплиточный интервал','online spacing control is separate from Android grid');
ck($spacingDef['specific_def']['initial_value']==='0'&&$spacingDef['specific_def']['value_caption_pairs'][0]==='По умолчанию','zero is labelled as the default');
ck(array_keys($spacingDef['specific_def']['value_caption_pairs'])===array(0,2,4,6,8,10),'spacing options use two pixel steps');
$r=callp('handle_user_input',array('control_id'=>'service_spacing','service_spacing'=>'0'));ck(!$r['is_error']&&$r['data']['handler_string_id']==='show_dialog','default spacing callback is handled');
$r=callp('handle_user_input',array('control_id'=>'service_spacing','service_spacing'=>'3'));ck($r['is_error'],'odd spacing cannot enter saved state');
$r=callp('handle_user_input',array('control_id'=>'service_spacing','service_spacing'=>'12'));ck($r['is_error'],'out of range spacing rejected');
$custom=new AndroidCustomIcons(DuneSystem::$properties['data_dir_path']);
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
$image=$b.'/image.png';file_put_contents($image,$png);$custom->set('test.app','',$image);
foreach(array('android-stage','android-previous') as $name){$folder=DuneSystem::$properties['data_dir_path'].'/'.$name;mkdir($folder);foreach($overlayFiles as $file=>$content)file_put_contents($folder.'/'.$file,$content);}
$bgFixture=DuneSystem::$properties['data_dir_path'].'/native-background-test';mkdir($bgFixture);file_put_contents($bgFixture.'/1.jpg','owned background');
file_put_contents(DuneSystem::$properties['data_dir_path'].'/background.json',json_encode(array('owned_hash'=>hash('sha256','owned background'))));
file_put_contents(DuneSystem::$properties['data_dir_path'].'/background-interval.txt','60');
$beforeRestore=json_decode(file_get_contents($statePath),true);$beforeRestore['spacing']=8;file_put_contents($statePath,json_encode($beforeRestore));
$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));
ck(!$r['is_error']&&$r['data']['handler_string_id']==='reset_controls'&&$r['data']['data']['post_action']['handler_string_id']==='show_dialog','global restore refreshes controls and offers explicit restart');
ck($custom->find('test.app')===null,'global restore clears individual choices');
ck(!is_file($bgFixture.'/1.jpg')&&!is_file(DuneSystem::$properties['data_dir_path'].'/background.json'),'global restore removes staged background and ownership data');
ck(!is_dir(DuneSystem::$properties['data_dir_path'].'/android-stage')&&!is_dir(DuneSystem::$properties['data_dir_path'].'/android-previous'),'restore removes interrupted staging and previous overlays');
ck(hash_file('sha256',$native.'/apps_screen.php')===$nativeHash,'restore never changes firmware copy');
$r=callp('get_folder_view',array('media_url'=>'home'));
foreach(array_slice($r['data']['data']['defs'],2,3) as $def)ck($def['specific_def']['initial_value']==='default','global restore resets all independent preferences');
foreach($r['data']['data']['defs'] as $def)if(isset($def['name'])&&$def['name']==='service_spacing')ck($def['specific_def']['initial_value']==='0','global restore also resets spacing');
$fontDef=null;foreach($r['data']['data']['defs'] as $def)if(isset($def['name'])&&$def['name']==='ui_font')$fontDef=$def;
ck($fontDef['title']==='Шрифт UI'&&$fontDef['specific_def']['value_caption_pairs']===array('default'=>'По умолчанию'),'missing fonts folder offers default only');
ck(trim(file_get_contents($b.'/flashdata/plugins_data/online_service_tiles/context_menu.txt'))==='disabled','restore disables context overlay persistently');
ck(!is_dir($b.'/flashdata/plugins_data/online_service_tiles/custom_android'),'restore removes custom icon PNG cache too');
ck(!is_dir($b.'/flashdata/plugins/android_apps'),'restore removes Android override');
$r=callp('get_folder_view',array('media_url'=>'home'));ck(!is_dir($b.'/flashdata/plugins/android_apps'),'opening plugin does not resurrect override');
$r=callp('handle_user_input',array('control_id'=>'boot'));ck(!$r['is_error']&&!is_dir($b.'/flashdata/plugins/android_apps'),'boot after restore does not resurrect override');
$r=callp('handle_user_input',array('control_id'=>'ui_font','ui_font'=>'default'));ck(!$r['is_error'],'default font callback without native font changes');
$r=callp('handle_user_input',array('control_id'=>'ui_font','ui_font'=>'../outside.ttf'));ck($r['is_error'],'unlisted font rejected');
$stateBeforeInfo=file_get_contents($statePath);
$skin=$b.'/flashdata/dune_skin';mkdir($skin.'/fonts',0770,true);file_put_contents($skin.'/dune_skin_config.xml','<config/>');if(!is_dir($b.'/tmp'))mkdir($b.'/tmp');file_put_contents($b.'/tmp/dune_skin_dir.txt','skin_dir = /flashdata/dune_skin');copy(getenv('TILES_TEST_FONT'),$skin.'/fonts/Roboto.ttf');
$r=callp('get_folder_view',array('media_url'=>'home'));foreach($r['data']['data']['defs'] as $def)if(isset($def['name'])&&$def['name']==='ui_font')$fontDef=$def;
ck(count($fontDef['specific_def']['value_caption_pairs'])===2&&in_array('Roboto.ttf',$fontDef['specific_def']['value_caption_pairs'],true),'UI lists font from active theme');
if(!is_dir($b.'/config'))mkdir($b.'/config');file_put_contents($b.'/config/ui_custom_font.ttf','original UI font');
$fontKeys=array_keys($fontDef['specific_def']['value_caption_pairs']);$fontKey=$fontKeys[1];
$r=callp('handle_user_input',array('control_id'=>'ui_font','ui_font'=>$fontKey));
ck(!$r['is_error']&&$r['data']['handler_string_id']==='reset_controls','font callback refreshes controls without blocking native confirmation');
ck(UiTestFont::$value==='light'&&file_get_contents($b.'/config/ui_custom_font.ttf')==='original UI font','choosing font does not apply or claim success before confirmation');
ck(is_file(DuneSystem::$properties['data_dir_path'].'/test-font-request.txt'),'native installation requested');
/* Simulate a confirmed native installation; the worker has its own tests. */
$fontBytes=file_get_contents($skin.'/fonts/Roboto.ttf');$fontRecord=array('selection'=>$fontKey,'original_setting'=>'light','original_hash'=>hash('sha256','original UI font'),'applied_hash'=>hash('sha256',$fontBytes));
file_put_contents(DuneSystem::$properties['data_dir_path'].'/ui-font-original.ttf','original UI font');file_put_contents(DuneSystem::$properties['data_dir_path'].'/ui-font.json',json_encode($fontRecord));file_put_contents($b.'/config/ui_custom_font.ttf',$fontBytes);UiTestFont::$value='custom';
$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));ck(!$r['is_error']&&UiTestFont::$value==='light'&&file_get_contents($b.'/config/ui_custom_font.ttf')==='original UI font','global restore rolls back confirmed UI font');
ck(!is_file(DuneSystem::$properties['data_dir_path'].'/ui-font.json')&&!is_file(DuneSystem::$properties['data_dir_path'].'/ui-font-original.ttf')&&!is_file(DuneSystem::$properties['data_dir_path'].'/test-font-request.txt'),'global restore removes font backup and pending request');
file_put_contents(DuneSystem::$properties['data_dir_path'].'/ui-font-original.ttf','original UI font');file_put_contents(DuneSystem::$properties['data_dir_path'].'/ui-font.json',json_encode($fontRecord));file_put_contents($b.'/config/ui_custom_font.ttf','external font edit');UiTestFont::$value='custom';
$custom->set('test.app','',$image);mkdir($overlay);foreach($overlayFiles as $file=>$content)file_put_contents($overlay.'/'.$file,$content);
$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));ck($r['is_error']&&file_get_contents($b.'/config/ui_custom_font.ttf')==='external font edit','partial reset reports and preserves external font edit');ck(!is_dir($overlay)&&!is_dir(DuneSystem::$properties['data_dir_path'].'/custom_android'),'font conflict does not block other cleanup');
file_put_contents($b.'/config/ui_custom_font.ttf',$fontBytes);$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));ck(!$r['is_error'],'reset finishes after font conflict resolved');
/* A foreign Android override must survive, while our service icon rolls back. */
$store=$b.'/flashdata/movie_services';mkdir($store.'/icons/small',0770,true);file_put_contents($store.'/config.json',json_encode(array('movie_services_config'=>array('services'=>array(array('id'=>'Netflix2'))))));file_put_contents($store.'/icons/small/Netflix2.png','NATIVE');
mkdir($skin.'/plugins/icons/shell_ext/icons/small',0770,true);file_put_contents($skin.'/plugins/icons/shell_ext/icons/small/netflix.png',$png);
$engine=new ServiceTiles($b,DuneSystem::$properties['data_dir_path']);$engine->sync('skin');mkdir($overlay);file_put_contents($overlay.'/model.php','FOREIGN');
$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));
ck($r['is_error']&&file_get_contents($overlay.'/model.php')==='FOREIGN','foreign Android directory preserved with partial-reset warning');
ck(file_get_contents($store.'/icons/small/Netflix2.png')==='NATIVE','foreign Android conflict does not block online icon rollback');
unlink($overlay.'/model.php');rmdir($overlay);$r=callp('handle_user_input',array('control_id'=>'restore_defaults'));ck(!$r['is_error'],'reset finishes after foreign override removed');

$r=callp('handle_user_input',array('control_id'=>'about'));
ck(!$r['is_error']&&$r['data']['handler_string_id']==='show_dialog','information opens native dialog');
$info=$r['data']['data'];
ck($info['title']==='Информация о плагине'&&$info['preferred_width']===1500&&$info['max_height']===850,'information dialog bounded to screen');
ck($info['close_by_return']&&$info['initial_sel_ndx']===2&&$info['defs'][2]['name']==='close','OK focused and Back closes');
$text=$info['defs'][0]['specific_def']['caption'];
ck(count(explode("\n",$text))===4&&strpos($text,'POP UP MENU')!==false&&strpos($text,'Перед перепрошивкой Дуни')!==false,'all four paragraphs including final warning included');
ck($info['defs'][0]['params']['max_lines']===16&&$info['defs'][0]['params']['pars_vgap']===16,'native word wrap and paragraph separation');
ck(file_get_contents($statePath)===$stateBeforeInfo,'information callback does not change settings');

echo 'PASS '.$n." UI checks\n";
