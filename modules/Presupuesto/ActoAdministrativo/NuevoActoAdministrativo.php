<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use DateTimeImmutable;

/**
 * Un acto administrativo del presupuesto tal como lo envían Crear y Ver de
 * Presupuesto > Actos administrativos.
 *
 * Se conserva del controlador legacy: fecha, tipo de acto, tipo de acuerdo,
 * número y descripción son obligatorios; la vigencia es el año de la fecha;
 * un acto inicial guarda solo el valor inicial y una modificación solo la
 * adición, la reducción y el traslado (los demás se guardan en 0).
 *
 * Diferencias deliberadas: el número debe ser un entero de 1 a 32767 y la
 * descripción tener máximo 200 caracteres (los límites de las columnas, que
 * la pantalla legacy desbordaba o cortaba sin avisar), y ningún valor puede
 * ser negativo.
 */
final readonly class NuevoActoAdministrativo
{
    /** La descripción más larga que cabe en `ccpetacuerdos.numero_acuerdo`. */
    public const int DESCRIPTION_LENGTH = 200;

    /** El número más grande que cabe en `ccpetacuerdos.consecutivo` (SMALLINT). */
    public const int MAX_NUMBER = 32767;

    public function __construct(
        public string $date,
        public TipoActo $actType,
        public TipoAcuerdo $agreementType,
        public int $number,
        public string $description,
        public float $initial,
        public float $addition,
        public float $reduction,
        public float $transfer,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  date, act_type, agreement_type, number, description, initial, addition, reduction, transfer
     *
     * @throws InvalidActoAdministrativo con los mensajes de cada campo
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => trim((string) ($input[$key] ?? ''));
        $errors = [];

        $date = $text('date');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($date === '') {
            $errors['date'][] = 'La fecha es obligatoria.';
        } elseif ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            $errors['date'][] = 'La fecha no es válida.';
        }

        $actType = TipoActo::tryFrom((int) $text('act_type'));
        if ($actType === null) {
            $errors['act_type'][] = 'Seleccione el tipo de acto.';
        }

        $agreementType = TipoAcuerdo::tryFrom($text('agreement_type'));
        if ($agreementType === null) {
            $errors['agreement_type'][] = 'Seleccione el tipo de acuerdo.';
        }

        $number = $text('number');
        if ($number === '') {
            $errors['number'][] = 'El número es obligatorio.';
        } elseif (preg_match('/^\d+$/', $number) !== 1 || (int) $number < 1 || (int) $number > self::MAX_NUMBER) {
            $errors['number'][] = 'El número debe ser un entero entre 1 y '.self::MAX_NUMBER.'.';
        }

        $description = $text('description');
        if ($description === '') {
            $errors['description'][] = 'La descripción es obligatoria.';
        } elseif (mb_strlen($description) > self::DESCRIPTION_LENGTH) {
            $errors['description'][] = 'La descripción no puede tener más de '.self::DESCRIPTION_LENGTH.' caracteres.';
        }

        $values = [];
        foreach (['initial', 'addition', 'reduction', 'transfer'] as $key) {
            $raw = str_replace(',', '', $text($key));
            $value = $raw === '' ? 0.0 : (is_numeric($raw) ? (float) $raw : null);
            if ($value === null || $value < 0) {
                $errors[$key][] = 'El valor debe ser un número mayor o igual a cero.';
                $value = 0.0;
            }
            $values[$key] = $value;
        }

        if ($errors !== []) {
            throw new InvalidActoAdministrativo('Por favor, revise los campos.', $errors);
        }

        $initial = $agreementType === TipoAcuerdo::Inicial;

        return new self(
            $date,
            $actType,
            $agreementType,
            (int) $number,
            $description,
            $initial ? $values['initial'] : 0.0,
            $initial ? 0.0 : $values['addition'],
            $initial ? 0.0 : $values['reduction'],
            $initial ? 0.0 : $values['transfer'],
        );
    }

    public function fiscalYear(): string
    {
        return substr($this->date, 0, 4);
    }
}
