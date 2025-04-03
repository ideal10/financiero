<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class LiquidacionTramiteModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;
        private $intTipo;
        private $strConcepto;
        private $strDocumento;
        private $strRuta;
        private $strBuscar;
        private $intPaginas;
        private $intPaginaNow;
        private $intInicio;
        function __construct(){
            parent::__construct();
        }

        public function selectSearch(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strTercero){
            $this->intPaginas = $intPaginas;
            $this->intPaginaNow = $intPaginaNow;
            $this->strBuscar = $strBuscar;
            $limit ="";

            $this->intInicio = ($this->intPaginaNow-1)*$this->intPaginas;
            if($this->intPaginas != 0){
                $limit = " LIMIT $this->intInicio,$this->intPaginas";
            }
            $sql = "SELECT
            te.cedula,
            te.id,
            te.concepto,
            te.ruta,
            te.estado,
            DATE_FORMAT(te.fecha,'%d/%m/%Y') as fecha,
            CASE
                WHEN tr.razonsocial IS NULL OR tr.razonsocial = ''
                    THEN CONCAT(tr.nombre1,' ',tr.nombre2,' ',tr.apellido1,' ',tr.apellido2)
                    ELSE tr.razonsocial
                END AS nombre
            FROM teso_notificacion_embargo te
            INNER JOIN terceros tr ON tr.cedulanit = te.cedula
            WHERE CONCAT(tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,te.cedula) LIKE '%$strTercero%'
            AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND te.id LIKE '$strCodigo%'
            AND te.concepto LIKE '$strBuscar%'
            ORDER BY id DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM teso_notificacion_embargo te
            INNER JOIN terceros tr ON tr.cedulanit = te.cedula
            WHERE CONCAT(tr.nombre1,tr.nombre2,tr.apellido1,tr.apellido2,te.cedula) LIKE '%$strTercero%'
            AND te.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND te.id LIKE '$strCodigo%'
            AND te.concepto LIKE '$strBuscar%'";

            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $this->select_all($sql);
            $total =count($request);

            for ($i=0; $i < $total; $i++) { $request[$i]['is_status'] = $request[$i]['estado'] =="S"? 1 : 0;}
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {$startPage = max(1, $totalPages - CANT_BTNS + 1);}
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
        }
        public function selectIngresosTramites(){
            $sql = "SELECT * FROM trans_tramites_runt WHERE estado='S'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function updateStatus(int $intConsecutivo,string $estado){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "UPDATE teso_notificacion_embargo SET estado = ? WHERE id = $this->intConsecutivo";
            $request = $this->update($sql,[$estado]);
            return $request;
        }
    }
?>
