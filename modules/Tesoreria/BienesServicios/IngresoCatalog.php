<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use App\Query;
use mysqli;

/**
 * Lo que necesita el recaudo de bienes y servicios: los números siguientes, la
 * caja, las cuentas bancarias, la liquidación que cobra, el IVA de sus líneas y
 * las cuentas del concepto. Lee por mysqli, como la transacción que lo guarda.
 */
final class IngresoCatalog
{
    /** Las activas, con su banco (`terceros`) y su cuenta contable. */
    private const string BANK_ACCOUNTS = "SELECT t.razonsocial, n.nombre, b.cuenta, b.ncuentaban, b.tercero, b.tipo
           FROM tesobancosctas b JOIN terceros t ON t.cedulanit = b.tercero JOIN cuentasnicsp n ON n.cuenta = b.cuenta
          WHERE b.estado = 'S'";

    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * El número del recaudo siguiente: el mayor más uno.
     */
    public function nextNumber(): int
    {
        return $this->next('teso_ingreso_bienes_servicios', 'id_recibos');
    }

    /**
     * El id de la línea siguiente: el mayor más uno.
     */
    public function nextLineId(): int
    {
        return $this->next('teso_ingreso_bienes_servicios_det', 'id_det');
    }

    /**
     * La cuenta de caja de los parámetros de tesorería: la de la última fila.
     */
    public function cashAccount(): string
    {
        $rows = Query::select($this->connection, 'SELECT cuentacaja FROM tesoparametros');

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['cuentacaja'];
    }

    /**
     * Las cuentas bancarias activas, para escoger en cuál entró el dinero.
     *
     * @return list<array{key: string, number: string, name: string, account: string, account_name: string, holder: string, holder_name: string, type: string}>
     */
    public function activeBankAccounts(): array
    {
        return array_map(self::bankRow(...), Query::select($this->connection, self::BANK_ACCOUNTS.' ORDER BY n.cuenta, t.cedulanit'));
    }

    /**
     * La cuenta bancaria activa con esta cuenta contable, que es su llave.
     *
     * @return array{key: string, number: string, name: string, account: string, account_name: string, holder: string, holder_name: string, type: string}|null
     */
    public function activeBankAccount(string $account): ?array
    {
        $row = Query::select($this->connection, self::BANK_ACCOUNTS.' AND b.cuenta = ? LIMIT 1', [$account])[0] ?? null;

        return $row === null ? null : self::bankRow($row);
    }

    /**
     * Las cuentas activas cuyo documento o nombre del titular, nombre contable
     * o número tienen $term. La usa el Recibo de Caja (ReciboCajaCatalog).
     *
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(string $term = ''): array
    {
        return array_map(
            fn (array $row): array => [
                'holder' => (string) $row['tercero'],
                'holder_name' => (string) $row['razonsocial'],
                'account_name' => (string) $row['nombre'],
                'account' => (string) $row['cuenta'],
                'number' => (string) $row['ncuentaban'],
                'type' => (string) $row['tipo'],
            ],
            Query::select(
                $this->connection,
                "SELECT TB2.tercero, TB1.razonsocial, TB3.nombre, TB2.cuenta, TB2.ncuentaban, TB2.tipo
                   FROM terceros TB1, tesobancosctas TB2, cuentasnicsp TB3
                  WHERE TB2.tercero = TB1.cedulanit AND TB2.estado = 'S' AND TB3.cuenta = TB2.cuenta
                    AND CONCAT_WS(' ', TB2.tercero, TB1.razonsocial, TB3.nombre, TB2.ncuentaban) LIKE ?
                  ORDER BY TB3.cuenta, TB1.cedulanit",
                ['%'.$term.'%'],
            ),
        );
    }

    /**
     * La cuenta contable de la cuenta bancaria con este número: la primera si
     * varias lo comparten, activa o no. La usa el Recibo de Caja.
     */
    public function bankAccount(string $number): string
    {
        return (string) (Query::select($this->connection, 'SELECT cuenta FROM tesobancosctas WHERE ncuentaban = ?', [$number])[0]['cuenta'] ?? '');
    }

