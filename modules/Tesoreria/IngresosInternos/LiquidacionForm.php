<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

use App\LegacyText;
use DateTimeImmutable;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;

/**
 * Lo que envían Crear y Ver: fecha (Y-m-d), tercero, causacion (1 Sí, 2 No),
 * mediopago (CSF o SSF), concepto y lineas (JSON de {ingreso, seccion,
 * fuente, valor}). De cada línea solo llegan los códigos: los nombres se leen
 * aquí, y el total es la suma de las líneas.
 *
 * El concepto se limpia como en la página vieja (replaceChar(), strClean() y
 * strtoupper()). El tercero se guarda como se eligió, sin buscarlo otra vez.
 */
final readonly class LiquidacionForm
{
    public function __construct(private LiquidacionTransferenciaCatalog $catalog, private OrigenIngreso $origin = OrigenIngreso::Internos)
    {
    }

    /**
     * La liquidación completa, para guardarla.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidLiquidacion con todo lo que falta
     */
    public function settlement(array $input): NuevaLiquidacion
    {
        $settlement = $this->draft($input);
        $conceptLength = $this->origin->settlementConceptLength($settlement->accounted);
        $errors = array_keys(array_filter([
            'Elija el tercero.' => $settlement->thirdParty === '',
            'Escriba el concepto.' => $settlement->concept === '',
            "El concepto no puede pasar de {$conceptLength} caracteres." => mb_strlen($settlement->concept) > $conceptLength,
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
     *
     * @throws InvalidLiquidacion si algo de lo escrito no es válido
     */
    public function draft(array $input): NuevaLiquidacion
    {
        $date = self::text($input, 'fecha');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidLiquidacion('Escriba una fecha válida.');
        }

        return new NuevaLiquidacion(
            $date,
            self::text($input, 'tercero'),
            match (self::text($input, 'causacion')) {
                '1' => true,
                '2' => false,
                default => throw new InvalidLiquidacion('Elija si lleva causación contable.'),
            },
            match (self::text($input, 'mediopago')) {
                'CSF' => true,
                'SSF' => false,
                default => throw new InvalidLiquidacion('Elija el medio de pago.'),
            },
            Liquidacion::withoutPrefix(strtoupper(LegacyText::clean(LegacyText::withoutAccents(self::text($input, 'concepto'))))),
            $this->lines(self::text($input, 'lineas')),
        );
    }

    /**
     * @return list<LiquidacionLine>
     *
     * @throws InvalidLiquidacion
     */
    private function lines(string $json): array
    {
        $rows = json_decode($json, true);
        $rows = is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
        $sections = $rows === [] ? [] : array_column($this->catalog->sections(), 'name', 'code');

        $lines = [];
        foreach ($rows as $index => $row) {
            $position = $index + 1;
            $income = self::text($row, 'ingreso');
            if ($income === '') {
                throw new InvalidLiquidacion("Elija el ingreso de la línea {$position}.");
            }
            $section = self::text($row, 'seccion');
            if ($section === '') {
                throw new InvalidLiquidacion("Elija la sección presupuestal de la línea {$position}.");
            }
            $value = str_replace(',', '', self::text($row, 'valor'));
            if (preg_match('/^\d+(\.\d+)?$/', $value) !== 1 || (float) $value <= 0.0) {
                throw new InvalidLiquidacion("El valor de la línea {$position} debe ser mayor a cero.");
            }
            $source = self::text($row, 'fuente');
            $lines[] = new LiquidacionLine(
                $income,
                $this->catalog->incomeName($income) ?? throw new InvalidLiquidacion("El ingreso {$income} no existe."),
                $section,
                (string) ($sections[$section] ?? ''),
                $source,
                $source === '' ? '' : (string) $this->catalog->sourceName($source),
                $value,
            );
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
