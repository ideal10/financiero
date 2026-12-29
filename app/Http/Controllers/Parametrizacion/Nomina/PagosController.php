<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\VariablePago\VariablePago;
use Modules\GestionHumana\VariablePago\VariablePagoRecorder;
use Modules\GestionHumana\VariablePago\VariablePagoRepository;

/**
 * Parametrización > Nómina > Variables de pago: buscar, crear y ver. La lógica
 * está en Modules\GestionHumana\VariablePago (ver
 * docs/es/gestion-humana/variables-pago.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class PagosController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/pagos';

    protected const string TITULO = 'Variables de pago';

    protected const string VISTAS = 'Pagos/pagos';

    protected const string SCRIPT = 'variables_pago.js';

    /** Lo que se puede escoger y las normas. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto (código o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $filas = $this->repository()->buscar($this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: la variable, sus vecinas, lo que se puede escoger y en qué parámetros está. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $codigo = $this->codigos()->deNumero($this->id());
        $variable = $this->repository()->encontrar($codigo);
        if ($variable === null) {
            $this->respond(['status' => false, 'msg' => 'La variable de pago no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => ['codigo' => $codigo, ...$variable->toArray()],
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones(),
            'fijo' => '',
            'usos' => (new ParametrosNominaRepository(Database::connection()))->usos('pagos', $codigo),
        ]]);
    }

    /** POST id (0 para crear) y los campos de VariablePago::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $variable = VariablePago::fromInput($_POST);
            if ($id === 0) {
                $codigo = $this->recorder()->crear($variable, $this->audit());

                return ['msg' => "Creada la variable de pago {$codigo}.", 'id' => (int) $codigo];
            }

            return ['msg' => $this->recorder()->editar($this->codigos()->deNumero($id), $variable, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->codigos()->deNumero($this->id()), $activar, $this->audit());

            return ['msg' => $activar ? 'Variable de pago reactivada.' : 'Variable de pago inactivada.'];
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
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        $db = Database::connection();
        CopiaNormas::fromEnv($db)->actualizar($_SESSION, time());

        return [
            'conceptos' => (new ConceptosContables($db))->porTipo(),
            'variables' => $this->repository()->opciones(),
            'normas' => (new NormaRepository($db))->catalogo(ConceptoNorma::BaseCotizacion, ConceptoNorma::Arl, ConceptoNorma::Parafiscales),
        ];
    }

    private function repository(): VariablePagoRepository
    {
        return new VariablePagoRepository(Database::connection());
    }

    private function recorder(): VariablePagoRecorder
    {
        return new VariablePagoRecorder(Database::connection());
    }

    private function codigos(): CodigosNomina
    {
        return new CodigosNomina(Database::connection(), VariablePagoRepository::TABLA);
    }
}
