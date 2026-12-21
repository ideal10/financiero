<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de las cuentas que la dependencia marcó para trabajar, con sus
 * cuentas de agrupación en negrilla (CatalogoCuentasQuery::seleccionadas()).
 * La legacy lo armaba con lo que enviaba la pantalla y titulaba las columnas
 * "Código usuario", "Nombre" y "Ruta"; ahora lo lee el servidor y las
 * columnas son Código, Nombre y Tipo.
 */
final readonly class CuentasSeleccionadasSpreadsheet
{
    /**
     * @param  list<array{codigo: string, nombre: string, tipo: string, nivel: int}>  $cuentas
     */
    public function __construct(
        private Issuer $issuer,
        private CatalogoPresupuestal $catalogo,
        private string $dependencia,
        private array $cuentas,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return 'catalogo_cuentas_'.$this->catalogo->nombre().'_entidad.xlsx';
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(
            fn (array $cuenta): array => ListingSpreadsheet::row(
                [$cuenta['codigo'], $cuenta['nombre'], $cuenta['tipo'] === 'A' ? 'Agrupación' : 'Captura'],
                $cuenta['tipo'] === 'A' ? ListingSpreadsheet::BOLD : '',
            ),
            $this->cuentas,
        );
        $captura = count(array_filter($this->cuentas, fn (array $c): bool => $c['tipo'] !== 'A'));

        return (new ListingSpreadsheet(
            $this->issuer,
            'Catálogo de cuentas de '.$this->catalogo->nombre().' para uso de la entidad',
            'Dependencia '.$this->dependencia,
            [
                ['title' => 'Código', 'width' => 26, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre', 'width' => 80, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Tipo', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            notes: [$captura === 1 ? '1 cuenta de captura seleccionada.' : "{$captura} cuentas de captura seleccionadas."],
            logoPath: $this->logoPath,
            sheetName: 'Cuentas',
            subject: 'Presupuesto',
        ))->build();
    }
}
