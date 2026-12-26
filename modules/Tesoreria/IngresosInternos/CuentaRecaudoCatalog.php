<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use Illuminate\Database\Connection;
use Modules\Tesoreria\RecaudoTransferencia\CuentaRecaudo;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaCatalog;

/**
 * Dónde se puede recaudar una liquidación: con situación de fondos, en una
 * cuenta bancaria o, si es de ingresos internos, en la caja; sin situación de
 * fondos, en un medio de pago. La caja es la cuenta de los parámetros de
 * tesorería: si no hay una, no se ofrece.
 *
 * El recaudo de ingresos internos guarda la cuenta contable (`cuentabanco` o
 * `cuentacaja`), también la de un medio de pago; el de transferencias guarda en
 * `ncuentaban` el número de la cuenta bancaria o el tercero del medio de pago.
 */
final readonly class CuentaRecaudoCatalog
{
    /** Los valores de `tesosinreciboscaja.recaudado`; un medio de pago se guarda como banco. */
    public const string BANK = 'banco';

    public const string CASH = 'caja';

    private RecaudoTransferenciaCatalog $shared;

    public function __construct(private Connection $db, private OrigenIngreso $origin = OrigenIngreso::Internos)
    {
        $this->shared = new RecaudoTransferenciaCatalog($db);
    }

    /**
     * Cada cuenta con el nombre de su cuenta contable: el del banco se repite
     * en todas las suyas.
     *
     * @return array{bancos: list<array<string, mixed>>, medios: list<array<string, mixed>>, caja: array<string, mixed>|null}
     */
    public function options(): array
    {
        $banks = $this->shared->bankAccounts();
        $mediums = $this->shared->paymentMediums();
        $codes = array_map(static fn (CuentaRecaudo $account): string => $account->account, [...$banks, ...$mediums]);
        $names = $this->db->table('cuentasnicsp')->whereIn('cuenta', array_values(array_unique($codes)))->pluck('nombre', 'cuenta');
        $toArray = static fn (CuentaRecaudo $account): array => $account->toArray() + ['account_name' => (string) ($names[$account->account] ?? ''), 'holder_name' => $account->name, 'type' => $account->type];

        return [
            'bancos' => array_map($toArray, $banks),
            'medios' => array_map($toArray, $mediums),
            'caja' => $this->cash()?->toArray(),
        ];
    }

    /**
     * La cuenta activa que se eligió.
     *
     * @throws InvalidRecaudo si no existe o no está activa
     */
    public function choose(NuevoRecaudo $collection, bool $inMedium): CuentaRecaudo
    {
        if ($inMedium) {
            $medium = ctype_digit($collection->account) ? $this->shared->paymentMedium((int) $collection->account) : null;

            return $medium ?? throw new InvalidRecaudo('El medio de pago no existe o no está activo.');
        }
        if ($collection->form === self::CASH) {
            return $this->cash() ?? throw new InvalidRecaudo('No hay una cuenta de caja en los parámetros de tesorería.');
        }

        return $this->shared->bankAccount($collection->account) ?? throw new InvalidRecaudo("La cuenta bancaria {$collection->account} no existe o no está activa.");
    }

    /**
     * La cuenta de un recaudo guardado (ver OrigenIngreso::collectionAccount()).
     * Si ya no está activa, su cuenta contable con el nombre del plan de
     * cuentas.
     *
     * @param  string  $voucherAccount  la cuenta que debitó su comprobante; vacía si no se sabe
     */
    public function stored(string $account, string $form, bool $inMedium, string $voucherAccount = ''): CuentaRecaudo
    {
        if ($this->origin === OrigenIngreso::Transferencia) {
            return $this->shared->collectedIn($account, $inMedium)
                ?? $this->inactive($account, $inMedium)
                ?? $this->byAccount($account, $inMedium)
                ?? $this->byAccount($voucherAccount, $inMedium)
                ?? new CuentaRecaudo($inMedium ? CuentaRecaudo::MEDIUM : CuentaRecaudo::BANK, $account, '', $voucherAccount, $this->accountName($voucherAccount));
        }
        $found = null;
        if ($inMedium) {
            foreach ($this->shared->paymentMediums() as $medium) {
                $found ??= $medium->account === $account ? $medium : null;
            }
        } elseif ($form !== self::CASH) {
            $found = $this->shared->bankAccount($account);
        }

        return $found ?? new CuentaRecaudo(
            $form === self::CASH ? self::CASH : CuentaRecaudo::BANK,
            '',
            '',
            $account,
            $this->accountName($account),
        );
    }

    /**
     * Por la cuenta contable: muchos recaudos de transferencias sin situación
     * de fondos no guardaron su medio de pago, y unos pocos guardaron la cuenta
     * contable en lugar del número. Se busca primero donde debió recaudarse.
     */
    private function byAccount(string $account, bool $inMedium): ?CuentaRecaudo
    {
        if ($account === '') {
            return null;
        }
        $medium = array_find($this->shared->paymentMediums(), static fn (CuentaRecaudo $medium): bool => $medium->account === $account);

        return $inMedium ? $medium ?? $this->shared->bankAccount($account) : $this->shared->bankAccount($account) ?? $medium;
    }

    private function accountName(string $account): string
    {
        return $account === '' ? '' : (string) $this->db->table('cuentasnicsp')->where('cuenta', $account)->value('nombre');
    }

    private function inactive(string $number, bool $inMedium): ?CuentaRecaudo
    {
        $row = $inMedium
            ? $this->db->table('tesomediodepago')->where('tercero', $number)->first(['id', 'nombre', 'cuentacontable', 'tercero'])
            : $this->db->table('tesobancosctas as b')->join('terceros as t', 't.cedulanit', '=', 'b.tercero')->where('b.ncuentaban', $number)->first(['b.ncuentaban', 'b.tercero', 'b.cuenta', 't.razonsocial']);
        if ($number === '' || $row === null) {
            return null;
        }

        return $inMedium ? CuentaRecaudo::fromMediumRow($row) : CuentaRecaudo::fromBankRow($row);
    }

    private function cash(): ?CuentaRecaudo
    {
        if ($this->origin === OrigenIngreso::Transferencia) {
            return null;
        }
        $row = $this->db->table('tesoparametros as p')
            ->join('cuentasnicsp as n', 'n.cuenta', '=', 'p.cuentacaja')
            ->where('n.estado', 'S')->where('p.cuentacaja', '<>', '')
            ->first(['p.cuentacaja', 'n.nombre']);

        return $row === null ? null : new CuentaRecaudo(self::CASH, '', '', (string) $row->cuentacaja, (string) $row->nombre);
    }
}
