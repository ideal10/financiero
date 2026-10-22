<?php
    class Views{
        private $viewFile;
        function getView($controller,$view,$data="",$manual=false){
            $controller = get_class($controller);//Obtiene la clase del controlador
			if($manual){
				$view = "Vistas/".$view.".php";
			}else{
				$view = $this->viewFile."/".$view.".php";
			}
            if(!file_exists($view)){
                getError(1);
            }
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
			require_once $view;
        }
		function setViewFile($viewFile){
			$this->viewFile = $viewFile;

		}
    }
?>
