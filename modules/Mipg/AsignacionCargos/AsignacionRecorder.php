<?php

declare(strict_types=1);

namespace Modules\Mipg\AsignacionCargos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes which position each employee holds (`planestructura_terceros`). An
 * employee cannot have the same position twice, not even an inactive one.
 *
 * Saving an assignment unchanged is accepted; the legacy screen compared it
 * with itself and answered that it already existed.
 */
final class AsignacionRecorder
{
    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'planestructura_terceros', 'codestter', 'Asignación de Cargos', 'La asignación');
    }

    /**
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(string $document, string $position, AuditContext $audit): string
    {
        return $this->writer->transaction(function () use ($document, $position, $audit): string {
            $code = (string) $this->writer->nextCode();
            $this->assertEmployee($document);
            $this->assertPosition($document, $position, $code);
            Query::execute($this->connection, "INSERT INTO planestructura_terceros (codestter, codcargo, cedulanit, estado) VALUES (?, ?, ?, 'S')", [$code, $position, $document]);
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code), 'Estado' => 'Activo']));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, string $document, string $position, AuditContext $audit): void
    {
        $this->writer->transaction(function () use ($code, $document, $position, $audit): void {
            $current = $this->writer->locked($code);
            $before = $this->fields($code);
            $this->assertEmployee($document, (string) $current['cedulanit']);
            $this->assertPosition($document, $position, $code);
            Query::execute($this->connection, 'UPDATE planestructura_terceros SET codcargo = ?, cedulanit = ? WHERE codestter = ?', [$position, $document, $code]);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code], $before, $this->fields($code)));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (): array => $this->fields($code), $audit);
    }

    /**
     * @param  string  $current  who holds the position now: they may stay even if they are not an active employee any more
     */
    private function assertEmployee(string $document, string $current = ''): void
    {
        if ($document === '') {
            throw new InvalidParametroMipg('Falta el funcionario.');
        }
        $person = $this->writer->one('SELECT estado, empleado FROM terceros WHERE cedulanit = ?', [$document]);
        $isEmployee = $person !== null && (string) $person['estado'] === 'S' && (string) $person['empleado'] === '1';
        if ($person === null || (! $isEmployee && $document !== $current)) {
            throw new InvalidParametroMipg("El tercero {$document} no es un funcionario activo.");
        }
    }

    private function assertPosition(string $document, string $position, string $code): void
    {
        if ($position === '' || $position === '0') {
            throw new InvalidParametroMipg('Falta el cargo.');
        }
        if (! ctype_digit($position) || $this->writer->one('SELECT codcargo FROM planaccargos WHERE codcargo = ?', [$position]) === null) {
            throw new InvalidParametroMipg('El cargo no existe.');
        }
        if ($this->writer->one('SELECT codestter FROM planestructura_terceros WHERE codcargo = ? AND cedulanit = ? AND codestter <> ? LIMIT 1', [$position, $document, $code]) !== null) {
            throw new InvalidParametroMipg('El funcionario ya tiene asignado ese cargo.');
        }
    }

    /**
     * What the audit shows of the assignment, label => value.
     *
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        $row = $this->writer->one(
            "SELECT p.cedulanit, CONCAT_WS(' ', NULLIF(t.nombre1, ''), NULLIF(t.nombre2, ''), NULLIF(t.apellido1, ''), NULLIF(t.apellido2, ''), NULLIF(t.razonsocial, '')) AS funcionario,
                    CONCAT_WS(' - ', p.codcargo, c.nombrecargo) AS cargo
             FROM planestructura_terceros p LEFT JOIN planaccargos c ON c.codcargo = p.codcargo LEFT JOIN terceros t ON t.cedulanit = p.cedulanit WHERE p.codestter = ?",
            [$code],
        );

        return AuditSnapshot::fields($row, ['cedulanit' => 'Documento', 'funcionario' => 'Funcionario', 'cargo' => 'Cargo']);
    }
}
