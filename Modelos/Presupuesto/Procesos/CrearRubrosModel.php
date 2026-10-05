<?php 
    class CrearRubrosModel extends Mysql {
        private $arrData;
        private $flagMeta;

        function __construct(){
            parent::__construct();
            $this->flagMeta = boolval(configBasica()["meta"]);
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $tipo = $data['tipo'];
            $rubros = $data['rubros'];
            
            foreach ($rubros as $rubro) {
                if($tipo != "IN"){
                    $tabla = $tipo == "I" ? "ccpetinicialing" : "ccpetinicialgastosfun";
                    $sql = "INSERT INTO $tabla(cuenta,fuente,seccion_presupuestal,vigencia_gasto,medio_pago,vigencia,valor,finalizar)
                    VALUES (?,?,?,?,?,?,?,?)";
                    
                    $this->insert($sql,[
                        $rubro['codigo'],
                        $rubro['codigo_fuente'],
                        $rubro['dependencia'],
                        $rubro['vigencia'],
                        $rubro['medio_pago'],
                        $vigencia,
                        0,
                        "N"
                    ]);
                }else{
                    $sql = "SELECT id FROM ccpproyectospresupuesto 
                    WHERE idunidadej = ? AND codigo =? AND vigencia =? AND estado =?";
                    $request = $this->select($sql,[
                        $rubro['dependencia'],
                        $rubro['codigo'],
                        $vigencia,
                        "S"
                    ]);

                    if(empty($request)){
                        $sql = "INSERT INTO ccpproyectospresupuesto (
                            idunidadej,
                            codigo,
                            vigencia,
                            nombre,
                            descripcion,
                            aprobado,
                            estado
                        ) VALUES ( ?, ?, ?, ?, ?, ?, ? )
                        ";
    
                        $id = $this->insert($sql,[
                            $rubro['dependencia'],
                            $rubro['codigo'],
                            $vigencia,
                            $rubro['nombre'],
                            $rubro['nombre'],
                            "N",
                            "S"
                        ]);
                    }else{
                        $id = $request["id"];
                    }

                    $sql = "INSERT INTO ccpproyectospresupuesto_presupuesto (
                        codproyecto,
                        id_fuente,
                        medio_pago,
                        estado,
                        indicador_producto,
                        metas,
                        vigencia_gasto
                    ) VALUES ( ?, ?, ?, ?, ?, ?, ?)";

                    $this->insert($sql,[
                        $id,
                        $rubro['codigo_fuente'],
                        $rubro['medio_pago'],
                        "S",
                        $rubro['indicador'],
                        $this->flagMeta ? $rubro['meta'] : "",
                        $rubro['vigencia'],
                    ]);

                    $indicador = $rubro['indicador'];
                    $sector = substr($indicador,0,2);
                    $programa = substr($indicador,0,4);
                    $producto = substr($indicador,0,7);

                    $sql = "SELECT 
                        subprograma 
                    FROM ccpproyectospresupuesto_productos
                    WHERE 
                        sector = ? AND 
                        programa = ?";

                    $subprograma = $this->select($sql,[$sector,$programa])["subprograma"];

                    $sql = "INSERT INTO ccpproyectospresupuesto_productos (
                        codproyecto,
                        sector,
                        programa,
                        subprograma,
                        producto,
                        indicador,
                        estado
                    ) VALUES ( ?, ?, ?, ?, ?, ?, ?)";

                    $this->insert($sql,[
                        $id,
                        $sector,
                        $programa,
                        $subprograma,
                        $producto,
                        $indicador,
                        "S"
                    ]);
                }
            }
        }

        public function selectGastos(){
            $vigencia = getVigenciaActual();
            $sql = "SELECT 
            IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.codigo, CONCAT(cab.codigo, '-', cab.codigo_auxiliar)) AS codigo,
            IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar)) AS nombre,
            det.fuente as codigo_fuente,
            det.seccion_presupuestal AS dependencia,
            secp.nombre AS nombre_dependencia,
            det.vigencia_gasto AS vigencia,
            vig.nombre AS nombre_vigencia,
            f.nombre as nombre_fuente,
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
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            WHERE det.vigencia = $vigencia  AND cab.tipo = 'C'
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY cab.id DESC";
            $request = $this->select_all($sql);

            foreach ($request as &$req) { $req['tipo_cuenta'] = "G"; $req['existe'] = 1; }

            return $request;
        }

        public function selectIngresos(){
            $vigencia = getVigenciaActual();
            $sql = "SELECT
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS codigo,
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                t1.tipo,
                t2.fuente as codigo_fuente,
                f.nombre as nombre_fuente,
                t2.seccion_presupuestal as dependencia,
                secp.nombre as nombre_dependencia,
                t2.vigencia_gasto as vigencia,
                t2.vigencia as vigencia_cuenta,
                vig.nombre as nombre_vigencia,
                t2.medio_pago
            FROM cuentasingresosccpet t1
            INNER JOIN ccpetinicialing t2 ON t1.codigo = t2.cuenta
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = t2.seccion_presupuestal
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = t2.vigencia_gasto
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = t2.fuente
            WHERE t2.vigencia = $vigencia
            GROUP BY t2.cuenta,t2.fuente,t2.seccion_presupuestal,t2.vigencia_gasto,t2.medio_pago
            ORDER BY t1.id DESC";
            $request = $this->select_all($sql);
            foreach ($request as &$req) { $req['tipo_cuenta'] = "I"; $req['existe'] = 1; }
            return $request;
        }

        public function selectInversion(){
            $vigencia = getVigenciaActual();
            $sql = "SELECT DISTINCT
            cpp.id,
            cpp.codigo,
            cpp.vigencia_proyecto as vigencia_cuenta,
            cpp.nombre,
            cpp.indicador,
            cpp.fuente as codigo_fuente,
            f.nombre as nombre_fuente,
            cpp.seccion AS dependencia,
            secp.nombre as nombre_dependencia,
            cpp.vigencia,
            cpp.pago as medio_pago,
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
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = cpp.fuente
            WHERE cp.estado = 'S' AND cp.vigencia = $vigencia AND cpp.vigencia_proyecto = $vigencia 
            GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago,cpp.indicador,cpp.meta
            ORDER BY cpp.id DESC";

            $request = $this->select_all($sql);
            
            foreach ($request as &$req) { 
                $req['nombre_indicador'] = getPaginacionIndicadores(1,1,"",$req['indicador'])['data'][0]['nombre'];
                $req['nombre_meta'] = getPlanNombreMeta([
                    "bpin"=>$req['codigo'],
                    "meta"=>$req['meta'],
                    "indicador"=>$req['indicador'],
                    "vigencia"=>$req['vigencia_cuenta']
                ]);
                $req['tipo_cuenta'] = "IN"; 
                $req['existe'] = 1; 
            }

            return $request;
        }
    }

?>