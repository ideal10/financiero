<?php
	spl_autoload_register(function($class){
		if(file_exists("./Librerias/".'services/Navegacion/Clases/'.$class.".php")){
			require_once "./Librerias/".'services/Navegacion/Clases/'.$class.".php";
		}
	});
 ?>
