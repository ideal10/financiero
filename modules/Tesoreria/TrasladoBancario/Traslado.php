<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

/**
 * Un traslado por guardar, al crear o al editar, como lo envía la pantalla:
 * fecha (Y-m-d), concepto, destino (el código de la otra entidad; vacío si es
 * entre cuentas propias) y lineas (JSON: una lista de {transaccion, cc_origen,
 * cuenta_origen, cc_destino, cuenta_destino, fondos, devuelve, valor}, con las
 * cuentas contables de los bancos).
 *
 * El número y los datos de los bancos los pone el servidor. Todas las líneas van
 * al mismo destino: la pantalla anterior dejaba mezclarlas, pero contabilizaba
 * todas según lo último que se hubiera escogido.
 */
final readonly class Traslado
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string NO_CONCEPT = 'Escriba el concepto del traslado.';

    public const string NO_LINES = 'Agregue al menos un traslado.';

    public const string NO_TRANSACTION = 'Cada traslado debe tener su número de transacción.';

    public const string INVALID_VALUE = 'Cada traslado debe tener un valor mayor que cero.';

    public const string SAME_ACCOUNT = 'La cuenta de destino debe ser distinta de la de origen, a menos que cambie el centro de costo.';

    public const string NO_RETURNED = 'Elija el traslado SSF que se devuelve.';

    /** Los tamaños de las columnas: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 200;

    public const int TRANSACTION_LENGTH = 50;

    /**
     * @param  string  $destinationCode  la entidad de destino; vacía si es la propia
     * @param  list<TrasladoLine>  $lines
     */
    public function __construct(
        public string $date,
        public string $concept,
        public string $destinationCode,
        public array $lines,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidTraslado si falta algo o no sirve
     */
    public static function fromInput(array $input, TrasladoCatalog $catalog, TrasladoNetwork $network): self
    {
        $transfer = self::draft($input, $catalog, $network);
        if ($transfer->concept === '') {
            throw new InvalidTraslado(self::NO_CONCEPT);
        }
        if ($transfer->lines === []) {
            throw new InvalidTraslado(self::NO_LINES);
        }

        return $transfer;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: el concepto y las líneas
     * pueden faltar.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidTraslado si la fecha o una línea no sirve
     */
    public static function draft(array $input, TrasladoCatalog $catalog, TrasladoNetwork $network): self
    {
        $date = self::date(self::text($input, 'fecha'));
        $concept = self::concept(self::text($input, 'concepto'));
        $destinationCode = self::text($input, 'destino');
        $rows = json_decode(self::text($input, 'lineas'), true);
        $rows = is_array($rows) ? array_values($rows) : [];
        $destination = $destinationCode === '' || $rows === [] ? $catalog : new TrasladoCatalog($network->connect($destinationCode));

        return new self($date, $concept, $destinationCode, $rows === [] ? [] : self::lines($rows, $catalog, $destination, $destinationCode === ''));
    }

    /**
     * @throws InvalidTraslado si no es una fecha Y-m-d
     */
    public static function date(string $date): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidTraslado(self::INVALID_DATE);
        }

        return $date;
    }

    /**
     * El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
     *
     * @throws InvalidTraslado si no cabe en la columna
     */
    public static function concept(string $concept): string
    {
        $concept = trim((string) preg_replace('/\s*[\r\n]+\s*/', ' ', $concept));
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidTraslado('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }

        return $concept;
    }

    public function isInternal(): bool
    {
        return $this->destinationCode === '';
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (TrasladoLine $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * @param  list<mixed>  $rows
     * @return list<TrasladoLine>
     */
    private static function lines(array $rows, TrasladoCatalog $origin, TrasladoCatalog $destination, bool $isInternal): array
    {
        $originAccounts = array_column($origin->bankAccounts(), null, 'account');
        $originCostCenters = array_column($origin->costCenters(), 'name', 'code');
        $destinationAccounts = $isInternal ? $originAccounts : array_column($destination->bankAccounts(), null, 'account');
        $destinationCostCenters = $isInternal ? $originCostCenters : array_column($destination->costCenters(), 'name', 'code');

        $lines = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $transaction = self::text($row, 'transaccion');
            if ($transaction === '') {
                throw new InvalidTraslado(self::NO_TRANSACTION);
            }
            if (mb_strlen($transaction) > self::TRANSACTION_LENGTH) {
                throw new InvalidTraslado('El número de la transacción no puede pasar de '.self::TRANSACTION_LENGTH.' caracteres.');
            }
            $from = $originAccounts[self::text($row, 'cuenta_origen')] ?? throw new InvalidTraslado("Elija una cuenta de origen activa para el traslado {$transaction}.");
            $to = $destinationAccounts[self::text($row, 'cuenta_destino')] ?? throw new InvalidTraslado("Elija una cuenta de destino activa para el traslado {$transaction}.");
            $fromCostCenter = self::text($row, 'cc_origen');
            $toCostCenter = self::text($row, 'cc_destino');
            if (! isset($originCostCenters[$fromCostCenter])) {
                throw new InvalidTraslado("Elija un centro de costo de origen activo para el traslado {$transaction}.");
            }
            if (! isset($destinationCostCenters[$toCostCenter])) {
                throw new InvalidTraslado("Elija un centro de costo de destino activo para el traslado {$transaction}.");
            }
            if ($isInternal && $from['account'] === $to['account'] && $fromCostCenter === $toCostCenter) {
                throw new InvalidTraslado(self::SAME_ACCOUNT);
            }
            // A otra entidad solo se traslada con situación de fondos.
            $funds = $isInternal ? Fondos::tryFrom(self::text($row, 'fondos')) ?? Fondos::Csf : Fondos::Csf;
            $returns = $funds === Fondos::Devolucion ? (int) self::text($row, 'devuelve') : 0;
            if ($funds === Fondos::Devolucion && $returns <= 0) {
                throw new InvalidTraslado(self::NO_RETURNED);
            }
            $value = self::text($row, 'valor');
            if (! is_numeric($value) || round((float) $value, 2) <= 0) {
                throw new InvalidTraslado(self::INVALID_VALUE);
            }
            $lines[] = new TrasladoLine($transaction, $fromCostCenter, $from, $toCostCenter, $to, $funds, $returns, round((float) $value, 2));
        }

        return $lines;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
