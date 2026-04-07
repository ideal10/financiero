<?php
    class LiquidacionModel extends Mysql{
        private $intConsecutivo;
        private $intIdNovedad;
        private $strFecha;
        private $intMes;
        private $intVigencia;
        private $strDescripcion;

        function __construct(){
            parent::__construct();
        }
        
        public function insertLiquidacion(string $strFecha,int $intMes,int $intVigencia,int $intIdNovedad,string $strDescripcion,int $intRetroactivo,int $intTipo,$arrLiquidaciones){
            $this->strFecha = $strFecha;
            $this->intMes = $intMes;
            $this->intVigencia = $intVigencia;
            $this->intIdNovedad = $intIdNovedad;
            $this->strDescripcion = $strDescripcion;
            if($intRetroactivo){
                $sql = "INSERT INTO humnomina (fecha,mes,vigencia,estado,novedad_id,descripcion,retroactivo,tipo,cc) VALUES(?,?,?,?,?,?,?,?,?)";
                $request = $this->insert($sql,[$this->strFecha,$this->intMes,$this->intVigencia,"S",$this->intIdNovedad,$this->strDescripcion,1,$intTipo,'01']);
            }else{
                $sql = "INSERT INTO humnomina (fecha,mes,vigencia,estado,novedad_id,descripcion,tipo,cc) VALUES(?,?,?,?,?,?,?,?)";
                $request = $this->insert($sql,[$this->strFecha,$this->intMes,$this->intVigencia,"S",$this->intIdNovedad,$this->strDescripcion,$intTipo,'01']);
                $this->update("UPDATE hum_novedadespagos_cab SET prenomina=? WHERE id = $this->intIdNovedad",[$request]);
                $this->update("UPDATE hum_retencionesfun_cab SET id_nom=? WHERE novedad_id = $this->intIdNovedad",[$request]);
            }
            if($intTipo == 2){
                foreach ($arrLiquidaciones as $det) {
                    $sql = "INSERT INTO humnomina_planilla_det (id_planilla,id_nom) VALUES (?,?)";
                    $this->insert($sql,[$request,$det['id']]);
                }
            }
            $sqlNom = "INSERT INTO hum_nom_cdp_rp (nomina, cdp, rp, codaprobado, vigencia, estado,solicitud) VALUES ( ?,?,?,?,?,?,?)";
            $this->insert($sqlNom,[$request,0,0,0,$this->intVigencia,"S",0]);
            return $request;
        }

        public function insertLiquidacionDet(int $intConsecutivo,array $arrData,array $arrDescuentos,array $arrRetenciones,$intTipo){
            $this->intConsecutivo = $intConsecutivo;
            foreach ($arrData as $data) {
                if($data['type']=="det" && $data['salario'] > 0){
                    $sql="INSERT INTO humnomina_det(
                    id_nom, cedulanit, salbas, diaslab, devendias, ibc, salud,
                    saludemp, pension, pensionemp, fondosolid, retefte, otrasdeduc, totaldeduc, netopagar, estado, cajacf,
                    sena, icbf, instecnicos, esap, tipofondopension, basepara, basearp, arp, totalsalud,
                    totalpension, tipopago, idfuncionario,detalle,vinculacion,ptto_salario,ptto_pago,ptto_para,bpin,indicador_producto,fuente,cc,
                    cesantias,tercero_eps,tercero_arl,tercero_afp,tercero_fondo,seccion_presupuestal,tipo_contrato,valor_empleado,valor_resultado,
                    valor_salud_empleado,valor_pension_empleado,valor_fondo,meta)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $arrInsert = [
                        $this->intConsecutivo,
                        $data['documento'],
                        $data['salario'],
                        $data['dias'],
                        $intTipo == 1 ? $data['total'] : 0,
                        $data['valor_ibc'],
                        $intTipo == 1 ? $data['valor_salud_empleado'] : 0,
                        $intTipo == 2 ? $data['valor_salud_empresa'] : 0,
                        $intTipo == 1 ? $data['valor_pension_empleado'] : 0,
                        $intTipo == 2 ? $data['valor_pension_empresa'] : 0,
                        $intTipo == 1 ? $data['valor_fondo'] : 0,
                        $intTipo == 1 ? $data['valor_retencion'] : 0,
                        $intTipo == 1 ? $data['valor_descuento'] : 0,
                        $intTipo == 1 ? $data['valor_total_descuentos'] : 0,
                        $data['valor_neto'],
                        "S",
                        $intTipo == 2 ? $data['valor_aporte_ccf'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_sena'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_icbf'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_inst'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_esap'] : 0,
                        $data['tipo_fondo'],
                        $intTipo == 2 ? $data['valor_ibc_para'] : 0,
                        $intTipo == 2 ? $data['valor_ibc_arl'] : 0,
                        $intTipo == 2 ? $data['valor_arl'] : 0,
                        $intTipo == 2 ? $data['valor_total_salud'] : 0,
                        $intTipo == 2 ? $data['valor_total_pension'] : 0,
                        $data['tipo_pago'],
                        $data['id'],
                        $data['nombre'],
                        $data['vinculacion'],
                        $data['ptto_salario'],
                        $data['ptto_pago'],
                        $data['ptto_para'],
                        $data['bpin'] !="" ? $data['bpin'] : "",
                        $data['indicador'] != "" ? $data['indicador'] : "",
                        $data['fuente'] != "" ? $data['fuente'] : "",
                        $data['centro'] != "" ? $data['centro'] : "",
                        $data['cesantias'],
                        $data['tercero_eps'],
                        $data['tercero_arl'],
                        $data['tercero_afp'],
                        $data['tercero_fondo'],
                        $data['seccion'],
                        $data['tipo_contrato'],
                        $intTipo == 2 ? $data['valor_empleado'] : 0,
                        $intTipo == 2 ? $data['resultado'] : 0,
                        $data['valor_salud_empleado'],
                        $data['valor_pension_empleado'],
                        $data['valor_fondo'],
                        $data['meta'] != "" ? $data['meta'] : "",
                    ];
                    $this->insert($sql,$arrInsert);
                }
            }
            foreach ($arrDescuentos as $data) {
                if($data['type']=="valor"){
                    $sql = "INSERT INTO humnomina_det_desc (id_nom, tercero, descripcion, valor, tipo_pago,contrato_id,tipo_retencion,tipo_descuento,id_descuento) VALUES(?,?,?,?,?,?,?,?,?)";
                    $dato = [
                        $this->intConsecutivo,
                        $data['documento'],
                        $data['descripcion'],
                        $data['valor'],
                        $data['tipo_pago'],
                        $data['contrato_id'],
                        $data['tipo_retencion'],
                        "DE",
                        $data['id_descuento'],
                    ];
                    $this->insert($sql,$dato);
                }
            }
            foreach ($arrRetenciones as $data) {
                $sql = "INSERT INTO humnomina_det_desc (id_nom, tercero, descripcion, valor, tipo_pago,contrato_id,tipo_retencion,tipo_descuento) VALUES(?,?,?,?,?,?,?,?)";
                $dato = [
                    $this->intConsecutivo,
                    $data['documento'],
                    $data['descripcion'],
                    $data['valor'],
                    $data['tipo_pago'],
                    $data['contrato_id'],
                    $data['tipo_retencion'],
                    "RE"
                ];
                $this->insert($sql,$dato);
            }
        }

        public function updateLiquidacionDet(int $intConsecutivo,array $arrData,$intTipo){
            $this->intConsecutivo = $intConsecutivo;
            $this->delete("DELETE FROM humnomina_det WHERE id_nom = $this->intConsecutivo");
            foreach ($arrData as $data) {
                if($data['type']=="det" && $data['salario'] > 0){
                    $sql="INSERT INTO humnomina_det(
                    id_nom, cedulanit, salbas, diaslab, devendias, ibc, salud,
                    saludemp, pension, pensionemp, fondosolid, retefte, otrasdeduc, totaldeduc, netopagar, estado, cajacf,
                    sena, icbf, instecnicos, esap, tipofondopension, basepara, basearp, arp, totalsalud,
                    totalpension, tipopago, idfuncionario,detalle,vinculacion,ptto_salario,ptto_pago,ptto_para,bpin,indicador_producto,fuente,cc,
                    cesantias,tercero_eps,tercero_arl,tercero_afp,tercero_fondo,seccion_presupuestal,tipo_contrato,valor_empleado,valor_resultado,
                    valor_salud_empleado,valor_pension_empleado,valor_fondo,meta)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $this->insert($sql,[
                        
                        $this->intConsecutivo,
                        $data['documento'],
                        $data['salario'],
                        $data['dias'],
                        $data['total'],
                        $data['valor_ibc'],
                        $intTipo == 1 ? $data['valor_salud_empleado'] : 0,
                        $intTipo == 2 ? $data['valor_salud_empresa'] : 0,
                        $intTipo == 1 ? $data['valor_pension_empleado'] : 0,
                        $intTipo == 2 ? $data['valor_pension_empresa'] : 0,
                        $intTipo == 1 ? $data['valor_fondo'] : 0,
                        $intTipo == 1 ? $data['valor_retencion'] : 0,
                        $intTipo == 1 ? $data['valor_descuento'] : 0,
                        $intTipo == 1 ? $data['valor_total_descuentos'] : 0,
                        $data['valor_neto'],
                        "S",
                        $intTipo == 2 ? $data['valor_aporte_ccf'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_sena'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_icbf'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_inst'] : 0,
                        $intTipo == 2 ? $data['valor_aporte_esap'] : 0,
                        $data['tipo_fondo'],
                        $intTipo == 2 ? $data['valor_ibc_para'] : 0,
                        $intTipo == 2 ? $data['valor_ibc_arl'] : 0,
                        $intTipo == 2 ? $data['valor_arl'] : 0,
                        $intTipo == 2 ? $data['valor_total_salud'] : 0,
                        $intTipo == 2 ? $data['valor_total_pension'] : 0,
                        $data['tipo_pago'],
                        $data['id'],
                        $data['nombre'],
                        $data['vinculacion'],
                        $data['ptto_salario'],
                        $data['ptto_pago'],
                        $data['ptto_para'],
                        $data['bpin'],
                        $data['indicador'],
                        $data['fuente'],
                        $data['centro'],
                        $data['cesantias'],
                        $data['tercero_eps'],
                        $data['tercero_arl'],
                        $data['tercero_afp'],
                        $data['tercero_fondo'],
                        $data['seccion'],
                        $data['tipo_contrato'],
                        $intTipo == 2 ? $data['valor_empleado'] : 0,
                        $intTipo == 2 ? $data['resultado'] : 0,
                        $intTipo == 2 ? $data['salud_empleado'] : $data['valor_salud_empleado'],
                        $intTipo == 2 ? $data['pension_empleado'] : $data['valor_pension_empleado'],
                        $intTipo == 2 ? $data['fondo_empleado'] : $data['valor_fondo'],
                        $data['meta'],
                    ]);
                }
            }
        }

        public function updateLiquidacion(int $intConsecutivo,int $intModo,$intTipo){
            $this->intConsecutivo = $intConsecutivo;
            $this->intIdNovedad = $this->select("SELECT novedad_id FROM humnomina WHERE id_nom = $this->intConsecutivo")['novedad_id'];
            $sql = "SELECT * FROM hum_nom_cdp_rp WHERE nomina = $this->intConsecutivo AND solicitud != 0";
            $request = $this->select($sql);
            if(empty($request)){
                if($intModo){
                    $sql = "DELETE FROM humnomina WHERE id_nom = $this->intConsecutivo;";
                    $this->delete("DELETE FROM humnomina_det WHERE id_nom = $this->intConsecutivo");
                    $this->delete("DELETE FROM hum_nom_cdp_rp WHERE nomina = $this->intConsecutivo");
                    $this->delete("DELETE FROM humnomina_planilla_det WHERE id_planilla = $this->intConsecutivo");
                    $request = $this->delete($sql);
                    $this->delete("DELETE FROM humnomina_det WHERE id_nom = $this->intConsecutivo");
                    $this->delete("DELETE FROM hum_nom_cdp_rp WHERE nomina = $this->intConsecutivo");
                }else{
                    $sql = "UPDATE humnomina SET estado = ? WHERE id_nom = $this->intConsecutivo";
                    $request = $this->update($sql,['N']);
                    $this->update("UPDATE hum_nom_cdp_rp SET estado = ? WHERE nomina = $this->intConsecutivo",['N']);
                    if($intTipo == 2){
                        $this->update("UPDATE humnomina_planilla_det SET estado = ? WHERE id_planilla = $this->intConsecutivo",['N']);
                    }else{
                        $this->update("UPDATE humnomina_planilla_det SET estado = ? WHERE id_nom = $this->intConsecutivo",['N']);
                    }
                }
                $this->delete("DELETE FROM humnomina_det_desc WHERE id_nom = $this->intConsecutivo");
                $this->update("UPDATE hum_novedadespagos_cab SET prenomina=? WHERE prenomina  = $this->intConsecutivo AND id = $this->intIdNovedad",[0]);
                $this->update("UPDATE hum_retencionesfun_cab SET id_nom=? WHERE id_nom = $this->intConsecutivo AND novedad_id = $this->intIdNovedad",[0]);
                $return = $request;
            }else{
                $return ="existe";
            }
            return $return;
        }

        public function selectLiquidacionesSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$intTipo){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            if($strCodigo != ""){
                $strCodigo = "AND cab.id_nom = '$strCodigo'";
            }
            $sql = "SELECT cab.id_nom as id,
            cab.vigencia,
            cab.estado,
            me.nombre as mes,
            cab.descripcion,
            COALESCE(sol.id,'') as solicitud,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
            FROM humnomina cab
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON sol.id_nom = cab.id_nom AND sol.estado != 'N'
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo 
            AND ((cab.cc = '-1') OR (cab.cc = '01' AND cab.tipo = $intTipo))
            ORDER BY cab.id_nom DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM humnomina cab
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strCodigo AND cab.tipo = $intTipo AND (cab.cc = '01' OR cab.cc = '-1')
            ORDER BY cab.id_nom DESC $limit";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];
            $arrPlanilla = $this->select_all("SELECT id_nom as id FROM humnomina_planilla_det WHERE estado = 'S'");
            $arrPlanilla = array_column($arrPlanilla,"id");
            $total = count($request);

            for ($i=0; $i < $total; $i++) {
                $request[$i]['planilla'] = in_array($request[$i]['id'],$arrPlanilla);
            }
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

        public function selectLiquidacion(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql="SELECT cab.id_nom,cab.fecha,m.nombre as mes,cab.tipo,
            cab.vigencia,cab.estado,cab.descripcion,COALESCE(sol.id,'') as solicitud
            FROM humnomina cab
            LEFT JOIN ccpet_solicitudnomina_cdp_cab sol ON sol.id_nom = cab.id_nom AND sol.estado != 'N'
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.id_nom = $this->intConsecutivo";
            $request = $this->select($sql);

            if(!empty($request)){
                $arrPlanilla = $this->select_all("SELECT id_nom as id FROM humnomina_planilla_det WHERE estado = 'S'");
                $arrPlanilla = array_column($arrPlanilla,"id");
                $request['planilla'] = in_array($request['id_nom'],$arrPlanilla);
                $sql = "SELECT det.id_nom,
                det.cedulanit as documento,
                det.salbas as salario,
                det.diaslab dias,
                det.devendias as total,
                det.ibc as valor_ibc,
                det.salud as valor_salud_empleado,
                det.saludemp as valor_salud_empresa,
                det.pension as valor_pension_empleado,
                det.valor_salud_empleado as salud_empleado,
                det.valor_pension_empleado as pension_empleado,
                det.valor_fondo as fondo_empleado,
                det.pensionemp as valor_pension_empresa,
                det.fondosolid as valor_fondo,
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
                det.valor_resultado as resultado,
                det.valor_empleado,
                det.tipopago as tipo_pago,
                det.idfuncionario as id,
                det.detalle as descripcion,
                vap.nombre as nombre_variable,
                det.indicador_producto,
                det.tipofondopension as tipo_fondo,
                plan.nombrecargo as nombre_cargo,
                det.tipo_contrato,
                det.vinculacion,
                det.ptto_salario,
                det.ptto_pago,
                det.ptto_para,
                det.bpin,
                det.indicador_producto as indicador,
                det.fuente,
                det.cc as centro,
                det.cesantias,
                det.tercero_eps,
                det.tercero_arl,
                det.tercero_afp,
                det.tercero_fondo,
                det.seccion_presupuestal as seccion,
                det.tipo_contrato,
                det.meta,
                CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                ELSE t.razonsocial END AS nombre
                FROM humnomina_det det
                LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                LEFT JOIN hum_contratos con ON det.idfuncionario = con.id
                LEFT JOIN planaccargos plan ON con.cargo_id = plan.codcargo
                WHERE det.id_nom = $this->intConsecutivo";
                $arrDetalle = $this->select_all($sql);
                $total = count($arrDetalle);

                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $det['descuentos'] = [];
                    if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false && strpos($det['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                        $det['descuentos'] = $this->selectNominaDescuentos($this->intConsecutivo,$det['id'],$det['tipo_pago']);
                    }
                    $sector ="FUNCIONAMIENTO";
                    if($det['indicador_producto'] != ""){
                        $sector = substr($det['indicador_producto'],0,2);
                        $sector = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo='$sector'")['nombre'];
                    }
                    $det['sector'] = $sector;
                    $arrDetalle[$i] = $det;
                }

                $request['detalle'] = $arrDetalle;
            }

            return $request;
        }

        private function selectNominaDescuentos(int $intConsecutivo,int $intContrato,string $strTipoPago){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,det.nombre
            FROM humnomina_det_desc cab
            LEFT JOIN humvariablesretenciones det ON det.codigo = cab.tipo_retencion
            WHERE cab.id_nom = $this->intConsecutivo AND cab.tipo_pago = '$strTipoPago' AND cab.contrato_id = $intContrato
            AND cab.tipo_descuento = 'DE' AND cab.estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectConsecutivos($intTipo){
            $sql = "SELECT id_nom as id FROM humnomina WHERE tipo = $intTipo ORDER BY id_nom";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectLiquidaciones(){
            $sql="SELECT cab.id_nom as id,cab.fecha,m.nombre as mes,cab.novedad_id,
            cab.vigencia,cab.estado,cab.descripcion
            FROM humnomina cab
            LEFT JOIN meses m ON cab.mes = m.id
            WHERE cab.estado != 'N' AND cab.tipo = 1 ORDER BY cab.id_nom DESC";
            $request = $this->select_all($sql);
            $arrData = [];
            if(!empty($request)){
                foreach ($request as &$data) {
                    $this->intConsecutivo = $data['id'];
                    $sql = "SELECT * FROM humnomina_planilla_det WHERE id_nom = $this->intConsecutivo AND estado != 'N'";
                    $planilla = $this->select($sql);
                    if(empty($planilla)){
                        $sql = "SELECT det.id_nom,
                        det.cedulanit as documento,
                        det.salbas as salario,
                        det.diaslab dias,
                        det.devendias as total,
                        det.ibc as valor_ibc,
                        det.salud as valor_salud_empleado,
                        det.saludemp as valor_salud_empresa,
                        det.pension as valor_pension_empleado,
                        det.pensionemp as valor_pension_empresa,
                        det.fondosolid as valor_fondo,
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
                        det.indicador_producto,
                        CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                        ELSE t.razonsocial END AS nombre
                        FROM humnomina_det det
                        LEFT JOIN ccpethumvariables vap ON det.tipopago = vap.codigo
                        LEFT JOIN terceros t ON det.cedulanit = t.cedulanit
                        WHERE det.id_nom = $this->intConsecutivo";
                        $arrDetalle = $this->select_all($sql);
                        $total = count($arrDetalle);
                        for ($i=0; $i < $total ; $i++) {
                            $det = $arrDetalle[$i];
                            $det['descuentos'] = [];
                            if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false && strpos($det['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                                if($det['id']!=""){
                                    $det['descuentos'] = $this->selectNominaDescuentos($this->intConsecutivo,$det['id'],$det['tipo_pago']);
                                }
                            }
                            $sector ="FUNCIONAMIENTO";
                            if($det['indicador_producto'] != ""){
                                $sector = substr($det['indicador_producto'],0,2);
                                $sector = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo='$sector'")['nombre'];
                            }
                            $det['sector'] = $sector;
                            $arrDetalle[$i] = $det;
                        }
                        $data['detalle'] = $arrDetalle;
                        array_push($arrData,$data);
                    }
                }
            }
            return $arrData;
        }

        public function selectPagoEmpleado($liquidacion,$tercero,$pago,$detalle){
            $sql = "SELECT valor_salud_empleado,valor_pension_empleado,valor_fondo 
            FROM humnomina_det 
            WHERE cedulanit = '$tercero' AND id_nom = $liquidacion AND tipopago = '$pago'
            AND detalle = '$detalle'";
            $request = $this->select($sql);
            return $request;
        }
    }
?>
