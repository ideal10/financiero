<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Illuminate\Database\Connection;

/** La solicitud en PDF, con lo guardado: firman quien la pide y quien la recibe en Presupuesto. */
final class SolicitudPdf extends DocumentPdf
{
    /** El grupo de `firmaspdf` de donde siempre han salido sus firmas. */
    private const string FIRMAS = '1';

    private const array QUE_FIRMA = ['SOLICITA', 'RECIBE'];

    /**
     * @param  array<string, mixed>  $solicitud  de SolicitudReader::leer()
     * @param  list<Signatory>  $firmantes
     */
    public function __construct(
        Issuer $entidad,
        private readonly array $solicitud,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly array $firmantes = [],
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle("Solicitud de CDP de nómina {$solicitud['numero']}");
    }

    /**
     * Los dos primeros activos. Si falta uno, su espacio queda en blanco.
     *
     * @return list<Signatory>
     */
    public static function firmantes(Connection $db): array
    {
        $filas = $db->table('firmaspdf_det')->where('idfirmas', self::FIRMAS)->where('estado', 'S')->orderBy('orden')->orderBy('iddet')->limit(count(self::QUE_FIRMA))->get(['funcionario', 'nomcargo']);

        return array_map(static fn (string $firma, int $indice): Signatory => new Signatory(
            trim((string) ($filas[$indice]->funcionario ?? '')),
            trim((string) ($filas[$indice]->nomcargo ?? '')),
            band: $firma,
        ), self::QUE_FIRMA, array_keys(self::QUE_FIRMA));
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Liquidación', 'value' => (string) $this->solicitud['liquidacion'], 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Mes de la nómina', 'value' => implode('/', array_reverse(explode('-', $this->solicitud['mes']))), 'width' => 32.0, 'align' => 'C'],
            ['label' => 'CDP', 'value' => $this->solicitud['cdp'] === null ? 'Pendiente' : (string) $this->solicitud['cdp'], 'width' => 28.0, 'align' => 'C'],
            ['label' => 'Estado', 'value' => EstadoSolicitud::from($this->solicitud['estado'])->label(), 'align' => 'C'],
            ['label' => 'Total solicitado', 'value' => $this->money($this->solicitud['total']), 'width' => 48.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(3);
        $this->fieldRow([['label' => 'Objeto', 'value' => $this->solicitud['descripcion'], 'labelWidth' => 20.0, 'valueWidth' => $this->contentWidth() - 20.0]]);
        $this->Ln(2);
        $this->table(
            [['label' => 'Cuenta', 'width' => 40.0, 'align' => 'L'], ['label' => 'Nombre', 'width' => $this->contentWidth() - 80.0, 'align' => 'L'], ['label' => 'Valor', 'width' => 40.0, 'align' => 'R']],
            array_map(fn (array $linea): array => [$linea['codigo'], $linea['nombre'], $this->money($linea['valor'])], $this->solicitud['lineas']),
            ['label' => 'TOTAL', 'values' => [$this->money($this->solicitud['total'])]],
            keepAfter: $this->signaturesHeight(count($this->firmantes)),
        );
        $this->signatures($this->firmantes);

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Solicitud de certificado de disponibilidad presupuestal de nómina';
    }

    protected function headerFields(): array
    {
        return ['No.' => (string) $this->solicitud['numero'], 'Fecha' => $this->solicitud['fecha'], 'Vigencia' => $this->solicitud['vigencia']];
    }
}
