<?php

declare(strict_types=1);

namespace Modules\Mipg\Organizacion;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;

/**
 * The dependencies of the entity and who works in them, as AMS reads them
 * (api/organization.php) to know which archive files a person sees.
 */
final readonly class OrganizacionRepository
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * Every dependency, the inactive ones too: files keep hanging from them.
     *
     * @return list<array{code: int, name: string, is_active: bool}>
     */
    public function dependencies(): array
    {
        return $this->db->table('planacareas')->orderBy('codarea')->get(['codarea', 'nombrearea', 'estado'])
            ->map(fn (object $row): array => ['code' => (int) $row->codarea, 'name' => (string) $row->nombrearea, 'is_active' => (string) $row->estado === 'S'])
            ->all();
    }

    /**
     * Who holds an active position. Somebody with two positions is listed
     * once for each.
     *
     * @return list<array{identification_number: string, name: string, position: string, dependency_code: int}>
     */
    public function employees(): array
    {
        return $this->db->table('planestructura_terceros as p')
            ->join('terceros as t', 't.cedulanit', '=', 'p.cedulanit')
            ->join('planaccargos as c', 'c.codcargo', '=', 'p.codcargo')
            ->select('t.cedulanit', 'c.nombrecargo', 'c.dependencia')->selectRaw(TerceroRecord::nameSql('t').' AS nombre')
            ->where('p.estado', 'S')->where('t.estado', 'S')
            ->orderBy('nombre')->orderBy('c.codcargo')
            ->get()
            ->map(fn (object $row): array => [
                'identification_number' => (string) $row->cedulanit,
                'name' => trim((string) $row->nombre),
                'position' => (string) $row->nombrecargo,
                'dependency_code' => (int) $row->dependencia,
            ])
            ->all();
    }
}
