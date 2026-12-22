<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

/**
 * What the CDP request view (presupuesto/procesos/solicitud-cdp/ver,
 * solicitud_cdp_ver.js; before it plan-visualizarSolicitudCdp.php) posts to
 * print a request: which request it is and its saved header fields.
 */
final readonly class SolicitudCdpPrintRequest
{
    public const int OPERATING = 1;

    public const int INVESTMENT = 2;

    public const int CONTRACT = 1;

    public function __construct(
        public int $id,
        public string $number,
        public string $requestDate,
        public string $expiryDate = '',
        public int $budgetType = 0,
        public string $expenseTypeCode = '',
        public string $requestingArea = '',
        public string $requestingAreaCode = '',
        public string $procurementPlan = '',
        public string $procurementMethod = '',
        public string $purpose = '',
        public string $sectorCode = '',
        public string $sectorName = '',
        public int $documentType = 0,
        public int $contractType = 0,
        public string $actNumber = '',
        public string $actDate = '',
        public string $status = '',
    ) {
    }

    /**
     * Reads the screen's form fields (id, consecutivo, fechaSolicitud,
     * fechaVencimiento, tipoPresupuesto, tipoGasto, areaSolicitante,
     * codArea, codPaa, modalidad, objeto, codSector, nombreSector,
     * tipoDocumento, tipoContrato, numeroActo, fechaActo, estado). The
     * detail rows and future years it also posts are read from the request
     * itself.
     *
     * @param  array<string, mixed>  $form
     */
    public static function fromForm(array $form): self
    {
        $text = fn (string $field): string => (string) ($form[$field] ?? '');

        return new self(
            id: (int) $text('id'),
            number: $text('consecutivo'),
            requestDate: $text('fechaSolicitud'),
            expiryDate: $text('fechaVencimiento'),
            budgetType: (int) $text('tipoPresupuesto'),
            expenseTypeCode: $text('tipoGasto'),
            requestingArea: $text('areaSolicitante'),
            requestingAreaCode: $text('codArea'),
            procurementPlan: $text('codPaa'),
            procurementMethod: $text('modalidad'),
            purpose: $text('objeto'),
            sectorCode: $text('codSector'),
            sectorName: $text('nombreSector'),
            documentType: (int) $text('tipoDocumento'),
            contractType: (int) $text('tipoContrato'),
            actNumber: $text('numeroActo'),
            actDate: $text('fechaActo'),
            status: $text('estado'),
        );
    }

    /**
     * What solicitud_cdp_ver.js posts of a saved request.
     *
     * @param  array<string, mixed>  $request  SolicitudCdpQuery::find()
     */
    public static function fromSaved(array $request): self
    {
        return self::fromForm([
            'id' => $request['id'], 'consecutivo' => $request['number'], 'fechaSolicitud' => $request['requestDate'], 'fechaVencimiento' => $request['expiryDate'],
            'tipoPresupuesto' => $request['budgetType'], 'tipoGasto' => $request['expenseType'], 'areaSolicitante' => $request['areaName'], 'codArea' => $request['areaCode'],
            'codPaa' => $request['procurement']['code'] ?? '', 'modalidad' => $request['procurement']['method'] ?? '', 'objeto' => $request['purpose'],
            'codSector' => $request['sector'], 'nombreSector' => $request['sectorName'], 'tipoDocumento' => $request['documentType'], 'tipoContrato' => $request['contractType'],
            'numeroActo' => $request['actNumber'], 'fechaActo' => $request['actDate'], 'estado' => $request['status'],
        ]);
    }

    /**
     * The fiscal year of the request: its date's year.
     */
    public function fiscalYear(): string
    {
        return substr($this->requestDate, 0, 4);
    }

    /**
     * A Y-m-d date of the form as d/m/Y, or as posted when it is not one.
     */
    public static function printedDate(string $date): string
    {
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);

        return $parsed === false ? $date : $parsed->format('d/m/Y');
    }

    /**
     * Who the statement says requests it: the office secretary for
     * operating expenses, the requesting area otherwise.
     */
    public function requester(): string
    {
        return $this->budgetType === self::OPERATING ? 'EL SECRETARIO DE DESPACHO' : mb_strtoupper($this->requestingArea);
    }

    public function isVoided(): bool
    {
        return $this->status === 'N';
    }
}
