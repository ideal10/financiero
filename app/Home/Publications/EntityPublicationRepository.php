<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Query;
use mysqli;

/**
 * The entity's own publications (`publicaciones`), written at Herramientas
 * MIPG › Procesos › Publicaciones.
 */
final class EntityPublicationRepository
{
    private const string COLUMNS = 'id, titulo, contenido, imagen, enlace, fecha_publicacion, fecha_fin, importancia, estado, creado_por';

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * Published and within their dates on $today (Y-m-d), newest first.
     *
     * @return list<EntityPublication>
     */
    public function active(string $today): array
    {
        return $this->map(Query::select(
            $this->connection,
            'SELECT '.self::COLUMNS.' FROM publicaciones
              WHERE estado = \'S\' AND fecha_publicacion <= ? AND (fecha_fin IS NULL OR fecha_fin >= ?)
              ORDER BY fecha_publicacion DESC, id DESC',
            [$today, $today]
        ));
    }

    /**
     * All of them, newest first, for the management screen.
     *
     * @return list<EntityPublication>
     */
    public function all(): array
    {
        return $this->map(Query::select(
            $this->connection,
            'SELECT '.self::COLUMNS.' FROM publicaciones ORDER BY fecha_publicacion DESC, id DESC'
        ));
    }

    public function find(int $id): ?EntityPublication
    {
        $rows = $this->map(Query::select($this->connection, 'SELECT '.self::COLUMNS.' FROM publicaciones WHERE id = ?', [$id]));

        return $rows[0] ?? null;
    }

    /**
     * @param  string  $userDocument  who creates it (the session's cedulausu)
     * @return int the new publication's id
     */
    public function create(PublicationDraft $draft, ?string $imagePath, string $userDocument): int
    {
        Query::execute(
            $this->connection,
            'INSERT INTO publicaciones (titulo, contenido, imagen, enlace, fecha_publicacion, fecha_fin, importancia, estado, creado_por)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...$this->values($draft, $imagePath), $userDocument]
        );

        return (int) $this->connection->insert_id;
    }

    public function update(int $id, PublicationDraft $draft, ?string $imagePath): void
    {
        Query::execute(
            $this->connection,
            'UPDATE publicaciones SET titulo = ?, contenido = ?, imagen = ?, enlace = ?, fecha_publicacion = ?, fecha_fin = ?,
                    importancia = ?, estado = ?
              WHERE id = ?',
            [...$this->values($draft, $imagePath), $id]
        );
    }

    public function delete(int $id): void
    {
        Query::execute($this->connection, 'DELETE FROM publicaciones WHERE id = ?', [$id]);
    }

    /**
     * How many publications use this editor image, by its address in their
     * content, apart from $exceptId.
     */
    public function countUsingImage(string $needle, int $exceptId): int
    {
        $rows = Query::select(
            $this->connection,
            'SELECT COUNT(*) AS total FROM publicaciones WHERE id <> ? AND contenido LIKE ?',
            [$exceptId, '%'.addcslashes($needle, '%_\\').'%']
        );

        return (int) ($rows[0]['total'] ?? 0);
    }

    /**
     * @return list<scalar|null>
     */
    private function values(PublicationDraft $draft, ?string $imagePath): array
    {
        return [
            $draft->title,
            $draft->content,
            $imagePath,
            $draft->link,
            $draft->startsOn,
            $draft->endsOn,
            $draft->importance->value,
            $draft->published ? 'S' : 'N',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<EntityPublication>
     */
    private function map(array $rows): array
    {
        return array_map(EntityPublication::fromRow(...), $rows);
    }
}
