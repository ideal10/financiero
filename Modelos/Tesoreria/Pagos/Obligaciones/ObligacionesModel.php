<?php
class ObligacionesModel extends Mysql
{
    private $data;
    private $rubro;
    private $pagosAnteriores;
    private $id;

    /** Último valor de "fechainicial" hallado al buscar conceptos contables (el legado lo arrastra entre consultas). */
    private $fechaCausa = "";
    private $vigencia = "";

    /** Caché de centros de costo por sección presupuestal. */
    private $arrCentros = [];

    function __construct(){
        $this->vigencia = date_format(date_create("now"),"Y");
        $this->rubro = new Rubros();
        parent::__construct();
    }

    public function selectRps($intPaginas,$intPaginaNow,$strBuscar,$filtros=[]){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $filtros["consvigencia"] = $filtros["consvigencia"] != "" ? "AND DC.consvigencia = {$filtros['consvigencia']}" : "";
        $filtros["cdp"] = $filtros["cdp"] != "" ? "AND RP.idcdp = {$filtros['cdp']}" : "";

        $sql = "SELECT 
            DC.vigencia, 
            DC.consvigencia as rp, 
            DC.tercero, 
            RP.detalle, 
            RP.idcdp as cdp, 
            RP.valor, 
            CONCAT(
                tr.nombre1, ' ',
                tr.nombre2, ' ',
                tr.apellido1, ' ',
                tr.apellido2,
                tr.razonsocial
            ) as nombre,
            tr.cedulanit,
            co.cesion_contrato  
        FROM  
            ccpetdc AS DC
        INNER JOIN 
            ccpetrp AS RP ON DC.vigencia = RP.vigencia AND DC.consvigencia = RP.consvigencia
        LEFT JOIN ccp_registro_contrato co 
            ON co.contrato = RP.contrato
        INNER JOIN terceros tr 
            ON RP.tercero = tr.cedulanit 
        WHERE 
            DC.vigencia = '$this->vigencia' 
            AND RP.tipo_mov = '201'
            AND RP.saldo > 0
            AND (CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'
            OR RP.detalle LIKE '%$strBuscar%')
            {$filtros["consvigencia"]} {$filtros["cdp"]}
        GROUP BY 
            DC.vigencia, DC.consvigencia
        ORDER BY 
            DC.consvigencia DESC $limit";

        $sqlTotal = "SELECT 
            count(*) as total
        FROM  
            ccpetdc AS DC
        INNER JOIN 
            ccpetrp AS RP ON DC.vigencia = RP.vigencia AND DC.consvigencia = RP.consvigencia
        LEFT JOIN ccp_registro_contrato co 
            ON co.contrato = RP.contrato
        INNER JOIN terceros tr 
            ON RP.tercero = tr.cedulanit 
        WHERE 
            DC.vigencia = '$this->vigencia' 
            AND RP.tipo_mov = '201'
            AND RP.saldo > 0
            AND (CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'
            OR RP.detalle LIKE '%$strBuscar%')
            {$filtros["consvigencia"]} {$filtros["cdp"]}
        GROUP BY 
            DC.vigencia, DC.consvigencia";

        $request = $this->select_all($sql);
        $totalRecords = count($this->select_all($sqlTotal));

        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
        $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
        return $arrResponse;
    }

