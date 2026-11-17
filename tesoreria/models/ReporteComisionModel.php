<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ReporteComisionModel extends Mysql{
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        private $intObligacion;
        public function __construct(){
            parent::__construct();
        }
        public function selectObligaciones(string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strDocumento){
            if($strCodigo!=""){
                $strCodigo = "AND ord.id_orden = $strCodigo";
            }
            if($strDocumento!=""){
                $strDocumento = "AND ord.tercero = $strDocumento";
            }

            $sql = "SELECT ord.id_orden as obligacion,
            date_format(ord.fecha,'%d/%m/%Y') as fecha,ord.tercero,
            ord.conceptorden as concepto,
            ord.valorpagar as valor_obligacion
            FROM tesoordenpago ord
            INNER JOIN tesoordenpago_comision co ON co.orden_id = ord.id_orden
            WHERE co.comision = 'S' AND ord.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            AND ord.tipo_mov = '201' AND ord.estado != 'R' $strCodigo $strDocumento";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectLegalizacion(string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strDocumento){
            if($strCodigo!=""){
                $strCodigo = "AND orden.id_orden = $strCodigo";
            }
            if($strDocumento!=""){
                $strDocumento = "AND orden.tercero = $strDocumento";
            }
            $sql = "SELECT
            l.id,
            l.consecutivo,
            date_format(l.fecha,'%d/%m/%Y') as fecha,
            l.cod_obligacion as obligacion,
            l.valor_obligacion,
            l.valor_legalizacion,
            l.detalle,
            l.estado,
            orden.tercero,
            orden.conceptorden as concepto
            FROM teso_legalizacion AS l
            INNER JOIN tesoordenpago AS orden ON l.cod_obligacion = orden.id_orden
            INNER JOIN tesoordenpago_comision co ON co.orden_id = orden.id_orden
            WHERE l.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND l.estado = 'S' AND co.comision = 'S' $strCodigo $strDocumento
            ORDER BY l.consecutivo DESC";
            $request = $this->select_all($sql);
            return $request;
        }
        public function selectDevolucion(string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strDocumento){
            if($strCodigo!=""){
                $strCodigo = "AND orden.id_orden = $strCodigo";
            }
            if($strDocumento!=""){
                $strDocumento = "AND orden.tercero = $strDocumento";
            }
            $sql = "SELECT
            devolucion.id as consecutivo,
            devolucion.fecha,
            date_format(devolucion.fecha,'%d/%m/%Y') as fecha,
            devolucion.cod_obligacion as obligacion,
            orden.tercero,
            orden.conceptorden as concepto,
            devolucion.valor_obligacion,
            devolucion.valor_devolucion,
            devolucion.detalle
            FROM teso_devolucion_comision AS devolucion
            INNER JOIN tesoordenpago AS orden ON devolucion.cod_obligacion = orden.id_orden
            INNER JOIN tesoordenpago_comision co ON co.orden_id = orden.id_orden
            WHERE devolucion.id != 0 AND devolucion.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND devolucion.estado = 'S'
            AND co.comision = 'S' $strCodigo $strDocumento
            ORDER BY devolucion.id DESC";
            $request = $this->select_all($sql);
            return $request;
        }
    }
?>
