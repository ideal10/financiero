<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Storage\Disk;
use App\Storage\StorageException;
use Illuminate\Database\Connection;
use Modules\Contratacion\CertificadoContratos\FuncionesContrato;
use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Modules\Contratacion\RegistroContrato\DocumentoContratoStore;
use Modules\Contratacion\RegistroContrato\RegistroContratoRecorder;
use Modules\Contratacion\ReporteContratos\RegistroLeido;
use Modules\Contratacion\ReporteContratos\ReporteContratosQuery;
use Modules\Contratacion\ReporteContratos\RpContrato;
use Modules\Planeacion\RadiografiaProyecto\DocumentoEjecucion;
use Modules\Planeacion\RadiografiaProyecto\Enlace;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;

/** Reúne todo lo que se sabe de un contrato, desde su planeación hasta el último pago. */
final readonly class ExpedienteQuery
{
    private const string RUTA_REGISTRO = 'presupuesto/procesos/registro-contrato/';

    private const string RUTA_SOLICITUD = 'presupuesto/procesos/solicitud-cdp/';

    private const int MAXIMO_CAMBIOS = 200;

    public function __construct(private Connection $db, private Disk $disk)
    {
    }

    /**
     * @param  int  $id  el registro del contrato o el de una de sus adiciones
     */
    public function de(int $id, string $corte): ?Expediente
    {
        $seguido = (new ContratosQuery($this->db))->delRegistro($id, $corte);
        if ($seguido === null) {
            return null;
        }
        $contrato = $seguido->contrato;
        $registros = [$contrato->principal, ...$contrato->adiciones, ...$contrato->repetidos];
        $movimientos = (new ReporteContratosQuery($this->db))->movimientos(array_map(static fn (RpContrato $rp): string => "{$rp->vigencia}|{$rp->numero}", $contrato->rps), $corte);
        $archivos = $this->archivos($seguido, $registros);
        $hechos = [
            ...$this->anteriores($registros),
            ...$this->contractuales($seguido),
            ...$this->pagos($movimientos),
            ...array_map(static fn (ArchivoContrato $archivo): Hecho => new Hecho(Hecho::ARCHIVOS, substr($archivo->fecha, 0, 10), $archivo->nombre, trim("{$archivo->documento} · {$archivo->usuario}", ' ·'), archivo: $archivo->archivo), array_filter($archivos, static fn (ArchivoContrato $archivo): bool => $archivo->fecha !== '' && $archivo->etapa !== 'Novedades')),
        ];
        $etapas = array_flip(array_keys(Hecho::ETAPAS));
        usort($hechos, static fn (Hecho $uno, Hecho $otro): int => [$uno->fecha, $etapas[$uno->etapa]] <=> [$otro->fecha, $etapas[$otro->etapa]]);
        $fila = $this->db->table('ccp_registro_contrato')->where('id', $contrato->principal->id)->first();

        return new Expediente(
            $seguido,
            $hechos,
            (new AportesAlPlanQuery($this->db))->de([$seguido], $corte)[$contrato->principal->id] ?? [],
            $archivos,
            $movimientos,
            $this->items($registros),
            $this->funciones($contrato->principal->id),
            $this->cambios($registros),
            [
                'forma_pago' => LineaRubro::texto((string) ($fila->forma_pago ?? '')),
                'garantias' => LineaRubro::texto((string) ($fila->garantias ?? '')),
                'secop_url' => self::direccion((string) ($fila->secop_url ?? '')),
                'cuenta' => trim((string) ($fila->cuenta_banco ?? '')),
            ],
        );
    }

    /**
     * Lo que pasó antes del contrato: el plan de adquisiciones, los
     * certificados, la solicitud y el CDP de cada registro.
     *
     * @param  list<RegistroLeido>  $registros
     * @return list<Hecho>
     */
    private function anteriores(array $registros): array
    {
        $hechos = [];
        foreach ($registros as $registro) {
            $cdp = $this->db->table('ccpetcdp')->where('vigencia', $registro->vigencia)->where('consvigencia', $registro->cdp)->where('tipo_mov', '201')->first();
            if ($cdp !== null) {
                $hechos["cdp-{$registro->vigencia}-{$registro->cdp}"] = new Hecho(Hecho::PRESUPUESTO, (string) $cdp->fecha, "CDP {$registro->cdp}", LineaRubro::texto((string) $cdp->objeto), (float) $cdp->valor, Enlace::documento(DocumentoEjecucion::CDP, $registro->cdp, $registro->vigencia));
            }
            foreach ($this->db->table('ccpet_solicitud_cdp as sol')->join('plan_solicitud_cdp as p', 'p.id', '=', 'sol.id_solicitud_cdp')
                ->where('sol.vigencia', $registro->vigencia)->where('sol.consecutivo', $registro->cdp)->get(['p.*']) as $solicitud) {
                $hechos["solicitud-{$solicitud->id}"] = new Hecho(
                    Hecho::PRESUPUESTO,
                    (string) $solicitud->fecha_solicitud,
                    "Solicitud de CDP {$solicitud->consecutivo}",
                    LineaRubro::texto((string) $solicitud->objeto),
                    (float) $this->db->table('plan_solicitud_cdp_det')->where('id_solicitud_cdp', $solicitud->id)->sum('valor'),
                    new Enlace("Abrir la solicitud {$solicitud->consecutivo}", self::RUTA_SOLICITUD."ver/{$solicitud->consecutivo}?vigencia={$solicitud->vigencia}", self::RUTA_SOLICITUD.'crear'),
                );
                $hechos += $this->planeacion($solicitud);
            }
        }

        return array_values(array_filter($hechos, static fn (Hecho $hecho): bool => $hecho->fecha !== '' && ! str_starts_with($hecho->fecha, '0000')));
    }

    /**
     * @return array<string, Hecho>
     */
    private function planeacion(object $solicitud): array
    {
        $hechos = [];
        $paa = (int) $solicitud->id_paa > 0 ? $this->db->table('contraplancompras')->where('id', $solicitud->id_paa)->first() : null;
        if ($paa !== null) {
            $hechos["paa-{$paa->id}"] = new Hecho(Hecho::PLANEACION, (string) $paa->fecharegistro, "Plan anual de adquisiciones {$paa->codplan}", LineaRubro::texto((string) $paa->descripcion), (float) $paa->valortotalest);
        }
        $certificado = (int) $solicitud->certificado_paa_id > 0 ? $this->db->table('inve_certificado_paa')->where('id', $solicitud->certificado_paa_id)->first() : null;
        if ($certificado !== null) {
            $hechos["certificado-paa-{$certificado->id}"] = new Hecho(Hecho::PLANEACION, (string) $certificado->fecha, "Certificado del PAA {$certificado->codigo}", LineaRubro::texto((string) $certificado->descripcion), (float) $certificado->valor_solicitado);
        }
        foreach ($this->db->table('contrasolicitudproyecto as c')
            ->whereIn('c.codigo', $this->db->table('plan_solicitud_cdp_det')->select('certificado_id')->where('id_solicitud_cdp', $solicitud->id)->where('certificado_id', '>', 0))
            ->get(['c.codigo', 'c.consecutivo', 'c.vigencia', 'c.fecha', 'c.descripcion']) as $proyecto) {
            $hechos["certificado-proyecto-{$proyecto->codigo}"] = new Hecho(Hecho::PLANEACION, substr((string) $proyecto->fecha, 0, 10), "Certificado de proyecto {$proyecto->consecutivo}", LineaRubro::texto((string) $proyecto->descripcion), null, Enlace::certificado((int) $proyecto->consecutivo, (string) $proyecto->vigencia));
        }

        return $hechos;
    }

    /**
     * El registro, sus adiciones, los RP y las novedades, con el inicio y la
     * terminación previstos si no se han registrado.
     *
     * @return list<Hecho>
     */
    private function contractuales(ContratoSeguido $seguido): array
    {
        $contrato = $seguido->contrato;
        $abrir = static fn (RegistroLeido $registro): Enlace => new Enlace("Abrir el registro {$registro->codigo}", self::RUTA_REGISTRO."editar/{$registro->id}", self::RUTA_REGISTRO.'crear');
        $hechos = [new Hecho(Hecho::CONTRATO, $contrato->principal->fecha, 'Registro del contrato '.$contrato->numero(), $contrato->principal->objeto, $contrato->principal->valor, $abrir($contrato->principal))];
        foreach ($contrato->adiciones as $adicion) {
            $hechos[] = new Hecho(Hecho::CONTRATO, $adicion->fecha, "Adición, registro {$adicion->codigo}", $adicion->objeto, $adicion->valor, $abrir($adicion));
        }
        foreach ($contrato->repetidos as $repetido) {
            $hechos[] = new Hecho(Hecho::CONTRATO, $repetido->fecha, "Registro {$repetido->codigo}, repetido", 'Es el mismo contrato con el mismo CDP: su valor no se suma.', null, $abrir($repetido));
        }
        foreach ($contrato->rps as $rp) {
            $hechos[] = new Hecho(Hecho::PRESUPUESTO, $rp->fecha, "RP {$rp->numero}", "Del CDP {$rp->cdp}", $rp->compromiso, Enlace::documento(DocumentoEjecucion::RP, $rp->numero, $rp->vigencia));
        }
        foreach ($seguido->novedades->vigentes as $novedad) {
            $hechos[] = new Hecho(Hecho::EJECUCION, $novedad->fecha, $novedad->tipo->nombre(), $novedad->resumen(), archivo: $novedad->archivo);
        }
        foreach ([['Inicio según el registro', TipoNovedad::Inicio, $seguido->inicio()], ['Terminación según el plazo', TipoNovedad::Terminacion, $seguido->terminacion()]] as [$titulo, $tipo, $fecha]) {
            if ($fecha !== '' && $seguido->novedades->ultima($tipo) === null) {
                $hechos[] = new Hecho(Hecho::EJECUCION, $fecha, $titulo, previsto: $fecha > $contrato->corte);
            }
        }

        return $hechos;
    }

    /**
     * @param  list<array{clase: string, numero: string, orden: string, rp: string, fecha: string, concepto: string, valor: float}>  $movimientos
     * @return list<Hecho>
     */
    private function pagos(array $movimientos): array
    {
        return array_map(static function (array $movimiento): Hecho {
            $esOrden = $movimiento['clase'] === 'Orden de pago';

            return new Hecho(
                Hecho::PAGOS,
                implode('-', array_reverse(explode('/', $movimiento['fecha']))),
                ($esOrden ? 'Obligación ' : 'Egreso ').$movimiento['numero'],
                $movimiento['concepto'],
                $movimiento['valor'],
                Enlace::documento($esOrden ? DocumentoEjecucion::OBLIGACION : DocumentoEjecucion::EGRESO, $movimiento['numero'], ''),
            );
        }, $movimientos);
    }

    /**
     * Los anexos sin eliminar de cada registro, con sus versiones, y los PDF de las novedades.
     *
     * @param  list<RegistroLeido>  $registros
     * @return list<ArchivoContrato>
     */
    private function archivos(ContratoSeguido $seguido, array $registros): array
    {
        $etapas = ['precontractual' => 'Precontractual', 'contractual' => 'Contractual', 'postcontractual' => 'Postcontractual'];
        $archivos = [];
        foreach ($registros as $registro) {
            foreach ((new DocumentoContratoStore($this->db, $this->disk))->history($registro->id) as $clase => $versiones) {
                $documento = DocumentoContrato::from($clase);
                foreach ($versiones as $version) {
                    if ($version['status'] === DocumentoContratoStore::ACTIVE) {
                        $archivos[] = new ArchivoContrato($etapas[$documento->stage()], $documento->label().($version['current'] ? '' : ' (anterior)'), $version['name'], self::fecha($version['uploadedOn']), $version['uploadedBy'], $version['file'], $version['url']);
                    }
                }
            }
        }
        foreach ($seguido->novedades->vigentes as $novedad) {
            if ($novedad->archivo !== '') {
                $archivos[] = new ArchivoContrato('Novedades', $novedad->tipo->nombre(), trim($novedad->tipo->nombre().' '.$novedad->numero), $novedad->creadoEn, $novedad->creadoPor, $novedad->archivo, $this->url($novedad->archivo));
            }
        }
        usort($archivos, static fn (ArchivoContrato $uno, ArchivoContrato $otro): int => $otro->fecha <=> $uno->fecha);

        return $archivos;
    }

    /**
     * @param  list<RegistroLeido>  $registros
     * @return list<array{descripcion: string, unidad: string, cantidad: float, unitario: float, total: float}>
     */
    private function items(array $registros): array
    {
        return $this->db->table('ccp_registro_contrato_det')->whereIn('codigo', array_map(static fn (RegistroLeido $registro): int => $registro->id, $registros))->orderBy('id')->get()
            ->map(static fn (object $fila): array => [
                'descripcion' => LineaRubro::texto((string) $fila->descripcion),
                'unidad' => (string) $fila->unidad,
                'cantidad' => (float) $fila->cantidad,
                'unitario' => (float) $fila->valor_unitario,
                'total' => (float) $fila->valor_total,
            ])->all();
    }

    /**
     * @return list<string>
     */
    private function funciones(int $contrato): array
    {
        return $this->db->getSchemaBuilder()->hasTable('ccp_registro_contrato_funciones') ? (new FuncionesContrato($this->db))->de([$contrato])[$contrato] ?? [] : [];
    }

    /**
     * Quién ha creado o cambiado sus registros. La auditoría guarda el
     * consecutivo sin la vigencia, y empieza en 1 cada año: se miran solo las del
     * año del registro, para no mostrar las de otro contrato.
     *
     * @param  list<RegistroLeido>  $registros
     * @return list<array{fecha: string, usuario: string, accion: string, funcion: string}>
     */
    private function cambios(array $registros): array
    {
        return $this->db->table('auditoria as a')->leftJoin('usuarios as u', 'u.id_usu', '=', 'a.usuario_id')
            ->whereIn('a.nombre_funcion', [RegistroContratoRecorder::AUDIT_NAME, NovedadRecorder::FUNCION])
            ->where(static function ($cada) use ($registros): void {
                foreach ($registros as $registro) {
                    $cada->orWhere(static fn ($uno) => $uno->where('a.consecutivo', $registro->codigo)->whereBetween('a.fecha', [$registro->vigencia.'-01-01', $registro->vigencia.'-12-31 23:59:59']));
                }
            })
            ->orderByDesc('a.fecha')->orderByDesc('a.id')->limit(self::MAXIMO_CAMBIOS)->get(['a.fecha', 'a.accion', 'a.nombre_funcion', 'u.nom_usu'])
            ->map(static fn (object $fila): array => ['fecha' => (string) $fila->fecha, 'usuario' => (string) $fila->nom_usu, 'accion' => ucfirst((string) $fila->accion), 'funcion' => (string) $fila->nombre_funcion])->all();
    }

    private function url(string $archivo): ?string
    {
        try {
            return $this->disk->url(DocumentoContrato::DIRECTORY.$archivo);
        } catch (StorageException) {
            return null;
        }
    }

    private static function fecha(string $fecha): string
    {
        return str_starts_with($fecha, '0000') ? '' : $fecha;
    }

    /** La dirección de SECOP, solo si es de la web: se pinta como un enlace. */
    private static function direccion(string $url): string
    {
        return preg_match('#^https?://#i', trim($url)) === 1 ? trim($url) : '';
    }
}
