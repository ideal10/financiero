<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    function getPaginacionTerceros(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = new Mysql();
        $sql = "SELECT *,cedulanit as codigo,CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%' $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'";
        $totalRecords = $con->select($sqlTotal)['total'];
        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $request = $con->select_all($sql);

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
        $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
        return $arrResponse;
    }
?>
