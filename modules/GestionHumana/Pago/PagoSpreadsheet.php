<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de un pago: una hoja con cada pago y otra con una fila por persona. */
final readonly class PagoSpreadsheet
{
    /**
     * @param  array<string, mixed>  $pago  de PagoReader::leer()
     * @param  list<PersonaPagada>  $personas
     */
    public function __construct(
        private Issuer $issuer,
        private array $pago,
        private array $personas,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $libro = $this->liquidacion()->build();
        $libro->addExternalSheet($this->nomina()->build()->getActiveSheet());
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    private function liquidacion(): ListingSpreadsheet
    {
        $texto = static fn (string $titulo, int $ancho, string $tipo): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valores = ['Valor' => 'total', 'IBC' => 'valor_ibc', 'Salud' => 'valor_salud_empleado', 'Pensión' => 'valor_pension_empleado', 'FSP' => 'valor_fondo', 'Retención' => 'valor_retencion', 'Otros descuentos' => 'valor_descuento', 'Total descuentos' => 'valor_total_descuentos', 'Neto a pagar' => 'valor_neto'];
        $sumas = static fn (array $filas): array => array_map(static fn (string $campo): float => (float) array_sum(array_column($campo === 'total' ? array_filter($filas, static fn (array $fila): bool => ! PagoReader::yaSePago($fila)) : $filas, $campo)), array_values($valores));
        $filas = [];
        foreach ($this->porPersona() as $suyas) {
            foreach ($suyas as $fila) {
                $filas[] = ListingSpreadsheet::row([$fila['nombre'], $fila['nombre_tercero'], $fila['documento'], $fila['salario'], $fila['dias'], ...array_map(static fn (string $campo): float => $fila[$campo], array_values($valores))]);
            }
            $filas[] = ListingSpreadsheet::row(['Subtotal', $suyas[0]['nombre_tercero'], $suyas[0]['documento'], null, null, ...$sumas($suyas)], ListingSpreadsheet::SUBTOTAL);
        }
        $sinPagar = array_any($this->pago['filas'], PagoReader::yaSePago(...));

        return $this->hoja(
            'Liquidación',
            [$texto('Tipo', 40, ListingSpreadsheet::TEXT), $texto('Persona', 36, ListingSpreadsheet::TEXT), $texto('Documento', 14, ListingSpreadsheet::CODE), $texto('Básico', 15, ListingSpreadsheet::AMOUNT), $texto('Días', 7, ListingSpreadsheet::NUMBER), ...array_map(static fn (string $titulo): array => $texto($titulo, 15, ListingSpreadsheet::AMOUNT), array_keys($valores))],
            $filas,
            5,
            $sumas($this->pago['filas']),
            $sinPagar ? ['Los días de vacaciones ya se pagaron: cotizan en este mes, pero no suman al valor ni al neto.'] : [],
        );
    }

    /** Una columna por cada pago y por cada clase de descuento que tenga alguien. */
    private function nomina(): ListingSpreadsheet
    {
        $nombres = $clases = $restados = [];
        foreach ($this->pago['filas'] as $fila) {
            // La incapacidad se paga con la variable del sueldo: el nombre es el del primero que no es novedad.
            if (! isset($nombres[$fila['tipo_pago']]) || str_contains($nombres[$fila['tipo_pago']], ' - SUELDO')) {
                $nombres[$fila['tipo_pago']] = $fila['nombre'];
            }
        }
        ksort($nombres, SORT_NUMERIC);
        foreach ($this->pago['descuentos'] as $descuento) {
            if ($descuento['restado']) {
                $clases[$descuento['tipo']] = $descuento['nombre_tipo'];
                $restados['d'.$descuento['documento']][$descuento['tipo']] = ($restados['d'.$descuento['documento']][$descuento['tipo']] ?? 0.0) + $descuento['valor'];
            }
        }
        ksort($clases, SORT_NUMERIC);

        $valores = array_map(static function (PersonaPagada $una) use ($nombres, $clases, $restados): array {
            $suyos = array_map(static fn (int|string $clase): float => $restados['d'.$una->documento][$clase] ?? 0.0, array_keys($clases));

            return [
                ...array_map(static fn (int|string $variable): float => $una->pagos[$variable] ?? 0.0, array_keys($nombres)),
                $una->devengado(), $una->salud, $una->pension, $una->fondo, $una->retencion, ...$suyos, $una->descuentos - array_sum($suyos), $una->totalDescuentos(), $una->neto(),
            ];
        }, $this->personas);
        $titulos = [...array_values($nombres), 'Total devengado', 'Salud', 'Pensión', 'FSP', 'Retención', ...array_values($clases), 'Otros descuentos', 'Total descuentos', 'Neto a pagar'];
        // Los descuentos ya están en su columna: la de los demás solo va si alguien tiene.
        $otros = count($titulos) - 3;
        if (array_all($valores, static fn (array $suyos): bool => abs($suyos[$otros]) < 0.01)) {
            unset($titulos[$otros]);
            foreach ($valores as &$suyos) {
                unset($suyos[$otros]);
            }
            unset($suyos);
        }

        return $this->hoja(
            'Nómina',
            [
                ['title' => 'Documento', 'width' => 14, 'type' => ListingSpreadsheet::CODE], ['title' => 'Nombre', 'width' => 36, 'type' => ListingSpreadsheet::TEXT], ['title' => 'Cargo', 'width' => 34, 'type' => ListingSpreadsheet::TEXT], ['title' => 'Sector', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Básico', 'width' => 15, 'type' => ListingSpreadsheet::AMOUNT], ['title' => 'Días', 'width' => 7, 'type' => ListingSpreadsheet::NUMBER], ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT], array_values($titulos)),
            ],
            array_map(static fn (PersonaPagada $una, array $suyos): array => ListingSpreadsheet::row([$una->documento, $una->nombre, $una->cargo, $una->sector, $una->salario, $una->dias, ...array_values($suyos)]), $this->personas, $valores),
            6,
            array_map(static fn (int $columna): float => (float) array_sum(array_map(static fn (array $suyos): float => array_values($suyos)[$columna], $valores)), array_keys(array_values($titulos))),
        );
    }

    /**
     * @param  list<array{title: string, width: int, type: string}>  $columnas
     * @param  list<array<string, mixed>>  $filas
     * @param  int  $desde  la primera columna que se suma
     * @param  list<float>  $totales
     * @param  list<string>  $notas
     */
    private function hoja(string $nombre, array $columnas, array $filas, int $desde, array $totales, array $notas = []): ListingSpreadsheet
    {
        $subtitulo = "Liquidación {$this->pago['id']}   ·   Mes ".implode('/', array_reverse(explode('-', $this->pago['mes'])))."   ·   {$this->pago['descripcion']}".($this->pago['estado'] === EstadoPago::Anulado->value ? '   ·   ANULADA' : '');

        return new ListingSpreadsheet($this->issuer, 'Pago de empleados y descuentos', $subtitulo, $columnas, $filas, $this->generatedAt, ['label' => 'TOTAL', 'values' => array_combine(array_map(static fn (int $i): int => $i + $desde, array_keys($totales)), $totales)], $notas, $this->logoPath, $nombre, 'Gestión Humana');
    }

    /** @return array<string, non-empty-list<array<string, mixed>>> */
    private function porPersona(): array
    {
        $personas = [];
        foreach ($this->pago['filas'] as $fila) {
            $personas['d'.$fila['documento']][] = $fila;
        }

        return $personas;
    }
}
