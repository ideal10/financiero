<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * El PDF del reporte PAC: recaudos, pagos y diferencias, cada sección en
 * tablas de seis meses como la legacy, con el total del rango en la última.
 */
final class ReportePacPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const int MESES_POR_TABLA = 6;

    private const float ANCHO_FUENTE = 24.0;

    private const float ANCHO_VALOR = 27.0;

    public function __construct(
        Issuer $issuer,
        private readonly ReportePac $reporte,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
        $this->SetTitle(ReportePac::TITULO);
        $this->SetSubject(ReportePac::TITULO);
    }

    public function render(): self
    {
        $this->AddPage();
        foreach (ReportePac::SECCIONES as $seccion => $titulo) {
            $this->seccion($seccion, $titulo);
        }

        return $this;
    }

    private function seccion(string $seccion, string $titulo): void
    {
        $encabezados = [...array_map($this->reporte->nombreMes(...), $this->reporte->meses), 'Total'];
        $totales = $this->reporte->totales($seccion);
        // El total va con los últimos meses, no en una tabla para él solo.
        $bloques = array_chunk(array_keys($this->reporte->meses), self::MESES_POR_TABLA) ?: [[]];
        $bloques[array_key_last($bloques)][] = count($this->reporte->meses);

        foreach ($bloques as $numero => $columnas) {
            $this->sectionTitle(mb_strtoupper($titulo).(count($bloques) > 1 ? ' ('.($numero + 1).' de '.count($bloques).')' : ''));
            $elegir = fn (array $valores): array => array_map(fn (int $columna): string => $this->money($valores[$columna]), $columnas);
            $this->table(
                [
                    ['label' => 'Fuente', 'width' => self::ANCHO_FUENTE, 'align' => 'L'],
                    ['label' => 'Nombre', 'width' => $this->contentWidth() - self::ANCHO_FUENTE - self::ANCHO_VALOR * count($columnas), 'align' => 'L'],
                    ...array_map(fn (int $columna): array => ['label' => $encabezados[$columna], 'width' => self::ANCHO_VALOR, 'align' => 'R'], $columnas),
                ],
                array_map(fn (FilaPac $fila): array => [$fila->fuente, $fila->nombre, ...$elegir($this->reporte->valores($fila, $seccion))], $this->reporte->filas),
                ['label' => 'Total', 'values' => $elegir($totales)],
                6.5,
            );
        }
    }

    protected function documentTitle(): string
    {
        return ReportePac::TITULO;
    }

    protected function headerFields(): array
    {
        $descripcion = $this->reporte->descripcion();
        $vigencias = $this->reporte->filtros->vigenciasGasto;

        return [
            'Fechas' => $this->reporte->filtros->rango(),
            // Varias van sin nombre: no caben en el recuadro.
            'Vig. gasto' => count($vigencias) > 1 ? implode(', ', $vigencias) : $descripcion['vigencia'],
            'Fuentes' => $descripcion['fuentes'],
        ];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([
            ...parent::footerPeople(),
            $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '',
        ]));
    }
}
