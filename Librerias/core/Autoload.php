<?php
	spl_autoload_register(function($class){
		if(file_exists("./Librerias/".'core/'.$class.".php")){
			require_once "./Librerias/".'core/'.$class.".php";
		}
		if(file_exists("./Librerias/".'services/'.$class.".php")){
			require_once "./Librerias/".'services/'.$class.".php";
		}
		if(file_exists("./Helpers/".$class.".php")){
			require_once "./Helpers/".$class.".php";
		}
		if(file_exists("./PHPExcel/Classes/PHPExcel.php")){
			require_once "./PHPExcel/Classes/PHPExcel.php";
		}
		if(file_exists("./tcpdf/tcpdf.php")){
			require_once "./tcpdf/tcpdf.php";
		}
	});
 ?>
