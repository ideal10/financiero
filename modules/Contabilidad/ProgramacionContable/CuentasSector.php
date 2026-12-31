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
 * Las cuentas de gasto de cada sector de inversión (`ccpet_cuentasectores`): con
 * ellas se buscan las cuentas débito de sus gastos. El orden importa: la nómina
 * (AprobarModel, funcionesnomima.inc) solo usa la primera.
 */
final readonly class CuentasSector
{
    private const string FUNCION = 'Cuentas de los sectores';

    /** Entre las cuentas de un sector, en Auditoría. */
    private const string SEPARADOR = ', ';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los sectores con sus cuentas, en el orden en que se escogieron.
     *
     * @return list<array{sector: string, nombre: string, cuentas: list<string>}>
     */
    public function sectores(): array
    {
        $cuentas = $this->db->table('ccpet_cuentasectores')->orderBy('id')->get()->groupBy(static fn (object $fila): string => 's'.$fila->id_sector);

        return $this->db->table('ccpetsectores')->where('version', $this->db->table('ccpetsectores')->max('version'))->orderBy('codigo')->get()
            ->map(static fn (object $fila): array => [
                'sector' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre),
                'cuentas' => $cuentas->get('s'.$fila->codigo)?->pluck('id_cuenta')->map(static fn (mixed $cuenta): string => (string) $cuenta)->all() ?? [],
            ])->all();
    }

    /**
     * Las que se pueden escoger: las de cuatro cifras del grupo 55 y las que ya use algún sector,
     * como la 5423 de Educación.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function cuentas(): array
    {
        return $this->db->table('cuentasnicsp')->where('cuenta', 'like', '55__')
            ->orWhereIn('cuenta', $this->db->table('ccpet_cuentasectores')->distinct()->pluck('id_cuenta')->all())->orderBy('cuenta')->get(['cuenta', 'nombre'])
            ->map(static fn (object $fila): array => ['codigo' => (string) $fila->cuenta, 'nombre' => trim((string) $fila->nombre)])->all();
    }

    /**
     * @param  array<string, mixed>  $entrada  filas, una lista en JSON de {sector, cuentas} con los que cambian; sin cuentas, se le quitan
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
                [$sector, $cuentas] = [$fila->texto('sector'), $fila->textos('cuentas')];
                if (! isset($antes[$sector])) {
                    throw new InvalidParametro("El sector {$sector} no existe.", 'filas');
                }
                if ($cuentas === $antes[$sector]['cuentas']) {
                    continue;
                }
                foreach (array_diff($cuentas, $validas, $antes[$sector]['cuentas']) as $cuenta) {
                    throw new InvalidParametro("La cuenta {$cuenta} no es una de cuatro cifras del grupo 55.", 'filas');
                }
                $this->db->table('ccpet_cuentasectores')->where('id_sector', $sector)->delete();
                foreach ($cuentas as $cuenta) {
                    $this->db->table('ccpet_cuentasectores')->insert(['id_sector' => $sector, 'id_cuenta' => $cuenta]);
                }
                $cambios[] = [$sector.' - '.$antes[$sector]['nombre'], implode(self::SEPARADOR, $antes[$sector]['cuentas']) ?: AuditDetail::EMPTY, implode(self::SEPARADOR, $cuentas) ?: AuditDetail::EMPTY];
            }
            if ($cambios === []) {
                return false;
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', new AuditDetail(['Sectores que cambiaron' => (string) count($cambios)], ['Sector', 'Antes', 'Después'], $cambios)));

            return true;
        });
    }
}
