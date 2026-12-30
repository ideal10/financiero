<?php

class CertificadoContratosTerceroModel extends Mysql
{
    public const NOMBRE_DOCUMENTO_FIRMA = 'Certificados de contratos por tercero';
    public const MODULO_PRESUPUESTO_ID = 11;

    public const TIPOS_CONTRATO = [
        1 => 'Obra',
        2 => 'Consultora servicio',
        3 => 'Suministro y/o compraventa',
        4 => 'Prestación de servicios profesionales',
        5 => 'Otro',
        6 => 'Prestación de servicios de apoyo a la gestión',
    ];

    public const SIGLAS_DOCUMENTO = [
        11 => 'RC',
        12 => 'TI',
        13 => 'cc',
        21 => 'TE',
        22 => 'CE',
        31 => 'NIT',
        41 => 'Pasaporte',
    ];

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Asegura que exista el registro de cabecera en adm_firma para el documento.
     */
    public function ensureFirmaCabecera(): int
    {
        $sql = "SELECT id FROM adm_firma WHERE nombre = ? AND modulo_id = ? LIMIT 1";
        $row = $this->select($sql, [self::NOMBRE_DOCUMENTO_FIRMA, self::MODULO_PRESUPUESTO_ID]);

        if (!empty($row['id'])) {
            return (int) $row['id'];
        }

        $sqlInsert = "INSERT INTO adm_firma (nombre, modulo_id, estado, fecha) VALUES (?, ?, ?, ?)";
        $id = $this->insert($sqlInsert, [
            self::NOMBRE_DOCUMENTO_FIRMA,
            self::MODULO_PRESUPUESTO_ID,
            1,
            date('Y-m-d'),
        ]);

        return (int) $id;
    }

    /**
     * Consulta la firma activa en adm_firma / adm_firma_det para una fecha dada.
     */
    public function selectFirmaActiva(string $fecha): array
    {
        $fecha = self::normalizarFechaIso($fecha) ?: date('Y-m-d');
        $firmaId = $this->ensureFirmaCabecera();

        $sql = "SELECT
                    cab.id AS firma_id,
                    det.usuario AS usuario_id,
                    det.cargo AS cargo,
                    det.fecha_inicial,
                    det.fecha_final,
                    det.orden
                FROM adm_firma cab
                INNER JOIN adm_firma_det det ON det.firma_id = cab.id
                WHERE cab.nombre = ?
                  AND cab.modulo_id = ?
                  AND cab.estado = 1
                  AND (? BETWEEN det.fecha_inicial AND det.fecha_final)
                ORDER BY det.orden ASC, det.id ASC";

        $rows = $this->select_all($sql, [
            self::NOMBRE_DOCUMENTO_FIRMA,
            self::MODULO_PRESUPUESTO_ID,
            $fecha,
        ]);

        $usuarios = \App\Identity\Identity::users()->manyByLocalIds(array_map(intval(...), array_column($rows, 'usuario_id')));
        foreach ($rows as $row) {
            // Quien ya no existe como usuario no firma: sigue el próximo en el orden.
            $usuario = $usuarios[(int) $row['usuario_id']] ?? null;
            if ($usuario === null) {
                continue;
            }

            return [
                'tiene_firma' => true,
                'firma_id' => (int) $row['firma_id'],
                'nombre' => trim($usuario->displayName),
                'cargo' => trim((string) ($row['cargo'] ?? '')),
            ];
        }

        return [
            'tiene_firma' => false,
            'firma_id' => $firmaId,
            'nombre' => '',
            'cargo' => '',
        ];
    }

    /**
     * Obtiene los datos institucionales de la entidad y correo del módulo Presupuesto.
     */
    public function selectDatosEntidad(): array
    {
        $config = configBasica();
        $modulo = getEntidadModulo(self::MODULO_PRESUPUESTO_ID);

        $depto = '';
        $municipio = $config['nombre_municipio'] ?? '';

        if (!empty($config['depto'])) {
            $rowDepto = $this->select(
                "SELECT nombredpto FROM danedpto WHERE danedpto = ? LIMIT 1",
                [$config['depto']]
            );
            $depto = trim((string) ($rowDepto['nombredpto'] ?? ''));
        }

        $emailModulo = is_array($modulo) ? trim((string) ($modulo['correo'] ?? '')) : '';
        $emailConfig = trim((string) ($config['email'] ?? ''));

        return [
            'razonsocial' => trim((string) ($config['razonsocial'] ?? '')),
            'nit' => trim((string) ($config['nit'] ?? '')),
            'direccion' => trim((string) ($config['direccion'] ?? '')),
            'telefono' => trim((string) ($config['telefono'] ?? '')),
            'email' => $emailModulo !== '' ? $emailModulo : $emailConfig,
            'web' => trim((string) ($config['web'] ?? '')),
            'departamento' => $depto,
            'municipio' => trim((string) $municipio),
        ];
    }

