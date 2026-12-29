<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\Contabilidad\TerceroSearch;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRecorder;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

/**
 * Parametrización > Nómina > Parámetros de nómina: una sola pantalla, que se ve y
 * se edita. La lógica está en Modules\GestionHumana\ParametrosNomina (ver
 * docs/es/gestion-humana/parametros-nomina.md).
 * Permisos: r para ver, u para guardar.
 */
class ParametrosController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/parametros';

    protected const string TITULO = 'Parámetros de nómina';

    protected const string VISTAS = 'Parametros/parametros';

    protected const string SCRIPT = 'parametros.js';

    protected const string PERMISO_ESTADO = '';

    public function parametros(): void
    {
        $this->requirePage('r');

        $editable = $this->can('u');
        $this->page('', 2, 'ver', [
            'guardar' => ['mostrar' => $editable, 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => self::MODULO],
            'duplicar_ventana' => ['mostrar' => true, 'url' => $this->base()],
        ], ['consecutivo' => '1', 'editable' => $editable]);
    }

    /** Los parámetros guardados, lo que se puede escoger y las normas. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $db = Database::connection();
        CopiaNormas::fromEnv($db)->actualizar($_SESSION, time());
        $repository = new ParametrosNominaRepository($db);
        $parametros = $repository->actuales();

        $this->respond(['status' => true, 'data' => [
            'registro' => [...$parametros->valores, 'aprueba' => $repository->tercero($parametros->aprueba)],
            'vecinos' => $this->vecinos(0),
            'opciones' => ['listas' => $repository->listas(), 'normas' => (new NormaRepository($db))->catalogo(...ParametrosNomina::normasDe())],
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** POST keyword, person: los terceros (selector_tercero.js). */
    public function terceros(): void
    {
        $this->requireAction('u');

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->texto('keyword'), $this->texto('person'))]);
    }

    /** POST los campos de ParametrosNomina::fromInput(). */
    public function guardar(): void
    {
        $this->requireAction('u');

        $this->store(function (): array {
            $guardado = (new ParametrosNominaRecorder(Database::connection()))->guardar(ParametrosNomina::fromInput($_POST), $this->audit());

            return ['msg' => $guardado ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => 1];
        });
    }

    protected function opcion(): string
    {
        return self::RUTA;
    }

    /** Es una sola fila: siempre hay qué mostrar, y no tiene vecinas. */
    protected function existe(int $id): bool
    {
        return true;
    }

    protected function vecinos(int $id): array
    {
        return ['anterior' => 0, 'siguiente' => 0];
    }
}
