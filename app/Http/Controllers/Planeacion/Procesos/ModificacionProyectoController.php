<?php

declare(strict_types=1);

namespace App\Http\Controllers\Planeacion\Procesos;

use App\Database;
use App\Search\SearchInput;
use App\Storage\Branding;
use Closure;
use Modules\Planeacion\ModificacionProyecto\ListadoModificacionesSpreadsheet;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoPdf;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRecorder;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoRepository;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoSearch;
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoSpreadsheet;
use Modules\Planeacion\ModificacionProyecto\NuevaModificacionProyecto;
use Modules\Planeacion\ModificacionProyecto\RubrosProyectoQuery;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Planeación > Procesos > Modificaciones al proyecto > Modificación al
 * proyecto: los rubros que autoriza un acto administrativo de Planeación
 * (docs/es/planeacion/modificacion-proyecto.md). A una la identifican su tipo
 * (1 adición, 2 reducción, 3 traslado) y el id del acto.
 */
class ModificacionProyectoController extends DocumentoPlaneacionController
{
    /** Su opción del menú. */
    public const string MENU = self::RUTA.'/'.self::OPCION;

    protected const string RUTA = 'planeacion/procesos/modificacion-proyecto';

    protected const string OPCION = 'crear';

    protected const string TITULO = 'Modificación al proyecto';

    protected const string VISTAS = 'ModificacionProyecto';

