<?php
    class HelperContabilidad{
        public static function getCuentaContable($data){
            $concepto = $data['concepto'];
            $modulo = $data['modulo'];
            $cuentaSector = $data['cuenta_sector'] != "" ? "AND cuenta LIKE '$data[cuenta_sector]%'" : "";
            $cuentaSector = $cuentaSector != "" ? "AND cuenta LIKE '$cuentaSector%'" : "";
            $fecha = $data['fecha'] == "" ? date("Y-m-d") : $data['fecha'];
            $tipo = strtoupper($data['tipo']);
            $centroCosto = $data['centro_costo'];
            $doble = isset($data['doble']) && $data['doble'] ? true : false; 

            $con = getConexion();
            $sql="(SELECT * FROM conceptoscontables_det
            WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
            AND fechainicial = fechainicial <= '$fecha'
            AND debito = 'S' $cuentaSector
            ORDER BY fechainicial DESC
            LIMIT 1)
            UNION ALL
            (SELECT * FROM conceptoscontables_det
            WHERE estado='S' AND modulo='$modulo' AND codigo='$concepto' AND tipo='$tipo' AND cc='$centroCosto'
            AND fechainicial = fechainicial <= '$fecha'
            AND credito = 'S' $cuentaSector
            ORDER BY fechainicial DESC
            LIMIT 1)
            ";

            if($doble){
                $request = $con->select_all($sql);
            }else{
                $request = $con->select($sql);
            }

            return $request;
        }

        public static function setComprobanteCab($data){
            $intConsecutivo = $data["consecutivo"];
            $strFecha = $data["fecha"];
            $strConcepto = $data["concepto"];
            $intTotal = $data["total"];
            $intIdComp = $data["comprobante"];
            $estado = 1;
            $reflejar=isset($data["reflejar"]) ? $data["reflejar"] : false;
            $con = isset($data["con"]) ? $data["con"] : getConexion();

            if($reflejar){
                $con->delete("DELETE FROM comprobante_cab WHERE numerotipo = ? AND tipo_comp = ?",[$intConsecutivo,$intIdComp]);
                $con->delete("DELETE FROM comprobante_det WHERE numerotipo = ? AND tipo_comp = ?",[$intConsecutivo,$intIdComp]);
            }

            $sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado)
            VALUES(?,?,?,?,?,?,?,?,?)";

            $arrData = [$intConsecutivo,$intIdComp,$strFecha,$strConcepto,0,$intTotal,$intTotal,0,$estado];
            $request = $con->insert($sql,$arrData);

            return $request;
        }

        public static function setComprobanteDet($data){
            $con = isset($data["con"]) ? $data["con"] : getConexion();
            $arrConcepto = $data['conceptos'];
            $intIdConcepto = $data['concepto'];
            $strCentroCosto = $data['centro'];
            $intIdComp = $data['comprobante'];
            $intConsecutivo = $data['consecutivo'];
            $intValor = $data['valor'];
            $strTercero = $data['tercero'];
            $strDescripcion = $data['descripcion'];
            $strVigencia = $data['vigencia'];
            $intModulo = $data['modulo'];
            $strTipo = $data['tipo'];
            $intEstado = 1;
            $orden = $data['orden'] != "" ? $data['orden'] : "";
            $empleado = $data['empleado'] !="" ? $data["empleado"] : "";

            $arrConcepto = empty($arrConcepto) ? getConceptoDet($intIdConcepto,$intModulo,$strTipo,$strCentroCosto) : $arrConcepto;
            $request = 0;
            foreach($arrConcepto as $concepto){
                if($concepto["cuenta"] !=""){
                    $strDescripcion = isset($concepto["descripcion"]) ? $concepto["descripcion"] : $strDescripcion;
                    $debito = $concepto['debito'] == "S" ? $intValor : 0 ;
                    $credito = $concepto['debito'] != "S" ? $intValor : 0 ;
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
                        numerotipo,
                        bodega_ubicacion,
                        cedula_catastral
                    )
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
    
                    $strIdComp = $intIdComp.' '.$intConsecutivo;
                    $arrValuesDet = [
                        $strIdComp,
                        $concepto['cuenta'],
                        $strTercero,
                        $strCentroCosto,
                        $strDescripcion,
                        $debito,
                        $credito,
                        $intEstado,
                        $strVigencia,
                        $intIdComp,
                        $intConsecutivo,
                        $orden,
                        $empleado
                    ];
    
                    $request = $con->insert($sql,$arrValuesDet);
                }
            }
            return $request;
        }

        public static function getCuentaCaja(){
            $con = getConexion();
            $sql="SELECT cuentacaja FROM tesoparametros";
            $request=$con->select($sql);
            $cuenta=$request['cuentacaja'];
            return $cuenta;
        }

        public static function getCuentaMiles(){
            $con = getConexion();
            $sql = "SELECT 
                valor_inicial 
            FROM 
                dominios 
            WHERE 
                nombre_dominio='CUENTA_MILES'";
            $request=$con->select($sql);
            $cuenta=$request['valor_inicial'];
            return $cuenta;
        }

        /**
         * Captura de cuenta deficit que se usa para los cierres anuales contables y para las reversiones de liquidaciones
         * de documentos de tesoreria que sean de años anteriores
         */
        public static function getCuentaDeficit()
        {
            $con = getConexion();
            $sql = "SELECT valor_inicial FROM dominios WHERE nombre_dominio='CUENTA_DEFICIT'";
            $request = $con->select($sql);
            $cuenta = $request['valor_inicial'] ?? '';
            return $cuenta ?? '';
        }

        public static function normalizarSeccionPresupuestal($seccion): string{
            $valor = trim((string) ($seccion ?? ""));
            if($valor === ""){
                return "";
            }
            if(ctype_digit($valor)){
                $sinCeros = ltrim($valor, "0");
                return $sinCeros === "" ? "0" : $sinCeros;
            }
            return $valor;
        }

        public static function normalizarDetalleSectorial($detalleSectorial): string{
            $valor = trim((string) ($detalleSectorial ?? ""));
            return $valor === "" ? "0" : $valor;
        }

        public static function buildLlaveDestino(array $item, bool $incluirDetalleSectorial = true): string{
            $vigenciaGasto = trim((string) ($item["cod_vigenciag"] ?? $item["codigo_vigenciag"] ?? $item["vigencia_gasto"] ?? ""));
            $seccion = self::normalizarSeccionPresupuestal($item["seccion_presupuestal"] ?? $item["dependencia"] ?? "");
            $partes = [
                trim((string) ($item["cuenta"] ?? $item["cuentap"] ?? $item["rubro"] ?? "")),
                trim((string) ($item["fuente"] ?? "")),
                trim((string) ($item["productoservicio"] ?? $item["producto_servicio"] ?? "")),
                trim((string) ($item["indicador_producto"] ?? $item["indicador"] ?? "")),
                $vigenciaGasto,
                strtoupper(trim((string) ($item["medio_pago"] ?? ""))),
                $seccion,
                trim((string) ($item["bpim"] ?? "")),
            ];

            if($incluirDetalleSectorial){
                $partes[] = self::normalizarDetalleSectorial($item["detalle_sectorial"] ?? "");
            }

            return implode("|", $partes);
        }

        public static function resolverCuentasDestino(array $cuentasDestino, array $item): array{
            $llaveExacta = self::buildLlaveDestino($item, true);
            if(!empty($cuentasDestino[$llaveExacta])){
                return $cuentasDestino[$llaveExacta];
            }

            $llaveBase = self::buildLlaveDestino($item, false);
            if(!empty($cuentasDestino[$llaveBase])){
                return $cuentasDestino[$llaveBase];
            }

            return [];
        }

        public static function getCuentasDestino($data){
            $vigencia = $data["vigencia"];
            $idDestino = $data["destino"];
            $arrCuentas = [];
            $arrAdd = [];

            $con = isset($data["con"]) ? $data["con"] : getConexion();

            $sql = "SELECT 
                cuenta,
                productoservicio,
                fuente,
                indicador_producto,
                cod_vigenciag,
                cuenta_debito, 
                cuenta_credito, 
                contabiliza, 
                medio_pago,
                seccion_presupuestal,
                bpim,
                detalle_sectorial,
                id 
            FROM 
                ccpetdc_detalle
            WHERE 
                vigencia = ? AND 
                consvigencia = ? AND
                (estado IS NULL OR estado <> 'N')
            ";
            

            $request = $con->select_all($sql,[$vigencia, $idDestino]);

            if(!empty($request)){
                $idsDetalle = array_values(array_unique(array_filter(array_column($request, "id"), function($id){
                    return $id !== "" && $id !== null;
                })));

                if(!empty($idsDetalle)){
                    $placeholders = implode(",", array_fill(0, count($idsDetalle), "?"));
                    $sqlAdd = "SELECT 
                        id,
                        id_detalle,
                        cuenta_debito,
                        cuenta_credito
                    FROM 
                        ccpetdc_cuentasadd 
                    WHERE 
                        id_detalle IN ($placeholders) AND
                        (estado IS NULL OR estado <> 'N')
                    ORDER BY id ASC";

                    $add = $con->select_all($sqlAdd, $idsDetalle);
                    foreach($add as $d){
                        $arrAdd[$d["id_detalle"]][] = $d;
                    }
                }
            }

            foreach($request as $req){
                $detSec = self::normalizarDetalleSectorial($req["detalle_sectorial"] ?? "");
                $llaveExacta = self::buildLlaveDestino($req, true);
                $llaveBase = self::buildLlaveDestino($req, false);

                $cuentasAdd = $arrAdd[$req["id"]] ?? [];
                $tieneAdd = !empty($cuentasAdd);

                $entradas = [[
                    "cuenta_debito"=>$req["cuenta_debito"],
                    "cuenta_credito"=>$req["cuenta_credito"],
                    "contabiliza"=>$req["contabiliza"] == "S",
                    "tiene_add"=>$tieneAdd,
                    "id"=>$req["id"],
                ]];

                foreach($cuentasAdd as $addCuenta){
                    $entradas[] = [
                        "cuenta_debito"=>$addCuenta["cuenta_debito"],
                        "cuenta_credito"=>$addCuenta["cuenta_credito"],
                        "contabiliza"=>$req["contabiliza"] == "S",
                        "tiene_add"=>true,
                        "id"=>$addCuenta["id"],
                    ];
                }

                foreach($entradas as $entrada){
                    $arrCuentas[$llaveExacta][] = $entrada;
                    if($detSec === "0"){
                        $arrCuentas[$llaveBase][] = $entrada;
                    }
                }
            }

            return $arrCuentas;
        }

        public static function getCuentaPagar(){
            $con = getConexion();
            $sql = "SELECT cuenta FROM cuentapagar WHERE estado = 'S'";
            $request = $con->select($sql)["cuenta"];
            return $request;
        }

        public static function getCentrosCostos(){

            $con = getConexion();
            
            $sql = "SELECT id_cc FROM centrocostos_seccionpresupuestal";
            $request = $con->select_all($sql);
            $datos = [];

            foreach($request as $req){$datos[] = $req["id_cc"];}

            return $datos;
        }
    }
?>