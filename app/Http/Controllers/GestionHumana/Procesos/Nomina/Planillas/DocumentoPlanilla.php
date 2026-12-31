<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Planillas;

use App\Database;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Storage\Branding;
use Modules\GestionHumana\Pago\PagoPdf;
use Modules\GestionHumana\Pago\PagoReader;
use Modules\GestionHumana\PlanillaAportes\PersonaCotizante;
use Modules\GestionHumana\PlanillaAportes\PlanillaPdf;
use Modules\GestionHumana\PlanillaAportes\PlanillaReader;
use Modules\GestionHumana\PlanillaAportes\PlanillaSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El PDF y el Excel de una planilla: los abren Planilla y el Reporte de nómina. */
final readonly class DocumentoPlanilla
{
    /**
     * @param  array<string, mixed>  $planilla
     * @param  list<PersonaCotizante>  $personas
     */
    private function __construct(private array $planilla, private array $personas)
    {
    }

    public static function de(int $id): ?self
    {
        $db = Database::connection();
        $planilla = (new PlanillaReader($db))->leer($id);
        if ($planilla === null) {
            return null;
        }
        $cargos = (new PagoReader($db))->cargos(array_column($planilla['filas'], 'contrato_id'), array_column($planilla['pagos'], 'preliquidacion'), $planilla['pagos'][0]['mes'] ?? $planilla['mes']);

        return new self($planilla, PersonaCotizante::todas($planilla['filas'], $cargos));
    }

    /** Lo abre en el navegador, firmado por quien diga "Firmas pdf" en la fecha de la planilla. */
    public function pdf(string $usuario, string $ip): void
    {
        $firma = ['firma' => PagoPdf::FIRMA, 'consecutivo' => $this->planilla['id'], 'fecha' => $this->planilla['fecha']];
        setFirmaPdf($firma);
        (new PlanillaPdf(
            Issuer::current(Database::mysqli()),
            $this->planilla,
            $this->personas,
            Branding::logoPath(),
            $usuario,
            $ip,
            array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($firma)),
        ))->render()->Output("planilla_{$this->planilla['id']}.pdf", 'I');
    }

    public function excel(string $generado): Spreadsheet
    {
        return (new PlanillaSpreadsheet(Issuer::current(Database::mysqli()), $this->planilla, $this->personas, $generado, Branding::logoPath()))->build();
    }
}
