<?php

class RecaudoIngresosInternosModel extends Mysql {
    private $intConsecutivo;
    private $intIdComp;
    private $strCuentaBanco;
    private $terceroBanco;
    private $strTercero;
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $strFechaFinal;
    private $isSsf;
    private $intComp;
    private $strFechaBusqueda;

    function __construct(){
        parent::__construct();
        $this->intComp = 14;
    }

    public function insertComprobanteCab(string $strFecha,string $strConcepto,float $floatTotal,int $intConsecutivo, $comp = 14, $estado = 1){
        $this->strFecha = $strFecha;
        $this->strConcepto = $strConcepto;
        $this->floatTotal = $floatTotal;
        $this->intConsecutivo = $intConsecutivo;
        $sql="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES (?,?,?,?,?,?,?,?,?)";
        $arrValues = [$this->intConsecutivo,$comp,$this->strFecha,$this->strConcepto,0,$this->floatTotal,$this->floatTotal,0,$estado];
        $request = $this->insert($sql,$arrValues);
        return $request;
    }
        
    public function insertReciboCab(int $intIdComp,string $strFecha,float $floatTotal, string $strTipo,array $arrData,array $arrBanco, int $id, int $isSsf){
        insertAuditoria("teso_auditoria","teso_funciones_id",9,"Crear",$id, "Recaudo Transferencia");
        $medio_pago = 1;
        if($isSsf == 1){
            $this->strCuentaBanco = "";
            $this->terceroBanco = "";
            $medio_pago = $arrBanco['medio_pago'];
            
        }else{
            $this->strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta_banco'] : "";
            $this->terceroBanco = $strTipo == "banco" ? $arrBanco['tercero'] : "";
        }
        $arrFecha = explode("-",$strFecha);
        $this->strFecha = $strFecha;
        $this->floatTotal = $floatTotal;
        $this->intIdComp = $arrData['id_recaudo'];
        $this->intConsecutivo = $id;
        $this->strTipo = $strTipo;
        $this->strConcepto = $arrData['concepto'];
        $this->strTerceroContribuyente = $arrData['tercero'];
        $sql= "INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, valortotal, estado, presupuesto, mediopago) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
        $arrValues = [$this->intConsecutivo, $this->intIdComp, $this->strFecha, $arrFecha[0], $this->terceroBanco, $this->strCuentaBanco, $this->strConcepto, $this->strTerceroContribuyente, $this->floatTotal, "S", 1, $medio_pago];

        $request = $this->insert($sql,$arrValues);
        return $request;
    }
    public function insertReciboDet(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo, int $isSsf){
        
        $arrFecha = explode("-",$strFecha);
        $this->isSsf = $isSsf == 1 ? 'SSF' : 'CSF';
        $this->strCuentaBanco = $arrBanco['cuenta'];
        $this->strTercero = $strTercero;
        $this->strFecha = $strFecha;
        $this->intConsecutivo = $intConsecutivo;
        $return ="";
        foreach ($arrData as $data) {
            
            $flagPtto = true;
            $flagComp = true;
            $arrIngreso = getIngresosDet($data['codigo_ingreso']);
            foreach ($arrIngreso as $ingreso) {
                
                $centroCosto = getCentroCosto($data['codigo_seccion']);
                $arrConcepto = getConceptoDet($ingreso['concepto'],4,"C",$centroCosto['id_cc']);
                $intPorcentaje = $ingreso['porcentaje'];
                $valorPtto = $data['valor']*($intPorcentaje/100);
                if($ingreso['cuentapres'] !="" && $valorPtto > 0){
                    $sqlPtto = "INSERT INTO pptoingtranppto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                    VALUES(?,?,?,?,?,?,?,?,?)";
                    $arrValuesPtto = [
                        $ingreso['cuentapres'],
                        $this->intConsecutivo,
                        $valorPtto,
                        $arrFecha[0],
                        $data['codigo_fuente'],
                        $ingreso['cuenta_clasificadora'],
                        $data['codigo_seccion'],
                        $this->isSsf,
                        1
                    ];
                    $resp = $this->insert($sqlPtto,$arrValuesPtto);
                    if($resp> 0){
                        $flagPtto = true;
                    }else{
                        $flagPtto = false;
                        break;
                    }
                }
                foreach($arrConcepto as $concepto){
                    if($concepto['debito'] == "S" && $concepto['tipocuenta'] == "N"){
                        $debito = 0;
                        $credito=$data['valor']*($intPorcentaje/100);
                        $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                        $arrValuesDet = [
                            $this->intComp.' '.$this->intConsecutivo,
                            $concepto['cuenta'],
                            $this->strTercero,
                            $centroCosto['id_cc'],
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            $debito,
                            $credito,
                            1,
                            $arrFecha[0],
                            $this->intComp,
                            $this->intConsecutivo
                        ];
                        $respComp = $this->insert($sql,$arrValuesDet);
                        if($respComp > 0 ){
                            $flagComp = true;
                        }else{
                            $flagComp = false;
                            break;
                        }
                        $debito = $credito;
                        $credito = 0;
                        $sql="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo)
                        VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                        $arrValuesDet = [
                            $this->intComp.' '.$this->intConsecutivo,
                            $this->strCuentaBanco,
                            $this->strTercero,
                            $centroCosto['id_cc'],
                            'Ingreso '.strtoupper($data['nombre_ingreso']),
                            $debito,
                            $credito,
                            1,
                            $arrFecha[0],
                            $this->intComp,
                            $this->intConsecutivo
                        ];
                        $respComp = $this->insert($sql,$arrValuesDet);
                        if($respComp > 0 ){
                            $flagComp = true;
                        }else{
                            $flagComp = false;
                            break;
                        }
                    }
                }
            }
            if(!$flagComp){
                $return = "comp";
                break;
            }
            if(!$flagPtto){
                $return = "ptto";
                break;
            }
            $sql="INSERT into tesorecaudotransferencia_det (id_recaudo,ingreso,valor,estado) VALUES(?,?,?,?)";
            $arrValues = [$this->intConsecutivo,$data['codigo_ingreso'],$data['valor'],"S"];
            $respDet = $this->insert($sql,$arrValues);
            if($respDet == 0){
                $return = "det";
                break;
            }else{
                $return = $respDet;
            }
        }
        return $return;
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

        $sql = "SELECT *,DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,id_recaudo as codigo
        FROM tesosinrecaudos
        WHERE estado = 'S' AND (
            id_recaudo LIKE '$strBuscar%' OR 
            tercero LIKE '$strBuscar%' OR
            concepto LIKE '$strBuscar%'
        )
        ORDER BY id_recaudo DESC $limit";
        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesosinrecaudos
        WHERE estado = 'S' AND (
            id_recaudo LIKE '$strBuscar%' OR 
            tercero LIKE '$strBuscar%' OR
            concepto LIKE '$strBuscar%'
        )
        ORDER BY id_recaudo DESC";
        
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
                    det.seccion as codigo_cc,
                    COALESCE(cc.nombre,'') as nombre_centro,
                    det.cc,
                    det.fuente as codigo_fuente,
                    COALESCE(f.nombre,'') as nombre_fuente,
                    COALESCE(i.nombre,'') as nombre_ingreso,
                    det.cuentapres,
                    det.cuenta_clasificadora
                    FROM tesosinrecaudos_det det
                    LEFT JOIN pptoseccion_presupuestal cc ON det.seccion = cc.id_seccion_presupuestal
                    LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    LEFT JOIN tesoingresos i ON det.ingreso = i.codigo
                    WHERE det.id_recaudo = $id";

                $requestDet = $this->select_all($sqlDet);
                foreach($requestDet as &$det){
                    $sql = "SELECT concepto 
                        FROM tesoingresos_det 
                        WHERE codigo = '$det[codigo_ingreso]'
                        AND cuenta_clasificadora = '$det[cuenta_clasificadora]'
                        AND cuentapres = '$det[cuentapres]'
                        AND fuente = '$det[codigo_fuente]'
                        AND seccion = '$det[codigo_cc]'
                    ";
                    $concepto = $this->select($sql)["concepto"];
                    $det["concepto"] = $concepto;
                }

                $request[$i]['detalle'] = $requestDet;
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
        $this->strFechaBusqueda = " AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
        if($data['buscar'] != ''){
            $strBuscar = $data['buscar'];
            $this->strFechaBusqueda = "";
        }
        if($data['codigo'] != ''){
            $strCodigo = "AND tr.id_recaudo = $data[codigo]";
            $this->strFechaBusqueda = "";
        }
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.idcomp = $data[liquidacion]";
            $this->strFechaBusqueda = "";
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tsr.tercero = $data[documento]";
            $this->strFechaBusqueda = "";
        }

        $sql = "SELECT tr.id_recaudo,
        tr.idcomp,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tsr.concepto,
        tr.valortotal,
        tsr.tercero,
        tr.estado
        FROM tesorecaudotransferencia tr
        LEFT JOIN tesorecaudotransferencialiquidar tsr ON tsr.id_recaudo = tr.idcomp
        WHERE (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesorecaudotransferencia tr
        LEFT JOIN tesorecaudotransferencialiquidar tsr ON tsr.id_recaudo = tr.idcomp
        WHERE (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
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

    public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
        $condicion = "";
        $this->intConsecutivo = $intRecaudo;
        if($this->intConsecutivo !=""){
            $condicion =" AND idcomp = $this->intConsecutivo";
        }
        $sql = "SELECT * FROM tesorecaudotransferencia
        WHERE tipo_mov = '$strMov' AND estado = '$strEstado' $condicion";
        $request = $this->select($sql);
        return $request;
    }
}