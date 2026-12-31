<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Aprobaciones;

use App\Database;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\NominaController;
use App\Pdf\Issuer;
use App\Pdf\Signatory;
use App\Storage\Branding;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\GestionHumana\Aprobacion\AprobacionEncontrada;
use Modules\GestionHumana\Aprobacion\AprobacionesSpreadsheet;
use Modules\GestionHumana\Aprobacion\AprobacionFinder;
use Modules\GestionHumana\Aprobacion\AprobacionPdf;
use Modules\GestionHumana\Aprobacion\AprobacionReader;
use Modules\GestionHumana\Aprobacion\AprobacionRecorder;
use Modules\GestionHumana\Aprobacion\AprobacionRepository;
use Modules\GestionHumana\Aprobacion\AprobacionSearch;
use Modules\GestionHumana\Aprobacion\EstadoAprobacion;
use Modules\GestionHumana\Aprobacion\LiquidacionPorAprobar;
use Modules\GestionHumana\Aprobacion\PropuestaAprobacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\NormaRepository;

/** La aprobación de una liquidación (docs/es/gestion-humana/aprobar-nomina.md). */
class AprobacionesController extends NominaController
{
    public function buscar(): void
    {
        $this->pagina('r', 'Aprobaciones/buscar', 'Buscar liquidación aprobada', $this->barra()
            ->link('new', 'aprobar/crear', checkPermiso("w", self::OPCION))
            ->action('excel')
            ->windows(self::MODULO)
            ->link('back', 'menu'), ['estados' => EstadoAprobacion::labels()]);
    }

    public function crear(): void
    {
        $this->pagina('w', 'Aprobaciones/crear', 'Aprobar liquidación', $this->barra()
            ->action('save')
            ->link('search', 'aprobar/buscar')
            ->windows(self::MODULO)
            ->link('back', 'aprobar/buscar'));
    }

    /** Un número que no existe vuelve a Buscar. */
    public function ver(string $id = ''): void
    {
        if (!(new AprobacionReader(Database::connection()))->existe((int) $id)) {
            header("location: ".URL."/gestion-humana/procesos/nomina/aprobar/buscar");
            die();
        }
        $this->pagina('r', 'Aprobaciones/ver', 'Ver liquidación aprobada', $this->barra()
            ->link('new', 'aprobar/crear', checkPermiso("w", self::OPCION))
            ->custom('anular', 'Anular', 'power', (bool) checkPermiso("d", self::OPCION))
            ->link('search', 'aprobar/buscar')
            ->action('pdf')
            ->windows(self::MODULO)
            ->link('back', 'aprobar/buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /** POST los filtros: la página de las que encuentran. */
    public function busqueda(): never
    {
        $this->exigirPermiso("r");
        $busqueda = (new AprobacionFinder(Database::connection()))->buscar(AprobacionSearch::fromInput($_POST));
        $this->responder([
            "status" => true,
            "data" => array_map(static fn (AprobacionEncontrada $una): array => $una->fila(), $busqueda['aprobaciones']),
            "total" => $busqueda['total'],
            "paginas" => $busqueda['paginas'],
            "estados" => $busqueda['estados'],
        ]);
    }

    /** POST los filtros: el Excel de todas las que encuentran. */
    public function excel(): never
    {
        $this->exigirPermiso("r");
        $search = AprobacionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $excel = new AprobacionesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            (new AprobacionFinder(Database::connection()))->buscar($search)['aprobaciones'],
            $this->ahora()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->descargar($excel->build(), AprobacionesSpreadsheet::ARCHIVO);
    }

    /** POST: las liquidaciones con solicitud y CDP que faltan por aprobar, y la norma. */
    public function opciones(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(static fn (): array => [
            "liquidaciones" => (new AprobacionRepository(Database::connection()))->disponibles(),
            "normas" => (new NormaRepository(Database::connection()))->catalogo(ConceptoNorma::AprobacionNomina),
        ]);
    }

    /** POST id: la guardada, con sus vecinas. */
    public function datos(): never
    {
        $this->exigirPermiso("r");
        $this->intentar(function (): array {
            $aprobaciones = new AprobacionReader(Database::connection());

            return ["aprobacion" => $aprobaciones->leer($this->entero('id')),"vecinos" => $aprobaciones->vecinos($this->entero('id'))];
        });
    }

    /** POST liquidacion y fecha: lo que quedaría y lo que impide aprobarla. */
    public function calcular(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(fn (): array => (new PropuestaAprobacion(Database::connection(), Database::mysqli()))->de($this->entero('liquidacion'), $this->texto('fecha')));
    }

    /** POST liquidacion y fecha: la aprueba. */
    public function guardar(): never
    {
        $this->exigirPermiso("w");
        $this->intentar(function (): array {
            $liquidacion = (new AprobacionRepository(Database::connection()))->porAprobar($this->entero('liquidacion')) ?? throw new InvalidLiquidacion(LiquidacionPorAprobar::NO_DISPONIBLE, 'liquidacion');
            $numeros = (new AprobacionRecorder(Database::mysqli()))->aprobar($liquidacion, $this->texto('fecha'), $this->guardia(), $this->auditoria());
            $cuales = count($numeros) === 1 ? "quedó la obligación {$numeros[0]}" : "quedaron ".count($numeros)." obligaciones, de la {$numeros[0]} a la {$numeros[array_key_last($numeros)]}";

            return ["msg" => "Se aprobó la liquidación: $cuales.","id" => $numeros[0],"cantidad" => count($numeros)];
        });
    }

    /** POST id: la anula, con su comprobante. */
    public function anular(): never
    {
        $this->exigirPermiso("d");
        $this->intentar(function (): array {
            (new AprobacionRecorder(Database::mysqli()))->anular($this->entero('id'), $this->guardia(), $this->auditoria());

            return ["msg" => 'Se anuló con su comprobante.'];
        });
    }

    /** POST id: el PDF de una guardada, firmado por quien diga "Firmas pdf" en su fecha. */
    public function pdf(): never
    {
        $this->exigirPermiso("r");
        $aprobacion = (new AprobacionReader(Database::connection()))->leer($this->entero('id')) ?? $this->responder(["status" => false,"msg" => "La aprobación no existe."]);
        $firma = ['firma' => AprobacionPdf::FIRMA, 'consecutivo' => $aprobacion['numero'], 'fecha' => $aprobacion['fecha']];
        setFirmaPdf($firma);
        (new AprobacionPdf(
            Issuer::current(Database::mysqli()),
            $aprobacion,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            array_map(Signatory::fromSignedDocumentRow(...), getFirmaPdf($firma)),
        ))->render()->Output("obligacion_nomina_{$aprobacion['numero']}.pdf", 'I');
        die();
    }

    private function guardia(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? ''));
    }
}
