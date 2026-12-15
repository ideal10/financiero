<?php
    class ReportesNominaModel extends Mysql {
        private $intConsecutivo;
        public function __construct(){
            parent::__construct();
        }

        public function selectLiquidaciones($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            if($strCodigo != ""){
                $strCodigo = "AND cab.id_nom = '$strCodigo'";
            }
            $sql = "SELECT cab.id_nom as id,
            cab.vigencia,
            cab.estado,
            me.nombre as mes,
            cab.descripcion,
            cab.tipo,
            COALESCE(sol.id,'') as solicitud,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM humnomina cab
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON sol.id_nom = cab.id_nom AND sol.estado != 'N'
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.estado != 'N' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo
            ORDER BY cab.id_nom DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM humnomina cab
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.estado != 'N' AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo
            ORDER BY cab.id_nom DESC $limit";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }
    }
?>
