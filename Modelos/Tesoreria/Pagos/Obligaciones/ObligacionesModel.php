<?php
class ObligacionesModel extends Mysql
{
    private $data;
    private $id;

    /** Último valor de "fechainicial" hallado al buscar conceptos contables (el legado lo arrastra entre consultas). */
    private $fechaCausa = "";

    /** Caché de centros de costo por sección presupuestal. */
    private $arrCentros = [];

    function __construct(){
        parent::__construct();
    }

    /*************************************************************
     * CATÁLOGOS Y DATOS INICIALES
     *************************************************************/

    /**
     * Tipos de movimiento permitidos al usuario (equivale al select "tipomovimiento" del legado).
     */
    public function selectTiposMovimiento(string $usuario){
        $sql = "SELECT * FROM permisos_movimientos WHERE usuario = ? AND estado = 'T'";
        $request = $this->select_all($sql,[$usuario]);
        $arrData = [];

        if(count($request) == 1){
            $sql = "SELECT * FROM tipo_movdocumentos WHERE estado = 'S' AND modulo = 4 AND (id = '2' OR id = '4')";
            $request = $this->select_all($sql);
            foreach ($request as $r) {
                $v = array_values($r);
                $arrData[] = ["codigo"=>$v[0].$v[1],"nombre"=>$v[2]];
            }
        }else{
            $sql = "SELECT codmov, tipomov FROM permisos_movimientos
            WHERE usuario = ? AND estado = 'S' AND modulo = '4' AND transaccion = 'TPA'";
            $request = $this->select_all($sql,[$usuario]);
            foreach ($request as $r) {
                $arrData[] = ["codigo"=>$r["codmov"],"nombre"=>$r["tipomov"]];
            }
        }
        return $arrData;
    }

    /**
     * Retenciones/descuentos activos (select "retencion" del legado).
     * El porcentaje se toma por posición (columna 5) igual que en teso-egreso-ccpet.php.
     */
    public function selectRetenciones(){
        $sql = "SELECT * FROM tesoretenciones WHERE estado = 'S'";
        $request = $this->select_all($sql);
        $arrData = [];
        foreach ($request as $r) {
            $v = array_values($r);
            $arrData[] = [
                "id"=>$r["id"],
                "codigo"=>$r["codigo"],
                "nombre"=>$r["nombre"],
                "porcentaje"=>$v[5],
                "iva"=>$v[7]
            ];
        }
        return $arrData;
    }

    public function selectRetencion($id){
        $sql = "SELECT * FROM tesoretenciones WHERE id = ? AND estado = 'S'";
        $request = $this->select($sql,[$id]);
        if(!empty($request)){
            $v = array_values($request);
            return [
                "id"=>$request["id"],
                "codigo"=>$request["codigo"],
                "nombre"=>$request["nombre"],
                "porcentaje"=>$v[5],
                "iva"=>$v[7]
            ];
        }
        return [];
    }

    public function selectRedondeoMiles(){
        $request = $this->select("SELECT redondeo_miles FROM configbasica");
        return !empty($request) && $request["redondeo_miles"] == "S";
    }

    public function selectCuentaPagar(){
        $request = $this->select_all("SELECT * FROM cuentapagar WHERE estado = 'S'");
        $cuenta = "";
        foreach ($request as $r) {
            $cuenta = array_values($r)[1];
        }
        return $cuenta;
    }

    public function selectConsecutivoOrden(){
        $request = $this->select("SELECT MAX(id_orden) AS id FROM tesoordenpago");
        return intval($request["id"]) + 1;
    }

    public function selectContaPago(){
        $request = $this->select("SELECT conta_pago FROM tesoparametros");
        return $request["conta_pago"] ?? "";
    }

    public function selectNotificacionEmbargo(string $tercero){
        $sql = "SELECT * FROM teso_notificacion_embargo WHERE cedula = ? ORDER BY id DESC";
        return $this->select($sql,[$tercero]);
    }

    /**
     * Obligaciones del tercero marcadas como comisión (validarComision del legado).
     */
    public function selectComisionesTercero(string $tercero){
        $sql = "SELECT ord.id_orden AS obligacion,
        DATE_FORMAT(ord.fecha,'%d/%m/%Y') AS fecha,
        ord.tercero,
        ord.conceptorden AS concepto,
        ord.valorpagar AS valor_obligacion
        FROM tesoordenpago ord
        INNER JOIN tesoordenpago_comision co ON co.orden_id = ord.id_orden
        WHERE co.comision = 'S' AND ord.tercero = ? AND ord.tipo_mov = '201' AND ord.estado != 'R'";
        return $this->select_all($sql,[$tercero]);
    }

    public function selectFuncionAuditoria(){
        $request = $this->select("SELECT id FROM teso_funciones WHERE nombre = 'Obligacion'");
        return $request["id"] ?? 0;
    }

    /*************************************************************
     * REGISTRO PRESUPUESTAL
     *************************************************************/

    public function selectNombreTercero(string $tercero){
        $sql = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = ?";
        $request = $this->select($sql,[$tercero]);
        if(empty($request)){
            return "";
        }
        return implode(" ",array_filter([
            $request["nombre1"],
            $request["nombre2"],
            $request["apellido1"],
            $request["apellido2"],
            $request["razonsocial"]
        ]));
    }

