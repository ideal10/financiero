<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\ApiException;
use AMS\PropertyTax;

/** The AMS account statements the agreements are made from. */
final readonly class EstadosCuentaAms
{
    public function __construct(private PropertyTax $ams = new PropertyTax())
    {
    }

    /**
     * @return array<string, mixed> the statement as AMS sends it
     *
     * @throws InvalidAcuerdo
     */
    public function find(int $consecutive): array
    {
        try {
            return self::withYearAmounts($this->ams->getAccountStatement($consecutive));
        } catch (ApiException $e) {
            throw new InvalidAcuerdo($e->isMissing() ? "El estado de cuenta {$consecutive} no existe en AMS." : $e->forStaff(), previous: $e);
        }
    }

    /**
     * The statements of today nobody has used yet, for the screen to choose:
     * each assessment with the amounts an agreement charges for it.
     *
     * @return list<array<string, mixed>>
     *
     * @throws InvalidAcuerdo
     */
    public function available(): array
    {
        try {
            $statements = $this->ams->getUnconvertedAccountStatements(true);
        } catch (ApiException $e) {
            throw new InvalidAcuerdo($e->forStaff(), previous: $e);
        }

        return array_map(static function (array $statement): array {
            $years = self::years(self::withYearAmounts($statement));
            $assessments = array_filter($statement['assessments'] ?? [], static fn (array $assessment): bool => isset($years[(int) $assessment['fiscal_year']]));

            return ['assessments' => array_values(array_map(
                static fn (array $assessment): array => [...$assessment, 'amounts' => $years[(int) $assessment['fiscal_year']], 'is_checked' => true],
                $assessments,
            ))] + $statement;
        }, array_values($statements));
    }

    /**
     * @param  array<string, mixed>  $statement
     * @return array<int, VigenciaAcuerdo> by fiscal year
     *
     * @throws InvalidAcuerdo
     */
    public static function years(array $statement): array
    {
        $delays = array_column($statement['assessments'] ?? [], 'days_of_delay', 'fiscal_year');
        $years = array_map(static fn (array $row): VigenciaAcuerdo => VigenciaAcuerdo::fromAms($row, (int) ($delays[$row['fiscal_year'] ?? 0] ?? 0)), $statement['year_amounts']);

        return array_column($years, null, 'fiscalYear');
    }

    /**
     * An AMS from before the whole pesos does not send them. It could not annul
     * by its key an invoice it makes either.
     *
     * @param  array<string, mixed>  $statement
     * @return array<string, mixed>
     */
    private static function withYearAmounts(array $statement): array
    {
        return is_array($statement['year_amounts'] ?? null) ? $statement : throw new InvalidAcuerdo('El AMS de esta entidad todavía no está actualizado para los acuerdos de pago.');
    }
}
