<?php

declare(strict_types=1);

namespace Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\PlantillaContrato;

/**
 * The values the Word templates of a contract registration are filled
 * with (${CONTRATO_NUMERO}, ${VALOR}…), from the saved registration, as
 * registroMinuta_controller.php and registroActaInicio_controller.php
 * filled them from the fields the screen posted.
 *
 * Kept quirks, each with a test:
 * - the term always reads "<months> meses y <days> días", zero days
 *   included (the edit screen sent the days as text, so the legacy check
 *   for 0 never matched);
 * - the value is written with comma thousands and the decimals it has,
 *   with a "$" only in the minuta;
 * - dates are written with the month's capitalised name: "a los 21 días
 *   del mes de Noviembre de 2026." to sign, " del 17 de Noviembre del 2026"
 *   for the CDP, the RP and the registration;
 * - the minuta marks PRO when the contract type is professional services,
 *   else GES; its activities are the free items, "1. <description>, ";
 * - the start record leaves FORMA_PAGO empty (the legacy controller never
 *   read it).
 *
 * Deliberate difference, with a test: the amount in words is in capitals
 * with its accents (strtoupper() left "millón" as "MILLóN").
 */
final class PlantillaContratoFields
{
    private const array MONTHS = [
        '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
        '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre',
    ];

    /**
     * @param  array<string, mixed>  $registration  as RegistroContratoQuery::find() returns it
     * @param  array{contractor: array{documentType: string, address: string, phone: string, email: string, issuedIn: string, accountType: string, accountNumber: string, bank: string}, budgetText: string, rp: array{number: string, date: string}|null}  $printData  as RegistroContratoQuery::printData() returns it
     * @param  string  $amountInWords  the value in words (conversor.php's convertir())
     * @return array<string, string> by placeholder
     */
    public static function for(PlantillaContrato $template, array $registration, array $printData, string $amountInWords): array
    {
        $contractor = $printData['contractor'];
        $document = (string) $registration['thirdParty'];
        $contractType = TipoContrato::labelOf((int) $registration['contractType']);
        $common = [
            'CONTRATO_NUMERO' => (string) $registration['contractNumber'],
            'CONTRATISTA' => (string) $registration['thirdPartyName'],
            'CEDULA' => $document,
            'OBJETO' => (string) $registration['purpose'],
            'VALOR_LETRAS' => mb_strtoupper($amountInWords),
            'PLAZO' => $registration['months'].' meses y '.$registration['days'].' días',
            'FECHA' => self::dmy((string) $registration['startDate']),
            'EXPEDIDA' => ' Expedida en '.$contractor['issuedIn'],
            'IDENTIFICADO' => $contractor['documentType'].' No. '.$document.' expedida en '.$contractor['issuedIn'],
            'INFO_RUBRO' => $printData['budgetText'],
            'COD_CDP' => (string) $registration['cdp'],
            'FECHA_CDP' => self::longDate((string) $registration['cdpDate']),
            'SE_FIRMA' => self::signedOn((string) $registration['date']),
            'TIPO_CONTRATO' => $contractType,
            'COD_AREA' => $registration['supervisorPost'].' ',
        ];

        if ($template === PlantillaContrato::ServicesContract) {
            $isProfessional = str_contains(mb_strtolower($contractType), 'profesionales');

            return [
                ...$common,
                'DIRECCION' => $contractor['address'],
                'TELEFONO' => $contractor['phone'],
                'EMAIL' => $contractor['email'],
                'VALOR' => '$'.self::amount((float) $registration['value']),
                'FORMA_PAGO' => (string) $registration['paymentTerms'],
                'INFO_BANCO' => $contractor['accountType'].' No. '.$contractor['accountNumber'].' del banco '.$contractor['bank'],
                'PRO' => $isProfessional ? 'X' : '',
                'GES' => $isProfessional ? '' : 'X',
                'ACTIVIDADES' => self::activities($registration['items']),
            ];
        }

        $rp = $printData['rp'];

        return [
            ...$common,
            'VALOR' => self::amount((float) $registration['value']),
            'FORMA_PAGO' => '',
            'COD_RP' => $rp['number'] ?? '',
            'FECHA_RP' => $rp === null ? '' : self::longDate($rp['date']),
            'FECHA_REGISTRO' => self::longDate((string) $registration['date']),
            'SUPERVISOR' => (string) $registration['supervisorName'],
            'FECHA_TERMINA' => self::dmy((string) $registration['endDate']),
        ];
    }

    /**
     * The downloaded file's name, after the contractor.
     */
    public static function fileName(PlantillaContrato $template, string $contractorName): string
    {
        $prefix = $template === PlantillaContrato::ServicesContract ? 'Contrato_CPS_' : 'ACTA_INICIO_';

        return $prefix.preg_replace('/\s+/', '_', $contractorName).'.docx';
    }

    /**
     * Comma thousands and up to two of the decimals the value has, as the
     * legacy screen's formatNumber() wrote it.
     */
    public static function amount(float $value): string
    {
        $parts = explode('.', (string) $value);
        $integer = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $parts[0]);

        return isset($parts[1]) ? $integer.'.'.substr($parts[1], 0, 2) : $integer;
    }

    /**
     * @param  list<array{description: string}>  $items
     */
    private static function activities(array $items): string
    {
        $text = '';
        foreach ($items as $index => $item) {
            $text .= ($index + 1).'. '.$item['description'].', ';
        }

        return $text;
    }

    /**
     * " del 17 de Noviembre del 2026", '' without a date.
     */
    private static function longDate(string $date): string
    {
        [$year, $month, $day] = array_pad(explode('-', $date), 3, '');

        return isset(self::MONTHS[$month]) ? " del {$day} de ".self::MONTHS[$month]." del {$year}" : '';
    }

    /**
     * "a los 21 días del mes de Noviembre de 2026.", '' without a date.
     */
    private static function signedOn(string $date): string
    {
        [$year, $month, $day] = array_pad(explode('-', $date), 3, '');

        return isset(self::MONTHS[$month]) ? "a los {$day} días del mes de ".self::MONTHS[$month]." de {$year}." : '';
    }

    private static function dmy(string $date): string
    {
        return $date === '' ? '' : implode('/', array_reverse(explode('-', $date)));
    }
}
