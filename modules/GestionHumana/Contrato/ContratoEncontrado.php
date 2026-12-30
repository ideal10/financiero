<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;

/**
 * Un contrato en Buscar, como está hoy: si se renovó, con el cargo, el tipo y la
 * terminación de la última renovación.
 */
final readonly class ContratoEncontrado
{
    /** Con cuántos días se avisa que un contrato se vence. */
    public const int DIAS_POR_VENCER = 30;

    /** hum_contratos.estado => su nombre */
    public const array ESTADOS = ['ACTIVO' => 'Activo', 'RENOVADO' => 'Renovado', 'TERMINADO' => 'Terminado'];

    /**
     * @param  string|null  $ingreso  Y-m-d; el del contrato inicial, aunque se haya renovado
     * @param  string|null  $terminacion  Y-m-d; hasta cuándo se pactó, si tiene término
     * @param  string|null  $retiro  Y-m-d; el último día que trabajó, si ya se retiró
     */
    public function __construct(
        public int $id,
        public string $documento,
        public string $nombre,
        public int $cargoId,
        public string $cargo,
        public TipoVinculacion $vinculacion,
        public TipoContrato $contrato,
        public ?string $ingreso,
        public ?string $terminacion,
        public ?string $retiro,
        public float $salario,
        public string $periodo,
        public string $estado,
        public DateTimeImmutable $hoy,
    ) {
    }

    public function terminado(): bool
    {
        return $this->estado === 'TERMINADO';
    }

    public function tieneAviso(AvisoContrato $aviso): bool
    {
        return match ($aviso) {
            AvisoContrato::PorClasificar => ! $this->terminado() && $this->vinculacion === TipoVinculacion::PorDefinir,
            AvisoContrato::SinRetiro => $this->terminado() && $this->retiro === null,
            AvisoContrato::PorVencer => $this->diasParaVencer() !== null && $this->diasParaVencer() <= self::DIAS_POR_VENCER,
        };
    }

    /** La fecha en que se retiró o, si sigue, la pactada. */
    public function termina(): ?string
    {
        return $this->terminado() ? $this->retiro : $this->terminacion;
    }

    /** Lo que hay que saber de esa fecha, o vacío. */
    public function plazo(): string
    {
        $dias = $this->diasParaVencer();

        return match (true) {
            $this->terminado() => $this->retiro === null ? 'Sin fecha de retiro' : 'Se retiró',
            $dias === null || $dias > self::DIAS_POR_VENCER => '',
            $dias < 0 => 'Vencido',
            $dias === 0 => 'Vence hoy',
            default => "Vence en {$dias} ".($dias === 1 ? 'día' : 'días'),
        };
    }

    /** @return array<string, int|float|string|null>  la fila de la pantalla */
    public function fila(): array
    {
        return [
            'id' => $this->id, 'documento' => $this->documento, 'nombre' => $this->nombre, 'cargo' => $this->cargo, 'vinculacion' => $this->vinculacion->value, 'contrato' => $this->contrato->nombre(),
            'ingreso' => $this->ingreso, 'termina' => $this->termina(), 'plazo' => $this->plazo(), 'salario' => $this->salario, 'estado' => $this->estado,
        ];
    }

    /** Negativo si ya pasó; null si no vence. */
    private function diasParaVencer(): ?int
    {
        if ($this->terminado() || $this->terminacion === null) {
            return null;
        }

        return (int) $this->hoy->setTime(0, 0)->diff(new DateTimeImmutable($this->terminacion, $this->hoy->getTimezone()))->format('%r%a');
    }
}
