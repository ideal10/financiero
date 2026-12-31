<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\CuentasParametro;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\EstadoParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Crea, edita, inactiva y reactiva las cuentas de un tipo de activo con su
 * auditoría (docs/es/contabilidad/programacion-contable.md). El nombre es el del
 * tipo de activo. Solo escribe las filas que cambian.
 */
final readonly class ActivoRecorder
{
    private const string UNO = 'Tipo de activo';

    public function __construct(private Connection $db, private TipoActivo $tipo)
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  tipo (seis cifras) y filas, una lista en JSON de {linea, fecha, centro, disposicion} y las cuentas
     *
     * @throws InvalidParametro
     */
    public function crear(array $entrada, AuditContext $auditoria): int
    {
        return $this->db->transaction(function () use ($entrada, $auditoria): int {
            [$tipo, $lineas] = $this->leer($entrada);
            $nombre = $this->nombreDe($tipo, 0);
            $this->validar($lineas, []);

            $id = (int) $this->db->table($this->tipo->tabla())->insertGetId(['nombre' => $nombre, 'estado' => 'S']);
            $this->insertar($id, $tipo, $lineas);
            $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Código' => (string) $id, self::UNO => "{$tipo} - {$nombre}"], LineaActivo::columnas($this->tipo), $this->celdas($lineas)));

            return $id;
        });
    }

    /**
     * @param  array<string, mixed>  $entrada  como en crear()
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function editar(int $id, array $entrada, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($id, $entrada, $auditoria): bool {
            $cabecera = $this->db->table($this->tipo->tabla())->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidParametro('El registro no existe.');
            ['tipo' => $tipoAntes, 'lineas' => $lineasAntes] = (new ActivosContables($this->db, $this->tipo))->detalle($id);
            [$tipo, $lineas] = $this->leer($entrada);

            $antes = array_column($lineasAntes, null, 'id');
            $eliminadas = array_diff_key($antes, array_column($lineas, null, 'id'));
            $cambiadas = array_values(array_filter($lineas, static fn (LineaActivo $linea): bool => $linea->toRow() !== ($antes[$linea->id] ?? null)?->toRow()));
            if ($tipo === $tipoAntes && $eliminadas === [] && $cambiadas === []) {
                return false;
            }
            $nombreAntes = trim((string) $cabecera->nombre);
            $nombre = $tipo === $tipoAntes ? $nombreAntes : $this->nombreDe($tipo, $id);
            $this->validar($lineas, $antes);

            // El id del detalle se repite entre registros: siempre va con el de la cabecera.
            $detalle = fn () => $this->db->table($this->tipo->detalle())->where('id_cab', $id);
            if ($tipo !== $tipoAntes) {
                $this->db->table($this->tipo->tabla())->where('id', $id)->update(['nombre' => $nombre]);
                $detalle()->update(['tipo' => (int) $tipo]);
            }
            $detalle()->whereIn('id', array_keys($eliminadas))->delete();
            foreach ($cambiadas as $linea) {
                if ($linea->id !== 0) {
                    $detalle()->where('id', $linea->id)->update($linea->toRow());
                }
            }
            $this->insertar($id, $tipo, array_filter($cambiadas, static fn (LineaActivo $linea): bool => $linea->id === 0));
            $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes(
                ['Registro' => "{$id} - {$nombreAntes}"],
                [self::UNO => trim("{$tipoAntes} - {$nombreAntes}", ' -')],
                [self::UNO => "{$tipo} - {$nombre}"],
                LineaActivo::columnas($this->tipo),
                $this->celdas($lineasAntes),
                $this->celdas($lineas),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidParametro si no existe o ya está así
     */
    public function cambiarEstado(int $id, bool $activo, AuditContext $auditoria): void
    {
        (new EstadoParametro($this->db, $this->tipo->tabla(), 'id', $this->tipo->nombre(), self::UNO))->cambiar((string) $id, $activo, $auditoria);
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array{string, list<LineaActivo>}
     */
    private function leer(array $entrada): array
    {
        $campos = new EntradaParametro($entrada);
        $lineas = array_map(fn (EntradaParametro $fila): LineaActivo => LineaActivo::fromInput($fila, $this->tipo), $campos->filas('filas'));

        return [$campos->texto('tipo'), $lineas];
    }

    /** El nombre del tipo de activo, si se puede usar en ese registro (0 si es nuevo). */
    private function nombreDe(string $tipo, int $id): string
    {
        $activo = array_find((new ActivosContables($this->db, $this->tipo))->catalogo(), static fn (array $uno): bool => $uno['codigo'] === $tipo && $uno['activo']);
        if ($activo === null) {
            throw new InvalidParametro('Escoja el tipo de activo.', 'tipo');
        }
        $otro = $this->db->table($this->tipo->detalle())->where('tipo', (int) $tipo)->where('id_cab', '<>', $id)->value('id_cab');
        if ($otro !== null) {
            throw new InvalidParametro("Ese tipo de activo ya tiene sus cuentas en el registro {$otro}.", 'tipo');
        }

        return $activo['nombre'];
    }

    /**
     * Las filas que ya estaban y no cambian no se revisan, para que una cuenta
     * antigua no impida corregir otra.
     *
     * @param  list<LineaActivo>  $lineas
     * @param  array<int, LineaActivo>  $antes
     */
    private function validar(array $lineas, array $antes): void
    {
        if ($lineas === []) {
            throw new InvalidParametro('Agregue al menos una fila de cuentas.', 'filas');
        }
        $guardadas = array_filter(array_column($lineas, 'id'));
        if (array_diff($guardadas, array_keys($antes)) !== [] || count($guardadas) !== count(array_unique($guardadas))) {
            throw new InvalidParametro('Las cuentas cambiaron mientras las editaba. Vuelva a abrir el registro.', 'filas');
        }

        $veces = array_count_values(array_map(static fn (LineaActivo $linea): string => $linea->clave(), $lineas));
        $cuentas = new CuentasParametro($this->db);
        foreach ($lineas as $linea) {
            if ($linea->toRow() === ($antes[$linea->id] ?? null)?->toRow()) {
                continue;
            }
            if (! Fecha::isValida($linea->fecha)) {
                throw new InvalidParametro('Escriba desde qué fecha rige cada fila.', 'filas');
            }
            if (in_array('', $linea->cuentas, true)) {
                throw new InvalidParametro('Escoja todas las cuentas de cada fila.', 'filas');
            }
            foreach ($linea->cuentas as $cuenta) {
                $cuentas->exigir($cuenta, 'filas');
            }
            if (! $this->db->table('centrocosto')->where('id_cc', $linea->centro)->where('estado', 'S')->exists()) {
                throw new InvalidParametro('Escoja un centro de costo activo en cada fila.', 'filas');
            }
            if ($this->tipo->conDisposicion() && ! $this->db->table('acti_disposicionactivos')->where('id', (int) $linea->disposicion)->where('estado', 'S')->exists()) {
                throw new InvalidParametro('Escoja la disposición del activo en cada fila.', 'filas');
            }
            if ($veces[$linea->clave()] > 1) {
                throw new InvalidParametro('Hay dos filas con la misma fecha'.($this->tipo->conDisposicion() ? ', centro de costo y disposición.' : ' y centro de costo.'), 'filas');
            }
        }
    }

    /**
     * @param  array<int, LineaActivo>  $lineas
     */
    private function insertar(int $id, string $tipo, array $lineas): void
    {
        foreach ($lineas as $linea) {
            $this->db->table($this->tipo->detalle())->insert(['id_cab' => $id, 'estado' => 'S', 'tipo' => (int) $tipo, ...$linea->toRow()]);
        }
    }

    /**
     * @param  list<LineaActivo>  $lineas
     * @return list<list<string>>
     */
    private function celdas(array $lineas): array
    {
        return array_map(fn (LineaActivo $linea): array => $linea->celdas($this->tipo), $lineas);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, $this->tipo->nombre(), (string) $id, $detalle));
    }
}
