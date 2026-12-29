<?php
    class LineasEstrategicasModel extends Mysql{
        function __construct(){
            parent::__construct();
        }

        public function selectPlanesActivos(int $incluirId = 0): array{
            if($incluirId > 0){
                $sql = "SELECT P.id, P.nombre_pdt,
                        CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo
                        FROM plan_pdt AS P
                        INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                        WHERE P.estado = 'S' OR P.id = ?
                        ORDER BY PG.vigencia_inicial DESC, P.id DESC";
                return $this->select_all($sql, [$incluirId]);
            }
            $sql = "SELECT P.id, P.nombre_pdt,
                    CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo
                    FROM plan_pdt AS P
                    INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                    WHERE P.estado = 'S'
                    ORDER BY PG.vigencia_inicial DESC, P.id DESC";
            return $this->select_all($sql);
        }

        public function selectConsecutivos(): array{
            return $this->select_all("SELECT id FROM plan_eje_estrategico WHERE estado = 'S' ORDER BY id ASC");
        }

        public function insertDatos(array $arrData){
            $pdtId = intval($arrData['pdt_id']);
            $nombre = mb_strtoupper(strClean($arrData['nombre']), 'UTF-8');
            $descripcion = mb_strtoupper(strClean($arrData['descripcion']), 'UTF-8');
            $prioridad = intval($arrData['prioridad']);
            $color = strClean($arrData['color']);

            $pdt = $this->select("SELECT id FROM plan_pdt WHERE id = ? AND estado = 'S'", [$pdtId]);
            if(empty($pdt)){
                return "pdt_invalido";
            }

            $existe = $this->select(
                "SELECT id FROM plan_eje_estrategico WHERE pdt_id = ? AND nombre = ? AND estado = 'S' LIMIT 1",
                [$pdtId, $nombre]
            );
            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use ($pdtId, $nombre, $descripcion, $prioridad, $color){
                $sql = "INSERT INTO plan_eje_estrategico (pdt_id, nombre, descripcion, prioridad, color_representativo, estado)
                        VALUES (?, ?, ?, ?, ?, ?)";
                return $this->insert($sql, [$pdtId, $nombre, $descripcion, $prioridad, $color, 'S']);
            });
        }

        public function updateDatos(int $id, array $arrData){
            $actual = $this->select("SELECT id, estado FROM plan_eje_estrategico WHERE id = ?", [$id]);
            if(empty($actual)){
                return "no_existe";
            }

            $pdtId = intval($arrData['pdt_id']);
            $nombre = mb_strtoupper(strClean($arrData['nombre']), 'UTF-8');
            $descripcion = mb_strtoupper(strClean($arrData['descripcion']), 'UTF-8');
            $prioridad = intval($arrData['prioridad']);
            $color = strClean($arrData['color']);

            $pdt = $this->select("SELECT id FROM plan_pdt WHERE id = ?", [$pdtId]);
            if(empty($pdt)){
                return "pdt_invalido";
            }

            $existe = $this->select(
                "SELECT id FROM plan_eje_estrategico WHERE pdt_id = ? AND nombre = ? AND estado = 'S' AND id != ? LIMIT 1",
                [$pdtId, $nombre, $id]
            );
            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use ($id, $pdtId, $nombre, $descripcion, $prioridad, $color){
                $sql = "UPDATE plan_eje_estrategico
                        SET pdt_id = ?, nombre = ?, descripcion = ?, prioridad = ?, color_representativo = ?
                        WHERE id = ?";
                return $this->update($sql, [$pdtId, $nombre, $descripcion, $prioridad, $color, $id]);
            });
        }

        public function deleteDatos(int $id){
            $actual = $this->select("SELECT id, estado FROM plan_eje_estrategico WHERE id = ?", [$id]);
            if(empty($actual)){
                return "no_existe";
            }
            if($actual['estado'] === 'N'){
                return "ya_inactivo";
            }

            $enUso = $this->select(
                "SELECT dl.plan_id
                 FROM plan_indicativo_det_lineas dl
                 INNER JOIN plan_indicativo_cab pic ON pic.id = dl.plan_id
                 WHERE dl.linea_id = ? AND pic.estado = 'S'
                 LIMIT 1",
                [$id]
            );
            if(!empty($enUso)){
                return "en_uso";
            }

            return $this->transaction(function() use ($id){
                return $this->update("UPDATE plan_eje_estrategico SET estado = ? WHERE id = ?", ['N', $id]);
            });
        }

        public function selectDatos(int $id){
            $sql = "SELECT id, pdt_id, nombre, descripcion, prioridad, color_representativo, estado
                    FROM plan_eje_estrategico
                    WHERE id = ?";
            return $this->select($sql, [$id]);
        }

        public function selectBuscar(int $intPaginas, int $intPaginaNow, string $strCodigo, int $intPdt, string $strBuscar, string $strEstado){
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
                $codLimpio = preg_replace('/^LE-?/i', '', $strCodigo);
                $whereParts[] = "E.id LIKE ?";
                $params[] = $codLimpio."%";
            }
            if($intPdt > 0){
                $whereParts[] = "E.pdt_id = ?";
                $params[] = $intPdt;
            }
            if($strBuscar !== ''){
                $whereParts[] = "(E.nombre LIKE ? OR E.descripcion LIKE ? OR pdt.nombre_pdt LIKE ?)";
                $like = "%".$strBuscar."%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if($strEstado === 'S' || $strEstado === 'N'){
                $whereParts[] = "E.estado = ?";
                $params[] = $strEstado;
            }

            $whereSql = implode(" AND ", $whereParts);

            $sql = "SELECT E.id, E.pdt_id, pdt.nombre_pdt,
                    CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo,
                    E.nombre, E.descripcion, E.prioridad, E.color_representativo, E.estado
                    FROM plan_eje_estrategico AS E
                    INNER JOIN plan_pdt AS pdt ON E.pdt_id = pdt.id
                    INNER JOIN para_periodos_gobierno AS PG ON pdt.periodo_gobierno_id = PG.id
                    WHERE $whereSql
                    ORDER BY E.pdt_id DESC, E.prioridad ASC, E.id DESC $limit";

            $sqlTotal = "SELECT COUNT(*) AS total
                         FROM plan_eje_estrategico AS E
                         INNER JOIN plan_pdt AS pdt ON E.pdt_id = pdt.id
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
