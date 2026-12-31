<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Liquidacion\CalculoLiquidacion;
use Modules\GestionHumana\Liquidacion\InvalidLiquidacion;
use Modules\GestionHumana\Liquidacion\PagosPreliquidacion;
use Modules\GestionHumana\Liquidacion\Retroactivo;
use Modules\GestionHumana\Liquidacion\RetroactivoRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;

/** Lo que se le pagaría hoy a cada persona de una preliquidación. */
final readonly class PropuestaPago
{
    /** Los aportes de la entidad que se muestran en un retroactivo: campo => nombre. */
    private const array APORTES = [
        'valor_salud_empresa' => 'Salud', 'valor_pension_empresa' => 'Pensión', 'valor_arl' => 'Riesgos laborales', 'valor_aporte_ccf' => 'Caja de compensación', 'valor_aporte_sena' => 'SENA',
        'valor_aporte_icbf' => 'ICBF', 'valor_aporte_inst' => 'Institutos técnicos', 'valor_aporte_esap' => 'ESAP',
    ];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return array{filas: list<array<string, mixed>>, descuentos: list<array<string, mixed>>, retenciones: list<array<string, mixed>>, sin_descontar: int, aportes: list<array{nombre: string, valor: float}>, avisos: list<string>}
     *     `sin_descontar`, los descuentos del mes que van con otro pago; `aportes` y `avisos`, solo de un retroactivo
     *
     * @throws InvalidLiquidacion si no hay nada que pagar
     * @throws SinVariablesGenerales
     */
    public function de(int $preliquidacion, bool $retroactivo): array
    {
        $personas = (new CalculoLiquidacion($this->db))->de((new PagosPreliquidacion($this->db))->personas($preliquidacion, $retroactivo));
        $filas = CalculoLiquidacion::filas($personas);
        if ($filas === []) {
            throw $retroactivo ? InvalidLiquidacion::sinDiferencias() : new InvalidLiquidacion('La preliquidación no tiene pagos.', 'preliquidacion');
        }
        $aportes = [];
        foreach ($retroactivo ? self::APORTES : [] as $campo => $nombre) {
            $aportes[] = ['nombre' => $nombre, 'valor' => (float) array_sum(array_column($filas, $campo))];
        }

        return [
            'filas' => $filas,
            'descuentos' => array_merge(...array_column($personas, 'descuentos')),
            'retenciones' => array_merge(...array_column($personas, 'retenciones')),
            'sin_descontar' => array_sum(array_column($personas, 'sin_descontar')),
            'aportes' => $aportes,
            'avisos' => $retroactivo ? $this->avisos($personas[0]['vigencia'], $filas) : [],
        ];
    }

    /**
     * Los retroactivos que ya se escribieron a mano a esas personas.
     *
     * @param  list<array<string, mixed>>  $filas
     * @return list<string>
     */
    private function avisos(int $vigencia, array $filas): array
    {
        $variables = array_values(Retroactivo::variables((new ParametrosNominaRepository($this->db))->actuales()));

        return (new RetroactivoRepository($this->db))->avisos($vigencia, $variables, array_values(array_unique(array_column($filas, 'contrato_id'))));
    }
}
