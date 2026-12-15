<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    function getPaginacionTerceros(string $intPaginas,string $intPaginaNow,string $strBuscar){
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

        if($totalRecords > 0){
            $total = count (is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $sql = "SELECT ban.codigo, ban.nombre,te.numero_cuenta as cuenta
                FROM teso_cuentas_terceros te
                LEFT JOIN hum_bancosfun ban ON ban.codigo =te.codigo_banco
                WHERE id_tercero = {$request[$i]['id_tercero']}";
                $request[$i]['cuentas']= $con->select_all($sql);
                $request[$i]['nombre'] = preg_replace("/\s+/", " ", trim($request[$i]['nombre']));
            }
        }
        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
        $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
        return $arrResponse;
    }

    function getPaginacionPlacas(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT au.*,
            au.placa,
            au.fecha_tramite as fecha,
            date_format(au.fecha_tramite,'%d/%m/%Y') as fecha_format,
            au.id,
            au.clase_id,
            au.marca_id,
            au.linea_id,
            au.cilindraje_id,
            au.propietario,
            au.propietario as cedulanit,
            cl.nombre as clase,
            cl.tipo_id,
            ma.nombre as marca,
            li.nombre as linea,
            au.color,
            au.modelo,
            ci.nombre as cilindraje,
            au.capacidad_carga as carga,
            au.cantidad_pasajeros as pasajeros
            co.nombre as combustible,
            au.combustible_id,
            au.capacidad_carga,
            au.potencia_hp as potencia,
            pu.nombre as publico,
            ca.nombre as carroceria,
            au.vehiculo_antiguo as antiguo,
            au.blindaje,
            se.nombre as servicio,
            au.dpto,
            au.mnpio,
            au.tipo_id,
            au.cantidad_pasajeros,
            au.potencia_hp,
            au.publico_id,
            au.carroceria_id,
            au.tipo_servicio_id
            FROM trans_automotores au
            LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
            LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
            LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
            LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
            LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
            LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
            LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
            LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
            WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S'
            ORDER BY au.id $limit";

            $sqlTotal = "SELECT count(*) as total
            FROM trans_automotores au
            LEFT JOIN trans_caracterizacion_clase cl ON cl.id = au.clase_id
            LEFT JOIN trans_caracterizacion_marca ma ON ma.id = au.marca_id
            LEFT JOIN trans_caracterizacion_linea li ON li.id = au.linea_id
            LEFT JOIN trans_caracterizacion_combustible co ON co.id = au.combustible_id
            LEFT JOIN trans_caracterizacion_cilindraje ci ON ci.id = au.cilindraje_id
            LEFT JOIN trans_caracterizacion_publico pu ON pu.id = au.publico_id
            LEFT JOIN trans_caracterizacion_carroceria ca ON ca.id = au.carroceria_id
            LEFT JOIN trans_caracterizacion_servicio se ON se.id = au.tipo_servicio_id
            WHERE au.placa LIKE '$strBuscar%' OR au.propietario LIKE '$strBuscar%' AND au.estado = 'S'
            ORDER BY au.id";

            $totalRecords = $con->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 && (float) $intPaginas != 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $con->select_all($sql);
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $data = $request[$i];
                $fecha = substr($data['fecha'],0,4);
                if($fecha == "0000"){
                    $request[$i]['fecha'] ="";
                }
                $tercero = getTercero($data['propietario']);
                $request[$i]['departamento'] = $con->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$data['dpto']}'")['nombre'];
                $request[$i]['municipio'] = $con->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$data['mnpio']}' AND danedpto = '{$data['dpto']}'")['nombre'];
                $request[$i]['departamento_tercero'] = $con->select("SELECT nombredpto as nombre FROM danedpto WHERE danedpto = '{$tercero['depto']}'")['nombre'];
                $request[$i]['municipio_tercero'] = $con->select("SELECT nom_mnpio as nombre FROM danemnpio WHERE danemnpio = '{$tercero['mnpio']}' AND danedpto = '{$tercero['depto']}'")['nombre'];
                $request[$i]['nombre_tercero'] = $tercero['nombre'];
                $request[$i]['celular'] = $tercero['celular'];
            }
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
            return $arrResponse;
    }

    function getPaginacionCargos(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $con = getConexion();
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $sql = "SELECT
        c.codcargo as codigo,
        c.nombrecargo as nombre,
        c.clasificacion,
        s.valor,
        s.id_nivel as escala,
        s.nombre as nivel_salarial,
        pa.nombrearea as dependencia,
        pt.cedulanit,
        CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
        THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
        ELSE t.razonsocial END AS nombre_tercero
        FROM planaccargos c
        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
        LEFT JOIN planestructura_terceros pt ON c.codcargo = pt.codcargo AND pt.estado = 'S'
        LEFT JOIN planacareas pa ON pa.codarea = c.dependencia
        LEFT JOIN terceros t ON t.cedulanit = pt.cedulanit
        WHERE (CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strBuscar%'
        OR c.nombrecargo LIKE '$strBuscar%' OR c.codcargo LIKE '$strBuscar%' OR pt.cedulanit LIKE '$strBuscar%')
        ORDER BY c.codcargo DESC $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM planaccargos c
        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
        LEFT JOIN planestructura_terceros pt ON c.codcargo = pt.codcargo AND pt.estado = 'S'
        LEFT JOIN planacareas pa ON pa.codarea = c.dependencia
        LEFT JOIN terceros t ON t.cedulanit = pt.cedulanit
        WHERE CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strBuscar%'
        OR c.nombrecargo LIKE '$strBuscar%' OR c.codcargo LIKE '$strBuscar%' OR pt.cedulanit LIKE '$strBuscar%'";

        $request = $con->select_all($sql);
        $totalRecords = $con->select($sqlTotal)['total'];
        if(!empty($request)){
            //Seleccionar requisitos
            $sql = "SELECT * FROM hum_caracterizacion_funciones ORDER BY orden";
            $arrFunciones = $con->select_all($sql);
            $arrData = [];
            if(!empty($arrFunciones)){
                $total = count(is_countable($arrFunciones) ? $arrFunciones : (array) $arrFunciones);
                for ($i=0; $i < $total ; $i++) {
                    $e = $arrFunciones[$i];
                    $idFuncion = $e['id'];
                    $sqlTipos = "SELECT * FROM hum_caracterizacion_tipo WHERE funcion_id = $idFuncion ORDER BY orden ";
                    $arrTipos = $con->select_all($sqlTipos);
                    if(!empty($arrTipos)){
                        $totalTipos = count(is_countable($arrTipos) ? $arrTipos : (array) $arrTipos);
                        for ($j=0; $j < $totalTipos ; $j++) {
                            $idTipo = $arrTipos[$j]['id'];
                            $sqlRequisitos = "SELECT * FROM hum_caracterizacion_requisito WHERE tipo_id = $idTipo";
                            $arrRequisitos = $con->select_all($sqlRequisitos);
                            $totalRequisitos = count(is_countable($arrRequisitos) ? $arrRequisitos : (array) $arrRequisitos);
                            for ($k=0; $k < $totalRequisitos ; $k++) {
                                $arrRequisitos[$k]['is_checked'] = 0;
                            }
                            $arrTipos[$j]['requisitos'] = $arrRequisitos;
                            $arrTipos[$j]['is_checked'] = 1;
                        }
                        $arrTipos = array_values(is_array($arrTipos) ? array_filter($arrTipos,fn($e) => !empty($e['requisitos'])) : []);
                        $arrFunciones[$i]['tipos'] = $arrTipos;
                        $arrFunciones[$i]['is_checked'] = 0;
                        array_push($arrData,$arrFunciones[$i]);
                    }
                }
            }
            $dataRequisitos = $arrData;
            $totalCargos = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $totalCargos ; $i++) {
                $id = $request[$i]['codigo'];
                $sql = "SELECT hf.id as funciones_id, ht.id as tipo_id, hr.id as requisito_id
                FROM planaccargos_requisitos pr
                INNER JOIN hum_caracterizacion_requisito hr ON hr.id = pr.requisito_id
                INNER JOIN hum_caracterizacion_tipo ht ON ht.id = hr.tipo_id
                INNER JOIN hum_caracterizacion_funciones hf ON hf.id = ht.funcion_id
                WHERE hr.estado = 'S' AND ht.estado = 'S' AND hf.estado = 'S' AND pr.cargo_id = $id";
                $arrCargoRequisitos = $con->select_all($sql);
                if(!empty($arrCargoRequisitos)){
                    for ($j=0; $j < count($dataRequisitos) ; $j++) {
                        $areas = $dataRequisitos[$j];
                        $tipos = $areas['tipos'];
                        for ($k=0; $k < count(is_countable($tipos) ? $tipos : (array) $tipos) ; $k++) {
                            $tipo = $tipos[$k];
                            $requisitos = $tipo['requisitos'];
                            for ($l=0; $l < count(is_countable($requisitos) ? $requisitos : (array) $requisitos)  ; $l++) {
                                $requisito = $requisitos[$l];
                                $cargoReq = is_array($arrCargoRequisitos) ? array_filter($arrCargoRequisitos,fn($e) => $requisito['id'] == $e['requisito_id'] && $tipo['id'] == $e['tipo_id']
                                && $areas['id'] == $e['funciones_id']) : [];
                                $requisito['is_checked'] = !empty($cargoReq) ? 1 : 0;
                                $requisito['checked'] =1;
                                $requisitos[$l] = $requisito;
                            }
                            $tipos[$k]['requisitos'] = $requisitos;
                            $tipos[$k]['is_checked'] = !empty(is_array($requisitos) ? array_filter($requisitos,fn($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                        }
                        $dataRequisitos[$j]['tipos'] = $tipos;
                        $dataRequisitos[$j]['is_checked'] = !empty(is_array($tipos) ? array_filter($tipos,fn($e) => $e['is_checked'] == 1) : []) ? 1 : 0;
                    }
                }
                $request[$i]['requisitos'] = $dataRequisitos;
            }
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

    function getPaginacionContratos(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strCodigo,string $strTercero,string $strTipoContrato){
        $con = getConexion();
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        if($strCodigo != ""){
            $strCodigo = " AND cab.id = '$strCodigo'";
        }
        if($strTercero != ""){
            $strTercero = " AND cab.tercero = '$strTercero'";
        }
        if($strTipoContrato != ""){
            $strTipoContrato = " AND cab.tipo = '$strTipoContrato'";
        }
        $sql = "SELECT
        cab.id,
        cab.tercero,
        cab.tipo,
        cab.periodo,
        DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
        DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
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
        ELSE t.razonsocial END AS nombre_tercero,
        b.nombre as nombre_banco,
        p.nombre as nombre_periodo,
        t.direccion,
        t.tipodoc
        FROM hum_contratos cab
        LEFT JOIN terceros t ON cab.tercero = t.cedulanit
        LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
        LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
        LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
        WHERE (CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strBuscar%' OR c.nombrecargo LIKE '$strBuscar%')
        $strCodigo $strTercero
        ORDER BY cab.id DESC $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM hum_contratos cab
        LEFT JOIN terceros t ON cab.tercero = t.cedulanit
        LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
        LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
        LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
        LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
        WHERE (CONCAT(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial,t.cedulanit) LIKE '%$strBuscar%' OR c.nombrecargo LIKE '$strBuscar%')
        $strCodigo $strTercero
        ORDER BY cab.id";

        $request = $con->select_all($sql);
        $totalRecords = $con->select($sqlTotal)['total'];
        if(!empty($request)){
            $arrTipoContrato = [
                1=>"INDEFINIDO",
                2=>"FIJO",
                3=>"OBRA O LABOR",
                4=>"APRENDIZ",
            ];
            $total = count(is_countable($request) ? $request : (array) $request);
            for ($i=0; $i < $total ; $i++) {
                $contrato = $request[$i];
                $sql = "SELECT vinculacion,ptto_salario,ptto_pago,ptto_para 
                FROM hum_contratos_ptto 
                WHERE contrato_id = {$contrato['id']}
                ORDER BY id DESC limit 1";
                $ptto = $con->select($sql);
                if($contrato['estado'] =="RENOVADO"){
                    $idContrato = $contrato['id'];
                    $sqlRev = "SELECT
                    cab.id,
                    cab.tercero,
                    cab.tipo,
                    cab.periodo,
                    DATE_FORMAT(cab.fecha_inicial,'%d/%m/%Y') as fecha_inicial,
                    DATE_FORMAT(cab.fecha_final,'%d/%m/%Y') as fecha_final,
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
                    ELSE t.razonsocial END AS nombre_tercero,
                    b.nombre as nombre_banco,
                    p.nombre as nombre_periodo,
                    t.direccion,
                    t.tipodoc
                    FROM hum_contratos_renovacion cab
                    LEFT JOIN terceros t ON cab.tercero = t.cedulanit
                    LEFT JOIN planaccargos c ON cab.cargo_id = c.codcargo
                    LEFT JOIN humnivelsalarial s ON s.id_nivel=c.clasificacion
                    LEFT JOIN humperiodos p ON cab.periodo = p.id_periodo
                    LEFT JOIN hum_bancosfun b ON cab.banco = b.codigo
                    LEFT JOIN hum_contratos_novedades nov ON nov.id = cab.novedad_id
                    WHERE nov.contrato_id = $idContrato
                    AND cab.fecha_inicial = (SELECT max(re.fecha_inicial) FROM hum_contratos_renovacion re WHERE re.novedad_id = cab.novedad_id)
                    ORDER BY nov.id DESC";
                    $arrRev = $con->select($sqlRev);
                    $request[$i]['fecha_inicial'] = $arrRev['fecha_inicial'];
                    $request[$i]['fecha_final'] = $arrRev['fecha_final'];
                    $request[$i]['salario'] = $arrRev['salario'];
                    $request[$i]['nombre_cargo'] = $arrRev['nombre_cargo'];
                    $request[$i]['nombre_periodo'] = $arrRev['nombre_periodo'];
                    $request[$i]['tipo'] = $arrRev['tipo'];

                }
                if($request[$i]['tipo'] == 2 ){
                    $request[$i]['automatico'] = $request[$i]['automatico'] == 1 ? "Si" : "No";
                }else{
                    $request[$i]['automatico'] = "N/A";
                }
                $request[$i]['fecha_final'] = $request[$i]['tipo'] == 1 ? "N/A" : $request[$i]['fecha_final'];
                $request[$i]['tipo'] = $arrTipoContrato[$request[$i]['tipo']];
                $request[$i]['estado'] = strtolower(($request[$i]['estado']));
                $request[$i]['ptto'] = $ptto;
            }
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

    function getPaginacionRubros(string $intPaginas,string $intPaginaNow,string $strBuscar,string $strSector,string $strPrograma,string $strProducto,$strIndicador="",$strFuente=""){
        $intVigencia = date_create()->format('Y');
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT DISTINCT
            cp.id,
            cp.codigo,
            cp.vigencia as vigencia_proyecto,
            cp.nombre,
            pro.indicador,
            pro.sector,
            pro.programa,
            pro.producto,
            sec.nombre as nombre_sector,
            cpro.nombre as nombre_programa,
            p.producto as nombre_producto,
            cpp.id_fuente as fuente,
            secp.id_seccion_presupuestal as seccion,
            secp.nombre as nombre_seccion,
            cpp.vigencia_gasto as vigencia,
            cpp.medio_pago as pago
            FROM ccpproyectospresupuesto cp
            LEFT JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
            INNER JOIN ccpproyectospresupuesto_productos pro ON pro.codproyecto = cp.id
            INNER JOIN ccpetsectores sec ON pro.sector = sec.codigo
            INNER JOIN ccpetprogramas cpro ON cpro.codigo = pro.programa
            INNER JOIN ccpetproductos p ON p.cod_producto = pro.producto AND pro.indicador = p.codigo_indicador
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cp.idunidadej
            WHERE cp.estado = 'S' AND cp.vigencia =$intVigencia AND pro.sector LIKE '$strSector%'
            AND pro.programa LIKE '$strPrograma%' AND pro.producto LIKE '$strProducto%'
            AND pro.indicador LIKE '$strIndicador%' AND cpp.id_fuente LIKE '$strFuente%'
            AND (cp.codigo LIKE '$strBuscar%' OR cp.nombre LIKE '$strBuscar%')
            ORDER BY cpp.id";
        $request = $con->select_all($sql);
        // Proyectos inversion con traslados
        $total = count(is_countable($request) ? $request : (array) $request);
        for ($i=0; $i < $total ; $i++) {
            $element = $request[$i];
            $sql="SELECT bpim,programatico,fuente,codigo_vigenciag,medio_pago FROM ccpet_traslados WHERE bpim = '$element[codigo]' AND programatico = '$element[indicador]' AND vigencia = $intVigencia";
            $arrTraslado = $con->select_all($sql);
            foreach ($arrTraslado as $det) {
                if($element['codigo']==$det['bpim'] && $element['indicador']==$det['programatico']){
                    $arrExiste = is_array($request) ? array_filter($request,fn($e) => $det['bpim']==$e['codigo'] && $det['programatico'] == $e['indicador'] && $det['fuente'] == $e['fuente']) : [];
                    if(empty($arrExiste)){
                        $arrNuevoRubro = $element;
                        $arrNuevoRubro['fuente'] = $det['fuente'];
                        $arrNuevoRubro['vigencia'] = $det['codigo_vigenciag'];
                        $arrNuevoRubro['pago'] = $det['medio_pago'];
                        array_push($request,$arrNuevoRubro);
                    }
                }
            }
        }
        // Proyectos inversion con adición
        $total = count(is_countable($request) ? $request : (array) $request);
        for ($i=0; $i < $total ; $i++) {
            $element = $request[$i];
            $sql="SELECT bpim,programatico,fuente,codigo_vigenciag,medio_pago FROM ccpet_adiciones WHERE bpim = '$element[codigo]' AND programatico = '$element[indicador]' AND vigencia = $intVigencia";
            $arrTraslado = $con->select_all($sql);
            foreach ($arrTraslado as $det) {
                if($element['codigo']==$det['bpim'] && $element['indicador']==$det['programatico']){
                    $arrExiste = is_array($request) ? array_filter($request,fn($e) => $det['bpim']==$e['codigo'] && $det['programatico'] == $e['indicador'] && $det['fuente'] == $e['fuente']) : [];
                    if(empty($arrExiste)){
                        $arrNuevoRubro = $element;
                        $arrNuevoRubro['fuente'] = $det['fuente'];
                        $arrNuevoRubro['vigencia'] = $det['codigo_vigenciag'];
                        $arrNuevoRubro['pago'] = $det['medio_pago'];
                        array_push($request,$arrNuevoRubro);
                    }
                }
            }
        }

        $arrProyectos = $request;
        $arrProCreados = [];
        $totalProyectos = count(is_countable($arrProyectos) ? $arrProyectos : (array) $arrProyectos);
        if($totalProyectos > 0){
            for ($i=0; $i < $totalProyectos; $i++) {
                $element = $arrProyectos[$i];
                $arrProyectos[$i]['is_saved'] = 0;
                if($arrProyectos[$i]['fuente'] != ""){
                    $arrFuente = $con->select("SELECT codigo_fuente as codigo, nombre FROM ccpet_fuentes_cuipo WHERE version = '1' AND codigo_fuente = '$element[fuente]'");
                    $arrVigencia = $con->select("SELECT codigo,nombre FROM ccpet_vigenciadelgasto WHERE version = (SELECT MAX(version) FROM ccpet_vigenciadelgasto) AND codigo = '$element[vigencia]'");
                    $arrProyectos[$i]['nombre_fuente'] = $arrFuente['nombre'];
                    $arrProyectos[$i]['nombre_vigencia'] = $arrVigencia['nombre'];
                    $arrProyectos[$i]['is_saved'] = 1;
                    $arrProyectos[$i]['rubro'].=$arrProyectos[$i]['indicador']."-".$arrProyectos[$i]['codigo']."-";
                    $arrProyectos[$i]['rubro'].=$arrProyectos[$i]['fuente']."-".$arrProyectos[$i]['seccion']."-".$arrProyectos[$i]['vigencia']."-".$arrProyectos[$i]['pago'];
                }
            }
            $arrProCreados = array_values(is_array($arrProyectos) ? array_filter($arrProyectos,fn($e) => $e['fuente']!="") : []);
        }
        //dep($arrProCreados);exit;
        $arrSectores = $con->select_all('SELECT DISTINCT codigo, nombre FROM ccpetsectores');
        $arrProgramas = $con->select_all("SELECT DISTINCT codigo, nombre FROM ccpetprogramas WHERE SUBSTR(codigo,1,2) = '$strSector'");
        $arrProductos = $con->select_all("SELECT DISTINCT cod_producto as codigo, producto as nombre FROM ccpetproductos WHERE SUBSTR(cod_producto,1,4) = '$strPrograma'");
        $arrResponse = [
            "proyectos"=>$arrProCreados,
            "programas"=>$arrProgramas,
            "productos"=>$arrProductos,
            "sectores"=>$arrSectores,
        ];
        return ["data"=>$arrResponse];
    }

    function getPaginacionFuentes(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql="SELECT codigo_fuente as codigo, nombre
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

    function getPaginacionCuentasIngresosCCPET(string $intPaginas,string $intPaginaNow,string $strBuscar){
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

    function getPaginacionCuentasGastosCCPET(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $maxVersion = getVersionGastosCcpet();
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT codigo,nombre FROM cuentasccpet 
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

    function getPaginacionNominasAprobadas(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,string $strCodigo,string $strLiquidacion,$intTipoEgreso=""){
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
        $innerDesc ="";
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

        $con = getConexion();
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
            t.cedulanit as codigo,CASE WHEN t.razonsocial IS NULL OR t.razonsocial = ''
            THEN CONCAT(t.nombre1,' ',t.nombre2,' ',t.apellido1,' ',t.apellido2)
            ELSE t.razonsocial END AS nombre,
            cab.tipo_mov,
            hum.tipo
            FROM humnomina_aprobado cab
            INNER JOIN humnomina hum ON cab.id_nom = hum.id_nom
            $innerDesc
            LEFT JOIN terceros t ON cab.tercero = t.cedulanit
            WHERE cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $strLiquidacion $strCodigo $tipoEgreso
            AND cab.tipo_mov = '201' AND cab.estado ='S' 
            GROUP BY cab.id_aprob ORDER BY cab.id_aprob DESC";

        $request = $con->select_all($sql);
        $datos = [];
        $nit = configBasica()['nit'];
        foreach ($request as $det) {
            if($intTipoEgreso == 1){
                $sql = "SELECT 1
                FROM tesoegresosnomina eg
                INNER JOIN tesoegresosnomina_det det ON eg.id_orden = det.id_orden AND det.estado = 'S'
                WHERE eg.id_orden = $det[id] AND eg.estado = 'S'
                AND det.tipo NOT IN('SE','PE','DS','RE','FS','PR','SR','F')";
                $req = $con->select($sql);
                if(empty($req)){
                    $datos[] = $det;
                }
                
            }else if($intTipoEgreso == 2){
                $sql = "SELECT 1
                FROM tesoegresosnomina eg
                INNER JOIN tesoegresosnomina_det det ON eg.id_orden = det.id_orden AND det.estado = 'S'
                WHERE eg.id_orden = $det[id] AND eg.estado = 'S'
                AND det.tipo IN('SE','PE','DS','RE','FS','PR','SR','F')";
                $req = $con->select($sql);
                if(empty($req)){
                    $datos[] = $det;
                }
            }else{
                $sql = "SELECT des.tipo_retencion,ret.modo_pago
                FROM humnomina_aprobado cab
                INNER JOIN humnomina_det_desc des  ON des.id_nom = cab.id_nom
                INNER JOIN humretenempleados ret ON ret.id = des.id_descuento
                WHERE cab.id_nom = $det[nomina] AND des.estado = 'S' AND des.tipo_descuento = 'DE' AND des.tercero = '$det[codigo]' 
                GROUP BY des.tipo_retencion";
                $desc = $con->select_all($sql);
                if(!empty($desc)){
                    $flag = false;
                    foreach ($desc as $d) {
                        if($d['modo_pago'] =="CSF"){
                            $sql = "SELECT * FROM humvariablesretenciones cab
                            INNER JOIN tesoegresosnomina_det det ON  cab.beneficiario = det.tercero
                            INNER JOIN tesoegresosnomina eg ON det.id_orden = eg.id_orden
                            WHERE det.tercero = '$det[codigo]' AND det.id_orden = '$det[id]' AND eg.estado = 'S'";
                            $resp = $con->select($sql);
                            if(empty($resp)){
                                $flag = true;
                                break;
                            }
                        }else{
                            $sql = "SELECT * FROM tesoegresosnomina eg
                            INNER JOIN tesoegresosnomina_det det ON eg.id_orden = det.id_orden
                            WHERE eg.estado = 'S' AND det.tercero = '$nit'";
                            $resp = $con->select($sql);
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

        $request = $datos;
        $arrResponse = ["data"=>$request,"start_page"=>1,"limit_page"=>1,"total_pages"=>1];
        return $arrResponse;
    }

    function getPaginacionCuentasBancarias($intPaginas,$intPaginaNow,$strBuscar){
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

    function getPaginacionCdpContratos(string $intPaginas,string $intPaginaNow,string $strFechaInicial,string $strFechaFinal,int $intAreas,$strBuscar,string $strCdp) {
        $intVigencia = date_format(date_create("now"),'Y');
        $con = getConexion();
        $limit ="";
        $intAreas = $intAreas == 0 ? "" : $intAreas;
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        if($intAreas != ""){
            $intAreas = "AND det.area = '$intAreas'";
        }
        if($strCdp != ""){
            $strCdp = "AND cdp.consvigencia = '$strCdp'";
        }
        $sql = "SELECT cdp.consvigencia, cdp.fecha, cdp.objeto, cdp.valor,
        DATE_FORMAT(cdp.fecha,'%d/%m/%Y') as fecha,
        det.area,
        det.bpim,
        plan.nombrearea as nombre_area
        FROM ccpetcdp cdp
        LEFT JOIN ccpetcdp_detalle det ON det.consvigencia = cdp.consvigencia  AND det.vigencia = cdp.vigencia
        LEFT JOIN planacareas plan ON det.area = plan.codarea
        WHERE NOT EXISTS (
            SELECT 1
            FROM ccp_registro_contrato re
            WHERE re.cdp = cdp.consvigencia
            AND re.vigencia = cdp.vigencia
            AND re.estado != 'N'
        )
        AND cdp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cdp.tipo_mov = '201'
        AND (det.bpim LIKE '%$strBuscar%' OR cdp.objeto LIKE '%$strBuscar%') $intAreas $strCdp
        GROUP BY cdp.consvigencia ORDER BY cdp.consvigencia DESC $limit";

        $sqlTotal = "SELECT *
        FROM ccpetcdp cdp
        LEFT JOIN ccpetcdp_detalle det ON det.consvigencia = cdp.consvigencia  AND det.vigencia = cdp.vigencia
        LEFT JOIN planacareas plan ON det.area = plan.codarea
        WHERE NOT EXISTS (
            SELECT 1
            FROM ccp_registro_contrato re
            WHERE re.cdp = cdp.consvigencia
            AND re.vigencia = cdp.vigencia
            AND re.estado != 'N'
        )
        AND cdp.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cdp.tipo_mov = '201'
        AND (det.bpim LIKE '%$strBuscar%' OR cdp.objeto LIKE '%$strBuscar%') $intAreas $strCdp
        GROUP BY cdp.consvigencia ORDER BY cdp.consvigencia DESC";

        $request = $con->select_all($sql);
        $totalRecords = count(is_countable($legacyCountable = $con->select_all($sqlTotal)) ? $legacyCountable : (array) $legacyCountable);
        foreach ($request as &$data) {
            $data['valor_format'] = formatNum($data['valor']);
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
    
    function getPaginacionSectores(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT codigo, nombre 
        FROM ccpetsectores 
        WHERE version = (SELECT MAX(version) FROM ccpetsectores) AND (codigo LIKE '$strBuscar%' OR nombre LIKE '$strBuscar%') $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM ccpetsectores 
        WHERE version = (SELECT MAX(version) FROM ccpetsectores) AND (codigo LIKE '$strBuscar%' OR nombre LIKE '$strBuscar%')";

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

    function getPaginacionSectoresPlanIndicativo(string $intPaginas,string $intPaginaNow,string $strBuscar, int $pdtId = 0){
        $intPaginasNum = intval($intPaginas);
        $intPaginaActual = max(1, intval($intPaginaNow));
        $limit = "";
        $intInicio = ($intPaginaActual - 1) * $intPaginasNum;
        if($intPaginasNum > 0){
            $limit = " LIMIT $intInicio,$intPaginasNum";
        }

        $con = getConexion();
        $likeBuscar = $strBuscar . "%";
        $params = [$likeBuscar, $likeBuscar];
        $filtroPdt = "";
        if ($pdtId > 0) {
            $filtroPdt = " AND cab.pdt_id = ?";
            $params[] = $pdtId;
        }

        $sql = "SELECT se.codigo, se.nombre, cab.pdt_id
        FROM plan_indicativo_cab cab
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        WHERE cab.estado = 'S' AND (se.codigo LIKE ? OR se.nombre LIKE ?) {$filtroPdt}
        GROUP BY se.codigo, se.nombre, cab.pdt_id
        ORDER BY se.codigo ASC $limit";

        $sqlTotal = "SELECT COUNT(*) AS total FROM (
            SELECT se.codigo, cab.pdt_id
            FROM plan_indicativo_cab cab
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            WHERE cab.estado = 'S' AND (se.codigo LIKE ? OR se.nombre LIKE ?) {$filtroPdt}
            GROUP BY se.codigo, cab.pdt_id
        ) AS sub";

        $request = $con->select_all($sql, $params);
        $rowTotal = $con->select($sqlTotal, $params);
        $totalRecords = isset($rowTotal['total']) ? intval($rowTotal['total']) : 0;

        $totalPages = ($intPaginasNum > 0 && $totalRecords > 0) ? intval(ceil($totalRecords / $intPaginasNum)) : 1;
        $totalPages = $totalPages <= 0 ? 1 : $totalPages;

        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
        return ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
    }

    function getPaginacionProgramasPlanIndicativo(string $intPaginas,string $intPaginaNow,string $intSector,string $strBuscar, int $pdtId = 0){
        $intPaginasNum = intval($intPaginas);
        $intPaginaActual = max(1, intval($intPaginaNow));
        $limit = "";
        $intInicio = ($intPaginaActual - 1) * $intPaginasNum;

        if($intPaginasNum > 0){
            $limit = " LIMIT $intInicio,$intPaginasNum";
        }

        $con = getConexion();
        $likeBuscar = $strBuscar . "%";
        $params = [$intSector, $likeBuscar, $likeBuscar];
        $filtroPdt = "";
        if ($pdtId > 0) {
            $filtroPdt = " AND cab.pdt_id = ?";
            $params[] = $pdtId;
        }

        $sql = "SELECT pro.codigo,
        pro.nombre,
        CONCAT(pro.codigo,pro.codigo_subprograma) AS codigo_subprograma,
        pro.nombre_subprograma
        FROM plan_indicativo_cab cab
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        WHERE cab.estado = 'S' AND SUBSTR(pro.codigo,1,2) = ?
        AND (pro.codigo LIKE ? OR pro.nombre LIKE ?) {$filtroPdt}
        GROUP BY pro.codigo
        ORDER BY pro.codigo ASC $limit";

        $sqlTotal = "SELECT COUNT(DISTINCT pro.codigo) AS total
        FROM plan_indicativo_cab cab
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        WHERE cab.estado = 'S' AND SUBSTR(pro.codigo,1,2) = ?
        AND (pro.codigo LIKE ? OR pro.nombre LIKE ?) {$filtroPdt}";

        $request = $con->select_all($sql, $params);
        $rowTotal = $con->select($sqlTotal, $params);
        $totalRecords = isset($rowTotal['total']) ? intval($rowTotal['total']) : 0;

        $totalPages = ($intPaginasNum > 0 && $totalRecords > 0) ? intval(ceil($totalRecords / $intPaginasNum)) : 1;
        $totalPages = $totalPages <= 0 ? 1 : $totalPages;

        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
        return ["data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages];
    }

    function getPaginacionProductosPlanIndicativo(string $intPaginas,string $intPaginaNow,string $strPrograma,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT pro.cod_producto as codigo, pro.producto as nombre,pro.descripcion,pro.unidad_medida, cab.pdt_id 
        FROM ccpetproductos pro
        INNER JOIN plan_indicativo_det_indicadores det ON SUBSTR(det.codigo,1,7) = pro.cod_producto
        INNER JOIN plan_indicativo_cab cab ON cab.id = det.plan_id 
        WHERE SUBSTR(pro.cod_producto,1,4) LIKE '$strPrograma%' AND (pro.cod_producto LIKE '$strBuscar%' OR pro.producto LIKE '$strBuscar%') 
        GROUP BY pro.cod_producto $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM ccpetproductos pro
        INNER JOIN plan_indicativo_det_indicadores det ON SUBSTR(det.codigo,1,7) = pro.cod_producto
        INNER JOIN plan_indicativo_cab cab ON cab.id = det.plan_id 
        WHERE SUBSTR(cod_producto,1,4) LIKE '$strPrograma%' AND (cod_producto LIKE '$strBuscar%' OR producto LIKE '$strBuscar%') 
        GROUP BY cod_producto";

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

    function getPaginacionProgramas(string $intPaginas,string $intPaginaNow,string $intSector,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT codigo, nombre,CONCAT(codigo,codigo_subprograma) AS codigo_subprograma,nombre_subprograma 
        FROM ccpetprogramas 
        WHERE version = (SELECT MAX(version) FROM ccpetprogramas) AND SUBSTR(codigo,1,2) = $intSector AND
        (codigo LIKE '$strBuscar%' OR nombre LIKE '$strBuscar%' OR CONCAT(codigo,codigo_subprograma) LIKE '$strBuscar%' OR nombre_subprograma LIKE '$strBuscar%') $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM ccpetprogramas 
        WHERE version = (SELECT MAX(version) FROM ccpetprogramas) AND SUBSTR(codigo,1,2) = $intSector AND
        (codigo LIKE '$strBuscar%' OR nombre LIKE '$strBuscar%' OR CONCAT(codigo,codigo_subprograma) LIKE '$strBuscar%' OR nombre_subprograma LIKE '$strBuscar%')";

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

    function getPaginacionProductos(string $intPaginas,string $intPaginaNow,string $strPrograma,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT cod_producto as codigo, producto as nombre,descripcion,unidad_medida 
        FROM ccpetproductos 
        WHERE SUBSTR(cod_producto,1,4) LIKE '$strPrograma%' AND (cod_producto LIKE '$strBuscar%' OR producto LIKE '$strBuscar%') 
        GROUP BY cod_producto $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM ccpetproductos 
        WHERE SUBSTR(cod_producto,1,4) LIKE '$strPrograma%' AND (cod_producto LIKE '$strBuscar%' OR producto LIKE '$strBuscar%') 
        GROUP BY cod_producto";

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

    function getPaginacionIndicadores(string $intPaginas,string $intPaginaNow,string $strProducto,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = getConexion();
        $sql = "SELECT codigo_indicador as codigo, indicador_producto as nombre,unidad_medida 
        FROM ccpetproductos 
        WHERE SUBSTR(cod_producto,1,7) LIKE '$strProducto%' AND (codigo_indicador LIKE '$strBuscar%' OR indicador_producto LIKE '$strBuscar%') 
        GROUP BY codigo_indicador $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM ccpetproductos 
        WHERE SUBSTR(cod_producto,1,7) LIKE '$strProducto%' AND (codigo_indicador LIKE '$strBuscar%' OR indicador_producto LIKE '$strBuscar%') 
        GROUP BY codigo_indicador";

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

    function getPaginacionBancoProyectos($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strBpin,$intInscrito=false,$intPtto=true, int $intProyectoId = 0){
        $intPaginasNum = intval($intPaginas);
        $intPaginaActual = max(1, intval($intPaginaNow));
        $limit = "";
        $intInicio = ($intPaginaActual - 1) * $intPaginasNum;

        if($intPaginasNum > 0){
            $limit = " LIMIT $intInicio,$intPaginasNum";
        }

        $con = getConexion();
        $whereParts = [];
        $params = [];

        if ($intProyectoId > 0) {
            $whereParts[] = "cab.id = ?";
            $params[] = $intProyectoId;
        } else {
            $whereParts[] = "cab.sector LIKE ?";
            $params[] = $strSector . "%";
            $whereParts[] = "cab.programa LIKE ?";
            $params[] = $strPrograma . "%";
            $whereParts[] = "cab.bpin LIKE ?";
            $params[] = $strBpin . "%";
            $whereParts[] = $intInscrito ? "cab.inscrito = 1" : "cab.inscrito != 1";
        }
        $whereSql = implode(" AND ", $whereParts);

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
        pg.vigencia_final,
        ar.nombrearea as responsable
        FROM plan_banco_proyectos cab 
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
        LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
        LEFT JOIN planacareas ar ON ar.codarea = cab.responsable
        WHERE $whereSql
        GROUP BY cab.id
        ORDER BY cab.id DESC $limit";

        $sqlTotal = "SELECT COUNT(DISTINCT cab.id) AS total
        FROM plan_banco_proyectos cab 
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        WHERE $whereSql";

        $request = $con->select_all($sql, $params);
        $version = getVersionFuentesCcpet();
        foreach ($request as &$data) {
            $arrPeriodos = [];
            $vigenciaInicial = intval($data['vigencia_inicial']);
            $vigenciaFinal = intval($data['vigencia_final']);
            for ($i = $vigenciaInicial; $i <= $vigenciaFinal; $i++) {
                $arrPeriodos[] = $i;
            }

            $totalFuentes = 0;
            $strBpinRow = $data['bpin'];
            $intVigencia = $data['vigencia'];
            $intId = intval($data['id']);
            $intPlan = intval($data['plan']);
            $strSectorRow = $data['sector'];
            $strProgramaRow = $data['programa'];
            $strDependencia = $data['dependencia'];
            $arrIndicadores = getIndicadores($strProgramaRow, $intPlan);
            $arrRubros = [];
            $arrEstadoPtto = [];

            if($intPtto){
                $arrEstadoPtto = getPttoEstadoRubro([
                    "tipo_presupuesto" => 3,
                    "bpin" => $strBpinRow,
                    "dependencia" => $strDependencia,
                    "vigencia" => $intVigencia,
                    "medio_pago"=>"CSF"
                ]);
            }

            $sql = "SELECT pe.id,pe.nombre 
            FROM plan_indicativo_cab cab
            INNER JOIN plan_indicativo_det_lineas li ON li.plan_id = cab.id
            INNER JOIN plan_eje_estrategico pe ON cab.pdt_id = pe.pdt_id AND li.linea_id = pe.id 
            WHERE cab.pdt_id = ? AND cab.programa = ? AND cab.sector = ? AND cab.estado = 'S'";
            $arrLineas = $con->select_all($sql, [$intPlan, $strProgramaRow, $strSectorRow]);

            foreach ($arrIndicadores as &$indicador) {
                $indicador['proyecto_id'] = $intId;
                $metas = $indicador['metas'];
                $sqlActividades = "SELECT id as codigo, descripcion, indicador
                FROM plan_banco_proyectos_det_actividades
                WHERE banco_proyecto_id = ? AND indicador = ?";

                $arrActividades = $con->select_all($sqlActividades, [$intId, $indicador['codigo']]);
                $strActividades = "";

                if(!empty($arrActividades)){
                    $strActividades = implode(", ", array_column($arrActividades, "descripcion"));
                }

                foreach ($metas as &$meta) {
                    $sql = "SELECT det.fuente as codigo, f.nombre, det.valor, det.indicador, det.meta, det.medio_pago, det.vigencia
                    FROM plan_banco_proyectos_det det
                    INNER JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                    WHERE det.banco_proyecto_id = ? AND f.version = ?
                    AND det.indicador = ? AND det.meta = ?";
                    $arrFuentes = $con->select_all($sql, [$intId, $version, $indicador['codigo'], $meta['codigo']]);
                    $total = 0;

                    foreach ($arrFuentes as &$fuente) { 
                        $total += floatval($fuente['valor']); 
                        $fuente['proyecto_id'] = $intId;
                        array_push($arrRubros, [
                            "codigo" => $fuente['codigo'],
                            "nombre" => $fuente['nombre'],
                            "indicador" => $indicador['codigo'],
                            "codigo_meta" => $meta['codigo'],
                            "nombre_meta" => $meta['nombre'],
                            "codigo_indicador" => $indicador['codigo'],
                            "nombre_indicador" => $indicador['nombre'],
                            "codigo_producto" => $indicador['producto']['codigo'],
                            "nombre_producto" => $indicador['producto']['nombre'],
                            "valor" => $fuente['valor'],
                            "medio_pago" => $fuente['medio_pago'],
                            "vigencia" => $fuente['vigencia'],
                            "actividades" => $strActividades,
                        ]);
                    }
                    unset($fuente);
                    $meta['fuentes'] = $arrFuentes;
                    $meta['valor_total'] = $total;
                    $meta['proyecto_id'] = $intId;
                    $totalFuentes += $total;
                }
                unset($meta);

                $indicador['metas'] = $metas;
                $indicador['actividades'] = $arrActividades;
            }
            unset($indicador);

            $data['indicadores'] = $arrIndicadores;
            $data['rubros'] = $arrRubros;
            $data['lineas'] = $arrLineas;
            $data['estado_ptto'] = $arrEstadoPtto;
            $data['lineas_nombre'] = implode(", ", array_column($arrLineas, "nombre"));
            $data['valor_proyecto'] = $totalFuentes;
            $data['periodos'] = $arrPeriodos;
        }
        unset($data);

        $rowTotal = $con->select($sqlTotal, $params);
        $totalRecords = isset($rowTotal['total']) ? intval($rowTotal['total']) : 0;

        $totalPages = ($intPaginasNum > 0 && $totalRecords > 0) ? intval(ceil($totalRecords / $intPaginasNum)) : 1;
        $totalPages = $totalPages <= 0 ? 1 : $totalPages;
        
        $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
        return [
            "data" => $request,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "programas" => getProgramasBancoProyectos($strSector)
        ];
    }

    function getPaginacionProyectosBpin($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar){
        $intVigencia = getVigenciaActual();
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;

        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        if($strSector!=""){
            $strSector = " AND SUBSTR(cpp.indicador_producto,1,2) = '$strSector'";
        }

        if($strPrograma!=""){
            $strPrograma = " AND SUBSTR(cpp.indicador_producto,1,4) = '$strPrograma'";
        }

        if($strProducto!=""){
            $strProducto = " AND SUBSTR(cpp.indicador_producto,1,7) = '$strProducto'";
        }

        $con = getConexion();
        $sql = "SELECT DISTINCT
        cp.id,
        cp.codigo,
        cp.vigencia as vigencia_proyecto,
        cp.nombre,
        cpp.indicador_producto as indicador,
        cpp.id_fuente as fuente,
        secp.id_seccion_presupuestal as seccion,
        secp.nombre as nombre_seccion,
        cpp.vigencia_gasto as vigencia,
        cpp.medio_pago as pago,
        cpp.metas as meta
        FROM ccpproyectospresupuesto cp
        INNER JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
        INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cp.idunidadej
        WHERE cp.estado = 'S' AND (cp.codigo LIKE '$strBuscar%' OR cp.nombre LIKE '$strBuscar%') 
        AND cp.vigencia = $intVigencia $strSector $strPrograma $strProducto
        ORDER BY cpp.id DESC $limit";

        $sqlTotal = "SELECT DISTINCT count(*) as total
        FROM ccpproyectospresupuesto cp
        INNER JOIN ccpproyectospresupuesto_presupuesto cpp ON cpp.codproyecto = cp.id
        INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cp.idunidadej
        WHERE cp.estado = 'S' AND (cp.codigo LIKE '$strBuscar%' OR cp.nombre LIKE '$strBuscar%') 
        AND cp.vigencia =$intVigencia $strSector $strPrograma $strProducto";

        $request = $con->select_all($sql);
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

            $arrPtto = getPttoEstadoRubro([
                "tipo_presupuesto" => 3,
                "bpin" => $strBpin,
                "dependencia" => $strDependencia,
                "indicador"=>$strIndicador,
                "vigencia" => $intVigencia,
                "medio_pago"=>$strMedioPago,
                "fuente"=>$strFuente,
                "meta"=>$strMeta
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

    function getPaginacionUsuarios($intPaginas,$intPaginaNow,$strBuscar){
        $condicion ="";
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;

        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        if($_SESSION['id'] != 1){
            $condicion = "AND u.id_usu != 1";
        }

        $sql = "SELECT u.id_usu as id,
        u.nom_usu as nombre,
        u.usu_usu as usuario,
        u.cc_usu as documento,
        u.est_usu as estado, 
        u.foto_usu as img,
        r.nom_rol as perfil,
        c.nombrecargo as cargo 
        FROM usuarios u
        INNER JOIN roles r ON r.id_rol = u.id_rol
        LEFT JOIN planestructura_terceros pt ON pt.cedulanit = u.cc_usu
        LEFT JOIN planaccargos c ON pt.codcargo = c.codcargo
        WHERE u.est_usu = 1 AND (u.nom_usu LIKE '$strBuscar%' OR r.nom_rol LIKE '$strBuscar%' 
        OR u.cc_usu LIKE '$strBuscar%' OR u.usu_usu LIKE '$strBuscar%') $condicion
        GROUP BY u.id_usu ORDER BY u.id_usu DESC $limit";

        $sqlTotal = "SELECT count(*) as total FROM usuarios u
        INNER JOIN  roles r ON r.id_rol = u.id_rol
        LEFT JOIN planestructura_terceros pt ON pt.cedulanit = u.cc_usu
        LEFT JOIN planaccargos c ON pt.codcargo = c.codcargo
        WHERE u.est_usu = 1 AND (u.nom_usu LIKE '$strBuscar%' OR r.nom_rol LIKE '$strBuscar%' 
        OR u.cc_usu LIKE '$strBuscar%' OR u.usu_usu LIKE '$strBuscar%') $condicion
        GROUP BY u.id_usu ORDER BY u.id_usu";

        $con = getConexion();

        $request = $con->select_all($sql);
        $totalRecords = $con->select($sqlTotal)['total'];

        array_push($request, [
            "id" => '0',
            "nombre" => "BENEFICIARIO",
            "usuario" => "BENEFICIARIO",
            "documento" => "0000",
            "estado" => "S",
            "img" => "",
            "perfil" => "BENEFICIARIO",
            "cargo" => "BENEFICIARIO"
        ]);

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

    function getPaginacionVariablesPagoNomina($intPaginas,$intPaginaNow,$strBuscar,$strCodigo){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;

        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }

        $condiciones = ["estado = 'S'"];

        if (!empty($strBuscar)) {
            $condiciones[] = "nombre LIKE '$strBuscar%'";
        }
        if (!empty($strCodigo)) {
            $condiciones[] = "codigo LIKE '$strCodigo%'";
        }

        $where = implode(' AND ', $condiciones);

        $sql = "SELECT codigo,
        nombre,
        estado 
        FROM ccpethumvariables
        WHERE $where
        ORDER BY codigo ASC $limit";

        $sqlTotal = "SELECT count(*) as total 
        FROM ccpethumvariables
        WHERE $where
        ORDER BY codigo ASC";

        $con = new Mysql();

        $request = $con->select_all($sql);
        $totalRecords = $con->select($sqlTotal)['total'];

        array_unshift($request, [
            "codigo" => "00",
            "nombre" => "TODOS",
            "estado" => "S"   // o "s" si tu BD usa minúscula
        ]);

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
?>
