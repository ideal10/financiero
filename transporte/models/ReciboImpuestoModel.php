<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ERROR);
    class ReciboImpuestoModel extends Mysql{
        private $intConsecutivo;
        private $strFecha;
        public function getAllLiquidacionImpuestos($txt_search, $pagina_actual, $limite_pagina) {
            $limit = $search = "";

            if ($limite_pagina <> "") {
                $inicio = ($pagina_actual - 1) * $limite_pagina;
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($txt_search <> "") {
                $search = "AND id LIKE '$txt_search' OR placa LIKE '$txt_search%' OR propietario LIKE '$txt_search%' ";
            }

            $sql_liquidaciones = "SELECT id, fecha, placa, propietario, total_departamento AS total_pago FROM trans_impuesto_cab WHERE estado = 'S' $search ORDER BY id DESC $limit";
            $row_liquidaciones = $this->select_all($sql_liquidaciones);

            foreach ($row_liquidaciones as $i => $liquidacion) {
                $row_liquidaciones[$i]["nombre"] = getNombreTercero($liquidacion["propietario"]);
                $row_liquidaciones[$i]["total_pago"] = round($row_liquidaciones[$i]["total_pago"]);
            }

            $sql_total = "SELECT COUNT(*) AS total FROM trans_impuesto_cab WHERE estado = 'S' $search";
            $total_registros = $this->select($sql_total)["total"];
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return ["liquidaciones"=>$row_liquidaciones,"total"=>$totalPages];
        }

        public function getAllRecaudos($txt_search, $pagina_actual, $limite_pagina) {
            $limit = $search = "";

            if ($limite_pagina <> "") {
                $inicio = ($pagina_actual - 1) * $limite_pagina;
                $limit = "LIMIT $inicio, $limite_pagina";
            }

            if ($txt_search <> "") {
                $search = " AND recaudo.id LIKE '$txt_search' OR liquidacion.placa LIKE '$txt_search%' OR liquidacion.propietario LIKE '$txt_search%' ";
            }

            $sql_recaudos = "SELECT recaudo.id, recaudo.fecha, recaudo.liquidacion_id, liquidacion.placa,
            liquidacion.propietario, recaudo.medio_pago, recaudo.cuenta_bancaria, recaudo.valor_recaudo, recaudo.detalle, recaudo.estado
            FROM trans_recaudo_impuesto AS recaudo INNER JOIN trans_impuesto_cab AS liquidacion ON recaudo.liquidacion_id = liquidacion.id
            WHERE recaudo.id <> 0 $search
            ORDER BY recaudo.id DESC $limit";
            $row_recaudos = $this->select_all($sql_recaudos);

            foreach ($row_recaudos as $i => $recaudo) {
                $row_recaudos[$i]["nombre_propietario"] = getNombreTercero($recaudo["propietario"]);
            }

            $sql_total = "SELECT recaudo.id, recaudo.fecha, recaudo.liquidacion_id, liquidacion.placa,
            liquidacion.propietario, recaudo.medio_pago, recaudo.cuenta_bancaria, recaudo.valor_recaudo, recaudo.detalle, recaudo.estado
            FROM trans_recaudo_impuesto AS recaudo INNER JOIN trans_impuesto_cab AS liquidacion ON recaudo.liquidacion_id = liquidacion.id
            WHERE recaudo.id <> 0 $search
            ORDER BY recaudo.id DESC";
            $requestTotal = $this->select_all($sql_total);
            $total_registros = count(is_countable($requestTotal) ? $requestTotal : (array) $requestTotal);
            if($total_registros > 0){
                for ($i=0; $i < $total_registros; $i++) {
                    $data=$requestTotal[$i];
                    $sqlCuenta = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
                    FROM tesobancosctas TB1
                    INNER JOIN terceros TB2
                    ON TB1.tercero = TB2.cedulanit
                    INNER JOIN cuentasnicsp TB3
                    ON TB1.cuenta=TB3.cuenta
                    WHERE TB1.estado='S' AND TB1.ncuentaban = '{$data['cuenta_bancaria']}'";
                    $arrCuenta = $this->select($sqlCuenta);
                    $data["cuenta_contable"] = $arrCuenta['cuenta'];
                    $requestTotal[$i] = $data;
                }
            }
            $totalPages = intval($total_registros > 0 ? ceil($total_registros/$limite_pagina) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            return ["recaudos"=>$row_recaudos,"total"=>$totalPages,"full_data"=>$requestTotal];
        }
        public function selectLiquidacion(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT *,date_format(fecha,'%d/%m/%Y') as fecha_format FROM trans_impuesto_cab WHERE id = $this->intConsecutivo";
            $request = $this->select($sql);
            if(!empty($request)){
                $sqlDet = "SELECT * FROM trans_impuesto_det WHERE impuesto_id = $this->intConsecutivo ORDER BY vigencia DESC";
                $request['detalle'] = $this->select_all($sqlDet);
            }
            return $request;
        }
        public function selectEdit(int $intConsecutivo){
            $sql_recaudos = "SELECT recaudo.id, recaudo.fecha, date_format(recaudo.fecha,'%d/%m/%Y') as fecha_format, recaudo.liquidacion_id, liquidacion.placa,
            liquidacion.propietario, recaudo.medio_pago, recaudo.cuenta_bancaria, recaudo.valor_recaudo, recaudo.detalle, recaudo.estado
            FROM trans_recaudo_impuesto AS recaudo INNER JOIN trans_impuesto_cab AS liquidacion ON recaudo.liquidacion_id = liquidacion.id
            WHERE recaudo.id <> 0  AND recaudo.id = $intConsecutivo";
            $row_recaudos = $this->select($sql_recaudos);
            $row_recaudos["nombre_propietario"] = getNombreTercero($row_recaudos["propietario"]);

            $sqlCuenta = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND TB1.ncuentaban = '{$row_recaudos['cuenta_bancaria']}'";
            $arrCuenta = $this->select($sqlCuenta);
            $row_recaudos["nombre_cuenta"] = $arrCuenta['nombre'];
            $row_recaudos["cuenta_contable"] = $arrCuenta['cuenta'];
            return $row_recaudos;
        }
        public function getCuentasBancoTransito(){
            $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2
            ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3
            ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND TB1.ncuentaban = '735009607'";
            $request = $this->select_all($sql);
            return $request;
        }
        public function insertComprobanteDet(int $intConsecutivo,array $arrLiquidacion,string $strVigencia,string $strCuentaContable,$intValorTotal = 0){
            $this->intConsecutivo = $intConsecutivo;
            $this->strFecha = $strVigencia;
            $request = 0;
            $this->delete("DELETE FROM ppto_trans_impuesto_vehicular WHERE idrecibo = $this->intConsecutivo");
            $totalContabilidad = 0;
            $totalPtto = 0;
            $arrDetalle = $arrLiquidacion['detalle'];
            $intTotalDetalle = count(is_countable($arrDetalle) ? $arrDetalle : (array) $arrDetalle)-1;
            $intContador = 0;
            foreach ($arrDetalle as $data) {
                $arrIngresos = $data['ingresos'];
                $totalIngresos = count(is_array($arrIngresos) ? array_filter($arrIngresos,fn($e) => $e!=0) : [])-1;
                $intContadorIngreso = 0;
                foreach ($arrIngresos as $ingreso) {
                    $intValor = 0;
                    $intValorPtto = 0;
                    $strTabla = "trans_servicios_det";
                    if($ingreso == 1){
                        $intValorPtto = $data['impuesto']-$data['impuesto_descuento'];
                        $intValor = $data['impuesto']-$data['impuesto_descuento'];
                        $strDetalle = "Recaudo impuesto vehicular vigencia actual ".$data['vigencia']." placa ".$arrLiquidacion['placa'];
                    }else if($ingreso == 2){
                        $intValor = $data['impuesto'];
                        $intValorPtto = $data['impuesto'];
                        $strDetalle = "Recaudo impuesto vehicular vigencia anterior ".$data['vigencia']." placa ".$arrLiquidacion['placa'];
                    }else if($ingreso == 3){
                        $intValorPtto = $data['interes_mora'];
                        $intValor = $data['interes_mora'];
                        $strDetalle = "Recaudo intereses sobre impuesto vehicular ".$data['vigencia']." placa ".$arrLiquidacion['placa'];
                    }else if($ingreso == 5){
                        $intValorPtto = $data['sancion'];
                        $intValor = $data['sancion'];
                        $strDetalle = "Recaudo sanción por extemporeanidad ".$data['vigencia']." placa ".$arrLiquidacion['placa'];
                        $ingreso = 1;
                        $strTabla = "trans_sanciones_det";
                    }
                    $arrIngresosDet = getIngresosDet($ingreso,$strTabla);
                    foreach ($arrIngresosDet as $ingresoDet) {
                        $strTercero = $arrLiquidacion['propietario'];
                        $strCentroCosto = "01";
                        $strSeccion = $ingreso == 4 ? "01" : $ingresoDet['seccion'];
                        $idConcepto = $ingresoDet['concepto'];
                        $intPorcentaje = $ingresoDet['porcentaje']/100;
                        $valorPtto = round($intValorPtto * $intPorcentaje);
                        //Afectación presupuestal
                        if($ingresoDet['cuentapres'] !="" && $valorPtto > 0){
                            setPtto("ppto_trans_impuesto_vehicular",$ingresoDet['cuentapres'],$this->intConsecutivo,$valorPtto,$this->strFecha,$ingresoDet['fuente'],$ingresoDet['cuenta_clasificadora'],$ingresoDet['seccion'],"CSF",1);
                        }
                        //Afectación contable
                        if($strSeccion =="01"){
                            if($ingreso != 4){
                                $intPorcentaje = $ingresoDet['porcentaje'] == 20 ? 0.2 : 0.8;
                                $valor = round($intValor * $intPorcentaje);

                                $idConcepto = $ingresoDet['concepto'];
                                if($ingresoDet['porcentaje'] == 20){
                                    //Volcar cuentas contables para el 20% y el tercero es la alcaldia de puerto carreño
                                    $strTercero = "892099305";
                                    $arrConceptos = getConceptoDet($idConcepto,14,"TI",$strCentroCosto,"","",true);
                                }else{
                                    //Se corrige la diferencia entre el valor total del recaudo y contabilidad
                                    $totalContabilidad+=$valor;
                                    if($intContador == $intTotalDetalle){
                                        if($totalIngresos == $intContadorIngreso){
                                            $diferencia = $intValorTotal-$totalContabilidad;
                                            $valor+=$diferencia;
                                        }
                                    }
                                    //Se busca la cuenta débito la cual se comportará como crédito
                                    $arrConceptoVigencia = array_first(is_array($legacyCountable = getConceptoDet($idConcepto,14,"TI",$strCentroCosto)) ? array_filter(
                                        $legacyCountable,fn($concepto) => $concepto['debito'] == "S"
                                    ) : []);
                                    $arrConceptoVigencia['debito'] = "N";
                                    $arrConceptoVigencia['credito'] = "S";
                                    //Se agregan los conceptos y se agrega la cuenta contable del banco que se comporta como débito
                                    $arrConceptos = [$arrConceptoVigencia,["debito"=>"S","credito"=>"N","cuenta"=>$strCuentaContable]];
                                }
                                $request = setComprobanteDet($idConcepto,$strCentroCosto,88,$this->intConsecutivo,$valor,$strTercero,$strDetalle,$this->strFecha,14,"TI",1,$arrConceptos);
                            }

                        }
                    }
                    $intContadorIngreso++;
                }
                $intContador++;
            }
            return $request;
        }
        public function insertRecaudo($data) {
            $sql_insert_recaudo = "INSERT INTO trans_recaudo_impuesto (fecha, liquidacion_id, medio_pago, cuenta_bancaria, cuenta_contable, valor_recaudo, detalle, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $data_recaudo = [
                $data["fecha"],
                $data["liquidacion_id"],
                $data["medio_pago"],
                $data["cuenta_bancaria"],
                $data["cuenta_contable"],
                $data["valor_recaudo"],
                $data["detalle"],
                $data["estado"]
            ];

            $id = $this->insert($sql_insert_recaudo, $data_recaudo);
            if ($id > 0) {
                $this->cambioEstadoPago($data["liquidacion_id"]);
                $this->create_auditoria("Crear", $id);
            }
            return $id;
        }

        private function cambioEstadoPago($liquidacion_id) {
            $sql_cab = "UPDATE trans_impuesto_cab SET estado = ? WHERE id = $liquidacion_id";
            $sql_det = "UPDATE trans_impuesto_det SET estado = ? WHERE impuesto_id = $liquidacion_id";
            $this->update($sql_cab, ["P"]);
            $this->update($sql_det, ["P"]);
        }

        private function create_auditoria(string $accion, int $consecutivo) {
            $sql_funcion = "SELECT id FROM trans_funciones WHERE nombre = 'Recaudo impuesto'";
            $funcion = $this->select($sql_funcion);

            insertAuditoria("trans_auditoria","trans_funciones_id",$funcion["id"],$accion,$consecutivo);
        }

        public function anularRecaudo($id) {
            $sql = "SELECT liquidacion_id FROM trans_recaudo_impuesto WHERE id = $id";
            $request = $this->select($sql);
            $row_anular = 0;
            if (!empty($request)) {
                $idLiquidacion = $request['liquidacion_id'];
                $sql_anular = "UPDATE trans_recaudo_impuesto SET estado = ? WHERE id = $id";
                $row_anular = $this->update($sql_anular, ["N"]);

                $this->update("UPDATE trans_impuesto_cab SET estado=? WHERE id = $idLiquidacion",['S']);
                $this->update("UPDATE trans_impuesto_det SET estado=? WHERE impuesto_id = $idLiquidacion",['S']);
                $this->update("UPDATE comprobante_cab SET estado=? WHERE numerotipo = $id AND tipo_comp = 88",[0]);
                $this->update("UPDATE comprobante_det SET estado=? WHERE numerotipo = $id AND tipo_comp = 88",[0]);
                $this->create_auditoria("Anular", $id);
            }

            return $row_anular;
        }
    }
?>
