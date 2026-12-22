<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Signatory;

/**
 * El acta de constitución, en hojas horizontales: el fundamento, el concepto,
 * los registros, el resumen por fuente y las dos firmas. El objeto y la
 * justificación se recortan; completos van en el Excel.
 */
final class ConstitucionPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const int LARGO_TEXTO = 110;

    /**
     * @param  array<array-key, string>  $nombresFuente  por código
     */
    public function __construct(
        Issuer $issuer,
        private readonly Constitucion $constitucion,
        private readonly array $nombresFuente = [],
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
        $this->SetTitle($this->documentTitle());
    }

    public function render(): self
    {
        $constitucion = $this->constitucion;
        $dinero = static fn (float $valor): string => number_format($valor, 2);
        $corto = static fn (string $texto): string => mb_strimwidth($texto, 0, self::LARGO_TEXTO, '…', 'UTF-8');
        $reservas = $constitucion->tipo === TipoConstitucion::Reservas;

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Fundamento', 'value' => $constitucion->tipo->fundamento()],
            ['label' => 'Total constituido', 'value' => '$'.$dinero($constitucion->valor), 'width' => 48.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->summaryBoxes([['label' => 'Concepto', 'value' => $constitucion->concepto]]);
        if ($constitucion->motivoExtemporanea !== '') {
            $this->summaryBoxes([['label' => 'Motivo de la constitución después del '.LineaConstitucion::fecha($constitucion->plazo->limite), 'value' => $constitucion->motivoExtemporanea]]);
        }
        if ($constitucion->anulada) {
            $this->summaryBoxes([['label' => 'Anulada', 'value' => $constitucion->motivoAnulacion]]);
        }

        $columnas = [
            $this->columna('RP', 11.0, 'C'), $this->columna('Fecha', 15.0, 'C'), $this->columna('Contrato', 15.0, 'C'), $this->columna('Tercero', 41.0),
            $this->columna('Rubro', 42.0), $this->columna('Objeto', 0.0), $this->columna($reservas ? 'Justificación' : 'Soporte', 36.0),
            $this->columna($reservas ? 'Compromiso' : 'Obligación', 22.0, 'R'), $this->columna($reservas ? 'Obligado' : 'Pagado', 22.0, 'R'), $this->columna($reservas ? 'Reserva' : 'Por pagar', 23.0, 'R'),
        ];
        $columnas[5]['width'] = $this->contentWidth() - array_sum(array_column($columnas, 'width'));
        $antes = $reservas ? static fn (LineaConstitucion $l): array => [$l->compromiso, $l->obligacion] : static fn (LineaConstitucion $l): array => [$l->obligacion, $l->pago];
        $this->table($columnas, array_map(static fn (LineaConstitucion $linea): array => [
            $linea->rp,
            LineaConstitucion::fecha($linea->fechaRp),
            $linea->contrato,
            trim($linea->documento.' '.$linea->tercero),
            $linea->rubro,
            $corto($linea->objeto),
            $reservas ? $corto($linea->justificacion) : $corto(($linea->anticipo ? 'Anticipo. ' : '').$linea->soporte),
            ...array_map($dinero, $antes($linea)),
            $dinero($linea->valor),
        ], $constitucion->lineas), ['label' => 'Total', 'values' => [$dinero($constitucion->valor)]], 6.0);

        $filas = [];
        foreach ($constitucion->resumen()['fuente'] as $fuente => $valor) {
            $filas[] = [(string) $fuente, $this->nombresFuente[$fuente] ?? '', $dinero($valor)];
        }
        $this->sectionTitle('Por fuente de financiación');
        $this->table(
            [$this->columna('Fuente', 40.0), $this->columna('Nombre', $this->contentWidth() - 80.0), $this->columna('Valor', 40.0, 'R')],
            $filas,
            ['label' => 'Total', 'values' => [$dinero($constitucion->valor)]],
            keepAfter: $this->signaturesHeight(2),
        );
        $this->signatures([
            new Signatory($constitucion->ordenador, $constitucion->ordenadorCargo),
            new Signatory($constitucion->responsable, $constitucion->responsableCargo),
        ]);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->constitucion->tipo->titulo().($this->constitucion->anulada ? ' (ANULADA)' : '');
    }

    protected function headerFields(): array
    {
        return [
            'Vigencia' => $this->constitucion->vigencia(),
            'Número' => (string) $this->constitucion->consecutivo,
            'Acto' => $this->constitucion->acto(),
        ];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([...parent::footerPeople(), $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '']));
    }

    /**
     * @return array{label: string, width: float, align: string}
     */
    private function columna(string $titulo, float $ancho, string $alineacion = 'L'): array
    {
        return ['label' => $titulo, 'width' => $ancho, 'align' => $alineacion];
    }
}
