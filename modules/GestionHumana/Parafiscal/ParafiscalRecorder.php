<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Parafiscal;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Catalogo\CodigosNomina;
use Modules\GestionHumana\Catalogo\ConceptosContables;
use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;

/**
 * Crea, edita, inactiva y reactiva los aportes y descuentos de ley con sus
 * conceptos, en una transacción con su auditoría
 * (docs/es/gestion-humana/parafiscales.md).
 */
final readonly class ParafiscalRecorder
{
    /** El nombre de la función en el reporte de auditoría. */
    public const string FUNCION = 'Parafiscales de nómina';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return string el código
     *
     * @throws InvalidParametroNomina
     */
    public function crear(Parafiscal $nuevo, AuditContext $auditoria): string
    {
        return $this->db->transaction(function () use ($nuevo, $auditoria): string {
            $codigo = (new CodigosNomina($this->db, ParafiscalRepository::TABLA))->siguiente();
            $this->validar($codigo, $nuevo, null);

            $id = (int) $this->db->table(ParafiscalRepository::TABLA)->max('id') + 1;
            $this->db->table(ParafiscalRepository::TABLA)->insert(['id' => $id, 'codigo' => $codigo, 'estado' => 'S'] + $nuevo->toRow());
            $this->guardarDetalle($codigo, $nuevo);
            $this->auditar($auditoria, AuditAction::Create, $codigo, new AuditDetail(['Código' => $codigo] + $nuevo->campos(), Parafiscal::columnas(), $nuevo->lineasTexto()));

            return $codigo;
        });
    }

    /**
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametroNomina
     */
    public function editar(string $codigo, Parafiscal $nuevo, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($codigo, $nuevo, $auditoria): bool {
            $antes = $this->bloquear($codigo);
            $cambios = array_diff_assoc($nuevo->toRow(), $antes->toRow());
            if ($cambios === [] && $nuevo->lineas === $antes->lineas) {
                return false;
            }
            $this->validar($codigo, $nuevo, $antes);

            if ($cambios !== []) {
                $this->db->table(ParafiscalRepository::TABLA)->where('codigo', $codigo)->update($cambios);
            }
            if ($nuevo->lineas !== $antes->lineas) {
                $this->guardarDetalle($codigo, $nuevo);
            }
            $this->auditar($auditoria, AuditAction::Edit, $codigo, AuditDetail::changes(
                ['Parafiscal' => $codigo.' - '.$antes->nombre],
                $antes->campos(),
                $nuevo->campos(),
                Parafiscal::columnas(),
                $antes->lineasTexto(),
                $nuevo->lineasTexto(),
            ));

            return true;
        });
    }

    /**
     * @throws InvalidParametroNomina si ya está así o si al inactivarlo quedarían parámetros sin aporte
     */
    public function cambiarEstado(string $codigo, bool $activo, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($codigo, $activo, $auditoria): void {
            $parafiscal = $this->bloquear($codigo);
            if ($parafiscal->activo === $activo) {
                throw new InvalidParametroNomina('El parafiscal ya está '.($activo ? 'activo.' : 'inactivo.'));
            }
            if (! $activo && ($usos = (new ParametrosNominaRepository($this->db))->usos('parafiscales', $codigo)) !== []) {
                throw new InvalidParametroNomina('No se puede inactivar: está en Parámetros de nómina, en '.implode(', ', $usos).'.');
            }

            $this->db->table(ParafiscalRepository::TABLA)->where('codigo', $codigo)->update(['estado' => $activo ? 'S' : 'N']);
            $this->auditar($auditoria, $activo ? AuditAction::Edit : AuditAction::Annul, $codigo, AuditDetail::changes(
                ['Parafiscal' => $codigo.' - '.$parafiscal->nombre],
                ['Estado' => $parafiscal->activo ? 'Activo' : 'Inactivo'],
                ['Estado' => $activo ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    private function bloquear(string $codigo): Parafiscal
    {
        $this->db->table(ParafiscalRepository::TABLA)->where('codigo', $codigo)->lockForUpdate()->first();

        return (new ParafiscalRepository($this->db))->encontrar($codigo) ?? throw new InvalidParametroNomina('El parafiscal no existe.');
    }

    /** Un concepto que ya estaba en el mismo sector no se revisa, para que uno antiguo no impida corregir otro dato. */
    private function validar(string $codigo, Parafiscal $nuevo, ?Parafiscal $antes): void
    {
        if ($nuevo->nombre !== $antes?->nombre && $this->db->table(ParafiscalRepository::TABLA)->where('nombre', $nuevo->nombre)->where('codigo', '<>', $codigo)->exists()) {
            throw new InvalidParametroNomina('Ya existe un parafiscal con ese nombre.', 'nombre');
        }

        $anteriores = array_column($antes->lineas ?? [], null, 'sector');
        $conceptos = new ConceptosContables($this->db);
        foreach ($nuevo->lineas as $linea) {
            foreach (array_diff_assoc($linea, $anteriores[$linea['sector']] ?? []) as $campo => $concepto) {
                if ($campo !== 'sector' && $concepto !== '' && ! $conceptos->existe($campo, $concepto)) {
                    throw new InvalidParametroNomina(Parafiscal::SECTORES[$linea['sector']].': el concepto de '.ConceptosContables::TIPOS[$campo][2].' no existe.', 'lineas');
                }
            }
        }
    }

    private function guardarDetalle(string $codigo, Parafiscal $parafiscal): void
    {
        $this->db->table(ParafiscalRepository::DETALLE)->where('codigo', $codigo)->delete();
        $id = (int) $this->db->table(ParafiscalRepository::DETALLE)->lockForUpdate()->max('id_det');
        foreach ($parafiscal->detalle() as $linea) {
            $this->db->table(ParafiscalRepository::DETALLE)->insert(['id_det' => ++$id, 'codigo' => $codigo, 'estado' => 'S'] + $linea);
        }
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, string $codigo, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, $codigo, $detalle));
    }
}
