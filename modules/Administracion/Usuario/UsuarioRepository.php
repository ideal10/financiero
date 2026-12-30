<?php

declare(strict_types=1);

namespace Modules\Administracion\Usuario;

use App\Identity\Legacy\LegacyUserAccounts;
use App\Identity\User;
use App\Pagination;
use App\Search\SearchInput;
use Illuminate\Database\Connection;
use Modules\Administracion\Permiso\Permiso;
use Modules\Administracion\Permiso\PermisoCatalog;
use Modules\Administracion\Permiso\PermisosPerfil;

/**
 * Los usuarios como los muestran Buscar y la ficha.
 */
final readonly class UsuarioRepository
{
    public function __construct(private Connection $db, private LegacyUserAccounts $accounts)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  texto, perfil, estado (1 activos, 2 inactivos), pagina y por_pagina
     * @param  int  $viewerId  el administrador principal solo se ve él mismo
     * @return array{data: list<User>, total: int, estados: array<string, array{count: int}>, paginas: int}
     */
    public function search(array $input, int $viewerId): array
    {
        $filters = new SearchInput($input);
        $status = $filters->choice('estado', ['1' => 'Activos', '2' => 'Inactivos']);
        $query = fn (?bool $active) => $this->accounts->search($filters->text('texto'), $filters->number('perfil'), $viewerId === UsuarioRecorder::MAIN_ADMIN ? null : UsuarioRecorder::MAIN_ADMIN, $active);
        $counts = ['1' => $query(true)->count(), '2' => $query(false)->count()];
        $total = $status === '' ? array_sum($counts) : $counts[$status];
        $pagination = new Pagination($total, $filters->page(), $filters->perPage());

        return [
            'data' => $this->accounts->users($query($status === '' ? null : $status === '1')
                ->orderByDesc('u.id_usu')
                ->when($pagination->perPage !== null, static fn ($query) => $query->offset($pagination->offset())->limit($pagination->perPage))),
            'total' => $total,
            'estados' => array_map(static fn (int $count): array => ['count' => $count], $counts),
            'paginas' => $pagination->totalPages(),
        ];
    }

    /**
     * El anterior y el siguiente, para las flechas; null si no hay.
     *
     * @return array{anterior: int|null, siguiente: int|null}
     */
    public function neighbors(int $id, int $viewerId): array
    {
        $visible = fn () => $this->accounts->search('', null, $viewerId === UsuarioRecorder::MAIN_ADMIN ? null : UsuarioRecorder::MAIN_ADMIN);
        $previous = $visible()->where('u.id_usu', '<', $id)->max('u.id_usu');
        $next = $visible()->where('u.id_usu', '>', $id)->min('u.id_usu');

        return ['anterior' => $previous === null ? null : (int) $previous, 'siguiente' => $next === null ? null : (int) $next];
    }

    /**
     * Las opciones en que el usuario no tiene lo mismo que su perfil.
     *
     * @return list<array{id: int, modulo: string, seccion: string, opcion: string, perfil: string, usuario: string}>
     */
    public function individualPermissions(User $user): array
    {
        $catalog = new PermisoCatalog($this->db);
        $permissions = new PermisosPerfil($this->db, $catalog, $user->roleId);
        $ofProfile = $permissions->ofProfile();
        $options = $catalog->options();
        $differences = $permissions->differences($user->localId);

        return array_map(static fn (int $id, Permiso $own): array => [
            'id' => $id, ...$options[$id], 'perfil' => $ofProfile[$id]->label(), 'usuario' => $own->label(),
        ], array_keys($differences), $differences);
    }

    /**
     * Los documentos que firma, del catálogo Firmas pdf.
     *
     * @return list<array{id: int, documento: string, cargo: string, desde: string, hasta: string, vigente: bool}> primero las vigentes
     */
    public function signatures(int $userId, string $today): array
    {
        $rows = $this->db->table('adm_firma_det as det')->join('adm_firma as firma', 'firma.id', '=', 'det.firma_id')
            ->where('det.usuario', $userId)
            ->orderBy('firma.nombre')->orderByDesc('det.fecha_inicial')
            ->get(['det.id', 'firma.nombre', 'det.cargo', 'det.fecha_inicial', 'det.fecha_final', 'firma.estado'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'documento' => (string) $row->nombre,
                'cargo' => (string) $row->cargo,
                'desde' => (string) $row->fecha_inicial,
                'hasta' => (string) $row->fecha_final,
                'vigente' => (int) $row->estado === 1 && $row->fecha_inicial <= $today && $today <= $row->fecha_final,
            ])->all();
        usort($rows, static fn (array $a, array $b): int => $b['vigente'] <=> $a['vigente']);

        return $rows;
    }

    public function auditCount(int $userId): int
    {
        return $this->db->table('auditoria')->where('usuario_id', $userId)->count();
    }
}
