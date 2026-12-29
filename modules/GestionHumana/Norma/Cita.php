<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Norma;

/**
 * Una norma de un concepto: su nombre, el artículo, la página oficial donde se
 * lee y qué dice. Con vigencia, solo rige ese año. El id es el de ideal-10.com.
 */
final readonly class Cita
{
    /** campo => largo máximo, el de su columna */
    private const array TEXTOS = ['norma' => 150, 'articulo' => 100, 'enlace' => 300, 'dice' => 500];

    /** Entidades públicas que publican normas en un sitio que no es .gov.co. */
    private const array OTROS_SITIOS = ['sena.edu.co', 'esap.edu.co'];

    public function __construct(
        public int $id,
        public ConceptoNorma $concepto,
        public ?int $vigencia,
        public string $norma,
        public string $articulo,
        public string $enlace,
        public string $dice,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $dato  id, concepto, vigencia (null si rige siempre), norma, articulo, enlace y dice
     *
     * @throws InvalidCita si no se puede mostrar: el enlace, sobre todo, lo abre el usuario
     */
    public static function fromApi(array $dato): self
    {
        $texto = static fn (string $campo): string => is_scalar($dato[$campo] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', (string) $dato[$campo])) : '';

        if (preg_match('/^[1-9]\d{0,8}$/D', $texto('id')) !== 1) {
            throw new InvalidCita('no tiene id');
        }
        $concepto = ConceptoNorma::tryFrom($texto('concepto')) ?? throw new InvalidCita('esta versión no tiene el concepto "'.$texto('concepto').'"');
        $vigencia = $texto('vigencia');
        if ($vigencia !== '' && preg_match('/^20\d{2}$/D', $vigencia) !== 1) {
            throw new InvalidCita('la vigencia no tiene cuatro cifras');
        }
        if ($vigencia !== '' && ! $concepto->cambiaCadaAnio()) {
            throw new InvalidCita('el concepto no cambia cada año y trae vigencia');
        }
        foreach (self::TEXTOS as $campo => $largo) {
            if ($texto($campo) === '' || mb_strlen($texto($campo)) > $largo) {
                throw new InvalidCita("{$campo} está vacío o pasa de {$largo} caracteres");
            }
        }
        if (! self::esOficial($texto('enlace'))) {
            throw new InvalidCita('el enlace no es de una página oficial');
        }

        return new self((int) $texto('id'), $concepto, $vigencia === '' ? null : (int) $vigencia, $texto('norma'), $texto('articulo'), $texto('enlace'), $texto('dice'));
    }

    /** Null si esta versión no tiene el concepto. */
    public static function fromRow(object $fila): ?self
    {
        $concepto = ConceptoNorma::tryFrom((string) $fila->concepto);

        return $concepto === null ? null : new self(
            (int) $fila->id,
            $concepto,
            $fila->vigencia === null ? null : (int) $fila->vigencia,
            (string) $fila->norma,
            (string) $fila->articulo,
            (string) $fila->enlace,
            (string) $fila->dice,
        );
    }

    /**
     * @return array{id: int, concepto: string, vigencia: int|null, norma: string, articulo: string, enlace: string, dice: string}
     */
    public function toRow(): array
    {
        return ['concepto' => $this->concepto->value] + get_object_vars($this);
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
