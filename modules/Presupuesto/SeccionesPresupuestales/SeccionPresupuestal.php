<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeccionesPresupuestales;

/**
 * Una sección presupuestal (`pptouniejecu`), con su código CUIPO. Agrupa las
 * dependencias y no cambia con la vigencia.
 */
final readonly class SeccionPresupuestal
{
    public const int LARGO_NOMBRE = 100;

    /** `pptouniejecu.entidad` => nombre. */
    public const array TIPOS = ['S' => 'Interna', 'N' => 'Externa'];

    /** El nombre se guarda sin tildes, eñes, comas ni punto y coma, como en la legacy. */
    private const array REEMPLAZOS = [
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I', 'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Ö' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ñ' => 'N', 'Ç' => 'C', ',' => '', ';' => '',
    ];

    public function __construct(
        public string $codigo,
        public string $nombre,
        public string $tipo,
        public bool $activa,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidSeccionPresupuestal
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        $codigo = strtoupper($texto('codigo'));
        if (preg_match('/^[0-9A-Z]{1,2}$/', $codigo) !== 1) {
            throw new InvalidSeccionPresupuestal('El código CUIPO debe tener una o dos letras o números.', 'codigo');
        }
        $nombre = trim(strtr(mb_strtoupper((string) preg_replace('/\s+/u', ' ', $texto('nombre'))), self::REEMPLAZOS));
        if ($nombre === '') {
            throw new InvalidSeccionPresupuestal('Escriba el nombre.', 'nombre');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidSeccionPresupuestal('El nombre no puede pasar de '.self::LARGO_NOMBRE.' caracteres.', 'nombre');
        }
        if (! isset(self::TIPOS[$texto('tipo')])) {
            throw new InvalidSeccionPresupuestal('Elija el tipo de entidad.', 'tipo');
        }
        if (! in_array($texto('estado'), ['S', 'N'], true)) {
            throw new InvalidSeccionPresupuestal('Elija el estado.', 'estado');
        }

        return new self($codigo, $nombre, $texto('tipo'), $texto('estado') === 'S');
    }

    public static function fromRow(object $fila): self
    {
        return new self((string) $fila->id_cc, (string) $fila->nombre, (string) $fila->entidad, $fila->estado === 'S');
    }

    /**
     * Para la auditoría: etiqueta => valor.
     *
     * @return array<string, string>
     */
    public function campos(): array
    {
        return [
            'Código CUIPO' => $this->codigo,
            'Nombre' => $this->nombre,
            'Tipo de entidad' => self::TIPOS[$this->tipo] ?? $this->tipo,
            'Estado' => $this->activa ? 'Activa' : 'Inactiva',
        ];
    }

    /**
     * @return array{codigo: string, nombre: string, tipo: string, estado: string}
     */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'nombre' => $this->nombre, 'tipo' => $this->tipo, 'estado' => $this->activa ? 'S' : 'N'];
    }
}
