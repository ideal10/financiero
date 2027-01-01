<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Almacen\Kardex\Capa;
use Modules\Almacen\Kardex\Cifras;
use Modules\Almacen\Kardex\Clave;
use Modules\Almacen\Kardex\CorreccionRecorder;
use Modules\Almacen\Kardex\DatosDocumento;
use Modules\Almacen\Kardex\DocumentoRecorder;
use Modules\Almacen\Kardex\InvalidKardex;
use Modules\Almacen\Kardex\Libro;
use Modules\Almacen\Kardex\LineaDocumento;
use Modules\Almacen\Kardex\Metodo;
use Modules\Almacen\Kardex\Registro;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las tablas del kardex como las crea su migración, con las bodegas 1
 * (promedio), 2 (PEPS) y 3 (UEPS) y los artículos 1 (CUADERNO, en unidades), 2
 * (ACEITE, en litros) y 3 (ASEO, un servicio). Hoy es 30 de junio de 2026 y
 * Contabilidad está cerrada hasta el 31 de diciembre de 2025.
 */
trait TablasKardex
{
    use RunsMigration;
    use ThrowawayDatabase;

    private const string HOY = '2026-06-30';

    private Connection $db;

    /** @var array<string, int> código => id */
    private array $tipos;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        $this->migrate($con, '2027_01_01_000185_create_kardex_prueba');
        foreach ([
            'CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion VARCHAR(20) NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(50) NOT NULL, persona INT NOT NULL DEFAULT 1, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '')",
            "INSERT INTO terceros (cedulanit, razonsocial) VALUES ('900', 'PAPELERIA SA')",
            "INSERT INTO kardex_bodegas (id, codigo, nombre, metodo) VALUES (1, '01', 'PROMEDIO', 'promedio'), (2, '02', 'PEPS', 'peps'), (3, '03', 'UEPS', 'ueps'), (4, '04', 'OTRA PEPS', 'peps')",
            "INSERT INTO kardex_articulos (id, codigo, nombre, categoria_id, unidad_id, servicio) VALUES (1, 'A1', 'CUADERNO', 1, 1, 0), (2, 'A2', 'ACEITE', 1, 5, 0), (3, 'A3', 'ASEO', 1, 1, 1)",
            "UPDATE kardex_parametros SET metodos_distintos = 'permitir', metodos = 'promedio,peps,ueps'",
        ] as $sql) {
            $con->query($sql);
        }
        $this->db = $this->throwawayConnection();
        $this->tipos = $this->db->table('kardex_tipos')->pluck('id', 'codigo')->map(static fn (mixed $id): int => (int) $id)->all();
    }

    private function registro(): Registro
    {
        return new Registro($this->db, new AuditContext(5, 9, 7, '10.0.0.1', self::HOY.' 08:00:00'), 'JEFE', static fn (string $fecha): bool => $fecha >= '2026-01-01');
    }

    private function documentos(): DocumentoRecorder
    {
        return new DocumentoRecorder($this->registro());
    }

    private function correcciones(): CorreccionRecorder
    {
        return new CorreccionRecorder($this->registro());
    }

    /**
     * @param  array<string, mixed>  $campos  los demás de DatosDocumento
     */
    private function datos(string $tipo, string $fecha, array $lineas, array $campos = []): DatosDocumento
    {
        static $soporte = 0;

        return new DatosDocumento(...$campos + [
            'tipo' => $this->tipos[$tipo], 'fecha' => $fecha, 'llave' => bin2hex(random_bytes(16)), 'lineas' => $lineas,
            'tercero' => in_array($tipo, ['COM', 'DON', 'VEN'], true) ? '900' : '', 'soporte' => $tipo === 'COM' ? 'F'.++$soporte : '', 'soporteFecha' => $tipo === 'COM' ? $fecha : '',
        ]);
    }

    /**
     * Confirma un documento de una línea.
     *
     * @param  array<string, mixed>  $campos
     * @param  list<string>  $avisos  los aceptados
     */
    private function mover(string $tipo, int $bodega, float $cantidad, float $unitario = 0, string $fecha = '2026-02-01', ?int $destino = null, ?int $origen = null, int $articulo = 1, array $campos = [], array $avisos = []): int
    {
        return $this->documentos()->save(null, $this->datos($tipo, $fecha, [self::linea($articulo, $bodega, $cantidad, $unitario, $destino, $origen)], $campos), true, $avisos);
    }

    private static function linea(int $articulo, int $bodega, float $cantidad, float $unitario = 0, ?int $destino = null, ?int $origen = null): LineaDocumento
    {
        return new LineaDocumento($articulo, $bodega, Cifras::cantidad($cantidad), Cifras::valor($unitario), destino: $destino, origen: $origen);
    }

    private function revertir(int $documento, float $cantidad, string $fecha = self::HOY, bool $isAuthorized = false): int
    {
        return $this->correcciones()->reverse($documento, [$this->movimiento($documento) => Cifras::cantidad($cantidad)], $fecha, 'Error', bin2hex(random_bytes(16)), $isAuthorized);
    }

    private function anular(int $documento, string $fecha = self::HOY, bool $isAuthorized = false): int
    {
        return $this->correcciones()->annul($documento, $fecha, 'Error', bin2hex(random_bytes(16)), $isAuthorized);
    }

    private function movimiento(int $documento): int
    {
        return (int) $this->db->table('kardex_movimientos')->where('documento_id', $documento)->min('id');
    }

    /**
     * Revisa el saldo y que las capas digan lo mismo que el kardex.
     */
    private function assertSaldo(float $cantidad, float $valor, int $bodega, int $articulo = 1): void
    {
        $libro = new Libro($this->db, $this->registro()->parametros());
        $clave = new Clave($articulo, $bodega, 'contable', [1 => Metodo::Promedio, 2 => Metodo::Peps, 3 => Metodo::Ueps, 4 => Metodo::Peps][$bodega], 'X');
        $saldo = $libro->saldo($clave);
        $this->assertSame([Cifras::cantidad($cantidad), Cifras::valor($valor)], [$saldo->cantidad, $saldo->valor], "Saldo de la bodega {$bodega}");
        if ($saldo->cantidad >= 0) {
            $capas = $libro->disponibles($clave);
            $this->assertSame([$saldo->cantidad, $saldo->valor], [Capa::cantidadDe($capas), Capa::valorDe($capas)], "Capas de la bodega {$bodega}");
        }
    }

    private function valorDe(int $documento): float
    {
        return (float) $this->db->table('kardex_movimientos')->where('documento_id', $documento)->sum('valor');
    }

    private function parametro(string $nombre, string|int|null $valor): void
    {
        $this->db->table('kardex_parametros')->update([$nombre => $valor]);
    }

    private function assertRechaza(string $mensaje, callable $accion): InvalidKardex
    {
        $antes = [$this->db->table('kardex_documentos')->count(), $this->db->table('kardex_movimientos')->count(), $this->db->table('kardex_capas')->count()];
        try {
            $accion();
        } catch (InvalidKardex $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
            $this->assertSame($antes, [$this->db->table('kardex_documentos')->count(), $this->db->table('kardex_movimientos')->count(), $this->db->table('kardex_capas')->count()], 'No debe quedar nada a medias');

            return $e;
        }
        $this->fail("No se rechazó: {$mensaje}.");
    }
}
