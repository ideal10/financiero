<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use Illuminate\Database\Connection;

/**
 * Lee los actos administrativos (`ccpetacuerdos`, o
 * `plan_acuerdos` los de Planeación) por id, y los ids
 * anterior y siguiente, que la vista recorre con sus flechas (la pantalla
 * legacy recorría todos los ids en orden, sin importar estado ni vigencia).
 */
final readonly class ActoAdministrativoRepository
{
    public function __construct(private Connection $db, private OrigenActo $origen = OrigenActo::Presupuesto)
    {
    }

    public function find(int $id): ?ActoAdministrativo
    {
        $row = $this->db->table($this->origen->tabla())->where('id_acuerdo', $id)->first();

        return $row === null ? null : ActoAdministrativo::fromRow($row);
    }

    public function previousId(int $id): ?int
    {
        $previous = $this->db->table($this->origen->tabla())->where('id_acuerdo', '<', $id)->max('id_acuerdo');

        return $previous === null ? null : (int) $previous;
    }

    public function nextId(int $id): ?int
    {
        $next = $this->db->table($this->origen->tabla())->where('id_acuerdo', '>', $id)->min('id_acuerdo');

        return $next === null ? null : (int) $next;
    }

    /** El acto más reciente, que la vista abre cuando no recibe uno o el que recibe no existe. */
    public function lastId(): ?int
    {
        $last = $this->db->table($this->origen->tabla())->max('id_acuerdo');

        return $last === null ? null : (int) $last;
    }
}
