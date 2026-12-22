<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

/**
 * What the list says of a filing: its state, whether it is concluded, its
 * deadline and its answer date, from `estado` (AN waiting for an answer, AC
 * answered, LN to be read, LS read), `estado2` (0 untouched, 2 seen or
 * answered by a responsible, 3 annulled), the deadline and the answer date,
 * as plan-acradicacionbuscar.php worked them out.
 *
 * Kept on purpose, each with a test: a filing answered on its very deadline
 * is shown as "Vencida", and so is a pending one on that day (the
 * "Vencidos" filter does not list the first, see RadicacionSearch); a
 * read-only filing shows no deadline even when its type set one; an
 * annulled filing keeps whether it was concluded.
 *
 * Fixed, with a test: an answered filing without deadline shows its own
 * answer date (the legacy list showed the previous row's or 1970).
 */
final readonly class EstadoRadicado
{
    public const string ANNULLED = '3';

    public const string TOUCHED = '2';

    /** The lights of the legacy list: red, yellow, green and off. */
    public const string DANGER = 'danger';

    public const string WARNING = 'warning';

    public const string SUCCESS = 'success';

    public const string OFF = 'primary';

    private function __construct(
        public string $label,
        public string $light,
        public bool $concluded,
        public string $limitLabel,
        public string $answeredLabel,
        public bool $editable,
        public bool $annullable,
    ) {
    }

    /**
     * @param  string  $limit  Y-m-d; empty or 0000-00-00 for none
     * @param  string  $answered  Y-m-d of the answer, empty when there is none
     * @param  string  $today  Y-m-d
     */
    public static function of(string $status, string $status2, string $limit, string $answered, string $today): self
    {
        $hasLimit = $limit !== '' && $limit !== PlazoRespuesta::NO_LIMIT;
        $answered = $answered === PlazoRespuesta::NO_LIMIT ? '' : $answered;

        [$label, $light, $concluded] = match ($status) {
            'AC' => $hasLimit && $answered !== '' && $limit <= $answered ? ['Vencida', self::DANGER, true] : ['Contestada', self::SUCCESS, true],
            'LS' => ['Revisada', self::SUCCESS, true],
            'LN' => ['Pendiente', self::WARNING, false],
            'AN' => $hasLimit && $limit <= $today ? ['Vencida', self::DANGER, false] : ['Sin responder', self::WARNING, false],
            default => ['Sin estado', self::OFF, false],
        };
        if ($status2 === self::ANNULLED) {
            [$label, $light] = ['Anulado', self::OFF];
        }
        $readOnly = $status === 'LS' || $status === 'LN';

        return new self(
            $label,
            $light,
            $concluded,
            $hasLimit && ! $readOnly ? self::displayDate($limit) : 'Sin límite',
            $readOnly ? 'Solo lectura' : ($status === 'AC' ? self::displayDate($answered) : ''),
            ! in_array($status2, [self::TOUCHED, self::ANNULLED], true),
            $status2 !== self::ANNULLED,
        );
    }

    public function concludedLabel(): string
    {
        return $this->concluded ? 'Concluida' : 'No concluida';
    }

    /**
     * Y-m-d → d/m/Y; anything else as it is, a zero date empty.
     */
    public static function displayDate(string $date): string
    {
        if ($date === PlazoRespuesta::NO_LIMIT) {
            return '';
        }

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
