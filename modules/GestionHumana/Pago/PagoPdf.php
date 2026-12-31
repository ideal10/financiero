<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/** La liquidación en PDF: una fila por persona, con lo guardado. Sin firmantes en "Firmas pdf", la firma sale en blanco. */
final class PagoPdf extends DocumentPdf
{
    /** adm_firma.id de "Liquidación de nómina". */
    public const int FIRMA = 21;

    protected const string ORIENTATION = 'L';

    /** @var array<string, array{0: float, 1: string}>  título => ancho y alineación; suman el ancho de la hoja */
    private const array COLUMNAS = [
        'Documento' => [17, 'C'], 'Nombre' => [24, 'L'], 'Cargo' => [21, 'L'], 'Sector' => [22.5, 'L'], 'Básico' => [14, 'R'], 'Días' => [8.5, 'C'], 'Sueldo' => [14, 'R'], 'Alim.' => [11, 'R'], 'Transp.' => [12.5, 'R'],
        'Otros pagos' => [14, 'R'], 'Total dev.' => [15, 'R'], 'Salud' => [12, 'R'], 'Pensión' => [12.5, 'R'], 'FSP' => [10, 'R'], 'Reten.' => [12.4, 'R'], 'Otros desc.' => [12.5, 'R'], 'Total desc.' => [12.5, 'R'], 'Neto a pagar' => [14, 'R'],
    ];

    /** Las que no se suman. */
    private const int DATOS = 6;

    /**
     * @param  array<string, mixed>  $pago  de PagoReader::leer()
     * @param  list<PersonaPagada>  $personas
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        Issuer $entidad,
        private readonly array $pago,
        private readonly array $personas,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle("Liquidación de nómina {$pago['id']}");
    }

    public function render(): self
    {
        $this->AddPage();
        $neto = array_sum(array_map(static fn (PersonaPagada $una): float => $una->neto(), $this->personas));
        $this->summaryBoxes([
            ['label' => 'Descripción', 'value' => $this->pago['descripcion']],
            ['label' => 'Personas', 'value' => (string) count($this->personas), 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => EstadoPago::from($this->pago['estado'])->label(), 'width' => 52.0, 'align' => 'C'],
            ['label' => 'Neto a pagar', 'value' => $this->money($neto), 'width' => 44.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(3);

        $valores = array_map(self::valores(...), $this->personas);
        $dinero = fn (float $valor): string => number_format($valor);
        $this->table(
            array_map(static fn (string $titulo, array $columna): array => ['label' => $titulo, 'width' => (float) $columna[0], 'align' => $columna[1]], array_keys(self::COLUMNAS), self::COLUMNAS),
            array_map(static fn (PersonaPagada $una, array $suyos): array => [$una->documento, $una->nombre, $una->cargo, $una->sector, $dinero($una->salario), (string) $una->dias, ...array_map($dinero, $suyos)], $this->personas, $valores),
            ['label' => 'TOTALES', 'values' => array_map(static fn (int $columna): string => $dinero((float) array_sum(array_column($valores, $columna))), range(0, count(self::COLUMNAS) - self::DATOS - 1))],
            5.8,
            $this->signaturesHeight(count($this->firmantes)),
        );
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->pago['retroactivo'] ? 'Retroactivo de nómina' : 'Pago de empleados y descuentos';
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->pago['id'], 'Fecha' => $this->pago['fecha'], 'Mes' => implode('/', array_reverse(explode('-', $this->pago['mes'])))];
    }

    /** @return list<float> */
    private static function valores(PersonaPagada $una): array
    {
        $sueldo = $una->pagos['01'] ?? 0.0;
        $alimentacion = $una->pagos['04'] ?? 0.0;
        $transporte = $una->pagos['05'] ?? 0.0;

        return [$sueldo, $alimentacion, $transporte, $una->devengado() - $sueldo - $alimentacion - $transporte, $una->devengado(), $una->salud, $una->pension, $una->fondo, $una->retencion, $una->descuentos, $una->totalDescuentos(), $una->neto()];
    }
}
