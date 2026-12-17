<?php
class PagoTercerosModel extends Mysql
{
    private $data;
    private $id;
    private $comprobante;
    private $cuenta;

    public function __construct()
    {
        parent::__construct();

        $this->comprobante = 12;
    }

    /**
     * Saves the payment and writes its type 12 voucher through
     * VoucherStore for $strUsuario; throws InvalidVoucherWrite, with the
     * message to show, when the voucher is refused.
     */
    public function insertDatos($data, string $strUsuario = "")
    {
        $this->data = $data;
        $this->cuenta = $this->data["forma"] != "caja" ? 
        $this->data["banco"]["cuenta"] : 
        HelperContabilidad::getCuentaCaja();

        $total = $this->data["total_pago"]+$this->data["total_diferencia"];

        $sql = "INSERT INTO tesopagoterceros(
                tercero,
                banco,
                valor,
                mes,
                concepto,
                cc,
                estado,
                fecha,
                anos,
                desde,
                hasta,
                ajuste,
                diferencia
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $this->id = $this->insert($sql, [
            $this->data["tercero"]["cedulanit"],
            $this->cuenta,
            $total,
            $this->data["mes"],
            $this->data["concepto"],
            "01",
            "S",
            $this->data["fecha"],
            $this->data["vigencia"],
            $this->data["fecha_inicial"],
            $this->data["fecha_final"],
            $this->data["ajustes"],
            $this->data["total_diferencia"]
        ]);


        HelperContabilidad::setComprobanteCab(
            [
                "consecutivo" => $this->id,
                "fecha" => $this->data["fecha"],
                "concepto" => $this->data["concepto"],
                "total" => $this->data["total_pago"],
                "comprobante" => $this->comprobante,
                "con" => $this
            ]
        );

        $this->validarAjustes();
        $this->insertDatosDet();
        $this->guardarComprobante($strUsuario);

        return $this->id;
    }

    /**
     * Updates the payment and writes its type 12 voucher again (see
     * insertDatos()).
     */
    public function updateDatos($data, string $strUsuario = ""){
        $this->data = $data;
        $this->id = $data["consecutivo"];
        $this->cuenta = $this->data["forma"] != "caja" ? 
        $this->data["banco"]["cuenta"] : 
        HelperContabilidad::getCuentaCaja();

        $total = $this->data["total_pago"]+$this->data["total_diferencia"];

        $sql = "UPDATE tesopagoterceros SET
            tercero =?,
            banco =?,
            mes =?,
            concepto =?,
            cc =?,
            estado =?,
            fecha =?,
            anos =?,
            valor=?,
            ajuste = ?,
            diferencia = ?
        WHERE id_pago =?";

        $this->update($sql, [
            $this->data["tercero"]["cedulanit"],
            $this->cuenta,
            $this->data["mes"],
            $this->data["concepto"],
            "01",
            "S",
            $this->data["fecha"],
            $this->data["vigencia"],
            $total,
            $this->data["ajustes"],
            $this->data["total_diferencia"],
            $this->id
        ]);

        HelperContabilidad::setComprobanteCab(
            [
                "consecutivo" => $this->id,
                "fecha" => $this->data["fecha"],
                "concepto" => $this->data["concepto"],
                "total" => $this->data["total_pago"],
                "comprobante" => $this->comprobante,
                "con" => $this,
                "reflejar"=>true
            ]
        );
        
        $this->validarAjustes();
        $this->insertDatosDet();
        $this->guardarComprobante($strUsuario);

        return $this->id;
    }

