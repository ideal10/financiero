<?php

declare(strict_types=1);

namespace Modules\GestionHumana\ParametrosNomina;

use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Catalogo\EntradaNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\Norma\ConceptoNorma;

/**
 * Cuál variable de pago, parafiscal o retención usa la nómina para cada cosa
 * (`humparametrosliquida`, una sola fila) y quién la aprueba.
 */
final readonly class ParametrosNomina
{
    /** campo => [columna, nombre, lista de la que se escoge] */
    public const array CAMPOS = [
        'sueldo' => ['sueldo', 'Sueldo', 'pagos'],
        'alimentacion' => ['sub_alimentacion', 'Subsidio de alimentación', 'pagos'],
        'transporte' => ['aux_transporte', 'Auxilio de transporte', 'pagos'],
        'aprendiz' => ['aprendiz_sena', 'Aprendiz SENA', 'pagos'],
        'interes_cesantias' => ['int_cesantiaspara', 'Intereses de cesantías', 'pagos'],
        'sueldo_retroactivo' => ['salario_retroactivo', 'Retroactivo de sueldo', 'pagos'],
        'alimentacion_retroactivo' => ['sub_alimentacion_retroactivo', 'Retroactivo de alimentación', 'pagos'],
        'transporte_retroactivo' => ['aux_transporte_retroactivo', 'Retroactivo de transporte', 'pagos'],
        'salud_empleador' => ['salud_empleador', 'Salud, empleador', 'parafiscales'],
        'salud_empleado' => ['salud_empleado', 'Salud, empleado', 'parafiscales'],
        'pension_empleador' => ['pension_empleador', 'Pensión, empleador', 'parafiscales'],
        'pension_empleado' => ['pension_empleado', 'Pensión, empleado', 'parafiscales'],
        'arl' => ['arp', 'ARL', 'parafiscales'],
        'caja' => ['cajacompensacion', 'Caja de compensación', 'parafiscales'],
        'icbf' => ['icbf', 'ICBF', 'parafiscales'],
        'sena' => ['sena', 'SENA', 'parafiscales'],
        'esap' => ['esap', 'ESAP', 'parafiscales'],
        'instituto' => ['iti', 'Institutos técnicos', 'parafiscales'],
        'cesantias' => ['provi_cesantias', 'Provisión de cesantías', 'parafiscales'],
        'retencion' => ['retencion', 'Retención de salarios', 'retenciones'],
    ];

    /** campo => la norma que lo explica */
    public const array NORMAS = [
        'salud_empleador' => ConceptoNorma::Salud, 'salud_empleado' => ConceptoNorma::Salud,
        'pension_empleador' => ConceptoNorma::Pension, 'pension_empleado' => ConceptoNorma::Pension,
        'arl' => ConceptoNorma::Arl,
        'caja' => ConceptoNorma::Parafiscales, 'icbf' => ConceptoNorma::Parafiscales, 'sena' => ConceptoNorma::Parafiscales,
        'esap' => ConceptoNorma::Parafiscales, 'instituto' => ConceptoNorma::Parafiscales,
    ];

    /** Sin ellos no se puede preliquidar. */
    public const array OBLIGATORIOS = ['sueldo'];

    /**
     * @param  array<string, string>  $valores  el código o el id escogido, por campo de CAMPOS; vacío si no hay
     * @param  string  $aprueba  el documento de quien aprueba la nómina, o vacío
     */
    public function __construct(public array $valores, public string $aprueba)
    {
    }

    /**
     * Las normas de esos campos, sin repetir.
     *
     * @param  list<string>|null  $campos  null, las de todos; también si ninguno tiene
     * @return list<ConceptoNorma>
     */
    public static function normasDe(?array $campos = null): array
    {
        $normas = $campos === null ? self::NORMAS : (array_intersect_key(self::NORMAS, array_flip($campos)) ?: self::NORMAS);

        return array_values(array_column($normas, null, 'value'));
    }

    /**
     * Cómo se pide cada campo; la pantalla solo dice en qué panel va.
     *
     * @return array<string, array{nombre: string, lista: string, norma: string|null, requerido: bool}>
     */
    public static function formulario(): array
    {
        $campos = [];
        foreach (self::CAMPOS as $campo => [, $nombre, $lista]) {
            $campos[$campo] = ['nombre' => $nombre, 'lista' => $lista, 'norma' => (self::NORMAS[$campo] ?? null)?->value, 'requerido' => in_array($campo, self::OBLIGATORIOS, true)];
        }

        return $campos;
    }

    /**
     * @param  array<string, mixed>  $entrada  aprueba y los campos de CAMPOS
     *
     * @throws InvalidParametroNomina con el primer campo que falla
     */
    public static function fromInput(array $entrada): self
    {
        $valores = [];
        foreach (self::CAMPOS as $campo => [, $nombre]) {
            $valores[$campo] = ConceptosContables::normalizar($entrada[$campo] ?? '');
            if ($valores[$campo] === '' && in_array($campo, self::OBLIGATORIOS, true)) {
                throw new InvalidParametroNomina("{$nombre}: escoja un valor.", $campo);
            }
        }

        return new self($valores, EntradaNomina::texto($entrada, 'aprueba'));
    }

    /**
     * @param  object|null  $fila  de `humparametrosliquida`; null si la entidad no los ha guardado
     */
    public static function fromRow(?object $fila): self
    {
        return new self(
            array_map(static fn (array $campo): string => ConceptosContables::normalizar($fila?->{$campo[0]}), self::CAMPOS),
            trim((string) $fila?->aprueba),
        );
    }

    /**
     * @return array<string, string>  columna => valor; lo que no se escogió va en 0, como antes
     */
    public function toRow(): array
    {
        $fila = ['aprueba' => $this->aprueba];
        foreach (self::CAMPOS as $campo => [$columna]) {
            $fila[$columna] = $this->valores[$campo] === '' ? '0' : $this->valores[$campo];
        }

        return $fila;
    }

    /**
     * @return array<string, string>  nombre => valor, para la auditoría
     */
    public function campos(): array
    {
        $campos = ['Aprueba la nómina' => $this->aprueba];
        foreach (self::CAMPOS as $campo => [, $nombre]) {
            $campos[$nombre] = $this->valores[$campo];
        }

        return $campos;
    }
}
