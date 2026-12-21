<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Crea los rubros de una vigencia, como CrearRubrosModel::insertDatos(), en
 * una transacción con su auditoría.
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - ingresos y funcionamiento quedan en el presupuesto inicial
 *   (`ccpetinicialing` / `ccpetinicialgastosfun`) con valor 0 y sin
 *   finalizar (N);
 * - inversión usa el proyecto de la vigencia en `ccpproyectospresupuesto`
 *   (misma dependencia y BPIN, activo) o lo crea con el objeto del banco de
 *   proyectos como nombre y descripción, sin aprobar; y agrega su línea de
 *   presupuesto (fuente, medio, indicador, meta, vigencia del gasto) y su
 *   producto (sector, programa, subprograma, producto e indicador);
 * - la meta solo se guarda si la entidad maneja metas.
 *
 * Diferencias deliberadas (en docs/es/presupuesto/creacion-rubros.md):
 * - una cuenta de gastos debe estar marcada para la dependencia del rubro
 *   en el catálogo de gastos (la legacy dejaba usar cualquiera);
 * - el servidor revisa que la cuenta, la fuente, la dependencia, la
 *   vigencia del gasto, el proyecto y el indicador existan, y que el rubro
 *   no exista ya (la legacy solo lo revisaba en la pantalla, contra lo
 *   listado);
 * - el nombre del proyecto se lee del banco de proyectos y no de lo que
 *   envía la pantalla;
 * - queda la auditoría con los rubros creados.
 */
