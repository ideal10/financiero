<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Parafiscal\Parafiscal;
use Modules\GestionHumana\Parafiscal\ParafiscalRecorder;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

/**
 * Parametrización > Nómina > Parafiscales: buscar, crear y ver. La lógica está en
 * Modules\GestionHumana\Parafiscal (ver docs/es/gestion-humana/parafiscales.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class ParafiscalesController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/parafiscales';

    protected const string TITULO = 'Parafiscales';

    protected const string VISTAS = 'Parafiscales/parafiscales';

    protected const string SCRIPT = 'parafiscales.js';

    /** Lo que se puede escoger y las normas de todos los aportes. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones('')]);
    }

    /** POST texto (código o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $filas = $this->repository()->buscar($this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: el parafiscal, sus vecinos, lo que se puede escoger y en qué parámetros está. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $codigo = $this->codigos()->deNumero($this->id());
        $parafiscal = $this->repository()->encontrar($codigo);
        if ($parafiscal === null) {
            $this->respond(['status' => false, 'msg' => 'El parafiscal no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => ['codigo' => $codigo, ...$parafiscal->toArray()],
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones($codigo),
            'fijo' => '',
            'usos' => (new ParametrosNominaRepository(Database::connection()))->usos('parafiscales', $codigo),
        ]]);
    }

    /** POST id (0 para crear) y los campos de Parafiscal::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $parafiscal = Parafiscal::fromInput($_POST);
            if ($id === 0) {
                $codigo = $this->recorder()->crear($parafiscal, $this->audit());

                return ['msg' => "Creado el parafiscal {$codigo}.", 'id' => (int) $codigo];
            }

            return ['msg' => $this->recorder()->editar($this->codigos()->deNumero($id), $parafiscal, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->codigos()->deNumero($this->id()), $activar, $this->audit());

            return ['msg' => $activar ? 'Parafiscal reactivado.' : 'Parafiscal inactivado.'];
        });
    }

    protected function existe(int $id): bool
    {
        return $this->codigos()->deNumero($id) !== '';
    }

    protected function vecinos(int $id): array
    {
        return $this->codigos()->vecinos($id);
    }

    /**
     * @param  string  $codigo  el que se abre: trae solo su norma, según el parámetro en que está
     * @return array<string, mixed>
     */
    private function opciones(string $codigo): array
    {
        $db = Database::connection();
        CopiaNormas::fromEnv($db)->actualizar($_SESSION, time());
        $normas = ParametrosNomina::normasDe($codigo === '' ? null : (new ParametrosNominaRepository($db))->camposDe('parafiscales', $codigo));

        return [
            'conceptos' => (new ConceptosContables($db))->porTipo(),
            'sectores' => Parafiscal::SECTORES,
            'normas' => (new NormaRepository($db))->catalogo(...$normas),
        ];
    }

    private function repository(): ParafiscalRepository
    {
        return new ParafiscalRepository(Database::connection());
    }

    private function recorder(): ParafiscalRecorder
    {
        return new ParafiscalRecorder(Database::connection());
    }

    private function codigos(): CodigosNomina
    {
        return new CodigosNomina(Database::connection(), ParafiscalRepository::TABLA);
    }
}
