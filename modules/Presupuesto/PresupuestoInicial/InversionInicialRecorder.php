<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;

/**
 * Guarda el valor inicial de un rubro de inversión en una situación de
 * fondos, con sus atributos CUIPO, en una transacción con su auditoría.
 *
 * Se conserva de InversionInicialController::saveAtributos() e
 * InversionInicialModel, cada cosa con su prueba:
 * - el proyecto de presupuesto (`ccpproyectospresupuesto`) es el activo de
 *   la dependencia del proyecto, el BPIN y la vigencia; si no hay, se crea
 *   con el objeto del proyecto como nombre y descripción, sin aprobar;
 * - el valor reemplaza las filas de `ccpproyectospresupuesto_presupuesto`
 *   del proyecto, la fuente, la situación de fondos y la vigencia del gasto
 *   cuyo indicador es el del rubro o su producto, con la meta vacía o 0 (con metas, también las
 *   de la meta del rubro); la nueva lleva el indicador y el valor en
 *   `valorcsf` o `valorssf`;
 * - si el proyecto no tiene el indicador en `ccpproyectospresupuesto_productos`,
 *   se agrega con su sector, programa, subprograma y producto;
 * - un valor cero también se guarda, salvo que el rubro ya tenga ejecución
 *   presupuestal en esa situación de fondos y vigencia del gasto
 *   (InversionInicialQuery::ejecucion()).
 *
 * Diferencias deliberadas (en docs/es/presupuesto/presupuesto-inicial-inversion.md):
 * - el rubro se busca otra vez en el plan (la legacy guardaba lo que
 *   enviaba el navegador): solo se guarda un proyecto, indicador, meta y
 *   fuente del plan de desarrollo en la vigencia;
 * - solo en una vigencia abierta, con una vigencia del gasto y una política
 *   pública que existen (o la 1 de la legacy, "sin definir"), y el detalle
 *   sectorial y el sectorial del gasto que admite el sector;
 * - cada vigencia del gasto tiene su valor: la legacy borraba el de la
 *   vigencia actual al guardar el de la vigencia futura del mismo rubro;
 * - la auditoría guarda lo creado o lo que cambió;
 * - no guarda en una vigencia cuyo presupuesto inicial está finalizado
 *   (CierrePresupuestoInicial).
 */
