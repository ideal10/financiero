<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Database;
use App\Storage\Branding;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\TableroProyectos\TableroProyectos;
use Modules\Planeacion\TableroProyectos\TableroProyectosPdf;
use Modules\Planeacion\TableroProyectos\TableroProyectosQuery;
use Throwable;

/**
 * Planeación > Reportes > Gráficos: el tablero de proyectos. La lógica está en
 * Modules\Planeacion\TableroProyectos (ver docs/es/planeacion/tablero-proyectos.md).
 */
final class TableroProyectosController extends ReporteController
{
    protected const string OPCION = 'planeacion/reportes/graficos/tablero';

    private const string RADIOGRAFIA = 'planeacion/reportes/radiografia-proyecto';

    public function tablero(): void
    {
        $this->exigir();
        $this->view->getView($this, 'Planeacion/Reportes/Graficos/tablero', [
            'botones' => [
                'ventana' => ['mostrar' => true, 'url' => URL.'/principal/modulo/planeacion'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPCION],
                'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            ],
            'titulo_pagina' => TableroProyectos::TITULO,
            'nombre_tipo_pagina' => 'Reporte',
            'tipo_pagina' => 3,
            'modulo' => 'plan',
            'cargando' => true,
            'vue' => true,
            'js' => 'Planeacion/Reportes/Graficos/tablero.js',
            'planes' => (new MetasPlanQuery(Database::connection()))->planes(),
            // El proyecto se abre en su radiografía, si el usuario puede verla. No con
            // checkPermiso(), que dejaría en la sesión los permisos de esa opción.
            'radiografia' => ! empty($_SESSION['opciones_permisos'][self::RADIOGRAFIA.'/buscar']['r']) ? URL.'/'.self::RADIOGRAFIA.'/ver/' : '',
        ], true);
    }

    /** POST los filtros (SeguimientoSearch::fromInput()): todo menos los meses. */
    public function getDatos(): void
    {
        $this->responderCon(function (TableroProyectosQuery $query): array {
            $tablero = $query->tablero($_POST, $this->ahora('Y-m-d'));
            $seguimiento = $tablero->seguimiento;

            return [
                'plan' => $seguimiento->search->plan,
                'vigencia' => $seguimiento->search->vigencia,
                'corte' => $seguimiento->search->corte,
                'estados' => $seguimiento->rangos(),
                'avisos' => $tablero->avisos(),
                'opciones' => $seguimiento->opciones(),
                'tablero' => $tablero->toArray(),
            ];
        });
    }

    /** POST los filtros: la ejecución de cada mes. Va aparte porque lee el seguimiento una vez por mes. */
    public function getMeses(): void
    {
        $this->responderCon(fn (TableroProyectosQuery $query): array => ['meses' => $query->meses($_POST, $this->ahora('Y-m-d'))]);
    }

    /** GET con los filtros en la URL y el `grupo` (GrupoSeguimiento) que se ve en la pantalla. */
    public function pdf(): void
    {
        $this->exigir();
        $query = $this->query();
        $hoy = $this->ahora('Y-m-d');
        $tablero = $query->tablero($_GET, $hoy);
        $pedido = is_string($_GET['grupo'] ?? null) ? GrupoSeguimiento::tryFrom($_GET['grupo']) : null;
        $grupo = in_array($pedido, TableroProyectos::GRUPOS, true) ? $pedido : GrupoSeguimiento::Linea;
        (new TableroProyectosPdf($this->entidad(), $tablero, $query->meses($_GET, $hoy), $grupo, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), $this->ahora('d/m/Y H:i')))
            ->render()->Output('tablero_proyectos_'.str_replace(' ', '_', $tablero->seguimiento->periodo()).'.pdf', 'I');
        die();
    }

    /**
     * @param  callable(TableroProyectosQuery): array<string, mixed>  $leer
     */
    private function responderCon(callable $leer): never
    {
        $this->exigir(json: true);
        try {
            $respuesta = ['status' => true] + $leer($this->query());
        } catch (Throwable $error) {
            error_log(TableroProyectos::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $respuesta = ['status' => false, 'msg' => 'No se pudo leer el tablero, inténtelo de nuevo.'];
        }
        $this->responder($respuesta);
    }

    private function query(): TableroProyectosQuery
    {
        return new TableroProyectosQuery(Database::connection());
    }
}
