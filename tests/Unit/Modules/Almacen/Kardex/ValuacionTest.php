<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use Modules\Almacen\Kardex\InvalidKardex;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El ejemplo del plan: entran 10 a 1.000 y 10 a 1.300, salen 12, entran 5 a
 * 1.500 y salen 6.
 */
final class ValuacionTest extends TestCase
{
    use TablasKardex;

    /**
     * @return array<string, array{int, array<string, float>}>
     */
    public static function metodos(): array
    {
        return [
            'promedio' => [1, ['salida1' => 13800, 'saldo1' => 9200, 'saldo2' => 16700, 'salida2' => 7707.69, 'saldo3' => 8992.31, 'revertido' => 22792.31, 'parcial' => 5750]],
            'peps' => [2, ['salida1' => 12600, 'saldo1' => 10400, 'saldo2' => 17900, 'salida2' => 7800, 'saldo3' => 10100, 'revertido' => 22700, 'parcial' => 5600]],
            'ueps' => [3, ['salida1' => 15000, 'saldo1' => 8000, 'saldo2' => 15500, 'salida2' => 8500, 'saldo3' => 7000, 'revertido' => 22000, 'parcial' => 5900]],
        ];
    }

    /**
     * @param  array<string, float>  $espera
     */
    #[DataProvider('metodos')]
    public function test_cada_metodo_da_el_costo_del_ejemplo(int $bodega, array $espera): void
    {
        $this->mover('COM', $bodega, 10, 1000);
        $this->mover('COM', $bodega, 10, 1300);
        $salida1 = $this->mover('CON', $bodega, 12);
        $this->assertSame(-(float) $espera['salida1'], $this->valorDe($salida1));
        $this->assertSaldo(8, $espera['saldo1'], $bodega);

        $this->mover('COM', $bodega, 5, 1500);
        $this->assertSaldo(13, $espera['saldo2'], $bodega);
        $salida2 = $this->mover('CON', $bodega, 6);
        $this->assertSame(-(float) $espera['salida2'], $this->valorDe($salida2));
        $this->assertSaldo(7, $espera['saldo3'], $bodega);

        // Revertir una salida siempre se puede, al costo con que salió.
        $this->anular($salida1);
        $this->assertSaldo(19, $espera['revertido'], $bodega);
    }

    /**
     * @param  array<string, float>  $espera
     */
    #[DataProvider('metodos')]
    public function test_la_reversion_parcial_devuelve_lo_ultimo_que_se_tomo(int $bodega, array $espera): void
    {
        $this->mover('COM', $bodega, 10, 1000);
        $this->mover('COM', $bodega, 10, 1300);
        $salida = $this->mover('CON', $bodega, 12);

        $this->assertSame((float) $espera['parcial'], $this->valorDe($this->revertir($salida, 5)));
        $this->assertRechaza('quedan 7 por revertir', fn () => $this->revertir($salida, 8));
        $this->revertir($salida, 7);
        $this->assertSaldo(20, 23000, $bodega);
        $this->assertRechaza('quedan 0 por revertir', fn () => $this->revertir($salida, 1));
    }

    public function test_al_agotarse_no_quedan_centavos_sin_unidades(): void
    {
        $this->mover('COM', 1, 3, 33.33, articulo: 2);
        $this->mover('COM', 1, 1.5, 10.01, articulo: 2);
        foreach ([0.7, 1.3, 2.5] as $cantidad) {
            $this->mover('CON', 1, $cantidad, articulo: 2);
        }
        $this->assertSaldo(0, 0, 1, 2);
    }

    public function test_el_impuesto_entra_al_costo_segun_la_linea_o_el_parametro(): void
    {
        $linea = new \Modules\Almacen\Kardex\LineaDocumento(1, 1, 20_000, 10_000, 19.0, true);
        $costo = fn (): float => $this->valorDe($this->documentos()->save(null, $this->datos('COM', '2026-02-01', [$linea]), true));
        $this->assertSame(238.0, $costo());
        $this->parametro('impuesto', 'no_sumar');
        $this->assertSame(200.0, $costo());
    }

    public function test_sin_existencia_no_sale_y_dice_cuanto_hay(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $error = $this->assertRechaza('hay 10 y se piden 11', fn () => $this->mover('CON', 2, 11));
        $this->assertSame('', $error->warning);
    }

    #[DataProvider('bodegas')]
    public function test_con_aviso_sale_sin_existencia_y_la_siguiente_entrada_corrige_el_costo(int $bodega): void
    {
        $this->parametro('stock_negativo', 'advertir');
        $this->mover('COM', $bodega, 3, 100);
        $error = $this->assertRechaza('hay 3 y se piden 8', fn () => $this->mover('CON', $bodega, 8));
        $this->assertSame(InvalidKardex::STOCK, $error->warning);

        $salida = $this->mover('CON', $bodega, 8, avisos: [InvalidKardex::STOCK]);
        $this->assertSame(-800.0, $this->valorDe($salida));
        $this->assertSaldo(-5, -500, $bodega);

        $entrada = $this->mover('COM', $bodega, 20, 120);
        $this->assertSaldo(15, 1800, $bodega);
        $this->assertSame(-100.0, (float) $this->db->table('kardex_movimientos')->where('documento_id', $entrada)->where('clase', 'regularizacion')->value('valor'));

        // La salida vuelve a su costo ya corregido: 3 a 100 y 5 a 120.
        $this->anular($salida);
        $this->assertSaldo(23, 2700, $bodega);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function bodegas(): array
    {
        return ['promedio' => [1], 'peps' => [2], 'ueps' => [3]];
    }

    public function test_sin_costo_conocido_no_sale_aunque_se_acepte_el_aviso(): void
    {
        $this->parametro('stock_negativo', 'advertir');
        $this->assertRechaza('nunca ha tenido costo', fn () => $this->mover('CON', 1, 1, avisos: [InvalidKardex::STOCK]));
    }

    public function test_un_traslado_lleva_el_costo_y_las_capas(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $this->mover('COM', 2, 10, 1300);
        $traslado = $this->mover('TRA', 2, 12, destino: 4);

        $this->assertSame(0.0, $this->valorDe($traslado));
        $this->assertSaldo(8, 10400, 2);
        $this->assertSaldo(12, 12600, 4);
        $this->assertSame(10000.0, abs($this->valorDe($this->mover('CON', 4, 10))));

        $this->assertRechaza('Primero hay que revertir o anular: Consumo 1.', fn () => $this->anular($traslado));
        $this->assertRechaza('solo se puede anular completo', fn () => $this->revertir($traslado, 1));
    }

    public function test_anular_un_traslado_devuelve_todo_al_origen(): void
    {
        foreach ([1, 2, 3] as $bodega) {
            $this->mover('COM', $bodega, 10, 1000);
            $this->mover('COM', $bodega, 10, 1300);
            $traslado = $this->mover('TRA', $bodega, 12, fecha: self::HOY, destino: 4);
            $this->anular($traslado);
            $this->assertSaldo(20, 23000, $bodega);
            $this->assertSaldo(0, 0, 4);
        }
    }
}