    /**
     * Valida el RP y retorna su cabecera. Retorna un string con el error cuando no es posible usarlo.
     */
    public function selectRp($rp, $vigencia){
        $saldo = $this->selectSaldoRp($rp,$vigencia);
        if($saldo == 0){
            return "Este registro presupuestal no tiene saldo.";
        }

        $sql = "SELECT id FROM ccpetdc WHERE vigencia = ? AND consvigencia = ? AND estado = 'S'";
        $destino = $this->select($sql,[$vigencia,$rp]);
        if(empty($destino)){
            return "Este registro presupuestal no tiene radicado de destino de compra, consulte con el contador de la entidad.";
        }

        $sql = "SELECT idcdp, vigenciacdp FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
        $request = $this->select($sql,[$rp,$vigencia]);
        if(empty($request)){
            return "Registro presupuestal incorrecto.";
        }

        $sql = "SELECT
            rp.detalle,
            cdp.consvigencia AS cdp,
            rp.valor,
            rp.tercero,
            co.cesion_contrato
        FROM ccpetrp rp
        LEFT JOIN ccpetcdp cdp ON rp.idcdp = cdp.consvigencia AND rp.vigencia = cdp.vigencia
        LEFT JOIN ccp_registro_contrato co ON co.contrato = rp.contrato
        WHERE cdp.consvigencia = ?
        AND rp.consvigencia = ?
        AND rp.vigencia = ?
        AND cdp.vigencia = ?
        AND rp.tipo_mov = '201'
        AND cdp.tipo_mov = '201'
        ORDER BY rp.vigencia, rp.consvigencia, cdp.objeto, rp.estado";
        $info = $this->select($sql,[$request["idcdp"],$rp,$vigencia,$request["vigenciacdp"]]);
        if(empty($info)){
            return "Registro presupuestal incorrecto.";
        }

        $tercero = $info["cesion_contrato"] != "" ? $info["cesion_contrato"] : $info["tercero"];
        return [
            "cdp"=>$info["cdp"],
            "detallecdp"=>$info["detalle"],
            "detallegreso"=>str_replace('"',"",$info["detalle"]),
            "valorrp"=>$info["valor"],
            "saldorp"=>$saldo,
            "idDestinoCompra"=>$destino["id"],
            "tercero"=>["cedulanit"=>$tercero,"nombre"=>$this->selectNombreTercero($tercero)],
            "regimen"=>$this->selectRegimen($tercero)
        ];
    }

    public function selectRegimen(string $tercero){
        $request = $this->select("SELECT * FROM terceros WHERE cedulanit = ? AND estado = 'S'",[$tercero]);
        return !empty($request) ? array_values($request)[17] : "";
    }

    /**
     * Detalle (rubros) del RP con su saldo disponible y las cuentas contables parametrizadas en el destino de compra.
     * Los índices de columna son los mismos que usa teso-egreso-ccpet.php sobre ccpetrp_detalle.
     */
    public function selectRpDetalle($rp, $vigencia, $idDestinoCompra, $sumarauto = 0){
        $sql = "SELECT * FROM ccpetrp_detalle
        WHERE consvigencia = (
            SELECT consvigencia FROM ccpetrp
            WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'
        )
        AND vigencia = ? AND tipo_mov = '201' AND valor > 0";
        $request = $this->select_all($sql,[$rp,$vigencia,$vigencia]);
        $maxVersion = $this->selectVersionGastos();
        $arrData = [];
        $restante = floatval($sumarauto);

        foreach ($request as $r) {
            $r = array_values($r);
            $saldo = $this->selectSaldoRpCuenta(
                $r[2],$r[3],$vigencia,$r[5],$r[4],$r[11],$r[16],$r[14],$r[17],$r[18],$r[22],$r[23]
            );

            if($sumarauto > 0){
                $valor = $restante > 0 ? min($saldo,$restante) : 0;
                $restante -= $valor;
            }else{
                $valor = $saldo;
            }

            $nombreFuente = $this->selectNombreFuente($r[5]);
            $nombreProducto = "";
            if($r[4] != ""){
                $nombreProducto = strlen($r[4]) == 5 ? $this->selectNombreServicio($r[4]) : $this->selectNombreProducto($r[4]);
            }
            $sector = substr($r[11],0,2);
            $cuentaCont = $this->selectCuentaContableDestino($vigencia,$idDestinoCompra,$r[3],$r[4],$r[5],$r[11],$r[14],$r[12],$r[17],$r[16]);

            $arrData[] = [
                "dcuentas"=>$r[3],
                "dncuentas"=>$this->selectNombreCuenta($r[3],$maxVersion),
                "dvigenciaGasto"=>$r[14],
                "dseccion_presupuestal"=>$r[17],
                "dnombreseccion_presupuestal"=>$this->selectNombreSeccion($r[17]),
                "dtipo_gasto"=>$r[18],
                "ddivipola"=>$r[19],
                "dchip"=>$r[20],
                "darea"=>$r[21],
                "ddetallesectorial"=>$r[22],
                "dmeta"=>$r[23],
                "drecursos"=>$r[5],
                "dnrecursos"=>$nombreFuente,
                "productoServicio"=>$r[4],
                "nombreProductoServicio"=>$nombreProducto,
                "indicador_producto"=>$r[11],
                "bpim"=>$r[16],
                "medio_pago"=>$r[12],
                "sector"=>$sector,
                "nombreSector"=>$this->selectNombreSector($sector),
                "dvalores"=>$valor,
                "dvaloresoc"=>$saldo,
                "cuentaDebito"=>$cuentaCont["cuenta_debito"],
                "cuentaCredito"=>$cuentaCont["cuenta_credito"],
                "contabiliza"=>$cuentaCont["contabiliza"],
                "tieneCuentasAdd"=>$cuentaCont["tiene_add"],
                "idDetalleDestino"=>$cuentaCont["id"]
            ];
        }
        return $arrData;
    }

