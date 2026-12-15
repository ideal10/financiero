<?php
    class HelperPaginacion{

        public static function bancoProyectos($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strBpin,$intBpin=""){
            $vigencia =  HelperVarios::setFecha(["formato"=>"Y"]);
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $intBpin = $intBpin != "" ? " AND cab.id = $intBpin" : "";

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                cab.id,
                cab.bpin,
                cab.sector,
                cab.objeto,
                cab.programa,
                cab.subprograma,  
                sec.nombre as nombre_seccion,
                dep.nombre as nombre_dependencia,
                pdt.nombre_pdt as nombre_plan,
                pro.nombre as nombre_programa,
                pro.nombre_subprograma,
                se.nombre as nombre_sector,
                cab.estado,
                cab.pdt_id as plan,
                cab.estado_proyecto,
                cab.dependencia,
                cab.seccion,
                cab.inscrito,
                DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') as fecha_registro,
                DATE_FORMAT(cab.fecha_registro,'%Y') as vigencia,
                DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
                CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo,
                pg.vigencia_inicial,
                ar.nombrearea as responsable
            FROM 
                plan_banco_proyectos cab 
            INNER JOIN 
                plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN 
                para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN 
                ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN 
                ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN 
                pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN 
                pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia 
                AND YEAR(cab.fecha_registro) = dep.vigencia
            LEFT JOIN 
                planacareas ar ON ar.codarea = cab.responsable
            WHERE 
                cab.sector LIKE '$strSector%' AND 
                cab.programa LIKE '$strPrograma%' AND 
                cab.bpin LIKE '$strBpin%' AND 
                cab.inscrito = 1 $intBpin
            GROUP BY 
                cab.bpin,
                cab.seccion,
                cab.dependencia,
                cab.sector,
                cab.programa
            ORDER BY 
                cab.id 
            DESC $limit";

            $sqlTotal = "SELECT 
                cab.id
            FROM 
                plan_banco_proyectos cab 
            INNER JOIN 
                plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN 
                para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
            INNER JOIN 
                ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN 
                ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN 
                pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN 
                pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia 
                AND YEAR(cab.fecha_registro) = dep.vigencia
            LEFT JOIN 
                planacareas ar ON ar.codarea = cab.responsable
            WHERE 
                cab.sector LIKE '$strSector%' AND 
                cab.programa LIKE '$strPrograma%'  AND 
                cab.bpin LIKE '$strBpin%' AND 
                cab.inscrito = 1 $intBpin
            GROUP BY 
                cab.bpin,
                cab.seccion,
                cab.dependencia,
                cab.sector,
                cab.programa
            ORDER BY 
                cab.id DESC";

            $request = $con->select_all($sql);

            foreach ($request as &$det) {
                $sql="SELECT 
                    sum(valor) as valor 
                FROM 
                    plan_banco_proyectos_det 
                WHERE 
                    banco_proyecto_id = $det[id] AND 
                    vigencia = ".$vigencia;

                $totalProgramado = $con->select($sql)['valor']; 
                $det['total_programado'] = $totalProgramado;
            }

            $totalRecords = count(is_countable($legacyCountable = $con->select_all($sqlTotal)) ? $legacyCountable : (array) $legacyCountable);

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "programas"=>getProgramasBancoProyectos($strSector),
                "sectores"=>getSectoresBancoProyectos()
            ];
            return $arrResponse;
        }

        public static function bancoProyectoIndicadores(int $intBpin,string $intPaginas,string $intPaginaNow,string $strBuscar){
            $vigencia =  HelperVarios::setFecha(["formato"=>"Y"]);    
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                det.indicador as codigo, 
                ind.indicador_producto as nombre,
                ind.unidad_medida 
            FROM 
                plan_banco_proyectos_det det
            INNER JOIN 
                ccpetproductos ind ON ind.codigo_indicador = det.indicador 
                AND det.banco_proyecto_id = $intBpin
            WHERE 
                det.indicador LIKE '$strBuscar%' OR 
                ind.indicador_producto LIKE '$strBuscar%' AND
                det.vigencia = ".$vigencia."
            GROUP BY 
                det.indicador $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                ccpetproductos ind
            INNER JOIN 
                plan_banco_proyectos_det det ON ind.codigo_indicador = det.indicador 
                AND det.banco_proyecto_id = $intBpin
            WHERE 
                det.indicador LIKE '$strBuscar%' OR 
                ind.indicador_producto LIKE '$strBuscar%' AND
                det.vigencia = $vigencia
            GROUP BY 
                det.indicador";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$indicador) {
                $sqlActividades = "SELECT 
                    id as codigo, 
                    descripcion,
                    indicador 
                FROM plan_banco_proyectos_det_actividades
                WHERE 
                    banco_proyecto_id = '$intBpin' AND 
                    indicador = '{$indicador['codigo']}'";

                $indicador['actividades'] = $con->select_all($sqlActividades);
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function bancoProyectoMetas(int $intBpin,string $strIndicador,string $intPaginas,string $intPaginaNow,string $strBuscar){
            $vigencia =  HelperVarios::setFecha(["formato"=>"Y"]);
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                det.meta as codigo,
                det.vigencia 
            FROM 
                plan_banco_proyectos_det det
            INNER JOIN 
                plan_inscripcion_proyectos ins ON det.banco_proyecto_id = ins.banco_proyecto_id
            WHERE 
                det.indicador = '$strIndicador' AND 
                det.banco_proyecto_id = $intBpin AND det.meta LIKE '$strBuscar%' AND
                det.vigencia = $vigencia
            GROUP BY 
                det.meta $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                plan_banco_proyectos_det det
            INNER JOIN 
                plan_inscripcion_proyectos ins ON det.banco_proyecto_id = ins.banco_proyecto_id
            WHERE 
                det.indicador = '$strIndicador' AND 
                det.banco_proyecto_id = $intBpin AND 
                det.meta LIKE '$strBuscar%' AND
                det.vigencia = ".$vigencia."
            GROUP BY det.meta";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$det) {
                $arrMeta = HelperPlaneacion::getMeta([
                    "bpin"=>$intBpin,
                    "indicador"=>$strIndicador,
                    "meta"=>$det['codigo'],
                    "vigencia"=>$det['vigencia']
                ]);
                $det['nombre'] = $arrMeta['nombre'];
                $det['cantidad_programada'] = $arrMeta['cantidad'];
                $det['periodo'] = $arrMeta['periodo'];
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function bancoProyectoFuentes(int $intBpin,string $strIndicador,string $strMeta,string $intPaginas,string $intPaginaNow,string $strBuscar){
            $vigencia =  HelperVarios::setFecha(["formato"=>"Y"]);
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                det.fuente as codigo,
                f.nombre,
                det.valor,
                det.medio_pago 
            FROM 
                plan_banco_proyectos_det det
            INNER JOIN 
                ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            WHERE 
                det.indicador = '$strIndicador' AND 
                det.banco_proyecto_id = $intBpin AND 
                det.meta = '$strMeta' AND 
                (det.fuente LIKE '$strBuscar%' or f.nombre LIKE '$strBuscar%') AND 
                det.vigencia = ".$vigencia." $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                plan_banco_proyectos_det det
            INNER JOIN 
                ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            WHERE 
                det.indicador = '$strIndicador' AND 
                det.banco_proyecto_id = $intBpin AND 
                det.meta = '$strMeta' AND 
                (det.fuente LIKE '$strBuscar%' or f.nombre LIKE '$strBuscar%') AND
            det.vigencia = ".$vigencia." ";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function serviciosCpc(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT grupo as codigo, titulo as nombre
            FROM ccpetservicios
            WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND (grupo LIKE '$strBuscar%' OR titulo LIKE '%$strBuscar%')
            ORDER BY grupo ASC $limit";

            $sqlTotal = "SELECT count(*) total
            FROM ccpetservicios
            WHERE version = (SELECT MAX(version) FROM ccpetbienestransportables) AND LENGTH(grupo) = 5 AND (grupo LIKE '$strBuscar%' OR titulo LIKE '%$strBuscar%')
            ORDER BY grupo";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cdpsNomina(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strFecha){
            $vigencia = date_format(date_create("now"),"Y");
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT cdp.consvigencia as codigo, cdp.vigencia, cdp.objeto as nombre,cdp.solicita,cdp.fecha 
            FROM ccpetcdp cdp
            INNER JOIN hum_nom_cdp_rp nom ON nom.vigencia = cdp.vigencia AND cdp.consvigencia = nom.cdp
            WHERE cdp.vigencia = '$vigencia' AND cdp.tipo_mov = '201' AND cdp.estado NOT IN ('C','N') AND (cdp.objeto LIKE '$strBuscar%' OR cdp.solicita LIKE '$strBuscar%') 
            ORDER BY cdp.consvigencia DESC $limit ";

            $sqlTotal = "SELECT count(*) total
            FROM ccpetcdp cdp
            INNER JOIN hum_nom_cdp_rp nom ON nom.vigencia = cdp.vigencia AND cdp.consvigencia = nom.cdp
            WHERE cdp.vigencia = '$vigencia' AND cdp.tipo_mov = '201' AND cdp.estado NOT IN ('C','N') AND (cdp.objeto LIKE '$strBuscar%' OR cdp.solicita LIKE '$strBuscar%')";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            
            foreach ($request as &$det) {
                $sqlTerceros = "SELECT aux.seccionPresu as dependencia,
                det.medio_pago,
                det.codigo_vigenciag as vigencia_gasto,
                aux.cuentaPresu as cuenta,
                det.bpim,
                det.indicador_producto as indicador,
                aux.fuente,
                det.productoservicio as cpc,
                aux.valor,
                aux.documento,
                aux.nomFuncionario,
                det.meta,
                det.divipola,
                det.chip,
                det.area,
                det.detalle_sectorial,
                det.tipo_gasto
                FROM ccpetcdp_proyecto_aux aux
                INNER JOIN ccpetcdp_detalle det ON aux.consvigencia =det.consvigencia 
                AND aux.vigencia = det.vigencia
                AND aux.cuentaPresu = det.cuenta
                AND aux.fuente = det.fuente
                AND aux.seccionPresu = det.seccion_presupuestal
                AND aux.programatico = det.indicador_producto
                AND aux.proyecto = det.bpim
                WHERE aux.consvigencia = '$det[codigo]' AND aux.vigencia = '$det[vigencia]'";
                
                $requestTerceros = $con->select_all($sqlTerceros);
                $arrTerceros = [];
                if(!empty($requestTerceros)){
                    $terceros = array_unique(array_column($requestTerceros,'documento'));
                    foreach ($terceros as $tercero) {
                        $detalleTercero = array_values(is_array($requestTerceros) ? array_filter($requestTerceros,fn($e) => $tercero == $e['documento']) : []);
                        $total = 0;
                        foreach ($detalleTercero as $val) {
                            $total+=$val['valor'];
                        }
                        array_push($arrTerceros,[
                            "nombre"=>$detalleTercero[0]['nomFuncionario'],
                            "codigo"=>$detalleTercero[0]['documento'],
                            "detalle"=>$detalleTercero,
                            "total"=>$total,
                            "bancos"=>HelperVarios::getCuentasBancoTercero($detalleTercero[0]['documento']),
                            "banco"=>["nombre"=>"","cuenta"=>""]
                        ]);
                    }
                }
                $det['terceros'] = $arrTerceros;
                $det['saldo'] = HelperPresupuesto::getSaldoCdp(["id"=>$det['codigo'],"vigencia"=>$det['vigencia'],"fecha"=>$strFecha]);
            }
            unset($det);

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }

            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function terceros(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT *, CASE WHEN razonsocial IS NULL OR razonsocial = ''
            THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
            ELSE razonsocial END AS nombre,
            cedulanit as codigo
            FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%' $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'";
            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function aprobarLiquidaciones(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();

            $sql = "SELECT
            cdprp.id,
			cdprp.nomina,
			cdprp.cdp,
			cdprp.solicitud,
			sol.total as total_solicitud,
			cdp.valor as total_cdp,
            rp.total_rp,
			hum.descripcion,
			hum.mes,
            DATE_FORMAT(hum.fecha,'%d/%m/%Y') as fecha_formato,
			cdprp.vigencia,
            hum.tipo
			FROM hum_nom_cdp_rp cdprp
			INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
			INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia AND cdprp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
			INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.consecutivo AND cdprp.vigencia = sol.vigencia
            LEFT JOIN (
                SELECT SUM(rp.valor) as total_rp,rp.idcdp,rp.vigencia 
                FROM ccpetrp rp 
                WHERE rp.tipo_mov = '201' AND rp.estado = 'S' 
                GROUP BY rp.vigencia, rp.idcdp
            ) AS rp ON rp.idcdp = cdprp.cdp AND rp.vigencia = cdprp.vigencia
			WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S' 
            AND (hum.descripcion LIKE '$strBuscar%' OR cdprp.nomina LIKE '$strBuscar%') 
            AND NOT EXISTS(SELECT 1 FROM humnomina_aprobado ha WHERE ha.id_nom = cdprp.nomina AND ha.estado = 'S')
            GROUP BY cdprp.nomina,cdprp.cdp,cdprp.solicitud ORDER BY hum.id_nom DESC $limit";

            $sqlTotal = "SELECT count(*) as total
			FROM hum_nom_cdp_rp cdprp
			INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
			INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia AND cdprp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
			INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.consecutivo AND cdprp.vigencia = sol.vigencia
            LEFT JOIN (
                SELECT SUM(rp.valor) as total_rp,rp.idcdp,rp.vigencia 
                FROM ccpetrp rp 
                WHERE rp.tipo_mov = '201' AND rp.estado = 'S' 
                GROUP BY rp.vigencia, rp.idcdp
            ) AS rp ON rp.idcdp = cdprp.cdp AND rp.vigencia = cdprp.vigencia
			WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S'
            AND (hum.descripcion LIKE '$strBuscar%' OR cdprp.nomina LIKE '$strBuscar%')
            AND NOT EXISTS(SELECT 1 FROM humnomina_aprobado ha WHERE ha.id_nom = cdprp.nomina AND ha.estado = 'S')
            GROUP BY cdprp.nomina,cdprp.cdp,cdprp.solicitud";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$det) {
                $sql = "SELECT
                cdprp.rp,
                rp.tercero
                FROM hum_nom_cdp_rp cdprp
                INNER JOIN humnomina hum ON cdprp.nomina = hum.id_nom
                INNER JOIN ccpetcdp cdp ON cdprp.cdp = cdp.consvigencia AND cdprp.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
                INNER JOIN ccpet_solicitudnomina_cdp_cab sol ON cdprp.solicitud = sol.consecutivo AND cdprp.vigencia = sol.vigencia
                INNER JOIN ccpetrp rp ON rp.idcdp = cdprp.cdp AND rp.vigencia = cdprp.vigencia AND rp.consvigencia = cdprp.rp AND rp.tipo_mov = '201' AND rp.estado = 'S' 
                WHERE cdprp.estado = 'S' AND sol.estado = 'S' AND hum.estado = 'S' 
                AND NOT EXISTS(SELECT 1 FROM humnomina_aprobado ha WHERE ha.id_nom = cdprp.nomina AND ha.estado = 'S')
                AND cdprp.cdp = $det[cdp]
                GROUP BY cdprp.nomina,cdprp.cdp,cdprp.solicitud,cdprp.rp ORDER BY hum.id_nom DESC";
                $det['detalle_rp'] = $con->select_all($sql);
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function rubros(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strSector,string $strPrograma,string $strProducto,$strIndicador="",$strFuente="",$strMeta="",$isSaldo=false){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $vigencia = getVigenciaActual();
            $con = getConexion();
            $sql = "SELECT
            cp.id,
            cp.codigo,
            cp.vigencia as vigencia_proyecto,
            cp.nombre,
            cpp.indicador_producto as indicador,
            cpp.id_fuente as fuente,
            cp.idunidadej as seccion,
            cpp.vigencia_gasto as vigencia,
            cpp.medio_pago as pago,
            cpp.metas as meta
            FROM ccpproyectospresupuesto cp
            LEFT JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
            WHERE cp.estado = 'S' AND cp.vigencia =$vigencia AND cpp.indicador_producto LIKE '$strSector%'
            AND cpp.indicador_producto LIKE '$strPrograma%' AND cpp.indicador_producto LIKE '$strProducto%'
            AND cpp.indicador_producto LIKE '$strIndicador%' AND cpp.id_fuente LIKE '$strFuente%'
            AND (cp.codigo LIKE '$strBuscar%' OR cp.nombre LIKE '$strBuscar%')
            ORDER BY cpp.id $limit";

            $sqlTotal = "SELECT DISTINCT count(*) as total
            FROM ccpproyectospresupuesto cp
            LEFT JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
            WHERE cp.estado = 'S' AND cp.vigencia =$vigencia AND cpp.indicador_producto LIKE '$strSector%'
            AND cpp.indicador_producto LIKE '$strPrograma%' AND cpp.indicador_producto LIKE '$strProducto%'
            AND cpp.indicador_producto LIKE '$strIndicador%' AND cpp.id_fuente LIKE '$strFuente%'
            AND (cp.codigo LIKE '$strBuscar%' OR cp.nombre LIKE '$strBuscar%')";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$pro) {
                $strBpin = $pro['codigo'];
                $strDependencia = $pro['seccion'];
                $strMedioPago = $pro['pago'];
                $strFuente = $pro['fuente'];
                $strMeta = $pro['meta'] != "" && $pro['meta'] != 0 ? $pro['meta'] : "";
                $strIndicador = $pro['indicador'];
                $saldo = 0;
                $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
                $strSector = $arrIndicador[0];
                $strPrograma = $arrIndicador[0].$arrIndicador[1];
                $strProducto = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2];

                if($isSaldo){
                    $arrPtto = getPttoEstadoRubro([
                        "tipo_presupuesto" => 3,
                        "bpin" => $strBpin,
                        "dependencia" => $strDependencia,
                        "indicador"=>$strIndicador,
                        "vigencia" => $vigencia,
                        "medio_pago"=>$strMedioPago,
                        "fuente"=>$strFuente,
                        "meta"=>$strMeta
                    ]);
    
                    if(!empty($arrPtto)){
                        $saldo = $arrPtto['saldo'];
                    }
                }


                $pro['sector'] = $strSector;
                $pro['programa'] = $strPrograma;
                $pro['producto'] = $strProducto;
                $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$strFuente)['data'][0]['nombre'];
                $pro['nombre_sector'] = getPaginacionSectores(1,1,$strSector)['data'][0]['nombre'];
                $pro['nombre_programa'] = getPaginacionProgramas(1,1,$strSector,$strPrograma)['data'][0]['nombre'];
                $pro['nombre_producto'] = getPaginacionProductos(1,1,$strPrograma,$strProducto)['data'][0]['nombre'];
                $pro['nombre_indicador'] = getPaginacionIndicadores(1,1,$strProducto,$pro['indicador'])['data'][0]['nombre'];
                $pro['programa_format'] = formatCodigo($pro['programa'],[2,2]);
                $pro['producto_format'] = formatCodigo($pro['producto'],[2,2,3]);
                $pro['indicador_format'] = formatCodigo($pro['indicador'],[2,2,3,2]);
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($pro['saldo']);
                $pro['meta'] = $strMeta;
                $pro['nombre_meta'] = getPlanNombreMeta([
                    "bpin"=>$strBpin,
                    "meta"=>$strMeta,
                    "indicador"=>$strIndicador,
                    "vigencia"=>$vigencia
                ]);
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);

            $arrSectores = $con->select_all('SELECT DISTINCT codigo, nombre FROM ccpetsectores');
            $arrProgramas = $con->select_all("SELECT DISTINCT codigo, nombre FROM ccpetprogramas WHERE SUBSTR(codigo,1,2) = '$strSector'");
            $arrProductos = $con->select_all("SELECT DISTINCT cod_producto as codigo, producto as nombre FROM ccpetproductos WHERE SUBSTR(cod_producto,1,4) = '$strPrograma'");

            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "sectores"=>$arrSectores,
                "programas"=>$arrProgramas,
                "productos"=>$arrProductos
            ];
            return $arrResponse;
        }

        public static function rubrosIngresos(string $intPaginas,string $intPaginaNow,string $strBuscar,$filtros=[]){
            $vigencia = getVigenciaActual();
            $limit ="";
            $cuenta = $filtros['cuenta'];
            $filtros['cuenta'] = isset($filtros['cuenta']) ? " AND (cab.codigo = '$filtros[cuenta]' OR det.cuenta = '$filtros[cuenta]' )" : "";
            $filtros['dependencia'] = isset($filtros['seccion_presupuestal']) ? " AND det.seccion_presupuestal = '$filtros[dependencia]'" : ""; 
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND det.fuente = '$filtros[fuente]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND det.medio_pago = '$filtros[medio_pago]'" : ""; 
            $filtros['vigencia'] = isset($filtros['vigencia']) ? " AND det.vigencia_gasto = '$filtros[vigencia]'" : ""; 
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = $filtro['con'] ?? getConexion();
            $sql = "SELECT
                    IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.codigo, CONCAT(cab.codigo, '-', cab.codigo_auxiliar)) AS codigo,
                    IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar)) AS nombre,
                    cab.tipo,
                    det.fuente,
                    det.seccion_presupuestal as dependencia,
                    secp.nombre as nombre_dependencia,
                    det.vigencia_gasto as vigencia,
                    det.vigencia as vigencia_cuenta,
                    vig.nombre as nombre_vigencia,
                    det.medio_pago
                FROM cuentasingresosccpet  cab
                LEFT JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 'inicial' AS origen
                FROM ccpetinicialing
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'traslado' AS origen
                FROM ccpet_traslados
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'adicion' AS origen
                FROM ccpet_adiciones
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'reduccion' AS origen
                FROM ccpet_reducciones
                ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
                INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = det.seccion_presupuestal
                INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = det.vigencia_gasto
                WHERE det.vigencia = $vigencia AND (cab.nombre LIKE '%$strBuscar%' OR cab.codigo LIKE '%$strBuscar%' 
                OR det.fuente LIKE '%$strBuscar%') $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia] 
                GROUP BY det.cuenta,det.fuente,det.seccion_presupuestal,det.vigencia_gasto,det.medio_pago 
                ORDER BY FIELD(det.origen, 'inicial','traslado','adicion','reduccion') $limit";
               
            $sqlTotal = "SELECT count(*) as total
                FROM cuentasingresosccpet cab
                LEFT JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 'inicial' AS origen
                FROM ccpetinicialing
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'traslado' AS origen
                FROM ccpet_traslados
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'adicion' AS origen
                FROM ccpet_adiciones
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'reduccion' AS origen
                FROM ccpet_reducciones
                ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
                WHERE det.vigencia = $vigencia AND (cab.nombre LIKE '%$strBuscar%' OR cab.codigo LIKE '%$strBuscar%' 
                OR det.fuente LIKE '%$strBuscar%') $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia] 
                GROUP BY det.cuenta,det.fuente,det.seccion_presupuestal,det.vigencia_gasto,det.medio_pago
                ORDER BY FIELD(det.origen, 'inicial','traslado','adicion','reduccion')";
                
            $request = $con->select_all($sql);
            $totalRecords = count(is_countable($legacyCountable = $con->select_all($sqlTotal)) ? $legacyCountable : (array) $legacyCountable);

            foreach ($request as &$pro) {
                $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$pro['fuente'])['data'][0]['nombre'];
                $arrPtto = HelperPresupuesto::getEstadoRubroIngreso([
                    "cuenta" => $pro['codigo'],
                    "dependencia" => $pro['dependencia'],
                    "vigencia" => $pro['vigencia_cuenta'],
                    "medio_pago"=>$pro['medio_pago'],
                    "fuente"=>$pro['fuente'],
                    "vig_gasto"=>$pro['vigencia'],
                ]);

                $saldo = 0;
                if(!empty($arrPtto)){
                    $saldo = $arrPtto['saldo'];
                }
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($pro['saldo']);
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function rubrosGastos(string $intPaginas,string $intPaginaNow,string $strBuscar,$filtros=[]){
            $vigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $filtros['tipo_gasto'] = isset($filtros['tipo_gasto']) ? " AND det.cuenta LIKE '$filtros[tipo_gasto]%'" : "";
            $filtros['cuenta'] = isset($filtros['cuenta']) ? " AND (cab.codigo = '$filtros[cuenta]' OR det.cuenta = '$filtros[cuenta]')" : "";
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND det.fuente = '$filtros[fuente]'" : ""; 
            $filtros['dependencia'] = isset($filtros['dependencia']) ? " AND det.seccion_presupuestal = '$filtros[dependencia]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND det.medio_pago = '$filtros[medio_pago]'" : ""; 
            $filtros['vigencia_gasto'] = isset($filtros['vigencia_gasto']) ? " AND det.vigencia_gasto = '$filtros[vigencia_gasto]'" : ""; 
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }


            $con = $filtros['con'] ?? getConexion();
            $sql = "SELECT 
            IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.codigo, CONCAT(cab.codigo, '-', cab.codigo_auxiliar)) AS codigo,
            IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar)) AS nombre,
            det.fuente,
            det.seccion_presupuestal AS dependencia,
            secp.nombre AS nombre_dependencia,
            det.vigencia_gasto AS vigencia,
            vig.nombre AS nombre_vigencia,
            det.medio_pago,
            det.vigencia AS vigencia_cuenta,
            det.origen
            FROM cuentasccpet cab
            LEFT JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 'inicial' AS origen
                FROM ccpetinicialgastosfun
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'traslado' AS origen
                FROM ccpet_traslados
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'adicion' AS origen
                FROM ccpet_adiciones
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'reduccion' AS origen
                FROM ccpet_reducciones
            ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
            LEFT JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = det.seccion_presupuestal
            LEFT JOIN ccpet_vigenciadelgasto vig ON vig.codigo = det.vigencia_gasto
            WHERE det.vigencia = $vigencia 
            AND cab.tipo = 'C'
            AND (cab.nombre LIKE '$strBuscar%' OR cab.codigo LIKE '$strBuscar%' OR det.fuente LIKE '$strBuscar%')
            $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia_gasto] $filtros[tipo_gasto]
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY FIELD(det.origen, 'inicial','traslado','adicion','reduccion')
            $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM cuentasccpet cab
            LEFT JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia, 'inicial' AS origen
                FROM ccpetinicialgastosfun
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'traslado' AS origen
                FROM ccpet_traslados
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'adicion' AS origen
                FROM ccpet_adiciones
                UNION ALL
                SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, vigencia, 'reduccion' AS origen
                FROM ccpet_reducciones
            ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
            WHERE det.vigencia = $vigencia 
            AND cab.tipo = 'C'
            AND (cab.nombre LIKE '$strBuscar%' OR cab.codigo LIKE '$strBuscar%' OR det.fuente LIKE '$strBuscar%')
            $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia_gasto] $filtros[tipo_gasto]
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY FIELD(det.origen, 'inicial','traslado','adicion','reduccion')
            ";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$pro) {
                $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$pro['fuente'])['data'][0]['nombre'];
                $arrPtto = HelperPresupuesto::getEstadoRubro([
                    "cuenta" => $pro['codigo'],
                    "dependencia" => $pro['dependencia'],
                    "vigencia" => $pro['vigencia_cuenta'],
                    "medio_pago"=>$pro['medio_pago'],
                    "fuente"=>$pro['fuente'],
                    "vig_gasto"=>$pro['vigencia'],
                    "con"=>$con,
                ]);

                $saldo = 0;
                if(!empty($arrPtto)){
                    $saldo = $arrPtto['saldo'];
                }
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($pro['saldo']);
            }

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros=[]){
            $intVigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND cpp.fuente = '$filtros[fuente]'" : ""; 
            $filtros['dependencia'] = isset($filtros['dependencia']) ? " AND cpp.seccion = '$filtros[dependencia]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND cpp.pago = '$filtros[medio_pago]'" : ""; 
            $filtros['indicador'] = isset($filtros['indicador']) ? " AND cpp.indicador = '$filtros[indicador]'" : ""; 
            $filtros['bpin'] = isset($filtros['bpin']) ? " AND cpp.codigo = '$filtros[bpin]'" : ""; 
            if (isset($filtros['meta']) && trim($filtros['meta']) !== "") {
                $strFiltroMeta = trim($filtros['meta']) === "0" ? "" : trim($filtros['meta']);
                $filtros['meta'] = " AND cpp.meta = '$strFiltroMeta'";
            } else {
                $filtros['meta'] = "";
            }
            $filtros['vigencia_gasto'] = isset($filtros['vigencia_gasto']) ? " AND cpp.vigencia = '$filtros[vigencia_gasto]'" : ""; 

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($strSector!=""){
                $strSector = " AND SUBSTR(cpp.indicador,1,2) = '$strSector'";
            }

            if($strPrograma!=""){
                $strPrograma = " AND SUBSTR(cpp.indicador,1,4) = '$strPrograma'";
            }

            if($strProducto!=""){
                $strProducto = " AND SUBSTR(cpp.indicador,1,7) = '$strProducto'";
            }

            $con = $filtros['con'] ?? getConexion();
            $sql = "SELECT DISTINCT
            cpp.id,
            cpp.codigo,
            cpp.vigencia_proyecto,
            cpp.nombre,
            cpp.indicador,
            cpp.fuente,
            cpp.seccion,
            secp.nombre as nombre_seccion,
            cpp.vigencia,
            cpp.pago,
            cpp.meta,
            cpp.origen,
            vig.nombre as nombre_vigencia
            FROM (
                SELECT 
                    cap.id,
                    cap.codigo,
                    cap.nombre,
                    pp.codproyecto AS proyecto_id,
                    cap.vigencia AS vigencia_proyecto,
                    pp.id_fuente AS fuente,
                    cap.idunidadej AS seccion,
                    pp.vigencia_gasto AS vigencia,
                    pp.medio_pago AS pago,
                    pp.indicador_producto AS indicador,
                    IF(pp.metas IS NULL OR TRIM(pp.metas) = '' OR TRIM(pp.metas) = '0', '', TRIM(pp.metas)) AS meta,
                    'inicial' AS origen
                FROM ccpproyectospresupuesto_presupuesto pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.id = pp.codproyecto

                UNION ALL

                SELECT 
                    cap.id,
                    cap.codigo,
                    cap.nombre,
                    cap.id AS proyecto_id,
                    pp.vigencia,
                    pp.fuente,
                    pp.seccion_presupuestal,
                    pp.codigo_vigenciag,
                    pp.medio_pago,
                    pp.programatico,
                    IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                    'traslado'
                FROM ccpet_traslados pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.codigo = pp.bpim

                UNION ALL

                SELECT 
                    cap.id,
                    cap.codigo,
                    cap.nombre,
                    cap.id AS proyecto_id,
                    pp.vigencia,
                    pp.fuente,
                    pp.seccion_presupuestal,
                    pp.codigo_vigenciag,
                    pp.medio_pago,
                    pp.programatico,
                    IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                    'adicion'
                FROM ccpet_adiciones pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.codigo = pp.bpim

                UNION ALL

                SELECT 
                    cap.id,
                    cap.codigo,
                    cap.nombre,
                    cap.id AS proyecto_id,
                    pp.vigencia,
                    pp.fuente,
                    pp.seccion_presupuestal,
                    pp.codigo_vigenciag,
                    pp.medio_pago,
                    pp.programatico,
                    IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                    'reduccion'
                FROM ccpet_reducciones pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.codigo = pp.bpim

            ) cpp
			LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            WHERE cp.estado = 'S' AND (cpp.codigo LIKE '$strBuscar%' OR cpp.nombre LIKE '$strBuscar%' OR cpp.fuente LIKE '$strBuscar%') 
            AND cp.vigencia = $intVigencia AND cpp.vigencia_proyecto = $intVigencia $strSector $strPrograma $strProducto
            $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta] $filtros[vigencia_gasto]
            GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.indicador, cpp.meta
            ORDER BY cpp.id DESC, cpp.codigo, cpp.indicador, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.meta $limit";

            $sqlTotal = "SELECT COUNT(*) AS total FROM (
                SELECT 1
                FROM (
                    SELECT 
                        cap.id,
                        cap.codigo,
                        cap.nombre,
                        pp.codproyecto AS proyecto_id,
                        cap.vigencia AS vigencia_proyecto,
                        pp.id_fuente AS fuente,
                        cap.idunidadej AS seccion,
                        pp.vigencia_gasto AS vigencia,
                        pp.medio_pago AS pago,
                        pp.indicador_producto AS indicador,
                        IF(pp.metas IS NULL OR TRIM(pp.metas) = '' OR TRIM(pp.metas) = '0', '', TRIM(pp.metas)) AS meta,
                        'inicial' AS origen
                    FROM ccpproyectospresupuesto_presupuesto pp
                    JOIN ccpproyectospresupuesto cap 
                        ON cap.id = pp.codproyecto

                    UNION ALL

                    SELECT 
                        cap.id,
                        cap.codigo,
                        cap.nombre,
                        cap.id AS proyecto_id,
                        pp.vigencia,
                        pp.fuente,
                        pp.seccion_presupuestal,
                        pp.codigo_vigenciag,
                        pp.medio_pago,
                        pp.programatico,
                        IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                        'traslado'
                    FROM ccpet_traslados pp
                    JOIN ccpproyectospresupuesto cap 
                        ON cap.codigo = pp.bpim

                    UNION ALL

                    SELECT 
                        cap.id,
                        cap.codigo,
                        cap.nombre,
                        cap.id AS proyecto_id,
                        pp.vigencia,
                        pp.fuente,
                        pp.seccion_presupuestal,
                        pp.codigo_vigenciag,
                        pp.medio_pago,
                        pp.programatico,
                        IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                        'adicion'
                    FROM ccpet_adiciones pp
                    JOIN ccpproyectospresupuesto cap 
                        ON cap.codigo = pp.bpim

                    UNION ALL

                    SELECT 
                        cap.id,
                        cap.codigo,
                        cap.nombre,
                        cap.id AS proyecto_id,
                        pp.vigencia,
                        pp.fuente,
                        pp.seccion_presupuestal,
                        pp.codigo_vigenciag,
                        pp.medio_pago,
                        pp.programatico,
                        IF(pp.meta IS NULL OR TRIM(pp.meta) = '' OR TRIM(pp.meta) = '0', '', TRIM(pp.meta)),
                        'reduccion'
                    FROM ccpet_reducciones pp
                    JOIN ccpproyectospresupuesto cap 
                        ON cap.codigo = pp.bpim

                ) cpp
                LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
                INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
                INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
                WHERE cp.estado = 'S' AND (cpp.codigo LIKE '$strBuscar%' OR cpp.nombre LIKE '$strBuscar%' OR cpp.fuente LIKE '$strBuscar%') 
                AND cp.vigencia = $intVigencia AND cpp.vigencia_proyecto = $intVigencia $strSector $strPrograma $strProducto
                $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta] $filtros[vigencia_gasto]
                GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.indicador, cpp.meta
            ) AS total_rubros";
            

            $request = $con->select_all($sql);
            foreach ($request as &$pro) {
                $strBpin = $pro['codigo'];
                $strDependencia = $pro['seccion'];
                $strMedioPago = $pro['pago'];
                $strFuente = $pro['fuente'];
                $strMeta = $pro['meta'] != "" && $pro['meta'] != 0 ? $pro['meta'] : "";
                $strIndicador = $pro['indicador'];
                $intVigenciaGasto = $pro['vigencia'];
                $saldo = 0;
                $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
                $strSector = $arrIndicador[0];
                $strPrograma = $arrIndicador[0].$arrIndicador[1];
                $strProducto = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2];
                //
                $arrPtto = HelperPresupuesto::getEstadoRubro([
                    "tipo_presupuesto" => 3,
                    "bpin" => $strBpin,
                    "dependencia" => $strDependencia,
                    "indicador"=>$strIndicador,
                    "vigencia" => $intVigencia,
                    "medio_pago"=>$strMedioPago,
                    "fuente"=>$strFuente,
                    "meta"=>$strMeta,
                    "vig_gasto"=>$intVigenciaGasto,
                    "con"=>$con,
                    "incluir_solicitudes"=>!empty($filtros['incluir_solicitudes']),
                ]);

                if(!empty($arrPtto)){
                    $saldo = $arrPtto['saldo'];
                }

                $pro['sector'] = $strSector;
                $pro['programa'] = $strPrograma;
                $pro['producto'] = $strProducto;
                $pro['nombre_sector'] = getPaginacionSectores(1,1,$strSector)['data'][0]['nombre'];
                $pro['nombre_programa'] = getPaginacionProgramas(1,1,$strSector,$strPrograma)['data'][0]['nombre'];
                $pro['nombre_producto'] = getPaginacionProductos(1,1,$strPrograma,$strProducto)['data'][0]['nombre'];
                $pro['nombre_indicador'] = getPaginacionIndicadores(1,1,$strProducto,$strIndicador)['data'][0]['nombre'];
                $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$strFuente)['data'][0]['nombre'];
                $pro['programa_format'] = formatCodigo($strPrograma,[2,2]);
                $pro['producto_format'] = formatCodigo($strProducto,[2,2,3]);
                $pro['indicador_format'] = formatCodigo($strIndicador,[2,2,3,2]);
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($pro['saldo']);
                $pro['meta'] = $strMeta;
                $pro['nombre_meta'] = getPlanNombreMeta([
                    "bpin"=>$strBpin,
                    "meta"=>$strMeta,
                    "indicador"=>$strIndicador,
                    "vigencia"=>$intVigencia
                ]);
            }
            unset($pro);

            $totalRecords = $con->select($sqlTotal)['total'];
            $totalPages = ($intPaginas > 0 && $totalRecords > 0) ? intval(ceil($totalRecords/$intPaginas)) : 1;
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "sectores"=>getSectoresBancoProyectos(),
                "programas"=>getProgramasBancoProyectos(),
                "productos"=>getProductosBancoProyectos(),
            ];
            return $arrResponse;
        }

        public static function fuentes(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql="SELECT id,codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' AND (codigo_fuente LIKE '%$strBuscar%' OR nombre LIKE '%$strBuscar%') ORDER BY codigo_fuente $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' AND (codigo_fuente LIKE '%$strBuscar%' OR nombre LIKE '%$strBuscar%') ORDER BY codigo_fuente";
            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cuentasIngresosCCPET(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $maxVersion = getVersionIngresosCcpet();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT
                    IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo,
                    IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                    t1.tipo
                FROM cuentasingresosccpet t1
                INNER JOIN cuentasingresosccpetseleccionadas t2 ON t1.codigo = t2.codigo
                WHERE t1.version = $maxVersion AND (t1.nombre LIKE '$strBuscar%' OR t1.codigo LIKE '$strBuscar%') $limit";

            $sqlTotal = "SELECT count(*) as total
                FROM cuentasingresosccpet t1
                INNER JOIN cuentasingresosccpetseleccionadas t2 ON t1.codigo = t2.codigo
                WHERE t1.version = $maxVersion AND (t1.nombre LIKE '$strBuscar%' OR t1.codigo LIKE '$strBuscar%')";
            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cuentasGastosCCPET(string $intPaginas,string $intPaginaNow,string $strBuscar){
            $maxVersion = getVersionGastosCcpet();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT 
            IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', codigo, CONCAT(codigo, '-', codigo_auxiliar)) AS codigo,
            IF(codigo_auxiliar IS NULL OR codigo_auxiliar = '', nombre, CONCAT(nombre, '-', nombre_auxiliar)) AS nombre
            FROM cuentasccpet 
            WHERE version = $maxVersion AND tipo = 'C' 
            AND (nombre LIKE '$strBuscar%' OR codigo LIKE '$strBuscar%') $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM cuentasccpet 
            WHERE version = $maxVersion AND tipo = 'C' 
            AND (nombre LIKE '$strBuscar%' OR codigo LIKE '$strBuscar%')";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cuentasBancarias($intPaginas,$intPaginaNow,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }
            $con = getConexion();
            $sql = "SELECT TB2.razonsocial as nombre,TB1.cuenta,TB1.ncuentaban as cuenta_banco,TB1.tipo, TB1.tercero
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3 ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S'  AND (TB2.razonsocial like '%$strBuscar%' || TB1.cuenta like '%$strBuscar%' || TB1.ncuentaban like '%$strBuscar%' || TB1.tercero like '%$strBuscar%') $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM tesobancosctas TB1
            INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
            INNER JOIN cuentasnicsp TB3 ON TB1.cuenta=TB3.cuenta
            WHERE TB1.estado='S' AND (TB2.razonsocial like '%$strBuscar%' || TB1.cuenta like '%$strBuscar%' || TB1.ncuentaban like '%$strBuscar%' || TB1.tercero like '%$strBuscar%') ";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function rubrosPlaneacion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros=[]){
            $con = $filtros['con'] ?? getConexion();
            $vigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND det.fuente = '$filtros[fuente]'" : ""; 
            $filtros['dependencia'] = isset($filtros['dependencia']) ? " AND cab.dependencia = '$filtros[dependencia]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND det.medio_pago = '$filtros[medio_pago]'" : ""; 
            $filtros['indicador'] = isset($filtros['indicador']) ? " AND det.indicador = '$filtros[indicador]'" : ""; 
            $filtros['bpin'] = isset($filtros['bpin']) ? " AND cab.bpin = '$filtros[bpin]'" : ""; 
            $filtros['meta'] = isset($filtros['meta']) && $filtros['meta'] !="" ? " AND det.meta = '$filtros[meta]'" : ""; 

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            if($strSector!=""){
                $strSector = " AND SUBSTR(det.indicador,1,2) = '$strSector'";
            }

            if($strPrograma!=""){
                $strPrograma = " AND SUBSTR(det.indicador,1,4) = '$strPrograma'";
            }

            if($strProducto!=""){
                $strProducto = " AND SUBSTR(det.indicador,1,7) = '$strProducto'";
            }

            $sql = "SELECT 
            cab.sector,
            cab.programa,
            cab.bpin as codigo,
            cab.dependencia as seccion,
            sec.nombre as nombre_seccion,
            cab.objeto as nombre,
            det.indicador,
            det.fuente,
            det.valor,
            det.meta,
            det.medio_pago as pago
            FROM plan_banco_proyectos_det det
            INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
            INNER JOIN plan_inscripcion_proyectos ins ON ins.banco_proyecto_id = cab.id
            INNER JOIN pptoseccion_presupuestal sec ON sec.id_seccion_presupuestal = cab.dependencia
            WHERE det.vigencia = $vigencia $strSector $strPrograma $strProducto
            $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta]
            ORDER BY cab.sector $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM plan_banco_proyectos_det det
            INNER JOIN plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
            INNER JOIN plan_inscripcion_proyectos ins ON ins.banco_proyecto_id = cab.id
            WHERE det.vigencia = $vigencia $strSector $strPrograma $strProducto
            $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta]";


            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            foreach ($request as &$pro) {
                $strBpin = $pro['codigo'];
                $strDependencia = $pro['dependencia'];
                $strMedioPago = $pro['pago'];
                $strFuente = $pro['fuente'];
                $strMeta = $pro['meta'];
                $strIndicador = $pro['indicador'];
                $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
                $strSector = $arrIndicador[0];
                $strPrograma = $arrIndicador[0].$arrIndicador[1];
                $strProducto = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2];
                $saldo = $pro['valor'];
                
                $arrPtto = HelperPresupuesto::getEstadoRubro([
                    "tipo_presupuesto" => 3,
                    "bpin" => $strBpin,
                    "dependencia" => $strDependencia,
                    "indicador"=>$strIndicador,
                    "vigencia" => $vigencia,
                    "medio_pago"=>$strMedioPago,
                    "fuente"=>$strFuente,
                    "meta"=>$strMeta,
                    "vig_gasto"=>1,
                ]);

                if(!empty($arrPtto)){
                    $saldo = $arrPtto['saldo'];
                }


                $pro['vigencia_proyecto'] = $vigencia;
                $pro['nombre_vigencia'] = "Vigencia Actual";
                $pro['vigencia'] = 1;
                $pro['sector'] = $strSector;
                $pro['programa'] = $strPrograma;
                $pro['producto'] = $strProducto;
                $pro['nombre_sector'] = getPaginacionSectores(1,1,$strSector)['data'][0]['nombre'];
                $pro['nombre_programa'] = getPaginacionProgramas(1,1,$strSector,$strPrograma)['data'][0]['nombre'];
                $pro['nombre_producto'] = getPaginacionProductos(1,1,$strPrograma,$strProducto)['data'][0]['nombre'];
                $pro['nombre_indicador'] = getPaginacionIndicadores(1,1,$strProducto,$strIndicador)['data'][0]['nombre'];
                $pro['nombre_fuente'] = getPaginacionFuentes(1,1,$strFuente)['data'][0]['nombre'];
                $pro['programa_format'] = formatCodigo($strPrograma,[2,2]);
                $pro['producto_format'] = formatCodigo($strProducto,[2,2,3]);
                $pro['indicador_format'] = formatCodigo($strIndicador,[2,2,3,2]);
                $pro['saldo'] = $saldo;
                $pro['saldo_format'] = formatNum($saldo);
                $pro['meta'] = $strMeta;
                $pro['nombre_meta'] = getPlanNombreMeta([
                    "bpin"=>$strBpin,
                    "meta"=>$strMeta,
                    "indicador"=>$strIndicador,
                    "vigencia"=>$vigencia
                ]);
            }
            unset($pro);

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = [
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "sectores"=>getSectoresBancoProyectos(),
                "programas"=>getProgramasBancoProyectos(),
                "productos"=>getProductosBancoProyectos(),
            ];
            return $arrResponse;
        }

        public static function mediosDePago($intPaginas,$intPaginaNow,$strBuscar){
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT nombre, cuentacontable as cuenta, tercero as cuenta_banco, id as medio_pago 
            FROM tesomediodepago 
            WHERE estado='S' AND (
                nombre LIKE '$strBuscar%' OR 
                cuentacontable LIKE '$strBuscar%' OR
                tercero LIKE '$strBuscar%'
            ) $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM tesomediodepago 
            WHERE estado='S' AND (
                nombre LIKE '$strBuscar%' OR 
                cuentacontable LIKE '$strBuscar%' OR
                tercero LIKE '$strBuscar%'
            )";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cuentasContables($intPaginas,$intPaginaNow,$strBuscar) {
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                cuenta, 
                nombre, 
                naturaleza, 
                tipo 
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                tipo = 'Auxiliar' AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                ) $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                tipo = 'Auxiliar' AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                )";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
        }

        public static function cuentasCaja($intPaginas,$intPaginaNow,$strBuscar) {
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                cuenta, 
                nombre, 
                naturaleza, 
                tipo 
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                cuenta LIKE '1105%' AND
                tipo = 'Auxiliar' AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                )
                ORDER BY cuenta ASC 
                $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                cuenta LIKE '1105%' AND
                tipo = 'Auxiliar' AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                )";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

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

        public static function cuentasContablesGastos($intPaginas,$intPaginaNow,$strBuscar) {
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }

            $con = getConexion();
            $sql = "SELECT 
                cuenta, 
                nombre, 
                naturaleza, 
                tipo 
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                tipo = 'Auxiliar'
                AND (
                    cuenta LIKE '5111%' OR 
                    cuenta LIKE '5708%' OR 
                    cuenta LIKE '7504%'
                )  AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                )
                ORDER BY cuenta ASC 
                $limit";

            $sqlTotal = "SELECT 
                count(*) as total
            FROM 
                cuentasnicsp 
            WHERE 
                estado = 'S' AND 
                tipo = 'Auxiliar' AND (
                    cuenta LIKE '5111%' OR 
                    cuenta LIKE '5708%' OR 
                    cuenta LIKE '7504%'
                ) AND (
                    nombre LIKE '%$strBuscar%' OR 
                    cuenta LIKE '%$strBuscar%'
                )";

            $request = $con->select_all($sql);
            $totalRecords = $con->select($sqlTotal)['total'];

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


    }
?>