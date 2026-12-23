<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos\Liquidacion;

use App\LegacyText;
use DateTimeImmutable;

/**
 * Lo que envían Crear y Ver: fecha (Y-m-d), tercero, concepto y lineas (JSON
 * de {ingreso, cantidad, valor}). El nombre del ingreso, su precio y el total
 * se leen o se calculan aquí: la página vieja los tomaba del navegador.
 *
 * Un ingreso con precio fijo vale el precio por la cantidad, que no puede ser
 * menor que 1; uno sin precio, el valor escrito. Si el valor que se veía en
 * pantalla ya no es ese, el precio cambió y no se guarda. Al editar, una línea que no
 * cambió conserva su valor aunque el precio ya sea otro.
 *
 * El concepto se limpia como en la página vieja: replaceChar() y strClean(),
 * sin pasarlo a mayúsculas.
 */
final readonly class LiquidacionForm
{
    /** Lo que cabe en `tesorecaudos.concepto`. */
    public const int CONCEPT_LENGTH = 250;

    public function __construct(private LiquidacionCatalog $catalog)
    {
    }

    /**
     * La liquidación completa, para guardarla.
     *
     * @param  array<array-key, mixed>  $input
     * @param  list<LiquidacionLine>  $stored  las líneas guardadas, al editar
     *
     * @throws InvalidLiquidacion con todo lo que falta
     */
    public function settlement(array $input, array $stored = []): NuevaLiquidacion
    {
        $settlement = $this->draft($input, $stored);
        $errors = array_keys(array_filter([
            'Elija el tercero.' => $settlement->thirdParty === '',
            'Escriba el concepto.' => $settlement->concept === '',
            'El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.' => mb_strlen($settlement->concept) > self::CONCEPT_LENGTH,
            'Agregue al menos un ingreso.' => $settlement->lines === [],
        ]));
        if ($errors !== []) {
            throw new InvalidLiquidacion(implode(' ', $errors));
        }

        return $settlement;
    }

    /**
     * Lo que se lleva escrito, para mostrar su comprobante: pueden faltar el
     * tercero, el concepto y los ingresos.
     *
     * @param  array<array-key, mixed>  $input
     * @param  list<LiquidacionLine>  $stored
     *
     * @throws InvalidLiquidacion si algo de lo escrito no es válido
     */
    public function draft(array $input, array $stored = []): NuevaLiquidacion
    {
        $date = self::text($input, 'fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidLiquidacion('Escriba una fecha válida.');
        }

        return new NuevaLiquidacion(
            $date,
            self::text($input, 'tercero'),
            LegacyText::withoutAccents(LegacyText::clean(self::text($input, 'concepto'))),
            $this->lines(self::text($input, 'lineas'), $stored),
        );
    }

    /**
     * @param  list<LiquidacionLine>  $stored
     * @return list<LiquidacionLine>
     *
     * @throws InvalidLiquidacion
     */
    private function lines(string $json, array $stored): array
    {
        $rows = json_decode($json, true);
        $rows = is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
        $lines = [];
        foreach ($rows as $index => $row) {
            $position = $index + 1;
            $code = self::text($row, 'ingreso');
            if ($code === '') {
                throw new InvalidLiquidacion("Elija el ingreso de la línea {$position}.");
            }
            $income = $this->catalog->income($code) ?? throw new InvalidLiquidacion("El ingreso {$code} no existe.");
            $key = mb_strtolower($income['code']);
            if (isset($lines[$key])) {
                throw new InvalidLiquidacion("El ingreso {$code} está repetido.");
            }
            $lines[$key] = $this->unchanged($income['code'], $row, $stored)
                ?? new LiquidacionLine($income['code'], $income['name'], self::value($income, $row, $position));
        }

        return array_values($lines);
    }

    /**
     * La línea guardada, si llega sin cantidad y con el mismo valor.
     *
     * @param  array<array-key, mixed>  $row
     * @param  list<LiquidacionLine>  $stored
     */
    private function unchanged(string $code, array $row, array $stored): ?LiquidacionLine
    {
        if (self::text($row, 'cantidad') !== '') {
            return null;
        }
        $value = self::number($row, 'valor');
        foreach ($stored as $line) {
            if ($line->income === $code && $value !== null && $value === (float) $line->value) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @param  array{code: string, name: string, price: float, missing: string}  $income
     * @param  array<array-key, mixed>  $row
     *
     * @throws InvalidLiquidacion
     */
    private static function value(array $income, array $row, int $position): string
    {
        if ($income['missing'] !== '') {
            throw new InvalidLiquidacion("El ingreso {$income['code']} no se puede liquidar: {$income['missing']}");
        }
        if ($income['price'] > 0.0) {
            $quantity = self::number($row, 'cantidad');
            if ($quantity === null || $quantity < 1.0) {
                throw new InvalidLiquidacion("La cantidad del ingreso {$income['code']} debe ser 1 o más.");
            }

            $value = round($income['price'] * $quantity, 2);
            $shown = self::number($row, 'valor');
            if ($shown !== null && abs($shown - $value) >= 0.01) {
                throw new InvalidLiquidacion("El precio del ingreso {$income['code']} cambió: quítelo y agréguelo otra vez para tomar el nuevo.");
            }

            return self::decimal($value);
        }
        $value = self::number($row, 'valor');
        if ($value === null || round($value, 2) <= 0.0) {
            throw new InvalidLiquidacion("El valor de la línea {$position} debe ser mayor a cero.");
        }

        return self::decimal($value);
    }

    private static function decimal(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private static function number(array $row, string $key): ?float
    {
        $number = str_replace(',', '', self::text($row, $key));

        return preg_match('/^\d+(\.\d+)?$/', $number) === 1 ? (float) $number : null;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
