<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use App\Query;
use mysqli;

/**
 * Lo que Parámetros Tesorería dice de un recibo de caja que no recibe lo mismo
 * que se liquidó: a qué cuenta va lo que falta y hasta cuánto, y a qué ingreso o
 * cuenta va lo que sobra. Viven en `dominios`, cada uno en su nombre; el que no
 * se ha configurado está vacío y su opción no se puede usar.
 */
final readonly class AjustesRecibo
{
    public const string SHORT_ACCOUNT = 'RECIBO_MENOR_VALOR_CUENTA';

    public const string SHORT_LIMIT = 'RECIBO_MENOR_VALOR_TOPE';

    public const string EXCESS_INCOME = 'RECIBO_MAYOR_VALOR_INGRESO';

    public const string CREDIT_ACCOUNT = 'RECIBO_SALDO_FAVOR_CUENTA';

    /**
     * @param  string  $shortAccount  la cuenta contable del menor valor pagado
     * @param  float  $shortLimit  lo más que puede faltar en un recibo; 0 si no se ha definido
     * @param  string  $excessIncome  el ingreso (`tesoingresos`) del mayor valor pagado
     * @param  string  $creditAccount  la cuenta contable de los saldos a favor de contribuyentes
     */
    public function __construct(
        public string $shortAccount = '',
        public float $shortLimit = 0.0,
        public string $excessIncome = '',
        public string $creditAccount = '',
    ) {
    }

    public static function load(mysqli $connection): self
    {
        $names = [self::SHORT_ACCOUNT, self::SHORT_LIMIT, self::EXCESS_INCOME, self::CREDIT_ACCOUNT];
        $values = [];
        foreach (Query::select($connection, 'SELECT nombre_dominio, valor_inicial FROM dominios WHERE nombre_dominio IN (?, ?, ?, ?)', $names) as $row) {
            $values[(string) $row['nombre_dominio']] = trim((string) $row['valor_inicial']);
        }

        return new self($values[self::SHORT_ACCOUNT] ?? '', (float) ($values[self::SHORT_LIMIT] ?? 0), $values[self::EXCESS_INCOME] ?? '', $values[self::CREDIT_ACCOUNT] ?? '');
    }

    /**
     * @return array{short_account: string, short_limit: float, excess_income: string, credit_account: string}
     */
    public function toArray(): array
    {
        return [
            'short_account' => $this->shortAccount,
            'short_limit' => $this->shortLimit,
            'excess_income' => $this->excessIncome,
            'credit_account' => $this->creditAccount,
        ];
    }
}
