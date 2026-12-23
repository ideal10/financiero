<?php
    class PlanIndicativoModel extends Mysql{
        private $intConsecutivo;

        public function __construct(){
            parent::__construct();
        }

        public function insertDatos($arrData){
            $arrIndicadores = $arrData['indicadores'];
            $intPlan = intval($arrData['plan']);
            $sector = strClean($arrIndicadores[0]['sector']);
            $programa = strClean($arrIndicadores[0]['programa']);
            $estado = strClean($arrData['estado']);

            $sql = "SELECT id FROM plan_indicativo_cab
                    WHERE pdt_id = ? AND sector = ? AND programa = ? AND estado = 'S'";
            $existe = $this->select_all($sql, [$intPlan, $sector, $programa]);

            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use ($intPlan, $sector, $programa, $estado, $arrData, $arrIndicadores) {
                $sql = "INSERT INTO plan_indicativo_cab (pdt_id,sector,programa,estado) VALUES(?,?,?,?)";
                $arrLineas = $arrData['lineas'];

                $id = $this->insert($sql, [
                    $intPlan,
                    $sector,
                    $programa,
                    $estado
                ]);

                if ($id > 0) {
                    $this->intConsecutivo = intval($id);
                    $this->insertLineas($arrLineas);
                    $this->insertIndicadores($arrIndicadores);
                }

                return $id;
            });
        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = intval($id);
            $arrIndicadores = $arrData['indicadores'];
            $intPlan = intval($arrData['plan']);
            $sector = strClean($arrIndicadores[0]['sector']);
            $programa = strClean($arrIndicadores[0]['programa']);
            $estado = strClean($arrData['estado']);

            $sql = "SELECT id FROM plan_indicativo_cab
                    WHERE pdt_id = ? AND id != ? AND sector = ? AND programa = ? AND estado = 'S'";
            $existe = $this->select_all($sql, [$intPlan, $this->intConsecutivo, $sector, $programa]);

            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use ($intPlan, $sector, $programa, $estado, $arrData, $arrIndicadores) {
                $sql = "UPDATE plan_indicativo_cab SET pdt_id = ?, sector = ?, programa = ?, estado = ? WHERE id = ?";
                $arrLineas = $arrData['lineas'];

                $updated = $this->update($sql, [
                    $intPlan,
                    $sector,
                    $programa,
                    $estado,
                    $this->intConsecutivo
                ]);

                if ($updated) {
                    $this->insertLineas($arrLineas);
                    $this->insertIndicadores($arrIndicadores);
                }

                return $updated;
            });
        }

        private function insertLineas($arrData){
            $this->delete("DELETE FROM plan_indicativo_det_lineas WHERE plan_id = ?", [$this->intConsecutivo]);
            $sql = "INSERT INTO plan_indicativo_det_lineas (plan_id, linea_id) VALUES(?, ?)";
            foreach ($arrData as $data) {
                $this->insert($sql, [$this->intConsecutivo, intval($data)]);
            }
        }

        private function insertIndicadores($arrData){
            $this->delete("DELETE FROM plan_indicativo_det_indicadores WHERE plan_id = ?", [$this->intConsecutivo]);
            $this->delete("DELETE FROM plan_indicativo_det_metas WHERE plan_id = ?", [$this->intConsecutivo]);

            $sqlInd = "INSERT INTO plan_indicativo_det_indicadores (codigo, nombre, tipo, plan_id, unidad) VALUES(?, ?, ?, ?, ?)";
            $sqlMeta = "INSERT INTO plan_indicativo_det_metas (codigo, nombre, cantidad, unidad, cuatrenio, indicador, plan_id, tipo_linea, linea_base, tendencia) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            foreach ($arrData as $data) {
                $metas = isset($data['metas']) && is_array($data['metas']) ? $data['metas'] : [];

                $this->insert($sqlInd, [
                    $data['codigo'],
                    $data['nombre'],
                    $data['tipo'],
                    $this->intConsecutivo,
                    $data['unidad']
                ]);

                foreach ($metas as $meta) {
                    $this->insert($sqlMeta, [
                        $meta['codigo'],
                        $meta['nombre'],
                        $meta['cantidad'],
                        $meta['unidad'],
                        json_encode($meta['cuatrenio'], JSON_UNESCAPED_UNICODE),
                        $data['codigo'],
                        $this->intConsecutivo,
                        $meta['tipo_linea'],
                        $meta['linea_base'],
                        $meta['tendencia'],
                    ]);
                }
            }
        }

        public function selectDatos($intConsecutivo){
            $this->intConsecutivo = intval($intConsecutivo);
            $sql = "SELECT cab.*,
            CONCAT(cab.programa, pro.codigo_subprograma) AS subprograma,
            pro.nombre AS nombre_programa,
            (SELECT se.nombre FROM ccpetsectores se WHERE se.codigo = cab.sector LIMIT 1) AS nombre_sector,
            pg.vigencia_inicial,
            pg.vigencia_final
            FROM plan_indicativo_cab cab
            INNER JOIN plan_pdt pdt ON pdt.id = cab.pdt_id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            WHERE cab.id = ?
            GROUP BY cab.id";
            $request = $this->select($sql, [$this->intConsecutivo]);

            if(!empty($request)){
                $sql = "SELECT linea_id FROM plan_indicativo_det_lineas WHERE plan_id = ?";
                $lineas = $this->select_all($sql, [$this->intConsecutivo]);
                $arrLineas = [];
                foreach ($lineas as $linea) {
                    $arrLineas[] = $linea['linea_id'];
                }

                $arrCuatrenio = [];
                $vigenciaInicial = intval($request['vigencia_inicial']);
                $vigenciaFinal = intval($request['vigencia_final']);
                for ($i = $vigenciaInicial; $i <= $vigenciaFinal; $i++) {
                    $arrCuatrenio[] = ["periodo" => $i, "cantidad" => 0, "observaciones" => ""];
                }

                $sql = "SELECT * FROM plan_indicativo_det_indicadores WHERE plan_id = ?";
                $arrIndicadores = $this->select_all($sql, [$this->intConsecutivo]);

                foreach ($arrIndicadores as &$indicador) {
                    $sql = "SELECT * FROM plan_indicativo_det_metas WHERE indicador = ? AND plan_id = ?";
                    $metas = $this->select_all($sql, [$indicador['codigo'], $this->intConsecutivo]);
                    foreach ($metas as &$meta) {
                        $meta['cuatrenio'] = json_decode($meta['cuatrenio'], true) ?: [];
                    }
                    unset($meta);

                    $indicador['metas'] = $metas;
                    $indicador['sector'] = $request['sector'];
                    $indicador['programa'] = $request['programa'];
                    $indicador['meta'] = [
                        "tipo" => $indicador['tipo'],
                        "indicador" => $indicador['codigo'],
                        "codigo" => "",
                        "linea_base" => 0,
                        "tipo_linea" => "",
                        "tendencia" => "",
                        "nombre" => $indicador['nombre'],
                        "cantidad" => 0,
                        "unidad" => $indicador['unidad'],
                        "cuatrenio" => $arrCuatrenio
                    ];
                }
                unset($indicador);

                $request['lineas'] = $arrLineas;
                $request['cuatrenio'] = $arrCuatrenio;
                $request['indicadores'] = $arrIndicadores;
            }
            return $request;
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strSubprograma,$strNombre){
            $intPaginasNum = intval($intPaginas);
            $intPaginaActual = max(1, intval($intPaginaNow));
            $limit = "";
            $intInicio = ($intPaginaActual - 1) * $intPaginasNum;

            if($intPaginasNum > 0){
                $limit = " LIMIT $intInicio,$intPaginasNum";
            }

            $params = [
                $intCodigo . "%",
                $strSector . "%",
                $strSector . "%",
                $strPrograma . "%",
                $strPrograma . "%",
                $strSubprograma . "%",
                $strSubprograma . "%",
                $strNombre . "%"
            ];

            $whereSql = "WHERE cab.id LIKE ?
                AND (cab.sector LIKE ? OR se.nombre LIKE ?)
                AND (cab.programa LIKE ? OR pro.nombre LIKE ?)
                AND (CONCAT(cab.programa, pro.codigo_subprograma) LIKE ? OR pro.nombre_subprograma LIKE ?)
                AND pdt.nombre_pdt LIKE ?";

            $sql = "SELECT 
            cab.id,
            cab.sector,
            cab.programa,
            CONCAT(cab.programa, pro.codigo_subprograma) AS subprograma,
            pdt.nombre_pdt AS nombre_plan,
            pro.nombre AS nombre_programa,
            pro.nombre_subprograma,
            se.nombre AS nombre_sector,
            cab.estado
            FROM plan_indicativo_cab cab
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            $whereSql
            GROUP BY cab.id
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT COUNT(DISTINCT cab.id) AS total
            FROM plan_indicativo_cab cab
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            $whereSql";

            $request = $this->select_all($sql, $params);

            if (!empty($request)) {
                $planIds = array_map(intval(...), array_column($request, 'id'));
                $placeholders = implode(',', array_fill(0, count($planIds), '?'));

                $sqlLineas = "SELECT cab.plan_id, li.nombre
                              FROM plan_indicativo_det_lineas cab
                              INNER JOIN plan_eje_estrategico li ON cab.linea_id = li.id
                              WHERE cab.plan_id IN ($placeholders)";
                $rowsLineas = $this->select_all($sqlLineas, $planIds);
                $mapLineas = [];
                foreach ($rowsLineas as $row) {
                    $mapLineas[$row['plan_id']][] = $row['nombre'];
                }

                $sqlInd = "SELECT plan_id, codigo, nombre
                           FROM plan_indicativo_det_indicadores
                           WHERE plan_id IN ($placeholders)";
                $rowsInd = $this->select_all($sqlInd, $planIds);
                $mapInd = [];
                foreach ($rowsInd as $row) {
                    $mapInd[$row['plan_id']][] = formatCodigo($row['codigo'], [2, 2, 3, 2]) . "-" . $row['nombre'];
                }

                foreach ($request as &$data) {
                    $pid = $data['id'];
                    $data['lineas'] = isset($mapLineas[$pid]) ? implode(", ", $mapLineas[$pid]) : "";
                    $data['indicadores'] = isset($mapInd[$pid]) ? implode(", ", $mapInd[$pid]) : "";
                }
                unset($data);
            }

            $rowTotal = $this->select($sqlTotal, $params);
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

        public function selectProgramas(){
            $sql = "SELECT codigo, nombre, codigo_subprograma, nombre_subprograma
                    FROM ccpetprogramas
                    WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
            return $this->select_all($sql);
        }

        public function selectLineasEstrategicas($id){
            $sql = "SELECT id, nombre FROM plan_eje_estrategico WHERE pdt_id = ? AND estado = 'S'";
            return $this->select_all($sql, [intval($id)]);
        }

        public function selectPlanes() {
            $sql = "SELECT P.id,
            P.nombre_pdt AS nombre,
            PG.vigencia_inicial,
            PG.vigencia_final,
            CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo
            FROM plan_pdt AS P
            INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
            WHERE P.estado = 'S' ORDER BY P.id";
            return $this->select_all($sql);
        }
    }
?>
