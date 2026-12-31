<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Retenciones;

use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Storage\Branding;
use CalculosNovedadModel;
use HelperVarios;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\Retencion\FilaRetencion;
use Modules\GestionHumana\Retencion\InvalidRetencion;
use Modules\GestionHumana\Retencion\LiquidadorRetencion;
use Modules\GestionHumana\Retencion\OpcionesRetencion;
use Modules\GestionHumana\Retencion\PagosRepository;
use Modules\GestionHumana\Retencion\RetencionActual;
use Modules\GestionHumana\Retencion\RetencionEncontrada;
use Modules\GestionHumana\Retencion\RetencionesSpreadsheet;
use Modules\GestionHumana\Retencion\RetencionFinder;
use Modules\GestionHumana\Retencion\RetencionReader;
use Modules\GestionHumana\Retencion\RetencionRecorder;
use Modules\GestionHumana\Retencion\RetencionSearch;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;
use NovedadModel;

/** La retención en la fuente de una preliquidación (docs/es/gestion-humana/retencion.md). */
class RetencionesController extends NominaController
{
    public function buscar(): void
    {
        $this->pagina('r', 'Retenciones/buscar', 'Buscar retención', $this->barra()
            ->link('new', 'retenciones/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), ['estados' => RetencionEncontrada::ESTADOS]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Retenciones/crear', 'Crear retención', $this->barra()
            ->action('save')
            ->link('search', 'retenciones/buscar')
            ->windows(self::MODULO)
            ->link('back', 'retenciones/buscar'));
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new RetencionReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/retenciones/buscar");
            die();
        }
        $editable = (bool) checkPermiso("u", self::OPCION);
        $cambiaEstado = (bool) checkPermiso("d", self::OPCION);
        $this->pagina('r', 'Retenciones/ver', ($editable ? 'Editar' : 'Ver').' retención', $this->barra()
            ->link('new', 'retenciones/crear', checkPermiso("w", self::OPCION))
            ->action('save', $editable)
            ->custom('anular', 'Anular', 'power', $cambiaEstado)
            ->custom('activar', 'Activar', 'power', $cambiaEstado)
            ->link('search', 'retenciones/buscar')
            ->windows(self::MODULO)
            ->link('back', 'retenciones/buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new RetencionFinder(Database::connection()))->buscar(RetencionSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (RetencionEncontrada $una): array => $una->fila(), $busqueda['retenciones']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = RetencionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new RetencionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new RetencionFinder(Database::connection()))->buscar($search)['retenciones'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), RetencionesSpreadsheet::ARCHIVO);
    }

    /** POST: las preliquidaciones que faltan y las normas del cálculo. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(static fn (): array => [
            "preliquidaciones" => (new RetencionReader(Database::connection()))->pendientes(),
            "normas" => (new NormaRepository(Database::connection()))->catalogo(
                ConceptoNorma::RetencionPagos,
                ConceptoNorma::RetencionProcedimiento,
                ConceptoNorma::RetencionDeducciones,
                ConceptoNorma::RetencionExenta,
                ConceptoNorma::RetencionTope,
                ConceptoNorma::RetencionTarifa,
            ),
        ]);
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $retenciones = new RetencionReader(Database::connection());

            return ["retencion" => $retenciones->leer($this->entero('id'), $this->calculadas(...)),"vecinos" => $retenciones->vecinos($this->entero('id'))];
        });
    }

    /**
     * POST preliquidacion y filas (JSON): la cuenta de cada persona. Sin filas propone lo que se
     * escogió la última vez; con ellas conserva lo escogido y lo escrito.
     */
    public function calcular(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $escritas = $this->filasEscritas();

            return ["filas" => $escritas === []
                ? $this->propuestas($this->entero('preliquidacion'))
                : RetencionActual::de($this->calculadas($this->entero('preliquidacion'), $escritas), $escritas)['filas']];
        });
    }

    /** POST id (0, una nueva), preliquidacion, fecha y filas (JSON). */
    public function guardar(): never
    {
        $id = $this->entero('id');
        $this->exigirPermiso($id === 0 ? "w" : "u");
        $this->intentar(function () use ($id): array {
            $db = Database::connection();
            $escritas = $this->filasEscritas();
            $preliquidacion = $this->entero('preliquidacion');
            $id = (new RetencionRecorder($db))->guardar($id, $preliquidacion, $this->texto('fecha'), (new RetencionReader($db))->tipo(), $this->calculadas($preliquidacion, $escritas), $escritas, $this->auditoria());

            return ["msg" => "Se guardó la retención $id.","id" => $id];
        });
    }

    /** POST id y activo (1 o 0). */
    public function estado(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            $activar = $this->texto('activo') === '1';
            (new RetencionRecorder(Database::connection()))->cambiarEstado($this->entero('id'), $activar, $this->auditoria());

            return ["msg" => $activar ? 'Se activó.' : 'Se anuló.'];
        });
    }

    /** @return list<array<string, mixed>>  con `propuesta`, la retención de la que se tomó lo escogido */
    private function propuestas(int $preliquidacion): array
    {
        $db = Database::connection();
        $vigencia = (int) $db->table('hum_novedadespagos_cab')->where('id', $preliquidacion)->value('vigencia');
        $ultimas = (new RetencionReader($db))->ultimasOpciones($vigencia);

        return array_map(
            static fn (FilaRetencion $fila): array => $fila->toArray() + ['propuesta' => $ultimas['d'.$fila->documento]['retencion'] ?? null],
            $this->liquidar($preliquidacion, array_map(static fn (array $una): OpcionesRetencion => $una['opciones'], $ultimas)),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $escritas  de cada persona, lo que lee OpcionesRetencion::fromInput()
     * @return list<FilaRetencion>
     */
    private function calculadas(int $preliquidacion, array $escritas): array
    {
        $opciones = [];
        foreach ($escritas as $fila) {
            $opciones['d'.($fila['documento'] ?? '')] = OpcionesRetencion::fromInput($fila, (string) ($fila['nombre'] ?? $fila['documento'] ?? ''));
        }

        return $this->liquidar($preliquidacion, $opciones);
    }

    /**
     * Los pagos y sus aportes los arman los modelos de Pago de empleados.
     *
     * @param  array<string, OpcionesRetencion>  $opciones  por 'd' y el documento
     * @return list<FilaRetencion>
     */
    private function liquidar(int $preliquidacion, array $opciones): array
    {
        HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
        HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");
        $pagos = (new NovedadModel())->selectNovedad($preliquidacion);
        if ($pagos === []) {
            throw new InvalidRetencion('La preliquidación no tiene pagos.', 'preliquidacion');
        }
        $db = Database::connection();
        $liquidador = new LiquidadorRetencion(new PagosRepository($db), static fn (int $vigencia): float => (float) (new VariablesGeneralesRepository($db))->deVigencia($vigencia)->valores['uvt']);

        return $liquidador->calcular((new CalculosNovedadModel())->getNovedadesCalculadas($pagos)['novedades'], (int) $pagos[0]['vigencia'], (int) $pagos[0]['mes'], $preliquidacion, $opciones);
    }

    /** @return list<array<string, mixed>> */
    private function filasEscritas(): array
    {
        return array_values(array_filter((array) json_decode($this->texto('filas'), true), is_array(...)));
    }
}
