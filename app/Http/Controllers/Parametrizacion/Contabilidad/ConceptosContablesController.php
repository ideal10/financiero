<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\ProgramacionContable\Concepto;
use Modules\Contabilidad\ProgramacionContable\ConceptoRecorder;
use Modules\Contabilidad\ProgramacionContable\ConceptosContables;
use Modules\Contabilidad\ProgramacionContable\CuentasLinea;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;
use Modules\Contabilidad\ProgramacionContable\TipoConcepto;

/**
 * Programación contable > los conceptos de cada tipo: buscar, crear y ver. Es la
 * misma pantalla para todos (`{tipo}` en la ruta, TipoConcepto::$ruta). La lógica
 * está en Modules\Contabilidad\ProgramacionContable
 * (docs/es/contabilidad/programacion-contable.md).
 * Permisos, los del menú: r para buscar y ver, w para crear, u para editar.
 */
final class ConceptosContablesController extends ParametroContableController
{
    protected const string RUTA = MenuProgramacion::RUTA.'/conceptos';

    protected const string TITULO = 'Conceptos contables';

    protected const string UNO = 'concepto contable';

    protected const string SCRIPT = 'ConceptosContables';

    /** Los conceptos no se inactivan. */
    protected const string PERMISO_ESTADO = '';

    protected const string ATRAS = '../../menu';

    private TipoConcepto $tipo;

    /** @param  string  $tipo  TipoConcepto::$ruta; la ruta solo deja pasar los que existen, igual en las demás */
    public function buscar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        parent::buscar();
    }

    public function crear(string $tipo = ''): void
    {
        $this->escoger($tipo);
        parent::crear();
    }

    /** El código es un texto: hay conceptos "01" y "P17". Uno que no existe abre el último. */
    public function ver(string $tipo = '', string $codigo = ''): void
    {
        $this->escoger($tipo);
        $this->requirePage('r');

        if ($this->conceptos()->encontrar($codigo) === null) {
            $ultimo = $this->conceptos()->vecinos($codigo)['anterior'];
            header('location: '.$this->base().($ultimo === null ? '/buscar' : '/ver/'.rawurlencode($ultimo)));
            die();
        }
        $this->page('Ver', 2, 'ver', [], ['consecutivo' => $codigo, 'editable' => $this->can('u')]);
    }

    public function getDatosIniciales(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->conceptos()->opciones()]);
    }

    /** POST texto (código o nombre), cuenta (su comienzo) y revisar (1 para ver solo los que tienen algo por revisar). */
    public function getBuscar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $filas = $this->conceptos()->buscar($this->texto('texto'), $this->texto('cuenta'), $this->texto('revisar') === '1');
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1, 'estados' => []]]);
    }

    /** POST id: el concepto con sus cuentas y sus vecinos. */
    public function getDatos(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $registro = $this->conceptos()->formulario($this->texto('id'));
        if ($registro === null) {
            $this->respond(['status' => false, 'msg' => 'El concepto contable no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $registro,
            'vecinos' => $this->conceptos()->vecinos($this->texto('id')),
            'opciones' => $this->conceptos()->opciones(),
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** POST buscar, lado (D o C) y destino: las cuentas que puede llevar esa línea. */
    public function cuentas(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $this->responderCuentas((new CuentasLinea(Database::connection(), $this->tipo))->buscar($this->texto('buscar'), $this->texto('lado'), $this->texto('destino')));
    }

    /** POST id (vacío para crear) y los campos de Concepto::fromInput(). */
    public function guardar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $codigo = $this->texto('id');
        $this->requireAction($codigo === '' ? 'w' : 'u');

        $this->store(function () use ($codigo): array {
            $concepto = Concepto::fromInput($_POST, $this->tipo);
            $recorder = new ConceptoRecorder(Database::connection(), $this->tipo);
            if ($codigo === '') {
                $nuevo = $recorder->crear($concepto, $this->audit());

                return ['msg' => "Creado el concepto {$nuevo}.", 'id' => $nuevo];
            }

            return ['msg' => $recorder->editar($codigo, $concepto, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $codigo];
        });
    }

    protected function opcion(): string
    {
        return MenuProgramacion::RUTA.'/menu';
    }

    protected function base(): string
    {
        return parent::base().'/'.$this->tipo->ruta;
    }

    protected function titulo(): string
    {
        return 'Conceptos: '.$this->tipo->nombre;
    }

    protected function identificador(string $consecutivo): string
    {
        return $consecutivo;
    }

    protected function pantalla(): array
    {
        return [
            'ruta' => self::RUTA.'/'.$this->tipo->ruta, 'tipo' => $this->tipo->nombre, 'conPorcentaje' => $this->tipo->conPorcentaje(),
            'conDestino' => $this->tipo->conDestino(), 'isPresupuesto' => $this->tipo->isPresupuesto(), 'exigeCuentas' => $this->tipo->exigeCuentas(),
        ];
    }

    /** No se usan: el código no es un número, y ver() y getDatos() son propios. */
    protected function existe(int $id): bool
    {
        return false;
    }

    protected function vecinos(int $id): array
    {
        return ['anterior' => 0, 'siguiente' => 0];
    }

    private function escoger(string $ruta): void
    {
        $this->tipo = TipoConcepto::fromRuta($ruta) ?? $this->respond(['status' => false, 'msg' => 'Ese tipo de concepto no existe.']);
    }

    private function conceptos(): ConceptosContables
    {
        return new ConceptosContables(Database::connection(), $this->tipo);
    }
}
