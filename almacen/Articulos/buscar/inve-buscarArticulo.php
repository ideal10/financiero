<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';

    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="search"){
            $obj->search($_POST['search']);
        }
    }

    class Articulo{
        private $linkbd;
        private $strCodigoArticulo;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function search(string $search){
            $sql = "SELECT codigo,nombre,codunspsc,grupoinven,estado
            FROM almarticulos 
            WHERE nombre like '$search%' OR codigo like '$search%' 
            ORDER BY length(codigo),codigo ASC";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            if(!empty($request)){
                $total = count($request);   
                for ($i=0; $i < $total ; $i++) { 
                    $this->strCodigoArticulo = $request[$i]['grupoinven'].$request[$i]['codigo'];
                    $sql = "SELECT unidad FROM almarticulos_det WHERE articulo = '$this->strCodigoArticulo'";
                    $request[$i]['unidad'] = mysqli_query($this->linkbd,$sql)->fetch_assoc()['unidad'];
                }
            }
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>