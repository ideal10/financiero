<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeccionesPresupuestales;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Busca, lee, crea y edita secciones presupuestales. Reemplaza
 * SeccionesPresupuestalesModel de Modelos/Parametrizacion/Presupuesto.
 *
 * Diferencias deliberadas, cada una con su prueba
 * (docs/es/presupuesto/secciones-presupuestales.md):
 * - editar guarda: la legacy pedía un permiso mal escrito y nunca guardaba;
 * - el código no se cambia si algo lo usa: lo que lo guarda quedaría sin
 *   sección;
 * - un código con letras se puede guardar: la legacy lo ponía sin comillas en
 *   la consulta y fallaba;
 * - deja auditoría, que no había.
 */
final readonly class SeccionesPresupuestalesRepository
{
    private const string TABLA = 'pptouniejecu';

    /** Lo que guarda el código de una sección: nombre => [tabla, columna, filtro]. */
    private const array USOS = [
        'dependencias' => ['pptoseccion_presupuestal', 'id_unidad_ejecutora', []],
        'banco de proyectos' => ['plan_banco_proyectos', 'seccion', []],
        'contratos laborales' => ['hum_contratos_ptto_pagos', 'unidad', []],
        'adiciones de inversión' => ['ccpetadicion_inversion', 'id_unidad_ejecutora', []],
        'funcionarios' => ['hum_funcionarios', 'descripcion', ['item' => 'UNIEJECUTORA']],
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Una página de resultados, en el orden en que se crearon.
     *
     * @return array{filas: list<array<string, int|string>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(FiltrosSecciones $filtros): array
    {
        $consulta = $this->db->table(self::TABLA)
            ->when($filtros->texto !== '', static function (Builder $q) use ($filtros): void {
                $q->whereRaw("CONCAT(id, ' ', nombre, ' ', id_cc) LIKE ?", ['%'.addcslashes($filtros->texto, '\\%_').'%']);
            })
            ->when($filtros->tipo !== '', static fn (Builder $q): Builder => $q->where('entidad', $filtros->tipo))
            ->when($filtros->estado !== '', static fn (Builder $q): Builder => $q->where('estado', $filtros->estado));

        $total = (clone $consulta)->count();
        $paginas = $filtros->porPagina === 0 ? 1 : max(1, (int) ceil($total / $filtros->porPagina));
        $pagina = min($filtros->pagina, $paginas);
        if ($filtros->porPagina > 0) {
            $consulta->forPage($pagina, $filtros->porPagina);
        }

        return [
            'filas' => array_map(
                static fn (object $fila): array => ['id' => (int) $fila->id, ...SeccionPresupuestal::fromRow($fila)->toArray()],
                $consulta->orderBy('id')->get()->all(),
            ),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?SeccionPresupuestal
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->first();

        return $fila === null ? null : SeccionPresupuestal::fromRow($fila);
    }

    /**
     * Los ids de la anterior y la siguiente, 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $id): array
    {
        return [
            'anterior' => (int) $this->db->table(self::TABLA)->where('id', '<', $id)->max('id'),
            'siguiente' => (int) $this->db->table(self::TABLA)->where('id', '>', $id)->min('id'),
        ];
    }

    /**
     * Dónde se usa el código.
     *
     * @return list<string>
     */
    public function usos(SeccionPresupuestal $seccion): array
    {
        $usos = [];
        foreach (self::USOS as $nombre => [$tabla, $columna, $filtro]) {
            if ($this->db->table($tabla)->where($filtro)->where($columna, $seccion->codigo)->exists()) {
                $usos[] = $nombre;
            }
        }

        return $usos;
    }

    /**
     * @return int el id de la nueva sección
     *
     * @throws InvalidSeccionPresupuestal
     */
    public function crear(SeccionPresupuestal $nueva, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nueva, $auditoria, $funcion): int {
            $this->validarUnica($nueva->codigo, 0);
            $id = (int) $this->db->table(self::TABLA)->insertGetId(self::columnas($nueva));
            $this->auditar($auditoria, AuditAction::Create, $funcion, $id, new AuditDetail($nueva->campos()));

            return $id;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidSeccionPresupuestal
     */
    public function editar(int $id, SeccionPresupuestal $nueva, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($id, $nueva, $auditoria, $funcion): bool {
            $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidSeccionPresupuestal('La sección presupuestal no existe.');
            }
            $antes = SeccionPresupuestal::fromRow($fila);
            if ($antes->toArray() === $nueva->toArray()) {
                return false;
            }
            if ($nueva->codigo !== $antes->codigo) {
                $usos = $this->usos($antes);
                if ($usos !== []) {
                    throw new InvalidSeccionPresupuestal("No se puede cambiar el código {$antes->codigo}: lo usan ".implode(', ', $usos).'.', 'codigo');
                }
                $this->validarUnica($nueva->codigo, $id);
            }

            $this->db->table(self::TABLA)->where('id', $id)->update(self::columnas($nueva));
            $this->auditar($auditoria, AuditAction::Edit, $funcion, $id, AuditDetail::changes(['Sección presupuestal' => $antes->codigo.' - '.$antes->nombre], $antes->campos(), $nueva->campos()));

            return true;
        });
    }

    /**
     * "5" y "05" son el mismo código, como los comparaba la legacy.
     */
    private function validarUnica(string $codigo, int $id): void
    {
        // Bloquea la tabla, de pocas filas: dos guardados a la vez se esperan aquí.
        foreach ($this->db->table(self::TABLA)->where('id', '<>', $id)->lockForUpdate()->get(['id_cc', 'nombre']) as $otra) {
            if (ltrim(strtoupper((string) $otra->id_cc), '0') === ltrim($codigo, '0')) {
                throw new InvalidSeccionPresupuestal("El código CUIPO {$otra->id_cc} ya existe: {$otra->nombre}.", 'codigo');
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private static function columnas(SeccionPresupuestal $seccion): array
    {
        return ['id_cc' => $seccion->codigo, 'nombre' => $seccion->nombre, 'entidad' => $seccion->tipo, 'estado' => $seccion->activa ? 'S' : 'N'];
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $funcion, int $id, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
            'consecutivo' => (string) $id,
            'detalle' => $detalle->toJson(),
        ]);
    }
}