final readonly class InversionInicialRecorder
{
    /** Las columnas de `ccpproyectospresupuesto_presupuesto` que la captura no usa y no admiten nulo. */
    private const array COLUMNAS_VACIAS = [
        'rubro' => '', 'clasificacion' => 0, 'seccion' => '', 'divicion' => '', 'grupo' => '', 'clase' => '', 'subclase' => '',
        'subproducto' => '', 'identidad' => 0, 'nitentidad' => '', 'codigocuin' => '',
    ];

    public function __construct(private Connection $db, private InversionInicialQuery $query)
    {
    }

    /**
     * @throws InvalidCapturaInicial
     */
    public function guardar(ValorInversion $nuevo, AuditContext $auditoria, string $funcion): void
    {
        $this->db->transaction(function () use ($nuevo, $auditoria, $funcion): void {
            if (! $this->db->table('admbloqueoanio')->where('anio', $nuevo->vigencia)->where('bloqueado', 'N')->exists()) {
                throw new InvalidCapturaInicial("La vigencia {$nuevo->vigencia} está cerrada.", ['vigencia' => ['La vigencia está cerrada.']]);
            }
            (new CierrePresupuestoInicial($this->db))->exigirAbierto($nuevo->vigencia);
            $rubro = $this->query->rubro($nuevo->pdt, $nuevo->vigencia, $nuevo->bpin, $nuevo->indicador, $nuevo->meta, $nuevo->fuente);
            if ($rubro === null) {
                throw new InvalidCapturaInicial('El rubro no está en el plan de desarrollo para la vigencia.', ['rubro' => ['El rubro no está en el plan.']]);
            }
            $nombreVigenciaGasto = $this->validar($nuevo, $rubro['sector']);

            $usaMeta = $this->query->usaMeta();
            $meta = $usaMeta ? $nuevo->meta : '';
            if ($nuevo->valor == 0.0) {
                $ejecucion = $this->query->ejecucion($nuevo->vigencia, $rubro['dependencia'], $rubro['bpin'], $rubro['indicador'], $rubro['producto'], $meta, $rubro['fuente'], $nuevo->medioPago, $nuevo->vigenciaGasto);
                if ($ejecucion !== []) {
                    throw new InvalidCapturaInicial(
                        "No es posible dejar en \$0 el rubro en situación {$nuevo->medioPago} y vigencia del gasto {$nuevo->vigenciaGasto} porque ya registra ejecución presupuestal: ".implode(', ', $ejecucion).'.',
                        ['valor' => ['El rubro ya tiene ejecución presupuestal en esta situación de fondos y vigencia del gasto.']],
                    );
                }
            }
            $proyecto = $this->proyecto($rubro, $nuevo->vigencia);
            $filas = fn (): Builder => $this->db->table('ccpproyectospresupuesto_presupuesto')
                ->where('codproyecto', $proyecto)->where('id_fuente', $nuevo->fuente)->where('medio_pago', $nuevo->medioPago)
                ->whereIn('vigencia_gasto', InversionInicialQuery::codigosVigenciaGasto($nuevo->vigenciaGasto))
                ->whereIn('indicador_producto', [$rubro['indicador'], $rubro['producto']])
                ->where(fn (Builder $q) => $q->whereIn('metas', $usaMeta ? [$meta, '0', ''] : ['0', ''])->orWhereNull('metas'));
            $antes = $filas()->orderBy('id')->get()->all();

            $filas()->delete();
            $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
                ...self::COLUMNAS_VACIAS,
                'codproyecto' => $proyecto,
                'id_fuente' => $nuevo->fuente,
                'medio_pago' => $nuevo->medioPago,
                'valorcsf' => $nuevo->medioPago === 'CSF' ? $nuevo->valor : 0,
                'valorssf' => $nuevo->medioPago === 'SSF' ? $nuevo->valor : 0,
                'estado' => 'S',
                'indicador_producto' => $rubro['indicador'],
                'metas' => $meta,
                'politicas_publicas' => $nuevo->politicaPublica,
                'vigencia_gasto' => $nuevo->vigenciaGasto,
                'detalle_sectorial' => $nuevo->detalleSectorial,
                'sectorial_gasto' => $nuevo->sectorialGasto,
            ]);
            $tieneProducto = $this->db->table('ccpproyectospresupuesto_productos')
                ->where('codproyecto', $proyecto)->where('indicador', $rubro['indicador'])->where('estado', 'S')->exists();
            if (! $tieneProducto) {
                $this->db->table('ccpproyectospresupuesto_productos')->insert([
                    'codproyecto' => $proyecto, 'sector' => $rubro['sector'], 'programa' => $rubro['programa'], 'subprograma' => $rubro['subprograma'],
                    'producto' => $rubro['producto'], 'indicador' => $rubro['indicador'], 'estado' => 'S', 'valortotal' => 0,
                ]);
            }

            $contexto = array_filter([
                'Vigencia' => $nuevo->vigencia,
                'Dependencia' => $rubro['dependencia'],
                'Proyecto' => $rubro['bpin'].' '.$rubro['proyecto'],
                'Indicador' => ReporteInversionInicial::formato($rubro['indicador'], [2, 2, 3, 2]).' '.$rubro['nombre_indicador'],
                'Meta' => $meta === '' ? '' : $meta.' '.$rubro['nombre_meta'],
                'Fuente' => $rubro['fuente'].' '.$rubro['nombre_fuente'],
                'Situación de fondos' => FiltroCapturaInicial::MEDIOS_PAGO[$nuevo->medioPago],
            ], fn (string $valor): bool => $valor !== '');
            $despues = $this->campos($nuevo->valor, $nuevo->vigenciaGasto.' - '.$nombreVigenciaGasto, $nuevo->politicaPublica, $nuevo->detalleSectorial, $nuevo->sectorialGasto);
            if ($antes === []) {
                $accion = AuditAction::Create;
                $detalle = new AuditDetail([...$contexto, ...$despues]);
            } else {
                $ultima = end($antes);
                $vigenciaAntes = (string) $ultima->vigencia_gasto;
                $accion = AuditAction::Edit;
                $detalle = AuditDetail::changes($contexto, $this->campos(
                    array_sum(array_map(fn (object $f): float => (float) $f->{$nuevo->columnaValor()}, $antes)),
                    $vigenciaAntes.' - '.($this->query->nombreVigenciaGasto($vigenciaAntes) ?? ''),
                    (string) $ultima->politicas_publicas,
                    (string) $ultima->detalle_sectorial,
                    (string) $ultima->sectorial_gasto,
                ), $despues);
            }
            $this->auditar(
                $auditoria,
                $funcion,
                $accion,
                implode('-', [$rubro['rubro'], $rubro['dependencia'], $nuevo->medioPago, $nuevo->vigenciaGasto]),
                $detalle,
            );
        });
    }

    /**
     * @return string el nombre de la vigencia del gasto
     *
     * @throws InvalidCapturaInicial
     */
    private function validar(ValorInversion $nuevo, string $sector): string
    {
        $errores = [];
        $nombreVigenciaGasto = $this->query->nombreVigenciaGasto($nuevo->vigenciaGasto);
        if ($nombreVigenciaGasto === null) {
            $errores['vigencia_gasto'] = ['La vigencia del gasto no existe.'];
        }
        if ($nuevo->politicaPublica !== AtributosIngreso::SIN_POLITICA && ! $this->db->table('ccpet_politicapublica')->where('codigo', $nuevo->politicaPublica)->exists()) {
            $errores['politica_publica'] = ['La política pública no existe.'];
        }
        $listas = $this->query->listasSectoriales($sector);
        if (! in_array($nuevo->detalleSectorial, array_column($listas['detalles_sectorial'], 'codigo'), true)) {
            $errores['detalle_sectorial'] = ['El detalle sectorial no es del sector del rubro.'];
        }
        if (! in_array($nuevo->sectorialGasto, array_column($listas['sectoriales_gasto'], 'codigo'), true)) {
            $errores['sectorial_gasto'] = ['El sectorial del gasto no es del sector del rubro.'];
        }
        if ($errores !== []) {
            throw new InvalidCapturaInicial('Revise los campos marcados.', $errores);
        }

        return (string) $nombreVigenciaGasto;
    }

    /**
     * El id del proyecto de presupuesto de la dependencia, el BPIN y la
     * vigencia; lo crea si no existe.
     *
     * @param  array<string, mixed>  $rubro
     */
    private function proyecto(array $rubro, string $vigencia): int
    {
        $id = $this->db->table('ccpproyectospresupuesto')
            ->where('idunidadej', $rubro['dependencia'])->where('codigo', $rubro['bpin'])->where('vigencia', $vigencia)->where('estado', 'S')
            ->orderBy('id')->value('id');
        if ($id !== null) {
            return (int) $id;
        }

        return (int) $this->db->table('ccpproyectospresupuesto')->insertGetId([
            'idunidadej' => $rubro['dependencia'],
            'codigo' => $rubro['bpin'],
            'vigencia' => (int) $vigencia,
            'nombre' => mb_substr($rubro['proyecto'], 0, 200),
            'descripcion' => mb_substr($rubro['proyecto'], 0, 500),
            'valortotal' => 0,
            'aprobado' => 'N',
            'estado' => 'S',
        ]);
    }

    /**
     * Lo que se audita del valor y sus atributos.
     *
     * @return array<string, string>
     */
    private function campos(float $valor, string $vigenciaGasto, string $politica, string $detalle, string $sectorial): array
    {
        return [
            'Valor' => number_format($valor, 2),
            'Vigencia del gasto' => $vigenciaGasto,
            'Política pública' => $politica,
            'Detalle sectorial' => $detalle,
            'Sectorial del gasto' => $sectorial,
        ];
    }

    private function auditar(AuditContext $auditoria, string $funcion, AuditAction $accion, string $consecutivo, AuditDetail $detalle): void
    {
        if ($auditoria->moduleId === 0) {
            return;
        }
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $consecutivo, 'detalle' => $detalle->toJson(),
        ]);
    }
}
