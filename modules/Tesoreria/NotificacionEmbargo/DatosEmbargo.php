<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Search\SearchInput;

/**
 * Lo que se escribe de un embargo al crearlo o cambiarlo, ya revisado.
 */
final readonly class DatosEmbargo
{
    public const int CONCEPT_LENGTH = 2000;

    public const int ENTITY_LENGTH = 200;

    /** El del oficio y el del proceso. */
    public const int NUMBER_LENGTH = 50;

    /** Los enteros que caben en `limite`. */
    private const int LIMIT_DIGITS = 15;

    /**
     * @param  string  $date  Y-m-d, cuándo se notificó
     * @param  string  $entity  el juzgado o la entidad que lo ordena
     * @param  string  $limit  hasta cuánto, sin comas; '0' si el oficio no lo dice
     */
    private function __construct(
        public string $thirdParty,
        public string $date,
        public string $entity,
        public string $office,
        public string $process,
        public string $limit,
        public string $concept,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  tercero, fecha, entidad, oficio, proceso, limite y observacion
     * @param  string  $today  Y-m-d
     *
     * @throws InvalidNotificacionEmbargo
     */
    public static function fromInput(array $input, string $today): self
    {
        $fields = new SearchInput($input);
        $thirdParty = $fields->text('tercero');
        $date = $fields->date('fecha');
        $concept = $fields->text('observacion');
        $texts = [];
        foreach (['entidad' => ['El juzgado o entidad', self::ENTITY_LENGTH], 'oficio' => ['El número del oficio', self::NUMBER_LENGTH], 'proceso' => ['El número del proceso', self::NUMBER_LENGTH]] as $key => [$label, $length]) {
            $texts[$key] = (string) preg_replace('/\s+/u', ' ', $fields->text($key));
            if (mb_strlen($texts[$key]) > $length) {
                throw new InvalidNotificacionEmbargo("{$label} no puede pasar de {$length} caracteres.");
            }
        }

        if ($thirdParty === '') {
            throw new InvalidNotificacionEmbargo('Elija el tercero embargado.');
        }
        [$year, $month, $day] = array_map(intval(...), explode('-', $date === '' ? '0-0-0' : $date));
        if (! checkdate($month, $day, $year)) {
            throw new InvalidNotificacionEmbargo('Escriba la fecha en que se notificó el embargo.');
        }
        if ($date > $today) {
            throw new InvalidNotificacionEmbargo('La fecha de notificación no puede ser posterior a hoy.');
        }
        if ($texts['entidad'] === '') {
            throw new InvalidNotificacionEmbargo('Escriba el juzgado o la entidad que ordena el embargo.');
        }
        $limit = $fields->text('limite') === '' ? '0' : $fields->amount('limite');
        if ($limit === null || strlen(explode('.', $limit)[0]) > self::LIMIT_DIGITS) {
            throw new InvalidNotificacionEmbargo('El valor del embargo no es válido.');
        }
        if ($concept === '' || mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidNotificacionEmbargo('Escriba la observación, de hasta '.self::CONCEPT_LENGTH.' caracteres.');
        }

        return new self($thirdParty, $date, $texts['entidad'], $texts['oficio'], $texts['proceso'], $limit, $concept);
    }

    /**
     * @return array<string, string>  columna => valor
     */
    public function toRow(): array
    {
        return [
            'cedula' => $this->thirdParty,
            'fecha' => $this->date,
            'entidad' => $this->entity,
            'oficio' => $this->office,
            'proceso' => $this->process,
            'limite' => $this->limit,
            'concepto' => $this->concept,
        ];
    }
}
