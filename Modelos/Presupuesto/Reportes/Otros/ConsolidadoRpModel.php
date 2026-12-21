<?php
    class ConsolidadoRpModel extends Mysql{
        private $strFechaInicial;
        private $strFechaFinal;
        private $strTipo;
        private $strArea;
        private $strDependencia;
        private $intVersion;
        private $strVigencia;

        function __construct(){
            parent::__construct();
            $this->intVersion = getVersionGastosCcpet();
        }

        public function selectDatos($filtros){
            $this->strFechaInicial = trim((string) ($filtros["fecha_inicial"] ?? ''));
            $this->strFechaFinal = trim((string) ($filtros["fecha_final"] ?? ''));
            $this->strArea = trim((string) ($filtros["area"] ?? ''));
            $this->strDependencia = trim((string) ($filtros["dependencia"] ?? ''));
            $this->strTipo = trim((string) ($filtros["tipo"] ?? ''));
            $this->strVigencia = trim((string) ($filtros["vigencia"] ?? ''));

            $params = [$this->strFechaInicial, $this->strFechaFinal];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuenta', 'det.codigo_vigenciag', true);

            $sql = "SELECT
                cab.consvigencia AS rp,
                cab.idcdp AS cdp,
                cab.detalle AS objeto,
                cab.tercero AS documento,
                cab.vigencia,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') AS fecha_formato,
                DATE_FORMAT(cab.fecha,'%Y/%m/%d') AS fecha,
                CASE
                    WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN TRIM(CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2))
                    ELSE t.razonsocial
                END AS nombre_tercero,
                cab.contrato,
                det.cuenta,
                COALESCE(det.bpim, '') AS bpim,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.fuente,
                det.seccion_presupuestal AS dependencia,
                det.tipo_gasto AS tipo,
                det.codigo_vigenciag AS vigencia_gasto,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                COALESCE(det.area, '') AS area,
                COALESCE(det.meta, '') AS meta,
                SUM(det.valor) AS valor
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab
                    ON cab.consvigencia = det.consvigencia
                    AND cab.vigencia = det.vigencia
                LEFT JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE cab.fecha BETWEEN ? AND ?
                AND cab.tipo_mov = '201'
                AND det.tipo_mov = '201'
                AND cab.estado != 'N'
                $whereExtra
                GROUP BY
                    cab.vigencia,
                    cab.consvigencia,
                    det.cuenta,
                    det.fuente,
                    det.indicador_producto,
                    det.bpim,
                    det.seccion_presupuestal,
                    det.codigo_vigenciag,
                    det.medio_pago,
                    det.productoservicio,
                    det.meta
                ORDER BY cab.vigencia ASC, cab.consvigencia ASC";

            $request = $this->select_all($sql, $params);

            $arrSaldosRp = $this->getSaldosRp();
            $arrSaldosOrden = $this->getSaldosOrdenPago();
            $arrSaldosNomina = $this->getSaldosNomina();
            $arrSaldosPago = $this->getSaldoPago();
            $arrSaldosPagoNomina = $this->getSaldosPagoNomina();

            $arrIndexados = [];
            foreach ($request as $req) {
                $key = $this->getKey($req);
                $arrIndexados[$key] = $req;
            }

            // Incluir RPs de periodos anteriores que registraron reversiones, obligaciones o pagos
            // dentro del rango consultado, para que los totales coincidan con EjecucionGastosPtto.
            $arrFuentesMovimientos = [
                $arrSaldosRp,
                $arrSaldosOrden,
                $arrSaldosNomina,
                $arrSaldosPago,
                $arrSaldosPagoNomina,
            ];

            $clavesFaltantes = [];
            foreach ($arrFuentesMovimientos as $mapa) {
                foreach ($mapa as $key => $item) {
                    if (!isset($arrIndexados[$key]) && !isset($clavesFaltantes[$key])) {
                        $clavesFaltantes[$key] = $item;
                    }
                }
            }

            if (!empty($clavesFaltantes)) {
                $cabecerasCache = [];
                foreach ($clavesFaltantes as $key => $item) {
                    $rpId = (int) ($item['rp'] ?? 0);
                    $vigencia = (string) ($item['vigencia'] ?? '');
                    $cacheKey = $vigencia . '-' . $rpId;

                    if (!array_key_exists($cacheKey, $cabecerasCache)) {
                        $cabecerasCache[$cacheKey] = $rpId > 0
                            ? $this->selectCabeceraRp($rpId, $vigencia)
                            : null;
                    }

                    $cab = $cabecerasCache[$cacheKey];
                    $arrIndexados[$key] = [
                        'rp' => $rpId,
                        'cdp' => $cab['cdp'] ?? '',
                        'objeto' => $cab['objeto'] ?? '',
                        'documento' => $cab['documento'] ?? '',
                        'vigencia' => $vigencia,
                        'fecha_formato' => $cab['fecha_formato'] ?? '',
                        'fecha' => $cab['fecha'] ?? '',
                        'nombre_tercero' => $cab['nombre_tercero'] ?? '',
                        'contrato' => $cab['contrato'] ?? '',
                        'cuenta' => $item['cuenta'] ?? '',
                        'bpim' => $item['bpim'] ?? '',
                        'indicador' => $item['indicador'] ?? '',
                        'fuente' => $item['fuente'] ?? '',
                        'dependencia' => $item['dependencia'] ?? '',
                        'tipo' => $item['tipo'] ?? '',
                        'vigencia_gasto' => $item['vigencia_gasto'] ?? '',
                        'medio_pago' => $item['medio_pago'] ?? '',
                        'productoservicio' => $item['productoservicio'] ?? '',
                        'area' => $item['area'] ?? '',
                        'meta' => $item['meta'] ?? '',
                        'valor' => 0,
                    ];
                }
            }

            $rubro = new Rubros();
            $arrResultados = [];

            foreach ($arrIndexados as $key => $req) {
                $arrRubro = $rubro->getRubro($req);
                $valorReversado = (float) ($arrSaldosRp[$key]['valor'] ?? 0);
                $valorOrden = (float) ($arrSaldosOrden[$key]['valor'] ?? 0);
                $valorNomina = (float) ($arrSaldosNomina[$key]['valor'] ?? 0);
                $valorPago = (float) ($arrSaldosPago[$key]['valor'] ?? 0);
                $valorPagoNomina = (float) ($arrSaldosPagoNomina[$key]['valor'] ?? 0);

                $req["nombre_rubro"] = $arrRubro["nombre"] ?? '';
                $req["rubro"] = $arrRubro["codigo"] ?? '';
                $req["valor_rp"] = round((float) ($req["valor"] ?? 0) - $valorReversado, 2);
                $req['valor_obligacion'] = round($valorOrden + $valorNomina, 2);
                $req['valor_egreso'] = round($valorPago + $valorPagoNomina, 2);
                $req['valor_pagar'] = round($req['valor_obligacion'] - $req['valor_egreso'], 2);
                $req['valor_saldo'] = round($req['valor_rp'] - $req['valor_obligacion'], 2);

                $req['descripcion'] = $req["nombre_rubro"];
                $req['format_saldo'] = formatNum($req['valor_saldo'], 2);
                $req['format_pagar'] = formatNum($req['valor_pagar'], 2);
                $req['format_rp'] = formatNum($req['valor_rp'], 2);
                $req['format_obligacion'] = formatNum($req['valor_obligacion'], 2);
                $req['format_egreso'] = formatNum($req['valor_egreso'], 2);

                $arrResultados[] = $req;
            }

            usort($arrResultados, function ($a, $b) {
                $cmpVig = strcmp((string) ($a['vigencia'] ?? ''), (string) ($b['vigencia'] ?? ''));
                if ($cmpVig !== 0) {
                    return $cmpVig;
                }
                return ((int) ($a['rp'] ?? 0)) <=> ((int) ($b['rp'] ?? 0));
            });

            return $arrResultados;
        }

        private function buildFiltrosSql(array &$params, string $colCuenta, string $colVigenciaGasto, bool $conArea): string
        {
            $sql = '';

            if ($this->strDependencia !== '') {
                $sql .= " AND det.seccion_presupuestal = ?";
                $params[] = $this->strDependencia;
            }

            if ($this->strTipo !== '') {
                $sql .= " AND {$colCuenta} LIKE ?";
                $params[] = $this->strTipo . '%';
            }

            if ($this->strVigencia !== '') {
                $sql .= " AND {$colVigenciaGasto} = ?";
                $params[] = $this->strVigencia;
            }

            if ($conArea && $this->strArea !== '') {
                $sql .= " AND COALESCE(det.area, '') = ?";
                $params[] = $this->strArea;
            }

            return $sql;
        }

        private function selectCabeceraRp(int $rp, string $vigencia)
        {
            $sql = "SELECT
                cab.idcdp AS cdp,
                cab.detalle AS objeto,
                cab.tercero AS documento,
                DATE_FORMAT(cab.fecha,'%d/%m/%Y') AS fecha_formato,
                DATE_FORMAT(cab.fecha,'%Y/%m/%d') AS fecha,
                CASE
                    WHEN t.razonsocial IS NULL OR t.razonsocial = ''
                        THEN TRIM(CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2))
                    ELSE t.razonsocial
                END AS nombre_tercero,
                cab.contrato
                FROM ccpetrp cab
                LEFT JOIN terceros t ON t.cedulanit = cab.tercero
                WHERE cab.consvigencia = ? AND cab.vigencia = ? AND cab.tipo_mov = '201'
                LIMIT 1";

            return $this->select($sql, [$rp, $vigencia]);
        }

        private function getSaldosRp(){
            $params = [$this->strFechaInicial, $this->strFechaFinal];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuenta', 'det.codigo_vigenciag', true);

            $sql = "SELECT COALESCE(SUM(det.valor), 0) AS valor,
                cab.vigencia,
                cab.consvigencia AS rp,
                cab.idcdp AS cdp,
                det.cuenta,
                COALESCE(det.bpim, '') AS bpim,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.fuente,
                det.seccion_presupuestal AS dependencia,
                det.tipo_gasto AS tipo,
                det.codigo_vigenciag AS vigencia_gasto,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                COALESCE(det.area, '') AS area,
                COALESCE(det.meta, '') AS meta
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp cab
                    ON cab.consvigencia = det.consvigencia
                    AND cab.vigencia = det.vigencia
                WHERE cab.fecha BETWEEN ? AND ?
                AND det.tipo_mov LIKE '4%' AND cab.tipo_mov LIKE '4%'
                $whereExtra
                GROUP BY
                    cab.vigencia,
                    cab.consvigencia,
                    det.meta,
                    det.cuenta,
                    det.fuente,
                    det.indicador_producto,
                    det.bpim,
                    det.seccion_presupuestal,
                    det.codigo_vigenciag,
                    det.medio_pago,
                    det.productoservicio
                ORDER BY cab.vigencia, cab.consvigencia";

            $request = $this->select_all($sql, $params);
            return $this->indexarPorKey($request);
        }

        private function getSaldosOrdenPago(){
            $params = [$this->strFechaInicial, $this->strFechaFinal];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuentap', 'det.codigo_vigenciag', true);

            $sql = "SELECT COALESCE(SUM(det.valor), 0) AS valor,
                cab.vigencia,
                cab.id_rp AS rp,
                COALESCE(det.bpim, '') AS bpim,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.cuentap AS cuenta,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                det.seccion_presupuestal AS dependencia,
                det.fuente,
                COALESCE(det.area, '') AS area,
                COALESCE(det.meta, '') AS meta,
                det.codigo_vigenciag AS vigencia_gasto
                FROM tesoordenpago cab
                INNER JOIN tesoordenpago_det det
                    ON det.id_orden = cab.id_orden
                    AND det.vigencia = cab.vigencia
                WHERE cab.fecha BETWEEN ? AND ?
                AND cab.estado NOT IN ('R', 'N')
                $whereExtra
                GROUP BY
                    cab.vigencia,
                    cab.id_rp,
                    det.meta,
                    det.cuentap,
                    det.fuente,
                    det.indicador_producto,
                    det.bpim,
                    det.seccion_presupuestal,
                    det.codigo_vigenciag,
                    det.medio_pago,
                    det.productoservicio
                ORDER BY cab.vigencia, cab.id_rp";

            $request = $this->select_all($sql, $params);
            return $this->indexarPorKey($request);
        }

        private function getSaldosNomina(){
            $params = [$this->strFechaInicial, $this->strFechaFinal];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuenta', 'det.codigo_vigenciag', true);

            // Suma compromisos de nómina (201) y resta sus reversiones (4%), igual que EjecucionGastosPttoModel::selectNominaNueva
            $sql = "SELECT COALESCE(SUM(
                    CASE
                        WHEN cab.tipo_mov = '201' AND det.tipo_mov = '201' THEN det.valor
                        WHEN cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%' THEN -det.valor
                        ELSE 0
                    END
                ), 0) AS valor,
                cab.vigencia,
                cab.consvigencia AS rp,
                det.cuenta,
                det.fuente,
                COALESCE(det.bpim, '') AS bpim,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.seccion_presupuestal AS dependencia,
                det.codigo_vigenciag AS vigencia_gasto,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                COALESCE(det.area, '') AS area,
                COALESCE(det.meta, '') AS meta
                FROM ccpetrp_detalle AS det
                INNER JOIN ccpetrp AS cab
                    ON cab.consvigencia = det.consvigencia
                    AND cab.vigencia = det.vigencia
                INNER JOIN humnomina_aprobado AS HN
                    ON cab.consvigencia = HN.id_rp
                    AND cab.vigencia = HN.vigencia
                WHERE HN.estado != 'N'
                AND (
                    (cab.tipo_mov = '201' AND det.tipo_mov = '201')
                    OR (cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%')
                )
                AND cab.fecha BETWEEN ? AND ?
                $whereExtra
                GROUP BY
                    cab.vigencia,
                    cab.consvigencia,
                    det.meta,
                    det.cuenta,
                    det.fuente,
                    det.indicador_producto,
                    det.bpim,
                    det.seccion_presupuestal,
                    det.codigo_vigenciag,
                    det.medio_pago,
                    det.productoservicio
                ORDER BY cab.vigencia, cab.consvigencia";

            $request = $this->select_all($sql, $params);
            return $this->indexarPorKey($request);
        }

        private function getSaldoPago(){
            $vigenciaIni = explode('-', $this->strFechaInicial)[0] ?? '';
            $vigenciaFin = explode('-', $this->strFechaFinal)[0] ?? '';
            $params = [$this->strFechaInicial, $this->strFechaFinal, $vigenciaIni, $vigenciaFin];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuentap', 'det.codigo_vigenciag', true);

            $sql = "SELECT COALESCE(SUM(det.valor), 0) AS valor,
                ope.vigencia,
                ope.id_rp AS rp,
                det.cuentap AS cuenta,
                det.fuente,
                COALESCE(det.bpim, '') AS bpim,
                det.seccion_presupuestal AS dependencia,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.codigo_vigenciag AS vigencia_gasto,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                COALESCE(det.area, '') AS area,
                COALESCE(det.meta, '') AS meta
                FROM tesoegresos cab
                INNER JOIN tesoordenpago_det det
                    ON det.id_orden = cab.id_orden
                    AND det.vigencia = cab.vigencia
                INNER JOIN tesoordenpago ope
                    ON ope.id_orden = cab.id_orden
                    AND ope.vigencia = cab.vigencia
                WHERE cab.fecha BETWEEN ? AND ?
                AND det.vigencia IN (?, ?)
                AND cab.estado NOT IN ('R', 'N')
                AND ope.estado NOT IN ('R', 'N')
                $whereExtra
                GROUP BY
                    ope.vigencia,
                    ope.id_rp,
                    det.meta,
                    det.cuentap,
                    det.fuente,
                    det.indicador_producto,
                    det.bpim,
                    det.seccion_presupuestal,
                    det.codigo_vigenciag,
                    det.medio_pago,
                    det.productoservicio
                ORDER BY ope.vigencia, ope.id_rp";

            $request = $this->select_all($sql, $params);
            return $this->indexarPorKey($request);
        }

        private function getSaldosPagoNomina(){
            if ($this->strArea !== '') {
                return [];
            }

            $params = [$this->strFechaInicial, $this->strFechaFinal];
            $whereExtra = $this->buildFiltrosSql($params, 'det.cuentap', 'det.vigencia_gasto', false);

            // Alineado con EjecucionGastosPttoModel::selectEgresoNomina (cab.estado = 'S', cuentas presupuestales 2.1/2.2/2.3/2.4)
            // Resuelve el RP por cruce directo con humnomina_aprobado y respaldo único por (vigencia, descripcion) cuando id_orden quedó re-aprobado.
            $sql = "SELECT COALESCE(SUM(det.valordevengado), 0) AS valor,
                COALESCE(nom_dir.vigencia, nom_fb.vigencia, cab.vigencia) AS vigencia,
                COALESCE(nom_dir.id_rp, nom_fb.id_rp, 0) AS rp,
                det.cuentap AS cuenta,
                det.fuente,
                COALESCE(det.bpin, '') AS bpim,
                det.seccion_presupuestal AS dependencia,
                COALESCE(det.indicador_producto, '') AS indicador,
                det.vigencia_gasto,
                det.medio_pago,
                COALESCE(det.productoservicio, '') AS productoservicio,
                '' AS area,
                COALESCE(det.meta, '') AS meta
                FROM tesoegresosnomina_det det
                INNER JOIN tesoegresosnomina cab
                    ON det.id_egreso = cab.id_egreso
                LEFT JOIN humnomina_aprobado nom_dir
                    ON CASE
                        WHEN nom_dir.id_solicitud = 0 THEN nom_dir.id_nom
                        ELSE nom_dir.id_aprob
                    END = cab.id_orden
                    AND ABS(cab.version) = CASE WHEN nom_dir.id_solicitud > 0 THEN 1 ELSE 0 END
                    AND nom_dir.estado != 'N'
                LEFT JOIN (
                    SELECT vigencia, TRIM(descripcion) AS desc_norm, MAX(id_rp) AS id_rp
                    FROM humnomina_aprobado
                    WHERE estado != 'N' AND TRIM(COALESCE(descripcion, '')) != ''
                    GROUP BY vigencia, TRIM(descripcion)
                    HAVING COUNT(DISTINCT id_rp) = 1
                ) nom_fb
                    ON nom_dir.id_rp IS NULL
                    AND nom_fb.vigencia = cab.vigencia
                    AND nom_fb.desc_norm = TRIM(cab.concepto)
                WHERE det.tipo NOT IN ('SE','PE','DS','RE','FS')
                AND cab.fecha BETWEEN ? AND ?
                AND cab.estado = 'S'
                AND (
                    (COALESCE(det.bpin, '') = '' AND SUBSTRING(det.cuentap, 1, 3) IN ('2.1','2.2','2.4'))
                    OR (COALESCE(det.bpin, '') != '' AND SUBSTRING(det.cuentap, 1, 3) = '2.3')
                )
                $whereExtra
                GROUP BY
                    COALESCE(nom_dir.vigencia, nom_fb.vigencia, cab.vigencia),
                    COALESCE(nom_dir.id_rp, nom_fb.id_rp, 0),
                    det.meta,
                    det.cuentap,
                    det.fuente,
                    det.indicador_producto,
                    det.bpin,
                    det.seccion_presupuestal,
                    det.vigencia_gasto,
                    det.medio_pago,
                    det.productoservicio
                ORDER BY vigencia, rp";

            $request = $this->select_all($sql, $params);
            return $this->indexarPorKey($request);
        }

        private function indexarPorKey(array $rows): array
        {
            $arrSaldos = [];
            foreach ($rows as $req) {
                $key = $this->getKey($req);
                if (!isset($arrSaldos[$key])) {
                    $arrSaldos[$key] = $req;
                    $arrSaldos[$key]['valor'] = (float) ($req['valor'] ?? 0);
                } else {
                    $arrSaldos[$key]['valor'] += (float) ($req['valor'] ?? 0);
                }
            }
            return $arrSaldos;
        }

        private function getKey($req){
            return trim((string) ($req["vigencia"] ?? '')) . "-" .
                trim((string) ($req["rp"] ?? '')) . "-" .
                trim((string) ($req["cuenta"] ?? '')) . "-" .
                trim((string) ($req["bpim"] ?? '')) . "-" .
                trim((string) ($req["indicador"] ?? '')) . "-" .
                trim((string) ($req["fuente"] ?? '')) . "-" .
                trim((string) ($req["dependencia"] ?? '')) . "-" .
                trim((string) ($req["vigencia_gasto"] ?? '')) . "-" .
                trim((string) ($req["medio_pago"] ?? '')) . "-" .
                trim((string) ($req["productoservicio"] ?? '')) . "-" .
                trim((string) ($req["meta"] ?? ''));
        }
    }
?>
