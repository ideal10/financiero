<?php 
    class CrearRubrosModel extends Mysql {
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        public function insertDatos(array $data){
            $vigencia = getVigenciaActual();
            $tipo = $data['tipo'];
            $rubros = $data['rubros'];
            
            foreach ($rubros as $rubro) {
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
    }

?>