    /**
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    private function guardarComprobante(string $strUsuario): void
    {
        $con = \App\Database::mysqli();
        \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save(
            new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->comprobante, (int) $this->id),
            $con,
            \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
        );
    }

    private function validarAjustes(){
        if($this->data["ajustes"]){
            $diferencia = $this->data["total_diferencia"];
            $cuentaDiferencia = HelperContabilidad::getCuentaMiles();
            $conceptos = [];
            if($diferencia > 0){
                $conceptos = [
                    [
                        "debito" => "S",
                        "credito" => "N",
                        "cuenta" => $cuentaDiferencia,
                    ],
                    [
                        "debito" => "N",
                        "credito" => "S",
                        "cuenta" => $this->cuenta,
                    ]
                ];
            }else if($diferencia < 0){
                $diferencia = abs($diferencia);
                $conceptos = [
                    [
                        "debito" => "N",
                        "credito" => "S",
                        "cuenta" => $cuentaDiferencia,
                    ],
                    [
                        "debito" => "S",
                        "credito" => "N",
                        "cuenta" => $this->cuenta,
                    ]
                ];
            }
            
            $centroCosto = getAllCentroCostos()[0]["id_cc"];
            HelperContabilidad::setComprobanteDet([
                "conceptos" => $conceptos,
                "consecutivo" => $this->id,
                "comprobante" => $this->comprobante,
                "centro" => $centroCosto,
                "valor" => $diferencia,
                "tercero" => $this->data["tercero"]["cedulanit"],
                "descripcion" => "AJUSTE A MILES PAGO RECAUDO A TERCERO DESDE {$this->data["fecha_inicial"]} HASTA {$this->data["fecha_final"]}",
                "vigencia" => $this->data["vigencia"],
                "con" => $this,
            ]);
        }
    }

    public function insertDatosDet(){
        $detalle = $this->data["retenciones"];
        $this->delete("DELETE FROM tesopagoterceros_det WHERE id_pago = ?",[$this->id]);

        foreach ($detalle as $det) {
            $retenciones = $det["detalle"];
            foreach ($retenciones as $ret) {
                $sql = "INSERT INTO tesopagoterceros_det(
                        id_pago,
                        movimiento,
                        tipo,
                        valor,
                        cuenta,
                        estado,
                        anio,
                        cc,
                        destino,
                        consecutivo
                    ) VALUES(?,?,?,?,?,?,?,?,?,?)";

                $this->insert($sql, [
                    $this->id,
                    $det["id"],
                    $ret["sigla"],
                    $ret["valor"],
                    $ret["cuenta"],
                    "S",
                    $this->data["vigencia"],
                    $ret["cc"],
                    $det["destino"],
                    $ret["consecutivo"],
                ]);

                HelperContabilidad::setComprobanteDet([
                    "conceptos" => [
                        [
                            "debito" => "S",
                            "credito" => "N",
                            "cuenta" => $ret["cuenta"],
                        ],
                        [
                            "debito" => "N",
                            "credito" => "S",
                            "cuenta" => $this->cuenta,
                        ]
                    ],
                    "consecutivo" => $this->id,
                    "comprobante" => $this->comprobante,
                    "centro" => $ret["cc"],
                    "valor" => $ret["valor"],
                    "tercero" => $this->data["tercero"]["cedulanit"],
                    "descripcion" => "PAGO RECAUDO A TERCERO DESDE {$this->data["fecha_inicial"]} HASTA {$this->data["fecha_final"]}",
                    "vigencia" => $this->data["vigencia"],
                    "con" => $this,
                ]);
            }
        }
    }

    public function selectDatos(array $filtros)
    {
        $intPaginaNow = $filtros['pagina'];
        $intPaginas = $filtros['paginas'];
        $strFechaInicial = $filtros['fecha_inicial'];
        $strFechaFinal = $filtros['fecha_final'];
        $strCodigo = $filtros['codigo'];
        $strTercero = $filtros['tercero'];
        $strBuscar = $filtros['buscar'];

        $limit = "";
        $intInicio = ($intPaginaNow - 1) * $intPaginas;


        if ($intPaginas != 0) {
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $sql = "SELECT 
            id_pago as id,
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha,
            concepto,
            estado,
            tercero,
            banco,
            valor 
            FROM tesopagoterceros
            WHERE id_pago LIKE '$strCodigo%'
            AND concepto LIKE '$strBuscar%'
            AND tercero LIKE '$strTercero%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            ORDER BY id_pago DESC $limit";

        $sqlTotal = "SELECT  count(*) as total
            FROM tesopagoterceros
            WHERE id_pago LIKE '$strCodigo%'
            AND concepto LIKE '$strBuscar%'
            AND tercero LIKE '$strTercero%'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' ";

        $request = $this->select_all($sql);

        foreach ($request as &$req) {
            $req["tercero"] = getTercero($req["tercero"]);
            $req["banco"] = HelperVarios::getCuentaBanco($request["banco"]);
        }

        $totalRecords = $this->select($sqlTotal)['total'];
        $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords / $intPaginas) : 0);

        //calcular las paginas
        $totalPages = $totalPages == 0 ? 1 : $totalPages;


        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
        $arrResponse = [
            "data" => $request,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages
        ];

        return $arrResponse;
    }

    public function selectDato($id){
        $sql = "SELECT te.*,
            te.ajuste as ajustes,
            te.diferencia as total_diferencia,
            te.desde as fecha_inicial,
            te.hasta as fecha_final,
            te.anos as vigencia,
            te.id_pago as consecutivo,
            me.nombre as nombre_mes,
            DATE_FORMAT(te.fecha,'%d/%m/%Y') as fecha_formato,
            DATE_FORMAT(te.desde,'%d/%m/%Y') as fecha_inicial_formato,
            DATE_FORMAT(te.hasta,'%d/%m/%Y') as fecha_final_formato  
            FROM tesopagoterceros te
            INNER JOIN meses me ON me.id = te.mes
            WHERE id_pago =?";

        $request = $this->select($sql, [$id]);

        if (!empty($request)) {
            $request["ajustes"] = intval($request["ajustes"]);
            $sqlRet = "SELECT * FROM tesoretenciones WHERE estado = 'S'";
            $retenciones = $this->select_all($sqlRet);

            $sqlIngresos = "SELECT * FROM tesoingresos WHERE estado = 'S'";
            $ingresos = $this->select_all($sqlIngresos);

            $arrRetenciones = [];
            $arrIngresos = [];

            foreach ($retenciones as $ret) {
                $arrRetenciones["R-".$ret["id"]] = ["nombre"=>$ret["nombre"],"codigo"=>$ret["codigo"]];
            }

            foreach ($ingresos as $ret) {
                $arrIngresos["I-".$ret["codigo"]] = ["nombre"=>$ret["nombre"],"codigo"=>$ret["codigo"]];
            }

            $sql = "SELECT * FROM tesopagoterceros_det WHERE id_pago =?";
            $detalle = $this->select_all($sql, [$id]);
            

            $arrDetalle = [];
            $visited = [];
            foreach ($detalle as $det) {
                $key = $det["tipo"]."-".$det["movimiento"];
                $arrNombre = $det["tipo"] == "R" ? $arrRetenciones[$key] : $arrIngresos[$key];
                $destino = $det["destino"];
                
                if($det["destino"] == "N"){
                    $destino = "Nacional";
                }else if($det["destino"] == "D"){
                    $destino = "Departamental";
                }else{
                    $destino = "Otros";
                }
                
                $detRetenciones = is_array($detalle) ? array_filter($detalle,fn($e) => $e["tipo"]."-".$e["movimiento"] == $key) : [];

                $total = 0;
                foreach($detRetenciones as &$ret){
                    $ret["id"] = $det["movimiento"];
                    $ret["destino"] = $det["destino"];
                    $ret["sigla"] = $det["tipo"];
                    $ret["codigo"] = $arrNombre["codigo"];
                    $ret["nombre"] = $arrNombre["nombre"];
                    $total+= $ret["valor"];
                }

                unset($ret);
                
                if(!isset($visited[$key])){
                    $visited[$key] = $key;
                    $arrDetalle[] = [
                        "sigla"=>$det["tipo"],
                        "id"=>$det["movimiento"],
                        "cc"=>$det["cc"],
                        "codigo"=>$arrNombre["codigo"],
                        "nombre"=>$arrNombre["nombre"],
                        "destino"=>$det["destino"],
                        "destino_nombre"=>$destino,
                        "total"=>$total,
                        "detalle"=>$detRetenciones
                    ];
                }
            }   

            $cuentaCaja = HelperContabilidad::getCuentaCaja();

            if($request["banco"] == $cuentaCaja){
                $formaPago = "caja";
            }else if($request["cheque"] !=""){
                $formaPago = "cheque";
            }else{
                $formaPago = "transferencia";
            }

            $request["forma"] = $formaPago;
            $request["tercero"] = getTercero($request["tercero"]);
            $request["tercero"]["codigo"] = $request["tercero"]["cedulanit"];
            $request["banco"] = HelperVarios::getCuentaBanco($request["banco"]);
            $request["retenciones"] = $arrDetalle;
        }

        return $request;
    }

    /**
     * Annuls the payment and its type 12 voucher (header and lines, through
     * VoucherStore, for $strUsuario).
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function delDatos($id, string $strUsuario = "")
    {
        $con = \App\Database::mysqli();
        $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->comprobante, (int) $id);
        if((new \Modules\Contabilidad\Comprobante\ComprobanteReader($con))->activeHeaderExists($key)){
            (new \Modules\Contabilidad\Comprobante\ComprobanteStore($con))->annul(
                $key,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );
        }
        $this->update("UPDATE tesopagoterceros SET estado =? WHERE id_pago = ? ", ["N", $id]);
    }

    public function selectRetenciones()
    {
        $sql = "SELECT cab.id,det.codigo,cab.nombre,cab.tipo,det.destino 
            FROM tesoretenciones cab
            INNER JOIN tesoretenciones_det det ON cab.codigo = det.codigo
            WHERE cab.estado = 'S' GROUP BY cab.codigo ORDER BY cab.codigo";

        $request = $this->select_all($sql);
        $total = count(is_countable($request) ? $request : (array) $request);
        if ($total > 0) {
            for ($i = 0; $i < $total; $i++) {
                $request[$i]['opcion_nombre'] = "Retención";
                $request[$i]['sigla'] = "R";
                $request[$i]['todo'] = "T";
            }
        }
        return $request;
    }

    public function selectIngresos()
    {
        $sql = "SELECT codigo,nombre,tipo,terceros as destino FROM tesoingresos WHERE estado = 'S' ORDER BY codigo";
        $request = $this->select_all($sql);
        $total = count(is_countable($request) ? $request : (array) $request);
        if ($total > 0) {
            for ($i = 0; $i < $total; $i++) {
                $request[$i]['opcion_nombre'] = "Ingreso";
                $request[$i]['sigla'] = "I";
                $request[$i]['todo'] = "T";
                $request[$i]['id'] = $request[$i]['codigo'];
            }
        }
        return $request;
    }

    public function selectRetencion($data)
    {
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $retencion = $data['retencion'];

        $sql = "SELECT coalesce(SUM(ret.valor),0) as valor 
            FROM humnomina_det_desc AS ret 
            INNER JOIN humnomina AS nom on ret.id_nom = nom.id_nom 
            INNER JOIN tesoretenciones te ON te.codigo = ret.tipo_retencion
            WHERE ret.tipo_descuento = 'RE' AND te.id = '$retencion' 
            AND nom.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' AND ret.estado = 'S'";

        $sqlConceptoCodigo = "SELECT T2.conceptoingreso as codigo 
            FROM tesoretenciones T1, tesoretenciones_det T2 
            WHERE T1.codigo = T2.codigo AND T1.id = '$retencion'";
        $codigo = $this->select($sqlConceptoCodigo)['codigo'];

        $sqlConcepto = "SELECT * FROM conceptoscontables_det 
            WHERE codigo='$codigo'
            AND tipo = 'RI'
            AND modulo=4 
            AND cc = '01' 
            ORDER BY fechainicial DESC";

        $arrConcepto = $this->select($sqlConcepto);

        $d["cc"] = $arrConcepto["cc"];
        $d['consecutivo'] = 0;
        $d['valor'] = $this->select($sql)['valor'];
        $d['cuenta'] = $arrConcepto['cuenta'];
        return $d;
    }

    public function selectPagoTerceros($data){
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $arrData = [];

        $sql = "SELECT tr.id_retencion,
            tr.valor,
            tp.banco,
            tp.id_pago,
            tr.valor,
            tp.tercero,
            tp.cc
            FROM tesopagotercerosvigant_retenciones AS tr
            LEFT JOIN tesopagotercerosvigant AS tp ON tp.id_pago=tr.id_egreso
            WHERE  tp.estado='S' AND tp.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            AND tr.id_retencion='$d[id]' ORDER BY tp.id_pago";

        $request = $this->select_all($sql);
        $condicion = $d['tipo'] == "C" ? "AND destino='$d[destino]' AND conceptoingreso!= '-1'" : "";

        foreach ($request as $req) {
            $sql = "SELECT * FROM tesoretenciones_det 
                WHERE codigo='$d[codigo]' $condicion 
                ORDER BY porcentaje DESC";

            $retenciones = $this->select_all($sql);
            foreach ($retenciones as $ret) {
                if ($ret['tipo'] == 'C' && $ret['destino'] != $d['destino']) {
                    continue;
                }

                $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ret[conceptoingreso]'
                    AND modulo='$ret[modulo]' 
                    AND tipo='RI' 
                    AND cc LIKE '$req[cc]' 
                    ORDER BY fechainicial DESC";

                $arrConcepto = $this->select($sql);
                if (!empty($arrConcepto['cuenta'])) {
                    $porcentaje = $ret['porcentaje'];
                    $valor = $ret['valor'];

                    if ($d['tipo'] == "C") {
                        if ($porcentaje <= 100) {
                            $valor = $req['valor'] * ($porcentaje / 100);
                        }
                    }

                    $d["cc"] = $req["cc"];
                    $d['consecutivo'] = $req['id_retencion'];
                    $d['cuenta'] = $arrConcepto['cuenta'];
                    $d['valor'] = $valor;

                    if ($valor > 0) {
                        array_push($arrData, $d);
                    }
                }
            }
        }

        return $arrData;
    }

    public function selectOrdenPago($data){
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $parametros = $data['parametros'];
        $arrData = [];

        if ($parametros == 1) {
            $sql = "SELECT DISTINCT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                tp.id_orden
                FROM tesoordenpago as tp
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                WHERE tp.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' AND tr.id_retencion='$d[id]'
                AND tp.estado!='R' AND tp.estado!='N' AND tp.tipo_mov='201'  ORDER BY tp.id_orden";
        } else {
            $sql = "SELECT tr.id_retencion,
                tr.valor,
                tp.base,
                tp.iva,
                te.id_egreso as id_orden
                FROM tesoordenpago AS tp
                INNER JOIN tesoegresos te ON tp.id_orden = te.id_orden
                INNER JOIN tesoordenpago_retenciones as tr ON tp.id_orden=tr.id_orden
                WHERE tp.estado!='N' AND te.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
                AND tr.id_retencion='$d[id]' 
                AND tp.tipo_mov='201'
                AND te.estado='S'
                AND te.tipo_mov='201'";
        }

        $request = $this->select_all($sql);
        foreach ($request as $req) {
            $sql = "SELECT valor, cc FROM tesoordenpago_det WHERE id_orden='$req[id_orden]'";
            $orden = $this->select_all($sql);
            $total = 0;

            foreach ($orden as $ord) {
                $total += $ord['valor'];
            }

            foreach ($orden as $ord) {
                if ($parametros == 1) {
                    $condicion = $d['tipo'] == "C" ? "AND destino='$d[destino]' AND conceptoingreso!= '-1'" : "";
                    $sql = "SELECT * FROM tesoretenciones_det WHERE codigo='$d[codigo]' $condicion ORDER BY porcentaje DESC";
                } else {
                    $condicion = $d['tipo'] == "C" ? "AND det.destino='$d[destino]'" : "";
                    $sql = "SELECT * FROM tesoretenciones cab 
                    INNER JOIN tesoretenciones_det det ON det.codigo = cab.codigo  
                    WHERE det.codigo='$d[codigo]' $condicion ORDER BY det.porcentaje DESC";
                }


                $retPorcentaje = $ord['valor'] / $total;
                $retenciones = $this->select_all($sql);

                foreach ($retenciones as $ret) {
                    if ($parametros != 1 && $ret['tipo'] == 'C' && $ret['destino'] != $d['destino']) {
                        continue;
                    }

                    $sql = "SELECT * FROM conceptoscontables_det 
                        WHERE codigo='$ret[conceptoingreso]'
                        AND modulo='$ret[modulo]' 
                        AND tipo='RI' 
                        AND cc LIKE '$ord[cc]' 
                        ORDER BY fechainicial DESC";

                    $arrConcepto = $this->select($sql);
                    if (!empty($arrConcepto['cuenta'])) {
                        $porcentaje = $ret['porcentaje'];
                        $valor = $req['valor'];
                        $valor = ($valor * ($porcentaje / 100)) * $retPorcentaje;

                        $d["cc"] = $ord["cc"];
                        $d['consecutivo'] = $req['id_orden'];
                        $d['cuenta'] = $arrConcepto['cuenta'];
                        $d['valor'] = $valor;

                        if ($valor > 0) {
                            array_push($arrData, $d);
                        }
                    }
                }
            }
        }

        return $arrData;
    }

    public function selectRecaudosTransferencias($data){
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $arrData = [];

        $sql = "SELECT DISTINCT td.ingreso,
            sum(td.valor) as valor,
            tr.banco as tercero_banco,
            tr.ncuentaban as cuenta_banco,
            tr.valortotal,
            tr.id_recaudo,
            tr.tercero
            FROM tesorecaudotransferencia_det td
            INNER JOIN tesorecaudotransferencia tr ON td.id_recaudo=tr.id_recaudo
            WHERE tr.estado='S' 
            AND tr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            AND td.ingreso='$d[codigo]' GROUP BY td.ingreso";

        $request = $this->select_all($sql);


        foreach ($request as $req) {
            $sql = "SELECT * FROM  tesoingresos_det 
                WHERE codigo='$d[codigo]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$d[codigo]')";
            $ingresos = $this->select_all($sql);

            foreach ($ingresos as $ingr) {
                $sql = "SELECT * FROM conceptoscontables_det WHERE codigo='$ingr[concepto]'
                    AND modulo='4' AND tipo='C' AND cuenta LIKE '2%' 
                    ORDER BY fechainicial DESC";

                $arrConcepto = $this->select($sql);

                if (!empty($arrConcepto['cuenta'])) {
                    $porcentaje = $ingr['porcentaje'];
                    $d['valor'] = $req['valor'] * ($porcentaje / 100);
                    $d['cuenta'] = $arrConcepto['cuenta'];
                    $d['cc'] = $arrConcepto['cc'];
                    $d['consecutivo'] = $req['id_recaudo'];

                    if ($d['valor'] > 0) {
                        array_push($arrData, $d);
                    }
                }
            }
        }

        return $arrData;
    }

    public function selectRecaudosPropios($data){
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $arrData = [];

        $sql = "SELECT DISTINCT td.ingreso,
        sum(td.valor) as valor,
        trc.cuentabanco,
        trc.cuentacaja,
        trc.id_recibos,
        tr.tercero,
        tc.ncuentaban as cuenta_banco,
        tc.tercero as tercero_banco,
        trc.id_recaudo
        FROM tesosinreciboscaja_det td
        INNER JOIN tesosinreciboscaja trc ON td.id_recibos=trc.id_recibos
        LEFT JOIN tesosinrecaudos tr ON trc.id_recaudo=tr.id_recaudo
        LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
        WHERE trc.estado='S' 
        AND tr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
        AND td.ingreso='$d[codigo]' 
        GROUP BY trc.id_recibos";

        $request = $this->select_all($sql);

        foreach ($request as $req) {
            $sql = "SELECT * FROM  tesoingresos_det 
                WHERE codigo='$d[codigo]'
                AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '$d[codigo]')";

            $ingresos = $this->select_all($sql);
            foreach ($ingresos as $ingr) {
                $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ingr[concepto]'
                    AND modulo='4' 
                    AND tipo='C' 
                    AND (cuenta LIKE '4%' OR cuenta LIKE '2%'
                    OR cuenta LIKE '4%' OR cuenta LIKE '3%' OR cuenta LIKE '1%')
                    ORDER BY fechainicial DESC";

                $arrConcepto = $this->select($sql);
                if (!empty($arrConcepto)) {
                    $porcentaje = $ingr['porcentaje'];
                    $d['valor'] = $req['valor'] * ($porcentaje / 100);
                    $d['cuenta'] = $arrConcepto['cuenta'];
                    $d['cc'] = $arrConcepto['cc'];
                    $d['consecutivo'] = $req['id_recaudo'];

                    if ($d['valor'] > 0) {
                        array_push($arrData, $d);
                        break;
                    }
                }
            }
        }

        return $arrData;
    }

    public function selectRecaudos($data){
        $d = $data['data'];
        $fechaInicial = $data["fecha_inicial"];
        $fechaFinal = $data["fecha_final"];
        $arrData = [];

        $sql = "SELECT trd.ingreso,
            trd.valor,
            trc.cuentabanco,
            trc.cuentacaja,
            trc.id_recibos,
            tr.id_recaudo,
            tr.tercero,
            tc.ncuentaban as cuenta_banco,
            tc.tercero as tercero_banco
            FROM tesorecaudos tr
            INNER JOIN tesorecaudos_det trd ON tr.id_recaudo=trd.id_recaudo
            LEFT JOIN tesoreciboscaja trc ON tr.id_recaudo=trc.id_recaudo
            LEFT JOIN tesobancosctas as tc ON tc.cuenta = trc.cuentabanco
            WHERE tr.estado='P' AND tr.fecha BETWEEN '$fechaInicial' AND '$fechaFinal'
            AND trd.ingreso='$d[codigo]' AND trc.tipo=3";

        $request = $this->select_all($sql);
        foreach ($request as $req) {
            $sql = "SELECT * FROM  tesoingresos_det 
                WHERE codigo='$req[ingreso]'
                AND vigencia =
                (
                    SELECT MAX(vigencia) 
                    FROM tesoingresos_det
                    WHERE codigo = '$req[ingreso]'
                )";

            $ingresos = $this->select_all($sql);
            foreach ($ingresos as $ingr) {
                $sql = "SELECT * FROM conceptoscontables_det 
                    WHERE codigo='$ingr[concepto]'
                    AND modulo='4' 
                    AND tipo='C' 
                    AND cuenta LIKE '2%' 
                    ORDER BY fechainicial DESC";

                $arrConcepto = $this->select($sql);
                if (!empty($arrConcepto['cuenta'])) {
                    $porcentaje = $ingr['porcentaje'];
                    $d['valor'] = $req['valor'] * ($porcentaje / 100);
                    $d['cuenta'] = $arrConcepto['cuenta'];
                    $d['cc'] = $arrConcepto['cc'];
                    $d['consecutivo'] = $req['id_recaudo'];

                    if ($d['valor'] > 0) {
                        array_push($arrData, $d);
                    }
                }
            }
        }

        return $arrData;
    }

    public function selectParametros()
    {
        $sql = "SELECT conta_pago FROM tesoparametros";
        $request = $this->select($sql)['conta_pago'];
        return $request;
    }

    public function selectCodigoRetencion()
    {
        $id = HelperNomina::getParametrosNomina()['retencion'];
        $sql = "SELECT COALESCE(codigo,'') as codigo FROM tesoretenciones WHERE  id = $id";
        $request = $this->select($sql)['codigo'];
        return $request;
    }
}
