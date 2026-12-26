<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CuentaBancaria;

use Illuminate\Database\Connection;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Las cuentas bancarias que ofrece la ventana de las páginas antiguas
 * (tesoreria/cuentas-bancarias/ventana), con las mismas reglas de las cinco que
 * reemplazó: cuentasbancarias-ventana01, 02, 03 y 05.php (activas y con cuenta
 * contable) y cuentasBancarias-ventana.php (todas, las de Servicios públicos).
 */
final class VentanaCuentas
{
    /** Lo que una página puede pedir de la cuenta escogida. */
    public const array FIELDS = ['number', 'holder', 'holder_name', 'account', 'account_name', 'type', 'balance'];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * Las activas. Para cheque ($type "C"), solo las corrientes, y se dice cuáles
     * tienen chequera activa; las otras ventanas las resaltaban. Para lo demás, si
     * alguna de las fuentes está amarrada a bancos, solo esos bancos.
     *
     * @param  list<string>  $sources
     * @return list<array{number: string, holder: string, holder_name: string, account: string, account_name: string, type: string, balance: float}>
     */
    public function active(string $type, array $sources = []): array
    {
        $isCheque = $type === 'C';
        $accounts = (new EgresoCatalog($this->db))->bankAccounts($isCheque ? FormaPago::CHEQUE : FormaPago::TRANSFER, $sources);
        if (! $isCheque) {
            return $accounts;
        }
        $withCheques = $this->db->table('tesochequeras')->where('estado', 'S')->get(['banco', 'cuentabancaria'])
            ->mapWithKeys(fn (object $row): array => [$row->banco.'|'.$row->cuentabancaria => true])
            ->all();

        return array_map(
            fn (array $account): array => isset($withCheques[$account['holder'].'|'.$account['number']]) ? ['type' => $account['type'].' · con chequera'] + $account : $account,
            $accounts,
        );
    }

    /**
     * Todas, también las inactivas y las que no tienen cuenta contable, sin saldo.
     *
     * @return list<array{number: string, holder: string, holder_name: string, account: string, account_name: string, type: string}>
     */
    public function all(): array
    {
        return $this->db->table('tesobancosctas as b')
            ->join('terceros as t', 't.cedulanit', '=', 'b.tercero')
            ->leftJoin('cuentasnicsp as c', 'c.cuenta', '=', 'b.cuenta')
            ->orderBy('b.cuenta')->orderBy('t.cedulanit')
            ->get(['b.ncuentaban', 't.cedulanit', 't.razonsocial', 'b.cuenta', 'c.nombre', 'b.tipo'])
            ->map(fn (object $row): array => [
                'number' => (string) $row->ncuentaban,
                'holder' => (string) $row->cedulanit,
                'holder_name' => (string) $row->razonsocial,
                'account' => (string) $row->cuenta,
                'account_name' => (string) $row->nombre,
                'type' => (string) $row->tipo,
            ])
            ->all();
    }

    /**
     * Qué campo de la página recibe qué dato de la cuenta; lo que no se conoce se descarta.
     *
     * @return array<string, string>
     */
    public static function fields(mixed $input): array
    {
        return is_array($input) ? array_filter($input, fn (mixed $field): bool => in_array($field, self::FIELDS, true)) : [];
    }

    /**
     * Las fuentes que la página manda separadas por comas.
     *
     * @return list<string>
     */
    public static function sources(string $input): array
    {
        return array_values(array_unique(array_filter(array_map(trim(...), explode(',', $input)), fn (string $source): bool => $source !== '')));
    }
}
