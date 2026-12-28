<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

/**
 * Lo que guardan Crear y Editar. Un gasto solo lleva concepto contable. Un
 * ingreso dice además si entra al presupuesto: si entra, el rubro y la fuente
 * son obligatorios; si no (dinero de terceros), no lleva ninguno.
 */
final readonly class CodigoNotaForm
{
    /** El ancho de `tesogastosbancarios.nombre`. */
    public const int NAME_LENGTH = 200;

    /** Se puede empezar a regir desde el año anterior y hasta el siguiente. */
    private const int YEARS_AROUND = 1;

    public function __construct(
        public string $name,
        public TipoCodigo $type,
        public ConfiguracionNota $settings,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input  nombre, tipo (G o I), vigencia, concepto, presupuesto (S o N, solo ingresos), cuenta, fuente, clasificadora
     * @param  int  $currentYear  el año en curso
     *
     * @throws InvalidCodigoNota con el primer campo que falla
     */
    public static function fromInput(array $input, int $currentYear): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';

        $name = mb_strtoupper((string) preg_replace('/\s+/u', ' ', $text('nombre')));
        if ($name === '') {
            throw new InvalidCodigoNota('Escriba el nombre.');
        }
        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new InvalidCodigoNota('El nombre admite hasta '.self::NAME_LENGTH.' caracteres.');
        }
        $type = TipoCodigo::tryFrom($text('tipo')) ?? throw new InvalidCodigoNota('Escoja si es un gasto o un ingreso.');
        if (! in_array($text('vigencia'), self::years($currentYear), true)) {
            throw new InvalidCodigoNota('Escoja desde qué año rige.');
        }
        if ($text('concepto') === '') {
            throw new InvalidCodigoNota('Seleccione el concepto contable.');
        }
        if ($type === TipoCodigo::Gasto) {
            return new self($name, $type, new ConfiguracionNota($text('vigencia'), $text('concepto')));
        }

        if (! in_array($text('presupuesto'), ['S', 'N'], true)) {
            throw new InvalidCodigoNota('Indique si el ingreso entra al presupuesto.');
        }
        if ($text('presupuesto') === 'N') {
            return new self($name, $type, new ConfiguracionNota($text('vigencia'), $text('concepto')));
        }
        if ($text('cuenta') === '' || $text('fuente') === '') {
            throw new InvalidCodigoNota('Escoja el rubro de ingresos con su fuente.');
        }

        return new self($name, $type, new ConfiguracionNota($text('vigencia'), $text('concepto'), $text('cuenta'), $text('fuente'), $text('clasificadora')));
    }

    /**
     * Los años desde los que puede empezar a regir lo que se guarda.
     *
     * @return list<string>
     */
    public static function years(int $currentYear): array
    {
        return array_map(strval(...), range($currentYear - self::YEARS_AROUND, $currentYear + self::YEARS_AROUND));
    }
}
