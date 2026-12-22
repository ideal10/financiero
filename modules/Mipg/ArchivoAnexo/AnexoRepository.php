<?php

declare(strict_types=1);

namespace Modules\Mipg\ArchivoAnexo;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

/**
 * The kinds of attachment (`calanexos`). As in meci-buscaanexos.php, a row
 * without `estado` is not listed.
 */
final class AnexoRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @return list<array{code: string, name: string, active: bool}>
     */
    public function all(): array
    {
        return $this->query()->orderBy('id')->get()->map(fn (object $row): array => self::attachment($row))->all();
    }

    /**
     * @return array{code: string, name: string, active: bool}|null
     */
    public function find(string $code): ?array
    {
        $row = $this->query()->where('id', $code)->first();

        return $row === null ? null : self::attachment($row);
    }

    private function query(): Builder
    {
        return $this->db->table('calanexos')->select('id', 'nombre', 'estado')->where('estado', '<>', '');
    }

    /**
     * @return array{code: string, name: string, active: bool}
     */
    private static function attachment(object $row): array
    {
        return ['code' => (string) $row->id, 'name' => (string) $row->nombre, 'active' => (string) $row->estado === 'S'];
    }
}
