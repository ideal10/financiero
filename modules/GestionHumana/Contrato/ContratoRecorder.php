<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Crea y edita los contratos laborales: el contrato, su presupuesto, su seguridad social, su
 * documento y la auditoría se guardan juntos o no se guarda nada
 * (docs/es/gestion-humana/contratos.md).
 *
 * Lo de un contrato renovado se escribe en su última renovación, que es la que lee la nómina;
 * la cuenta bancaria va también en el contrato, porque la nómina la toma de ahí.
 */
final readonly class ContratoRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Contratos laborales';

    private ContratoRepository $contratos;

    public function __construct(private Connection $db)
    {
        $this->contratos = new ContratoRepository($db);
    }

    /**
     * @param  string  $anexo  el archivo del contrato firmado, ya guardado; vacío si no se adjuntó
     * @return int el número del contrato
     *
     * @throws InvalidContrato
     */
    public function crear(ContratoForm $form, string $anexo, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($form, $anexo, $auditoria): int {
            $duracion = $this->duracion($form);
            if (! $this->db->table('terceros')->where('cedulanit', $form->tercero)->where('estado', 'S')->lockForUpdate()->exists()) {
                throw new InvalidContrato('La persona no existe en Terceros o está inactiva.', 'tercero');
            }
            $abierto = $this->db->table('hum_contratos')->where('tercero', $form->tercero)->where('cargo_id', $form->cargo)->where('estado', '<>', 'TERMINADO')->value('id');
            if ($abierto !== null) {
                throw new InvalidContrato("Esta persona ya tiene el contrato $abierto en ese cargo. Ábralo para corregirlo o renovarlo.", 'cargo');
            }
            $this->revisar($form);

            $id = (int) $this->db->table('hum_contratos')->insertGetId([
                'tercero' => $form->tercero, 'cargo_id' => $form->cargo, 'tipo_vinculacion' => $form->vinculacion->value, 'automatico' => 0,
                ...$this->condiciones($form, $duracion),
                ...($form->documento ?? DocumentoTrabajo::vacio())->toRow(),
            ]);
            $this->guardarPresupuesto($id, $form->presupuesto);
            $this->guardarSeguridad($id, $form->seguridad);
            $this->guardarAnexo($id, $anexo);
            $this->auditar($auditoria, AuditAction::Create, $id);

            return $id;
        });
    }

    /**
     * La persona y el cargo no se cambian: con otro cargo, es otra novedad.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidContrato
     */
    public function editar(int $id, ContratoForm $form, string $anexo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $form, $anexo, $auditoria): bool {
            $contrato = $this->db->table('hum_contratos')->where('id', $id)->lockForUpdate()->first(['tercero', 'estado']) ?? throw new InvalidContrato('El contrato no existe.');
            if ($contrato->estado === 'TERMINADO') {
                throw new InvalidContrato('El contrato está terminado: solo se puede consultar.');
            }
            $vigente = $this->contratos->vigente($id);
            if ((string) $contrato->tercero !== $form->tercero || (int) $vigente['fila']->cargo_id !== $form->cargo) {
                throw new InvalidContrato('La persona y el cargo de un contrato no se cambian aquí.');
            }
            $duracion = $form->vinculacion === TipoVinculacion::PorDefinir ? null : $this->duracion($form, (int) $vigente['fila']->tipo);
            $this->revisar($form, $id, $vigente['fila']);

            $antes = $this->contratos->foto($id);
            $condiciones = $this->condiciones($form, $duracion);
            $this->db->table($vigente['tabla'])->where('id', $vigente['id'])->update([...$condiciones, ...($form->documento?->toRow() ?? [])]);
            $this->db->table('hum_contratos')->where('id', $id)->update(['tipo_vinculacion' => $form->vinculacion->value, 'banco' => $form->banco, 'cuenta' => $form->cuenta]);
            $this->guardarPresupuesto($id, $form->presupuesto);
            $this->guardarSeguridad($id, $form->seguridad);
            $this->guardarAnexo($id, $anexo);
            if ($this->contratos->foto($id) === $antes) {
                return false;
            }
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);

            return true;
        });
    }

    /**
     * Cambia solo el tipo de vinculación, desde Buscar.
     *
     * @throws InvalidContrato
     */
    public function clasificar(int $id, string $tipo, AuditContext $auditoria): TipoVinculacion
    {
        return $this->db->transaction(function () use ($id, $tipo, $auditoria): TipoVinculacion {
            $antes = $this->contratos->foto($id);
            $vinculacion = $this->contratos->guardarVinculacion($id, $tipo);
            $this->auditar($auditoria, AuditAction::Edit, $id, $antes);

            return $vinculacion;
        });
    }

    /** Con el campo en el que está el error, para señalarlo. */
    private function duracion(ContratoForm $form, ?int $guardado = null): DuracionContrato
    {
        if ($form->vinculacion === TipoVinculacion::PorDefinir) {
            throw new InvalidContrato('Escoja el tipo de vinculación.', 'tipo_vinculacion');
        }
        if (count($form->vinculacion->contratos()) > 1 && ! in_array(TipoContrato::tryFrom($form->tipo), $form->vinculacion->contratos(), true)) {
            throw new InvalidContrato('Escoja si el contrato es indefinido o fijo.', 'tipo');
        }
        try {
            return DuracionContrato::leer($form->vinculacion, $form->tipo, $form->ingreso, $form->terminacion, $guardado);
        } catch (InvalidContrato $error) {
            throw new InvalidContrato($form->terminacion === '' ? 'Escriba la fecha de terminación.' : $error->getMessage(), 'fecha_terminacion');
        }
    }

    /**
     * @param  DuracionContrato|null  $duracion  null, por definir: el tipo y la terminación quedan como están
     * @return array<string, string|int>
     */
    private function condiciones(ContratoForm $form, ?DuracionContrato $duracion): array
    {
        return ['periodo' => $form->periodo, 'fecha_inicial' => $form->ingreso.' 00:00:00', 'banco' => $form->banco, 'cuenta' => $form->cuenta]
            + ($duracion === null ? [] : ['tipo' => $duracion->tipo->value, 'fecha_final' => $duracion->terminacion === null ? ContratoRepository::SIN_FECHA : $duracion->terminacion.' 00:00:00']);
    }

    /**
     * Que exista lo que se escogió. En lo que ya estaba guardado no se insiste: pudo quedar
     * inactivo después, y no debe impedir otra corrección.
     */
    private function revisar(ContratoForm $form, int $contrato = 0, ?object $guardado = null): void
    {
        $presupuesto = $form->presupuesto->columnas;
        $exigir = static function (string $campo, string $mensaje, bool $esNuevo, callable $existe): void {
            if ($esNuevo && ! $existe()) {
                throw new InvalidContrato($mensaje, $campo);
            }
        };
        $exigir('cargo', 'El cargo no existe.', $guardado === null, fn (): bool => $this->db->table('planaccargos')->where('codcargo', $form->cargo)->exists());
        $exigir('periodo', 'El periodo de pago no existe.', (int) ($guardado->periodo ?? 0) !== $form->periodo, fn (): bool => $this->db->table('humperiodos')->where('id_periodo', $form->periodo)->exists());
        $exigir('cuenta', 'La cuenta bancaria no es de esta persona. Regístrela en Terceros.', [(string) ($guardado->banco ?? ''), (string) ($guardado->cuenta ?? '')] !== [$form->banco, $form->cuenta], fn (): bool => $this->db->table('teso_cuentas_terceros AS c')
            ->join('terceros AS t', 't.id_tercero', '=', 'c.id_tercero')->where('t.cedulanit', $form->tercero)->where('c.codigo_banco', $form->banco)->where('c.numero_cuenta', $form->cuenta)->exists());

        $anterior = (array) $this->ultimo('hum_contratos_ptto', $contrato);
        $ubicaciones = [['unidad', $presupuesto['unidad_id'], $presupuesto['seccion_id'], $presupuesto['cc_id']]];
        $conocidas = $anterior === [] ? [] : [[$anterior['unidad_id'], $anterior['seccion_id'], $anterior['cc_id']]];
        foreach ($form->presupuesto->pagos as $pago) {
            $ubicaciones[] = ['forma_pago', $pago['unidad'], $pago['seccion'], $pago['centro']];
        }
        foreach ($this->pagos($contrato)->get(['unidad', 'seccion', 'centro']) as $pago) {
            $conocidas[] = [$pago->unidad, $pago->seccion, $pago->centro];
        }
        foreach ($ubicaciones as [$campo, $unidad, $seccion, $centro]) {
            $exigir($campo, 'El centro de costo no es de esa sección, o la sección no es de esa unidad ejecutora.', ! in_array([$unidad, $seccion, $centro], $conocidas, true), fn (): bool => $this->db->select(
                'SELECT 1 FROM '.CatalogoDependencias::UNA_POR_CODIGO.' dep JOIN centrocostos_seccionpresupuestal cs ON cs.id_sp = dep.id_seccion_presupuestal
                WHERE dep.id_seccion_presupuestal = ? AND dep.id_unidad_ejecutora = ? AND cs.id_cc = ? LIMIT 1',
                [$seccion, $unidad, $centro],
            ) !== []);
        }
        if ($presupuesto['ptto_salario'] === 'I') {
            $exigir('proyecto', 'El proyecto no existe o no tiene ese indicador.', ($anterior['id_bpin'] ?? '') !== $presupuesto['id_bpin'] || ($anterior['indicador'] ?? '') !== $presupuesto['indicador'], fn (): bool => $this->db
                ->table('ccpproyectospresupuesto_presupuesto')->where('codproyecto', $presupuesto['id_bpin'])->where('indicador_producto', $presupuesto['indicador'])->exists());
            $exigir('fuente', 'La fuente no existe.', ($anterior['fuente'] ?? '') !== $presupuesto['fuente'], fn (): bool => $this->db->table('ccpet_fuentes_cuipo')->where('codigo_fuente', $presupuesto['fuente'])->exists());
        }

        $seguridad = (array) $this->ultimo('hum_contratos_seguridad', $contrato);
        foreach (SeguridadSocial::ENTIDADES as $campo => $nombre) {
            $documento = (string) $form->seguridad->columnas['tercero_'.$campo];
            $exigir($campo, "$nombre: el tercero no existe o está inactivo.", $documento !== '' && (string) ($seguridad['tercero_'.$campo] ?? '') !== $documento, fn (): bool => $this->db->table('terceros')->where('cedulanit', $documento)->where('estado', 'S')->exists());
        }
        $riesgo = $form->seguridad->columnas['riesgo_id'];
        $exigir('riesgo', 'El nivel de riesgo no existe.', $riesgo !== 0 && (int) ($seguridad['riesgo_id'] ?? 0) !== $riesgo, fn (): bool => $this->db->table('hum_nivelesarl')->where('id', $riesgo)->exists());
    }

    private function guardarPresupuesto(int $id, PresupuestoContrato $presupuesto): void
    {
        $this->agregarSiCambia('hum_contratos_ptto', $id, $presupuesto->columnas);

        $guardados = $this->pagos($id)->orderBy('id')->get(['unidad', 'seccion', 'centro', 'porcentaje'])->map(static fn (object $pago): array => [...(array) $pago, 'porcentaje' => (float) $pago->porcentaje])->all();
        if ($guardados === $presupuesto->pagos) {
            return;
        }
        $this->pagos($id)->update(['estado' => 'N']);
        foreach ($presupuesto->pagos as $pago) {
            $this->db->table('hum_contratos_ptto_pagos')->insert(['contrato_id' => $id, 'estado' => 'S', ...$pago]);
        }
    }

    private function guardarSeguridad(int $id, SeguridadSocial $seguridad): void
    {
        $this->agregarSiCambia('hum_contratos_seguridad', $id, $seguridad->columnas);
    }

    /**
     * Agrega un renglón, como siempre, para que quede el historial; si es igual al último, no. Un
     * tercero en 0, como quedaron algunos, es lo mismo que ninguno.
     *
     * @param  array<string, string|int|float>  $columnas
     */
    private function agregarSiCambia(string $tabla, int $id, array $columnas): void
    {
        $ultimo = array_intersect_key((array) $this->ultimo($tabla, $id), $columnas);
        foreach ($columnas as $columna => $valor) {
            $anterior = $ultimo[$columna] ?? null;
            if ($anterior === null || (is_string($valor) ? ! in_array((string) $anterior, $valor === '' ? ['', '0'] : [$valor], true) : round((float) $anterior, 4) !== round((float) $valor, 4))) {
                $this->db->table($tabla)->insert(['contrato_id' => $id, ...$columnas]);

                return;
            }
        }
    }

    /** El de una renovación no reemplaza al del contrato con ese mismo número. */
    private function guardarAnexo(int $id, string $ruta): void
    {
        if ($ruta === '') {
            return;
        }
        $vigente = $this->contratos->vigente($id);
        $this->db->table('hum_contratos_anexos')->updateOrInsert(['tipo' => $vigente['anexo'], 'documento_id' => $vigente['documento']], ['ruta' => $ruta]);
    }

    private function ultimo(string $tabla, int $contrato): ?object
    {
        return $this->db->table($tabla)->where('contrato_id', $contrato)->orderByDesc('id')->first();
    }

    private function pagos(int $contrato): Builder
    {
        return $this->db->table('hum_contratos_ptto_pagos')->where('contrato_id', $contrato)->where('estado', 'S');
    }

    /** @param  array{campos: array<string, string>, lineas: list<list<string>>}|null  $antes */
    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, ?array $antes = null): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $this->contratos->auditar($id, $antes)));
    }
}
