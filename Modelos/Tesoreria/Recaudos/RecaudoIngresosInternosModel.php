<?php
class RecaudoIngresosInternosModel extends Mysql {
    private $intConsecutivo;
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $intComp;

    function __construct(){
        parent::__construct();
        $this->intComp = 25;
    }
    
    public function insertComprobanteCab(string $strFecha,string $strConcepto,float $floatTotal,int $intConsecutivo,$comp =25,$estado = 1){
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

    public function insertReciboCab(int $intIdComp,string $strFecha,float $floatTotal, string $strTipo,int $intConsecutivo,array $arrBanco, int $strMedioPago, int $isSsf){
        $strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta'] : "";
        $strCuentaCaja = $strTipo == "caja" ? HelperTesoreria::getCuentaCaja()["cuenta"] : "";

        $arrFecha = explode("-",$strFecha);
        $sql="INSERT INTO tesosinreciboscaja (
            id_comp,
            fecha,
            vigencia,
            id_recaudo,
            recaudado,
            cuentacaja,
            cuentabanco,
            valor,
            estado,
            tipo,
            mediopago
        )
        VALUES(?,?,?,?,?,?,?,?,?,?,?)";

        $arrValues = [
            $intIdComp,
            $strFecha,
            $arrFecha[0],
            $intConsecutivo,
            $strTipo,
            $strCuentaCaja,
            $strCuentaBanco,
            $floatTotal,
            "S",
            "3",
            $strMedioPago
        ];

        $request = $this->insert($sql,$arrValues);
        return $request;
    }

