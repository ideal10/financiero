<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use App\Database;
use App\Providers\DatabaseServiceProvider;
use App\TenantNetwork;
use Illuminate\Container\Container;
use Illuminate\Database\Connection;
use Illuminate\Database\Connectors\ConnectionFactory;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Las bases de la red de las pantallas de presupuesto inicial (el resumen,
 * Diferencia entre fuentes y la liquidación).
 */
trait ConRedPresupuestal
{
    /**
     * Las bases de la red, como getBases() de la Diferencia entre fuentes
     * legacy (todos los miembros, o los que cumplen `$filtros`, los de
     * TenantNetwork::members()). Una red sin miembros deja solo la propia
     * (la legacy no sumaba gastos).
     *
     * @param  array{in_cuipo_report?: bool}  $filtros
     * @return list<SeccionRed>
     */
    private function secciones(array $filtros = []): array
    {
        $own = Database::connection();
        $secciones = [];
        foreach (TenantNetwork::members($filtros) as $member) {
            $secciones[] = new SeccionRed(
                (string) $member['codigo'],
                (string) $member['nombre'],
                $member['base'] === $own->getDatabaseName()
                    ? fn (): Connection => $own
                    : fn (): Connection => (new ConnectionFactory(Container::getInstance()))->make(
                        DatabaseServiceProvider::connectionConfig(Database::configFor($member['base'], $member['usuario'])),
                        'red_'.$member['base'],
                    ),
            );
        }

        return $secciones !== [] ? $secciones : [new SeccionRed((string) (configBasica()['id_sp'] ?? ''), 'Propia', fn (): Connection => $own)];
    }
}
