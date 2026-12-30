<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Los listados del inventario en PDF y en Excel, con las mismas columnas en los
 * dos.
 */
final readonly class ExportacionInventario
{
    private const string TEXTO = ListingSpreadsheet::TEXT;

    private const string CODIGO = ListingSpreadsheet::CODE;

    private const string FECHA = ListingSpreadsheet::DATE;

    private const string VALOR = ListingSpreadsheet::AMOUNT;

    /** En el PDF, con hasta cuatro decimales; en Excel, el número completo. */
    private const string CANTIDAD = 'cantidad';

    /**
     * @param  array<string, string>  $campos  el recuadro del PDF, hasta tres
     * @param  string  $filtros  lo que dice el Excel bajo el título
     * @param  list<array{string, string, string, float|null}>  $columnas  título, clave de la fila, tipo y ancho en el PDF (null: lo que sobre)
     * @param  list<array<string, mixed>>  $filas
     * @param  array<string, float>  $totales  clave => valor
     * @param  list<array{label: string, value: string, width?: float}>  $resumen  recuadros sobre la tabla del PDF
     * @param  string|null  $firma  quien firma a mano al final del PDF
     */
    private function __construct(
        public string $archivo,
        private string $titulo,
        private array $campos,
        private string $filtros,
        private array $columnas,
        private array $filas,
        private array $totales = [],
        private array $resumen = [],
        private ?string $firma = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $kardex  de KardexReport::articulo()
     */
    public static function kardex(string $articulo, string $bodega, Control $control, string $desde, string $hasta, array $kardex): self
    {
        $inicial = ['fecha' => '', 'documento' => 'Saldo anterior', 'saldo_cantidad' => $kardex['inicial']['cantidad'], 'saldo_unitario' => $kardex['inicial']['unitario'], 'saldo_costo' => $kardex['inicial']['costo']];

        return new self(
            'kardex',
            'Kardex por artículo',
            ['Desde' => self::fecha($desde), 'Hasta' => self::fecha($hasta), 'Control' => $control->label()],
            "{$articulo}   ·   {$bodega}   ·   {$control->label()}   ·   Del ".self::fecha($desde).' al '.self::fecha($hasta),
            [
                ['Fecha', 'fecha', self::FECHA, 17], ['Documento', 'documento', self::TEXTO, null], ['Serie o lote', 'referencia', self::TEXTO, 20], ['Costo unitario', 'unitario', self::VALOR, 21],
                ['Entra', 'entra_cantidad', self::CANTIDAD, 16], ['Valor que entra', 'entra_costo', self::VALOR, 25], ['Sale', 'sale_cantidad', self::CANTIDAD, 16], ['Valor que sale', 'sale_costo', self::VALOR, 25],
                ['Saldo', 'saldo_cantidad', self::CANTIDAD, 16], ['Unitario del saldo', 'saldo_unitario', self::VALOR, 23], ['Valor del saldo', 'saldo_costo', self::VALOR, 26],
            ],
            [$inicial, ...$kardex['filas']],
            $kardex['totales'],
            [['label' => 'Artículo', 'value' => $articulo], ['label' => 'Bodega', 'value' => $bodega, 'width' => 70.0]],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $filas  de KardexReport::existencias()
     */
    public static function existencias(string $fecha, Control $control, array $filas, float $costo): self
    {
        return new self(
            'existencias_inventario',
            'Existencias del inventario',
            ['Fecha' => self::fecha($fecha), 'Control' => $control->label(), 'Artículos' => (string) count($filas)],
            'Al '.self::fecha($fecha)."   ·   {$control->label()}",
            [
                ['Código', 'codigo', self::CODIGO, 19], ['Artículo', 'nombre', self::TEXTO, null], ['Grupo', 'grupo', self::TEXTO, 34], ['Bodega', 'bodega', self::TEXTO, 28], ['Unidad', 'unidad', self::TEXTO, 18],
                ['Último movimiento', 'documento', self::TEXTO, 36], ['Fecha', 'fecha', self::FECHA, 17], ['Cantidad', 'cantidad', self::CANTIDAD, 17], ['Costo unitario', 'unitario', self::VALOR, 22], ['Valor', 'costo', self::VALOR, 26],
            ],
            $filas,
            ['costo' => $costo],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $filas  de DocumentoRepository::search()
     */
    public static function documentos(string $titulo, string $filtros, array $filas): self
    {
        return new self('documentos_inventario', $titulo, [], $filtros, [
            ['Tipo', 'tipo_nombre', self::TEXTO, 34], ['Número', 'numero', self::CODIGO, 14], ['Fecha', 'fecha', self::FECHA, 17], ['Bodega', 'bodega', self::TEXTO, 28], ['Bodega de destino', 'destino', self::TEXTO, 28],
            ['Documento del tercero', 'tercero', self::CODIGO, 22], ['Tercero', 'tercero_nombre', self::TEXTO, 40], ['Descripción', 'descripcion', self::TEXTO, null], ['Control', 'control_nombre', self::TEXTO, 22],
            ['Estado', 'estado_nombre', self::CODIGO, 18], ['Costo', 'costo', self::VALOR, 26],
        ], array_map(static fn (array $fila): array => $fila + ['estado_nombre' => DocumentoSearch::ESTADOS[$fila['estado']]], $filas), ['costo' => array_sum(array_column($filas, 'costo'))]);
    }

    /**
     * @param  array<string, mixed>  $documento  de DocumentoRepository::find()
     */
    public static function documento(array $documento): self
    {
        $datos = array_filter([
            'Bodega' => $documento['bodega'].($documento['destino'] === '' ? '' : " → {$documento['destino']}"),
            'Tercero' => trim("{$documento['tercero']} {$documento['tercero_nombre']}"),
            'Dependencia' => $documento['dependencia'],
            'Soporte' => $documento['soporte'],
            'RP' => $documento['rp'],
            'Comprobante' => $documento['comprobante'],
            'Descripción' => $documento['descripcion'],
        ], static fn (string $valor): bool => $valor !== '');

        return new self(
            "{$documento['tipo']}_{$documento['numero']}",
            $documento['tipo_nombre'],
            ['Número' => (string) $documento['numero'], 'Fecha' => self::fecha($documento['fecha']), 'Estado' => DocumentoSearch::ESTADOS[$documento['estado']]],
            '',
            [
                ['Código', 'codigo', self::CODIGO, 20], ['Artículo', 'nombre', self::TEXTO, null], ['Unidad', 'unidad', self::TEXTO, 22], ['Serie o lote', 'referencia', self::TEXTO, 32],
                ['Cuenta', 'cuenta', self::CODIGO, 24], ['Cantidad', 'cantidad', self::CANTIDAD, 20], ['Costo unitario', 'unitario', self::VALOR, 26], ['Costo', 'costo', self::VALOR, 30],
            ],
            $documento['lineas'],
            ['costo' => $documento['costo']],
            array_map(static fn (string $nombre, string $valor): array => ['label' => $nombre, 'value' => $valor], array_keys($datos), array_values($datos)),
            'RECIBE',
        );
    }

    public function spreadsheet(Issuer $issuer, string $logo, string $generado): Spreadsheet
    {
        $tipos = array_map(static fn (array $columna): string => $columna[2] === self::CANTIDAD ? self::VALOR : $columna[2], $this->columnas);

        return (new ListingSpreadsheet(
            $issuer,
            $this->titulo,
            $this->filtros,
            array_map(static fn (array $columna, string $tipo): array => ['title' => $columna[0], 'width' => $columna[3] === null ? 48 : max(12, (int) round($columna[3] * 0.75)), 'type' => $tipo], $this->columnas, $tipos),
            array_map(fn (array $fila): array => ListingSpreadsheet::row(array_map(static fn (array $columna): mixed => $fila[$columna[1]] ?? '', $this->columnas)), $this->filas),
            $generado,
            totals: ['label' => 'TOTAL', 'values' => $this->porPosicion()],
            logoPath: $logo,
            sheetName: mb_substr($this->titulo, 0, 31),
            subject: 'Almacén',
        ))->build();
    }

    public function pdf(Issuer $issuer, string $logo, string $usuario, string $ip, string $impreso): ListingPdf
    {
        $totales = $this->porPosicion();
        $primero = $totales === [] ? 0 : min(array_keys($totales));
        $valores = [];
        for ($i = $primero; $i < count($this->columnas); $i++) {
            $valores[] = isset($totales[$i]) ? self::mostrar($totales[$i], $this->columnas[$i][2]) : '';
        }

        return new ListingPdf(
            $issuer,
            $this->titulo,
            $this->campos,
            array_map(static fn (array $columna): array => ['label' => $columna[0], 'align' => match ($columna[2]) {
                self::VALOR, self::CANTIDAD => 'R',
                self::TEXTO => 'L',
                default => 'C',
            }] + ($columna[3] === null ? [] : ['width' => (float) $columna[3]]), $this->columnas),
            array_map(fn (array $fila): array => array_map(static fn (array $columna): string => self::mostrar($fila[$columna[1]] ?? null, $columna[2]), $this->columnas), $this->filas),
            $totales === [] ? null : ['label' => 'TOTAL', 'values' => $valores],
            $this->resumen,
            $logo,
            $usuario,
            $ip,
            $impreso,
            blankSignature: $this->firma,
        );
    }

    /**
     * @return array<int, float> posición de la columna => total
     */
    private function porPosicion(): array
    {
        $totales = [];
        foreach ($this->columnas as $posicion => $columna) {
            if (isset($this->totales[$columna[1]])) {
                $totales[$posicion] = (float) $this->totales[$columna[1]];
            }
        }

        return $totales;
    }

    private static function mostrar(mixed $valor, string $tipo): string
    {
        return match (true) {
            $valor === null, $valor === '' => '',
            $tipo === self::VALOR => number_format((float) $valor, 2),
            $tipo === self::CANTIDAD => rtrim(rtrim(number_format((float) $valor, 4), '0'), '.'),
            $tipo === self::FECHA => self::fecha((string) $valor),
            default => (string) $valor,
        };
    }

    private static function fecha(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', $fecha)));
    }
}
