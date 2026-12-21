<?php
class RecaudosModel extends Mysql {
    private $strConcepto;
    private $floatTotal;
    private $strFecha;
    private $intComp;
    private bool $blnVoucherPending = false;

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
            "columna_valor"=>"valortotal",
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

    public function __construct(){
        parent::__construct();
    }
    
    /**
     * Keeps the date and concept of the receipt's voucher (type 25 or 14);
     * insertReciboDet() opens it under the receipt's own number, adds its
     * lines and writes it.
     */
    public function insertComprobanteCab(string $strFecha,string $strConcepto,float $floatTotal,$tipoComprobante){
        $this->strFecha = $strFecha;
        $this->strConcepto = $strConcepto;
        $this->floatTotal = $floatTotal;
        $this->intComp = $this->arrTipoComprobante[$tipoComprobante]["comprobante"];
        $this->blnVoucherPending = true;

        // The voucher is written with its lines by insertReciboDet(), which
        // then stores its header id in the receipt.
        return 0;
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
                $arrBanco["tercero"] ?? $arrBanco["cuenta_banco"],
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

    /**
     * Saves the receipt lines and writes its voucher, opened by
     * insertComprobanteCab() or updateDatos(), through VoucherStore for
     * $strUsuario.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function insertReciboDet(int $intConsecutivo,string $strTercero,string $strFecha, array $arrData,array $arrBanco,string $strTipo,$isSsf,$tipoComprobante,string $strUsuario = ""){
        $arrComprobante = $this->arrTipoComprobante[$tipoComprobante];
        $this->intComp = $arrComprobante["comprobante"];
        $arrFecha = explode("-",$strFecha);
        $isSsf = $isSsf == 1 ? 'CSF' : 'SSF';
        $cuenta = $strTipo == "banco" ? $arrBanco['cuenta'] : HelperTesoreria::getCuentaCaja()["cuenta"];
        $return ="";

        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intComp, $intConsecutivo);
        if($this->blnVoucherPending){
            /* A new receipt: its voucher takes the receipt's number, as its lines always did. */
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $this->strFecha, $this->strConcepto);
            $this->blnVoucherPending = false;
        }
        $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

        $this->delete("DELETE FROM {$arrComprobante['presupuesto']} WHERE idrecibo = ?",[$intConsecutivo]);
        $this->delete("DELETE FROM {$arrComprobante['detalle']} WHERE {$arrComprobante['columna_consecutivo']} = ?",[$intConsecutivo]);
        foreach ($arrData as $data) {
            $centroCosto = getCentroCosto($data['codigo_cc'])["id_cc"];
            // A transfer collection takes only the latest vigencia's lines of the concept (see IngresoPresupuestoQuery).
            $arrIngreso = $tipoComprobante == "transferencia"
                ? (new \Modules\Tesoreria\RecaudoTransferencia\IngresoPresupuestoQuery(\App\Database::connection()))->latestVigenciaLines($data['codigo_ingreso'])
                : getIngresosDet($data['codigo_ingreso']);
            $valorPtto = $data['valor'];

            foreach ($arrIngreso as $ingreso) {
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
            }

            // The transfer voucher takes the accounts in force on the document date; getConceptoDet() always takes the newest ones.
            $arrConcepto = $tipoComprobante == "transferencia"
                ? (new \Modules\Tesoreria\RecaudoTransferencia\ConceptoCuentaQuery(\App\Database::connection()))->inForceOn((string) $arrIngreso[0]['concepto'],4,"C",(string) $centroCosto,$strFecha)
                : getConceptoDet($arrIngreso[0]['concepto'],4,"C",$centroCosto);
            foreach($arrConcepto as $concepto){
                if($concepto['debito'] == "S" && $concepto['tipocuenta'] == "N"){
                    $debito = 0;
                    $credito=$data['valor'];
                    $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                        (string) $concepto['cuenta'],
                        (string) $strTercero,
                        (string) $centroCosto,
                        'Ingreso '.strtoupper($data['nombre_ingreso']),
                        (float) $debito,
                        (float) $credito
                    ));

                    $debito = $credito;
                    $credito = 0;
                    $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                        (string) $cuenta,
                        (string) $strTercero,
                        (string) $centroCosto,
                        'Ingreso '.strtoupper($data['nombre_ingreso']),
                        (float) $debito,
                        (float) $credito
                    ));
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

        $con = \App\Database::mysqli();
        $stored = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
            $voucherKey,
            $con,
            \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
        );
        if($tipoComprobante == "ingresos"){
            $this->update(
                "UPDATE {$arrComprobante['cabecera']} SET {$arrComprobante['columna_comp']} = ? WHERE {$arrComprobante['columna_consecutivo']} = ?",
                [$stored->headerId, $intConsecutivo]
            );
        }

        return $return;
    }

    public function updateRecaudo(int $intConsecutivo,$tipoComprobante){
        $arrComprobante = $this->arrTipoComprobante[$tipoComprobante];
        $sql="UPDATE {$arrComprobante['liquidacion']} SET estado=? WHERE id_recaudo=?";
        $request = $this->update($sql,["P",$intConsecutivo]);
        return $request;
    }

    /**
     * Updates the receipt and writes its voucher again, replacing the stored
     * one (see insertReciboDet()).
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function updateDatos($data, string $strUsuario = ""){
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
                mediopago =? WHERE id_recibos = ? AND tipo_mov = '101'";
    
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
                    id_recaudo = ? AND tipo_mov = '101'";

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

        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->arrTipoComprobante[$tipoRecaudo]["comprobante"], (int) $data["consecutivo"]),
            $data["fecha"],
            (string) $data["liquidacion"]["concepto"],
            replaces: true
        );

        $this->insertReciboDet(
            $data["consecutivo"],
            $data["liquidacion"]["tercero"],
            $data["fecha"],
            $data["liquidacion"]["detalle"],
            $data["banco"],
            $data["forma"],
            $data["liquidacion"]['medio_pago'],
            $tipoRecaudo,
            $strUsuario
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
            $total = count(is_countable($request) ? $request : (array) $request);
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

        $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = [
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        ];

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
        $strBuscar = "";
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
        tsr.{$arrComprobante['columna_valor']} as valor,
        tsr.tercero,
        tsr.medio_pago,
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
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
                $request[$i]['total_format'] = formatNum($request[$i]['valor']);
            }
        }

        $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));

        if ($startPage + CANT_BTNS - 1 > $totalPages ) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }

        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

        $arrResponse = [
            "data"=>$request,
            "start_page"=>$startPage,
            "limit_page"=>$limitPages,
            "total_pages"=>$totalPages,
        ];

        return $arrResponse;
    }

    public function selectDato(int $id,$tipoRecaudo){
        $arrComprobante = $this->arrTipoComprobante[$tipoRecaudo];

        $sql = "SELECT tr.{$arrComprobante['columna_consecutivo']} as id_recibos,
        tr.{$arrComprobante['columna_liquidacion']} as id_recaudo,
        tr.fecha,
        tsr.concepto,
        tsr.{$arrComprobante['columna_valor']} as valor,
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
        WHERE tr.{$arrComprobante['columna_consecutivo']} = ? AND tr.tipo_mov = '101'";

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

    /**
     * Annuls the receipt and its voucher (header and lines, through
     * VoucherStore, for $strUsuario) and frees its settlement.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function deleteDatos(int $id,$tipoRecaudo,string $strUsuario = ""){
        $arrComprobante = $this->arrTipoComprobante[$tipoRecaudo];
        $this->intComp = $arrComprobante["comprobante"];

        $sql = "SELECT {$arrComprobante['columna_liquidacion']}  as id_recaudo
        FROM {$arrComprobante['cabecera']} 
        WHERE {$arrComprobante['columna_consecutivo']}  = ? AND tipo_mov = '101'";
        $request = $this->select($sql,[$id]);

        $sql = "UPDATE {$arrComprobante['cabecera']} SET estado = ? WHERE {$arrComprobante['columna_consecutivo']} = ? AND tipo_mov = '101'";
        $return = $this->update($sql,["N",$id]);

        $con = \App\Database::mysqli();
        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intComp, $id);
        if((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($voucherKey)){
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul(
                $voucherKey,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );
        }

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