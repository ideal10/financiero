<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Clasificador;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;

/**
 * Crea, edita y anula un clasificador de rubros, cada cosa en una transacción
 * con su auditoría.
 *
 * Se conserva de la legacy, con su prueba: el detalle guarda primero las
 * cuentas mayores de los rubros (tipo A), por nivel, y luego los rubros
 * (tipo C) con el nombre de su cuenta; editar reemplaza todo el detalle; uno
 * anulado no se edita.
 *
 * Diferencias deliberadas (docs/es/presupuesto/clasificadores-ingresos.md y
 * clasificadores-gastos.md): un rubro nuevo tiene que estar en la ejecución; no se anula dos
 * veces; guardar sin cambios no escribe nada, y la auditoría de una edición
 * dice solo lo que cambió.
 */
final readonly class ClasificadorRecorder
{
    private const int LARGO_NOMBRE_RUBRO = 500;

    /** Con más rubros la auditoría lleva solo sus códigos: `auditoria.detalle` es un text. */
    private const int RUBROS_CON_NOMBRE = 300;

    private TipoClasificador $tipo;

    public function __construct(private Connection $db, private RubrosClasificables $ejecucion)
    {
        $this->tipo = $ejecucion->tipo();
    }

    /**
     * @param  string  $usuario  el nombre de usuario
     * @param  string  $hoy  Y-m-d, la fecha de creación
     * @return int  el número del clasificador
     *
     * @throws InvalidClasificador
     */
    public function create(NuevoClasificador $nuevo, string $usuario, string $hoy, AuditContext $auditoria): int
    {
        $rubros = $this->ejecucion->elegidos($nuevo->rubros, $nuevo->vigencia);

        return $this->db->transaction(function () use ($nuevo, $rubros, $usuario, $hoy, $auditoria): int {
            $numero = (int) $this->db->table($this->tipo->cabecera())->insertGetId([
                'nombre' => $nuevo->nombre, 'estado' => ClasificadorRepository::ACTIVO, 'user' => $usuario, 'fecha_creacion' => $hoy,
            ]);
            $this->guardarDetalle($numero, $rubros);
            $lineas = self::lineas($rubros, count($rubros));
            $this->auditar($auditoria, AuditAction::Create, $numero, new AuditDetail(
                ['Clasificador' => (string) $numero, 'Fecha' => $hoy, 'Nombre' => $nuevo->nombre, 'Rubros' => (string) count($rubros)],
                self::columnas(count($rubros)),
                $lineas,
            ));

            return $numero;
        });
    }

    /**
     * Los rubros que ya tenía se conservan aunque ya no estén en la ejecución.
     *
     * @return bool  si algo cambió
     *
     * @throws InvalidClasificador
     */
    public function update(int $numero, NuevoClasificador $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($numero, $nuevo, $auditoria): bool {
            $antes = $this->activo($numero, 'editar');
            $agregados = array_values(array_diff($nuevo->rubros, $antes['items']));
            $quitados = array_values(array_diff($antes['items'], $nuevo->rubros));
            if ($agregados === [] && $quitados === [] && $nuevo->nombre === $antes['name']) {
                return false;
            }
            $describir = fn (array $codigos): array => array_map($this->ejecucion->describirCodigo(...), $codigos);
            $nuevos = array_column($this->ejecucion->elegidos($agregados, $nuevo->vigencia), null, 'codigo');
            $this->db->table($this->tipo->cabecera())->where('id', $numero)->update(['nombre' => $nuevo->nombre]);
            $this->db->table($this->tipo->detalle())->where('id_clasificador', $numero)->delete();
            $this->guardarDetalle($numero, array_map(static fn (string $codigo): array => $nuevos[$codigo] ?? $describir([$codigo])[0], $nuevo->rubros));

            $cambios = count($agregados) + count($quitados);
            $this->auditar($auditoria, AuditAction::Edit, $numero, AuditDetail::changes(
                ['Clasificador' => (string) $numero],
                ['Nombre' => $antes['name'], 'Rubros' => (string) count($antes['items'])],
                ['Nombre' => $nuevo->nombre, 'Rubros' => (string) count($nuevo->rubros)],
                self::columnas($cambios),
                self::lineas($describir($quitados), $cambios),
                self::lineas(array_values($nuevos), $cambios),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidClasificador
     */
    public function annul(int $numero, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($numero, $auditoria): void {
            $antes = $this->activo($numero, 'anular');
            $this->db->table($this->tipo->cabecera())->where('id', $numero)->update(['estado' => ClasificadorRepository::ANULADO]);
            $this->auditar($auditoria, AuditAction::Annul, $numero, AuditDetail::changes(
                ['Clasificador' => (string) $numero, 'Nombre' => $antes['name'], 'Rubros' => (string) count($antes['items'])],
                ['Estado' => 'Activo'],
                ['Estado' => 'Anulado'],
            ));
        });
    }

    /**
     * El clasificador, bloqueado hasta el final de la transacción.
     *
     * @return array{name: string, items: list<string>}
     *
     * @throws InvalidClasificador
     */
    private function activo(int $numero, string $accion): array
    {
        $this->db->table($this->tipo->cabecera())->where('id', $numero)->lockForUpdate()->first();
        $clasificador = (new ClasificadorRepository($this->db, $this->tipo))->find($numero);
        if ($clasificador === null) {
            throw new InvalidClasificador("El clasificador {$numero} no existe.");
        }
        if ($clasificador['status'] !== 'S') {
            throw new InvalidClasificador("El clasificador {$numero} está anulado: no se puede {$accion}.");
        }

        return ['name' => $clasificador['name'], 'items' => $clasificador['items']];
    }

    /**
     * @param  list<array<string, mixed>>  $rubros  descritos por RubrosClasificables
     */
    private function guardarDetalle(int $numero, array $rubros): void
    {
        $mayores = $this->ejecucion->cuentasMayores($rubros);
        uksort($mayores, static fn (int|string $a, int|string $b): int => [substr_count((string) $a, '.') + substr_count((string) $a, '-'), (string) $a] <=> [substr_count((string) $b, '.') + substr_count((string) $b, '-'), (string) $b]);
        $filas = [];
        foreach ($mayores as $codigo => $nombre) {
            $filas[] = ['rubros' => (string) $codigo, 'nombre' => mb_substr($nombre, 0, self::LARGO_NOMBRE_RUBRO), 'tipo' => 'A', 'id_clasificador' => $numero];
        }
        foreach ($rubros as $rubro) {
            $filas[] = ['rubros' => $rubro['codigo'], 'nombre' => mb_substr((string) $rubro['nombre'], 0, self::LARGO_NOMBRE_RUBRO), 'tipo' => 'C', 'id_clasificador' => $numero];
        }
        foreach (array_chunk($filas, 500) as $grupo) {
            $this->db->table($this->tipo->detalle())->insert($grupo);
        }
    }

    /**
     * @return list<string>
     */
    private static function columnas(int $cantidad): array
    {
        return $cantidad > self::RUBROS_CON_NOMBRE ? ['Rubro'] : ['Rubro', 'Nombre'];
    }

    /**
     * @param  list<array<string, mixed>>  $rubros
     * @return list<list<string>>
     */
    private static function lineas(array $rubros, int $cantidad): array
    {
        return array_map(static fn (array $rubro): array => $cantidad > self::RUBROS_CON_NOMBRE
            ? [(string) $rubro['codigo']]
            : [(string) $rubro['codigo'], (string) $rubro['nombre']], $rubros);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $numero, AuditDetail $detalle): void
    {
        $this->db->table('auditoria')->insert([
            'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
            'accion' => $accion->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $this->tipo->titulo(), 'fecha' => $auditoria->recordedAt,
            'consecutivo' => (string) $numero, 'detalle' => $detalle->toJson(),
        ]);
    }
}
