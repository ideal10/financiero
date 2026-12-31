<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * La hoja de vida de un contrato, con lo mismo que su pantalla. Es un reporte
 * de consulta: no está en Firmas pdf y no lleva firmas.
 */
final class ExpedientePdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    public const string TITULO = 'Hoja de vida del contrato';

    public function __construct(Issuer $entidad, private readonly Expediente $expediente, ?string $logo = null, string $impresoPor = '', string $ip = '')
    {
        parent::__construct($entidad, $logo, $impresoPor, $ip);

        $this->SetTitle(self::TITULO);
    }

    public function render(): self
    {
        $seguido = $this->expediente->seguido;
        $contrato = $seguido->contrato;
        $registro = $contrato->principal;
        $caja = fn (string $titulo, float $valor): array => ['label' => $titulo, 'value' => $this->money($valor), 'align' => 'R', 'emphasis' => true];

        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Contratista', 'value' => trim("{$registro->documento} - {$registro->contratista}", ' -')],
            ['label' => 'Supervisor', 'value' => $contrato->supervisor()->nombreSupervisor ?: 'Sin supervisor'],
            ['label' => 'Tipo y modalidad', 'value' => trim($contrato->tipo()."\n".$registro->nombreModalidad), 'width' => 70.0],
        ]);
        $this->summaryBoxes([['label' => 'Objeto', 'value' => $registro->objeto ?: '—']]);
        $this->summaryBoxes([
            ['label' => 'Inicio', 'value' => Fecha::mostrar($seguido->inicio()) ?: '—', 'align' => 'C'],
            ['label' => 'Terminación', 'value' => Fecha::mostrar($seguido->terminacion()) ?: '—', 'align' => 'C'],
            ['label' => 'Plazo corrido', 'value' => self::porcentaje($seguido->plazoCorrido()), 'align' => 'C'],
            ['label' => 'Avance físico', 'value' => self::porcentaje($seguido->novedades->avance()), 'align' => 'C'],
            ['label' => 'Ejecución financiera', 'value' => self::porcentaje($contrato->porcentajeEjecutado()), 'align' => 'C'],
            ['label' => 'SECOP', 'value' => $registro->secop ?: '—', 'align' => 'C'],
        ]);
        $cifras = $contrato->cifras();
        $this->summaryBoxes([
            $caja('Valor inicial', $cifras['valor']),
            $caja('Adiciones', $cifras['adiciones']),
            $caja('Valor total', $cifras['total']),
            $caja('Comprometido', $cifras['compromiso']),
            $caja('Ejecutado', $cifras['obligacion']),
            $caja('Pagado', $cifras['pago']),
        ]);
        $this->seccion('Qué conviene revisar', [['label' => 'Alerta', 'width' => 60.0, 'align' => 'L'], ['label' => 'Por qué', 'align' => 'L']], array_map(array_values(...), $seguido->alertas()), 'Nada.');
        $this->seccion('Línea de tiempo', [
            ['label' => 'Fecha', 'width' => 18.0, 'align' => 'C'],
            ['label' => 'Etapa', 'width' => 22.0, 'align' => 'C'],
            ['label' => 'Hecho', 'width' => 62.0, 'align' => 'L'],
            ['label' => 'Detalle', 'align' => 'L'],
            ['label' => 'Valor', 'width' => 28.0, 'align' => 'R'],
        ], array_map(static fn (Hecho $hecho): array => [
            Fecha::mostrar($hecho->fecha),
            Hecho::ETAPAS[$hecho->etapa],
            $hecho->titulo.($hecho->previsto ? ' (previsto)' : ''),
            mb_strimwidth($hecho->detalle, 0, 260, '…', 'UTF-8'),
            $hecho->valor === null ? '' : number_format($hecho->valor, 2),
        ], $this->expediente->hechos), 'Sin hechos.');
        $this->seccion('Plan de desarrollo', [
            ['label' => 'Proyecto', 'align' => 'L'],
            ['label' => 'Indicador', 'width' => 58.0, 'align' => 'L'],
            ['label' => 'Metas', 'width' => 62.0, 'align' => 'L'],
            ['label' => 'Comprometido', 'width' => 26.0, 'align' => 'R'],
            ['label' => 'Ejecutado', 'width' => 26.0, 'align' => 'R'],
            ['label' => 'Pagado', 'width' => 26.0, 'align' => 'R'],
        ], array_map(static fn (AporteAlPlan $aporte): array => [
            trim("{$aporte->bpin} - {$aporte->proyecto}", ' -'),
            trim("{$aporte->indicador} - {$aporte->nombreIndicador}", ' -'),
            implode("\n", array_map(static fn (array $meta): string => trim("{$meta['codigo']} {$meta['nombre']}"), $aporte->metas)) ?: '—',
            number_format($aporte->compromiso, 2),
            number_format($aporte->obligacion, 2),
            number_format($aporte->pago, 2),
        ], $this->expediente->aportes), 'Es de funcionamiento: no lleva proyecto del plan de desarrollo.');
        $this->seccion('Archivos', [
            ['label' => 'Etapa', 'width' => 30.0, 'align' => 'C'],
            ['label' => 'Documento', 'align' => 'L'],
            ['label' => 'Nombre', 'align' => 'L'],
            ['label' => 'Subido', 'width' => 20.0, 'align' => 'C'],
            ['label' => 'Por', 'width' => 45.0, 'align' => 'L'],
        ], array_map(static fn (ArchivoContrato $archivo): array => [$archivo->etapa, $archivo->documento, $archivo->nombre, Fecha::mostrar($archivo->fecha), $archivo->usuario], $this->expediente->archivos), 'No se ha adjuntado ninguno.');

        return $this;
    }

    protected function documentTitle(): string
    {
        return self::TITULO;
    }

    protected function headerFields(): array
    {
        $contrato = $this->expediente->seguido->contrato;

        return ['Contrato' => $contrato->numero(), 'Vigencia' => $contrato->principal->vigencia, 'Situación' => $this->expediente->seguido->situacion()->nombre()];
    }

    /**
     * @param  list<array{label: string, width?: float, align: string}>  $columnas  las que no tienen ancho se reparten lo que sobra
     * @param  list<list<string>>  $filas
     */
    private function seccion(string $titulo, array $columnas, array $filas, string $vacio): void
    {
        $this->sectionTitle(mb_strtoupper($titulo));
        if ($filas === []) {
            $this->SetTextColor(...Palette::MUTED);
            $this->SetFont('helvetica', '', 8);
            $this->MultiCell(0, 0, $vacio, 0, 'L');
            $this->Ln(2.5);

            return;
        }
        $fijo = array_sum(array_column($columnas, 'width'));
        $libres = count(array_filter($columnas, static fn (array $columna): bool => ! isset($columna['width'])));
        $this->table(array_map(fn (array $columna): array => $columna + ['width' => ($this->contentWidth() - $fijo) / max(1, $libres)], $columnas), $filas, fontSize: 7.0);
    }

    private static function porcentaje(?float $valor): string
    {
        return $valor === null ? '—' : str_replace('.', ',', (string) $valor).' %';
    }
}
