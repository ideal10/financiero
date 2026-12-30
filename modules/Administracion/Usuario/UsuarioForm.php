<?php

declare(strict_types=1);

namespace Modules\Administracion\Usuario;

use App\Identity\User;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Texto;

/**
 * Los datos de un usuario como se escriben en la pantalla. La contraseña
 * llega ya cifrada; null es que no se cambia, igual que la foto.
 */
final readonly class UsuarioForm
{
    public const int PASSWORD_LENGTH = 8;

    /** Lo que cabe en cada columna. */
    private const array LENGTHS = ['nombre' => 100, 'usuario' => 50, 'documento' => 20, 'correo' => 200];

    public function __construct(
        public string $name,
        public string $username,
        public string $document,
        public string $email,
        public int $roleId,
        public bool $active,
        public ?string $passwordHash = null,
        public ?string $photo = null,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input  nombre, usuario, documento, correo, perfil y estado (1 activo)
     * @param  string  $password  como la compara el inicio de sesión; '' no la cambia
     * @param  callable(string): string  $hash
     *
     * @throws InvalidFormulario
     */
    public static function fromInput(array $input, string $password, callable $hash, ?string $photo = null, bool $isNew = false): self
    {
        $form = new self(
            Texto::sentence($input['nombre'] ?? ''),
            mb_strtoupper(Texto::clean($input['usuario'] ?? '')),
            Texto::clean($input['documento'] ?? ''),
            Texto::clean($input['correo'] ?? ''),
            (int) Texto::clean($input['perfil'] ?? ''),
            (string) ($input['estado'] ?? '') === '1',
            $password === '' ? null : $hash($password),
            $photo,
        );
        $values = ['nombre' => $form->name, 'usuario' => $form->username, 'documento' => $form->document, 'correo' => $form->email];
        $errors = array_filter([
            'nombre' => $form->name === '' ? 'Escriba el nombre.' : '',
            'usuario' => $form->username === '' ? 'Escriba el usuario con el que inicia sesión.' : '',
            'documento' => $form->document === '' ? 'Escriba el número de documento.' : '',
            'correo' => filter_var($form->email, FILTER_VALIDATE_EMAIL) === false ? 'Escriba un correo válido.' : '',
            'perfil' => $form->roleId <= 0 ? 'Seleccione el perfil.' : '',
            'contrasena' => ($isNew || $password !== '') && mb_strlen($password) < self::PASSWORD_LENGTH ? 'La contraseña debe tener al menos '.self::PASSWORD_LENGTH.' caracteres.' : '',
        ]);
        foreach (self::LENGTHS as $field => $length) {
            if (! isset($errors[$field]) && mb_strlen($values[$field]) > $length) {
                $errors[$field] = "Admite hasta {$length} caracteres.";
            }
        }

        return $errors === [] ? $form : throw InvalidFormulario::fields($errors);
    }

    /**
     * Con las mayúsculas del guardado si el nombre es el mismo.
     */
    public function keepingCaseOf(User $saved): self
    {
        return new self(Texto::keepCase($this->name, $saved->displayName), Texto::keepCase($this->username, $saved->username), $this->document, $this->email, $this->roleId, $this->active, $this->passwordHash, $this->photo);
    }
}