final readonly class CreacionRubrosRecorder
{
    private const array COLUMNAS = ['Rubro', 'Fuente', 'Dependencia', 'Vigencia del gasto', 'Medio de pago'];

    public function __construct(private Connection $db, private RubrosExistentesQuery $existentes)
    {
    }

    /**
     * @return int cuántos rubros se crearon
     *
     * @throws InvalidCreacionRubro
     */
    public function crear(NuevosRubros $nuevos, string $vigencia, bool $usaMeta, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nuevos, $vigencia, $usaMeta, $auditoria, $funcion): int {
            $this->revisar($nuevos, $vigencia, $usaMeta);
            foreach ($nuevos->rubros as $rubro) {
                if ($nuevos->tipo === TipoRubro::Inversion) {
                    $this->crearInversion($rubro, $vigencia, $usaMeta);
                } else {
                    $this->db->table($nuevos->tipo->tablaInicial())->insert([
                        'cuenta' => $rubro->cuenta, 'fuente' => $rubro->fuente, 'seccion_presupuestal' => $rubro->dependencia,
                        'vigencia_gasto' => $rubro->vigenciaGasto, 'medio_pago' => $rubro->medioPago, 'vigencia' => $vigencia,
                        'producto_servicio' => '', 'valor' => 0, 'finalizar' => 'N',
                    ]);
                }
            }
            $this->auditar($nuevos, $vigencia, $auditoria, $funcion);

            return count($nuevos->rubros);
        });
    }

    /**
     * @throws InvalidCreacionRubro
     */
    private function revisar(NuevosRubros $nuevos, string $vigencia, bool $usaMeta): void
    {
        $errores = [];
        foreach ($nuevos->rubros as $n => $rubro) {
            $deLinea = $nuevos->tipo === TipoRubro::Inversion ? $this->erroresInversion($rubro) : $this->erroresCuenta($nuevos->tipo, $rubro);
            if (! $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $rubro->fuente)->exists()) {
                $deLinea[] = 'La fuente no existe.';
            }
            if (! $this->db->table('pptoseccion_presupuestal')->where('id_seccion_presupuestal', $rubro->dependencia)->where('estado', 'S')->where('vigencia', $vigencia)->exists()) {
                $deLinea[] = 'La dependencia no está activa en la vigencia.';
            }
            if (! $this->db->table('ccpet_vigenciadelgasto')->where('codigo', $rubro->vigenciaGasto)->exists()) {
                $deLinea[] = 'La vigencia del gasto no existe.';
            }
            if ($deLinea === [] && $this->existentes->existe($nuevos->tipo, $rubro, $vigencia, $usaMeta)) {
                $deLinea[] = 'El rubro ya existe en la vigencia.';
            }
            if ($deLinea !== []) {
                $errores['rubros.'.$n] = $deLinea;
            }
        }
        if ($errores !== []) {
            throw new InvalidCreacionRubro('Por favor, revise los rubros.', $errores);
        }
    }

    /**
     * @return list<string>
     */
    private function erroresCuenta(TipoRubro $tipo, NuevoRubro $rubro): array
    {
        $cuenta = "IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar))";
        if ($tipo === TipoRubro::Funcionamiento) {
            if (! $this->db->table('cuentasccpet as t1')->whereRaw('t1.version = (SELECT MAX(version) FROM cuentasccpet)')->where('t1.tipo', 'C')->whereRaw("{$cuenta} = ?", [$rubro->cuenta])->exists()) {
                return ['La cuenta no existe o no se puede usar.'];
            }

            return CatalogoCreacionQuery::cuentasGastosDe($this->db, $rubro->dependencia)->whereRaw("{$cuenta} = ?", [$rubro->cuenta])->exists()
                ? []
                : ['La cuenta no está marcada para la dependencia '.$rubro->dependencia.' en el catálogo de gastos.'];
        }
        $existe = $this->db->table('cuentasingresosccpet as t1')->join('cuentasingresosccpetseleccionadas as t2', 't1.codigo', '=', 't2.codigo')
            ->whereRaw('t1.version = (SELECT MAX(version) FROM cuentasingresosccpet)')->whereRaw("{$cuenta} = ?", [$rubro->cuenta])->exists();

        return $existe ? [] : ['La cuenta no existe o no se puede usar.'];
    }

    /**
     * @return list<string>
     */
    private function erroresInversion(NuevoRubro $rubro): array
    {
        $proyecto = $this->proyecto($rubro->bpin);
        if ($proyecto === null) {
            return ['El proyecto no está inscrito en el banco de proyectos.'];
        }
        $indicador = $this->db->table('plan_banco_proyectos_det')->where('banco_proyecto_id', $proyecto->id)->where('indicador', $rubro->indicador)->exists();
        if (! $indicador || strlen($rubro->indicador) < 7) {
            return ['El indicador no es del proyecto.'];
        }

        return [];
    }

    private function proyecto(string $bpin): ?object
    {
        return $this->db->table('plan_banco_proyectos')->where('bpin', $bpin)->where('inscrito', 1)->orderByDesc('id')->first(['id', 'objeto']);
    }

    private function crearInversion(NuevoRubro $rubro, string $vigencia, bool $usaMeta): void
    {
        $id = $this->db->table('ccpproyectospresupuesto')
            ->where('idunidadej', $rubro->dependencia)->where('codigo', $rubro->bpin)->where('vigencia', $vigencia)->where('estado', 'S')
            ->value('id');
        if ($id === null) {
            $nombre = mb_substr((string) ($this->proyecto($rubro->bpin)->objeto ?? ''), 0, 200);
            $id = $this->db->table('ccpproyectospresupuesto')->insertGetId([
                'idunidadej' => $rubro->dependencia, 'codigo' => $rubro->bpin, 'vigencia' => $vigencia, 'nombre' => $nombre,
                'descripcion' => $nombre, 'valortotal' => 0, 'aprobado' => 'N', 'estado' => 'S',
            ]);
        }

        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            'codproyecto' => $id, 'id_fuente' => $rubro->fuente, 'medio_pago' => $rubro->medioPago, 'rubro' => '', 'clasificacion' => 0,
            'seccion' => '', 'divicion' => '', 'grupo' => '', 'clase' => '', 'subclase' => '', 'subproducto' => '', 'identidad' => 0,
            'nitentidad' => '', 'codigocuin' => '', 'valorcsf' => 0, 'valorssf' => 0, 'estado' => 'S',
            'indicador_producto' => $rubro->indicador, 'metas' => $usaMeta ? $rubro->meta : '', 'politicas_publicas' => '',
            'vigencia_gasto' => $rubro->vigenciaGasto, 'detalle_sectorial' => '',
        ]);

        $programa = substr($rubro->indicador, 0, 4);
        $this->db->table('ccpproyectospresupuesto_productos')->insert([
            'codproyecto' => $id, 'sector' => substr($rubro->indicador, 0, 2), 'programa' => $programa,
            'subprograma' => (string) ($this->db->table('ccpetprogramas')->where('codigo', $programa)->value('codigo_subprograma') ?? ''),
            'producto' => substr($rubro->indicador, 0, 7), 'indicador' => $rubro->indicador, 'estado' => 'S', 'valortotal' => 0,
        ]);
    }

    private function auditar(NuevosRubros $nuevos, string $vigencia, AuditContext $auditoria, string $funcion): void
    {
        if ($auditoria->moduleId === 0) {
            return;
        }
        $filas = array_map(fn (NuevoRubro $rubro): array => [
            $nuevos->tipo === TipoRubro::Inversion
                ? implode('-', array_filter([$rubro->indicador, $rubro->bpin, $rubro->meta], fn (string $parte): bool => $parte !== ''))
                : $rubro->cuenta,
            $rubro->fuente, $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago,
        ], $nuevos->rubros);
        $detalle = new AuditDetail(
            ['Tipo de cuenta' => $nuevos->tipo->nombre(), 'Vigencia' => $vigencia, 'Rubros creados' => (string) count($filas)],
            self::COLUMNAS,
            $filas,
        );
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => AuditAction::Create->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => $nuevos->tipo->nombre().' '.$vigencia, 'detalle' => $detalle->toJson(),
        ]);
    }
}
