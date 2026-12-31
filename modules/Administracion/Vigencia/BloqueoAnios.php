<?php

declare(strict_types=1);

namespace Modules\Administracion\Vigencia;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Administracion\InvalidFormulario;
use Modules\Administracion\Texto;

/**
 * Los años que se pueden escoger en los módulos y los que están bloqueados
 * (`admbloqueoanio`), de Administración > Recursos > Bloqueo año.
 */
final readonly class BloqueoAnios
{
    public const string AUDIT_FUNCTION = 'Bloqueo año';

    /** El último que se puede agregar, el límite que ya tenía la pantalla. */
    public const int LAST_YEAR = 2029;

    public const int REASON_LENGTH = 250;

    private const string LOCKED = 'S';

    private const string OPEN = 'N';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<array{anio: string, bloqueado: bool}> el más reciente primero
     */
    public function all(): array
    {
        return $this->db->table('admbloqueoanio')->orderByDesc('anio')->get()
            ->map(static fn (object $row): array => ['anio' => (string) $row->anio, 'bloqueado' => (string) $row->bloqueado !== self::OPEN])->all();
    }

    /**
     * Los que se pueden agregar: los que siguen al último.
     *
     * @return list<int>
     */
    public function available(): array
    {
        $last = (int) $this->db->table('admbloqueoanio')->max('anio');

        return $last === 0 || $last >= self::LAST_YEAR ? [] : range($last + 1, self::LAST_YEAR);
    }

    /**
     * El año entra bloqueado.
     *
     * @throws InvalidFormulario
     */
    public function add(int $year, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($year, $audit): void {
            if ($this->db->table('admbloqueoanio')->where('anio', (string) $year)->lockForUpdate()->exists()) {
                throw new InvalidFormulario("El año {$year} ya existe.");
            }
            if (! in_array($year, $this->available(), true)) {
                throw new InvalidFormulario('Seleccione uno de los años de la lista.');
            }
            $this->db->table('admbloqueoanio')->insert(['anio' => (string) $year, 'bloqueado' => self::LOCKED]);
            $this->record($audit, AuditAction::Create, $year, ['Operación' => 'Creación del año', 'Año' => (string) $year, 'Estado' => 'Bloqueado']);
        });
    }

    /**
     * Queda como Cerrar o Reabrir, para que en Auditoría se distinga, y se
     * pueda buscar, un bloqueo de un desbloqueo.
     *
     * @param  string  $reason  opcional: solo queda en Auditoría
     *
     * @throws InvalidFormulario
     */
    public function setLocked(int $year, bool $isLocked, AuditContext $audit, string $reason = ''): void
    {
        $reason = Texto::clean($reason);
        if (mb_strlen($reason) > self::REASON_LENGTH) {
            throw new InvalidFormulario('El motivo admite hasta '.self::REASON_LENGTH.' caracteres.');
        }
        $this->db->transaction(function () use ($year, $isLocked, $audit, $reason): void {
            $row = $this->db->table('admbloqueoanio')->where('anio', (string) $year)->lockForUpdate()->first() ?? throw new InvalidFormulario("El año {$year} no existe.");
            if (((string) $row->bloqueado !== self::OPEN) === $isLocked) {
                throw new InvalidFormulario("El año {$year} ya estaba ".($isLocked ? 'bloqueado.' : 'desbloqueado.'));
            }
            $this->db->table('admbloqueoanio')->where('anio', (string) $year)->update(['bloqueado' => $isLocked ? self::LOCKED : self::OPEN]);
            $this->record($audit, $isLocked ? AuditAction::Close : AuditAction::Reopen, $year, [
                'Operación' => $isLocked ? 'Bloqueo del año' : 'Desbloqueo del año',
                'Año' => (string) $year,
                'Estado' => $isLocked ? 'Desbloqueado → Bloqueado' : 'Bloqueado → Desbloqueado',
                ...($reason === '' ? [] : ['Motivo' => $reason]),
            ]);
        });
    }

    /**
     * @param  array<string, string>  $header
     */
    private function record(AuditContext $audit, AuditAction $action, int $year, array $header): void
    {
        ConnectionAuditLog::forModuleZero($this->db)->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $year, new AuditDetail($header)));
    }
}
