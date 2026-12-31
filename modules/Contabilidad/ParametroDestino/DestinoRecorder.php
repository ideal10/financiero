<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroDestino;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/**
 * Crea, edita, inactiva y reactiva los destinos de una lista con sus cuentas, en
 * una transacción con su auditoría (docs/es/contabilidad/parametros-destino-compra.md).
 */
final readonly class DestinoRecorder
{
    /** Las pantallas que lo leen esperan dos cifras. */
    private const int MAXIMO = 99;

    public function __construct(private Connection $db, private ListaDestinos $lista)
    {
    }

    /**
     * @return string el código: el siguiente al mayor
     *
     * @throws InvalidDestino
     */
    public function crear(Destino $nuevo, AuditContext $auditoria): string
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): string {
            $numero = 1 + (int) $this->db->table($this->lista->tabla())->lockForUpdate()->selectRaw('MAX(CAST(codigo AS UNSIGNED)) AS mayor')->value('mayor');
            if ($numero > self::MAXIMO) {
                throw new InvalidDestino('No quedan códigos de dos cifras.');
            }
            $codigo = str_pad((string) $numero, 2, '0', STR_PAD_LEFT);
            $this->validar($codigo, $nuevo, null);

            $this->db->table($this->lista->tabla())->insert(['codigo' => $codigo, 'nombre' => $nuevo->nombre, 'estado' => 'S']);
            $this->guardarRangos($codigo, $nuevo);
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Código' => $codigo, 'Nombre' => $nuevo->nombre], $this->columnas(), $this->filas($nuevo)));

            return $codigo;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidDestino
     */
    public function editar(string $codigo, Destino $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): bool {
            $antes = $this->bloquear($codigo);
            if ($nuevo->nombre === $antes->nombre && $nuevo->claves() === $antes->claves()) {
                return false;
            }
            $this->validar($codigo, $nuevo, $antes);

            $this->db->table($this->lista->tabla())->where('codigo', $codigo)->update(['nombre' => $nuevo->nombre]);
            $this->guardarRangos($codigo, $nuevo);
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes(
                ['Destino' => $codigo.' - '.$antes->nombre],
                ['Nombre' => $antes->nombre],
                ['Nombre' => $nuevo->nombre],
                $this->columnas(),
                $this->filas($antes),
                $this->filas($nuevo),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidDestino si no existe o ya está así
     */
    public function cambiarEstado(string $codigo, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $activo, $auditoria): void {
            $destino = $this->bloquear($codigo);
            if ($destino->activo === $activo) {
                throw new InvalidDestino('El destino ya está '.($activo ? 'activo.' : 'inactivo.'));
            }

            $this->db->table($this->lista->tabla())->where('codigo', $codigo)->update(['estado' => $activo ? 'S' : 'N']);
            $this->auditar($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $codigo, AuditDetail::changes(
                ['Destino' => $codigo.' - '.$destino->nombre],
                ['Estado' => $destino->activo ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    private function bloquear(string $codigo): Destino
    {
        $this->db->table($this->lista->tabla())->where('codigo', $codigo)->lockForUpdate()->first();

        return (new DestinoRepository($this->db, $this->lista))->encontrar($codigo) ?? throw new InvalidDestino('El destino no existe.');
    }

    /** Las filas que ya estaban no se revisan, para que una antigua no impida corregir otro dato. */
    private function validar(string $codigo, Destino $nuevo, ?Destino $antes): void
    {
        if ($nuevo->nombre !== $antes?->nombre && $this->db->table($this->lista->tabla())->where('nombre', $nuevo->nombre)->where('codigo', '<>', $codigo)->exists()) {
            throw new InvalidDestino('Ya existe un destino con ese nombre.', 'nombre');
        }

        $anteriores = $antes?->claves() ?? [];
        foreach ($nuevo->rangos as $rango) {
            if (in_array($rango->clave(), $anteriores, true)) {
                continue;
            }
            foreach ([$rango->desde, $rango->hasta] as $cuenta) {
                if (! $this->db->table('cuentasnicsp')->where('cuenta', $cuenta)->where('estado', 'S')->exists()) {
                    throw new InvalidDestino("La cuenta {$cuenta} no existe o está inactiva.", 'rangos');
                }
            }
        }
    }

    /** Quita las filas que ya no están y agrega las nuevas; las demás no se tocan. */
    private function guardarRangos(string $codigo, Destino $destino): void
    {
        $tabla = $this->lista->tablaRangos();
        $claves = $destino->claves();
        $guardadas = [];
        foreach ($this->db->table($tabla)->where('codigo', $codigo)->get() as $fila) {
            $clave = RangoCuentas::fromRow($fila, $this->lista->conFecha())->clave();
            if (in_array($clave, $claves, true)) {
                $guardadas[] = $clave;
            } else {
                $this->db->table($tabla)->where('id_det', $fila->id_det)->delete();
            }
        }

        foreach ($destino->rangos as $rango) {
            if (! in_array($rango->clave(), $guardadas, true)) {
                $this->db->table($tabla)->insert([
                    'codigo' => $codigo, 'cuenta_inicial' => $rango->desde, 'cuenta_final' => $rango->hasta, 'estado' => 'S',
                    ...($this->lista->conFecha() ? ['fecha' => $rango->fecha] : $this->sinFecha()),
                ]);
            }
        }
    }

    /**
     * Lo que `almdestinocompra_det` exige y la pantalla no pide: el id, que no es
     * automático, y la fecha. Va la última ya registrada, y no la de hoy, porque
     * acti-cuentasContrucciones.php y acti-cuentasMontajes.php comparan con la
     * mayor de esta tabla las fechas de los destinos de salida de almacén.
     *
     * @return array{id_det: int, fecha: string}
     */
    private function sinFecha(): array
    {
        $tabla = $this->db->table($this->lista->tablaRangos());

        return [
            'id_det' => 1 + (int) (clone $tabla)->lockForUpdate()->max('id_det'),
            'fecha' => (string) ((clone $tabla)->where('fecha', '>', '1000-01-01')->max('fecha') ?? date('Y-m-d')),
        ];
    }

    /**
     * @return list<string>
     */
    private function columnas(): array
    {
        return ['Desde la cuenta', 'Hasta la cuenta', ...($this->lista->conFecha() ? ['Rige desde'] : [])];
    }

    /**
     * @return list<list<string>>
     */
    private function filas(Destino $destino): array
    {
        return array_map(fn (RangoCuentas $rango): array => [$rango->desde, $rango->hasta, ...($this->lista->conFecha() ? [$rango->fecha] : [])], $destino->rangos);
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, $this->lista->funcion(), $codigo, $detalle));
    }
}
