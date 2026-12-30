<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\TerceroSearch;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\VariableRetencion\VariableRetencion;
use Modules\GestionHumana\VariableRetencion\VariableRetencionRecorder;
use Modules\GestionHumana\VariableRetencion\VariableRetencionRepository;

/**
 * Parametrización > Nómina > Variables de retención: buscar, crear y ver los
 * descuentos a favor de terceros. La lógica está en
 * Modules\GestionHumana\VariableRetencion (ver docs/es/gestion-humana/variables-retencion.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class RetencionesController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/retenciones';

    protected const string TITULO = 'Variables de retención';

    protected const string VISTAS = 'Retenciones/retenciones';

    protected const string SCRIPT = 'retenciones.js';

    private const int LIMITE_CUENTAS = 100;

    /** Las normas de los descuentos. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto (código, nombre o documento) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $filas = $this->repository()->buscar($this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: la variable, sus vecinas, las normas y cuántos descuentos tienen cuotas sin pagar. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $codigo = $this->codigos()->deNumero($this->id());
        $variable = $this->repository()->encontrar($codigo);
        if ($variable === null) {
            $this->respond(['status' => false, 'msg' => 'La variable de retención no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => ['codigo' => $codigo, ...$this->repository()->formulario($variable)],
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones(),
            'fijo' => $this->repository()->estaLiquidada($codigo) ? VariableRetencionRecorder::TERCERO_FIJO : '',
            'usos' => $this->repository()->descuentosPendientes($codigo),
        ]]);
    }

    /** POST id (0 para crear) y los campos de VariableRetencion::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $variable = VariableRetencion::fromInput($_POST);
            if ($id === 0) {
                $codigo = $this->recorder()->crear($variable, $this->audit());

                return ['msg' => "Creada la variable {$codigo}.", 'id' => (int) $codigo];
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

            return ['msg' => $activar ? 'Variable reactivada.' : 'Variable inactivada.'];
        });
    }

    /** POST keyword, person: los terceros (selector_tercero.js). */
    public function terceros(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->texto('keyword'), $this->texto('person'))]);
    }

    /** POST buscar: las cuentas contables auxiliares (cuentas_contables.js). */
    public function cuentasContables(): void
    {
        $this->requireAction('r');

        $cuentas = (new CuentaSearch(Database::connection()))->search($this->texto('buscar'), auxiliaryOnly: true);
        $this->respond(['status' => true, 'data' => array_slice($cuentas, 0, self::LIMITE_CUENTAS), 'total' => count($cuentas)]);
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

        return ['normas' => (new NormaRepository($db))->catalogo(ConceptoNorma::Descuentos)];
    }

    private function repository(): VariableRetencionRepository
    {
        return new VariableRetencionRepository(Database::connection());
    }

    private function recorder(): VariableRetencionRecorder
    {
        return new VariableRetencionRecorder(Database::connection());
    }

    private function codigos(): CodigosNomina
    {
        return new CodigosNomina(Database::connection(), VariableRetencionRepository::TABLA);
    }
}
