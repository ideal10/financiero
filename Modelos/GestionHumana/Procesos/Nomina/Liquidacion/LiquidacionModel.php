<?php
    class LiquidacionModel extends Mysql{
        private $intConsecutivo;
        private $intIdNovedad;
        private $strFecha;
        private $intMes;
        private $intVigencia;
        private $intTotal;
        private $strDescripcion;
        private $strCodigoRetencion;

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

        public function selectNominaDescuentos(int $intConsecutivo,int $intContrato,string $strTipoPago){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.*,det.nombre
            FROM humnomina_det_desc cab
            LEFT JOIN humvariablesretenciones det ON det.codigo = cab.tipo_retencion
            WHERE cab.id_nom = $this->intConsecutivo AND cab.tipo_pago = '$strTipoPago' AND cab.contrato_id = $intContrato
            AND cab.tipo_descuento = 'DE' AND cab.estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectNovedades($intRetroactivo=0){
            $cond="cab.estado ='S' AND cab.prenomina =0";
            if($intRetroactivo){
                $cond = "cab.estado ='S' AND cab.prenomina > 0";
            }
            $sql = "SELECT
            cab.id,
            cab.vigencia,
            cab.mes,
            cab.descripcion,
            mon.nombre
            FROM hum_novedadespagos_cab cab
            INNER JOIN meses mon ON mon.id = cab.mes
            WHERE $cond ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectNovedad(int $intConsecutivo,$intRetroactivo = 0){
            $arrParafiscales = $this->selectParafiscales();
            $arrGenerales = $this->selectGenerales();
            $this->intConsecutivo = $intConsecutivo;
            $requestRet = [];
            $condicion ="";
            if(!$intRetroactivo){
                //Retenciones
                $sqlRetencion="SELECT det.valorretencion as retencion,
                det.docfuncionario as documento,
                det.tipopago as tipo_pago,
                cab.tipo_retencion,
                concat('RETENCIÓN POR ',re.nombre) as descripcion
                FROM hum_retencionesfun det
                INNER JOIN hum_retencionesfun_cab cab ON cab.id = det.cc
                LEFT JOIN tesoretenciones re ON re.id = cab.tipo_retencion
                WHERE cab.estado = 'S' AND cab.novedad_id = $this->intConsecutivo";
                $requestRet = $this->select_all($sqlRetencion);
            }else{
                $condicion = " AND tipo IN ('01','04','05')";
            }
            //Novedad
            $sql = "SELECT det.tipo,det.idfun as contrato_id,det.documento,det.valorb as salario,
            det.dias,det.valord as total,det.pse,det.psr,det.ppe,det.ppr,det.parl,det.dias_laborados,
            det.pccf,det.picbf,det.psena,det.pitec,det.pesap,var.nombre,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre_tercero,
            cab.mes,
            cab.vigencia,
            det.dias_vacaciones,
            det.dias_incapacidad,
            cab.fecha_nueva as fecha
            FROM hum_novedadespagos det
            LEFT JOIN hum_novedadespagos_cab cab ON det.codigo = cab.id
            LEFT JOIN terceros t ON det.documento = t.cedulanit
            LEFT JOIN ccpethumvariables var ON var.codigo = det.tipo
            WHERE det.codigo = $this->intConsecutivo $condicion";

            $request = $this->select_all($sql);
            $strFecha = $request[0]['fecha'];
            $strMes = $request[0]['mes'];
            $arrTerceros = array_values(array_unique(array_column($request,'documento')));
            $arrContratos = $this->selectContratos();
            $total = count($arrTerceros);
            $arrData = [];
            for ($i=0; $i < $total ; $i++) {
                $tercero = $arrTerceros[$i];

                $arrRetenciones = array_values(array_filter($requestRet,function($e)use($tercero){
                    return $tercero == $e['documento'];
                }));
                $arrNovedades = array_values(array_filter($request,function($e)use($tercero){
                    return $tercero == $e['documento'];
                }));
                $contrato = array_values(array_filter($arrContratos,function($e)use($tercero){
                    return $tercero == $e['tercero'];
                }))[0];

                $seguridad = $contrato['seguridad'];
                $presupuesto = $contrato['presupuesto'];
                $floatPension = floatval($seguridad['pension']);
                $floatSalud = floatval($seguridad['salud']);
                $floatArl = floatval($seguridad['arl']);
                $arrComun = $arrNovedades[0];
                $idFuncionario = $arrComun['contrato_id'];
                $mes = $arrComun['mes'];
                $vigencia = $arrComun['vigencia'];
                //Horas extras
                /* $sqlExtra = "SELECT * FROM hum_novedadextras WHERE cab_id = '$this->intConsecutivo' AND contrato_id = '$idFuncionario'";
                $arrExtra = $this->select($sqlExtra);
                if(!empty($arrExtra)){
                    $totalHoras = $arrExtra['ord_diurna']+$arrExtra['ord_nocturna']+$arrExtra['rec_dom_diurna']+
                    $arrExtra['rec_dom_nocturna']+$arrExtra['rec_nocturna']+$arrExtra['dom_diurna']+$arrExtra['dom_nocturna'];
                    $totalDias = ceil($totalHoras/24);
                    $arrExtra['documento'] = $tercero;
                    $arrExtra['nombre_tercero'] = $arrNovedades[0]['nombre_tercero'];
                    $arrExtra['nombre'] = "HORAS EXTRAS, DOMINICALES, FESTIVOS Y RECARGOS";
                    $arrExtra['tipo'] ="02";
                    $arrExtra['dias'] = $totalDias;
                    $arrExtra['contrato_id'] = $idFuncionario;
                    array_push($arrNovedades,$arrExtra);
                } */

                //Valida si existe el pago por salario
                if(!empty(array_filter($arrNovedades,function($e){return $e['tipo'] == "01";}))){
                    $sqlVacaciones = "SELECT COALESCE(SUM(det.dias_vaca),0) as dias,
                    COALESCE(SUM(det.valor_total),0) as total,cab.paga_ibc,cab.paga_arl,cab.paga_para,cab.salario
                    FROM hum_vacaciones_det det
                    LEFT JOIN hum_vacaciones cab ON cab.num_vaca = det.num_vaca
                    WHERE det.doc_funcionario = '$tercero' AND det.mes = '$mes'
                    AND det.vigencia = '$vigencia' AND cab.estado = 'S'";
    
                    //Incapacidades
                    $sqlIncapacidad = "SELECT COALESCE(SUM(det.dias_inca),0) as dias,
                    COALESCE(SUM(det.valor_total),0) as total,
                    cab.paga_ibc,
                    cab.paga_arl,
                    cab.paga_para,
                    cab.salario
                    FROM hum_incapacidades_det det
                    LEFT JOIN hum_incapacidades cab ON cab.num_inca = det.num_inca
                    WHERE det.doc_funcionario = '$tercero' AND det.mes = '$mes'
                    AND det.vigencia = '$vigencia' AND cab.estado = 'S' AND det.tipo_inca != 'LNR'";

                    $arrVacaciones = $this->select($sqlVacaciones);
                    $arrIncapacidad = $this->select($sqlIncapacidad);
                    $totalDiasNovedad = 0;
                    if(!empty($arrVacaciones) && $arrVacaciones['dias'] > 0){
                        $totalDiasNovedad += $arrVacaciones['dias'];
                        $tipoVacaciones = array_filter($arrNovedades,function($e){return $e['tipo'] == 40;});
                        if(empty($tipoVacaciones)){
                            if($intRetroactivo){
                                $salarioNuevo = $contrato['salario'];
                                $dias = $contrato['dias'];
                                $devengado = round(($salarioNuevo/$dias)*$arrVacaciones['dias']);
                                $retroactivo = $devengado-$arrVacaciones['total'];
                                $arrVacaciones['total'] = $retroactivo >= 0 ? $retroactivo : 0 ;
                                $arrVacaciones['salario'] = $salarioNuevo;
                            }
                            array_push($arrNovedades,[
                                "documento"=>$tercero,
                                "salario"=>$arrVacaciones['salario'],
                                "nombre_tercero"=>$arrComun['nombre_tercero'],
                                "nombre"=>"VACACIONES - SUELDO PERSONAL DE NOMINA",
                                "dias"=>$arrVacaciones['dias'],
                                "total"=>round($arrVacaciones['total']),
                                "pse"=>$arrVacaciones['paga_ibc'],
                                "psr"=>$arrVacaciones['paga_ibc'],
                                "ppe"=>$arrVacaciones['paga_ibc'],
                                "ppr"=>$arrVacaciones['paga_ibc'],
                                "parl"=>$arrVacaciones['paga_arl'],
                                "pccf"=>$arrVacaciones['paga_para'],
                                "psena"=>$arrVacaciones['paga_para'],
                                "picbf"=>$arrVacaciones['paga_para'],
                                "pitec"=>$arrVacaciones['paga_para'],
                                "pesap"=>$arrVacaciones['paga_para'],
                                "periodo"=>$contrato['dias'],
                                "tipo_contrato"=>$contrato['tipo'],
                                "novedad"=>2,
                                "tipo"=>"01",
                                "contrato_id"=>$idFuncionario
                            ]);
                        }
                    }
                    if(!empty($arrIncapacidad) && $arrIncapacidad['dias'] > 0){
                        $totalDiasNovedad += $arrIncapacidad['dias'];
                        array_push($arrNovedades,[
                            "documento"=>$tercero,
                            "salario"=>$arrIncapacidad['salario'],
                            "nombre_tercero"=>$arrComun['nombre_tercero'],
                            "nombre"=>"INCAPACIDADES - SUELDO PERSONAL DE NOMINA",
                            "dias"=>$arrIncapacidad['dias'],
                            "total"=>round($arrIncapacidad['total']),
                            "pse"=>$arrIncapacidad['paga_ibc'],
                            "psr"=>$arrIncapacidad['paga_ibc'],
                            "ppe"=>$arrIncapacidad['paga_ibc'],
                            "ppr"=>$arrIncapacidad['paga_ibc'],
                            "parl"=>$arrIncapacidad['paga_arl'],
                            "pccf"=>$arrIncapacidad['paga_para'],
                            "psena"=>$arrIncapacidad['paga_para'],
                            "picbf"=>$arrIncapacidad['paga_para'],
                            "pitec"=>$arrIncapacidad['paga_para'],
                            "pesap"=>$arrIncapacidad['paga_para'],
                            "periodo"=>$contrato['dias'],
                            "novedad"=>1,
                            "tipo"=>"01",
                            "contrato_id"=>$idFuncionario
                        ]);
                    }
                }

                //Descuentos
                $arrDescuentos=[];
                if(!$intRetroactivo){
                    $mesTemp =$mes < 10 ? "0".$mes : $mes;
                    $fechaDescuento = $vigencia."-".$mesTemp;
                    $sqlDescuentos = "SELECT
                    cab.descripcion,
                    cab.id as id_descuento,
                    cab.id_retencion,
                    cab.idfuncionario,
                    det.valor,
                    det.cuota,
                    det.tipo_pago as tipo
                    FROM humretenempleados cab
                    INNER JOIN humretenempleados_det det ON cab.id = det.cab_id
                    WHERE cab.empleado = '$tercero'
                    AND SUBSTR(det.mes,1,7) = '$fechaDescuento' AND cab.estado = 'S' AND det.estado='S'";
                    $arrDescuentos = $this->select_all($sqlDescuentos);
                }

                $totalNovedades = count($arrNovedades);
                $arrOtraNovedad = array_values(array_filter($arrNovedades,function($e){return isset($e['novedad']) && $e['novedad'] == 1;}));
                $arrNovedadSalario = array_values(array_filter($arrNovedades,function($e){return !isset($e['novedad']) && $e['tipo'] == "01";}));
                $totalOtraNovedad = count($arrOtraNovedad);
                for ($j=0; $j < $totalNovedades; $j++) {
                    $totalDescuentos = 0;
                    $novedad = $arrNovedades[$j];
                    $salarioAnterior = $novedad['total'];
                    $salarioNuevo = $contrato['salario'];
                    $novedad['salario_nuevo'] = $salarioNuevo;
                    $novedad['descuento'] = 0;
                    $novedad['retencion'] = 0;

                    $arrNovedadDescuento = [];
                    if($totalOtraNovedad > 0 && $arrOtraNovedad[0]['novedad'] == $novedad['novedad'] && empty($arrNovedadSalario)){
                        $arrNovedadDescuento = array_values(array_filter($arrDescuentos,function($e) use($novedad){
                            return $novedad['tipo'] == $e['tipo'];
                        }));
                    }else if($totalOtraNovedad == 0 || !isset($novedad['novedad'])){
                        $arrNovedadDescuento = array_values(array_filter($arrDescuentos,function($e) use($novedad){
                            return $novedad['tipo'] == $e['tipo'];
                        }));
                    }

                    if(!empty($arrRetenciones) && $novedad['tipo'] == $arrRetenciones[0]['tipo_pago']){
                        if(strpos($novedad['nombre'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false && strpos($novedad['nombre'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
                            $novedad['retencion'] = $arrRetenciones[0]['retencion'];
                        }
                    }

                    if(!empty($arrNovedadDescuento)){
                        foreach ($arrNovedadDescuento as $desc) {$totalDescuentos += $desc['valor'];}
                        $novedad['descuento'] = $totalDescuentos;
                    }

                    if($novedad['tipo'] == "01" && !isset($novedad['novedad'])){
                        if($intRetroactivo){
                            $dias = $contrato['dias'];
                            $devengado = round(($salarioNuevo/$dias)*$novedad['dias_laborados']);
                            $retroactivo = $devengado-$salarioAnterior;
                            $novedad['total'] = $retroactivo;
                        }
                        $novedad['dias'] = $novedad['dias_laborados'];
                    }else if(($novedad['tipo'] == "04" || $novedad['tipo'] == "05")){
                        if($intRetroactivo && ($arrGenerales['salario']*2) > $salarioNuevo){
                            if($novedad['tipo']=="04"){
                                $valor = $arrGenerales['alimentacion'];
                                $dias = $contrato['dias'];
                                $devengado = round(($valor/$dias)*$novedad['dias_laborados']);
                                $retroactivo = $devengado-$novedad['total'];
                                $novedad['total'] = $retroactivo;
                            }else{
                                $valor = $arrGenerales['transporte'];
                                $dias = $contrato['dias'];
                                $devengado = round(($valor/$dias)*$novedad['dias_laborados']);
                                $retroactivo = $devengado-$novedad['total'];
                                $novedad['total'] = $retroactivo;
                            }
                        }
                        $novedad['dias'] = $novedad['dias_laborados'];
                    }
                    
                    $novedad['pension'] = $floatPension/100;
                    $novedad['salud'] = $floatSalud/100;
                    $novedad['arl'] = $floatArl/100;
                    $novedad['salud_empresa'] = $arrParafiscales['salud_empresa']['porcentaje']/100;
                    $novedad['pension_empresa'] = $arrParafiscales['pension_empresa']['porcentaje']/100;
                    $novedad['aporte_ccf'] = $arrParafiscales['aporte_ccf']['porcentaje']/100;
                    $novedad['aporte_sena'] = $arrParafiscales['aporte_sena']['porcentaje']/100;
                    $novedad['aporte_icbf'] = $arrParafiscales['aporte_icbf']['porcentaje']/100;
                    $novedad['aporte_inst'] = $arrParafiscales['aporte_inst']['porcentaje']/100;
                    $novedad['aporte_esap'] = $arrParafiscales['aporte_esap']['porcentaje']/100;
                    $novedad['tipo_fondo'] = $seguridad['tipo_fondo'];
                    $novedad['cesantias'] = $seguridad['cesantias'];
                    $novedad['tercero_afp'] = $seguridad['tercero_afp'];
                    $novedad['tercero_arl'] = $seguridad['tercero_arl'];
                    $novedad['tercero_eps'] = $seguridad['tercero_eps'];
                    $novedad['tercero_fondo'] = $seguridad['tercero_fondo'];
                    $novedad['ptto_para'] = $presupuesto['ptto_para'];
                    $novedad['ptto_salario'] = $presupuesto['ptto_salario'];
                    $novedad['ptto_pago'] = $presupuesto['ptto_pago'];
                    $novedad['vinculacion'] = $presupuesto['vinculacion'];
                    $novedad['bpin'] = $presupuesto['bpin'];
                    $novedad['indicador'] = $presupuesto['indicador'];
                    $novedad['meta'] = $presupuesto['meta'];
                    $novedad['fuente'] = $presupuesto['fuente'];
                    $novedad['seccion'] = $presupuesto['seccion'];
                    $novedad['centro'] = $presupuesto['centro'];
                    $novedad['periodo'] = $contrato['dias'];
                    $novedad['tipo_contrato'] = $contrato['tipo'];
                    $arrNovedades[$j] = $novedad;

                }
                
                $arrNovedades = array_values(array_filter($arrNovedades,function($e){
                    return $e['total'] > 0 || isset($e['novedad']) && is_numeric($e['salario']);
                }));
                
                sort($arrNovedades);
                array_push($arrData,array(
                    "novedades"=>$arrNovedades,
                    "descuentos"=>$arrDescuentos,
                    "parafiscales"=>$arrParafiscales,
                    "retenciones"=>$arrRetenciones,
                    "fecha"=>$strFecha,
                    "mes"=>$strMes,
                    "documento"=>$contrato['tercero'],
                    "fecha_ingreso"=>$contrato['fecha_ingreso']
                ));
            }

            return $arrData;
        }

        public function selectParafiscales(){
            $sql = "SELECT codigo,nombre,tipo,estado,porcentaje FROM humparafiscalesccpet";
            $request = $this->select_all($sql);
            return [
                "salud_empresa"=>array_values(array_filter($request,function($e){return $e['codigo']==26;}))[0],
                "pension_empresa"=>array_values(array_filter($request,function($e){return $e['codigo']==25;}))[0],
                "aporte_ccf"=>array_values(array_filter($request,function($e){return $e['codigo']==28;}))[0],
                "aporte_sena"=>array_values(array_filter($request,function($e){return $e['codigo']==31;}))[0],
                "aporte_icbf"=>array_values(array_filter($request,function($e){return $e['codigo']==30;}))[0],
                "aporte_inst"=>array_values(array_filter($request,function($e){return $e['codigo']==33;}))[0],
                "aporte_esap"=>array_values(array_filter($request,function($e){return $e['codigo']==32;}))[0],
            ];
        }

        public function selectFondoSolidario(){
            $salario = $this->selectGenerales()['salario'];
            $sql = "SELECT * FROM humfondosoli WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return array_map(function($e)use($salario){
                $e['rangoinicial'] = $e['rangoinicial']*$salario;
                $e['rangofinal'] = $e['rangofinal']*$salario;
                $e['porcentaje'] = $e['porcentaje']/100;
                return $e;
            },$request);
        }

        public function selectVariablesPago(){
            $sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $request[$i]['detalle'] = [];
                    $request[$i]['is_checked_salud_empleado'] = 1;
                    $request[$i]['is_checked_salud_empresa'] = 1;
                    $request[$i]['is_checked_pension_empleado'] = 1;
                    $request[$i]['is_checked_pension_empresa'] = 1;
                    $request[$i]['is_checked_arl'] = 1;
                    $request[$i]['is_checked_ccf'] = 1;
                    $request[$i]['is_checked_icbf'] = 1;
                    $request[$i]['is_checked_sena'] = 1;
                    $request[$i]['is_checked_inst_tecnico'] = 1;
                    $request[$i]['is_checked_esap'] = 1;
                    $request[$i]['nombre'] = ucfirst(strtolower($request[$i]['nombre']));
                }
            }
            return $request;
        }

        public function selectParametrosNomina(){
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $this->select($sql);
            return $request;
        }

        public function selectGenerales(){
            $sql = "SELECT salario,transporte,alimentacion,uvt FROM admfiscales ORDER BY vigencia DESC";
            $request = $this->select($sql);
            return $request;
        }

        public function selectMeses(){
            $sql = "SELECT * FROM meses WHERE estado = 'S'";
            $request = $this->select_all($sql);
            return $request;
        }

        public function selectContratos(){
            $sql = "SELECT
            cab.id as codigo,
            cab.tercero,
            cab.tipo,
            cab.periodo,
            DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
            DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
            DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_ingreso,
            cab.banco,
            cab.cuenta,
            cab.cargo_id,
            cab.estado,
            cab.automatico,
            c.nombrecargo as nombre_cargo,
            s.valor as salario,
            s.id_nivel as escala,
            s.nombre as nivel_salarial,
            CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            b.nombre as nombre_banco,
            p.nombre as nombre_periodo,
            t.direccion,
            t.tipodoc,
            p.dias
            FROM hum_contratos cab
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
            LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
            LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
            LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
            ORDER BY cab.id DESC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total ; $i++) {
                    $contrato = $request[$i];
                    if($contrato['estado'] =="RENOVADO"){
                        $idContrato = $contrato['codigo'];
                        $sqlRev = "SELECT
                        cab.id,
                        cab.tercero,
                        cab.tipo,
                        cab.periodo,
                        DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
                        DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
                        DATE_FORMAT(cab.fecha_inicial,'%Y-%m-%d') as fecha_ingreso,
                        cab.banco,
                        cab.cuenta,
                        cab.cargo_id,
                        cab.novedad_id,
                        cab.jornada,
                        cab.contrato,
                        c.nombrecargo as nombre_cargo,
                        s.valor as salario,
                        s.id_nivel as escala,
                        s.nombre as nivel_salarial,
                        CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
                        ELSE t.razonsocial END AS nombre,
                        b.nombre as nombre_banco,
                        p.nombre as nombre_periodo,
                        t.direccion,
                        t.tipodoc,
                        p.dias
                        FROM hum_contratos_renovacion cab
                        LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                        LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
                        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
                        LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
                        LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
                        LEFT JOIN hum_contratos_novedades nov ON nov.id = cab.novedad_id
                        WHERE nov.contrato_id = $idContrato ORDER BY nov.id DESC LIMIT 1";
                        $arrRev = $this->select($sqlRev);
                        $request[$i]['fecha_inicial'] = $arrRev['fecha_inicial'];
                        $request[$i]['fecha_final'] = $arrRev['fecha_final'];
                        $request[$i]['salario'] = $arrRev['salario'];
                        $request[$i]['nombre_cargo'] = $arrRev['nombre_cargo'];
                        $request[$i]['nombre_periodo'] = $arrRev['nombre_periodo'];
                        $request[$i]['tipo'] = $arrRev['tipo'];

                    }
                    $sqlSeg = "SELECT seg.pension,seg.salud,arl.tarifa as arl,te.tipoemprse as tipo_fondo,
                    seg.cesantias,seg.tercero_eps,seg.tercero_arl,seg.tercero_afp,seg.tercero_fondo
                    FROM hum_contratos_seguridad seg
                    LEFT JOIN hum_nivelesarl arl ON arl.id = seg.riesgo_id
                    LEFT JOIN hum_terceros_emprse te ON seg.tercero_afp = te.numdocumento
                    WHERE seg.contrato_id = {$contrato['codigo']} ORDER BY seg.id DESC LIMIT 1";

                    $sqlPtto = "SELECT ptto.id,
                    ptto.contrato_id,
                    ptto.vinculacion,
                    ptto.ptto_salario,
                    ptto.ptto_pago,
                    ptto.ptto_para,
                    ptto.fuente,
                    ptto.indicador,
                    bpin.codigo AS bpin,
                    ptto.cc_id as centro,
                    ptto.seccion_id as seccion
                    FROM hum_contratos_ptto ptto
                    LEFT JOIN ccpproyectospresupuesto AS bpin ON ptto.id_bpin = bpin.id
                    WHERE contrato_id = {$contrato['codigo']}
                    ORDER BY id DESC LIMIT 1";

                    $request[$i]['presupuesto'] =  $this->select($sqlPtto);
                    $request[$i]['seguridad'] = $this->select($sqlSeg);
                    $request[$i]['is_checked'] = 0;
                }
            }
            return $request;
        }

        public function selectConsecutivos($intTipo){
            $sql = "SELECT id_nom as id FROM humnomina WHERE tipo = $intTipo ORDER BY id_nom";
            $request = $this->select_all($sql);
            return $request;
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
