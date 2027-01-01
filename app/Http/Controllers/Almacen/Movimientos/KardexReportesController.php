<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Almacen\Kardex\Catalogo;
use Modules\Almacen\Kardex\DatosDocumento;
use Modules\Almacen\Kardex\EstadoDocumento;
use Modules\Almacen\Kardex\FiltrosReporte;
use Modules\Almacen\Kardex\InvalidKardex;
use Modules\Almacen\Kardex\Registro;
use Modules\Almacen\Kardex\Reporte;
use Modules\Almacen\Kardex\ReporteArchivo;
use Modules\Almacen\Kardex\ReporteRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Kardex > Existencias, Kardex de un artículo, Movimientos, y Reversiones y
 * anulaciones.
 */
class KardexReportesController extends PantallaKardexController
{
    public function ver(string $reporte): void
    {
        $this->authorizePage('r');
        $case = Reporte::tryFrom($reporte) ?? $this->notFound();

        $this->page($case->titulo(), 'reporte.js', "reportes/{$case->value}", $this->closing($this->toolbar('')->action('pdf', $case === Reporte::Kardex)->action('excel')), [
            'reporte' => $case->value,
            'titulo' => $case->titulo(),
            'articulos' => $this->catalogos()->articulos('', null, 1, false)['filas'],
            'bodegas' => $this->catalogos()->options(Catalogo::Bodegas, false),
            'categorias' => $this->catalogos()->options(Catalogo::Categorias, false),
            'tipos' => $this->catalogos()->options(Catalogo::Tipos, false),
            'flujos' => DatosDocumento::FLUJOS,
            'estados' => EstadoDocumento::options(),
        ]);
    }

    /**
     * POST los filtros de FiltrosReporte::fromInput().
     */
    public function getReporte(string $reporte): void
    {
        $this->authorizeJson('r');

        $this->attempt(static fn (): array => self::read(Reporte::from($reporte)));
    }

    /**
     * POST los mismos filtros y formato: pdf o excel.
     */
    public function exportar(string $reporte): void
    {
        $this->authorizePage('r');
        $case = Reporte::from($reporte);

        try {
            $filtros = FiltrosReporte::fromInput($case, $_POST);
            $datos = self::read($case);
        } catch (InvalidKardex $e) {
            die(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        $archivo = new ReporteArchivo(Issuer::current(Database::mysqli()), $case, $datos, $filtros->label($this->catalogos()), self::now()->format('d/m/Y H:i'), (string) Branding::logoPath());
        if (($_POST['formato'] ?? '') === 'pdf' && $case === Reporte::Kardex) {
            $articulo = $this->catalogos()->find(Catalogo::Articulos, (int) $filtros->articulo);
            $encabezado = ['Artículo' => (string) ($articulo['codigo'] ?? ''), 'Desde' => $filtros->desde === '' ? 'El inicio' : Registro::dia($filtros->desde), 'Hasta' => Registro::dia($filtros->hasta)];
            $archivo->pdf($encabezado, (string) ($_SESSION['nickusu'] ?? ''), (string) getRealIP())->Output('kardex.pdf', 'I');
            die();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"kardex_{$case->value}.xlsx\"");
        IOFactory::createWriter($archivo->excel(), 'Xlsx')->save('php://output');
        die();
    }

    /**
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     *
     * @throws InvalidKardex
     */
    private static function read(Reporte $reporte): array
    {
        return (new ReporteRepository(Database::connection()))->read($reporte, FiltrosReporte::fromInput($reporte, $_POST));
    }
}
