<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Query;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use mysqli;

/**
 * Lo que un traslado consulta de una entidad, la propia o la de destino: sus
 * cuentas bancarias y centros de costo activos, la cuenta de traslados, las
 * cuentas de patrimonio y los SSF pendientes de devolver.
 */
final class TrasladoCatalog
{
    private readonly RecaudoCatalog $catalog;

    public function __construct(private readonly mysqli $connection)
    {
        $this->catalog = new RecaudoCatalog($connection);
    }

    /**
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(): array
    {
        return $this->catalog->bankAccounts();
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return $this->catalog->costCenters();
    }

    /**
     * La contrapartida de los traslados entre entidades
     * (`tesoparametros.cuentatraslado`): la del último registro activo, como
     * Reflejar traslados bancarios. Vacía si no se ha configurado.
     */
    public function transferAccount(): string
    {
        $rows = Query::select($this->connection, "SELECT cuentatraslado FROM tesoparametros WHERE estado = 'S'");

        return $rows === [] ? '' : trim((string) $rows[array_key_last($rows)]['cuentatraslado']);
    }

    /**
     * La cuenta de patrimonio de un centro de costo; vacía si no la tiene.
     */
    public function equityAccount(string $costCenter): string
    {
        return trim((string) (Query::select($this->connection, 'SELECT cuenta_patrimonio FROM centrocosto WHERE id_cc = ?', [$costCenter])[0]['cuenta_patrimonio'] ?? ''));
    }

    /**
     * Los traslados SSF activos que ningún otro activo ha devuelto, del más
     * nuevo al más viejo. Al editar uno que devuelve, también el que ya devolvía.
     *
     * @param  int|null  $returnedBy  el traslado que se edita
     * @return list<array{number: int, date: string, concept: string, transaction: string, origin_cost_center: string, origin_number: string, destination_cost_center: string, destination_number: string, value: float}>
     */
    public function pendingReturns(?int $returnedBy = null): array
    {
        return array_map(static fn (array $row): array => [
            'number' => (int) $row['id_trasladocab'],
            'date' => (string) $row['fecha'],
            'concept' => (string) $row['concepto'],
            'transaction' => (string) $row['ntransaccion'],
            'origin_cost_center' => (string) $row['cco'],
            'origin_number' => (string) $row['ncuentaban1'],
            'destination_cost_center' => (string) $row['ccd'],
            'destination_number' => (string) $row['ncuentaban2'],
            'value' => (float) $row['valor'],
        ], Query::select(
            $this->connection,
            "SELECT d.id_trasladocab, c.fecha, c.concepto, d.ntransaccion, d.cco, d.ncuentaban1, d.ccd, d.ncuentaban2, d.valor
               FROM tesotraslados d
               JOIN tesotraslados_cab c ON c.id_consignacion = d.id_trasladocab AND c.medio_pago = '201' AND c.estado = 'S'
              WHERE d.tipo_pago = 'SSF'
                AND NOT EXISTS (SELECT 1 FROM tesotraslados r
                                  JOIN tesotraslados_cab rc ON rc.id_consignacion = r.id_trasladocab AND rc.medio_pago = '201' AND rc.estado = 'S'
                                 WHERE r.trasladoSSF = 'S' AND r.idSSF = d.id_trasladocab AND r.id_trasladocab <> ?)
              ORDER BY d.id_trasladocab DESC, d.id_traslado",
            [$returnedBy ?? 0],
        ));
    }

    /**
     * El traslado activo que devolvió ese SSF, o null.
     */
    public function returnedBy(int $number): ?int
    {
        $row = Query::select(
            $this->connection,
            "SELECT r.id_trasladocab FROM tesotraslados r
               JOIN tesotraslados_cab rc ON rc.id_consignacion = r.id_trasladocab AND rc.medio_pago = '201' AND rc.estado = 'S'
              WHERE r.trasladoSSF = 'S' AND r.idSSF = ? ORDER BY r.id_trasladocab LIMIT 1",
            [$number],
        )[0] ?? null;

        return $row === null ? null : (int) $row['id_trasladocab'];
    }
}