    protected const string SCRIPT = 'modificacion_proyecto';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('menu:planeacion/procesos/modificacion-proyecto/crear');
    }

    /** Con tipo y acto, como en los enlaces antiguos, abre esa modificación. */
    public function crear(string $tipo = '', string $acto = ''): void
    {
        if ($tipo !== '' && $acto !== '') {
            $this->redirigir($this->base().'/ver/'.(int) $tipo.'/'.(int) $acto);
        }
        parent::crear();
    }

    public function buscar(): void
    {
        $tipos = [];
        foreach (TipoModificacion::cases() as $tipo) {
            $tipos[] = ['code' => (string) $tipo->value, 'name' => $tipo->nombre()];
        }
        $this->paginaBuscar(['tipos' => $tipos]);
    }

    /** La modificación de ese tipo y acto; si no existe, la del acto más reciente. */
    public function ver(string $tipo = '', string $acto = ''): void
    {
        $this->exigirPagina('r');
        [$modificacion, $encontrado] = $this->modificacion($tipo, $acto);
        if ($modificacion === null || $encontrado === null) {
            $ultima = $this->repository()->ultima();
            $this->redirigir($this->base().($ultima === null ? '/buscar' : "/ver/{$ultima['tipo']}/{$ultima['acto']}"));
        }
        $documento = $modificacion->value.'/'.$encontrado->id;
        $this->paginaVer($documento, $encontrado->estado === ActoModificable::ACTIVO, false, [
            'consecutivo' => $encontrado->id,
            'tipo' => $modificacion->value,
            'activo' => $encontrado->estado === ActoModificable::ACTIVO,
            'reabre' => $encontrado->estado === ActoModificable::FINALIZADO && $this->puede('u'),
            'actos' => (bool) checkPermiso('r', 'planeacion/procesos/acto-administrativo/crear'),
        ], ['excel' => ['mostrar' => true, 'funcion' => 'excel()']]);
    }

    public function pdf(string $tipo = '', string $acto = ''): void
    {
        [$modificacion, $encontrado, $lineas] = $this->documento($tipo, $acto);
        date_default_timezone_set('America/Bogota');
        (new ModificacionProyectoPdf(
            $this->entidad(),
            $encontrado,
            $modificacion,
            $lineas,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->firmantes(ModificacionProyectoPdf::FIRMA, $encontrado->id, $encontrado->fecha),
        ))->render()->Output("modificacion_proyecto_{$modificacion->value}_{$encontrado->consecutivo}.pdf", 'I');
        die();
    }

    public function excel(string $tipo = '', string $acto = ''): void
    {
        [$modificacion, $encontrado, $lineas] = $this->documento($tipo, $acto);
        $excel = new ModificacionProyectoSpreadsheet($this->entidad(), $encontrado, $modificacion, $lineas, $this->ahora('d/m/Y H:i'), Branding::logoPath());
        $this->descargar($excel->build(), $excel->fileName());
    }

    /** POST tipo: los actos activos con valor para esa modificación. */
    public function getActos(): void
    {
        $this->exigir('r');
        $tipo = TipoModificacion::desde($this->texto('tipo'));
        $this->responder(['status' => true, 'data' => $tipo === null ? [] : $this->repository()->pendientes($tipo)]);
    }

    /** POST tipo y acto: el acto, sus rubros y los demás actos con esa modificación. */
    public function getDatos(): void
    {
        $this->exigir('r');
        [$tipo, $acto] = $this->modificacion($this->texto('tipo'), $this->texto('acto'));
        if ($tipo === null || $acto === null) {
            $this->responder(['status' => false, 'msg' => 'La modificación no existe.']);
        }
        $rubros = $this->rubros();
        // El saldo solo limita lo que baja el rubro, y solo si se puede cambiar.
        $conSaldo = $acto->estado === ActoModificable::ACTIVO && $this->puede('u');
        $this->responder([
            'status' => true,
            'data' => [...$acto->toArray(), 'valor' => $acto->valor($tipo)],
            'lineas' => array_map(static fn (LineaModificacion $linea): array => [
                'saldo' => $conSaldo && $tipo->signo($linea->tipo) < 0 ? $rubros->saldo($linea, $acto->vigencia, $linea->valor) : null,
            ] + $rubros->detalle($linea), $this->repository()->lineas($tipo, $acto->id)),
            'consecutivos' => $this->repository()->ids($tipo),
        ]);
    }

    /** POST tipo, acto, lado (G, C o R), texto y pagina: los rubros del banco en la vigencia del acto. */
    public function getRubros(): void
    {
        $this->exigir('r');
        [$tipo, $acto] = $this->modificacion($this->texto('tipo'), $this->texto('acto'));
        if ($tipo === null || $acto === null) {
            $this->responder(['status' => false, 'msg' => 'Seleccione primero el acto administrativo.']);
        }
        $lado = $tipo === TipoModificacion::Traslado && $this->texto('lado') === LineaModificacion::CREDITO ? LineaModificacion::CREDITO : LineaModificacion::CONTRACREDITO;
        $this->responderPagina($this->rubros()->buscar(
            $this->texto('texto'),
            $acto->vigencia,
            $tipo === TipoModificacion::Traslado ? $lado : LineaModificacion::GASTO,
            max(1, (int) $this->texto('pagina')),
            SearchInput::PER_PAGE,
        ));
    }

    /** POST data: los campos de NuevaModificacionProyecto::fromInput(). */
    public function guardar(): void
    {
        $this->guardarCambio(function (): array {
            $modificacion = NuevaModificacionProyecto::fromInput($this->datos());
            // Los primeros rubros de un acto se pueden registrar con cualquiera de los dos permisos.
            $esNueva = $this->repository()->lineas($modificacion->tipo, $modificacion->acto) === [];
            $this->exigir($esNueva && $this->puede('w') ? 'w' : 'u');
            $sinBanco = (new ModificacionProyectoRecorder(Database::connection(), $this->rubros()))->guardar($modificacion, $this->auditoria(self::MENU), $this->funcion());
            $banco = $sinBanco === 0 ? ' El banco de proyectos ya los tiene.' : " En el banco de proyectos faltan {$sinBanco}: sus recursos ya no están allí.";

            return ['msg' => ($modificacion->finalizar ? 'Los rubros se guardaron y el acto quedó finalizado.' : 'Los rubros se guardaron.').$banco, 'id' => $modificacion->tipo->value.'/'.$modificacion->acto];
        });
    }

    /** POST acto y motivo: quita el finalizado. */
    public function reabrir(): void
    {
        $this->exigir('u');
        $this->guardarCambio(function (): array {
            (new ModificacionProyectoRecorder(Database::connection(), $this->rubros()))->reabrir((int) $this->texto('acto'), $this->texto('motivo'), $this->auditoria(self::MENU), $this->funcion());

            return ['msg' => 'Se quitó el finalizado: el acto se puede cambiar de nuevo.'];
        });
    }

    /** POST los filtros de ModificacionProyectoSearch: una página. */
    public function getBusqueda(): void
    {
        $this->exigir('r');
        $search = ModificacionProyectoSearch::fromInput($_POST);
        $this->responderPagina($this->repository()->search($search), $search->perPage, ['estados' => $this->repository()->statusTotals($search)]);
    }

    /** POST los filtros de la última búsqueda: todas las encontradas. */
    public function listadoExcel(): void
    {
        $this->exigirPagina('r');
        $search = ModificacionProyectoSearch::fromInput(['por_pagina' => ''] + $_POST);
        $this->descargar(
            (new ListadoModificacionesSpreadsheet($this->entidad(), $search, $this->repository()->search($search)['rows'], $this->ahora('d/m/Y H:i'), Branding::logoPath()))->build(),
            ListadoModificacionesSpreadsheet::FILE_NAME,
        );
    }

    /**
     * Guarda y responde; los errores de cada rubro van en detalle.<n>.
     *
     * @param  Closure(): array<string, mixed>  $accion
     */
    private function guardarCambio(Closure $accion): never
    {
        try {
            $respuesta = ['status' => true, ...$accion()];
        } catch (InvalidModificacion $error) {
            $respuesta = ['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors];
        }
        $this->responder($respuesta);
    }

    /**
     * @return array{TipoModificacion|null, ActoModificable|null}
     */
    private function modificacion(string $tipo, string $acto): array
    {
        $modificacion = TipoModificacion::desde($tipo);

        return [$modificacion, $modificacion === null ? null : $this->repository()->acto($modificacion, (int) $acto)];
    }

    /**
     * Lo que imprimen el PDF y el Excel.
     *
     * @return array{TipoModificacion, ActoModificable, list<LineaModificacion>}
     */
    private function documento(string $tipo, string $acto): array
    {
        $this->exigirPagina('r');
        [$modificacion, $encontrado] = $this->modificacion($tipo, $acto);
        if ($modificacion === null || $encontrado === null) {
            $this->redirigir($this->base().'/buscar');
        }

        return [$modificacion, $encontrado, array_map($this->rubros()->describir(...), $this->repository()->lineas($modificacion, $encontrado->id))];
    }

    private function repository(): ModificacionProyectoRepository
    {
        return new ModificacionProyectoRepository(Database::connection());
    }

    private function rubros(): RubrosProyectoQuery
    {
        return new RubrosProyectoQuery(Database::connection(), new CatalogoRubros(Database::connection()));
    }
}
