<?php

declare(strict_types=1);

namespace Modules\Tesoreria\BienesServicios;

use Closure;

/**
 * Lo que envía la pantalla Crear de la liquidación de bienes y servicios:
 * fecha, causacion (1 Sí, 2 No), concepto, tercero, lineas (JSON de
 * {codigo, cc, fuente, valor}) y retenciones (JSON de {id, percentage,
 * value}). De cada ingreso solo llega el código: el nombre, el concepto
 * contable, si es gravado y su IVA se leen aquí, no de la pantalla.
 */
final readonly class LiquidacionForm
{
    /** Lo que cabe en `tesobienesservicios.concepto` después de NO_CAUSATION_NOTE. */
    public const int CONCEPT_LENGTH = 200;

    /**
     * @param  list<string>  $costCenters  los centros de costo activos
     * @param  Closure(string): string  $thirdPartyName  el nombre de un documento, vacío si no existe
     */
    public function __construct(private LiquidacionCatalog $catalog, private array $costCenters, private Closure $thirdPartyName)
    {
    }

    /**
     * La liquidación completa, para guardarla.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidLiquidacion con todo lo que falta
     */
    public function settlement(array $input): Liquidacion
    {
        $settlement = $this->draft($input);
        $errors = [];
        if ($settlement->thirdParty === '' || ($this->thirdPartyName)($settlement->thirdParty) === '') {
            $errors[] = 'Elija un contribuyente que exista.';
        }
        if ($settlement->concept === '') {
            $errors[] = 'Escriba el concepto.';
        } elseif (mb_strlen($settlement->concept) > self::CONCEPT_LENGTH) {
            $errors[] = 'El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.';
        }
        if ($settlement->lines === []) {
            $errors[] = 'Agregue al menos un ingreso.';
        }
        if (count($settlement->withholdings) !== count(self::rows($input, 'retenciones'))) {
            $errors[] = 'Cada retención debe tener un valor mayor a cero.';
        }
        if ($errors !== []) {
            throw new InvalidLiquidacion(implode(' ', $errors));
        }

        return $settlement;
    }

    /**
     * Lo que se lleva escrito, para mostrar su IVA y su comprobante: puede
     * faltar el contribuyente, el concepto o los ingresos, y una retención
     * todavía sin valor no cuenta.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidLiquidacion si algo de lo escrito no es válido
     */
    public function draft(array $input): Liquidacion
    {
        $date = self::text($input, 'fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidLiquidacion('Escriba una fecha válida.');
        }
        $causation = self::text($input, 'causacion') === Liquidacion::NO_CAUSATION ? Liquidacion::NO_CAUSATION : '1';
        $lines = array_map(fn (array $row): LiquidacionLine => $this->line($row, $causation), self::rows($input, 'lineas'));
        $withholdings = $this->withholdings(self::rows($input, 'retenciones'));

        $total = array_sum(array_map(static fn (LiquidacionLine $line): float => $line->totalValue, $lines));
        $withheld = array_sum(array_map(static fn (RetencionLiquidacion $withholding): float => $withholding->value, $withholdings));
        if ($lines !== [] && round($withheld - $total, 2) > 0) {
            throw new InvalidLiquidacion('Las retenciones no pueden sumar más que la liquidación.');
        }
        $costCenters = array_values(array_unique(array_map(static fn (LiquidacionLine $line): string => $line->costCenter, $lines)));

        return new Liquidacion(
            $date,
            $parts[1],
            $causation,
            count($costCenters) === 1 ? $costCenters[0] : '',
            self::text($input, 'concepto'),
            self::text($input, 'tercero'),
            $lines,
            $withholdings,
        );
    }

    /**
     * Lo que no impide guardar pero conviene revisar: los ingresos gravados
     * que quedan sin IVA porque su concepto no tiene tasa de IVA generado.
     *
     * @return list<string>
     */
    public function warnings(Liquidacion $settlement): array
    {
        $warnings = [];
        foreach ($settlement->lines as $line) {
            if ($line->vatPercentage <= 0 && $this->catalog->saleIncome($line->incomeCode)?->isTaxed === true) {
                $warnings[$line->incomeCode] = "El ingreso {$line->incomeCode} - {$line->incomeName} es gravado, pero se liquida sin IVA: "
                    .($line->vatCode === '' ? 'no tiene concepto de IVA.' : "su concepto de IVA ({$line->vatCode}) no existe como IVA generado o no tiene porcentaje.");
            }
        }

        return array_values($warnings);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function line(array $row, string $causation): LiquidacionLine
    {
        $code = self::text($row, 'codigo');
        $income = $code === '' ? null : $this->catalog->saleIncome($code);
        if ($income === null) {
            throw new InvalidLiquidacion($code === '' ? 'Elija el ingreso.' : "El ingreso {$code} no existe o está inactivo.");
        }
        if (! $income->isParametrized) {
            throw new InvalidLiquidacion("El ingreso {$income->code} - {$income->name} no está parametrizado: complételo en Venta de bienes y servicios.");
        }
        $costCenter = self::text($row, 'cc');
        if (! in_array($costCenter, $this->costCenters, true)) {
            throw new InvalidLiquidacion('Elija el centro de costo.');
        }
        $source = self::text($row, 'fuente');
        $sources = array_column($this->catalog->sources($income->code), 'code');
        if ($source === '' ? $sources !== [] : ! in_array($source, $sources, true)) {
            throw new InvalidLiquidacion($source === '' ? 'Elija la fuente.' : "La fuente {$source} no es del ingreso {$income->code}.");
        }
        $value = str_replace(',', '', self::text($row, 'valor'));
        if (! is_numeric($value) || round((float) $value, 2) <= 0) {
            throw new InvalidLiquidacion('El valor debe ser mayor a cero.');
        }

        return LiquidacionLine::calculate(
            $income->code,
            $income->name,
            $costCenter,
            $source,
            (string) round((float) $value, 2),
            $income->isTaxed ? $income->vatCode : '',
            $income->accountingConcept,
            $causation,
            $income->isTaxed,
            $income->isTaxed ? $this->catalog->vatConcept($income->vatCode) : null,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<RetencionLiquidacion>
     */
    private function withholdings(array $rows): array
    {
        $available = $rows === [] ? [] : array_column($this->catalog->withholdings(), null, 'id');
        $withholdings = [];
        $used = [];
        foreach ($rows as $row) {
            $withholding = $available[self::text($row, 'id')] ?? throw new InvalidLiquidacion('Una de las retenciones no existe o está inactiva.');
            $name = $withholding['code'].' - '.$withholding['name'];
            if (isset($used[$withholding['id']])) {
                throw new InvalidLiquidacion("La retención {$name} está repetida.");
            }
            $used[$withholding['id']] = true;
            $percentage = self::text($row, 'percentage');
            if (! is_numeric($percentage) || (float) $percentage < 0 || (float) $percentage > 100) {
                throw new InvalidLiquidacion("El porcentaje de la retención {$name} debe estar entre 0 y 100.");
            }
            $value = str_replace(',', '', self::text($row, 'value'));
            if (is_numeric($value) && round((float) $value, 2) > 0) {
                $withholdings[] = new RetencionLiquidacion($withholding['id'], $name, $percentage, round((float) $value, 2));
            }
        }

        return $withholdings;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array<string, mixed>>
     */
    private static function rows(array $input, string $key): array
    {
        $rows = json_decode(self::text($input, $key), true);

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }
}
