<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use Illuminate\Database\Connection;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;

/**
 * Si el presupuesto inicial de una vigencia está finalizado
 * (`ccpet_presupuesto_inicial_cierre`, ver CierrePresupuestoInicialRecorder).
 * Las capturas de ingresos, gastos e inversión no guardan en una vigencia
 * finalizada, y el acto que la liquida no se edita mientras lo esté.
 *
 * Una base sin la tabla (la migración aún no corrió) se lee como sin
 * finalizar, para no detener las capturas.
 */
final class CierrePresupuestoInicial
{
    public const string TABLA = 'ccpet_presupuesto_inicial_cierre';

    private ?bool $hayTabla = null;

    public function __construct(private readonly Connection $db)
    {
    }

    public function hayTabla(): bool
    {
        return $this->hayTabla ??= $this->db->getSchemaBuilder()->hasTable(self::TABLA);
    }

    /**
     * @return array{vigencia: string, id_acuerdo: int, acto: string, base: string, ingresos: float, gastos: float, fecha: string}|null
     */
    public function de(string $vigencia): ?array
    {
        if (! $this->hayTabla()) {
            return null;
        }
        $fila = $this->db->table(self::TABLA)->where('vigencia', $vigencia)->first();

        return $fila === null ? null : [
            'vigencia' => (string) $fila->vigencia,
            'id_acuerdo' => (int) $fila->id_acuerdo,
            'acto' => (string) $fila->acto,
            'base' => (string) $fila->base,
            'ingresos' => (float) $fila->ingresos,
            'gastos' => (float) $fila->gastos,
            'fecha' => (string) $fila->fecha,
        ];
    }

    /**
     * El aviso de las capturas, o null si la vigencia no está finalizada.
     */
    public function aviso(string $vigencia): ?string
    {
        $cierre = $this->de($vigencia);

        return $cierre === null ? null
            : "El presupuesto inicial de {$vigencia} está finalizado con el acto {$cierre['acto']}: no se puede cambiar. Para corregirlo, quite el finalizado en Liquidación del presupuesto inicial.";
    }

    /**
     * @throws InvalidCapturaInicial si la vigencia está finalizada
     */
    public function exigirAbierto(string $vigencia): void
    {
        $aviso = $this->aviso($vigencia);
        if ($aviso !== null) {
            throw new InvalidCapturaInicial($aviso, ['vigencia' => ['El presupuesto inicial de la vigencia está finalizado.']]);
        }
    }

    /**
     * La vigencia cuyo presupuesto inicial finalizó el acto de esta base, o
     * null. En las otras bases de la red la fila lleva el acto de la base que
     * finalizó (`base`), que no es un acto de ellas.
     */
    public function vigenciaDelActo(int $idAcuerdo): ?string
    {
        if (! $this->hayTabla()) {
            return null;
        }
        $vigencia = $this->db->table(self::TABLA)->where('id_acuerdo', $idAcuerdo)->where('base', $this->db->getDatabaseName())->value('vigencia');

        return $vigencia === null ? null : (string) $vigencia;
    }
}