    public function selectRp($rp){
        $sql = "SELECT
            rp.consvigencia as rp,
            rp.detalle as objeto,
            cdp.consvigencia AS cdp,
            rp.valor,
            rp.tercero,
            rp.saldo,
            co.cesion_contrato
        FROM ccpetrp rp
        LEFT JOIN ccpetcdp cdp ON rp.idcdp = cdp.consvigencia AND rp.vigencia = cdp.vigencia
        LEFT JOIN ccp_registro_contrato co ON co.contrato = rp.contrato
        WHERE rp.consvigencia = ?
        AND rp.vigencia = ?
        AND rp.tipo_mov = '201'
        AND cdp.tipo_mov = '201'
        ORDER BY rp.vigencia, rp.consvigencia, cdp.objeto, rp.estado";
        $this->data = $this->select($sql,[$rp,$this->vigencia]);

        $tercero = $this->data["cesion_contrato"] != "" ? $this->data["cesion_contrato"] : $this->data["tercero"];
        $this->data["destino_compra"] = $this->selectDestinoCompra();
        
        $arrTercero = getTercero($tercero);

        $datos = [
            "fecha"=>HelperVarios::setFecha(["formato"=>"Y-m-d"]),
            "rp"=>$this->data["rp"],
            "cdp"=>$this->data["cdp"],
            "objeto"=>$this->data["objeto"],
            "detalle"=>$this->selectRpDetalle(),
            "pagos_anteriores"=>$this->selectPagosAnteriores(),
            "valor_rp"=>$this->data["valor"],
            "saldo_rp"=>$this->data["saldo"],
            "iva"=>0,
            "pagos_vigencia"=>0,
            "iva_formato"=>"$0",
            "pagos_vigencia_formato"=>"$0",
            "destino_compra"=>$this->data["destino_compra"],
            "tercero"=>[
                "cedulanit"=>$tercero,
                "nombre"=>$arrTercero["nombre"],
                "regimen"=>$arrTercero["regimen"]
            ],
        ];
        return $datos;
    }

    private function selectDestinoCompra(){
        
        $sql = "SELECT 
            id 
        FROM 
            ccpetdc 
        WHERE vigencia = ? AND 
        consvigencia = ? AND 
        estado = 'S'";
        
        $data = [$this->vigencia,$this->data["rp"]];
        $destino = $this->select($sql,$data)["id"];
        return $destino;
    }

