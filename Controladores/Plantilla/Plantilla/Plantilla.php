<?php
    class Plantilla extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function plantilla(){
            $this->view->getView($this,"plantilla");
        }
    }
?>
