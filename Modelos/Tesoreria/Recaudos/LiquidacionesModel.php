<?php

class LiquidacionesModel extends Mysql {
    private $intConsecutivo;
    private $strTercero;
    private $intComp;
    private $strFechaBusqueda;
    private $arrTipoComprobante = [
        "liquidacion_ingresos"=>[
            "comprobante"=>26,
            "cabecera"=>"tesosinrecaudos",
            "detalle"=>"tesosinrecaudos_det",
            "recaudo"=>"tesosinreciboscaja",
            "recaudo_columna"=>"id_recibos",
            "recaudo_condicion"=>"id_recaudo",
            "columna_comp"=>"id_comp",
        ],
        "liquidacion_transferencia"=>[
            "comprobante"=>28,
            "cabecera"=>"tesorecaudotransferencialiquidar",
            "detalle"=>"tesorecaudotransferencialiquidar_det",
            "recaudo"=>"tesorecaudotransferencia",
            "recaudo_columna"=>"id_recaudo",
            "recaudo_condicion"=>"idcomp",
            "columna_comp"=>"idcomp",
        ],
    ];

    private $arrComprobante;

    public function __construct(){
        parent::__construct();
        $this->intComp = 26;
    }

    /**
     * Opens the settlement's voucher draft (type 26 or 28); its lines are
     * added and written by insertLiquidacionDet().
     */
    public function insertComprobanteCab(int $intConsecutivo,string $strFecha,string $strConcepto,float $floatTotal,$tipoLiquidacion,$estado = 1){
        $this->intComp = $this->arrTipoComprobante[$tipoLiquidacion]["comprobante"];

        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intComp, $intConsecutivo),
            $strFecha,
            $strConcepto
        );

        // The voucher is written with its lines by insertLiquidacionDet(),
        // which then stores its header id in the settlement.
        return 0;
    }

    public function insertLiquidacionCab(int $intConsecutivo,string $strFecha,float $floatTotal,string $strConcepto,string $strTercero, string $strMedioPago,$tipoLiquidacion){
        $tabla = $this->arrTipoComprobante[$tipoLiquidacion];
        $strVigencia = explode("-",$strFecha)[0];
        $sql="INSERT INTO {$tabla['cabecera']}(
            {$tabla['columna_comp']},
            fecha,
            vigencia,
            concepto,
            tercero,
            valortotal,
            estado,
            medio_pago
        )
        VALUES(?,?,?,?,?,?,?,?)";
        $arrData = [$intConsecutivo,$strFecha,$strVigencia,$strConcepto,$strTercero,$floatTotal,"S",$strMedioPago];
        $request = $this->insert($sql,$arrData);

        return $request;
    }

    /**
     * Saves the settlement lines and writes its voucher, opened by
     * insertComprobanteCab() or updateDatos(), through VoucherStore for
     * $strUsuario. A settlement without accounting lines (no causation)
     * has no voucher: on an update the stored one is deleted.
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function insertLiquidacionDet(int $intConsecutivo,array $arrData,int $intCausacion,string $strTercero,$tipoLiquidacion,string $strUsuario = ""){
        $this->strTercero = $strTercero;
        $arrComprobante = $this->arrTipoComprobante[$tipoLiquidacion];
        $this->intComp = $arrComprobante["comprobante"];
        $tabla = $arrComprobante["detalle"];
        
        $vigencia = date("Y");
        $request = 0;

        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intComp, $intConsecutivo);
        $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

        $this->delete("DELETE FROM $tabla WHERE id_recaudo = ?",[$intConsecutivo]);
        foreach ($arrData as $data) {
            $centroCosto = getCentroCosto($data['seccion']['codigo'])['id_cc'];
            $ingreso = $data['ingreso'];
            $fuente = $data['fuente'];
            if($intCausacion == 1){
                $arrIngreso = getIngresosDet($data['ingreso']['codigo']);
                foreach ($arrIngreso as $ingreso) {
                    if($ingreso["contabiliza"] == "S"){
                        $arrConcepto = getConceptoDet($ingreso['concepto'],4,"C",$centroCosto);
                        foreach($arrConcepto as $concepto){
                            $intPorcentaje = $ingreso['porcentaje'];
                            $debito = 0;
                            $credito = 0;
                            if($concepto['debito'] == "S"){
                                $debito=$data['valor']*($intPorcentaje/100);
                            }else{
                                $credito=$data['valor']*($intPorcentaje/100);
                            }
                            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of(
                                (string) $concepto['cuenta'],
                                (string) $this->strTercero,
                                (string) $centroCosto,
                                'Causacion '.strtoupper($data['ingreso']['codigo'])." ".$data['ingreso']['nombre'],
                                (float) $debito,
                                (float) $credito
                            ));
                        }
                    }
                }
            }

            $sql="INSERT INTO $tabla (id_recaudo,ingreso,valor,estado,cc,fuente)
            VALUES(?,?,?,?,?,?)";
            $arrValues = [
                $intConsecutivo,
                $data['ingreso']['codigo'],
                $data['valor'],
                'S',
                $data['seccion']['codigo'],
                $data['fuente']['codigo']
            ];
            $request = $this->insert($sql,$arrValues);
            
        }

        $con = \App\Database::mysqli();
        $guard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario);
        $intIdComprobante = 0;
        if($draft->lines() === []){
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
            if($draft->replaces && (new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->headerDates($voucherKey) !== []){
                (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->delete($voucherKey, $guard);
            }
        }else{
            $intIdComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save($voucherKey, $con, $guard)->headerId;
        }
        $this->update(
            "UPDATE {$arrComprobante['cabecera']} SET {$arrComprobante['columna_comp']} = ? WHERE id_recaudo = ?",
            [$intIdComprobante, $intConsecutivo]
        );

        return $request;
    }

    /**
     * Updates the settlement and writes its voucher again, replacing the
     * stored one (see insertLiquidacionDet()).
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function updateDatos($data, string $strUsuario = ""){
        $arrFecha = explode("-",$data["fecha"]);
        $this->arrComprobante = $this->arrTipoComprobante[$data["tipo_liquidacion"]];
        $this->intComp = $this->arrComprobante["comprobante"];

        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->intComp, (int) $data["consecutivo"]),
            $data["fecha"],
            $data["concepto"],
            replaces: true
        );

        $sql = "UPDATE {$this->arrComprobante['cabecera']} SET 
        fecha=?,
        vigencia=?,
        concepto=?,
        tercero=?,
        valortotal=?,
        medio_pago =? 
        WHERE id_recaudo = ?";

        $this->update($sql,[
            $data["fecha"],
            $arrFecha[0],
            $data["concepto"],
            $data["tercero"],
            $data["total"],
            $data["medio_pago"],
            $data["consecutivo"]
        ]);

        $this->insertLiquidacionDet(
            $data["consecutivo"],
            $data["detalle"],
            $data["causacion"],
            $data["tercero"],
            $data["tipo_liquidacion"],
            $strUsuario
        );
    }

    public function selectDatos($data){
        $this->arrComprobante = $this->arrTipoComprobante[$data["tipo_liquidacion"]];

        $intPaginaActual = $data['pagina'];
        $intPaginas = $data['paginas'];
        $limit ="";
        $intInicio = ($intPaginaActual-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $strFechaInicial = $data['fecha_inicial'];
        $strFechaFinal = $data['fecha_final'];
        $this->strFechaBusqueda = "AND tr.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
        if($data['buscar'] != ''){
            $strBuscar = $data['buscar'];
            $this->strFechaBusqueda = '';
        }

        if($data['codigo'] != ''){
            $strCodigo = "AND tr.id_recaudo = $data[codigo]";
            $this->strFechaBusqueda = '';
        }
        
        if($data['liquidacion'] != ''){
            $strLiquidacion = "AND tr.idcomp = $data[liquidacion]";
            $this->strFechaBusqueda = '';
        }
        if($data['documento'] != ''){
            $strDocumento = "AND tr.tercero = $data[documento]";
            $this->strFechaBusqueda = '';
        }
        
        $sql = "SELECT tr.id_recaudo,
        tr.{$this->arrComprobante["columna_comp"]},
        DATE_FORMAT(tr.fecha,'%d/%m/%Y') as fecha,
        tr.concepto,
        tr.valortotal,
        tr.tercero,
        tr.estado,
        tr.medio_pago
        FROM {$this->arrComprobante["cabecera"]} tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC $limit";

        $request = $this->select_all($sql);

        $sqlTotal = "SELECT count(*) as total
        FROM {$this->arrComprobante["cabecera"]} tr
        WHERE (tr.concepto like '$strBuscar%' OR tr.id_recaudo like '$strBuscar%') AND tr.tipo_mov='101'
        $this->strFechaBusqueda $strLiquidacion $strCodigo $strDocumento
        ORDER BY tr.id_recaudo DESC";

        $totalRecords = $this->select($sqlTotal)['total'];

        if(!empty($request)){
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total; $i++) {
                $idComp = $request[$i]['id_recaudo'];
                $request[$i]['medio_pago'] = $request[$i]['medio_pago'] == 1 ? "CSF" : "SSF";
                $request[$i]['nombre'] = $request[$i]['tercero'] !="" ? getNombreTercero($request[$i]['tercero']) : "";
                $request[$i]['total_format'] = formatNum($request[$i]['valortotal']);
                $request[$i]['recaudo_transferencia'] = $this->selectRecaudo($idComp);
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

    private function selectRecaudo($id){
        
        $sql = "SELECT 
            {$this->arrComprobante["recaudo_columna"]}  as id_recibos
        FROM 
            {$this->arrComprobante["recaudo"]} 
        WHERE 
            estado = 'S' AND 
            {$this->arrComprobante["recaudo_condicion"]}  = ?";
        $recaudo = $this->select($sql,[$id]);
        return !empty($recaudo) ? $recaudo['id_recibos'] : 0;
    }

    public function selectDato(int $id,$tipoLiquidacion){
        $this->arrComprobante = $this->arrTipoComprobante[$tipoLiquidacion];

        $sql = "SELECT * FROM {$this->arrComprobante["cabecera"]} WHERE id_recaudo = ?";
        $request = $this->select($sql,[$id]);

        $sqlDet = "SELECT
        det.ingreso as codigo_ingreso,
        det.valor,
        det.estado,
        det.cc as codigo_seccion,
        COALESCE(seccion.nombre,'') as nombre_seccion,
        det.fuente as codigo_fuente,
        COALESCE(f.nombre,'') as nombre_fuente,
        COALESCE(i.nombre,'') as nombre_ingreso
        FROM {$this->arrComprobante["detalle"]} det
        LEFT JOIN pptoseccion_presupuestal seccion ON det.cc = seccion.id_seccion_presupuestal
        LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
        INNER JOIN tesoingresos i ON det.ingreso = i.codigo
        WHERE id_recaudo = ?";

        $request['recaudo_transferencia'] = $this->selectRecaudo($request['id_recaudo']);

        $request['det'] = $this->select_all($sqlDet,[$id]);
        $request['nombre_tercero'] = $request['tercero'] != "" ? getNombreTercero($request['tercero']) : "";
        return $request;
    }

    /**
     * Annuls the settlement and its voucher (header and lines, through
     * VoucherStore, for $strUsuario).
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite when the voucher is refused
     */
    public function deleteDatos(int $id,$tipoLiquidacion,string $strUsuario = ""){
        $this->arrComprobante = $this->arrTipoComprobante[$tipoLiquidacion];

        $sql = "UPDATE {$this->arrComprobante["cabecera"]} SET estado = ? WHERE id_recaudo = ?";
        $this->update($sql,["N",$id]);

        $con = \App\Database::mysqli();
        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->arrComprobante["comprobante"], $id);
        if((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($voucherKey)){
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul(
                $voucherKey,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );
        }
    }

    public function selectIngresoRecaudo(int $intRecaudo,string $strEstado, string $strMov,$intConsecutivo = ""){
        $condicion = "";
        $this->intConsecutivo = $intRecaudo;
        if($this->intConsecutivo !=0){
            $condicion =" AND idcomp = $this->intConsecutivo";
        }
        $sql = "SELECT * FROM tesorecaudotransferencia
        WHERE tipo_mov = '$strMov' AND estado = '$strEstado' $condicion";
        $request = $this->select($sql);
        return $request;
    }
}