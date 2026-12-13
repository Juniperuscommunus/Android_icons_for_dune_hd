<?php
/* Isolated integration with real firmware and real theme, no live module edits. */
error_reporting(E_ALL|E_STRICT);
set_error_handler(function($n,$s){if(error_reporting()&$n)throw new Exception($s);return false;});
require dirname(__FILE__).'/../plugin/engine.php';
$n=0;function ck($v,$s){global $n;if(!$v)throw new Exception('FAIL '.$s);++$n;}
function putf($p,$s){if(!is_dir(dirname($p)))mkdir(dirname($p),0770,true);file_put_contents($p,$s);}
$actual=rtrim((string)getenv('FS_PREFIX'),'/');if(!$actual)throw new Exception('FS_PREFIX missing');
$b=$actual.'/tmp/tiles020-native-'.getmypid();$data=$b.'/flashdata/plugins_data/online_service_tiles';
putf($data.'/android_mode.txt','default');
ck(symlink($actual.'/firmware_ext',$b.'/firmware_ext'),'native firmware linked read-only in fixture');
$skin=AndroidTileIcons::skin($actual);ck($skin!==null,'active user skin present');
putf($b.'/tmp/dune_skin_dir.txt',"skin_dir = /flashdata/dune_skin\n");
ck(symlink($skin,$b.'/flashdata/dune_skin'),'actual skin linked read-only in fixture');
$native=$actual.'/firmware_ext/plugins/android_apps';$before=array();
foreach(scandir($native) as $name)if(is_file($native.'/'.$name))$before[$name]=hash_file('sha256',$native.'/'.$name);
$overlay=new AndroidTilesOverlay($b,$data);ck($overlay->countIcons()>0,'real theme has recognized Android PNG');
$overlay->sync(true);$target=$b.'/flashdata/plugins/android_apps';ck(is_file($target.'/model.php'),'real native overlay generated');
$stock=file_get_contents($native.'/model.php');$patched=file_get_contents($target.'/model.php');
$restored=preg_replace('~            /\* online_service_tiles: image only, after native icon priority\. \*/\n.*?            \}\n\n~s','',$patched,1,$replacements);
ck($replacements===1&&$restored===$stock,'only the image hook differs from actual native model');
foreach($before as $name=>$hash)if($name!=='model.php')ck(hash_file('sha256',$target.'/'.$name)===$hash,'native file preserved: '.$name);
ck(is_link($target.'/lib')&&is_link($target.'/icons'),'libraries and native image directories use firmware links');
$output=array();$rc=0;exec(escapeshellarg($actual.'/firmware_ext/php/php-cgi').' -q -l '.escapeshellarg($target.'/model.php').' 2>&1',$output,$rc);
ck($rc===0,'generated real model passes PHP lint');
$apps=json_decode(file_get_contents($actual.'/config/android_apps.json'),true);$matched=array();
foreach($apps['android_apps'] as $a) {
    $url=AndroidTileIcons::find($a['package'],$a['caption'],$b,$data);
    if($url!==null){$file=substr($url,7);$i=getimagesize($file);ck($i&&$i[2]===IMAGETYPE_PNG,'valid themed image: '.$a['caption']);$matched[]=$a['caption'];}
}
ck(in_array('LAMPA',$matched,true)&&in_array('VoKino',$matched,true)&&in_array('TizenTube',$matched,true),'custom APK and predefined-priority apps matched');
$overlay->sync(false);ck(!file_exists($target),'default removes generated module');
ck(AndroidTileIcons::find('top.rootu.lampa','LAMPA',$b,$data)===null,'default returns native fallback');
foreach($before as $name=>$hash)ck(hash_file('sha256',$native.'/'.$name)===$hash,'firmware source unchanged: '.$name);
echo 'Matched real theme: '.implode(', ',$matched)."\n";
echo 'PASS '.$n." real firmware/theme checks\n";