    /**
     * Cuentas contables parametrizadas para el rubro en el destino de compra (pestaña Contabilidad).
     */
    public function selectCuentaContableDestino($vigencia,$idDestino,$cuenta,$producto,$fuente,$indicador,$vigGasto,$medioPago,$seccion,$bpim){
        $sql = "SELECT cuenta_debito, cuenta_credito, contabiliza, id FROM ccpetdc_detalle
        WHERE vigencia = ? AND consvigencia = ? AND cuenta = ? AND productoservicio = ?
        AND fuente = ? AND indicador_producto = ? AND cod_vigenciag = ? AND medio_pago = ?
        AND seccion_presupuestal = ? AND bpim = ?";
        $request = $this->select($sql,[$vigencia,$idDestino,$cuenta,$producto,$fuente,$indicador,$vigGasto,$medioPago,$seccion,$bpim]);

        $info = ["cuenta_debito"=>"","cuenta_credito"=>"","contabiliza"=>false,"tiene_add"=>false,"id"=>""];
        if(!empty($request)){
            $info["cuenta_debito"] = $request["cuenta_debito"];
            $info["cuenta_credito"] = $request["cuenta_credito"];
            $info["contabiliza"] = $request["contabiliza"] == "S";
            $info["id"] = $request["id"];
            $add = $this->select("SELECT COUNT(*) AS total FROM ccpetdc_cuentasadd WHERE id_detalle = ?",[$request["id"]]);
            $info["tiene_add"] = $add["total"] > 0;
        }
        return $info;
    }

    /**
     * Retenciones asociadas al destino de compra (cálculo automático inicial de la pestaña Retenciones).
     */
    public function selectRetencionesDestino($idDestino, $base, $iva, $redondeoMiles){
        $sql = "SELECT idretencion, porcentaje FROM ccpetdc_retenciones WHERE iddestino = ?";
        $request = $this->select_all($sql,[$idDestino]);
        $arrData = [];

        foreach ($request as $r) {
            $ret = $this->selectRetencion($r["idretencion"]);
            if(empty($ret)){
                continue;
            }
            $baseCalculo = $ret["iva"] == 1 ? $iva : $base;
            $valor = round(($baseCalculo * floatval($r["porcentaje"])) / 100);
            $valor = $redondeoMiles ? round($valor,-3) : round($valor,0);

            $arrData[] = [
                "ddescuentos"=>$r["idretencion"],
                "dndescuentos"=>$ret["codigo"]." - ".$ret["nombre"],
                "dporcentajes"=>$r["porcentaje"],
                "ddesvalores"=>$valor,
                "dbases"=>$baseCalculo,
                "dmanual"=>$baseCalculo
            ];
        }
        return $arrData;
    }

    /**
     * Pagos anteriores del RP que pueden sumarse a la base de retención.
     */
    public function selectPagosAnteriores($rp, $vigencia){
        $sql = "SELECT id_orden, fecha, id_rp, tercero, base FROM tesoordenpago
        WHERE estado <> 'N' AND estado <> 'R' AND vigencia = ? AND id_rp = ? AND tipo_mov = '201'";
        $request = $this->select_all($sql,[$vigencia,$rp]);
        $arrData = [];

        foreach ($request as $r) {
            $bases = $this->select("SELECT SUM(valor) AS total FROM tesoordenpago_bases WHERE id_ordenbase = ?",[$r["id_orden"]]);
            $pagos = $this->select("SELECT SUM(valor) AS total FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'",[$r["id_orden"]]);
            $arrData[] = [
                "pcxp"=>$r["id_orden"],
                "pfecha"=>$r["fecha"],
                "prp"=>$r["id_rp"],
                "pter"=>$r["tercero"],
                "nter"=>$this->selectNombreTercero($r["tercero"]),
                "pvalores"=>floatval($pagos["total"]) - floatval($bases["total"]),
                "pagos"=>false
            ];
        }
        return $arrData;
    }

    /**
     * Pagos autorizados de una entrada de servicio.
     */
    public function selectPagosAutorizados($servicio, $vigencia){
        $sql = "SELECT d.codcompro, d.valor, d.numpago, d.estado
        FROM inv_servicio s
        INNER JOIN inv_servicio_det d ON s.codcompro = d.codcompro
        WHERE !(s.estado = 'R' OR s.estado = 'P')
        AND s.vigencia = ? AND s.codcompro = ? AND d.liberado = '1'
        ORDER BY d.numpago ASC";
        $request = $this->select_all($sql,[$vigencia,$servicio]);
        $arrData = [];
        foreach ($request as $r) {
            $bloqueado = $r["estado"] == "P";
            $arrData[] = [
                "codcompro"=>$r["codcompro"],
                "posicion"=>$r["numpago"],
                "valauto"=>$r["valor"],
                "salauto"=>0,
                "bloqueos"=>$bloqueado ? 1 : 0,
                "agrega"=>!$bloqueado
            ];
        }
        return $arrData;
    }

