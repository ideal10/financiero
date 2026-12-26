<?php
    class BancoProyectosModel extends Mysql{
        private $intConsecutivo;
        private $arrData;

        public function __construct(){
            parent::__construct();
        }

        public function selectPlanes(){
            $sql = "SELECT P.id,
                    P.nombre_pdt AS nombre,
                    PG.vigencia_inicial,
                    PG.vigencia_final,
                    CONCAT(PG.vigencia_inicial, ' - ', PG.vigencia_final) AS periodo
                    FROM plan_pdt AS P
                    INNER JOIN para_periodos_gobierno AS PG ON P.periodo_gobierno_id = PG.id
                    WHERE P.estado = 'S'
                    ORDER BY P.id DESC";
            return $this->select_all($sql);
        }

        public function insertDatos($arrData){
            $this->arrData = $arrData;
            $intPlan = intval($this->arrData['plan']);
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);
            $strSubprograma = strClean($this->arrData['subprograma']);
            $strEstado = strClean($this->arrData['estado'] ?? 'S');
            $strSeccion = strClean($this->arrData['seccion']);
            $strDependencia = strClean($this->arrData['dependencia']);
            $strEstadoProyecto = strClean($this->arrData['estado_proyecto']);
            $strBpin = strClean($this->arrData['bpin']);
            $strObjeto = strClean($this->arrData['objeto']);
            $strFecha = strClean($this->arrData['fecha_registro']);
            $intInscrito = 0;
            $intResponsable = intval($this->arrData['responsable']);

            $sql = "SELECT id FROM plan_banco_proyectos
                    WHERE pdt_id = ? AND bpin = ? AND seccion = ? AND dependencia = ? AND estado = 'S'";
            $existe = $this->select_all($sql, [$intPlan, $strBpin, $strSeccion, $strDependencia]);

            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use (
                $intPlan, $strSector, $strPrograma, $strSubprograma, $strBpin,
                $strSeccion, $strDependencia, $strObjeto, $strEstadoProyecto,
                $strEstado, $strFecha, $intInscrito, $intResponsable
            ) {
                $sql = "INSERT INTO plan_banco_proyectos(pdt_id,sector,programa,subprograma,bpin,
                    seccion,dependencia,objeto,estado_proyecto,estado,fecha_registro,inscrito,responsable)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)";
                $data = [
                    $intPlan,
                    $strSector,
                    $strPrograma,
                    $strSubprograma,
                    $strBpin,
                    $strSeccion,
                    $strDependencia,
                    $strObjeto,
                    $strEstadoProyecto,
                    $strEstado,
                    $strFecha,
                    $intInscrito,
                    $intResponsable
                ];
                $id = $this->insert($sql, $data);
                if ($id > 0) {
                    $this->intConsecutivo = intval($id);
                    $this->insertDatosDet();
                }
                return $id;
            });
        }

        public function insertDatosDet(){
            $this->delete("DELETE FROM plan_banco_proyectos_det WHERE banco_proyecto_id = ?", [$this->intConsecutivo]);
            $this->delete("DELETE FROM plan_banco_proyectos_det_actividades WHERE banco_proyecto_id = ?", [$this->intConsecutivo]);

            $sqlDet = "INSERT INTO plan_banco_proyectos_det(
                banco_proyecto_id,
                indicador,
                fuente,
                inicial,
                adicion,
                reduccion,
                credito,
                contracredito,
                valor,
                meta,
                medio_pago,
                vigencia
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)";

            $rubros = isset($this->arrData['rubros']) && is_array($this->arrData['rubros']) ? $this->arrData['rubros'] : [];
            foreach ($rubros as $rubro) {
                $data = [
                    $this->intConsecutivo,
                    $rubro['indicador'],
                    $rubro['codigo'],
                    $rubro['inicial'],
                    $rubro['adicion'],
                    $rubro['reduccion'],
                    $rubro['credito'],
                    $rubro['contracredito'],
                    $rubro['valor'],
                    $rubro['codigo_meta'],
                    $rubro['medio_pago'],
                    $rubro['vigencia'],
                ];
                $this->insert($sqlDet, $data);
            }

            $sqlAct = "INSERT INTO plan_banco_proyectos_det_actividades(banco_proyecto_id,indicador,descripcion) VALUES(?,?,?)";
            $indicadores = isset($this->arrData['indicadores']) && is_array($this->arrData['indicadores']) ? $this->arrData['indicadores'] : [];
            foreach ($indicadores as $indicador) {
                $actividades = isset($indicador['actividades']) && is_array($indicador['actividades']) ? $indicador['actividades'] : [];
                foreach ($actividades as $actividad) {
                    $data = [
                        $this->intConsecutivo,
                        $actividad['indicador'],
                        $actividad['descripcion'],
                    ];
                    $this->insert($sqlAct, $data);
                }
            }
        }

        public function updateDatos($id,$arrData){
            $this->intConsecutivo = intval($id);
            $this->arrData = $arrData;
            $intPlan = intval($this->arrData['plan']);
            $strSector = strClean($this->arrData['sector']);
            $strPrograma = strClean($this->arrData['programa']);
            $strSubprograma = strClean($this->arrData['subprograma']);
            $strEstado = strClean($this->arrData['estado'] ?? 'S');
            $strSeccion = strClean($this->arrData['seccion']);
            $strDependencia = strClean($this->arrData['dependencia']);
            $strEstadoProyecto = strClean($this->arrData['estado_proyecto']);
            $strBpin = strClean($this->arrData['bpin']);
            $strObjeto = strClean($this->arrData['objeto']);
            $strFechaRegistro = strClean($this->arrData['fecha_registro']);
            $strFechaActualizacion = date('Y-m-d');
            $intResponsable = intval($this->arrData['responsable']);

            $sql = "SELECT id FROM plan_banco_proyectos
                    WHERE pdt_id = ? AND bpin = ? AND id != ? AND seccion = ? AND dependencia = ? AND estado = 'S'";
            $existe = $this->select($sql, [$intPlan, $strBpin, $this->intConsecutivo, $strSeccion, $strDependencia]);

            if(!empty($existe)){
                return "existe";
            }

            return $this->transaction(function() use (
                $intPlan, $strSector, $strPrograma, $strSubprograma, $strBpin,
                $strSeccion, $strDependencia, $strObjeto, $strEstadoProyecto,
                $strEstado, $strFechaRegistro, $strFechaActualizacion, $intResponsable
            ) {
                $sqlInsc = "SELECT id FROM plan_inscripcion_proyectos WHERE banco_proyecto_id = ? AND estado = 'S'";
                $intInscrito = empty($this->select($sqlInsc, [$this->intConsecutivo])) ? 0 : 1;

                $sql = "UPDATE plan_banco_proyectos SET pdt_id=?,sector=?,programa=?,subprograma=?,bpin=?,
                    seccion=?,dependencia=?,objeto=?,estado_proyecto=?,estado=?,fecha_registro=?,fecha_actualizacion=?,inscrito=?,responsable=?
                    WHERE id = ?";
                $data = [
                    $intPlan,
                    $strSector,
                    $strPrograma,
                    $strSubprograma,
                    $strBpin,
                    $strSeccion,
                    $strDependencia,
                    $strObjeto,
                    $strEstadoProyecto,
                    $strEstado,
                    $strFechaRegistro,
                    $strFechaActualizacion,
                    $intInscrito,
                    $intResponsable,
                    $this->intConsecutivo
                ];
                $updated = $this->update($sql, $data);
                if ($updated) {
                    $this->insertDatosDet();
                }
                return $updated;
            });
        }

        public function selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSector,$strPrograma,$strSubprograma,$strBpin){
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
                $strBpin . "%"
            ];

            $whereSql = "WHERE cab.id LIKE ?
                AND (cab.sector LIKE ? OR se.nombre LIKE ?)
                AND (cab.programa LIKE ? OR pro.nombre LIKE ?)
                AND (cab.subprograma LIKE ? OR pro.nombre_subprograma LIKE ?)
                AND cab.bpin LIKE ?";

            $sql = "SELECT
            cab.id,
            cab.bpin,
            cab.sector,
            cab.seccion,
            cab.dependencia,
            sec.nombre AS nombre_seccion,
            dep.nombre AS nombre_dependencia,
            cab.objeto,
            cab.programa,
            cab.inscrito,
            cab.subprograma,
            pdt.nombre_pdt AS nombre_plan,
            pro.nombre AS nombre_programa,
            pro.nombre_subprograma,
            se.nombre AS nombre_sector,
            cab.estado,
            cab.estado_proyecto,
            ar.nombrearea AS responsable,
            DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') AS fecha_registro,
            DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') AS fecha_actualizacion,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo
            FROM plan_banco_proyectos cab
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            LEFT JOIN pptouniejecu sec ON sec.id_cc = cab.seccion
            LEFT JOIN pptoseccion_presupuestal dep ON dep.id_seccion_presupuestal = cab.dependencia AND YEAR(cab.fecha_registro) = dep.vigencia
            LEFT JOIN planacareas ar ON ar.codarea = cab.responsable
            $whereSql
            GROUP BY cab.id
            ORDER BY cab.id DESC $limit";

            $sqlTotal = "SELECT COUNT(DISTINCT cab.id) AS total
            FROM plan_banco_proyectos cab
            INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
            INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id
            INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN ccpetsectores se ON cab.sector = se.codigo
            $whereSql";

            $request = $this->select_all($sql, $params);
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

        public function selectDatos(int $intConsecutivo){
            $this->intConsecutivo = $intConsecutivo;
            $sql = "SELECT
                cab.id,
                cab.bpin,
                cab.seccion,
                cab.dependencia,
                cab.estado_proyecto,
                cab.estado,
                cab.fecha_registro,
                cab.fecha_actualizacion,
                cab.objeto,
                cab.pdt_id AS plan,
                cab.sector,
                cab.programa,
                cab.subprograma,
                cab.inscrito,
                cab.responsable,
                pro.nombre AS nombre_programa,
                pro.nombre_subprograma,
                se.nombre AS nombre_sector
            FROM
                plan_banco_proyectos cab
            INNER JOIN
                ccpetprogramas pro ON cab.programa = pro.codigo
            INNER JOIN
                ccpetsectores se ON cab.sector = se.codigo
            WHERE
                cab.id = ?
            GROUP BY cab.id";

            $request = $this->select($sql, [$this->intConsecutivo]);
            if(!empty($request)){
                $version = getVersionFuentesCcpet();
                $strPrograma = $request['programa'];
                $intPlan = intval($request['plan']);
                $arrIndicadores = getIndicadores($strPrograma, $intPlan);
                $arrRubros = [];
                foreach ($arrIndicadores as &$indicador) {
                    $metas = $indicador['metas'];
                    $sql = "SELECT
                        id AS codigo,
                        descripcion,
                        indicador
                    FROM
                        plan_banco_proyectos_det_actividades
                    WHERE
                        banco_proyecto_id = ? AND
                        indicador = ?";

                    $arrActividades = $this->select_all($sql, [$this->intConsecutivo, $indicador['codigo']]);

                    foreach ($metas as &$meta) {
                        $sql = "SELECT
                            det.fuente AS codigo,
                            f.nombre,
                            det.inicial,
                            det.adicion,
                            det.reduccion,
                            det.credito,
                            det.contracredito,
                            det.valor,
                            det.indicador,
                            det.meta,
                            det.medio_pago,
                            det.vigencia
                        FROM
                            plan_banco_proyectos_det det
                        INNER JOIN
                            ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
                        WHERE
                            det.banco_proyecto_id = ? AND
                            f.version = ? AND
                            det.indicador = ? AND
                            det.meta = ?";

                        $arrFuentes = $this->select_all($sql, [$this->intConsecutivo, $version, $indicador['codigo'], $meta['codigo']]);
                        $total = 0;
                        foreach ($arrFuentes as &$fuente) {
                            $total += floatval($fuente['valor']);
                            $fuente['valor_formato'] = formatNum($fuente['valor']);
                            array_push($arrRubros, [
                                "vigencia" => $fuente["vigencia"],
                                "codigo" => $fuente['codigo'],
                                "nombre" => $fuente['nombre'],
                                "indicador" => $indicador['codigo'],
                                "codigo_meta" => $meta['codigo'],
                                "nombre_meta" => $meta['nombre'],
                                "codigo_indicador" => $indicador['codigo'],
                                "nombre_indicador" => $indicador['nombre'],
                                "codigo_producto" => $indicador['producto']['codigo'],
                                "nombre_producto" => $indicador['producto']['nombre'],
                                "valor" => $fuente['valor'],
                                "valor_formato" => formatNum($fuente['valor']),
                                "medio_pago" => $fuente['medio_pago']
                            ]);
                        }
                        unset($fuente);
                        $meta["vigencia"] = HelperVarios::setFecha(["formato"=>"Y"]);
                        $meta['fuentes'] = $arrFuentes;
                        $meta['valor_total'] = $total;
                    }
                    unset($meta);

                    $indicador['metas'] = $metas;
                    $indicador['actividad'] = "";
                    $indicador['actividades'] = $arrActividades;
                }
                unset($indicador);

                $request['indicadores'] = $arrIndicadores;
                $request['rubros'] = $arrRubros;
                $request["cuatrenio"] = !empty($arrIndicadores)
                    ? HelperPlaneacion::getCuatrenio($arrIndicadores[0]["plan_id"])
                    : HelperPlaneacion::getCuatrenioPorPdt($intPlan);
            }
            return $request;
        }
    }
?>
