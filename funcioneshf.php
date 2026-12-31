<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 ?> 
﻿<?php
header('Content-Type: text/html; charset=UTF-8'); 
function modificar_acentos($cadena) {
$no_permitidas=  ["á","é","í","ó","ú","Á","É","Í","Ó","Ú","ñ","À","Ã","Ì","Ò","Ù","Ã™","Ã ","Ã¨","Ã¬","Ã²","Ã¹","ç","Ç","Ã¢","ê","Ã®","Ã´","Ã»","Ã‚","ÃŠ","ÃŽ","Ã”","Ã›","ü","Ã¶","Ã–","Ã¯","Ã¤","«","Ò","Ã","Ã„","Ã‹"];
$permitidas=  ["&aacute;","&eacute;","&iacute;","&oacute;","&uacute;","A","E","I","O","U","n","N","A","E","I","O","U","a","e","i","o","u","c","C","a","e","i","o","u","A","E","I","O","U","u","o","O","i","a","e","U","I","A","E"];
$texto = str_replace($no_permitidas, $permitidas ,mb_convert_encoding($cadena, 'ISO-8859-1'));
return $texto;
}


?>