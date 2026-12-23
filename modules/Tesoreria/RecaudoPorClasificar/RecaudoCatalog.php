<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Query;
use mysqli;

/**
 * What the Recaudo por clasificar screen (teso-sinidentificar.php) looks
 * up: the next number, the income every line takes, the active cost
 * centers and the bank accounts of its picker
 * (cuentasbancarias-ventana02.php, all account types).
 */
final class RecaudoCatalog
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * El número del recaudo que se está guardando: el mayor `id_recaudo` de
     * cualquier movimiento más uno, como selconsecutivo(). Bloquea la tabla
     * hasta el final de la transacción, para que dos personas que guardan a la
     * vez no tomen el mismo.
     */
    public function nextNumber(): int
    {
        $rows = Query::select($this->connection, 'SELECT MAX(CONVERT(id_recaudo, SIGNED INTEGER)) AS number FROM tesosinidentificar FOR UPDATE');

        return (int) ($rows[0]['number'] ?? 0) + 1;
    }

    /**
     * Bloquea hasta el final de la transacción un recaudo que se va a cambiar.
     *
     * @return array{date: string} lo guardado
     *
     * @throws InvalidRecaudo si no existe, no está activo o ya se identificó
     */
    public function lockPending(int $number, string $notActive): array
    {
        $row = Query::select($this->connection, "SELECT fecha, estado FROM tesosinidentificar WHERE id_recaudo = ? AND tipo_mov = '201' LIMIT 1 FOR UPDATE", [$number])[0]
            ?? throw new InvalidRecaudo("El recaudo {$number} no existe.");
        if ($row['estado'] !== 'S') {
            throw new InvalidRecaudo($notActive);
        }
        // Hay recaudos viejos que siguen activos aunque ya se identificaron.
        $identification = Query::select($this->connection, "SELECT id FROM tesoidentificar WHERE idcomp = ? AND tipo_mov = '201' AND estado IN ('S', 'P') LIMIT 1", [$number])[0]['id'] ?? null;
        if ($identification !== null) {
            throw new InvalidRecaudo("El recaudo {$number} ya se identificó con el ingreso {$identification}: anule primero ese ingreso.");
        }

        return ['date' => (string) $row['fecha']];
    }

    /**
     * The income of every line: the one the administrator set for
     * unclassified collections (`dominios` INGRESOS_IDENTIFICAR), the last
     * row's when there are several, as the screen read it.
     *
     * @return array{code: string, name: string}|null
     */
    public function income(): ?array
    {
        $rows = Query::select($this->connection, "SELECT valor_inicial, descripcion_valor FROM dominios WHERE nombre_dominio = 'INGRESOS_IDENTIFICAR'");
        if ($rows === []) {
            return null;
        }
        $row = $rows[array_key_last($rows)];

        return ['code' => (string) $row['valor_inicial'], 'name' => (string) $row['descripcion_valor']];
    }

    /**
     * Los ingresos que puede llevar un recaudo, el primero para las líneas
     * nuevas: el de los recaudos por clasificar y, al editar, los que ya tenía
     * (la entidad pudo cambiar el suyo después).
     *
     * @return list<array{code: string, name: string}>
     */
    public function incomes(?int $number = null): array
    {
        $current = $this->income();
        $incomes = $current === null ? [] : [$current];
        $stored = $number === null ? [] : Query::select($this->connection, "SELECT DISTINCT ingreso FROM tesosinidentificar_det WHERE id_recaudo = ? AND tipo_mov = '201'", [$number]);
        foreach ($stored as $row) {
            if ((string) $row['ingreso'] !== ($current['code'] ?? null)) {
                $incomes[] = ['code' => (string) $row['ingreso'], 'name' => $this->incomeName((string) $row['ingreso'])];
            }
        }

        return $incomes;
    }

    /**
     * The name of an active income, as buscaingresoPorIdentificar() gave it
     * (blank when there is none).
     */
    public function incomeName(string $code): string
    {
        return (string) (Query::select($this->connection, "SELECT nombre FROM tesoingresos WHERE codigo = ? AND estado = 'S'", [$code])[0]['nombre'] ?? '');
    }

    /**
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(
            fn (array $row): array => ['code' => (string) $row['id_cc'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S'"),
        );
    }

    /**
     * The active bank accounts whose holder, holder name, account name or
     * number has $term, as the picker listed them.
     *
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        return array_map(
            fn (array $row): array => [
                'holder' => (string) $row['cedulanit'],
                'holder_name' => (string) $row['razonsocial'],
                'account_name' => (string) $row['nombre'],
                'account' => (string) $row['cuenta'],
                'number' => (string) $row['ncuentaban'],
                'type' => (string) $row['tipo'],
            ],
            Query::select(
                $this->connection,
                "SELECT TB1.razonsocial, TB3.nombre, TB2.cuenta, TB2.ncuentaban, TB2.tipo, TB1.cedulanit
                   FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
                  WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta
                    AND CONCAT_WS(' ', TB2.tercero, TB1.razonsocial, TB3.nombre, TB2.ncuentaban) LIKE ?
                  ORDER BY TB3.cuenta, TB1.cedulanit",
                ['%'.$term.'%'],
            ),
        );
    }

    /**
     * La cuenta bancaria activa de esa cuenta contable, o null si no la ofrece
     * el buscador.
     *
     * @return array{holder: string, account: string, number: string}|null
     */
    public function bankAccount(string $account): ?array
    {
        $row = Query::select(
            $this->connection,
            "SELECT TB1.cedulanit, TB2.cuenta, TB2.ncuentaban FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
              WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta AND TB2.cuenta = ? LIMIT 1",
            [$account],
        )[0] ?? null;

        return $row === null ? null : ['holder' => (string) $row['cedulanit'], 'account' => (string) $row['cuenta'], 'number' => (string) $row['ncuentaban']];
    }
}
