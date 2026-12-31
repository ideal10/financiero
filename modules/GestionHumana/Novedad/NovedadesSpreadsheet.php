<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Vacaciones y de Incapacidades > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class NovedadesSpreadsheet
{
    /** @param  list<NovedadEncontrada>  $novedades */
    public function __construct(
        private Issuer $issuer,
        private NovedadSearch $search,
        private array $novedades,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return $this->search->clase->value.'_nomina.xlsx';
    }

    public function build(): Spreadsheet
    {
        $esVacacion = $this->search->clase === ClaseNovedad::Vacacion;
        $titulo = $esVacacion ? 'Vacaciones' : 'Incapacidades y licencias';
        $columnas = [
            ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Registrada', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Contrato', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Documento', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
            ['title' => $esVacacion ? 'Modalidad' : 'Tipo', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
            ['title' => implode(' · ', $this->search->clase->textos()), 'width' => 24, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Desde', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Hasta', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Días', 'width' => 8, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Por revisar', 'width' => 30, 'type' => ListingSpreadsheet::TEXT],
        ];
        $filas = array_map(static fn (NovedadEncontrada $novedad): array => ListingSpreadsheet::row([
            $novedad->id, $novedad->fecha, $novedad->contrato, $novedad->documento, $novedad->nombre, $novedad->nombreTipo, $novedad->textos, $novedad->desde, $novedad->hasta,
            $novedad->dias, $novedad->valor, NovedadEncontrada::ESTADOS[$novedad->estado] ?? $novedad->estado, $novedad->difiere ? 'La nómina descontó otros días' : '',
        ], $novedad->estado === 'N' ? ListingSpreadsheet::MUTED : ''), $this->novedades);

        return (new ListingSpreadsheet(
            $this->issuer,
            $titulo,
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ["$titulo: ".count($this->novedades)],
            logoPath: $this->logoPath,
            sheetName: $esVacacion ? 'Vacaciones' : 'Incapacidades',
            subject: 'Gestión Humana',
        ))->build();
    }
}
