<?php
/* Android native IP-control CGI; never execute the legacy Linux CGI. */
class TilesNativeControl {
    public static function json($base,$query){
        $exe=$base.'/lib/libxxx_do.so';if(!is_file($exe))throw new Exception('FONT_CONTROL');
        $query.='&result_syntax=json';
        $env='FS_PREFIX='.escapeshellarg($base).' LD_LIBRARY_PATH='.escapeshellarg($base.'/lib:'.$base.'/firmware/lib:'.$base.'/firmware_ext/lib').' REQUEST_METHOD=GET QUERY_STRING='.escapeshellarg($query);
        $out=array();$code=0;exec($env.' '.escapeshellarg($exe).' 2>/dev/null',$out,$code);$raw=implode("\n",$out);$i=strpos($raw,'{');if($code||$i===false)throw new Exception('FONT_CONTROL');
        $r=json_decode(substr($raw,$i),true);if(!is_array($r))throw new Exception('FONT_CONTROL');return $r;
    }
    public static function call($base,$query){
        $exe=$base.'/lib/libxxx_do.so';if(!is_file($exe))throw new Exception('NATIVE_CONTROL');
        $env='FS_PREFIX='.escapeshellarg($base).' LD_LIBRARY_PATH='.escapeshellarg($base.'/lib:'.$base.'/firmware/lib:'.$base.'/firmware_ext/lib').' REQUEST_METHOD=GET QUERY_STRING='.escapeshellarg($query);
        $out=array();$code=0;exec($env.' '.escapeshellarg($exe).' 2>/dev/null',$out,$code);if($code!==0)throw new Exception('NATIVE_CONTROL');
        $raw=implode("\n",$out);$start=strpos($raw,'<');if($start===false){if(preg_match('/(?:^|\n)ok\s*$/D',$raw))return array('command_status'=>'ok');throw new Exception('NATIVE_CONTROL');}
        $xml=@simplexml_load_string(substr($raw,$start));if(!$xml)throw new Exception('NATIVE_CONTROL');$r=array();foreach($xml->param as $p)$r[(string)$p['name']]=(string)$p['value'];return $r;
    }
}
