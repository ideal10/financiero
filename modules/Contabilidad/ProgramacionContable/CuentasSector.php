<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * La cuenta de gasto público social (55) de cada sector de inversión
 * (`ccpet_cuentasectores`): con ella se buscan las cuentas débito de sus gastos.
 */
final readonly class CuentasSector
{
    private const string FUNCION = 'Cuentas de los sectores';

    /** Entre las cuentas de un sector que tiene varias, de cuando se podía. */
    private const string SEPARADOR = ', ';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los sectores con su cuenta; vacía si no tiene.
     *
     * @return list<array{sector: string, nombre: string, cuenta: string}>
     */
    public function sectores(): array
    {
        $cuentas = $this->db->table('ccpet_cuentasectores')->orderBy('id')->get()->groupBy(static fn (object $fila): string => 's'.$fila->id_sector);

        return $this->db->table('ccpetsectores')->where('version', $this->db->table('ccpetsectores')->max('version'))->orderBy('codigo')->get()
            ->map(static fn (object $fila): array => [
                'sector' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'cuenta' => $cuentas->get('s'.$fila->codigo)?->pluck('id_cuenta')->implode(self::SEPARADOR) ?? '',
            ])->all();
    }

    /**
     * Las que se pueden escoger: las de cuatro cifras del grupo 55.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function cuentas(): array
    {
        return $this->db->table('cuentasnicsp')->where('cuenta', 'like', '55__')->orderBy('cuenta')->get(['cuenta', 'nombre'])
            ->map(static fn (object $fila): array => ['codigo' => (string) $fila->cuenta, 'nombre' => trim((string) $fila->nombre)])->all();
    }

    /**
     * @param  array<string, mixed>  $entrada  filas, una lista en JSON de {sector, cuenta} con los que cambian; sin cuenta, se le quita
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $entrada, AuditContext $auditoria): bool
    {
        $filas = (new EntradaParametro($entrada))->filas('filas');

        return $this->db->transaction(function () use ($filas, $auditoria): bool {
            $this->db->table('ccpet_cuentasectores')->lockForUpdate()->get(['id']);
            $antes = array_column($this->sectores(), null, 'sector');
            $validas = array_column($this->cuentas(), 'codigo');
            $cambios = [];
            foreach ($filas as $fila) {
                [$sector, $cuenta] = [$fila->texto('sector'), $fila->texto('cuenta')];
                if (! isset($antes[$sector])) {
                    throw new InvalidParametro("El sector {$sector} no existe.", 'filas');
                }
                if ($cuenta === $antes[$sector]['cuenta']) {
                    continue;
                }
                if ($cuenta !== '' && ! in_array($cuenta, $validas, true)) {
                    throw new InvalidParametro("La cuenta {$cuenta} no es una de cuatro cifras del grupo 55.", 'filas');
                }
                $this->db->table('ccpet_cuentasectores')->where('id_sector', $sector)->delete();
                if ($cuenta !== '') {
                    $this->db->table('ccpet_cuentasectores')->insert(['id_sector' => $sector, 'id_cuenta' => $cuenta]);
                }
                $cambios[] = [$sector.' - '.$antes[$sector]['nombre'], $antes[$sector]['cuenta'] ?: AuditDetail::EMPTY, $cuenta ?: AuditDetail::EMPTY];
            }
            if ($cambios === []) {
                return false;
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', new AuditDetail(['Sectores que cambiaron' => (string) count($cambios)], ['Sector', 'Antes', 'Después'], $cambios)));

            return true;
        });
    }
}