    private function selectRpDetalle(){
        $this->selectPagosAnteriores();

        $cuentasDestino = HelperContabilidad::getCuentasDestino([
            "vigencia"=>$this->vigencia,
            "destino"=>$this->data["destino_compra"]
        ]);

        $sql = "SELECT * 
        FROM 
            ccpetrp_detalle
        WHERE consvigencia = ?
            AND vigencia = ? 
            AND tipo_mov = '201' 
            AND valor > 0";

        $request = $this->select_all($sql,[$this->data["rp"],$this->vigencia]);
        $arrData = [];

        foreach ($request as $r) {
            $r["detalle_sectorial"] = $r["detalle_sectorial"] == "" ? 0 : $r["detalle_sectorial"];

            $llaveDestino = $r["cuenta"].
            $r["fuente"].
            $r["productoservicio"].
            $r["indicador_producto"].
            $r["codigo_vigenciag"].
            $r["medio_pago"].
            $r["seccion_presupuestal"].
            $r["bpim"].
            $r["detalle_sectorial"];


            $r["codigo_vigencia"] = $r["codigo_vigenciag"];
            $r["vigencia_gasto"] = $r["codigo_vigenciag"];
            $r["dependencia"] = $r["seccion_presupuestal"];
            $r["indicador"] = $r["indicador_producto"];
            $rubro = $this->rubro->getRubro($r);

            $saldo = HelperPresupuesto::getSaldoRp([
                "rp"=>$this->data["rp"],
                "vigencia"=>$r["vigencia"],
                "cuenta"=>$r["cuenta"],
                "fuente"=>$r["fuente"],
                "indicador"=>$r["indicador"],
                "bpim"=>$r["bpim"],
                "vigencia_gasto"=>$r["codigo_vigenciag"],
                "dependencia"=>$r["seccion_presupuestal"],
                "tipo_gasto"=>$r["tipo_gasto"],
                "detalle_sectorial"=>$r["detalle_sectorial"],
                "meta"=>$r["meta"],
                "medio_pago"=>$r["medio_pago"],
                "producto_servicio"=>$r["productoservicio"]
            ]);
            
            $pagoAnterior = $this->pagosAnteriores[$llaveDestino];
            $saldo = $saldo-$pagoAnterior;

            if(isset($cuentasDestino[$llaveDestino])){
                $cuentaDestino = $cuentasDestino[$llaveDestino];
            }else{
                $cuentaDestino = [
                    "cuenta_debito"=>"",
                    "cuenta_credito"=>"",
                    "contabiliza"=>1,
                    "tiene_add"=>"",
                    "id"=>"",
                ];
            }

            $rubro["cuenta_destino"] = $cuentaDestino;
            $rubro["saldo"] = $saldo;
            $rubro["saldo_formato"] = formatNum($saldo,2);

            $arrData[] = $rubro;
        }
        return $arrData;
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
                "iva"=>$v[7],
                "auto"=>true,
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

    /**
     * Retenciones asociadas al destino de compra (cálculo automático inicial de la pestaña Retenciones).
     */
    public function selectRetencionesDestino($idDestino, $base, $iva){
        $redondeoMiles = configBasica()["redondeo_miles"];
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
                "id"=>$r["idretencion"],
                "nombre"=>$ret["codigo"]." - ".$ret["nombre"],
                "porcentaje"=>floatval($r["porcentaje"]),
                "valor"=>$valor,
                "valor_formato"=>formatNum($valor,2),
                "base"=>$baseCalculo,
                "base_formato"=>formatNum($baseCalculo,2),
                "manual"=>$baseCalculo,
                "auto"=>true,
            ];
        }
        return $arrData;
    }

    /**
     * Pagos anteriores del RP que pueden sumarse a la base de retención.
     */
    private function selectPagosAnteriores(){
        $rp = $this->data["rp"];
        $vigencia = $this->vigencia;

        $sql = "SELECT 
            id_orden, 
            DATE_FORMAT(fecha,'%d/%m/%Y') as fecha, 
            id_rp, 
            tercero, 
            base 
        FROM 
            tesoordenpago
        WHERE 
            estado <> 'N' AND 
            estado <> 'R' AND 
            vigencia = ? AND 
            id_rp = ? AND 
            tipo_mov = '201'";

        $request = $this->select_all($sql,[$vigencia,$rp]);
        $arrData = [];

        foreach ($request as $r) {
            $arrTercero = getTercero($r["tercero"]);

            $sqlBase = "SELECT COALESCE(SUM(valor),0) AS total FROM tesoordenpago_bases WHERE id_ordenbase = ?";
            $bases = $this->select($sqlBase,[$r["id_orden"]])["total"];

            $sqlPagos = "SELECT 
                cuentap as cuenta,
                seccion_presupuestal,
                fuente,
                productoservicio,
                indicador_producto,
                medio_pago,
                codigo_vigenciag,
                bpim,
                meta,
                valor
            FROM 
                tesoordenpago_det 
            WHERE 
                id_orden = ? AND 
                tipo_mov = '201'";
            $pagos = $this->select_all($sqlPagos,[$r["id_orden"]]);
            $totalPagos = 0;

            foreach($pagos as $p){
                $p["detalle_sectorial"] = $p["detalle_sectorial"] == "" ? 0 : $p["detalle_sectorial"];

                $llave = $p["cuenta"].
                $p["fuente"].
                $p["productoservicio"].
                $p["indicador_producto"].
                $p["codigo_vigenciag"].
                $p["medio_pago"].
                $p["seccion_presupuestal"].
                $p["bpim"].
                $p["detalle_sectorial"];

                if(isset($this->pagosAnteriores[$llave])){
                    $this->pagosAnteriores[$llave]+=$p["valor"];
                }else{
                    $this->pagosAnteriores[$llave] = $p["valor"];
                }

                $totalPagos+=$p["valor"];
            }

            $valor = floatval($totalPagos) - floatval($bases);
            $arrData[] = [
                "id"=>$r["id_orden"],
                "fecha"=>$r["fecha"],
                "rp"=>$r["id_rp"],
                "tercero"=>$r["tercero"],
                "tercero_nombre"=>$arrTercero["nombre"],
                "valor"=>$valor,
                "valor_formato"=>formatNum($valor,2),
                "pagos"=>false
            ];
        }
        return $arrData;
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
