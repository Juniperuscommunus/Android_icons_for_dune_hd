<?php
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$b=str_replace('\\','/',dirname(__FILE__)).'/android-'.getmypid();
$data=$b.'/flashdata/plugins_data/online_service_tiles';$skin=$b.'/flashdata/dune_skin';$dir=$skin.'/plugins/icons/android_apps/icons';
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
putf($skin.'/dune_skin_config.xml','<config/>');putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");
putf($dir.'/lampa.png',$png);putf($dir.'/aptoide.png',$png.'alias');putf($dir.'/yuotube.png',$png.'youtube');putf($dir.'/vokino.jpg',$png);putf($dir.'/zvuk.png','corrupt');
$native=$b.'/firmware_ext/plugins/android_apps';$target=$b.'/flashdata/plugins/android_apps';
$model= '<?php class TilesNativeFixture { function app($a) { $app=(object)array("icon_url"=>"native-original","caption"=>$a->caption,"src"=>"atv","large_icon"=>0);'."\n".'            $app->activity = $a->activity;'."\n".' return $app; } }';
putf($native.'/model.php',$model);putf($native.'/main.php','<?php /* native entry */');putf($native.'/dune_plugin.xml','<dune_plugin/>');
$original=hash_file('sha256',$native.'/model.php');$e=new ServiceTiles($b,$data);
ck(AndroidTileIcons::normal('Звук')==='звук'&&AndroidTileIcons::normal('ЛАМПА')==='лампа','Cyrillic normalization independent of system locale');
ck($e->sync(null,'skin')===3,'Android-only theme enables and ignores JPG/corrupt PNG');
ck(is_file($target.'/model.php'),'local module created');
ck(file_get_contents($target.'/main.php')===file_get_contents($native.'/main.php'),'native entry copied without edits');
ck(hash_file('sha256',$native.'/model.php')===$original,'firmware source unchanged');
ck(substr_count(file_get_contents($target.'/model.php'),'$app->activity = $a->activity;')===1,'native activity assignment retained once');
require $target.'/model.php';$f=new TilesNativeFixture;
$a=(object)array('package_name'=>'top.rootu.lampa','caption'=>'ЛАМПА','activity'=>'real.activity');$app=$f->app($a);
ck(strpos($app->icon_url,'file://'.$data.'/android_icons/')===0,'themed icon wins after native priority');
ck(file_get_contents(substr($app->icon_url,7))===$png,'cache contains exact supplied PNG bytes');
ck($app->activity==='real.activity'&&$app->caption==='ЛАМПА'&&$app->src==='atv'&&$app->large_icon===0,'activity metadata and native layout untouched');
$a->package_name='new.unknown.app';$a->caption='No matching icon';ck($f->app($a)->icon_url==='native-original','unmatched app retains native icon');
$a->package_name='new.package.num';$a->caption='NUM';ck($f->app($a)->icon_url==='native-original','missing PNG retains native icon');
putf($dir.'/num.png',$png.'new');ck($f->app($a)->icon_url!=='native-original','new application/PNG picked up without regeneration');
$a->caption='Звук';ck($f->app($a)->icon_url==='native-original','corrupt PNG falls back');
$a->package_name='cm.aptoidetv.pt';$a->caption='Aptoide TV';ck(file_get_contents(substr($f->app($a)->icon_url,7))===$png.'alias','actual aptoide.png alias supported');
$a->package_name='com.google.android.youtube.tv';$a->caption='YouTube (ATV)';ck(file_get_contents(substr($f->app($a)->icon_url,7))===$png.'youtube','yuotube.png alias and ATV supported');
$before=hash_file('sha256',$target.'/model.php');$e->sync();ck(hash_file('sha256',$target.'/model.php')===$before,'repeated sync idempotent');
putf($native.'/model.php',$model."\n/* firmware update */");$e->sync();ck(strpos(file_get_contents($target.'/model.php'),'firmware update')!==false,'overlay follows firmware source update');
putf($native.'/main.php','<?php /* updated native entry */');$e->sync();ck(file_get_contents($target.'/main.php')===file_get_contents($native.'/main.php'),'other native PHP updated byte-for-byte');
$latest=file_get_contents($native.'/model.php');putf($native.'/model.php','<?php /* changed firmware model */');$failed=false;
try{$e->sync();}catch(Exception $x){$failed=$x->getMessage()==='ANDROID_FW_UNSUPPORTED';}
ck($failed&&!file_exists($target)&&$f->app($a)->icon_url==='native-original','unrecognized firmware removes stale overlay and restores native fallback');
putf($native.'/model.php',$latest);$e->sync();
$e->sync(null,'default');ck(!file_exists($target),'default removes only owned local module');
ck($f->app($a)->icon_url==='native-original','already loaded hook falls back immediately in default mode');
ck(is_file($dir.'/lampa.png')&&file_get_contents($dir.'/lampa.png')===$png,'skin source never edited');
$e->sync(null,'skin');unlink($dir.'/lampa.png');$a->package_name='top.rootu.lampa';$a->caption='LAMPA';ck($f->app($a)->icon_url==='native-original','removing theme PNG falls back');
putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /firmware/skin\n");$e->sync();ck(!file_exists($target)&&$e->mode('android')==='skin','stock theme removes override but retains preference');
putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");
putf($target.'/foreign.php','KEEP');$failed=false;try{$e->sync(null,'skin');}catch(Exception $x){$failed=$x->getMessage()==='ANDROID_OVERRIDE_EXISTS';}
ck($failed&&file_get_contents($target.'/foreign.php')==='KEEP','foreign android_apps override protected');
unlink($target.'/foreign.php');rmdir($target);$e->sync(null,'skin');putf($target.'/model.php','EXTERNAL CHANGE');
$failed=false;try{$e->sync();}catch(Exception $x){$failed=$x->getMessage()==='ANDROID_OVERRIDE_CHANGED';}
ck($failed&&file_get_contents($target.'/model.php')==='EXTERNAL CHANGE','external edit not overwritten');
echo 'PASS '.$n." Android checks\n";
