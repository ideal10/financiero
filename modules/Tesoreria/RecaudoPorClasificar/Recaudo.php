<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

/**
 * Un recaudo por clasificar por guardar, al crear o al editar, como lo envía
 * la pantalla: fecha (Y-m-d), cuenta (la contable del banco), concepto,
 * tercero, cc y lineas (JSON: una lista de {ingreso, valor}).
 *
 * El número, el nombre de los ingresos y los datos del banco los pone el
 * servidor. El concepto y el tercero pueden ir vacíos, como en la página
 * vieja: al conocer el extracto no siempre se sabe quién consignó.
 */
final readonly class Recaudo
{
    public const string MISSING_DATA = 'Elija una cuenta bancaria activa.';

    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string INVALID_VALUE = 'Cada ingreso debe tener un valor mayor que cero.';

    public const string INCOME_NOT_ALLOWED = 'El ingreso no es el de los recaudos por clasificar.';

    /** El tamaño de la columna: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 200;

    /**
     * @param  string  $bankAccount  la cuenta contable del banco
     * @param  string  $bankAccountNumber  su número en el banco
     * @param  string  $bankHolder  el NIT del titular
     * @param  list<RecaudoLine>  $lines
     */
    public function __construct(
        public string $date,
        public string $bankAccount,
        public string $bankAccountNumber,
        public string $bankHolder,
        public string $concept,
        public string $thirdParty,
        public string $costCenter,
        public array $lines,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @param  list<array{code: string, name: string}>  $incomes  los que se pueden usar (ver RecaudoCatalog::incomes())
     * @param  array{holder: string, account: string, number: string}|null  $bank  la cuenta elegida, o null si no está activa
     *
     * @throws InvalidRecaudo si falta la fecha o la cuenta, o un ingreso no sirve
     */
    public static function fromInput(array $input, array $incomes, ?array $bank): self
    {
        if ($bank === null) {
            throw new InvalidRecaudo(self::MISSING_DATA);
        }

        return self::draft($input, $incomes, $bank);
    }

    /**
     * Lo que se lleva escrito, para la vista previa: la cuenta puede faltar.
     *
     * @param  array<array-key, mixed>  $input
     * @param  list<array{code: string, name: string}>  $incomes
     * @param  array{holder: string, account: string, number: string}|null  $bank
     *
     * @throws InvalidRecaudo si la fecha o un ingreso no sirve
     */
    public static function draft(array $input, array $incomes, ?array $bank): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';

        $date = trim($text('fecha'));
        if (! self::isDate($date)) {
            throw new InvalidRecaudo(self::INVALID_DATE);
        }
        // El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
        $concept = (string) preg_replace('/[ \t]*[\r\n]+[ \t]*/', ' ', $text('concepto'));
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidRecaudo('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }

        return new self(
            $date,
            $bank['account'] ?? '',
            $bank['number'] ?? '',
            $bank['holder'] ?? '',
            $concept,
            trim($text('tercero')),
            $text('cc'),
            self::lines($text('lineas'), array_column($incomes, 'name', 'code')),
        );
    }

    /**
     * La suma de los valores digitados, que es el total de la cabecera.
     */
    public function total(): int|float
    {
        return array_reduce($this->lines, static fn (int|float $total, RecaudoLine $line): int|float => $total + $line->amount(), 0);
    }

    /**
     * @param  array<array-key, string>  $names  código => nombre de los ingresos que se pueden usar
     * @return list<RecaudoLine>
     */
    private static function lines(string $json, array $names): array
    {
        $rows = json_decode($json, true);
        $lines = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $code = is_array($row) && is_scalar($row['ingreso'] ?? null) ? (string) $row['ingreso'] : '';
            $value = is_array($row) && is_scalar($row['valor'] ?? null) ? trim((string) $row['valor']) : '';
            if (! isset($names[$code])) {
                throw new InvalidRecaudo(self::INCOME_NOT_ALLOWED);
            }
            if (! is_numeric($value) || (float) $value <= 0) {
                throw new InvalidRecaudo(self::INVALID_VALUE);
            }
            $lines[] = new RecaudoLine($code, $names[$code], $value);
        }

        return $lines;
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
