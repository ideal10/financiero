<?php
    $arrControllerFile = explode(".php",$controllerFile);
    $controllerFile = count(is_array($arrControllerFile ?? null) ? $arrControllerFile : []) > 1 ? $controllerFile : $controllerFile.".php";
	if(file_exists($controllerFile)){//Validar si el directorio existe
		require_once($controllerFile);
        $controller = str_replace(".php","",$controller);
		$controller = new $controller(); //Creo la instancia del controlador
		$controller->load($controllerFile);
		if(method_exists($controller, $method)){//Valido si existe el método
			$controller->{$method}($params);//Utilizo el método
		}else{
            if(file_exists($method.".php")){
                header("location: ".URL."/".$method);
                die();
            }else{
                getError(3);
            }
		}
	}else{
        if(file_exists($controller.".php")){
            header("location: ".URL."/".$controller);
            die();
        }else{
           getError(2);
        }
	}

 ?>
