<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;

/**
 * Lo que se escribe en Contratos laborales > Crear y Editar, ya revisado. Lo que hay que
 * buscar en la base (que el cargo o la cuenta existan) lo revisa ContratoRecorder.
 */
final readonly class ContratoForm
{
    /**
     * @param  int  $tipo  TipoContrato que se escogió; vale solo si la vinculación deja escoger
     * @param  string  $terminacion  Y-m-d o vacía; la revisa DuracionContrato
     */
    private function __construct(
        public string $tercero,
        public int $cargo,
        public TipoVinculacion $vinculacion,
        public int $tipo,
        public int $periodo,
        public string $ingreso,
        public string $terminacion,
        public string $banco,
        public string $cuenta,
        public PresupuestoContrato $presupuesto,
        public SeguridadSocial $seguridad,
        public ?DocumentoTrabajo $documento,
    ) {
    }

    /**
     * @param  array<string, mixed>  $entrada  el formulario
     * @param  bool  $conMeta  configbasica.meta
     *
     * @throws InvalidContrato
     */
    public static function fromInput(array $entrada, bool $conMeta = true): self
    {
        $texto = static fn (string $campo): string => is_scalar($entrada[$campo] ?? null) ? trim((string) $entrada[$campo]) : '';
        foreach (['tercero' => 'Escoja la persona.', 'cargo' => 'Escoja el cargo.', 'periodo' => 'Escoja el periodo de pago.'] as $campo => $mensaje) {
            if (in_array($texto($campo), ['', '0'], true)) {
                throw new InvalidContrato($mensaje, $campo);
            }
        }
        $ingreso = DateTimeImmutable::createFromFormat('!Y-m-d', $texto('fecha_ingreso'));
        if ($ingreso === false || $ingreso->format('Y-m-d') !== $texto('fecha_ingreso')) {
            throw new InvalidContrato('Escriba la fecha de ingreso.', 'fecha_ingreso');
        }
        if ($texto('cuenta') === '' || $texto('banco') === '') {
            throw new InvalidContrato('Escoja la cuenta bancaria.', 'cuenta');
        }
        $vinculacion = TipoVinculacion::leer($texto('tipo_vinculacion'));

        return new self(
            $texto('tercero'),
            (int) $texto('cargo'),
            $vinculacion,
            (int) $texto('tipo'),
            (int) $texto('periodo'),
            $texto('fecha_ingreso'),
            $texto('fecha_terminacion'),
            $texto('banco'),
            $texto('cuenta'),
            PresupuestoContrato::fromInput($entrada, $conMeta),
            SeguridadSocial::fromInput($entrada, $texto('fecha_ingreso')),
            $vinculacion->tieneContrato() ? DocumentoTrabajo::fromInput($entrada['documento'] ?? null) : null,
        );
    }
}
