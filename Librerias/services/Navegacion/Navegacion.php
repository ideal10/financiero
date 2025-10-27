<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    require_once BASE_URL."/Librerias/core/Mysql.php";
    require_once BASE_URL.'/Librerias/services/Navegacion/Clases/Autoload.php';
    require_once BASE_URL.'/Librerias/services/Navegacion/Utiles/Variables.php';

    class Navegacion{
        private $modulo;
        private $arrModulos;
        private $arrModulo;

        public function __construct($con){
            $this->con = $con;
            $this->modulo = new Modulos($this->con);
        }

        public function setModulos(array $arrModulos){
            $this->arrModulos = $arrModulos;
        }

        public function setMenu(){

        }

        public function getModulos(array $arrModulos){
            return $this->arrModulos;
        }

        public function show(){
            $this->modulo->sortModulos($this->arrModulos);
        }

        public function create($menu=false,$seccion=false,$opcion=false){
            
        }

        public function update($menu=false,$seccion=false,$opcion=false){
            $this->modulo->updateModulos($this->arrModulos,$menu,$seccion,$opcion);
        }
    }

    $nav = new Navegacion(new Mysql());
    $nav->setModulos(MODULOS);
    $nav->update(true);
    $nav->show();
?>