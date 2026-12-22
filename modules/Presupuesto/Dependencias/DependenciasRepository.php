<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Dependencias;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * Busca, lee, crea y edita dependencias. Reemplaza DependenciasModel de
 * Modelos/Parametrizacion/Presupuesto.
 *
 * Diferencias deliberadas, cada una con su prueba
 * (docs/es/presupuesto/dependencias.md):
 * - un código es único en su vigencia, sin mirar la sección ni el estado: la
 *   legacy dejaba repetirlo en otra sección o si estaba inactivo, y al editar
 *   no revisaba nada, porque comparaba con un código vacío;
 * - la sección y la entidad deben existir, y el código de la sección se guarda
 *   como texto: la legacy lo pasaba a número y "05" quedaba "5";
 * - no se cambia la vigencia de una dependencia con movimientos en ella;
 * - la búsqueda muestra también las que apuntan a una sección que ya no existe;
 * - deja auditoría con lo que se guardó o cambió.
 */
final readonly class DependenciasRepository
{
    private const string TABLA = 'pptoseccion_presupuestal';

    /** Lo que guarda el código de una dependencia con su vigencia: nombre => [tabla, columna]. */
    private const array MOVIMIENTOS = [
        'presupuesto inicial de ingresos' => ['ccpetinicialing', 'seccion_presupuestal'],
        'presupuesto inicial de gastos' => ['ccpetinicialgastosfun', 'seccion_presupuestal'],
        'proyectos de inversión' => ['ccpproyectospresupuesto', 'idunidadej'],
        'adiciones' => ['ccpet_adiciones', 'seccion_presupuestal'],
        'reducciones' => ['ccpet_reducciones', 'seccion_presupuestal'],
        'traslados' => ['ccpet_traslados', 'seccion_presupuestal'],
        'CDP' => ['ccpetcdp_detalle', 'seccion_presupuestal'],
        'RP' => ['ccpetrp_detalle', 'seccion_presupuestal'],
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las listas del formulario y de los filtros. $actual suma su sección y su
     * entidad aunque ya no se ofrezcan, para que el formulario las muestre.
     *
     * @return array{
     *     secciones: list<array{codigo: string, nombre: string}>,
     *     entidades: list<array{codigo: string, nombre: string}>,
     *     vigencias: list<string>
     * }
     */
    public function listas(?Dependencia $actual = null): array
    {
        $secciones = $this->pares($this->db->table('pptouniejecu')->where('estado', 'S')->orderBy('nombre')->get(['id_cc AS codigo', 'nombre'])->all());
        $entidades = $this->pares($this->db->table('aesgpriet')->orderBy('nombre_entidad')->get(['entidad AS codigo', 'nombre_entidad AS nombre'])->all());
        if ($actual !== null) {
            $secciones = self::conActual($secciones, $actual->seccion, (string) $this->db->table('pptouniejecu')->where('id_cc', $actual->seccion)->value('nombre'));
            $entidades = self::conActual($entidades, $actual->entidad, '');
        }

        return [
            'secciones' => $secciones,
            'entidades' => $entidades,
            'vigencias' => $this->db->table(self::TABLA)->distinct()->orderByDesc('vigencia')->pluck('vigencia')
                ->map(static fn (mixed $vigencia): string => (string) $vigencia)->values()->all(),
        ];
    }

    /**
     * Una página de resultados, la última creada primero.
     *
     * @return array{filas: list<array<string, int|string>>, total: int, paginas: int, pagina: int}
     */
    public function buscar(FiltrosDependencias $filtros): array
    {
        $consulta = $this->db->table(self::TABLA.' AS d')
            ->when($filtros->texto !== '', static function (Builder $q) use ($filtros): void {
                $texto = addcslashes($filtros->texto, '\\%_');
                $q->where(static fn (Builder $w): Builder => $w->where('d.nombre', 'like', "%{$texto}%")->orWhere('d.id_seccion_presupuestal', 'like', "{$texto}%"));
            })
            ->when($filtros->seccion !== '', static fn (Builder $q): Builder => $q->where('d.id_unidad_ejecutora', $filtros->seccion))
            ->when($filtros->vigencia !== '', static fn (Builder $q): Builder => $q->where('d.vigencia', $filtros->vigencia))
            ->when($filtros->estado !== '', static fn (Builder $q): Builder => $q->where('d.estado', $filtros->estado));

        $total = (clone $consulta)->count();
        $paginas = $filtros->porPagina === 0 ? 1 : max(1, (int) ceil($total / $filtros->porPagina));
        $pagina = min($filtros->pagina, $paginas);
        if ($filtros->porPagina > 0) {
            $consulta->forPage($pagina, $filtros->porPagina);
        }
        $filas = $consulta->orderByDesc('d.id')
            ->select('d.*')
            ->selectSub($this->db->table('pptouniejecu AS s')->whereColumn('s.id_cc', 'd.id_unidad_ejecutora')->orderBy('s.id')->limit(1)->select('s.nombre'), 'nombre_seccion')
            ->get()->all();

        return [
            'filas' => array_map(static fn (object $fila): array => [
                'id' => (int) $fila->id,
                ...Dependencia::fromRow($fila)->toArray(),
                'nombre_seccion' => (string) $fila->nombre_seccion,
            ], $filas),
            'total' => $total,
            'paginas' => $paginas,
            'pagina' => $pagina,
        ];
    }

    public function encontrar(int $id): ?Dependencia
    {
        $fila = $this->db->table(self::TABLA)->where('id', $id)->first();

        return $fila === null ? null : Dependencia::fromRow($fila);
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
     * En qué se usa el código dentro de su vigencia.
     *
     * @return list<string>
     */
    public function movimientos(Dependencia $dependencia): array
    {
        $usos = [];
        foreach (self::MOVIMIENTOS as $nombre => [$tabla, $columna]) {
            if ($this->db->table($tabla)->where($columna, $dependencia->codigo)->where('vigencia', $dependencia->vigencia)->exists()) {
                $usos[] = $nombre;
            }
        }

        return $usos;
    }

    /**
     * @return int el id de la nueva dependencia
     *
     * @throws InvalidDependencia
     */
    public function crear(Dependencia $nueva, AuditContext $auditoria, string $funcion): int
    {
        return $this->db->transaction(function () use ($nueva, $auditoria, $funcion): int {
            $this->validarUnica($nueva, 0);
            $this->validarSeccion($nueva->seccion);
            $this->validarEntidad($nueva->entidad);

            $id = (int) $this->db->table(self::TABLA)->insertGetId(['id_seccion_presupuestal' => $nueva->codigo, ...self::columnas($nueva)]);
            $this->auditar($auditoria, AuditAction::Create, $funcion, $id, new AuditDetail(['Código' => $nueva->codigo, ...$nueva->campos()]));

            return $id;
        });
    }

    /**
     * Guarda los datos de una dependencia; su código no cambia.
     *
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidDependencia
     */
    public function editar(int $id, Dependencia $enviada, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($id, $enviada, $auditoria, $funcion): bool {
            $fila = $this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->first();
            if ($fila === null) {
                throw new InvalidDependencia('La dependencia no existe.');
            }
            $antes = Dependencia::fromRow($fila);
            $nueva = new Dependencia($antes->codigo, $enviada->nombre, $enviada->seccion, $enviada->vigencia, $enviada->entidad, $enviada->activa);
            if ($antes->toArray() === $nueva->toArray()) {
                return false;
            }

            if ($nueva->vigencia !== $antes->vigencia) {
                $usos = $this->movimientos($antes);
                if ($usos !== []) {
                    throw new InvalidDependencia("No se puede cambiar la vigencia: la dependencia ya tiene {$this->enumerar($usos)} en {$antes->vigencia}. Para otra vigencia, cree una nueva.", 'vigencia');
                }
                $this->validarUnica($nueva, $id);
            }
            if ($nueva->seccion !== $antes->seccion) {
                $this->validarSeccion($nueva->seccion);
            }
            if ($nueva->entidad !== $antes->entidad) {
                $this->validarEntidad($nueva->entidad);
            }

            $this->db->table(self::TABLA)->where('id', $id)->update(self::columnas($nueva));
            $this->auditar($auditoria, AuditAction::Edit, $funcion, $id, AuditDetail::changes(['Código' => $antes->codigo], $antes->campos(), $nueva->campos()));

            return true;
        });
    }

    /**
     * "5" y "05" son el mismo código: varias pantallas lo comparan como número.
     */
    private function validarUnica(Dependencia $dependencia, int $id): void
    {
        $codigo = ltrim($dependencia->codigo, '0');
        // Bloquea las de la vigencia: dos guardados a la vez se esperan aquí.
        $otras = $this->db->table(self::TABLA)->where('vigencia', $dependencia->vigencia)->where('id', '<>', $id)->lockForUpdate()
            ->get(['id_seccion_presupuestal', 'nombre'])->all();
        foreach ($otras as $otra) {
            if (ltrim(strtoupper((string) $otra->id_seccion_presupuestal), '0') === $codigo) {
                throw new InvalidDependencia("El código {$otra->id_seccion_presupuestal} ya existe en {$dependencia->vigencia}: {$otra->nombre}.", $id === 0 ? 'codigo' : 'vigencia');
            }
        }
    }

    private function validarSeccion(string $seccion): void
    {
        if (! $this->db->table('pptouniejecu')->where('id_cc', $seccion)->where('estado', 'S')->exists()) {
            throw new InvalidDependencia('La sección presupuestal no existe o está inactiva.', 'seccion');
        }
    }

    private function validarEntidad(string $entidad): void
    {
        if ($entidad === '') {
            return;
        }
        if (! $this->db->table('aesgpriet')->where('entidad', $entidad)->exists()) {
            throw new InvalidDependencia('La entidad AESGPRI no existe.', 'entidad');
        }
        // La columna guarda 15; la de `aesgpriet`, 100.
        if (mb_strlen($entidad) > 15) {
            throw new InvalidDependencia('El código de la entidad AESGPRI pasa de 15 caracteres.', 'entidad');
        }
    }

    /**
     * @return array<string, int|string>
     */
    private static function columnas(Dependencia $dependencia): array
    {
        return [
            'nombre' => $dependencia->nombre,
            'id_unidad_ejecutora' => $dependencia->seccion,
            'vigencia' => (int) $dependencia->vigencia,
            'aesgpriet' => $dependencia->entidad,
            'estado' => $dependencia->activa ? 'S' : 'N',
        ];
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

    /**
     * @param  list<string>  $nombres
     */
    private function enumerar(array $nombres): string
    {
        $ultimo = array_pop($nombres);

        return $nombres === [] ? (string) $ultimo : implode(', ', $nombres).' y '.$ultimo;
    }

    /**
     * @param  list<object>  $filas
     * @return list<array{codigo: string, nombre: string}>
     */
    private function pares(array $filas): array
    {
        return array_map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre], $filas);
    }

    /**
     * @param  list<array{codigo: string, nombre: string}>  $opciones
     * @return list<array{codigo: string, nombre: string}>
     */
    private static function conActual(array $opciones, string $codigo, string $nombre): array
    {
        if ($codigo === '' || in_array($codigo, array_column($opciones, 'codigo'), true)) {
            return $opciones;
        }

        return [...$opciones, ['codigo' => $codigo, 'nombre' => trim($nombre.' (ya no está activa)')]];
    }
}
