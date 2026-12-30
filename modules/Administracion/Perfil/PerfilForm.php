<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Texto;

/**
 * Los datos de un perfil como se escriben en la pantalla.
 */
final readonly class PerfilForm
{
    public const int NAME_LENGTH = 100;

    public function __construct(public string $name, public string $description, public bool $active)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  nombre, descripcion y estado (1 activo)
     *
     * @throws InvalidFormulario
     */
    public static function fromInput(array $input): self
    {
        $form = new self(Texto::sentence($input['nombre'] ?? ''), Texto::sentence($input['descripcion'] ?? ''), (string) ($input['estado'] ?? '') === '1');
        $errors = array_filter([
            'nombre' => match (true) {
                $form->name === '' => 'Escriba el nombre del perfil.',
                mb_strlen($form->name) > self::NAME_LENGTH => 'El nombre admite hasta '.self::NAME_LENGTH.' caracteres.',
                default => '',
            },
            'descripcion' => mb_strlen($form->description) > self::NAME_LENGTH ? 'La descripción admite hasta '.self::NAME_LENGTH.' caracteres.' : '',
        ]);

        return $errors === [] ? $form : throw InvalidFormulario::fields($errors);
    }

    /**
     * Con las mayúsculas del guardado si el texto es el mismo: guardar los
     * permisos no puede cambiarle el nombre al perfil.
     */
    public function keepingCaseOf(self $saved): self
    {
        return new self(Texto::keepCase($this->name, $saved->name), Texto::keepCase($this->description, $saved->description), $this->active);
    }

    /**
     * @return array<string, string>
     */
    public function auditHeader(): array
    {
        return ['Nombre' => $this->name, 'Descripción' => $this->description, 'Estado' => $this->active ? 'Activo' : 'Inactivo'];
    }
}
