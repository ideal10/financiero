<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

/** Una meta del plan indicativo, con lo programado y lo certificado cada año. */
final readonly class MetaPlan
{
    /**
     * @param  bool  $activa  si su plan indicativo está activo
     * @param  bool  $acumulada  si los años suman a la meta del cuatrienio; si no, cada año vale por sí solo
     * @param  array<array-key, float>  $programado  año => cantidad
     * @param  array<array-key, array<array-key, float>>  $certificado  año => BPIN => cantidad, de los certificados vigentes
     * @param  array<array-key, string>  $lineas  id => nombre de sus líneas estratégicas
     */
    public function __construct(
        public int $plan,
        public string $indicador,
        public string $codigo,
        public string $nombre,
        public string $unidad,
        public bool $activa,
        public bool $acumulada,
        public float $lineaBase,
        public float $cuatrienio,
        public array $programado,
        public array $certificado,
        public array $lineas,
    ) {
    }

    public function certificadoEn(string $vigencia): float
    {
        return round(array_sum($this->certificado[$vigencia] ?? []), 2);
    }

    public function certificadoTotal(): float
    {
        return round(array_sum(array_map(array_sum(...), $this->certificado)), 2);
    }

    /** Lo certificado de lo programado en el año, como fracción; null si no hay nada programado. */
    public function avance(string $vigencia): ?float
    {
        return self::fraccion($this->certificadoEn($vigencia), $this->programado[$vigencia] ?? 0.0);
    }

    /**
     * El avance del cuatrienio, como fracción: si es acumulada, todo lo
     * certificado de la meta; si no, el promedio de los años programados, sin
     * que uno por encima del 100 % tape a otro.
     */
    public function avanceCuatrienio(): ?float
    {
        if ($this->acumulada) {
            return self::fraccion($this->certificadoTotal(), $this->cuatrienio);
        }
        $avances = array_filter(array_map(fn (int|string $vigencia): ?float => $this->avance((string) $vigencia), array_keys($this->programado)), static fn (?float $avance): bool => $avance !== null);

        return $avances === [] ? null : round(array_sum(array_map(static fn (float $avance): float => min($avance, 1.0), $avances)) / count($avances), 4);
    }

    public static function fraccion(float $parte, float $total): ?float
    {
        return $total > 0.0 ? round($parte / $total, 4) : null;
    }
}
