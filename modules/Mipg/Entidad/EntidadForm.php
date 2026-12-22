<?php

declare(strict_types=1);

namespace Modules\Mipg\Entidad;

use Modules\Mipg\InvalidParametroMipg;

/**
 * The data of the entity (`configbasica`) as the form sends it, and what each
 * field is. The fields the legacy page did not demand stay optional, though
 * it marked them all with an asterisk.
 */
final readonly class EntidadForm
{
    /** The typed fields: name => [column, label, longest text, whether it is required]. */
    public const array TEXTS = [
        'razon_social' => ['razonsocial', 'Razón social', 200, true],
        'nit' => ['nit', 'NIT', 30, true],
        'sigla' => ['sigla', 'Sigla', 20, true],
        'direccion' => ['direccion', 'Dirección', 150, true],
        'telefono' => ['telefono', 'Teléfono', 100, false],
        'email' => ['email', 'Correo electrónico', 100, false],
        'web' => ['web', 'Página web', 100, false],
        'igac' => ['igac', 'Código IGAC', 30, false],
        'cgr' => ['codcontaduria', 'Código CGR', 20, false],
    ];

    /** The fields with a list: name => [column, label, value => text]. Those with '' may be left without choosing. */
    public const array CHOICES = [
        'tipo_entidad' => ['tipo_entidad', 'Tipo de entidad', ['' => 'Sin definir', 'EG' => 'Entidad de gobierno', 'EO' => 'Empresas y otros', 'RG' => 'Regalías', 'RS' => 'Resguardos']],
        'orden' => ['orden', 'Orden', ['' => 'Sin definir', 'Nacional' => 'Nacional', 'Dptal' => 'Departamental', 'Mnpal' => 'Municipal']],
        'liquidacion' => ['liquidacion', 'Liquidación', ['' => 'Sin definir', 'S' => 'Sí', 'N' => 'No']],
        'version' => ['version', 'Versión de Ideal', ['1' => 'Versión 1', '2' => 'Versión 2']],
        'area' => ['area', 'Presupuesto por áreas', ['S' => 'Sí', 'N' => 'No']],
        'redondeo' => ['redondeo_miles', 'Redondeo a miles', ['S' => 'Sí', 'N' => 'No']],
        'restriccion' => ['restriccion_fechas', 'Restricción de fechas', ['S' => 'Sí', 'N' => 'No']],
    ];

    /** The third parties: name => [column of the document, column of the name, label]. */
    public const array THIRD_PARTIES = [
        'representante' => ['cedulareplegal', 'representante', 'Representante legal'],
        'arl' => ['arl_doc', 'arl_nombre', 'ARL'],
        'icbf' => ['icbf_doc', 'icbf_nombre', 'ICBF'],
        'sena' => ['sena_doc', 'sena_nombre', 'SENA'],
        'institutos' => ['istec_doc', 'istec_nombre', 'Institutos técnicos'],
        'caja' => ['cajac_doc', 'cajac_nombre', 'Caja de compensación'],
        'esap' => ['esap_cod', 'esap_nombre', 'ESAP'],
    ];

    /** The operators of the payroll sheet AMS knows. */
    public const array OPERATORS = ['SOI', 'Asopagos', 'Aportes En Linea'];

    /**
     * @param  array<string, string>  $texts  by the names of TEXTS
     * @param  array<string, string>  $choices  by the names of CHOICES
     * @param  array<string, string>  $documents  by the names of THIRD_PARTIES; '' for none
     * @param  array<int, string>  $emails  module => its e-mail
     * @param  string  $operator  '' leaves the operator as it is
     *
     * @throws InvalidParametroMipg
     */
    public function __construct(
        public array $texts,
        public array $choices,
        public string $department,
        public string $municipality,
        public array $documents,
        public array $emails = [],
        public string $operator = '',
    ) {
        foreach (self::TEXTS as $name => [, $label, $length, $isRequired]) {
            if ($isRequired && $texts[$name] === '') {
                throw new InvalidParametroMipg("Falta: {$label}.");
            }
            if (mb_strlen($texts[$name]) > $length) {
                throw new InvalidParametroMipg("{$label} no puede tener más de {$length} caracteres.");
            }
        }
        if ($department === '' || $department === '0') {
            throw new InvalidParametroMipg('Falta: Departamento.');
        }
        if ($municipality === '' || $municipality === '0') {
            throw new InvalidParametroMipg('Falta: Municipio.');
        }
        if ($operator !== '' && ! in_array($operator, self::OPERATORS, true)) {
            throw new InvalidParametroMipg('El operador de planilla no es válido.');
        }
    }

    /**
     * Reads the fields by their names, departamento, municipio, operador and
     * correos (JSON, module => e-mail).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidParametroMipg
     */
    public static function fromInput(array $input): self
    {
        $text = fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
        $read = fn (array $fields): array => array_combine(array_keys($fields), array_map($text, array_keys($fields)));
        $emails = json_decode($text('correos'), true);

        return new self(
            $read(self::TEXTS),
            $read(self::CHOICES),
            $text('departamento'),
            $text('municipio'),
            $read(self::THIRD_PARTIES),
            array_map(fn (mixed $email): string => trim((string) $email), array_filter(is_array($emails) ? $emails : [], is_scalar(...))),
            $text('operador'),
        );
    }
}