    /**
     * Consulta la información básica del tercero por número de documento.
     */
    public function selectTerceroByDocumento(string $documento): ?array
    {
        $documento = trim($documento);
        if ($documento === '') {
            return null;
        }

        $sql = "SELECT
                    t.id_tercero,
                    t.cedulanit,
                    t.codver,
                    t.tipodoc,
                    CASE
                        WHEN t.razonsocial IS NULL OR TRIM(t.razonsocial) = ''
                        THEN CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), ''))
                        ELSE TRIM(t.razonsocial)
                    END AS nombre,
                    di.nombre AS tipo_documento_nombre
                FROM terceros t
                LEFT JOIN docindentidad di ON di.id_tipodocid = t.tipodoc
                WHERE t.cedulanit = ?
                LIMIT 1";

        $row = $this->select($sql, [$documento]);
        if (empty($row)) {
            return null;
        }

        $nombre = preg_replace('/\s+/', ' ', trim((string) ($row['nombre'] ?? '')));
        $tipoDocId = (int) ($row['tipodoc'] ?? 0);
        $tipoDocNombre = trim((string) ($row['tipo_documento_nombre'] ?? ''));
        $codver = trim((string) ($row['codver'] ?? ''));

        return [
            'id_tercero' => (int) $row['id_tercero'],
            'cedulanit' => (string) $row['cedulanit'],
            'documento_formateado' => self::formatearDocumento((string) $row['cedulanit'], $tipoDocId, $codver),
            'nombre' => $nombre,
            'tipodoc' => $tipoDocId,
            'tipo_documento_nombre' => $tipoDocNombre,
            'tipo_documento_sigla' => self::resolverSiglaDocumento($tipoDocId, $tipoDocNombre),
        ];
    }

    /**
     * Consulta todos los contratos aprobados (sin adiciones) del tercero dentro del rango de fechas.
     */
    public function selectContratosByTercero(
        string $documento,
        string $fechaInicial,
        string $fechaFinal,
        string $fechaReferencia = ''
    ): array {
        $documento = trim($documento);
        $fechaInicial = self::normalizarFechaIso($fechaInicial);
        $fechaFinal = self::normalizarFechaIso($fechaFinal);
        $fechaReferencia = self::normalizarFechaIso($fechaReferencia) ?: date('Y-m-d');

        if ($documento === '' || $fechaInicial === '' || $fechaFinal === '') {
            return [];
        }

        $sql = "SELECT
                    rc.id,
                    rc.codigo,
                    rc.contrato,
                    rc.vigencia,
                    rc.cdp,
                    rc.fecha,
                    rc.fecha_inicio,
                    rc.fecha_terminacion,
                    rc.objeto,
                    rc.valor,
                    rc.estado,
                    rc.tipo_documento,
                    rc.tipo_contrato,
                    ps.tipo_contrato_o_acto AS solicitud_tipo_documento,
                    ps.tipo_contrato AS solicitud_tipo_contrato,
                    COALESCE((
                        SELECT SUM(det.valor)
                        FROM tesoordenpago op
                        INNER JOIN tesoordenpago_det det
                            ON det.id_orden = op.id_orden
                            AND det.tipo_mov = '201'
                        WHERE op.vigencia = rc.vigencia
                          AND op.estado = 'P'
                          AND EXISTS (
                              SELECT 1
                              FROM ccpetrp rp
                              WHERE rp.consvigencia = op.id_rp
                                AND rp.vigencia = op.vigencia
                                AND rp.idcdp = rc.cdp
                                AND rp.tercero = rc.tercero
                                AND rp.estado NOT IN ('N', 'R')
                          )
                    ), 0) AS total_pagado
                FROM ccp_registro_contrato rc
                LEFT JOIN ccpet_solicitud_cdp sc
                    ON sc.consecutivo = rc.cdp
                    AND sc.vigencia = rc.vigencia
                LEFT JOIN plan_solicitud_cdp ps
                    ON ps.id = sc.id_solicitud_cdp
                WHERE rc.tercero = ?
                  AND rc.estado = 'A'
                  AND (rc.es_adicion = 0 OR rc.es_adicion IS NULL)
                  AND COALESCE(NULLIF(rc.fecha_inicio, '0000-00-00'), rc.fecha) BETWEEN ? AND ?
                ORDER BY rc.vigencia ASC, COALESCE(NULLIF(rc.fecha_inicio, '0000-00-00'), rc.fecha) ASC, rc.codigo ASC";

        $rows = $this->select_all($sql, [$documento, $fechaInicial, $fechaFinal]);
        if (empty($rows)) {
            return [];
        }

        $contratos = [];
        foreach ($rows as $row) {
            $valor = (float) ($row['valor'] ?? 0);
            $totalPagado = (float) ($row['total_pagado'] ?? 0);
            $porcEjec = self::calcularPorcentajeEjecucion($valor, $totalPagado);

            $fechaInicioIso = self::normalizarFechaIso((string) ($row['fecha_inicio'] ?? ''));
            if ($fechaInicioIso === '') {
                $fechaInicioIso = self::normalizarFechaIso((string) ($row['fecha'] ?? ''));
            }
            $fechaTerminIso = self::normalizarFechaIso((string) ($row['fecha_terminacion'] ?? ''));

            $tipoContratoId = (int) ($row['tipo_contrato'] ?? 0);
            if ($tipoContratoId <= 0) {
                $tipoContratoId = (int) ($row['solicitud_tipo_contrato'] ?? 0);
            }

            $tipoDocumentoId = (int) ($row['tipo_documento'] ?? 0);
            if ($tipoDocumentoId <= 0) {
                $tipoDocumentoId = (int) ($row['solicitud_tipo_documento'] ?? 0);
            }

            $vigencia = trim((string) ($row['vigencia'] ?? ''));
            $numeroContrato = trim((string) ($row['contrato'] ?? ''));
            $codigo = trim((string) ($row['codigo'] ?? ''));

            $contratos[] = [
                'id' => (int) $row['id'],
                'codigo' => $codigo,
                'vigencia' => $vigencia,
                'cdp' => (string) ($row['cdp'] ?? ''),
                'contrato' => $numeroContrato,
                'contrato_etiqueta' => self::formatearEtiquetaContrato($vigencia, $numeroContrato, $codigo),
                'objeto' => trim((string) ($row['objeto'] ?? '')),
                'tipo_contrato_id' => $tipoContratoId,
                'tipo_contrato_nombre' => self::resolverTipoContrato($tipoContratoId, $tipoDocumentoId),
                'valor' => $valor,
                'valor_letras' => self::valorContratoEnLetras($valor),
                'valor_tabla' => number_format($valor, 2, ',', '.'),
                'total_pagado' => $totalPagado,
                'porcentaje_ejecucion' => $porcEjec,
                'porcentaje_ejecucion_formato' => number_format($porcEjec, 2, ',', '.'),
                'fecha_inicio' => $fechaInicioIso,
                'fecha_inicio_formato' => self::formatearFechaLatina($fechaInicioIso),
                'fecha_terminacion' => $fechaTerminIso,
                'fecha_terminacion_formato' => self::formatearFechaLatina($fechaTerminIso),
                'estado_ejecucion' => self::determinarEstadoEjecucion($fechaTerminIso, $porcEjec, $fechaReferencia),
            ];
        }

        return $contratos;
    }

    public static function calcularPorcentajeEjecucion(float $valorContrato, float $totalPagado): float
    {
        if ($valorContrato <= 0) {
            return 0.0;
        }
        return round(($totalPagado / $valorContrato) * 100, 2);
    }

    public static function determinarEstadoEjecucion(
        string $fechaTerminacionIso,
        float $porcentajeEjecucion,
        string $fechaReferenciaIso
    ): string {
        if ($porcentajeEjecucion >= 100.0) {
            return 'Finalizado';
        }
        if ($fechaTerminacionIso !== '' && $fechaReferenciaIso !== '' && $fechaTerminacionIso < $fechaReferenciaIso) {
            return 'Finalizado';
        }
        return 'En ejecución';
    }

    public static function resolverTipoContrato(int $tipoContratoId, int $tipoDocumentoId = 0): string
    {
        if (isset(self::TIPOS_CONTRATO[$tipoContratoId])) {
            return self::TIPOS_CONTRATO[$tipoContratoId];
        }
        if ($tipoDocumentoId === 2) {
            return 'Acto administrativo';
        }
        return 'No especificado';
    }

    public static function formatearEtiquetaContrato(string $vigencia, string $contrato, string $codigo): string
    {
        $identificador = $contrato !== '' ? $contrato : $codigo;
        if ($vigencia !== '' && $identificador !== '') {
            return "{$vigencia} - {$identificador} de {$vigencia}";
        }
        return $identificador;
    }

    public static function resolverSiglaDocumento(int $tipoDocId, string $tipoDocNombre = ''): string
    {
        if (isset(self::SIGLAS_DOCUMENTO[$tipoDocId])) {
            return self::SIGLAS_DOCUMENTO[$tipoDocId];
        }
        return $tipoDocNombre !== '' ? $tipoDocNombre : 'cc';
    }

    public static function formatearDocumento(string $cedulanit, int $tipoDocId = 0, string $codver = ''): string
    {
        $limpio = trim($cedulanit);
        if ($limpio === '') {
            return '';
        }

        if (ctype_digit($limpio)) {
            $formateado = number_format((float) $limpio, 0, '', ',');
            if ($tipoDocId === 31 && $codver !== '') {
                return "{$formateado}-{$codver}";
            }
            return $formateado;
        }

        return $limpio;
    }

    public static function normalizarFechaIso(string $fecha): string
    {
        $fecha = trim($fecha);
        if ($fecha === '' || $fecha === '0000-00-00') {
            return '';
        }
        $dt = DateTime::createFromFormat('Y-m-d', $fecha);
        if ($dt && $dt->format('Y-m-d') === $fecha) {
            return $fecha;
        }
        return '';
    }

    public static function formatearFechaLatina(string $fechaIso): string
    {
        $normalizada = self::normalizarFechaIso($fechaIso);
        if ($normalizada === '') {
            return '--';
        }
        return DateTime::createFromFormat('Y-m-d', $normalizada)->format('d/m/Y');
    }

    /**
     * Convierte un valor monetario al formato del certificado:
     * "diez millones veinte mil pesos (10,020,000.00)"
     */
    public static function valorContratoEnLetras(float $valor): string
    {
        $valorAbs = abs($valor);
        $formateado = number_format($valorAbs, 2, '.', ',');
        [$enteroStr, $centavosStr] = explode('.', number_format($valorAbs, 2, '.', ''));

        $entero = (int) $enteroStr;
        $centavos = (int) $centavosStr;
        $letras = self::enteroEnLetras($entero);
        $moneda = $entero === 1 ? 'peso' : 'pesos';

        if ($centavos > 0) {
            $centavosLetras = self::enteroEnLetras($centavos);
            $unidadCentavo = $centavos === 1 ? 'centavo' : 'centavos';
            return "{$letras} {$moneda} con {$centavosLetras} {$unidadCentavo} ({$formateado})";
        }

        return "{$letras} {$moneda} ({$formateado})";
    }

    public static function enteroEnLetras(int $numero): string
    {
        if ($numero === 0) {
            return 'cero';
        }
        if ($numero < 0) {
            return 'menos ' . self::enteroEnLetras(abs($numero));
        }

        $partes = [];

        $milesMillones = intdiv($numero, 1000000000);
        if ($milesMillones > 0) {
            $partes[] = ($milesMillones === 1 ? 'mil' : self::grupoEnLetras($milesMillones) . ' mil');
            $numero %= 1000000000;
            if (intdiv($numero, 1000000) === 0) {
                $partes[] = 'millones';
            }
        }

        $millones = intdiv($numero, 1000000);
        if ($millones > 0) {
            if ($millones === 1 && $milesMillones === 0) {
                $partes[] = 'un millón';
            } else {
                $partes[] = self::grupoEnLetras($millones) . ' millones';
            }
            $numero %= 1000000;
        }

        $miles = intdiv($numero, 1000);
        if ($miles > 0) {
            $partes[] = ($miles === 1 ? 'mil' : self::grupoEnLetras($miles) . ' mil');
            $numero %= 1000;
        }

        if ($numero > 0) {
            $partes[] = self::grupoEnLetras($numero);
        }

        return preg_replace('/\s+/', ' ', trim(implode(' ', $partes)));
    }

    private static function grupoEnLetras(int $n): string
    {
        $unidades = [
            '', 'un', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
            'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete',
            'dieciocho', 'diecinueve', 'veinte', 'veintiún', 'veintidós', 'veintitrés',
            'veinticuatro', 'veinticinco', 'veintiséis', 'veintisiete', 'veintiocho', 'veintinueve',
        ];
        $decenas = [
            3 => 'treinta', 4 => 'cuarenta', 5 => 'cincuenta',
            6 => 'sesenta', 7 => 'setenta', 8 => 'ochenta', 9 => 'noventa',
        ];
        $centenas = [
            1 => 'ciento', 2 => 'doscientos', 3 => 'trescientos', 4 => 'cuatrocientos',
            5 => 'quinientos', 6 => 'seiscientos', 7 => 'setecientos', 8 => 'ochocientos',
            9 => 'novecientos',
        ];

        if ($n === 100) {
            return 'cien';
        }

        $texto = [];
        $c = intdiv($n, 100);
        $resto = $n % 100;

        if ($c > 0) {
            $texto[] = $centenas[$c];
        }

        if ($resto > 0) {
            if ($resto < 30) {
                $texto[] = $unidades[$resto];
            } else {
                $d = intdiv($resto, 10);
                $u = $resto % 10;
                $texto[] = $u > 0 ? $decenas[$d] . ' y ' . $unidades[$u] : $decenas[$d];
            }
        }

        return implode(' ', $texto);
    }
}
