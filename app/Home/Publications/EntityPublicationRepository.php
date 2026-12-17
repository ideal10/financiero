<?php

declare(strict_types=1);

namespace App\Home\Publications;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The entity's own publications (`publicaciones`), written at Herramientas
 * MIPG › Procesos › Publicaciones.
 */
final class EntityPublicationRepository
{
    private const array COLUMNS = ['id', 'titulo', 'contenido', 'imagen', 'enlace', 'fecha_publicacion', 'fecha_fin', 'importancia', 'estado', 'creado_por'];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Published and within their dates on $today (Y-m-d), newest first.
     *
     * @return list<EntityPublication>
     */
    public function active(string $today): array
    {
        return $this->map($this->publications()
            ->where('estado', 'S')
            ->where('fecha_publicacion', '<=', $today)
            ->where(static fn (Builder $query): Builder => $query->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $today))
            ->orderByDesc('fecha_publicacion')
            ->orderByDesc('id'));
    }

    /**
     * All of them, newest first, for the management screen.
     *
     * @return list<EntityPublication>
     */
    public function all(): array
    {
        return $this->map($this->publications()->orderByDesc('fecha_publicacion')->orderByDesc('id'));
    }

    public function find(int $id): ?EntityPublication
    {
        $rows = $this->map($this->publications()->where('id', $id));

        return $rows[0] ?? null;
    }

    /**
     * @param  string  $userDocument  who creates it (the session's cedulausu)
     * @return int the new publication's id
     */
    public function create(PublicationDraft $draft, ?string $imagePath, string $userDocument): int
    {
        return (int) $this->db->table('publicaciones')->insertGetId([
            ...$this->values($draft, $imagePath),
            'creado_por' => $userDocument,
        ]);
    }

    public function update(int $id, PublicationDraft $draft, ?string $imagePath): void
    {
        $this->db->table('publicaciones')->where('id', $id)->update($this->values($draft, $imagePath));
    }

    public function delete(int $id): void
    {
        $this->db->table('publicaciones')->where('id', $id)->delete();
    }

    /**
     * How many publications use this editor image, by its address in their
     * content, apart from $exceptId.
     */
    public function countUsingImage(string $needle, int $exceptId): int
    {
        return $this->db->table('publicaciones')
            ->where('id', '<>', $exceptId)
            ->where('contenido', 'like', '%'.addcslashes($needle, '%_\\').'%')
            ->count();
    }

    private function publications(): Builder
    {
        return $this->db->table('publicaciones')->select(self::COLUMNS);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function values(PublicationDraft $draft, ?string $imagePath): array
    {
        return [
            'titulo' => $draft->title,
            'contenido' => $draft->content,
            'imagen' => $imagePath,
            'enlace' => $draft->link,
            'fecha_publicacion' => $draft->startsOn,
            'fecha_fin' => $draft->endsOn,
            'importancia' => $draft->importance->value,
            'estado' => $draft->published ? 'S' : 'N',
        ];
    }

    /**
     * @return list<EntityPublication>
     */
    private function map(Builder $query): array
    {
        return $query->get()
            ->map(static fn (object $row): EntityPublication => EntityPublication::fromRow((array) $row))
            ->all();
    }
}
