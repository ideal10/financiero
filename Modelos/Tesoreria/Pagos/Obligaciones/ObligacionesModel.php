<?php
class ObligacionesModel extends Mysql
{
    private $data;
    private $rubro;
    private $pagosAnteriores;
    private $id;
    private $idOrden;
    private $comprobante;
    private $tipoComprobante;
    private $vigencia = "";

    function __construct(){
        $this->vigencia = date_format(date_create("now"),"Y");
        $this->rubro = new Rubros();
        $this->tipoComprobante = 11;
        parent::__construct();
    }

    public function setRp($rp){ $this->data["rp"] = $rp;}

    public function getPagosAnteriores(){
        return $this->pagosAnteriores;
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
            "objeto_orden"=>"",
            "detalle"=>$this->selectRpDetalle(),
            "pagos_anteriores"=>$this->selectPagosAnteriores(),
            "valor_rp"=>$this->data["valor"],
            "saldo_rp"=>$this->data["saldo"],
            "iva"=>"",
            "iva_cuenta_descontable"=>"",
            "pagos_vigencia"=>0,
            "iva_formato"=>"",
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
                "producto_servicio"=>$r["productoservicio"],
                "divipola"=>$r["divipola"]
            ]);
            
            $pagoAnterior = $this->pagosAnteriores[$llaveDestino];
            $saldo = $saldo-$pagoAnterior;

            if(isset($cuentasDestino[$llaveDestino])){
                $cuentaDestino = $cuentasDestino[$llaveDestino];
            }else{
                $cuentaDestino[] = [
                    "cuenta_debito"=>"",
                    "cuenta_credito"=>"",
                    "contabiliza"=>1,
                    "tiene_add"=>"",
                    "id"=>"",
                ];
            }

            $rubro["errores"]["debito"] = [];
            $rubro["errores"]["credito"] = [];

            $totalCuentas = count($cuentaDestino);
            $flagCuentas = $totalCuentas > 1;

            $rubro["cuenta_destino"]["cuentas"] = $cuentaDestino;
            $rubro["cuenta_destino"]["debito_seleccionada"] = $flagCuentas ? $cuentaDestino[0]["cuenta_debito"] : "";
            $rubro["cuenta_destino"]["credito_seleccionada"] = $flagCuentas ? $cuentaDestino[0]["cuenta_credito"] : "";

            $rubro["saldo"] = $saldo;
            $rubro["saldo_formato"] = formatNum($saldo,2);

            $arrData[] = $rubro;
        }
        return $arrData;
    }

    /*************************************************************
     * CATÁLOGOS Y DATOS INICIALES
     *************************************************************/
    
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
            return [
                "id"=>$request["id"],
                "codigo"=>$request["codigo"],
                "nombre"=>$request["nombre"],
                "porcentaje"=>$request["retencion"],
                "iva"=>$request["iva"]
            ];
        }
        return [];
    }

    public function selectNotificacionEmbargo(string $tercero){
        $sql = "SELECT * FROM teso_notificacion_embargo WHERE cedula = ? ORDER BY id DESC";
        return $this->select($sql,[$tercero]);
    }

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
                "codigo"=>$ret["codigo"],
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

    public function selectPagosAnteriores(){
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

            $sqlBase = "SELECT COALESCE(SUM(valor),0) AS total 
            FROM tesoordenpago_bases 
            WHERE id_ordenbase = ?";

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

    public function insertDatos(array $data){
        
        $this->data = $data;
        $fecha = $data["fecha"];
        $objeto = $data["objeto_orden"];
        $vigencia = explode("-",$data["fecha"])[0];
        $tercero = $data["tercero"]["cedulanit"];

        $this->data["vigencia"] = $vigencia;

        $total = floatval($data["total_pago"]);
        $usuario = $_SESSION["nickusu"];
        $cuentaPago = HelperContabilidad::getCuentaPagar();

        $this->idOrden  = searchConsec("tesoordenpago","id_orden");
        $iva = $data["iva"];

        if($data["iva_descontable"] == "2" && $data["iva"] != ""){
            
            $this->insert(
                "INSERT INTO tesoordenpagoivadescontable (id_orden, valor) VALUES(?,?)",
                [$this->idOrden,$iva]
            );
        }

        $sql = "UPDATE ccpetrp SET saldo = saldo - ? WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'";
        $this->update($sql,[$total,$data["rp"],$vigencia]);

        $rp = $this->select("SELECT saldo FROM ccpetrp WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        if(!empty($rp) && $rp["saldo"] == 0){
            $this->update("UPDATE ccpetrp SET estado = 'S' WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'",[$data["rp"],$vigencia]);
        }

        $this->comprobante = HelperContabilidad::setComprobanteCab([
            "consecutivo"=>$this->idOrden,
            "fecha"=>$fecha,
            "concepto"=>$objeto,
            "total"=>$total,
            "comprobante"=>$this->tipoComprobante,
            "con"=>$this
        ]);

        //Encabezado de la orden de pago
        $sql = "INSERT INTO tesoordenpago(
            id_comp,
            fecha,
            vigencia,
            id_rp,
            cc,
            tercero,
            conceptorden,
            valorrp,
            saldo,
            valorpagar,
            cuentapagar,
            valorretenciones,
            estado,
            base,
            iva,
            anticipo,
            user,
            tipo_mov,
            medio_pago
        ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

        $this->insert($sql,[
            $this->comprobante,
            $fecha,
            $vigencia,
            $data["rp"],
            "",
            $tercero,
            $data["objeto_orden"],
            $data["valor_rp"],
            $data["saldo_rp"],
            $total,
            $cuentaPago,
            $data["total_descuentos"],
            "S",
            $data["base"],
            $data["iva"],
            $data["anticipo"] ? "S" : "",
            $usuario,
            "201",
            $data["medio_pago"]
        ]);

        $this->insert(
            "INSERT INTO tesoordenpago_comision (orden_id,comision) VALUES(?,?)",
            [$this->idOrden,$data["comision"] ? "S" : "N"]
        );
        
        $this->insertDatosDet();
        $this->insertDescuentos();
        $this->insertPagosAnteriores();

        return $this->idOrden;
    }

    private function insertPagosAnteriores(){
        if(!empty($this->data["pagos_anteriores"])){
            $det = $this->data["detalle"][0];
            $cc = getCentroCosto($det["dependencia"]["codigo"])["id_cc"];
            $cuentaAmortizacion = "190604001";

            foreach($this->data["pagos_anteriores"] as $p){

                if(!$p["pagos"]){
                    continue;
                }

                $valor = floatval($p["valor"]);
                $sql = "INSERT INTO tesoordenpago_bases (id_orden,id_ordenbase,valor,vigencia) VALUES(?,?,?,?)";
                $this->insert($sql,[$this->idOrden,$p["id"],$valor,$this->vigencia]);

                $nombre = "Amortizacion ".$det["cuenta"]["nombre"];

                $this->insertLineaComprobante([
                    ["debito"=>"S","cuenta"=>$det["cuenta_destino"]["debito_seleccionada"]],
                    ["credito"=>"S","cuenta"=>$cuentaAmortizacion]
                ],$cc,$valor,$nombre);

            }
        }
    }

    private function insertDatosDet(){
        

        $detalle = $this->data["detalle"];
        $vigencia =  $this->data["vigencia"];
        $tercero = $this->data["tercero"]["cedulanit"];
        $detalle = $this->data["detalle"];
        $total = floatval($this->data["total_pago"]);
        $usuario = $_SESSION["nickusu"];

        $iva = $this->data["iva"];
        foreach ($detalle as $d) {
            $sql = "UPDATE ccpetrp_detalle 
            SET saldo = saldo - ?
            WHERE 
                cuenta = ? AND 
                consvigencia = ? AND 
                vigencia = ? AND 
                tipo_mov = '201'";

            $this->update($sql,[
                $d["saldo"],
                $d["cuenta"]["codigo"],
                $this->data["rp"],
                $vigencia
            ]);

            $cuentaDestino = $d["cuenta_destino"];
            if(floatval($d["saldo"]) <= 0){
                continue;
            }

            $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
            $valorDesc = 0;

            if($iva > 0){
                $valorDesc = round((floatval($d["saldo"]) / floatval($total)) * floatval($iva),2);
            }
            
            $descripcion = "Causacion ".$d["cuenta"]["nombre"];
            HelperContabilidad::setComprobanteDet([
                "conceptos"=>[
                    [
                        "debito"=>"S",
                        "cuenta"=>$cuentaDestino["debito_seleccionada"],
                    ],
                    [
                        "credito"=>"S",
                        "cuenta"=>$cuentaDestino["credito_seleccionada"],
                    ]
                ],
                "centro"=>$cc,
                "tercero"=>$tercero,
                "valor"=>$d["saldo"] - $valorDesc,
                "descripcion"=>$descripcion,
                "comprobante"=>$this->tipoComprobante,
                "consecutivo"=>$this->idOrden,
                "vigencia"=>$vigencia,
                "con"=>$this
            ]);

            if($valorDesc > 0){
                $nombre = "Iva descontable ".$d["nombre"];
                HelperContabilidad::setComprobanteDet([
                    "conceptos"=>[
                        [
                            "debito"=>"S",
                            "cuenta"=>$this->data["iva_cuenta_descontable"],
                        ],
                        [
                            "credito"=>"S",
                            "cuenta"=>$cuentaDestino["credito_seleccionada"],
                        ]
                    ],
                    "centro"=>$cc,
                    "tercero"=>$tercero,
                    "valor"=>$valorDesc,
                    "detalle"=>$nombre,
                    "comprobante"=>$this->tipoComprobante,
                    "consecutivo"=>$this->idOrden,
                    "vigencia"=>$vigencia,
                    "con"=>$this
                ]);
            }

            $sql = "INSERT INTO tesoordenpago_cuenta(
                id_orden,
                cuenta_deb,
                cuenta_cred,
                rubro,
                fuente,
                productoservicio,
                indicador_producto,
                tipo_mov,
                usuario,
                estado,
                bpim,
                seccion_presupuestal,
                codigo_vigenciag,
                medio_pago
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            
            $this->insert($sql,[
                $this->idOrden,
                $cuentaDestino["debito_seleccionada"],
                $cuentaDestino["credito_seleccionada"],
                $d["cuenta"]["codigo"],
                $d["fuente"]["codigo"],
                $d["producto_servicio"]["codigo"],
                $d["indicador"]["codigo"],
                201,
                $usuario,
                "S",
                $d["bpim"]["codigo"],
                $d["dependencia"]["codigo"],
                $d["vigencia_gasto"]["codigo"],
                $d["medio_pago"]
            ]);

            $sql = "INSERT INTO tesoordenpago_det(
                id_orden,
                cuentap,
                cc,
                valor,
                estado,
                tipo_mov,
                vigencia,
                fuente,
                productoservicio,
                indicador_producto,
                medio_pago,
                codigo_vigenciag,
                bpim,
                seccion_presupuestal,
                divipola,
                chip,
                area,
                detalle_sectorial,
                meta
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

            $this->insert($sql,[
                $this->idOrden,
                $d["cuenta"]["codigo"],
                $cc,
                $d["saldo"],
                "S",
                "201",
                $vigencia,
                $d["fuente"]["codigo"],
                $d["producto_servicio"]["codigo"],
                $d["indicador"]["codigo"],
                $d["medio_pago"],
                $d["vigencia_gasto"]["codigo"],
                $d["bpim"]["codigo"],
                $d["dependencia"]["codigo"],
                $d["divipola"]["codigo"],
                1,
                1,
                $d["detalle_sectorial"]["codigo"],
                $d["meta"]["codigo"],
            ]);
        }
    }

    private function insertDescuentos(){

        $opcion = getTesoParametros()["conta_pago"];
        $causacion = $opcion == "2" ? "egreso" : "orden";
        $estadoPpto = $opcion == "2" ? "N" : "S";

        if($opcion == "1"){
            $this->contabilizarRetenciones();
        }

        foreach ($this->data["descuentos"] as $r) {  
            $sql = "INSERT INTO tesoordenpago_retenciones_manual_automatico (id_orden,id_retencion,automatico) VALUES(?,?,?)";
            $this->insert($sql,[$this->idOrden,$r["id"],$r["auto"]]);

            $sql = "INSERT INTO tesoordenpago_retenciones (id_retencion,id_orden,porcentaje,valor,estado,causacion,pasa_ppto,base)
            VALUES(?,?,?,?,?,?,?,?)";
            $this->insert($sql,[
                $r["id"],
                $this->idOrden,
                $r["porcentaje"],
                $r["valor"],
                "S",
                $causacion,
                $estadoPpto,
                $r["base"]
            ]);
        }
    }

    private function contabilizarRetenciones(){
        $detalle = $this->data["detalle"];
        $descuentos = $this->data["descuentos"];
        $valorTotal = floatval($this->data["total_orden"]);

        $rubros = array_values(array_filter($detalle, function($d){
            return floatval($d["saldo"]) > 0;
        }));

        if(empty($rubros) || empty($descuentos)){
            return;
        }

        $centrosCostos = array_values(array_unique(HelperContabilidad::getCentrosCostos()));
        $tieneMultiplesCentros = count($centrosCostos) > 1;

        if($tieneMultiplesCentros){
            //Varios centros de costo: cada retención se prorratea por rubro y se contabiliza con el centro de costo del rubro
            foreach ($rubros as $d) {
                $cc = getCentroCosto($d["dependencia"]["codigo"])["id_cc"];
                $contrapartidaBase = [
                    "cuenta"=>$d["cuenta_destino"]["credito_seleccionada"],
                    "descripcion"=>"Causacion ".$d["cuenta"]["nombre"]
                ];

                foreach ($descuentos as $desc) {
                    $arrRetenciones = HelperTesoreria::getRetencionDet($desc['id']);

                    foreach ($arrRetenciones as $ret) {
                        $valorPorcentaje = floatval($ret["porcentaje"]) / 100;
                        $valorDescuento = $valorTotal > 0
                            ? round((floatval($d["saldo"]) / $valorTotal) * $valorPorcentaje * floatval($desc["valor"]),0)
                            : 0;

                        $contrapartida = $contrapartidaBase;
                        $contrapartida["valor"] = $valorDescuento;

                        $this->contabilizarRetencionDet($ret,$desc,$cc,$valorDescuento,[$contrapartida]);
                    }
                }
            }
            return;
        }

        //Centro de costo único: la retención se contabiliza por su valor exacto (sin porcentajes por rubro).
        //La contrapartida débito se agrupa por cuenta crédito de los rubros. Si todos los rubros comparten la
        //misma cuenta, va el valor completo; si hay cuentas distintas, se reparte entre ellas para que cada
        //cuenta por pagar quede saldada, y la suma siempre es exactamente el valor de la retención.
        $cc = $centrosCostos[0];

        $cuentasCredito = [];
        foreach ($rubros as $d) {
            $cuenta = $d["cuenta_destino"]["credito_seleccionada"];
            if(!isset($cuentasCredito[$cuenta])){
                $cuentasCredito[$cuenta] = [
                    "cuenta"=>$cuenta,
                    "saldo"=>0,
                    "descripcion"=>"Causacion ".$d["cuenta"]["nombre"]
                ];
            }
            $cuentasCredito[$cuenta]["saldo"] += floatval($d["saldo"]);
        }
        $cuentasCredito = array_values($cuentasCredito);
        $totalSaldo = array_sum(array_column($cuentasCredito,"saldo"));
        $totalCuentas = count($cuentasCredito);

        foreach ($descuentos as $desc) {
            $arrRetenciones = HelperTesoreria::getRetencionDet($desc['id']);
            $valorDescuento = floatval($desc["valor"]);

            foreach ($arrRetenciones as $ret) {
                $contrapartidas = [];
                $acumulado = 0;

                foreach ($cuentasCredito as $i => $c) {
                    if($i == $totalCuentas - 1){
                        //La última cuenta toma el residuo para evitar diferencias por redondeo
                        $valor = $valorDescuento - $acumulado;
                    }else{
                        $valor = $totalSaldo > 0 ? round(($c["saldo"] / $totalSaldo) * $valorDescuento, 0) : 0;
                        $acumulado += $valor;
                    }

                    $contrapartidas[] = [
                        "cuenta"=>$c["cuenta"],
                        "valor"=>$valor,
                        "descripcion"=>$c["descripcion"]
                    ];
                }

                $this->contabilizarRetencionDet($ret,$desc,$cc,$valorDescuento,$contrapartidas);
            }
        }
    }

    /**
     * Registra los asientos de una retención (tesoretenciones_det).
     * $contrapartidas: débitos a las cuentas crédito de los rubros [["cuenta","valor","descripcion"], ...]
     */
    private function contabilizarRetencionDet(array $ret, array $desc, $cc, float $valorDescuento, array $contrapartidas){
        if($valorDescuento <= 0){
            return;
        }

        $modulo = 4;
        $nombre = "Descuento ".$desc["nombre"];
        $medioPago = $this->data["medio_pago"];

        $arrConceptoCausa = getConceptoDet($ret['conceptocausa'],$modulo,substr($ret["tipoconce"],0,2),$cc);
        $arrConceptoIngreso = getConceptoDet($ret['conceptoingreso'],$modulo,substr($ret["tipoconce"],-2),$cc);
        $cuentaIngreso = $arrConceptoIngreso[0]["cuenta"] ?? "";

        if($medioPago != "1"){
            //Concepto de causación
            $this->insertLineaComprobante($arrConceptoCausa,$cc,$valorDescuento,$nombre);

            //Concepto de ingreso + contrapartida a la cuenta crédito de los rubros
            $this->insertLineaComprobante([["credito"=>"S","cuenta"=>$cuentaIngreso]],$cc,$valorDescuento,$nombre);
            $this->insertContrapartidas($contrapartidas,$cc);

            //Concepto SGR
            $arrConceptoSgr = getConceptoDet($ret['conceptosgr'],$modulo,"SR",$cc);
            $this->insertLineaComprobante($arrConceptoSgr,$cc,$valorDescuento,$nombre);
            return;
        }

        //Concepto de ingreso + contrapartida a la cuenta crédito de los rubros
        $this->insertLineaComprobante([["credito"=>"S","cuenta"=>$cuentaIngreso]],$cc,$valorDescuento,$nombre);
        $this->insertContrapartidas($contrapartidas,$cc);

        //Concepto de causación (débito y crédito)
        $realizaCausacion = floatval($ret["terceros"]) != 1 || $ret["tipo"] == "C";
        $cuentaCausa = $arrConceptoCausa[0]["cuenta"] ?? "";
        if($ret["conceptocausa"] != "-1" && $realizaCausacion && $cuentaCausa != ""){
            $this->insertLineaComprobante([
                ["credito"=>"S","cuenta"=>$cuentaCausa],
                ["debito"=>"S","cuenta"=>$cuentaCausa]
            ],$cc,$valorDescuento,$nombre);
        }
    }

    private function insertContrapartidas(array $contrapartidas, $cc){
        foreach ($contrapartidas as $c) {
            $this->insertLineaComprobante(
                [["debito"=>"S","cuenta"=>$c["cuenta"]]],
                $cc,
                floatval($c["valor"]),
                $c["descripcion"]
            );
        }
    }

    private function insertLineaComprobante(array $conceptos, $cc, float $valor, string $descripcion){
        if(empty($conceptos) || $valor <= 0){
            return;
        }

        HelperContabilidad::setComprobanteDet([
            "conceptos"=>$conceptos,
            "centro"=>$cc,
            "tercero"=>$this->data["tercero"]["cedulanit"],
            "valor"=>$valor,
            "descripcion"=>$descripcion,
            "comprobante"=>$this->tipoComprobante,
            "consecutivo"=>$this->idOrden,
            "vigencia"=>$this->data["vigencia"],
            "con"=>$this
        ]);
    }
}
