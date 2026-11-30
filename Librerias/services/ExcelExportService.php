<?php

/**
 * Servicio genérico para exportar listados de vistas "Buscar" a Excel (.xlsx).
 *
 * Objetivo:
 * - Evitar crear un archivo `*-excel.php` de ~150 líneas por cada vista de búsqueda.
 * - Estandarizar el diseño corporativo del ERP (encabezado de módulo, título,
 *   cabecera de columnas, bordes y anchos) en un solo lugar.
 * - Permitir reutilizar las consultas del Modelo (sin duplicar SQL ni filtros).
 *
 * Autoload:
 * - Al estar en `Librerias/services/`, `Librerias/core/Autoload.php` carga esta
 *   clase automáticamente sin necesidad de hacer `require_once`.
 *
 * Ejemplo de uso desde un Controlador:
 * ```php
 * ExcelExportService::download([
 *     'archivo'  => 'listado_otros_cobros',
 *     'modulo'   => 'TESORERIA',
 *     'titulo'   => 'Liquidacion otros recaudos',
 *     'columnas' => [
 *         ['label' => 'Consecutivo', 'key' => 'id_recaudo'],
 *         ['label' => 'Concepto',    'key' => 'concepto', 'width' => 70],
 *         ['label' => 'Valor total', 'key' => 'valortotal', 'format' => 'currency', 'align' => 'right'],
 *         ['label' => 'Estado',      'key' => function ($row) {
 *             return $row['estado'] === 'P' ? 'Pago realizado' : 'Pendiente';
 *         }],
 *     ],
 *     'datos' => $datos,
 * ]);
 * ```
 */
class ExcelExportService
{
    /**
     * Formatos numéricos predefinidos para columnas.
     * También se puede pasar cualquier código de formato personalizado de Excel.
     */
    private const FORMATOS = [
        'currency' => '$#,##0.00',
        'number'   => '#,##0.00',
        'integer'  => '#,##0',
    ];

