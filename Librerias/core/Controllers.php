<?php
    class Controllers{
        protected $model;
		protected $view;
		private $modelFile;

        public function __construct(){
            $this->view = new Views();
        }

        public function load($controllerFile){
			$arrView = explode("/",$controllerFile);
			$arrView[0] = "Vistas";
			if(count($arrView) >2){
				unset($arrView[count($arrView)-1]);
			}else{
				$arrView[count($arrView)-1] = explode(".",$arrView[count($arrView)-1])[0];
			}
			$this->modelFile = str_replace("Controladores","Modelos",$controllerFile);
            $this->modelFile = str_replace(".php","Model.php",$this->modelFile);
            $strViewFile = implode("/",$arrView);
			$this->view->setViewFile($strViewFile);
			$model = get_class($this)."Model";
			if(file_exists($this->modelFile)){
				require_once($this->modelFile);
				$this->model = new $model();
			}
		}

		public function response(array $response){
			echo json_encode($response,JSON_UNESCAPED_UNICODE);
			die();
		}
    }
?>
