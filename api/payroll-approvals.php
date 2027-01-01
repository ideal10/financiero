<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\GestionHumana\Aprobacion\NominasAprobadas;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * Whether a payroll of a month (`fiscal_year` and `month`) is approved here,
 * and which. AMS asks before it voids the payroll sheet of the month: nothing
 * here says which sheet a payroll was made from, so any approved one of the
 * month counts (NominasAprobadas).
 */
AmsEndpoint::get('payroll-approvals', static function (AmsRequest $request): AmsAnswer {
    $number = static fn (string $field, int $min, int $max): int => filter_var($request->input[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
        ?: throw new InvalidPayloadException("{$field} debe ser un número entre {$min} y {$max}.");
    $year = $number('fiscal_year', 1900, 9999);
    $month = $number('month', 1, 12);

    $payrolls = (new NominasAprobadas(Database::connection()))->del($year, $month);

    return AmsAnswer::done('listed', 'Nóminas aprobadas.', [
        'fiscal_year' => $year,
        'month' => $month,
        'approved' => $payrolls !== [],
        'payrolls' => array_map(static fn (array $payroll): array => ['id_nom' => $payroll['id'], 'state' => $payroll['estado'], 'approved' => true], $payrolls),
    ]);
});
