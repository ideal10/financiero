<?php
    class AyudaModel extends Mysql{

        function __construct(){
            parent::__construct("privado","root");
        }

        public function insertDatos($data){
            $modulo = intval($data['modulo']);
            $titulo = ucfirst(strtolower(strClean(replaceChar($data['titulo']))));
            $ruta = str_replace(" ","-",$titulo);
            $ruta = str_replace(["?","¿","!","¡"],"",$titulo);
            $descripcion = strClean($data['descripcion']);

            $sql = "SELECT * FROM ayuda WHERE titulo =? AND modulo_id=?";
            $request = $this->select($sql,[$titulo,$modulo]);
            if(empty($request)){
                $sql = "INSERT INTO ayuda(titulo,modulo_id,descripcion,ruta) VALUES(?,?,?,?)";
                $request = $this->insert($sql,[$titulo,$modulo,$descripcion,$ruta]);
            }else{
                $request = "existe";
            }

            return $request;
        }

        public function selectDatos(){
            $modulos = $_SESSION['navegacion'];
            foreach ($modulos as &$modulo) {
                $sql = "SELECT * FROM ayuda WHERE modulo_id = {$modulo['id']}";
                $modulo['detalle'] = $this->select_all($sql);
            }
            return $modulos;
        }
    }
?>
