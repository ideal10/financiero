<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use App\Query;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalCatalog;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use mysqli;

/**
 * Lo que se ofrece para llenar un pago de recaudo a terceros y los parámetros
 * con que se liquida.
 *
 * Como en la pantalla anterior, se pueden pagar todas las retenciones y los
 * ingresos activos; los que no están marcados de terceros van señalados.
 */
final class PagoTercerosCatalog
{
    private readonly EgresoNoPresupuestalCatalog $payments;

    /** @var array<string, RetencionDefinicion>|null por id */
    private ?array $definitions = null;

    /** @var array<string, array<string, mixed>>|null por código */
    private ?array $incomes = null;

    public function __construct(private readonly mysqli $connection)
    {
        $this->payments = new EgresoNoPresupuestalCatalog($connection);
    }

    /**
     * Las retenciones y los ingresos activos. Con más de un destino hay que
     * escoger cuál se paga. `scope` es el destino general de la retención, para
     * clasificarla cuando su detalle no lo dice (la mayoría de las viejas); no
     * cambia qué se paga.
     *
     * @return list<array{kind: string, movement: string, code: string, name: string, destinations: list<string>, scope: string, third_party: bool}>
     */
    public function concepts(): array
    {
        $concepts = [];
        $scopes = array_column(Query::select($this->connection, 'SELECT id, destino FROM tesoretenciones'), 'destino', 'id');
        foreach ($this->definitions() as $definition) {
            if ($definition->isActive()) {
                $concepts[] = ['kind' => ConceptoPago::WITHHOLDING, 'movement' => $definition->id, 'code' => $definition->code, 'name' => $definition->name, 'destinations' => $this->destinations($definition), 'scope' => self::knownDestination($scopes[$definition->id] ?? ''), 'third_party' => $definition->isForThirdParties()];
            }
        }
        foreach ($this->incomes() as $code => $row) {
            if ($row['estado'] === 'S') {
                $concepts[] = ['kind' => ConceptoPago::INCOME, 'movement' => (string) $code, 'code' => (string) $code, 'name' => (string) $row['nombre'], 'destinations' => self::incomeDestination($row), 'scope' => '', 'third_party' => (string) $row['is_tercero'] === '1'];
            }
        }
        usort($concepts, static fn (array $a, array $b): int => [$b['kind'], $b['third_party']] <=> [$a['kind'], $a['third_party']] ?: strnatcmp($a['code'], $b['code']));

        return $concepts;
    }

    /**
     * El concepto, activo o no; null si no existe.
     */
    public function concept(string $kind, string $movement, string $destination = ''): ?ConceptoPago
    {
        if ($kind === ConceptoPago::WITHHOLDING) {
            $definition = $this->withholding($movement);

            return $definition === null ? null : new ConceptoPago($kind, $movement, $definition->code, $definition->name, $destination);
        }
        $income = $kind === ConceptoPago::INCOME ? $this->incomes()[$movement] ?? null : null;

        return $income === null ? null : new ConceptoPago($kind, $movement, $movement, (string) $income['nombre'], $destination);
    }

    public function isActive(ConceptoPago $concept): bool
    {
        return $concept->kind === ConceptoPago::WITHHOLDING
            ? $this->withholding($concept->movement)?->isActive() ?? false
            : ($this->incomes()[$concept->movement]['estado'] ?? '') === 'S';
    }

    public function withholding(string $id): ?RetencionDefinicion
    {
        return $this->definitions()[$id] ?? null;
    }

    /**
     * Los destinos entre los que se reparte la retención. Una simple se paga
     * completa: solo dice el suyo.
     *
     * @return list<string>
     */
    public function destinations(RetencionDefinicion $definition): array
    {
        $found = array_values(array_unique(array_filter(
            array_map(static fn (RetencionDefinicionLinea $line): string => $line->destination, $definition->lines),
            static fn (string $destination): bool => isset(ConceptoPago::DESTINATIONS[$destination]),
        )));

        return $definition->type === 'C' || count($found) === 1 ? $found : [];
    }

    /**
     * Los conceptos contables del ingreso con su porcentaje, los de su vigencia
     * más nueva.
     *
     * @return list<array{concept: string, percentage: float}>
     */
    public function incomeParts(string $code): array
    {
        return array_map(static fn (array $row): array => ['concept' => (string) $row['concepto'], 'percentage' => (float) $row['porcentaje']], Query::select(
            $this->connection,
            'SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
            [$code, $code],
        ));
    }

    /**
     * Si las retenciones se causan en la orden de pago y no al girar.
     */
    public function causesInOrder(): bool
    {
        return ParametrosContables::paysThroughPayables($this->connection);
    }

    /**
     * El id de la retención que descuenta la nómina; '' si no hay.
     */
    public function payrollWithholding(): string
    {
        $id = Query::select($this->connection, 'SELECT retencion FROM humparametrosliquida LIMIT 1')[0]['retencion'] ?? null;

        return is_numeric($id) && (int) $id > 0 ? (string) (int) $id : '';
    }

    /**
     * El centro de costo de los documentos que no lo dicen: el primero.
     */
    public function defaultCostCenter(): string
    {
        return (string) (Query::select($this->connection, "SELECT id_cc FROM centrocosto WHERE estado = 'S' ORDER BY id_cc LIMIT 1")[0]['id_cc'] ?? '01');
    }

    /**
     * La cuenta del ajuste a miles (`dominios` CUENTA_MILES); '' si falta.
     */
    public function thousandsAccount(): string
    {
        return trim((string) (Query::select($this->connection, "SELECT valor_inicial FROM dominios WHERE nombre_dominio = 'CUENTA_MILES' LIMIT 1")[0]['valor_inicial'] ?? ''));
    }

    /**
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(): array
    {
        return $this->payments->bankAccounts();
    }

    /**
     * La cuenta bancaria activa con esa cuenta contable.
     *
     * @return array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}|null
     */
    public function bankAccount(string $account): ?array
    {
        return $this->payments->bankAccount($account);
    }

    /**
     * La cuenta contable de la caja; '' si la entidad no la ha configurado.
     */
    public function cashAccount(): string
    {
        return $this->payments->cashAccount();
    }

    /**
     * El nombre del tercero; '' si el documento no es de uno.
     */
    public function thirdPartyName(string $document): string
    {
        return $this->payments->thirdPartyName($document);
    }

    /**
     * @param  array<string, mixed>  $income
     * @return list<string>
     */
    private static function incomeDestination(array $income): array
    {
        return isset(ConceptoPago::DESTINATIONS[$income['terceros']]) ? [(string) $income['terceros']] : [];
    }

    private static function knownDestination(mixed $destination): string
    {
        return isset(ConceptoPago::DESTINATIONS[(string) $destination]) ? (string) $destination : '';
    }

    /**
     * @return array<string, RetencionDefinicion>
     */
    private function definitions(): array
    {
        return $this->definitions ??= array_column(RetencionDefiniciones::forMysqli($this->connection)->all(), null, 'id');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function incomes(): array
    {
        return $this->incomes ??= array_column(Query::select($this->connection, 'SELECT codigo, nombre, estado, terceros, is_tercero FROM tesoingresos ORDER BY codigo'), null, 'codigo');
    }
}