    /**
     * La caja de los parámetros de tesorería, o null si la entidad no tiene.
     *
     * @return array{key: string, number: string, name: string, account: string, account_name: string}|null
     */
    public function cash(): ?array
    {
        $account = $this->cashAccount();
        if ($account === '') {
            return null;
        }
        $name = (string) (Query::select($this->connection, 'SELECT nombre FROM cuentasnicsp WHERE cuenta = ? LIMIT 1', [$account])[0]['nombre'] ?? '');

        return ['key' => $account, 'number' => '', 'name' => $name !== '' ? $name : 'Caja', 'account' => $account, 'account_name' => $name];
    }

    /**
     * La liquidación con sus ingresos y sus retenciones, o null si no existe.
     */
    public function settlement(int $number): ?LiquidacionPorRecaudar
    {
        $header = Query::select(
            $this->connection,
            'SELECT concepto, fecha, tercero, estado, CAST(valortotal AS CHAR) AS valortotal FROM tesobienesservicios WHERE id_recaudo = ?',
            [(string) $number],
        )[0] ?? null;
        if ($header === null) {
            return null;
        }

        $lines = [];
        foreach (Query::select(
            $this->connection,
            'SELECT ingreso, CAST(valor AS CHAR) AS valor, cc, fuente, CAST(iva AS CHAR) AS iva FROM tesobienesservicios_det WHERE id_recaudo = ? ORDER BY id_det',
            [(string) $number],
        ) as $detail) {
            $name = Query::select($this->connection, "SELECT nombre FROM tesoingresos_ventas WHERE codigo = ? AND estado = 'S' ORDER BY codigo LIMIT 1", [(string) $detail['ingreso']])[0]['nombre'] ?? '';
            $lines[] = new IngresoLine(
                (string) $detail['ingreso'],
                (string) $name,
                (string) $detail['cc'],
                (string) $detail['fuente'],
                (float) $detail['valor'],
                (float) $detail['valor'] + (float) $detail['iva'],
                (float) $detail['iva'],
            );
        }

        $withholdings = [];
        $vatWithheld = 0.0;
        $generalWithheld = 0.0;
        foreach (Query::select($this->connection, 'SELECT id_retencion, porcentaje, CAST(valor AS CHAR) AS valor FROM tesobienesservicios_retenciones WHERE id_orden = ?', [(string) $number]) as $row) {
            $named = Query::select($this->connection, 'SELECT codigo, nombre, iva FROM tesoretenciones WHERE id = ? LIMIT 1', [(string) $row['id_retencion']])[0] ?? [];
            $value = (float) $row['valor'];
            $withholdings[] = new RetencionIngreso((string) ($named['codigo'] ?? $row['id_retencion']), (string) ($named['nombre'] ?? ''), (string) $row['porcentaje'], $value, RetencionIngreso::FROM_SETTLEMENT);
            if (($named['iva'] ?? null) === '1') {
                $vatWithheld += $value;
            } else {
                $generalWithheld += $value;
            }
        }

        $collection = Query::select($this->connection, "SELECT id_recibos FROM teso_ingreso_bienes_servicios WHERE id_recaudo = ? AND estado = 'S' ORDER BY id_recibos LIMIT 1", [(string) $number])[0]['id_recibos'] ?? null;
        $thirdParty = (string) $header['tercero'];

        return new LiquidacionPorRecaudar(
            $number,
            (string) $header['fecha'],
            (string) $header['concepto'],
            $thirdParty,
            (new LegacyNames($this->connection))->thirdParty($thirdParty),
            (string) $header['estado'],
            $collection === null ? null : (int) round((float) $collection),
            (float) $header['valortotal'],
            $lines,
            $withholdings,
            $vatWithheld,
            $generalWithheld,
        );
    }

