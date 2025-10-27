<?php 
    class Menu{
        private $intModulo;
        private $con;

        public function __construct($con){
            $this->con = $con;
        }

        public function sortModulos(array $data){
            $this->arrModulos = $data;
            foreach ($this->arrModulos as $modulo) {
                $sql = "UPDATE modulos SET orden = ? WHERE id_modulo = {$modulo['id']}";
                $this->con->update($sql,[$modulo['orden']]);
            }
        }

        public function updateModulos(array $data){
            $this->arrModulos = $data;
            foreach ($this->arrModulos as $modulo) {
                $sql = "UPDATE modulos SET orden = ?, nombre=?, estado=?, img=?, descripcion=? WHERE id_modulo = {$modulo['id']}";
                $this->con->update($sql,[
                    $modulo['orden'],
                    $modulo['nombre'],
                    $modulo['estado'],
                    $modulo['img'],
                    $modulo['descripcion']
                ]);
            }
        }
    }
?>