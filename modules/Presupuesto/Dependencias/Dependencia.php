<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Dependencias;

/**
 * Una dependencia del presupuesto (`pptoseccion_presupuestal`): un código de
 * una vigencia, dentro de una sección presupuestal (`pptouniejecu`). El mismo
 * código se crea de nuevo cada vigencia, y lo demás del sistema guarda solo el
 * código.
 */
final readonly class Dependencia
{
    public const int LARGO_NOMBRE = 50;

    public function __construct(
        public string $codigo,
        public string $nombre,
        public string $seccion,
        public string $vigencia,
        public string $entidad,
        public bool $activa,
    ) {
    }

    /**
     * Lo que envía el formulario. El código solo se lee al crear.
     *
     * @param  array<string, mixed>  $entrada
     *
     * @throws InvalidDependencia
     */
    public static function fromInput(array $entrada): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';

        $codigo = strtoupper($texto('codigo'));
        if (preg_match('/^[0-9A-Z]{1,2}$/', $codigo) !== 1) {
            throw new InvalidDependencia('El código debe tener una o dos letras o números.', 'codigo');
        }
        $nombre = mb_strtoupper((string) preg_replace('/\s+/u', ' ', $texto('nombre')));
        if ($nombre === '') {
            throw new InvalidDependencia('Escriba el nombre.', 'nombre');
        }
        if (mb_strlen($nombre) > self::LARGO_NOMBRE) {
            throw new InvalidDependencia('El nombre no puede pasar de '.self::LARGO_NOMBRE.' caracteres.', 'nombre');
        }
        if ($texto('seccion') === '') {
            throw new InvalidDependencia('Elija la sección presupuestal.', 'seccion');
        }
        if (preg_match('/^20\d{2}$/', $texto('vigencia')) !== 1) {
            throw new InvalidDependencia('La vigencia debe ser un año de cuatro cifras.', 'vigencia');
        }
        if (! in_array($texto('estado'), ['S', 'N'], true)) {
            throw new InvalidDependencia('Elija el estado.', 'estado');
        }

        return new self($codigo, $nombre, $texto('seccion'), $texto('vigencia'), $texto('entidad'), $texto('estado') === 'S');
    }

    public static function fromRow(object $fila): self
    {
        return new self(
            (string) $fila->id_seccion_presupuestal,
            (string) $fila->nombre,
            (string) $fila->id_unidad_ejecutora,
            (string) $fila->vigencia,
            (string) $fila->aesgpriet,
            $fila->estado === 'S',
        );
    }

    /**
     * Para la auditoría: etiqueta => valor.
     *
     * @return array<string, string>
     */
    public function campos(): array
    {
        return [
            'Nombre' => $this->nombre,
            'Sección presupuestal' => $this->seccion,
            'Vigencia' => $this->vigencia,
            'Entidad AESGPRI' => $this->entidad,
            'Estado' => $this->activa ? 'Activa' : 'Inactiva',
        ];
    }

    /**
     * @return array{codigo: string, nombre: string, seccion: string, vigencia: string, entidad: string, estado: string}
     */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'seccion' => $this->seccion,
            'vigencia' => $this->vigencia,
            'entidad' => $this->entidad,
            'estado' => $this->activa ? 'S' : 'N',
        ];
    }
}
