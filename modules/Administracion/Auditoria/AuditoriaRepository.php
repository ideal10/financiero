<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Identity\User;
use App\Identity\UserDirectory;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Str;
use Modules\Administracion\NombreModulo;

/**
 * Lee `auditoria` para Administración > Reportes > Auditoría. Solo lectura:
 * la escriben App\Audit\AuditLog y ConnectionAuditLog.
 *
 * Se conserva de la consulta anterior: el orden, del más reciente al más
 * antiguo, y que el consecutivo se compare con LIKE (acepta "%"). Un registro
 * cuya opción del menú ya no existe ahora sí sale, con la opción en blanco.
 */
final class AuditoriaRepository
{
    /** El módulo anterior a Presupuesto CCPET. Sigue en el catálogo; solo se omite en el filtro. */
    private const string RETIRED_MODULE = 'Presupuesto';

    private readonly UsuariosEliminados $deleted;

    /** @var array<string, list<int>> lo ya buscado por userIds(): cada gráfica y tarjeta usa el mismo filtro */
    private array $foundUserIds = [];

    public function __construct(
        private readonly Connection $db,
        private readonly UserDirectory $users,
    ) {
        $this->deleted = new UsuariosEliminados($db);
    }

    /**
     * @return list<RegistroAuditoria> la página pedida, o todas si perPage es null
     */
    public function search(AuditoriaSearch $search): array
    {
        $query = $this->withNames($this->matching($search))->orderByDesc('a.fecha')->orderByDesc('a.id');
        if ($search->perPage !== null) {
            $query->forPage($search->page, $search->perPage);
        }
        $rows = $query->get()->all();
        $users = $this->people(array_map(static fn (object $row): int => (int) $row->usuario_id, $rows));

        return array_map(static fn (object $row): RegistroAuditoria => RegistroAuditoria::fromRow($row, $users[(int) $row->usuario_id] ?? null), $rows);
    }

    public function count(AuditoriaSearch $search): int
    {
        return $this->matching($search)->count();
    }

    /**
     * Las tarjetas del reporte.
     */
    public function summary(AuditoriaSearch $search): ResumenAuditoria
    {
        $totals = $this->matching($search)->selectRaw('COUNT(*) AS total, COUNT(DISTINCT a.usuario_id) AS usuarios')->first();
        $breakdown = Desglose::of($search);

        return new ResumenAuditoria(
            (int) $totals->total,
            (int) $totals->usuarios,
            $breakdown,
            $breakdown === null ? [] : $this->totalsBy($search, $breakdown),
        );
    }

    /**
     * Cuántas acciones hay por módulo, función o acción, de más a menos; en un
     * empate, por nombre. Mayúsculas y tildes no separan una función en dos,
     * igual que en el filtro.
     *
     * @return list<array{nombre: string, total: int}>
     */
    public function totalsBy(AuditoriaSearch $search, Desglose $breakdown): array
    {
        $query = $this->matching($search)->selectRaw('COUNT(*) AS total');
        match ($breakdown) {
            Desglose::Modulo => $query->leftJoin('modulos as m', 'm.id_modulo', '=', 'a.modulo_id')
                ->selectRaw("COALESCE(m.nombre, '') AS nombre")
                ->groupBy('a.modulo_id', 'nombre'),
            Desglose::Funcion => $query->selectRaw("COALESCE(a.nombre_funcion, '') AS nombre")->groupBy('nombre'),
            Desglose::Accion => $query->selectRaw("COALESCE(a.accion, '') AS nombre")->groupBy('nombre'),
        };

        return array_map(
            static fn (object $row): array => ['nombre' => NombreModulo::shown($breakdown->label((string) $row->nombre)), 'total' => (int) $row->total],
            $query->orderByDesc('total')->orderBy('nombre')->get()->all(),
        );
    }

