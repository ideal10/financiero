<?php
    require_once '../../Librerias/core/Helpers.php';
    require_once '../../Librerias/core/Mysql.php';
    session_start();
    /*ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);*/
    class ReporteModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;
        private $strGasto;
        function __construct(){
            parent::__construct();
        }

        public function selectInicial($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $arrData = [];
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $partsFuente = explode("_", $arrFuentes[$i]['codigo']);
                $fuente = $partsFuente[0];

                $sqlGastos = "SELECT COALESCE(SUM(pp.valorcsf)+SUM(pp.valorssf),0)  as total,
                pp.vigencia_gasto as vigencia
                FROM ccpproyectospresupuesto p
                INNER JOIN ccpproyectospresupuesto_presupuesto pp ON p.id = pp.codproyecto
                WHERE p.estado = 'S' AND p.vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND pp.vigencia_gasto like '$this->strGasto%' AND pp.id_fuente LIKE '$fuente%' GROUP BY pp.vigencia_gasto";

                $sqlGastos2 = "SELECT COALESCE(SUM(valor),0) as total,vigencia_gasto as vigencia,fuente
                FROM ccpetinicialgastosfun
                WHERE vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND vigencia_gasto like '$strGasto%' AND fuente LIKE '$fuente%' GROUP BY vigencia_gasto";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total,vigencia_gasto as vigencia,fuente
                FROM ccpetinicialing
                WHERE vigencia BETWEEN YEAR('$this->strFechaInicial') AND YEAR('$this->strFechaFinal')
                AND vigencia_gasto like '$strGasto%' AND fuente LIKE '$fuente%' GROUP BY vigencia_gasto";

                $arrGastos = $this->select_all($sqlGastos);
                $arrGastos2 = $this->select_all($sqlGastos2);
                $arrIngresos = $this->select_all($sqlIngresos);

                $totalGastos = count($arrGastos);
                $totalGastos2 = count($arrGastos2);
                $totalIngresos = count($arrIngresos);

                if($totalGastos > 0){
                    foreach ($arrGastos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"egreso",
                            "dato"=>"inicial",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
                if($totalGastos2 > 0){
                    foreach ($arrGastos2 as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"egreso",
                            "dato"=>"inicial",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
                if($totalIngresos > 0){
                    foreach ($arrIngresos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"ingreso",
                            "dato"=>"inicial",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
            }
            return $arrData;
        }
        public function selectAdiciones($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes,$arrData){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $partsFuente = explode("_", $arrFuentes[$i]['codigo']);
                $fuente = $partsFuente[0];

                $sqlGastos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_adiciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%' AND tipo_cuenta='I' GROUP BY codigo_vigenciag";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_adiciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%' AND tipo_cuenta='G' GROUP BY codigo_vigenciag";

                $arrIngresos = $this->select_all($sqlIngresos);
                $arrGastos = $this->select_all($sqlGastos);

                $totalGastos = count($arrGastos);
                $totalIngresos = count($arrIngresos);

                if($totalGastos > 0){
                    foreach ($arrGastos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"egreso",
                            "dato"=>"adicion",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
                if($totalIngresos > 0){
                    foreach ($arrIngresos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"ingreso",
                            "dato"=>"adicion",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
            }
            return $arrData;
        }
        public function selectReducciones($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes,$arrData){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $partsFuente = explode("_", $arrFuentes[$i]['codigo']);
                $fuente = $partsFuente[0];

                $sqlGastos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_reducciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%' AND tipo_cuenta='I' GROUP BY codigo_vigenciag";

                $sqlIngresos = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_reducciones
                WHERE estado='S'  AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%' AND tipo_cuenta='G' GROUP BY codigo_vigenciag";

                $arrIngresos = $this->select_all($sqlIngresos);
                $arrGastos = $this->select_all($sqlGastos);

                $totalGastos = count($arrGastos);
                $totalIngresos = count($arrIngresos);

                if($totalGastos > 0){
                    foreach ($arrGastos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"egreso",
                            "dato"=>"reduccion",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
                if($totalIngresos > 0){
                    foreach ($arrIngresos as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"ingreso",
                            "dato"=>"reduccion",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
            }
            return $arrData;
        }
        public function selectTraslados($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes,$arrData){
            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;
            $total = count($arrFuentes);
            for ($i=0; $i < $total ; $i++) {
                $partsFuente = explode("_", $arrFuentes[$i]['codigo']);
                $fuente = $partsFuente[0];

                $sqlCredito = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_traslados
                WHERE estado='S'  AND tipo = 'C' AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%'";

                $sqlContracredito = "SELECT COALESCE(SUM(valor),0) as total,COALESCE(codigo_vigenciag,'') as vigencia
                FROM ccpet_traslados
                WHERE estado='S'  AND tipo = 'R' AND fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                AND codigo_vigenciag like '$this->strGasto%' AND fuente LIKE '$fuente%'";

                $arrCredito = $this->select_all($sqlCredito);
                $arrContracredito = $this->select_all($sqlContracredito);

                $totalCredito = count($arrCredito);
                $totalContracredito = count($arrContracredito);

                if($totalCredito > 0){
                    foreach ($arrCredito as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"credito",
                            "dato"=>"traslado",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
                if($totalContracredito > 0){
                    foreach ($arrContracredito as $data) {
                        array_push($arrData,array(
                            "nombre"=>$arrFuentes[$i]['nombre'],
                            "codigo"=>$fuente,
                            "vigencia"=>$data['vigencia'],
                            "total"=>$data['total'],
                            "tipo"=>"contracredito",
                            "dato"=>"traslado",
                            "llave"=>$fuente."-".$data['vigencia']
                        ));
                    }
                }
            }
            return $arrData;
        }
 public function selectRecaudos($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes,$arrData){

            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;

            if(empty($arrFuentes)){
                return $arrData;
            }

            $filtros = [];

            foreach($arrFuentes as $dato){
                $partsFuente = explode("_", $dato['codigo']);
                $fuente = $partsFuente[0];
                $filtros[] = "fuente LIKE '$fuente%'";
            }

            $filtroFuentes = implode(" OR ", $filtros);

            $sql = "SELECT *
                    FROM (
                        SELECT SUM(det.valor) AS total, DATE_FORMAT(cab.fecha, '%Y-%m') AS mes, COALESCE(det.vigencia_gasto, '') AS vigencia, det.fuente AS fuente
                        FROM tesoreciboscaja cab
                        INNER JOIN pptorecibocajappto det ON cab.id_recibos = det.idrecibo
                        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesosinreciboscaja cab
                        INNER JOIN pptosinrecibocajappto det ON cab.id_recibos = det.idrecibo
                        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesonotasbancarias_cab cab
                        INNER JOIN pptonotasbanppto det ON cab.id_comp = det.idrecibo
                        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesorecaudotransferencia cab
                        INNER JOIN pptoingtranppto det ON det.idrecibo = cab.id_recaudo
                        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesoegresos cab
                        INNER JOIN pptoretencionpago det ON cab.id_egreso = det.idrecibo
                        WHERE cab.estado != 'N'
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                            AND cab.tipo_mov = '201'
                            AND det.tipo = 'egreso'
                            AND NOT EXISTS (
                                SELECT 1 FROM tesoegresos tra
                                WHERE tra.id_egreso = cab.id_egreso AND tra.tipo_mov = '401'
                            )
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesosuperavit cab
                        INNER JOIN tesosuperavit_det det ON cab.id = det.id_tesosuperavit
                        WHERE cab.estado = 'S'
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente
                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesopagotercerosvigant cab
                        INNER JOIN pptoretencionotrosegresos det ON cab.id_pago = det.idrecibo
                        WHERE cab.estado != 'N'
                            AND det.tipo = 'egreso'
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente
                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesoordenpago cab
                        INNER JOIN pptoretencionpago det ON cab.id_orden = det.idrecibo
                        WHERE cab.estado != 'N'
                            AND det.tipo = 'orden'
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                            AND cab.tipo_mov = '201'
                            AND NOT EXISTS (
                                SELECT 1 FROM tesoordenpago tca
                                WHERE tca.id_orden = cab.id_orden AND tca.tipo_mov = '401'
                            )
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha_recaudo, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM srv_recaudo_factura cab
                        INNER JOIN srv_recaudo_factura_ppto det ON cab.codigo_recaudo = det.codigo_recaudo
                        WHERE cab.estado != 'REVERSADO'
                            AND cab.fecha_recaudo BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha_recaudo, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha_acuerdo, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM srv_acuerdo_cab cab
                        INNER JOIN srv_acuerdo_ppto det ON cab.codigo_acuerdo = det.codigo_acuerdo
                        WHERE cab.estado_acuerdo != 'Reversado'
                            AND cab.fecha_acuerdo BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha_acuerdo, '%Y-%m'), det.vigencia_gasto, det.fuente

                        UNION ALL

                        SELECT SUM(det.valor), DATE_FORMAT(cab.fecha, '%Y-%m'), COALESCE(det.vigencia_gasto, ''), det.fuente
                        FROM tesoreservas cab
                        INNER JOIN tesoreservas_det det ON cab.id = det.id_reserva
                        WHERE cab.estado = 'S'
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente
                    ) AS recaudos
                    WHERE ($filtroFuentes)
                    ORDER BY mes";

            $resultados = $this->select_all($sql);

            foreach($arrFuentes as $dato){

                $partsFuente = explode("_", $dato['codigo']);
                $fuente = $partsFuente[0];
                $datosAgrupados = [];

                foreach($resultados as $data){

                    if(strpos((string)$data['fuente'], $fuente) === 0){

                        $llave = $data['mes']."-".$data['vigencia'];

                        if(!isset($datosAgrupados[$llave])){
                            $datosAgrupados[$llave] = [
                                "mes" => $data['mes'],
                                "vigencia" => $data['vigencia'],
                                "total" => 0
                            ];
                        }

                        $datosAgrupados[$llave]['total'] += $data['total'];
                    }
                }

                foreach($datosAgrupados as $data){
                    array_push($arrData, array(
                        "nombre" => $dato['nombre'],
                        "codigo" => $fuente,
                        "vigencia" => $data['vigencia'],
                        "total" => $data['total'],
                        "mes" => $data['mes'],
                        "tipo" => "ingreso",
                        "dato" => "recaudo",
                        "llave" => $fuente."-".$data['vigencia']."-".$data['mes']
                    ));
                }
            }

            return $arrData;
        }

        public function selectPagos($strFechaInicial,$strFechaFinal,$strGasto,$arrFuentes,$arrData){

            $this->strFechaInicial = $strFechaInicial;
            $this->strFechaFinal = $strFechaFinal;
            $this->strGasto = $strGasto;

            if(empty($arrFuentes)){
                return $arrData;
            }

            $vigenciaIni = explode("-", $this->strFechaInicial)[0];
            $vigenciaFin = explode("-", $this->strFechaFinal)[0];

            $filtros = [];

            foreach($arrFuentes as $dato){
                $partsFuente = explode("_", $dato['codigo']);
                $fuente = $partsFuente[0];
                $filtros[] = "fuente LIKE '$fuente%'";
            }

            $filtroFuentes = implode(" OR ", $filtros);

            $sql = "SELECT *
                    FROM (
                        SELECT
                            SUM(det.valor) AS total,
                            DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
                            COALESCE(det.codigo_vigenciag, '') AS vigencia,
                            det.fuente AS fuente,
                            '201' AS movimiento
                        FROM tesoegresos cab
                        INNER JOIN tesoordenpago_det det ON cab.id_orden = det.id_orden
                        WHERE (det.vigencia = '$vigenciaIni' OR det.vigencia = '$vigenciaFin')
                            AND cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND cab.estado != 'N'
                            AND cab.estado != 'R'
                            AND det.codigo_vigenciag LIKE '$this->strGasto%'
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.codigo_vigenciag, det.fuente

                        UNION ALL

                        SELECT
                            SUM(det.valordevengado),
                            DATE_FORMAT(cab.fecha, '%Y-%m'),
                            COALESCE(det.vigencia_gasto, ''),
                            det.fuente,
                            '201'
                        FROM tesoegresosnomina cab
                        INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
                        WHERE cab.fecha BETWEEN '$this->strFechaInicial' AND '$this->strFechaFinal'
                            AND cab.estado = 'S'
                            AND NOT(det.tipo = 'SE' OR det.tipo = 'PE' OR det.tipo = 'DS' OR det.tipo = 'RE' OR det.tipo = 'FS')
                            AND det.vigencia_gasto LIKE '$this->strGasto%'
                            AND (
                                (COALESCE(det.bpin, '') = '' AND SUBSTRING(det.cuentap, 1, 3) IN ('2.1', '2.2', '2.4'))
                                OR
                                (COALESCE(det.bpin, '') != '' AND SUBSTRING(det.cuentap, 1, 3) = '2.3')
                            )
                        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente
                    ) AS pagos
                    WHERE ($filtroFuentes)
                    ORDER BY mes";

            $resultados = $this->select_all($sql);

            foreach($arrFuentes as $dato){

                $partsFuente = explode("_", $dato['codigo']);
                $fuente = $partsFuente[0];
                $datosAgrupados = [];

                foreach($resultados as $data){

                    if(strpos((string)$data['fuente'], $fuente) === 0){

                        $llave = $data['mes']."-".$data['vigencia']."-".$data['movimiento'];

                        if(!isset($datosAgrupados[$llave])){
                            $datosAgrupados[$llave] = [
                                "mes" => $data['mes'],
                                "vigencia" => $data['vigencia'],
                                "movimiento" => $data['movimiento'],
                                "total" => 0
                            ];
                        }

                        $datosAgrupados[$llave]['total'] += $data['total'];
                    }
                }

                foreach($datosAgrupados as $data){
                    array_push($arrData, array(
                        "nombre" => $dato['nombre'],
                        "codigo" => $fuente,
                        "vigencia" => $data['vigencia'],
                        "total" => $data['total'],
                        "mes" => $data['mes'],
                        "tipo" => "egreso",
                        "movimiento" => $data['movimiento'],
                        "dato" => "pago",
                        "llave" => $fuente."-".$data['vigencia']."-".$data['mes']
                    ));
                }
            }

            return $arrData;
        }
        public function selectFuentes(){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' AND codigo_fuente NOT LIKE '%_%' ORDER BY codigo_fuente ASC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['is_checked'] = 1;
                }
            }
            return $request;
        }

        public function selectFuentes_1(){
            $sql="SELECT codigo_fuente as codigo, nombre
            FROM ccpet_fuentes_cuipo
            WHERE version = '1' ORDER BY codigo_fuente ASC";
            $request = $this->select_all($sql);
            if(!empty($request)){
                $total = count($request);
                for ($i=0; $i < $total; $i++) {
                    $request[$i]['is_checked'] = 1;
                }
            }
            return $request;
        }

        public function selectDatosGraficas($strFechaInicial, $strFechaFinal, $strGasto,  $arrFuentes){
            $filtroFuentes = "";

            if (!empty($arrFuentes)) {

                $condiciones = [];

                foreach ($arrFuentes as $dato) {

                    $partsFuente = explode("_", $dato['codigo']);
                    $fuente = $partsFuente[0];

                    $condiciones[] = "fuente LIKE '$fuente%'";
                }

                $filtroFuentes = " AND (" . implode(" OR ", $condiciones) . ")";
            }

            $sql = "SELECT tipo_movimiento,
            mes, 
            vigencia,
            fuente,
            SUM(valor) as total
            FROM vw_reporte_pac
            WHERE mes BETWEEN DATE_FORMAT('$strFechaInicial', '%Y-%m')
            AND DATE_FORMAT('$strFechaFinal', '%Y-%m')
            AND vigencia LIKE '$strGasto%'
            AND fuente IS NOT NULL
            AND TRIM(fuente) <> '' $filtroFuentes
            GROUP BY mes, tipo_movimiento
            ORDER BY mes";
            return $this->select_all($sql);
        }

        

    }
?>