    /*************************************************************
     * SALDOS DEL RP (equivalen a generaSaldoRPccpet y generaSaldoRPxcuentaccpet)
     *************************************************************/

    private function sumar(string $sql, array $params){
        $request = $this->select($sql,$params);
        return floatval($request["total"] ?? 0);
    }

    public function selectSaldoRp($rp, $vigencia){
        $fechaInicial = $vigencia."-01-01";
        $fechaFinal = $vigencia."-12-31";

        $entrada = $this->sumar("SELECT SUM(RD.valor) AS total FROM ccpetrp R
        INNER JOIN ccpetrp_detalle RD ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
        WHERE R.consvigencia = ? AND R.vigencia = ? AND R.tipo_mov = '201' AND NOT(R.estado = 'N') AND RD.valor > 0
        AND R.fecha BETWEEN ? AND ?",[$rp,$vigencia,$fechaInicial,$fechaFinal]);

        $ordenes = $this->sumar("SELECT SUM(TD.valor) AS total FROM tesoordenpago T
        INNER JOIN tesoordenpago_det TD ON T.id_orden = TD.id_orden AND TD.tipo_mov = T.tipo_mov
        WHERE T.id_rp = ? AND T.vigencia = ? AND T.estado != 'R' AND T.estado != 'N' AND T.tipo_mov = '201'
        AND T.fecha BETWEEN ? AND ?",[$rp,$vigencia,$fechaInicial,$fechaFinal]);

        $nominas = $this->sumar("SELECT SUM(HNP.valor) AS total FROM humnom_presupuestal HNP
        INNER JOIN hum_nom_cdp_rp HNR ON HNR.nomina = HNP.id_nom
        WHERE HNR.rp = ? AND HNR.vigencia = ? AND NOT(HNR.estado = 'N' OR HNR.estado = 'R')",[$rp,$vigencia]);

        $reversadoOrdenes = $this->sumar("SELECT SUM(TD.valor) AS total FROM tesoordenpago T
        INNER JOIN tesoordenpago_det TD ON TD.id_orden = T.id_orden AND TD.tipo_mov = T.tipo_mov
        WHERE T.id_rp = ? AND T.vigencia = ? AND (T.tipo_mov = '401' OR T.tipo_mov = '402')
        AND T.fecha BETWEEN ? AND ?",[$rp,$vigencia,$fechaInicial,$fechaFinal]);

        $reversadoRp = $this->sumar("SELECT SUM(RD.valor) AS total FROM ccpetrp R
        INNER JOIN ccpetrp_detalle RD ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
        WHERE R.consvigencia = ? AND R.vigencia = ? AND (R.tipo_mov = '401' OR R.tipo_mov = '402')
        AND NOT(R.estado = 'N') AND RD.valor > 0 AND R.fecha BETWEEN ? AND ?",[$rp,$vigencia,$fechaInicial,$fechaFinal]);

        return round($entrada - ($ordenes + $nominas) + $reversadoOrdenes - $reversadoRp,2);
    }

    public function selectSaldoRpCuenta($rp,$cuenta,$vigencia,$fuente,$producto,$indicador,$bpim,$vigGasto,$seccion,$tipoGasto,$detSectorial,$meta){
        $fechaInicial = $vigencia."-01-01";
        $fechaFinal = $vigencia."-12-31";

        $entrada = $this->sumar("SELECT SUM(RD.valor) AS total FROM ccpetrp R, ccpetrp_detalle RD
        WHERE R.consvigencia = ? AND RD.fuente = ? AND RD.productoservicio = ? AND RD.indicador_producto = ?
        AND RD.bpim = ? AND RD.codigo_vigenciag = ? AND RD.seccion_presupuestal = ? AND RD.tipo_gasto = ?
        AND R.vigencia = ? AND R.tipo_mov = '201' AND RD.consvigencia = R.consvigencia AND NOT(R.estado = 'N')
        AND RD.cuenta = ? AND RD.tipo_mov = '201' AND RD.vigencia = ?
        AND (RD.detalle_sectorial = ? OR RD.detalle_sectorial = 0) AND (RD.meta = ? OR RD.meta = 0)
        AND RD.valor > 0 AND R.fecha BETWEEN ? AND ?",
        [$rp,$fuente,$producto,$indicador,$bpim,$vigGasto,$seccion,$tipoGasto,$vigencia,$cuenta,$vigencia,$detSectorial,$meta,$fechaInicial,$fechaFinal]);

        $ordenes = $this->sumar("SELECT SUM(TD.valor) AS total FROM tesoordenpago T, tesoordenpago_det TD
        WHERE T.id_rp = ? AND T.vigencia = ? AND TD.fuente = ? AND TD.productoservicio = ? AND TD.indicador_producto = ?
        AND TD.bpim = ? AND TD.codigo_vigenciag = ? AND TD.seccion_presupuestal = ? AND TD.tipo_gasto = ?
        AND NOT(T.estado = 'N') AND T.tipo_mov = '201' AND T.id_orden = TD.id_orden AND TD.cuentap = ?
        AND (TD.detalle_sectorial = ? OR TD.detalle_sectorial = 0) AND (TD.meta = ? OR TD.meta = 0)
        AND T.fecha BETWEEN ? AND ?",
        [$rp,$vigencia,$fuente,$producto,$indicador,$bpim,$vigGasto,$seccion,$tipoGasto,$cuenta,$detSectorial,$meta,$fechaInicial,$fechaFinal]);

        $nominas = $this->sumar("SELECT SUM(HNP.valor) AS total FROM hum_nom_cdp_rp HNR, humnom_presupuestal HNP
        WHERE HNR.rp = ? AND HNR.nomina = HNP.id_nom AND HNR.vigencia = ? AND NOT(HNR.estado = 'N' OR HNR.estado = 'R')",
        [$rp,$vigencia]);

        $reversadoOrdenes = $this->sumar("SELECT SUM(TD.valor) AS total FROM tesoordenpago T, tesoordenpago_det TD
        WHERE T.id_rp = ? AND T.vigencia = ? AND (T.tipo_mov = '401' OR T.tipo_mov = '402') AND TD.fuente = ?
        AND TD.productoservicio = ? AND TD.indicador_producto = ? AND TD.bpim = ? AND TD.codigo_vigenciag = ?
        AND TD.seccion_presupuestal = ? AND TD.tipo_gasto = ? AND (TD.detalle_sectorial = ? OR TD.detalle_sectorial = 0)
        AND (TD.meta = ? OR TD.meta = 0) AND T.id_orden = TD.id_orden AND TD.cuentap = ?
        AND T.fecha BETWEEN ? AND ?",
        [$rp,$vigencia,$fuente,$producto,$indicador,$bpim,$vigGasto,$seccion,$tipoGasto,$detSectorial,$meta,$cuenta,$fechaInicial,$fechaFinal]);

        $reversadoRp = $this->sumar("SELECT SUM(RD.valor) AS total FROM ccpetrp R, ccpetrp_detalle RD
        WHERE R.consvigencia = ? AND R.vigencia = ? AND (R.tipo_mov = '401' OR R.tipo_mov = '402')
        AND RD.consvigencia = R.consvigencia AND (RD.tipo_mov = '401' OR RD.tipo_mov = '402') AND RD.vigencia = ?
        AND NOT(R.estado = 'N') AND RD.cuenta = ? AND RD.fuente = ? AND RD.productoservicio = ?
        AND RD.indicador_producto = ? AND RD.bpim = ? AND RD.codigo_vigenciag = ? AND RD.seccion_presupuestal = ?
        AND RD.tipo_gasto = ? AND (RD.detalle_sectorial = ? OR RD.detalle_sectorial = 0)
        AND (RD.meta = ? OR RD.meta = 0) AND RD.valor > 0 AND R.fecha BETWEEN ? AND ?",
        [$rp,$vigencia,$vigencia,$cuenta,$fuente,$producto,$indicador,$bpim,$vigGasto,$seccion,$tipoGasto,$detSectorial,$meta,$fechaInicial,$fechaFinal]);

        return $entrada - ($ordenes + $nominas) + $reversadoOrdenes - $reversadoRp;
    }

    /*************************************************************
     * NOMBRES DE CATÁLOGOS
     *************************************************************/

    public function selectVersionGastos(){
        $request = $this->select("SELECT MAX(version) AS version FROM cuentasccpet");
        return $request["version"] ?? "%";
    }

    public function selectNombreCuenta($cuenta, $version = "%"){
        $request = $this->select("SELECT nombre FROM cuentasccpet WHERE codigo = ? AND version LIKE ?",[$cuenta,$version]);
        return $request["nombre"] ?? "";
    }

    public function selectNombreFuente($fuente){
        $request = $this->select("SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = ?",[$fuente]);
        if(!empty($request) && $request["fuente_financiacion"] != ""){
            return $request["fuente_financiacion"];
        }
        $request = $this->select("SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = ?",[$fuente]);
        return $request["nombre"] ?? "";
    }

    public function selectNombreSeccion($seccion){
        $request = $this->select("SELECT nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = ?",[$seccion]);
        return $request["nombre"] ?? "";
    }

    public function selectNombreServicio($codigo){
        $request = $this->select("SELECT titulo FROM ccpetservicios WHERE grupo = ?",[$codigo]);
        return $request["titulo"] ?? "";
    }

    public function selectNombreProducto($codigo){
        $request = $this->select("SELECT titulo FROM ccpetbienestransportables WHERE grupo = ?",[$codigo]);
        return $request["titulo"] ?? "";
    }

    public function selectNombreSector($codigo){
        $request = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo = ?",[$codigo]);
        return $request["nombre"] ?? "";
    }

    public function selectCentroCosto($seccion){
        $key = (string)$seccion;
        if(!isset($this->arrCentros[$key])){
            $sql = "SELECT id_cc FROM centrocostos_seccionpresupuestal WHERE (id_sp = ? OR id_sp = ?)";
            $request = $this->select($sql,[intval($seccion),$key]);
            $this->arrCentros[$key] = $request["id_cc"] ?? "";
        }
        return $this->arrCentros[$key];
    }

    /*************************************************************
     * GUARDADO DE LA ORDEN DE PAGO (obligación)
     *************************************************************/

    /**
     * Crea la obligación: comprobante contable (tipo 11), afectación del RP, orden de pago y sus tablas hijas.
     * Debe ejecutarse dentro de una transacción abierta por el controlador.
     *
     * @return int Consecutivo (id_orden) de la obligación creada.
     */
    public function insertDatos(array $data){
        $this->data = $data;
        $fecha = $data["fecha"];
        $vigencia = $data["vigencia"];
        $tercero = $data["tercero"]["cedulanit"];
        $detalle = $data["detalle"];
        $totalc = floatval($data["totalc"]);
        $usuario = $_SESSION["nickusu"];

        $opcion = $this->selectContaPago();
        $consec = $this->selectConsecutivoOrden();

        if($data["selectipo"] == "servicio"){
            $this->updateServicio($data,$consec);
        }

        if($opcion == "1"){
            $this->contabilizarRetenciones($data,$consec);
        }

        //Cabecera del comprobante de causación
        $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
        VALUES(?,?,?,?,?,?,?,?,?)";
        $idcomp = $this->insert($sql,[$consec,11,$fecha,$data["detallegreso"],0,$totalc,$totalc,0,"1"]);

        //IVA descontable
        $cuentaIvaDesc = "";
        if($data["ivaDescontable"] == "2" && $data["cuentaIvaDescontable"] != ""){
            $cuentaIvaDesc = $data["cuentaIvaDescontable"];
            $this->insert("INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES(?,?)",[$consec,$cuentaIvaDesc]);
        }

        //Causación por rubro
        foreach ($detalle as $d) {
            if(!$d["contabiliza"] || floatval($d["dvalores"]) <= 0 || $d["cuentaCredito"] == "N/A"){
                continue;
            }
            $cc = $this->selectCentroCosto($d["dseccion_presupuestal"]);
            $valorDesc = 0;
            if($cuentaIvaDesc != ""){
                $valorDesc = round((floatval($d["dvalores"]) / floatval($data["valor"])) * floatval($data["iva"]),2);
            }
            $nombre = "Causacion ".$d["dncuentas"];
            $this->insertComprobanteDet($consec,$d["cuentaCredito"],$tercero,$cc,$nombre,0,floatval($d["dvalores"]) - $valorDesc,$vigencia);
            $this->insertComprobanteDet($consec,$d["cuentaDebito"],$tercero,$cc,$nombre,floatval($d["dvalores"]) - $valorDesc,0,$vigencia);

            if($valorDesc > 0){
                $nombre = "Iva descontable ".$d["dncuentas"];
                $this->insertComprobanteDet($consec,$d["cuentaCredito"],$tercero,$cc,$nombre,0,$valorDesc,$vigencia);
                $this->insertComprobanteDet($consec,$cuentaIvaDesc,$tercero,$cc,$nombre,$valorDesc,0,$vigencia);
            }
        }

        //Afectación presupuestal del RP
        foreach ($detalle as $d) {
            $sql = "UPDATE ccpetrp_detalle SET saldo = saldo - ?
            WHERE cuenta = ? AND consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
            $this->update($sql,[$d["dvalores"],$d["dcuentas"],$data["rp"],$vigencia]);
        }
        $sql = "UPDATE ccpetrp SET saldo = saldo - ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
        $this->update($sql,[$data["valoregreso"],$data["rp"],$vigencia]);
        $rp = $this->select("SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        if(!empty($rp) && $rp["saldo"] == 0){
            $this->update("UPDATE ccpetrp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        }

        //Encabezado de la orden de pago
        $sql = "INSERT INTO tesoordenpago(
            id_comp,fecha,vigencia,id_rp,cc,tercero,conceptorden,valorrp,saldo,valorpagar,cuentapagar,
            valorretenciones,estado,base,iva,anticipo,user,tipo_mov,medio_pago
        ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $idorden = $this->insert($sql,[
            $idcomp,
            $fecha,
            $vigencia,
            $data["rp"],
            "",
            $tercero,
            $data["detallegreso"],
            $data["valorrp"],
            $data["saldorp"],
            $totalc,
            $data["cuentapagar"],
            $data["totaldes"],
            "S",
            $data["base"],
            $data["iva"],
            $data["anticipo"] ? "S" : "",
            $usuario,
            "201",
            $data["medioDePago"]
        ]);

        //El comprobante se creó con el consecutivo estimado; deben coincidir
        if($idorden != $consec){
            throw new Exception("El consecutivo de la orden de pago cambió durante el guardado ($consec != $idorden), intente de nuevo.");
        }

        $this->insert("INSERT INTO tesoordenpago_comision (orden_id,comision) VALUES(?,?)",[$idorden,$data["comision"] ? "S" : "N"]);

        //Detalle de la orden de pago
        foreach ($detalle as $d) {
            $sql = "INSERT INTO tesoordenpago_cuenta(
                id_orden,cuenta_deb,cuenta_cred,rubro,fuente,productoservicio,indicador_producto,tipo_mov,usuario,
                estado,bpim,seccion_presupuestal,tipo_gasto,codigo_vigenciag,medio_pago
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $idorden,
                $d["cuentaDebito"],
                $d["cuentaCredito"],
                $d["dcuentas"],
                $d["drecursos"],
                $d["productoServicio"],
                $d["indicador_producto"],
                $data["tipomovimiento"],
                $usuario,
                "S",
                $d["bpim"],
                $d["dseccion_presupuestal"],
                $d["dtipo_gasto"],
                $d["dvigenciaGasto"],
                $d["medio_pago"]
            ]);

            $sql = "INSERT INTO tesoordenpago_det(
                id_orden,cuentap,cc,valor,estado,tipo_mov,vigencia,fuente,productoservicio,indicador_producto,
                medio_pago,codigo_vigenciag,bpim,seccion_presupuestal,tipo_gasto,divipola,chip,area,detalle_sectorial,meta
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $idorden,
                $d["dcuentas"],
                $this->selectCentroCosto($d["dseccion_presupuestal"]),
                $d["dvalores"],
                "S",
                "201",
                $vigencia,
                $d["drecursos"],
                $d["productoServicio"],
                $d["indicador_producto"],
                $d["medio_pago"],
                $d["dvigenciaGasto"],
                $d["bpim"],
                $d["dseccion_presupuestal"],
                $d["dtipo_gasto"],
                $d["ddivipola"],
                $d["dchip"],
                $d["darea"],
                $d["ddetallesectorial"],
                $d["dmeta"]
            ]);
        }

        //Bases de retención (pagos anteriores seleccionados) y su amortización contable
        if(!empty($data["pagosAnteriores"]) && !empty($detalle)){
            $cc = $this->selectCentroCosto($detalle[0]["dseccion_presupuestal"]);
            $cuentaAmortizacion = "190604001";
            foreach ($data["pagosAnteriores"] as $p) {
                if(!$p["pagos"]){
                    continue;
                }
                $sql = "INSERT INTO tesoordenpago_bases (id_orden,id_ordenbase,valor,vigencia) VALUES(?,?,?,?)";
                $this->insert($sql,[$idorden,$p["pcxp"],$p["pvalores"],$vigencia]);

                $nombre = "Amortizacion ".$detalle[0]["dncuentas"];
                $valor = floatval($p["pvalores"]);
                $this->insertComprobanteDet($consec,$cuentaAmortizacion,$tercero,$cc,$nombre,0,$valor,$vigencia);
                $this->insertComprobanteDet($consec,$detalle[0]["cuentaDebito"],$tercero,$cc,$nombre,$valor,0,$vigencia);
            }
        }

        //Retenciones de la orden de pago
        $causacion = $opcion == "2" ? "egreso" : "orden";
        $estadoPpto = $opcion == "2" ? "N" : "S";
        foreach ($data["descuentos"] as $r) {
            $sql = "INSERT INTO tesoordenpago_retenciones_manual_automatico (id_orden,id_retencion,automatico) VALUES(?,?,?)";
            $this->insert($sql,[$idorden,$r["ddescuentos"],$r["dmanual"]]);

            $sql = "INSERT INTO tesoordenpago_retenciones (id_retencion,id_orden,porcentaje,valor,estado,causacion,pasa_ppto,base)
            VALUES(?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $r["ddescuentos"],
                $idorden,
                $r["dporcentajes"],
                $r["ddesvalores"],
                "S",
                $causacion,
                $estadoPpto,
                $r["dbases"]
            ]);
        }

        $this->id = $idorden;
        return $idorden;
    }

    /**
     * Marca los pagos autorizados de la entrada de servicio como pagados y registra la relación con la CxP.
     */
    private function updateServicio(array $data, int $consec){
        $servicio = $data["servicio"];
        $aumenta = 0;
        $pagos = [];

        foreach ($data["pagosAutorizados"] as $p) {
            if($p["agrega"] && $p["bloqueos"] != 1){
                $this->update("UPDATE inv_servicio_det SET estado = 'P' WHERE codcompro = ? AND numpago = ?",[$servicio,$p["posicion"]]);
                $aumenta++;
                $pagos[] = $p["posicion"];
            }
        }

        $this->update("UPDATE inv_servicio SET numpagosok = numpagosok + ? WHERE codcompro = ?",[$aumenta,$servicio]);
        $this->insert("INSERT INTO inv_servicio_cxp(codcompro,cxp,pagos,total) VALUES(?,?,?,?)",
            [$servicio,$consec,implode(",",$pagos),$data["sumarauto"]]);

        $request = $this->select("SELECT numpagosauto, numpagosok FROM inv_servicio WHERE codcompro = ?",[$servicio]);
        if(!empty($request) && $request["numpagosauto"] == $request["numpagosok"]){
            $this->update("UPDATE inv_servicio SET estado = 'P' WHERE codcompro = ?",[$servicio]);
        }
    }

    private function insertComprobanteDet($consec,$cuenta,$tercero,$cc,$detalle,$debito,$credito,$vigencia){
        $sql = "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia)
        VALUES(?,?,?,?,?,?,?,?,?,?)";
        $this->insert($sql,["11 ".$consec,$cuenta,$tercero,$cc,$detalle,"",$debito,$credito,"1",$vigencia]);
    }

    /**
     * Busca la cuenta del concepto contable vigente a la fecha del documento.
     * Igual que el legado, si no hay fecha anterior se reutiliza la última fecha encontrada.
     */
    private function selectCuentaConcepto($codigo,$modulo,$cc,$tipo,$fechaDoc){
        $sql = "SELECT fechainicial FROM conceptoscontables_det
        WHERE codigo = ? AND modulo = ? AND cc = ? AND tipo = ? AND fechainicial < ? AND cuenta != ''
        ORDER BY fechainicial ASC";
        $request = $this->select_all($sql,[$codigo,$modulo,$cc,$tipo,$fechaDoc]);
        foreach ($request as $r) {
            $this->fechaCausa = $r["fechainicial"];
        }

        $sql = "SELECT cuenta FROM conceptoscontables_det
        WHERE codigo = ? AND modulo = ? AND cc = ? AND tipo = ? AND fechainicial = ?";
        $request = $this->select($sql,[$codigo,$modulo,$cc,$tipo,$this->fechaCausa]);
        return $request["cuenta"] ?? "";
    }

    /**
     * Contabiliza las retenciones/descuentos por rubro (solo cuando tesoparametros.conta_pago = 1).
     */
    private function contabilizarRetenciones(array $data, int $consec){
        $fecha = $data["fecha"];
        $vigencia = $data["vigencia"];
        $tercero = $data["tercero"]["cedulanit"];
        $medioPago = $data["medioDePago"];
        $valorTotal = floatval($data["valor"]);
        $this->fechaCausa = "";

        foreach ($data["detalle"] as $d) {
            foreach ($data["descuentos"] as $desc) {
                $sql = "SELECT * FROM tesoretenciones, tesoretenciones_det
                WHERE tesoretenciones_det.codigo = tesoretenciones.codigo AND tesoretenciones.id = ?
                ORDER BY porcentaje DESC";
                $arrDes = $this->select_all($sql,[$desc["ddescuentos"]]);

                $idRetencion = "";
                $val2 = 0;
                $valorPorcentaje = 0;

                foreach ($arrDes as $rowdes) {
                    if($idRetencion == $rowdes["codigo"]){
                        $valorPorcentaje = $val2 + $rowdes["porcentaje"];
                    }else{
                        $valorPorcentaje = $rowdes["porcentaje"];
                        $idRetencion = $rowdes["codigo"];
                    }
                    $val2 = $rowdes["porcentaje"];

                    $valordes = round((floatval($d["dvalores"]) / $valorTotal) * (floatval($val2) / 100) * floatval($desc["ddesvalores"]),0);
                    $nombre = "Descuento ".$desc["dndescuentos"];
                    $cc = $this->selectCentroCosto($d["dseccion_presupuestal"]);
                    $modulo = $rowdes["modulo"];
                    $causacionNombre = "Causacion ".$d["dncuentas"];

                    $codigoRetencion = 0;
                    $rest = 0;

                    if($medioPago != "1"){
                        //Concepto de causación
                        $rest = substr($rowdes["tipoconce"],0,2);
                        $cuenta = $this->selectCuentaConcepto($rowdes["conceptocausa"],$modulo,$cc,$rest,$fecha);
                        if($cuenta != "" && $valordes > 0){
                            $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,$valordes,0,$vigencia);
                        }

                        //Concepto de ingreso
                        $rest = substr($rowdes["tipoconce"],-2);
                        $cuenta = $this->selectCuentaConcepto($rowdes["conceptoingreso"],$modulo,$cc,$rest,$fecha);
                        if($cuenta != "" && $valordes > 0){
                            $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,0,$valordes,$vigencia);
                            if($valorPorcentaje <= 100){
                                $this->insertComprobanteDet($consec,$d["cuentaCredito"],$tercero,$cc,$causacionNombre,$valordes,0,$vigencia);
                            }
                        }

                        //Concepto SGR
                        $cuenta = $this->selectCuentaConcepto($rowdes["conceptosgr"],$modulo,$cc,"SR",$fecha);
                        if($cuenta != "" && $valordes > 0){
                            $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,0,$valordes,$vigencia);
                        }
                        continue;
                    }

                    if($rowdes["conceptoingreso"] != "-1"){
                        $codigoRetencion = $rowdes["conceptoingreso"];
                        $rest = substr($rowdes["tipoconce"],-2);
                        $val2 = $rowdes["porcentaje"];
                    }

                    $cuenta = $this->selectCuentaConcepto($codigoRetencion,$modulo,$cc,$rest,$fecha);
                    if($cuenta != "" && $valordes > 0){
                        $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,0,$valordes,$vigencia);
                        if($valorPorcentaje <= 100){
                            $this->insertComprobanteDet($consec,$d["cuentaCredito"],$tercero,$cc,$causacionNombre,$valordes,0,$vigencia);
                        }
                    }

                    $realizaCausacion = floatval($rowdes["terceros"]) != 1 || $rowdes["tipo"] == "C";
                    if($rowdes["conceptocausa"] != "-1" && $realizaCausacion){
                        $rest = substr($rowdes["tipoconce"],0,2);
                        $cuenta = $this->selectCuentaConcepto($rowdes["conceptocausa"],$modulo,$cc,$rest,$fecha);
                        if($cuenta != "" && $valordes > 0){
                            $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,$valordes,0,$vigencia);
                            if($valorPorcentaje <= 100){
                                $this->insertComprobanteDet($consec,$cuenta,$tercero,$cc,$nombre,0,$valordes,$vigencia);
                            }
                        }
                    }
                }
            }
        }
    }
}
