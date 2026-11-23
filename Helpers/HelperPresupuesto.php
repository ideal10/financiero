<?php
    class HelperPresupuesto{
        public static function getEstadoRubro($parametros) {
            /* Parametros para esta función sera los siguientes:
            cuenta => cuentas ccpet
            fuente => fuente presupuestal
            tipo_presupuesto => 1.Funcionamiento, 2.Servicio a la deuda, 3.Inversión
            dependencia => antigua sección presupuestal,
            medio_pago => medio de pago CSF o SSF
            vig_gasto => vigencia del gasto
            bpin => bpin o codigo de proyecto
            indicador => indicador que se obtiene de sector, programa y producto
            vigencia => año de consulta
            area => area, nuevo parametro.
            meta => codigo de meta
            */

            $con = isset($parametros['con']) ? $parametros['con'] : getConexion();
            $inicial = 0;
            $adicion = 0;
            $reduccion = 0;
            $credito = 0;
            $contracredito = 0;
            $saldoCdp = 0;
            $saldoFinal = 0;

            $parametros["area"] = toogleArea() == "S" ? $parametros["area"] : '';
            $parametros["cpc"] = toogleArea() == "S" ? $parametros["cpc"] : '%';

            $bpinId = search_id_bpin($parametros["bpin"], $parametros["vigencia"]); /* se busca el id para realizar busqueda en tabla de solicitud de cdp */

            $critAreaInv = $parametros["area"] == "" ? "" : " AND TB2.area LIKE '%$parametros[area]%'";
            $critAreaFun = $parametros["area"] == "" ? "" : " AND area LIKE '%$parametros[area]%'";

            $critCpc = $parametros["cpc"] == "" ? "" : " AND producto_servicio LIKE '$parametros[cpc]%'";
            $critCpc_cdp = $parametros["cpc"] == "" ? "" : " AND productoservicio LIKE '$parametros[cpc]%'";
            $critCpc_sol_cdp = $parametros["cpc"] == "" ? "" : " AND det.cpc LIKE '$parametros[cpc]%'";
            $critCpc_ad = $parametros["cpc"] == "" ? "" : " AND clasificador LIKE '$parametros[cpc]%'";

            /* saldo inicial */
            if ($parametros["tipo_presupuesto"] == 3) {
                $sql_proyectos = "SELECT *
                FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
                WHERE TB1.codigo LIKE '$parametros[bpin]%' 
                AND TB2.id_fuente LIKE '$parametros[fuente]%' 
                AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
                AND TB1.id = TB2.codproyecto 
                AND TB1.vigencia LIKE '$parametros[vigencia]%' 
                AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
                AND TB1.idunidadej LIKE '$parametros[dependencia]%'
                AND TB2.metas LIKE '$parametros[meta]%' ";
                $data_proyectos = $con->select($sql_proyectos);

                if(empty($data_proyectos)){
                    $parametros['meta'] ="";
                    $sql_proyectos = "SELECT SUM(TB2.valorcsf) AS valorCSF, SUM(TB2.valorssf) AS valorSSF 
                    FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
                    WHERE TB1.codigo LIKE '$parametros[bpin]%' 
                    AND TB2.id_fuente LIKE '$parametros[fuente]%' 
                    AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
                    AND TB1.id = TB2.codproyecto 
                    AND TB1.vigencia LIKE '$parametros[vigencia]%' 
                    AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
                    AND TB1.idunidadej LIKE '$parametros[dependencia]%'
                    AND TB2.metas LIKE '$parametros[meta]%' ";
                }else{
                    $sql_proyectos = "SELECT COALESCE(SUM(TB2.valorcsf),0) AS valorCSF, COALESCE(SUM(TB2.valorssf),0) AS valorSSF 
                    FROM ccpproyectospresupuesto AS TB1, ccpproyectospresupuesto_presupuesto AS TB2 
                    WHERE TB1.codigo LIKE '$parametros[bpin]%' 
                    AND TB2.id_fuente LIKE '$parametros[fuente]%' 
                    AND TB2.indicador_producto LIKE '$parametros[indicador]%' 
                    AND TB1.id = TB2.codproyecto 
                    AND TB1.vigencia LIKE '$parametros[vigencia]%' 
                    AND TB2.vigencia_gasto LIKE '$parametros[vig_gasto]%' 
                    AND TB1.idunidadej LIKE '$parametros[dependencia]%'
                    AND TB2.metas LIKE '$parametros[meta]%' ";
                }
                
                $data_proyectos = $con->select($sql_proyectos);
                
                
                if ($parametros['medio_pago'] == 'CSF') {
                    $inicial += $data_proyectos["valorCSF"];
                } else {
                    $inicial += $data_proyectos["valorSSF"];
                }

                /* saldo del cdp de inversion */
                $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp 
                FROM ccpetcdp_detalle 
                WHERE bpim LIKE '$parametros[bpin]%' 
                AND fuente LIKE '$parametros[fuente]%' 
                AND indicador_producto LIKE '$parametros[indicador]%' 
                AND vigencia LIKE '$parametros[vigencia]%' 
                AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
                AND medio_pago LIKE '$parametros[medio_pago]%' 
                AND tipo_mov = '201' 
                AND seccion_presupuestal LIKE '$parametros[dependencia]%'
                AND meta LIKE '$parametros[meta]%'";

                $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev 
                FROM ccpetcdp_detalle 
                WHERE bpim LIKE '$parametros[bpin]%' 
                AND fuente LIKE '$parametros[fuente]%' 
                AND indicador_producto LIKE '$parametros[indicador]%' 
                AND vigencia LIKE '$parametros[vigencia]%' 
                AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
                AND medio_pago LIKE '$parametros[medio_pago]%' 
                AND tipo_mov LIKE '4%' 
                AND seccion_presupuestal LIKE '$parametros[dependencia]%'
                AND meta LIKE '$parametros[meta]%'";

                $data_cdp = $con->select($sql_cdp);
                $data_cdp_rev = $con->select($sql_cdp_rev);
                $saldoCdp = $data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"];

                $cuentaValida = '';
            }
            else {
                $sql_inicial = "SELECT SUM(valor) AS valor_total_inicial 
                FROM ccpetinicialgastosfun 
                WHERE cuenta = '$parametros[cuenta]' 
                AND fuente = '$parametros[fuente]' 
                AND vigencia = '$parametros[vigencia]' 
                AND seccion_presupuestal = '$parametros[dependencia]' 
                AND medio_pago = '$parametros[medio_pago]' 
                AND vigencia_gasto = '$parametros[vig_gasto]' $critCpc";
                $data_inicial = $con->select($sql_inicial);

                $inicial += $data_inicial["valor_total_inicial"];

                $sql_cdp = "SELECT SUM(valor) AS valor_total_cdp 
                FROM ccpetcdp_detalle 
                WHERE cuenta = '$parametros[cuenta]' 
                AND fuente = '$parametros[fuente]' 
                AND vigencia = '$parametros[vigencia]' 
                AND seccion_presupuestal = '$parametros[dependencia]' 
                AND medio_pago = '$parametros[medio_pago]' 
                AND codigo_vigenciag = '$parametros[vig_gasto]' 
                AND tipo_mov = '201' $critCpc_cdp";

                $sql_cdp_rev = "SELECT SUM(valor) AS valor_total_cdp_rev 
                FROM ccpetcdp_detalle 
                WHERE cuenta = '$parametros[cuenta]' 
                AND fuente = '$parametros[fuente]' 
                AND vigencia = '$parametros[vigencia]' 
                AND seccion_presupuestal = '$parametros[dependencia]' 
                AND medio_pago = '$parametros[medio_pago]' 
                AND codigo_vigenciag = '$parametros[vig_gasto]' $critCpc_cdp 
                AND tipo_mov LIKE '4%'";

                $sql_solicitud_cdp = "SELECT SUM(valor) AS valor_total_solicitud 
                FROM plan_solicitud_cdp_det AS det 
                INNER JOIN plan_solicitud_cdp AS cab ON det.id_solicitud_cdp = cab.id 
                WHERE det.cuenta = '$parametros[cuenta]' 
                AND det.fuente = '$parametros[fuente]' 
                AND cab.vigencia = '$parametros[vigencia]' 
                AND det.dependencia = '$parametros[dependencia]' 
                AND det.medio_pago = '$parametros[medio_pago]' 
                AND det.id_vig_gasto = '$parametros[vig_gasto]' 
                AND cab.id_area_solicitante = '$parametros[area]' $critCpc_sol_cdp 
                AND cab.estado = 'S'";

                $data_cdp = $con->select($sql_cdp);
                $data_cdp_rev = $con->select($sql_cdp_rev);
                $data_solicitud_cdp = $con->select($sql_solicitud_cdp);
                $saldoCdp = ($data_cdp["valor_total_cdp"] - $data_cdp_rev["valor_total_cdp_rev"]) + $data_solicitud_cdp["valor_total_solicitud"];

                $cuentaValida = $parametros['cuenta'];
            }
            
            /* adición a presupuesto */
            $sql_adicion = "SELECT SUM(valor) AS valot_total_adicion 
            FROM ccpet_adiciones 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' 
            AND programatico LIKE '$parametros[indicador]%' 
            AND bpim LIKE '$parametros[bpin]%' 
            AND meta LIKE '$parametros[meta]%' $critCpc_ad";

            $data_adicion = $con->select($sql_adicion);
            $adicion = $data_adicion["valot_total_adicion"];

            /* reduccion a presupuesto */
            $sql_reduccion = "SELECT SUM(valor) AS valor_total_reduccion 
            FROM ccpet_reducciones 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' 
            AND programatico LIKE '$parametros[indicador]%' 
            AND bpim LIKE '$parametros[bpin]%' 
            AND meta LIKE '$parametros[meta]%' 
            $critCpc";

            $data_reduccion = $con->select($sql_reduccion);
            $reduccion = $data_reduccion["valor_total_reduccion"];

            /* traslado credito */
            $sql_credito = "SELECT SUM(valor) AS valor_total_credito 
            FROM ccpet_traslados 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' 
            AND programatico LIKE '$parametros[indicador]%' 
            AND bpim LIKE '$parametros[bpin]%' 
            AND tipo = 'C' AND meta LIKE '$parametros[meta]%' 
            $critCpc";

            $data_credito = $con->select($sql_credito);
            $credito = $data_credito["valor_total_credito"];

            /* traslado contracredito */
            $sql_contracredito = "SELECT SUM(valor) AS valor_total_contracredito 
            FROM ccpet_traslados 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' 
            AND programatico LIKE '$parametros[indicador]%' 
            AND bpim LIKE '$parametros[bpin]%' 
            AND tipo = 'R' 
            AND meta LIKE '$parametros[meta]%' $critCpc ";
            
            $data_contracredito = $con->select($sql_contracredito);
            $contracredito = $data_contracredito["valor_total_contracredito"];


            $inicial = round($inicial, 2);
            $adicion = round($adicion, 2);
            $reduccion = round($reduccion, 2);
            $credito = round($credito, 2);
            $contracredito = round($contracredito, 2);
            $definitivo = $inicial +  ($adicion - $reduccion) + ($credito - $contracredito);
            $saldoCdp = round($saldoCdp, 2);

            /* Calculo del saldo final sumando y restando la progrmacion presupuestal menos saldo del cdp. */
            $saldoFinal = $definitivo - $saldoCdp;
            $saldoFinal = round($saldoFinal, 2);
            
            $arrData = [
                "inicial"=>$inicial,
                "adicion"=>$adicion,
                "reduccion"=>$reduccion,
                "credito"=>$credito,
                "contracredito"=>$contracredito,
                "definitivo"=>$definitivo,
                "disponibilidad"=>$saldoCdp,
                "saldo"=>$saldoFinal,
            ];
            return $arrData;
        }

        public static function getEstadoRubroIngreso($parametros){
            /* Parametros para esta función sera los siguientes:
            cuenta => cuentas ccpet
            fuente => fuente presupuestal
            dependencia => antigua sección presupuestal,
            medio_pago => medio de pago CSF o SSF
            vig_gasto => vigencia del gasto
            vigencia => año de consulta
            */
            $con = getConexion();
            
            $sql_inicial = "SELECT SUM(valor) AS valor_total_inicial 
            FROM ccpetinicialing 
            WHERE cuenta = '$parametros[cuenta]' 
            AND fuente = '$parametros[fuente]' 
            AND vigencia = '$parametros[vigencia]' 
            AND seccion_presupuestal = '$parametros[dependencia]' 
            AND medio_pago = '$parametros[medio_pago]' 
            AND vigencia_gasto = '$parametros[vig_gasto]'";
            $data_inicial = $con->select($sql_inicial);
            $inicial += $data_inicial["valor_total_inicial"];
            $cuentaValida = $parametros['cuenta'];

            /* adición a presupuesto */
            $sql_adicion = "SELECT SUM(valor) AS valot_total_adicion 
            FROM ccpet_adiciones 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' AND tipo_cuenta = 'I'";

            $data_adicion = $con->select($sql_adicion);
            $adicion = $data_adicion["valot_total_adicion"];

            /* reduccion a presupuesto */
            $sql_reduccion = "SELECT SUM(valor) AS valor_total_reduccion 
            FROM ccpet_reducciones 
            WHERE cuenta LIKE '$cuentaValida%' 
            AND fuente LIKE '$parametros[fuente]%' 
            AND vigencia LIKE '$parametros[vigencia]%' 
            AND seccion_presupuestal LIKE '$parametros[dependencia]%' 
            AND codigo_vigenciag LIKE '$parametros[vig_gasto]%' 
            AND medio_pago LIKE '$parametros[medio_pago]%' AND tipo_cuenta = 'I'";

            $data_reduccion = $con->select($sql_reduccion);
            $reduccion = $data_reduccion["valor_total_reduccion"];

            $saldo = $inicial+$adicion-$reduccion;
            $saldo = round($saldo, 2);
            $data = ["saldo"=>$saldo];
            return $data;
        }

        public static function getSaldoCdp($data){
            $id = $data['id'];
            $vigencia = $data['vigencia'];
            $fecha = $data['fecha'];
            $cuenta = isset($data['cuenta']) ? $data['cuenta'] : "%";
            $fuente = isset($data['fuente']) ? $data['fuente'] : "%";
            $cpc = isset($data['cpc']) ? $data['cpc'] : "%";
            $indicador = isset($data['indicador']) ? $data['indicador'] : "%";
            $bpin = isset($data['bpin']) ? $data['bpin'] : "%";
            $dependencia = isset($data['dependencia']) ? $data['dependencia'] : "%";
            $medioPago = isset($data['medio_pago']) ? $data['medio_pago'] : "%";
            $vigenciaGasto = isset($data['vigencia_gasto']) ? $data['vigencia_gasto'] : "%";
            $detalleSectorial = isset($data['detalle_sectorial']) ? $data['detalle_sectorial'] : "%";
            
            $con = getConexion();
            $sql = "SELECT fx_ccpet_saldodisponibilidad(
                '$id',
                '$vigencia',
                '$cuenta',
                '$fecha',
                '$fuente', 
                '$cpc', 
                '$indicador', 
                '$bpin', 
                '$dependencia', 
                '$medioPago', 
                '$vigenciaGasto', 
                '$detalleSectorial'
            ) as saldo";		
            $request = $con->select($sql)['saldo'];
            return $request;
            
        }

        public static function getParametroRubro($tipo){
            try {
                $con = getConexion();
                $sql = "SELECT * FROM ccpet_parametros_rubro WHERE tipo = '$tipo'";
                $request = $con->select($sql);
                if(empty($request)){ 
                    $request = [
                        "funcionamiento"=>[
                            'bpin'=>0,
                            'meta'=>0,
                            'fuente'=>1,
                            'dependencia'=>0,
                            'vigencia'=>0,
                            'medio_pago'=>0,
                            'cuenta'=>1,
                            'indicador'=>0,
                            'subprograma'=>0,
                            "tipo"=>"funcionamiento",
                        ],
                        "inversion"=>[
                            'bpin'=>1,
                            'meta'=>1,
                            'fuente'=>1,
                            'dependencia'=>0,
                            'vigencia'=>0,
                            'medio_pago'=>0,
                            'cuenta'=>0,
                            'indicador'=>1,
                            'subprograma'=>1,
                            "tipo"=>"inversion"
                        ]
                        
                    ]; 
                    $request = $request[$tipo];
                }
            } catch (\Throwable $th) {
                $request = [];
            }
            return $request;
        }

        public static function getRubro($parametros,$data){
            $rubro = [];
            if($parametros['tipo']=="inversion"){
                if($parametros['indicador']){
                    $arrIndicador = $data['indicador'];
                    $arrSubprograma = $data['subprograma'];
                    $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrIndicador[2].$arrIndicador[3]";
                    if($parametros['subprograma']){
                        $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrSubprograma[2].$arrIndicador[2].$arrIndicador[3]";
                    }
                    $rubro[] = $indicador;
                }
                if($parametros['bpin']){$rubro[] = $data['bpim'];}
                if($parametros['meta']){if($data['meta'] != 0){$rubro[] = $data['meta'];}}
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
            }else if($parametros['tipo']=="funcionamiento"){
                if($parametros['cuenta']){$rubro[] = $data['cuenta'];}
                if($parametros['fuente']){$rubro[] = $data['fuente'];}
                if($parametros['dependencia']){$rubro[] = $data['dependencia'];}
                if($parametros['vigencia']){$rubro[] = $data['vigencia_gasto'];}
                if($parametros['medio_pago']){$rubro[] = $data['medio_pago'];}
            }
            $rubro = implode("-",$rubro);
            return $rubro;
        }

        public static function getNombreRubro($data,$con=""){
            $version = getVersionGastosCcpet();
            
            $con = $con != "" ? $con : getConexion();
            $nombre ="";
            $meta="";
            if($data['bpim'] != ""){
                $sql = "SELECT nombre FROM ccpproyectospresupuesto WHERE codigo = '$data[bpim]'";
                $nombre = $con->select($sql)['nombre'];

                if($data['meta']!=""){
                    $meta = HelperPlaneacion::getNombreMeta(["bpin"=>$data['bpim'],"indicador"=>$data['indicador'],"meta"=>$data['meta']]);
                    $meta = " - Meta: $meta";
                }
            }else{
                $sql = "SELECT nombre FROM cuentasccpet WHERE version = $version AND codigo = '$data[cuenta]' OR concat(codigo,'-',codigo_auxiliar) = '$data[cuenta]'";
                $nombre = $con->select($sql)['nombre'];
            }

            $fuente = $data['fuente']."-".HelperPresupuesto::getNombreFuente($data['fuente']);
            $nombre = "$nombre - $fuente$meta";
            if($data['medio_pago']=="SSF"){
                $nombre.=" / Sin situación de fondos";
            }

            return $nombre;
        }

        public static function getSubprograma($codigo){
            $con = getConexion();
            $sql = "SELECT concat(codigo,codigo_subprograma) as codigo FROM ccpetprogramas WHERE codigo = '$codigo'";
            $codigo = $con->select($sql)['codigo'];
            $codigoFormato = formatCodigo($codigo,[2,2,4]);
            $data = ["codigo"=>$codigo,"formato"=>$codigoFormato,"partes"=>explode(".",$codigoFormato)];
            return $data;
        }

        public static function getIndicador($codigo){
            $codigoFormato = formatCodigo($codigo,[2,2,3,3]);
            $data = ["codigo"=>$codigo,"formato"=>$codigoFormato,"partes"=>explode(".",$codigoFormato)];
            return $data; 
        }

        public static function getNombreFuente($codigo){
            $version = getVersionGastosCcpet();
            $con = getConexion();
            $sql = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE  codigo_fuente = '$codigo'";
            $request = $con->select($sql)['nombre'];
            return $request;
        }

        public static function getCuentasSectores(){
            $con = getConexion();
			$sql = "SELECT * FROM ccpet_cuentasectores";
			$request = $con->select_all($sql);
			return $request;
		}

        public static function orderRubro($data){
            $rubro = $data;
            if($data['bpim'] != "" && $data['indicador'] != ""){
                $rubro['subprograma'] = HelperPresupuesto::getSubprograma(substr($data['indicador'],0,4))['partes'];
                $rubro['indicador_codigo'] = $data['indicador'];
                $rubro['indicador'] = HelperPresupuesto::getIndicador($data['indicador'])['partes'];
                $parametrosRubro = HelperPresupuesto::getParametroRubro('inversion');
            }else{
                $parametrosRubro = HelperPresupuesto::getParametroRubro('funcionamiento');
            }
            $rubro['rubro'] = HelperPresupuesto::getRubro($parametrosRubro,$rubro);
            $rubro['indicador'] = $rubro['indicador_codigo'];
            $rubro['nombre_rubro'] = HelperPresupuesto::getNombreRubro($rubro);
            $codigoRubro = $rubro['rubro'];
            $nombreRubro = $rubro['nombre_rubro'];

            return ["codigo"=>$codigoRubro,"nombre"=>$nombreRubro];
        }

        public static function getSaldoRp($data){
            $con = getConexion();
            $rp = $data["rp"];
            $cuenta = $data["cuenta"];
            $vigencia = $data["vigencia"];
            $fuente = $data["fuente"];
            $producto = $data["producto_servicio"];
            $indicador = $data["indicador"];
            $bpim = $data["bpim"];
            $vigGasto = $data["vigencia_gasto"];
            $seccion = $data["dependencia"];
            $tipoGasto = $data["tipo_gasto"];
            $detSectorial = $data["detalle_sectorial"];
            $meta = $data["meta"];
            $medioPago = $data["medio_pago"];

            $fechaInicial = $vigencia."-01-01";
            $fechaFinal = $vigencia."-12-31";

            $entrada = $con->select("SELECT
                coalesce(SUM(RD.valor),0) AS total
            FROM
                ccpetrp R,
                ccpetrp_detalle RD
            WHERE
                R.consvigencia = ?
                AND RD.fuente = ?
                AND RD.productoservicio = ?
                AND RD.indicador_producto = ?
                AND RD.bpim = ?
                AND RD.codigo_vigenciag = ?
                AND RD.seccion_presupuestal = ?
                AND RD.tipo_gasto = ?
                AND R.vigencia = ?
                AND R.tipo_mov = '201'
                AND RD.consvigencia = R.consvigencia
                AND NOT(R.estado = 'N')
                AND RD.cuenta = ?
                AND RD.tipo_mov = '201'
                AND RD.vigencia = ?
                AND (
                    RD.detalle_sectorial = ?
                    OR RD.detalle_sectorial = 0
                )
                AND (
                    RD.meta = ?
                    OR RD.meta = 0
                )
                AND RD.valor > 0
                AND R.fecha BETWEEN ? AND ?
                AND RD.medio_pago = ?",
                [
                    $rp,
                    $fuente,
                    $producto,
                    $indicador,
                    $bpim,
                    $vigGasto,
                    $seccion,
                    $tipoGasto,
                    $vigencia,
                    $cuenta,
                    $vigencia,
                    $detSectorial,
                    $meta,
                    $fechaInicial,
                    $fechaFinal,
                    $medioPago
                ])["total"];

            $ordenes = $con->select("SELECT
                coalesce(SUM(TD.valor),0) AS total
            FROM
                tesoordenpago T,
                tesoordenpago_det TD
            WHERE
                T.id_rp = ?
                AND T.vigencia = ?
                AND TD.fuente = ?
                AND TD.productoservicio = ?
                AND TD.indicador_producto = ?
                AND TD.bpim = ?
                AND TD.codigo_vigenciag = ?
                AND TD.seccion_presupuestal = ?
                AND TD.tipo_gasto = ?
                AND NOT(T.estado = 'N')
                AND T.tipo_mov = '201'
                AND T.id_orden = TD.id_orden
                AND TD.cuentap = ?
                AND (
                    TD.detalle_sectorial = ?
                    OR TD.detalle_sectorial = 0
                )
                AND (
                    TD.meta = ?
                    OR TD.meta = 0
                )
                AND T.fecha BETWEEN ? AND ?
                AND TD.medio_pago = ?",
            [
                $rp,
                $fuente,
                $producto,
                $indicador,
                $bpim,
                $vigGasto,
                $seccion,
                $tipoGasto,
                $vigencia,
                $cuenta,
                $detSectorial,
                $meta,
                $fechaInicial,
                $fechaFinal,
                $medioPago
            ])["total"];

            $nominas = $con->select("SELECT 
                coalesce(SUM(HNP.valor),0) AS total 
            FROM 
                hum_nom_cdp_rp HNR, 
                humnom_presupuestal HNP
            WHERE 
                HNR.rp = ? AND 
                HNR.nomina = HNP.id_nom AND 
                HNR.vigencia = ? AND 
                NOT(HNR.estado = 'N' OR HNR.estado = 'R')",
            [$rp,$vigencia])["total"];

            $reversadoOrdenes = $con->select("SELECT
                coalesce(SUM(TD.valor),0) AS total
            FROM
                tesoordenpago T,
                tesoordenpago_det TD
            WHERE
                T.id_rp = ?
                AND T.vigencia = ?
                AND (
                    T.tipo_mov = '401'
                    OR T.tipo_mov = '402'
                )
                AND TD.fuente = ?
                AND TD.productoservicio = ?
                AND TD.indicador_producto = ?
                AND TD.bpim = ?
                AND TD.codigo_vigenciag = ?
                AND TD.seccion_presupuestal = ?
                AND TD.tipo_gasto = ?
                AND (
                    TD.detalle_sectorial = ?
                    OR TD.detalle_sectorial = 0
                )
                AND (
                    TD.meta = ?
                    OR TD.meta = 0
                )
                AND T.id_orden = TD.id_orden
                AND TD.cuentap = ?
                AND T.fecha BETWEEN ? AND ?
                AND TD.medio_pago = ?",
            [
                $rp,
                $fuente,
                $producto,
                $indicador,
                $bpim,
                $vigGasto,
                $seccion,
                $tipoGasto,
                $cuenta,
                $vigencia,
                $detSectorial,
                $meta,
                $fechaInicial,
                $fechaFinal,
                $medioPago
            ])["total"];

            $reversadoRp = $con->select("SELECT
                coalesce(SUM(RD.valor),0) AS total
            FROM
                ccpetrp R,
                ccpetrp_detalle RD
            WHERE
                R.consvigencia = ?
                AND R.vigencia = ?
                AND (
                    R.tipo_mov = '401'
                    OR R.tipo_mov = '402'
                )
                AND RD.consvigencia = R.consvigencia
                AND (
                    RD.tipo_mov = '401'
                    OR RD.tipo_mov = '402'
                )
                AND RD.vigencia = ?
                AND NOT(R.estado = 'N')
                AND RD.cuenta = ?
                AND RD.fuente = ?
                AND RD.productoservicio = ?
                AND RD.indicador_producto = ?
                AND RD.bpim = ?
                AND RD.codigo_vigenciag = ?
                AND RD.seccion_presupuestal = ?
                AND RD.tipo_gasto = ?
                AND (
                    RD.detalle_sectorial = ?
                    OR RD.detalle_sectorial = 0
                )
                AND (
                    RD.meta = ?
                    OR RD.meta = 0
                )
                AND RD.valor > 0
                AND R.fecha BETWEEN ? AND ?
                AND RD.medio_pago = ?",
            [
                $rp,
                $fuente,
                $producto,
                $indicador,
                $bpim,
                $vigGasto,
                $seccion,
                $tipoGasto,
                $vigencia,
                $cuenta,
                $vigencia,
                $detSectorial,
                $meta,
                $fechaInicial,
                $fechaFinal,
                $medioPago
            ])["total"];
            
            $resultado = $entrada - ($ordenes + $nominas) + $reversadoOrdenes - $reversadoRp;
            return $resultado;
        }
    }
?>