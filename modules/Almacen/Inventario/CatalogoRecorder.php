<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditSnapshot;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea y cambia bodegas, grupos y artículos, sin tocar lo que ya dice el Kardex.
 */
final readonly class CatalogoRecorder
{
    /** Cifras del consecutivo de un artículo dentro de su grupo. */
    private const int CIFRAS = 5;

    /** La unidad de un artículo que no decía cuál: se puede corregir aunque ya se haya movido. */
    private const string SIN_UNIDAD = 'Por definir';

    public function __construct(private Connection $db, private AuditContext $audit)
    {
    }

    /**
     * @param  array<string, mixed>  $input  codigo, nombre y activo (S o N)
     * @param  int|null  $id  null para crear
     *
     * @throws InvalidInventario
     */
    public function guardarBodega(?int $id, array $input): int
    {
        $datos = ['nombre' => self::texto($input, 'nombre', 100, 'el nombre'), 'activo' => self::activo($input)];

        return $this->db->transaction(function () use ($id, $input, $datos): int {
            $antes = $this->anterior(Catalogo::Bodegas, $id);
            if ($antes === null) {
                $datos = ['codigo' => $this->codigoLibre(Catalogo::Bodegas, self::texto($input, 'codigo', 10, 'el código'))] + $datos;
            } elseif (! $datos['activo'] && $this->hayExistencias('bodega_id', (int) $antes['id'])) {
                throw new InvalidInventario('La bodega todavía tiene existencias. Trasládelas antes de desactivarla.');
            }

            return $this->escribir(Catalogo::Bodegas, $antes, $datos);
        });
    }

    /**
     * Cambiar el método es cambiar una política contable, que la norma (4.1)
     * manda aplicar como si siempre hubiera sido así. Solo se puede antes del
     * primer movimiento.
     *
     * @param  array<string, mixed>  $input  codigo, nombre, metodo, concepto y activo (S o N)
     * @param  int|null  $id  null para crear
     *
     * @throws InvalidInventario
     */
    public function guardarGrupo(?int $id, array $input): int
    {
        $metodo = MetodoValoracion::tryFrom(self::leer($input, 'metodo')) ?? throw new InvalidInventario('Escoja el método de valoración.');
        $datos = ['nombre' => self::texto($input, 'nombre', 100, 'el nombre'), 'metodo' => $metodo->value, 'concepto' => self::leer($input, 'concepto'), 'activo' => self::activo($input)];

        return $this->db->transaction(function () use ($id, $input, $datos): int {
            // InventarioRecorder tiene bloqueada esta fila mientras registra.
            $antes = $this->anterior(Catalogo::Grupos, $id);
            if ($datos['concepto'] !== '' && $this->db->table('conceptoscontables')->where(['codigo' => $datos['concepto'], 'modulo' => '5', 'tipo' => 'AE'])->doesntExist()) {
                throw new InvalidInventario('El concepto contable no existe.');
            }
            if ($antes === null) {
                $codigo = self::leer($input, 'codigo');
                if (preg_match('/^\d{4}$/', $codigo) !== 1) {
                    throw new InvalidInventario('El código del grupo son cuatro cifras.');
                }
                $datos = ['codigo' => $this->codigoLibre(Catalogo::Grupos, $codigo)] + $datos;
            } elseif ($datos['metodo'] !== $antes['metodo'] && $this->seHaMovido('a.grupo_id', (int) $antes['id'])) {
                throw new InvalidInventario('El método no se puede cambiar: ya hay movimientos de artículos del grupo.');
            }

            return $this->escribir(Catalogo::Grupos, $antes, $datos);
        });
    }

    /**
     * Su código es el del grupo y el consecutivo que sigue en él; ni el uno ni
     * el otro cambian después.
     *
     * @param  array<string, mixed>  $input  grupo, nombre, unspsc, unidad, clase y activo (S o N)
     * @param  int|null  $id  null para crear
     *
     * @throws InvalidInventario
     */
    public function guardarArticulo(?int $id, array $input): int
    {
        $clase = self::leer($input, 'clase');
        if (! in_array($clase, ['consumo', 'devolutivo'], true)) {
            throw new InvalidInventario('Escoja si es de consumo o devolutivo.');
        }
        $unspsc = self::leer($input, 'unspsc');
        if ($unspsc !== '' && preg_match('/^\d{8}$/', $unspsc) !== 1) {
            throw new InvalidInventario('El código UNSPSC son ocho cifras.');
        }
        $datos = ['nombre' => self::texto($input, 'nombre', 300, 'el nombre'), 'unspsc' => $unspsc, 'unidad' => self::texto($input, 'unidad', 50, 'la unidad'), 'clase' => $clase, 'activo' => self::activo($input)];

        return $this->db->transaction(function () use ($id, $input, $datos): int {
            $antes = $this->anterior(Catalogo::Articulos, $id);
            if ($antes === null) {
                $grupo = $this->db->table('inventario_grupos')->where(['id' => (int) self::leer($input, 'grupo'), 'activo' => 1])->lockForUpdate()->first() ?? throw new InvalidInventario('Escoja un grupo activo.');
                $ultimo = (int) substr((string) $this->db->table('inventario_articulos')->where('grupo_id', $grupo->id)->max('codigo'), strlen($grupo->codigo));
                if ($ultimo >= 10 ** self::CIFRAS - 1) {
                    throw new InvalidInventario('El grupo ya no tiene códigos libres.');
                }
                $datos = ['grupo_id' => $grupo->id, 'codigo' => $grupo->codigo.str_pad((string) ($ultimo + 1), self::CIFRAS, '0', STR_PAD_LEFT)] + $datos;
            } elseif ($datos['unidad'] !== $antes['unidad'] && $antes['unidad'] !== self::SIN_UNIDAD && $this->seHaMovido('a.id', (int) $antes['id'])) {
                throw new InvalidInventario('La unidad no se puede cambiar: el artículo ya tiene movimientos.');
            }

            return $this->escribir(Catalogo::Articulos, $antes, $datos);
        });
    }

    /**
     * @return array<string, mixed>|null la fila, bloqueada; null si se va a crear
     *
     * @throws InvalidInventario
     */
    private function anterior(Catalogo $catalogo, ?int $id): ?array
    {
        return $id === null ? null : (array) ($this->db->table($catalogo->value)->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidInventario('El registro no existe.'));
    }

    /**
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>  $datos
     */
    private function escribir(Catalogo $catalogo, ?array $antes, array $datos): int
    {
        $id = $antes['id'] ?? $this->db->table($catalogo->value)->insertGetId($datos);
        if ($antes !== null) {
            $this->db->table($catalogo->value)->where('id', $id)->update($datos);
        }
        $ver = static fn (?array $fila): array => AuditSnapshot::fields($fila === null ? null : ['activo' => $fila['activo'] ? 'Sí' : 'No'] + $fila, $catalogo->campos());
        $despues = $datos + ($antes ?? []);
        $detalle = $antes === null
            ? new AuditDetail($ver($despues))
            : AuditDetail::changes(['Código' => (string) $antes['codigo']], $ver($antes), $ver($despues));
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($this->audit, $antes === null ? AuditAction::Create : AuditAction::Edit, $catalogo->label(), (string) $despues['codigo'], $detalle));

        return (int) $id;
    }

    /**
     * @throws InvalidInventario
     */
    private function codigoLibre(Catalogo $catalogo, string $codigo): string
    {
        if ($this->db->table($catalogo->value)->where('codigo', $codigo)->exists()) {
            throw new InvalidInventario("Ya existe el código {$codigo}.");
        }

        return $codigo;
    }

    private function seHaMovido(string $columna, int $id): bool
    {
        return $this->db->table('inventario_existencias as e')->join('inventario_articulos as a', 'a.id', '=', 'e.articulo_id')->where($columna, $id)->whereNotNull('e.ultimo_movimiento')->exists();
    }

    private function hayExistencias(string $columna, int $id): bool
    {
        return $this->db->table('inventario_existencias')->where($columna, $id)->where('cantidad', '>', 0)->exists();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function leer(array $input, string $campo): string
    {
        return is_scalar($input[$campo] ?? null) ? trim((string) $input[$campo]) : '';
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidInventario
     */
    private static function texto(array $input, string $campo, int $largo, string $nombre): string
    {
        $texto = self::leer($input, $campo);
        if ($texto === '') {
            throw new InvalidInventario("Escriba {$nombre}.");
        }

        return mb_strlen($texto) <= $largo ? $texto : throw new InvalidInventario(ucfirst($nombre)." admite hasta {$largo} caracteres.");
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function activo(array $input): int
    {
        return self::leer($input, 'activo') === 'N' ? 0 : 1;
    }
}
