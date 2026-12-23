<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use DateTimeImmutable;
use App\LegacyText;

/**
 * Lo que la persona elige al recaudar una liquidación: la fecha y dónde entró
 * el dinero. Lo demás (tercero, concepto, ingresos y valor) lo lee el servidor
 * de la liquidación. Al editar, la liquidación no se puede cambiar.
 */
final readonly class NuevoRecaudo
{
    /**
     * @param  string  $form  CuentaRecaudoCatalog::BANK o CASH; sin situación de fondos no se usa
     * @param  string  $account  la cuenta contable del banco o, sin situación de fondos, el id del medio de pago
     * @param  string  $concept  en mayúsculas y sin tildes, como el de la liquidación
     */
    public function __construct(
        public string $date,
        public int $settlement,
        public string $form,
        public string $account,
        public string $concept = '',
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha (Y-m-d), liquidacion, forma, cuenta y concepto
     *
     * @throws InvalidRecaudo si falta uno
     */
    public static function fromInput(array $input, OrigenIngreso $origin = OrigenIngreso::Internos): self
    {
        $recaudo = self::draft($input);
        if ($recaudo->form !== CuentaRecaudoCatalog::CASH && $recaudo->account === '') {
            throw new InvalidRecaudo('Elija la cuenta en la que se recaudó.');
        }
        if ($recaudo->concept === '') {
            throw new InvalidRecaudo('Escriba el concepto.');
        }
        if (mb_strlen($recaudo->concept) > $origin->collectionConceptLength()) {
            throw new InvalidRecaudo('El concepto no puede pasar de '.$origin->collectionConceptLength().' caracteres.');
        }

        return $recaudo;
    }

    /**
     * Lo mismo, pero sin exigir la cuenta ni el concepto: para ver el comprobante mientras se llena.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidRecaudo si falta la fecha o la liquidación
     */
    public static function draft(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $text('fecha'));
        if ($date === false || $date->format('Y-m-d') !== $text('fecha')) {
            throw new InvalidRecaudo('La fecha es obligatoria.');
        }
        if (! ctype_digit($text('liquidacion')) || (int) $text('liquidacion') < 1) {
            throw new InvalidRecaudo('Elija la liquidación que se recauda.');
        }

        return new self(
            $text('fecha'),
            (int) $text('liquidacion'),
            $text('forma') === CuentaRecaudoCatalog::CASH ? CuentaRecaudoCatalog::CASH : CuentaRecaudoCatalog::BANK,
            $text('cuenta'),
            self::cleanConcept($text('concepto')),
        );
    }

    /**
     * El concepto que se guarda en el recaudo: vacío si es el mismo de la
     * liquidación, y así el comprobante sigue llevando el de ella tal cual.
     */
    public function ownConcept(string $settlementConcept): string
    {
        return $this->concept === self::cleanConcept(Liquidacion::withoutPrefix($settlementConcept)) ? '' : $this->concept;
    }

    private static function cleanConcept(string $concept): string
    {
        return strtoupper(LegacyText::clean(LegacyText::withoutAccents($concept)));
    }
}
