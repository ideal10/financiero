<?php

declare(strict_types=1);

namespace Modules\Administracion\Firma;

use App\Identity\Legacy\LegacyUserAccounts;
use App\Identity\User;
use App\Pagination;
use App\Search\SearchInput;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Administracion\NombreModulo;
use Modules\Administracion\Usuario\UsuarioRecorder;

/**
 * El catálogo Firmas pdf (`adm_firma`, con sus firmantes en `adm_firma_det`):
 * los documentos que se imprimen firmados y quién los firma.
 */
final readonly class FirmaRepository
{
    public function __construct(private Connection $db, private LegacyUserAccounts $accounts)
    {
    }

    /**
     * El código encuentra los que empiezan por él y el texto está en cualquier
     * parte del nombre del documento.
     *
     * @param  array<array-key, mixed>  $input  codigo, texto, modulo (su número), pagina y por_pagina
     * @return array{data: list<array{id: int, nombre: string, modulo: string, activo: bool}>, total: int, estados: object, paginas: int}
     */
    public function search(array $input): array
    {
        $filters = new SearchInput($input);
        $like = static fn (string $text): string => addcslashes($text, '%_\\').'%';
        $query = $this->db->table('adm_firma as cab')->join('modulos as mo', 'mo.id_modulo', '=', 'cab.modulo_id')
            ->when($filters->text('codigo') !== '', static fn (Builder $query): Builder => $query->where('cab.id', 'like', $like($filters->text('codigo'))))
            ->when($filters->text('texto') !== '', static fn (Builder $query): Builder => $query->where('cab.nombre', 'like', '%'.$like($filters->text('texto'))))
            // El módulo Administración es el 0.
            ->when($filters->text('modulo') !== '', static fn (Builder $query): Builder => $query->where('cab.modulo_id', (int) $filters->text('modulo')));
        $pagination = new Pagination($query->count(), $filters->page(), $filters->perPage());

        return [
            'data' => $query->orderByDesc('cab.id')
                ->when($pagination->perPage !== null, static fn (Builder $query): Builder => $query->offset($pagination->offset())->limit($pagination->perPage))
                ->get(['cab.id', 'cab.nombre', 'cab.estado', 'mo.nombre as modulo'])
                ->map(static fn (object $row): array => ['id' => (int) $row->id, 'nombre' => (string) $row->nombre, 'modulo' => NombreModulo::shown((string) $row->modulo), 'activo' => (int) $row->estado === 1])->all(),
            'total' => $pagination->total,
            'estados' => (object) [],
            'paginas' => $pagination->totalPages(),
        ];
    }

    /**
     * @return array{nombre: string, modulo: string, fecha: string, estado: string, firmantes: list<array{usuario: int, nombre: string, documento: string, cargo: string, desde: string, hasta: string, orden: string}>}|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table('adm_firma')->where('id', $id)->first();

        return $row === null ? null : [
            'nombre' => (string) $row->nombre,
            'modulo' => (string) $row->modulo_id,
            'fecha' => (string) $row->fecha,
            'estado' => (int) $row->estado === 1 ? '1' : '2',
            'firmantes' => $this->signers($id),
        ];
    }

    /**
     * Los firmantes, sin los de usuarios que ya no existen: tampoco salen en los PDF.
     *
     * @return list<array{usuario: int, nombre: string, documento: string, cargo: string, desde: string, hasta: string, orden: string}>
     */
    public function signers(int $id): array
    {
        [$rows, $users] = $this->signerRows($id);

        return array_map(static fn (array $row): array => [
            'usuario' => $row['usuario'],
            'nombre' => $users[$row['usuario']]->displayName,
            'documento' => $users[$row['usuario']]->document,
            ...$row,
        ], array_values(array_filter($rows, static fn (array $row): bool => isset($users[$row['usuario']]))));
    }

    /**
     * Los que signers() no trae.
     *
     * @return list<array{usuario: int, cargo: string, desde: string, hasta: string, orden: string}>
     */
    public function signersWithoutUser(int $id): array
    {
        [$rows, $users] = $this->signerRows($id);

        return array_values(array_filter($rows, static fn (array $row): bool => ! isset($users[$row['usuario']])));
    }

    /**
     * Los módulos por los que se puede buscar: los activos y los que ya tienen documentos.
     *
     * @return list<array{value: string, label: string}>
     */
    public function searchableModules(): array
    {
        return self::moduleOptions($this->db->table('modulos')
            ->where('estado', '1')->orWhereIn('id_modulo', $this->db->table('adm_firma')->select('modulo_id')));
    }

    /**
     * Los módulos activos, y el del documento aunque ya no lo esté.
     *
     * @return list<array{value: string, label: string}>
     */
    public function modules(?int $ownId = null): array
    {
        return self::moduleOptions($this->db->table('modulos')->where('estado', '1')
            ->when($ownId !== null, static fn (Builder $query): Builder => $query->orWhere('id_modulo', $ownId)));
    }

    /**
     * Los usuarios activos que se pueden escoger como firmantes, con el cargo
     * que tienen en Planeación.
     *
     * @param  array<array-key, mixed>  $input  search, limite_pagina y pagina_actual
     * @return array{data: list<array{id: int, nombre: string, documento: string, cargo: string}>, total_records: int, total_pages: int}
     */
    public function candidates(array $input, int $viewerId): array
    {
        $filters = new SearchInput(['texto' => $input['search'] ?? '', 'pagina' => $input['pagina_actual'] ?? '', 'por_pagina' => $input['limite_pagina'] ?? '']);
        $query = $this->accounts->search($filters->text('texto'), null, $viewerId === UsuarioRecorder::MAIN_ADMIN ? null : UsuarioRecorder::MAIN_ADMIN, true);
        $pagination = new Pagination($query->count(), $filters->page(), $filters->perPage());
        $users = $this->accounts->users($query->orderByDesc('u.id_usu')
            ->when($pagination->perPage !== null, static fn (Builder $query): Builder => $query->offset($pagination->offset())->limit($pagination->perPage)));
        $roles = $this->db->table('planestructura_terceros as pt')->join('planaccargos as c', 'c.codcargo', '=', 'pt.codcargo')
            ->whereIn('pt.cedulanit', array_map(static fn (User $user): string => $user->document, $users))
            ->pluck('c.nombrecargo', 'pt.cedulanit');

        return [
            'data' => array_map(static fn (User $user): array => ['id' => $user->localId, 'nombre' => $user->displayName, 'documento' => $user->document, 'cargo' => (string) ($roles[$user->document] ?? '')], $users),
            'total_records' => $pagination->total,
            'total_pages' => $pagination->totalPages(),
        ];
    }

    /**
     * @return int el último documento, o 0 si no hay
     */
    public function lastId(): int
    {
        return (int) $this->db->table('adm_firma')->max('id');
    }

    /**
     * El anterior y el siguiente, para las flechas; null si no hay.
     *
     * @return array{anterior: int|null, siguiente: int|null}
     */
    public function neighbors(int $id): array
    {
        $previous = $this->db->table('adm_firma')->where('id', '<', $id)->max('id');
        $next = $this->db->table('adm_firma')->where('id', '>', $id)->min('id');

        return ['anterior' => $previous === null ? null : (int) $previous, 'siguiente' => $next === null ? null : (int) $next];
    }

    /**
     * @return array{list<array{usuario: int, cargo: string, desde: string, hasta: string, orden: string}>, array<int, User>} todas las filas y los usuarios que todavía existen
     */
    private function signerRows(int $id): array
    {
        $rows = $this->db->table('adm_firma_det')->where('firma_id', $id)->orderBy('id')->get()
            ->map(static fn (object $row): array => ['usuario' => (int) $row->usuario, 'cargo' => (string) $row->cargo, 'desde' => (string) $row->fecha_inicial, 'hasta' => (string) $row->fecha_final, 'orden' => (string) $row->orden])->all();
        $users = $this->accounts->users($this->accounts->search('', null, null)->whereIn('u.id_usu', array_column($rows, 'usuario')));

        return [$rows, array_column($users, null, 'localId')];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function moduleOptions(Builder $query): array
    {
        return $query->orderBy('nombre')->get(['id_modulo', 'nombre'])
            ->map(static fn (object $row): array => ['value' => (string) $row->id_modulo, 'label' => NombreModulo::shown((string) $row->nombre)])->all();
    }
}
