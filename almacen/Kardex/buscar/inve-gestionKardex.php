<?php
    require_once '../../../comun.inc';
    require '../../../funciones.inc';
    require '../../../funcionesSP.inc.php';
    session_start();
    if($_POST){
        $obj = new Articulo();
        if($_POST['action']=="get"){
            $obj->getData();
        }
    }

    class Articulo{
        private $linkbd;
        private $strCodigoArticulo;
        private $strCodigoGrupo;
        private $strCodigoCentro;
        private $strVigencia;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
            $this->strVigencia = vigencia_usuarios($_SESSION['cedulausu']);
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request = $this->selectArticulos();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        
        public function selectArticulos(){
            $arrData = [];
            $articulos = mysqli_fetch_all(mysqli_query($this->linkbd,
                "SELECT CONCAT(grupoinven,codigo) as codigo,
                nombre FROM almarticulos"),MYSQLI_ASSOC);
            if(count($articulos)>0){
                $total = count($articulos);
                for ($i=0; $i < $total ; $i++) { 
                    $cantidad = 0;
                    $valorTotal = 0;
                    $idArt = $articulos[$i]['codigo'];
                    $movimientos = mysqli_fetch_all(mysqli_query(
                        $this->linkbd,
                        "SELECT DATE_FORMAT(i.fecha,'%d/%m/%Y') as fecha, 
                        DATE(i.fecha) as fechaorden , 
                        d.codart, 
                        d.codigo as documento, 
                        d.valortotal as total, 
                        d.valorunit as valor, 
                        d.cantidad_entrada as entrada, 
                        d.cantidad_salida as salida, 
                        d.unidad, 
                        CONCAT(d.tipomov,d.tiporeg) as movimiento, 
                        d.tipomov,
                        c.nombre as centro,
                        t.nombre as mov_nom
                        FROM almginventario_det d 
                        INNER JOIN almginventario i ON i.consec = d.codigo AND i.estado = 'S' AND CONCAT(d.tipomov,d.tiporeg) = CONCAT(i.tipomov,i.tiporeg)
                        INNER JOIN centrocosto c ON c.id_cc = d.cc 
                        INNER JOIN almtipomov t ON CONCAT(d.tipomov,d.tiporeg) = CONCAT(t.tipom,t.codigo)
                        WHERE d.tipomov != 3 AND d.tipomov != 4 AND d.codart = $idArt 
                        ORDER BY fechaorden ASC;"),MYSQLI_ASSOC
                    );
                    $totalMov = count($movimientos);
                    if($totalMov > 0){
                        for ($j=0; $j < $totalMov ; $j++) { 
                            $cantidad += $movimientos[$j]['entrada'];
                            if($movimientos[$j]['salida'] > 0)$cantidad-=$movimientos[$j]['salida'];
                            $valorTotal = $cantidad * $movimientos[$j]['valor'];
                            $movimientos[$j]['cantidad_saldo'] = $cantidad;
                            $movimientos[$j]['total_saldo'] = $valorTotal;
                        }
                        $data['movimientos'] = $movimientos;
                        $data['nombre'] = $articulos[$i]['codigo']." - ".$articulos[$i]['nombre'];
                        $data['valor_total'] = $valorTotal;
                        $data['cantidad_total'] = $cantidad;
                        array_push($arrData,$data);
                    }
                    
                   
                }
            }
            return $arrData;
        }
    }
?>