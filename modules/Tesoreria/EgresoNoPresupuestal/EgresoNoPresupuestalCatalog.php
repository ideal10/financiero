<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use App\Query;
use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\ParametrosContables;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;

/**
 * Lo que se ofrece para llenar un egreso no presupuestal y las cuentas con que
 * se contabiliza.
 *
 * Se conserva de la pantalla anterior, cada cosa con su prueba:
 * - se pagan las retenciones activas marcadas de terceros y los ingresos
 *   activos marcados de terceros;
 * - la cuenta de lo que se paga es la de crédito del concepto (donde quedó
 *   lo recaudado), y si no tiene, la de débito;
 * - si la retención o el ingreso tiene varias líneas, manda la última con
 *   cuenta; en un ingreso, solo las de su vigencia más nueva;
 * - una cuenta que no empiece por 1 a 5 no sirve.
 */
final class EgresoNoPresupuestalCatalog
{
    /** El tipo de los conceptos contables de los ingresos en `conceptoscontables_det`. */
    private const string INCOME_CONCEPT = 'C';

    private readonly RecaudoCatalog $catalog;

    private readonly CuentasConcepto $accounts;

    /** @var list<RetencionDefinicion>|null */
    private ?array $definitions = null;

    /** @var list<array{kind: string, code: string, name: string}>|null */
    private ?array $concepts = null;

    public function __construct(private readonly mysqli $connection)
    {
        $this->catalog = new RecaudoCatalog($connection);
        $this->accounts = CuentasConcepto::forMysqli($connection);
    }

    /**
     * Las retenciones y los ingresos de terceros que se pueden pagar.
     *
     * @return list<array{kind: string, code: string, name: string}>
     */
    public function concepts(): array
    {
        if ($this->concepts === null) {
            $this->concepts = [];
            foreach ($this->definitions() as $definition) {
                if ($definition->isActive() && $definition->isForThirdParties()) {
                    $this->concepts[] = ['kind' => EgresoLinea::WITHHOLDING, 'code' => $definition->code, 'name' => $definition->name];
                }
            }
            foreach (Query::select($this->connection, "SELECT codigo, nombre FROM tesoingresos WHERE estado = 'S' AND (terceros <> '' OR is_tercero = 1) ORDER BY codigo") as $row) {
                $this->concepts[] = ['kind' => EgresoLinea::INCOME, 'code' => (string) $row['codigo'], 'name' => (string) $row['nombre']];
            }
        }

        return $this->concepts;
    }

    /**
     * Las retenciones activas, para practicarlas al pagar. Una propia afecta
     * el presupuesto de ingresos (EgresoNoPresupuestalAfectacion).
     *
     * @return list<array{id: string, code: string, name: string, percentage: float, is_own: bool}>
     */
    public function withholdings(): array
    {
        return array_values(array_map(
            static fn (RetencionDefinicion $definition): array => ['id' => $definition->id, 'code' => $definition->code, 'name' => $definition->name, 'percentage' => $definition->value, 'is_own' => $definition->isOwn()],
            array_filter($this->definitions(), static fn (RetencionDefinicion $definition): bool => $definition->isActive()),
        ));
    }

    /**
     * La cuenta contable que descarga lo que se paga; '' si no está
     * parametrizada para ese centro de costo en esa fecha.
     *
     * @param  string  $kind  EgresoLinea::WITHHOLDING o INCOME
     * @param  string  $date  Y-m-d
     */
    public function conceptAccount(string $kind, string $code, string $costCenter, string $date): string
    {
        if ($kind === EgresoLinea::WITHHOLDING) {
            $type = CuentasConcepto::INCOME;
            $concepts = array_map(static fn ($line): string => $line->incomeConcept, $this->definition(static fn (RetencionDefinicion $definition): bool => $definition->code === $code)?->lines ?? []);
        } else {
            $type = self::INCOME_CONCEPT;
            $concepts = array_map(static fn (array $row): string => (string) $row['concepto'], Query::select(
                $this->connection,
                'SELECT concepto FROM tesoingresos_det WHERE codigo = ? AND vigencia = (SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = ?) ORDER BY id_det',
                [$code, $code],
            ));
        }
        foreach (array_reverse($concepts) as $concept) {
            $account = $this->accounts->find($type, $concept, $costCenter, $date, debit: false);
            if ($account !== '' && in_array($account[0], ['1', '2', '3', '4', '5'], true)) {
                return $account;
            }
        }

        return '';
    }

    /**
     * La parametrización de una retención que se practica; null si no existe.
     */
    public function withholding(string $id): ?RetencionDefinicion
    {
        return $this->definition(static fn (RetencionDefinicion $definition): bool => $definition->id === $id);
    }

    /** Revisa si una retención está bien parametrizada. */
    public function withholdingCheck(): RetencionParametrizacionCheck
    {
        return RetencionParametrizacionCheck::forMysqli($this->connection);
    }

    public function accounts(): CuentasConcepto
    {
        return $this->accounts;
    }

    /**
     * @return list<array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}>
     */
    public function bankAccounts(): array
    {
        return $this->catalog->bankAccounts();
    }

    /**
     * La cuenta bancaria activa con esa cuenta contable.
     *
     * @return array{holder: string, holder_name: string, account_name: string, account: string, number: string, type: string}|null
     */
    public function bankAccount(string $account): ?array
    {
        return array_column($this->bankAccounts(), null, 'account')[$account] ?? null;
    }

    /**
     * La cuenta contable de la caja (`tesoparametros.cuentacaja`); vacía si la
     * entidad no la ha configurado.
     */
    public function cashAccount(): string
    {
        return trim(ParametrosContables::load($this->connection)->cashAccount);
    }

    /**
     * Los medios de pago activos, para pagar sin situación de fondos.
     *
     * @return list<array{id: string, name: string, account: string}>
     */
    public function paymentMediums(): array
    {
        return array_map(
            static fn (array $row): array => ['id' => (string) $row['id'], 'name' => (string) $row['nombre'], 'account' => (string) $row['cuentacontable']],
            Query::select($this->connection, "SELECT id, nombre, cuentacontable FROM tesomediodepago WHERE estado = 'S' AND cuentacontable <> '' ORDER BY id"),
        );
    }

    /**
     * @return array{id: string, name: string, account: string}|null
     */
    public function paymentMedium(string $id): ?array
    {
        return array_column($this->paymentMediums(), null, 'id')[$id] ?? null;
    }

    /**
     * Los centros de costo activos de la entidad.
     *
     * @return list<array{code: string, name: string}>
     */
    public function costCenters(): array
    {
        return array_map(
            static fn (array $row): array => ['code' => (string) $row['id_cc'], 'name' => (string) $row['nombre']],
            Query::select($this->connection, "SELECT id_cc, nombre FROM centrocosto WHERE estado = 'S' AND entidad = 'S' ORDER BY id_cc"),
        );
    }

    /**
     * El nombre del tercero; '' si el documento no es de uno.
     */
    public function thirdPartyName(string $document): string
    {
        return Query::select($this->connection, 'SELECT 1 FROM terceros WHERE cedulanit = ? LIMIT 1', [$document]) === []
            ? ''
            : ((new LegacyNames($this->connection))->thirdParty($document) ?: $document);
    }

    /**
     * @param  callable(RetencionDefinicion): bool  $matches
     */
    private function definition(callable $matches): ?RetencionDefinicion
    {
        return array_find($this->definitions(), $matches);
    }

    /**
     * @return list<RetencionDefinicion>
     */
    private function definitions(): array
    {
        return $this->definitions ??= RetencionDefiniciones::forMysqli($this->connection)->all();
    }
}
