<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/**
 * Lo que puede pasarle a un contrato después de registrarlo y que ninguna otra
 * pantalla guarda. Las adiciones no están: son otro registro de contrato, con su CDP.
 */
enum TipoNovedad: string
{
    case Inicio = 'inicio';
    case Suspension = 'suspension';
    case Reinicio = 'reinicio';
    case Prorroga = 'prorroga';
    case Cesion = 'cesion';
    case Poliza = 'poliza';
    case Informe = 'informe';
    case Terminacion = 'terminacion';
    case Liquidacion = 'liquidacion';
    case Observacion = 'observacion';

    public function nombre(): string
    {
        return match ($this) {
            self::Inicio => 'Acta de inicio',
            self::Suspension => 'Suspensión',
            self::Reinicio => 'Reinicio',
            self::Prorroga => 'Prórroga',
            self::Cesion => 'Cesión',
            self::Poliza => 'Póliza',
            self::Informe => 'Informe de supervisión',
            self::Terminacion => 'Terminación',
            self::Liquidacion => 'Liquidación',
            self::Observacion => 'Observación',
        };
    }

    /**
     * Los datos propios de cada una, además de la fecha, la descripción y el
     * PDF. La pantalla dibuja los que vienen aquí y el servidor exige los obligatorios.
     *
     * @return array<string, array{nombre: string, obligatorio: bool}>  por el campo de Novedad
     */
    public function campos(): array
    {
        $campo = static fn (string $nombre, bool $obligatorio = true): array => ['nombre' => $nombre, 'obligatorio' => $obligatorio];

        return match ($this) {
            self::Inicio, self::Terminacion => ['numero' => $campo('Número del acta', false)],
            self::Suspension => ['numero' => $campo('Número del acta', false), 'hasta' => $campo('Suspendido hasta')],
            self::Reinicio => ['numero' => $campo('Número del acta', false), 'hasta' => $campo('Nueva terminación', false)],
            self::Prorroga => ['numero' => $campo('Número del otrosí', false), 'hasta' => $campo('Nueva terminación')],
            self::Cesion => ['parte' => $campo('Cesionario')],
            self::Poliza => ['numero' => $campo('Número de la póliza'), 'parte' => $campo('Aseguradora'), 'hasta' => $campo('Vigente hasta'), 'valor' => $campo('Valor asegurado', false)],
            self::Informe => ['numero' => $campo('Número del informe', false), 'avance' => $campo('Avance físico')],
            self::Liquidacion => ['numero' => $campo('Número del acta', false), 'valor' => $campo('Valor final ejecutado', false)],
            self::Observacion => [],
        };
    }

    /** Si cambia la terminación del contrato por la de `hasta`. */
    public function cambiaTerminacion(): bool
    {
        return $this === self::Prorroga || $this === self::Reinicio;
    }

    /**
     * @return list<array{value: string, label: string, campos: array<string, array{nombre: string, obligatorio: bool}>}>
     */
    public static function opciones(): array
    {
        return array_map(static fn (self $tipo): array => ['value' => $tipo->value, 'label' => $tipo->nombre(), 'campos' => $tipo->campos()], self::cases());
    }
}
