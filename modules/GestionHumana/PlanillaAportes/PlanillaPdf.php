<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\GestionHumana\Pago\EstadoPago;

/** La planilla en PDF: una fila por persona, con lo guardado. Firma quien firma el pago (PagoPdf::FIRMA). */
final class PlanillaPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    /** @var array<string, array{0: float, 1: string}>  título => ancho y alineación */
    private const array DATOS = ['Documento' => [17, 'C'], 'Nombre' => [30, 'L'], 'Básico' => [14, 'R'], 'Días' => [8, 'C']];

    /** El de cada valor: con DATOS, suman el ancho de la hoja. */
    private const float ANCHO = 11.9;

    /** Los títulos que no caben. */
    private const array CORTOS = ['Salud empleado' => 'Salud empl.', 'Salud entidad' => 'Salud ent.', 'Pensión empleado' => 'Pens. empl.', 'Pensión entidad' => 'Pens. ent.', 'Aporta la entidad' => 'Entidad', 'Aporta el empleado' => 'Empl.', 'Inst. técnico' => 'Inst. téc.'];

    /**
     * @param  array<string, mixed>  $planilla  de PlanillaReader::leer()
     * @param  list<PersonaCotizante>  $personas
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        Issuer $entidad,
        private readonly array $planilla,
        private readonly array $personas,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle("Planilla de aportes {$planilla['id']}");
    }

    public function render(): self
    {
        $this->AddPage();
        $sumas = PersonaCotizante::sumas($this->planilla['filas']);
        $this->summaryBoxes([
            ['label' => 'Descripción', 'value' => $this->planilla['descripcion']],
            ['label' => 'Personas', 'value' => (string) count($this->personas), 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => EstadoPago::from($this->planilla['estado'])->label(), 'width' => 52.0, 'align' => 'C'],
            ['label' => 'Total de la planilla', 'value' => $this->money($sumas[array_key_last($sumas)]), 'width' => 44.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(3);

        $dinero = static fn (float $valor): string => number_format($valor);
        $this->table(
            [
                ...array_map(static fn (string $titulo, array $columna): array => ['label' => $titulo, 'width' => (float) $columna[0], 'align' => $columna[1]], array_keys(self::DATOS), self::DATOS),
                ...array_map(static fn (string $titulo): array => ['label' => self::CORTOS[$titulo] ?? $titulo, 'width' => self::ANCHO, 'align' => 'R'], array_values(PersonaCotizante::VALORES)),
            ],
            array_map(static fn (PersonaCotizante $una): array => [$una->documento, $una->nombre, $dinero($una->salario), (string) $una->dias, ...array_map($dinero, $una->valores)], $this->personas),
            ['label' => 'TOTALES', 'values' => array_map($dinero, $sumas)],
            5.6,
            $this->signaturesHeight(count($this->firmantes)),
        );
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Planilla de aportes';
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->planilla['id'], 'Fecha' => $this->planilla['fecha'], 'Mes' => implode('/', array_reverse(explode('-', $this->planilla['mes'])))];
    }
}
