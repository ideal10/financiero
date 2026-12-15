<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Query;
use mysqli;

/**
 * The urgent publications each user acknowledged in the home page's
 * announcement (`publicaciones_entendidas`), which is not shown to them again.
 */
final class AcknowledgedPublicationRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The keys (Publication::key()) of the publications the user acknowledged.
     *
     * @return list<string>
     */
    public function keysFor(int $userId): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT origen, id_publicacion FROM publicaciones_entendidas WHERE id_usuario = ?',
            [$userId]
        );

        return array_map(static fn (array $row): string => $row['origen'].':'.$row['id_publicacion'], $rows);
    }

    /**
     * Notes the publications as acknowledged by the user. Keys that do not
     * name a publication are skipped; acknowledging one again changes nothing.
     *
     * @param  list<string>  $keys  Publication::key() values
     */
    public function acknowledge(int $userId, array $keys): void
    {
        foreach ($keys as $key) {
            $publication = self::parseKey($key);
            if ($publication === null) {
                continue;
            }
            Query::execute(
                $this->connection,
                'INSERT IGNORE INTO publicaciones_entendidas (id_usuario, origen, id_publicacion) VALUES (?, ?, ?)',
                [$userId, $publication['source']->value, $publication['id']]
            );
        }
    }

    /**
     * @return array{source: PublicationSource, id: int}|null
     */
    private static function parseKey(string $key): ?array
    {
        if (preg_match('/^([a-z]+):([1-9]\d{0,9})$/', $key, $match) !== 1) {
            return null;
        }
        $source = PublicationSource::tryFrom($match[1]);
        $id = (int) $match[2];

        return $source === null || $id > 2147483647 ? null : ['source' => $source, 'id' => $id];
    }
}
