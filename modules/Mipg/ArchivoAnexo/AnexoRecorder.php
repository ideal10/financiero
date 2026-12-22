<?php

declare(strict_types=1);

namespace Modules\Mipg\ArchivoAnexo;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use App\Query;
use Modules\Mipg\EscrituraParametro;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;

/**
 * Writes the kinds of attachment (`calanexos`). Kept from meci-anexos.php:
 * the name is saved as typed and two may have the same one.
 */
final class AnexoRecorder
{
    private readonly EscrituraParametro $writer;

    public function __construct(private readonly mysqli $connection)
    {
        $this->writer = new EscrituraParametro($connection, 'calanexos', 'id', 'Archivo Anexo', 'El anexo');
    }

    /**
     * @return string the new code
     *
     * @throws InvalidParametroMipg
     */
    public function create(string $name, bool $active, AuditContext $audit): string
    {
        $name = trim($name);
        EscrituraParametro::assertName($name);

        return $this->writer->transaction(function () use ($name, $active, $audit): string {
            $code = (string) $this->writer->nextCode();
            Query::execute($this->connection, 'INSERT INTO calanexos (id, nombre, estado) VALUES (?, ?, ?)', [$code, $name, EscrituraParametro::status($active)]);
            $this->writer->audit($audit, AuditAction::Create, $code, new AuditDetail(['Código' => $code, ...$this->fields($code)]));

            return $code;
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function update(string $code, string $name, bool $active, AuditContext $audit): void
    {
        $name = trim($name);
        EscrituraParametro::assertName($name);

        $this->writer->transaction(function () use ($code, $name, $active, $audit): void {
            $before = $this->fields($code);
            Query::execute($this->connection, 'UPDATE calanexos SET nombre = ?, estado = ? WHERE id = ?', [$name, EscrituraParametro::status($active), $code]);
            $this->writer->audit($audit, AuditAction::Edit, $code, AuditDetail::changes(['Código' => $code], $before, $this->fields($code)));
        });
    }

    /**
     * @throws InvalidParametroMipg
     */
    public function changeStatus(string $code, bool $active, AuditContext $audit): void
    {
        $this->writer->changeStatus($code, $active, fn (array $row): array => ['Nombre' => (string) $row['nombre']], $audit);
    }

    /**
     * @return array<string, string>
     */
    private function fields(string $code): array
    {
        $row = $this->writer->locked($code);
        $row['estado'] = EscrituraParametro::statusLabel((string) $row['estado']);

        return AuditSnapshot::fields($row, ['nombre' => 'Nombre', 'estado' => 'Estado']);
    }
}
