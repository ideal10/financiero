<?php
class RecaudosModel extends Mysql {
    private $intConsecutivo;
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $intComp;

    private $arrTipoComprobante = [
        "ingresos"=>[
            "comprobante"=>25,
            "cabecera"=>"tesosinreciboscaja",
            "detalle"=>"tesosinreciboscaja_det",
            "liquidacion"=>"tesosinrecaudos",
            "liquidacion_detalle"=>"tesosinrecaudos_det",
            "presupuesto"=>"pptosinrecibocajappto",
            "columna_consecutivo"=>"id_recibos",
            "columna_liquidacion"=>"id_recaudo",
            "columna_banco"=>"cuentabanco",
            "columna_valor"=>"valor",
            "columna_recaudado"=>"recaudado",
            "columna_comp"=>"id_comp",
            "columna_cuenta_bancaria"=>"cuentabanco",
        ],
        "transferencia"=>[
            "comprobante"=>14,
            "cabecera"=>"tesorecaudotransferencia",
            "detalle"=>"tesorecaudotransferencia_det",
            "liquidacion"=>"tesorecaudotransferencialiquidar",
            "liquidacion_detalle"=>"tesorecaudotransferencialiquidar_det",
            "presupuesto"=>"pptoingtranppto",
            "columna_consecutivo"=>"id_recaudo",
            "columna_liquidacion"=>"idcomp",
            "columna_banco"=>"banco",
            "columna_recaudado"=>"mediopago",
            "columna_valor"=>"valortotal",
            "columna_comp"=>"idcomp",
            "columna_cuenta_bancaria"=>"ncuentaban",
        ],
    ];

    function __construct(){
        parent::__construct();
    }
    
    public function insertComprobanteCab(string $strFecha,string $strConcepto,float $floatTotal,int $intConsecutivo,$tipoComprobante){
        $this->strFecha = $strFecha;
        $this->strConcepto = $strConcepto;
        $this->floatTotal = $floatTotal;
        $this->intConsecutivo = $intConsecutivo;
        $this->intComp = $this->arrTipoComprobante[$tipoComprobante]["comprobante"];
        $sql="INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES (?,?,?,?,?,?,?,?,?)";
        $arrValues = [
            $this->intConsecutivo,
            $this->intComp,
            $this->strFecha,
            $this->strConcepto,
            0,
            $this->floatTotal,
            $this->floatTotal,
            0,
            1
        ];
        $request = $this->insert($sql,$arrValues);
        return $request;
    }

    public function insertReciboCab(int $intIdComp,string $strFecha,float $floatTotal, string $strTipo,int $intConsecutivo,array $arrBanco, int $strMedioPago, $tipoComprobante,$liquidacion){
        $strCuentaBanco = $strTipo == "banco" ? $arrBanco['cuenta'] : "";
        $strCuentaCaja = $strTipo == "caja" ? HelperTesoreria::getCuentaCaja()["cuenta"] : "";
        $arrComprobante = $this->arrTipoComprobante[$tipoComprobante];

        $arrFecha = explode("-",$strFecha);

        if($tipoComprobante == "ingresos"){
            $sql="INSERT INTO {$arrComprobante['cabecera']} (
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
        }else{
            $sql="INSERT INTO {$arrComprobante['cabecera']} (
                idcomp, 
                fecha, 
                vigencia, 
                banco, 
                ncuentaban, 
                concepto, 
                tercero, 
                valortotal, 
                estado, 
                presupuesto, 
                mediopago
            )
            VALUES(?,?,?,?,?,?,?,?,?,?,?)";

            $arrValues = [
                $intConsecutivo,
                $strFecha,
                $arrFecha[0],
                isset($arrBanco["tercero"]) ? $arrBanco["tercero"] : $arrBanco["cuenta_banco"],
                $arrBanco["cuenta_banco"],
                $liquidacion["concepto"],
                $liquidacion["tercero"],
                $floatTotal,
                "S",
                "3",
                $strMedioPago
            ];
        }


