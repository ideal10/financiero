<?php
    require_once BASE_URL.'/Librerias/core/Helpers.php';
    function getPaginacionTerceros(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = new Mysql();
        $sql = "SELECT *, CASE WHEN razonsocial IS NULL OR razonsocial = ''
        THEN CONCAT(nombre1,' ',nombre2,' ',apellido1,' ',apellido2)
        ELSE razonsocial END AS nombre
        FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%' $limit";

        $sqlTotal = "SELECT count(*) as total
        FROM terceros WHERE  CONCAT_WS(' ', nombre1, nombre2, apellido1, apellido2, razonsocial,cedulanit) LIKE '%$strBuscar%'";
        $totalRecords = $con->select($sqlTotal)['total'];
        $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;
        $request = $con->select_all($sql);

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
        $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
        return $arrResponse;
    }
    function getPaginacionPlacas(string $intPaginas,string $intPaginaNow,string $strBuscar){
        $limit ="";
        $intInicio = ($intPaginaNow-1)*$intPaginas;
        if($intPaginas != 0){
            $limit = " LIMIT $intInicio,$intPaginas";
        }
        $con = new Mysql();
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
            au.cantidad_pasajeros as pasajeros,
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
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            $request = $con->select_all($sql);
            $total = count($request);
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
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
            return $arrResponse;
    }
?>