    /**
     * @return list<array{nombre: string, total: int}> de más a menos acciones
     */
    public function totalsByUser(AuditoriaSearch $search): array
    {
        $totals = $this->matching($search)
            ->groupBy('a.usuario_id')
            ->orderByDesc('total')
            ->orderBy('a.usuario_id')
            ->selectRaw('a.usuario_id, COUNT(*) AS total')
            ->pluck('total', 'a.usuario_id')
            ->all();
        $users = $this->people(array_keys($totals));

        return array_map(
            static fn (int $id, mixed $total): array => ['nombre' => $users[$id]->displayName ?? "Usuario {$id}", 'total' => (int) $total],
            array_keys($totals),
            array_values($totals),
        );
    }

    /**
     * Las acciones de cada función y tipo, con el rol de quien las hizo; rol_id
     * 0 y rol '' si el usuario ya no existe: el perfil que tenía pudo cambiar o eliminarse.
     *
     * @return list<array{rol_id: int, rol: string, funcion: string, accion: string, total: int}> de más a menos
     */
    public function totalsByRole(AuditoriaSearch $search): array
    {
        $rows = $this->matching($search)
            ->selectRaw("a.usuario_id, COALESCE(a.nombre_funcion, '') AS funcion, COALESCE(a.accion, '') AS tipo, COUNT(*) AS total")
            ->groupBy('a.usuario_id', 'funcion', 'tipo')
            ->orderByDesc('total')
            ->orderBy('funcion')
            ->orderBy('tipo')
            ->orderBy('a.usuario_id')
            ->get()
            ->all();
        $users = $this->people(array_map(static fn (object $row): int => (int) $row->usuario_id, $rows));

        return array_map(static function (object $row) use ($users): array {
            $user = $users[(int) $row->usuario_id] ?? null;

            return [
                'rol_id' => $user->roleId ?? 0,
                'rol' => $user === null || $user->roleId === 0 ? '' : (string) $user->roleName,
                'funcion' => (string) $row->funcion,
                'accion' => (string) $row->tipo,
                'total' => (int) $row->total,
            ];
        }, $rows);
    }

