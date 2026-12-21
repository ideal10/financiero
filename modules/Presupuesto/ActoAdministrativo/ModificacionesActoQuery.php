<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use Closure;
use mysqli;
use Throwable;

/**
 * Cuenta las modificaciones presupuestales (adiciones, reducciones y
 * traslados, en cualquier estado) que usan un acto administrativo, en todas
 * las bases que revisaba el legacy: las de la red de la entidad que entran
 * al reporte CUIPO (getBases()), más la base propia, que el legacy solo
 * revisaba cuando era miembro de la red.
 *
 * Se conserva del modelo legacy: también cuenta en las bases de las otras
 * entidades, por el id del acto, así que tampoco se puede anular un acto
 * cuyo id use una modificación de otra entidad.
 *
 * Diferencia deliberada: si una base no se puede abrir o leer, no se cae la
 * pantalla (el legacy fallaba con un error); se lanza
 * InvalidActoAdministrativo con el nombre de esas bases, y el acto no se
 * anula porque no se puede confirmar que ninguna modificación lo use.
 */
final readonly class ModificacionesActoQuery
{
    private const array TABLES = ['ccpet_adiciones', 'ccpet_reducciones', 'ccpet_traslados'];

    /**
     * @param  array<string, Closure(): mysqli>  $databases  nombre de la base => la abre
     */
    public function __construct(private array $databases)
    {
    }

    /**
     * @throws InvalidActoAdministrativo cuando alguna base no se pudo revisar
     */
    public function count(int $actId): int
    {
        $total = 0;
        $unreachable = [];
        foreach ($this->databases as $name => $open) {
            try {
                $con = $open();
                foreach (self::TABLES as $table) {
                    $total += (int) ($con->execute_query("SELECT COUNT(*) FROM {$table} WHERE id_acuerdo = ?", [$actId])->fetch_row()[0] ?? 0);
                }
            } catch (Throwable) {
                $unreachable[] = (string) $name;
            }
        }
        if ($unreachable !== []) {
            throw new InvalidActoAdministrativo('No se pudo revisar si el acto tiene modificaciones en '
                .(count($unreachable) === 1 ? 'la base ' : 'las bases ').implode(', ', $unreachable)
                .' de la red; intente de nuevo o consulte a soporte.');
        }

        return $total;
    }
}
