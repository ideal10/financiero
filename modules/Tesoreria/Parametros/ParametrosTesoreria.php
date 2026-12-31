<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Parametros;

use JsonException;

/**
 * The treasury settings of Parametrización > Parámetros Tesorería: the
 * treasurer, where
 * withholdings are posted, the transfer, thousands-rounding and bridge
 * accounts, and the cash boxes.
 *
 * They live in the one-row `tesoparametros` table (the thousands account in
 * `dominios` CUENTA_MILES, the transfer account in both) and in
 * `teso_cajas`. The property tax and industry and commerce settings the
 * legacy screen also edited are no longer shown, and saving leaves their
 * columns as they are.
 *
 * También, lo que se hace cuando un recibo de caja recibe más o menos de lo
 * liquidado (AjustesRecibo).
 */
final readonly class ParametrosTesoreria
{
    /** `conta_pago`: withholdings are posted with the accounts payable. */
    public const string WITHHOLDINGS_IN_PAYABLES = '1';

    /** `conta_pago`: withholdings are posted with the disbursements. */
    public const string WITHHOLDINGS_IN_DISBURSEMENTS = '2';

    private const int NAME_LENGTH = 100;

    /**
     * @param  string  $treasurer  the treasurer's document (`cc_terorero`)
     * @param  string  $treasurerName  the treasurer's name (`nombreteso`)
     * @param  string  $withholdingsPostedIn  `conta_pago`: one of the WITHHOLDINGS_* constants, or '' when not set
     * @param  list<Caja>  $cashBoxes
     * @param  AjustesRecibo  $receiptAdjustments  qué hacer con el mayor y el menor valor pagado
     */
    public function __construct(
        public string $treasurer,
        public string $treasurerName,
        public string $withholdingsPostedIn,
        public string $transferAccount,
        public string $thousandsAccount,
        public string $bridgeAccount,
        public array $cashBoxes,
        public AjustesRecibo $receiptAdjustments = new AjustesRecibo(),
    ) {
    }

    /**
     * The settings as the screen posts them: treasurer, withholdings_posted_in,
     * transfer_account, thousands_account, bridge_account and cash_boxes (a
     * JSON list of {id, name, account, is_primary, is_active}), y los de
     * AjustesRecibo::toArray(), el tope como número sin comas. The treasurer's
     * name is left empty: it is read from `terceros` when saving.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidParametrosTesoreria
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $withholdingsPostedIn = $text('withholdings_posted_in');
        if (! in_array($withholdingsPostedIn, ['', self::WITHHOLDINGS_IN_PAYABLES, self::WITHHOLDINGS_IN_DISBURSEMENTS], true)) {
            throw new InvalidParametrosTesoreria('Seleccione dónde se contabilizan las retenciones.');
        }

        $settings = new self(
            $text('treasurer'),
            '',
            $withholdingsPostedIn,
            $text('transfer_account'),
            $text('thousands_account'),
            $text('bridge_account'),
            self::cashBoxesFromJson($text('cash_boxes')),
            new AjustesRecibo($text('short_account'), self::shortLimit($text('short_limit')), $text('excess_income'), $text('credit_account')),
        );
        if (($settings->receiptAdjustments->shortAccount === '') !== ($settings->receiptAdjustments->shortLimit <= 0)) {
            throw new InvalidParametrosTesoreria('Para recibir menor valor pagado hacen falta la cuenta y el tope: complete los dos o deje los dos vacíos.');
        }
        $settings->validateCashBoxes();

        return $settings;
    }

    public function withTreasurerName(string $treasurerName): self
    {
        return new self(
            $this->treasurer,
            $treasurerName,
            $this->withholdingsPostedIn,
            $this->transferAccount,
            $this->thousandsAccount,
            $this->bridgeAccount,
            $this->cashBoxes,
            $this->receiptAdjustments,
        );
    }

    /**
     * The active box marked as primary, or null when there are no boxes.
     */
    public function primaryCashBox(): ?Caja
    {
        foreach ($this->cashBoxes as $cashBox) {
            if ($cashBox->isPrimary) {
                return $cashBox;
            }
        }

        return null;
    }

    /**
     * @return array{treasurer: string, treasurer_name: string, withholdings_posted_in: string, transfer_account: string, thousands_account: string, bridge_account: string, short_account: string, short_limit: float, excess_income: string, credit_account: string, cash_boxes: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'treasurer' => $this->treasurer,
            'treasurer_name' => $this->treasurerName,
            'withholdings_posted_in' => $this->withholdingsPostedIn,
            'transfer_account' => $this->transferAccount,
            'thousands_account' => $this->thousandsAccount,
            'bridge_account' => $this->bridgeAccount,
            ...$this->receiptAdjustments->toArray(),
            'cash_boxes' => array_map(fn (Caja $cashBox): array => $cashBox->toArray(), $this->cashBoxes),
        ];
    }

    /**
     * @throws InvalidParametrosTesoreria
     */
    private static function shortLimit(string $value): float
    {
        if ($value === '') {
            return 0.0;
        }
        if (preg_match('/^\d{1,12}(\.\d{1,2})?$/', $value) !== 1) {
            throw new InvalidParametrosTesoreria('El tope del menor valor pagado no es un valor válido.');
        }

        return (float) $value;
    }

    /**
     * @return list<Caja>
     *
     * @throws InvalidParametrosTesoreria
     */
    private static function cashBoxesFromJson(string $json): array
    {
        if ($json === '') {
            return [];
        }
        try {
            $rows = json_decode($json, true, 4, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $rows = null;
        }
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new InvalidParametrosTesoreria('La lista de cajas no es válida; recargue la pantalla.');
        }

        return array_map(function (mixed $row): Caja {
            if (! is_array($row)) {
                throw new InvalidParametrosTesoreria('La lista de cajas no es válida; recargue la pantalla.');
            }
            $text = fn (string $key): string => is_scalar($row[$key] ?? null) ? trim((string) $row[$key]) : '';
            $id = $text('id');
            if ($id !== '' && preg_match('/^[1-9]\d*$/', $id) !== 1) {
                throw new InvalidParametrosTesoreria('La lista de cajas no es válida; recargue la pantalla.');
            }

            return new Caja(
                $id === '' ? null : (int) $id,
                $text('name'),
                $text('account'),
                ($row['is_primary'] ?? false) === true,
                ($row['is_active'] ?? false) === true,
            );
        }, $rows);
    }

    /**
     * Every box has a name and an account, no two share either, and, when
     * there are boxes, exactly one is the primary and it is active.
     *
     * @throws InvalidParametrosTesoreria
     */
    private function validateCashBoxes(): void
    {
        $names = [];
        $accounts = [];
        foreach ($this->cashBoxes as $cashBox) {
            if ($cashBox->name === '') {
                throw new InvalidParametrosTesoreria('Escriba el nombre de cada caja.');
            }
            if (mb_strlen($cashBox->name) > self::NAME_LENGTH) {
                throw new InvalidParametrosTesoreria("El nombre de la caja {$cashBox->name} tiene más de ".self::NAME_LENGTH.' caracteres.');
            }
            if ($cashBox->account === '') {
                throw new InvalidParametrosTesoreria("Elija la cuenta contable de la caja {$cashBox->name}.");
            }
            $key = mb_strtolower($cashBox->name);
            if (isset($names[$key])) {
                throw new InvalidParametrosTesoreria("Hay dos cajas con el nombre {$cashBox->name}.");
            }
            if (isset($accounts[$cashBox->account])) {
                throw new InvalidParametrosTesoreria("La cuenta {$cashBox->account} está en más de una caja.");
            }
            $names[$key] = true;
            $accounts[$cashBox->account] = true;
        }

        if ($this->cashBoxes === []) {
            return;
        }
        $primaries = array_values(array_filter($this->cashBoxes, fn (Caja $cashBox): bool => $cashBox->isPrimary));
        if ($primaries === []) {
            throw new InvalidParametrosTesoreria('Marque cuál es la caja principal.');
        }
        if (count($primaries) > 1) {
            throw new InvalidParametrosTesoreria('Solo una caja puede ser la principal.');
        }
        if (! $primaries[0]->isActive) {
            throw new InvalidParametrosTesoreria("La caja principal ({$primaries[0]->name}) no puede estar inactiva.");
        }
    }
}
