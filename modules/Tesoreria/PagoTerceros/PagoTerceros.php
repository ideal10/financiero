<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un pago de recaudo a terceros por guardar, al crear o al editar, como lo envía
 * la pantalla: fecha (Y-m-d), concepto, tercero, forma (cheque, transferencia o
 * caja), cuenta (la contable del banco), documento (el cheque o la
 * transferencia), desde y hasta (el periodo que se paga), ajuste ('1' redondea a
 * miles), recalcular ('1' vuelve a liquidar lo guardado), total (lo que mostró la
 * pantalla) y, en JSON, conceptos ({tipo, movimiento, destino}).
 *
 * Los valores y las cuentas no vienen de la pantalla: los pone
 * PagoTercerosLiquidacion.
 */
final readonly class PagoTerceros
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string INVALID_PERIOD = 'Escriba el periodo que se paga: la fecha inicial no puede ser posterior a la final.';

    public const string NO_THIRD_PARTY = 'Elija el tercero al que se paga.';

    public const string NO_CONCEPT = 'Escriba el concepto del pago.';

    public const string NO_PAYMENT = 'Elija la forma de pago.';

    public const string NO_CASH_ACCOUNT = 'Falta la cuenta de caja en los parámetros de Tesorería: sin ella no se puede pagar en efectivo.';

    public const string NO_CONCEPTS = 'Agregue al menos una retención o un ingreso por pagar.';

    /** Los tamaños de las columnas: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 150;

    public const int DOCUMENT_LENGTH = 30;

    /**
     * @param  FormaPago|null  $payment  null mientras no se haya elegido, solo en la vista previa
     * @param  list<ConceptoPago>  $concepts
     * @param  bool  $rounds  si se ajusta a miles
     * @param  bool  $recalculates  al editar, si se vuelve a liquidar aunque no cambie el periodo
     * @param  float|null  $expected  el total que vio el usuario, para no guardar otro
     */
    public function __construct(
        public string $date,
        public string $concept,
        public string $thirdParty,
        public ?FormaPago $payment,
        public string $from,
        public string $to,
        public array $concepts,
        public bool $rounds = false,
        public bool $recalculates = false,
        public ?float $expected = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidPagoTerceros si falta algo o no sirve
     */
    public static function fromInput(array $input, PagoTercerosCatalog $catalog): self
    {
        $payment = self::draft($input, $catalog);
        if ($payment->thirdParty === '') {
            throw new InvalidPagoTerceros(self::NO_THIRD_PARTY);
        }
        if ($payment->concept === '') {
            throw new InvalidPagoTerceros(self::NO_CONCEPT);
        }
        if ($payment->payment === null) {
            throw new InvalidPagoTerceros(self::text($input, 'forma') === '' ? self::NO_PAYMENT : 'Elija la cuenta bancaria de la que sale el dinero.');
        }
        if ($payment->payment->document === '' && $payment->payment->type !== FormaPago::CASH) {
            throw new InvalidPagoTerceros($payment->payment->type === FormaPago::CHEQUE ? 'Escriba el número del cheque.' : 'Escriba el número de la transferencia.');
        }
        if ($payment->concepts === []) {
            throw new InvalidPagoTerceros(self::NO_CONCEPTS);
        }

        return $payment;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: las fechas son lo único
     * que no puede faltar.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidPagoTerceros si algo de lo escrito no sirve
     */
    public static function draft(array $input, PagoTercerosCatalog $catalog): self
    {
        $date = self::text($input, 'fecha');
        if (! self::isDate($date)) {
            throw new InvalidPagoTerceros(self::INVALID_DATE);
        }
        $from = self::text($input, 'desde');
        $to = self::text($input, 'hasta');
        if (! self::isDate($from) || ! self::isDate($to) || $from > $to) {
            throw new InvalidPagoTerceros(self::INVALID_PERIOD);
        }
        $thirdParty = self::text($input, 'tercero');
        if ($thirdParty !== '' && $catalog->thirdPartyName($thirdParty) === '') {
            throw new InvalidPagoTerceros("El tercero {$thirdParty} no existe.");
        }
        $expected = self::text($input, 'total');

        return new self(
            $date,
            // Se escribe en un cuadro de varios renglones; se guarda en uno.
            self::limited((string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input, 'concepto')), self::CONCEPT_LENGTH, 'El concepto'),
            $thirdParty,
            self::payment($input, $catalog),
            $from,
            $to,
            self::concepts(self::text($input, 'conceptos'), $catalog),
            self::text($input, 'ajuste') === '1',
            self::text($input, 'recalcular') === '1',
            is_numeric($expected) ? round((float) $expected, 2) : null,
        );
    }

    /**
     * Lo que sale del banco o de la caja por esa liquidación.
     */
    public function paid(float $total): float
    {
        return $this->rounds ? round($total, -3) : $total;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function payment(array $input, PagoTercerosCatalog $catalog): ?FormaPago
    {
        $type = self::text($input, 'forma');
        if ($type === FormaPago::CASH) {
            return new FormaPago($type, $catalog->cashAccount() ?: throw new InvalidPagoTerceros(self::NO_CASH_ACCOUNT));
        }
        if (! in_array($type, [FormaPago::CHEQUE, FormaPago::TRANSFER], true) || self::text($input, 'cuenta') === '') {
            return null;
        }
        $bank = $catalog->bankAccount(self::text($input, 'cuenta'))
            ?? throw new InvalidPagoTerceros('Elija una cuenta bancaria activa.');
        if ($type === FormaPago::CHEQUE && $bank['type'] !== 'Corriente') {
            throw new InvalidPagoTerceros('Un cheque solo puede salir de una cuenta corriente.');
        }

        return new FormaPago($type, $bank['account'], $bank['number'], self::limited(self::text($input, 'documento'), self::DOCUMENT_LENGTH, 'El número del cheque o de la transferencia'));
    }

    /**
     * @return list<ConceptoPago>
     */
    private static function concepts(string $json, PagoTercerosCatalog $catalog): array
    {
        $rows = json_decode($json, true);
        $concepts = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $row = is_array($row) ? $row : [];
            $destination = self::text($row, 'destino');
            $concept = $catalog->concept(self::text($row, 'tipo'), self::text($row, 'movimiento'), isset(ConceptoPago::DESTINATIONS[$destination]) ? $destination : '')
                ?? throw new InvalidPagoTerceros('Una de las retenciones o de los ingresos no existe: quítelo y elija otro.');
            foreach ($concepts as $added) {
                // Sin destino se paga completa: con otra igual quedaría dos veces.
                if ($added->kind === $concept->kind && $added->movement === $concept->movement && ($added->destination === $concept->destination || $added->destination === '' || $concept->destination === '')) {
                    throw new InvalidPagoTerceros("{$concept->label()} está repetida: deje una sola.");
                }
            }
            $concepts[] = $concept;
        }

        return $concepts;
    }

    private static function limited(string $value, int $length, string $name): string
    {
        return mb_strlen($value) <= $length ? $value : throw new InvalidPagoTerceros("{$name} no puede pasar de {$length} caracteres.");
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
