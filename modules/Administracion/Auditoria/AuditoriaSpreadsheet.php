<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\Issuer;
use App\Pdf\Palette;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * El Excel del reporte, con todo lo que muestra la pantalla: los registros que
 * cumplen los filtros, sin límite, el resumen, los indicadores de actividad
 * inusual con sus casos, las gráficas y los mapas de actividad, cada parte en
 * su hoja. Sin registros solo van las dos primeras.
 */
final readonly class AuditoriaSpreadsheet
{
    public const string TITLE = 'Reporte de auditoría';

    /**
     * @param  string  $filters  los filtros en palabras (AuditoriaSearch::label())
     * @param  array<string, mixed>  $charts  GraficasAuditoria::of()
     * @param  list<array<string, mixed>>  $indicators  IndicadoresActividad::of()
     * @param  list<RegistroAuditoria>  $records
     */
    public function __construct(
        private Issuer $issuer,
        private string $filters,
        private ResumenAuditoria $summary,
        private array $charts,
        private array $indicators,
        private array $records,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = $this->records();
        $spreadsheet->addExternalSheet($this->summary()->getActiveSheet());
        if ($this->summary->total > 0) {
            $spreadsheet->addExternalSheet($this->unusualActivity()->getActiveSheet());
            $charts = $spreadsheet->createSheet();
            HojaGraficas::write($charts, $this->charts, $this->summary->total);
            $this->heading($charts, 'Gráficas');
            $maps = $spreadsheet->createSheet();
            HojaMapas::write($maps, $this->charts['mapa']);
            $this->heading($maps, 'Mapas de actividad');
        }
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function records(): Spreadsheet
    {
        return $this->sheet(
            self::TITLE,
            'Registros',
            [
                ['title' => 'Id', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Módulo', 'width' => 20],
                ['title' => 'Opción', 'width' => 30],
                ['title' => 'Función', 'width' => 30],
                ['title' => 'Usuario', 'width' => 30],
                ['title' => 'Rol', 'width' => 22],
                ['title' => 'Acción', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Consecutivo', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Hora', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'IP', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static fn (RegistroAuditoria $record): array => ListingSpreadsheet::row([
                $record->id,
                $record->module,
                $record->option,
                $record->function,
                $record->userName,
                $record->roleName,
                RegistroAuditoria::actionLabel($record->action),
                $record->reference,
                $record->recordedAt,
                $record->time(),
                $record->ipAddress,
            ]), $this->records),
            [count($this->records) === 1 ? '1 registro' : number_format(count($this->records)).' registros'],
        );
    }

    private function summary(): Spreadsheet
    {
        $highlight = TextosAuditoria::highlight($this->summary);

        return $this->sheet('Resumen de auditoría', 'Resumen', [['title' => 'Dato', 'width' => 34], ['title' => 'Valor', 'width' => 60], ['title' => 'Detalle', 'width' => 90]], [
            ListingSpreadsheet::row(['Filtros', $this->filters, '']),
            ListingSpreadsheet::row(['Total de acciones', number_format($this->summary->total), 'Registradas con los filtros aplicados']),
            ListingSpreadsheet::row(['Usuarios activos', number_format($this->summary->users), 'Usuarios distintos con al menos una acción']),
            ...($highlight === null || $this->summary->total === 0 ? [] : [ListingSpreadsheet::row([$highlight['titulo'], $highlight['valor'], ''])]),
            ...($this->summary->total === 0 ? [] : [
                ListingSpreadsheet::row([TextosAuditoria::INDICADORES], ListingSpreadsheet::GROUP),
                ...array_map(static fn (array $indicator): array => ListingSpreadsheet::row([
                    $indicator['titulo'], TextosAuditoria::found($indicator), $indicator['cantidad'] === null ? $indicator['aviso'] : $indicator['resumen'],
                ]), $this->indicators),
            ]),
        ]);
    }

    private function unusualActivity(): Spreadsheet
    {
        $rows = [];
        foreach ($this->indicators as $indicator) {
            $rows[] = ListingSpreadsheet::row([$indicator['titulo'].': '.mb_lcfirst(TextosAuditoria::found($indicator))], ListingSpreadsheet::GROUP);
            $rows[] = ListingSpreadsheet::row(['Criterio', '', '', '', $indicator['criterio']], ListingSpreadsheet::MUTED);
            if ($indicator['aviso'] !== '') {
                $rows[] = ListingSpreadsheet::row(['Aviso', '', '', '', $indicator['aviso']], ListingSpreadsheet::MUTED);
            }
            foreach ($indicator['casos'] as $case) {
                $rows[] = ListingSpreadsheet::row([$case['fecha'], $case['usuario'], $case['detectado'], $case['habitual'], $case['motivo']]);
            }
        }

        return $this->sheet('Indicadores de actividad inusual', 'Indicadores', [
            // Una semana de anulaciones son dos fechas; las demás quedan como fecha.
            ['title' => 'Fecha', 'width' => 24, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Usuario', 'width' => 34],
            ['title' => 'Detectado', 'width' => 24],
            ['title' => 'Habitual', 'width' => 24],
            ['title' => 'Por qué se señala', 'width' => 100],
        ], $rows);
    }

    /**
     * @param  list<array{title: string, width: int, type?: string}>  $columns
     * @param  list<array{cells: list<string|int|float|null>, kind: string}>  $rows
     * @param  list<string>  $notes
     */
    private function sheet(string $title, string $name, array $columns, array $rows, array $notes = []): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            $title,
            $this->filters,
            $columns,
            $rows,
            $this->generatedAt,
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: $name,
            subject: 'Administración',
        ))->build();
    }

    /** El título y los filtros de las hojas que no son un listado. */
    private function heading(Worksheet $sheet, string $title): void
    {
        $sheet->setCellValueExplicit('A1', "{$this->issuer->name}. {$title}", DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('A2', "{$this->filters}   ·   Generado el {$this->generatedAt}", DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(sprintf('%02X%02X%02X', ...Palette::HEADER_TEXT));
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB(sprintf('%02X%02X%02X', ...Palette::MUTED));
    }
}
