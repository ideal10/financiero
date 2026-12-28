<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Search\SearchInput;

/**
 * Qué se certifica: las retenciones de un tipo que se le practicaron a un
 * tercero en unas fechas; todas, o una sola.
 */
final readonly class ConsultaRetenciones
{
    /**
     * @param  string  $from  Y-m-d
     * @param  string  $until  Y-m-d
     * @param  int  $retention  `tesoretenciones.id`; 0, todas las del tipo
     */
    public function __construct(
        public string $thirdParty,
        public TipoRetencion $type,
        public string $from,
        public string $until,
        public int $retention = 0,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  tercero, tipo, fecha_inicial, fecha_final y retencion (vacía, todas)
     * @param  string  $today  Y-m-d
     *
     * @throws InvalidCertificadoRetencion
     */
    public static function fromInput(array $input, string $today): self
    {
        $filters = new SearchInput($input);
        $thirdParty = $filters->text('tercero');
        if ($thirdParty === '') {
            throw new InvalidCertificadoRetencion('Elija el tercero.');
        }
        $type = TipoRetencion::tryFrom($filters->text('tipo')) ?? throw new InvalidCertificadoRetencion('Elija el tipo de retención.');

        $from = self::day($filters->date('fecha_inicial'), 'inicial');
        $until = self::day($filters->date('fecha_final'), 'final');
        if ($from > $until) {
            throw new InvalidCertificadoRetencion('La fecha inicial no puede ser mayor que la final.');
        }
        if ($until > $today) {
            throw new InvalidCertificadoRetencion('No se pueden certificar días que no han pasado: la fecha final es mayor que hoy.');
        }

        return new self($thirdParty, $type, $from, $until, $filters->number('retencion') ?? 0);
    }

    private static function day(string $date, string $name): string
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date === '' ? '0-0-0' : $date));
        if (! checkdate($month, $day, $year)) {
            throw new InvalidCertificadoRetencion("La fecha {$name} no es válida.");
        }

        return $date;
    }
}
