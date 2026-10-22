<?php
    class NominaModel extends Mysql {
        private $intConsecutivo;
        private $intIdCdp;
        private $intVigencia;
        private $strFecha;
        private $strTercero;
        private $intTipo;
        private $intTipoEgreso;

        function __construct(){
            parent::__construct();
        }

        public function selectNomina($data){
            $this->intConsecutivo = $data['id'];
            $this->intIdCdp = $data['cdp'];
            $this->intVigencia = $data['vigencia'];
            $this->strTercero = $data['tercero'];
            $this->intTipo = $data['tipo'];
            $this->intTipoEgreso = $data['tipo_egreso'];

            $sql="SELECT cab.id_nom,cab.fecha,m.nombre as mes,m.id as id_mes,
            cab.vigencia,cab.estado,eg.id_egreso
            FROM humnomina cab
            LEFT JOIN tesoegresosnomina eg ON eg.id_orden = cab.id_nom AND eg.estado = 'S'
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.id_nom = $this->intConsecutivo";

            $request = $this->select($sql);

            if(!empty($request)){
                $arrDetalle = $this->selectLiquidacion();
                $total = count(is_array($arrDetalle ?? null) ? $arrDetalle : []);
                $arrCdpDet = $this->selectNominaCdpDet();
                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $cdpDet = array_values(array_filter(is_array($arrCdpDet ?? null) ? $arrCdpDet : [],function($e) use($det){
                        return $det['id'] == $e['codFuncionario'];
                    }));

                    if(!empty($arrCdpDet)){
                        $det['presupuesto'] = $cdpDet;
                    }

                    $det['nombre'] = getNombreTercero($det['documento']);
                    $det['nombre_eps'] = getNombreTercero($det['tercero_eps']);
                    $det['nombre_arl'] = getNombreTercero($det['tercero_arl']);
                    $det['nombre_afp'] = getNombreTercero($det['tercero_afp']);
                    $det['nombre_fondo'] = getNombreTercero($det['tercero_fondo']);
                    $det['descuentos'] = [];
                    
                    if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false
                    && strpos($det['descripcion'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                        $det['descuentos'] = $this->selectNominaDescuentos($this->intConsecutivo,$det['id'],$det['tipo_pago']);
                    }

                    $arrDetalle[$i] = $det;
                }

                $request['detalle'] = $arrDetalle;
            }
            return $request;
        }

        private function selectLiquidacion(){
            $condicion = $this->intTipo == 1 && $this->intTipoEgreso != 3 ? "AND det.cedulanit = '$this->strTercero'" : "";
            
            $sql = "SELECT det.id_nom,
            det.cedulanit as documento,
            det.salbas as salario,
            det.diaslab dias,
            det.devendias as total,
            det.ibc as valor_ibc,
            det.valor_salud_empleado,
            det.saludemp as valor_salud_empresa,
            det.valor_pension_empleado,
            det.pensionemp as valor_pension_empresa,
            det.valor_fondo,
            det.retefte as valor_retencion,
            det.otrasdeduc as valor_descuento,
            det.totaldeduc as valor_total_descuentos,
            det.netopagar as valor_neto,
            det.cajacf as valor_aporte_ccf,
            det.sena as valor_aporte_sena,
            det.icbf as valor_aporte_icbf,
            det.instecnicos as valor_aporte_inst,
            det.esap as valor_aporte_esap,
            det.basepara as valor_ibc_para,
            det.basearp as valor_ibc_arl,
            det.arp as valor_arl,
            det.totalsalud as valor_total_salud,
            det.totalpension as valor_total_pension,
            det.tipopago as tipo_pago,
            det.idfuncionario as id,
            det.detalle as descripcion,
            vap.nombre as nombre_variable,
            det.vinculacion,
            det.ptto_salario,
            det.ptto_pago,
            det.ptto_para,
            vap.funcionamiento,
            vap.inversion,
            vap.gastoscomerc as comercial,
            det.cc as centro_costo,
            det.indicador_producto,
            det.tercero_eps,
            det.tercero_arl,
            det.tercero_afp,
            det.tercero_fondo,
            det.meta
            FROM humnomina_det det
            LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
            WHERE det.id_nom = $this->intConsecutivo $condicion";
            
            $request = $this->select_all($sql);
            $liquidacionPagos = $this->select("SELECT id_nom FROM humnomina_planilla_det WHERE id_planilla = {$this->intConsecutivo}");

            foreach ($request as &$req) {
                if(!empty($liquidacionPagos)){
                    $sql = "SELECT id_aprob 
                    FROM humnomina_aprobado
                    WHERE tercero = {$req['documento']} AND id_nom = {$liquidacionPagos['id_nom']}";
                    $req['id_aprobado'] = $this->select($sql)['id_aprob'];
                }
            }

            return $request;
        }

        private function selectNominaCdpDet(){
            $strTercero = $this->intTipoEgreso != 2 ? "AND aux.documento = '$this->strTercero'" : ""; 
            $sql = "SELECT aux.*, ptto.porcentaje 
            FROM ccpetcdp_proyecto_aux aux
            LEFT JOIN hum_contratos_ptto_pagos ptto 
            ON ptto.contrato_id = aux.codFuncionario AND estado = 'S'
            AND aux.seccionPresu = ptto.seccion AND ptto.centro = aux.centroCosto 
            WHERE consvigencia = $this->intIdCdp AND vigencia = $this->intVigencia $strTercero
            GROUP BY aux.tipoPago,aux.documento,aux.seccionPresu,aux.centroCosto,
            aux.cuentaPresu,aux.proyecto,aux.programatico,aux.fuente,aux.tipoGasto,aux.meta";
            $request = $this->select_all($sql);
            return $request;
        }

        private function selectNominaDescuentos(int $intConsecutivo,int $intContrato,string $strTipoPago){
            $this->intConsecutivo = $intConsecutivo;
            
            $sql = "SELECT det.*,ret.modo_pago FROM humnomina_det_desc det
            INNER JOIN humretenempleados ret ON ret.id = det.id_descuento
            WHERE det.id_nom = $this->intConsecutivo AND det.tipo_pago = '$strTipoPago' 
            AND det.contrato_id = $intContrato AND det.tipo_descuento = 'DE' AND det.estado = 'S'";
            $request = $this->select_all($sql);
            foreach ($request as &$data) {
                $data['detalle'] = $this->selectCuentaDescuento($data['tipo_retencion'],$data['modo_pago']);
            }
            return $request;
        }

        private function selectCuentaDescuento($codigo,$medio="CSF"){
            if($medio =="CSF"){
                $sql = "SELECT DISTINCT T1.nombre,T1.beneficiario,T2.cuenta
                    FROM humvariablesretenciones AS T1
                    INNER JOIN humvariablesretenciones_det AS T2 ON T1.codigo = T2.codigo
                    WHERE T1.codigo = '$codigo' AND T2.credito = 'S' ORDER BY T2.fechainicial LIMIT 1";
                $request = $this->select($sql);
            }else{
                $sql = "SELECT nombre,cuentacontable as cuenta FROM tesomediodepagossf WHERE id = '$codigo'";
				$request = $this->select($sql);
				$request['beneficiario'] = configBasica()['nit'];
            }
            return $request;
        }

        private function selectCuentaRetencion($codigo){
            $sql = "SELECT T2.conceptoingreso as codigo, T1.nombre FROM tesoretenciones T1, tesoretenciones_det T2
            WHERE T1.id = T2.codigo AND T1.id = '$codigo'";
            $request = $this->select($sql);
            return $request;
        }

        public function selectNominasAprobadas($data){
            $intPaginas = $data['paginas'];
            $intPaginaNow = $data['pagina'];
            $strFechaInicial = $data['fecha_inicial'];
            $strFechaFinal = $data['fecha_final'];
            $strCodigo = $data['codigo'];
            $strLiquidacion = $data['liquidacion'];
            $intTipoEgreso=$data['tipo_egreso'];

            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($strLiquidacion !=""){
                $strLiquidacion = " AND cab.id_nom = '$strLiquidacion'";
            }

            if($strCodigo !=""){
                $strCodigo = " AND cab.id_aprob ='$strCodigo'";
            }

            $tipoEgreso ="";

            if($intTipoEgreso != ""){
                if($intTipoEgreso == 1){
                    $tipoEgreso = " AND hum.tipo = 1";
                }else if($intTipoEgreso == 3){
                    $tipoEgreso = " AND hum.tipo = 1";
                }else{
                    $tipoEgreso = " AND hum.tipo = 2";
                }
            }

            $nit = configBasica()['nit'];
            if($intTipoEgreso != 3){
                $sql = "SELECT
                cab.id_aprob as id,
                cab.id_nom as nomina,
                cab.id_cdp as cdp,
                cab.id_rp as rp,
                cab.id_solicitud as solicitud,
                cab.descripcion,
                cab.vigencia,
                cab.estado,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
                cab.fecha as fecha_n,
                t.cedulanit as codigo,
                cab.tercero,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre,
                cab.tipo_mov,
                hum.tipo
                FROM humnomina_aprobado cab
                INNER JOIN humnomina hum ON cab.id_nom = hum.id_nom
                LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strLiquidacion $strCodigo $tipoEgreso
                AND cab.tipo_mov = '201' AND cab.estado ='S' 
                GROUP BY cab.id_aprob ORDER BY cab.id_aprob DESC";
    
                $request = $this->select_all($sql);

                $datos = [];

                foreach ($request as $det) {
                    if($intTipoEgreso == 1){
                        $sql = "SELECT 1
                        FROM tesoegresosnomina eg
                        INNER JOIN tesoegresosnomina_det det ON eg.id_orden = det.id_orden AND det.estado = 'S'
                        WHERE eg.id_orden = $det[id] AND eg.estado = 'S'
                        AND det.tipo NOT IN('SE','PE','DS','RE','FS','PR','SR','F')";
                        $req = $this->select($sql);
                        if(empty($req)){
                            $datos[] = $det;
                        }
                        
                    }else if($intTipoEgreso == 2){
                        $sql = "SELECT 1
                        FROM tesoegresosnomina eg
                        INNER JOIN tesoegresosnomina_det det ON eg.id_orden = det.id_orden AND det.estado = 'S'
                        WHERE eg.id_orden = $det[id] AND eg.estado = 'S'
                        AND det.tipo IN('SE','PE','DS','RE','FS','PR','SR','F')";
                        $req = $this->select($sql);
                        if(empty($req)){
                            $datos[] = $det;
                        }
                    }
                }
                $request = $datos;
            }else{
                $sql = "SELECT
                cab.id_nom as id,
                cab.id_nom as nomina,
                cab.id_cdp as cdp,
                cab.id_rp as rp,
                cab.id_solicitud as solicitud,
                hum.descripcion,
                cab.vigencia,
                cab.estado,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha,
                cab.fecha as fecha_n,
                cab.tipo_mov,
                hum.tipo
                FROM humnomina_aprobado cab
                INNER JOIN humnomina hum ON cab.id_nom = hum.id_nom
                WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strLiquidacion $strCodigo $tipoEgreso
                AND cab.tipo_mov = '201' AND cab.estado ='S' 
                GROUP BY cab.id_nom ORDER BY cab.id_nom DESC";

                $request = $this->select_all($sql);
                $request = $this->checkDescuentos($request,$nit);
            }

            $arrResponse = array("data"=>$request,"start_page"=>1,"limit_page"=>1,"total_pages"=>1);
            return $arrResponse;
        }

        private function checkDescuentos($request,$nit){
            $datos = [];
            foreach ($request as $det) {
                $sql = "SELECT cab.tercero as codigo
                FROM humnomina_aprobado cab
                INNER JOIN humnomina hum ON cab.id_nom = hum.id_nom
                WHERE cab.id_nom = $det[nomina] AND cab.tipo_mov = '201' AND cab.estado ='S' 
                GROUP BY cab.id_aprob ORDER BY cab.id_aprob DESC";

                $terceros = array_column($this->select_all($sql),"codigo");

                foreach ($terceros as $tercero) {
                    $sql = "SELECT des.tipo_retencion,ret.modo_pago
                    FROM humnomina_aprobado cab
                    INNER JOIN humnomina_det_desc des  ON des.id_nom = cab.id_nom
                    INNER JOIN humretenempleados ret ON ret.id = des.id_descuento
                    WHERE cab.id_nom = $det[nomina] AND des.estado = 'S' AND des.tipo_descuento = 'DE' AND des.tercero = '$tercero' 
                    GROUP BY des.tipo_retencion,ret.modo_pago";
                    $desc = $this->select_all($sql);

                    if(!empty($desc)){
                        $flag = false;
                        foreach ($desc as $d) {

                            if($d['modo_pago'] =="CSF"){
                                $sql = "SELECT * FROM humvariablesretenciones cab
                                INNER JOIN tesoegresosnomina_det det ON  cab.beneficiario = det.tercero
                                INNER JOIN tesoegresosnomina eg ON det.id_egreso = eg.id_egreso
                                WHERE det.tercero = '$tercero' AND eg.id_orden = '$det[id]' AND eg.estado = 'S'";
                                $resp = $this->select($sql);
   
                                if(empty($resp)){
                                    $flag = true;
                                    break;
                                }
                            }else if($d['modo_pago'] == "SSF"){
                                $sql = "SELECT * FROM tesoegresosnomina eg
                                INNER JOIN tesoegresosnomina_det det ON eg.id_egreso = det.id_egreso
                                WHERE eg.estado = 'S' AND det.tercero = '$nit' AND eg.id_orden = '$det[id]' ";  

                                $resp = $this->select($sql);
                                if(empty($resp)){
                                    $flag = true;
                                    break;
                                }
                            }
                        }

                        if($flag){
                            $datos[] = $det;
                        }
                    }
                }

            }

            $datos = array_map("unserialize",array_unique(array_map("serialize",$datos)));
            return $datos;
        }

        public function selectAprobado($nomina,$tercero){
            $sql = "SELECT id_aprob as id FROM humnomina_aprobado WHERE id_nom = $nomina AND tercero = '$tercero'";
            $request = $this->select($sql)['id'];
            return $request;
        }
    }
?>
