<?php

declare(strict_types=1);

namespace Modules\Mipg\Organizacion;

use Illuminate\Database\Connection;

/**
 * The dependencies of the entity and who works in them, as AMS reads them
 * (api/organization.php) to know which archive files a person sees.
 */
final readonly class OrganizacionRepository
{
    /** Names first, then the legal name, as AsignacionRepository shows them. */
    private const string PERSON_NAME = "CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, ''))";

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
            ->select('t.cedulanit', 'c.nombrecargo', 'c.dependencia')->selectRaw(self::PERSON_NAME.' AS nombre')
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