    /**
     * Construye el objeto PHPExcel completamente estilizado y lleno con los datos.
     *
     * Se separa de `download()` para facilitar pruebas y permitir que reportes
     * especiales puedan agregar filas extra (ej. totales) antes de descargar si lo necesitan.
     *
     * @param array $config Configuración del documento:
     *  - modulo   (string) Nombre del módulo que aparece en la fila 1 (banda azul).
     *  - titulo   (string) Título del listado que aparece en la fila 2.
     *  - columnas (array)  Lista de definiciones de columnas:
     *                      - label  (string)          Texto del encabezado en fila 3.
     *                      - key    (string|callable) Nombre de la clave en cada fila de `$datos`,
     *                                                 o función `function($fila, $indice)` que retorna el valor.
     *                      - width  (int|float|null)  Ancho fijo opcional; si se omite usa AutoSize.
     *                      - format (string|null)     'currency', 'number', 'integer', 'text' o formato Excel.
     *                      - align  (string|null)     'left', 'center' o 'right'.
     *  - datos    (array)  Arreglo de filas asociativas obtenidas del Modelo.
     *  - hoja     (string) Opcional. Nombre de la pestaña de Excel (por defecto 'Listado').
     *
     * @return PHPExcel
     * @throws InvalidArgumentException Si no se definen columnas.
     */
    public static function build(array $config): PHPExcel
    {
        $modulo   = isset($config['modulo']) ? (string) $config['modulo'] : '';
        $titulo   = isset($config['titulo']) ? (string) $config['titulo'] : '';
        $columnas = isset($config['columnas']) && is_array($config['columnas']) ? array_values($config['columnas']) : [];
        $datos    = isset($config['datos']) && is_array($config['datos']) ? $config['datos'] : [];
        $hoja     = isset($config['hoja']) && $config['hoja'] !== '' ? (string) $config['hoja'] : 'Listado';

        if (empty($columnas)) {
            throw new InvalidArgumentException('ExcelExportService requiere al menos una columna en "columnas".');
        }

        // 1. Obtener paleta de colores oficial del ERP desde Helpers.php (con respaldo por defecto)
        $colores    = function_exists('getColores') ? getColores() : [];
        $colorPrim  = $colores['primary']['hex'] ?? '004aad';
        $colorWhite = $colores['white']['hex'] ?? 'ffffff';
        $colorHead  = $colores['blue_light']['hex'] ?? 'dbeafe';
        $colorBlack = $colores['black']['hex'] ?? '000000';

        // 2. Calcular automáticamente la letra de la última columna (soporta A..Z, AA..ZZ, etc.)
        $totalColumnas = count($columnas);
        $ultimaColumna = PHPExcel_Cell::stringFromColumnIndex($totalColumnas - 1);

        // 3. Crear el libro de Excel y configurar metadatos estándar del ERP
        $objPHPExcel = new PHPExcel();
        $objPHPExcel->getProperties()
            ->setCreator('IDEAL 10')
            ->setLastModifiedBy('IDEAL 10')
            ->setTitle($titulo !== '' ? $titulo : 'Exportar Excel')
            ->setSubject($modulo)
            ->setDescription('Documento generado con ExcelExportService')
            ->setCategory('reportes');

        $sheet = $objPHPExcel->setActiveSheetIndex(0);
        // Excel limita el nombre de la hoja a 31 caracteres y no permite ciertos símbolos
        $sheet->setTitle(substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $hoja), 0, 31));

        // 4. Alineación base para todas las columnas del reporte (izquierda y centrado vertical)
        $sheet->getStyle("A:{$ultimaColumna}")->applyFromArray([
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
                'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER,
            ],
        ]);

        // 5. Fila 1 (Módulo) y Fila 2 (Título): combinar celdas de A hasta la última columna
        $sheet->mergeCells("A1:{$ultimaColumna}1")
            ->mergeCells("A2:{$ultimaColumna}2")
            ->setCellValue('A1', $modulo)
            ->setCellValue('A2', $titulo);

        // Estilo Fila 1: fondo primary (azul ERP), letra blanca Verdana 10 negrita
        $sheet->getStyle('A1')->getFill()
            ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($colorPrim);
        $sheet->getStyle('A1')->getFont()
            ->setBold(true)
            ->setName('Verdana')
            ->setSize(10)
            ->getColor()
            ->setRGB($colorWhite);

        // Estilo Fila 2: letra negra Verdana 10 negrita
        $sheet->getStyle('A2')->getFont()
            ->setBold(true)
            ->setName('Verdana')
            ->setSize(10)
            ->getColor()
            ->setRGB($colorBlack);

        // Centrar horizontalmente tanto el módulo (A1) como el título (A2)
        $sheet->getStyle('A1:A2')->getAlignment()->applyFromArray([
            'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
        ]);

        // 6. Fila 3: escribir encabezados de cada columna dinámicamente
        foreach ($columnas as $colIndex => $col) {
            $letra = PHPExcel_Cell::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$letra}3", $col['label'] ?? '');
        }

        // Estilo Fila 3: fondo azul claro (blue_light) y texto en negrita
        $sheet->getStyle("A3:{$ultimaColumna}3")->getFill()
            ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB($colorHead);
        $sheet->getStyle("A3:{$ultimaColumna}3")->getFont()->setBold(true);

        // 7. Filas 4..N: llenar los registros del listado
        $rowNum = 4;
        foreach ($datos as $idx => $item) {
            foreach ($columnas as $colIndex => $col) {
                $letra  = PHPExcel_Cell::stringFromColumnIndex($colIndex);
                $celda  = "{$letra}{$rowNum}";
                $valor  = self::resolverValor($item, $col, $idx);
                $format = $col['format'] ?? null;

                // Si la columna es 'text', se escribe explícitamente como cadena
                // para evitar que cédulas, NITs o códigos con ceros a la izquierda se alteren.
                if ($format === 'text') {
                    $sheet->setCellValueExplicit($celda, (string) $valor, PHPExcel_Cell_DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($celda, $valor);
                }
            }
            $rowNum++;
        }

        $ultimaFila = $rowNum - 1;

        // 8. Aplicar bordes finos negros en una sola operación sobre toda la tabla (más rápido que fila por fila)
        $rangoBordes = $ultimaFila >= 4 ? "A1:{$ultimaColumna}{$ultimaFila}" : "A1:{$ultimaColumna}3";
        $sheet->getStyle($rangoBordes)->applyFromArray([
            'borders' => [
                'allborders' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN,
                    'color' => ['argb' => 'FF000000'],
                ],
            ],
        ]);

        // 9. Aplicar formatos numéricos, alineaciones y anchos por columna
        foreach ($columnas as $colIndex => $col) {
            $letra = PHPExcel_Cell::stringFromColumnIndex($colIndex);

            // Ancho fijo si se especificó 'width'; si no, ajuste automático al contenido
            if (isset($col['width']) && is_numeric($col['width'])) {
                $sheet->getColumnDimension($letra)->setWidth((float) $col['width']);
            } else {
                $sheet->getColumnDimension($letra)->setAutoSize(true);
            }

            // Formatos y alineaciones solo se aplican al rango de datos (fila 4 en adelante)
            if ($ultimaFila >= 4) {
                $rangoColumna = "{$letra}4:{$letra}{$ultimaFila}";

                if (!empty($col['format']) && $col['format'] !== 'text') {
                    $codigoFormato = self::FORMATOS[$col['format']] ?? $col['format'];
                    $sheet->getStyle($rangoColumna)->getNumberFormat()->setFormatCode($codigoFormato);
                }

                if (!empty($col['align'])) {
                    $alineacion = self::resolverAlineacion($col['align']);
                    if ($alineacion !== null) {
                        $sheet->getStyle($rangoColumna)->getAlignment()->setHorizontal($alineacion);
                    }
                }
            }
        }

        return $objPHPExcel;
    }

    /**
     * Genera el archivo Excel y lo envía directamente como descarga al navegador.
     *
     * @param array $config Misma configuración de `build()` más:
     *  - archivo (string) Nombre del archivo sin extensión (por defecto 'reporte').
     *
     * @return void
     */
    public static function download(array $config): void
    {
        $nombreArchivo = isset($config['archivo']) && $config['archivo'] !== ''
            ? (string) $config['archivo']
            : 'reporte';

        // Evitar que warnings/notices previos corrompan el binario .xlsx
        error_reporting(E_ERROR);

        $objPHPExcel = self::build($config);

        // Limpiar cualquier salida previa en el búfer antes de enviar cabeceras HTTP
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $nombreArchivo . '.xlsx"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
        exit;
    }

    /**
     * Extrae el valor de una celda desde la fila actual.
     * Soporta una clave de texto ('id_recaudo') o un callback personalizado.
     *
     * @param array $item Fila de datos actual.
     * @param array $col  Definición de la columna.
     * @param int   $idx  Índice de la fila (base 0).
     * @return mixed
     */
    private static function resolverValor(array $item, array $col, int $idx)
    {
        if (!isset($col['key'])) {
            return '';
        }

        if (is_callable($col['key'])) {
            return call_user_func($col['key'], $item, $idx);
        }

        $clave = $col['key'];
        return array_key_exists($clave, $item) ? $item[$clave] : '';
    }

    /**
     * Traduce un nombre de alineación simple a la constante de PHPExcel.
     *
     * @param string $align 'left', 'center' o 'right'.
     * @return string|null
     */
    private static function resolverAlineacion(string $align): ?string
    {
        switch (strtolower($align)) {
            case 'center':
                return PHPExcel_Style_Alignment::HORIZONTAL_CENTER;
            case 'right':
                return PHPExcel_Style_Alignment::HORIZONTAL_RIGHT;
            case 'left':
                return PHPExcel_Style_Alignment::HORIZONTAL_LEFT;
            default:
                return null;
        }
    }
}
