<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contratacion;

use App\Database;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use Modules\Contratacion\ReporteContratos\FiltrosReporteContratos;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\Seguimiento\AporteAlPlan;
use Modules\Contratacion\Seguimiento\ArchivoContrato;
use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\ContratosQuery;
use Modules\Contratacion\Seguimiento\ContratosSearch;
use Modules\Contratacion\Seguimiento\Expediente;
use Modules\Contratacion\Seguimiento\ExpedientePdf;
use Modules\Contratacion\Seguimiento\ExpedienteQuery;
use Modules\Contratacion\Seguimiento\Hecho;
use Modules\Contratacion\Seguimiento\InvalidNovedad;
use Modules\Contratacion\Seguimiento\Novedad;
use Modules\Contratacion\Seguimiento\NovedadRecorder;
use Modules\Contratacion\Seguimiento\SituacionContrato;
use Modules\Contratacion\Seguimiento\TipoNovedad;
use Modules\Contratacion\Seguimiento\TipoReporte;
use Modules\Planeacion\RadiografiaProyecto\Enlace;

/**
 * Contratación > Contratos: buscar un contrato, ver su hoja de vida y
 * registrar sus novedades (docs/es/contratacion/seguimiento.md).
 */
final class ContratosController extends ContratacionController
{
    protected const string OPCION = 'contratacion/contratos/buscar';

    private const string BASE = '/contratacion/contratos/';

    private const string RADIOGRAFIA = 'planeacion/reportes/radiografia-proyecto/';

    public function buscar(): void
    {
        $this->exigir();
        $this->pagina('Buscar contratos', 'Contratos/buscar.js', $this->barra()->windows(URL.self::MODULO)->menu('export', ['pdf', 'excel'])->toArray(), [
            'listas' => $this->listas(),
            'situaciones' => SituacionContrato::opciones(),
            'clases' => FiltrosReporteContratos::CLASES,
        ]);
    }

    /** Un id que no es de un contrato vigente vuelve a Buscar; el de una adición abre su contrato. */
    public function ver(string $id): void
    {
        $this->exigir();
        $seguido = (new ContratosQuery(Database::connection()))->delRegistro((int) $id, $this->ahora('Y-m-d'));
        if ($seguido === null) {
            header('location: '.URL.self::BASE.'buscar');
            die();
        }
        $principal = $seguido->contrato->principal->id;
        $barra = $this->barra()
            ->custom('novedad', 'Registrar novedad', 'add', $this->puede('w'))
            ->action('pdf')
            ->link('search', 'buscar')
            ->windows(URL.self::MODULO)
            ->link('back', 'buscar?documento='.$principal);
        $this->pagina('Ver contrato', 'Contratos/ver.js', $barra->toArray(), [
            'id' => $principal,
            'situaciones' => SituacionContrato::opciones(),
            'tipos' => TipoNovedad::opciones(),
            'etapas' => Hecho::ETAPAS,
            'anular' => $this->puede('d'),
            'hoy' => $this->ahora('Y-m-d'),
        ]);
    }

    /** POST los filtros (ContratosSearch::fromInput()): una página de contratos y cuántos hay en cada situación. */
    public function busqueda(): void
    {
        $this->exigir(json: true);
        $this->responderCon(function (): array {
            $filtros = ContratosSearch::fromInput($_POST);
            $todos = $filtros->filtrar((new ContratosQuery(Database::connection()))->todos($this->ahora('Y-m-d')));
            $estados = array_count_values(array_map(static fn (ContratoSeguido $seguido): string => $seguido->situacion()->value, $todos));
            $encontrados = $filtros->deSituacion($todos);
            $porPagina = $filtros->porPagina ?? max(1, count($encontrados));

            return [
                'data' => array_map(static fn (ContratoSeguido $seguido): array => $seguido->toRow(), array_slice($encontrados, ($filtros->pagina - 1) * $porPagina, $porPagina)),
                'total' => count($encontrados),
                'paginas' => max(1, (int) ceil(count($encontrados) / $porPagina)),
                'estados' => array_map(static fn (int $cuantos): array => ['count' => $cuantos], $estados),
            ];
        }, 'No se pudieron leer los contratos, inténtelo de nuevo.');
    }

    public function excel(): void
    {
        $this->exigir();
        $this->descargarExcel($this->reporte(TipoReporte::Contratos));
    }

    public function pdf(): void
    {
        $this->exigir();
        $this->mostrarPdf($this->reporte(TipoReporte::Contratos));
    }

    /** POST id: todo lo que se sabe del contrato. */
    public function datos(): void
    {
        $this->exigir(json: true);
        $this->responderCon(fn (): array => ['expediente' => $this->paraPantalla($this->expediente((int) self::texto('id')) ?? throw new InvalidNovedad('El contrato no existe o está anulado.'))], 'No se pudo leer el contrato, inténtelo de nuevo.');
    }

    /** GET: la hoja de vida en PDF. */
    public function hojaDeVida(string $id): void
    {
        $this->exigir();
        $expediente = $this->expediente((int) $id);
        if ($expediente === null) {
            http_response_code(404);
            die('El contrato no existe o está anulado.');
        }
        date_default_timezone_set('America/Bogota');
        (new ExpedientePdf(Issuer::current(Database::mysqli()), $expediente, Branding::logoPath(), $this->usuario(), (string) getRealIP()))->render()->Output("contrato-{$expediente->seguido->contrato->principal->id}.pdf", 'I');
        die();
    }

