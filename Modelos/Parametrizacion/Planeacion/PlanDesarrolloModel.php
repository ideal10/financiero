<?php
    class PlanDesarrolloModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public static function parseObjetivos(?string $raw): array{
            if($raw === null || trim($raw) === ''){
                return [];
            }
            $decoded = json_decode($raw, true);
            if(json_last_error() === JSON_ERROR_NONE && is_array($decoded)){
                return array_values(array_filter(array_map('trim', $decoded), function($v){
                    return $v !== '';
                }));
            }
            return array_values(array_filter(array_map('trim', explode(',', $raw)), function($v){
                return $v !== '';
            }));
        }

        public function selectRepresentante(): string{
            $row = $this->select("SELECT representante FROM configbasica LIMIT 1");
            return isset($row['representante']) ? (string)$row['representante'] : '';
        }

        public function selectPeriodosActivos(int $incluirId = 0): array{
            if($incluirId > 0){
                $sql = "SELECT id, vigencia_inicial, vigencia_final, estado
                        FROM para_periodos_gobierno
                        WHERE estado = 'S' OR id = ?
                        ORDER BY vigencia_inicial DESC, id DESC";
                return $this->select_all($sql, [$incluirId]);
            }
            $sql = "SELECT id, vigencia_inicial, vigencia_final, estado
                    FROM para_periodos_gobierno
                    WHERE estado = 'S'
                    ORDER BY vigencia_inicial DESC, id DESC";
            return $this->select_all($sql);
        }

        public function selectConsecutivos(): array{
            $sql = "SELECT id FROM plan_pdt WHERE estado = 'S' ORDER BY id ASC";
            return $this->select_all($sql);
        }

        private function validarFechasConPeriodo(int $periodoId, string $fechaIni, string $fechaFin, bool $permitirInactivo = false){
            $sql = $permitirInactivo
                ? "SELECT id, vigencia_inicial, vigencia_final FROM para_periodos_gobierno WHERE id = ?"
                : "SELECT id, vigencia_inicial, vigencia_final FROM para_periodos_gobierno WHERE id = ? AND estado = 'S'";
            $periodo = $this->select($sql, [$periodoId]);
            if(empty($periodo)){
                return "periodo_invalido";
            }

            $anioIni = intval(substr($fechaIni, 0, 4));
            $anioFin = intval(substr($fechaFin, 0, 4));
            $vigIni = intval($periodo['vigencia_inicial']);
            $vigFin = intval($periodo['vigencia_final']);

            if($anioIni < $vigIni || $anioFin > $vigFin || $fechaIni > $fechaFin){
                return "fechas_fuera_periodo";
            }
            return true;
        }

        public function insertDatos(array $arrData){
            $periodoId = intval($arrData['periodo']);
            $fechaIni = strClean($arrData['fecha_inicio']);
            $fechaFin = strClean($arrData['fecha_final']);

            $validPeriodo = $this->validarFechasConPeriodo($periodoId, $fechaIni, $fechaFin, false);
            if($validPeriodo !== true){
                return $validPeriodo;
            }

            $existe = $this->select(
                "SELECT id FROM plan_pdt WHERE periodo_gobierno_id = ? AND estado = 'S' LIMIT 1",
                [$periodoId]
            );
            if(!empty($existe)){
                return "existe";
            }

            $nombre = mb_strtoupper(strClean($arrData['nombre_pdt']), 'UTF-8');
            $mandatario = strClean($arrData['representante']);
            $vision = mb_strtoupper(strClean($arrData['vision']), 'UTF-8');
            $objetivosJson = json_encode(array_values($arrData['objetivos']), JSON_UNESCAPED_UNICODE);

            return $this->transaction(function() use ($nombre, $periodoId, $mandatario, $fechaIni, $fechaFin, $vision, $objetivosJson){
                $sql = "INSERT INTO plan_pdt
                        (nombre_pdt, periodo_gobierno_id, nombre_mandatario, fecha_inicio, fecha_final, vision, objetivos, estado)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                return $this->insert($sql, [
                    $nombre,
                    $periodoId,
                    $mandatario,
                    $fechaIni,
                    $fechaFin,
                    $vision,
                    $objetivosJson,
                    'S'
                ]);
            });
        }

        public function updateDatos(int $id, array $arrData){
            $actual = $this->select("SELECT id, estado FROM plan_pdt WHERE id = ?", [$id]);
            if(empty($actual)){
                return "no_existe";
            }

            $periodoId = intval($arrData['periodo']);
            $fechaIni = strClean($arrData['fecha_inicio']);
            $fechaFin = strClean($arrData['fecha_final']);

            $validPeriodo = $this->validarFechasConPeriodo($periodoId, $fechaIni, $fechaFin, true);
            if($validPeriodo !== true){
                return $validPeriodo;
            }

            $existe = $this->select(
                "SELECT id FROM plan_pdt WHERE periodo_gobierno_id = ? AND estado = 'S' AND id != ? LIMIT 1",
                [$periodoId, $id]
            );
            if(!empty($existe)){
                return "existe";
            }

            $nombre = mb_strtoupper(strClean($arrData['nombre_pdt']), 'UTF-8');
            $mandatario = strClean($arrData['representante']);
            $vision = mb_strtoupper(strClean($arrData['vision']), 'UTF-8');
            $objetivosJson = json_encode(array_values($arrData['objetivos']), JSON_UNESCAPED_UNICODE);

            return $this->transaction(function() use ($id, $nombre, $periodoId, $mandatario, $fechaIni, $fechaFin, $vision, $objetivosJson){
                $sql = "UPDATE plan_pdt
                        SET nombre_pdt = ?, periodo_gobierno_id = ?, nombre_mandatario = ?,
                            fecha_inicio = ?, fecha_final = ?, vision = ?, objetivos = ?
                        WHERE id = ?";
                return $this->update($sql, [
                    $nombre,
                    $periodoId,
                    $mandatario,
                    $fechaIni,
                    $fechaFin,
                    $vision,
                    $objetivosJson,
                    $id
                ]);
            });
        }

        public function deleteDatos(int $id){
            $actual = $this->select("SELECT id, estado FROM plan_pdt WHERE id = ?", [$id]);
            if(empty($actual)){
                return "no_existe";
            }
            if($actual['estado'] === 'N'){
                return "ya_inactivo";
            }

            $ejes = intval(($this->select("SELECT COUNT(*) AS total FROM plan_eje_estrategico WHERE pdt_id = ? AND estado = 'S'", [$id])['total']) ?? 0);
            $indicativos = intval(($this->select("SELECT COUNT(*) AS total FROM plan_indicativo_cab WHERE pdt_id = ? AND estado = 'S'", [$id])['total']) ?? 0);
            $proyectos = intval(($this->select("SELECT COUNT(*) AS total FROM plan_banco_proyectos WHERE pdt_id = ? AND estado = 'S'", [$id])['total']) ?? 0);

            if($ejes > 0 || $indicativos > 0 || $proyectos > 0){
                $detalles = [];
                if($ejes > 0) $detalles[] = "{$ejes} línea(s) estratégica(s)";
                if($indicativos > 0) $detalles[] = "{$indicativos} plan(es) indicativo(s)";
                if($proyectos > 0) $detalles[] = "{$proyectos} proyecto(s) en banco";
                return [
                    "error" => "en_uso",
                    "msg" => "No es posible inactivar este Plan de Desarrollo porque tiene registros activos asociados: ".implode(", ", $detalles)."."
                ];
            }

            return $this->transaction(function() use ($id){
                return $this->update("UPDATE plan_pdt SET estado = ? WHERE id = ?", ['N', $id]);
            });
        }

        public function selectDatos(int $id){
            $sql = "SELECT P.id, P.nombre_pdt, P.periodo_gobierno_id, P.nombre_mandatario,
                    P.fecha_inicio, P.fecha_final, P.vision, P.objetivos, P.estado,
                    PG.vigencia_inicial, PG.vigencia_final,
                    CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo
                    FROM plan_pdt AS P
                    INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                    WHERE P.id = ?";
            $row = $this->select($sql, [$id]);
            if(!empty($row)){
                $row['objetivos'] = self::parseObjetivos($row['objetivos'] ?? '');
            }
            return $row;
        }

        public function selectResumenReal(int $pdtId): array{
            $lineas = $this->select_all(
                "SELECT E.id, E.nombre, E.descripcion, E.prioridad, E.color_representativo,
                 (SELECT COUNT(DISTINCT dl.plan_id)
                  FROM plan_indicativo_det_lineas dl
                  INNER JOIN plan_indicativo_cab pic ON pic.id = dl.plan_id
                  WHERE dl.linea_id = E.id AND pic.estado = 'S') AS total_planes_indicativos
                 FROM plan_eje_estrategico E
                 WHERE E.pdt_id = ? AND E.estado = 'S'
                 ORDER BY E.prioridad ASC, E.id ASC",
                [$pdtId]
            );

            $planesIndicativos = $this->select_all(
                "SELECT cab.id, cab.sector, cab.programa,
                 se.nombre AS nombre_sector,
                 pro.nombre AS nombre_programa,
                 (SELECT COUNT(*) FROM plan_indicativo_det_indicadores di WHERE di.plan_id = cab.id) AS total_indicadores,
                 (SELECT COUNT(*) FROM plan_indicativo_det_metas dm WHERE dm.plan_id = cab.id) AS total_metas
                 FROM plan_indicativo_cab cab
                 INNER JOIN ccpetsectores se ON cab.sector = se.codigo
                 INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
                 WHERE cab.pdt_id = ? AND cab.estado = 'S'
                 GROUP BY cab.id
                 ORDER BY cab.id DESC",
                [$pdtId]
            );

            $proyectos = $this->select_all(
                "SELECT bp.id, bp.bpin, bp.objeto, bp.estado_proyecto, bp.inscrito,
                 COALESCE((SELECT SUM(det.valor) FROM plan_banco_proyectos_det det WHERE det.banco_proyecto_id = bp.id), 0) AS valor_total
                 FROM plan_banco_proyectos bp
                 WHERE bp.pdt_id = ? AND bp.estado = 'S'
                 ORDER BY bp.id DESC",
                [$pdtId]
            );

            $presupuestoTotal = 0.0;
            $proyectosInscritos = 0;
            foreach($proyectos as $p){
                $presupuestoTotal += floatval($p['valor_total']);
                if(intval($p['inscrito']) === 1){
                    $proyectosInscritos++;
                }
            }

            $totalIndicadores = 0;
            $totalMetas = 0;
            foreach($planesIndicativos as $pi){
                $totalIndicadores += intval($pi['total_indicadores']);
                $totalMetas += intval($pi['total_metas']);
            }

            return [
                "totales" => [
                    "lineas" => count($lineas),
                    "planes_indicativos" => count($planesIndicativos),
                    "indicadores" => $totalIndicadores,
                    "metas" => $totalMetas,
                    "proyectos" => count($proyectos),
                    "proyectos_inscritos" => $proyectosInscritos,
                    "presupuesto_proyectos" => $presupuestoTotal,
                ],
                "lineas" => $lineas,
                "planes_indicativos" => $planesIndicativos,
                "proyectos" => $proyectos,
            ];
        }

        public function selectBuscar(int $intPaginas, int $intPaginaNow, string $strCodigo, string $strBuscar, string $strEstado){
            $intPaginasNum = intval($intPaginas);
            $intPaginaActual = max(1, intval($intPaginaNow));
            $limit = "";
            $intInicio = ($intPaginaActual - 1) * $intPaginasNum;
            if($intPaginasNum > 0){
                $limit = " LIMIT $intInicio,$intPaginasNum";
            }

            $whereParts = ["1 = 1"];
            $params = [];

            if($strCodigo !== ''){
                $whereParts[] = "P.id LIKE ?";
                $params[] = $strCodigo."%";
            }
            if($strBuscar !== ''){
                $whereParts[] = "(P.nombre_pdt LIKE ? OR P.nombre_mandatario LIKE ? OR CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) LIKE ?)";
                $like = "%".$strBuscar."%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if($strEstado === 'S' || $strEstado === 'N'){
                $whereParts[] = "P.estado = ?";
                $params[] = $strEstado;
            }

            $whereSql = implode(" AND ", $whereParts);

            $sql = "SELECT P.id, P.nombre_pdt, P.nombre_mandatario, P.estado,
                    DATE_FORMAT(P.fecha_inicio, '%d/%m/%Y') AS fecha_inicio,
                    DATE_FORMAT(P.fecha_final, '%d/%m/%Y') AS fecha_final,
                    CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo,
                    (SELECT COUNT(*) FROM plan_eje_estrategico E WHERE E.pdt_id = P.id AND E.estado = 'S') AS total_lineas,
                    (SELECT COUNT(*) FROM plan_banco_proyectos B WHERE B.pdt_id = P.id AND B.estado = 'S') AS total_proyectos
                    FROM plan_pdt AS P
                    INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                    WHERE $whereSql
                    ORDER BY PG.vigencia_inicial DESC, P.id DESC $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
                         FROM plan_pdt AS P
                         INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                         WHERE $whereSql";

            $request = $this->select_all($sql, $params);
            $rowTotal = $this->select($sqlTotal, $params);
            $totalRecords = isset($rowTotal['total']) ? intval($rowTotal['total']) : 0;

            $totalPages = ($intPaginasNum > 0 && $totalRecords > 0) ? intval(ceil($totalRecords / $intPaginasNum)) : 1;
            $totalPages = $totalPages <= 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));
            if($startPage + CANT_BTNS - 1 > $totalPages){
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

            return [
                "data" => $request,
                "start_page" => $startPage,
                "limit_page" => $limitPages,
                "total_pages" => $totalPages,
                "total_records" => $totalRecords,
            ];
        }
    }
?>
