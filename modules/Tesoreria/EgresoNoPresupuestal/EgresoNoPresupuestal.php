<?php

declare(strict_types=1);

namespace Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\Egreso\FormaPago;

/**
 * Un egreso no presupuestal por guardar, al crear o al editar, como lo envía la
 * pantalla: fecha (Y-m-d), concepto, tercero, modo (CSF o SSF), forma (cheque,
 * transferencia o caja), cuenta (la contable del banco), documento (el cheque o
 * la transferencia), medio (el de pago, sin situación de fondos), resolucion,
 * fecha_resolucion y, en JSON, lineas ({tipo, codigo, cc, valor}) y retenciones
 * ({id, valor}).
 *
 * El número, los nombres y las cuentas de cada concepto los pone el servidor.
 */
final readonly class EgresoNoPresupuestal
{
    public const string WITH_FUNDS = 'CSF';

    public const string WITHOUT_FUNDS = 'SSF';

    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string INVALID_RESOLUTION_DATE = 'Escriba una fecha de resolución válida.';

    public const string NO_THIRD_PARTY = 'Elija el tercero al que se paga.';

    public const string NO_CONCEPT = 'Escriba el concepto del egreso.';

    public const string NO_PAYMENT = 'Elija la forma de pago.';

    public const string NO_MEDIUM = 'Elija un medio de pago activo.';

    public const string NO_CASH_ACCOUNT = 'Falta la cuenta de caja en los parámetros de Tesorería: sin ella no se puede pagar en efectivo.';

    public const string NO_LINES = 'Agregue al menos una retención o un ingreso por pagar.';

    public const string INVALID_VALUE = 'Cada retención o ingreso por pagar debe tener un valor mayor que cero.';

    public const string INVALID_WITHHOLDING_VALUE = 'Cada retención que se practica debe tener un valor mayor que cero.';

    public const string REPEATED_WITHHOLDING = 'La retención %s está repetida: deje una sola con el valor total.';

    public const string WITHHOLDINGS_ABOVE = 'Las retenciones que se practican no pueden superar el valor del egreso.';

    /** Los tamaños de las columnas: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 250;

    public const int DOCUMENT_LENGTH = 30;

    public const int RESOLUTION_LENGTH = 100;

    /**
     * @param  FormaPago|null  $payment  null mientras no se haya elegido, solo en la vista previa
     * @param  string  $resolutionDate  Y-m-d o vacía
     * @param  list<EgresoLinea>  $lines
     * @param  list<EgresoRetencion>  $withholdings
     */
    public function __construct(
        public string $date,
        public string $concept,
        public string $thirdParty,
        public ?FormaPago $payment,
        public string $resolution,
        public string $resolutionDate,
        public array $lines,
        public array $withholdings,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidEgresoNoPresupuestal si falta algo o no sirve
     */
    public static function fromInput(array $input, EgresoNoPresupuestalCatalog $catalog): self
    {
        $egreso = self::draft($input, $catalog);
        if ($egreso->thirdParty === '') {
            throw new InvalidEgresoNoPresupuestal(self::NO_THIRD_PARTY);
        }
        if ($egreso->concept === '') {
            throw new InvalidEgresoNoPresupuestal(self::NO_CONCEPT);
        }
        if ($egreso->payment === null) {
            throw new InvalidEgresoNoPresupuestal(match (true) {
                self::text($input, 'modo') === self::WITHOUT_FUNDS => self::NO_MEDIUM,
                self::text($input, 'forma') === '' => self::NO_PAYMENT,
                default => 'Elija la cuenta bancaria de la que sale el dinero.',
            });
        }
        if ($egreso->payment->document === '' && in_array($egreso->payment->type, [FormaPago::CHEQUE, FormaPago::TRANSFER], true)) {
            throw new InvalidEgresoNoPresupuestal($egreso->payment->type === FormaPago::CHEQUE ? 'Escriba el número del cheque.' : 'Escriba el número de la transferencia.');
        }
        if ($egreso->lines === []) {
            throw new InvalidEgresoNoPresupuestal(self::NO_LINES);
        }
        if (round($egreso->withheld() - $egreso->total(), 2) > 0) {
            throw new InvalidEgresoNoPresupuestal(self::WITHHOLDINGS_ABOVE);
        }

        return $egreso;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: todo menos la fecha puede
     * faltar.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidEgresoNoPresupuestal si algo de lo escrito no sirve
     */
    public static function draft(array $input, EgresoNoPresupuestalCatalog $catalog): self
    {
        $date = self::text($input, 'fecha');
        if (! self::isDate($date)) {
            throw new InvalidEgresoNoPresupuestal(self::INVALID_DATE);
        }
        $resolutionDate = self::text($input, 'fecha_resolucion');
        if ($resolutionDate !== '' && ! self::isDate($resolutionDate)) {
            throw new InvalidEgresoNoPresupuestal(self::INVALID_RESOLUTION_DATE);
        }
        $thirdParty = self::text($input, 'tercero');
        if ($thirdParty !== '' && $catalog->thirdPartyName($thirdParty) === '') {
            throw new InvalidEgresoNoPresupuestal("El tercero {$thirdParty} no existe.");
        }

        return new self(
            $date,
            // El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
            self::limited((string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input, 'concepto')), self::CONCEPT_LENGTH, 'El concepto'),
            $thirdParty,
            self::payment($input, $catalog),
            self::limited(self::text($input, 'resolucion'), self::RESOLUTION_LENGTH, 'El número de la resolución'),
            $resolutionDate,
            self::lines(self::text($input, 'lineas'), $catalog),
            self::withholdings(self::text($input, 'retenciones'), $catalog),
        );
    }

    /**
     * Lo que se paga, sin descontar las retenciones: es lo que guarda
     * `tesopagotercerosvigant.valor`.
     */
    public function total(): float
    {
        return round(array_sum(array_map(static fn (EgresoLinea $line): float => $line->value, $this->lines)), 2);
    }

    public function withheld(): float
    {
        return round(array_sum(array_map(static fn (EgresoRetencion $withholding): float => $withholding->value, $this->withholdings)), 2);
    }

    /**
     * Lo que sale del banco, de la caja o del medio de pago.
     */
    public function net(): float
    {
        return round($this->total() - $this->withheld(), 2);
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function payment(array $input, EgresoNoPresupuestalCatalog $catalog): ?FormaPago
    {
        if (self::text($input, 'modo') === self::WITHOUT_FUNDS) {
            $medium = $catalog->paymentMedium(self::text($input, 'medio'));

            return $medium === null ? null : new FormaPago(FormaPago::MEDIUM, $medium['account'], mediumId: $medium['id']);
        }
        $type = self::text($input, 'forma');
        if ($type === FormaPago::CASH) {
            $cash = $catalog->cashAccount();
            if ($cash === '') {
                throw new InvalidEgresoNoPresupuestal(self::NO_CASH_ACCOUNT);
            }

            return new FormaPago(FormaPago::CASH, $cash);
        }
        if (! in_array($type, [FormaPago::CHEQUE, FormaPago::TRANSFER], true) || self::text($input, 'cuenta') === '') {
            return null;
        }
        $bank = $catalog->bankAccount(self::text($input, 'cuenta'))
            ?? throw new InvalidEgresoNoPresupuestal('Elija una cuenta bancaria activa.');
        if ($type === FormaPago::CHEQUE && $bank['type'] !== 'Corriente') {
            throw new InvalidEgresoNoPresupuestal('Un cheque solo puede salir de una cuenta corriente.');
        }

        return new FormaPago($type, $bank['account'], $bank['number'], self::limited(self::text($input, 'documento'), self::DOCUMENT_LENGTH, 'El número del cheque o de la transferencia'));
    }

    /**
     * @return list<EgresoLinea>
     */
    private static function lines(string $json, EgresoNoPresupuestalCatalog $catalog): array
    {
        $rows = self::rows($json);
        if ($rows === []) {
            return [];
        }
        $concepts = [];
        foreach ($catalog->concepts() as $concept) {
            $concepts[$concept['kind'].'-'.$concept['code']] = $concept;
        }
        $costCenters = array_column($catalog->costCenters(), 'name', 'code');

        $lines = [];
        foreach ($rows as $row) {
            $key = self::text($row, 'tipo').'-'.self::text($row, 'codigo');
            $concept = $concepts[$key] ?? throw new InvalidEgresoNoPresupuestal("{$key} no es una retención ni un ingreso activo de terceros: elija otro.");
            $costCenter = self::text($row, 'cc');
            if (! isset($costCenters[$costCenter])) {
                throw new InvalidEgresoNoPresupuestal("Elija un centro de costo activo para {$concept['name']}.");
            }
            $lines[] = new EgresoLinea($concept['kind'], $concept['code'], $concept['name'], $costCenter, self::amount($row) ?? throw new InvalidEgresoNoPresupuestal(self::INVALID_VALUE));
        }

        return $lines;
    }

    /**
     * @return list<EgresoRetencion>
     */
    private static function withholdings(string $json, EgresoNoPresupuestalCatalog $catalog): array
    {
        $rows = self::rows($json);
        if ($rows === []) {
            return [];
        }
        $offered = array_column($catalog->withholdings(), null, 'id');

        $withholdings = [];
        foreach ($rows as $row) {
            $id = self::text($row, 'id');
            $withholding = $offered[$id] ?? throw new InvalidEgresoNoPresupuestal('Una de las retenciones que se practican ya no está activa: quítela o elija otra.');
            if (isset($withholdings[$id])) {
                throw new InvalidEgresoNoPresupuestal(sprintf(self::REPEATED_WITHHOLDING, $withholding['name']));
            }
            $withholdings[$id] = new EgresoRetencion($withholding['id'], $withholding['code'], $withholding['name'], self::amount($row) ?? throw new InvalidEgresoNoPresupuestal(self::INVALID_WITHHOLDING_VALUE));
        }

        return array_values($withholdings);
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function rows(string $json): array
    {
        $rows = json_decode($json, true);

        return is_array($rows) ? array_map(static fn (mixed $row): array => is_array($row) ? $row : [], array_values($rows)) : [];
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private static function amount(array $row): ?float
    {
        $value = self::text($row, 'valor');

        return is_numeric($value) && is_finite((float) $value) && round((float) $value, 2) > 0 ? round((float) $value, 2) : null;
    }

    private static function limited(string $value, int $length, string $name): string
    {
        return mb_strlen($value) <= $length ? $value : throw new InvalidEgresoNoPresupuestal("{$name} no puede pasar de {$length} caracteres.");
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