    /** POST id, los datos de la novedad (Novedad::desde()) y pdf. */
    public function registrar(): void
    {
        $this->exigir('w', json: true);
        $this->responderCon(function (): array {
            $this->recorder()->registrar((int) self::texto('id'), Novedad::desde($_POST), is_array($_FILES['pdf'] ?? null) ? $_FILES['pdf'] : null, $this->auditoria(), $this->usuario());

            return ['msg' => 'Novedad registrada.'];
        }, 'No se pudo guardar la novedad, inténtelo de nuevo.');
    }

    /** POST id, novedad y motivo. */
    public function anular(): void
    {
        $this->exigir('d', json: true);
        $this->responderCon(function (): array {
            $this->recorder()->anular((int) self::texto('id'), (int) self::texto('novedad'), self::texto('motivo'), $this->auditoria(), $this->usuario());

            return ['msg' => 'Novedad anulada.'];
        }, 'No se pudo anular la novedad, inténtelo de nuevo.');
    }

    private function barra(): Toolbar
    {
        return new Toolbar(URL.self::BASE);
    }

    private function recorder(): NovedadRecorder
    {
        return new NovedadRecorder(Database::connection(), Storage::uploads());
    }

    private function expediente(int $id): ?Expediente
    {
        return (new ExpedienteQuery(Database::connection(), Storage::uploads()))->de($id, $this->ahora('Y-m-d'));
    }

    /**
     * @return array<string, mixed>
     */
    private function paraPantalla(Expediente $expediente): array
    {
        $seguido = $expediente->seguido;
        $contrato = $seguido->contrato;
        $urls = array_column(array_map(static fn (ArchivoContrato $archivo): array => ['archivo' => $archivo->archivo, 'url' => $archivo->url], $expediente->archivos), 'url', 'archivo');

        return [
            ...$seguido->toRow(),
            ...$expediente->datos,
            'secop' => $contrato->principal->secop,
            'fecha' => $contrato->principal->fecha,
            'duracion' => $contrato->principal->plazo(),
            'suspendido' => $seguido->novedades->estaSuspendido(),
            'alertas' => $seguido->alertas(),
            'pasos' => $expediente->pasos(),
            'cadena' => $expediente->cadena(),
            'registros' => array_map(static fn (RegistroLeido $registro): array => [
                'id' => $registro->id, 'codigo' => $registro->codigo, 'contrato' => $registro->contrato, 'cdp' => $registro->cdp, 'fecha' => $registro->fecha, 'inicio' => $registro->inicio, 'terminacion' => $registro->terminacion, 'plazo' => $registro->plazo(), 'valor' => $registro->valor,
                'enlace' => self::enlace(new Enlace("Registro {$registro->codigo}", "presupuesto/procesos/registro-contrato/editar/{$registro->id}", 'presupuesto/procesos/registro-contrato/crear')),
            ], [$contrato->principal, ...$contrato->adiciones]),
            'rps' => array_map(static fn ($rp): array => $rp->toArray() + ['porcentaje' => $rp->compromiso > 0 ? round($rp->obligacion / $rp->compromiso * 100, 1) : null], $contrato->rps),
            'hechos' => array_map(static fn (Hecho $hecho): array => [
                'etapa' => $hecho->etapa, 'fecha' => $hecho->fecha, 'titulo' => $hecho->titulo, 'detalle' => $hecho->detalle, 'valor' => $hecho->valor, 'previsto' => $hecho->previsto,
                'enlace' => $hecho->enlace === null ? null : self::enlace($hecho->enlace),
                'archivo' => $urls[$hecho->archivo] ?? null,
            ], $expediente->hechos),
            'aportes' => array_map(static fn (AporteAlPlan $aporte): array => $aporte->toArray() + ['enlace' => self::enlace(new Enlace('Radiografía del proyecto', self::RADIOGRAFIA.'ver/'.rawurlencode($aporte->bpin).'?vigencia='.$aporte->vigencia, self::RADIOGRAFIA.'buscar'))], $expediente->aportes),
            'archivos' => array_map(static fn (ArchivoContrato $archivo): array => get_object_vars($archivo), $expediente->archivos),
            'items' => $expediente->items,
            'funciones' => $expediente->funciones,
            'cambios' => $expediente->cambios,
            'novedades' => array_map(static fn (Novedad $novedad): array => [
                'id' => $novedad->id, 'tipo' => $novedad->tipo->nombre(), 'fecha' => $novedad->fecha, 'detalle' => $novedad->resumen(), 'vigente' => $novedad->vigente, 'usuario' => $novedad->creadoPor, 'creado' => $novedad->creadoEn,
                'anulado' => $novedad->vigente ? '' : trim("{$novedad->anuladoPor}: {$novedad->motivo}", ': '),
                'archivo' => $urls[$novedad->archivo] ?? null,
                'avance' => $novedad->avance,
            ], array_reverse($seguido->novedades->todas)),
        ];
    }

    /**
     * Solo si el usuario puede abrir esa pantalla.
     *
     * @return array{texto: string, url: string}|null
     */
    private static function enlace(Enlace $enlace): ?array
    {
        return ($_SESSION['opciones_permisos'][$enlace->opcion]['r'] ?? false) ? ['texto' => $enlace->texto, 'url' => URL.'/'.$enlace->ruta] : null;
    }
}
