<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametrosCierre;

/**
 * Las cuentas de Parámetros de cierre. Cada una es una fila de `dominios`, y el
 * valor del caso es su `nombre_dominio`.
 */
enum CuentaCierre: string
{
    case Miles = 'CUENTA_MILES';
    case Excedente = 'CUENTA_EXCEDENTE';
    case Deficit = 'CUENTA_DEFICIT';
    case Cierre = 'CUENTA_CIERRE_EJERCICIO';
    case EmisoraUrbano = 'CUENTA_EMISORA_PREDIAL';
    case ReceptoraUrbano = 'CUENTA_RECEPTORA_PREDIAL';
    case EmisoraRural = 'CUENTA_EMISORA_PREDIAL_RURAL';
    case ReceptoraRural = 'CUENTA_RECEPTORA_PREDIAL_RURAL';
    case EmisoraBomberil = 'CUENTA_EMISORA_BOMBERIL';
    case ReceptoraBomberil = 'CUENTA_RECEPTORA_BOMBERIL';
    case ExcedenteReversion = 'CUENTA_EXCEDENTE_REVERSION';
    case DeficitReversion = 'CUENTA_DEFICIT_REVERSION';

    /** Cómo se llama en la pantalla, dentro de su grupo. */
    public function nombre(): string
    {
        return match ($this) {
            self::Miles => 'Ajuste a miles',
            self::Excedente, self::ExcedenteReversion => 'Excedente del ejercicio',
            self::Deficit, self::DeficitReversion => 'Déficit del ejercicio',
            self::Cierre => 'Cierre del ejercicio',
            self::EmisoraUrbano => 'Predial urbano, vigencia actual',
            self::ReceptoraUrbano => 'Predial urbano, vigencia anterior',
            self::EmisoraRural => 'Predial rural, vigencia actual',
            self::ReceptoraRural => 'Predial rural, vigencia anterior',
            self::EmisoraBomberil => 'Sobretasa bomberil, vigencia actual',
            self::ReceptoraBomberil => 'Sobretasa bomberil, vigencia anterior',
        };
    }

    public function grupo(): string
    {
        return match ($this) {
            self::Miles => 'Ajuste a miles',
            self::Excedente, self::Deficit, self::Cierre => 'Cierre de cuentas de resultado',
            self::ExcedenteReversion, self::DeficitReversion => 'Cierre de cuentas de reversión',
            default => 'Cierre de predial',
        };
    }

    /** `dominios.descripcion_dominio`, como lo escribía la página anterior. */
    public function descripcion(): string
    {
        return match ($this) {
            self::Miles => 'Cuenta ajuste a los miles',
            self::Excedente, self::ExcedenteReversion => 'Cuenta EXCEDENTE DEL EJERCICIO',
            self::Deficit => 'Cuenta DEFICIT DEL EJERCICIO',
            self::Cierre => 'Cuenta CIERRE DEL EJERCICIO',
            self::EmisoraUrbano => 'Cuenta EMISORA PREDIAL',
            self::ReceptoraUrbano => 'Cuenta RECEPTORA PREDIAL',
            self::EmisoraRural => 'Cuenta EMISORA PREDIAL RURAL',
            self::ReceptoraRural => 'Cuenta RECEPTORA PREDIAL RURAL',
            self::EmisoraBomberil => 'Cuenta CUENTA_EMISORA_BOMBERIL',
            self::ReceptoraBomberil => 'Cuenta CUENTA_RECEPTORA_BOMBERIL',
            self::DeficitReversion => 'Cuenta DEFICIT DEL EJERCICIO DE REVERSION',
        };
    }

    /**
     * Los campos del formulario, por grupo y en orden.
     *
     * @return list<array{titulo: string, cuentas: list<array{campo: string, nombre: string}>}>
     */
    public static function formulario(): array
    {
        $grupos = [];
        foreach (self::cases() as $cuenta) {
            $grupos[$cuenta->grupo()][] = ['campo' => $cuenta->value, 'nombre' => $cuenta->nombre()];
        }

        return array_map(static fn (string $titulo, array $cuentas): array => ['titulo' => $titulo, 'cuentas' => $cuentas], array_keys($grupos), $grupos);
    }
}
