<?php
	$controller = ucwords($controller);
	$controllerFile = "./Controladores/".$controller.".php";//Ruta hacia los controladores
	if(file_exists($controllerFile)){//Validar si el directorio existe
		require_once($controllerFile);
		$controller = new $controller(); //Creo la instancia del controlador
        $method = $method != "" ? explode(".",$method)[0] : "";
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