    /**
     * @return list<array{dia: string, hora: int, total: int}> en orden, el día en Y-m-d; solo las horas que tienen acciones
     */
    public function perHour(AuditoriaSearch $search): array
    {
        return array_map(
            static fn (object $row): array => ['dia' => (string) $row->dia, 'hora' => (int) $row->hora, 'total' => (int) $row->total],
            $this->matching($search)
                ->selectRaw('DATE(a.fecha) AS dia, HOUR(a.fecha) AS hora, COUNT(*) AS total')
                ->groupBy('dia', 'hora')
                ->orderBy('dia')
                ->orderBy('hora')
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array{dia: string, accion: string, total: int}> por día, en Y-m-d, y en cada uno de más a menos
     */
    public function perDayAndAction(AuditoriaSearch $search): array
    {
        return array_map(
            static fn (object $row): array => ['dia' => (string) $row->dia, 'accion' => (string) $row->tipo, 'total' => (int) $row->total],
            $this->matching($search)
                ->selectRaw("DATE(a.fecha) AS dia, COALESCE(a.accion, '') AS tipo, COUNT(*) AS total")
                ->groupBy('dia', 'tipo')
                ->orderBy('dia')
                ->orderByDesc('total')
                ->orderBy('tipo')
                ->get()
                ->all(),
        );
    }

    /**
     * Lo que hizo cada usuario cada día, desde $since y no desde la fecha
     * inicial del filtro: los días anteriores son el historial con que se compara.
     *
     * @param  string  $since  Y-m-d
     * @return list<array{usuario_id: int, dia: string, total: int, anuladas: int}> por día
     */
    public function dailyByUser(AuditoriaSearch $search, string $since): array
    {
        return array_map(
            static fn (object $row): array => ['usuario_id' => (int) $row->usuario_id, 'dia' => (string) $row->dia, 'total' => (int) $row->total, 'anuladas' => (int) $row->anuladas],
            $this->matching($search->with(dateFrom: $since))
                ->selectRaw("a.usuario_id, DATE(a.fecha) AS dia, COUNT(*) AS total, COALESCE(SUM(a.accion = 'anular'), 0) AS anuladas")
                ->groupBy('a.usuario_id', 'dia')
                ->orderBy('dia')
                ->orderBy('a.usuario_id')
                ->get()
                ->all(),
        );
    }

    /**
     * Lo que hizo cada usuario cada día en cada función, desde el primer registro
     * y no desde la fecha inicial del filtro.
     *
     * @return list<array{usuario_id: int, dia: string, funcion: string, total: int}> por día
     */
    public function dailyByFunction(AuditoriaSearch $search): array
    {
        return array_map(
            static fn (object $row): array => ['usuario_id' => (int) $row->usuario_id, 'dia' => (string) $row->dia, 'funcion' => (string) $row->funcion, 'total' => (int) $row->total],
            $this->matching($search->with(dateFrom: ''))
                ->selectRaw("a.usuario_id, DATE(a.fecha) AS dia, COALESCE(a.nombre_funcion, '') AS funcion, COUNT(*) AS total")
                ->groupBy('a.usuario_id', 'dia', 'funcion')
                ->orderBy('dia')
                ->orderBy('a.usuario_id')
                ->orderBy('funcion')
                ->get()
                ->all(),
        );
    }

    /**
     * @param  string  $since  Y-m-d, en lugar de la fecha inicial del filtro
     * @param  list<string>  $exceptFunctions
     * @return list<array{usuario_id: int, dia: string, hora: int, total: int}> por día
     */
    public function hourlyByUser(AuditoriaSearch $search, string $since, array $exceptFunctions): array
    {
        return array_map(
            static fn (object $row): array => ['usuario_id' => (int) $row->usuario_id, 'dia' => (string) $row->dia, 'hora' => (int) $row->hora, 'total' => (int) $row->total],
            $this->matching($search->with(dateFrom: $since))
                ->when($exceptFunctions !== [], static fn (Builder $query): Builder => $query->whereNotIn(new Expression("COALESCE(a.nombre_funcion, '')"), $exceptFunctions))
                ->selectRaw('a.usuario_id, DATE(a.fecha) AS dia, HOUR(a.fecha) AS hora, COUNT(*) AS total')
                ->groupBy('a.usuario_id', 'dia', 'hora')
                ->orderBy('dia')
                ->orderBy('a.usuario_id')
                ->orderBy('hora')
                ->get()
                ->all(),
        );
    }

    /**
     * Las funciones con algún registro guardado con la hora adelantada. Se sabe
     * porque uno posterior, con un id mayor, tiene una hora anterior; la hora de
     * margen deja por fuera los que se guardaron casi a la vez.
     *
     * Se recorre aquí y no con una función de ventana, que en la base de datos
     * tardaba varios segundos.
     *
     * @param  string  $since  Y-m-d
     * @return list<string> '' es la función sin nombre
     */
    public function functionsWithDisplacedTime(string $since): array
    {
        $functions = [];
        $earliest = null;
        $rows = $this->db->table('auditoria')->where('fecha', '>=', $since)->orderByDesc('id')
            ->selectRaw("COALESCE(nombre_funcion, '') AS funcion, TIMESTAMPDIFF(SECOND, ?, fecha) AS segundos", [$since])
            ->cursor();
        foreach ($rows as $row) {
            $seconds = (int) $row->segundos;
            if ($earliest !== null && $seconds - $earliest > 3600) {
                $functions[self::folded((string) $row->funcion)] ??= (string) $row->funcion;
            }
            $earliest = min($earliest ?? $seconds, $seconds);
        }
        ksort($functions);

        return array_values($functions);
    }

    /**
     * Las ediciones de cada registro en cada día.
     *
     * @return list<array{modulo_id: int, funcion: string, consecutivo: string, dia: string, total: int, minutos: int, usuarios: list<int>}> por día; minutos van de la primera edición a la última
     */
    public function editsPerRecord(AuditoriaSearch $search): array
    {
        return array_map(
            static fn (object $row): array => [
                'modulo_id' => (int) $row->modulo_id,
                'funcion' => (string) $row->funcion,
                'consecutivo' => (string) $row->consecutivo,
                'dia' => (string) $row->dia,
                'total' => (int) $row->total,
                'minutos' => (int) $row->minutos,
                'usuarios' => array_map(intval(...), explode(',', (string) $row->usuarios)),
            ],
            $this->matching($search->with(action: 'editar'))
                ->selectRaw("a.modulo_id, COALESCE(a.nombre_funcion, '') AS funcion, a.consecutivo, DATE(a.fecha) AS dia, COUNT(*) AS total,
                    TIMESTAMPDIFF(MINUTE, MIN(a.fecha), MAX(a.fecha)) AS minutos, GROUP_CONCAT(DISTINCT a.usuario_id) AS usuarios")
                ->groupBy('a.modulo_id', 'funcion', 'a.consecutivo', 'dia')
                ->orderBy('dia')
                ->orderBy('funcion')
                ->orderBy('a.consecutivo')
                ->get()
                ->all(),
        );
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string> por id
     */
    public function userNames(array $ids): array
    {
        $users = $this->people($ids);
        $names = [];
        foreach ($ids as $id) {
            $names[$id] = $users[$id]->displayName ?? "Usuario {$id}";
        }

        return $names;
    }

    /**
     * @return array{registro: RegistroAuditoria, detalle: DetalleAuditoria}|null
     */
    public function find(int $id): ?array
    {
        $row = $this->withNames($this->db->table('auditoria as a')->where('a.id', $id))->addSelect('a.detalle')->first();
        if ($row === null) {
            return null;
        }

        return [
            'registro' => RegistroAuditoria::fromRow($row, $this->people([(int) $row->usuario_id])[(int) $row->usuario_id] ?? null),
            'detalle' => DetalleAuditoria::fromJson((string) $row->detalle),
        ];
    }

    /**
     * Las operaciones que podrían ser del mismo registro: las de su consecutivo
     * hechas desde la misma opción, o a nombre de su función o de una
     * relacionada. HistorialRegistro decide cuáles lo son.
     *
     * @return list<OperacionRegistro> de la primera a la última; vacía si el registro no existe
     */
    public function sameReference(int $id): array
    {
        $current = $this->db->table('auditoria')->where('id', $id)->first(['opcion_id', 'nombre_funcion', 'consecutivo']);
        if ($current === null) {
            return [];
        }
        $query = $this->withNames($this->db->table('auditoria as a'))->addSelect('a.modulo_id', 'a.opcion_id', 'a.detalle');
        if (HistorialRegistro::identifies((string) $current->consecutivo)) {
            $query->where('a.consecutivo', $current->consecutivo)
                ->where(static fn (Builder $either): Builder => $either
                    ->where('a.opcion_id', $current->opcion_id)
                    ->orWhereIn('a.nombre_funcion', FuncionRelacionada::familyOf((string) $current->nombre_funcion)));
        } else {
            $query->where('a.id', $id);
        }
        $rows = $query->orderBy('a.fecha')->orderBy('a.id')->get()->all();
        $users = $this->people(array_map(static fn (object $row): int => (int) $row->usuario_id, $rows));

        return array_map(static fn (object $row): OperacionRegistro => new OperacionRegistro(
            RegistroAuditoria::fromRow($row, $users[(int) $row->usuario_id] ?? null),
            DetalleAuditoria::fromJson((string) $row->detalle),
            (int) $row->modulo_id,
            (int) $row->opcion_id,
        ), $rows);
    }

    /**
     * Los módulos del filtro, sin el que ya no se usa.
     *
     * @return list<array{id: int, nombre: string}>
     */
    public function modules(): array
    {
        return array_map(
            static fn (object $row): array => ['id' => (int) $row->id_modulo, 'nombre' => NombreModulo::shown((string) $row->nombre)],
            $this->db->table('modulos')->where('nombre', '<>', self::RETIRED_MODULE)->orderBy('nombre')->get(['id_modulo', 'nombre'])->all(),
        );
    }

    public function moduleName(?int $moduleId): string
    {
        return $moduleId === null ? '' : NombreModulo::shown((string) $this->db->table('modulos')->where('id_modulo', $moduleId)->value('nombre'));
    }

    /**
     * Las funciones que tienen registros, en el módulo o en todos.
     *
     * @return list<string>
     */
    public function functions(?int $moduleId): array
    {
        return $this->db->table('auditoria')
            ->whereNotNull('nombre_funcion')
            ->where('nombre_funcion', '<>', '')
            ->when($moduleId !== null, static fn (Builder $query): Builder => $query->where('modulo_id', $moduleId))
            ->distinct()
            ->orderBy('nombre_funcion')
            ->pluck('nombre_funcion')
            ->all();
    }

    /**
     * Quienes hicieron las acciones, también si ya se eliminaron.
     *
     * @param  list<int>  $ids
     * @return array<int, User> por id
     */
    private function people(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        $users = $this->users->manyByLocalIds($ids);
        $missing = array_values(array_diff($ids, array_keys($users)));

        return $missing === [] ? $users : $users + $this->deleted->byLocalIds($missing);
    }

    private function matching(AuditoriaSearch $search): Builder
    {
        $query = $this->db->table('auditoria as a');
        // El rango va sobre la columna, sin DATE(), para que pueda usar un índice.
        if ($search->dateFrom !== '') {
            $query->where('a.fecha', '>=', $search->dateFrom);
        }
        if ($search->dateTo !== '') {
            $query->where('a.fecha', '<=', $search->dateTo.' 23:59:59');
        }
        if ($search->moduleId !== null) {
            $query->where('a.modulo_id', $search->moduleId);
        }
        if ($search->function !== '') {
            $query->where('a.nombre_funcion', $search->function);
        }
        if ($search->action === AuditoriaSearch::SIN_CLASIFICAR) {
            $query->where(static fn (Builder $either): Builder => $either->whereNull('a.accion')->orWhere('a.accion', ''));
        } elseif ($search->action !== '') {
            $query->where('a.accion', $search->action);
        }
        if ($search->user !== '') {
            $query->whereIn('a.usuario_id', $this->userIds($search->user));
        }
        if ($search->reference !== '') {
            $query->where('a.consecutivo', 'like', $search->reference);
        }
        // WEEKDAY() cuenta desde el lunes, que es 0.
        if ($search->weekday !== null) {
            $query->whereRaw('WEEKDAY(a.fecha) = ?', [$search->weekday - 1]);
        }
        if ($search->hour !== null) {
            $query->whereRaw('HOUR(a.fecha) = ?', [$search->hour]);
        }
        if ($search->userId !== null) {
            $query->where('a.usuario_id', $search->userId);
        }
        if ($search->hours !== []) {
            $query->whereIn(new Expression('HOUR(a.fecha)'), $search->hours);
        }

        return $query;
    }

    /**
     * El detalle no se trae en la lista, que puede pesar mucho: solo si hay.
     */
    private function withNames(Builder $query): Builder
    {
        return $query
            ->leftJoin('modulos as m', 'm.id_modulo', '=', 'a.modulo_id')
            ->leftJoin('opciones as o', 'o.id_opcion', '=', 'a.opcion_id')
            ->select(['a.id', 'm.nombre as modulo', 'o.nom_opcion as opcion', 'a.nombre_funcion', 'a.accion', 'a.usuario_id', 'a.consecutivo', 'a.fecha', 'a.ip'])
            ->selectRaw("a.detalle NOT IN ('', '[]') AS con_detalle");
    }

    /**
     * Los usuarios con registros cuyo nombre, documento o rol contiene el
     * texto, sin distinguir mayúsculas ni tildes.
     *
     * @return list<int>
     */
    private function userIds(string $text): array
    {
        if (isset($this->foundUserIds[$text])) {
            return $this->foundUserIds[$text];
        }
        $ids = array_map(intval(...), $this->db->table('auditoria')->distinct()->pluck('usuario_id')->all());
        $needle = self::folded($text);
        $found = array_filter(
            $this->people($ids),
            static fn (User $user): bool => array_any(
                [$user->displayName, $user->document, $user->roleName ?? ''],
                static fn (string $value): bool => str_contains(self::folded($value), $needle),
            ),
        );

        return $this->foundUserIds[$text] = array_keys($found);
    }

    /** Para comparar sin mayúsculas ni tildes, como la base de datos. */
    public static function folded(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }
}
