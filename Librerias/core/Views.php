<?php
    class Views{
        public function getView($controller,$view,$data=""){
            $controller = get_class($controller);
            $arrView = explode(".",$view);
            if(count($arrView) >1){
                getError(1);
            }else{
                $view = "./Vistas/".$controller."/".$view.".php";
                require_once $view;
            }
        }
    }
?>
