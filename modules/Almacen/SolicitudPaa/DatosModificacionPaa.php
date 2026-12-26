<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use Modules\Almacen\Adquisiciones\DatosPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\RegistroPaaRecorder;
use Modules\Almacen\Adquisiciones\TextoPaa;

/**
 * What a modification request proposes: the whole entry as it would be, by
 * the rules of the plan's own form, and why.
 */
final readonly class DatosModificacionPaa
{
    public function __construct(public DatosPaa $entry, public string $reason)
    {
    }

    /**
     * Reads the plan form's fields (DatosPaa::fromInput()) and reason.
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        return new self(DatosPaa::fromInput($input), is_scalar($input['reason'] ?? null) ? TextoPaa::line((string) $input['reason']) : '');
    }

    /**
     * A saved proposal. The user already confirmed it when it repeats
     * another entry.
     *
     * @param  array<string, mixed>  $row  of `inve_solicitud_paa_cambio`
     * @param  list<string>  $codes
     */
    public static function fromRow(array $row, array $codes, string $reason): self
    {
        $responsible = DatosPaa::splitResponsible((string) $row['contacto_respon']);

        return new self(DatosPaa::fromInput([
            'registered_on' => $row['fecharegistro'],
            'start_date' => $row['fechaestinicio'],
            'months' => $row['duracionest'],
            'days' => $row['dias'],
            'description' => $row['descripcion'],
            'method' => $row['modalidad'],
            'source' => $row['fuente'],
            'total' => $row['valortotalest'],
            'current_year' => $row['valorestvigactual'],
            'future_years' => $row['requierevigfut'],
            'future_status' => $row['estadovigfut'],
            'responsible_name' => $responsible['name'],
            'responsible_position' => $responsible['position'],
            'codes' => implode(' ', $codes),
            'accepts_existing' => '1',
        ]), $reason);
    }

    /**
     * @param  list<string>  $codesInUse  see SaldoPaaQuery::codesInUse()
     *
     * @throws InvalidPaa with the first thing to correct
     */
    public function assertValid(Paa $entry, SaldoPaa $balance, array $codesInUse, PaaCatalog $catalog): void
    {
        if ($this->reason === '') {
            throw new InvalidPaa('Escriba el motivo de la modificación.');
        }
        if (mb_strlen($this->reason) > RegistroPaaRecorder::REASON_LENGTH) {
            throw new InvalidPaa('El motivo de la modificación admite hasta '.RegistroPaaRecorder::REASON_LENGTH.' caracteres.');
        }

        $line = $this->entry->line;
        if ($line->currentYear !== null && $line->currentYear < $balance->minimum()) {
            throw new InvalidPaa('El valor en la vigencia no puede ser menor que $'.number_format($balance->minimum(), 2).': el PAA tiene $'
                .number_format($balance->certified, 2).' certificados y $'.number_format($balance->pending, 2).' en solicitudes pendientes.');
        }
        // Only the entry's own codes: one that is no longer there cannot be missing.
        $removed = array_diff(array_intersect($entry->codes, $codesInUse), $line->codes);
        if ($removed !== []) {
            throw new InvalidPaa('No se pueden quitar códigos ya certificados o en solicitudes pendientes: '.implode(', ', $removed).'.');
        }

        // Last: a repeated entry is only asked about when everything else is right.
        $this->entry->assertValid($catalog->validator([$line], $entry->fiscalYear, $entry->id));
    }
}
