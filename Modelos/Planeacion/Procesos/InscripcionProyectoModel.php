<?php
    class InscripcionProyectoModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        function __construct(){
            parent::__construct();
        }

        private function tieneCertificados(int $bancoProyectoId): bool{
            $sql = "SELECT det.banco_proyecto_id
                    FROM plan_certificado_metas det
                    INNER JOIN plan_banco_proyectos ban ON det.banco_proyecto_id = ban.id
                    INNER JOIN contrasolicitudproyecto cab ON cab.codigo = det.cab_id
                    WHERE det.banco_proyecto_id = ? AND cab.estado = 'CE'
                    LIMIT 1";
            return !empty($this->select($sql, [$bancoProyectoId]));
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intBpin = intval($this->arrData['id']);
            $strFecha = strClean($this->arrData['fecha']);
            $intValor = floatval($this->arrData['valor_proyecto'] ?? 0);
            $intVigencia = intval(explode("-", $strFecha)[0]);

            $sql = "SELECT id FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = ? AND estado = 'S'";
            $existe = $this->select_all($sql, [$intBpin]);

            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use ($intBpin, $intVigencia, $strFecha, $intValor) {
                $sql = "INSERT INTO plan_inscripcion_proyectos(banco_proyecto_id, vigencia, fecha, valor, estado) VALUES(?, ?, ?, ?, ?)";
                $id = $this->insert($sql, [$intBpin, $intVigencia, $strFecha, $intValor, 'S']);
                if ($id > 0) {
                    $this->update("UPDATE plan_banco_proyectos SET inscrito = ? WHERE id = ?", [1, $intBpin]);
                }
                return $id;
            });
        }

        public function updateDatos($id,$arrData){
            $this->arrData = $arrData;
            $this->intConsecutivo = intval($id);

            $actual = $this->select(
                "SELECT id, banco_proyecto_id, estado FROM plan_inscripcion_proyectos WHERE id = ?",
                [$this->intConsecutivo]
            );
            if (empty($actual)) {
                return 0;
            }
            if ($actual['estado'] !== 'S' || $this->tieneCertificados(intval($actual['banco_proyecto_id']))) {
                return "bloqueado";
            }

            $intBpin = intval($this->arrData['id']);
            $strFecha = strClean($this->arrData['fecha']);
            $intValor = floatval($this->arrData['valor_proyecto'] ?? 0);
            $intVigencia = intval(explode("-", $strFecha)[0]);

            // Regla de negocio: un proyecto puede tener una única inscripción activa para todo el cuatrenio
            $sql = "SELECT id FROM plan_inscripcion_proyectos WHERE id != ? AND banco_proyecto_id = ? AND estado = 'S'";
            $existe = $this->select_all($sql, [$this->intConsecutivo, $intBpin]);

            if(!empty($existe)){
                return "existe";
            }

            $prevBpin = intval($actual['banco_proyecto_id']);
            return $this->transaction(function() use ($intBpin, $prevBpin, $intVigencia, $strFecha, $intValor) {
                $sql = "UPDATE plan_inscripcion_proyectos SET banco_proyecto_id = ?, vigencia = ?, fecha = ?, valor = ? WHERE id = ?";
                $updated = $this->update($sql, [$intBpin, $intVigencia, $strFecha, $intValor, $this->intConsecutivo]);
                if ($updated) {
                    $this->update("UPDATE plan_banco_proyectos SET inscrito = ? WHERE id = ?", [1, $intBpin]);
                    if ($prevBpin !== $intBpin) {
                        $otros = $this->select(
                            "SELECT id FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = ? AND estado = 'S' LIMIT 1",
                            [$prevBpin]
                        );
                        if (empty($otros)) {
                            $this->update("UPDATE plan_banco_proyectos SET inscrito = ? WHERE id = ?", [0, $prevBpin]);
                        }
                    }
                }
                return $updated;
            });
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strBpin){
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
                $strBpin . "%"
            ];

            $whereSql = "WHERE cer.id LIKE ?
                AND (cab.sector LIKE ? OR se.nombre LIKE ?)
                AND (cab.programa LIKE ? OR pro.nombre LIKE ?)
                AND cab.bpin LIKE ?";

            $sql = "SELECT
            cer.id,
            cer.banco_proyecto_id,
            cab.bpin,
            cab.sector,
            cab.objeto,
            cab.programa,
            cab.subprograma,
            cer.valor,
            pdt.nombre_pdt AS nombre_plan,
            pro.nombre AS nombre_programa,
            se.nombre AS nombre_sector,
            cab.estado,
            cer.estado AS estado_inscripcion,
            cab.estado_proyecto,
            cer.vigencia,
            cab.dependencia,
            cab.seccion,
            sec.nombre AS nombre_seccion,
            dep.nombre AS nombre_dependencia,
            DATE_FORMAT(cer.fecha,'%d/%m/%Y') AS fecha,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo
            FROM plan_inscripcion_proyectos cer
            INNER JOIN plan_banco_proyectos cab ON cab.id = cer.banco_proyecto_id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
            $whereSql
            GROUP BY cer.id
            ORDER BY cer.id DESC $limit";

            $sqlTotal = "SELECT COUNT(DISTINCT cer.id) AS total
            FROM plan_inscripcion_proyectos cer
            INNER JOIN plan_banco_proyectos cab ON cab.id = cer.banco_proyecto_id
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            $whereSql";

            $request = $this->select_all($sql, $params);

            foreach ($request as &$data) {
                if ($data['estado_inscripcion'] === 'S' && $this->tieneCertificados(intval($data['banco_proyecto_id']))) {
                    $data['estado_inscripcion'] = "A";
                }
            }
            unset($data);

            $rowTotal = $this->select($sqlTotal, $params);
            $totalRecords = isset($rowTotal['total']) ? intval($rowTotal['total']) : 0;

            $totalPages = ($intPaginasNum > 0 && $totalRecords > 0) ? intval(ceil($totalRecords / $intPaginasNum)) : 1;
            $totalPages = $totalPages <= 0 ? 1 : $totalPages;

            $startPage = max(1, $intPaginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $totalPages) {
                $startPage = max(1, $totalPages - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);
            return array("data"=>$request,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPages);
        }

        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT cab.id AS id_certificado,
            cab.fecha,
            cab.valor,
            ban.bpin,
            cab.estado,
            cab.vigencia,
            ban.seccion,
            ban.dependencia,
            sec.nombre AS nombre_seccion,
            dep.nombre AS nombre_dependencia,
            cab.banco_proyecto_id
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos ban ON cab.banco_proyecto_id = ban.id
            LEFT JOIN pptouniejecu sec ON sec.id_cc = ban.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = ban.dependencia AND YEAR(ban.fecha_registro) = dep.vigencia
            WHERE cab.id = ?
            GROUP BY cab.id";
            $request = $this->select($sql, [$this->intConsecutivo]);

            if(!empty($request)){
                $idBpin = intval($request['banco_proyecto_id']);
                $resProyecto = getPaginacionBancoProyectos(1, 1, "", "", "", false, true, $idBpin);
                $arrProyecto = isset($resProyecto['data'][0]) ? $resProyecto['data'][0] : [];

                if (empty($arrProyecto)) {
                    return [];
                }

                $arrProyecto['estado_inscripcion'] = $request['estado'];
                $arrProyecto['fecha'] = $request['fecha'];
                $arrProyecto['valor'] = $request['valor'];
                $arrProyecto['id_certificado'] = $request['id_certificado'];
                $arrProyecto['seccion'] = $request['seccion'];
                $arrProyecto['dependencia'] = $request['dependencia'];
                $arrProyecto['nombre_dependencia'] = $request['nombre_dependencia'];
                $arrProyecto['nombre_seccion'] = $request['nombre_seccion'];

                if ($request['estado'] === 'S' && $this->tieneCertificados($idBpin)) {
                    $arrProyecto['estado_inscripcion'] = "A";
                }
                return $arrProyecto;
            }
            return $request;
        }

        public function deleteDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $actual = $this->select(
                "SELECT id, banco_proyecto_id, estado FROM plan_inscripcion_proyectos WHERE id = ?",
                [$this->intConsecutivo]
            );

            if (empty($actual)) {
                return "no_existe";
            }
            if ($actual['estado'] === 'N') {
                return "ya_anulado";
            }

            $bancoProyectoId = intval($actual['banco_proyecto_id']);
            if ($this->tieneCertificados($bancoProyectoId)) {
                return "con_certificado";
            }

            return $this->transaction(function() use ($bancoProyectoId) {
                $updated = $this->update(
                    "UPDATE plan_inscripcion_proyectos SET estado = ? WHERE id = ?",
                    ["N", $this->intConsecutivo]
                );
                if ($updated) {
                    $otros = $this->select(
                        "SELECT id FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = ? AND estado = 'S' LIMIT 1",
                        [$bancoProyectoId]
                    );
                    if (empty($otros)) {
                        $this->update(
                            "UPDATE plan_banco_proyectos SET inscrito = ? WHERE id = ?",
                            [0, $bancoProyectoId]
                        );
                    }
                }
                return $updated;
            });
        }
    }
?>
