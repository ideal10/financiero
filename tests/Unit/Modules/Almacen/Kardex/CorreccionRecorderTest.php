<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use Modules\Almacen\Kardex\DocumentoRepository;
use PHPUnit\Framework\TestCase;

/**
 * Lo que se puede revertir o anular, y cómo queda.
 */
final class CorreccionRecorderTest extends TestCase
{
    use TablasKardex;

    public function test_una_entrada_usada_no_se_revierte_y_dice_por_que(): void
    {
        $entrada = $this->mover('COM', 2, 10, 1000);
        $this->mover('COM', 2, 10, 1300);
        $this->mover('CON', 2, 12);

        $this->assertRechaza('quedan 0. Primero hay que revertir o anular: Consumo 1.', fn () => $this->anular($entrada));
    }

    public function test_en_promedio_y_ueps_la_salida_posterior_impide_revertir_la_entrada(): void
    {
        foreach ([1 => 'en promedio todo se mezcla. Primero', 2 => '', 3 => 'quedan 0'] as $bodega => $rechazo) {
            $this->mover('COM', $bodega, 10, 1000);
            $entrada = $this->mover('COM', $bodega, 5, 1500);
            $salida = $this->mover('CON', $bodega, 6);
            if ($rechazo !== '') {
                $this->assertRechaza($rechazo, fn () => $this->anular($entrada));
                $this->anular($salida);
            }
            $this->anular($entrada);
            $this->assertSaldo($rechazo === '' ? 4 : 10, $rechazo === '' ? 4000 : 10000, $bodega);
        }
    }

    public function test_con_autorizacion_la_entrada_en_promedio_se_revierte_si_el_saldo_sigue_en_orden(): void
    {
        $this->mover('COM', 1, 10, 1000);
        $entrada = $this->mover('COM', 1, 5, 1300);
        $this->mover('CON', 1, 6);
        $this->assertRechaza('en promedio todo se mezcla', fn () => $this->anular($entrada, isAuthorized: true));

        $this->parametro('entrada_usada', 'autorizar');
        $this->assertRechaza('en promedio todo se mezcla', fn () => $this->anular($entrada));
        $anulacion = $this->anular($entrada, isAuthorized: true);
        $this->assertSaldo(4, 3400, 1);
        $this->assertSame(1, (int) $this->db->table('kardex_documentos')->where('id', $anulacion)->value('autorizado'));
        $this->assertStringContainsString('Autorizado', $this->auditado());
    }

    public function test_anular_es_todo_o_nada(): void
    {
        $compra = $this->documentos()->save(null, $this->datos('COM', '2026-02-01', [self::linea(1, 2, 10, 1000), self::linea(2, 2, 5, 200), self::linea(1, 4, 3, 1000)]), true);
        $this->mover('CON', 2, 1, articulo: 2);

        $this->assertRechaza('ACEITE', fn () => $this->anular($compra));
        $this->assertSame('confirmado', $this->estado($compra));
        $this->assertSaldo(10, 10000, 2);
    }

    public function test_anular_compensa_solo_lo_que_falta_y_los_dos_quedan_vinculados(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $consumo = $this->mover('CON', 2, 8);
        $this->revertir($consumo, 3);
        $anulacion = $this->anular($consumo);

        $this->assertSame(5000.0, $this->valorDe($anulacion));
        $this->assertSaldo(10, 10000, 2);
        $this->assertSame('anulado', $this->estado($consumo));
        $original = (new DocumentoRepository($this->db))->find($consumo);
        $this->assertSame(['Reversión 1', 'Anulación 1'], array_column($original['relacionados'], 'nombre'));
        $this->assertSame('Consumo 1', (new DocumentoRepository($this->db))->find($anulacion)['corrige']['nombre']);
        $this->assertRechaza('ya está anulado', fn () => $this->anular($consumo));
        $this->assertRechaza('no se revierte', fn () => $this->anular($anulacion));
    }

    public function test_se_anula_hoy_lo_de_un_periodo_cerrado_sin_cambiar_el_informe_de_antes(): void
    {
        $this->mover('COM', 2, 10, 1000);
        $consumo = $this->mover('CON', 2, 4);
        $this->parametro('cerrado_hasta', '2026-03-31');

        $this->assertRechaza('cerrado hasta el 31/03/2026', fn () => $this->anular($consumo, '2026-03-31'));
        $this->anular($consumo);
        $enMarzo = $this->db->table('kardex_movimientos')->where('fecha', '<=', '2026-03-31')->sum('valor');
        $this->assertSame(6000.0, (float) $enMarzo);
        $this->assertSaldo(10, 10000, 2);
    }

    public function test_las_devoluciones_citan_su_documento_y_llevan_su_costo(): void
    {
        $compra = $this->mover('COM', 2, 10, 1000);
        $this->mover('COM', 2, 10, 1300);
        $consumo = $this->mover('CON', 2, 12);

        $this->assertRechaza('Escoja de qué documento', fn () => $this->mover('DCO', 2, 2));
        $devolucion = $this->mover('DCO', 2, 2, origen: $this->movimiento($consumo));
        $this->assertSame(2100.0, $this->valorDe($devolucion));
        $this->assertRechaza('quedan 10 por revertir o devolver', fn () => $this->mover('DCO', 2, 11, origen: $this->movimiento($consumo)));
        $this->assertRechaza('Tiene una devolución', fn () => $this->anular($consumo));
        $this->assertRechaza('Tiene una devolución', fn () => $this->revertir($consumo, 1));
        $this->assertRechaza('quedan 0', fn () => $this->mover('DPR', 2, 1, origen: $this->movimiento($compra)));

        $this->anular($devolucion);
        $this->anular($consumo);
        $aProveedor = $this->mover('DPR', 2, 4, fecha: self::HOY, origen: $this->movimiento($compra));
        $this->assertSame(-4000.0, $this->valorDe($aProveedor));
        $this->assertSaldo(16, 19000, 2);
        $this->anular($aProveedor);
        $this->assertSaldo(20, 23000, 2);
    }

    public function test_la_correccion_pide_motivo_y_una_linea_suya(): void
    {
        $compra = $this->mover('COM', 2, 10, 1000);
        $this->assertRechaza('Escriba el motivo', fn () => $this->correcciones()->annul($compra, self::HOY, '', str_repeat('a', 32)));
        $this->assertRechaza('no es de este documento', fn () => $this->correcciones()->reverse($compra, [999 => 10_000], self::HOY, 'Error', str_repeat('a', 32)));
        $this->assertRechaza('sin decimales', fn () => $this->revertir($compra, 1.5));
    }

    public function test_enviar_dos_veces_la_anulacion_hace_una(): void
    {
        $compra = $this->mover('COM', 2, 10, 1000);
        $llave = str_repeat('b', 32);
        $primera = $this->correcciones()->annul($compra, self::HOY, 'Error', $llave);
        $this->assertSame($primera, $this->correcciones()->annul($compra, self::HOY, 'Error', $llave));
        $this->assertSaldo(0, 0, 2);
    }

    private function estado(int $documento): string
    {
        return (string) $this->db->table('kardex_documentos')->where('id', $documento)->value('estado');
    }

    private function auditado(): string
    {
        return (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle');
    }
}
