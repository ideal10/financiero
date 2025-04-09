<?php
    class Controllers{
        public $view;
        public $model;
        public function __construct(){
            $this->view = new Views();
            $this->loadModel();
        }
        public function loadModel(){
            $strModelName = get_class($this)."Model";
            $strRouteModel = "./Modelos/".$strModelName.".php";

            if(file_exists($strRouteModel)){
                require_once $strRouteModel;
                $this->model = new $strModelName();
            }
        }
    }
?>