        $request = $this->insert($sql,$arrValues);
        return $request;
    }

    public function insertReciboDet(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo,$isSsf,$tipoComprobante){
        $arrComprobante = $this->arrTipoComprobante[$tipoComprobante];
        $this->intComp = $arrComprobante["comprobante"];
        $arrFecha = explode("-",$strFecha);
        $isSsf = $isSsf == 1 ? 'CSF' : 'SSF';
        $cuenta = $strTipo == "banco" ? $arrBanco['cuenta'] : HelperTesoreria::getCuentaCaja()["cuenta"];
        $return ="";

        $this->delete("DELETE FROM comprobante_det WHERE numerotipo = ? AND tipo_comp =?",[
            $intConsecutivo,
            $this->intComp
        ]);

        $this->delete("DELETE FROM {$arrComprobante['presupuesto']} WHERE idrecibo = ?",[$intConsecutivo]);
        $this->delete("DELETE FROM {$arrComprobante['detalle']} WHERE {$arrComprobante['columna_consecutivo']} = ?",[$intConsecutivo]);
        
        foreach ($arrData as $data) {
            $centroCosto = getCentroCosto($data['codigo_cc'])["id_cc"];
            $arrIngreso = getIngresosDet($data['codigo_ingreso']);
            $valorPtto = $data['valor'];
            foreach ($arrIngreso as $ingreso) {
                $arrConcepto = getConceptoDet($ingreso['concepto'],4,"C",$centroCosto);
                if($ingreso['cuentapres'] !=""){
                    $sqlPtto = "INSERT INTO {$arrComprobante['presupuesto']} (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto)
                    VALUES(?,?,?,?,?,?,?,?,?)";
                    $arrValuesPtto = [
                        $ingreso['cuentapres'],
                        $intConsecutivo,
                        $valorPtto,
                        $arrFecha[0],
                        $data['codigo_fuente'],
                        $ingreso['cuenta_clasificadora'],
                        $data['codigo_cc'],
                        $isSsf,
                        1
                    ];
                    $this->insert($sqlPtto,$arrValuesPtto);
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
                        
                        $this->insert($sql,$arrValuesDet);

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
                            $this->intComp,
                            $intConsecutivo
                        ];

                        $this->insert($sql,$arrValuesDet);
                    }
                }
            }

            $sql="INSERT into {$arrComprobante['detalle']} (
                {$arrComprobante['columna_consecutivo']},
                ingreso,
                valor,
                estado
            ) VALUES(?,?,?,?)";
            $arrValues = [$intConsecutivo,$data['codigo_ingreso'],$data['valor'],"S"];

            $respDet = $this->insert($sql,$arrValues);
            $return = $respDet;
        }

        return $return;
    }

    public function updateRecaudo(int $intConsecutivo,$tipoComprobante){
        $arrComprobante = $this->arrTipoComprobante[$tipoComprobante];
        $sql="UPDATE {$arrComprobante['liquidacion']} SET estado=? WHERE id_recaudo=?";
        $request = $this->update($sql,["P",$intConsecutivo]);
        return $request;
    }

    public function updateDatos($data){
        $arrFecha = explode("-",$data["fecha"]);
        $tipoRecaudo = $data["tipo_recaudo"];
        $strCuentaBanco = $data["forma"] == "banco" ? $data["banco"]['cuenta'] : "";
        $strCuentaCaja = $data["forma"] == "caja" ? HelperTesoreria::getCuentaCaja()["cuenta"] : "";

        if($tipoRecaudo == "ingresos"){
            $sql="UPDATE tesosinreciboscaja SET 
                fecha=?,
                vigencia=?,
                recaudado=?,
                cuentacaja=?,
                cuentabanco=?,
                valor=?,
                mediopago =? WHERE id_recibos = ?";
    
            $arrValues = [
                $data["fecha"],
                $arrFecha[0],
                $data["forma"],
                $strCuentaCaja,
                $strCuentaBanco,
                $data["liquidacion"]["valortotal"],
                $data["liquidacion"]["medio_pago"],
                $data["consecutivo"]
            ];
        }else{
            $sql="UPDATE tesorecaudotransferencia SET 
                fecha=?, 
                vigencia=?, 
                banco=?, 
                ncuentaban=?, 
                valortotal=?
                WHERE 
                    id_recaudo = ?";

            $arrValues = [
                $data["fecha"],
                $arrFecha[0],
                $data["banco"]["tercero"],
                $data["banco"]["cuenta_banco"],
                $data["liquidacion"]["valortotal"],
                $data["consecutivo"]
            ];
        }

        $this->update($sql,$arrValues);

        $this->insertReciboDet(
            $data["consecutivo"],
            $data["liquidacion"]["tercero"],
            $data["fecha"],
            $data["liquidacion"]["detalle"],
            $data["banco"],
            $data["forma"],
            $data["liquidacion"]['medio_pago'],
            $tipoRecaudo
        );
    }

    public function selectLiquidaciones($data){
        $arrComprobante = $this->arrTipoComprobante[$data["tipo_recaudo"]];
        
        $strBuscar = $data['buscar'];
        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $sql = "SELECT 
            TB1.*,
            DATE_FORMAT(TB1.fecha,'%d/%m/%Y') as fecha,
            TB1.id_recaudo as codigo
        FROM {$arrComprobante['liquidacion']} TB1
        LEFT JOIN {$arrComprobante['cabecera']} AS TB2 ON TB1.{$arrComprobante['columna_liquidacion']} = TB2.id_recaudo
        WHERE TB1.estado = 'S' AND NOT EXISTS (
            SELECT 1 
            FROM {$arrComprobante['cabecera']} TB2
            WHERE TB2.{$arrComprobante['columna_liquidacion']} = TB1.id_recaudo
                AND TB2.estado = 'S'
        ) AND (
            TB1.id_recaudo LIKE '$strBuscar%' OR 
            TB1.tercero LIKE '$strBuscar%' OR
            TB1.concepto LIKE '$strBuscar%'
        )
        ORDER BY TB1.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM {$arrComprobante['liquidacion']} TB1
        LEFT JOIN {$arrComprobante['cabecera']} AS TB2 ON TB1.{$arrComprobante['columna_liquidacion']} = TB2.id_recaudo
        WHERE TB1.estado = 'S' AND NOT EXISTS (
            SELECT 1 
            FROM {$arrComprobante['cabecera']} TB2
            WHERE TB2.{$arrComprobante['columna_liquidacion']} = TB1.id_recaudo
                AND TB2.estado = 'S'
        ) AND (
            TB1.id_recaudo LIKE '$strBuscar%' OR 
            TB1.tercero LIKE '$strBuscar%' OR
            TB1.concepto LIKE '$strBuscar%'
        )";
        
        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count(is_array($request ?? null) ? $request : []);
            for ($i=0; $i < $total; $i++) {
                $id = $request[$i]['codigo'];
                $request[$i]['nombre'] = getNombreTercero($request[$i]['tercero']);
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                $sqlDet = "SELECT
                    det.ingreso as codigo_ingreso,
                    det.valor,
                    det.estado,
                    det.cc as codigo_cc,
                    COALESCE(cc.nombre,'') as nombre_centro,
                    det.fuente as codigo_fuente,
                    COALESCE(f.nombre,'') as nombre_fuente,
                    COALESCE(i.nombre,'') as nombre_ingreso
                    FROM {$arrComprobante['liquidacion_detalle']} det
                    LEFT JOIN pptoseccion_presupuestal cc ON det.cc = cc.id_seccion_presupuestal
                    LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    LEFT JOIN tesoingresos i ON det.ingreso = i.codigo
                    WHERE det.id_recaudo = $id";
                $request[$i]['detalle'] = $this->select_all($sqlDet);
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
        $arrComprobante = $this->arrTipoComprobante[$data["tipo_recaudo"]];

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
            $strCodigo = "AND tr.{$arrComprobante['columna_consecutivo']} = $data[codigo]";
        }
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.{$arrComprobante['columna_liquidacion']} = $data[liquidacion]";
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tsr.tercero = $data[documento]";
        }

        $sql = "SELECT tr.{$arrComprobante['columna_consecutivo']} as id_recibos,
        tr.{$arrComprobante['columna_liquidacion']} as id_recaudo,
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tsr.concepto,
        tr.{$arrComprobante['columna_valor']} as valor,
        tsr.tercero,
        tr.estado
        FROM {$arrComprobante['cabecera']} tr
        INNER JOIN {$arrComprobante['liquidacion']} tsr ON tsr.id_recaudo = tr.{$arrComprobante['columna_liquidacion']}
        WHERE (tsr.concepto like '%$strBuscar%' OR tr.id_recaudo like '%$strBuscar%') AND tr.tipo_mov='101'
        AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.{$arrComprobante['columna_consecutivo']} DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM {$arrComprobante['cabecera']} tr
        INNER JOIN {$arrComprobante['liquidacion']} tsr ON tsr.id_recaudo = tr.{$arrComprobante['columna_liquidacion']}
        WHERE (tsr.concepto like '%$strBuscar%' OR tr.id_recaudo like '%$strBuscar%') AND tr.tipo_mov='101'
        AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
        $strLiquidacion $strCodigo $strDocumento";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count(is_array($request ?? null) ? $request : []);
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

    public function selectDato(int $id,$tipoRecaudo){
        $arrComprobante = $this->arrTipoComprobante[$tipoRecaudo];

        $sql = "SELECT tr.{$arrComprobante['columna_consecutivo']} as id_recibos,
        tr.{$arrComprobante['columna_liquidacion']} as id_recaudo,
        tr.fecha,
        tsr.concepto,
        tr.{$arrComprobante['columna_valor']} as valor,
        tr.{$arrComprobante['columna_recaudado']} as recaudado,
        tsr.tercero,
        tr.estado,
        tr.tipo_mov,
        tr.{$arrComprobante['columna_banco']} as cuentabanco,
        tsr.medio_pago,
        tr.mediopago,
        tr.{$arrComprobante['columna_cuenta_bancaria']} as cuenta_bancaria
        FROM {$arrComprobante['cabecera']} tr
        INNER JOIN {$arrComprobante['liquidacion']} tsr ON tsr.id_recaudo = tr.{$arrComprobante['columna_liquidacion']}
        WHERE tr.{$arrComprobante['columna_consecutivo']} = ?";


        $request = $this->select($sql,[$id]);
        if(!empty($request)){
            $request["recaudado"] = $tipoRecaudo == "ingresos" ? $request["recaudado"] : "banco";
            $id = $request['id_recaudo'];
            $idRecibo = $request['id_recibos'];
            $request['nombre'] = getNombreTercero($request['tercero']);
            $request['total_format'] = formatNum($request['valor']);
           
           $sqlDet = "SELECT
            det.ingreso as codigo_ingreso,
            det.valor,
            det.estado,
            det.cc as codigo_cc,
            COALESCE(cc.nombre,'') as nombre_centro,
            det.fuente as codigo_fuente,
            COALESCE(f.nombre,'') as nombre_fuente,
            COALESCE(i.nombre,'') as nombre_ingreso
            FROM {$arrComprobante['liquidacion_detalle']} det
            LEFT JOIN pptoseccion_presupuestal cc ON det.cc = cc.id_seccion_presupuestal
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            INNER JOIN tesoingresos i ON det.ingreso = i.codigo
            WHERE id_recaudo = ?";

            $sqlPres = "SELECT ptto.cuenta,ccpet.nombre,ptto.valor
            FROM {$arrComprobante['presupuesto']} ptto
            INNER JOIN cuentasingresosccpetseleccionadas ccpet ON ccpet.codigo = ptto.cuenta
            WHERE ptto.idrecibo = ? GROUP BY ptto.id";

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

            $this->intComp = $arrComprobante['comprobante'];
            $request['detalle'] = $this->select_all($sqlDet,[$id]);
            $request['presupuesto'] = $this->select_all($sqlPres,[$idRecibo]);
            $request['contabilidad'] = $this->select_all($sqlContabilidad,[$this->intComp,$idRecibo]);
        }
        return $request;
    }

    public function deleteDatos(int $id,$tipoRecaudo){
        $arrComprobante = $this->arrTipoComprobante[$tipoRecaudo];
        $this->intComp = $arrComprobante["comprobante"];

        $sql = "SELECT {$arrComprobante['columna_liquidacion']}  as id_recaudo
        FROM {$arrComprobante['cabecera']} 
        WHERE {$arrComprobante['columna_consecutivo']}  = ?";
        $request = $this->select($sql,[$id]);

        $sql = "UPDATE {$arrComprobante['cabecera']} SET estado = ? WHERE {$arrComprobante['columna_consecutivo']} = ?";
        $return = $this->update($sql,["N",$id]);

        $sql = "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp =?";
        $return = $this->update($sql,[0,$id,$this->intComp]);

        $sql="UPDATE {$arrComprobante['liquidacion']} SET estado=? WHERE id_recaudo=?";
        $request = $this->update($sql,["S",$request["id_recaudo"]]);
        
        return $return;
    }

    public function selectIngresoRecaudo(int $intRecaudo,$tipoRecaudo){
        $arrComprobante = $this->arrTipoComprobante[$tipoRecaudo];
        $sql = "SELECT * FROM {$arrComprobante['liquidacion']}
        WHERE id_recaudo = $intRecaudo AND estado = 'P'";
        $request = $this->select($sql);
        return $request;
    }
}