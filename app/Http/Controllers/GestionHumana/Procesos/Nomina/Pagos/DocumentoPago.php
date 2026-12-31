<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Pagos;

use App\Database;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Storage\Branding;
use Modules\GestionHumana\Pago\PagoPdf;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\Pago\PagoSpreadsheet;
use Modules\GestionHumana\Pago\PersonaPagada;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El PDF y el Excel de un pago de empleados: los abren Pago de empleados y el Reporte de nómina. */
final readonly class DocumentoPago
{
    /**
     * @param  array<string, mixed>  $pago
     * @param  list<PersonaPagada>  $personas
     */
    private function __construct(private array $pago, private array $personas)
    {
    }

    public static function de(int $id): ?self
    {
        $pagos = new PagoReader(Database::connection());
        $pago = $pagos->leer($id);

        return $pago === null ? null : new self($pago, PersonaPagada::todas($pago['filas'], $pagos->cargos(array_column($pago['filas'], 'contrato_id'), [$pago['preliquidacion']], $pago['mes'])));
    }

    /** Lo abre en el navegador, firmado por quien diga "Firmas pdf" en la fecha del pago. */
    public function pdf(string $usuario, string $ip): void
    {
        $firma = ['firma' => PagoPdf::FIRMA, 'consecutivo' => $this->pago['id'], 'fecha' => $this->pago['fecha']];
        setFirmaPdf($firma);
        (new PagoPdf(
            Issuer::current(Database::mysqli()),
            $this->pago,
            $this->personas,
            Branding::logoPath(),
            $usuario,
            $ip,
            array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($firma)),
        ))->render()->Output("liquidacion_{$this->pago['id']}.pdf", 'I');
    }

    public function excel(string $generado): Spreadsheet
    {
        return (new PagoSpreadsheet(Issuer::current(Database::mysqli()), $this->pago, $this->personas, $generado, Branding::logoPath()))->build();
    }
}
