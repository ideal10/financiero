<?php

declare(strict_types=1);

namespace Modules\Contratacion\CertificadoContratos;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Pdf\Signatory;

/** El certificado de los contratos de un tercero. Sin firmante, la firma sale en blanco. */
final class CertificadoContratosPdf extends DocumentPdf
{
    private const float ETIQUETA = 30.0;

    /**
     * @param  string  $departamento  se agrega al nombre de la entidad si no lo trae
     * @param  string  $elaboradoPor  el nombre de quien lo genera
     * @param  bool  $conFunciones  las de cada contrato que las tenga
     */
    public function __construct(
        private readonly Issuer $entidad,
        private readonly CertificadoContratos $certificado,
        private readonly ?Signatory $firmante = null,
        private readonly string $departamento = '',
        private readonly string $elaboradoPor = '',
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly bool $conFunciones = false,
    ) {
        parent::__construct($entidad, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle(CertificadoContratos::TITULO);
    }

    public function render(): self
    {
        $contratista = $this->certificado->contratista;
        $filtros = $this->certificado->filtros;
        $periodo = [FiltrosCertificado::mostrar($filtros->fechaInicial), FiltrosCertificado::mostrar($filtros->fechaFinal)];

        $this->AddPage();
        $this->SetTextColor(...Palette::TEXT);
        $this->SetFont('helvetica', 'B', 10);
        $this->MultiCell(0, 0, $this->suscrito(), 0, 'C');
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 12);
        $this->Cell(0, 8, 'CERTIFICA:', 0, 1, 'C');
        $this->parrafo('Que '.mb_strtoupper($contratista->nombre).", identificado con {$contratista->identificacion()}, ha celebrado con la entidad desde {$periodo[0]} hasta {$periodo[1]} los siguientes contratos:");
        $this->Ln(2);
        $this->summaryBoxes([
            ['label' => 'Beneficiario', 'value' => mb_strtoupper($contratista->nombre)],
            ['label' => 'Periodo', 'value' => implode(' al ', $periodo), 'width' => 45.0, 'align' => 'C'],
            ['label' => 'Contratos', 'value' => (string) count($this->certificado->contratos), 'width' => 22.0, 'align' => 'C'],
            ['label' => 'Valor total', 'value' => $this->money($this->certificado->total()), 'width' => 42.0, 'align' => 'R', 'emphasis' => true],
        ]);
        foreach ($this->certificado->contratos as $contrato) {
            $this->contrato($contrato);
        }

        $constancia = 'En constancia de lo antes mencionado, se expide a petición del interesado el '.FiltrosCertificado::mostrar($filtros->fechaExpedicion).'.';
        $this->keepSpace(6 + $this->signaturesHeight(1));
        $this->parrafo($constancia);
        $this->signatures($this->firmante === null ? [] : [$this->firmante], 'QUIEN CERTIFICA');

        return $this;
    }

    protected function documentTitle(): string
    {
        return CertificadoContratos::TITULO;
    }

    protected function headerFields(): array
    {
        return ['Fecha' => FiltrosCertificado::mostrar($this->certificado->filtros->fechaExpedicion), 'Documento' => $this->certificado->contratista->documento];
    }

    protected function footerPeople(): array
    {
        return [...($this->elaboradoPor !== '' ? ['Hecho por: '.$this->elaboradoPor] : []), ...parent::footerPeople()];
    }

    /** "EL SUSCRITO TÉCNICO DE CONTRATACIÓN DEL MUNICIPIO DE PRUEBA - META" */
    private function suscrito(): string
    {
        $entidad = mb_strtoupper($this->entidad->name);
        $departamento = mb_strtoupper(trim($this->departamento));
        $cargo = mb_strtoupper(trim($this->firmante?->position ?? ''));

        return 'EL SUSCRITO '.($cargo !== '' ? $cargo : 'REPRESENTANTE').' DEL '.$entidad
            .($departamento !== '' && ! str_contains($entidad, $departamento) ? ' - '.$departamento : '');
    }

    /** Los datos de un contrato no se parten entre dos páginas; sus funciones, si son muchas, sí. */
    private function contrato(ContratoCertificado $contrato): void
    {
        $ancho = $this->contentWidth() - self::ETIQUETA;
        $this->SetFont('helvetica', '', 7.5);
        $alto = array_sum(array_map(fn (string $texto): float => $this->linesHeight($this->getNumLines($texto, $ancho), 7.5), [$contrato->objeto, $contrato->valorEnLetras()]));
        $this->sectionTitle('CONTRATO '.$contrato->etiqueta(), $alto + 2 * $this->linesHeight(2, 7.5));

        $campo = static fn (string $etiqueta, string $valor, float $anchoValor, string $alineado = 'L', float $anchoEtiqueta = self::ETIQUETA): array => ['label' => $etiqueta, 'value' => $valor, 'labelWidth' => $anchoEtiqueta, 'valueWidth' => $anchoValor, 'align' => $alineado];
        $this->fieldRow([$campo('Objeto', $contrato->objeto, $ancho)]);
        $this->fieldRow([$campo('Valor en letras', $contrato->valorEnLetras(), $ancho)]);
        $resto = $ancho - self::ETIQUETA;
        $this->fieldRow([$campo('Tipo', $contrato->tipo(), $resto - 40), $campo('Valor', $this->money($contrato->valor), 40, 'R')]);
        $cuarto = $this->contentWidth() / 4;
        $this->fieldRow([
            $campo('Inicio', FiltrosCertificado::mostrar($contrato->inicio), $cuarto - 22, 'C', 22),
            $campo('Terminación', FiltrosCertificado::mostrar($contrato->terminacion), $cuarto - 22, 'C', 22),
            $campo('Ejecución', number_format($contrato->ejecucion(), 2).' %', $cuarto - 22, 'R', 22),
            $campo('Estado', $contrato->estado(), $cuarto - 22, 'C', 22),
        ]);
        if ($this->conFunciones && $contrato->funciones !== []) {
            $this->funciones($contrato->funciones);
        }
        $this->Ln(2.5);
    }

    /**
     * @param  list<string>  $funciones
     */
    private function funciones(array $funciones): void
    {
        $this->Ln(1);
        $this->keepSpace(5 + $this->linesHeight(2, 8.5));
        $this->SetTextColor(...Palette::HEADER_TEXT);
        $this->SetFont('helvetica', 'B', 8);
        $this->Cell(0, 5, 'Funciones del contrato', 0, 1, 'L');
        foreach ($funciones as $indice => $funcion) {
            $this->parrafo(($indice + 1).'. '.$funcion, 8.5);
        }
    }

    private function parrafo(string $texto, float $letra = 9.5): void
    {
        $this->SetFont('helvetica', '', $letra);
        $this->SetTextColor(...Palette::TEXT);
        $this->MultiCell(0, 0, $texto, 0, 'L');
    }
}
