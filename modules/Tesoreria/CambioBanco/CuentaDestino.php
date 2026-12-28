<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * Una cuenta bancaria activa de la entidad a la que puede pasar un documento.
 */
final readonly class CuentaDestino
{
    /**
     * @param  string  $holder  el NIT del banco
     * @param  string  $account  la cuenta contable
     * @param  string  $number  el número en el banco
     */
    public function __construct(
        public string $holder,
        public string $holderName,
        public string $account,
        public string $number,
    ) {
    }

    /**
     * @param  array{holder: string, holder_name: string, account: string, number: string}  $row  una de EgresoCatalog::bankAccounts()
     */
    public static function fromRow(array $row): self
    {
        return new self($row['holder'], $row['holder_name'], $row['account'], $row['number']);
    }
}