    public function insertReciboDet(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo, int $isSsf){
        $arrFecha = explode("-",$strFecha);
        $isSsf = $isSsf == 1 ? 'SSF' : 'CSF';
        $cuenta = $strTipo == "banco" ? $arrBanco['cuenta'] : HelperTesoreria::getCuentaCaja()["cuenta"];
        $return ="";

        $this->delete("DELETE FROM comprobante_det WHERE numerotipo = ? AND tipo_comp =?",[
            $intConsecutivo,
            $this->intComp
        ]);

        $this->delete("DELETE FROM pptosinrecibocajappto WHERE idrecibo = ?",[$intConsecutivo]);
        $this->delete("DELETE FROM tesosinreciboscaja_det WHERE id_recibos = ?",[$intConsecutivo]);

        foreach ($arrData as $data) {
            $flagPtto = true;
            $flagComp = true;
            $centroCosto = $data['cc'];
            $idConcepto = explode("-",$data['concepto'])[0];
            if($idConcepto == ""){
                $idConcepto = $data["concepto"];
            }

            $arrConcepto = getConceptoDet($idConcepto,4,"C",$centroCosto);
            $valorPtto = $data['valor'];

            if($data['cuentapres'] !="" && $valorPtto > 0){
                $sqlPtto = "INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                VALUES(?,?,?,?,?,?,?,?,?)";
                $arrValuesPtto = [
                    $data['cuentapres'],
                    $intConsecutivo,
                    $valorPtto,
                    $arrFecha[0],
                    $data['codigo_fuente'],
                    $data['cuenta_clasificadora'],
                    $data['codigo_cc'],
                    $isSsf,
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
                    $credito=$data['valor'];
                    $sql="INSERT INTO comprobante_det (
                        id_comp,
                        cuenta,
                        tercero,
                        centrocosto,
                        detalle,
                        valdebito,
                        valcredito,
                        estado,
                        vigencia,
                        tipo_comp,
                        numerotipo
                    )
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                    $arrValuesDet = [
                        $this->intComp.' '.$intConsecutivo,
                        $concepto['cuenta'],
                        $strTercero,
                        $centroCosto,
                        'Ingreso '.strtoupper($data['nombre_ingreso']),
                        $debito,
                        $credito,
                        1,
                        $arrFecha[0],
                        $this->intComp,
                        $intConsecutivo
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
                    $sql="INSERT INTO comprobante_det (
                        id_comp,
                        cuenta,
                        tercero,
                        centrocosto,
                        detalle,
                        valdebito,
                        valcredito,
                        estado,
                        vigencia,
                        tipo_comp,
                        numerotipo
                    )
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)";
                    $arrValuesDet = [
                        $this->intComp.' '.$intConsecutivo,
                        $cuenta,
                        $strTercero,
                        $centroCosto,
                        'Ingreso '.strtoupper($data['nombre_ingreso']),
                        $debito,
                        $credito,
                        1,
                        $arrFecha[0],
                        25,
                        $intConsecutivo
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

            if(!$flagComp){
                $return = "comp";
                break;
            }
            if(!$flagPtto){
                $return = "ptto";
                break;
            }

            $sql="INSERT into tesosinreciboscaja_det (id_recibos,ingreso,valor,estado) VALUES(?,?,?,?)";
            $arrValues = [$intConsecutivo,$data['codigo_ingreso'],$data['valor'],"S"];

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

    public function updateRecaudo(int $intConsecutivo){
        $sql="UPDATE tesosinrecaudos SET estado=? WHERE id_recaudo=?";
        $request = $this->update($sql,["P",$intConsecutivo]);
        return $request;
    }

    public function updateDatos($data){
        $arrFecha = explode("-",$data["fecha"]);
        $strCuentaBanco = $data["forma"] == "banco" ? $data["banco"]['cuenta'] : "";
        $strCuentaCaja = $data["forma"] == "caja" ? HelperTesoreria::getCuentaCaja()["cuenta"] : "";

        $sql = "UPDATE tesosinreciboscaja SET 
        fecha=?,
        vigencia=?,
        recaudado=?,
        cuentacaja=?,
        cuentabanco=?,
        valor=?,
        mediopago =? WHERE id_recibos = ?";

        $this->update($sql,[
            $data["fecha"],
            $arrFecha[0],
            $data["forma"],
            $strCuentaCaja,
            $strCuentaBanco,
            $data["liquidacion"]["valortotal"],
            $data["liquidacion"]["medio_pago"],
            $data["consecutivo"]
        ]);

        $this->insertReciboDet(
            $data["consecutivo"],
            $data["liquidacion"]["tercero"],
            $data["fecha"],
            $data["liquidacion"]["detalle"],
            $data["banco"],
            $data["forma"],
            $data["liquidacion"]['medio_pago'] == 1 ? true : false
        );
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
        $strCodigo = "";
        $strLiquidacion = "";
        $strDocumento = "";

        if($data['buscar'] != ''){
            $strBuscar = $data['buscar'];
        }
        if($data['codigo'] != ''){
            $strCodigo = "AND tr.id_recibos = $data[codigo]";
        }
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.id_recaudo = $data[liquidacion]";
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tsr.tercero = $data[documento]";
        }

        $sql = "SELECT tr.id_recibos,
        tr.id_recaudo,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tsr.concepto,
        tr.valor,
        tsr.tercero,
        tr.estado
        FROM tesosinreciboscaja tr
        INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
        WHERE (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM tesosinreciboscaja tr
        INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
        WHERE (tsr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count($request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
                $request[$i]['total_format'] = formatNum($request[$i]['valor']);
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
        $sql = "SELECT tr.id_recibos,
        tr.id_recaudo,
        tr.fecha,
        tsr.concepto,
        tr.valor,
        tsr.tercero,
        tr.estado,
        tr.tipo_mov,
        tr.recaudado,
        tr.cuentabanco,
        tsr.medio_pago,
        tr.mediopago
        FROM tesosinreciboscaja tr
        INNER JOIN tesosinrecaudos tsr ON tsr.id_recaudo = tr.id_recaudo
        WHERE tr.id_recibos = ?";
        $request = $this->select($sql,[$id]);
        if(!empty($request)){
            $id = $request['id_recaudo'];
            $idRecibo = $request['id_recibos'];
            $request['nombre'] = getNombreTercero($request['tercero']);
            $request['total_format'] = formatNum($request['valor']);
           
           $sqlDet = "SELECT
            det.ingreso as codigo_ingreso,
            det.valor,
            det.estado,
            det.seccion as codigo_cc,
            det.cc,
            COALESCE(cc.nombre,'') as nombre_centro,
            det.fuente as codigo_fuente,
            COALESCE(f.nombre,'') as nombre_fuente,
            COALESCE(i.nombre,'') as nombre_ingreso,
            det.cuentapres,
            det.cuenta_clasificadora
            FROM tesosinrecaudos_det det
            LEFT JOIN pptoseccion_presupuestal cc ON det.seccion = cc.id_seccion_presupuestal
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            INNER JOIN tesoingresos i ON det.ingreso = i.codigo
            WHERE id_recaudo = ?";

            $sqlPres = "SELECT ptto.cuenta,ccpet.nombre,ptto.valor
            FROM pptosinrecibocajappto ptto
            INNER JOIN cuentasingresosccpetseleccionadas ccpet ON ccpet.codigo = ptto.cuenta
            WHERE ptto.idrecibo = ? GROUP BY ptto.id";

            $detalle = $this->select_all($sqlDet,[$id]);

            foreach($detalle as &$det){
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

            $sqlContabilidad = "SELECT 
            det.cuenta, 
            det.detalle, 
            cab.nombre,
            SUM(det.valdebito) AS valdebito, 
            SUM(det.valcredito) AS valcredito 
            FROM comprobante_det det
            INNER JOIN cuentasnicsp cab ON cab.cuenta = det.cuenta 
            WHERE det.tipo_comp = ? 
            AND det.numerotipo = ? 
            GROUP BY det.cuenta 
            ORDER BY det.cuenta ASC";

            $request['detalle'] = $detalle;
            $request['presupuesto'] = $this->select_all($sqlPres,[$idRecibo]);
            $request['contabilidad'] = $this->select_all($sqlContabilidad,[$this->intComp,$idRecibo]);
        }
        return $request;
    }

    public function deleteDatos(int $id){
        $sql = "SELECT id_recaudo FROM tesosinreciboscaja WHERE id_recibos = ?";
        $request = $this->select($sql,[$id]);

        $sql = "UPDATE tesosinreciboscaja SET estado = ? WHERE id_recibos = ?";
        $return = $this->update($sql,["N",$id]);

        $sql = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp =?";
        $return = $this->update($sql,[0,$id,$this->intComp]);

        $sql="UPDATE tesosinrecaudos SET estado=? WHERE id_recaudo=?";
        $request = $this->update($sql,["S",$request["id_recaudo"]]);
        
        return $return;
    }

    public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
        $condicion = "";
        $this->intConsecutivo = $intConsecutivo;
        if($this->intConsecutivo !=""){
            $condicion =" AND id_recibos = $this->intConsecutivo";
        }
        $sql = "SELECT * FROM tesosinreciboscaja
        WHERE id_recaudo = $intRecaudo AND tipo_mov = '$strMov' AND estado = '$strEstado' AND tipo=3 $condicion";
        $request = $this->select($sql);
        return $request;
    }
}