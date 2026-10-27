<?php
    class ClasificadoresGastosModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        

        public function selectCuentasGastos($tipo = ""){

            if($tipo == "funcionamiento"){
                $arrCuentas = $this->selectCuentasGastosCcpet();
            } else if($tipo == "inversion"){
                $arrCuentas = $this->selectCuentasGastosInversion();
            } else {
                $arrCuentas = $this->selectCuentasGastosCcpet();
                $arrInversion = $this->selectCuentasGastosInversion();

                foreach($arrInversion as $data){
                    array_push($arrCuentas, $data);
                }
            }

            return $arrCuentas;
        }

        public function selectCuentasGastosCcpet(){

            $version = getVersionGastosCcpet();

            $sql = "SELECT codigo, nombre, padre, nivel, tipo
                    FROM cuentasccpet
                    WHERE version = $version";

            return $this->select_all($sql);
        }

        public function selectCuentasGastosInversion(){

            $con = getConexion();

            $sql = "SELECT codigo, nombre
                    FROM ccpetsectores
                    WHERE version = (SELECT MAX(version) FROM ccpetsectores)";
            $arrSectores = $con->select_all($sql);

            $sql = "SELECT codigo, nombre, codigo_subprograma, nombre_subprograma
                    FROM ccpetprogramas
                    WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
            $arrProgramas = $con->select_all($sql);

            $sql = "SELECT cod_producto AS codigo, producto AS nombre
                    FROM ccpetproductos
                    WHERE version = (SELECT MAX(version) FROM ccpetproductos)
                    GROUP BY cod_producto";
            $arrProductos = $con->select_all($sql);

            $sql = "SELECT cod_producto, codigo_indicador AS codigo,
                        indicador_producto AS nombre
                    FROM ccpetproductos
                    WHERE version = (SELECT MAX(version) FROM ccpetproductos)
                    GROUP BY codigo_indicador";
            $arrProgramatico = $con->select_all($sql);

            $arrCuentas = [];

            foreach($arrSectores as $sector){

                $arrCuentas[] = [
                    "codigo" => $sector['codigo'],
                    "cuenta" => $sector['codigo'],
                    "nombre" => $sector['nombre'],
                    "tipo_inversion" => "sector",
                    "tipo" => "A"
                ];

                $totalSector = strlen($sector['codigo']);

                $programas = array_filter($arrProgramas, function($e) use($sector, $totalSector){
                    return $sector['codigo'] == substr($e['codigo'], 0, $totalSector);
                });

                foreach($programas as $programa){

                    $codPrograma = formatCodigo($programa['codigo'], [2,2]);

                    $codSubprograma = formatCodigo(
                        $programa['codigo'].$programa['codigo_subprograma'],
                        [2,2,4]
                    );

                    $arrCuentas[] = [
                        "codigo" => $programa['codigo'],
                        "cuenta" => $codPrograma,
                        "nombre" => $programa['nombre'],
                        "tipo_inversion" => "programa",
                        "tipo" => "A"
                    ];

                    $arrCuentas[] = [
                        "codigo" => $programa['codigo'].$programa['codigo_subprograma'],
                        "cuenta" => $codSubprograma,
                        "nombre" => $programa['nombre_subprograma'],
                        "tipo_inversion" => "subprograma",
                        "tipo" => "A"
                    ];

                    $totalPrograma = strlen($programa['codigo']);

                    $productos = array_filter($arrProductos, function($e) use($programa, $totalPrograma){
                        return $programa['codigo'] == substr($e['codigo'], 0, $totalPrograma);
                    });

                    foreach($productos as $producto){

                        $codProducto = formatCodigo(
                            $programa['codigo'].$programa['codigo_subprograma'].substr($producto['codigo'], 4, 3),
                            [2,2,4,3]
                        );

                        $arrCuentas[] = [
                            "codigo" => $producto['codigo'],
                            "cuenta" => $codProducto,
                            "nombre" => $producto['nombre'],
                            "tipo_inversion" => "producto",
                            "tipo" => "A"
                        ];

                        $totalProducto = strlen($producto['codigo']);

                        $programaticos = array_filter($arrProgramatico, function($e) use($producto, $totalProducto){
                            return $producto['codigo'] == substr($e['codigo'], 0, $totalProducto);
                        });

                        foreach($programaticos as $programatico){

                            $codProgramatico = formatCodigo(
                                $programa['codigo'].$programa['codigo_subprograma'].substr($producto['codigo'], 4, 3).substr($programatico['codigo'], 7, 2),
                                [2,2,4,3,2]
                            );

                            $arrCuentas[] = [
                                "codigo" => $programatico['codigo'],
                                "nombre" => $programatico['nombre'],
                                "cuenta" => $codProgramatico,
                                "tipo_inversion" => "programatico",
                                "sector" => $sector['codigo'],
                                "programa" => $programa['codigo'],
                                "subprograma" => $programa['codigo'].$programa['codigo_subprograma'],
                                "producto" => $producto['codigo'],
                                "tipo" => "A"
                            ];
                        }
                    }
                }
            }

            return $arrCuentas;
        }

        public static function selectRubrosFuncionamiento($intPaginas,$intPaginaNow, $strBuscar,$filtros=[]){
            $vigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $filtros['cuenta'] = isset($filtros['cuenta']) ? " AND (cab.codigo = '$filtros[cuenta]' OR det.cuenta = '$filtros[cuenta]')" : "";
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND det.fuente = '$filtros[fuente]'" : ""; 
            $filtros['dependencia'] = isset($filtros['dependencia']) ? " AND det.seccion_presupuestal = '$filtros[dependencia]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND det.medio_pago = '$filtros[medio_pago]'" : ""; 
            $filtros['vigencia_gasto'] = isset($filtros['vigencia_gasto']) ? " AND det.vigencia_gasto = '$filtros[vigencia_gasto]'" : ""; 
            if($intPaginas != 0){
                $limit = " LIMIT $intInicio,$intPaginas";
            }


            $con = isset($filtros['con']) ? $filtros['con'] : getConexion();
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
            AND (cab.nombre LIKE '%$strBuscar%' OR cab.codigo LIKE '%$strBuscar%' OR det.fuente LIKE '%$strBuscar%')
            $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia_gasto]
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY FIELD(det.origen, 'inicial','traslado','adicion','reduccion')
            $limit";

            $sqlTotal = "SELECT COUNT(DISTINCT CONCAT(det.cuenta, '|',det.fuente, '|',det.seccion_presupuestal, '|', det.vigencia_gasto, '|',det.medio_pago)) AS total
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
            AND (cab.nombre LIKE '%$strBuscar%' OR cab.codigo LIKE '%$strBuscar%' OR det.fuente LIKE '%$strBuscar%')
            $filtros[cuenta] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[vigencia_gasto]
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

            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages,"total_records" => $totalRecords);
            return $arrResponse;
        }

        public static function selectRubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros=[]){
            $intVigencia = getVigenciaActual();
            $limit ="";
            $intInicio = ($intPaginaNow-1)*$intPaginas;
            $filtros['fuente'] = isset($filtros['fuente']) ? " AND cpp.fuente = '$filtros[fuente]'" : ""; 
            $filtros['dependencia'] = isset($filtros['dependencia']) ? " AND cpp.seccion = '$filtros[dependencia]'" : ""; 
            $filtros['medio_pago'] = isset($filtros['medio_pago']) ? " AND cpp.pago = '$filtros[medio_pago]'" : ""; 
            $filtros['indicador'] = isset($filtros['indicador']) ? " AND cpp.indicador = '$filtros[indicador]'" : ""; 
            $filtros['bpin'] = isset($filtros['bpin']) ? " AND cpp.codigo = '$filtros[bpin]'" : ""; 
            $filtros['meta'] = isset($filtros['meta']) && $filtros['meta'] !="" ? " AND cpp.meta = '$filtros[meta]'" : ""; 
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

            $con = isset($filtros['con']) ? $filtros['con'] : getConexion();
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
                    pp.metas AS meta,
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
                    pp.meta,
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
                    pp.meta,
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
                    pp.meta,
                    'reduccion'
                FROM ccpet_reducciones pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.codigo = pp.bpim

            ) cpp
			LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            WHERE cp.estado = 'S' AND (cpp.codigo LIKE '%$strBuscar%' OR cpp.nombre LIKE '%$strBuscar%' OR cpp.fuente LIKE '%$strBuscar%') 
            AND cp.vigencia = $intVigencia AND cpp.vigencia_proyecto = $intVigencia $strSector $strPrograma $strProducto
            $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta] $filtros[vigencia_gasto]
            GROUP BY cpp.id, cpp.codigo, cpp.indicador, cpp.seccion, cpp.vigencia, cpp.pago, cpp.meta
            ORDER BY cpp.indicador ASC $limit";

            $sqlTotal ="SELECT COUNT(DISTINCT CONCAT(cpp.id, '|', cpp.codigo, '|',cpp.indicador, '|',cpp.seccion, '|',cpp.vigencia, '|',cpp.pago, '|', cpp.meta)) AS total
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
                    pp.metas AS meta,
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
                    pp.meta,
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
                    pp.meta,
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
                    pp.meta,
                    'reduccion'
                FROM ccpet_reducciones pp
                JOIN ccpproyectospresupuesto cap 
                    ON cap.codigo = pp.bpim

            ) cpp
			LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            WHERE cp.estado = 'S' AND (cpp.codigo LIKE '%$strBuscar%' OR cpp.nombre LIKE '%$strBuscar%' OR cpp.fuente LIKE '%$strBuscar%') 
            AND cp.vigencia = $intVigencia AND cpp.vigencia_proyecto = $intVigencia $strSector $strPrograma $strProducto
            $filtros[bpin] $filtros[fuente] $filtros[dependencia] $filtros[medio_pago] $filtros[indicador] $filtros[meta] $filtros[vigencia_gasto]
            ";
            

            $request = $con->select_all($sql);
            foreach ($request as &$pro) {
                $strBpin = $pro['codigo'];
                $pro['bpin'] = $strBpin;
                $strDependencia = $pro['dependencia'];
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
                $pro['codigo'] = formatCodigo($strIndicador,[2,2,3,2]);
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
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
            
            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages+1);
            $arrResponse = array(
                "data"=>$request,
                "start_page"=>$startPage,
                "limit_page"=>$limitPages,
                "total_pages"=>$totalPages,
                "total_records" => $totalRecords,
                "sectores"=>getSectoresBancoProyectos(),
                "programas"=>getProgramasBancoProyectos(),
                "productos"=>getProductosBancoProyectos(),
            );
            return $arrResponse;
        }


        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $user = $_SESSION['nickusu'];
            $fecha = $data['fecha'];
            $nombreClasificador = $data['nombre'];
            $detalles = $data['detalles'];
                        
            $sql = "INSERT INTO  ccpet_clasificadorgastos_cab(nombre, estado, user, fecha_creacion) VALUES (?,?,?,?)";
            $id_clasificador = $this->insert($sql,[$nombreClasificador, "S" , $user, $fecha]);

            

            foreach ($detalles as $item){
                $nombre= $item['nombre'];
                $rubros = $item['codigo'];
                $tipo = $item['tipo'];
                

                $sql = "INSERT INTO ccpet_clasificadorgastos_det(rubros, nombre, tipo, id_clasificador)  VALUES (?,?,?,?)";
                $request = $this ->insert($sql,[$rubros, $nombre, $tipo, $id_clasificador]); 
            }
            

            return $id_clasificador;

        }

        public function selectConsecutivos(){
            $sql = "SELECT id FROM ccpet_clasificadorgastos_cab
            ORDER BY id ASC";

            return $this->select_all($sql);
        }

        public function selectDato(int $id){

            $sql = "SELECT *
            FROM ccpet_clasificadorgastos_cab
            WHERE id = $id";

            $cabecera = $this->select($sql);

            if(empty($cabecera)){return []; }

            $sqlDetalle = "SELECT
            rubros,
            nombre,
            tipo,
            id_clasificador
            FROM ccpet_clasificadorgastos_det
            WHERE id_clasificador = $id";

            $cabecera['detalle'] = $this->select_all($sqlDetalle);

            return $cabecera;
        }

        public function updateCabecera(array $arrData){
            $id=$arrData['id'];
            $nombre=$arrData['nombre'];
            $detalles=$arrData['detalles'];


            $sqlClasificadores = "UPDATE ccpet_clasificadorgastos_cab
            SET nombre = ?
            WHERE id =?";
            $this->update($sqlClasificadores,[$nombre,$id]);

            $sqleliminar = "DELETE FROM ccpet_clasificadorgastos_det
            WHERE id_clasificador =?";
            $this->update($sqleliminar,[$id]);


            foreach ($detalles as $item){
                $codigo = $item['codigo'];
                $nombreRubro = $item['nombre'];
                $tipo= $item['tipo'];
                
                
                $sqlDetalle = "INSERT INTO ccpet_clasificadorgastos_det(rubros, nombre, tipo, id_clasificador)  VALUES (?,?,?,?)";
                $request = $this ->insert($sqlDetalle,[$codigo, $nombreRubro, $tipo, $id]); 
            }

        }

        public function selectDatos($intPaginas, $intPaginaNow, $strBuscar, array $Filtros){
            $strFechaInicial = $Filtros['fecha_inicial'];
            $strFechaFinal = $Filtros['fecha_final'];
            $filtroNombre = $Filtros['nombre'];
            $strEstado = $Filtros['estado'];

            $limit = "";
            $intInicio = ($intPaginaNow - 1) * $intPaginas;

            if($intPaginas != 0){
                $limit = " LIMIT $intInicio, $intPaginas";
            }

            $sql = "SELECT
            id,
            nombre,
            DATE_FORMAT(fecha_creacion, '%d/%m/%Y') AS fecha,
            estado
            FROM ccpet_clasificadorgastos_cab
            WHERE nombre LIKE '%$filtroNombre%'
            AND estado LIKE '%$strEstado%'";

            if($strFechaInicial != "" && $strFechaFinal != ""){
                $sql .= " AND fecha_creacion BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
            } else if($strFechaInicial != ""){
                $sql .= " AND fecha_creacion >= '$strFechaInicial'";
            } else if($strFechaFinal != ""){
                $sql .= " AND fecha_creacion <= '$strFechaFinal'";
            }

            $sql .= " ORDER BY id DESC $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
            FROM ccpet_clasificadorgastos_cab
            WHERE nombre LIKE '%$filtroNombre%'
            AND estado LIKE '%$strEstado%'";

            if($strFechaInicial != "" && $strFechaFinal != ""){
                $sqlTotal .= " AND fecha_creacion BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
            } else if($strFechaInicial != ""){
                $sqlTotal .= " AND fecha_creacion >= '$strFechaInicial'";
            } else if($strFechaFinal != ""){
                $sqlTotal .= " AND fecha_creacion <= '$strFechaFinal'";
            }

            $request = $this->select_all($sql);
            $totalRecords = $this->select($sqlTotal)['total'];
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords/$intPaginas) : 0);

            $totalPages = $totalPages == 0 ? 1 : $totalPages;


            $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
            if($startPage + CANT_BTNS - 1 > $totalPages){
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
            $arrResponse = [
                "data" => $request,
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $totalPages,
                "total_records" => $totalRecords
            ];

            return $arrResponse;
        }

        public function deleteDatos($id){

            $sql = "UPDATE ccpet_clasificadorgastos_cab
            SET estado = 'N'
            WHERE id= ?";
            $this -> update($sql, [$id]);
        
        }


    }
?>