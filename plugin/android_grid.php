<?php
require_once dirname(__FILE__).'/android_icons.php';
/* Geometry only. Never import menu entries, paths, actions, or per-icon assignments. */
class AndroidTileGrid {
    public static function settings($base) {
        $skin=AndroidTileIcons::skin($base);if(!$skin)return null;
        $xml=@file_get_contents($skin.'/dune_skin_config.xml');
        if(!$xml||strlen($xml)>262144||stripos($xml,'<!DOCTYPE')!==false||!function_exists('simplexml_load_string'))return null;
        $old=libxml_use_internal_errors(true);$doc=simplexml_load_string($xml,'SimpleXMLElement',LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($old);
        if(!$doc||!isset($doc->root_views))return null;
        $wanted=(string)$doc->root_views->default;$selected=null;
        foreach($doc->root_views->view as $v)if((string)$v->type==='icons') {
            if($selected===null)$selected=$v;
            if((string)$v->id===$wanted){$selected=$v;break;}
        }
        if($selected===null)return null;$name=trim((string)$selected->file);
        if(!preg_match('~^[A-Za-z0-9_./-]+\.properties$~D',$name)||strpos($name,'..')!==false||$name[0]==='/')return null;
        $file=null;foreach(array($skin.'/'.$name,$skin.'/large_icons/'.$name) as $p)if(is_file($p)&&!is_link($p)){$file=$p;break;}
        if(!$file||filesize($file)>262144)return null;$props=array();
        foreach(file($file) as $line)if(preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/D',trim($line),$m))$props[$m[1]]=$m[2];
        $vp=array();$vip=array();
        $ranges=array('num_cols'=>array(1,12),'num_rows'=>array(1,8),'content_box_x'=>array(0,1919),'content_box_y'=>array(0,1079),'content_box_width'=>array(32,1920),'content_box_height'=>array(32,1080));
        foreach(array('left','right','top','bottom') as $side)$ranges['content_box_padding_'.$side]=array(-100,500);
        foreach(array('icon_selection_box','icon_badge_box','icon_badge_box_sel') as $prefix)foreach(array('dx','dy','width','height') as $k)$ranges[$prefix.'_'.$k]=in_array($k,array('width','height'),true)?array(1,1000):array(-1000,1000);
        foreach($ranges as $k=>$r)if(isset($props[$k])) {
            if(!preg_match('/^-?[0-9]+$/D',$props[$k]))return null;$n=(int)$props[$k];if($n<$r[0]||$n>$r[1])return null;$vp[$k]=$n;
        }
        if(!isset($vp['num_cols'],$vp['num_rows']))return null;
        foreach(array('scroll_animation_enabled','paint_icon_badge_box','paint_unselected_caption') as $k)if(isset($props[$k])) {
            $v=self::boolean($props[$k]);if($v===null)return null;$vp[$k]=$v;
        }
        if(isset($props['orientation'])){if(!in_array($props['orientation'],array('vertical','horizontal'),true))return null;$vp['orientation']=$props['orientation'];}
        foreach(array('icon_scale_factor','icon_sel_scale_factor') as $k)if(isset($props[$k])) {
            if(!is_numeric($props[$k]))return null;$v=(float)$props[$k];if($v<0.1||$v>3)return null;$vip[$k]=$v;
        }
        foreach(array('icon_dy','icon_sel_dy','item_padding_top','item_padding_bottom') as $k)if(isset($props[$k])) {
            if(!preg_match('/^-?[0-9]+$/D',$props[$k])||abs((int)$props[$k])>500)return null;$vip[$k]=(int)$props[$k];
        }
        foreach(array('caption_dy'=>'item_caption_dy','caption_sel_dy'=>'item_caption_sel_dy') as $k=>$target)if(isset($props[$k])) {
            if(!preg_match('/^-?[0-9]+$/D',$props[$k])||abs((int)$props[$k])>500)return null;$vip[$target]=(int)$props[$k];
        }
        foreach(array('caption_wrap_enabled'=>'item_caption_wrap_enabled','caption_scroll_enabled'=>'item_caption_scroll_enabled') as $k=>$target)if(isset($props[$k])) {
            $v=self::boolean($props[$k]);if($v===null)return null;$vip[$target]=$v;
        }
        if(isset($props['icon_valign'])){if(!in_array($props['icon_valign'],array('top','center','bottom'),true))return null;$vip['icon_valign']=$props['icon_valign'];}
        if(isset($props['caption_font_size'])){if(!in_array($props['caption_font_size'],array('small','normal','large'),true))return null;$vip['item_caption_font_size']=$props['caption_font_size'];}
        /* Root skins normally use a 200 px canvas. Explicit dimensions win;
           otherwise derive it from the theme's unselected badge and scale. */
        $scale=isset($vip['icon_scale_factor'])?$vip['icon_scale_factor']:1.0;
        foreach(array('width','height') as $dimension) {
            $k='icon_'.$dimension;$badge='icon_badge_box_'.$dimension;
            if(isset($props[$k])){if(!preg_match('/^[0-9]+$/D',$props[$k]))return null;$size=(int)$props[$k];}
            else $size=isset($vp[$badge])?(int)round($vp[$badge]/$scale):200;
            if($size<16||$size>800)return null;$vip[$k]=$size;
        }
        $vp=array_merge(array('content_box_x'=>100,'content_box_y'=>250,'content_box_width'=>1720,'content_box_height'=>650,'content_box_padding_left'=>0,'content_box_padding_right'=>0,'content_box_padding_top'=>0,'content_box_padding_bottom'=>0),$vp);
        if($vp['content_box_x']+$vp['content_box_width']>1920||$vp['content_box_y']+$vp['content_box_height']>1080)return null;
        $cw=($vp['content_box_width']-$vp['content_box_padding_left']-$vp['content_box_padding_right'])/$vp['num_cols'];
        $ch=($vp['content_box_height']-$vp['content_box_padding_top']-$vp['content_box_padding_bottom'])/$vp['num_rows'];
        $sel=isset($vip['icon_sel_scale_factor'])?$vip['icon_sel_scale_factor']:1.0;
        if($cw<32||$ch<32||$vip['icon_width']*$sel>$cw||$vip['icon_height']*$sel>$ch)return null;
        if(isset($vp['icon_selection_box_width'])&&$vp['icon_selection_box_width']>$cw)return null;
        if(isset($vp['icon_selection_box_height'])&&$vp['icon_selection_box_height']>$ch)return null;
        return array('vp'=>$vp,'vip'=>$vip,'source'=>$file);
    }
    private static function boolean($v) {if(in_array($v,array('yes','true','1'),true))return true;if(in_array($v,array('no','false','0'),true))return false;return null;}
    public static function apply(&$vp,&$vip,$media,$base,$data) {
        $id=is_string($media)?$media:(is_object($media)&&method_exists($media,'get_raw_string')?$media->get_raw_string():null);
        if(!in_array($id,array('apps','atv_apps','all_android_apps'),true))return;
        if(trim((string)@file_get_contents($data.'/grid_mode.txt'))!=='skin')return;
        $s=self::settings($base);if(!$s)return;
        foreach($s['vp'] as $k=>$v)if(defined('ViewParams::'.$k)){
            if($k==='orientation'&&defined('ORIENTATION_'.strtoupper($v)))$v=constant('ORIENTATION_'.strtoupper($v));
            $vp[constant('ViewParams::'.$k)]=$v;
        }
        foreach($s['vip'] as $k=>$v)if(defined('ViewItemParams::'.$k)) {
            if($k==='item_caption_font_size'&&defined('FONT_SIZE_'.strtoupper($v)))$v=constant('FONT_SIZE_'.strtoupper($v));
            if($k==='icon_valign'&&defined('VALIGN_'.strtoupper($v)))$v=constant('VALIGN_'.strtoupper($v));
            $vip[constant('ViewItemParams::'.$k)]=$v;
        }
    }
}
