<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;

/** Los motivos que se escogen al retirar a alguien. */
final readonly class MotivoRetiroRepository
{
    public const string TABLA = 'hum_contratos_motivos';

    private const string FUNCION = 'Motivos de retiro';

    public function __construct(private Connection $db)
    {
    }

    /** @return list<array{id: int, motivo: string, usos: int}>  usos, en cuántos retiros está */
    public function todos(): array
    {
        $usos = $this->db->table(RetiroRepository::TABLA)->where('tipo', RetiroRepository::RETIRO)->groupBy('motivo_id')->selectRaw('motivo_id, COUNT(*) AS usos')->pluck('usos', 'motivo_id');

        return $this->db->table(self::TABLA)->orderBy('motivo')->get(['id', 'motivo'])
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id, 'motivo' => (string) $fila->motivo, 'usos' => (int) ($usos[$fila->id] ?? 0)])->all();
    }

    /**
     * @param  int  $id  0, uno nuevo. Corregir uno cambia su nombre también en los retiros que ya lo tienen
     * @return int su número
     *
     * @throws InvalidContrato
     */
    public function guardar(int $id, string $motivo, AuditContext $auditoria): int
    {
        $motivo = trim((string) preg_replace('/\s+/u', ' ', $motivo));
        if ($motivo === '' || mb_strlen($motivo) > 100) {
            throw new InvalidContrato('Escriba el motivo, de hasta 100 letras.', 'motivo');
        }

        return $this->db->transaction(function () use ($id, $motivo, $auditoria): int {
            if ($this->db->table(self::TABLA)->where('motivo', $motivo)->where('id', '<>', $id)->lockForUpdate()->exists()) {
                throw new InvalidContrato('Ese motivo ya existe.', 'motivo');
            }
            if ($id === 0) {
                $id = (int) $this->db->table(self::TABLA)->insertGetId(['motivo' => $motivo]);
                $this->auditar($auditoria, AuditAction::Create, $id, new AuditDetail(['Motivo' => $motivo]));

                return $id;
            }
            $antes = $this->nombre($id);
            if ($antes !== $motivo) {
                $this->db->table(self::TABLA)->where('id', $id)->update(['motivo' => $motivo]);
                $this->auditar($auditoria, AuditAction::Edit, $id, AuditDetail::changes([], ['Motivo' => $antes], ['Motivo' => $motivo]));
            }

            return $id;
        });
    }

    /** @throws InvalidContrato si está en algún retiro */
    public function eliminar(int $id, AuditContext $auditoria): void
    {
        $this->db->transaction(function () use ($id, $auditoria): void {
            $motivo = $this->nombre($id);
            if ($this->db->table(RetiroRepository::TABLA)->where('tipo', RetiroRepository::RETIRO)->where('motivo_id', $id)->exists()) {
                throw new InvalidContrato('No se puede eliminar: ya está en algún retiro.');
            }
            $this->db->table(self::TABLA)->where('id', $id)->delete();
            $this->auditar($auditoria, AuditAction::Delete, $id, new AuditDetail(['Motivo' => $motivo]));
        });
    }

    private function nombre(int $id): string
    {
        return (string) ($this->db->table(self::TABLA)->where('id', $id)->lockForUpdate()->value('motivo') ?? throw new InvalidContrato('El motivo no existe.'));
    }

    private function auditar(AuditContext $auditoria, AuditAction $accion, int $id, AuditDetail $detalle): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, $accion, self::FUNCION, (string) $id, $detalle));
    }
}
