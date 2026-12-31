<?php

declare(strict_types=1);

namespace Modules\Administracion\Firma;

use Modules\Administracion\Fecha;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Texto;

/**
 * Un documento del catálogo Firmas pdf como se escribe en la pantalla.
 */
final readonly class FirmaForm
{
    public const int NAME_LENGTH = 200;

    /**
     * @param  list<Firmante>  $signers
     */
    public function __construct(public string $name, public int $moduleId, public string $date, public bool $active, public array $signers)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input  nombre, modulo, fecha, estado (1 activo, 2 inactivo) y firmantes, un JSON con la lista
     *
     * @throws InvalidFormulario
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $lines = json_decode($text('firmantes'), true);
        $signers = array_map(Firmante::fromInput(...), array_values(array_filter(is_array($lines) ? $lines : [], is_array(...))));
        $name = Texto::sentence($input['nombre'] ?? '');
        $errors = array_filter([
            'nombre' => match (true) {
                $name === '' => 'Escriba el nombre del documento.',
                mb_strlen($name) > self::NAME_LENGTH => 'El nombre admite hasta '.self::NAME_LENGTH.' caracteres.',
                default => '',
            },
            // El módulo Administración es el 0.
            'modulo' => ctype_digit($text('modulo')) ? '' : 'Seleccione el módulo.',
            'fecha' => Fecha::isValid($text('fecha')) ? '' : 'Escriba la fecha.',
            'estado' => in_array($text('estado'), ['1', '2'], true) ? '' : 'Seleccione el estado.',
            // Sin la lista no se sigue: guardar la reemplaza toda.
            'firmantes' => is_array($lines) ? self::signersProblem($signers) : 'No llegaron los firmantes. Recargue la página.',
        ]);

        return $errors === [] ? new self($name, (int) $text('modulo'), $text('fecha'), $text('estado') === '1', $signers) : throw InvalidFormulario::fields($errors);
    }

    /**
     * Con las mayúsculas del guardado si el nombre es el mismo.
     */
    public function keepingCaseOf(string $savedName): self
    {
        return new self(Texto::keepCase($this->name, $savedName), $this->moduleId, $this->date, $this->active, $this->signers);
    }

    /**
     * @return array{nombre: string, modulo_id: int, estado: int, fecha: string}
     */
    public function toRow(): array
    {
        return ['nombre' => $this->name, 'modulo_id' => $this->moduleId, 'estado' => $this->active ? 1 : 2, 'fecha' => $this->date];
    }

    /**
     * @param  list<Firmante>  $signers
     */
    private static function signersProblem(array $signers): string
    {
        foreach ($signers as $index => $signer) {
            if ($signer->problem() !== '') {
                return 'Firmante '.($index + 1).': '.$signer->problem();
            }
        }

        return '';
    }
}
