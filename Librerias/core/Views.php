<?php
    class Views{
        private $viewFile;
        public function getView($controller,$view,$data="",$manual=false){
            $controller = $controller::class;//Obtiene la clase del controlador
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
		public function setViewFile($viewFile){
			$this->viewFile = $viewFile;

		}
    }
?>
