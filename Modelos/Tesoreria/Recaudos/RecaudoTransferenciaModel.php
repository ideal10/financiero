<?php

class RecaudoTransferenciaModel extends Mysql {
    private $intComp;
    private $strFecha;
    private $strVigencia;
    private $strTercero;

    function __construct(){
        parent::__construct();
        $this->intComp = 14;
    }

    public function selectLiquidaciones($data){
        $strBuscar = $data['buscar'];
        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        
        $sql = "SELECT TB1.*,
        DATE_FORMAT(TB1.fecha,'%d/%m/%Y') as fecha,
        TB1.id_recaudo as codigo
        FROM tesorecaudotransferencialiquidar AS TB1
        LEFT JOIN tesorecaudotransferencia AS TB2 ON TB1.id_recaudo = TB2.idcomp AND TB2.estado = 'S'
        WHERE TB1.estado = 'S' 
        AND TB2.idcomp IS NULL 
        AND (TB1.id_recaudo LIKE '$strBuscar%' 
        OR TB1.concepto LIKE '$strBuscar%' 
        OR TB1.tercero LIKE '$strBuscar%')
        ORDER BY TB1.id_recaudo DESC $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM tesorecaudotransferencialiquidar AS TB1
        LEFT JOIN tesorecaudotransferencia AS TB2 ON TB1.id_recaudo = TB2.idcomp AND TB2.estado = 'S'
        WHERE TB1.estado = 'S' 
        AND TB2.idcomp IS NULL 
        AND (TB1.id_recaudo LIKE '$strBuscar%' 
        OR TB1.concepto LIKE '$strBuscar%' 
        OR TB1.tercero LIKE '$strBuscar')";

        $request = $this->select_all($sql);
        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $id = $request[$i]['codigo'];
                $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.cc as codigo_seccion,
                    COALESCE(seccion.nombre,'') as nombre_seccion,
                    det.fuente as codigo_fuente,
                    COALESCE(f.nombre,'') as nombre_fuente,
                    COALESCE(i.nombre,'') as nombre_ingreso
                    FROM tesorecaudotransferencialiquidar_det det
                    LEFT JOIN pptoseccion_presupuestal seccion ON det.cc = seccion.id_seccion_presupuestal
                    LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    INNER JOIN tesoingresos i ON det.ingreso = i.codigo
                    WHERE id_recaudo = $id";
                $request[$i]['det'] = $this->select_all($sqlDet);
            }
        }

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = array(
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        );

        return $arrResponse;
    }

    public function selectDatos($data){
        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $strBuscar = $data['buscar'];
        $strCodigo = $data['codigo'] != "" ? " AND tr.id_recaudo = $data[codigo]" : "";
        $strLiquidacion = $data['liquidacion'] != "" ? " AND tr.idcomp = $data[liquidacion]" : "";
        $strDocumento = $data['documento'] != "" ? " AND tsr.tercero = $data[documento]" : "";

        $sql = "SELECT tr.id_recaudo,
        tr.idcomp,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tsr.concepto,
        tr.valortotal,
        tsr.tercero,
        tr.estado
        FROM tesorecaudotransferencia tr
        INNER JOIN tesorecaudotransferencialiquidar tsr ON tsr.id_recaudo = tr.idcomp
        WHERE tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        AND (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesorecaudotransferencia tr
        INNER JOIN tesorecaudotransferencialiquidar tsr ON tsr.id_recaudo = tr.idcomp
        WHERE tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        AND (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
            }
        }

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = array(
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        );

        return $arrResponse;
    }

    public function selectDato(int $id){
        $sql = "SELECT tr.id_recaudo,
        tr.idcomp,
        tr.fecha,
        tr.concepto,
        tr.valortotal,
        tsr.tercero,
        tr.estado,
        tr.tipo_mov,
        tr.banco,
        tr.ncuentaban,
        tr.mediopago
        FROM tesorecaudotransferencia tr
        INNER JOIN tesorecaudotransferencialiquidar tsr ON tsr.id_recaudo = tr.idcomp
        WHERE tr.id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        if(!empty($request)){

            $id = $request['idcomp'];
            $idRecibo = $request['id_recaudo'];
            $request['nombre'] = getNombreTercero($request['tercero']);
            $request['total_format'] = formatNum($request['valor']);
            
            $sqlDet = "SELECT
            det.ingreso as codigo_ingreso,
            det.valor,
            det.estado,
            det.cc as codigo_seccion,
            COALESCE(seccion.nombre,'') as nombre_seccion,
            det.fuente as codigo_fuente,
            COALESCE(f.nombre,'') as nombre_fuente,
            COALESCE(i.nombre,'') as nombre_ingreso
            FROM tesorecaudotransferencialiquidar_det det
            LEFT JOIN pptoseccion_presupuestal seccion ON det.cc = seccion.id_seccion_presupuestal
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            INNER JOIN tesoingresos i ON det.ingreso = i.codigo
            WHERE id_recaudo = $id";

            $sqlPres = "SELECT ptto.cuenta,ccpet.nombre,ptto.valor, ptto.fuente
            FROM pptoingtranppto ptto
            INNER JOIN cuentasingresosccpet ccpet ON ccpet.codigo = ptto.cuenta
            WHERE ptto.idrecibo = $idRecibo";

            $request['det'] = $this->select_all($sqlDet);
            $request['pres'] = $this->select_all($sqlPres);
            
        }
        return $request;
    }

    public function deleteDatos(int $id){
        $sql = "SELECT * FROM tesorecaudotransferencia WHERE id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        $return ="";
        if(!empty($request)){
            $sql = "UPDATE tesorecaudotransferencia SET estado = ? WHERE id_recaudo = ?";
            $return = $this->update($sql,["N",$id]);

            $sql = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp =?";
            $return = $this->update($sql,[0,$id,$this->intComp]);
        }

        return $return;
    }
}