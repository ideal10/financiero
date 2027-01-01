<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use Modules\Almacen\Kardex\Catalogo;
use Modules\Almacen\Kardex\CatalogoRecorder;
use Modules\Almacen\Kardex\CatalogoRepository;
use Modules\Almacen\Kardex\Parametros;
use Modules\Almacen\Kardex\ParametrosRecorder;
use PHPUnit\Framework\TestCase;

/**
 * Los catálogos y los parámetros del kardex.
 */
final class CatalogoRecorderTest extends TestCase
{
    use TablasKardex;

    public function test_crea_y_cambia_cada_catalogo_con_su_auditoria(): void
    {
        foreach ([
            [Catalogo::Bodegas, ['codigo' => '09', 'nombre' => 'SEDE', 'metodo' => 'peps']],
            [Catalogo::Unidades, ['nombre' => 'RESMA', 'sigla' => 'RS']],
            [Catalogo::Categorias, ['nombre' => 'EQUIPOS']],
            [Catalogo::Articulos, ['codigo' => 'a9', 'nombre' => 'LAPIZ', 'categoria_id' => 1, 'unidad_id' => 1]],
            [Catalogo::Tipos, ['codigo' => 'PER', 'nombre' => 'Pérdida', 'naturaleza' => 'salida']],
        ] as [$catalogo, $input]) {
            $id = $this->catalogos()->save($catalogo, null, $input);
            $this->catalogos()->save($catalogo, $id, ['nombre' => 'NUEVO', 'activo' => '0'] + $input);
            $this->assertStringContainsString('NUEVO', (string) $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));
            $this->assertFalse((new CatalogoRepository($this->db))->find($catalogo, $id)['activo']);
        }
        $this->assertSame(10, $this->db->table('auditoria')->count());
    }

    public function test_el_metodo_y_la_unidad_no_cambian_con_movimientos(): void
    {
        $bodega = ['codigo' => '02', 'nombre' => 'PEPS', 'activo' => '1'];
        $this->catalogos()->save(Catalogo::Bodegas, 2, ['metodo' => 'promedio'] + $bodega);
        $this->catalogos()->save(Catalogo::Bodegas, 2, ['metodo' => 'peps'] + $bodega);
        $this->mover('COM', 2, 1, 1000);

        $this->assertRechaza('método de valuación: ya tiene movimientos', fn () => $this->catalogos()->save(Catalogo::Bodegas, 2, ['metodo' => 'promedio'] + $bodega));
        $this->assertRechaza('la unidad de medida: ya tiene', fn () => $this->catalogos()->save(Catalogo::Articulos, 1, ['codigo' => 'A1', 'nombre' => 'CUADERNO', 'categoria_id' => 1, 'unidad_id' => 2, 'activo' => '1']));
        $this->assertRechaza('todavía tiene existencias', fn () => $this->catalogos()->save(Catalogo::Bodegas, 2, ['metodo' => 'peps', 'activo' => '0'] + $bodega));
        $this->assertRechaza('ya tiene movimientos', fn () => $this->catalogos()->save(Catalogo::Tipos, $this->tipos['COM'], ['codigo' => 'COM', 'nombre' => 'Compra', 'naturaleza' => 'salida', 'activo' => '1']));
    }

    public function test_no_repite_ni_acepta_un_metodo_sin_habilitar(): void
    {
        $this->assertRechaza('Ya existe otro', fn () => $this->catalogos()->save(Catalogo::Bodegas, null, ['codigo' => '02', 'nombre' => 'X', 'metodo' => 'peps']));
        $this->parametro('metodos', 'promedio,peps');
        $this->assertRechaza('no está habilitado', fn () => $this->catalogos()->save(Catalogo::Bodegas, null, ['codigo' => '09', 'nombre' => 'X', 'metodo' => 'ueps']));
    }

    public function test_busca_y_cuenta_por_estado(): void
    {
        $this->db->table('kardex_bodegas')->where('id', 4)->update(['activo' => 0]);
        $found = (new CatalogoRepository($this->db))->search(Catalogo::Bodegas, ['texto' => 'PEPS', 'estado' => 'activo']);
        $this->assertSame([1, 1, 1], [$found['total'], $found['estados']['activo']['count'], $found['estados']['inactivo']['count']]);
        $tipos = (new CatalogoRepository($this->db))->options(Catalogo::Tipos);
        $this->assertNotContains('correccion', array_column($tipos, 'naturaleza'));
        $this->assertCount(2, (new CatalogoRepository($this->db))->articulos('', null, 1)['filas']);
    }

    public function test_guarda_los_parametros(): void
    {
        $input = ['metodos' => 'promedio,peps,ueps', 'separa_flujos' => '1'] + array_map(strval(...), (new Parametros(entidad: 'privada', decimales: 0))->toRow());
        $recorder = new ParametrosRecorder($this->registro());
        $recorder->save($input);
        $this->assertSame(['privada', 0], [$this->registro()->parametros()->entidad, $this->registro()->parametros()->decimales]);
        $this->assertStringContainsString('Pública → Privada', (string) $this->db->table('auditoria')->value('detalle'));

        $this->assertRechaza('lo usa la bodega 03', fn () => $recorder->save(['metodos' => 'promedio,peps'] + $input));
        $this->mover('COM', 2, 1, 1000);
        $this->assertRechaza('ya hay movimientos', fn () => $recorder->save(['separa_flujos' => '0'] + $input));
        $this->assertRechaza('fecha futura', fn () => $recorder->save(['cerrado_hasta' => '2026-07-01'] + $input));
    }

    private function catalogos(): CatalogoRecorder
    {
        return new CatalogoRecorder($this->registro());
    }
}
