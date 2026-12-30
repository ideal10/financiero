<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariableRetencion;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;

/**
 * Crea, edita, inactiva y reactiva los descuentos de nómina a favor de terceros
 * con sus cuentas, en una transacción con su auditoría
 * (docs/es/gestion-humana/variables-retencion.md).
 */
final readonly class VariableRetencionRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Variables de retención de nómina';

    public const string TERCERO_FIJO = 'El tercero no se cambia: ya se descontó en una nómina, y sus egresos se buscan por él. Cree otra variable.';

    /** Lo que llevan todas las filas del detalle: módulo de nómina, retención. */
    private const array FIJOS = ['tipo' => 'R', 'tipocuenta' => 'N', 'estado' => 'S', 'modulo' => '2'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return string el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(VariableRetencion $nueva, AuditContext $auditoria): string
    {
        return $this->db->transaction(function () use ($nueva, $auditoria): string {
            // La declaración de retenciones no distingue una variable de un medio de pago con el mismo código.
            $medios = $this->db->table('tesomediodepagossf')->pluck('id')->map(intval(...))->all();
            $codigo = (new CodigosNomina($this->db, VariableRetencionRepository::TABLA))->siguiente($medios);
            $this->validar($codigo, $nueva, null);

            $this->db->table(VariableRetencionRepository::TABLA)->insert(['codigo' => $codigo, 'estado' => 'S'] + $nueva->toRow());
            $this->guardarCuentas($codigo, $nueva);
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Código' => $codigo] + $nueva->campos(), VariableRetencion::COLUMNAS, $nueva->cuentasTexto()));

            return $codigo;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(string $codigo, VariableRetencion $nueva, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nueva, $auditoria): bool {
            $antes = $this->bloquear($codigo);
            $cambios = array_diff_assoc($nueva->toRow(), $antes->toRow());
            $isCuentas = $nueva->claves() !== $antes->claves();
            if ($cambios === [] && ! $isCuentas) {
                return false;
            }
            $this->validar($codigo, $nueva, $antes);

            if ($cambios !== []) {
                $this->db->table(VariableRetencionRepository::TABLA)->where('codigo', $codigo)->update($cambios);
            }
            if ($isCuentas) {
                $this->guardarCuentas($codigo, $nueva);
            }
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes(
                ['Variable de retención' => $codigo.' - '.$antes->nombre],
                $antes->campos(),
                $nueva->campos(),
                VariableRetencion::COLUMNAS,
                $antes->cuentasTexto(),
                $nueva->cuentasTexto(),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si al inactivarla quedarían cuotas por descontar
     */
    public function cambiarEstado(string $codigo, bool $activa, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $activa, $auditoria): void {
            $variable = $this->bloquear($codigo);
            if ($variable->activa === $activa) {
                throw new InvalidParametroNomina('La variable ya está '.($activa ? 'activa.' : 'inactiva.'));
            }
            if (! $activa && ($pendientes = (new VariableRetencionRepository($this->db))->descuentosPendientes($codigo)) > 0) {
                throw new InvalidParametroNomina('No se puede inactivar: '.($pendientes === 1 ? 'un descuento de empleado tiene' : "{$pendientes} descuentos de empleados tienen").' cuotas sin pagar.');
            }

            $this->db->table(VariableRetencionRepository::TABLA)->where('codigo', $codigo)->update(['estado' => $activa ? 'S' : 'N']);
            $this->auditar($auditoria, $activa ? AuditAction::Edit : AuditAction::Annul, $codigo, AuditDetail::changes(
                ['Variable de retención' => $codigo.' - '.$variable->nombre],
                ['Estado' => $variable->activa ? 'Activa' : 'Inactiva'],
                ['Estado' => $activa ? 'Activa' : 'Inactiva'],
            ));
        });
    }

    private function bloquear(string $codigo): VariableRetencion
    {
        $this->db->table(VariableRetencionRepository::TABLA)->where('codigo', $codigo)->lockForUpdate()->first();

        return (new VariableRetencionRepository($this->db))->encontrar($codigo) ?? throw new InvalidParametroNomina('La variable de retención no existe.');
    }

    /** El tercero y las filas que ya estaban no se revisan, para que uno antiguo no impida corregir otro dato. */
    private function validar(string $codigo, VariableRetencion $nueva, ?VariableRetencion $antes): void
    {
        if ($nueva->nombre !== $antes?->nombre && $this->db->table(VariableRetencionRepository::TABLA)->where('nombre', $nueva->nombre)->where('codigo', '<>', $codigo)->exists()) {
            throw new InvalidParametroNomina('Ya existe una variable de retención con ese nombre.', 'nombre');
        }

        if ($nueva->beneficiario !== $antes?->beneficiario) {
            if ($antes !== null && (new VariableRetencionRepository($this->db))->estaLiquidada($codigo)) {
                throw new InvalidParametroNomina(self::TERCERO_FIJO, 'beneficiario');
            }
            if (! $this->db->table('terceros')->where('cedulanit', $nueva->beneficiario)->where('estado', 'S')->exists()) {
                throw new InvalidParametroNomina('El tercero no existe o está inactivo.', 'beneficiario');
            }
        }

        $anteriores = $antes?->claves() ?? [];
        foreach ($nueva->cuentas as $linea) {
            if (in_array(VariableRetencion::clave($linea), $anteriores, true)) {
                continue;
            }
            if ($linea['fecha'] === '') {
                throw new InvalidParametroNomina("Cuenta {$linea['cuenta']}: escriba desde qué fecha se usa.", 'cuentas');
            }
            if (! $this->db->table('cuentasnicsp')->where('cuenta', $linea['cuenta'])->where('tipo', 'Auxiliar')->where('estado', 'S')->exists()) {
                throw new InvalidParametroNomina("La cuenta {$linea['cuenta']} no existe, está inactiva o no es auxiliar.", 'cuentas');
            }
        }
    }

    /** Quita las filas que ya no están y agrega las nuevas; las demás no se tocan. */
    private function guardarCuentas(string $codigo, VariableRetencion $variable): void
    {
        $claves = $variable->claves();
        $guardadas = [];
        foreach ($this->db->table(VariableRetencionRepository::DETALLE)->where('codigo', $codigo)->get() as $fila) {
            $clave = VariableRetencion::clave(VariableRetencion::cuentaFromRow($fila));
            if (in_array($clave, $claves, true)) {
                $guardadas[] = $clave;
            } else {
                $this->db->table(VariableRetencionRepository::DETALLE)->where('id_det', $fila->id_det)->delete();
            }
        }

        foreach ($variable->cuentas as $linea) {
            if (! in_array(VariableRetencion::clave($linea), $guardadas, true)) {
                $isCredito = $linea['naturaleza'] === 'C';
                $this->db->table(VariableRetencionRepository::DETALLE)->insert(self::FIJOS + [
                    'codigo' => $codigo, 'cuenta' => $linea['cuenta'], 'debito' => $isCredito ? 'N' : 'S', 'credito' => $isCredito ? 'S' : 'N', 'fechainicial' => $linea['fecha'],
                ]);
            }
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
