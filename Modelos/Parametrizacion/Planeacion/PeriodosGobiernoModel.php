<?php
    class PeriodosGobiernoModel extends Mysql{
        public function __construct(){
            parent::__construct();
        }

        private function existeTraslape(int $vigIni, int $vigFin, int $excludeId = 0): bool{
            $sql = "SELECT id FROM para_periodos_gobierno
                    WHERE estado = 'S' AND id != ?
                    AND vigencia_inicial <= ? AND vigencia_final >= ?
                    LIMIT 1";
            return !empty($this->select($sql, [$excludeId, $vigFin, $vigIni]));
        }

        private function tienePlanesActivos(int $periodoId): bool{
            $sql = "SELECT id FROM plan_pdt WHERE periodo_gobierno_id = ? AND estado = 'S' LIMIT 1";
            return !empty($this->select($sql, [$periodoId]));
        }

        public function insertDatos(int $vigIni, int $vigFin){
            if(($vigFin - $vigIni) !== 3){
                return "duracion_invalida";
            }
            if($this->existeTraslape($vigIni, $vigFin, 0)){
                return "traslape";
            }

            return $this->transaction(function() use ($vigIni, $vigFin){
                $row = $this->select("SELECT COALESCE(MAX(id), 0) + 1 AS siguiente FROM para_periodos_gobierno");
                $consecutivo = isset($row['siguiente']) ? intval($row['siguiente']) : 1;

                $sql = "INSERT INTO para_periodos_gobierno (id, vigencia_inicial, vigencia_final, estado) VALUES (?, ?, ?, ?)";
                $res = $this->insert($sql, [$consecutivo, $vigIni, $vigFin, 'S']);
                return $res > 0 ? $consecutivo : 0;
            });
        }

        public function updateDatos(int $id, int $vigIni, int $vigFin){
            if(($vigFin - $vigIni) !== 3){
                return "duracion_invalida";
            }

            $actual = $this->select("SELECT id, estado FROM para_periodos_gobierno WHERE id = ?", [$id]);
            if(empty($actual)){
                return "no_existe";
            }

            if($actual['estado'] === 'S' && $this->existeTraslape($vigIni, $vigFin, $id)){
                return "traslape";
            }

            return $this->transaction(function() use ($id, $vigIni, $vigFin){
                $sql = "UPDATE para_periodos_gobierno SET vigencia_inicial = ?, vigencia_final = ? WHERE id = ?";
                return $this->update($sql, [$vigIni, $vigFin, $id]);
            });
        }

        public function updateEstado(int $id, string $nuevoEstado){
            $actual = $this->select(
                "SELECT id, vigencia_inicial, vigencia_final, estado FROM para_periodos_gobierno WHERE id = ?",
                [$id]
            );
            if(empty($actual)){
                return "no_existe";
            }

            if($nuevoEstado === 'N' && $this->tienePlanesActivos($id)){
                return "en_uso";
            }
            if($nuevoEstado === 'S' && $this->existeTraslape(intval($actual['vigencia_inicial']), intval($actual['vigencia_final']), $id)){
                return "traslape";
            }

            return $this->transaction(function() use ($id, $nuevoEstado){
                $sql = "UPDATE para_periodos_gobierno SET estado = ? WHERE id = ?";
                return $this->update($sql, [$nuevoEstado, $id]);
            });
        }

        public function selectDatos(int $id){
            $sql = "SELECT id, vigencia_inicial, vigencia_final, estado,
                    (SELECT COUNT(*) FROM plan_pdt WHERE periodo_gobierno_id = para_periodos_gobierno.id AND estado = 'S') AS total_planes
                    FROM para_periodos_gobierno
                    WHERE id = ?";
            return $this->select($sql, [$id]);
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
                $whereParts[] = "pg.id LIKE ?";
                $params[] = $strCodigo."%";
            }
            if($strBuscar !== ''){
                $whereParts[] = "(pg.vigencia_inicial LIKE ? OR pg.vigencia_final LIKE ? OR CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) LIKE ?)";
                $like = "%".$strBuscar."%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }
            if($strEstado === 'S' || $strEstado === 'N'){
                $whereParts[] = "pg.estado = ?";
                $params[] = $strEstado;
            }

            $whereSql = implode(" AND ", $whereParts);

            $sql = "SELECT pg.id, pg.vigencia_inicial, pg.vigencia_final, pg.estado,
                    (SELECT COUNT(*) FROM plan_pdt pdt WHERE pdt.periodo_gobierno_id = pg.id AND pdt.estado = 'S') AS total_planes
                    FROM para_periodos_gobierno pg
                    WHERE $whereSql
                    ORDER BY pg.vigencia_inicial DESC, pg.id DESC $limit";

            $sqlTotal = "SELECT COUNT(*) AS total FROM para_periodos_gobierno pg WHERE $whereSql";

            $request = $this->select_all($sql, $params);
            foreach($request as &$row){
                $row['is_status'] = $row['estado'] === 'S' ? 1 : 0;
            }
            unset($row);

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
