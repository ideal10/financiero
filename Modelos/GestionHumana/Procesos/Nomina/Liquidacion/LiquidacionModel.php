<?php
    class LiquidacionModel extends Mysql{
        private $intConsecutivo;
        private $intIdNovedad;
        private $strFecha;
        private $intMes;
        private $intVigencia;
        private $strDescripcion;
        private $strFechaBusqueda;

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
            $vigencia = getVigenciaActual();
            $this->intIdNovedad = $this->select("SELECT novedad_id FROM humnomina WHERE id_nom = $this->intConsecutivo")['novedad_id'];
            $sql = "SELECT * FROM hum_nom_cdp_rp WHERE nomina = $this->intConsecutivo AND solicitud != 0 AND vigencia = $vigencia";
            $request = $this->select($sql);
            if(empty($request)){
                if($intModo){
                    $sql = "DELETE FROM humnomina WHERE id_nom = $this->intConsecutivo;";
                    $this->delete("DELETE FROM humnomina_det WHERE id_nom = $this->intConsecutivo");
                    $this->delete("DELETE FROM hum_nom_cdp_rp WHERE nomina = $this->intConsecutivo");
                    $this->delete("DELETE FROM humnomina_planilla_det WHERE id_planilla = $this->intConsecutivo");
                    $request = $this->delete($sql);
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
            $this->strFechaBusqueda = "cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            if($strCodigo != ""){
                $strCodigo = "cab.id_nom = '$strCodigo'";
                $this->strFechaBusqueda = "";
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
            WHERE $this->strFechaBusqueda $strCodigo 
            AND ((cab.cc = '-1') OR (cab.cc = '01' AND cab.tipo = $intTipo))
            ORDER BY cab.id_nom DESC $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM humnomina cab
            LEFT JOIN meses me ON me.id = cab.mes
            WHERE $this->strFechaBusqueda $strCodigo AND cab.tipo = $intTipo AND (cab.cc = '01' OR cab.cc = '-1')
            ORDER BY cab.id_nom DESC $limit";

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];
            $arrPlanilla = $this->select_all("SELECT id_nom as id FROM humnomina_planilla_det WHERE estado = 'S'");
            $arrPlanilla = array_column($arrPlanilla,"id");
            $total = count(is_array($request ?? null) ? $request : []);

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
                $total = count(is_array($arrDetalle ?? null) ? $arrDetalle : []);

                for ($i=0; $i < $total ; $i++) {
                    $det = $arrDetalle[$i];
                    $det['descuentos'] = [];

                    if(strpos($det['descripcion'],"VACACIONES - SUELDO PERSONAL DE NOMINA") === false 
                        && strpos($det['nombre_variable'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false
                        && strpos($det['descripcion'],"INCAPACIDADES - SUELDO PERSONAL DE NOMINA") === false){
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
            AND cab.tipo_descuento = 'DE' AND cab.estado != 'N'";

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
                        $total = count(is_array($arrDetalle ?? null) ? $arrDetalle : []);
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
        
        public function ordenarLiquidacion($request){
            $arrLiquidacion = [];
            $arrDet = $request['detalle'];
            $arrTerceros = array_values(array_unique(array_column($arrDet,"documento")));

            $netoAporteCcf = 0;
            $netoAporteArl = 0;
            $netoAporteIcbf = 0;
            $netoAporteSena = 0;
            $netoAporteEsap = 0;
            $netoAporteIns = 0;
            $netoValor = 0;
            $netoFsp = 0;
            $netoSaludEmpleado = 0;
            $netoSaludEmpresa = 0;
            $valorNetoSalud = 0;
            $valorNetoPension=0;
            $valorNetoSaludEmpleado = 0;
            $valorNetoPensionEmpleado=0;
            $valorNetoFondoEmpleado = 0;
            $netoTotalSalud = 0;
            $netoPensionEmpleado = 0;
            $netoPensionEmpresa = 0;
            $netoPensionTotal = 0;
            $netoRetencion = 0;
            $netoOtrosDescuentos = 0;
            $netoTotalDescuentos = 0;
            $netoTotalPagado = 0;
            $netoTotalEmpleado = 0;
            $netoTotalResultado = 0;

            foreach ($arrTerceros as $tercero) {
                $detalle = array_values(array_filter(is_array($arrDet ?? null) ? $arrDet : [],function($e)use($tercero){return $tercero == $e['documento'];}));
                $totalValor = 0;
                $totalBaseIBC = 0;
                $totalBasePara = 0;
                $totalBaseArl = 0;
                $totalSaludEmpleado = 0;
                $totalSaludEmpresa = 0;
                $totalPensionEmpleado = 0;
                $totalPensionEmpresa = 0;
                $valorTotalPensionEmpleado = 0;
                $valorTotalSaludEmpleado = 0;
                $valorTotalFondoEmpleado = 0;
                $totalSalud = 0;
                $totalPension = 0;
                $totalFondoSolidario = 0;
                $totalArl = 0;
                $totalRetencion = 0;
                $totalOtroDesc = 0;
                $totalDescuentos = 0;
                $totalNeto = 0;
                $totalAporteCcf=0;
                $totalAporteSena = 0;
                $totalAporteIcbf = 0;
                $totalAporteInst = 0;
                $totalAporteEsap = 0;
                $totalEmpleado = 0;
                $totalResultado = 0;

                foreach ($detalle as $det) {
                    $valorTotalPensionEmpleado +=$det['pension_empleado'];
                    $valorTotalSaludEmpleado +=$det['salud_empleado'];
                    $valorTotalFondoEmpleado +=$det['fondo_empleado'];
                    $totalBaseIBC+=$det['valor_ibc'];
                    $totalBasePara +=$det['valor_ibc_para'];
                    $totalBaseArl +=$det['valor_ibc_arl'];
                    $totalSaludEmpleado +=$det['valor_salud_empleado'];
                    $totalSaludEmpresa +=$det['valor_salud_empresa'];
                    $totalPensionEmpleado +=$det['valor_pension_empleado'];
                    $totalPensionEmpresa +=$det['valor_pension_empresa'];
                    $totalSalud +=$det['valor_total_salud'];
                    $totalPension +=$det['valor_total_pension'];
                    $totalFondoSolidario +=$det['valor_fondo'];
                    $totalArl+=$det['valor_arl'];
                    $totalOtroDesc+=$det['valor_descuento'];
                    $totalRetencion+=$det['valor_retencion'];
                    $totalDescuentos+=$det['valor_total_descuentos'];
                    $totalAporteCcf+=$det['valor_aporte_ccf'];
                    $totalAporteEsap+=$det['valor_aporte_esap'];
                    $totalAporteIcbf+=$det['valor_aporte_icbf'];
                    $totalAporteInst+=$det['valor_aporte_inst'];
                    $totalAporteSena+=$det['valor_aporte_sena'];
                    $totalResultado +=$det['resultado'];
                    $totalEmpleado +=$det['valor_empleado'];
                    $totalNeto += $det['valor_neto'];
                    $totalValor+=$det['total'];
                    array_push($arrLiquidacion,array(
                        "type"=>"det",
                        "tipo_pago"=>$det['tipo_pago'],
                        "id"=>$det['id'],
                        "nombre"=>$det['descripcion'],
                        "nombre_tercero"=>$det['nombre'],
                        "documento"=>$det['documento'],
                        "salario"=>$det['salario'],
                        "dias"=>$det['dias'],
                        "total"=>$det['total'],
                        "valor_ibc"=>$det['valor_ibc'],
                        "valor_ibc_para"=>$det['valor_ibc_para'],
                        "valor_ibc_arl"=>$det['valor_ibc_arl'],
                        "valor_arl"=>$det['valor_arl'],
                        "valor_salud_empleado"=>$det['valor_salud_empleado'],
                        "valor_salud_empresa"=>$det['valor_salud_empresa'],
                        "valor_total_salud"=>$det['valor_total_salud'],
                        "valor_pension_empleado"=>$det['valor_pension_empleado'],
                        "valor_pension_empresa"=>$det['valor_pension_empresa'],
                        "valor_total_pension"=>$det['valor_total_pension'],
                        "valor_fondo"=>$det['valor_fondo'],
                        "valor_retencion"=>$det['valor_retencion'],
                        "valor_descuento"=>$det['valor_descuento'],
                        "valor_total_descuentos"=>$det['valor_total_descuentos'],
                        "valor_neto"=>$det['valor_neto'],
                        "valor_aporte_ccf"=>$det['valor_aporte_ccf'],
                        "valor_aporte_sena"=>$det['valor_aporte_sena'],
                        "valor_aporte_icbf"=>$det['valor_aporte_icbf'],
                        "valor_aporte_inst"=>$det['valor_aporte_inst'],
                        "valor_aporte_esap"=>$det['valor_aporte_esap'],
                        "valor_empleado"=>$det['valor_empleado'],
                        "pension_empleado"=>$det['pension_empleado'],
                        "salud_empleado"=>$det['salud_empleado'],
                        "fondo_empleado"=>$det['fondo_empleado'],
                        "pension"=>$det['pension_empleado']+$det['valor_pension_empresa'],
                        "salud"=>$det['salud_empleado']+$det['valor_salud_empresa'],
                        "resultado"=>$det['resultado'],
                        "descuentos"=>$det['descuentos'],
                        "sector"=>$det['sector'],
                        "cargo"=>$det['nombre_cargo'],
                        "vinculacion"=>$det['vinculacion'],
                        "ptto_salario"=>$det['ptto_salario'],
                        "ptto_pago"=>$det['ptto_pago'],
                        "ptto_para"=>$det['ptto_para'],
                        "bpin"=>$det['bpin'],
                        "meta"=>$det['meta'],
                        "indicador"=>$det['indicador'],
                        "fuente"=>$det['fuente'],
                        "cesantias"=>$det['cesantias'],
                        "tercero_eps"=>$det['tercero_eps'],
                        "tercero_arl"=>$det['tercero_arl'],
                        "tercero_afp"=>$det['tercero_afp'],
                        "tercero_fondo"=>$det['tercero_fondo'],
                        "seccion"=>$det['seccion'],
                        "tipo_contrato"=>$det['tipo_contrato'],
                        "tipo_fondo"=>$det['tipo_fondo'],
                        "centro"=>$det['centro'],

                        "valor_arl_formato"=>formatNum($det['valor_arl']),
                        "valor_salud_empleado_formato"=>formatNum($det['valor_salud_empleado']),
                        "valor_salud_empresa_formato"=>formatNum($det['valor_salud_empresa']),
                        "valor_pension_empleado_formato"=>formatNum($det['valor_pension_empleado']),
                        "valor_pension_empresa_formato"=>formatNum($det['valor_pension_empresa']),
                        "valor_fondo_formato"=>formatNum($det['valor_fondo']),
                        "valor_aporte_ccf_formato"=>formatNum($det['valor_aporte_ccf']),
                        "valor_aporte_sena_formato"=>formatNum($det['valor_aporte_sena']),
                        "valor_aporte_icbf_formato"=>formatNum($det['valor_aporte_icbf']),
                        "valor_aporte_inst_formato"=>formatNum($det['valor_aporte_inst']),
                        "valor_aporte_esap_formato"=>formatNum($det['valor_aporte_esap']),
                    ));
                }

                $valorNetoSaludEmpleado+= $valorTotalSaludEmpleado;
                $valorNetoPensionEmpleado+=$valorTotalPensionEmpleado;
                $valorNetoFondoEmpleado+=$valorTotalFondoEmpleado;
                $netoAporteCcf += $totalAporteCcf;
                $netoAporteArl += $totalArl;
                $netoAporteIcbf += $totalAporteIcbf;
                $netoAporteSena += $totalAporteSena;
                $netoAporteEsap += $totalAporteEsap;
                $netoAporteIns += $totalAporteInst;
                $netoValor += $totalValor;
                $netoSaludEmpleado += $totalSaludEmpleado;
                $netoSaludEmpresa += $totalSaludEmpresa;
                $netoTotalSalud += $totalSalud;
                $netoPensionEmpleado += $totalPensionEmpleado;
                $netoPensionEmpresa += $totalPensionEmpresa;
                $netoPensionTotal += $totalPension;
                $netoRetencion += $totalRetencion;
                $netoOtrosDescuentos += $totalOtroDesc;
                $netoTotalDescuentos += $totalDescuentos;
                $netoTotalPagado += $totalNeto;
                $netoFsp += $totalFondoSolidario;
                $netoTotalEmpleado+=$totalEmpleado;
                $netoTotalResultado+=$totalResultado;

                array_push($arrLiquidacion,array(
                    "documento"=>$tercero,
                    "type"=>"total",
                    "total"=> array(
                        'total_valor' =>$totalValor,
                        'total_base_ibc' => $totalBaseIBC,
                        'total_base_para' => $totalBasePara,
                        'total_base_arl' => $totalBaseArl,
                        'total_arl' => $totalArl,
                        'total_salud_empleado' => $totalSaludEmpleado,
                        'total_salud_empresa' => $totalSaludEmpresa,
                        'total_salud' => $totalSalud,
                        'total_pension_empleado' => $totalPensionEmpleado,
                        'total_pension_empresa' => $totalPensionEmpresa,
                        'total_pension' => $totalPension,
                        'total_fondo' => $totalFondoSolidario,
                        'total_retencion' => $totalRetencion,
                        'total_otros_desc' => $totalOtroDesc,
                        'total_descuentos' => $totalDescuentos,
                        'total_neto' => $totalNeto,
                        'total_aporte_ccf' => $totalAporteCcf,
                        'total_aporte_sena' => $totalAporteSena,
                        'total_aporte_icbf' => $totalAporteIcbf,
                        'total_aporte_inst' => $totalAporteInst,
                        'total_aporte_esap' => $totalAporteEsap,
                        "total_empleado"=>$totalEmpleado,
                        "total_resultado"=>$totalResultado,
                        "valor_total_pension_empleado"=>$valorTotalPensionEmpleado,
                        "valor_total_salud_empleado"=>$valorTotalSaludEmpleado,
                        "valor_total_fondo_empleado"=>$valorTotalFondoEmpleado,
                        "valor_total_pension"=>($valorTotalPensionEmpleado+$totalPensionEmpresa),
                        "valor_total_salud"=>($valorTotalSaludEmpleado+$totalSaludEmpresa)
                    )
                ));
            }

            $arrResponse = array(
                "status"=>true,
                "data"=>array(
                    "id"=>$request['id_nom'],
                    "mes"=>$request['mes'],
                    "fecha"=>$request['fecha'],
                    "estado"=>$request['estado'],
                    "vigencia"=>$request['vigencia'],
                    "detalle"=>array(
                        "liquidacion"=>$arrLiquidacion,
                        "neto"=>[
                            "neto_ccf"=>$netoAporteCcf,
                            "neto_arl"=>$netoAporteArl,
                            "neto_icbf"=>$netoAporteIcbf,
                            "neto_sena"=>$netoAporteSena,
                            "neto_esap"=>$netoAporteEsap,
                            "neto_inst"=>$netoAporteIns,
                            "neto_devengado"=>$netoValor,
                            "neto_salud_empleado"=>$netoSaludEmpleado,
                            "neto_salud_empresa"=>$netoSaludEmpresa,
                            "neto_total_salud"=>$netoTotalSalud,
                            "neto_pension_empleado"=>$netoPensionEmpleado,
                            "neto_pension_empresa"=>$netoPensionEmpresa,
                            "neto_total_pension"=>$netoPensionTotal,
                            "neto_fsp"=>$netoFsp,
                            "neto_retencion"=>$netoRetencion,
                            "neto_otros_descuentos"=>$netoOtrosDescuentos,
                            "neto_total_descuentos"=>$netoTotalDescuentos,
                            "neto_total_pagado"=>$netoTotalPagado,
                            "neto_empleado"=>$netoTotalEmpleado,
                            "neto_resultado"=>$netoTotalResultado,
                            "valor_neto_salud_empleado"=>$valorNetoSaludEmpleado,
                            "valor_neto_pension_empleado"=>$valorNetoPensionEmpleado,
                            "valor_neto_fondo_empleado"=>$valorNetoFondoEmpleado,
                            "valor_neto_salud"=>$valorNetoSaludEmpleado+$netoSaludEmpresa,
                            "valor_neto_pension"=>$valorNetoPensionEmpleado+$netoPensionEmpresa
                        ],
                    ),
                ),
            );

            return $arrResponse;
        }
    }
?>
