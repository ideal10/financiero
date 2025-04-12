<?php
	spl_autoload_register(function($class){
		if(file_exists("./Librerias/".'core/'.$class.".php")){
			require_once "./Librerias/".'core/'.$class.".php";
		}
	});
 ?>
