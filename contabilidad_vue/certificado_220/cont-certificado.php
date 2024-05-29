<?php
    require_once '../../comun.inc';
    require '../../funciones.inc';
    require '../../funcionesSP.inc.php';
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    session_start();
    //dep($_POST);exit;
    if($_POST){
        $obj = new Plantilla();
        if($_POST['action']=="get"){
            $obj->getData();
        }
    }

    class Plantilla{
        private $linkbd;
        private $arrData;
        public function __construct() {
            $this->linkbd = conectar_v7();
            $this->linkbd->set_charset("utf8");
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['exogenas'] = $this->selectExogenas();
                $request['retenedor'] = $this->selectRetenedor();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function selectRetenedor(){
            $sql="SELECT * FROM configbasica WHERE estado='S'";
            $request = mysqli_query($this->linkbd,$sql)->fetch_assoc();
            return $request;
        }
        public function selectExogenas(){
            $arrNeedles = ["aporte","aportes","valor","tipo","identificacion","apoyo","apoyos"];
            $columnas = mysqli_fetch_all(mysqli_query($this->linkbd,"SELECT codigo, nombre FROM contcodigosinternos WHERE estado='S'"),MYSQLI_ASSOC);
            $totalColumnas = count($columnas);
            $sql = "SELECT id_exo as id, vigencia,descripcion FROM exogena_cab_2276 WHERE estado='S'";
            $request = mysqli_fetch_all(mysqli_query($this->linkbd,$sql),MYSQLI_ASSOC);
            $total = count($request);
            for ($i=0; $i < $total ; $i++) {

                $sql_det = "SELECT
                det.tercero as documento,
                t.nombre1 as primer_nombre,
                t.nombre2 as segundo_nombre,
                t.apellido1 as primer_apellido,
                t.apellido2 as segundo_apellido,
                t.tipodoc as tipo_documento,
                t.depto as cod_dpto,
                t.mnpio as cod_mnpo,
                CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2) as nombre
                FROM exogena_det_2276 det
                INNER JOIN terceros t
                ON t.cedulanit = det.tercero
                WHERE det.id_exo = '{$request[$i]['id']}'
                GROUP BY det.tercero";
                $terceros =mysqli_fetch_all(mysqli_query($this->linkbd,$sql_det),MYSQLI_ASSOC);
                $totalTerceros = count($terceros);
                for ($j=0; $j < $totalTerceros ; $j++) {
                    $sql_det = "SELECT
                    det.concepto,
                    SUM(det.valor) as valor
                    FROM exogena_det_2276 det
                    INNER JOIN contcodigosinternos con
                    ON con.codigo = det.concepto
                    WHERE det.tercero = '{$terceros[$j]['documento']}' AND con.estado = 'S'
                    AND det.id_exo = '{$request[$i]['id']}'
                    GROUP BY det.concepto";
                    $detalle = mysqli_fetch_all(mysqli_query($this->linkbd,$sql_det),MYSQLI_ASSOC);
                    $totalDet = count($detalle);
                    $renglones = 36;
                    for ($l=0; $l < $totalColumnas ; $l++) {
                        $nombre = $columnas[$l]['nombre'];
                        $hayStack = strtolower(replaceChar($nombre));
                        $columnas[$l]['valor'] = 0;
                        $columnas[$l]['nombre'] = ucfirst(strtolower(replaceChar($nombre)));
                        $columnas[$l]['tipo'] = 1;
                        $columnas[$l]['renglon'] = $renglones++;
                        for ($k=0; $k < count($arrNeedles); $k++) {
                            $flag = strstr($hayStack,$arrNeedles[$k]) != "" ? true : false;
                            if($flag){
                                $columnas[$l]['tipo'] = 2;
                                break;
                            }
                        }
                        for ($k=0; $k < $totalDet; $k++) {
                            if($columnas[$l]['codigo'] == $detalle[$k]['concepto']){
                                $columnas[$l]['valor'] =$detalle[$k]['valor'];
                                break;
                            }
                        }
                    }
                    $totalIngresos = 0;
                    $arrIngresos = array_values(array_filter($columnas,function($e){return $e['tipo']==1;}));
                    $arrAportes = array_values(array_filter($columnas,function($e){return $e['tipo']==2;}));
                    usort($arrAportes,function($a,$b){
                        return strcmp($a['nombre'],$b['nombre']);
                    });
                    $renglonIngreso =  $arrIngresos[count($arrIngresos)-1]['renglon']+1;
                    foreach ($arrIngresos as $col) {
                        $totalIngresos+= $col['valor'];
                    }
                    $renglonAporte = $renglonIngreso+1;
                    for ($l=0; $l < count($arrAportes) ; $l++) {
                        $arrAportes[$l]['renglon'] = $renglonAporte;
                        $renglonAporte++;
                    }
                    $terceros[$j]['columnas_ingresos'] = $arrIngresos;
                    $terceros[$j]['columnas_aportes'] = $arrAportes;
                    $terceros[$j]['total_ingresos'] = $totalIngresos;
                    $terceros[$j]['renglon_ingreso'] = $renglonIngreso;
                    $terceros[$j]['renglon_aporte'] = $renglonAporte-1;
                }
                $request[$i]['terceros'] = $terceros;
            }
            return $request;
        }
    }
?>
