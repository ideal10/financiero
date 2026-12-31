<?php

declare(strict_types=1);

namespace Modules\Contratacion\ContratoIdeal10;

use Modules\Contratacion\Seguimiento\ContratoSeguido;
use Modules\Contratacion\Seguimiento\Fecha;

/**
 * Si la entidad tiene un contrato activo con Ideal 10, para el aviso de la
 * barra superior (docs/es/contratacion/aviso-contrato-ideal10.md).
 *
 * Solo mira el registro de contratos: un RP sin registro no cuenta y a un
 * contrato registrado no se le exige RP, por eso no usa
 * ContratoSeguido::situacion().
 */
final readonly class VigenciaContratoIdeal10
{
    /** El tercero que es Ideal 10 en todas las entidades. */
    public const string NIT = '900633164';

    /** Se avisa del vencimiento con estos días de anticipación. */
    public const int DIAS_AVISO = 15;

    /** El módulo y la opción del menú; el buscador del menú la encuentra por su nombre. */
    private const string REGISTRO = 'Presupuesto > Registro de contratos';

    /**
     * @param  list<ContratoSeguido>  $contratos  los de Ideal 10, sin anulados
     * @param  string  $hoy  aaaa-mm-dd
     */
    public function __construct(private array $contratos, private string $hoy)
    {
    }

    /** Si ese NIT, con dígito de verificación o sin él, es el de Ideal 10. */
    public static function esIdeal10(string $nit): bool
    {
        return preg_match('/^'.self::NIT.'(\s*-\s*\d)?$/', str_replace('.', '', trim($nit))) === 1;
    }

    /**
     * Lo que hay que avisar, o null si no hay nada que decir.
     *
     * @return array{tone: string, message: string, title: string, details: string, dismissible: bool}|null
     */
    public function aviso(): ?array
    {
        $vigentes = array_values(array_filter($this->contratos, static fn (ContratoSeguido $uno): bool => $uno->contrato->principal->esContrato() && ! $uno->novedades->estaLiquidado()));
        $activos = array_filter($vigentes, fn (ContratoSeguido $uno): bool => $uno->inicio() <= $this->hoy && ($uno->terminacion() === '' || $uno->terminacion() >= $this->hoy));
        if ($activos === []) {
            $detalle = $this->detalle($vigentes);

            return [
                'tone' => 'danger',
                'message' => 'Sin contrato activo con Ideal 10',
                'title' => $detalle,
                'details' => "{$detalle}.\nPor favor, registre el contrato vigente en ".self::REGISTRO.'.',
                'dismissible' => false,
            ];
        }

        $vence = self::hastaCuando($activos, $vigentes);
        $dias = Fecha::dias($this->hoy, $vence);
        if ($dias === null || $dias > self::DIAS_AVISO) {
            return null;
        }
        $cuando = match ($dias) {
            0 => 'vence hoy',
            1 => 'vence mañana',
            default => 'vence el '.Fecha::mostrar($vence)." (faltan {$dias} días)",
        };

        $ultimo = array_find($vigentes, static fn (ContratoSeguido $uno): bool => $uno->terminacion() === $vence);

        return [
            'tone' => 'info',
            'message' => "El contrato con Ideal 10 {$cuando}",
            'title' => 'Vence el '.Fecha::mostrar($vence),
            'details' => ($ultimo === null ? '' : "Contrato {$ultimo->contrato->numero()}, del ".Fecha::mostrar($ultimo->inicio()).' al '.Fecha::mostrar($vence).".\n")
                .'Si ya tiene la prórroga o el contrato nuevo, por favor regístrelo en '.self::REGISTRO.'.',
            'dismissible' => true,
        ];
    }

    /**
     * La terminación del contrato activo o, si otro ya registrado lo sigue sin
     * dejar un día en medio, la de ese. Vacía si no vence.
     *
     * @param  array<ContratoSeguido>  $activos
     * @param  list<ContratoSeguido>  $vigentes
     */
    private static function hastaCuando(array $activos, array $vigentes): string
    {
        $fin = '';
        $siguientes = $activos;
        while ($siguientes !== []) {
            $fechas = array_map(static fn (ContratoSeguido $uno): string => $uno->terminacion(), array_values($siguientes));
            if (in_array('', $fechas, true)) {
                return '';
            }
            $fin = max($fechas);
            $limite = date('Y-m-d', (int) strtotime($fin.' +1 day'));
            $siguientes = array_filter($vigentes, static fn (ContratoSeguido $uno): bool => $uno->inicio() <= $limite && ($uno->terminacion() === '' || $uno->terminacion() > $fin));
        }

        return $fin;
    }

    /**
     * @param  list<ContratoSeguido>  $vigentes
     */
    private function detalle(array $vigentes): string
    {
        $inicios = array_filter(array_map(static fn (ContratoSeguido $uno): string => $uno->inicio(), $vigentes), fn (string $inicio): bool => $inicio > $this->hoy);
        if ($inicios !== []) {
            return 'El próximo inicia el '.Fecha::mostrar(min($inicios));
        }
        $terminaciones = array_filter(array_map(static fn (ContratoSeguido $uno): string => $uno->terminacion(), $this->contratos), fn (string $fin): bool => $fin !== '' && $fin < $this->hoy);

        return $terminaciones === [] ? 'No hay ninguno vigente en el registro de contratos' : 'El último terminó el '.Fecha::mostrar(max($terminaciones));
    }
}