    /**
     * Las retenciones agregadas, con el código y el nombre de la parametrización.
     *
     * @param  list<array{id: string, percentage: string, value: float}>  $chosen  ver NuevoIngreso::$withholdings
     * @return list<RetencionIngreso>
     *
     * @throws InvalidIngreso si una no existe, no está activa o está repetida
     */
    public function addedWithholdings(array $chosen): array
    {
        $available = $chosen === [] ? [] : array_column((new LiquidacionCatalog($this->connection))->withholdings(), null, 'id');
        $added = [];
        foreach ($chosen as $row) {
            $withholding = $available[$row['id']] ?? throw new InvalidIngreso('Una de las retenciones no existe o está inactiva.');
            // El nombre lleva el código, como lo guardaba la página vieja.
            $name = $withholding['code'].' - '.$withholding['name'];
            if (isset($added[$row['id']])) {
                throw new InvalidIngreso("La retención {$name} está repetida.");
            }
            $added[$row['id']] = new RetencionIngreso($withholding['code'], $name, $row['percentage'], $row['value'], RetencionIngreso::ADDED);
        }

        return array_values($added);
    }

    /**
     * El concepto contable con que se causa un ingreso.
     */
    public function accountingConcept(string $income): string
    {
        return (string) (Query::select($this->connection, 'SELECT concepto FROM tesoingresos_ventas_det WHERE codigo = ? LIMIT 1', [$income])[0]['concepto'] ?? '');
    }

    /**
     * La cuenta débito de la parametrización más antigua del concepto, anterior
     * a la fecha: así la tomaba la página vieja (ORDER BY fechainicial ASC).
     */
    public function oldestDebitAccount(string $date, string $costCenter, string $concept): string
    {
        return (string) (Query::select(
            $this->connection,
            "SELECT cuenta FROM conceptoscontables_det
              WHERE modulo = '4' AND tipo = 'C' AND fechainicial < ? AND cc = ? AND codigo = ? AND cuenta != '' AND debito = 'S'
              ORDER BY fechainicial ASC LIMIT 1",
            [$date, $costCenter, $concept],
        )[0]['cuenta'] ?? '');
    }

    /**
     * El IVA que se recauda. Las filas son de las líneas cuyo ingreso tiene
     * concepto de IVA (`conceptoscontables`, módulo 4, tipo IG) y cuyo IVA es
     * mayor que cero. El total deja fuera las líneas cuyo ingreso ya no tiene
     * concepto de IVA, aunque la liquidación lo haya cobrado, como la página vieja.
     *
     * @param  list<IngresoLine>  $lines
     * @return array{rows: list<array{code: string, name: string, percentage: string, value: float}>, total: float}
     */
    public function vat(array $lines): array
    {
        $rows = [];
        $total = 0.0;
        foreach ($lines as $line) {
            $code = (string) (Query::select($this->connection, 'SELECT concepto_iva FROM tesoingresos_ventas WHERE codigo = ? LIMIT 1', [$line->incomeCode])[0]['concepto_iva'] ?? '');
            if ($code === '') {
                continue;
            }
            $concept = Query::select(
                $this->connection,
                "SELECT porcentaje, nombre FROM conceptoscontables WHERE modulo = '4' AND tipo = 'IG' AND codigo = ? LIMIT 1",
                [$code],
            )[0] ?? [];
            $total += $line->vat;
            if ($line->vat > 0) {
                $rows[] = ['code' => $code, 'name' => (string) ($concept['nombre'] ?? ''), 'percentage' => (string) ($concept['porcentaje'] ?? ''), 'value' => $line->vat];
            }
        }

        return ['rows' => $rows, 'total' => $total];
    }

    private function next(string $table, string $column): int
    {
        $rows = Query::select($this->connection, "SELECT MAX(CONVERT({$column}, SIGNED INTEGER)) AS number FROM {$table}");

        return (int) ($rows[0]['number'] ?? 0) + 1;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{key: string, number: string, name: string, account: string, account_name: string}
     */
    private static function bankRow(array $row): array
    {
        return ['key' => (string) $row['cuenta'], 'number' => (string) $row['ncuentaban'], 'name' => (string) $row['razonsocial'], 'account' => (string) $row['cuenta'], 'account_name' => (string) $row['nombre'], 'holder' => (string) $row['tercero'], 'holder_name' => (string) $row['razonsocial'], 'type' => (string) $row['tipo']];
    }
}
