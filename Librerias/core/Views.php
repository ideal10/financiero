<?php
    class Views{
        public function getView($controller,$view,$data=""){
            $controller = get_class($controller);
            $view = "./Vistas/".$controller."/".$view.".php";
            require_once $view;
        }
    }
?>
