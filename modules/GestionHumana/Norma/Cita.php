<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * Una norma cargada para un concepto: su nombre, el artículo, la página oficial
 * donde se lee y qué dice. Con vigencia, solo rige ese año.
 */
final readonly class Cita
{
    /** campo => [nombre en la pantalla, largo máximo] */
    private const array TEXTOS = [
        'norma' => ['Norma', 150],
        'articulo' => ['Artículo', 100],
        'enlace' => ['Enlace', 300],
        'dice' => ['Qué dice', 500],
    ];

    /** Entidades públicas que publican normas en un sitio que no es .gov.co. */
    private const array OTROS_SITIOS = ['sena.edu.co', 'esap.edu.co'];

    public function __construct(
        public ConceptoNorma $concepto,
        public ?int $vigencia,
        public string $norma,
        public string $articulo,
        public string $enlace,
        public string $dice,
        public bool $activa = true,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  concepto, vigencia (vacía si rige siempre), norma, articulo, enlace y dice
     *
     * @throws InvalidCita
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (string $campo): string => is_scalar($input[$campo] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', (string) $input[$campo])) : '';

        $concepto = ConceptoNorma::tryFrom($texto('concepto')) ?? throw new InvalidCita('Escoja el concepto.', 'concepto');
        $vigencia = $texto('vigencia');
        if ($vigencia !== '' && preg_match('/^20\d{2}$/D', $vigencia) !== 1) {
            throw new InvalidCita('Escriba la vigencia con cuatro cifras, o déjela vacía si rige siempre.', 'vigencia');
        }
        if ($vigencia !== '' && ! $concepto->cambiaCadaAnio()) {
            throw new InvalidCita('Este concepto no cambia cada año: deje la vigencia vacía.', 'vigencia');
        }
        foreach (self::TEXTOS as $campo => [$nombre, $largo]) {
            if ($texto($campo) === '') {
                throw new InvalidCita("{$nombre}: es obligatorio.", $campo);
            }
            if (mb_strlen($texto($campo)) > $largo) {
                throw new InvalidCita("{$nombre}: no puede pasar de {$largo} caracteres.", $campo);
            }
        }
        if (! self::esOficial($texto('enlace'))) {
            throw new InvalidCita('Enlace: debe ser una página oficial (.gov.co, SENA o ESAP) y empezar por http:// o https://.', 'enlace');
        }

        return new self($concepto, $vigencia === '' ? null : (int) $vigencia, $texto('norma'), $texto('articulo'), $texto('enlace'), $texto('dice'));
    }

    /** Null si el concepto ya no existe en el código. */
    public static function fromRow(object $fila): ?self
    {
        $concepto = ConceptoNorma::tryFrom((string) $fila->concepto);

        return $concepto === null ? null : new self(
            $concepto,
            $fila->vigencia === null ? null : (int) $fila->vigencia,
            (string) $fila->norma,
            (string) $fila->articulo,
            (string) $fila->enlace,
            (string) $fila->dice,
            $fila->estado === 'S',
        );
    }

    public function conEstado(bool $activa): self
    {
        return new self($this->concepto, $this->vigencia, $this->norma, $this->articulo, $this->enlace, $this->dice, $activa);
    }

    /**
     * @return array{concepto: string, vigencia: int|null, norma: string, articulo: string, enlace: string, dice: string, estado: string}
     */
    public function toRow(): array
    {
        return [
            'concepto' => $this->concepto->value, 'vigencia' => $this->vigencia, 'norma' => $this->norma, 'articulo' => $this->articulo,
            'enlace' => $this->enlace, 'dice' => $this->dice, 'estado' => $this->activa ? 'S' : 'N',
        ];
    }

    /**
     * Los campos con su nombre, para la auditoría.
     *
     * @return array<string, string>
     */
    public function campos(): array
    {
        return [
            'Concepto' => $this->concepto->titulo(),
            'Vigencia' => $this->vigencia === null ? 'Rige siempre' : (string) $this->vigencia,
            'Norma' => $this->norma, 'Artículo' => $this->articulo, 'Enlace' => $this->enlace, 'Qué dice' => $this->dice,
            'Estado' => $this->activa ? 'Activa' : 'Inactiva',
        ];
    }

    /** El sitio se compara completo: "gov.co.otro.com" y "https://gov.co@otro.com" no pasan. */
    private static function esOficial(string $enlace): bool
    {
        if (preg_match('~^https?://((?:[a-z0-9-]+\.)+[a-z]+)(?:[/?#][^\s\\\\<>"]*)?$~iD', $enlace, $partes) !== 1) {
            return false;
        }

        return array_any(['gov.co', ...self::OTROS_SITIOS], static fn (string $sitio): bool => str_ends_with('.'.strtolower($partes[1]), '.'.$sitio));
    }
}
